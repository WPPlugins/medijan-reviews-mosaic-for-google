<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

function badge_templates(): array {
    $defaults = bundled_template_defaults();
    return [
        'review-link' => $defaults[1]['name'],
        'compact-text' => $defaults[2]['name'],
        'link-only' => $defaults[3]['name'],
        'custom' => __('Free layout', 'medijan-reviews-mosaic-for-google'),
    ];
}

function badge_template_hidden(string $template): array {
    $hidden = [
        'review-link' => ['stars'],
        'compact-text' => ['logo', 'stars', 'review'],
        'link-only' => ['stars', 'rating', 'count', 'source', 'date'],
        'custom' => ['review'],
    ];
    return $hidden[$template] ?? [];
}

const BLOCK_PARTS = ['logo', 'stars', 'rating', 'count', 'source', 'date', 'review', 'maps'];

require_once __DIR__ . '/layout.php';

add_action('init', static function (): void {
    wp_register_script('mjrm-review-mosaic-block', plugins_url('assets/block.js', __FILE__), [
        'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-server-side-render', 'wp-i18n',
    ], VERSION, true);

    wp_register_style('mjrm-review-mosaic-editor', plugins_url('assets/editor.css', __FILE__), ['dashicons'], VERSION);
    wp_set_script_translations('mjrm-review-mosaic-block', 'medijan-reviews-mosaic-for-google');
    $template_labels = badge_templates();
    foreach (saved_templates() as $slot => $template) {
        $key = template_key($slot);
        $template_labels[$key] = template_choice_label($slot, $template['name']);
    }
    $aliases = [];
    if (has_legacy_content()) {
        foreach (['mj/google-reviews', 'gbw/google-bewertungen'] as $alias) {
            if (!\WP_Block_Type_Registry::get_instance()->is_registered($alias)) {
                $aliases[] = $alias;
            }
        }
    }
    wp_localize_script('mjrm-review-mosaic-block', 'mjrmBlockSettings', [
        'aliases' => $aliases,
        'showTrademarkNotice' => trademark_notice_visible(),
        'starColor' => star_color(),
        'mainTextColor' => text_color('main'),
        'metaTextColor' => text_color('meta'),
        'profileDisplays' => array_combine(array_keys(account_choices()), array_map(static function (int $id): array {
            return array_replace(global_display_sizes(), shortcode_display_options($id));
        }, array_keys(account_choices()))),
        'profiles' => array_map(static function ($id, $label): array {
            return ['value' => (string) $id, 'label' => $label];
        }, array_keys(account_choices()), array_values(account_choices())),
        'badgeTemplates' => $template_labels,
        'colourPalette' => badge_colour_palette(),
        'templateDisplays' => template_displays(),
        'textSizes' => badge_text_sizes(),
        'spacingSides' => spacing_sides(),
        'badgeTemplateHidden' => array_map(__NAMESPACE__ . '\\badge_template_hidden', array_combine(array_keys(badge_templates()), array_keys(badge_templates()))),
        'brandGuidelinesUrl' => 'https://partnermarketinghub.withgoogle.com/brands/google/use-cases/customer-reviews/',
        'logos' => array_map(static function ($id, $label): array {
            return ['value' => (string) $id, 'label' => $label];
        }, array_keys(logo_choices()), array_values(logo_choices())),
    ]);

    $block = register_block_type(__DIR__ . '/block.json', [
        'render_callback' => __NAMESPACE__ . '\render_rating_block',
    ]);
    foreach ($block ? $aliases : [] as $alias) {
        register_block_type($alias, [
            'api_version' => $block->api_version,
            'title' => $block->title,
            'category' => $block->category,
            'attributes' => $block->attributes,
            'supports' => ['inserter' => false, 'html' => false],
            'render_callback' => __NAMESPACE__ . '\render_rating_block',
        ]);
    }
});

function option_value($value, array $allowed, string $default): string {
    return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
}

function rating_label(array $attributes, string $key, string $default, string $token, string $value): string {
    $template = $attributes[$key] ?? $default;
    return esc_html(str_replace($token, $value, is_string($template) && $template !== '' ? $template : $default));
}

function render_rating_block(array $attributes, string $content = '', ?\WP_Block $block = null, bool $admin_preview = false): string {
    $preview = $admin_preview || (defined('REST_REQUEST') && REST_REQUEST &&
        in_array($attributes['editorViewport'] ?? '', ['desktop', 'tablet', 'mobile'], true));
    $profile_id = account_id($attributes['profileId'] ?? '0');
    // Prepared block attributes include schema defaults. Only saved attributes override the profile.
    if ($block) {
        $explicit = $block->parsed_block['attrs'] ?? [];
        $tracked = array_filter((array) ($explicit['displayOverrideKeys'] ?? []), 'is_string');
        foreach (shortcode_display_schema() as $key => $definition) {
            if (isset($explicit[$key]) && array_key_exists('default', $definition) &&
                $explicit[$key] === $definition['default'] && !in_array($key, $tracked, true)) {
                unset($explicit[$key]);
            }
        }
        foreach ($tracked as $key) {
            if (array_key_exists($key, $attributes)) {
                $explicit[$key] = $attributes[$key];
            }
        }
        foreach (['profileLinkLabel', 'profileLinkMode', 'ratingText', 'countText', 'sourceText',
            'dateText', 'reviewText', 'mapsText', 'trademarkNotice', 'customFontFamily'] as $key) {
            if (($explicit[$key] ?? null) === '') {
                unset($explicit[$key]);
            }
        }
        if (($explicit['logo'] ?? null) === 'global') {
            unset($explicit['logo']);
        }
        $selected = $explicit['badgeTemplate'] ?? '';
        $display = selected_template_display(shortcode_display_options($profile_id, true), is_string($selected) ? $selected : '');
        if (is_string($selected) && (isset(template_displays()[$selected]) || strpos($selected, 'custom-') === 0)) {
            unset($explicit['badgeTemplate']);
        }
        $attributes = merge_display_options(array_replace($attributes, global_display_sizes(), $display), normalize_badge_colours($explicit));
    }
    $template = option_value($attributes['badgeTemplate'] ?? '', array_keys(badge_templates()), 'review-link');
    $row = null;
    $manual = !empty($attributes['useManualRatings']);
    if ($manual) {
        $count = filter_var($attributes['manualCount'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $manual_rating = parse_rating($attributes['manualRating'] ?? '');
        if ($count === false || ($count > 0 && $manual_rating === null)) {
            return $preview ? '<p>' . esc_html__('Enter a whole review count and, for a positive count, a rating from 1 to 5.', 'medijan-reviews-mosaic-for-google') . '</p>' : '';
        }
        $rating = $count > 0 ? $manual_rating : 0.0;
    } else {
        $row = current_rating($profile_id);
        if ($row === null && !$preview && $template !== 'link-only') {
            return '';
        }
        $count = $row ? (int) $row->review_count : 12;
        $rating = $row ? round((float) $row->rating, 1) : 4.2;
    }
    $places = $profile_id > 0 && ($row->source ?? '') === managed_source($profile_id);
    $connection = $places ? managed_connection($profile_id) : [];
    $subscribed = $places && ($connection['state'] ?? '') === 'connected' &&
        ($connection['origin'] ?? '') === managed_origin();
    $updated = $subscribed && !empty($row->updated_at) ? strtotime($row->updated_at . ' UTC') : false;
    $maps_text = ($attributes['mapsText'] ?? '') ?: 'Google Maps';
    if ($preview) {
        $sample_date = $attributes['previewDate'] ?? '';
        if (is_string($sample_date) && preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $sample_date, $date) &&
            checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
            $updated = (new \DateTimeImmutable($sample_date, wp_timezone()))->getTimestamp();
        } elseif ($updated === false) {
            $updated = time();
        }
        $maps_text = ($attributes['previewMapsText'] ?? '') ?: $maps_text;
    }
    $logo_id = $attributes['logo'] ?? 'global';
    if ($logo_id === 'global') {
        $logo_id = (string) get_option('mjrm_logo', in_array($template, ['review-link', 'link-only'], true) ? 'google-g' : 'none');
    }

    $link_label = $attributes['profileLinkLabel'] ?? '';
    $link_mode = profile_link_mode($attributes['profileLinkMode'] ?? '');
    $local_url = trim($attributes['profileUrl'] ?? '');
    if (in_array($template, ['review-link', 'link-only'], true) && empty($attributes['profileLinkMode'])) {
        $link_mode = 'logo';
    }
    $href = $preview || $link_mode === 'none' ? '' : ($local_url === '' ? account_link($profile_id) : valid_profile_target($local_url, !empty($attributes['profileUrlInternal'])));
    $pieces = [
        'logo' => google_logo($logo_id, $attributes['trademarkNotice'] ?? '', $attributes['showTrademarkNotice'] ?? null),
        'stars' => $count > 0 ? stars($rating, $attributes['starSymbol'] ?? '',
            ($attributes['starSymbol'] ?? '') === 'custom' ? ($attributes['starSvg'] ?? '') : null) : '',
        'rating' => $count > 0 ? rating_label($attributes, 'ratingText', __('{rating} out of 5', 'medijan-reviews-mosaic-for-google'), '{rating}', number_format_i18n($rating, 1)) : '',
        'count' => rating_label($attributes, 'countText', __('{count} reviews', 'medijan-reviews-mosaic-for-google'), '{count}', number_format_i18n($count)),
        'source' => esc_html(($attributes['sourceText'] ?? '') ?: __('Reviews on Google', 'medijan-reviews-mosaic-for-google')),
        'date' => $updated === false ? '' : rating_label($attributes, 'dateText', __('As of {date}', 'medijan-reviews-mosaic-for-google'), '{date}', wp_date(get_option('date_format'), $updated)),
    ];
    if ($count === 1 && empty($attributes['countText'])) {
        $pieces['count'] = esc_html__('1 review', 'medijan-reviews-mosaic-for-google');
    }

    $order = array_intersect(array_unique(array_filter($attributes['order'] ?? BLOCK_PARTS, 'is_string')), BLOCK_PARTS);
    // Older saved orders predate these independently sortable elements.
    $order = array_values(array_unique(array_merge($order, ['review', 'maps'])));
    $hidden = isset($explicit['hidden']) ? $attributes['hidden'] : array_unique(array_merge(badge_template_hidden($template), $attributes['hidden'] ?? []));
    if (!isset($explicit['hidden'])) {
        foreach ($attributes['visibility'] ?? [] as $part => $visibility) {
            $hidden = array_diff($hidden, [$part]);
            if ($visibility === 'hide') {
                $hidden[] = $part;
            }
        }
    }
    if ($link_mode === 'logo') {
        $pieces['logo'] = link_profile($pieces['logo'], '', $href, $link_label);
    }
    if ($count > 0 && (!in_array('rating', $order, true) || in_array('rating', $hidden, true) || $pieces['rating'] === '')) {
        /* translators: %s: Localized average rating. */
        $pieces['stars'] .= screen_reader_text(sprintf(__('%s out of 5', 'medijan-reviews-mosaic-for-google'), number_format_i18n($rating, 1)));
    }
    if (!$preview && !$row && !$manual) {
        $hidden = array_merge($hidden, ['rating', 'count', 'stars']);
    }
    $shows_data = array_intersect(['rating', 'count', 'stars'], array_diff($order, $hidden, array_keys($pieces, '', true)));
    if ($template === 'link-only' && !$preview && $href === '' && !$shows_data) {
        return '';
    }
    $pieces['maps'] = ($places || $preview) && $shows_data ?
        '<span class="mj-maps-attribution" translate="no" style="font-family:Roboto,sans-serif;font-size:var(--mj-maps-font-size,12px);font-weight:var(--mj-maps-font-weight,400);font-style:var(--mj-maps-font-style,normal);line-height:var(--mj-maps-line-height,inherit);letter-spacing:normal;white-space:nowrap">' .
        esc_html($maps_text) . '</span>' : '';
    // The horizontal preset ends its link label with a preposition before the Maps credit.
    $review_text = ($attributes['reviewText'] ?? '') ?: __('View reviews', 'medijan-reviews-mosaic-for-google');
    if (($template === 'compact-text' || ($attributes['badgeTemplate'] ?? '') === 'horizontal') &&
        ($pieces['maps'] === '' || in_array('maps', $hidden, true))) {
        $normalize = static function (string $text): string {
            return trim(str_replace(['&nbsp;', "\u{00A0}"], ' ', $text));
        };
        if ($normalize($review_text) === $normalize(__('View reviews on ', 'medijan-reviews-mosaic-for-google'))) {
            $review_text = __('View reviews', 'medijan-reviews-mosaic-for-google');
        }
    }
    $review = esc_html($review_text);
    $pieces['review'] = $link_mode === 'block' || $preview ? $review : ($href !== '' ? link_profile($review, '', $href, $link_label) : '');
    $elements = [];
    foreach ($order as $part) {
        if ($pieces[$part] !== '' && !in_array($part, $hidden, true)) {
            $color_group = in_array($part, ['rating', 'count'], true) ? 'main' : 'meta';
            $alignment = '';
            if ($part === 'logo') {
                $alignment = 'text-align:var(--mj-logo-align);margin-inline:var(--mj-logo-margin-start) var(--mj-logo-margin-end);';
                // Shift the image vertically without relying on inline margins or cross-axis alignment.
                $pieces[$part] = '<span style="display:inline-block;position:relative;' .
                    'top:calc(var(--mj-logo-margin-top,0px) - var(--mj-logo-margin-bottom,0px));' .
                    'margin-right:var(--mj-logo-margin-right,0px);margin-left:var(--mj-logo-margin-left,0px)">' .
                    $pieces[$part] . '</span>';
            }
            if ($part === 'stars') {
                $alignment = 'margin:var(--mj-star-margin,0px);';
            }
            $elements[$part] = ['<span class="mj-part-' . esc_attr($part) . '" style="' . esc_attr($alignment) . 'color:var(--mj-' . esc_attr($part) . '-color,var(--mj-' .
                $color_group . '-color,inherit));font-size:var(--mj-' . esc_attr($part) . '-font-size,inherit);line-height:var(--mj-' . esc_attr($part) . '-line-height,inherit);font-weight:var(--mj-' .
                esc_attr($part) . '-font-weight,inherit);font-style:var(--mj-' . esc_attr($part) . '-font-style,inherit);white-space:var(--mj-part-white-space,normal)">', $pieces[$part]];
        }
    }

    $output = $elements === [] ? '' : responsive_block_markup($attributes, $elements, $link_mode === 'block' ? $href : '', $link_label, $preview);
    if ($preview && $block && !$manual && $row === null) {
        $message = __('This block is showing sample values. Select a review profile with saved ratings or enter a manual rating for this block before publishing.', 'medijan-reviews-mosaic-for-google');
        $output = '<p class="mj-preview-data-notice">' . esc_html($message) . '</p>' . $output;
    }
    return $output;
}
