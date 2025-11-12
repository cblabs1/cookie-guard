<?php
/**
 * Cookie Icon Template
 *
 * Sticky cookie icon displayed after user accepts/rejects consent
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
$cg_icon_bg_color = get_option( 'cookie_guard_icon_bg_color', '#4CAF50' );
$cg_icon_color = get_option( 'cookie_guard_icon_color', '#ffffff' );
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="cookie-guard-icon" style="background-color: <?php echo esc_attr( $cg_icon_bg_color ); ?>;">
	<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="<?php echo esc_attr( $cg_icon_color ); ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
		<path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"></path>
		<circle cx="8.5" cy="8.5" r=".5"></circle>
		<circle cx="12.5" cy="13.5" r=".5"></circle>
		<circle cx="16.5" cy="10.5" r=".5"></circle>
	</svg>
</div>