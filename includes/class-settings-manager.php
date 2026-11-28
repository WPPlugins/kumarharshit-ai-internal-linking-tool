<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings Manager Class
 */
class AIINLITO_Settings_Manager {

	private $default_settings;

	public function __construct() {
		$this->default_settings = array(
			'max_keywords'             => 500,
			'links_per_100_words'      => 1,
			'max_links_per_page'       => 10,
			'allowed_post_types'       => array( 'post' ),
			'allowed_headings'         => array(),
			'exclude_external_links'   => true,
			'plugin_signature'         => 'kumarharshit',
			'batch_size'               => 20,
			'case_sensitive'           => false,
			'process_headings'         => false,
			'open_new_tab'             => false,
			'add_nofollow'             => false,
			'pagination_limit'         => 20,
			'delete_data_on_uninstall' => false,
		);
	}

	public function get_setting( $key, $default = null ) {
		$fallback = ( null !== $default ) ? $default : ( $this->default_settings[ $key ] ?? null );
		return get_option( 'aiinlito_' . $key, $fallback );
	}

	public function update_setting( $key, $value ) {
		if ( ! array_key_exists( $key, $this->default_settings ) ) {
			return false;
		}
		return update_option( 'aiinlito_' . $key, $value );
	}

	public function get_all_settings() {
		$settings = array();
		foreach ( $this->default_settings as $key => $default_value ) {
			$settings[ $key ] = $this->get_setting( $key, $default_value );
		}
		return $settings;
	}

	public function update_settings( $settings ) {
		$updated = array();
		foreach ( $settings as $key => $value ) {
			// Never allow changing plugin_signature via UI/import (would orphan existing links).
			if ( 'plugin_signature' === $key ) {
				continue;
			}
			if ( array_key_exists( $key, $this->default_settings ) ) {
				$this->update_setting( $key, $value );
				$updated[ $key ] = $value;
			}
		}
		return $updated;
	}

	public function reset_to_defaults() {
		foreach ( $this->default_settings as $key => $value ) {
			if ( 'plugin_signature' === $key ) {
				continue;
			}
			$this->update_setting( $key, $value );
		}
		return $this->get_all_settings();
	}

	/**
	 * Detect public post types safely (never exposes wp_block, wp_template, wp_navigation, etc.).
	 */
	public function detect_site_post_types() {
		$public_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $public_types['attachment'] );

		$detected = array();
		foreach ( $public_types as $slug => $obj ) {
			$counts            = wp_count_posts( $slug );
			$published         = isset( $counts->publish ) ? (int) $counts->publish : 0;
			$detected[ $slug ] = array(
				'name'  => $obj->label,
				'count' => $published,
			);
		}
		return $detected;
	}

	/**
	 * Heading options (H2-H6; H1 excluded as linking inside H1 is poor SEO practice).
	 */
	public function get_heading_options() {
		return array(
			'h2' => __( 'H2 - Section Headings', 'kumarharshit-ai-internal-linking-tool' ),
			'h3' => __( 'H3 - Subsection Headings', 'kumarharshit-ai-internal-linking-tool' ),
			'h4' => __( 'H4 - Minor Headings', 'kumarharshit-ai-internal-linking-tool' ),
			'h5' => __( 'H5 - Small Headings', 'kumarharshit-ai-internal-linking-tool' ),
			'h6' => __( 'H6 - Smallest Headings', 'kumarharshit-ai-internal-linking-tool' ),
		);
	}

	public function validate_settings( $settings ) {
		$errors = array();

		if ( isset( $settings['max_keywords'] ) ) {
			$val = (int) $settings['max_keywords'];
			if ( $val < 1 || $val > 5000 ) {
				$errors['max_keywords'] = __( 'Maximum keywords must be between 1 and 5000.', 'kumarharshit-ai-internal-linking-tool' );
			}
		}

		if ( isset( $settings['links_per_100_words'] ) ) {
			$val = (int) $settings['links_per_100_words'];
			if ( $val < 1 || $val > 10 ) {
				$errors['links_per_100_words'] = __( 'Links per 100 words must be between 1 and 10.', 'kumarharshit-ai-internal-linking-tool' );
			}
		}

		if ( isset( $settings['max_links_per_page'] ) ) {
			$val = (int) $settings['max_links_per_page'];
			if ( $val < 1 || $val > 100 ) {
				$errors['max_links_per_page'] = __( 'Max links per page must be between 1 and 100.', 'kumarharshit-ai-internal-linking-tool' );
			}
		}

		if ( isset( $settings['batch_size'] ) ) {
			$val = (int) $settings['batch_size'];
			if ( $val < 5 || $val > 200 ) {
				$errors['batch_size'] = __( 'Batch size must be between 5 and 200.', 'kumarharshit-ai-internal-linking-tool' );
			}
		}

		if ( isset( $settings['pagination_limit'] ) ) {
			$val = (int) $settings['pagination_limit'];
			if ( $val < 10 || $val > 100 ) {
				$errors['pagination_limit'] = __( 'Pagination limit must be between 10 and 100.', 'kumarharshit-ai-internal-linking-tool' );
			}
		}

		return $errors;
	}

	public function export_settings() {
		$settings = $this->get_all_settings();
		unset( $settings['plugin_signature'] );

		return array(
			'plugin'      => 'AI Internal Linking Manager',
			'version'     => AIINLITO_VERSION,
			'export_date' => current_time( 'mysql' ),
			'settings'    => $settings,
		);
	}

	public function import_settings( $import_data ) {
		if ( ! is_array( $import_data ) || ! isset( $import_data['settings'] ) || ! is_array( $import_data['settings'] ) ) {
			return array( 'success' => false, 'message' => __( 'Invalid settings JSON format.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$raw        = $import_data['settings'];
		$valid_pts  = array_keys( $this->detect_site_post_types() );
		$valid_hdgs = array_keys( $this->get_heading_options() );

		$sanitized = array(
			'max_keywords'             => isset( $raw['max_keywords'] ) ? max( 1, min( 5000, (int) $raw['max_keywords'] ) ) : 500,
			'links_per_100_words'      => isset( $raw['links_per_100_words'] ) ? max( 1, min( 10, (int) $raw['links_per_100_words'] ) ) : 1,
			'max_links_per_page'       => isset( $raw['max_links_per_page'] ) ? max( 1, min( 100, (int) $raw['max_links_per_page'] ) ) : 10,
			'batch_size'               => isset( $raw['batch_size'] ) ? max( 5, min( 200, (int) $raw['batch_size'] ) ) : 20,
			'pagination_limit'         => isset( $raw['pagination_limit'] ) ? max( 10, min( 100, (int) $raw['pagination_limit'] ) ) : 20,
			'allowed_post_types'       => isset( $raw['allowed_post_types'] ) && is_array( $raw['allowed_post_types'] )
				? array_values( array_intersect( array_map( 'sanitize_key', $raw['allowed_post_types'] ), $valid_pts ) )
				: array( 'post' ),
			'allowed_headings'         => isset( $raw['allowed_headings'] ) && is_array( $raw['allowed_headings'] )
				? array_values( array_intersect( array_map( 'sanitize_key', $raw['allowed_headings'] ), $valid_hdgs ) )
				: array(),
			'process_headings'         => ! empty( $raw['process_headings'] ),
			'exclude_external_links'   => ! empty( $raw['exclude_external_links'] ),
			'case_sensitive'           => ! empty( $raw['case_sensitive'] ),
			'open_new_tab'             => ! empty( $raw['open_new_tab'] ),
			'add_nofollow'             => ! empty( $raw['add_nofollow'] ),
			'delete_data_on_uninstall' => ! empty( $raw['delete_data_on_uninstall'] ),
		);

		$this->update_settings( $sanitized );

		return array(
			'success' => true,
			'message' => __( 'Settings imported successfully.', 'kumarharshit-ai-internal-linking-tool' ),
		);
	}
}