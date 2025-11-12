<?php
/**
 * Plugin Name: Cookie Guard
 * Plugin URI: https://uxdesignexperts.com/cookie-guard
 * Description: Complete GDPR and cookie compliance solution with customizable consent banner, smart script blocking, and consent logging. Compatible with all major page builders.
 * Version: 1.0.8
 * Requires at least: 5.0
 * Tested up to: 6.8
 * Requires PHP: 7.2
 * Author: UX Design Experts
 * Author URI: https://uxdesignexperts.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: cookie-guard
 * Domain Path: /languages
 *
 * Cookie Guard is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * any later version.
 *
 * Cookie Guard is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Cookie Guard. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
 *
 * @package Cookie_Guard
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'COOKIE_GUARD_VERSION', '1.0.8' );
define( 'COOKIE_GUARD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'COOKIE_GUARD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'COOKIE_GUARD_PLUGIN_FILE', __FILE__ );
define( 'COOKIE_GUARD_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main Cookie Guard Class
 *
 * Database Table: wp_cookie_guard_consent_logs
 * This plugin uses the table name 'cookie_guard_consent_logs' which WordPress
 * automatically prefixes with the site's table prefix (usually 'wp_').
 * 
 * @since 1.0.0
 */
final class Cookie_Guard {

	/**
	 * Instance of this class
	 *
	 * @since 1.0.0
	 * @var object
	 */
	private static $instance = null;

	/**
	 * Get instance
	 *
	 * @since 1.0.0
	 * @return object Cookie_Guard instance.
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
		$this->init();
	}

	/**
	 * Initialize plugin
	 *
	 * @since 1.0.0
	 */
	private function init() {
		// Load dependencies.
		$this->load_dependencies();

		// Initialize database on activation.
		register_activation_hook( COOKIE_GUARD_PLUGIN_FILE, array( $this, 'activate' ) );

		// Check database immediately (fallback).
		$this->check_database();

		// Add plugin action links.
		add_filter( 'plugin_action_links_' . COOKIE_GUARD_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );

		// Add actions.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'wp_footer', array( $this, 'render_banner' ) );
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );

		// AJAX handlers.
		add_action( 'wp_ajax_cookie_guard_save_consent', array( $this, 'save_consent' ) );
		add_action( 'wp_ajax_nopriv_cookie_guard_save_consent', array( $this, 'save_consent' ) );

		// Shortcode.
		add_shortcode( 'cookie_guard_settings', array( $this, 'cookie_settings_shortcode' ) );
		
	}

	/**
	 * Load dependencies
	 *
	 * @since 1.0.0
	 */
	private function load_dependencies() {
		require_once COOKIE_GUARD_PLUGIN_DIR . 'includes/class-script-blocker.php';
	}

	/**
	 * Activate plugin
	 *
	 * @since 1.0.0
	 */
	public function activate() {
		global $wpdb;

		$table_name = $wpdb->prefix . 'cookie_guard_consent_logs';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS $table_name (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) DEFAULT NULL,
			ip_address varchar(45) NOT NULL,
			consent_status varchar(20) NOT NULL,
			preferences longtext NOT NULL,
			timestamp datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY timestamp (timestamp)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		// Set default options.
		$defaults = array(
			'enabled'              => '1',
			'position'             => 'bottom',
			'banner_style'         => 'bar',
			'banner_position'      => 'center',
			'banner_max_width'     => '1200',
			'banner_text'          => __( 'We use cookies to enhance your browsing experience and analyze our traffic. By clicking "Accept All", you consent to our use of cookies.', 'cookie-guard' ),
			'accept_text'          => __( 'Accept All', 'cookie-guard' ),
			'reject_text'          => __( 'Reject All', 'cookie-guard' ),
			'customize_text'       => __( 'Customize Settings', 'cookie-guard' ),
			'primary_color'        => '#2c3e50',
			'text_color'           => '#ffffff',
			'button_color'         => '#4CAF50',
			'button_text_color'    => '#ffffff',
			'icon_bg_color'        => '#4CAF50',
			'icon_color'           => '#ffffff',
		);

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( 'cookie_guard_' . $key ) ) {
				add_option( 'cookie_guard_' . $key, $value );
			}
		}

		// Set version.
		add_option( 'cookie_guard_version', COOKIE_GUARD_VERSION );
	}

	/**
	 * Check database table exists (fallback method)
	 * Runs on every plugin load to ensure table exists
	 *
	 * @since 1.0.4
	 */
	public function check_database() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'cookie_guard_consent_logs';
		
		// Check if table exists using $wpdb->prepare().
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		
		// If table doesn't exist, create it
		if ( ! $table_exists ) {
			$this->activate();
		}
	}

	/**
	 * Add plugin action links
	 *
	 * @since 1.0.0
	 * @param array $links Existing links.
	 * @return array Modified links.
	 */
	public function plugin_action_links( $links ) {
		$settings_link = '<a href="' . admin_url( 'admin.php?page=cookie-guard' ) . '">' . __( 'Settings', 'cookie-guard' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Enqueue frontend scripts
	 *
	 * @since 1.0.0
	 */
	public function enqueue_scripts() {
		// Only load if enabled.
		if ( get_option( 'cookie_guard_enabled', '1' ) !== '1' ) {
			return;
		}

		wp_enqueue_style(
			'cookie-guard',
			COOKIE_GUARD_PLUGIN_URL . 'assets/css/cookie-guard.css',
			array(),
			COOKIE_GUARD_VERSION
		);

		wp_enqueue_script(
			'cookie-guard',
			COOKIE_GUARD_PLUGIN_URL . 'assets/js/cookie-guard.js',
			array( 'jquery' ),
			COOKIE_GUARD_VERSION,
			true
		);

		wp_localize_script(
			'cookie-guard',
			'cookieGuardData',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'cookie_guard_nonce' ),
				'iconBg'   => get_option( 'cookie_guard_icon_bg_color', '#4CAF50' ),
				'iconColor' => get_option( 'cookie_guard_icon_color', '#ffffff' ),
			)
		);
	}

	/**
	 * Render cookie banner
	 *
	 * @since 1.0.0
	 */
	public function render_banner() {
		// Only load if enabled.
		if ( get_option( 'cookie_guard_enabled', '1' ) !== '1' ) {
			return;
		}

		$position = get_option( 'cookie_guard_position', 'bottom' );
		$banner_text = get_option( 'cookie_guard_banner_text', __( 'We use cookies to enhance your browsing experience and analyze our traffic. By clicking "Accept All", you consent to our use of cookies.', 'cookie-guard' ) );
		$accept_text = get_option( 'cookie_guard_accept_text', __( 'Accept All', 'cookie-guard' ) );
		$reject_text = get_option( 'cookie_guard_reject_text', __( 'Reject All', 'cookie-guard' ) );
		$customize_text = get_option( 'cookie_guard_customize_text', __( 'Customize Settings', 'cookie-guard' ) );

		include COOKIE_GUARD_PLUGIN_DIR . 'templates/banner.php';
		include COOKIE_GUARD_PLUGIN_DIR . 'templates/settings-panel.php';
		include COOKIE_GUARD_PLUGIN_DIR . 'templates/cookie-icon.php';
	}

	/**
	 * Add admin menu
	 *
	 * @since 1.0.0
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'Cookie Guard', 'cookie-guard' ),
			__( 'Cookie Guard', 'cookie-guard' ),
			'manage_options',
			'cookie-guard',
			array( $this, 'admin_page' ),
			'dashicons-shield-alt',
			30
		);

		add_submenu_page(
			'cookie-guard',
			__( 'Settings', 'cookie-guard' ),
			__( 'Settings', 'cookie-guard' ),
			'manage_options',
			'cookie-guard',
			array( $this, 'admin_page' )
		);

		add_submenu_page(
			'cookie-guard',
			__( 'Consent Logs', 'cookie-guard' ),
			__( 'Consent Logs', 'cookie-guard' ),
			'manage_options',
			'cookie-guard-logs',
			array( $this, 'logs_page' )
		);
	}

	/**
	 * Register settings
	 *
	 * @since 1.0.0
	 */
	public function register_settings() {
		$settings = array(
			'enabled',
			'position',
			'banner_style',
			'banner_position',
			'banner_max_width',
			'banner_text',
			'accept_text',
			'reject_text',
			'customize_text',
			'primary_color',
			'text_color',
			'button_color',
			'button_text_color',
			'icon_bg_color',
			'icon_color',
			'custom_scripts',
		);

		foreach ( $settings as $setting ) {
			register_setting(
				'cookie_guard_settings',
				'cookie_guard_' . $setting,
				array(
					'sanitize_callback' => array( $this, 'sanitize_setting_' . $setting ),
				)
			);
		}
	}

	/**
	 * Sanitize enabled setting
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_enabled( $value ) {
		return '1' === $value ? '1' : '0';
	}

	/**
	 * Sanitize position setting
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_position( $value ) {
		return in_array( $value, array( 'top', 'bottom' ), true ) ? $value : 'bottom';
	}

	/**
	 * Sanitize banner style setting
	 *
	 * @since 1.0.3
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_banner_style( $value ) {
		return in_array( $value, array( 'bar', 'popup' ), true ) ? $value : 'bar';
	}

	/**
	 * Sanitize banner position setting
	 *
	 * @since 1.0.3
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_banner_position( $value ) {
		return in_array( $value, array( 'left', 'center', 'right' ), true ) ? $value : 'center';
	}

	/**
	 * Sanitize banner max width setting
	 *
	 * @since 1.0.3
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_banner_max_width( $value ) {
		$width = absint( $value );
		return $width >= 300 && $width <= 2000 ? $width : 1200;
	}

	/**
	 * Sanitize text settings
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_banner_text( $value ) {
		return wp_kses_post( $value );
	}

	/**
	 * Sanitize button text
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_accept_text( $value ) {
		return sanitize_text_field( $value );
	}

	/**
	 * Sanitize reject text
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_reject_text( $value ) {
		return sanitize_text_field( $value );
	}

	/**
	 * Sanitize customize text
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_customize_text( $value ) {
		return sanitize_text_field( $value );
	}

	/**
	 * Sanitize color settings
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_primary_color( $value ) {
		return sanitize_hex_color( $value );
	}

	/**
	 * Sanitize text color
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_text_color( $value ) {
		return sanitize_hex_color( $value );
	}

	/**
	 * Sanitize button color
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_button_color( $value ) {
		return sanitize_hex_color( $value );
	}

	/**
	 * Sanitize button text color
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_button_text_color( $value ) {
		return sanitize_hex_color( $value );
	}

	/**
	 * Sanitize icon background color
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_icon_bg_color( $value ) {
		return sanitize_hex_color( $value );
	}

	/**
	 * Sanitize icon color
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_icon_color( $value ) {
		return sanitize_hex_color( $value );
	}

	/**
	 * Sanitize custom scripts
	 *
	 * @since 1.0.0
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	public function sanitize_setting_custom_scripts( $value ) {
		if ( empty( $value ) ) {
			return '';
		}

		$decoded = json_decode( $value, true );
		if ( null === $decoded ) {
			return '';
		}

		return wp_kses_post( $value );
	}

	/**
	 * Admin page
	 *
	 * @since 1.0.0
	 */
	public function admin_page() {
		include COOKIE_GUARD_PLUGIN_DIR . 'admin/settings.php';
	}

	/**
	 * Logs page
	 *
	 * @since 1.0.0
	 */
	public function logs_page() {
		include COOKIE_GUARD_PLUGIN_DIR . 'admin/logs.php';
	}

	/**
	 * Admin enqueue scripts
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 */
	public function admin_enqueue_scripts( $hook ) {
		if ( strpos( $hook, 'cookie-guard' ) === false ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );

		wp_enqueue_style(
			'cookie-guard-admin',
			COOKIE_GUARD_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			COOKIE_GUARD_VERSION
		);

		wp_enqueue_script(
			'cookie-guard-admin',
			COOKIE_GUARD_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			COOKIE_GUARD_VERSION,
			true
		);
	}

	/**
	 * Save consent
	 *
	 * @since 1.0.0
	 */
	public function save_consent() {
		check_ajax_referer( 'cookie_guard_nonce', 'nonce' );

		global $wpdb;
		$table_name = $wpdb->prefix . 'cookie_guard_consent_logs';

		$user_id = get_current_user_id();
		$ip_address = $this->get_client_ip();
		$consent_status = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : '';
		
		// Sanitize preferences array.
		$preferences = '';
		if ( isset( $_POST['preferences'] ) ) {
			$prefs_raw = wp_unslash( $_POST['preferences'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( is_array( $prefs_raw ) ) {
				$sanitized_prefs = array();
				foreach ( $prefs_raw as $key => $value ) {
					$sanitized_prefs[ sanitize_key( $key ) ] = (bool) sanitize_text_field( $value );
				}
				$preferences = wp_json_encode( $sanitized_prefs );
			}
		}

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$table_name,
			array(
				'user_id'        => $user_id > 0 ? $user_id : null,
				'ip_address'     => $ip_address,
				'consent_status' => $consent_status,
				'preferences'    => $preferences,
			),
			array(
				'%d',
				'%s',
				'%s',
				'%s',
			)
		);

		wp_send_json_success();
	}

	/**
	 * Get client IP
	 *
	 * @since 1.0.0
	 * @return string Client IP address.
	 */
	private function get_client_ip() {
		$ip_keys = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR' );
		foreach ( $ip_keys as $key ) {
			if ( array_key_exists( $key, $_SERVER ) === true ) {
				foreach ( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) ) as $ip ) {
					$ip = trim( $ip );
					if ( filter_var( $ip, FILTER_VALIDATE_IP ) !== false ) {
						return $ip;
					}
				}
			}
		}
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	}

	/**
	 * Cookie settings shortcode
	 *
	 * @since 1.0.0
	 * @return string Shortcode output.
	 */
	public function cookie_settings_shortcode() {
		ob_start();
		?>
		<button class="cookie-guard-open-settings" style="background: <?php echo esc_attr( get_option( 'cookie_guard_button_color', '#4CAF50' ) ); ?>; color: <?php echo esc_attr( get_option( 'cookie_guard_button_text_color', '#ffffff' ) ); ?>; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
			<?php echo esc_html( get_option( 'cookie_guard_customize_text', __( 'Cookie Settings', 'cookie-guard' ) ) ); ?>
		</button>
		<?php
		return ob_get_clean();
	}
}

/**
 * Initialize plugin
 *
 * @since 1.0.0
 * @return object Cookie_Guard instance.
 */
function cookie_guard_init() {
	return Cookie_Guard::get_instance();
}

// Initialize on plugins_loaded.
add_action( 'plugins_loaded', 'cookie_guard_init' );

// Initialize script blocker (must run early).
if ( ! is_admin() ) {
	add_action( 'init', array( 'Cookie_Guard_Script_Blocker', 'get_instance' ), 1 );
}
