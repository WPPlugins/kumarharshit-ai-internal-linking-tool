<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="wrap aiinlito-admin-wrap">
	<div class="aiinlito-header">
		<h1 class="aiinlito-main-title">
			<span class="aiinlito-icon" aria-hidden="true">🔗</span>
			<?php echo esc_html__( 'AI Internal Linking Manager', 'kumarharshit-ai-internal-linking-tool' ); ?>
		</h1>
	</div>

	<div class="aiinlito-container">
		<!-- Progress Bar -->
		<div id="aiinlito-progress-container" class="aiinlito-progress-container" style="<?php echo $progress['pending'] > 0 ? '' : 'display: none;'; ?>">
			<div class="aiinlito-progress-header">
				<h3><?php echo esc_html__( 'Processing Keywords...', 'kumarharshit-ai-internal-linking-tool' ); ?></h3>
				<div class="aiinlito-progress-stats">
					<span id="aiinlito-progress-text"><?php echo esc_html( $progress['percentage'] ); ?>%</span>
					<span id="aiinlito-progress-eta"><?php echo esc_html__( 'Running in batches...', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
				</div>
			</div>
			<div class="aiinlito-progress-bar">
				<div id="aiinlito-progress-fill" class="aiinlito-progress-fill" style="width: <?php echo esc_attr( $progress['percentage'] ); ?>%;"></div>
			</div>
		</div>

		<!-- Quick Stats -->
		<div class="aiinlito-stats-grid">
			<div class="aiinlito-stat-card aiinlito-stat-primary">
				<div class="aiinlito-stat-number" id="aiinlito-total-keywords"><?php echo esc_html( $total_keywords ); ?></div>
				<div class="aiinlito-stat-label"><?php echo esc_html__( 'Active Keywords', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
			</div>
			<div class="aiinlito-stat-card aiinlito-stat-success">
				<div class="aiinlito-stat-number" id="aiinlito-remaining-slots"><?php echo esc_html( $remaining ); ?></div>
				<div class="aiinlito-stat-label"><?php echo esc_html__( 'Remaining Slots', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
			</div>
			<div class="aiinlito-stat-card aiinlito-stat-info">
				<div class="aiinlito-stat-number"><?php echo esc_html( $progress['total_links'] ); ?></div>
				<div class="aiinlito-stat-label"><?php echo esc_html__( 'Total Links Placed', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
			</div>
			<div class="aiinlito-stat-card aiinlito-stat-warning">
				<div class="aiinlito-stat-number" id="aiinlito-processing-count"><?php echo esc_html( $progress['pending'] ); ?></div>
				<div class="aiinlito-stat-label"><?php echo esc_html__( 'Posts in Queue', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
			</div>
		</div>

		<!-- Add New Keyword Form -->
		<div class="aiinlito-card">
			<div class="aiinlito-card-header">
				<h2><?php echo esc_html__( 'Add New Keyword Pair', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
				<p><?php echo esc_html__( 'Add keywords that should be automatically linked across your content.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
			</div>
			<div class="aiinlito-card-body">
				<form id="aiinlito-add-keyword-form" class="aiinlito-form">
					<div class="aiinlito-form-row">
						<div class="aiinlito-form-group">
							<label for="aiinlito_keyword"><?php echo esc_html__( 'Keyword', 'kumarharshit-ai-internal-linking-tool' ); ?></label>
							<input type="text" id="aiinlito_keyword" name="keyword" maxlength="191" placeholder="<?php echo esc_attr__( 'e.g. WordPress SEO', 'kumarharshit-ai-internal-linking-tool' ); ?>" required>
							<small><?php echo esc_html__( 'Original text case in your post is always preserved.', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>
						<div class="aiinlito-form-group">
							<label for="aiinlito_target_url"><?php echo esc_html__( 'Target URL', 'kumarharshit-ai-internal-linking-tool' ); ?></label>
							<input type="url" id="aiinlito_target_url" name="target_url" placeholder="<?php echo esc_attr( trailingslashit( home_url() ) . 'your-page/' ); ?>" required>
							<small><?php echo esc_html__( 'Must start with http:// or https://', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
						</div>
						<div class="aiinlito-form-group">
							<button type="submit" class="aiinlito-btn aiinlito-btn-primary">
								<span class="aiinlito-btn-text"><?php echo esc_html__( 'Add Keyword', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
								<span class="aiinlito-spinner" style="display: none;"></span>
							</button>
						</div>
					</div>
				</form>
			</div>
		</div>

		<!-- Keywords List -->
		<div class="aiinlito-card">
			<div class="aiinlito-card-header">
				<h2><?php echo esc_html__( 'Keywords Management', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
				<div class="aiinlito-header-actions">
					<form method="get" class="aiinlito-search-form">
						<input type="hidden" name="page" value="aiinlito-keywords">
						<input type="text" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php echo esc_attr__( 'Search keywords or URLs...', 'kumarharshit-ai-internal-linking-tool' ); ?>" aria-label="<?php echo esc_attr__( 'Search keywords', 'kumarharshit-ai-internal-linking-tool' ); ?>">
						<button type="submit" class="aiinlito-btn aiinlito-btn-secondary"><?php echo esc_html__( 'Search', 'kumarharshit-ai-internal-linking-tool' ); ?></button>
						<?php if ( '' !== $search ) : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=aiinlito-keywords' ) ); ?>" class="aiinlito-btn aiinlito-btn-light"><?php echo esc_html__( 'Clear', 'kumarharshit-ai-internal-linking-tool' ); ?></a>
						<?php endif; ?>
					</form>

					<div class="aiinlito-bulk-actions">
						<select id="aiinlito-bulk-action" aria-label="<?php echo esc_attr__( 'Bulk Actions', 'kumarharshit-ai-internal-linking-tool' ); ?>">
							<option value=""><?php echo esc_html__( 'Bulk Actions', 'kumarharshit-ai-internal-linking-tool' ); ?></option>
							<option value="delete"><?php echo esc_html__( 'Move Selected to Trash', 'kumarharshit-ai-internal-linking-tool' ); ?></option>
						</select>
						<button type="button" id="aiinlito-bulk-submit" class="aiinlito-btn aiinlito-btn-secondary"><?php echo esc_html__( 'Apply', 'kumarharshit-ai-internal-linking-tool' ); ?></button>
					</div>
				</div>
			</div>

			<div class="aiinlito-card-body">
				<?php if ( empty( $keywords ) ) : ?>
					<div class="aiinlito-empty-state">
						<div class="aiinlito-empty-icon" aria-hidden="true">📝</div>
						<h3><?php echo esc_html__( 'No Keywords Found', 'kumarharshit-ai-internal-linking-tool' ); ?></h3>
						<p><?php echo '' !== $search ? esc_html__( 'No keywords match your search query.', 'kumarharshit-ai-internal-linking-tool' ) : esc_html__( 'Add your first keyword pair above to get started.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
					</div>
				<?php else : ?>
					<div class="aiinlito-table-wrapper">
						<table class="aiinlito-table">
							<thead>
								<tr>
									<th class="aiinlito-checkbox-col">
										<input type="checkbox" id="aiinlito-select-all" aria-label="<?php echo esc_attr__( 'Select all keywords', 'kumarharshit-ai-internal-linking-tool' ); ?>">
									</th>
									<th><?php echo esc_html__( 'Keyword', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Target URL', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Links Placed', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Created Date', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Actions', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $keywords as $kw ) : ?>
									<tr data-keyword-id="<?php echo esc_attr( $kw->id ); ?>">
										<td>
											<input type="checkbox" class="aiinlito-keyword-checkbox" value="<?php echo esc_attr( $kw->id ); ?>" aria-label="<?php echo esc_attr( $kw->keyword ); ?>">
										</td>
										<td><strong class="aiinlito-kw-text"><?php echo esc_html( $kw->keyword ); ?></strong></td>
										<td class="aiinlito-url-cell">
											<a href="<?php echo esc_url( $kw->target_url ); ?>" target="_blank" rel="noopener noreferrer" class="aiinlito-link" title="<?php echo esc_attr( $kw->target_url ); ?>">
												<?php echo esc_html( $kw->target_url ); ?>
												<span class="aiinlito-external-icon" aria-hidden="true">↗</span>
											</a>
										</td>
										<td>
											<?php if ( (int) $kw->usage_count > 0 ) : ?>
												<button type="button" class="aiinlito-usage-badge aiinlito-usage-active aiinlito-usage-clickable aiinlito-view-usage" data-keyword-id="<?php echo esc_attr( $kw->id ); ?>" title="<?php echo esc_attr__( 'Click to view linked pages', 'kumarharshit-ai-internal-linking-tool' ); ?>">
													<?php echo esc_html( $kw->usage_count ); ?> 📄
												</button>
											<?php else : ?>
												<span class="aiinlito-usage-badge aiinlito-usage-inactive">0</span>
											<?php endif; ?>
										</td>
										<td>
											<span class="aiinlito-date"><?php echo esc_html( wp_date( 'M j, Y', strtotime( $kw->created_date ) ) ); ?></span>
										</td>
										<td>
											<div class="aiinlito-actions">
												<button type="button" class="aiinlito-btn aiinlito-btn-light aiinlito-btn-sm aiinlito-edit-keyword"
													data-keyword-id="<?php echo esc_attr( $kw->id ); ?>"
													data-keyword="<?php echo esc_attr( $kw->keyword ); ?>"
													data-url="<?php echo esc_attr( $kw->target_url ); ?>">
													<?php echo esc_html__( 'Edit', 'kumarharshit-ai-internal-linking-tool' ); ?>
												</button>
												<button type="button" class="aiinlito-btn aiinlito-btn-danger aiinlito-btn-sm aiinlito-delete-keyword" data-keyword-id="<?php echo esc_attr( $kw->id ); ?>">
													<?php echo esc_html__( 'Delete', 'kumarharshit-ai-internal-linking-tool' ); ?>
												</button>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>

					<?php if ( $total_pages > 1 ) : ?>
						<div class="aiinlito-pagination">
							<?php
							$base_url = admin_url( 'admin.php?page=aiinlito-keywords' );
							if ( '' !== $search ) {
								$base_url = add_query_arg( 's', $search, $base_url );
							}
							?>
							<?php if ( $page > 1 ) : ?>
								<a href="<?php echo esc_url( add_query_arg( 'paged', $page - 1, $base_url ) ); ?>" class="aiinlito-btn aiinlito-btn-light">← <?php echo esc_html__( 'Previous', 'kumarharshit-ai-internal-linking-tool' ); ?></a>
							<?php else : ?>
								<span></span>
							<?php endif; ?>

							<span class="aiinlito-pagination-info">
								<?php
								/* translators: 1: current page, 2: total pages, 3: total matching keywords. */
								echo esc_html( sprintf( __( 'Page %1$d of %2$d (%3$d matching keywords)', 'kumarharshit-ai-internal-linking-tool' ), $page, $total_pages, $filtered_total ) );
								?>
							</span>

							<?php if ( $page < $total_pages ) : ?>
								<a href="<?php echo esc_url( add_query_arg( 'paged', $page + 1, $base_url ) ); ?>" class="aiinlito-btn aiinlito-btn-light"><?php echo esc_html__( 'Next', 'kumarharshit-ai-internal-linking-tool' ); ?> →</a>
							<?php else : ?>
								<span></span>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>

		<!-- Manual Processing Card -->
		<div class="aiinlito-card">
			<div class="aiinlito-card-body aiinlito-text-center">
				<h3><?php echo esc_html__( 'Scan & Process All Content', 'kumarharshit-ai-internal-linking-tool' ); ?></h3>
				<p><?php echo esc_html__( 'Queue all published posts in your allowed post types and run internal linking in safe background batches.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
				<button type="button" id="aiinlito-process-keywords" class="aiinlito-btn aiinlito-btn-success aiinlito-btn-lg">
					<span class="aiinlito-btn-text">🚀 <?php echo esc_html__( 'Scan & Process All Posts Now', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
					<span class="aiinlito-spinner" style="display: none;"></span>
				</button>
			</div>
		</div>

		<!-- Optional Tools & Support Card -->
		<div class="aiinlito-card aiinlito-promo-card">
			<div class="aiinlito-card-body aiinlito-promo-flex">
				<div>
					<h3 style="margin:0 0 6px;"><?php echo esc_html__( 'Want Faster Google Indexing for Your Linked Pages?', 'kumarharshit-ai-internal-linking-tool' ); ?></h3>
					<p style="margin:0; color:#475569;"><?php echo esc_html__( 'Strong internal links help crawlers discover your content. Pair this plugin with our optional SEO utilities or leave a quick review on WordPress.org.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
				</div>
				<div class="aiinlito-promo-actions">
					<a href="https://websiteindexer.kumarharshit.in/" target="_blank" rel="noopener noreferrer" class="aiinlito-btn aiinlito-btn-primary aiinlito-btn-sm"><?php echo esc_html__( 'Explore WebsiteIndexer PRO', 'kumarharshit-ai-internal-linking-tool' ); ?></a>
					<a href="https://kumarharshit.in/free-tools/" target="_blank" rel="noopener noreferrer" class="aiinlito-btn aiinlito-btn-light aiinlito-btn-sm"><?php echo esc_html__( 'More Free SEO Tools', 'kumarharshit-ai-internal-linking-tool' ); ?></a>
					<a href="https://wordpress.org/support/plugin/kumarharshit-ai-internal-linking-tool/reviews/#new-post" target="_blank" rel="noopener noreferrer" class="aiinlito-btn aiinlito-btn-light aiinlito-btn-sm"><?php echo esc_html__( 'Leave a 5-Star Review', 'kumarharshit-ai-internal-linking-tool' ); ?></a>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Edit Keyword Modal -->
<div id="aiinlito-edit-modal" class="aiinlito-modal" role="dialog" aria-modal="true" aria-labelledby="aiinlito-edit-title" style="display: none;">
	<div class="aiinlito-modal-overlay"></div>
	<div class="aiinlito-modal-content">
		<div class="aiinlito-modal-header">
			<h3 id="aiinlito-edit-title"><?php echo esc_html__( 'Edit Keyword Pair', 'kumarharshit-ai-internal-linking-tool' ); ?></h3>
			<button type="button" class="aiinlito-modal-close" aria-label="<?php echo esc_attr__( 'Close', 'kumarharshit-ai-internal-linking-tool' ); ?>">×</button>
		</div>
		<form id="aiinlito-edit-keyword-form">
			<div class="aiinlito-modal-body">
				<input type="hidden" id="aiinlito_edit_id" value="">
				<div class="aiinlito-form-group">
					<label for="aiinlito_edit_keyword"><?php echo esc_html__( 'Keyword', 'kumarharshit-ai-internal-linking-tool' ); ?></label>
					<input type="text" id="aiinlito_edit_keyword" maxlength="191" required>
				</div>
				<div class="aiinlito-form-group">
					<label for="aiinlito_edit_url"><?php echo esc_html__( 'Target URL', 'kumarharshit-ai-internal-linking-tool' ); ?></label>
					<input type="url" id="aiinlito_edit_url" required>
				</div>
				<p><small><?php echo esc_html__( 'Saving will unwrap previous links for this keyword and re-queue posts with the updated keyword/URL.', 'kumarharshit-ai-internal-linking-tool' ); ?></small></p>
			</div>
			<div class="aiinlito-modal-footer">
				<button type="button" class="aiinlito-btn aiinlito-btn-light aiinlito-modal-close"><?php echo esc_html__( 'Cancel', 'kumarharshit-ai-internal-linking-tool' ); ?></button>
				<button type="submit" class="aiinlito-btn aiinlito-btn-primary">
					<span class="aiinlito-btn-text"><?php echo esc_html__( 'Save Changes', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
					<span class="aiinlito-spinner" style="display: none;"></span>
				</button>
			</div>
		</form>
	</div>
</div>