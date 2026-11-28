<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$example_base = trailingslashit( home_url() );
?>

<div class="wrap aiinlito-admin-wrap">
	<div class="aiinlito-header">
		<h1 class="aiinlito-main-title">
			<span class="aiinlito-icon" aria-hidden="true">📁</span>
			<?php echo esc_html__( 'Import / Export', 'kumarharshit-ai-internal-linking-tool' ); ?>
		</h1>
	</div>

	<div class="aiinlito-container">
		<!-- Import Section -->
		<div class="aiinlito-card">
			<div class="aiinlito-card-header">
				<h2>📥 <?php echo esc_html__( 'Import Keywords (CSV)', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
				<p><?php echo esc_html__( 'Bulk import keyword-URL pairs from a UTF-8 CSV file.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
			</div>
			<div class="aiinlito-card-body">
				<form id="aiinlito-import-form" enctype="multipart/form-data">
					<div class="aiinlito-form-group">
						<label for="aiinlito_import_file"><?php echo esc_html__( 'Choose CSV File', 'kumarharshit-ai-internal-linking-tool' ); ?></label>
						<div class="aiinlito-file-input-wrapper">
							<input type="file" id="aiinlito_import_file" name="import_file" accept=".csv" required>
							<div class="aiinlito-file-input-display">
								<span class="aiinlito-file-icon" aria-hidden="true">📄</span>
								<span class="aiinlito-file-text"><?php echo esc_html__( 'Choose CSV file (.csv)...', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
							</div>
						</div>
						<small><?php echo esc_html__( 'Supported format: UTF-8 CSV (.csv). Maximum file size: 2MB.', 'kumarharshit-ai-internal-linking-tool' ); ?></small>
					</div>

					<div class="aiinlito-form-actions">
						<button type="submit" class="aiinlito-btn aiinlito-btn-primary">
							<span class="aiinlito-btn-text">📥 <?php echo esc_html__( 'Import Keywords', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
							<span class="aiinlito-spinner" style="display: none;"></span>
						</button>
						<button type="button" id="aiinlito-download-sample" class="aiinlito-btn aiinlito-btn-secondary">
							📋 <?php echo esc_html__( 'Download Sample CSV', 'kumarharshit-ai-internal-linking-tool' ); ?>
						</button>
					</div>
				</form>

				<!-- Last Import Results -->
				<div id="aiinlito-import-results" style="display: none; margin-top: 1.5rem;">
					<div class="aiinlito-stats-grid">
						<div class="aiinlito-stat-card aiinlito-stat-success">
							<div class="aiinlito-stat-number" id="aiinlito-successful-imports">0</div>
							<div class="aiinlito-stat-label"><?php echo esc_html__( 'Imported', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
						</div>
						<div class="aiinlito-stat-card aiinlito-stat-warning">
							<div class="aiinlito-stat-number" id="aiinlito-duplicate-imports">0</div>
							<div class="aiinlito-stat-label"><?php echo esc_html__( 'Duplicates Skipped', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
						</div>
						<div class="aiinlito-stat-card">
							<div class="aiinlito-stat-number" id="aiinlito-failed-imports">0</div>
							<div class="aiinlito-stat-label"><?php echo esc_html__( 'Errors', 'kumarharshit-ai-internal-linking-tool' ); ?></div>
						</div>
					</div>
					<div id="aiinlito-import-error-list"></div>
				</div>

				<!-- Import Guidelines -->
				<div class="aiinlito-guidelines">
					<h4>📋 <?php echo esc_html__( 'Import Guidelines', 'kumarharshit-ai-internal-linking-tool' ); ?></h4>
					<div class="aiinlito-guidelines-grid">
						<div class="aiinlito-guideline-card">
							<div class="aiinlito-guideline-icon" aria-hidden="true">📊</div>
							<div class="aiinlito-guideline-content">
								<h5><?php echo esc_html__( 'Columns', 'kumarharshit-ai-internal-linking-tool' ); ?></h5>
								<p><?php echo esc_html__( 'Use two columns: Keyword, Target URL (comma-separated).', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
							</div>
						</div>
						<div class="aiinlito-guideline-card">
							<div class="aiinlito-guideline-icon" aria-hidden="true">🔗</div>
							<div class="aiinlito-guideline-content">
								<h5><?php echo esc_html__( 'URL Validation', 'kumarharshit-ai-internal-linking-tool' ); ?></h5>
								<p><?php echo esc_html__( 'Valid http/https URLs required. External URLs are blocked unless allowed in Settings.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
							</div>
						</div>
						<div class="aiinlito-guideline-card">
							<div class="aiinlito-guideline-icon" aria-hidden="true">📈</div>
							<div class="aiinlito-guideline-content">
								<h5><?php echo esc_html__( 'Keyword Limit', 'kumarharshit-ai-internal-linking-tool' ); ?></h5>
								<p>
									<?php
									/* translators: %d: maximum keywords setting. */
									echo esc_html( sprintf( __( 'Respects your current limit of %d keywords.', 'kumarharshit-ai-internal-linking-tool' ), $max_keywords ) );
									?>
								</p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Export Section -->
		<div class="aiinlito-card">
			<div class="aiinlito-card-header">
				<h2>📤 <?php echo esc_html__( 'Export Data', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
				<p><?php echo esc_html__( 'Download your keywords or settings for backup and migration.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
			</div>
			<div class="aiinlito-card-body">
				<div class="aiinlito-export-options">
					<div class="aiinlito-export-card">
						<div class="aiinlito-export-icon" aria-hidden="true">📊</div>
						<div class="aiinlito-export-content">
							<h4><?php echo esc_html__( 'Keywords CSV Export', 'kumarharshit-ai-internal-linking-tool' ); ?></h4>
							<p><?php echo esc_html__( 'UTF-8 CSV with Excel compatibility (safe for Hindi & Unicode).', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
							<button type="button" id="aiinlito-export-csv" class="aiinlito-btn aiinlito-btn-success">
								<span class="aiinlito-btn-text">📊 <?php echo esc_html__( 'Export as CSV', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
								<span class="aiinlito-spinner" style="display: none;"></span>
							</button>
						</div>
					</div>

					<div class="aiinlito-export-card">
						<div class="aiinlito-export-icon" aria-hidden="true">⚙️</div>
						<div class="aiinlito-export-content">
							<h4><?php echo esc_html__( 'Settings JSON Export', 'kumarharshit-ai-internal-linking-tool' ); ?></h4>
							<p><?php echo esc_html__( 'Export plugin configuration as JSON to reuse on another site.', 'kumarharshit-ai-internal-linking-tool' ); ?></p>
							<button type="button" id="aiinlito-export-settings" class="aiinlito-btn aiinlito-btn-info">
								<span class="aiinlito-btn-text">⚙️ <?php echo esc_html__( 'Export Settings', 'kumarharshit-ai-internal-linking-tool' ); ?></span>
								<span class="aiinlito-spinner" style="display: none;"></span>
							</button>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Sample Data Preview -->
		<div class="aiinlito-card">
			<div class="aiinlito-card-header">
				<h2>📋 <?php echo esc_html__( 'Sample CSV Format', 'kumarharshit-ai-internal-linking-tool' ); ?></h2>
			</div>
			<div class="aiinlito-card-body">
				<div class="aiinlito-code-block">
					<div class="aiinlito-code-header">
						<span>sample-keywords.csv</span>
						<button type="button" id="aiinlito-copy-sample" class="aiinlito-btn aiinlito-btn-light aiinlito-btn-sm"><?php echo esc_html__( 'Copy', 'kumarharshit-ai-internal-linking-tool' ); ?></button>
					</div>
					<div class="aiinlito-code-content">
<pre>Keyword,Target URL
WordPress SEO,<?php echo esc_html( $example_base ); ?>wordpress-seo-guide/
Internal Linking,<?php echo esc_html( $example_base ); ?>internal-linking-tips/
Technical SEO,<?php echo esc_html( $example_base ); ?>technical-seo/</pre>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>