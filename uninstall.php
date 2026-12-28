<?php
namespace Medijan\ReviewMosaic;

if (!defined('WP_UNINSTALL_PLUGIN') || WP_UNINSTALL_PLUGIN !== plugin_basename(__DIR__ . '/medijan-reviews-mosaic-for-google.php')) {
    exit;
}

require_once __DIR__ . '/removal.php';

function uninstall_site_data(): void {
    global $wpdb;
    if (get_option('mj_review_mosaic_erase_on_uninstall') !== 'yes' || removal_connections() !== []) {
        return;
    }

    // Only the former ratings table with the known plugin schema belongs to us.
    $table = $wpdb->prefix . 'gbw_ratings';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time legacy table check.
    $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
    if ($found === $table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify ownership before removing the legacy table.
        $columns = $wpdb->get_col($wpdb->prepare('SHOW COLUMNS FROM %i', $table));
        if ($columns === ['source', 'place_id', 'rating', 'review_count', 'attributions', 'updated_at']) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Explicit uninstall opt-in and verified legacy schema.
            $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table));
        }
    }

    foreach (['gbw_daily_refresh', 'mj_review_mosaic_daily', 'mj_review_mosaic_sync_profile',
        'mj_review_mosaic_retry_managed_rating', 'mj_review_mosaic_expire_managed_snapshot'] as $hook) {
        wp_unschedule_hook($hook);
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Include stale per-profile settings for deleted profiles.
    $keys = $wpdb->get_col($wpdb->prepare('SELECT option_name FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like('mj_review_mosaic_') . '%'));
    foreach ($keys as $key) {
        if (preg_match('/^mj_review_mosaic_(?:accounts|templates|logo_slots|global_draft|last_template_slot|service_site_id|snapshot_storage|snapshot_(?:manual|profile|[pm][0-9]+)|(?:sync|shortcode_display)_[0-9]+)$/D', $key)) {
            delete_option($key);
        }
    }
    if (get_option('mjrm_install_origin') === 'upgrade') {
        foreach (['gbw_logo', 'gbw_logo_size', 'gbw_main_text_color', 'gbw_meta_text_color', 'gbw_profile_internal',
            'gbw_profile_link_mode', 'gbw_profile_url', 'gbw_schema_version', 'gbw_show_trademark_notice', 'gbw_star_color',
            'gbw_star_size', 'gbw_star_svg', 'gbw_star_symbol', 'gbw_sync_status', 'gbw_trademark_notice'] as $key) {
            delete_option($key);
        }
    }
    foreach (['install_origin', 'profile_url', 'profile_internal', 'profile_link_mode', 'logo', 'logo_size',
        'main_text_color', 'meta_text_color', 'show_trademark_notice', 'star_color', 'star_size',
        'star_svg', 'star_symbol', 'trademark_notice'] as $suffix) {
        delete_option('mjrm_' . $suffix);
    }
    delete_option('mj_review_mosaic_erase_on_uninstall');
}

function uninstall_network_data(): void {
    $offset = 0;
    do {
        $sites = get_sites(['fields' => 'ids', 'number' => 100, 'offset' => $offset, 'orderby' => 'id', 'order' => 'ASC']);
        foreach ($sites as $site) {
            switch_to_blog((int) $site);
            try {
                uninstall_site_data();
            } finally {
                restore_current_blog();
            }
        }
        $offset += 100;
    } while (count($sites) === 100);
}

if (is_multisite()) {
    uninstall_network_data();
} else {
    uninstall_site_data();
}
