<?php

declare(strict_types=1);

namespace SayHello\Sidealong;

defined('ABSPATH') || exit;

/**
 * Completely suppresses commenting throughout the site when "Completely
 * suppress comments" is ticked under Settings → Discussion. The option is
 * separate from WordPress's own "Allow people to submit comments on new posts".
 *
 * Adapted from https://github.com/SayHelloGmbH/shp-suppress-comments. The
 * Discussion settings screen stays available, as it is where the option is
 * switched off again.
 */
class Comments
{
	private const OPTION = 'shp_sidealong_suppress_comments';

	/**
	 * Registers the setting, and the suppression hooks if it is switched on.
	 *
	 * @return void
	 */
	public function run(): void
	{
		add_action('admin_init', [$this, 'registerSetting']);

		$suppressed = $this->commentsSuppressed();

		// The Comments item goes from the admin bar as soon as WordPress's own
		// "Allow people to submit comments on new posts" is switched off.
		if ($suppressed || 'open' !== get_option('default_comment_status')) {
			add_action('admin_bar_menu', [$this, 'removeAdminBarItem'], 999);
		}

		if (!$suppressed) {
			return;
		}

		// Comments and pings closed everywhere, existing comments hidden.
		add_action('init', [$this, 'removeCommentSupport'], 100);
		add_filter('comments_open', '__return_false', 20);
		add_filter('pings_open', '__return_false', 20);
		add_filter('comments_array', '__return_empty_array', 10);

		// No new comments, by form or programmatically through wp_new_comment().
		add_action('pre_comment_on_post', [$this, 'blockComment']);
		add_filter('pre_comment_approved', [$this, 'rejectComment'], 99);

		// No comment APIs or feeds.
		add_filter('rest_endpoints', [$this, 'removeRestEndpoints']);
		add_filter('xmlrpc_methods', [$this, 'removeXmlrpcMethods']);
		add_filter('feed_links_show_comments_feed', '__return_false');
		add_action('template_redirect', [$this, 'blockCommentFeeds']);

		// No comment interface in the admin.
		add_action('admin_menu', [$this, 'removeMenu']);
		add_action('wp_dashboard_setup', [$this, 'removeDashboardWidget']);
		add_action('admin_print_styles-index.php', [$this, 'hideDashboardCommentCounts']);
		add_action('widgets_init', [$this, 'removeWidget']);
	}

	/**
	 * Checks whether "Completely suppress comments" is switched on.
	 *
	 * @return bool
	 */
	private function commentsSuppressed(): bool
	{
		return '1' === (string) get_option(self::OPTION, '0');
	}

	/**
	 * Registers the option and adds its checkbox to Settings → Discussion.
	 *
	 * @return void
	 */
	public function registerSetting(): void
	{
		register_setting('discussion', self::OPTION, [
			'type' => 'string',
			'default' => '0',
			'sanitize_callback' => [$this, 'sanitizeSetting'],
			'show_in_rest' => false,
		]);

		add_settings_field(
			self::OPTION,
			__('Suppress comments', 'shp-sidealong'),
			[$this, 'renderSetting'],
			'discussion',
			'default',
			['label_for' => self::OPTION]
		);
	}

	/**
	 * Stores the checkbox as "1" or "0".
	 *
	 * @param mixed $value The submitted value.
	 * @return string
	 */
	public function sanitizeSetting(mixed $value): string
	{
		return !empty($value) ? '1' : '0';
	}

	/**
	 * Gets the Say Hello link for the setting's description: the German site
	 * if the site or the current user uses a German locale (de_DE, de_CH,
	 * de_AT, de_DE_formal and so on), otherwise the English one.
	 *
	 * @return string
	 */
	private function sayHelloUrl(): string
	{
		foreach ([get_locale(), get_user_locale()] as $locale) {
			if ('de' === strtolower(substr((string) $locale, 0, 2))) {
				return 'https://sayhello.ch/?ref=comment_suppression';
			}
		}

		return 'https://sayhello.ch/en/?ref=comment_suppression';
	}

	/**
	 * Renders the checkbox and its description.
	 *
	 * @return void
	 */
	public function renderSetting(): void
	{
		?>
		<fieldset>
			<legend class="screen-reader-text"><span><?php esc_html_e('Suppress comments', 'shp-sidealong'); ?></span></legend>
			<label for="<?php echo esc_attr(self::OPTION); ?>">
				<input
					name="<?php echo esc_attr(self::OPTION); ?>"
					type="checkbox"
					id="<?php echo esc_attr(self::OPTION); ?>"
					value="1"
					<?php checked($this->commentsSuppressed()); ?> />
				<?php esc_html_e('Completely suppress comments throughout the website', 'shp-sidealong'); ?>
			</label>
			<p class="description">
				<?php esc_html_e('Closes comments and pingbacks on all content, including older posts that still allow them, and hides existing comments without deleting them. New comments are refused, whether they come from the comment form, the REST API, XML-RPC or other plugins. Comment feeds are switched off, and the Comments menu, the Comments item in the toolbar, the comment widgets and the comment counts are removed from the admin. This works independently of “Allow people to submit comments on new posts” above. Untick it to restore everything.', 'shp-sidealong'); ?>
			</p>
			<p class="description">
				<?php
				printf(
					/* translators: %s: Link to Say Hello client solutions. */
					esc_html__('This option is added by %s.', 'shp-sidealong'),
					'<a href="' . esc_url($this->sayHelloUrl()) . '">' . esc_html__('Say Hello client solutions', 'shp-sidealong') . '</a>'
				);
				?>
			</p>
		</fieldset>
		<?php
	}

	/**
	 * Removes comment and trackback support from every post type, which also
	 * removes the Discussion panel, the comment meta boxes and the Comments
	 * column from the editor and post lists.
	 *
	 * Runs late on init, so post types registered by themes and plugins are included.
	 *
	 * @return void
	 */
	public function removeCommentSupport(): void
	{
		foreach (get_post_types() as $post_type) {
			remove_post_type_support($post_type, 'comments');
			remove_post_type_support($post_type, 'trackbacks');
		}
	}

	/**
	 * Stops a comment submitted through the comment form (wp-comments-post.php).
	 *
	 * @return void
	 */
	public function blockComment(): void
	{
		wp_die(
			esc_html__('Comments are disabled on this website.', 'shp-sidealong'),
			'',
			['response' => 403]
		);
	}

	/**
	 * Rejects any comment added through wp_new_comment(), so it is not saved.
	 *
	 * @return \WP_Error
	 */
	public function rejectComment(): \WP_Error
	{
		return new \WP_Error(
			'shp_sidealong_comments_disabled',
			__('Comments are disabled on this website.', 'shp-sidealong'),
			403
		);
	}

	/**
	 * Removes the comment endpoints from the REST API.
	 *
	 * @param array<string, mixed> $endpoints The registered endpoints.
	 * @return array<string, mixed>
	 */
	public function removeRestEndpoints(array $endpoints): array
	{
		unset($endpoints['/wp/v2/comments'], $endpoints['/wp/v2/comments/(?P<id>[\d]+)']);

		return $endpoints;
	}

	/**
	 * Removes the comment methods from XML-RPC.
	 *
	 * @param array<string, mixed> $methods The XML-RPC methods.
	 * @return array<string, mixed>
	 */
	public function removeXmlrpcMethods(array $methods): array
	{
		unset(
			$methods['wp.newComment'],
			$methods['wp.getComments'],
			$methods['wp.getComment'],
			$methods['wp.deleteComment'],
			$methods['wp.editComment'],
			$methods['wp.getCommentCount'],
			$methods['wp.getCommentStatusList']
		);

		return $methods;
	}

	/**
	 * Answers requests for comment feeds with a "not found" page.
	 *
	 * @return void
	 */
	public function blockCommentFeeds(): void
	{
		if (!is_comment_feed()) {
			return;
		}

		wp_die(
			esc_html__('Comments are disabled on this website.', 'shp-sidealong'),
			'',
			['response' => 404]
		);
	}

	/**
	 * Removes the Comments menu from the admin.
	 *
	 * @return void
	 */
	public function removeMenu(): void
	{
		remove_menu_page('edit-comments.php');
	}

	/**
	 * Removes the Comments item (the link to edit-comments.php) from the admin bar.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar The admin bar instance.
	 * @return void
	 */
	public function removeAdminBarItem(\WP_Admin_Bar $wp_admin_bar): void
	{
		$wp_admin_bar->remove_node('comments');
	}

	/**
	 * Removes the Recent Comments widget from the dashboard.
	 *
	 * @return void
	 */
	public function removeDashboardWidget(): void
	{
		remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
	}

	/**
	 * Hides the comment counts in the dashboard's "At a Glance" and "Activity" widgets.
	 *
	 * @return void
	 */
	public function hideDashboardCommentCounts(): void
	{
		echo '<style>#dashboard_right_now .comment-count,#dashboard_right_now .comment-mod-count,#latest-comments,#activity-widget .comment-count{display:none !important;}</style>';
	}

	/**
	 * Removes the Recent Comments widget from the widgets available to themes.
	 *
	 * @return void
	 */
	public function removeWidget(): void
	{
		unregister_widget('WP_Widget_Recent_Comments');
	}
}
