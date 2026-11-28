<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin Manager Class
 * Handles all admin pages, AJAX handlers, and CSV/JSON import-export.
 */
class AIINLITO_Admin_Manager {

	private $db_manager;
	private $settings_manager;
	private $linking_engine;

	public function __construct( $db_manager = null, $settings_manager = null, $linking_engine = null ) {
		$this->db_manager       = $db_manager ?: new AIINLITO_Database_Manager();
		$this->settings_manager = $settings_manager ?: new AIINLITO_Settings_Manager();
		$this->linking_engine   = $linking_engine;

		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );

		// Keywords AJAX.
		add_action( 'wp_ajax_aiinlito_add_keyword', array( $this, 'ajax_add_keyword' ) );
		add_action( 'wp_ajax_aiinlito_edit_keyword', array( $this, 'ajax_edit_keyword' ) );
		add_action( 'wp_ajax_aiinlito_delete_keyword', array( $this, 'ajax_delete_keyword' ) );
		add_action( 'wp_ajax_aiinlito_bulk_delete', array( $this, 'ajax_bulk_delete' ) );
		add_action( 'wp_ajax_aiinlito_get_keyword_usage', array( $this, 'ajax_get_keyword_usage' ) );

		// Settings AJAX.
		add_action( 'wp_ajax_aiinlito_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_aiinlito_reset_settings', array( $this, 'ajax_reset_settings' ) );
		add_action( 'wp_ajax_aiinlito_export_settings', array( $this, 'ajax_export_settings' ) );
		add_action( 'wp_ajax_aiinlito_import_settings', array( $this, 'ajax_import_settings' ) );

		// Import / Export AJAX.
		add_action( 'wp_ajax_aiinlito_import_keywords', array( $this, 'ajax_import_keywords' ) );
		add_action( 'wp_ajax_aiinlito_export_keywords', array( $this, 'ajax_export_keywords' ) );

		// Trash AJAX.
		add_action( 'wp_ajax_aiinlito_restore_keyword', array( $this, 'ajax_restore_keyword' ) );
		add_action( 'wp_ajax_aiinlito_delete_permanent', array( $this, 'ajax_delete_permanent' ) );
		add_action( 'wp_ajax_aiinlito_bulk_restore', array( $this, 'ajax_bulk_restore' ) );
		add_action( 'wp_ajax_aiinlito_bulk_delete_permanent', array( $this, 'ajax_bulk_delete_permanent' ) );
		add_action( 'wp_ajax_aiinlito_empty_trash', array( $this, 'ajax_empty_trash' ) );
		add_action( 'wp_ajax_aiinlito_cleanup_expired', array( $this, 'ajax_cleanup_expired' ) );

		// Reports / Maintenance AJAX.
		add_action( 'wp_ajax_aiinlito_clear_cache', array( $this, 'ajax_clear_cache' ) );
		add_action( 'wp_ajax_aiinlito_retry_failed', array( $this, 'ajax_retry_failed' ) );
	}

	/**
	 * Common AJAX security check helper.
	 */
	private function verify_ajax_request( $nonce_action = 'aiinlito_admin_nonce' ) {
		if ( ! check_ajax_referer( $nonce_action, 'nonce', false ) ) {
			wp_send_json_error( __( 'Security check failed. Please refresh the page and try again.', 'kumarharshit-ai-internal-linking-tool' ), 403 );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Insufficient permissions.', 'kumarharshit-ai-internal-linking-tool' ), 403 );
		}
	}

	/**
	 * Add admin menu pages.
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'AI Internal Linking Manager', 'kumarharshit-ai-internal-linking-tool' ),
			__( 'AI Internal Linking', 'kumarharshit-ai-internal-linking-tool' ),
			'manage_options',
			'aiinlito-keywords',
			array( $this, 'keywords_page' ),
			'dashicons-admin-links',
			30
		);

		add_submenu_page(
			'aiinlito-keywords',
			__( 'Keywords Management', 'kumarharshit-ai-internal-linking-tool' ),
			__( 'Keywords', 'kumarharshit-ai-internal-linking-tool' ),
			'manage_options',
			'aiinlito-keywords',
			array( $this, 'keywords_page' )
		);

		add_submenu_page(
			'aiinlito-keywords',
			__( 'Settings', 'kumarharshit-ai-internal-linking-tool' ),
			__( 'Settings', 'kumarharshit-ai-internal-linking-tool' ),
			'manage_options',
			'aiinlito-settings',
			array( $this, 'settings_page' )
		);

		add_submenu_page(
			'aiinlito-keywords',
			__( 'Reports & Analytics', 'kumarharshit-ai-internal-linking-tool' ),
			__( 'Reports', 'kumarharshit-ai-internal-linking-tool' ),
			'manage_options',
			'aiinlito-reports',
			array( $this, 'reports_page' )
		);

		add_submenu_page(
			'aiinlito-keywords',
			__( 'Import / Export', 'kumarharshit-ai-internal-linking-tool' ),
			__( 'Import/Export', 'kumarharshit-ai-internal-linking-tool' ),
			'manage_options',
			'aiinlito-import-export',
			array( $this, 'import_export_page' )
		);

		add_submenu_page(
			'aiinlito-keywords',
			__( 'Trash', 'kumarharshit-ai-internal-linking-tool' ),
			__( 'Trash', 'kumarharshit-ai-internal-linking-tool' ),
			'manage_options',
			'aiinlito-trash',
			array( $this, 'trash_page' )
		);
	}

	/**
	 * Enqueue admin scripts and styles on plugin pages only.
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( false === strpos( (string) $hook, 'aiinlito-' ) ) {
			return;
		}

		wp_enqueue_script(
			'aiinlito-admin-js',
			AIINLITO_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			AIINLITO_VERSION,
			true
		);

		wp_enqueue_style(
			'aiinlito-admin-css',
			AIINLITO_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			AIINLITO_VERSION
		);

		wp_localize_script(
			'aiinlito-admin-js',
			'aiinlito_ajax',
			array(
				'ajax_url'       => admin_url( 'admin-ajax.php' ),
				'keywords_url'   => admin_url( 'admin.php?page=aiinlito-keywords' ),
				'site_url'       => trailingslashit( home_url() ),
				'nonce'          => wp_create_nonce( 'aiinlito_admin_nonce' ),
				'process_nonce'  => wp_create_nonce( 'aiinlito_process_keywords' ),
				'progress_nonce' => wp_create_nonce( 'aiinlito_get_progress' ),
				'batch_size'     => (int) $this->settings_manager->get_setting( 'batch_size', 20 ),
			)
		);
	}

	/**
	 * Keywords Management page.
	 */
	public function keywords_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		$limit          = (int) $this->settings_manager->get_setting( 'pagination_limit', 20 );
		$offset         = ( $page - 1 ) * $limit;
		$keywords       = $this->db_manager->get_keywords( $limit, $offset, $search );
		$total_keywords = $this->db_manager->get_keywords_count();
		$filtered_total = ( '' !== $search ) ? $this->db_manager->get_keywords_count( $search ) : $total_keywords;
		$total_pages    = max( 1, (int) ceil( $filtered_total / max( 1, $limit ) ) );
		$max_keywords   = (int) $this->settings_manager->get_setting( 'max_keywords', 500 );
		$remaining      = max( 0, $max_keywords - $total_keywords );
		$progress       = $this->db_manager->get_processing_progress();

		include AIINLITO_PLUGIN_PATH . 'admin/views/keywords-page.php';
	}

	/**
	 * Settings page.
	 */
	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$settings        = $this->settings_manager->get_all_settings();
		$detected_types  = $this->settings_manager->detect_site_post_types();
		$heading_options = $this->settings_manager->get_heading_options();

		include AIINLITO_PLUGIN_PATH . 'admin/views/settings-page.php';
	}

	/**
	 * Reports & Analytics page.
	 */
	public function reports_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		global $wpdb;

		$progress       = $this->db_manager->get_processing_progress();
		$total_keywords = $this->db_manager->get_keywords_count();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$top_keywords = $wpdb->get_results(
			"SELECT id, keyword, target_url, usage_count
			 FROM {$wpdb->prefix}aiinlito_keywords
			 WHERE status = 'active' AND usage_count > 0
			 ORDER BY usage_count DESC
			 LIMIT 10"
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$failed_items = $wpdb->get_results(
			"SELECT id, post_id, error_message, processed_date
			 FROM {$wpdb->prefix}aiinlito_processing_queue
			 WHERE status = 'failed'
			 ORDER BY processed_date DESC
			 LIMIT 10"
		);

		include AIINLITO_PLUGIN_PATH . 'admin/views/reports-page.php';
	}

	/**
	 * Import / Export page.
	 */
	public function import_export_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$max_keywords = (int) $this->settings_manager->get_setting( 'max_keywords', 500 );

		include AIINLITO_PLUGIN_PATH . 'admin/views/import-export-page.php';
	}

	/**
	 * Trash page.
	 */
	public function trash_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		global $wpdb;
		$trash_table = $wpdb->prefix . 'aiinlito_trash';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$limit  = (int) $this->settings_manager->get_setting( 'pagination_limit', 20 );
		$offset = ( $page - 1 ) * $limit;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$trash_items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}aiinlito_trash ORDER BY deleted_date DESC LIMIT %d OFFSET %d",
				$limit,
				$offset
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_trash = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}aiinlito_trash" );
		$total_pages = max( 1, (int) ceil( $total_trash / max( 1, $limit ) ) );

		$now_utc       = gmdate( 'Y-m-d H:i:s' );
		$seven_days_ut = gmdate( 'Y-m-d H:i:s', time() + ( 7 * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$expiring_soon = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}aiinlito_trash WHERE expires_date > %s AND expires_date <= %s",
				$now_utc,
				$seven_days_ut
			)
		);

		include AIINLITO_PLUGIN_PATH . 'admin/views/trash-page.php';
	}

	/**
	 * AJAX: Get keyword usage details (bounded to 500 published posts).
	 */
	public function ajax_get_keyword_usage() {
		$this->verify_ajax_request();

		$keyword_id = isset( $_POST['keyword_id'] ) ? absint( $_POST['keyword_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! $keyword_id ) {
			wp_send_json_error( __( 'Invalid keyword ID.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$keyword_info = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT keyword, target_url, usage_count FROM {$wpdb->prefix}aiinlito_keywords WHERE id = %d",
				$keyword_id
			)
		);

		if ( ! $keyword_info ) {
			wp_send_json_error( __( 'Keyword not found.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$linked_pages = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.post_id, t.post_type, MAX(t.created_date) AS linked_date, p.post_title
				 FROM {$wpdb->prefix}aiinlito_link_tracking t
				 INNER JOIN {$wpdb->posts} p ON p.ID = t.post_id
				 WHERE t.keyword_id = %d AND p.post_status = 'publish'
				 GROUP BY t.post_id, t.post_type, p.post_title
				 ORDER BY linked_date DESC
				 LIMIT 500",
				$keyword_id
			)
		);

		$pages_data = array();
		foreach ( (array) $linked_pages as $row ) {
			$pages_data[] = array(
				'post_id'     => (int) $row->post_id,
				'title'       => wp_strip_all_tags( (string) $row->post_title ),
				'url'         => esc_url_raw( get_permalink( $row->post_id ) ),
				'post_type'   => sanitize_text_field( $row->post_type ),
				'linked_date' => wp_date( 'M j, Y', strtotime( $row->linked_date ) ),
			);
		}

		wp_send_json_success(
			array(
				'keyword'      => $keyword_info->keyword,
				'target_url'   => $keyword_info->target_url,
				'usage_count'  => (int) $keyword_info->usage_count,
				'linked_pages' => $pages_data,
			)
		);
	}

	/**
	 * AJAX: Add keyword.
	 */
	public function ajax_add_keyword() {
		$this->verify_ajax_request();

		$keyword    = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$target_url = isset( $_POST['target_url'] ) ? esc_url_raw( wp_unslash( $_POST['target_url'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$result = $this->db_manager->add_keyword( $keyword, $target_url, true );
		if ( $result['success'] ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result['message'] );
	}

	/**
	 * AJAX: Edit keyword.
	 */
	public function ajax_edit_keyword() {
		$this->verify_ajax_request();

		$keyword_id = isset( $_POST['keyword_id'] ) ? absint( $_POST['keyword_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$keyword    = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$target_url = isset( $_POST['target_url'] ) ? esc_url_raw( wp_unslash( $_POST['target_url'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$result = $this->db_manager->update_keyword( $keyword_id, $keyword, $target_url );
		if ( $result['success'] ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result['message'] );
	}

	/**
	 * AJAX: Delete keyword (move to trash).
	 */
	public function ajax_delete_keyword() {
		$this->verify_ajax_request();

		$keyword_id = isset( $_POST['keyword_id'] ) ? absint( $_POST['keyword_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! $keyword_id ) {
			wp_send_json_error( __( 'Invalid keyword ID.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$result = $this->db_manager->delete_keyword( $keyword_id );
		if ( $result['success'] ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result['message'] );
	}

	/**
	 * AJAX: Bulk delete keywords.
	 */
	public function ajax_bulk_delete() {
		$this->verify_ajax_request();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$keyword_ids = isset( $_POST['keyword_ids'] ) && is_array( $_POST['keyword_ids'] ) ? array_filter( array_map( 'absint', wp_unslash( $_POST['keyword_ids'] ) ) ) : array();

		if ( empty( $keyword_ids ) ) {
			wp_send_json_error( __( 'No keywords selected.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$deleted_ids = array();
		$errors      = array();

		foreach ( $keyword_ids as $id ) {
			$result = $this->db_manager->delete_keyword( $id );
			if ( $result['success'] ) {
				$deleted_ids[] = $id;
			} else {
				$errors[] = $result['message'];
			}
		}

		wp_send_json_success(
			array(
				'deleted_ids'   => $deleted_ids,
				'deleted_count' => count( $deleted_ids ),
				'errors'        => $errors,
				/* translators: %d: number of keywords moved to trash. */
				'message'       => sprintf( __( 'Moved %d keyword(s) to trash.', 'kumarharshit-ai-internal-linking-tool' ), count( $deleted_ids ) ),
			)
		);
	}

	/**
	 * AJAX: Save settings (fixes checkbox isset bug & validates against registered types).
	 */
	public function ajax_save_settings() {
		$this->verify_ajax_request();

		$valid_pts  = array_keys( $this->settings_manager->detect_site_post_types() );
		$valid_hdgs = array_keys( $this->settings_manager->get_heading_options() );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw_pts  = isset( $_POST['allowed_post_types'] ) && is_array( $_POST['allowed_post_types'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['allowed_post_types'] ) ) : array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw_hdgs = isset( $_POST['allowed_headings'] ) && is_array( $_POST['allowed_headings'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['allowed_headings'] ) ) : array();

		$settings = array(
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'max_keywords'             => isset( $_POST['max_keywords'] ) ? max( 1, min( 5000, absint( $_POST['max_keywords'] ) ) ) : 500,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'links_per_100_words'      => isset( $_POST['links_per_100_words'] ) ? max( 1, min( 10, absint( $_POST['links_per_100_words'] ) ) ) : 1,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'max_links_per_page'       => isset( $_POST['max_links_per_page'] ) ? max( 1, min( 100, absint( $_POST['max_links_per_page'] ) ) ) : 10,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'batch_size'               => isset( $_POST['batch_size'] ) ? max( 5, min( 200, absint( $_POST['batch_size'] ) ) ) : 20,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'pagination_limit'         => isset( $_POST['pagination_limit'] ) ? max( 10, min( 100, absint( $_POST['pagination_limit'] ) ) ) : 20,
			'allowed_post_types'       => array_values( array_intersect( array_map( 'sanitize_key', $raw_pts ), $valid_pts ) ),
			'allowed_headings'         => array_values( array_intersect( array_map( 'sanitize_key', $raw_hdgs ), $valid_hdgs ) ),
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'process_headings'         => isset( $_POST['process_headings'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['process_headings'] ) ),
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'exclude_external_links'   => isset( $_POST['exclude_external_links'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['exclude_external_links'] ) ),
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'case_sensitive'           => isset( $_POST['case_sensitive'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['case_sensitive'] ) ),
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'open_new_tab'             => isset( $_POST['open_new_tab'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['open_new_tab'] ) ),
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'add_nofollow'             => isset( $_POST['add_nofollow'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['add_nofollow'] ) ),
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'delete_data_on_uninstall' => isset( $_POST['delete_data_on_uninstall'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['delete_data_on_uninstall'] ) ),
		);

		$updated = $this->settings_manager->update_settings( $settings );

		wp_send_json_success(
			array(
				'message' => __( 'Settings saved successfully!', 'kumarharshit-ai-internal-linking-tool' ),
				'updated' => $updated,
			)
		);
	}

	/**
	 * AJAX: Reset settings to defaults.
	 */
	public function ajax_reset_settings() {
		$this->verify_ajax_request();
		$defaults = $this->settings_manager->reset_to_defaults();
		wp_send_json_success(
			array(
				'message'  => __( 'Settings reset to defaults.', 'kumarharshit-ai-internal-linking-tool' ),
				'settings' => $defaults,
			)
		);
	}

	/**
	 * AJAX: Export settings as JSON.
	 */
	public function ajax_export_settings() {
		$this->verify_ajax_request();
		wp_send_json_success( $this->settings_manager->export_settings() );
	}

	/**
	 * AJAX: Import settings from JSON file.
	 */
	public function ajax_import_settings() {
		$this->verify_ajax_request();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( empty( $_FILES['settings_file']['tmp_name'] ) || ! isset( $_FILES['settings_file']['error'] ) || UPLOAD_ERR_OK !== (int) $_FILES['settings_file']['error'] ) {
			wp_send_json_error( __( 'Please upload a valid JSON settings file.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$size = isset( $_FILES['settings_file']['size'] ) ? (int) $_FILES['settings_file']['size'] : 0;
		if ( $size > 512 * 1024 ) {
			wp_send_json_error( __( 'Settings file is too large.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$tmp_path = $_FILES['settings_file']['tmp_name'];
		if ( ! is_uploaded_file( $tmp_path ) ) {
			wp_send_json_error( __( 'Invalid file upload.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$raw_json = file_get_contents( $tmp_path );
		$decoded  = json_decode( (string) $raw_json, true );

		$result = $this->settings_manager->import_settings( $decoded );
		if ( $result['success'] ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result['message'] );
	}

	/**
	 * AJAX: Import keywords from CSV (2MB limit, PHP 8.4 safe fgetcsv, single queue at end).
	 */
	public function ajax_import_keywords() {
		$this->verify_ajax_request();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( empty( $_FILES['import_file']['tmp_name'] ) || ! isset( $_FILES['import_file']['error'] ) || UPLOAD_ERR_OK !== (int) $_FILES['import_file']['error'] ) {
			wp_send_json_error( __( 'File upload failed.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$file_size = isset( $_FILES['import_file']['size'] ) ? (int) $_FILES['import_file']['size'] : 0;
		if ( $file_size > 2 * MB_IN_BYTES ) {
			wp_send_json_error( __( 'File exceeds maximum allowed size of 2MB.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$file_name = isset( $_FILES['import_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['import_file']['name'] ) ) : '';
		$ext       = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );

		if ( 'csv' !== $ext ) {
			wp_send_json_error( __( 'Unsupported file format. Please upload a .csv file.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$tmp_path = $_FILES['import_file']['tmp_name'];
		if ( ! is_uploaded_file( $tmp_path ) ) {
			wp_send_json_error( __( 'Invalid file upload.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$result = $this->import_from_csv( $tmp_path );
		if ( $result['success'] ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result['message'] );
	}

	/**
	 * Parse and import keywords from CSV cleanly.
	 */
	private function import_from_csv( $file_path ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$handle = fopen( $file_path, 'r' );
		if ( false === $handle ) {
			return array( 'success' => false, 'message' => __( 'Could not open uploaded CSV file.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$imported   = 0;
		$duplicates = 0;
		$errors     = array();
		$row_num    = 0;

		while ( ( $data = fgetcsv( $handle, 0, ',', '"', '' ) ) !== false ) {
			$row_num++;
			if ( count( $data ) < 2 ) {
				continue;
			}

			// Strip UTF-8 BOM on first cell of first row.
			if ( 1 === $row_num ) {
				$data[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $data[0] );
				// Skip header row only if it looks like a header.
				if ( 'keyword' === strtolower( trim( $data[0] ) ) ) {
					continue;
				}
			}

			$keyword    = trim( (string) $data[0] );
			$target_url = trim( (string) $data[1] );

			if ( '' === $keyword && '' === $target_url ) {
				continue;
			}

			// Pass queue_posts = false so we don't queue all posts on every single row!
			$res = $this->db_manager->add_keyword( $keyword, $target_url, false );
			if ( $res['success'] ) {
				$imported++;
			} elseif ( false !== stripos( $res['message'], 'already exists' ) ) {
				$duplicates++;
			} else {
				$errors[] = sprintf( 'Row %d (%s): %s', $row_num, $keyword, $res['message'] );
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $handle );

		// Queue all posts ONCE after import if any keywords were added.
		if ( $imported > 0 ) {
			$this->db_manager->queue_all_posts( 0 );
		}

		return array(
			'success'    => true,
			/* translators: 1: imported count, 2: duplicate count, 3: error count. */
			'message'    => sprintf( __( 'Import finished. Added: %1$d, Duplicates: %2$d, Errors: %3$d', 'kumarharshit-ai-internal-linking-tool' ), $imported, $duplicates, count( $errors ) ),
			'imported'   => $imported,
			'duplicates' => $duplicates,
			'errors'     => array_slice( $errors, 0, 20 ),
		);
	}

	/**
	 * AJAX: Export keywords as CSV (UTF-8 BOM + CSV formula injection safe).
	 */
	public function ajax_export_keywords() {
		$this->verify_ajax_request();

		$keywords = $this->db_manager->get_all_active_keywords_for_export();
		$filename = 'aiinlito-keywords-' . gmdate( 'Y-m-d-H-i-s' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			exit;
		}

		// UTF-8 BOM so Excel opens Hindi/Unicode text cleanly.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv( $output, array( 'Keyword', 'Target URL', 'Usage Count', 'Created Date' ), ',', '"', '' );

		foreach ( (array) $keywords as $row ) {
			fputcsv(
				$output,
				array(
					$this->escape_csv_cell( $row->keyword ),
					$this->escape_csv_cell( $row->target_url ),
					(int) $row->usage_count,
					$row->created_date,
				),
				',',
				'"',
				''
			);
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $output );
		exit;
	}

	/**
	 * Prevent CSV formula injection (=, +, -, @, tab, CR).
	 */
	private function escape_csv_cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && preg_match( '/^[=+\-@\t\r]/', $value ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * AJAX: Restore single keyword from trash.
	 */
	public function ajax_restore_keyword() {
		$this->verify_ajax_request();

		$trash_id = isset( $_POST['trash_id'] ) ? absint( $_POST['trash_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! $trash_id ) {
			wp_send_json_error( __( 'Invalid trash ID.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$result = $this->restore_keyword_from_trash( $trash_id, true );
		if ( $result['success'] ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result['message'] );
	}

	/**
	 * AJAX: Permanently delete single item from trash.
	 */
	public function ajax_delete_permanent() {
		$this->verify_ajax_request();

		$trash_id = isset( $_POST['trash_id'] ) ? absint( $_POST['trash_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! $trash_id ) {
			wp_send_json_error( __( 'Invalid trash ID.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$result = $this->delete_permanent_from_trash( $trash_id );
		if ( $result['success'] ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result['message'] );
	}

	/**
	 * AJAX: Bulk restore from trash.
	 */
	public function ajax_bulk_restore() {
		$this->verify_ajax_request();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$trash_ids = isset( $_POST['trash_ids'] ) && is_array( $_POST['trash_ids'] ) ? array_filter( array_map( 'absint', wp_unslash( $_POST['trash_ids'] ) ) ) : array();

		if ( empty( $trash_ids ) ) {
			wp_send_json_error( __( 'No items selected.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$restored = 0;
		$errors   = array();

		foreach ( $trash_ids as $id ) {
			$res = $this->restore_keyword_from_trash( $id, false );
			if ( $res['success'] ) {
				$restored++;
			} else {
				$errors[] = $res['message'];
			}
		}

		if ( $restored > 0 ) {
			$this->db_manager->queue_all_posts( 0 );
		}

		wp_send_json_success(
			array(
				'restored_count' => $restored,
				'errors'         => $errors,
				/* translators: %d: number of restored keywords. */
				'message'        => sprintf( __( 'Restored %d keyword(s) successfully.', 'kumarharshit-ai-internal-linking-tool' ), $restored ),
			)
		);
	}

	/**
	 * AJAX: Bulk permanent delete from trash.
	 */
	public function ajax_bulk_delete_permanent() {
		$this->verify_ajax_request();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$trash_ids = isset( $_POST['trash_ids'] ) && is_array( $_POST['trash_ids'] ) ? array_filter( array_map( 'absint', wp_unslash( $_POST['trash_ids'] ) ) ) : array();

		if ( empty( $trash_ids ) ) {
			wp_send_json_error( __( 'No items selected.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$deleted = 0;
		foreach ( $trash_ids as $id ) {
			$res = $this->delete_permanent_from_trash( $id );
			if ( $res['success'] ) {
				$deleted++;
			}
		}

		wp_send_json_success(
			array(
				'deleted_count' => $deleted,
				/* translators: %d: number of permanently deleted items. */
				'message'       => sprintf( __( 'Permanently deleted %d item(s).', 'kumarharshit-ai-internal-linking-tool' ), $deleted ),
			)
		);
	}

	/**
	 * AJAX: Empty trash.
	 */
	public function ajax_empty_trash() {
		$this->verify_ajax_request();

		global $wpdb;
		$trash_table = $wpdb->prefix . 'aiinlito_trash';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = (int) $wpdb->query( "DELETE FROM {$wpdb->prefix}aiinlito_trash" );

		wp_send_json_success(
			array(
				/* translators: %d: number of deleted items. */
				'message' => sprintf( __( 'Emptied trash (%d item(s) removed).', 'kumarharshit-ai-internal-linking-tool' ), $deleted ),
				'deleted' => $deleted,
			)
		);
	}

	/**
	 * AJAX: Clean expired trash items.
	 */
	public function ajax_cleanup_expired() {
		$this->verify_ajax_request();

		$cleaned = $this->db_manager->cleanup_trash();

		wp_send_json_success(
			array(
				/* translators: %d: number of cleaned expired items. */
				'message' => sprintf( __( 'Cleaned up %d expired item(s).', 'kumarharshit-ai-internal-linking-tool' ), $cleaned ),
				'cleaned' => $cleaned,
			)
		);
	}

	private function restore_keyword_from_trash( $trash_id, $queue_posts = true ) {
		global $wpdb;
		$trash_table = $wpdb->prefix . 'aiinlito_trash';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$item = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}aiinlito_trash WHERE id = %d", $trash_id ) );
		if ( ! $item ) {
			return array( 'success' => false, 'message' => __( 'Trash item not found.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$result = $this->db_manager->add_keyword( $item->keyword, $item->target_url, $queue_posts );
		if ( $result['success'] ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->delete( $trash_table, array( 'id' => $trash_id ), array( '%d' ) );
			return array( 'success' => true, 'message' => __( 'Keyword restored and queued for linking.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		return array( 'success' => false, 'message' => $result['message'] );
	}

	private function delete_permanent_from_trash( $trash_id ) {
		global $wpdb;
		$trash_table = $wpdb->prefix . 'aiinlito_trash';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete( $trash_table, array( 'id' => $trash_id ), array( '%d' ) );

		if ( $deleted ) {
			return array( 'success' => true, 'message' => __( 'Item permanently deleted.', 'kumarharshit-ai-internal-linking-tool' ) );
		}
		return array( 'success' => false, 'message' => __( 'Item could not be deleted.', 'kumarharshit-ai-internal-linking-tool' ) );
	}

	/**
	 * AJAX: Safely clear ONLY plugin-specific transients & old completed queue rows.
	 */
	public function ajax_clear_cache() {
		$this->verify_ajax_request();

		global $wpdb;

		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'aiinlito' );
		}

		$like_t  = $wpdb->esc_like( '_transient_aiinlito_' ) . '%';
		$like_tt = $wpdb->esc_like( '_transient_timeout_aiinlito_' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$like_t,
				$like_tt
			)
		);

		$this->db_manager->purge_old_queue_rows();

		wp_send_json_success(
			array(
				'message' => __( 'Plugin cache and old completed queue history cleared safely.', 'kumarharshit-ai-internal-linking-tool' ),
			)
		);
	}

	/**
	 * AJAX: Retry failed queue items.
	 */
	public function ajax_retry_failed() {
		$this->verify_ajax_request();

		global $wpdb;
		$queue_table = $wpdb->prefix . 'aiinlito_processing_queue';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->query( "UPDATE {$wpdb->prefix}aiinlito_processing_queue SET status = 'pending', error_message = NULL WHERE status = 'failed'" );

		wp_send_json_success(
			array(
				/* translators: %d: number of retried items. */
				'message' => sprintf( __( 'Re-queued %d failed item(s) for processing.', 'kumarharshit-ai-internal-linking-tool' ), $count ),
			)
		);
	}
}