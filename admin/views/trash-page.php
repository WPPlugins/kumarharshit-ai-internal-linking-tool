<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="wrap aiinlito-admin-wrap">
	<div class="aiinlito-header">
		<h1 class="aiinlito-main-title">
			<span class="aiinlito-icon" aria-hidden="true">🗑️</span>
			<?php echo esc_html__( 'Trash', 'kumarharshit-ai-internal-linking-tool' ); ?>
		</h1>
	</div>

	<div class="aiinlito-container">
		<!-- Trash Info -->
		<div class="aiinlito-card aiinlito-card-info">
			<div class="aiinlito-card-body">
				<div class="aiinlito-info-content">
					<div class="aiinlito-info-icon" aria-hidden="true">ℹ️</div>
					<div class="aiinlito-info-text">
						<h4><?php echo esc_html__( 'About Trash & 30-Day Retention', 'kumarharshit-ai-internal-linking-tool' ); ?></h4>
						<p><?php echo esc_html__( 'When a keyword is moved to trash, its internal links are cleanly unwrapped from your posts. Deleted keywords stay in trash for 30 days (cleaned daily via WP-Cron) and can be restored anytime before expiry.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
					</div>
				</div>
			</div>
		</div>

		<!-- Trash Stats -->
		<div class="aiinlito-stats-grid">
			<div class="aiinlito-stat-card">
				<div class="aiinlito-stat-number"><?php echo esc_html( $total_trash ); ?></div>
				<div class="aiinlito-stat-label"><?php echo esc_html__( 'Items in Trash', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
			</div>
			<div class="aiinlito-stat-card aiinlito-stat-warning">
				<div class="aiinlito-stat-number"><?php echo esc_html( $expiring_soon ); ?></div>
				<div class="aiinlito-stat-label"><?php echo esc_html__( 'Expiring Within 7 Days', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
			</div>
		</div>

		<!-- Trash List -->
		<div class="aiinlito-card">
			<div class="aiinlito-card-header">
				<h2><?php echo esc_html__( 'Deleted Keywords', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
				<div class="aiinlito-header-actions">
					<div class="aiinlito-bulk-actions">
						<select id="aiinlito-trash-bulk-action" aria-label="<?php echo esc_attr__( 'Bulk Actions', 'kumarharshit-ai-internal-linking-tool' ); ?>">
							<option value=""><?php echo esc_html__( 'Bulk Actions', 'kumarharshit-ai-internal-linking-tool' ); ?></option>
							<option value="restore"><?php echo esc_html__( 'Restore Selected', 'kumarharshit-ai-internal-linking-tool' ); ?></option>
							<option value="delete"><?php echo esc_html__( 'Delete Permanently', 'kumarharshit-ai-internal-linking-tool' ); ?></option>
						</select>
						<button type="button" id="aiinlito-trash-bulk-submit" class="aiinlito-btn aiinlito-btn-secondary"><?php echo esc_html__( 'Apply', 'kumarharshit-ai-internal-linking-tool' ); ?></button>
					</div>

					<div class="aiinlito-trash-cleanup">
						<button type="button" id="aiinlito-cleanup-expired" class="aiinlito-btn aiinlito-btn-warning">
							🧹 <?php echo esc_html__( 'Clean Expired', 'kumarharshit-ai-internal-linking-tool' ); ?>
						</button>
						<button type="button" id="aiinlito-empty-trash" class="aiinlito-btn aiinlito-btn-danger">
							🗑️ <?php echo esc_html__( 'Empty Trash', 'kumarharshit-ai-internal-linking-tool' ); ?>
						</button>
					</div>
				</div>
			</div>

			<div class="aiinlito-card-body">
				<?php if ( empty( $trash_items ) ) : ?>
					<div class="aiinlito-empty-state">
						<div class="aiinlito-empty-icon" aria-hidden="true">🗑️</div>
						<h3><?php echo esc_html__( 'Trash is Empty', 'kumarharshit-ai-internal-linking-tool' ); ?></h3>
						<p><?php echo esc_html__( 'Deleted keywords will appear here for 30 days before automatic removal.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
					</div>
				<?php else : ?>
					<div class="aiinlito-table-wrapper">
						<table class="aiinlito-table">
							<thead>
								<tr>
									<th class="aiinlito-checkbox-col">
										<input type="checkbox" id="aiinlito-select-all-trash" aria-label="<?php echo esc_attr__( 'Select all trash items', 'kumarharshit-ai-internal-linking-tool' ); ?>">
									</th>
									<th><?php echo esc_html__( 'Keyword', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Target URL', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Previous Links', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Deleted Date', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Expires In', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Actions', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $trash_items as $item ) : ?>
									<?php
									$expires_ts  = strtotime( $item->expires_date . ' UTC' );
									$days_left   = (int) max( 0, floor( ( $expires_ts - time() ) / DAY_IN_SECONDS ) );
									$is_expiring = $days_left <= 7;
									?>
									<tr data-trash-id="<?php echo esc_attr( $item->id ); ?>" class="<?php echo $is_expiring ? 'aiinlito-expiring-soon' : ''; ?>">
										<td>
											<input type="checkbox" class="aiinlito-trash-checkbox" value="<?php echo esc_attr( $item->id ); ?>" aria-label="<?php echo esc_attr( $item->keyword ); ?>">
										</td>
										<td><strong><?php echo esc_html( $item->keyword ); ?></strong></td>
										<td class="aiinlito-url-cell" title="<?php echo esc_attr( $item->target_url ); ?>">
											<?php echo esc_html( $item->target_url ); ?>
										</td>
										<td>
											<span class="aiinlito-usage-badge aiinlito-usage-inactive"><?php echo esc_html( $item->usage_count ); ?></span>
										</td>
										<td>
											<span class="aiinlito-date"><?php echo esc_html( wp_date( 'M j, Y', strtotime( $item->deleted_date ) ) ); ?></span>
										</td>
										<td>
											<span class="aiinlito-expires <?php echo $is_expiring ? 'aiinlito-expires-soon' : ''; ?>">
												<?php if ( $days_left > 0 ) : ?>
													<?php
													/* translators: %d: number of days remaining. */
													echo esc_html( sprintf( _n( '%d day', '%d days', $days_left, 'kumarharshit-ai-internal-linking-tool' ), $days_left ) );
													?>
												<?php else : ?>
													<span class="aiinlito-expired"><?php echo esc_html__( 'Expired', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
												<?php endif; ?>
											</span>
										</td>
										<td>
											<div class="aiinlito-actions">
												<button type="button" class="aiinlito-btn aiinlito-btn-success aiinlito-btn-sm aiinlito-restore-keyword" data-trash-id="<?php echo esc_attr( $item->id ); ?>">
													<?php echo esc_html__( 'Restore', 'kumarharshit-ai-internal-linking-tool' ); ?>
												</button>
												<button type="button" class="aiinlito-btn aiinlito-btn-danger aiinlito-btn-sm aiinlito-delete-permanent" data-trash-id="<?php echo esc_attr( $item->id ); ?>">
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
							<?php $base_url = admin_url( 'admin.php?page=aiinlito-trash' ); ?>
							<?php if ( $page > 1 ) : ?>
								<a href="<?php echo esc_url( add_query_arg( 'paged', $page - 1, $base_url ) ); ?>" class="aiinlito-btn aiinlito-btn-light">← <?php echo esc_html__( 'Previous', 'kumarharshit-ai-internal-linking-tool' ); ?></a>
							<?php else : ?>
								<span></span>
							<?php endif; ?>

							<span class="aiinlito-pagination-info">
								<?php
								/* translators: 1: current page, 2: total pages, 3: total trash items. */
								echo esc_html( sprintf( __( 'Page %1$d of %2$d (%3$d total items)', 'kumarharshit-ai-internal-linking-tool' ), $page, $total_pages, $total_trash ) );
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
	</div>
</div>

<!-- Confirmation Modal -->
<div id="aiinlito-confirm-modal" class="aiinlito-modal" role="dialog" aria-modal="true" aria-labelledby="aiinlito-confirm-title" style="display: none;">
	<div class="aiinlito-modal-overlay"></div>
	<div class="aiinlito-modal-content aiinlito-modal-confirm">
		<div class="aiinlito-modal-header">
			<h3 id="aiinlito-confirm-title"><?php echo esc_html__( 'Confirm Action', 'kumarharshit-ai-internal-linking-tool' ); ?></h3>
			<button type="button" class="aiinlito-modal-close" aria-label="<?php echo esc_attr__( 'Close', 'kumarharshit-ai-internal-linking-tool' ); ?>">×</button>
		</div>
		<div class="aiinlito-modal-body">
			<p id="aiinlito-confirm-message"></p>
		</div>
		<div class="aiinlito-modal-footer">
			<button type="button" id="aiinlito-confirm-cancel" class="aiinlito-btn aiinlito-btn-light"><?php echo esc_html__( 'Cancel', 'kumarharshit-ai-internal-linking-tool' ); ?></button>
			<button type="button" id="aiinlito-confirm-ok" class="aiinlito-btn aiinlito-btn-danger"><?php echo esc_html__( 'Confirm', 'kumarharshit-ai-internal-linking-tool' ); ?></button>
		</div>
	</div>
</div>