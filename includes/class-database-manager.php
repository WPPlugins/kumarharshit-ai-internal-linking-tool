<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Database Manager Class
 * Handles all database operations for AI Internal Linking Manager.
 */
class AIINLITO_Database_Manager {

	/**
	 * Create or upgrade database tables (MySQL 5.6 / utf8mb4 safe).
	 */
	public function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$keywords_sql = "CREATE TABLE {$wpdb->prefix}aiinlito_keywords (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			keyword varchar(255) NOT NULL,
			target_url text NOT NULL,
			created_date datetime DEFAULT CURRENT_TIMESTAMP,
			updated_date datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			status varchar(20) DEFAULT 'active',
			usage_count int(11) DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY keyword (keyword(191)),
			KEY status (status)
		) {$charset_collate};";

		$tracking_sql = "CREATE TABLE {$wpdb->prefix}aiinlito_link_tracking (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			keyword_id bigint(20) unsigned NOT NULL,
			post_id bigint(20) unsigned NOT NULL,
			post_type varchar(50) NOT NULL,
			link_position int(11) DEFAULT 0,
			created_date datetime DEFAULT CURRENT_TIMESTAMP,
			signature varchar(50) DEFAULT 'kumarharshit',
			PRIMARY KEY  (id),
			UNIQUE KEY keyword_post (keyword_id, post_id),
			KEY keyword_id (keyword_id),
			KEY post_id (post_id),
			KEY post_type (post_type)
		) {$charset_collate};";

		$queue_sql = "CREATE TABLE {$wpdb->prefix}aiinlito_processing_queue (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			post_id bigint(20) unsigned NOT NULL,
			keyword_id bigint(20) unsigned DEFAULT NULL,
			status varchar(20) DEFAULT 'pending',
			priority int(11) DEFAULT 0,
			created_date datetime DEFAULT CURRENT_TIMESTAMP,
			processed_date datetime NULL,
			error_message text NULL,
			PRIMARY KEY  (id),
			KEY post_id (post_id),
			KEY status_priority_created (status, priority, created_date)
		) {$charset_collate};";

		$trash_sql = "CREATE TABLE {$wpdb->prefix}aiinlito_trash (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			original_keyword_id bigint(20) unsigned NOT NULL,
			keyword varchar(255) NOT NULL,
			target_url text NOT NULL,
			deleted_date datetime DEFAULT CURRENT_TIMESTAMP,
			usage_count int(11) DEFAULT 0,
			expires_date datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY expires_date (expires_date)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta( $keywords_sql );
		dbDelta( $tracking_sql );
		dbDelta( $queue_sql );
		dbDelta( $trash_sql );

		update_option( 'aiinlito_db_version', AIINLITO_DB_VERSION );
	}

	/**
	 * Add new keyword pair.
	 */
	public function add_keyword( $keyword, $target_url, $queue_posts = true ) {
		global $wpdb;

		$keyword    = trim( sanitize_text_field( (string) $keyword ) );
		$target_url = esc_url_raw( trim( (string) $target_url ), array( 'http', 'https' ) );

		if ( '' === $keyword ) {
			return array( 'success' => false, 'message' => __( 'Keyword cannot be empty.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		if ( strlen( $keyword ) > 191 ) {
			return array( 'success' => false, 'message' => __( 'Keyword must be 191 characters or fewer.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		if ( '' === $target_url || ! wp_http_validate_url( $target_url ) ) {
			return array( 'success' => false, 'message' => __( 'Please enter a valid http/https URL.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$block_external = (bool) get_option( 'aiinlito_exclude_external_links', true );
		if ( $block_external && $this->is_external_url( $target_url ) ) {
			return array( 'success' => false, 'message' => __( 'External URLs are not allowed (you can change this in Settings).', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		if ( $this->keyword_exists( $keyword ) ) {
			return array( 'success' => false, 'message' => __( 'Keyword already exists.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$current_count = $this->get_keywords_count();
		$max_keywords  = (int) get_option( 'aiinlito_max_keywords', 500 );

		if ( $current_count >= $max_keywords ) {
			return array( 'success' => false, 'message' => __( 'Maximum keyword limit reached.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert(
			$wpdb->prefix . 'aiinlito_keywords',
			array(
				'keyword'    => $keyword,
				'target_url' => $target_url,
				'status'     => 'active',
			),
			array( '%s', '%s', '%s' )
		);

		if ( false === $result ) {
			return array( 'success' => false, 'message' => __( 'Database error occurred while saving keyword.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$keyword_id = (int) $wpdb->insert_id;

		if ( $queue_posts ) {
			$this->queue_all_posts( 0 );
		}

		return array(
			'success' => true,
			'message' => __( 'Keyword added successfully.', 'kumarharshit-ai-internal-linking-tool' ),
			'id'      => $keyword_id,
		);
	}

	/**
	 * Update an existing keyword and/or target URL.
	 */
	public function update_keyword( $keyword_id, $keyword, $target_url ) {
		global $wpdb;

		$keyword_id = absint( $keyword_id );
		$keyword    = trim( sanitize_text_field( (string) $keyword ) );
		$target_url = esc_url_raw( trim( (string) $target_url ), array( 'http', 'https' ) );

		if ( ! $keyword_id || '' === $keyword || '' === $target_url || ! wp_http_validate_url( $target_url ) ) {
			return array( 'success' => false, 'message' => __( 'Valid keyword and http/https URL are required.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		if ( strlen( $keyword ) > 191 ) {
			return array( 'success' => false, 'message' => __( 'Keyword must be 191 characters or fewer.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$block_external = (bool) get_option( 'aiinlito_exclude_external_links', true );
		if ( $block_external && $this->is_external_url( $target_url ) ) {
			return array( 'success' => false, 'message' => __( 'External URLs are not allowed.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$dup = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}aiinlito_keywords WHERE keyword = %s AND id != %d AND status = 'active'",
				$keyword,
				$keyword_id
			)
		);

		if ( (int) $dup > 0 ) {
			return array( 'success' => false, 'message' => __( 'Another active keyword with this text already exists.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$this->remove_keyword_links( $keyword_id );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$wpdb->prefix . 'aiinlito_keywords',
			array(
				'keyword'     => $keyword,
				'target_url'  => $target_url,
				'usage_count' => 0,
			),
			array( 'id' => $keyword_id ),
			array( '%s', '%s', '%d' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			return array( 'success' => false, 'message' => __( 'Failed to update keyword.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$this->queue_all_posts( 0 );

		return array( 'success' => true, 'message' => __( 'Keyword updated and queued for re-linking.', 'kumarharshit-ai-internal-linking-tool' ) );
	}

	/**
	 * Check if active keyword exists.
	 */
	public function keyword_exists( $keyword ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}aiinlito_keywords WHERE keyword = %s AND status = 'active'",
				$keyword
			)
		);
		return (int) $count > 0;
	}

	/**
	 * Get active keywords count (supports optional search filter).
	 */
	public function get_keywords_count( $search = '' ) {
		global $wpdb;

		if ( '' !== trim( (string) $search ) ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}aiinlito_keywords WHERE status = 'active' AND (keyword LIKE %s OR target_url LIKE %s)",
					$like,
					$like
				)
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}aiinlito_keywords WHERE status = 'active'" );
	}

	/**
	 * Get paginated active keywords.
	 */
	public function get_keywords( $limit = 20, $offset = 0, $search = '' ) {
		global $wpdb;

		$limit  = max( 1, absint( $limit ) );
		$offset = max( 0, absint( $offset ) );

		if ( '' !== trim( (string) $search ) ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}aiinlito_keywords WHERE status = 'active' AND (keyword LIKE %s OR target_url LIKE %s) ORDER BY created_date DESC LIMIT %d OFFSET %d",
					$like,
					$like,
					$limit,
					$offset
				)
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}aiinlito_keywords WHERE status = 'active' ORDER BY created_date DESC LIMIT %d OFFSET %d",
				$limit,
				$offset
			)
		);
	}

	/**
	 * Get all active keywords for CSV export.
	 */
	public function get_all_active_keywords_for_export() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results( "SELECT keyword, target_url, usage_count, created_date FROM {$wpdb->prefix}aiinlito_keywords WHERE status = 'active' ORDER BY created_date DESC" );
	}

	/**
	 * Move keyword to trash and cleanly remove only its links.
	 */
	public function delete_keyword( $keyword_id ) {
		global $wpdb;

		$keyword_id = absint( $keyword_id );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$keyword_data = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}aiinlito_keywords WHERE id = %d", $keyword_id )
		);

		if ( ! $keyword_data ) {
			return array( 'success' => false, 'message' => __( 'Keyword not found.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$expire_date = gmdate( 'Y-m-d H:i:s', time() + ( 30 * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$trash_result = $wpdb->insert(
			$wpdb->prefix . 'aiinlito_trash',
			array(
				'original_keyword_id' => $keyword_data->id,
				'keyword'             => $keyword_data->keyword,
				'target_url'          => $keyword_data->target_url,
				'usage_count'         => $keyword_data->usage_count,
				'expires_date'        => $expire_date,
			),
			array( '%d', '%s', '%s', '%d', '%s' )
		);

		if ( false === $trash_result ) {
			return array( 'success' => false, 'message' => __( 'Failed to move keyword to trash.', 'kumarharshit-ai-internal-linking-tool' ) );
		}

		$this->remove_keyword_links( $keyword_id );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $wpdb->prefix . 'aiinlito_keywords', array( 'id' => $keyword_id ), array( '%d' ) );

		return array( 'success' => true, 'message' => __( 'Keyword moved to trash and its links were removed.', 'kumarharshit-ai-internal-linking-tool' ) );
	}

	/**
	 * Safely unwrap ONLY links belonging to the specified keyword_id.
	 */
	public function remove_keyword_links( $keyword_id ) {
		global $wpdb;

		$keyword_id = absint( $keyword_id );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$tracking_records = $wpdb->get_results(
			$wpdb->prepare( "SELECT DISTINCT post_id, signature FROM {$wpdb->prefix}aiinlito_link_tracking WHERE keyword_id = %d", $keyword_id )
		);

		if ( ! empty( $tracking_records ) ) {
			foreach ( $tracking_records as $record ) {
				$post = get_post( $record->post_id );
				if ( ! $post ) {
					continue;
				}

				$original = $post->post_content;
				$sig      = preg_quote( (string) $record->signature, '/' );

				$pattern = '/<a\b(?=[^>]*\bdata-aiinlito-signature="' . $sig . '")(?=[^>]*\bdata-aiinlito-keyword-id="' . $keyword_id . '")[^>]*>(.*?)<\/a>/is';
				$cleaned = preg_replace( $pattern, '$1', $original );

				if ( null === $cleaned ) {
					continue;
				}

				if ( $cleaned !== $original ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->update(
						$wpdb->posts,
						array( 'post_content' => $cleaned ),
						array( 'ID' => $post->ID ),
						array( '%s' ),
						array( '%d' )
					);
					clean_post_cache( $post->ID );
				}
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $wpdb->prefix . 'aiinlito_link_tracking', array( 'keyword_id' => $keyword_id ), array( '%d' ) );
	}

	/**
	 * Check if URL belongs to an external domain (compares against home_url, ignoring www.).
	 */
	public function is_external_url( $url ) {
		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$url_host  = wp_parse_url( $url, PHP_URL_HOST );

		if ( empty( $url_host ) ) {
			return false;
		}

		$site_host = preg_replace( '/^www\./i', '', strtolower( (string) $site_host ) );
		$url_host  = preg_replace( '/^www\./i', '', strtolower( (string) $url_host ) );

		return $url_host !== $site_host;
	}

	/**
	 * Queue a single post (deduplicated).
	 */
	public function add_to_processing_queue( $post_id, $keyword_id = null, $priority = 0 ) {
		global $wpdb;

		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}aiinlito_processing_queue WHERE post_id = %d AND status IN ('pending', 'processing') LIMIT 1",
				$post_id
			)
		);

		if ( $exists ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix . 'aiinlito_processing_queue',
			array(
				'post_id'    => $post_id,
				'keyword_id' => null !== $keyword_id ? absint( $keyword_id ) : null,
				'status'     => 'pending',
				'priority'   => (int) $priority,
			),
			array( '%d', '%d', '%s', '%d' )
		);
	}

	/**
	 * Queue all published allowed posts efficiently using IDs-only + transaction.
	 */
	public function queue_all_posts( $priority = 0 ) {
		global $wpdb;

		$post_types = get_option( 'aiinlito_allowed_post_types', array( 'post' ) );
		if ( ! is_array( $post_types ) || empty( $post_types ) ) {
			$post_types = array( 'post' );
		}

		$post_ids = get_posts(
			array(
				'post_type'              => $post_types,
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		if ( empty( $post_ids ) ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing_ids = $wpdb->get_col( "SELECT DISTINCT post_id FROM {$wpdb->prefix}aiinlito_processing_queue WHERE status IN ('pending', 'processing')" );
		$existing_map = array_flip( array_map( 'intval', (array) $existing_ids ) );

		$to_insert = array();
		foreach ( $post_ids as $pid ) {
			$pid = (int) $pid;
			if ( ! isset( $existing_map[ $pid ] ) ) {
				$to_insert[] = $pid;
			}
		}

		if ( empty( $to_insert ) ) {
			return 0;
		}

		$priority = (int) $priority;
		$table    = $wpdb->prefix . 'aiinlito_processing_queue';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'START TRANSACTION' );

		foreach ( $to_insert as $pid ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$table,
				array(
					'post_id'    => $pid,
					'keyword_id' => null,
					'status'     => 'pending',
					'priority'   => $priority,
				),
				array( '%d', '%d', '%s', '%d' )
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'COMMIT' );

		return count( $to_insert );
	}

	/**
	 * Claim and return the next processing batch.
	 */
	public function get_processing_batch( $batch_size = 20 ) {
		global $wpdb;

		$batch_size = max( 1, min( 200, absint( $batch_size ) ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			"UPDATE {$wpdb->prefix}aiinlito_processing_queue SET status = 'pending' WHERE status = 'processing' AND processed_date IS NOT NULL AND processed_date < DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}aiinlito_processing_queue WHERE status = 'pending' ORDER BY priority DESC, created_date ASC LIMIT %d",
				$batch_size
			)
		);

		if ( ! empty( $items ) ) {
			$now   = current_time( 'mysql' );
			$table = $wpdb->prefix . 'aiinlito_processing_queue';

			foreach ( $items as $item ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$table,
					array(
						'status'         => 'processing',
						'processed_date' => $now,
					),
					array( 'id' => absint( $item->id ) ),
					array( '%s', '%s' ),
					array( '%d' )
				);
			}
		}

		return $items;
	}

	/**
	 * Update queue item status.
	 */
	public function update_queue_status( $id, $status, $error_message = null ) {
		global $wpdb;

		$data    = array(
			'status'         => sanitize_key( $status ),
			'processed_date' => current_time( 'mysql' ),
		);
		$formats = array( '%s', '%s' );

		if ( null !== $error_message ) {
			$data['error_message'] = sanitize_text_field( (string) $error_message );
			$formats[]             = '%s';
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update( $wpdb->prefix . 'aiinlito_processing_queue', $data, array( 'id' => absint( $id ) ), $formats, array( '%d' ) );
	}

	/**
	 * Purge old completed queue rows.
	 */
	public function purge_old_queue_rows() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			"DELETE FROM {$wpdb->prefix}aiinlito_processing_queue WHERE status = 'completed' AND processed_date < DATE_SUB(NOW(), INTERVAL 7 DAY)"
		);
	}

	/**
	 * Clean up expired trash items using UTC timestamp.
	 */
	public function cleanup_trash() {
		global $wpdb;

		$now_utc = gmdate( 'Y-m-d H:i:s' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->query(
			$wpdb->prepare( "DELETE FROM {$wpdb->prefix}aiinlito_trash WHERE expires_date < %s", $now_utc )
		);
	}

	/**
	 * Get accurate processing progress and total links created.
	 */
	public function get_processing_progress() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( "SELECT status, COUNT(*) AS cnt FROM {$wpdb->prefix}aiinlito_processing_queue GROUP BY status" );

		$counts = array(
			'pending'    => 0,
			'processing' => 0,
			'completed'  => 0,
			'failed'     => 0,
		);

		foreach ( (array) $rows as $row ) {
			if ( isset( $counts[ $row->status ] ) ) {
				$counts[ $row->status ] = (int) $row->cnt;
			}
		}

		$active_pending = $counts['pending'] + $counts['processing'];
		$done           = $counts['completed'] + $counts['failed'];
		$total          = $active_pending + $done;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_links = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}aiinlito_link_tracking" );

		return array(
			'total'       => $total,
			'completed'   => $counts['completed'],
			'failed'      => $counts['failed'],
			'pending'     => $active_pending,
			'percentage'  => $total > 0 ? round( ( $done / $total ) * 100, 1 ) : 100,
			'total_links' => $total_links,
		);
	}
}