<?php
namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/upgrade.php';
const VERSION = '4.23.2';
const CRON = 'mj_review_mosaic_daily';
const SNAPSHOT_TTL = 2 * DAY_IN_SECONDS;
const DEFAULT_STAR_COLOR = '#b07812';

function text_colors(): array {
    return [
        'main' => ['attribute' => 'mainTextColor', 'label' => __('Rating and count colour', 'medijan-reviews-mosaic-for-google'), 'picker' => '#1f2937'],
        'meta' => ['attribute' => 'metaTextColor', 'label' => __('Source, date and trademark colour', 'medijan-reviews-mosaic-for-google'), 'picker' => '#4b5563'],
    ];
}

function default_trademark_notice(): string {
    return __('Google is a trademark of Google LLC.', 'medijan-reviews-mosaic-for-google');
}

require_once __DIR__ . '/accounts.php';
require_once __DIR__ . '/managed-sync.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/removal-settings.php';
require_once __DIR__ . '/profile-link.php';
require_once __DIR__ . '/star-symbol.php';
require_once __DIR__ . '/multilingual.php';
require_once __DIR__ . '/block.php';
require_once __DIR__ . '/shortcode-display.php';

function migrate_snapshots(): void {
    if (get_option('mj_review_mosaic_snapshot_storage') === 'options') {
        return;
    }

    if (get_option('gbw_schema_version') === '2') {
        global $wpdb;
        $table = $wpdb->prefix . 'gbw_ratings';
        $previous = $wpdb->suppress_errors(true);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time compatibility import from the old plugin table. The Options API cannot read that table.
        $rows = $wpdb->get_results($wpdb->prepare('SELECT source, place_id, rating, review_count, updated_at FROM %i WHERE source = %s OR updated_at > %s', $table, 'manual', cutoff()), ARRAY_A);
        $error = $wpdb->last_error;
        $wpdb->suppress_errors($previous);
        if ($error !== '') {
            return;
        }
        foreach ($rows as $row) {
            $source = $row['source'];
            if ($source !== 'manual' && $source !== 'profile' && !preg_match('/\Ap[1-9][0-9]{0,8}\z/', $source)) {
                continue;
            }
            unset($row['source']);
            $name = snapshot_option($source);
            if (!add_option($name, $row, '', false) && get_option($name, null) === null) {
                return;
            }
        }
    }

    update_option('mj_review_mosaic_snapshot_storage', 'options', true);
}

function activate(): void {
    migrate_legacy_settings();
    migrate_snapshots();
    wp_clear_scheduled_hook('gbw_daily_refresh');
    if (!wp_next_scheduled(CRON)) {
        wp_schedule_event(time(), 'daily', CRON);
    }
}

add_action('init', __NAMESPACE__ . '\migrate_legacy_settings', 0);
add_action('init', __NAMESPACE__ . '\migrate_snapshots', 1);

register_activation_hook(PLUGIN_FILE, __NAMESPACE__ . '\\activate');
register_deactivation_hook(PLUGIN_FILE, static function (): void {
    wp_clear_scheduled_hook(CRON);
    wp_unschedule_hook(ACCOUNT_CRON);
    foreach (array_keys(review_accounts()) as $id) {
        clear_managed_snapshot((int) $id);
    }
    wp_unschedule_hook(MANAGED_RETRY);
    wp_unschedule_hook(MANAGED_EXPIRY);
});
add_action(CRON, __NAMESPACE__ . '\\refresh');

function config(string $name): string {
    $managed = 'GBW_ADMIN_' . $name;
    $value = defined($managed) ? constant($managed) : (defined($name) ? constant($name) : getenv($name));
    return is_string($value) ? trim($value) : '';
}

function licensed_sync(): bool {
    $managed = 'GBW_ADMIN_GBW_PROFILE_PUBLIC_USE_AUTHORIZED';
    return defined($managed)
        ? constant($managed) === true
        : defined('GBW_PROFILE_PUBLIC_USE_AUTHORIZED') && GBW_PROFILE_PUBLIC_USE_AUTHORIZED === true;
}

function snapshot_option(string $source): string {
    return 'mj_review_mosaic_snapshot_' . $source;
}

function store(string $source, ?float $rating, int $count, string $location = '', ?string $fetched = null): bool {
    $name = snapshot_option($source);
    $value = [
        'place_id' => $location,
        'rating' => $rating,
        'review_count' => $count,
        'updated_at' => $fetched ?? current_time('mysql', true),
    ];
    return update_option($name, $value, false) || get_option($name) === $value;
}

function snapshot(string $source): ?object {
    $row = get_option(snapshot_option($source), false);
    if (!is_array($row)) {
        return null;
    }
    if ($source === 'profile' && ($row['place_id'] !== location() || $row['updated_at'] <= cutoff())) {
        return null;
    }
    return (object) ($row + ['source' => $source]);
}

function delete_snapshot(string $source): void {
    delete_option(snapshot_option($source));
}

function location(): string {
    return config('GBW_PROFILE_LOCATION');
}

function cutoff(): string {
    return gmdate('Y-m-d H:i:s', time() - SNAPSHOT_TTL);
}

function refresh(): void {
    $accounts = review_accounts();
    foreach (array_merge([0], array_keys($accounts)) as $id) {
        $source = account_source((int) $id);
        $row = get_option(snapshot_option($source), false);
        if (is_array($row) && $row['updated_at'] <= cutoff()) {
            delete_snapshot($source);
        }
    }

    if (licensed_sync()) {
        sync_profile(0);
    } else {
        delete_snapshot('profile');
    }
    foreach ($accounts as $id => $account) {
        $connection = managed_connection((int) $id);
        if (snapshot(managed_source((int) $id)) && !managed_rating((int) $id, $connection)) {
            clear_managed_snapshot((int) $id);
        }
        if (managed_scheduled($connection) || (!$connection && !empty($account['enabled']) && profile_source($account, []) === 'google')) {
            wp_schedule_single_event(time(), ACCOUNT_CRON, [(int) $id]);
        }
    }
}

function sync_profile(int $id): void {
    $connection = $id > 0 ? managed_connection($id) : [];
    if (managed_scheduled($connection)) {
        retrieve_managed($id, $connection);
        return;
    }

    $account = $id > 0 ? (review_accounts()[$id] ?? []) : [
        'enabled' => licensed_sync(),
        'location' => location(),
        'client_id' => config('GBW_PROFILE_CLIENT_ID'),
        'client_secret' => config('GBW_PROFILE_CLIENT_SECRET'),
        'refresh_token' => config('GBW_PROFILE_REFRESH_TOKEN'),
    ];
    if (empty($account['enabled']) || ($id && profile_source($account, $connection) !== 'google')) {
        return;
    }

    $location = $account['location'];
    $client_id = $account['client_id'];
    $client_secret = $id > 0 ? account_secret($account['client_secret'], $id, 'secret') : $account['client_secret'];
    $refresh_token = $id > 0 ? account_secret($account['refresh_token'], $id, 'token') : $account['refresh_token'];
    if (!valid_location($location) || $client_id === '' || $client_secret === '' || $refresh_token === '') {
        set_sync_status($id, 'credentials');
        return;
    }

    $oauth = wp_remote_post('https://oauth2.googleapis.com/token', [
        'timeout' => 8,
        'redirection' => 0,
        'limit_response_size' => 16384,
        'body' => [
            'grant_type' => 'refresh_token',
            'client_id' => $client_id,
            'client_secret' => $client_secret,
            'refresh_token' => $refresh_token,
        ],
    ]);
    $oauth_data = google_json($oauth, $id, 'oauth');
    if ($oauth_data === null) {
        return;
    }
    $access_token = $oauth_data['access_token'] ?? null;
    if (!is_string($access_token) || !preg_match('#\A[A-Za-z0-9._~+=/-]+\z#', $access_token)) {
        set_sync_status($id, 'oauth_token');
        return;
    }

    $url = add_query_arg([
        'pageSize' => 1,
        'fields' => 'averageRating,totalReviewCount',
    ], 'https://mybusiness.googleapis.com/v4/' . $location . '/reviews');
    $response = wp_remote_get($url, [
        'timeout' => 8,
        'redirection' => 0,
        'limit_response_size' => 32768,
        'headers' => ['Authorization' => 'Bearer ' . $access_token],
    ]);
    $data = google_json($response, $id, 'api');
    if ($data === null) {
        return;
    }

    // Google can omit default values from successful JSON responses.
    $count = $data['totalReviewCount'] ?? 0;
    $rating = $data['averageRating'] ?? null;
    if (!is_int($count) || $count < 0 ||
        ($count > 0 && ((!is_int($rating) && !is_float($rating)) || $rating < 1 || $rating > 5)) ||
        ($count === 0 && $rating !== null && $rating !== 0 && $rating !== 0.0)) {
        set_sync_status($id, 'response');
        return;
    }

    if ($id > 0 && (managed_connection($id) || (review_accounts()[$id] ?? null) !== $account)) {
        return;
    }

    $saved = store(account_source($id), $count > 0 ? (float) $rating : null, $count, $location);
    set_sync_status($id, $saved ? 'success' : 'store');
}

function google_json($response, int $id, string $service): ?array {
    $status = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
    if ($status !== 200) {
        // Never persist response bodies, descriptions or unknown OAuth error values.
        if ($service === 'oauth' && in_array($status, [400, 401, 403], true)) {
            $body = json_decode(wp_remote_retrieve_body($response), true, 8);
            $error = $body['error'] ?? null;
            if (in_array($error, ['invalid_grant', 'invalid_client', 'deleted_client', 'unauthorized_client', 'invalid_request', 'invalid_scope', 'access_denied'], true)) {
                $service = 'oauth_' . $error;
            }
        }
        set_sync_status($id, $service, $status);
        return null;
    }

    $data = json_decode(wp_remote_retrieve_body($response));
    if (!is_object($data)) {
        set_sync_status($id, 'response');
        return null;
    }
    return (array) $data;
}

function logo_slots(): array {
    return [
        'google-g' => ['ratio' => '1', 'label' => __('Square logo', 'medijan-reviews-mosaic-for-google')],
        'google-wordmark' => ['ratio' => '1.82857143', 'label' => __('Wide logo', 'medijan-reviews-mosaic-for-google')],
        'custom-logo' => ['ratio' => '1', 'label' => __('Custom logo', 'medijan-reviews-mosaic-for-google')],
    ];
}

function local_logo_attachment(int $id): ?array {
    $mime = get_post_mime_type($id);
    if (!$id || get_post_type($id) !== 'attachment' ||
        !in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'], true)) {
        return null;
    }
    $url = wp_get_attachment_url($id);
    $parts = $url ? wp_parse_url($url) : false;
    $home = wp_parse_url(home_url('/'));
    $same_host = $parts && strcasecmp($parts['host'] ?? '', $home['host'] ?? '') === 0;
    $same_port = ($parts['port'] ?? null) === ($home['port'] ?? null);
    $same_scheme = ($parts['scheme'] ?? '') === ($home['scheme'] ?? '');
    $upgrade = ($parts['scheme'] ?? '') === 'http' && ($home['scheme'] ?? '') === 'https' && !isset($parts['port'], $home['port']);
    $alt = (string) get_post_meta($id, '_wp_attachment_image_alt', true);

    if ($same_host && $same_port && ($same_scheme || $upgrade) && !isset($parts['user']) && !isset($parts['pass'])) {
        return ['src' => $upgrade ? set_url_scheme($url, 'https') : $url, 'alt' => $alt, 'inline' => false];
    }

    // Use SVG only as an image from the local Media Library.
    if ($mime === 'image/svg+xml') {
        return null;
    }

    // Some media plugins rewrite attachment URLs even when the file is still stored locally.
    $uploads = wp_get_upload_dir();
    $root = realpath($uploads['basedir']);
    $file = get_attached_file($id, true);
    $path = $file ? realpath($file) : false;
    if (!$root || !$path || strpos($path, $root . DIRECTORY_SEPARATOR) !== 0 || !is_readable($path) ||
        !is_file($path) || filesize($path) > 524288 || wp_get_image_mime($path) !== get_post_mime_type($id)) {
        return null;
    }
    $data = file_get_contents($path);
    return $data === false ? null : [
        'src' => 'data:' . get_post_mime_type($id) . ';base64,' . base64_encode($data),
        'alt' => $alt,
        'inline' => true,
    ];
}

function logo_choices(): array {
    $choices = ['none' => __('No logo', 'medijan-reviews-mosaic-for-google'), 0 => __('Google as text', 'medijan-reviews-mosaic-for-google')];
    $assigned = (array) get_option('mj_review_mosaic_logo_slots', []);
    foreach (logo_slots() as $id => $slot) {
        $choices[$id] = $slot['label'];
        if (!local_logo_attachment((int) ($assigned[$id] ?? 0))) {
            /* translators: %s: logo slot name. */
            $choices[$id] = sprintf(__('%s (placeholder until an image is linked)', 'medijan-reviews-mosaic-for-google'), $slot['label']);
        }
    }
    $authorized = defined('MJ_REVIEW_MOSAIC_LOGO_AUTHORIZED') ? MJ_REVIEW_MOSAIC_LOGO_AUTHORIZED :
        (defined('GBW_GOOGLE_LOGO_AUTHORIZED') && GBW_GOOGLE_LOGO_AUTHORIZED);
    $logos = defined('MJ_REVIEW_MOSAIC_LOGOS') ? MJ_REVIEW_MOSAIC_LOGOS :
        (defined('GBW_GOOGLE_LOGOS') ? GBW_GOOGLE_LOGOS : []);
    if ($authorized !== true || !is_array($logos)) {
        return $choices;
    }

    foreach ($logos as $id => $label) {
        if (is_int($id) && $id > 0 && is_string($label) && $label !== '') {
            $choices[$id] = $label;
        }
    }
    return $choices;
}

function trademark_notice(): string {
    $notice = get_option('mjrm_trademark_notice', default_trademark_notice());
    return is_string($notice) && trim($notice) !== '' ? badge_translation('global.trademarkNotice', $notice) : default_trademark_notice();
}

function trademark_notice_visible(): bool {
    return (bool) get_option('mjrm_show_trademark_notice', true);
}

function google_logo(string $id, string $notice = '', ?bool $visible = null, string $link = '', string $link_label = ''): string {
    if ($id === 'none' || !isset(logo_choices()[$id])) {
        return '';
    }

    if ($id === '0') {
        $logo = '<span class="mj-google-text" style="font-size:var(--mj-logo-size,32px);line-height:1">Google</span>';
    } else {
        $slots = logo_slots();
        $assigned = (array) get_option('mj_review_mosaic_logo_slots', []);
        $attachment = local_logo_attachment(isset($slots[$id]) ? (int) ($assigned[$id] ?? 0) : (int) $id);
        $size = 'var(--mj-logo-size,32px)';
        if ($attachment) {
            $logo = '<img alt="' . esc_attr($attachment['alt']) . '" decoding="async" style="display:inline-block;vertical-align:middle;height:' .
                $size . ';width:auto;max-width:100%;object-fit:contain" src="' . ($attachment['inline'] ? esc_attr($attachment['src']) : esc_url($attachment['src'])) . '">';
        } elseif (isset($slots[$id])) {
            $logo = '<span class="mj-logo-placeholder" aria-hidden="true" style="box-sizing:border-box;display:inline-block;vertical-align:middle;height:' .
                $size . ';width:calc(' . $size . ' * ' . esc_attr($slots[$id]['ratio']) . ');max-width:100%;border:1px dashed currentColor;border-radius:3px;opacity:.5"></span>';
        } else {
            return '';
        }
    }
    if ($link !== '') {
        $logo = link_profile($logo, '', $link, $link_label);
    }
    if ($visible ?? trademark_notice_visible()) {
        $logo .= ' <small class="mj-trademark-notice" style="color:var(--mj-trademark-color,var(--mj-meta-color,inherit));font-size:var(--mj-trademark-font-size,smaller);line-height:var(--mj-trademark-line-height,inherit);font-weight:var(--mj-trademark-font-weight,inherit);font-style:var(--mj-trademark-font-style,inherit)">' .
            esc_html(trim($notice) !== '' ? $notice : trademark_notice()) . '</small>';
    }
    return $logo;
}

function star_color(): string {
    return sanitize_hex_color(get_option('mjrm_star_color', DEFAULT_STAR_COLOR)) ?: DEFAULT_STAR_COLOR;
}

function bounded_size($value, int $default, int $minimum, int $maximum): int {
    return is_numeric($value) ? max($minimum, min($maximum, (int) $value)) : $default;
}

function stars(float $rating, string $mode = '', ?string $custom = null): string {
    $shape = star_symbol(
        $mode !== '' ? $mode : (string) get_option('mjrm_star_symbol', 'standard'),
        $custom ?? (string) get_option('mjrm_star_svg', '')
    );
    $output = '<span class="mj-stars" aria-hidden="true" style="display:inline-flex;flex-shrink:0;gap:.08em;color:var(--mj-star-color,' .
        esc_attr(star_color()) . ');vertical-align:middle">';
    for ($index = 0; $index < 5; $index++) {
        $fill = (int) round(100 * max(0, min(1, $rating - $index)));
        $output .= '<span style="display:inline-block;position:relative;width:var(--mj-star-size,18px);aspect-ratio:1">' .
            '<span class="mj-star-shape" style="display:block;opacity:.25;width:100%;height:100%">' . $shape . '</span>' .
            '<span class="mj-star-fill mj-star-shape" style="position:absolute;inset:0;clip-path:inset(0 ' .
            (100 - $fill) . '% 0 0)">' . $shape . '</span></span>';
    }
    return $output . '</span>';
}

function current_rating(int $id = 0): ?object {
    if ($id > 0) {
        return account_rating($id);
    }
    return (licensed_sync() ? snapshot('profile') : null) ?? snapshot('manual');
}

function text_color(string $group): string {
    return sanitize_hex_color(get_option('mjrm_' . $group . '_text_color', '')) ?: '';
}

function text_color_variables(array $attributes = []): string {
    $variables = '';
    foreach (text_colors() as $group => $definition) {
        $override = $attributes[$definition['attribute']] ?? '';
        $value = (is_string($override) ? sanitize_hex_color($override) : '') ?: text_color($group);
        if ($value !== '') {
            $variables .= '--mj-' . $group . '-color:' . $value . ';';
        }
    }
    return $variables;
}

add_action('init', static function (): void {
    $callback = __NAMESPACE__ . '\shortcode';
    add_shortcode('mjrm_google_reviews', $callback);
    $ids = array_keys(profile_records());
    foreach ($ids as $id) {
        add_shortcode('mjrm_google_reviews_' . $id, $callback);
    }
    // Only upgraded sites need these aliases. Never replace another plugin's tag.
    if (has_legacy_content()) {
        foreach (['mj_google_reviews', 'google_bewertungen'] as $alias) {
            foreach (array_merge([''], $ids) as $id) {
                $tag = $alias . ($id === '' ? '' : '_' . $id);
                if (!shortcode_exists($tag)) {
                    add_shortcode($tag, $callback);
                }
            }
        }
    }
}, 20);

function shortcode($attributes = [], ?string $content = null, string $tag = ''): string {
    $id = is_array($attributes) && isset($attributes['id']) ? account_id($attributes['id']) : 0;
    if (preg_match('/_(\d+)$/', $tag, $matches)) {
        $id = account_id($matches[1]);
    }
    $display = shortcode_display_options($id, true);
    $selected = is_array($attributes) ? ($attributes['template'] ?? '') : '';
    if (is_string($selected) && $selected !== '') {
        $display = selected_template_display($display, $selected);
    }
    return render_rating_block(array_replace(global_display_sizes(), $display, ['profileId' => (string) $id]));
}

add_filter('plugin_action_links_' . plugin_basename(PLUGIN_FILE), static function (array $links): array {
    if (!current_user_can('manage_options')) {
        return $links;
    }

    $url = admin_url('options-general.php?page=mjrm-review-mosaic');
    return ['settings' => '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'medijan-reviews-mosaic-for-google') . '</a>'] + $links;
});

add_action('admin_menu', static function (): void {
    $page = add_options_page(
        __('medijan Reviews Mosaic for Google', 'medijan-reviews-mosaic-for-google'),
        __('medijan Reviews Mosaic for Google', 'medijan-reviews-mosaic-for-google'),
        'manage_options',
        'mjrm-review-mosaic',
        __NAMESPACE__ . '\\settings'
    );
    if ($page) {
        add_action('admin_enqueue_scripts', static function (string $hook) use ($page): void {
            if ($hook === $page) {
                wp_enqueue_media();
                wp_enqueue_style('mjrm-review-mosaic-settings', plugins_url('assets/settings.css', PLUGIN_FILE), [], VERSION);
                wp_enqueue_style('wp-components');
                wp_enqueue_script('mjrm-profile-preview', plugins_url('assets/profile-preview.js', PLUGIN_FILE), ['wp-i18n', 'wp-element', 'wp-components'], VERSION, true);
                wp_localize_script('mjrm-profile-preview', 'mjrmAdminPalette', ['colours' => badge_colour_palette()]);
                wp_set_script_translations('mjrm-profile-preview', 'medijan-reviews-mosaic-for-google');
            }
        });
    }
});

add_action('admin_post_mjrm_save_manual', __NAMESPACE__ . '\\save_manual');
function save_manual(): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'medijan-reviews-mosaic-for-google'), '', ['response' => 403]);
    }
    check_admin_referer('mjrm_save_manual');

    $count = filter_var(post_text('count'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $rating = parse_rating(post_text('rating'));
    if ($count === false || ($count > 0 && $rating === null)) {
        $notice = 'invalid';
    } else {
        $notice = store('manual', $count > 0 ? (float) $rating : null, $count) ? 'saved' : 'error';
    }

    global_settings_redirect($notice);
}

function global_settings_redirect(string $notice): void {
    wp_safe_redirect(add_query_arg(['page' => 'mjrm-review-mosaic', 'mjrm_notice' => $notice], admin_url('options-general.php')) . '#mj-global-settings');
    exit;
}

