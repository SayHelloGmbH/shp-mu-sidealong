<?php
/*
 * Plugin Name:       Say Hello: Sidealong
 * Description:       Adds Sidealong functionality to the website.
 * Author:            Say Hello GmbH
 * Author URI:        https://sayhello.ch/
 * Version:           1.4.2
 * Text Domain:       shp-mu-sidealong
 */

declare(strict_types=1);

namespace SayHello\MustUse;

// Ensure automatic core updates are disabled unless explicitly set.
if (!defined('WP_AUTO_UPDATE_CORE')) {
	define('WP_AUTO_UPDATE_CORE', false);
}

// Disallow the WP Admin file editor by default
if (!defined('DISALLOW_FILE_EDIT')) {
	define('DISALLOW_FILE_EDIT', true);
}

if (!class_exists(Sidealong::class)) {
	class Sidealong
	{
		private const AUTOUPDATE_USER_META_KEY = 'shp_show_autoupdate_controls';
		private const AUTOUPDATE_NONCE_ACTION = 'shp_save_autoupdate_controls';
		private const AUTOUPDATE_NONCE_NAME = 'shp_autoupdate_controls_nonce';

		public function run(): void
		{
			add_action('init', [$this, 'loadTextdomain']);

			add_action('show_user_profile', [$this, 'renderField']);
			add_action('edit_user_profile', [$this, 'renderField']);
			add_action('personal_options_update', [$this, 'saveField']);
			add_action('edit_user_profile_update', [$this, 'saveField']);

			add_filter('plugins_auto_update_enabled', [$this, 'filterAutoUpdateUi']);
			add_filter('themes_auto_update_enabled', [$this, 'filterAutoUpdateUi']);

			add_action('admin_head-update-core.php', [$this, 'hideCoreAutoUpdateControls']);
			add_action('admin_init', [$this, 'blockCoreAutoUpdateActions']);
			add_action('wp_ajax_toggle_auto_updates', [$this, 'blockAjaxToggleRequest'], 0);

			add_filter('block_editor_settings_all', [$this, 'disableResponsiveEditing']);

			add_action('admin_init', [$this, 'hideUpdateNag']);
			add_action('admin_bar_menu', [$this, 'hideAdminBarElements'], 999);
		}

		public function loadTextdomain(): void
		{
			load_muplugin_textdomain('shp-mu-sidealong', basename(__DIR__) . '/languages');
		}

		public function renderField(\WP_User $user): void
		{
			if (!current_user_can('edit_user', $user->ID)) {
				return;
			}

			wp_nonce_field(self::AUTOUPDATE_NONCE_ACTION, self::AUTOUPDATE_NONCE_NAME);
			?>
			<h2><?php esc_html_e('Automatic update controls', 'shp-mu-sidealong'); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<?php esc_html_e('Show automatic update controls', 'shp-mu-sidealong'); ?>
					</th>
					<td>
						<label for="<?php echo esc_attr(self::AUTOUPDATE_USER_META_KEY); ?>">
							<input
								name="<?php echo esc_attr(self::AUTOUPDATE_USER_META_KEY); ?>"
								type="checkbox"
								id="<?php echo esc_attr(self::AUTOUPDATE_USER_META_KEY); ?>"
								value="1"
								<?php checked($this->userShowsControls($user->ID)); ?> />
							<?php esc_html_e('Allow this user to see and use automatic update controls in WordPress admin.', 'shp-mu-sidealong'); ?>
						</label>
					</td>
				</tr>
			</table>
			<?php
		}

		public function saveField(int $user_id): void
		{
			if (!current_user_can('edit_user', $user_id)) {
				return;
			}

			$nonce = $_POST[self::AUTOUPDATE_NONCE_NAME] ?? '';
			if (!is_string($nonce) || !wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), self::AUTOUPDATE_NONCE_ACTION)) {
				return;
			}

			update_user_meta($user_id, self::AUTOUPDATE_USER_META_KEY, !empty($_POST[self::AUTOUPDATE_USER_META_KEY]) ? '1' : '0');
		}

		/**
		 * Don't turn this into a WP Abilities API ability checked via wp_get_ability():
		 * looking an ability up on admin_init and the auto-update filters initialises the
		 * Abilities API before rest_api_init, so the MCP adapter bundled with Elementor
		 * misses wp_abilities_api_init and logs "ability not found" notices.
		 */
		private function currentUserCanManageAutomaticUpdateControls(): bool
		{
			if (!is_user_logged_in()) {
				return false;
			}

			if (!current_user_can('update_core')
				&& !current_user_can('update_plugins')
				&& !current_user_can('update_themes')
			) {
				return false;
			}

			return $this->userShowsControls(get_current_user_id());
		}

		public function filterAutoUpdateUi(bool $enabled): bool
		{
			return $enabled && $this->currentUserCanManageAutomaticUpdateControls();
		}

		public function hideCoreAutoUpdateControls(): void
		{
			if ($this->currentUserCanManageAutomaticUpdateControls()) {
				return;
			}

			echo '<style>.auto-update-status{display:none !important;}</style>';
		}

		public function blockCoreAutoUpdateActions(): void
		{
			if ($this->currentUserCanManageAutomaticUpdateControls()) {
				return;
			}

			$action = isset($_GET['action']) && is_string($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
			if ('core-major-auto-updates-settings' !== $action) {
				return;
			}

			wp_die(esc_html__('Sorry, you are not allowed to manage automatic update controls.', 'shp-mu-sidealong'), 403);
		}

		public function blockAjaxToggleRequest(): void
		{
			if ($this->currentUserCanManageAutomaticUpdateControls()) {
				return;
			}

			wp_send_json_error(
				['error' => __('Sorry, you are not allowed to manage automatic updates.', 'shp-mu-sidealong')],
				403
			);
		}

		private function userShowsControls(int $user_id): bool
		{
			return '1' === get_user_meta($user_id, self::AUTOUPDATE_USER_META_KEY, true);
		}

		/**
		 * Disables responsive editing (WordPress 7.1)
		 *
		 * @param array<string, mixed> $settings The unmodified settings
		 * @return array<string, mixed>
		 */
		public function disableResponsiveEditing(array $settings): array
		{
			$settings['responsiveEditingEnabled'] = false;
			return $settings;
		}

		public function hideUpdateNag(): void
		{
			remove_action('admin_notices', 'update_nag', 3);
			remove_action('network_admin_notices', 'update_nag', 3);
		}

		public function hideAdminBarElements(\WP_Admin_Bar $wp_admin_bar): void
		{
			$wp_admin_bar->remove_node('updates');
			$wp_admin_bar->remove_node('wp-logo');
		}
	}

	(new Sidealong())->run();
}
