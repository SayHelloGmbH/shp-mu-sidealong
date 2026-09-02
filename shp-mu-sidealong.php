<?php
/*
 * Plugin Name:       Say Hello: Sidealong
 * Description:       Adds Sidealong functionality to the website.
 * Author:            Say Hello GmbH
 * Author URI:        https://sayhello.ch/
 * Version:           1.4.1
 */

declare(strict_types=1);

// Ensure automatic core updates are disabled unless explicitly set.
if (!defined('WP_AUTO_UPDATE_CORE')) {
	define('WP_AUTO_UPDATE_CORE', false);
}

// Disallow the WP Admin file editor by default
if (!defined('DISALLOW_FILE_EDIT')) {
	define('DISALLOW_FILE_EDIT', true);
}

if (!class_exists('ShpSidealongMuPlugin')) {
	class ShpSidealongMuPlugin
	{
		private const AUTOUPDATE_ABILITY_NAME = 'shp-mu/show-autoupdate-controls';
		private const AUTOUPDATE_USER_META_KEY = 'shp_show_autoupdate_controls';
		private const AUTOUPDATE_NONCE_ACTION = 'shp_save_autoupdate_controls';
		private const AUTOUPDATE_NONCE_NAME = 'shp_autoupdate_controls_nonce';

		public function run(): void
		{
			add_action('show_user_profile', [$this, 'renderField']);
			add_action('edit_user_profile', [$this, 'renderField']);
			add_action('personal_options_update', [$this, 'saveField']);
			add_action('edit_user_profile_update', [$this, 'saveField']);

			add_action('wp_abilities_api_init', [$this, 'registerAbility']);

			add_filter('plugins_auto_update_enabled', [$this, 'filterAutoUpdateUi']);
			add_filter('themes_auto_update_enabled', [$this, 'filterAutoUpdateUi']);

			add_action('admin_head-update-core.php', [$this, 'hideCoreAutoUpdateControls']);
			add_action('admin_init', [$this, 'blockCoreAutoUpdateActions']);
			add_action('wp_ajax_toggle_auto_updates', [$this, 'blockAjaxToggleRequest'], 0);

			add_filter('block_editor_settings_all', [$this, 'disableResponsiveEditing']);

			add_action('admin_init', [$this, 'hideUpdateNag']);
			add_action('admin_bar_menu', [$this, 'hideAdminBarElements'], 999);
		}

		public function renderField(\WP_User $user): void
		{
			if (!current_user_can('edit_user', $user->ID)) {
				return;
			}

			wp_nonce_field(self::AUTOUPDATE_NONCE_ACTION, self::AUTOUPDATE_NONCE_NAME);
			?>
			<h2><?php esc_html_e('Automatic update controls'); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<?php esc_html_e('Show automatic update controls'); ?>
					</th>
					<td>
						<label for="<?php echo esc_attr(self::AUTOUPDATE_USER_META_KEY); ?>">
							<input
								name="<?php echo esc_attr(self::AUTOUPDATE_USER_META_KEY); ?>"
								type="checkbox"
								id="<?php echo esc_attr(self::AUTOUPDATE_USER_META_KEY); ?>"
								value="1"
								<?php checked($this->userShowsControls($user->ID)); ?> />
							<?php esc_html_e('Allow this user to see and use automatic update controls in WordPress admin.'); ?>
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
			if (!wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), self::AUTOUPDATE_NONCE_ACTION)) {
				return;
			}

			update_user_meta($user_id, self::AUTOUPDATE_USER_META_KEY, !empty($_POST[self::AUTOUPDATE_USER_META_KEY]) ? '1' : '0');
		}

		public function registerAbility(): void
		{
			wp_register_ability(
				self::AUTOUPDATE_ABILITY_NAME,
				[
					'label' => __('Show Automatic Update Controls'),
					'description' => __('Determines whether the current user may see and use automatic update controls in the WordPress admin.'),
					'category' => 'user',
					'execute_callback' => [$this, 'executeAbility'],
					'permission_callback' => [$this, 'permissionCallback'],
					'output_schema' => [
						'type' => 'object',
						'required' => ['allowed'],
						'properties' => [
							'allowed' => [
								'type' => 'boolean',
								'description' => __('Whether the current user may access automatic update controls.')
							]
						],
						'additionalProperties' => false
					],
					'meta' => [
						'annotations' => [
							'readonly' => true,
							'destructive' => false,
							'idempotent' => true
						],
						'show_in_rest' => false
					]
				]
			);
		}

		public function executeAbility(): array
		{
			return ['allowed' => true === $this->permissionCallback()];
		}

		public function permissionCallback(): bool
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

			$action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
			if ('core-major-auto-updates-settings' !== $action) {
				return;
			}

			wp_die(esc_html__('Sorry, you are not allowed to manage automatic update controls.'), 403);
		}

		public function blockAjaxToggleRequest(): void
		{
			if ($this->currentUserCanManageAutomaticUpdateControls()) {
				return;
			}

			wp_send_json_error(
				['error' => __('Sorry, you are not allowed to manage automatic updates.')],
				403
			);
		}

		private function currentUserCanManageAutomaticUpdateControls(): bool
		{
			if (!function_exists('wp_get_ability')) {
				return false;
			}

			$ability = wp_get_ability(self::AUTOUPDATE_ABILITY_NAME);
			if (!$ability) {
				return false;
			}

			return true === $ability->check_permissions();
		}

		private function userShowsControls(int $user_id): bool
		{
			return '1' === (string) get_user_meta($user_id, self::AUTOUPDATE_USER_META_KEY, true);
		}

		/**
		 * Disables responsive editing (WordPress 7.1)
		 *
		 * @param array $settings The unmodified settings
		 * @return array
		 */
		public function disableResponsiveEditing(array $settings)
		{
			$settings['responsiveEditingEnabled'] = false;
			return $settings;
		}

		public function hideUpdateNag(){
			remove_action('admin_notices', 'update_nag', 3);
			remove_action('network_admin_notices', 'update_nag', 3);
		}

		public function hideAdminBarElements($wp_admin_bar) {
			$wp_admin_bar->remove_node('updates');
			$wp_admin_bar->remove_node('wp-logo');
		}
	}

	(new ShpSidealongMuPlugin())->run();
}
