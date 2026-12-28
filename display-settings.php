<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

function display_fields(): array {
    $align = ['left' => __('Left', 'medijan-reviews-mosaic-for-google'), 'center' => __('Centre', 'medijan-reviews-mosaic-for-google'), 'right' => __('Right', 'medijan-reviews-mosaic-for-google')];
    $flex = ['flex-start' => __('Start', 'medijan-reviews-mosaic-for-google'), 'center' => $align['center'], 'flex-end' => __('End', 'medijan-reviews-mosaic-for-google')];
    $yes_no = ['1' => __('Yes', 'medijan-reviews-mosaic-for-google'), '0' => __('No', 'medijan-reviews-mosaic-for-google')];
    return [
        'logoAlign' => [__('Logo alignment', 'medijan-reviews-mosaic-for-google'), $align],
        'backgroundColor' => [__('Badge background', 'medijan-reviews-mosaic-for-google'), 'colour'],
        'borderColor' => [__('Border colour', 'medijan-reviews-mosaic-for-google'), 'colour'],
        'containerMargin' => [__('Margin', 'medijan-reviews-mosaic-for-google'), 'spacing'],
        'containerPadding' => [__('Padding', 'medijan-reviews-mosaic-for-google'), 'spacing'],
        'borderWidth' => [__('Border width (px)', 'medijan-reviews-mosaic-for-google'), 'number', 0, 12],
        'borderRadius' => [__('Border radius (px)', 'medijan-reviews-mosaic-for-google'), 'number', 0, 64],
        'layoutType' => [__('Layout type', 'medijan-reviews-mosaic-for-google'), ['flex' => __('Flex', 'medijan-reviews-mosaic-for-google'), 'grid' => __('Grid', 'medijan-reviews-mosaic-for-google')]],
        'columns' => [__('Grid columns', 'medijan-reviews-mosaic-for-google'), 'number', 1, 6],
        'flow' => [__('Direction', 'medijan-reviews-mosaic-for-google'), ['row' => __('Horizontal', 'medijan-reviews-mosaic-for-google'), 'column' => __('Vertical', 'medijan-reviews-mosaic-for-google'), 'row-reverse' => __('Reverse horizontal', 'medijan-reviews-mosaic-for-google'), 'column-reverse' => __('Reverse vertical', 'medijan-reviews-mosaic-for-google')]],
        'wrap' => [__('Wrap', 'medijan-reviews-mosaic-for-google'), ['wrap' => __('Wrap to next line', 'medijan-reviews-mosaic-for-google'), 'nowrap' => __('No wrap', 'medijan-reviews-mosaic-for-google'), 'wrap-reverse' => __('Reverse wrap', 'medijan-reviews-mosaic-for-google')]],
        'keepPartsTogether' => [__('Keep text within each element together', 'medijan-reviews-mosaic-for-google'), ['0' => __('No', 'medijan-reviews-mosaic-for-google'), '1' => __('Yes', 'medijan-reviews-mosaic-for-google')]],
        'cross' => [__('Align items', 'medijan-reviews-mosaic-for-google'), $flex + ['stretch' => __('Stretch', 'medijan-reviews-mosaic-for-google')]],
        'justify' => [__('Justify content', 'medijan-reviews-mosaic-for-google'), $flex + ['space-between' => __('Space between', 'medijan-reviews-mosaic-for-google'), 'space-around' => __('Space around', 'medijan-reviews-mosaic-for-google'), 'space-evenly' => __('Space evenly', 'medijan-reviews-mosaic-for-google')]],
        'blockAlign' => [__('Block alignment', 'medijan-reviews-mosaic-for-google'), $align],
        'textAlign' => [__('Text alignment', 'medijan-reviews-mosaic-for-google'), $align],
        'fullWidth' => [__('Full width', 'medijan-reviews-mosaic-for-google'), $yes_no],
        'gap' => [__('Spacing between elements (px)', 'medijan-reviews-mosaic-for-google'), 'number', 0, 64],
        'logoSize' => [__('Logo size (px)', 'medijan-reviews-mosaic-for-google'), 'number', 12, 160],
        'logoMargin' => [__('Logo margin (px)', 'medijan-reviews-mosaic-for-google'), 'spacing', -32, 32],
        'starMargin' => [__('Star margin (px)', 'medijan-reviews-mosaic-for-google'), 'spacing', -32, 32],
        'starSize' => [__('Star size (px)', 'medijan-reviews-mosaic-for-google'), 'number', 10, 72],
        'uniformFontSize' => [__('Use one font size for all texts', 'medijan-reviews-mosaic-for-google'), ['0' => __('No', 'medijan-reviews-mosaic-for-google'), '1' => __('Yes', 'medijan-reviews-mosaic-for-google')]],
        'fontSize' => [__('Font size (px) for all texts', 'medijan-reviews-mosaic-for-google'), 'number', 10, 48],
        'font' => [__('Font family', 'medijan-reviews-mosaic-for-google'), ['theme' => __('Theme font', 'medijan-reviews-mosaic-for-google'), 'system' => __('System font', 'medijan-reviews-mosaic-for-google'), 'sans' => 'Arial', 'serif' => 'Georgia', 'mono' => __('Monospace', 'medijan-reviews-mosaic-for-google'), 'custom' => __('Custom font', 'medijan-reviews-mosaic-for-google')]],
        'customFontFamily' => [__('Custom font family', 'medijan-reviews-mosaic-for-google'), 'text'],
        'starColor' => [__('Star colour', 'medijan-reviews-mosaic-for-google'), 'colour'],
        'logoColor' => [__('Logo text colour', 'medijan-reviews-mosaic-for-google'), 'colour'],
    ] + array_combine(array_map(static function (string $key): string {
        return $key . 'Size';
    }, array_keys(badge_text_sizes())), array_map(static function (string $label): array {
        /* translators: %s: Badge text element. */
        return [sprintf(__('Layout settings: %s', 'medijan-reviews-mosaic-for-google'), $label), 'font-size'];
    }, array_values(badge_text_sizes())));
}

function display_content_fields(): array {
    return [
        'logo' => [__('Logo', 'medijan-reviews-mosaic-for-google'), logo_choices()],
        'starSymbol' => [__('Star symbol', 'medijan-reviews-mosaic-for-google'), star_symbols()],
        'starSvg' => [__('Custom SVG code', 'medijan-reviews-mosaic-for-google'), 'textarea'],
        'ratingText' => [__('Average rating', 'medijan-reviews-mosaic-for-google'), 'text', __('{rating} out of 5', 'medijan-reviews-mosaic-for-google')],
        'countText' => [__('Review count', 'medijan-reviews-mosaic-for-google'), 'text', __('{count} reviews', 'medijan-reviews-mosaic-for-google')],
        'reviewText' => [__('Reviews link text', 'medijan-reviews-mosaic-for-google'), 'text', __('View reviews', 'medijan-reviews-mosaic-for-google')],
        'mapsText' => [__('Google Maps attribution', 'medijan-reviews-mosaic-for-google'), 'text', 'Google Maps'],
        'sourceText' => [__('Source text', 'medijan-reviews-mosaic-for-google'), 'text', __('Reviews on Google', 'medijan-reviews-mosaic-for-google')],
        'dateText' => [__('Date label', 'medijan-reviews-mosaic-for-google'), 'text', __('As of {date}', 'medijan-reviews-mosaic-for-google')],
        'trademarkNotice' => [__('Trademark notice', 'medijan-reviews-mosaic-for-google'), 'text'],
        'showTrademarkNotice' => [__('Show trademark notice', 'medijan-reviews-mosaic-for-google'), ['1' => __('Yes', 'medijan-reviews-mosaic-for-google'), '0' => __('No', 'medijan-reviews-mosaic-for-google')]],
        'profileLinkMode' => [__('Link elements', 'medijan-reviews-mosaic-for-google'), ['none' => __('No link', 'medijan-reviews-mosaic-for-google'), 'logo' => __('Logo only', 'medijan-reviews-mosaic-for-google'), 'block' => __('Entire block', 'medijan-reviews-mosaic-for-google')]],
        'profileLinkLabel' => [__('Screen reader link text', 'medijan-reviews-mosaic-for-google'), 'text'],
    ];
}

function display_colour_field(string $id, string $device, string $key, string $value, string $label, string $form): void {
    echo '<span class="mj-admin-colour" data-label="' . esc_attr($label) . '">';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Settings helper escapes the input and attributes.
    echo input_field($id, 'mjrm_display[' . $device . '][' . $key . ']', $value, 'hidden', ['form' => $form ?: 'mj-shortcode-defaults-form']);
    echo '<span class="mj-colour-mount"></span></span>';
}

function display_measurement_field(string $id, string $device, string $key, string $value, string $label, string $form): void {
    preg_match('/^(\d+(?:\.\d+)?)(px|em|rem)$/', $value, $size);
    $name = 'mjrm_display[' . $device . '][' . $key;
    echo '<div class="mj-measurement"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
    echo '<div class="mj-measurement-inputs">';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Field helpers escape their arguments.
    echo input_field($id, $name . ']', $size[1] ?? '', 'number', ['min' => '0.01', 'max' => '200', 'step' => '0.01', 'form' => $form]);
    echo '<label class="screen-reader-text" for="' . esc_attr($id . '-unit') . '">' . esc_html__('Unit', 'medijan-reviews-mosaic-for-google') . '</label>';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Field helpers escape their arguments.
    echo select_field($id . '-unit', $name . '_unit]', $size[2] ?? 'px', ['px' => 'px', 'em' => 'em', 'rem' => 'rem'], $form);
    echo '</div></div>';
}

function spacing_sides(): array {
    return ['Top' => __('Top', 'medijan-reviews-mosaic-for-google'), 'Right' => __('Right', 'medijan-reviews-mosaic-for-google'),
        'Bottom' => __('Bottom', 'medijan-reviews-mosaic-for-google'), 'Left' => __('Left', 'medijan-reviews-mosaic-for-google')];
}

function display_form_fields(int $id, string $device, array $fields, array $values, string $form = '', string $inherited_font = ''): void {
    $values = normalize_badge_colours($values);
    echo '<table class="form-table" role="presentation"><tbody>';
    foreach ($fields as $key => $definition) {
        [$label, $type] = $definition;
        $name = 'mjrm_display[' . $device . '][' . $key . ']';
        $field_id = 'mj-display-' . $id . '-' . $device . '-' . $key;
        $value = isset($values[$key]) ? (string) $values[$key] : '';
        if (isset($values[$key]) && is_bool($values[$key])) {
            $value = $values[$key] ? '1' : '0';
        }
        if ($key === 'customFontFamily') {
            echo '<tr data-mj-custom-font-row="' . esc_attr($inherited_font) . '">';
        } else {
            echo '<tr>';
        }
        echo '<th scope="row"><label for="' . esc_attr($type === 'spacing' ? $field_id . 'Top' : $field_id) . '">' . esc_html($label) . '</label></th><td>';
        if (is_array($type)) {
            $choices = $id ? ['' => __('Inherit', 'medijan-reviews-mosaic-for-google')] + $type : $type;
            $value = isset($choices[$value]) ? $value : (string) array_key_first($choices);
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Settings helper escapes the select and options.
            echo select_field($field_id, $name, $value, $choices, $form);
        } elseif ($type === 'spacing') {
            echo '<div class="mj-spacing-fields">';
            foreach (spacing_sides() as $side => $side_label) {
                $control_id = $field_id . $side;
                echo '<label for="' . esc_attr($control_id) . '">' . esc_html($side_label);
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Field helper escapes its arguments.
                echo input_field($control_id, 'mjrm_display[' . $device . '][' . $key . $side . ']', (string) ($values[$key . $side] ?? ''), 'number',
                    ['min' => (string) ($definition[2] ?? 0), 'max' => (string) ($definition[3] ?? 128), 'step' => '1', 'form' => $form ?: 'mj-shortcode-defaults-form']);
                echo '</label>';
            }
            echo '</div>';
        } elseif ($type === 'font-size') {
            $part = substr($key, 0, -4);
            $field_form = $form ?: 'mj-shortcode-defaults-form';
            echo '<div class="mj-font-size-control">';
            display_measurement_field($field_id, $device, $key, $value, __('Font size', 'medijan-reviews-mosaic-for-google'), $field_form);
            display_measurement_field($field_id . '-line', $device, $part . 'LineHeight', $values[$part . 'LineHeight'] ?? '', __('Line height', 'medijan-reviews-mosaic-for-google'), $field_form);
            echo '<div class="mj-text-format">';
            foreach (['Bold' => [__('Bold', 'medijan-reviews-mosaic-for-google'), 'B'], 'Italic' => [__('Italic', 'medijan-reviews-mosaic-for-google'), 'I']] as $format => [$format_label, $symbol]) {
                $name = 'mjrm_display[' . $device . '][' . $part . $format . ']';
                $active = !empty($values[$part . $format]);
                echo '<span class="mj-format-control"><input type="hidden" name="' . esc_attr($name) . '" form="' . esc_attr($field_form) .
                    '" value="' . (isset($values[$part . $format]) ? ($active ? '1' : '0') : '') . '">';
                echo '<button type="button" class="button mj-format-toggle" data-format="' . esc_attr(strtolower($format)) .
                    '" aria-label="' . esc_attr($format_label) . '" aria-pressed="' . ($active ? 'true' : 'false') . '">' . esc_html($symbol) . '</button></span>';
            }
            display_colour_field($field_id . '-colour', $device, $part . 'Color', $values[$part . 'Color'] ?? '', $label, $form);
            echo '</div></div>';
        } elseif ($type === 'colour') {
            display_colour_field($field_id, $device, $key, $value, $label, $form);
        } elseif ($type === 'textarea') {
            echo '<textarea class="large-text code" rows="4" maxlength="16384" id="' . esc_attr($field_id) . '" name="' . esc_attr($name) . '" form="' . esc_attr($form ?: 'mj-shortcode-defaults-form') . '">' . esc_textarea($value) . '</textarea>';
            if ($key === 'starSvg') {
                echo '<p><label>' . esc_html__('Select SVG file', 'medijan-reviews-mosaic-for-google') . ' <input type="file" accept=".svg,image/svg+xml" data-mj-svg-file="' . esc_attr($field_id) . '"></label></p>';
            }
        } else {
            $extra = $type === 'number' ? ['min' => (string) $definition[2], 'max' => (string) $definition[3], 'step' => '1']
                : ['class' => 'regular-text', 'placeholder' => $definition[2] ?? '', 'maxlength' => $key === 'customFontFamily' ? '512' : '2048'];
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Settings helper escapes the input and attributes.
            echo input_field($field_id, $name, $value, $type, $extra + ($form !== '' ? ['form' => $form] : []));
        }
        if ($key === 'badgeTemplate') {
            $effective = $value ?: (shortcode_display_options(0)['badgeTemplate'] ?? 'review-link');
            echo '<p class="description" data-mj-design-warning data-inherited-template="' .
                esc_attr(shortcode_display_options(0)['badgeTemplate'] ?? 'review-link') . '"' .
                ($effective !== 'custom' ? ' hidden' : '') . '>' .
                esc_html__('You are responsible for checking that your design follows Google’s guidelines.', 'medijan-reviews-mosaic-for-google') .
                ' <a href="https://partnermarketinghub.withgoogle.com/brands/google/use-cases/customer-reviews/" target="_blank" rel="noopener noreferrer">' .
                esc_html__('Google guidelines for reviews', 'medijan-reviews-mosaic-for-google') . '</a></p>';
        }
        if ($key === 'customFontFamily') {
            echo '<p class="description" id="' . esc_attr($field_id . '-description') . '">' . esc_html__('Enter font names separated by commas, for example Josefin Sans, Helvetica, sans-serif. Fonts must already be available on the site or device.', 'medijan-reviews-mosaic-for-google') . '</p>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}

function shortcode_display_editor(int $id, string $form = '', ?array $draft = null, array $working_copy = []): void {
    $values = normalize_badge_colours($draft ?? (array) get_option(shortcode_display_key($id), []));
    echo '<input type="hidden" name="mjrm_display_form" value="1" form="' . esc_attr($form ?: 'mj-shortcode-defaults-form') . '">';
    if ($id) {
        echo '<p>' . esc_html__('These settings apply to shortcodes and to blocks that use this profile. Block settings override profile settings. Profile settings override global settings. Empty fields inherit the global or larger-screen setting.', 'medijan-reviews-mosaic-for-google') . '</p>';
    }
    echo '<details class="mj-shortcode-display"><summary>' . esc_html__('Text, logos, stars and links', 'medijan-reviews-mosaic-for-google') . '</summary>';
    if (!$id) {
        if (($values['logo'] ?? '') === 'global') {
            unset($values['logo']);
        }
        $values += [
            'logo' => (string) get_option('mjrm_logo', 'google-g'),
            'starSymbol' => (string) get_option('mjrm_star_symbol', 'standard'),
            'starSvg' => (string) get_option('mjrm_star_svg', ''),
            'trademarkNotice' => (string) get_option('mjrm_trademark_notice', ''),
            'showTrademarkNotice' => trademark_notice_visible(),
            'profileLinkMode' => (string) get_option('mjrm_profile_link_mode', 'logo'),
            'starColor' => star_color(),
            'mainTextColor' => text_color('main'),
            'metaTextColor' => text_color('meta'),
        ] + global_display_sizes();
        echo '<table class="form-table" role="presentation"><tbody>';
        settings_row('mj-url', __('Default link target', 'medijan-reviews-mosaic-for-google'), __('Use your public Google reviews URL or an internal target.', 'medijan-reviews-mosaic-for-google'),
            input_field('mj-url', 'profile_url', $working_copy['url'] ?? profile_url(), 'text', ['class' => 'regular-text']));
        settings_row('mj-url-internal', __('Internal link target', 'medijan-reviews-mosaic-for-google'), __('Accepts anchors and relative paths. They open in the current tab.', 'medijan-reviews-mosaic-for-google'),
            checkbox_field('mj-url-internal', 'profile_url_internal', $working_copy['internal'] ?? (bool) get_option('mjrm_profile_internal', false)));
        echo '</tbody></table>';
    }
    display_form_fields($id, 'desktop', display_content_fields(), $values, $form);
    echo '</details>';
    $parts = ['logo' => __('Logo', 'medijan-reviews-mosaic-for-google'), 'stars' => __('Stars', 'medijan-reviews-mosaic-for-google'), 'rating' => __('Average rating', 'medijan-reviews-mosaic-for-google'), 'count' => __('Count', 'medijan-reviews-mosaic-for-google'), 'source' => __('Source text', 'medijan-reviews-mosaic-for-google'), 'date' => __('Date label', 'medijan-reviews-mosaic-for-google'), 'review' => __('Reviews link text', 'medijan-reviews-mosaic-for-google'), 'maps' => __('Google Maps attribution', 'medijan-reviews-mosaic-for-google')];
    echo '<details class="mj-shortcode-display"><summary>' . esc_html__('Visibility and order', 'medijan-reviews-mosaic-for-google') . '</summary>';
    $form_id = $form ?: 'mj-shortcode-defaults-form';
    $order = array_values(array_unique(array_merge($id ? shortcode_display_options(0)['order'] ?? BLOCK_PARTS : BLOCK_PARTS, BLOCK_PARTS)));
    $inherited = $id && empty($values['profileTemplateCopy']) ? shortcode_display_options(0) : [];
    $template = $values['badgeTemplate'] ?? $inherited['badgeTemplate'] ?? 'review-link';
    $visible = array_fill_keys(BLOCK_PARTS, 'show');
    foreach (badge_template_hidden($template) as $part) {
        $visible[$part] = 'hide';
    }
    foreach ($inherited['hidden'] ?? [] as $part) {
        $visible[$part] = 'hide';
    }
    $visible = array_replace($visible, $inherited['visibility'] ?? []);
    $overrides = $values['visibility'] ?? [];
    if (isset($values['hidden'])) {
        $overrides += array_replace(array_fill_keys(BLOCK_PARTS, 'show'), array_fill_keys($values['hidden'], 'hide'));
    }
    echo '<div class="mj-order-settings" data-order="' . esc_attr(wp_json_encode($order)) . '" data-labels="' . esc_attr(wp_json_encode($parts)) . '">';
    foreach ($parts as $part => $label) {
        printf('<input type="hidden" name="mjrm_display[desktop][visible_%1$s]" form="%2$s" data-mj-part="%1$s" data-visible="%3$s" value="%4$s">',
            esc_attr($part), esc_attr($form_id), esc_attr($visible[$part]), esc_attr($overrides[$part] ?? ''));
    }
    echo '<table class="form-table" role="presentation"><tbody>';
    foreach (BLOCK_PARTS as $index => $part) {
        /* translators: %d: Position of an element in the badge. */
        $label = sprintf(__('Position %d', 'medijan-reviews-mosaic-for-google'), $index + 1);
        $field = 'mj-display-' . $id . '-position-' . $index;
        echo '<tr><th scope="row"><label for="' . esc_attr($field) . '">' . esc_html($label) . '</label></th><td>';
        $choices = $id ? ['' => __('Inherit', 'medijan-reviews-mosaic-for-google')] + $parts : $parts;
        $selected = $values['order'][$index] ?? ($id ? '' : $part);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Settings helper escapes the select and options.
        echo select_field($field, 'mjrm_display[desktop][position' . $index . ']', $selected, $choices, $form_id);
        echo ' <button type="button" class="button mj-visibility-toggle" aria-pressed="false" hidden><span class="dashicons" aria-hidden="true"></span></button>';
        if ($id) {
            echo ' <button type="button" class="button-link mj-visibility-reset" hidden>' . esc_html__('Inherit', 'medijan-reviews-mosaic-for-google') . '</button>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
    echo '</details>';
    $global = $id && empty($values['profileTemplateCopy']) ? shortcode_display_options(0) : [];
    $layout_defaults = array_filter(shortcode_display_schema(), static function (array $attribute): bool {
        return array_key_exists('default', $attribute);
    });
    $layout_defaults = array_map(static function (array $attribute) {
        return $attribute['default'];
    }, $layout_defaults);
    foreach (['desktop' => __('Desktop', 'medijan-reviews-mosaic-for-google'), 'tablet' => __('Tablet', 'medijan-reviews-mosaic-for-google'), 'mobile' => __('Mobile', 'medijan-reviews-mosaic-for-google')] as $device => $label) {
        echo '<details class="mj-shortcode-display" data-mj-design-device="' . esc_attr($device) . '"><summary>' . esc_html($label) . '</summary>';
        $inherited_font = $global['font'] ?? '';
        if ($device !== 'desktop') {
            $inherited_font = $global['responsive'][$device]['font'] ??
                ($device === 'mobile' ? ($values['responsive']['tablet']['font'] ?? $global['responsive']['tablet']['font'] ?? $values['font'] ?? $inherited_font) :
                    ($values['font'] ?? $inherited_font));
        }
        $device_values = $device === 'desktop' ? $values : ($values['responsive'][$device] ?? []);
        $fields = display_fields();
        if (!$id) {
            $effective = $values + $layout_defaults;
            if ($device !== 'desktop') {
                $effective = responsive_attributes($effective, $device);
            }
            foreach ($fields as $key => $definition) {
                if (is_array($definition[1]) && isset($effective[$key])) {
                    $device_values[$key] = $effective[$key];
                }
            }
        }
        $base = merge_display_options($global, $values);
        $effective = $device === 'desktop' ? $base : responsive_attributes($base, $device);
        foreach (['Margin', 'Padding'] as $property) {
            $key = 'container' . $property;
            foreach (['Top', 'Right', 'Bottom', 'Left'] as $side) {
                if (!isset($device_values[$key . $side]) && isset($device_values[$key])) {
                    $device_values[$key . $side] = $device_values[$key];
                }
            }
        }
        display_form_fields($id, $device, $fields, $device_values, $form, $inherited_font);
        $prefix = 'mjrm_display[' . $device . ']';
        $line_breaks = $effective['lineBreaks'] ?? [];
        echo '<fieldset class="mj-line-breaks"><legend>' . esc_html__('Start a new line after', 'medijan-reviews-mosaic-for-google') . '</legend>';
        echo '<input type="hidden" name="' . esc_attr($prefix . '[line_breaks_present]') . '" value="1" form="' . esc_attr($form_id) . '">';
        foreach ($parts as $part => $part_label) {
            echo '<label><input type="checkbox" name="' . esc_attr($prefix . '[break_' . $part . ']') . '" value="1" form="' .
                esc_attr($form_id) . '"' . checked(in_array($part, $line_breaks, true), true, false) . '> ' . esc_html($part_label) . '</label>';
        }
        echo '</fieldset>';
        echo '</details>';
    }
}

function parse_display_form(array $input, int $id = 0): array {
    $display = [];
    foreach (['desktop', 'tablet', 'mobile'] as $device) {
        $submitted = is_array($input[$device] ?? null) ? $input[$device] : [];
        $fields = display_fields() + ($device === 'desktop' ? display_content_fields() + ['badgeTemplate' => ['', badge_templates()]] : []);
        $values = [];
        foreach (array_keys(badge_text_sizes()) as $part) {
            $colour = badge_colour($submitted[$part . 'Color'] ?? '');
            if ($colour !== '') {
                $values[$part . 'Color'] = $colour;
            }
        }
        foreach (['containerMargin', 'containerPadding', 'logoMargin', 'starMargin'] as $spacing) {
            $minimum = $fields[$spacing][2] ?? 0;
            $maximum = $fields[$spacing][3] ?? 128;
            foreach (array_keys(spacing_sides()) as $side) {
                $key = $spacing . $side;
                $number = filter_var($submitted[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => $maximum]]);
                if ($number !== false) {
                    $values[$key] = $number;
                }
            }
        }
        foreach (array_keys(badge_text_sizes()) as $part) {
            $height = $submitted[$part . 'LineHeight'] ?? '';
            $unit = $submitted[$part . 'LineHeight_unit'] ?? '';
            if (is_string($height) && is_string($unit) && badge_font_size(str_replace(',', '.', $height) . $unit) !== '') {
                $values[$part . 'LineHeight'] = badge_font_size(str_replace(',', '.', $height) . $unit);
            }
            foreach (['Bold', 'Italic'] as $format) {
                $flag = $submitted[$part . $format] ?? '';
                if (in_array($flag, ['0', '1'], true)) {
                    $values[$part . $format] = $flag === '1';
                }
            }
        }
        foreach ($fields as $key => $definition) {
            $value = $submitted[$key] ?? '';
            if (!is_string($value) || $value === '') {
                continue;
            }
            $type = $definition[1];
            if ($type === 'spacing') {
                continue;
            }
            if (is_array($type)) {
                if (isset($type[$value])) {
                    $values[$key] = in_array($key, ['fullWidth', 'showTrademarkNotice', 'uniformFontSize', 'keepPartsTogether'], true) ? $value === '1' : $value;
                }
            } elseif ($type === 'number') {
                $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $definition[2], 'max_range' => $definition[3]]]);
                if ($number !== false) {
                    $values[$key] = $number;
                }
            } elseif ($type === 'colour') {
                $colour = $key === 'backgroundColor' && $value === 'transparent' ? 'transparent' : badge_colour($value);
                if ($colour !== '') {
                    $values[$key] = $colour;
                }
            } elseif ($type === 'font-size') {
                $unit = $submitted[$key . '_unit'] ?? '';
                $size = badge_font_size(str_replace(',', '.', $value) . (is_string($unit) ? $unit : ''));
                if ($size !== '') {
                    $values[$key] = $size;
                }
            } elseif ($key === 'customFontFamily') {
                $family = custom_font_family($value);
                if ($family !== '') {
                    $values[$key] = $family;
                }
            } else {
                $values[$key] = $key === 'starSvg' ? custom_star_svg($value) : (substr($key, -5) === 'Color' ? sanitize_hex_color($value) : sanitize_text_field(substr($value, 0, 2048)));
            }
        }
        if (($submitted['line_breaks_present'] ?? '') === '1') {
            $values['lineBreaks'] = array_values(array_filter(BLOCK_PARTS, static function (string $part) use ($submitted): bool {
                return ($submitted['break_' . $part] ?? '') === '1';
            }));
        }
        if ($device !== 'desktop') {
            if ($values) {
                $display['responsive'][$device] = $values;
            }
            continue;
        }
        $display = $values;
        if ($id && ($submitted['profileTemplateCopy'] ?? '') === '1') {
            $display['profileTemplateCopy'] = true;
        }
        $order = [];
        foreach (BLOCK_PARTS as $index => $part) {
            $choice = $submitted['position' . $index] ?? '';
            if (in_array($choice, BLOCK_PARTS, true)) {
                $order[$index] = $choice;
            }
            $visibility = $submitted['visible_' . $part] ?? '';
            if (in_array($visibility, ['show', 'hide'], true)) {
                $display['visibility'][$part] = $visibility;
            }
        }
        if ($order) {
            $base_order = $id ? (shortcode_display_options(0)['order'] ?? BLOCK_PARTS) : BLOCK_PARTS;
            $remaining = array_values(array_diff(array_unique(array_merge($base_order, BLOCK_PARTS)), $order));
            $positions = [];
            foreach (BLOCK_PARTS as $index => $_part) {
                $choice = $order[$index] ?? '';
                $positions[] = $choice !== '' && !in_array($choice, $positions, true) ? $choice : array_shift($remaining);
            }
            $display['order'] = array_values(array_filter($positions));
        }
    }
    return $display;
}

function display_template_fields(int $id, string $form, array $values): void {
    $template = $values['badgeTemplate'] ?? ($id ? '' : 'review-link');
    echo '<input type="hidden" name="mjrm_display[desktop][badgeTemplate]" value="' .
        esc_attr($template) . '" form="' . esc_attr($form) . '">';
    if ($id && !empty($values['profileTemplateCopy'])) {
        echo '<input type="hidden" name="mjrm_display[desktop][profileTemplateCopy]" value="1" form="' . esc_attr($form) . '">';
    }
}

function preview_devices(): array {
    return [
        'desktop' => ['desktop', __('Desktop', 'medijan-reviews-mosaic-for-google')],
        'tablet' => ['tablet', __('Tablet', 'medijan-reviews-mosaic-for-google')],
        'mobile' => ['smartphone', __('Mobile', 'medijan-reviews-mosaic-for-google')],
    ];
}

function preview_device_buttons(string $class): void {
    ?>
    <div class="<?php echo esc_attr($class); ?>" role="group" aria-label="<?php esc_attr_e('Preview device', 'medijan-reviews-mosaic-for-google'); ?>">
        <?php foreach (preview_devices() as $device => [$icon, $label]) : ?>
            <button class="button mj-template-device" type="button" data-device="<?php echo esc_attr($device); ?>"
                    aria-label="<?php echo esc_attr($label); ?>" title="<?php echo esc_attr($label); ?>"
                    aria-pressed="<?php echo $device === 'desktop' ? 'true' : 'false'; ?>">
                <span class="dashicons dashicons-<?php echo esc_attr($icon); ?>" aria-hidden="true"></span>
            </button>
        <?php endforeach; ?>
    </div>
    <?php
}

function profile_preview(int $id, string $form, ?array $draft = null): void {
    $values = $draft ?? (array) get_option(shortcode_display_key($id), []);
    if (!$id) {
        display_template_fields($id, $form, $values);
    }
    $attributes = array_replace(global_display_sizes(), $draft ?? shortcode_display_options($id), ['profileId' => (string) $id, 'profileLinkMode' => 'none']);
    echo '<div class="mj-preview mj-profile-preview" data-profile="' . esc_attr((string) $id) . '" data-form="' . esc_attr($form) . '" data-nonce="' . esc_attr(wp_create_nonce('mjrm_profile_preview_' . $id)) . '">';
    echo '<div class="mj-preview-heading"><h3>' . esc_html__('Live preview', 'medijan-reviews-mosaic-for-google') . '</h3>';
    if (!$id) {
        echo '<label><input type="checkbox" class="mj-preview-sticky-toggle"> ' . esc_html__('Pin preview while scrolling', 'medijan-reviews-mosaic-for-google') . '</label>';
    }
    preview_device_buttons('mj-live-preview-devices');
    echo '</div>';
    if (!$id) {
        echo '<details class="mj-preview-options"><summary>' . esc_html__('Preview settings', 'medijan-reviews-mosaic-for-google') . '</summary><div class="mj-preview-option-fields">';
        echo '<label>' . esc_html__('Preview rating (optional)', 'medijan-reviews-mosaic-for-google') . ' <input class="mj-preview-rating" type="number" min="1" max="5" step="0.1"></label>';
        echo ' <label>' . esc_html__('Sample as-of date', 'medijan-reviews-mosaic-for-google') . ' <input class="mj-preview-date" type="date"></label>';
        echo ' <label>' . esc_html__('Sample Google Maps text', 'medijan-reviews-mosaic-for-google') . ' <input class="mj-preview-maps" type="text" maxlength="160" placeholder="Google Maps"></label>';
        echo '</div><p class="description">' . esc_html__('Sample values are used only in the preview.', 'medijan-reviews-mosaic-for-google') . '</p></details>';
    }
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared block renderer escapes its dynamic markup.
    echo '<div class="mj-profile-preview-result">' . render_rating_block($attributes, '', null, true) . '</div>';
    echo '<span class="mj-profile-preview-status" role="status"></span></div>';
}

add_action('wp_ajax_mjrm_profile_preview', static function (): void {
    $requested_id = post_text('profile_id');
    $id = account_id($requested_id);
    if (!current_user_can('manage_options') || ($requested_id !== '0' && (!$id || !isset(review_accounts()[$id])))) {
        wp_send_json_error(null, 403);
    }
    check_ajax_referer('mjrm_profile_preview_' . $id);
    $device = option_value(post_text('device'), ['desktop', 'tablet', 'mobile'], 'desktop');
    $raw = post_text('display');
    $input = strlen($raw) <= 40000 ? json_decode($raw, true, 8) : null;
    if (!is_array($input)) {
        wp_send_json_error(null, 400);
    }
    $slot = filter_var(post_text('template_slot'), FILTER_VALIDATE_INT);
    $display = $id
        ? profile_display_options($id, shortcode_display_options(0), $slot === false ? null : $slot)
        : parse_display_form($input);
    $attributes = array_replace(global_display_sizes(), $display);
    $attributes['profileId'] = (string) $id;
    $attributes['editorViewport'] = $device;
    $attributes['previewDate'] = post_text('preview_date');
    $attributes['previewMapsText'] = sanitize_text_field(substr(post_text('preview_maps'), 0, 160));
    $attributes['profileLinkMode'] = 'none';
    $rating = parse_rating(post_text('preview_rating'));
    if ($rating !== null) {
        $attributes['useManualRatings'] = true;
        $attributes['manualRating'] = (string) $rating;
        $attributes['manualCount'] = (string) max(1, (int) (current_rating($id)->review_count ?? 12));
    }
    wp_send_json_success(render_rating_block($attributes, '', null, true));
});
