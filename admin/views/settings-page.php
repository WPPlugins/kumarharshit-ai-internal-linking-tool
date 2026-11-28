<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$allowed_post_types = is_array( $settings['allowed_post_types'] ) ? $settings['allowed_post_types'] : array( 'post' );
$allowed_headings   = is_array( $settings['allowed_headings'] ) ? $settings['allowed_headings'] : array();
?>

<div class="wrap aiinlito-admin-wrap">
	<div class="aiinlito-header">
		<h1 class="aiinlito-main-title">
			<span class="aiinlito-icon" aria-hidden="true">⚙️</span>
			<?php echo esc_html__( 'Settings', 'kumarharshit-ai-internal-linking-tool' ); ?>
		</h1>
	</div>

	<div class="aiinlito-container">
		<form id="aiinlito-settings-form" class="aiinlito-settings-form">

			<!-- General Settings -->
			<div class="aiinlito-card">
				<div class="aiinlito-card-header">
					<h2><?php echo esc_html__( 'General Limits & Performance', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
					<p><?php echo esc_html__( 'Control link density, page caps, and server batch size.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
				</div>
				<div class="aiinlito-card-body">
					<div class="aiinlito-form-row aiinlito-form-row-2">
						<div class="aiinlito-form-group">
							<label for="aiinlito_max_keywords"><?php echo esc_html__( 'Maximum Keywords Limit', 'kumarharshit-ai-internal-linking-tool' ); ?></label>
							<input type="number" id="aiinlito_max_keywords" name="max_keywords" value="<?php echo esc_attr( $settings['max_keywords'] ); ?>" min="1" max="5000" required>
							<small><?php echo esc_html__( 'Allowed range: 1 – 5000 keyword pairs.', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>

						<div class="aiinlito-form-group">
							<label for="aiinlito_links_per_100_words"><?php echo esc_html__( 'Links per 100 Words', 'kumarharshit-ai-internal-linking-tool' ); ?></label>
							<input type="number" id="aiinlito_links_per_100_words" name="links_per_100_words" value="<?php echo esc_attr( $settings['links_per_100_words'] ); ?>" min="1" max="10" required>
							<small><?php echo esc_html__( 'Maximum automatic links per 100 words (1 – 10).', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>
					</div>

					<div class="aiinlito-form-row aiinlito-form-row-3">
						<div class="aiinlito-form-group">
							<label for="aiinlito_max_links_per_page"><?php echo esc_html__( 'Max Plugin Links per Post', 'kumarharshit-ai-internal-linking-tool' ); ?></label>
							<input type="number" id="aiinlito_max_links_per_page" name="max_links_per_page" value="<?php echo esc_attr( $settings['max_links_per_page'] ); ?>" min="1" max="100" required>
							<small><?php echo esc_html__( 'Hard cap on auto-links per post (1 – 100).', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>

						<div class="aiinlito-form-group">
							<label for="aiinlito_batch_size"><?php echo esc_html__( 'Processing Batch Size', 'kumarharshit-ai-internal-linking-tool' ); ?></label>
							<input type="number" id="aiinlito_batch_size" name="batch_size" value="<?php echo esc_attr( $settings['batch_size'] ); ?>" min="5" max="200" required>
							<small><?php echo esc_html__( 'Posts processed per batch (5 – 200). Lower for shared hosting.', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>

						<div class="aiinlito-form-group">
							<label for="aiinlito_pagination_limit"><?php echo esc_html__( 'Table Pagination Limit', 'kumarharshit-ai-internal-linking-tool' ); ?></label>
							<input type="number" id="aiinlito_pagination_limit" name="pagination_limit" value="<?php echo esc_attr( $settings['pagination_limit'] ); ?>" min="10" max="100" required>
							<small><?php echo esc_html__( 'Rows per page in Keywords & Trash tables (10 – 100).', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>
					</div>
				</div>
			</div>

			<!-- Content Types -->
			<div class="aiinlito-card">
				<div class="aiinlito-card-header">
					<h2><?php echo esc_html__( 'Content Types', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
					<p><?php echo esc_html__( 'Choose which public post types should be processed for internal linking.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
				</div>
				<div class="aiinlito-card-body">
					<?php if ( empty( $detected_types ) ) : ?>
						<div class="aiinlito-empty-state">
							<p><?php echo esc_html__( 'No public post types detected.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
						</div>
					<?php else : ?>
						<div class="aiinlito-post-types-grid">
							<?php foreach ( $detected_types as $post_type => $type_data ) : ?>
								<div class="aiinlito-post-type-card">
									<div class="aiinlito-checkbox-wrapper">
										<input type="checkbox"
											id="aiinlito_post_type_<?php echo esc_attr( $post_type ); ?>"
											name="allowed_post_types[]"
											value="<?php echo esc_attr( $post_type ); ?>"
											<?php checked( in_array( $post_type, $allowed_post_types, true ) ); ?>>
										<label for="aiinlito_post_type_<?php echo esc_attr( $post_type ); ?>">
											<strong><?php echo esc_html( $type_data['name'] ); ?></strong>
											<span class="aiinlito-post-count">
												<?php
												/* translators: %d: published posts count. */
												echo esc_html( sprintf( __( '%d published', 'kumarharshit-ai-internal-linking-tool' ), $type_data['count'] ) );
												?>
											</span>
										</label>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<!-- Heading Settings -->
			<div class="aiinlito-card">
				<div class="aiinlito-card-header">
					<h2><?php echo esc_html__( 'Heading Settings', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
					<p><?php echo esc_html__( 'By default, headings are skipped for cleaner SEO. Enable below if you want to link inside specific heading levels (H2–H6).', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
				</div>
				<div class="aiinlito-card-body">
					<div class="aiinlito-form-group">
						<div class="aiinlito-checkbox-wrapper">
							<input type="checkbox" id="aiinlito_process_headings" name="process_headings" value="1" <?php checked( ! empty( $settings['process_headings'] ) ); ?>>
							<label for="aiinlito_process_headings">
								<strong><?php echo esc_html__( 'Enable linking inside headings', 'kumarharshit-ai-internal-linking-tool' ); ?></strong>
							</label>
						</div>
					</div>

					<div id="aiinlito-heading-options" style="<?php echo ! empty( $settings['process_headings'] ) ? '' : 'display: none;'; ?>">
						<h4><?php echo esc_html__( 'Allowed Heading Levels:', 'kumarharshit-ai-internal-linking-tool' ); ?></h4>
						<div class="aiinlito-heading-grid">
							<?php foreach ( $heading_options as $heading => $label ) : ?>
								<div class="aiinlito-checkbox-wrapper">
									<input type="checkbox"
										id="aiinlito_heading_<?php echo esc_attr( $heading ); ?>"
										name="allowed_headings[]"
										value="<?php echo esc_attr( $heading ); ?>"
										<?php checked( in_array( $heading, $allowed_headings, true ) ); ?>>
									<label for="aiinlito_heading_<?php echo esc_attr( $heading ); ?>">
										<?php echo esc_html( $label ); ?>
									</label>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			</div>

			<!-- SEO & Security Options -->
			<div class="aiinlito-card">
				<div class="aiinlito-card-header">
					<h2><?php echo esc_html__( 'SEO Link Behavior & Safety', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
					<p><?php echo esc_html__( 'Configure link attributes, matching sensitivity, and uninstall safety.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
				</div>
				<div class="aiinlito-card-body">
					<div class="aiinlito-form-row aiinlito-form-row-2">
						<div class="aiinlito-form-group">
							<div class="aiinlito-checkbox-wrapper">
								<input type="checkbox" id="aiinlito_exclude_external_links" name="exclude_external_links" value="1" <?php checked( ! empty( $settings['exclude_external_links'] ) ); ?>>
								<label for="aiinlito_exclude_external_links">
									<strong><?php echo esc_html__( 'Block External URLs', 'kumarharshit-ai-internal-linking-tool' ); ?></strong>
								</label>
							</div>
							<small><?php echo esc_html__( 'Only allow URLs from your own domain (recommended).', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>

						<div class="aiinlito-form-group">
							<div class="aiinlito-checkbox-wrapper">
								<input type="checkbox" id="aiinlito_case_sensitive" name="case_sensitive" value="1" <?php checked( ! empty( $settings['case_sensitive'] ) ); ?>>
								<label for="aiinlito_case_sensitive">
									<strong><?php echo esc_html__( 'Case-Sensitive Matching', 'kumarharshit-ai-internal-linking-tool' ); ?></strong>
								</label>
							</div>
							<small><?php echo esc_html__( 'When checked, "SEO" will not match "seo".', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>
					</div>

					<div class="aiinlito-form-row aiinlito-form-row-2">
						<div class="aiinlito-form-group">
							<div class="aiinlito-checkbox-wrapper">
								<input type="checkbox" id="aiinlito_open_new_tab" name="open_new_tab" value="1" <?php checked( ! empty( $settings['open_new_tab'] ) ); ?>>
								<label for="aiinlito_open_new_tab">
									<strong><?php echo esc_html__( 'Open Links in New Tab', 'kumarharshit-ai-internal-linking-tool' ); ?></strong>
								</label>
							</div>
							<small><?php echo esc_html__( 'Adds target="_blank" rel="noopener noreferrer" to new links.', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>

						<div class="aiinlito-form-group">
							<div class="aiinlito-checkbox-wrapper">
								<input type="checkbox" id="aiinlito_add_nofollow" name="add_nofollow" value="1" <?php checked( ! empty( $settings['add_nofollow'] ) ); ?>>
								<label for="aiinlito_add_nofollow">
									<strong><?php echo esc_html__( 'Add rel="nofollow" to Links', 'kumarharshit-ai-internal-linking-tool' ); ?></strong>
								</label>
							</div>
							<small><?php echo esc_html__( 'Optional: useful if you allow affiliate/external links.', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>
					</div>

					<div class="aiinlito-form-group" style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #e2e8f0;">
						<div class="aiinlito-checkbox-wrapper">
							<input type="checkbox" id="aiinlito_delete_data_on_uninstall" name="delete_data_on_uninstall" value="1" <?php checked( ! empty( $settings['delete_data_on_uninstall'] ) ); ?>>
							<label for="aiinlito_delete_data_on_uninstall">
								<strong><?php echo esc_html__( 'Delete all plugin data & unwrap links when plugin is deleted', 'kumarharshit-ai-internal-linking-tool' ); ?></strong>
							</label>
						</div>
						<small><?php echo esc_html__( 'Leave OFF to keep your keywords and links safe if you reinstall or update manually.', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
					</div>
				</div>
			</div>

			<!-- Save & Utilities -->
			<div class="aiinlito-card">
				<div class="aiinlito-card-body aiinlito-text-center">
					<button type="submit" class="aiinlito-btn aiinlito-btn-primary aiinlito-btn-lg">
						<span class="aiinlito-btn-text">💾 <?php echo esc_html__( 'Save Settings', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
						<span class="aiinlito-spinner" style="display: none;"></span>
					</button>

					<div class="aiinlito-form-actions aiinlito-form-actions-center">
						<button type="button" id="aiinlito-reset-settings" class="aiinlito-btn aiinlito-btn-light"><?php echo esc_html__( 'Reset to Defaults', 'kumarharshit-ai-internal-linking-tool' ); ?></button>
						<button type="button" id="aiinlito-export-settings" class="aiinlito-btn aiinlito-btn-secondary"><?php echo esc_html__( 'Export Settings (JSON)', 'kumarharshit-ai-internal-linking-tool' ); ?></button>
						<button type="button" id="aiinlito-import-settings-btn" class="aiinlito-btn aiinlito-btn-secondary"><?php echo esc_html__( 'Import Settings (JSON)', 'kumarharshit-ai-internal-linking-tool' ); ?></button>
						<input type="file" id="aiinlito-import-settings-file" accept=".json" style="display: none;">
					</div>
				</div>
			</div>
		</form>
	</div>
</div>