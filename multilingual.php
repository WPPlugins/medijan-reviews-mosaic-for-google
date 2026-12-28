<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

const STRING_GROUP = 'Reviews Mosaic for Google';
const BADGE_TEXT_KEYS = [
    'ratingText', 'countText', 'sourceText', 'dateText', 'reviewText',
    'mapsText', 'trademarkNotice', 'profileLinkLabel',
];

function register_badge_string(string $name, $value): void {
    if (!is_string($value) || trim($value) === '' || in_array($value, ['{rating}', '{count}', '{date}'], true)) {
        return;
    }
    // Polylang also implements WPML compatibility hooks. Register only once.
    if (function_exists('pll_register_string')) {
        pll_register_string($name, $value, STRING_GROUP);
    } else {
        do_action('wpml_register_single_string', STRING_GROUP, $name, $value); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public WPML String Translation API.
    }
}

function register_display_strings(string $scope, array $display): void {
    foreach (BADGE_TEXT_KEYS as $key) {
        register_badge_string($scope . '.' . $key, $display[$key] ?? '');
    }
}

function register_badge_strings(): void {
    if (!function_exists('pll_register_string') && !has_action('wpml_register_single_string')) {
        return;
    }
    // Read only persisted overrides. Bundled defaults already use gettext.
    foreach ((array) get_option('mj_review_mosaic_templates', []) as $slot => $record) {
        $scope = 'template.' . template_key((int) $slot);
        register_badge_string($scope . '.name', $record['name'] ?? '');
        register_display_strings($scope, (array) ($record['display'] ?? []));
    }
    foreach (array_merge([0], array_keys(review_accounts())) as $id) {
        register_display_strings('display.' . $id, (array) get_option(shortcode_display_key($id), []));
    }
    register_badge_string('global.trademarkNotice', get_option('mjrm_trademark_notice', ''));
}
add_action('admin_init', __NAMESPACE__ . '\\register_badge_strings', 20);

function badge_translation(string $name, string $source): string {
    if ($source === '' || in_array($source, ['{rating}', '{count}', '{date}'], true)) {
        return $source;
    }
    $text = function_exists('pll__') ? pll__($source)
        : apply_filters('wpml_translate_single_string', $source, STRING_GROUP, $name); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public WPML String Translation API.
    if (!is_string($text) || trim($text) === '' || $text === $source) {
        return $source;
    }
    foreach (['{rating}', '{count}', '{date}'] as $token) {
        if (substr_count($source, $token) !== substr_count($text, $token)) {
            return $source;
        }
    }
    return $text;
}

function translated_display(array $display, string $scope): array {
    foreach (BADGE_TEXT_KEYS as $key) {
        if (isset($display[$key]) && is_string($display[$key])) {
            $display[$key] = badge_translation($scope . '.' . $key, $display[$key]);
        }
    }
    return $display;
}

function translated_template_display(int $slot, array $display): array {
    $saved = get_option('mj_review_mosaic_templates', []);
    return isset($saved[$slot]['display']) ? translated_display($display, 'template.' . template_key($slot)) : $display;
}

function template_choice_label(int $slot, string $name): string {
    $saved = get_option('mj_review_mosaic_templates', []);
    return isset($saved[$slot]['name']) ? badge_translation('template.' . template_key($slot) . '.name', $name) : $name;
}
