<?php
namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

// Keep the established mj_review_mosaic_ profile, subscription and cron keys.
// Changing the plugin basename must never create a second service identity.
function has_legacy_content(): bool {
    return get_option('mjrm_install_origin') === 'upgrade';
}

function migrate_legacy_settings(): void {
    if (get_option('mjrm_install_origin', '') !== '') {
        return;
    }
    $legacy = get_option('mj_review_mosaic_snapshot_storage') === 'options'
        || get_option('mj_review_mosaic_accounts', null) !== null
        || get_option('mj_review_mosaic_templates', null) !== null
        || get_option('gbw_schema_version') === '2';
    if ($legacy) {
        // Copy once. Keep the original values for rollback and respect newer settings.
        foreach (['profile_url', 'profile_internal', 'profile_link_mode', 'logo', 'logo_size',
            'main_text_color', 'meta_text_color', 'show_trademark_notice', 'star_color',
            'star_size', 'star_svg', 'star_symbol', 'trademark_notice'] as $suffix) {
            $value = get_option('gbw_' . $suffix, null);
            if ($value !== null && !add_option('mjrm_' . $suffix, $value, '', false)
                && get_option('mjrm_' . $suffix, null) === null) {
                return;
            }
        }
    }
    add_option('mjrm_install_origin', $legacy ? 'upgrade' : 'fresh', '', true);
}
