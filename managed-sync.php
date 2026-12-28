<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

const MANAGED_TTL = 30 * DAY_IN_SECONDS;
const MANAGED_RETRY = 'mj_review_mosaic_retry_managed_rating';
const MANAGED_EXPIRY = 'mj_review_mosaic_expire_managed_snapshot';

function managed_origin(): string {
    $origin = defined('MJ_REVIEW_MOSAIC_SERVICE_URL') ? MJ_REVIEW_MOSAIC_SERVICE_URL : 'https://review-mosaic-production.theoneandonlymedijan.workers.dev';
    return is_string($origin) && preg_match('~\Ahttps://[a-z0-9.-]+/?\z~i', $origin) ? rtrim($origin, '/') : '';
}

// Accept only the HTTPS Maps hosts and paths supported by the location service.
function managed_map_url(string $input): string {
    if (strlen($input) > 2048 || preg_match('/[\x00-\x1f\x7f]/', $input) || strpos($input, '\\') !== false) {
        return '';
    }
    $url = esc_url_raw($input, ['https']);
    $parts = wp_parse_url($url);
    if (!$parts || strlen($url) > 2048 || ($parts['scheme'] ?? '') !== 'https'
        || isset($parts['user']) || isset($parts['pass']) || ($parts['port'] ?? 443) !== 443) {
        return '';
    }
    $host = strtolower($parts['host'] ?? '');
    $path = $parts['path'] ?? '/';
    $valid = ($host === 'maps.app.goo.gl' && preg_match('~^/[a-zA-Z0-9_-]+/?$~D', $path))
        || ($host === 'goo.gl' && preg_match('~^/maps/[a-zA-Z0-9_-]+/?$~D', $path))
        || ($host === 'maps.google.com' && $path === '/')
        || (in_array($host, ['maps.google.com', 'google.com', 'www.google.com', 'www.google.de'], true)
            && preg_match('~^/maps(?:/|$)~', $path));
    return $valid ? $url : '';
}

function managed_option(int $id): string {
    return 'mj_review_mosaic_connection_' . $id;
}

function managed_connection(int $id): array {
    $connection = get_option(managed_option($id), []);
    return is_array($connection) ? $connection : [];
}

function managed_source(int $id): string {
    return 'm' . $id;
}

function managed_key($value): bool {
    return is_string($value) && (bool) preg_match('/\A[A-Za-z0-9_-]{43}\z/', $value);
}

function managed_request(string $method, string $path, string $secret = '', array $payload = []): array {
    $origin = managed_origin();
    if ($origin === '') {
        return [0, []];
    }
    $headers = $secret === '' ? [] : ['Authorization' => 'Bearer ' . $secret];
    if ($payload) {
        $headers['Content-Type'] = 'application/json';
    }
    $response = wp_safe_remote_request($origin . '/v1/connections' . $path, [
        'method' => $method,
        'timeout' => 20,
        'redirection' => 0,
        'limit_response_size' => 16384,
        'headers' => $headers,
        'body' => $payload ? wp_json_encode($payload) : null,
    ]);
    $data = json_decode(wp_remote_retrieve_body($response), true);
    return [(int) wp_remote_retrieve_response_code($response), is_array($data) ? $data : []];
}

function managed_call(int $id, array $connection, string $method, string $suffix = '', array $payload = []): array {
    $remote_id = $connection['remote_id'] ?? '';
    $secret = account_secret($connection['secret'] ?? '', $id, 'managed');
    if (!managed_key($remote_id) || !managed_key($secret) || ($connection['origin'] ?? '') !== managed_origin()) {
        return [0, []];
    }
    return managed_request($method, '/' . $remote_id . $suffix, $secret, $payload);
}

function managed_rating(int $id, array $connection): ?object {
    $row = snapshot(managed_source($id));
    if (!$row || ($connection['version'] ?? 0) !== 2 || ($connection['state'] ?? '') !== 'connected' ||
        $row->place_id !== $connection['remote_id'] ||
        $row->updated_at <= gmdate('Y-m-d H:i:s', time() - MANAGED_TTL)) {
        return null;
    }
    return $row;
}

function clear_managed_snapshot(int $id): void {
    delete_snapshot(managed_source($id));
    wp_clear_scheduled_hook(MANAGED_EXPIRY, [$id]);
    wp_clear_scheduled_hook(MANAGED_RETRY, [$id]);
}

add_action(MANAGED_RETRY, static function (int $id): void {
    $connection = managed_connection($id);
    if (isset(review_accounts()[$id]) && managed_scheduled($connection)) {
        retrieve_managed($id, $connection);
    }
});

add_action(MANAGED_EXPIRY, static function (int $id): void {
    $row = snapshot(managed_source($id));
    if ($row && $row->updated_at <= gmdate('Y-m-d H:i:s', time() - MANAGED_TTL)) {
        delete_snapshot(managed_source($id));
    }
});

function disconnect_managed(int $id): bool {
    $connection = managed_connection($id);
    if (!$connection) {
        return true;
    }
    if (($connection['version'] ?? 0) !== 2) {
        clear_managed_snapshot($id);
        delete_option(managed_option($id));
        return true;
    }
    [$status] = managed_call($id, $connection, 'DELETE');
    if ($status === 409) {
        return false;
    }
    if ($status !== 200 && $status !== 404) {
        return false;
    }
    delete_option(managed_option($id));
    clear_managed_snapshot($id);
    return true;
}

function retrieve_managed(int $id, array $connection): void {
    [$status, $data] = managed_call($id, $connection, 'GET', '/ratings');
    if (managed_connection($id) !== $connection || !isset(review_accounts()[$id])) {
        return;
    }
    if ($status === 202 && ($data['status'] ?? '') === 'pending') {
        if (!wp_next_scheduled(MANAGED_RETRY, [$id])) {
            wp_schedule_single_event(time() + 5 * MINUTE_IN_SECONDS, MANAGED_RETRY, [$id]);
        }
        set_sync_status($id, 'managed_rating_pending');
        return;
    }
    if (in_array($status, [404, 410], true)) {
        clear_managed_snapshot($id);
        set_sync_status($id, 'managed_reconnect');
        return;
    }
    if ($status === 402) {
        clear_managed_snapshot($id);
        $connection['state'] = 'billing_hold';
        update_option(managed_option($id), $connection, false);
        set_sync_status($id, 'managed_payment_required');
        return;
    }
    if ($status === 429) {
        $code = ($data['error'] ?? '') === 'already_checked_today' ? 'managed_already_checked' : 'managed_unavailable';
        set_sync_status($id, $code);
        return;
    }
    if ($status !== 200) {
        set_sync_status($id, 'managed_unavailable');
        return;
    }
    if (($connection['state'] ?? '') !== 'connected') {
        $connection['state'] = 'connected';
        update_option(managed_option($id), $connection, false);
    }
    $count = $data['count'] ?? null;
    $rating = $data['rating'] ?? null;
    $fetched = $data['fetchedAt'] ?? null;
    if (!is_int($count) || $count < 0 || !is_int($fetched) || $fetched > time() + 60 ||
        $fetched <= time() - MANAGED_TTL || ($count === 0 && $rating !== null) ||
        ($count > 0 && ((!is_float($rating) && !is_int($rating)) || $rating < 1 || $rating > 5))) {
        set_sync_status($id, 'response');
        return;
    }

    $previous = managed_rating($id, $connection);
    $updated = gmdate('Y-m-d H:i:s', min($fetched, time()));
    if ($previous && $previous->updated_at > $updated) {
        return;
    }
    $saved = store(managed_source($id), $rating === null ? null : (float) $rating, $count, $connection['remote_id'], $updated);
    if ($saved) {
        if (managed_connection($id) !== $connection || !isset(review_accounts()[$id])) {
            $stored = snapshot(managed_source($id));
            if ($stored && $stored->place_id === $connection['remote_id']) {
                delete_snapshot(managed_source($id));
            }
            return;
        }
        wp_clear_scheduled_hook(MANAGED_EXPIRY, [$id]);
        wp_schedule_single_event(strtotime($updated . ' UTC') + MANAGED_TTL, MANAGED_EXPIRY, [$id]);
    }
    set_sync_status($id, $saved ? 'success' : 'store');
}

function managed_billing_link($value, string $host): string {
    if (!is_string($value) || strlen($value) > 4096) {
        return '';
    }
    $parts = wp_parse_url($value);
    return ($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') === $host &&
        !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port'])
        ? $value : '';
}

function managed_notice_for_error(array $data): string {
    $notices = [
        'business_confirmation_required' => 'managed_business_required',
        'previous_checkout_open' => 'managed_previous_checkout',
        'invalid_link' => 'managed_invalid_link',
        'location_not_found' => 'managed_location_missing',
        'location_already_connected' => 'managed_already_connected',
        'already_subscribed' => 'managed_check_payment',
        'checkout_pending' => 'managed_check_payment',
        'cancel_subscription_first' => 'managed_cancel_first',
    ];
    return $notices[$data['error'] ?? ''] ?? 'managed_failed';
}

add_action('admin_post_mjrm_managed_connection', static function (): void {
    $id = account_id(post_text('profile_id'));
    account_post('mjrm_managed_connection_' . $id);
    if (!isset(review_accounts()[$id])) {
        account_redirect('account_invalid');
    }

    $action = post_text('connection_action');
    $connection = managed_connection($id);
    if ($action === 'disconnect') {
        if (!disconnect_managed($id)) {
            account_redirect('managed_cancel_first', $id);
        }
        delete_option('mj_review_mosaic_sync_' . $id);
        account_redirect('managed_disconnected', $id);
    }
    if ($action === 'start' && profile_source(review_accounts()[$id], $connection) === 'google') {
        account_redirect('account_invalid', $id);
    }
    if ($action === 'start' && !$connection && managed_origin() !== '' && account_key() !== '') {
        $url = post_text('map_url');
        if ($url === '' || post_text('service_consent') !== '1') {
            account_redirect('managed_invalid_link', $id);
        }
        $site_id = get_option('mj_review_mosaic_service_site_id', '');
        if ($site_id === '') {
            add_option('mj_review_mosaic_service_site_id', bin2hex(random_bytes(32)), '', false);
            $site_id = get_option('mj_review_mosaic_service_site_id', '');
        }
        [$status, $result] = managed_request('POST', '', '', ['mapUrl' => $url, 'siteId' => $site_id]);
        if ($status === 201 && managed_key($result['id'] ?? null) && managed_key($result['secret'] ?? null)) {
            $encrypted = account_secret($result['secret'], $id, 'managed', true);
            $record = [
                'version' => 2, 'remote_id' => $result['id'], 'secret' => $encrypted, 'origin' => managed_origin(),
                'state' => 'awaiting_payment',
                'title' => sanitize_text_field(is_string($result['title'] ?? null) ? $result['title'] : ''),
                'address' => sanitize_text_field(is_string($result['address'] ?? null) ? $result['address'] : ''),
            ];
            if ($encrypted !== '' && $record['title'] !== '' && add_option(managed_option($id), $record, '', false)) {
                delete_option('mj_review_mosaic_erase_on_uninstall');
                account_redirect('managed_confirm_location', $id);
            }
            managed_call($id, $record, 'DELETE');
        }
        account_redirect(managed_notice_for_error($result), $id);
    }
    if (($connection['version'] ?? 0) !== 2) {
        account_redirect('managed_failed', $id);
    }
    if ($action === 'checkout' || $action === 'portal') {
        $payload = [];
        if ($action === 'checkout') {
            if (post_text('business_confirmation') !== 'b2b-v1') {
                account_redirect('managed_business_required', $id);
            }
            $payload = ['businessConfirmed' => true, 'declaration' => 'b2b-v1'];
        }
        [$status, $result] = managed_call($id, $connection, 'POST', '/' . $action, $payload);
        $host = $action === 'checkout' ? 'checkout.stripe.com' : 'billing.stripe.com';
        $link = managed_billing_link($result['url'] ?? null, $host);
        if ($status === 200 && $link !== '') {
            if ($action === 'checkout' && managed_connection($id) === $connection) {
                $connection['state'] = 'billing_pending';
                update_option(managed_option($id), $connection, false);
            }
            wp_redirect($link, 303, 'Review Mosaic'); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The server-provided URL has an exact Stripe host allowlist.
            exit;
        }
        account_redirect(managed_notice_for_error($result), $id);
    }
    if ($action === 'finish') {
        [$status, $result] = managed_call($id, $connection, 'GET');
        if ($status === 404 && managed_connection($id) === $connection) {
            clear_managed_snapshot($id);
            set_sync_status($id, 'managed_reconnect');
            account_redirect('managed_result', $id);
        }
        if ($status === 200 && managed_connection($id) === $connection) {
            if (($result['status'] ?? '') !== 'active') {
                clear_managed_snapshot($id);
                $connection['state'] = managed_scheduled($connection) ? 'billing_hold' : 'awaiting_payment';
                update_option(managed_option($id), $connection, false);
                set_sync_status($id, 'managed_payment_required');
                account_redirect('managed_result', $id);
            }
            $connection['state'] = 'connected';
            update_option(managed_option($id), $connection, false);
            retrieve_managed($id, $connection);
            account_redirect('managed_result', $id);
        }
        set_sync_status($id, 'managed_billing_check');
        account_redirect('managed_result', $id);
    }
    account_redirect('managed_failed', $id);
});

function managed_button(string $action, string $label): void {
    $billing = in_array($action, ['checkout', 'portal'], true);
    $skip_validation = in_array($action, ['finish', 'disconnect', 'portal'], true);
    printf('<button type="submit" name="connection_action" value="%s" class="button"%s%s>%s</button> ',
        esc_attr($action), $billing ? ' formtarget="_blank"' : '', $skip_validation ? ' formnovalidate' : '', esc_html($label));
}

function managed_subscription_confirmed(array $connection): bool {
    return ($connection['version'] ?? 0) === 2 && ($connection['state'] ?? '') === 'connected';
}

function managed_scheduled(array $connection): bool {
    return ($connection['version'] ?? 0) === 2 && in_array($connection['state'] ?? '', ['connected', 'billing_pending', 'billing_hold'], true);
}

function managed_profile_status(int $id, array $connection): array {
    $row = managed_rating($id, $connection);
    $sync = get_option('mj_review_mosaic_sync_' . $id, []);
    $code = $sync['code'] ?? '';
    if (($connection['origin'] ?? '') !== managed_origin()) {
        $code = 'managed_origin_changed';
    } elseif (($connection['state'] ?? '') === 'billing_hold' && in_array($code, ['', 'success', 'managed_already_checked'], true)) {
        $code = 'managed_payment_required';
    } elseif (!$row && in_array($code, ['success', 'managed_already_checked'], true)) {
        $code = 'managed_snapshot_expired';
    }
    if ($code === '') {
        return ['info', '', $row];
    }
    if ($code === 'managed_rating_pending') {
        return ['info', sync_status($id, $code), $row];
    }
    $success = $row && in_array($code, ['success', 'managed_already_checked'], true);
    return [$success ? 'success' : 'error', sync_status($id, $code), $row];
}

function managed_settings(int $id, ?array $profile_status = null): void {
    $connection = managed_connection($id);
    if (!$connection && (managed_origin() === '' || account_key() === '')) {
        return;
    }
    $state = $connection['state'] ?? '';
    $legacy = $connection && ($connection['version'] ?? 0) !== 2;
    if ($connection && !$legacy) {
        [$level, $message, $row] = $profile_status ?? managed_profile_status($id, $connection);
        echo '<div class="notice inline mj-location-status notice-' . esc_attr($level) . '">';
        if ($message !== '') {
            echo '<p class="mj-location-result" role="status"><span aria-hidden="true">' .
                esc_html(profile_status_icon($level)) . '</span> ' . esc_html($message) . '</p>';
        }
        echo '<p><strong>' . esc_html($connection['title'] ?? '') . '</strong>';
        if (($connection['address'] ?? '') !== '') {
            echo '<br>' . esc_html($connection['address']);
        }
        echo '</p>';
        if ($row) {
            rating_facts($row);
        }
        echo '</div>';
    }
    form_open('mjrm_managed_connection', 'mj-managed-' . $id, 'mjrm_managed_connection_' . $id);
    echo '<input type="hidden" name="profile_id" value="' . esc_attr($id) . '">';
    if (!$legacy && $state !== 'connected') {
        echo '<p><a target="_blank" rel="noopener noreferrer" href="https://www.medijan.de/agb/">' . esc_html__('Terms of service', 'medijan-reviews-mosaic-for-google') .
            '</a> · <a target="_blank" rel="noopener noreferrer" href="https://www.medijan.de/datenschutzerklaerung/">' . esc_html__('Privacy notice', 'medijan-reviews-mosaic-for-google') . '</a></p>';
    }
    if ($legacy) {
        echo '<p>' . esc_html__('Remove the previous test connection before setting up automatic updates.', 'medijan-reviews-mosaic-for-google') . '</p>';
        managed_button('disconnect', __('Remove connection', 'medijan-reviews-mosaic-for-google'));
    } elseif ($state === '') {
        printf('<p><label for="mj-maps-%1$s">%2$s</label> · <a href="%3$s">%4$s</a><br><input id="mj-maps-%1$s" name="map_url" type="url" maxlength="2048" class="regular-text" required></p>',
            esc_attr($id), esc_html__('Public Google Maps link', 'medijan-reviews-mosaic-for-google'),
            esc_url('https://wordpress.org/plugins/medijan-reviews-mosaic-for-google/#installation'),
            esc_html__('How to get the Google Maps link', 'medijan-reviews-mosaic-for-google'));
        echo '<p><label><input type="checkbox" name="service_consent" value="1" required> ' .
            esc_html__('Send the link to the medijan service to find this location. Automatic updates are optional and cost €5 per month per location.', 'medijan-reviews-mosaic-for-google') . '</label></p>';
        managed_button('start', __('Find location', 'medijan-reviews-mosaic-for-google'));
    } else {
        if ($state !== 'connected') {
            echo '<p><label><input type="checkbox" required name="business_confirmation" value="b2b-v1"> ' .
                esc_html__('I confirm that I am authorised to order for a business, my own professional activity or an eligible public-sector entity. I am not ordering as a consumer.', 'medijan-reviews-mosaic-for-google') . '</label></p><p class="description">' . esc_html__('Enter your business name and billing address at Stripe. A VAT ID is optional where available.', 'medijan-reviews-mosaic-for-google') . '</p>';
            managed_button('checkout', __('Confirm location and go to checkout (€5/month, new tab)', 'medijan-reviews-mosaic-for-google'));
        }
        managed_button('finish', __('Check subscription', 'medijan-reviews-mosaic-for-google'));
        managed_button('portal', __('Manage or cancel subscription (new tab)', 'medijan-reviews-mosaic-for-google'));
        managed_button('disconnect', __('Remove connection', 'medijan-reviews-mosaic-for-google'));
    }
    echo '</form>';
}
