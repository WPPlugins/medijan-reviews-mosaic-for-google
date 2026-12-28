<?php

namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

function save_logo_slots(): void {
    account_post('mjrm_save_logo_slots');
    $assigned = [];
    $previous = (array) get_option('mj_review_mosaic_logo_slots', []);
    foreach (array_keys(logo_slots()) as $key) {
        $value = post_text('mjrm_logo_' . $key);
        if ($value !== '' && $value !== '0') {
            if (!ctype_digit($value) || ((int) $value !== (int) ($previous[$key] ?? 0) && !local_logo_attachment((int) $value))) {
                logo_settings_result('logo_media_invalid');
            }
            $assigned[$key] = (int) $value;
        }
    }
    update_option('mj_review_mosaic_logo_slots', $assigned, false);
    logo_settings_result('logo_media_saved');
}

add_action('admin_post_mjrm_save_logo_slots', __NAMESPACE__ . '\\save_logo_slots');
add_action('wp_ajax_mjrm_save_logo_slots', __NAMESPACE__ . '\\save_logo_slots');

function logo_settings_result(string $notice): void {
    if (wp_doing_ajax()) {
        $messages = logo_settings_notices();
        if ($notice === 'logo_media_saved') {
            wp_send_json_success([
                'message' => $messages[$notice],
                'labels' => logo_choices(),
            ]);
        }
        wp_send_json_error($messages[$notice], 400);
    }
    wp_safe_redirect(add_query_arg(['page' => 'mjrm-review-mosaic', 'mjrm_notice' => $notice], admin_url('options-general.php')) . '#mj-logo-media');
    exit;
}

function logo_settings_notices(): array {
    return [
        'logo_media_saved' => __('Logo links saved.', 'medijan-reviews-mosaic-for-google'),
        'logo_media_invalid' => __('Choose a PNG, JPEG, WebP or supported SVG image hosted on this WordPress site.', 'medijan-reviews-mosaic-for-google'),
    ];
}

function logo_media_settings(string $notice, array $notices): void {
    $assigned = (array) get_option('mj_review_mosaic_logo_slots', []);
    ?>
    <details id="mj-logo-media" class="mj-profile-section"<?php if (isset($notices[$notice])) { echo ' open'; } ?>>
        <summary><?php esc_html_e('Logos from the Media Library', 'medijan-reviews-mosaic-for-google'); ?></summary>
        <p class="mj-logo-media-status" role="status"
            data-error="<?php esc_attr_e('Logo links could not be saved. Please try again.', 'medijan-reviews-mosaic-for-google'); ?>"><?php
            echo esc_html($notices[$notice] ?? '');
        ?></p>
        <p><?php esc_html_e('Upload or select your own logo and link it to a slot. Use Google artwork only if you have the right to use it and follow Google’s guidelines. Empty slots display a placeholder.', 'medijan-reviews-mosaic-for-google'); ?></p>
        <p><a href="https://partnermarketinghub.withgoogle.com/brands/google/branding-guidelines/how-to-show-googles-brand/#logos-and-icons" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Official Google artwork and guidelines (new tab)', 'medijan-reviews-mosaic-for-google'); ?></a></p>
        <?php form_open('mjrm_save_logo_slots', 'mj-logo-media-form'); ?>
        <table class="form-table" role="presentation"><tbody>
        <?php foreach (logo_slots() as $key => $slot) :
            $id = (int) ($assigned[$key] ?? 0);
            $image = local_logo_attachment($id);
            ?>
            <tr class="mj-logo-media-row">
                <th scope="row"><?php echo esc_html($slot['label']); ?></th>
                <td>
                    <input type="hidden" name="<?php echo esc_attr('mjrm_logo_' . $key); ?>" value="<?php echo esc_attr((string) $id); ?>">
                    <img class="mj-logo-media-preview" <?php if (!$image) { echo 'hidden'; } ?> alt=""
                        <?php if ($image) : ?>src="<?php echo $image['inline'] ? esc_attr($image['src']) : esc_url($image['src']); ?>"<?php endif; ?>>
                    <button class="button mj-logo-media-pick" type="button" aria-label="<?php
                        /* translators: %s: logo slot name. */
                        echo esc_attr(sprintf(__('Select image for %s', 'medijan-reviews-mosaic-for-google'), $slot['label']));
                    ?>"><?php esc_html_e('Select image', 'medijan-reviews-mosaic-for-google'); ?></button>
                    <button class="button mj-logo-media-clear" type="button" <?php if (!$id) { echo 'hidden'; } ?>><?php esc_html_e('Unlink image', 'medijan-reviews-mosaic-for-google'); ?></button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>
        <p class="description"><?php esc_html_e('Click Save logos to apply your selections to the badges.', 'medijan-reviews-mosaic-for-google'); ?></p>
        <?php submit_button(__('Save logos', 'medijan-reviews-mosaic-for-google')); ?>
        </form>
    </details>
    <?php
}

function settings_row(string $id, string $label, string $description, string $field): void {
    echo '<tr><th scope="row"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Form controls assembled by the escaping helpers below.
    echo $field;
    echo '<p class="description" id="' . esc_attr($id . '-description') . '">' . esc_html($description) . '</p></td></tr>';
}

function input_field(string $id, string $name, string $value, string $type = 'text', array $extra = []): string {
    $attributes = ['id' => $id, 'name' => $name, 'type' => $type, 'value' => $value, 'aria-describedby' => $id . '-description'] + $extra;
    $markup = '<input';
    foreach ($attributes as $key => $val) {
        $markup .= ' ' . esc_attr($key) . '="' . esc_attr($val) . '"';
    }
    return $markup . '>';
}

function checkbox_field(string $id, string $name, bool $active): string {
    return '<input type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr($name) .
        '" aria-describedby="' . esc_attr($id . '-description') . '" value="1"' . checked($active, true, false) . '>';
}

function select_field(string $id, string $name, string $current, array $choices, string $form = ''): string {
    $field = '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" aria-describedby="' . esc_attr($id . '-description') . '"' . ($form !== '' ? ' form="' . esc_attr($form) . '"' : '') . '>';
    foreach ($choices as $value => $label) {
        $field .= '<option value="' . esc_attr($value) . '"' . selected($current, (string) $value, false) .
            '>' . esc_html($label) . '</option>';
    }
    return $field . '</select>';
}

function form_open(string $action, string $id = '', string $nonce_action = ''): void {
    echo '<form method="post" id="' . esc_attr($id) . '" action="' . esc_url(admin_url('admin-post.php')) .
        '"><input type="hidden" name="action" value="' . esc_attr($action) . '">';
    wp_nonce_field($nonce_action ?: $action);
}

function rating_facts(object $row): void {
    echo '<dl class="mj-location-facts">';
    $facts = [
        __('Last retrieval date and time', 'medijan-reviews-mosaic-for-google') =>
            wp_date(get_option('date_format') . ', ' . get_option('time_format'), strtotime($row->updated_at . ' UTC')),
        __('Review count', 'medijan-reviews-mosaic-for-google') => number_format_i18n((int) $row->review_count),
        __('Average rating', 'medijan-reviews-mosaic-for-google') => $row->rating === null ? '—' : number_format_i18n((float) $row->rating, 1),
    ];
    foreach ($facts as $label => $value) {
        echo '<div><dt>' . esc_html($label) . '</dt><dd>' . esc_html($value) . '</dd></div>';
    }
    echo '</dl>';
}

function profile_status_icon(string $state): string {
    return ['success' => '✓', 'error' => '✕', 'info' => 'ⓘ'][$state];
}

function direct_profile_status(int $id, array $account): array {
    if (empty($account['enabled'])) {
        return ['info', __('Automatic retrieval is off.', 'medijan-reviews-mosaic-for-google'), null];
    }
    $status = get_option('mj_review_mosaic_sync_' . $id, []);
    $code = $status['code'] ?? '';
    $row = snapshot(account_source($id));
    if ($row && ($row->place_id !== $account['location'] || $row->updated_at <= cutoff())) {
        $row = null;
    }
    if ($code === 'success' && !$row) {
        return ['error', __('No current Google ratings available. Select Retrieve now to refresh them.', 'medijan-reviews-mosaic-for-google'), null];
    }
    if ($code === '') {
        return ['info', sync_status($id), null];
    }
    return [$code === 'success' ? 'success' : 'error', sync_status($id, $code), $row];
}

function account_settings(int $open_profile = 0, bool $open_appearance = false): void {
    $templates = saved_templates();
    ?>
    <p><?php esc_html_e('Display your ratings free of charge with manual values. Each profile has a name you can edit and a fixed shortcode ID. You can select a profile in the block or use its shortcode.', 'medijan-reviews-mosaic-for-google'); ?></p>
    <p><?php esc_html_e('Select a design template for each profile. Blocks can override the profile design.', 'medijan-reviews-mosaic-for-google'); ?></p>
    <p><?php esc_html_e('New profiles use manual entry by default. Under Basics, choose manual entry, the optional medijan service or your own Google Business Profile API connection.', 'medijan-reviews-mosaic-for-google'); ?></p>
    <p><strong><?php echo esc_html__('Only businesses, self-employed professionals acting in that capacity and eligible public-sector customers may subscribe. No consumer orders. The free plugin is available to everyone.', 'medijan-reviews-mosaic-for-google'); ?></strong></p>
    <?php form_open('mjrm_add_profile', 'mj-add-profile'); ?>
    <p class="submit">
        <button type="submit" class="button mj-add-location"><?php esc_html_e('+ Add location', 'medijan-reviews-mosaic-for-google'); ?>
            <?php for ($ring = 0; $ring < 5; $ring++) : ?>
                <span class="mj-location-ring" aria-hidden="true" style="--mj-ring-delay:<?php echo esc_attr((string) ($ring * 100)); ?>ms"></span>
            <?php endfor; ?>
        </button>
    </p>
    </form>
    <?php if (licensed_sync()) : ?>
        <p><?php esc_html_e('The previous server-configured Google profile remains the default profile and continues to sync.', 'medijan-reviews-mosaic-for-google'); ?></p>
        <p><?php echo esc_html(sync_status(0)); ?></p>
        <?php sync_button(0); ?>
    <?php endif; ?>
    <?php foreach (review_accounts() as $id => $account) : ?>
        <?php
        $connection = managed_connection($id);
        $source = profile_source($account, $connection);
        $profile_status = null;
        if ($source === 'google') {
            $profile_status = direct_profile_status($id, $account);
        } elseif (($connection['version'] ?? 0) === 2) {
            $profile_status = managed_profile_status($id, $connection);
        }
        if ($profile_status) {
            [$state, $message, $row] = $profile_status;
            $icon = profile_status_icon($state);
        }
        $saved_display = (array) get_option(shortcode_display_key($id), []);
        $slot = (int) ($saved_display['profileTemplateSlot'] ?? ($saved_display ? -1 : 0));
        if ($slot > 0 && !isset($templates[$slot])) {
            $slot = 0;
        }
        ?>
        <details class="mj-profile" id="mj-profile-<?php echo esc_attr($id); ?>"<?php if ($id === $open_profile) { echo ' open'; } ?>>
            <summary><strong><?php echo esc_html($account['label']); ?></strong>
                <code><?php echo esc_html('[mjrm_google_reviews_' . $id . ']'); ?></code>
                <?php if ($profile_status && $message !== '') : ?>
                    <span class="mj-sync-indicator mj-sync-<?php echo esc_attr($state); ?>" title="<?php echo esc_attr($message); ?>">
                        <span aria-hidden="true"><?php echo esc_html($icon); ?></span>
                        <span class="screen-reader-text"><?php echo esc_html($message); ?></span>
                    </span>
                <?php endif; ?>
            </summary>
            <?php if ($connection) { managed_settings($id, $profile_status); } ?>
            <?php if ($source === 'google') : ?>
                <div class="notice inline mj-location-status notice-<?php echo esc_attr($state); ?>">
                    <p class="mj-location-result" role="status"><span aria-hidden="true"><?php echo esc_html($icon); ?></span> <?php echo esc_html($message); ?></p>
                    <?php if ($row) { rating_facts($row); } ?>
                </div>
                <?php if (!empty($account['enabled'])) { sync_button($id); } ?>
            <?php endif; ?>
            <details class="mj-profile-section"<?php if (!$connection) { echo ' open'; } ?>>
                <summary><?php esc_html_e('Basics', 'medijan-reviews-mosaic-for-google'); ?></summary>
                <?php
            $sources = [
                'manual' => __('Manual entry (free)', 'medijan-reviews-mosaic-for-google'),
                'managed' => __('medijan service (€5 per month per location)', 'medijan-reviews-mosaic-for-google'),
                'google' => __('Own Google Business Profile API (advanced)', 'medijan-reviews-mosaic-for-google'),
            ];
            ?>
            <div class="mj-source-picker">
                <label for="mj-source-<?php echo esc_attr($id); ?>"><strong><?php esc_html_e('Data source', 'medijan-reviews-mosaic-for-google'); ?></strong></label>
                <select id="mj-source-<?php echo esc_attr($id); ?>" name="data_source" form="mj-profile-form-<?php echo esc_attr($id); ?>" <?php disabled((bool) $connection); ?>>
                    <?php foreach ($sources as $key => $title) : ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($source, $key); ?>><?php echo esc_html($title); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($connection) : ?>
                    <p class="description"><?php esc_html_e('Remove the medijan connection before changing the source. Manage any active subscription first.', 'medijan-reviews-mosaic-for-google'); ?></p>
                <?php endif; ?>
            </div>
            <?php if (!$connection) : ?>
                <div data-mj-source="managed" <?php if ($source !== 'managed') { echo 'hidden'; } ?>>
                    <?php if ($source === 'google') : ?>
                        <p><?php esc_html_e('Save the profile to stop direct retrieval before connecting the medijan service.', 'medijan-reviews-mosaic-for-google'); ?></p>
                    <?php elseif (account_key() === '' || managed_origin() === '') : ?>
                        <p><?php esc_html_e('Check the service URL, PHP Sodium and your encryption key.', 'medijan-reviews-mosaic-for-google'); ?></p>
                    <?php else : ?>
                        <?php managed_settings($id); ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php form_open('mjrm_save_profile', 'mj-profile-form-' . $id); ?>
            <input type="hidden" name="profile_id" value="<?php echo esc_attr($id); ?>">
            <table class="form-table" role="presentation"><tbody>
            <?php
            $prefix = 'mj-profile-' . $id . '-';
            $fields = [
                'label' => [__('Profile name', 'medijan-reviews-mosaic-for-google'), __('Name shown in the block dropdown. The numeric shortcode ID stays fixed.', 'medijan-reviews-mosaic-for-google'), 'text'],
                'count' => [__('Review count', 'medijan-reviews-mosaic-for-google'), __('Manual fallback. Leave empty if this profile has no manual rating.', 'medijan-reviews-mosaic-for-google'), 'number'],
                'rating' => [__('Average rating', 'medijan-reviews-mosaic-for-google'), __('Enter 1 to 5 with up to one decimal place, or leave empty for zero reviews.', 'medijan-reviews-mosaic-for-google'), 'text'],
                'url' => [__('Link target', 'medijan-reviews-mosaic-for-google'), __('Google HTTPS link or an internal address if enabled below.', 'medijan-reviews-mosaic-for-google'), 'text'],
                'internal' => [__('Internal link target', 'medijan-reviews-mosaic-for-google'), __('Use for a relative URL or an anchor such as #reviews. Opens in the same tab.', 'medijan-reviews-mosaic-for-google'), 'checkbox'],
                'location' => [__('Google location', 'medijan-reviews-mosaic-for-google'), __('Use accounts/ACCOUNT_ID/locations/LOCATION_ID from Google Business Profile.', 'medijan-reviews-mosaic-for-google'), 'text'],
                'client_id' => [__('OAuth client ID', 'medijan-reviews-mosaic-for-google'), __('Client ID of the OAuth application approved for the Google account.', 'medijan-reviews-mosaic-for-google'), 'text'],
                'client_secret' => [__('OAuth client secret', 'medijan-reviews-mosaic-for-google'), __('Leave blank to keep the encrypted secret already stored.', 'medijan-reviews-mosaic-for-google'), 'password'],
                'refresh_token' => [__('OAuth refresh token', 'medijan-reviews-mosaic-for-google'), __('Grant offline access in Google. Leave blank to keep the encrypted token.', 'medijan-reviews-mosaic-for-google'), 'password'],
                'enabled' => [__('Enable automatic retrieval', 'medijan-reviews-mosaic-for-google'), __('WordPress retrieves the review count and average daily. Each successful update replaces the previous values. The badge uses Google data for up to 48 hours after retrieval.', 'medijan-reviews-mosaic-for-google'), 'checkbox'],
            ];
            if (managed_subscription_confirmed($connection)) {
                unset($fields['count'], $fields['rating']);
            }
            foreach ($fields as $name => [$label, $help, $type]) {
                if ($name === 'location') {
                    ?>
                    </tbody></table>
                    <details data-mj-source="google" class="mj-profile-section" <?php echo $source === 'google' ? 'open' : 'hidden'; ?>>
                        <summary><?php esc_html_e('Own Google API connection (advanced)', 'medijan-reviews-mosaic-for-google'); ?></summary>
                        <p><?php esc_html_e('Use an approved Google Cloud project and a verified location you manage. No medijan subscription is required. Google requests management permission. The plugin only reads the rating and review count.', 'medijan-reviews-mosaic-for-google'); ?></p>
                        <p><?php esc_html_e('Enter the location path and OAuth credentials, enable retrieval and save the profile. Then select Retrieve now. When changing the client ID, enter both secrets again.', 'medijan-reviews-mosaic-for-google'); ?></p>
                        <?php if (account_key() === '') : ?>
                            <p><?php esc_html_e('OAuth credentials cannot be encrypted. Configure a stable encryption key and enable PHP Sodium.', 'medijan-reviews-mosaic-for-google'); ?></p>
                        <?php endif; ?>
                        <table class="form-table" role="presentation"><tbody>
                    <?php
                }
                $field_id = $prefix . $name;
                $value = $account[$name];
                if ($type === 'checkbox') {
                    $field = checkbox_field($field_id, $name, (bool) $value);
                } else {
                    $extra = $type === 'number' ? ['min' => '0', 'step' => '1'] : ['class' => 'regular-text'];
                    if ($type === 'password') {
                        $extra['autocomplete'] = 'new-password';
                        if ($value) {
                            $extra['placeholder'] = __('Stored', 'medijan-reviews-mosaic-for-google');
                        }
                        $value = '';
                    }
                    $field = input_field($field_id, $name, (string) $value, $type, $extra);
                }
                settings_row($field_id, $label, $help, $field);
            }
            ?>
            </tbody></table>
            </details>
            </form>
            </details>
            <details class="mj-profile-section"<?php if ($id === $open_profile && $open_appearance) { echo ' open'; } ?>>
                <summary><?php esc_html_e('Appearance', 'medijan-reviews-mosaic-for-google'); ?></summary>
                <div class="mj-profile-template-picker">
                    <label for="mj-profile-template-<?php echo esc_attr($id); ?>"><?php esc_html_e('Badge template', 'medijan-reviews-mosaic-for-google'); ?></label>
                    <select id="mj-profile-template-<?php echo esc_attr($id); ?>" name="mjrm_profile_template" form="<?php echo esc_attr('mj-profile-form-' . $id); ?>">
                        <?php if ($slot === -1) : ?>
                            <option value="-1" selected><?php esc_html_e('Keep previously saved appearance', 'medijan-reviews-mosaic-for-google'); ?></option>
                        <?php endif; ?>
                        <option value="0" <?php selected($slot, 0); ?>><?php esc_html_e('Use global display settings', 'medijan-reviews-mosaic-for-google'); ?></option>
                        <?php foreach ($templates as $template_slot => $template) : ?>
                            <option value="<?php echo esc_attr($template_slot); ?>" <?php selected($slot, $template_slot); ?>><?php echo esc_html(template_choice_label($template_slot, $template['name'])); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php profile_preview($id, 'mj-profile-form-' . $id); ?>
            </details>
            <p><button type="submit" class="button" form="<?php echo esc_attr('mj-profile-form-' . $id); ?>"><?php esc_html_e('Save profile', 'medijan-reviews-mosaic-for-google'); ?></button></p>
            <details class="mj-delete-profile">
                <summary><?php esc_html_e('Delete profile', 'medijan-reviews-mosaic-for-google'); ?></summary>
                <p><?php esc_html_e('This permanently removes the profile and its stored data. Blocks and shortcodes that use its ratings will stop displaying them.', 'medijan-reviews-mosaic-for-google'); ?></p>
                <?php form_open('mjrm_delete_profile', 'mj-delete-profile-' . $id, 'mjrm_delete_profile_' . $id); ?>
                <input type="hidden" name="profile_id" value="<?php echo esc_attr($id); ?>">
                <?php submit_button(__('Permanently delete profile', 'medijan-reviews-mosaic-for-google'), 'delete'); ?>
                </form>
            </details>
        </details>
    <?php endforeach;
}

function sync_button(int $id): void {
    form_open('mjrm_sync_profile', 'mj-sync-profile-' . $id);
    echo '<input type="hidden" name="profile_id" value="' . esc_attr($id) . '">';
    submit_button(__('Retrieve now', 'medijan-reviews-mosaic-for-google'), 'secondary');
    echo '</form>';
}

function about_settings(): void {
    $asset = plugins_url('assets/', __FILE__);
    $support = 'https://wordpress.org/support/plugin/medijan-reviews-mosaic-for-google/';
    $donation = 'https://www.paypal.com/donate/?hosted_button_id=U8CXSTMTA9DQ4&source=qr';
    ?>
    <section class="mj-settings-section mj-about" aria-labelledby="mj-about-heading">
        <h2 id="mj-about-heading"><?php esc_html_e('About this plugin', 'medijan-reviews-mosaic-for-google'); ?></h2>
        <div class="mj-about-credit">
            <span><?php
                /* translators: 1: Plugin name, 2: Plugin version. */
                echo esc_html(sprintf(__('%1$s version %2$s, developed by', 'medijan-reviews-mosaic-for-google'),
                    __('medijan Reviews Mosaic for Google', 'medijan-reviews-mosaic-for-google'), VERSION));
            ?></span>
            <a href="https://www.medijan.de/" title="<?php esc_attr_e('medijan multimediaproductions Website', 'medijan-reviews-mosaic-for-google'); ?>">
                <img width="97" height="50" src="<?php echo esc_url($asset . 'medijan-logo.png'); ?>" alt="medijan multimediaproductions">
            </a>
        </div>
        <p><?php esc_html_e('This plugin is free and contains no advertising.', 'medijan-reviews-mosaic-for-google'); ?></p>
        <p><?php esc_html_e('The plugin does not include the Google G or the Google wordmark because Google’s download terms do not grant a GPL-compatible redistribution licence. If you have permission to use the artwork, you can upload it to your Media Library and link it under Global settings.', 'medijan-reviews-mosaic-for-google'); ?>
            <a href="https://about.google/brand-resource-center/guidance/user-reviews/"><?php esc_html_e('Google’s brand guidelines for reviews', 'medijan-reviews-mosaic-for-google'); ?></a>
        </p>
        <ul class="mj-about-links">
            <li><a href="<?php echo esc_url($support); ?>"><?php esc_html_e('Help & support', 'medijan-reviews-mosaic-for-google'); ?></a></li>
            <li><a href="<?php echo esc_url($support . 'reviews/#new-post'); ?>"><?php esc_html_e('Rate this plugin on WordPress.org', 'medijan-reviews-mosaic-for-google'); ?></a></li>
        </ul>
        <div class="mj-about-donation">
            <div>
                <h3><?php esc_html_e('Support development', 'medijan-reviews-mosaic-for-google'); ?></h3>
                <p><?php esc_html_e('If you enjoy the plugin, a voluntary donation is welcome.', 'medijan-reviews-mosaic-for-google'); ?></p>
                <a class="mj-donate-button" href="<?php echo esc_url($donation); ?>">
                    <?php esc_html_e('Donate with PayPal', 'medijan-reviews-mosaic-for-google'); ?>
                </a>
            </div>
            <img class="mj-donate-qr" width="140" height="139" src="<?php echo esc_url($asset . 'donate-qr.png'); ?>"
                 alt="<?php esc_attr_e('QR code for the same PayPal donation link', 'medijan-reviews-mosaic-for-google'); ?>" loading="lazy">
        </div>
    </section>
    <?php
}

function settings(): void {
    if (!current_user_can('manage_options')) {
        return;
    }
    $logo_notices = logo_settings_notices();
    $notices = account_notices() + [
        'saved' => __('Manual ratings saved.', 'medijan-reviews-mosaic-for-google'),
        'star_invalid' => __('Use an SVG of up to 16 KB with a viewBox and simple vector shapes.', 'medijan-reviews-mosaic-for-google'),
        'link_invalid' => __('Enter a valid HTTPS URL or an internal target that matches the link setting.', 'medijan-reviews-mosaic-for-google'),
        'logo_saved' => __('Display settings saved.', 'medijan-reviews-mosaic-for-google'),
        'logo_invalid' => __('Choose an available logo and a valid star colour.', 'medijan-reviews-mosaic-for-google'),
        'invalid' => __('Enter a whole review count and, for a positive count, a rating from 1 to 5.', 'medijan-reviews-mosaic-for-google'),
        'draft_saved' => __('Badge draft saved. Public display settings are unchanged.', 'medijan-reviews-mosaic-for-google'),
        'template_name_required' => __('Enter a name to create a template.', 'medijan-reviews-mosaic-for-google'),
        'template_selection_required' => __('Select a template to overwrite.', 'medijan-reviews-mosaic-for-google'),
        'template_loaded' => __('Template loaded for editing. Save it to update the template.', 'medijan-reviews-mosaic-for-google'),
        'template_saved' => __('Template values saved.', 'medijan-reviews-mosaic-for-google'),
        'template_deleted' => __('Custom template deleted.', 'medijan-reviews-mosaic-for-google'),
        'template_reset' => __('The template has been reset to the bundled appearance.', 'medijan-reviews-mosaic-for-google'),
        'template_name_saved' => __('Template name saved.', 'medijan-reviews-mosaic-for-google'),
        'error' => __('The settings could not be saved.', 'medijan-reviews-mosaic-for-google'),
    ];
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status key; only known messages are shown.
    $notice = isset($_GET['mjrm_notice']) && is_string($_GET['mjrm_notice']) ? sanitize_key(wp_unslash($_GET['mjrm_notice'])) : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only selection of one of three local drafts.
    $slot = isset($_GET['mjrm_edit_template']) && is_string($_GET['mjrm_edit_template']) ? absint($_GET['mjrm_edit_template']) : 0;
    $working_copy = (array) get_option('mj_review_mosaic_global_draft', []);
    $draft = saved_templates()[$slot]['display'] ?? $working_copy['display'] ?? null;
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only choice of which profile panel to open.
    $open_profile = isset($_GET['mjrm_open_profile']) && is_string($_GET['mjrm_open_profile']) ? absint($_GET['mjrm_open_profile']) : 0;
    if ($notice === 'account_sync' && $open_profile) {
        $profile = review_accounts()[$open_profile] ?? null;
        if ($profile && profile_source($profile, managed_connection($open_profile)) === 'google') {
            $notices[$notice] = $profile['label'] . ' – ' . direct_profile_status($open_profile, $profile)[1];
        }
    }
    $manual = snapshot('manual');
    ?>
    <div class="wrap mj-settings">
        <header class="mj-settings-heading">
            <img src="<?php echo esc_url(plugins_url('assets/review-mosaic.png', __FILE__)); ?>" width="48" height="48" alt="">
            <h1><?php esc_html_e('medijan Reviews Mosaic for Google', 'medijan-reviews-mosaic-for-google'); ?></h1>
        </header>
        <hr class="wp-header-end">
        <?php if (isset($notices[$notice])) : ?>
            <div class="notice notice-info inline mj-settings-message"><p role="status"><?php echo esc_html($notices[$notice]); ?></p></div>
        <?php endif; ?>
        <section id="mj-profiles" class="mj-settings-section" aria-labelledby="mj-profiles-heading">
            <h2 id="mj-profiles-heading"><?php esc_html_e('Review profiles', 'medijan-reviews-mosaic-for-google'); ?></h2>
            <?php account_settings($open_profile, $notice === 'account_saved'); ?>
        </section>
        <?php saved_template_settings(); ?>
        <section class="mj-settings-section" aria-labelledby="mj-global-settings">
            <h2 id="mj-global-settings"><?php esc_html_e('Global settings', 'medijan-reviews-mosaic-for-google'); ?></h2>
            <p><?php esc_html_e('These defaults apply to shortcodes and blocks that inherit them. Choose a profile or enter manual values in a block to override the default ratings.', 'medijan-reviews-mosaic-for-google'); ?> <code>[mjrm_google_reviews]</code></p>
            <?php logo_media_settings($notice, $logo_notices); ?>
            <details class="mj-profile-section">
                <summary><?php esc_html_e('Basics', 'medijan-reviews-mosaic-for-google'); ?></summary>
                <?php form_open('mjrm_save_manual', 'mj-manual-settings'); ?>
                <table class="form-table" role="presentation"><tbody>
                <?php
                settings_row('mj-count', __('Review count', 'medijan-reviews-mosaic-for-google'), __('Total number of existing reviews.', 'medijan-reviews-mosaic-for-google'),
                    input_field('mj-count', 'count', (string) ($manual->review_count ?? ''), 'number', ['step' => '1', 'min' => '0', 'required' => 'required']));
                settings_row('mj-rating', __('Average rating', 'medijan-reviews-mosaic-for-google'), __('Enter 1 to 5 with one decimal place. Leave blank for zero reviews.', 'medijan-reviews-mosaic-for-google'),
                    input_field('mj-rating', 'rating', (string) ($manual->rating ?? ''), 'text', ['inputmode' => 'decimal']));
                ?>
                </tbody></table>
                <?php submit_button(__('Save ratings', 'medijan-reviews-mosaic-for-google')); ?>
                </form>
            </details>
            <details class="mj-profile-section"<?php if ($draft !== null) { echo ' open'; } ?>>
                <summary><?php esc_html_e('Badge designer', 'medijan-reviews-mosaic-for-google'); ?></summary>
                <?php form_open('mjrm_save_shortcode_display', 'mj-shortcode-defaults-form'); ?>
                <?php profile_preview(0, 'mj-shortcode-defaults-form', $draft); ?>
                <div class="mj-global-design-fields"><?php shortcode_display_editor(0, 'mj-shortcode-defaults-form', $draft, !$slot ? $working_copy : []); ?></div>
                <div class="mj-designer-actions">
                    <button class="button button-primary" type="submit" name="mjrm_display_action" value="draft"><?php esc_html_e('Save display draft', 'medijan-reviews-mosaic-for-google'); ?></button>
                    <button class="button" type="submit" name="mjrm_display_action" value="publish"><?php esc_html_e('Publish as global default', 'medijan-reviews-mosaic-for-google'); ?></button>
                </div>
                <?php template_capture_controls($slot); ?>
                </form>
            </details>
        </section>
        <?php removal_settings($notice); ?>
        <?php about_settings(); ?>
    </div>
    <?php
}
