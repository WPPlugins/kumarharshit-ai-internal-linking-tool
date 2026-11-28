<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$processed_total = $progress['completed'] + $progress['failed'];
$success_rate    = $processed_total > 0 ? round( ( $progress['completed'] / $processed_total ) * 100, 1 ) : 100;
?>

<div class="wrap aiinlito-admin-wrap">
	<div class="aiinlito-header">
		<h1 class="aiinlito-main-title">
			<span class="aiinlito-icon" aria-hidden="true">📊</span>
			<?php echo esc_html__( 'Reports & Analytics', 'kumarharshit-ai-internal-linking-tool' ); ?>
		</h1>
	</div>

	<div class="aiinlito-container">
		<!-- Overview Stats -->
		<div class="aiinlito-stats-grid aiinlito-stats-large">
			<div class="aiinlito-stat-card aiinlito-stat-primary">
				<div class="aiinlito-stat-icon" aria-hidden="true">🔗</div>
				<div class="aiinlito-stat-content">
					<div class="aiinlito-stat-number"><?php echo esc_html( $total_keywords ); ?></div>
					<div class="aiinlito-stat-label"><?php echo esc_html__( 'Active Keywords', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
				</div>
			</div>
			<div class="aiinlito-stat-card aiinlito-stat-success">
				<div class="aiinlito-stat-icon" aria-hidden="true">✅</div>
				<div class="aiinlito-stat-content">
					<div class="aiinlito-stat-number"><?php echo esc_html( $progress['total_links'] ); ?></div>
					<div class="aiinlito-stat-label"><?php echo esc_html__( 'Total Links Placed', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
				</div>
			</div>
			<div class="aiinlito-stat-card aiinlito-stat-warning">
				<div class="aiinlito-stat-icon" aria-hidden="true">⏳</div>
				<div class="aiinlito-stat-content">
					<div class="aiinlito-stat-number" id="aiinlito-processing-count"><?php echo esc_html( $progress['pending'] ); ?></div>
					<div class="aiinlito-stat-label"><?php echo esc_html__( 'Posts in Queue', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
				</div>
			</div>
			<div class="aiinlito-stat-card aiinlito-stat-info">
				<div class="aiinlito-stat-icon" aria-hidden="true">🎯</div>
				<div class="aiinlito-stat-content">
					<div class="aiinlito-stat-number"><?php echo esc_html( $success_rate ); ?>%</div>
					<div class="aiinlito-stat-label"><?php echo esc_html__( 'Queue Success Rate', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
				</div>
			</div>
		</div>

		<!-- Active Processing Progress -->
		<div id="aiinlito-progress-container" class="aiinlito-progress-container" style="<?php echo $progress['pending'] > 0 ? '' : 'display: none;'; ?>">
			<div class="aiinlito-progress-header">
				<h3><?php echo esc_html__( 'Active Queue Progress', 'kumarharshit-ai-internal-linking-tool' ); ?></h3>
				<div class="aiinlito-progress-stats">
					<span id="aiinlito-progress-text"><?php echo esc_html( $progress['percentage'] ); ?>%</span>
					<span id="aiinlito-progress-eta"><?php echo esc_html__( 'Processing...', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
				</div>
			</div>
			<div class="aiinlito-progress-bar">
				<div id="aiinlito-progress-fill" class="aiinlito-progress-fill" style="width: <?php echo esc_attr( $progress['percentage'] ); ?>%;"></div>
			</div>
		</div>

		<!-- Top Performing Keywords -->
		<div class="aiinlito-card">
			<div class="aiinlito-card-header">
				<h2><?php echo esc_html__( 'Top Performing Keywords', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
				<p><?php echo esc_html__( 'Keywords with the highest number of placed internal links.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
			</div>
			<div class="aiinlito-card-body">
				<?php if ( empty( $top_keywords ) ) : ?>
					<div class="aiinlito-empty-state">
						<div class="aiinlito-empty-icon" aria-hidden="true">📈</div>
						<h3><?php echo esc_html__( 'No Usage Data Yet', 'kumarharshit-ai-internal-linking-tool' ); ?></h3>
						<p><?php echo esc_html__( 'Once keywords are linked across your posts, top performers will appear here.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
					</div>
				<?php else : ?>
					<div class="aiinlito-table-wrapper">
						<table class="aiinlito-table aiinlito-table-reports">
							<thead>
								<tr>
									<th><?php echo esc_html__( 'Rank', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Keyword', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Target URL', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Links Placed', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Actions', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php
								$max_usage = max( 1, (int) $top_keywords[0]->usage_count );
								foreach ( $top_keywords as $index => $kw ) :
									$bar_width = min( 100, round( ( (int) $kw->usage_count / $max_usage ) * 100 ) );
									?>
									<tr>
										<td>
											<span class="aiinlito-rank-badge aiinlito-rank-<?php echo esc_attr( min( $index + 1, 3 ) ); ?>">
												#<?php echo esc_html( $index + 1 ); ?>
											</span>
										</td>
										<td><strong><?php echo esc_html( $kw->keyword ); ?></strong></td>
										<td class="aiinlito-url-cell">
											<a href="<?php echo esc_url( $kw->target_url ); ?>" target="_blank" rel="noopener noreferrer" class="aiinlito-link" title="<?php echo esc_attr( $kw->target_url ); ?>">
												<?php echo esc_html( $kw->target_url ); ?>
												<span class="aiinlito-external-icon" aria-hidden="true">↗</span>
											</a>
										</td>
										<td>
											<div class="aiinlito-usage-display">
												<span class="aiinlito-usage-number"><?php echo esc_html( $kw->usage_count ); ?></span>
												<div class="aiinlito-usage-bar">
													<div class="aiinlito-usage-fill" style="width: <?php echo esc_attr( $bar_width ); ?>%;"></div>
												</div>
											</div>
										</td>
										<td>
											<button type="button" class="aiinlito-btn aiinlito-btn-secondary aiinlito-btn-sm aiinlito-view-usage" data-keyword-id="<?php echo esc_attr( $kw->id ); ?>">
												<?php echo esc_html__( 'View Linked Pages', 'kumarharshit-ai-internal-linking-tool' ); ?>
											</button>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<!-- Failed Queue Items (Only shown if any exist) -->
		<?php if ( ! empty( $failed_items ) ) : ?>
			<div class="aiinlito-card">
				<div class="aiinlito-card-header aiinlito-header-flex">
					<div>
						<h2><?php echo esc_html__( 'Recent Failed Queue Items', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
						<p><?php echo esc_html__( 'Posts that encountered an error during processing.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
					</div>
					<button type="button" id="aiinlito-retry-failed" class="aiinlito-btn aiinlito-btn-warning aiinlito-btn-sm">
						<?php echo esc_html__( 'Retry Failed Items', 'kumarharshit-ai-internal-linking-tool' ); ?>
					</button>
				</div>
				<div class="aiinlito-card-body">
					<div class="aiinlito-table-wrapper">
						<table class="aiinlito-table">
							<thead>
								<tr>
									<th><?php echo esc_html__( 'Post ID', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Error Message', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
									<th><?php echo esc_html__( 'Date', 'kumarharshit-ai-internal-linking-tool' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $failed_items as $fi ) : ?>
									<tr>
										<td>#<?php echo esc_html( $fi->post_id ); ?></td>
										<td><?php echo esc_html( $fi->error_message ? $fi->error_message : __( 'Unknown error', 'kumarharshit-ai-internal-linking-tool' ) ); ?></td>
										<td><?php echo esc_html( $fi->processed_date ? wp_date( 'M j, Y H:i', strtotime( $fi->processed_date ) ) : '—' ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<!-- Quick Actions -->
		<div class="aiinlito-card">
			<div class="aiinlito-card-header">
				<h2><?php echo esc_html__( 'Quick Actions', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
				<p><?php echo esc_html__( 'Maintenance and manual processing controls.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
			</div>
			<div class="aiinlito-card-body">
				<div class="aiinlito-actions-grid">
					<button type="button" id="aiinlito-refresh-reports" class="aiinlito-action-btn">
						<div class="aiinlito-action-icon" aria-hidden="true">🔄</div>
						<div class="aiinlito-action-content">
							<div class="aiinlito-action-title"><?php echo esc_html__( 'Refresh Data', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
							<div class="aiinlito-action-desc"><?php echo esc_html__( 'Reload latest statistics', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
						</div>
					</button>

					<button type="button" id="aiinlito-export-report" class="aiinlito-action-btn">
						<div class="aiinlito-action-icon" aria-hidden="true">📊</div>
						<div class="aiinlito-action-content">
							<div class="aiinlito-action-title"><?php echo esc_html__( 'Export Keywords CSV', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
							<div class="aiinlito-action-desc"><?php echo esc_html__( 'Download keywords & usage counts', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
						</div>
					</button>

					<button type="button" id="aiinlito-clear-cache" class="aiinlito-action-btn">
						<div class="aiinlito-action-icon" aria-hidden="true">🧹</div>
						<div class="aiinlito-action-content">
							<div class="aiinlito-action-title"><?php echo esc_html__( 'Clean Queue History', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
							<div class="aiinlito-action-desc"><?php echo esc_html__( 'Purge plugin transients & old logs', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
						</div>
					</button>

					<button type="button" id="aiinlito-process-now" class="aiinlito-action-btn">
						<div class="aiinlito-action-icon" aria-hidden="true">🚀</div>
						<div class="aiinlito-action-content">
							<div class="aiinlito-action-title"><?php echo esc_html__( 'Scan & Process All', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
							<div class="aiinlito-action-desc"><?php echo esc_html__( 'Queue all posts & start linking', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
						</div>
					</button>
				</div>
			</div>
		</div>
	</div>
</div>