<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Linking Engine Class
 * HTML-safe, Unicode-aware internal linking processor.
 */
class AIINLITO_Linking_Engine {

	private $db_manager;
	private $settings_manager;
	private $signature = 'kumarharshit';

	public function __construct( $db_manager = null, $settings_manager = null ) {
		$this->db_manager       = $db_manager ?: new AIINLITO_Database_Manager();
		$this->settings_manager = $settings_manager ?: new AIINLITO_Settings_Manager();
		$this->signature        = (string) $this->settings_manager->get_setting( 'plugin_signature', 'kumarharshit' );

		add_action( 'save_post', array( $this, 'on_post_save' ), 20, 2 );
		add_action( 'add_meta_boxes', array( $this, 'register_exclude_meta_box' ) );
	}

	/**
	 * Register per-post "Exclude from AI Internal Linking" meta box.
	 */
	public function register_exclude_meta_box() {
		$post_types = $this->settings_manager->get_setting( 'allowed_post_types', array( 'post' ) );
		if ( ! is_array( $post_types ) || empty( $post_types ) ) {
			return;
		}

		foreach ( $post_types as $pt ) {
			add_meta_box(
				'aiinlito_exclude_box',
				__( 'AI Internal Linking', 'kumarharshit-ai-internal-linking-tool' ),
				array( $this, 'render_exclude_meta_box' ),
				$pt,
				'side',
				'low'
			);
		}
	}

	public function render_exclude_meta_box( $post ) {
		wp_nonce_field( 'aiinlito_exclude_meta_action', 'aiinlito_exclude_meta_nonce' );
		$excluded = (bool) get_post_meta( $post->ID, '_aiinlito_excluded', true );
		?>
		<label for="aiinlito_excluded_checkbox">
			<input type="checkbox" id="aiinlito_excluded_checkbox" name="aiinlito_excluded" value="1" <?php checked( $excluded ); ?> />
			<?php echo esc_html__( 'Exclude this post from automatic internal linking', 'kumarharshit-ai-internal-linking-tool' ); ?>
		</label>
		<?php
	}

	/**
	 * Process a batch of queued posts (used by cron and AJAX).
	 */
	public function process_keywords_batch() {
		$batch_size  = (int) $this->settings_manager->get_setting( 'batch_size', 20 );
		$queue_items = $this->db_manager->get_processing_batch( $batch_size );

		if ( empty( $queue_items ) ) {
			$this->db_manager->purge_old_queue_rows();
			return;
		}

		// Load active keywords ONCE per batch, ordered longest-first to avoid partial phrase collisions.
		$all_keywords = $this->get_all_active_keywords();

		foreach ( $queue_items as $item ) {
			try {
				$this->process_single_item( $item, $all_keywords );
				$this->db_manager->update_queue_status( $item->id, 'completed' );
			} catch ( \Throwable $e ) {
				$this->db_manager->update_queue_status( $item->id, 'failed', $e->getMessage() );
			}
		}

		// If more items remain, schedule next background run in 60 seconds.
		$progress = $this->db_manager->get_processing_progress();
		if ( $progress['pending'] > 0 && ! wp_next_scheduled( 'aiinlito_process_keywords_cron' ) ) {
			wp_schedule_single_event( time() + 60, 'aiinlito_process_keywords_cron' );
		}
	}

	/**
	 * Process a single post safely without altering post_modified or triggering kses/revisions.
	 */
	private function process_single_item( $item, $all_keywords ) {
		global $wpdb;

		$post = get_post( $item->post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return;
		}

		// Respect per-post exclusion.
		if ( get_post_meta( $post->ID, '_aiinlito_excluded', true ) ) {
			return;
		}

		$allowed_post_types = $this->settings_manager->get_setting( 'allowed_post_types', array( 'post' ) );
		if ( ! is_array( $allowed_post_types ) || ! in_array( $post->post_type, $allowed_post_types, true ) ) {
			return;
		}

		$keywords = $item->keyword_id ? array_filter( array( $this->get_keyword_by_id( $item->keyword_id ) ) ) : $all_keywords;
		if ( empty( $keywords ) ) {
			return;
		}

		$new_content      = $post->post_content;
		$content_modified = false;
		$inserted_links   = array();

		// Unicode-accurate word count (supports Hindi, Arabic, CJK, Latin).
		$plain_text          = wp_strip_all_tags( strip_shortcodes( $new_content ) );
		$word_count          = preg_match_all( '/\p{L}+/u', $plain_text );
		$links_per_100       = max( 1, (int) $this->settings_manager->get_setting( 'links_per_100_words', 1 ) );
		$max_links_per_page  = max( 1, (int) $this->settings_manager->get_setting( 'max_links_per_page', 10 ) );
		$density_cap         = max( 1, (int) floor( ( $word_count / 100 ) * $links_per_100 ) );
		$max_links_for_post  = min( $density_cap, $max_links_per_page );
		$current_link_count  = $this->count_existing_plugin_links( $new_content );
		$current_post_url    = $this->normalize_url( get_permalink( $post->ID ) );

		if ( $current_link_count >= $max_links_for_post ) {
			return;
		}

		$process_headings = (bool) $this->settings_manager->get_setting( 'process_headings', false );
		$allowed_headings = (array) $this->settings_manager->get_setting( 'allowed_headings', array() );
		$case_sensitive   = (bool) $this->settings_manager->get_setting( 'case_sensitive', false );

		foreach ( $keywords as $kw ) {
			if ( $current_link_count >= $max_links_for_post ) {
				break;
			}

			// Prevent self-linking.
			if ( $this->normalize_url( $kw->target_url ) === $current_post_url ) {
				continue;
			}

			// Skip if this keyword or target URL is already linked in this post.
			if ( $this->has_existing_link_for_keyword( $new_content, $kw->id, $kw->target_url ) ) {
				continue;
			}

			$replaced = $this->replace_first_safe_occurrence(
				$new_content,
				$kw,
				$process_headings,
				$allowed_headings,
				$case_sensitive
			);

			if ( $replaced['modified'] ) {
				$new_content      = $replaced['content'];
				$content_modified = true;
				$current_link_count++;
				$inserted_links[] = (int) $kw->id;
			}
		}

		if ( $content_modified && $new_content !== $post->post_content ) {
			// Direct DB update preserves post_modified, avoids wp_slash/kses corruption, and prevents save_post loops.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				$wpdb->posts,
				array( 'post_content' => $new_content ),
				array( 'ID' => $post->ID ),
				array( '%s' ),
				array( '%d' )
			);

			if ( false !== $updated ) {
				clean_post_cache( $post->ID );
				foreach ( $inserted_links as $kw_id ) {
					$this->track_link( $kw_id, $post->ID, $post->post_type );
					$this->increment_keyword_usage( $kw_id );
				}
			}
		}
	}

	/**
	 * HTML-safe tokenizer: replaces only the first valid occurrence in plain text nodes.
	 * Never touches HTML attributes, <a>, <code>, <pre>, <script>, <style>, shortcodes, or disallowed headings.
	 */
	private function replace_first_safe_occurrence( $html, $kw, $process_headings, $allowed_headings, $case_sensitive ) {
		// Split into HTML comments, tags, shortcodes, and text nodes.
		$tokens = preg_split( '/(<!--[\s\S]*?-->|<[^>]+>|\[[^\]]+\])/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( ! is_array( $tokens ) ) {
			return array( 'modified' => false, 'content' => $html );
		}

		$skip_tags = array( 'a', 'code', 'pre', 'script', 'style', 'textarea', 'button', 'figcaption', 'svg', 'noscript' );
		$all_hdgs  = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );

		foreach ( $all_hdgs as $h ) {
			if ( ! $process_headings || ! in_array( $h, $allowed_headings, true ) ) {
				$skip_tags[] = $h;
			}
		}

		$flags   = $case_sensitive ? 'u' : 'iu';
		$quoted  = preg_quote( $kw->keyword, '/' );
		$pattern = '/(?<![\p{L}\p{N}_])(' . $quoted . ')(?![\p{L}\p{N}_])/' . $flags;

		$depth    = array();
		$modified = false;

		foreach ( $tokens as $i => $token ) {
			if ( $modified || '' === $token ) {
				continue;
			}

			// HTML comment or shortcode -> skip.
			if ( 0 === strpos( $token, '<!--' ) || 0 === strpos( $token, '[' ) ) {
				continue;
			}

			// HTML tag -> update open-tag depth.
			if ( 0 === strpos( $token, '<' ) ) {
				if ( preg_match( '/^<\s*(\/?)\s*([a-z0-9]+)/i', $token, $m ) ) {
					$is_close = ( '/' === $m[1] );
					$tag      = strtolower( $m[2] );
					if ( in_array( $tag, $skip_tags, true ) ) {
						if ( $is_close ) {
							$depth[ $tag ] = max( 0, ( $depth[ $tag ] ?? 0 ) - 1 );
						} elseif ( '/>' !== substr( trim( $token ), -2 ) ) {
							$depth[ $tag ] = ( $depth[ $tag ] ?? 0 ) + 1;
						}
					}
				}
				continue;
			}

			// Check if currently inside any skipped tag.
			$inside_skip = false;
			foreach ( $depth as $count ) {
				if ( $count > 0 ) {
					$inside_skip = true;
					break;
				}
			}

			if ( $inside_skip ) {
				continue;
			}

			// Plain text node -> attempt single replacement preserving original text case.
			$replaced = preg_replace_callback(
				$pattern,
				function ( $m ) use ( $kw, &$modified ) {
					$modified = true;
					return $this->create_link_html( $m[1], $kw->target_url, $kw->id );
				},
				$token,
				1
			);

			if ( null !== $replaced && $modified ) {
				$tokens[ $i ] = $replaced;
				break;
			}
		}

		return array(
			'modified' => $modified,
			'content'  => $modified ? implode( '', $tokens ) : $html,
		);
	}

	private function normalize_url( $url ) {
		return untrailingslashit( strtolower( trim( (string) $url ) ) );
	}

	private function has_existing_link_for_keyword( $content, $keyword_id, $target_url ) {
		if ( false !== strpos( $content, 'data-aiinlito-keyword-id="' . (int) $keyword_id . '"' ) ) {
			return true;
		}
		if ( false !== stripos( $content, 'href="' . esc_url( $target_url ) . '"' ) ) {
			return true;
		}
		return false;
	}

	private function count_existing_plugin_links( $content ) {
		$pattern = '/data-aiinlito-signature="' . preg_quote( $this->signature, '/' ) . '"/';
		return (int) preg_match_all( $pattern, $content );
	}

	private function create_link_html( $text, $url, $keyword_id ) {
		$attrs = array(
			'href="' . esc_url( $url ) . '"',
			'data-aiinlito-signature="' . esc_attr( $this->signature ) . '"',
			'data-aiinlito-keyword-id="' . absint( $keyword_id ) . '"',
		);

		$rel_parts = array();
		if ( $this->settings_manager->get_setting( 'open_new_tab', false ) ) {
			$attrs[]     = 'target="_blank"';
			$rel_parts[] = 'noopener';
			$rel_parts[] = 'noreferrer';
		}

		if ( $this->settings_manager->get_setting( 'add_nofollow', false ) ) {
			$rel_parts[] = 'nofollow';
		}

		if ( ! empty( $rel_parts ) ) {
			$attrs[] = 'rel="' . esc_attr( implode( ' ', array_unique( $rel_parts ) ) ) . '"';
		}

		return '<a ' . implode( ' ', $attrs ) . '>' . esc_html( $text ) . '</a>';
	}

	private function track_link( $keyword_id, $post_id, $post_type ) {
		global $wpdb;
		$table = $wpdb->prefix . 'aiinlito_link_tracking';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->replace(
			$table,
			array(
				'keyword_id'    => absint( $keyword_id ),
				'post_id'       => absint( $post_id ),
				'post_type'     => sanitize_key( $post_type ),
				'link_position' => 0,
				'signature'     => $this->signature,
			),
			array( '%d', '%d', '%s', '%d', '%s' )
		);
	}

	private function increment_keyword_usage( $keyword_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}aiinlito_keywords SET usage_count = usage_count + 1 WHERE id = %d",
				absint( $keyword_id )
			)
		);
	}

	private function get_keyword_by_id( $keyword_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}aiinlito_keywords WHERE id = %d AND status = 'active'",
				absint( $keyword_id )
			)
		);
	}

	private function get_all_active_keywords() {
		global $wpdb;
		// Longest keywords first so multi-word phrases win over shorter sub-words.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}aiinlito_keywords WHERE status = 'active' ORDER BY CHAR_LENGTH(keyword) DESC, id ASC"
		);
	}

	/**
	 * Save exclude meta box and queue published posts.
	 */
	public function on_post_save( $post_id, $post ) {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		// Save per-post exclude checkbox if submitted.
		if ( isset( $_POST['aiinlito_exclude_meta_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiinlito_exclude_meta_nonce'] ) ), 'aiinlito_exclude_meta_action' ) ) {
			if ( current_user_can( 'edit_post', $post_id ) ) {
				if ( ! empty( $_POST['aiinlito_excluded'] ) ) {
					update_post_meta( $post_id, '_aiinlito_excluded', 1 );
					return;
				} else {
					delete_post_meta( $post_id, '_aiinlito_excluded' );
				}
			}
		}

		if ( 'publish' !== $post->post_status ) {
			return;
		}

		if ( get_post_meta( $post_id, '_aiinlito_excluded', true ) ) {
			return;
		}

		$allowed_post_types = $this->settings_manager->get_setting( 'allowed_post_types', array( 'post' ) );
		if ( ! is_array( $allowed_post_types ) || ! in_array( $post->post_type, $allowed_post_types, true ) ) {
			return;
		}

		$this->db_manager->add_to_processing_queue( $post_id, null, 1 );
	}

	/**
	 * AJAX handler: optionally queue all posts, then process a batch.
	 */
	public function ajax_process_keywords() {
		if ( ! check_ajax_referer( 'aiinlito_process_keywords', 'nonce', false ) ) {
			wp_send_json_error( __( 'Security check failed.', 'kumarharshit-ai-internal-linking-tool' ), 403 );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Insufficient permissions.', 'kumarharshit-ai-internal-linking-tool' ), 403 );
		}

		$scan_all = ! empty( $_POST['scan_all'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['scan_all'] ) );
		if ( $scan_all ) {
			$this->db_manager->queue_all_posts( 0 );
		}

		$this->process_keywords_batch();
		$progress = $this->db_manager->get_processing_progress();

		wp_send_json_success(
			array(
				'progress' => $progress,
				'message'  => __( 'Batch processed successfully.', 'kumarharshit-ai-internal-linking-tool' ),
			)
		);
	}

	/**
	 * AJAX handler: return current processing progress.
	 */
	public function ajax_get_progress() {
		if ( ! check_ajax_referer( 'aiinlito_get_progress', 'nonce', false ) ) {
			wp_send_json_error( __( 'Security check failed.', 'kumarharshit-ai-internal-linking-tool' ), 403 );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Insufficient permissions.', 'kumarharshit-ai-internal-linking-tool' ), 403 );
		}

		wp_send_json_success( $this->db_manager->get_processing_progress() );
	}
}