<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

const ACCOUNT_CRON = 'mj_review_mosaic_sync_profile';

add_action(ACCOUNT_CRON, __NAMESPACE__ . '\\sync_profile');

// Keep deleted IDs as null entries so existing shortcodes can never target a new profile.
function profile_records(): array {
    $accounts = get_option('mj_review_mosaic_accounts', []);
    return is_array($accounts) ? $accounts : [];
}

function review_accounts(): array {
    return array_filter(profile_records(), 'is_array');
}

function account_id($value): int {
    return (is_int($value) || is_string($value)) && preg_match('/\A[1-9][0-9]{0,8}\z/', (string) $value)
        ? (int) $value : 0;
}

function account_source(int $id): string {
    return $id === 0 ? 'profile' : 'p' . $id;
}

function valid_location(string $location): bool {
    return (bool) preg_match('~\Aaccounts/[0-9]+/locations/[0-9]+\z~', $location);
}

function profile_source(array $account, array $connection): string {
    if ($connection) {
        return 'managed';
    }
    if (isset($account['source'])) {
        return $account['source'];
    }
    // Older profiles only stored OAuth fields and the daily retrieval flag.
    return !empty($account['enabled']) || !empty($account['location']) || !empty($account['client_id']) ||
        !empty($account['client_secret']) || !empty($account['refresh_token']) ? 'google' : 'manual';
}

function account_rating(int $id): ?object {
    $account = review_accounts()[$id] ?? null;
    if (!$account) {
        return null;
    }
    $managed = managed_rating($id, managed_connection($id));
    if ($managed) {
        return $managed;
    }
    $row = profile_source($account, managed_connection($id)) === 'google' && !empty($account['enabled']) ? snapshot(account_source($id)) : null;
    if ($row && $row->place_id === $account['location'] && $row->updated_at > cutoff()) {
        return $row;
    }

    if ($account['count'] === null) {
        return null;
    }
    return (object) [
        'review_count' => $account['count'],
        'rating' => $account['rating'],
        'updated_at' => '',
    ];
}

function account_link(int $id): string {
    if ($id === 0) {
        return profile_url();
    }
    $account = review_accounts()[$id] ?? [];
    return valid_profile_target($account['url'] ?? '', !empty($account['internal']));
}

function account_choices(): array {
    $choices = [0 => __('Default review settings', 'medijan-reviews-mosaic-for-google')];
    foreach (review_accounts() as $id => $account) {
        $choices[$id] = $account['label'];
    }
    return $choices;
}

function account_key(): string {
    if (!function_exists('sodium_crypto_secretbox')) {
        return '';
    }

    if (defined('MJ_REVIEW_MOSAIC_KEY') && is_string(MJ_REVIEW_MOSAIC_KEY) && strlen(MJ_REVIEW_MOSAIC_KEY) >= 32) {
        return hash('sha256', MJ_REVIEW_MOSAIC_KEY, true);
    }
    if (defined('AUTH_KEY') && defined('AUTH_SALT') && is_string(AUTH_KEY) && is_string(AUTH_SALT) && strlen(AUTH_KEY) >= 32 && strlen(AUTH_SALT) >= 32 &&
        AUTH_KEY !== AUTH_SALT && AUTH_KEY !== 'put your unique phrase here' && AUTH_SALT !== 'put your unique phrase here') {
        return hash('sha256', AUTH_KEY . "\0" . AUTH_SALT, true);
    }
    return '';
}

function account_secret(string $value, int $id, string $purpose, bool $encrypt = false): string {
    $key = account_key();
    if ($value === '' || $key === '') {
        return '';
    }
    $key = hash_hmac('sha256', $id . ':' . $purpose, $key, true);
    if ($encrypt) {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($value, $nonce, $key));
    }
    $packed = base64_decode($value, true);
    if ($packed === false || strlen($packed) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
        return '';
    }
    $nonce = substr($packed, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return sodium_crypto_secretbox_open(substr($packed, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $key) ?: '';
}

function set_sync_status(int $id, string $code, int $http = 0): void {
    if ($id > 0 && !isset(review_accounts()[$id])) {
        return;
    }
    update_option('mj_review_mosaic_sync_' . $id, ['code' => $code, 'http' => $http], false);
}

function sync_status(int $id, string $override = ''): string {
    $status = get_option('mj_review_mosaic_sync_' . $id, []);
    $code = $override ?: ($status['code'] ?? '');
    $http = (int) ($status['http'] ?? 0);
    $messages = [
        'managed_origin_changed' => __('This location is linked to a different service address. Restore that address to manage the subscription.', 'medijan-reviews-mosaic-for-google'),
        'managed_snapshot_expired' => __('The last rating snapshot has expired. Check the subscription to retrieve fresh values.', 'medijan-reviews-mosaic-for-google'),
        'managed_billing_check' => __('The subscription status could not be checked. Please try again.', 'medijan-reviews-mosaic-for-google'),
        'managed_reconnect' => __('Google connection expired. Connect again to resume updates.', 'medijan-reviews-mosaic-for-google'),
        'managed_payment_required' => __('Updates paused. Check the subscription to resume.', 'medijan-reviews-mosaic-for-google'),
        'managed_rating_pending' => __('The ratings request is pending. WordPress will check again in a few minutes.', 'medijan-reviews-mosaic-for-google'),
        'managed_already_checked' => __('This location has already been checked today.', 'medijan-reviews-mosaic-for-google'),
        'managed_unavailable' => __('The medijan service could not retrieve the ratings.', 'medijan-reviews-mosaic-for-google'),
        'credentials' => __('OAuth credentials are missing or could not be read.', 'medijan-reviews-mosaic-for-google'),
        'oauth_invalid_grant' => __('Google OAuth (invalid_grant): Google rejected the refresh token. Authorize the same OAuth client again and replace the refresh token.', 'medijan-reviews-mosaic-for-google'),
        'oauth_invalid_client' => __('Google OAuth (invalid_client): Check the client ID and matching client secret in Google Cloud.', 'medijan-reviews-mosaic-for-google'),
        'oauth_deleted_client' => __('Google OAuth (deleted_client): Google reports that the OAuth client has been deleted.', 'medijan-reviews-mosaic-for-google'),
        'oauth_unauthorized_client' => __('Google OAuth (unauthorized_client): This OAuth client cannot use the requested authorization method.', 'medijan-reviews-mosaic-for-google'),
        'oauth_invalid_request' => __('Google OAuth (invalid_request): Google rejected the token request. Check the OAuth configuration.', 'medijan-reviews-mosaic-for-google'),
        'oauth_invalid_scope' => __('Google OAuth (invalid_scope): Check the business.manage permission for the OAuth connection.', 'medijan-reviews-mosaic-for-google'),
        'oauth_access_denied' => __('Google OAuth (access_denied): Google denied access. Check the account and app permissions.', 'medijan-reviews-mosaic-for-google'),
        'oauth_token' => __('Google did not return a valid access token.', 'medijan-reviews-mosaic-for-google'),
        'response' => __('Google returned an unexpected response.', 'medijan-reviews-mosaic-for-google'),
        'success' => __('Ratings retrieved successfully.', 'medijan-reviews-mosaic-for-google'),
        'store' => __('The ratings could not be saved.', 'medijan-reviews-mosaic-for-google'),
        /* translators: %d: HTTP response status. */
        'oauth' => $http ? sprintf(__('OAuth request failed (HTTP %d).', 'medijan-reviews-mosaic-for-google'), $http)
            : __('The Google OAuth endpoint could not be reached.', 'medijan-reviews-mosaic-for-google'),
        /* translators: %d: HTTP response status. */
        'api' => $http ? sprintf(__('Business Profile request failed (HTTP %d).', 'medijan-reviews-mosaic-for-google'), $http)
            : __('The Business Profile endpoint could not be reached.', 'medijan-reviews-mosaic-for-google'),
    ];
    return $messages[$code] ?? __('No automatic retrieval yet.', 'medijan-reviews-mosaic-for-google');
}

function account_notices(): array {
    return [
        'managed_business_required' => __('Please confirm that you are ordering for business purposes before opening checkout.', 'medijan-reviews-mosaic-for-google'),
        'managed_previous_checkout' => __('An earlier checkout is still open. Wait up to one hour and try again.', 'medijan-reviews-mosaic-for-google'),
        'managed_failed' => __('The medijan service could not complete the request. Please try again.', 'medijan-reviews-mosaic-for-google'),
        'managed_disconnected' => __('Automatic updates disconnected.', 'medijan-reviews-mosaic-for-google'),
        'managed_cancel_first' => __('Cancel the subscription in the billing portal before removing the connection. If the service is unavailable, please try again later.', 'medijan-reviews-mosaic-for-google'),
        'managed_invalid_link' => __('Enter a public Google Maps link and confirm the use of the medijan service.', 'medijan-reviews-mosaic-for-google'),
        'managed_location_missing' => __('The location or connection could not be found. Start with a valid Google Maps link.', 'medijan-reviews-mosaic-for-google'),
        'managed_check_payment' => __('The subscription is not ready for updates. Check your payment or open the billing portal.', 'medijan-reviews-mosaic-for-google'),
        'managed_already_connected' => __('This location is already connected on this site. Use the existing review profile.', 'medijan-reviews-mosaic-for-google'),
        'managed_confirm_location' => __('Check the location below before continuing to checkout.', 'medijan-reviews-mosaic-for-google'),
        'account_added' => __('Profile added. Enter its settings below.', 'medijan-reviews-mosaic-for-google'),
        'account_deleted' => __('Profile deleted.', 'medijan-reviews-mosaic-for-google'),
        'account_delete_failed' => __('Profile deletion failed. Please try again.', 'medijan-reviews-mosaic-for-google'),
        'account_saved' => __('Profile saved.', 'medijan-reviews-mosaic-for-google'),
        'account_invalid' => __('Check the profile name, rating values, link and OAuth details.', 'medijan-reviews-mosaic-for-google'),
        'account_key' => __('OAuth credentials cannot be encrypted. Configure a stable encryption key and enable PHP Sodium.', 'medijan-reviews-mosaic-for-google'),
        'account_sync' => __('Retrieval finished. Check the status below.', 'medijan-reviews-mosaic-for-google'),
    ];
}

function account_post(string $action): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'medijan-reviews-mosaic-for-google'), '', ['response' => 403]);
    }
    check_admin_referer($action);
}

function account_redirect(string $notice, int $id = 0): void {
    $query = ['page' => 'mjrm-review-mosaic', 'mjrm_notice' => $notice];
    if ($id > 0) {
        $query['mjrm_open_profile'] = $id;
    }
    wp_safe_redirect(add_query_arg($query, admin_url('options-general.php')) .
        ($id ? '#mj-profile-' . $id : '#mj-profiles'));
    exit;
}

function empty_account(int $id): array {
    return [
        /* translators: %d: Numeric profile ID. */
        'label' => sprintf(__('Google profile %d', 'medijan-reviews-mosaic-for-google'), $id),
        'count' => null, 'rating' => null, 'url' => '', 'internal' => false,
        'location' => '', 'client_id' => '', 'client_secret' => '', 'refresh_token' => '', 'enabled' => false,
    ];
}

add_action('admin_post_mjrm_add_profile', static function (): void {
    account_post('mjrm_add_profile');
    $accounts = profile_records();
    $id = $accounts ? max(array_keys($accounts)) + 1 : 1;
    if ($id > 999999999) {
        account_redirect('account_invalid');
    }
    $accounts[$id] = empty_account($id);
    update_option('mj_review_mosaic_accounts', $accounts, false);
    account_redirect('account_added', $id);
});

function post_text(string $field): string {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Only called after nonce verification. Each field has its own validator.
    $value = isset($_POST[$field]) && is_string($_POST[$field]) ? wp_unslash($_POST[$field]) : '';
    // Preserve JSON and encoded URLs for their dedicated validators.
    return $field === 'map_url' ? managed_map_url(trim($value)) : trim($value);
}

function parse_rating(string $input): ?float {
    $value = trim(str_replace(',', '.', $input));
    return preg_match('/\A(?:[1-4](?:\.\d)?|5(?:\.0)?)\z/', $value) ? (float) $value : null;
}

add_action('admin_post_mjrm_save_profile', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'medijan-reviews-mosaic-for-google'), '', ['response' => 403]);
    }
    check_admin_referer('mjrm_save_profile');
    $id = account_id(post_text('profile_id'));
    $accounts = profile_records();
    if (!$id || !isset($accounts[$id])) {
        account_redirect('account_invalid');
    }
    $account = $accounts[$id];
    $label = sanitize_text_field(post_text('label'));
    $connection = managed_connection($id);
    $previous = profile_source($account, $connection);
    $source = post_text('data_source') ?: $previous;
    if (!in_array($source, ['manual', 'managed', 'google'], true) || ($connection && $source !== 'managed')) {
        account_redirect('account_invalid', $id);
    }
    $direct = $source === 'google';
    $location = $direct ? post_text('location') : $account['location'];
    $client = $account['client_id'];
    if ($direct) {
        if (!isset($_POST['client_id']) || !is_string($_POST['client_id'])) {
            account_redirect('account_invalid', $id);
        }
        // Reject malformed IDs before sanitization can silently turn them into a different ID.
        $input = filter_var(wp_unslash($_POST['client_id']), FILTER_VALIDATE_REGEXP, [
            'options' => ['regexp' => '/\A *(?:[0-9]+(?:-[a-zA-Z0-9_-]+)?\.apps\.googleusercontent\.com)? *\z/'],
        ]);
        if ($input === false || strlen(trim($input)) > 512) {
            account_redirect('account_invalid', $id);
        }
        $client = sanitize_text_field($input);
        if ($client !== trim($input)) {
            account_redirect('account_invalid', $id);
        }
    }
    $count = $account['count'];
    $rating = $account['rating'];
    if (!managed_subscription_confirmed($connection)) {
        $count_input = post_text('count');
        $count = $count_input === '' ? null : filter_var($count_input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $rating = $count > 0 ? parse_rating(post_text('rating')) : null;
    }
    $internal = post_text('internal') === '1';
    $input_url = post_text('url');
    $url = valid_profile_target($input_url, $internal);
    $enabled = $direct && post_text('enabled') === '1';
    if ($label === '' || strlen($label) > 160 || $count === false || ($count > 0 && $rating === null) ||
        ($location !== '' && !valid_location($location)) || ($input_url !== '' && $url === '')) {
        account_redirect('account_invalid', $id);
    }

    $credentials = $direct ? ['client_secret' => 'secret', 'refresh_token' => 'token'] : [];
    foreach ($credentials as $field => $purpose) {
        // Opaque credentials may contain punctuation and percent-encoded bytes.
        $value = '';
        if (isset($_POST[$field])) {
            $value = filter_var(wp_unslash($_POST[$field]), FILTER_VALIDATE_REGEXP, [
                'options' => ['regexp' => '/\A *[!-~]{0,4096} *\z/'],
            ]);
            if ($value === false) {
                account_redirect('account_invalid', $id);
            }
            $value = trim($value);
        }
        if ($client !== $account['client_id'] && $value === '') {
            $account[$field] = '';
        }
        if ($value === '') {
            continue;
        }
        $account[$field] = account_secret($value, $id, $purpose, true);
        if ($account[$field] === '') {
            account_redirect('account_key', $id);
        }
    }
    if ($enabled && (!valid_location($location) || $client === '' ||
        account_secret($account['client_secret'], $id, 'secret') === '' ||
        account_secret($account['refresh_token'], $id, 'token') === '')) {
        account_redirect('account_invalid', $id);
    }

    $accounts[$id] = array_replace($account, ['source' => $source, 'label' => $label, 'location' => $location, 'client_id' => $client,
        'count' => $count, 'rating' => $rating, 'internal' => $internal, 'url' => $url, 'enabled' => $enabled]);
    update_option('mj_review_mosaic_accounts', $accounts, false);
    $slot = filter_var(post_text('mjrm_profile_template'), FILTER_VALIDATE_INT);
    if ($slot !== false && ($slot === 0 || isset(saved_templates()[$slot]))) {
        update_option(shortcode_display_key($id), ['profileTemplateSlot' => $slot], false);
    }
    $identity_changed = $location !== $account['location'] || $client !== $account['client_id'];
    if (!$connection && ($previous !== $source || $identity_changed || !$enabled)) {
        delete_option('mj_review_mosaic_sync_' . $id);
    }
    if (!$enabled || $identity_changed) {
        delete_snapshot(account_source($id));
    }
    account_redirect('account_saved', $id);
});

add_action('admin_post_mjrm_sync_profile', static function (): void {
    account_post('mjrm_sync_profile');
    $id = account_id(post_text('profile_id'));
    sync_profile($id);
    account_redirect('account_sync', $id);
});


add_action('admin_post_mjrm_delete_profile', static function (): void {
    $id = account_id(post_text('profile_id'));
    account_post('mjrm_delete_profile_' . $id);
    $accounts = profile_records();
    if (!$id || !isset($accounts[$id])) {
        account_redirect('account_invalid');
    }

    if (!disconnect_managed($id)) {
        account_redirect('managed_cancel_first', $id);
    }
    $accounts[$id] = null;
    if (!update_option('mj_review_mosaic_accounts', $accounts, false)) {
        account_redirect('account_delete_failed', $id);
    }

    wp_clear_scheduled_hook(ACCOUNT_CRON, [$id]);
    delete_snapshot(account_source($id));
    delete_option('mj_review_mosaic_sync_' . $id);
    account_redirect('account_deleted');
});
