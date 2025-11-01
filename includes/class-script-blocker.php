<?php
/**
 * Cookie Guard Script Blocker
 *
 * @package Cookie_Guard
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Script Blocker Class
 *
 * @since 1.0.0
 */
class Cookie_Guard_Script_Blocker {

	/**
	 * Instance of this class
	 *
	 * @since 1.0.0
	 * @var object
	 */
	private static $instance = null;

	/**
	 * Whitelist of essential scripts that should never be blocked
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private $whitelist = array(
		// WordPress Core.
		'jquery',
		'wp-',

		// Page Builders - CRITICAL for editing and frontend functionality.
		'elementor',
		'elementor-frontend',
		'elementor-webpack',
		'elementor-pro',
		'wpbakery',
		'vc_',
		'js_composer',
		'fusion-',
		'divi-',
		'et-',
		'oxygen-',
		'beaver-',
		'bricks-',
		'gutenberg',
		'wp-block',

		// Essential WordPress functionality.
		'admin-bar',
		'common',
		'utils',
		'svg-painter',
		'wp-embed',
		'wp-emoji',
		'wp-polyfill',
		'regenerator-runtime',
		'wp-hooks',

		// Theme essentials.
		'theme-',
		'main-',
		'custom-',

		// Security & Forms.
		'recaptcha',
		'captcha',
		'akismet',
		'contact-form',
		'wpforms',
		'gravity',
		'ninja-forms',

		// Essential plugins.
		'woocommerce',
		'wc-',
		'yith-',

		// Cookie Guard itself.
		'cookie-guard',
	);

	/**
	 * Known tracking scripts that should be blocked
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private $tracking_patterns = array(
		'google-analytics',
		'googletagmanager',
		'gtag',
		'ga.js',
		'analytics.js',
		'gtm.js',
		'facebook.net/en_US/fbevents.js',
		'connect.facebook.net',
		'fbq',
		'pixel',
		'_fbp',
		'hotjar',
		'mouseflow',
		'crazyegg',
		'adroll',
		'doubleclick',
		'adsense',
	);

	/**
	 * Get instance
	 *
	 * @since 1.0.0
	 * @return object Cookie_Guard_Script_Blocker instance.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		// Only run on frontend.
		if ( is_admin() ) {
			return;
		}

		// Start output buffering early.
		add_action( 'template_redirect', array( $this, 'start_buffer' ), 1 );
	}

	/**
	 * Start output buffering
	 *
	 * @since 1.0.0
	 */
	public function start_buffer() {
		ob_start( array( $this, 'process_scripts' ) );
	}

	/**
	 * Process scripts in the output
	 *
	 * @since 1.0.0
	 * @param string $buffer HTML buffer.
	 * @return string Modified HTML buffer.
	 */
	public function process_scripts( $buffer ) {
		// Check if Cookie Guard is enabled.
		if ( get_option( 'cookie_guard_enabled', '1' ) !== '1' ) {
			return $buffer;
		}

		// Don't process if user has already given consent.
		if ( isset( $_COOKIE['cookie_guard_consent'] ) ) {
			$consent = json_decode( wp_unslash( sanitize_text_field( wp_unslash( $_COOKIE['cookie_guard_consent'] ) ) ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( isset( $consent['status'] ) && 'accepted' === $consent['status'] ) {
				return $buffer;
			}
		}

		// Process inline scripts.
		$buffer = preg_replace_callback(
			'/<script\b[^>]*>(.*?)<\/script>/is',
			array( $this, 'process_inline_script' ),
			$buffer
		);

		// Process external scripts.
		$buffer = preg_replace_callback(
			'/<script\b([^>]*)src=["\']([^"\']+)["\']([^>]*)><\/script>/i',
			array( $this, 'process_external_script' ),
			$buffer
		);

		return $buffer;
	}

	/**
	 * Process inline script tag
	 *
	 * @since 1.0.0
	 * @param array $matches Regex matches.
	 * @return string Modified script tag.
	 */
	private function process_inline_script( $matches ) {
		$full_tag = $matches[0];
		$script_content = $matches[1];

		// WHITELIST CHECK - Priority 1.
		if ( $this->is_whitelisted( $full_tag ) ) {
			return $full_tag;
		}

		// TRACKING PATTERN CHECK - Priority 2.
		if ( $this->contains_tracking( $script_content ) ) {
			return $this->block_script( $full_tag, 'marketing' );
		}

		// CUSTOM SCRIPTS CHECK - Priority 3.
		$category = $this->get_script_category( $script_content );
		if ( $category && 'necessary' !== $category ) {
			return $this->block_script( $full_tag, $category );
		}

		// Default: allow.
		return $full_tag;
	}

	/**
	 * Process external script tag
	 *
	 * @since 1.0.0
	 * @param array $matches Regex matches.
	 * @return string Modified script tag.
	 */
	private function process_external_script( $matches ) {
		$full_tag = $matches[0];
		$before_src = $matches[1];
		$src = $matches[2];
		$after_src = $matches[3];

		// WHITELIST CHECK - Priority 1.
		if ( $this->is_whitelisted( $full_tag ) || $this->is_whitelisted( $src ) ) {
			return $full_tag;
		}

		// TRACKING PATTERN CHECK - Priority 2.
		if ( $this->contains_tracking( $src ) ) {
			return $this->block_script( $full_tag, 'marketing' );
		}

		// CUSTOM SCRIPTS CHECK - Priority 3.
		$category = $this->get_script_category( $src );
		if ( $category && 'necessary' !== $category ) {
			return $this->block_script( $full_tag, $category );
		}

		// Default: allow.
		return $full_tag;
	}

	/**
	 * Check if script is whitelisted (essential)
	 *
	 * @since 1.0.0
	 * @param string $script Script content or tag.
	 * @return bool True if whitelisted.
	 */
	private function is_whitelisted( $script ) {
		foreach ( $this->whitelist as $pattern ) {
			if ( stripos( $script, $pattern ) !== false ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Check if script contains tracking code
	 *
	 * @since 1.0.0
	 * @param string $content Script content.
	 * @return bool True if contains tracking.
	 */
	private function contains_tracking( $content ) {
		foreach ( $this->tracking_patterns as $pattern ) {
			if ( stripos( $content, $pattern ) !== false ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Get script category from custom scripts settings
	 *
	 * @since 1.0.0
	 * @param string $script Script content or URL.
	 * @return string|false Category name or false.
	 */
	private function get_script_category( $script ) {
		$custom_scripts = get_option( 'cookie_guard_custom_scripts', '' );
		if ( empty( $custom_scripts ) ) {
			return false;
		}

		$scripts = json_decode( $custom_scripts, true );
		if ( ! is_array( $scripts ) ) {
			return false;
		}

		foreach ( $scripts as $custom_script ) {
			if ( empty( $custom_script['pattern'] ) || empty( $custom_script['category'] ) ) {
				continue;
			}

			$pattern = $custom_script['pattern'];
			if ( stripos( $script, $pattern ) !== false ) {
				return $custom_script['category'];
			}
		}

		return false;
	}

	/**
	 * Block script by changing type
	 *
	 * @since 1.0.0
	 * @param string $script Script tag.
	 * @param string $category Cookie category.
	 * @return string Modified script tag.
	 */
	private function block_script( $script, $category ) {
		// Change type to prevent execution.
		$script = str_replace( '<script', '<script type="text/plain" data-cookie-category="' . esc_attr( $category ) . '"', $script );
		return $script;
	}
}
