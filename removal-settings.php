<?php
namespace Medijan\ReviewMosaic;

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/removal.php';

add_action('admin_post_mjrm_save_removal', static function (): void {
    account_post('mjrm_save_removal');
    $option = 'mj_review_mosaic_erase_on_uninstall';
    if (post_text('erase') === 'yes' && removal_connections() === []) {
        update_option($option, 'yes', false);
    } else {
        delete_option($option);
    }
    wp_safe_redirect(admin_url('options-general.php?page=mjrm-review-mosaic&mjrm_notice=removal_saved#mj-removal'));
    exit;
});

function removal_settings(string $notice): void {
    $connections = removal_connections();
    $blocked = $connections !== [];
    $enabled = !$blocked && get_option('mj_review_mosaic_erase_on_uninstall') === 'yes';
    $profiles = review_accounts();
    ?>
    <section class="mj-settings-section" id="mj-removal">
        <h2><?php esc_html_e('Uninstall', 'medijan-reviews-mosaic-for-google'); ?></h2>
        <?php if ($blocked) : ?>
            <div class="notice notice-warning inline">
                <p><strong><?php esc_html_e('Deleting this plugin does not cancel a subscription.', 'medijan-reviews-mosaic-for-google'); ?></strong></p>
                <p><?php esc_html_e('Check each subscription first. Cancel any recurring subscription, then select “Remove connection” in each linked profile. Complete cleanup stays locked until all connections are removed.', 'medijan-reviews-mosaic-for-google'); ?></p>
                <?php if ($connections === null) : ?>
                    <p><?php esc_html_e('The connection check failed. Please try again later.', 'medijan-reviews-mosaic-for-google'); ?></p>
                <?php else : ?>
                    <ul>
                    <?php foreach ($connections as $id) : ?>
                        <?php $connection = managed_connection($id); ?>
                        <li>
                            <?php if (isset($profiles[$id])) : ?>
                                <a href="<?php echo esc_url(admin_url('options-general.php?page=mjrm-review-mosaic&mjrm_open_profile=' . $id . '#mj-profile-' . $id)); ?>"><?php echo esc_html($profiles[$id]['label'] ?? (string) $id); ?></a>
                            <?php else : ?>
                                <?php echo esc_html('#' . $id); ?>
                            <?php endif; ?>
                            — <?php echo esc_html(managed_subscription_confirmed($connection) ? __('Subscription active at last check', 'medijan-reviews-mosaic-for-google') : __('Check billing status', 'medijan-reviews-mosaic-for-google')); ?>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php elseif ($notice === 'removal_saved') : ?>
            <div class="notice notice-info inline"><p role="status"><?php echo esc_html($enabled ? __('Cleanup enabled. No data has been deleted yet.', 'medijan-reviews-mosaic-for-google') : __('Plugin data will be kept.', 'medijan-reviews-mosaic-for-google')); ?></p></div>
        <?php endif; ?>
        <?php form_open('mjrm_save_removal', 'mj-removal-form'); ?>
        <label><input type="checkbox" name="erase" value="yes" <?php checked($enabled); disabled($blocked); ?>>
            <strong><?php esc_html_e('Delete all local plugin data when uninstalling', 'medijan-reviews-mosaic-for-google'); ?></strong>
        </label>
        <p class="description"><?php esc_html_e('Only when you delete the plugin in WordPress, this site permanently loses profiles, credentials, templates, settings, ratings, scheduled tasks and the legacy ratings table. Media files and page content stay intact. Leave this off when switching versions.', 'medijan-reviews-mosaic-for-google'); ?></p>
        <?php if (!$blocked) { submit_button(__('Save uninstall preference', 'medijan-reviews-mosaic-for-google'), 'secondary'); } ?>
        </form>
    </section>
    <?php
}
