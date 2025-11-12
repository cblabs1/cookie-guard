<?php
/**
 * Modern Admin Settings Page
 *
 * @package Cookie_Guard
 * @since 1.0.7
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check user capabilities.
if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

// Save settings.
if ( isset( $_POST['cookie_guard_save_settings'] ) && check_admin_referer( 'cookie_guard_settings' ) ) {
	update_option( 'cookie_guard_enabled', isset( $_POST['cookie_guard_enabled'] ) ? '1' : '0' );
	
	if ( isset( $_POST['cookie_guard_position'] ) ) {
		update_option( 'cookie_guard_position', sanitize_text_field( wp_unslash( $_POST['cookie_guard_position'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_banner_style'] ) ) {
		update_option( 'cookie_guard_banner_style', sanitize_text_field( wp_unslash( $_POST['cookie_guard_banner_style'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_banner_position'] ) ) {
		update_option( 'cookie_guard_banner_position', sanitize_text_field( wp_unslash( $_POST['cookie_guard_banner_position'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_banner_max_width'] ) ) {
		update_option( 'cookie_guard_banner_max_width', absint( $_POST['cookie_guard_banner_max_width'] ) );
	}
	if ( isset( $_POST['cookie_guard_banner_text'] ) ) {
		update_option( 'cookie_guard_banner_text', wp_kses_post( wp_unslash( $_POST['cookie_guard_banner_text'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_accept_text'] ) ) {
		update_option( 'cookie_guard_accept_text', sanitize_text_field( wp_unslash( $_POST['cookie_guard_accept_text'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_reject_text'] ) ) {
		update_option( 'cookie_guard_reject_text', sanitize_text_field( wp_unslash( $_POST['cookie_guard_reject_text'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_customize_text'] ) ) {
		update_option( 'cookie_guard_customize_text', sanitize_text_field( wp_unslash( $_POST['cookie_guard_customize_text'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_primary_color'] ) ) {
		update_option( 'cookie_guard_primary_color', sanitize_hex_color( wp_unslash( $_POST['cookie_guard_primary_color'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_text_color'] ) ) {
		update_option( 'cookie_guard_text_color', sanitize_hex_color( wp_unslash( $_POST['cookie_guard_text_color'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_button_color'] ) ) {
		update_option( 'cookie_guard_button_color', sanitize_hex_color( wp_unslash( $_POST['cookie_guard_button_color'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_button_text_color'] ) ) {
		update_option( 'cookie_guard_button_text_color', sanitize_hex_color( wp_unslash( $_POST['cookie_guard_button_text_color'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_icon_bg_color'] ) ) {
		update_option( 'cookie_guard_icon_bg_color', sanitize_hex_color( wp_unslash( $_POST['cookie_guard_icon_bg_color'] ) ) );
	}
	if ( isset( $_POST['cookie_guard_icon_color'] ) ) {
		update_option( 'cookie_guard_icon_color', sanitize_hex_color( wp_unslash( $_POST['cookie_guard_icon_color'] ) ) );
	}

	echo '<div class="cookie-guard-notice cookie-guard-notice-success">
		<svg width="20" height="20" viewBox="0 0 20 20" fill="none">
			<path d="M10 0C4.48 0 0 4.48 0 10s4.48 10 10 10 10-4.48 10-10S15.52 0 10 0zm-2 15l-5-5 1.41-1.41L8 12.17l7.59-7.59L17 6l-9 9z" fill="currentColor"/>
		</svg>
		<span>' . esc_html__( 'Settings saved successfully!', 'cookie-guard' ) . '</span>
	</div>';
}

// Get current values - These are local template variables, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$cg_enabled              = get_option( 'cookie_guard_enabled', '1' );
$cg_position             = get_option( 'cookie_guard_position', 'bottom' );
$cg_banner_style         = get_option( 'cookie_guard_banner_style', 'bar' );
$cg_banner_position      = get_option( 'cookie_guard_banner_position', 'center' );
$cg_banner_max_width     = get_option( 'cookie_guard_banner_max_width', '1200' );
$cg_banner_text          = get_option( 'cookie_guard_banner_text' );
$cg_accept_text          = get_option( 'cookie_guard_accept_text' );
$cg_reject_text          = get_option( 'cookie_guard_reject_text' );
$cg_customize_text       = get_option( 'cookie_guard_customize_text' );
$cg_primary_color        = get_option( 'cookie_guard_primary_color', '#2c3e50' );
$cg_text_color           = get_option( 'cookie_guard_text_color', '#ffffff' );
$cg_button_color         = get_option( 'cookie_guard_button_color', '#4CAF50' );
$cg_button_text_color    = get_option( 'cookie_guard_button_text_color', '#ffffff' );
$cg_icon_bg_color        = get_option( 'cookie_guard_icon_bg_color', '#4CAF50' );
$cg_icon_color           = get_option( 'cookie_guard_icon_color', '#ffffff' );

// Get stats.
global $wpdb;
$cg_table_name = $wpdb->prefix . 'cookie_guard_consent_logs';

// Check if table exists using $wpdb->prepare().
$cg_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $cg_table_name ) ) === $cg_table_name; // phpcs:ignore WordPress.DB.DirectDatabaseQuery

if ( $cg_table_exists ) {
	// Use $wpdb->prefix directly for WordPress 5.0+ compatibility.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$cg_total_consents = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}cookie_guard_consent_logs" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$cg_accepted = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cookie_guard_consent_logs WHERE consent_status = %s", 'accepted' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$cg_rejected = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cookie_guard_consent_logs WHERE consent_status = %s", 'rejected' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
} else {
	// Table doesn't exist yet - show zeros
	$cg_total_consents = 0;
	$cg_accepted = 0;
	$cg_rejected = 0;
}

$cg_rate = $cg_total_consents > 0 ? round( ( $cg_accepted / $cg_total_consents ) * 100 ) : 0;
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="cookie-guard-modern-wrapper">
	<!-- Header -->
	<div class="cookie-guard-header">
		<div class="cookie-guard-header-content">
			<div class="cookie-guard-header-left">
				<div class="cookie-guard-logo">
					<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"></path>
						<circle cx="8.5" cy="8.5" r=".5"></circle>
						<circle cx="12.5" cy="13.5" r=".5"></circle>
						<circle cx="16.5" cy="10.5" r=".5"></circle>
					</svg>
				</div>
				<div>
					<h1><?php esc_html_e( 'Cookie Guard', 'cookie-guard' ); ?></h1>
					<p class="cookie-guard-subtitle"><?php esc_html_e( 'GDPR Compliance Made Simple', 'cookie-guard' ); ?></p>
				</div>
			</div>
			<div class="cookie-guard-header-right">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=cookie-guard-logs' ) ); ?>" class="cookie-guard-button cookie-guard-button-secondary">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
						<polyline points="14 2 14 8 20 8"></polyline>
						<line x1="16" y1="13" x2="8" y2="13"></line>
						<line x1="16" y1="17" x2="8" y2="17"></line>
						<polyline points="10 9 9 9 8 9"></polyline>
					</svg>
					<?php esc_html_e( 'View Logs', 'cookie-guard' ); ?>
				</a>
			</div>
		</div>
	</div>

	<!-- Stats Cards -->
	<div class="cookie-guard-stats-grid">
		<div class="cookie-guard-stat-card">
			<div class="cookie-guard-stat-icon cookie-guard-stat-icon-total">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
					<circle cx="9" cy="7" r="4"></circle>
					<path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
					<path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
				</svg>
			</div>
			<div class="cookie-guard-stat-content">
				<div class="cookie-guard-stat-value"><?php echo esc_html( number_format_i18n( $cg_total_consents ) ); ?></div>
				<div class="cookie-guard-stat-label"><?php esc_html_e( 'Total Consents', 'cookie-guard' ); ?></div>
			</div>
		</div>

		<div class="cookie-guard-stat-card">
			<div class="cookie-guard-stat-icon cookie-guard-stat-icon-accepted">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<polyline points="20 6 9 17 4 12"></polyline>
				</svg>
			</div>
			<div class="cookie-guard-stat-content">
				<div class="cookie-guard-stat-value"><?php echo esc_html( number_format_i18n( $cg_accepted ) ); ?></div>
				<div class="cookie-guard-stat-label"><?php esc_html_e( 'Accepted', 'cookie-guard' ); ?></div>
			</div>
		</div>

		<div class="cookie-guard-stat-card">
			<div class="cookie-guard-stat-icon cookie-guard-stat-icon-rejected">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<line x1="18" y1="6" x2="6" y2="18"></line>
					<line x1="6" y1="6" x2="18" y2="18"></line>
				</svg>
			</div>
			<div class="cookie-guard-stat-content">
				<div class="cookie-guard-stat-value"><?php echo esc_html( number_format_i18n( $cg_rejected ) ); ?></div>
				<div class="cookie-guard-stat-label"><?php esc_html_e( 'Rejected', 'cookie-guard' ); ?></div>
			</div>
		</div>

		<div class="cookie-guard-stat-card">
			<div class="cookie-guard-stat-icon cookie-guard-stat-icon-rate">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<line x1="12" y1="1" x2="12" y2="23"></line>
					<path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
				</svg>
			</div>
			<div class="cookie-guard-stat-content">
				<div class="cookie-guard-stat-value"><?php echo esc_html( $cg_rate . '%' ); ?></div>
				<div class="cookie-guard-stat-label"><?php esc_html_e( 'Acceptance Rate', 'cookie-guard' ); ?></div>
			</div>
		</div>
	</div>

	<!-- Settings Form -->
	<form method="post" action="" class="cookie-guard-form">
		<?php wp_nonce_field( 'cookie_guard_settings' ); ?>

		<!-- Navigation Tabs -->
		<div class="cookie-guard-tabs">
			<button type="button" class="cookie-guard-tab active" data-tab="general">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<circle cx="12" cy="12" r="3"></circle>
					<path d="M12 1v6m0 6v6m8.66-15.66l-4.24 4.24M9.17 14.83l-4.24 4.24M23 12h-6m-6 0H1m15.66 8.66l-4.24-4.24M9.17 9.17L4.93 4.93"></path>
				</svg>
				<?php esc_html_e( 'General', 'cookie-guard' ); ?>
			</button>
			<button type="button" class="cookie-guard-tab" data-tab="banner">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
					<line x1="9" y1="9" x2="15" y2="9"></line>
					<line x1="9" y1="15" x2="15" y2="15"></line>
				</svg>
				<?php esc_html_e( 'Banner', 'cookie-guard' ); ?>
			</button>
			<button type="button" class="cookie-guard-tab" data-tab="colors">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<circle cx="13.5" cy="6.5" r=".5"></circle>
					<circle cx="17.5" cy="10.5" r=".5"></circle>
					<circle cx="8.5" cy="7.5" r=".5"></circle>
					<circle cx="6.5" cy="12.5" r=".5"></circle>
					<path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"></path>
				</svg>
				<?php esc_html_e( 'Colors', 'cookie-guard' ); ?>
			</button>
		</div>

		<!-- Tab Content -->
		<div class="cookie-guard-tab-panels">
			<!-- General Settings -->
			<div class="cookie-guard-tab-panel active" data-panel="general">
				<div class="cookie-guard-card">
					<div class="cookie-guard-card-header">
						<h2><?php esc_html_e( 'General Settings', 'cookie-guard' ); ?></h2>
						<p><?php esc_html_e( 'Configure basic plugin settings and banner position.', 'cookie-guard' ); ?></p>
					</div>
					<div class="cookie-guard-card-body">
						<div class="cookie-guard-field">
							<label class="cookie-guard-toggle-field">
								<input type="checkbox" name="cookie_guard_enabled" value="1" <?php checked( $cg_enabled, '1' ); ?>>
								<span class="cookie-guard-toggle-slider"></span>
								<span class="cookie-guard-toggle-label">
									<strong><?php esc_html_e( 'Enable Cookie Guard', 'cookie-guard' ); ?></strong>
									<small><?php esc_html_e( 'Turn on the cookie consent banner across your website', 'cookie-guard' ); ?></small>
								</span>
							</label>
						</div>

						<div class="cookie-guard-field">
							<label class="cookie-guard-label">
								<?php esc_html_e( 'Banner Style', 'cookie-guard' ); ?>
							</label>
							<select name="cookie_guard_banner_style" class="cookie-guard-select">
								<option value="bar" <?php selected( $cg_banner_style, 'bar' ); ?>><?php esc_html_e( 'Bar (Full Width)', 'cookie-guard' ); ?></option>
								<option value="popup" <?php selected( $cg_banner_style, 'popup' ); ?>><?php esc_html_e( 'Popup (Box)', 'cookie-guard' ); ?></option>
							</select>
						</div>

						<div class="cookie-guard-field">
							<label class="cookie-guard-label">
								<?php esc_html_e( 'Banner Position', 'cookie-guard' ); ?>
								<span class="cookie-guard-help">
									<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
										<circle cx="12" cy="12" r="10"></circle>
										<path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
										<line x1="12" y1="17" x2="12.01" y2="17"></line>
									</svg>
									<span class="cookie-guard-tooltip"><?php esc_html_e( 'Choose where the banner appears on your website', 'cookie-guard' ); ?></span>
								</span>
							</label>
							<select name="cookie_guard_position" class="cookie-guard-select">
								<option value="top" <?php selected( $cg_position, 'top' ); ?>><?php esc_html_e( 'Top', 'cookie-guard' ); ?></option>
								<option value="bottom" <?php selected( $cg_position, 'bottom' ); ?>><?php esc_html_e( 'Bottom', 'cookie-guard' ); ?></option>
							</select>
						</div>

						<div class="cookie-guard-field cookie-guard-popup-position-field" style="<?php echo 'bar' === $cg_banner_style ? 'display: none;' : ''; ?>">
							<label class="cookie-guard-label">
								<?php esc_html_e( 'Popup Position (when Popup style is selected)', 'cookie-guard' ); ?>
							</label>
							<select name="cookie_guard_banner_position" class="cookie-guard-select">
								<option value="left" <?php selected( $cg_banner_position, 'left' ); ?>><?php esc_html_e( 'Left', 'cookie-guard' ); ?></option>
								<option value="center" <?php selected( $cg_banner_position, 'center' ); ?>><?php esc_html_e( 'Center', 'cookie-guard' ); ?></option>
								<option value="right" <?php selected( $cg_banner_position, 'right' ); ?>><?php esc_html_e( 'Right', 'cookie-guard' ); ?></option>
							</select>
						</div>

						<div class="cookie-guard-field">
							<label class="cookie-guard-label">
								<?php esc_html_e( 'Maximum Width (px)', 'cookie-guard' ); ?>
							</label>
							<input type="number" name="cookie_guard_banner_max_width" value="<?php echo esc_attr( $cg_banner_max_width ); ?>" min="300" max="2000" step="50" class="cookie-guard-input">
							<p class="cookie-guard-description"><?php esc_html_e( 'Maximum width of the banner (300-2000px). Recommended: 1200px', 'cookie-guard' ); ?></p>
						</div>
					</div>
				</div>
			</div>

			<!-- Banner Settings -->
			<div class="cookie-guard-tab-panel" data-panel="banner">
				<div class="cookie-guard-card">
					<div class="cookie-guard-card-header">
						<h2><?php esc_html_e( 'Banner Content', 'cookie-guard' ); ?></h2>
						<p><?php esc_html_e( 'Customize the text displayed in your cookie consent banner.', 'cookie-guard' ); ?></p>
					</div>
					<div class="cookie-guard-card-body">
						<div class="cookie-guard-field">
							<label class="cookie-guard-label" for="cookie_guard_banner_text">
								<?php esc_html_e( 'Banner Message', 'cookie-guard' ); ?>
							</label>
							<textarea name="cookie_guard_banner_text" id="cookie_guard_banner_text" rows="4" class="cookie-guard-textarea"><?php echo esc_textarea( $cg_banner_text ); ?></textarea>
							<p class="cookie-guard-description"><?php esc_html_e( 'The main message shown to users about cookie usage', 'cookie-guard' ); ?></p>
						</div>

						<div class="cookie-guard-field-row">
							<div class="cookie-guard-field">
								<label class="cookie-guard-label" for="cookie_guard_accept_text">
									<?php esc_html_e( 'Accept Button', 'cookie-guard' ); ?>
								</label>
								<input type="text" name="cookie_guard_accept_text" id="cookie_guard_accept_text" value="<?php echo esc_attr( $cg_accept_text ); ?>" class="cookie-guard-input">
							</div>

							<div class="cookie-guard-field">
								<label class="cookie-guard-label" for="cookie_guard_reject_text">
									<?php esc_html_e( 'Reject Button', 'cookie-guard' ); ?>
								</label>
								<input type="text" name="cookie_guard_reject_text" id="cookie_guard_reject_text" value="<?php echo esc_attr( $cg_reject_text ); ?>" class="cookie-guard-input">
							</div>

							<div class="cookie-guard-field">
								<label class="cookie-guard-label" for="cookie_guard_customize_text">
									<?php esc_html_e( 'Customize Button', 'cookie-guard' ); ?>
								</label>
								<input type="text" name="cookie_guard_customize_text" id="cookie_guard_customize_text" value="<?php echo esc_attr( $cg_customize_text ); ?>" class="cookie-guard-input">
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Color Settings -->
			<div class="cookie-guard-tab-panel" data-panel="colors">
				<div class="cookie-guard-card">
					<div class="cookie-guard-card-header">
						<h2><?php esc_html_e( 'Color Scheme', 'cookie-guard' ); ?></h2>
						<p><?php esc_html_e( 'Customize colors to match your brand.', 'cookie-guard' ); ?></p>
					</div>
					<div class="cookie-guard-card-body">
						<h3 class="cookie-guard-section-title"><?php esc_html_e( 'Banner Colors', 'cookie-guard' ); ?></h3>
						<div class="cookie-guard-color-grid">
							<div class="cookie-guard-color-field">
								<label class="cookie-guard-label"><?php esc_html_e( 'Background', 'cookie-guard' ); ?></label>
								<input type="text" name="cookie_guard_primary_color" value="<?php echo esc_attr( $cg_primary_color ); ?>" class="cookie-guard-color-input">
							</div>
							<div class="cookie-guard-color-field">
								<label class="cookie-guard-label"><?php esc_html_e( 'Text', 'cookie-guard' ); ?></label>
								<input type="text" name="cookie_guard_text_color" value="<?php echo esc_attr( $cg_text_color ); ?>" class="cookie-guard-color-input">
							</div>
							<div class="cookie-guard-color-field">
								<label class="cookie-guard-label"><?php esc_html_e( 'Button BG', 'cookie-guard' ); ?></label>
								<input type="text" name="cookie_guard_button_color" value="<?php echo esc_attr( $cg_button_color ); ?>" class="cookie-guard-color-input">
							</div>
							<div class="cookie-guard-color-field">
								<label class="cookie-guard-label"><?php esc_html_e( 'Button Text', 'cookie-guard' ); ?></label>
								<input type="text" name="cookie_guard_button_text_color" value="<?php echo esc_attr( $cg_button_text_color ); ?>" class="cookie-guard-color-input">
							</div>
						</div>

						<h3 class="cookie-guard-section-title"><?php esc_html_e( 'Sticky Icon Colors', 'cookie-guard' ); ?></h3>
						<div class="cookie-guard-color-grid">
							<div class="cookie-guard-color-field">
								<label class="cookie-guard-label"><?php esc_html_e( 'Icon Background', 'cookie-guard' ); ?></label>
								<input type="text" name="cookie_guard_icon_bg_color" value="<?php echo esc_attr( $cg_icon_bg_color ); ?>" class="cookie-guard-color-input">
							</div>
							<div class="cookie-guard-color-field">
								<label class="cookie-guard-label"><?php esc_html_e( 'Icon Color', 'cookie-guard' ); ?></label>
								<input type="text" name="cookie_guard_icon_color" value="<?php echo esc_attr( $cg_icon_color ); ?>" class="cookie-guard-color-input">
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Save Button -->
		<div class="cookie-guard-save-bar">
			<button type="submit" name="cookie_guard_save_settings" class="cookie-guard-button cookie-guard-button-primary">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
					<polyline points="17 21 17 13 7 13 7 21"></polyline>
					<polyline points="7 3 7 8 15 8"></polyline>
				</svg>
				<?php esc_html_e( 'Save Settings', 'cookie-guard' ); ?>
			</button>
			<div class="cookie-guard-shortcode-info">
				<strong><?php esc_html_e( 'Shortcode:', 'cookie-guard' ); ?></strong>
				<code>[cookie_guard_settings]</code>
			</div>
		</div>
	</form>
</div>