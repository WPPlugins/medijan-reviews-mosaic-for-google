<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

function shortcode_display_key(int $id): string {
    return 'mj_review_mosaic_shortcode_display_' . $id;
}

function global_display_sizes(): array {
    return [
        'logoSize' => bounded_size(get_option('mjrm_logo_size'), 32, 12, 160),
        'starSize' => bounded_size(get_option('mjrm_star_size'), 18, 10, 72),
    ];
}

function shortcode_display_options(int $id, bool $translate = false): array {
    $global = normalize_badge_colours((array) get_option(shortcode_display_key(0), []));
    if ($translate) {
        $global = translated_display($global, 'display.0');
    }
    if (!$id) {
        return $global;
    }
    return profile_display_options($id, $global, null, $translate);
}

function profile_display_options(int $id, array $global, ?int $slot = null, bool $translate = false): array {
    $profile = normalize_badge_colours((array) get_option(shortcode_display_key($id), []));
    $slot = $slot ?? (int) ($profile['profileTemplateSlot'] ?? -1);
    unset($global['profileUrl'], $global['profileUrlInternal']);
    if ($slot >= 0) {
        $template = $slot ? (saved_templates()[$slot]['display'] ?? []) : [];
        unset($template['profileUrl'], $template['profileUrlInternal']);
        return $template && $translate ? translated_template_display($slot, $template) : ($template ?: $global);
    }
    if ($translate) {
        $profile = translated_display($profile, 'display.' . $id);
    }
    if (!empty($profile['profileTemplateCopy'])) {
        return $profile;
    }
    return merge_display_options($global, $profile);
}

function merge_display_options(array $base, array $overrides): array {
    $display = array_replace($base, $overrides);
    foreach (['tablet', 'mobile'] as $device) {
        if (isset($base['responsive'][$device]) || isset($overrides['responsive'][$device])) {
            $display['responsive'][$device] = array_replace($base['responsive'][$device] ?? [], $overrides['responsive'][$device] ?? []);
        }
    }
    if (isset($base['visibility']) || isset($overrides['visibility'])) {
        $display['visibility'] = array_replace($base['visibility'] ?? [], $overrides['visibility'] ?? []);
    }
    return $display;
}

function shortcode_display_schema(): array {
    $block = \WP_Block_Type_Registry::get_instance()->get_registered('mjrm/google-reviews');
    return $block->attributes ?? [];
}

require_once __DIR__ . '/display-settings.php';
require_once __DIR__ . '/template-settings.php';

function save_shortcode_display(int $id, string $input): void {
    $source = strlen($input) <= 40000 ? json_decode($input, true, 8) : null;
    if (!is_array($source)) {
        return;
    }

    $schema = shortcode_display_schema();
    foreach (['useManualRatings', 'manualCount', 'manualRating', 'profileId', 'editorViewport', 'previewDate', 'previewMapsText', 'responsive'] as $key) {
        unset($schema[$key]);
    }
    $display = sanitize_shortcode_properties($source, $schema);
    $responsive_keys = array_flip(['layoutType', 'columns', 'flow', 'wrap', 'keepPartsTogether', 'cross', 'justify',
        'blockAlign', 'textAlign', 'ratingLineHeight', 'ratingBold', 'ratingItalic', 'countLineHeight', 'countBold', 'countItalic', 'sourceLineHeight', 'sourceBold', 'sourceItalic', 'dateLineHeight', 'dateBold', 'dateItalic', 'reviewLineHeight', 'reviewBold', 'reviewItalic', 'trademarkLineHeight', 'trademarkBold', 'trademarkItalic', 'mapsLineHeight', 'mapsBold', 'mapsItalic', 'lineBreaks', 'containerMargin', 'containerPadding', 'containerMarginTop', 'containerMarginRight', 'containerMarginBottom', 'containerMarginLeft', 'containerPaddingTop', 'containerPaddingRight', 'containerPaddingBottom', 'containerPaddingLeft', 'fullWidth', 'gap', 'logoSize', 'starSize', 'logoMarginTop', 'logoMarginRight', 'logoMarginBottom', 'logoMarginLeft', 'starMarginTop', 'starMarginRight', 'starMarginBottom', 'starMarginLeft', 'fontSize', 'uniformFontSize', 'font', 'customFontFamily',
        'badgeBackground', 'borderColor', 'borderWidth', 'borderRadius', 'starColor', 'mainTextColor', 'metaTextColor', 'ratingColor', 'countColor', 'sourceColor', 'dateColor', 'reviewColor', 'trademarkColor', 'mapsColor', 'logoColor', 'backgroundColor', 'preset']);
    foreach (['tablet', 'mobile'] as $device) {
        if (is_array($source['responsive'][$device] ?? null)) {
            $display['responsive'][$device] = sanitize_shortcode_properties($source['responsive'][$device], array_intersect_key($schema, $responsive_keys));
        }
    }
    if (isset($display['profileUrl'])) {
        $display['profileUrl'] = valid_profile_target($display['profileUrl'], !empty($display['profileUrlInternal']));
    }
    update_option(shortcode_display_key($id), $display, false);
}

function sanitize_shortcode_properties(array $input, array $schema): array {
    $output = [];
    foreach (array_intersect_key($input, $schema) as $key => $value) {
        switch ($schema[$key]['type']) {
            case 'boolean':
                if (is_bool($value)) {
                    $output[$key] = $value;
                }
                break;
            case 'number':
                if (is_int($value)) {
                    $output[$key] = preg_match('/\A(?:logo|star)Margin(?:Top|Right|Bottom|Left)\z/', $key) ? bounded_size($value, 0, -32, 32) : min(160, max(0, $value));
                }
                break;
            case 'array':
                if (is_array($value)) {
                    $output[$key] = array_values(array_unique(array_intersect(array_filter($value, 'is_string'), BLOCK_PARTS)));
                }
                break;
            case 'string':
                if (is_string($value)) {
                    $output[$key] = $key === 'starSvg' ? custom_star_svg($value) : sanitize_text_field(substr($value, 0, 2048));
                }
                break;
        }
    }
    return $output;
}

add_action('admin_post_mjrm_save_shortcode_display', static function (): void {
    account_post('mjrm_save_shortcode_display');
    $action = post_text('mjrm_display_action');
    // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- account_post verifies the nonce and the individual fields are validated below.
    $input = isset($_POST['mjrm_display']) && is_array($_POST['mjrm_display']) ? wp_unslash($_POST['mjrm_display']) : [];
    $display = parse_display_form($input);
    if ($action === 'overwrite' || $action === 'create') {
        save_template_capture($display, $action === 'create');
    }
    $url_input = post_text('profile_url');
    $internal = post_text('profile_url_internal') === '1';
    $url = valid_profile_target($url_input, $internal);
    if ($url_input !== '' && $url === '') {
        global_settings_redirect('link_invalid');
    }
    if ($action !== 'publish') {
        update_option('mj_review_mosaic_global_draft', ['display' => $display, 'url' => $url, 'internal' => $internal], false);
        global_settings_redirect('draft_saved');
    }
    update_option('mjrm_profile_url', $url, false);
    update_option('mjrm_profile_internal', $internal ? '1' : '0', false);
    update_option(shortcode_display_key(0), $display, false);
    delete_option('mj_review_mosaic_global_draft');
    global_settings_redirect('logo_saved');
});
