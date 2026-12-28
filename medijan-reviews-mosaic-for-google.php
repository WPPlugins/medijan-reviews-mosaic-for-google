<?php
/**
 * Plugin Name: medijan Reviews Mosaic for Google
 * Description: Display local review ratings using a responsive Gutenberg block and profile-specific shortcodes.
 * Version: 4.23.2
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: medijan
 * Author URI: https://www.medijan.de/
 * Text Domain: medijan-reviews-mosaic-for-google
 * License: GPL-2.0-or-later
 */

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

// A renamed plugin can be installed next to its predecessor.
if (defined(__NAMESPACE__ . '\\VERSION')) {
    register_activation_hook(__FILE__, static function (): void {
        wp_die(esc_html__('Deactivate the previous version of Reviews Mosaic before activating this version. Keep its data.', 'medijan-reviews-mosaic-for-google'));
    });
    return;
}

const PLUGIN_FILE = __FILE__;
require_once __DIR__ . '/plugin.php';
