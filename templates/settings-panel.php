<?php
/**
 * Settings Panel Template
 *
 * @package Cookie_Guard
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="cookie-guard-settings-overlay">
	<div class="cookie-guard-settings-panel">
		<div class="cookie-guard-settings-header">
			<h2><?php esc_html_e( 'Cookie Preferences', 'cookie-guard' ); ?></h2>
			<button class="cookie-guard-close" aria-label="<?php esc_attr_e( 'Close', 'cookie-guard' ); ?>">&times;</button>
		</div>

		<div class="cookie-guard-settings-body">
			<div class="cookie-guard-category">
				<div class="cookie-guard-category-header">
					<h3 class="cookie-guard-category-title"><?php esc_html_e( 'Strictly Necessary', 'cookie-guard' ); ?></h3>
					<span class="cookie-guard-always-on"><?php esc_html_e( 'Always On', 'cookie-guard' ); ?></span>
				</div>
				<p class="cookie-guard-category-description">
					<?php esc_html_e( 'These cookies are essential for the website to function properly. They enable basic functions like page navigation and access to secure areas. The website cannot function properly without these cookies.', 'cookie-guard' ); ?>
				</p>
			</div>

			<div class="cookie-guard-category">
				<div class="cookie-guard-category-header">
					<h3 class="cookie-guard-category-title"><?php esc_html_e( 'Functional', 'cookie-guard' ); ?></h3>
					<label class="cookie-guard-toggle">
						<input type="checkbox" id="cookie-category-functional" checked>
						<span class="cookie-guard-toggle-slider"></span>
					</label>
				</div>
				<p class="cookie-guard-category-description">
					<?php esc_html_e( 'These cookies enable enhanced functionality and personalization, such as videos and live chats. If you do not allow these cookies, some or all of these services may not function properly.', 'cookie-guard' ); ?>
				</p>
			</div>

			<div class="cookie-guard-category">
				<div class="cookie-guard-category-header">
					<h3 class="cookie-guard-category-title"><?php esc_html_e( 'Performance / Analytics', 'cookie-guard' ); ?></h3>
					<label class="cookie-guard-toggle">
						<input type="checkbox" id="cookie-category-analytics">
						<span class="cookie-guard-toggle-slider"></span>
					</label>
				</div>
				<p class="cookie-guard-category-description">
					<?php esc_html_e( 'These cookies allow us to count visits and traffic sources so we can measure and improve the performance of our site. They help us know which pages are the most and least popular and see how visitors move around the site.', 'cookie-guard' ); ?>
				</p>
			</div>

			<div class="cookie-guard-category">
				<div class="cookie-guard-category-header">
					<h3 class="cookie-guard-category-title"><?php esc_html_e( 'Marketing / Targeting', 'cookie-guard' ); ?></h3>
					<label class="cookie-guard-toggle">
						<input type="checkbox" id="cookie-category-marketing">
						<span class="cookie-guard-toggle-slider"></span>
					</label>
				</div>
				<p class="cookie-guard-category-description">
					<?php esc_html_e( 'These cookies may be set through our site by our advertising partners. They may be used by those companies to build a profile of your interests and show you relevant adverts on other sites.', 'cookie-guard' ); ?>
				</p>
			</div>
		</div>

		<div class="cookie-guard-settings-footer">
			<button class="cookie-guard-btn cookie-guard-btn-customize cookie-guard-save-preferences" style="background-color: <?php echo esc_attr( get_option( 'cookie_guard_button_color', '#4CAF50' ) ); ?>; color: <?php echo esc_attr( get_option( 'cookie_guard_button_text_color', '#ffffff' ) ); ?>;">
				<?php esc_html_e( 'Save Preferences', 'cookie-guard' ); ?>
			</button>
			<button class="cookie-guard-btn cookie-guard-btn-accept cookie-guard-accept-selected" style="background-color: <?php echo esc_attr( get_option( 'cookie_guard_button_color', '#4CAF50' ) ); ?>; color: <?php echo esc_attr( get_option( 'cookie_guard_button_text_color', '#ffffff' ) ); ?>;">
				<?php esc_html_e( 'Accept Selected', 'cookie-guard' ); ?>
			</button>
		</div>
	</div>
</div>
