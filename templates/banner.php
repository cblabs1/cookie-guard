<?php
/**
 * Cookie Banner Template
 *
 * @package Cookie_Guard
 * @since 1.0.7
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Local template variables - not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$cg_banner_style = get_option( 'cookie_guard_banner_style', 'bar' );
$cg_banner_position = get_option( 'cookie_guard_banner_position', 'center' );
$cg_banner_max_width = get_option( 'cookie_guard_banner_max_width', '1200' );
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="cookie-guard-banner position-<?php echo esc_attr( $position ); ?> style-<?php echo esc_attr( $cg_banner_style ); ?> align-<?php echo esc_attr( $cg_banner_position ); ?>" style="background-color: <?php echo esc_attr( get_option( 'cookie_guard_primary_color', '#2c3e50' ) ); ?>; color: <?php echo esc_attr( get_option( 'cookie_guard_text_color', '#ffffff' ) ); ?>; --banner-max-width: <?php echo esc_attr( $cg_banner_max_width ); ?>px;">
	<div class="cookie-guard-banner-content">
		<div class="cookie-guard-banner-text">
			<p><?php echo wp_kses_post( $banner_text ); ?></p>
		</div>
		<div class="cookie-guard-banner-actions">
			<button class="cookie-guard-btn cookie-guard-btn-accept cookie-guard-accept" style="background-color: <?php echo esc_attr( get_option( 'cookie_guard_button_color', '#4CAF50' ) ); ?>; color: <?php echo esc_attr( get_option( 'cookie_guard_button_text_color', '#ffffff' ) ); ?>;">
				<?php echo esc_html( $accept_text ); ?>
			</button>
			<button class="cookie-guard-btn cookie-guard-btn-reject cookie-guard-reject">
				<?php echo esc_html( $reject_text ); ?>
			</button>
			<button class="cookie-guard-btn cookie-guard-btn-customize cookie-guard-customize" style="background-color: <?php echo esc_attr( get_option( 'cookie_guard_button_color', '#4CAF50' ) ); ?>; color: <?php echo esc_attr( get_option( 'cookie_guard_button_text_color', '#ffffff' ) ); ?>;">
				<?php echo esc_html( $customize_text ); ?>
			</button>
		</div>
	</div>
</div>