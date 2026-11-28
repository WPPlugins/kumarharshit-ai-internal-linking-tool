<?php
/**
 * Plugin Name: AI Internal Linking Manager
 * Plugin URI:  https://kumarharshit.in/ai-internal-linking-tool/
 * Description: Advanced automatic internal linking with HTML-safe keyword detection, Unicode support, and server-friendly background processing.
 * Version:     8.0
 * Author:      KumarHarshit.In
 * Author URI:  https://kumarharshit.in
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: kumarharshit-ai-internal-linking-tool
 * Requires at least: 5.3
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'AIINLITO_PLUGIN_URL' ) ) {
	define( 'AIINLITO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'AIINLITO_PLUGIN_PATH' ) ) {
	define( 'AIINLITO_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'AIINLITO_PLUGIN_FILE' ) ) {
	define( 'AIINLITO_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'AIINLITO_VERSION' ) ) {
	define( 'AIINLITO_VERSION', '8.0' );
}
if ( ! defined( 'AIINLITO_DB_VERSION' ) ) {
	define( 'AIINLITO_DB_VERSION', '2.0' );
}

/**
 * Main Plugin Class
 */
class AI_Internal_Linking_Tool {

	private static $instance = null;
	private $db_manager;
	private $admin_manager;
	private $linking_engine;
	private $settings_manager;
	private $initialized = false;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );
	}

	public function init() {
		if ( $this->initialized ) {
			return;
		}
		$this->initialized = true;

		$this->load_dependencies();

		$this->db_manager       = new AIINLITO_Database_Manager();
		$this->settings_manager = new AIINLITO_Settings_Manager();
		$this->linking_engine   = new AIINLITO_Linking_Engine( $this->db_manager, $this->settings_manager );

		if ( is_admin() ) {
			$this->admin_manager = new AIINLITO_Admin_Manager( $this->db_manager, $this->settings_manager, $this->linking_engine );
		}

		// Run DB upgrade routine if schema version changed.
		if ( get_option( 'aiinlito_db_version', '0' ) !== AIINLITO_DB_VERSION ) {
			$this->db_manager->create_tables();
		}

		// Cron hooks.
		add_action( 'aiinlito_process_keywords_cron', array( $this->linking_engine, 'process_keywords_batch' ) );
		add_action( 'aiinlito_cleanup_trash_cron', array( $this->db_manager, 'cleanup_trash' ) );

		// AJAX hooks for processing & progress.
		add_action( 'wp_ajax_aiinlito_process_keywords', array( $this->linking_engine, 'ajax_process_keywords' ) );
		add_action( 'wp_ajax_aiinlito_get_progress', array( $this->linking_engine, 'ajax_get_progress' ) );
	}

	private function load_dependencies() {
		require_once AIINLITO_PLUGIN_PATH . 'includes/class-database-manager.php';
		require_once AIINLITO_PLUGIN_PATH . 'includes/class-settings-manager.php';
		require_once AIINLITO_PLUGIN_PATH . 'includes/class-linking-engine.php';

		if ( is_admin() ) {
			require_once AIINLITO_PLUGIN_PATH . 'admin/class-admin-manager.php';
		}
	}

	public function activate() {
		require_once AIINLITO_PLUGIN_PATH . 'includes/class-database-manager.php';
		$db_manager = new AIINLITO_Database_Manager();
		$db_manager->create_tables();

		// Use add_option so reactivating never overwrites existing user settings.
		$default_settings = array(
			'max_keywords'             => 500,
			'links_per_100_words'      => 1,
			'max_links_per_page'       => 10,
			'allowed_post_types'       => array( 'post' ),
			'allowed_headings'         => array(),
			'process_headings'         => false,
			'exclude_external_links'   => true,
			'case_sensitive'           => false,
			'open_new_tab'             => false,
			'add_nofollow'             => false,
			'plugin_signature'         => 'kumarharshit',
			'batch_size'               => 20,
			'pagination_limit'         => 20,
			'delete_data_on_uninstall' => false,
		);

		foreach ( $default_settings as $key => $value ) {
			add_option( 'aiinlito_' . $key, $value );
		}

		if ( ! wp_next_scheduled( 'aiinlito_process_keywords_cron' ) ) {
			wp_schedule_event( time(), 'hourly', 'aiinlito_process_keywords_cron' );
		}

		if ( ! wp_next_scheduled( 'aiinlito_cleanup_trash_cron' ) ) {
			wp_schedule_event( time(), 'daily', 'aiinlito_cleanup_trash_cron' );
		}
	}

	public function deactivate() {
		wp_clear_scheduled_hook( 'aiinlito_process_keywords_cron' );
		wp_clear_scheduled_hook( 'aiinlito_cleanup_trash_cron' );
	}
}

function aiinlito_init() {
	return AI_Internal_Linking_Tool::get_instance();
}

aiinlito_init();