<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

function custom_font_family($value): string {
    $value = is_string($value) ? trim($value) : '';
    if ($value === '' || strlen($value) > 512) {
        return '';
    }
    $families = array_map('trim', explode(',', $value));
    foreach ($families as $family) {
        if (!preg_match('/\A[\p{L}\p{N}][\p{L}\p{N} _-]{0,79}\z/u', $family)) {
            return '';
        }
    }
    return implode(', ', $families);
}

function badge_text_sizes(): array {
    return [
        'rating' => __('Average rating', 'medijan-reviews-mosaic-for-google'),
        'count' => __('Review count', 'medijan-reviews-mosaic-for-google'),
        'source' => __('Source text', 'medijan-reviews-mosaic-for-google'),
        'date' => __('Date label', 'medijan-reviews-mosaic-for-google'),
        'review' => __('Reviews link text', 'medijan-reviews-mosaic-for-google'),
        'trademark' => __('Trademark notice', 'medijan-reviews-mosaic-for-google'),
        'maps' => __('Google Maps attribution', 'medijan-reviews-mosaic-for-google'),
    ];
}

function badge_colour_palette(): array {
    $colours = [];
    $palettes = wp_get_global_settings(['color', 'palette']);
    $entries = array_merge(
        (array) ($palettes['theme'] ?? []),
        (array) ($palettes['custom'] ?? []),
        (array) (get_theme_support('editor-color-palette')[0] ?? []),
        (array) ($palettes['default'] ?? [])
    );
    $astra_colours = function_exists('astra_get_option') ? (array) (astra_get_option('global-color-palette')['palette'] ?? []) : [];
    foreach ($entries as $entry) {
        $colour = $entry['color'] ?? '';
        if (is_string($colour) && preg_match('/\Avar\(--ast-global-color-(\d+)\)\z/', $colour, $match)) {
            $colour = $astra_colours[(int) $match[1]] ?? '';
        }
        $colour = badge_colour($colour);
        if ($colour !== '' && !isset($colours[$colour])) {
            $colours[$colour] = ['name' => $entry['name'] ?? $colour, 'color' => $colour];
        }
    }
    foreach ($astra_colours as $index => $colour) {
        $colour = badge_colour($colour);
        if ($colour !== '' && !isset($colours[$colour])) {
            /* translators: %d: Position in the theme colour palette. */
            $name = sprintf(__('Theme colour %d', 'medijan-reviews-mosaic-for-google'), (int) $index + 1);
            $colours[$colour] = ['name' => $name, 'color' => $colour];
        }
    }
    return array_values($colours);
}

function badge_colour($value): string {
    return is_string($value) ? (sanitize_hex_color($value) ?: '') : '';
}

function normalize_badge_colours(array $display): array {
    foreach (['rating', 'count', 'source', 'date', 'review', 'trademark', 'logo'] as $part) {
        $group = in_array($part, ['rating', 'count'], true) ? 'mainTextColor' : 'metaTextColor';
        if (!isset($display[$part . 'Color']) && isset($display[$group])) {
            $display[$part . 'Color'] = $display[$group];
        }
    }
    if (!isset($display['backgroundColor']) && isset($display['badgeBackground'])) {
        $display['backgroundColor'] = ['light' => '#ffffff', 'dark' => '#1f1f1f'][$display['badgeBackground']] ?? 'transparent';
    }
    foreach (['tablet', 'mobile'] as $device) {
        if (is_array($display['responsive'][$device] ?? null)) {
            $display['responsive'][$device] = normalize_badge_colours($display['responsive'][$device]);
        }
    }
    return $display;
}

function badge_font_size($value): string {
    return is_string($value) && preg_match('/\A(\d{1,3}(?:\.\d{1,2})?)(px|em|rem)\z/', $value, $match)
        && (float) $match[1] > 0 && (float) $match[1] <= ($match[2] === 'px' ? 200 : 20) ? $value : '';
}

function block_layout(array $attributes): array {
    $attributes = normalize_badge_colours($attributes);
    $alignment = ['left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end'];
    $position = option_value($attributes['blockAlign'] ?? '', array_keys($alignment), 'left');
    $text = option_value($attributes['textAlign'] ?? '', array_keys($alignment), 'left');
    $flow = option_value($attributes['flow'] ?? '', ['row', 'column', 'row-reverse', 'column-reverse'], 'row');
    $cross = option_value($attributes['cross'] ?? '', ['flex-start', 'center', 'flex-end', 'stretch'], 'center');
    $justify = option_value($attributes['justify'] ?? '', ['flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly'], 'flex-start');
    $font = [
        'theme' => 'inherit', 'system' => 'system-ui,sans-serif', 'serif' => 'Georgia,serif',
        'sans' => 'Arial,sans-serif', 'mono' => 'monospace',
    ];
    $family = custom_font_family($attributes['customFontFamily'] ?? '');
    $font['custom'] = 'inherit';
    if ($family !== '') {
        $generic = ['serif', 'sans-serif', 'monospace', 'cursive', 'fantasy', 'system-ui',
            'ui-serif', 'ui-sans-serif', 'ui-monospace', 'ui-rounded', 'math', 'fangsong'];
        $families = array_map(static function (string $name) use ($generic): string {
            return in_array(strtolower($name), $generic, true) ? strtolower($name) : '"' . $name . '"';
        }, explode(', ', $family));
        if (count($families) === 1 && !in_array($families[0], $generic, true)) {
            $families[] = 'sans-serif';
        }
        $font['custom'] = implode(',', $families);
    }
    $font_key = option_value($attributes['font'] ?? '', array_keys($font), 'theme');
    $star_override = $attributes['starColor'] ?? '';
    $grid = ($attributes['layoutType'] ?? '') === 'grid';
    $wrap = option_value($attributes['wrap'] ?? '', ['wrap', 'nowrap', 'wrap-reverse'], 'wrap');
    $horizontal = !$grid && strpos($flow, 'row') === 0;
    $keep_parts = $horizontal && !empty($attributes['keepPartsTogether']);
    $style = ($grid ? 'display:grid;grid-template-columns:repeat(' .
        bounded_size($attributes['columns'] ?? null, 2, 1, 6) . ',minmax(0,1fr));justify-items:' . $cross :
        'display:flex;flex-direction:' . $flow . ';flex-wrap:' . (strpos($flow, 'row') === 0 ? $wrap : 'nowrap')) .
        ';width:' . (!empty($attributes['fullWidth']) ? '100%' : 'auto') . ';max-width:100%;align-items:' . $cross .
        ';justify-content:' . $justify . ';text-align:' . $text .
        ';font-family:' . $font[$font_key] .
        ';font-size:' . bounded_size($attributes['fontSize'] ?? null, 16, 10, 48) . 'px' .
        ';gap:' . bounded_size($attributes['gap'] ?? null, 8, 0, 64) . 'px' .
        ';--mj-logo-size:' . bounded_size($attributes['logoSize'] ?? null, 32, 12, 160) . 'px' .
        ';--mj-star-size:' . bounded_size($attributes['starSize'] ?? null, 18, 10, 72) . 'px;--mj-star-color:' .
        ((is_string($star_override) ? sanitize_hex_color($star_override) : '') ?: star_color()) . ';' . text_color_variables($attributes);
    $style .= '--mj-part-white-space:' . ($keep_parts ? 'nowrap' : 'normal') . ';';
    foreach (['logo', 'star'] as $part) {
        $margins = [];
        foreach (array_keys(spacing_sides()) as $side) {
            $margin = bounded_size($attributes[$part . 'Margin' . $side] ?? null, 0, -32, 32) . 'px';
            if ($part === 'logo') {
                $style .= '--mj-logo-margin-' . strtolower($side) . ':' . $margin . ';';
            } else {
                $margins[] = $margin;
            }
        }
        if ($margins) {
            $style .= '--mj-star-margin:' . implode(' ', $margins) . ';';
        }
    }
    $background = badge_colour($attributes['backgroundColor'] ?? '') ?: 'transparent';
    foreach (array_merge(array_keys(badge_text_sizes()), ['logo']) as $part) {
        $colour = badge_colour($attributes[$part . 'Color'] ?? '');
        if ($colour !== '') {
            $style .= '--mj-' . $part . '-color:' . $colour . ';';
        }
    }
    $logo_align = option_value($attributes['logoAlign'] ?? '', array_keys($alignment), 'left');
    $style .= '--mj-logo-align:' . $logo_align . ';--mj-logo-margin-start:' . ($horizontal || $logo_align === 'left' ? '0' : 'auto') .
        ';--mj-logo-margin-end:' . ($horizontal || $logo_align === 'right' ? '0' : 'auto') . ';';
    $uniform_font_size = !empty($attributes['uniformFontSize']);
    $base_font_size = bounded_size($attributes['fontSize'] ?? null, 16, 10, 48) . 'px';
    foreach (badge_text_sizes() as $part => $label) {
        $size = $uniform_font_size ? $base_font_size : badge_font_size($attributes[$part . 'Size'] ?? '');
        if ($size !== '') {
            $style .= '--mj-' . $part . '-font-size:' . $size . ';';
        }
        $line_height = badge_font_size($attributes[$part . 'LineHeight'] ?? '');
        if ($line_height !== '') {
            $style .= '--mj-' . $part . '-line-height:' . $line_height . ';';
        }
        foreach (['Bold' => ['weight', '700', '400'], 'Italic' => ['style', 'italic', 'normal']] as $key => [$property, $on, $off]) {
            if (isset($attributes[$part . $key])) {
                $style .= '--mj-' . $part . '-font-' . $property . ':' . ($attributes[$part . $key] ? $on : $off) . ';';
            }
        }
    }
    $style .= 'box-sizing:border-box;';
    foreach (['margin' => 0, 'padding' => $background === 'transparent' ? 0 : 8] as $property => $default) {
        $key = 'container' . ucfirst($property);
        $base = bounded_size($attributes[$key] ?? null, $default, 0, 128);
        $sides = [];
        foreach (['Top', 'Right', 'Bottom', 'Left'] as $side) {
            $sides[] = bounded_size($attributes[$key . $side] ?? null, $base, 0, 128) . 'px';
        }
        $style .= $property . ':' . implode(' ', $sides) . ';';
    }
    $border = is_string($attributes['borderColor'] ?? null) ? sanitize_hex_color($attributes['borderColor']) : '';
    $width = bounded_size($attributes['borderWidth'] ?? null, 0, 0, 12);
    $radius = bounded_size($attributes['borderRadius'] ?? null, 8, 0, 64);
    if ($background !== 'transparent' || $width > 0) {
        if ($background !== 'transparent') {
            $style .= '--mj-badge-background:' . $background . ';background:var(--mj-badge-background);';
            if ($background === '#1f1f1f' && ($attributes['badgeBackground'] ?? '') === 'dark') {
                $style .= 'color:#fff;';
            }
        }
        $style .= 'box-sizing:border-box;border-radius:' . $radius . 'px;border:' . $width .
            'px solid ' . ($border ?: '#a4a4a4') . ';';
    }
    if (!empty($attributes['hasBadgeRows'])) {
        $row_style = ($grid ? 'display:grid;grid-template-columns:repeat(' .
            bounded_size($attributes['columns'] ?? null, 2, 1, 6) . ',minmax(0,1fr));justify-items:' . $cross :
            'display:flex;flex-direction:' . $flow . ';flex-wrap:' . (strpos($flow, 'row') === 0 ? $wrap : 'nowrap')) .
            ';align-items:' . $cross . ';justify-content:' . $justify .
            ';gap:' . bounded_size($attributes['gap'] ?? null, 8, 0, 64) . 'px;';
        $style .= 'display:flex;flex-direction:column;align-items:stretch;';
        return [$alignment[$position], $style, $row_style];
    }
    return [$alignment[$position], $style, ''];
}

function responsive_attributes(array $attributes, string $device): array {
    $attributes = normalize_badge_colours($attributes);
    $responsive = $attributes['responsive'] ?? [];
    foreach (['tablet', 'mobile'] as $breakpoint) {
        if (isset($responsive[$breakpoint]) && is_array($responsive[$breakpoint])) {
            $attributes = array_replace($attributes, array_intersect_key($responsive[$breakpoint], array_flip([
                'layoutType', 'columns', 'flow', 'wrap', 'keepPartsTogether', 'cross', 'justify', 'blockAlign', 'textAlign', 'ratingLineHeight', 'ratingBold', 'ratingItalic', 'countLineHeight', 'countBold', 'countItalic', 'sourceLineHeight', 'sourceBold', 'sourceItalic', 'dateLineHeight', 'dateBold', 'dateItalic', 'reviewLineHeight', 'reviewBold', 'reviewItalic', 'trademarkLineHeight', 'trademarkBold', 'trademarkItalic', 'mapsLineHeight', 'mapsBold', 'mapsItalic', 'lineBreaks', 'containerMargin', 'containerPadding', 'containerMarginTop', 'containerMarginRight', 'containerMarginBottom', 'containerMarginLeft', 'containerPaddingTop', 'containerPaddingRight', 'containerPaddingBottom', 'containerPaddingLeft',
                'logoAlign', 'ratingSize', 'countSize', 'sourceSize', 'dateSize', 'reviewSize', 'trademarkSize', 'mapsSize', 'ratingColor', 'countColor', 'sourceColor', 'dateColor', 'reviewColor', 'trademarkColor', 'mapsColor', 'logoColor', 'backgroundColor', 'badgeBackground', 'borderColor', 'borderWidth', 'borderRadius', 'fullWidth', 'gap', 'logoSize', 'starSize', 'logoMarginTop', 'logoMarginRight', 'logoMarginBottom', 'logoMarginLeft', 'starMarginTop', 'starMarginRight', 'starMarginBottom', 'starMarginLeft', 'fontSize', 'uniformFontSize', 'font', 'customFontFamily', 'starColor', 'mainTextColor', 'metaTextColor',
            ])));
        }
        if ($breakpoint === $device) {
            break;
        }
    }
    return $attributes;
}

function badge_rows(array $elements, array $settings): array {
    $breaks = is_array($settings['lineBreaks'] ?? null) ? $settings['lineBreaks'] : [];
    $rows = [''];
    foreach ($elements as $part => [$opening, $content]) {
        if (!empty($settings[$part . 'Bold'])) {
            $content = '<strong style="font-weight:inherit">' . $content . '</strong>';
        }
        if (!empty($settings[$part . 'Italic'])) {
            $content = '<em style="font-style:inherit">' . $content . '</em>';
        }
        $rows[count($rows) - 1] .= $opening . $content . '</span>';
        if (in_array($part, $breaks, true)) {
            $rows[] = '';
        }
    }
    return array_values(array_filter($rows));
}

function badge_row_markup(array $rows, string $row_style = ''): string {
    if (count($rows) === 1) {
        return $rows[0];
    }
    $start = '<div class="mj-badge-row"' . ($row_style !== '' ? ' style="' . esc_attr($row_style) . '"' : '') . '>';
    return $start . implode('</div>' . $start, $rows) . '</div>';
}

function responsive_block_markup(array $attributes, array $elements, string $href, string $label, bool $preview): string {
    if ($preview) {
        $device = $attributes['editorViewport'] ?? 'desktop';
        $settings = in_array($device, ['tablet', 'mobile'], true) ? responsive_attributes($attributes, $device) : $attributes;
        $rows = badge_rows($elements, $settings);
        $settings['hasBadgeRows'] = count($rows) > 1;
        [$align, $style, $row_style] = block_layout($settings);
        return '<div class="wp-block-mj-google-reviews" style="display:flex;justify-content:' . esc_attr($align) .
            '"><div class="mj-layout" style="' . esc_attr($style) . '">' . badge_row_markup($rows, $row_style) . '</div></div>';
    }

    $styles = '';
    $variants = [];
    foreach (['desktop' => 0, 'tablet' => 1024, 'mobile' => 767] as $device => $max_width) {
        if ($max_width && empty($attributes['responsive'])) {
            break;
        }
        $settings = $max_width ? responsive_attributes($attributes, $device) : $attributes;
        $rows = badge_rows($elements, $settings);
        $settings['hasBadgeRows'] = count($rows) > 1;
        [$align, $style, $row_style] = block_layout($settings);
        $markup = badge_row_markup($rows);
        $variant = array_search($markup, $variants, true);
        if ($variant === false) {
            $variant = count($variants);
            $variants[] = $markup;
        }
        $css = '.mj-layout-scope{display:flex;justify-content:' . $align . '}.mj-layout-scope>.mj-layout{' . $style . '}' .
            '.mj-layout-scope .mj-badge-variant{display:none}.mj-layout-scope .mj-badge-variant-' . $variant . '{display:contents}';
        if ($row_style !== '') {
            $css .= '.mj-layout-scope .mj-badge-row{' . $row_style . '}';
        }
        $styles .= $max_width ? '@media(max-width:' . $max_width . 'px){' . $css . '}' : $css;
    }
    $html = $variants[0];
    if (count($variants) > 1) {
        $html = '';
        foreach ($variants as $index => $markup) {
            $html .= '<div class="mj-badge-variant mj-badge-variant-' . $index . '">' . $markup . '</div>';
        }
    }
    // Separately cached page fragments must not share a selector for different layouts.
    $scope = 'mj-review-layout-' . substr(hash('sha256', $styles), 0, 20);
    $styles = str_replace('.mj-layout-scope', '.' . $scope, $styles);
    $wrapper = get_block_wrapper_attributes(['class' => 'wp-block-mj-google-reviews ' . $scope]);
    if ($href !== '') {
        $layout = '<a' . profile_link_attributes($href) . ' class="mj-layout" style="text-decoration:none">' .
            $html . profile_link_hint($href, $label) . '</a>';
    } else {
        $layout = '<div class="mj-layout">' . $html . '</div>';
    }
    // A separate handle per layout also supports shortcodes rendered after wp_head.
    $handle = 'mjrm-layout-' . substr($scope, -20);
    if (!wp_style_is($handle, 'registered')) {
        wp_register_style($handle, false, [], VERSION);
        wp_add_inline_style($handle, $styles);
    }
    wp_enqueue_style($handle);
    return '<div ' . $wrapper . '>' . $layout . '</div>';
}
