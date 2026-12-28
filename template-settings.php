<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

function template_slots(): array {
    return [
        1 => 'review-link',
        2 => 'compact-text',
        3 => 'link-only',
        1000001 => 'horizontal-dark',
        1000002 => 'minimal-dark',
        1000003 => 'minimal-rose',
        1000004 => 'snowflakes',
    ];
}

require_once __DIR__ . '/template-defaults.php';

function public_template_ids(): array {
    return ['vertical' => 'review-link', 'horizontal' => 'compact-text', 'minimal' => 'link-only'];
}

function saved_templates(): array {
    $saved = (array) get_option('mj_review_mosaic_templates', []);
    $templates = [];
    $defaults = bundled_template_defaults();
    $old_names = [
        1 => ['Vertical – centred with wordmark and border', 'Vertikal – zentriert mit Wortmarke und Rahmen', 'Vertikal, zentriert mit Wortmarke und Rahmen'],
        2 => ['Horizontal – with G icon, without stars', 'Horizontal – mit G-Icon, ohne Sterne', 'Horizontal, mit G-Icon, ohne Sterne'],
    ];
    foreach (array_keys(template_slots()) as $slot) {
        $templates[$slot] = (array) ($saved[$slot] ?? []) + $defaults[$slot];
        if (in_array($templates[$slot]['name'], $old_names[$slot] ?? [], true)) {
            $templates[$slot]['name'] = $defaults[$slot]['name'];
        }
        $templates[$slot]['display'] = normalize_badge_colours($templates[$slot]['display']);
        $templates[$slot]['display']['badgeTemplate'] ??= $defaults[$slot]['display']['badgeTemplate'];
    }
    foreach ($saved as $slot => $record) {
        if (is_int($slot) && $slot > 3 && !isset($defaults[$slot]) && isset($record['name'], $record['display'])) {
            $templates[$slot] = ['name' => $record['name'], 'display' => normalize_badge_colours($record['display'])];
        }
    }
    return $templates;
}

function template_key(int $slot): string {
    return template_slots()[$slot] ?? 'custom-' . $slot;
}

function template_displays(): array {
    $displays = [];
    foreach (saved_templates() as $slot => $template) {
        $display = $template['display'];
        unset($display['profileUrl'], $display['profileUrlInternal']);
        $displays[template_key($slot)] = $display;
    }
    return $displays;
}

function selected_template_display(array $fallback, string $selected): array {
    $key = public_template_ids()[$selected] ?? $selected;
    $slot = array_search($key, template_slots(), true);
    if ($slot === false && preg_match('/^custom-([1-9][0-9]*)$/D', $key, $match)) {
        $slot = (int) $match[1];
    }
    $template = $slot && template_key($slot) === $key ? (saved_templates()[$slot]['display'] ?? null) : null;
    if ($template === null) {
        return $fallback;
    }
    unset($template['profileUrl'], $template['profileUrlInternal']);
    return translated_template_display($slot, $template) + array_intersect_key($fallback, array_fill_keys(['profileUrl', 'profileUrlInternal'], true));
}

function template_capture_controls(int $selected_slot = 0): void {
    $templates = saved_templates();
    ?>
    <details class="mj-template-save-options">
        <summary><?php esc_html_e('Save as template', 'medijan-reviews-mosaic-for-google'); ?></summary>
        <div class="mj-template-capture">
            <label for="mj-template-slot"><?php esc_html_e('Destination template', 'medijan-reviews-mosaic-for-google'); ?></label>
            <select id="mj-template-slot" name="mjrm_template_slot">
                <option value="0"><?php esc_html_e('Select a template', 'medijan-reviews-mosaic-for-google'); ?></option>
                <?php foreach ($templates as $slot => $template) : ?>
                    <option value="<?php echo esc_attr((string) $slot); ?>" <?php selected($selected_slot, $slot); ?>><?php echo esc_html(template_choice_label($slot, $template['name'])); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button" name="mjrm_display_action" value="overwrite"><?php esc_html_e('Overwrite selected template', 'medijan-reviews-mosaic-for-google'); ?></button>
        </div>
        <div class="mj-template-capture">
            <label for="mj-new-template-name"><?php esc_html_e('New template name', 'medijan-reviews-mosaic-for-google'); ?></label>
            <input id="mj-new-template-name" type="text" name="mjrm_new_template_name" maxlength="120">
            <button type="submit" class="button" name="mjrm_display_action" value="create"><?php esc_html_e('Create template', 'medijan-reviews-mosaic-for-google'); ?></button>
        </div>
        <details class="mj-template-transfer">
            <summary><?php esc_html_e('Transfer template settings', 'medijan-reviews-mosaic-for-google'); ?></summary>
            <p id="mj-template-transfer-hint" class="description"><?php esc_html_e('Copy the current design as JSON or paste template settings from another installation. Import saves a design draft.', 'medijan-reviews-mosaic-for-google'); ?></p>
            <textarea id="mj-template-transfer-json" class="large-text code" rows="10" spellcheck="false"
                aria-label="<?php esc_attr_e('Template settings (JSON)', 'medijan-reviews-mosaic-for-google'); ?>"
                aria-describedby="mj-template-transfer-hint"></textarea>
            <div class="mj-template-capture">
                <button class="button mj-template-export" type="button"><?php esc_html_e('Export', 'medijan-reviews-mosaic-for-google'); ?></button>
                <button class="button mj-template-import" type="button"><?php esc_html_e('Import / Save', 'medijan-reviews-mosaic-for-google'); ?></button>
                <span class="mj-template-transfer-status" role="status"></span>
            </div>
        </details>
    </details>
    <?php
}

function save_template_capture(array $display, bool $create): void {
    $templates = (array) get_option('mj_review_mosaic_templates', []);
    if ($create) {
        $name = sanitize_text_field(post_text('mjrm_new_template_name'));
        if ($name === '') {
            global_settings_redirect('template_name_required');
        }
        $custom_slots = array_diff(array_keys($templates), array_keys(template_slots()));
        $slot = max((int) get_option('mj_review_mosaic_last_template_slot', 3),
            max(array_merge([3], array_map('intval', $custom_slots)))) + 1;
        while (isset(template_slots()[$slot])) {
            ++$slot;
        }
        update_option('mj_review_mosaic_last_template_slot', $slot, false);
        $templates[$slot]['name'] = $name;
    } else {
        $slot = (int) post_text('mjrm_template_slot');
        if (!isset(saved_templates()[$slot])) {
            global_settings_redirect('template_selection_required');
        }
    }
    if (isset(template_slots()[$slot])) {
        $display['badgeTemplate'] = bundled_template_defaults()[$slot]['display']['badgeTemplate'];
    }
    $templates[$slot]['display'] = $display;
    update_option('mj_review_mosaic_templates', $templates, false);
    template_redirect('template_saved');
}

function template_redirect(string $notice): void {
    wp_safe_redirect(add_query_arg(['page' => 'mjrm-review-mosaic', 'mjrm_notice' => $notice], admin_url('options-general.php')) . '#mj-templates');
    exit;
}

add_action('admin_post_mjrm_rename_template', static function (): void {
    account_post('mjrm_rename_template');
    $slot = (int) post_text('mjrm_template_slot');
    $name = sanitize_text_field(post_text('mjrm_template_name'));
    if (!isset(saved_templates()[$slot]) || $name === '') {
        template_redirect('error');
    }
    $templates = (array) get_option('mj_review_mosaic_templates', []);
    $templates[$slot]['name'] = $name;
    update_option('mj_review_mosaic_templates', $templates, false);
    template_redirect('template_name_saved');
});

add_action('admin_post_mjrm_apply_template', static function (): void {
    account_post('mjrm_apply_template');
    $slot = (int) post_text('mjrm_template_slot');
    $templates = saved_templates();
    if (!isset($templates[$slot])) {
        template_redirect('error');
    }
    wp_safe_redirect(add_query_arg([
        'page' => 'mjrm-review-mosaic',
        'mjrm_edit_template' => $slot,
        'mjrm_notice' => 'template_loaded',
    ], admin_url('options-general.php')) . '#mj-global-settings');
    exit;
});

add_action('admin_post_mjrm_reset_bundled_template', static function (): void {
    $slot = (int) post_text('mjrm_template_slot');
    account_post('mjrm_reset_bundled_template_' . $slot);
    if (!isset(template_slots()[$slot]) || post_text('mjrm_reset_confirmed') !== '1') {
        template_redirect('error');
    }
    $saved = (array) get_option('mj_review_mosaic_templates', []);
    unset($saved[$slot]['display']);
    if (empty($saved[$slot])) {
        unset($saved[$slot]);
    }
    update_option('mj_review_mosaic_templates', $saved, false);
    template_redirect('template_reset');
});

add_action('admin_post_mjrm_delete_custom_template', static function (): void {
    $slot = (int) post_text('mjrm_template_slot');
    account_post('mjrm_delete_custom_template_' . $slot);
    $saved = (array) get_option('mj_review_mosaic_templates', []);
    if ($slot <= 3 || isset(template_slots()[$slot]) || !isset($saved[$slot]['name'], $saved[$slot]['display']) || post_text('mjrm_reset_confirmed') !== '1') {
        template_redirect('error');
    }
    update_option('mj_review_mosaic_last_template_slot', max($slot, (int) get_option('mj_review_mosaic_last_template_slot', 3)), false);
    unset($saved[$slot]);
    update_option('mj_review_mosaic_templates', $saved, false);
    template_redirect('template_deleted');
});

function render_template_preview(array $display, string $device): string {
    return render_rating_block(array_replace($display, [
        'editorViewport' => $device, 'useManualRatings' => true, 'manualCount' => '63',
        'manualRating' => '4.8', 'profileLinkMode' => 'none',
    ]), '', null, true);
}

function saved_template_settings(): void {
    $templates = saved_templates();
    ?>
    <section id="mj-templates" class="mj-settings-section" aria-labelledby="mj-templates-heading">
        <h2 id="mj-templates-heading"><?php esc_html_e('Templates', 'medijan-reviews-mosaic-for-google'); ?></h2>
        <div class="mj-template-gallery">
            <?php foreach ($templates as $slot => $template) :
                $display = $template['display'];
                $wide = ($display['layoutType'] ?? 'flex') === 'flex' &&
                    in_array($display['flow'] ?? 'row', ['row', 'row-reverse'], true) && empty($display['lineBreaks']);
                ?>
                <a class="mj-template-tile<?php if ($wide) { echo ' mj-template-tile-wide'; } ?>" href="<?php echo esc_attr('#mj-template-' . $slot); ?>">
                    <div class="mj-template-thumbnail" aria-hidden="true"><div class="mj-template-artwork">
                        <?php
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared renderer escapes dynamic markup.
                        echo render_template_preview($display, 'desktop');
                        ?>
                    </div></div>
                    <strong><?php echo esc_html(template_choice_label($slot, $template['name'])); ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
        <?php foreach ($templates as $slot => $template) : ?>
            <details class="mj-template-card" id="<?php echo esc_attr('mj-template-' . $slot); ?>">
                <summary><strong><?php echo esc_html(template_choice_label($slot, $template['name'])); ?></strong>
                    <code><?php echo esc_html('[mjrm_google_reviews template="' . (array_search(template_key($slot), public_template_ids(), true) ?: template_key($slot)) . '"]'); ?></code>
                </summary>
                <?php preview_device_buttons('mj-template-preview-toolbar'); ?>
                <?php foreach (array_keys(preview_devices()) as $device) : ?>
                    <div class="mj-preview" data-mj-template-device="<?php echo esc_attr($device); ?>" <?php echo $device === 'desktop' ? '' : 'hidden'; ?>>
                        <?php
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared renderer escapes dynamic markup.
                        echo render_template_preview($template['display'], $device);
                        ?>
                    </div>
                <?php endforeach; ?>
                <div class="mj-template-toolbar">
                <?php form_open('mjrm_rename_template', 'mj-template-name-' . $slot); ?>
                <input type="hidden" name="mjrm_template_slot" value="<?php echo esc_attr((string) $slot); ?>">
                <label><?php esc_html_e('Template name', 'medijan-reviews-mosaic-for-google'); ?>
                    <input type="text" name="mjrm_template_name" required value="<?php echo esc_attr($template['name']); ?>">
                </label>
                <button class="button" type="submit"><?php esc_html_e('Save name', 'medijan-reviews-mosaic-for-google'); ?></button>
                </form>
                <?php form_open('mjrm_apply_template', 'mj-template-apply-' . $slot); ?>
                <input type="hidden" name="mjrm_template_slot" value="<?php echo esc_attr((string) $slot); ?>">
                <button class="button" type="submit"><?php esc_html_e('Edit in Badge Designer', 'medijan-reviews-mosaic-for-google'); ?></button>
                </form>
                <?php if (isset(template_slots()[$slot])) : ?>
                <?php form_open('mjrm_reset_bundled_template', 'mj-template-reset-' . $slot, 'mjrm_reset_bundled_template_' . $slot); ?>
                <input type="hidden" name="mjrm_template_slot" value="<?php echo esc_attr((string) $slot); ?>">
                <input type="hidden" name="mjrm_reset_confirmed" value="0">
                <button class="button mj-template-confirm" type="submit"
                        data-confirm="<?php esc_attr_e('Reset the appearance of this template to the bundled defaults?', 'medijan-reviews-mosaic-for-google'); ?>">
                    <?php esc_html_e('Reset defaults', 'medijan-reviews-mosaic-for-google'); ?>
                </button>
                </form>
                <?php else : ?>
                <?php form_open('mjrm_delete_custom_template', 'mj-template-delete-' . $slot, 'mjrm_delete_custom_template_' . $slot); ?>
                <input type="hidden" name="mjrm_template_slot" value="<?php echo esc_attr((string) $slot); ?>">
                <input type="hidden" name="mjrm_reset_confirmed" value="0">
                <button class="button mj-template-confirm" type="submit"
                        data-confirm="<?php esc_attr_e('Permanently delete this template? Blocks and shortcodes that use it will fall back to their default display.', 'medijan-reviews-mosaic-for-google'); ?>">
                    <?php esc_html_e('Delete template', 'medijan-reviews-mosaic-for-google'); ?>
                </button>
                </form>
                <?php endif; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </section>
    <?php
}

/**
 * Transfer the same device settings accepted by the designer's save form.
 */
add_action('wp_ajax_mjrm_transfer_template', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(null, 403);
    }
    check_ajax_referer('mjrm_profile_preview_0');

    $raw = post_text('display');
    $input = strlen($raw) <= 40000 ? json_decode($raw, true, 8) : null;
    if (!is_array($input) || !is_array($input['desktop'] ?? null)) {
        wp_send_json_error(null, 400);
    }

    $display = parse_display_form($input);
    if (!$display) {
        wp_send_json_error(null, 400);
    }

    $url_input = post_text('profile_url');
    $internal = post_text('profile_url_internal') === '1';
    $url = valid_profile_target($url_input, $internal);
    if ($url_input !== '' && $url === '') {
        wp_send_json_error('link_invalid', 400);
    }

    $draft = ['display' => $display, 'url' => $url, 'internal' => $internal];
    update_option('mj_review_mosaic_global_draft', $draft, false);
    ob_start();
    shortcode_display_editor(0, 'mj-shortcode-defaults-form', $display, $draft);
    wp_send_json_success([
        'fields' => ob_get_clean(),
        'preset' => $display['badgeTemplate'] ?? 'review-link',
    ]);
});
