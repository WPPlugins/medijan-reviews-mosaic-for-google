<?php
namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

// Include orphaned records as well as profiles currently shown in Settings.
function removal_connections(): ?array {
    global $wpdb;
    $prefix = 'mj_review_mosaic_connection_';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh inventory required before destructive cleanup.
    $keys = $wpdb->get_col($wpdb->prepare('SELECT option_name FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like($prefix) . '%'));
    if ($wpdb->last_error || !is_array($keys)) {
        return null;
    }
    return array_map('intval', array_map(static function ($key) use ($prefix) {
        return substr($key, strlen($prefix));
    }, $keys));
}
