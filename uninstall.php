<?php
/**
 * Uninstall script for AI Internal Linking Manager.
 * Only removes data if the user opted in via "Delete all data on uninstall".
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Clean up plugin data for a single site.
 */
function aiinlito_uninstall_single_site() {
	global $wpdb;

	// Opt-in safety guard: keep user data unless explicitly enabled.
	if ( ! get_option( 'aiinlito_delete_data_on_uninstall', false ) ) {
		wp_clear_scheduled_hook( 'aiinlito_process_keywords_cron' );
		wp_clear_scheduled_hook( 'aiinlito_cleanup_trash_cron' );
		return;
	}

	$signature = get_option( 'aiinlito_plugin_signature', 'kumarharshit' );
	if ( empty( $signature ) || ! is_string( $signature ) ) {
		$signature = 'kumarharshit';
	}

	// Step 1: Remove all plugin-inserted internal links safely using ID pagination (no OFFSET skip bug).
	$like_pattern = '%data-aiinlito-signature="' . $wpdb->esc_like( $signature ) . '"%';
	$last_id      = 0;
	$batch_size   = 100;

	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_content FROM {$wpdb->posts} WHERE ID > %d AND post_content LIKE %s ORDER BY ID ASC LIMIT %d",
				$last_id,
				$like_pattern,
				$batch_size
			)
		);

		if ( empty( $posts ) ) {
			break;
		}

		foreach ( $posts as $post ) {
			$last_id  = (int) $post->ID;
			$original = $post->post_content;

			$pattern = '/<a\b[^>]*\bdata-aiinlito-signature="' . preg_quote( $signature, '/' ) . '"[^>]*>(.*?)<\/a>/is';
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
	} while ( count( $posts ) === $batch_size );

	// Step 2: Drop plugin database tables.
	$tables = array(
		$wpdb->prefix . 'aiinlito_keywords',
		$wpdb->prefix . 'aiinlito_link_tracking',
		$wpdb->prefix . 'aiinlito_processing_queue',
		$wpdb->prefix . 'aiinlito_trash',
	);

	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
	}

	// Step 3: Delete plugin options.
	$options = array(
		'aiinlito_max_keywords',
		'aiinlito_links_per_100_words',
		'aiinlito_max_links_per_page',
		'aiinlito_allowed_post_types',
		'aiinlito_allowed_headings',
		'aiinlito_process_headings',
		'aiinlito_exclude_external_links',
		'aiinlito_case_sensitive',
		'aiinlito_open_new_tab',
		'aiinlito_add_nofollow',
		'aiinlito_plugin_signature',
		'aiinlito_batch_size',
		'aiinlito_pagination_limit',
		'aiinlito_enable_caching',
		'aiinlito_delete_data_on_uninstall',
		'aiinlito_db_version',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	// Step 4: Delete plugin post meta.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.SlowDBQuery.slow_db_query_meta_key
	$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_aiinlito_excluded' ), array( '%s' ) );

	// Step 5: Clear scheduled crons & plugin cache group.
	wp_clear_scheduled_hook( 'aiinlito_process_keywords_cron' );
	wp_clear_scheduled_hook( 'aiinlito_cleanup_trash_cron' );

	if ( function_exists( 'wp_cache_flush_group' ) ) {
		wp_cache_flush_group( 'aiinlito' );
	}
}

if ( is_multisite() ) {
	$aiinlito_sites = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $aiinlito_sites as $aiinlito_blog_id ) {
		switch_to_blog( $aiinlito_blog_id );
		aiinlito_uninstall_single_site();
		restore_current_blog();
	}
} else {
	aiinlito_uninstall_single_site();
}