<?php
/**
 * Consent Logs Admin Page
 *
 * @package Cookie_Guard
 * @since 1.0.7
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check user capabilities.
if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

global $wpdb;

// Local template variables - not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$cg_table_name = $wpdb->prefix . 'cookie_guard_consent_logs';

// Check if table exists using $wpdb->prepare().
$cg_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $cg_table_name ) ) === $cg_table_name; // phpcs:ignore WordPress.DB.DirectDatabaseQuery

if ( $cg_table_exists ) {
	// Pagination.
	$cg_per_page = 20;
	$cg_current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$cg_offset = ( $cg_current_page - 1 ) * $cg_per_page;

	// Use $wpdb->prefix directly for WordPress 5.0+ compatibility.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$cg_total_items = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}cookie_guard_consent_logs" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	$cg_total_pages = ceil( $cg_total_items / $cg_per_page );

	// Get logs using $wpdb->prepare() with table name as string literal.
	$cg_logs = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}cookie_guard_consent_logs ORDER BY timestamp DESC LIMIT %d OFFSET %d",
			$cg_per_page,
			$cg_offset
		)
	);

	$cg_total_consents = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}cookie_guard_consent_logs" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$cg_accepted = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cookie_guard_consent_logs WHERE consent_status = %s", 'accepted' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$cg_rejected = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cookie_guard_consent_logs WHERE consent_status = %s", 'rejected' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

} else {
	// Table doesn't exist yet
	$cg_total_items = 0;
	$cg_total_pages = 0;
	$cg_logs = array();
	$cg_total_consents = 0;
	$cg_accepted = 0;
	$cg_rejected = 0;
}

$cg_rate = $cg_total_consents > 0 ? round( ( $cg_accepted / $cg_total_consents ) * 100 ) : 0;
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Export functionality.
if ( isset( $_GET['export'] ) && check_admin_referer( 'cookie_guard_export' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$cg_all_logs = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}cookie_guard_consent_logs ORDER BY timestamp DESC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	header( 'Content-Type: text/csv' );
	header( 'Content-Disposition: attachment; filename="cookie-consent-logs-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$cg_output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fputcsv( $cg_output, array( 'ID', 'User ID', 'IP Address', 'Consent Status', 'Preferences', 'Timestamp' ) );

	foreach ( $cg_all_logs as $cg_log ) {
		fputcsv(
			$cg_output,
			array(
				$cg_log->id,
				$cg_log->user_id,
				$cg_log->ip_address,
				$cg_log->consent_status,
				$cg_log->preferences,
				$cg_log->timestamp,
			)
		);
	}

	fclose( $cg_output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	exit;
}
?>

<div class="wrap cookie-guard-logs">
	<h1><?php esc_html_e( 'Consent Logs', 'cookie-guard' ); ?></h1>

	<!-- Stats Cards -->
	<div class="cookie-guard-stats-grid">
		<div class="cookie-guard-stat-card">
			<div class="cookie-guard-stat-icon cookie-guard-stat-icon-total">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
					<circle cx="9" cy="7" r="4"></circle>
					<path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
					<path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
				</svg>
			</div>
			<div class="cookie-guard-stat-content">
				<div class="cookie-guard-stat-value"><?php echo esc_html( number_format_i18n( $cg_total_consents ) ); ?></div>
				<div class="cookie-guard-stat-label"><?php esc_html_e( 'Total Consents', 'cookie-guard' ); ?></div>
			</div>
		</div>

		<div class="cookie-guard-stat-card">
			<div class="cookie-guard-stat-icon cookie-guard-stat-icon-accepted">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<polyline points="20 6 9 17 4 12"></polyline>
				</svg>
			</div>
			<div class="cookie-guard-stat-content">
				<div class="cookie-guard-stat-value"><?php echo esc_html( number_format_i18n( $cg_accepted ) ); ?></div>
				<div class="cookie-guard-stat-label"><?php esc_html_e( 'Accepted', 'cookie-guard' ); ?></div>
			</div>
		</div>

		<div class="cookie-guard-stat-card">
			<div class="cookie-guard-stat-icon cookie-guard-stat-icon-rejected">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<line x1="18" y1="6" x2="6" y2="18"></line>
					<line x1="6" y1="6" x2="18" y2="18"></line>
				</svg>
			</div>
			<div class="cookie-guard-stat-content">
				<div class="cookie-guard-stat-value"><?php echo esc_html( number_format_i18n( $cg_rejected ) ); ?></div>
				<div class="cookie-guard-stat-label"><?php esc_html_e( 'Rejected', 'cookie-guard' ); ?></div>
			</div>
		</div>

		<div class="cookie-guard-stat-card">
			<div class="cookie-guard-stat-icon cookie-guard-stat-icon-rate">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<line x1="12" y1="1" x2="12" y2="23"></line>
					<path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
				</svg>
			</div>
			<div class="cookie-guard-stat-content">
				<div class="cookie-guard-stat-value"><?php echo esc_html( $cg_rate . '%' ); ?></div>
				<div class="cookie-guard-stat-label"><?php esc_html_e( 'Acceptance Rate', 'cookie-guard' ); ?></div>
			</div>
		</div>
	</div>

	<table class="wp-list-table widefat fixed striped cookie-guard-logs-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'ID', 'cookie-guard' ); ?></th>
				<th><?php esc_html_e( 'User', 'cookie-guard' ); ?></th>
				<th><?php esc_html_e( 'IP Address', 'cookie-guard' ); ?></th>
				<th><?php esc_html_e( 'Status', 'cookie-guard' ); ?></th>
				<th><?php esc_html_e( 'Preferences', 'cookie-guard' ); ?></th>
				<th><?php esc_html_e( 'Timestamp', 'cookie-guard' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $cg_logs ) ) : ?>
				<tr>
					<td colspan="6" style="text-align: center; padding: 20px;">
						<?php esc_html_e( 'No consent logs found.', 'cookie-guard' ); ?>
					</td>
				</tr>
			<?php else : ?>
				<?php
				// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
				foreach ( $cg_logs as $cg_log ) :
					?>
					<tr>
						<td><?php echo esc_html( $cg_log->id ); ?></td>
						<td>
							<?php
							if ( $cg_log->user_id ) {
								$cg_user = get_userdata( $cg_log->user_id );
								echo esc_html( $cg_user ? $cg_user->display_name : 'Unknown' );
							} else {
								esc_html_e( 'Guest', 'cookie-guard' );
							}
							?>
						</td>
						<td><?php echo esc_html( $cg_log->ip_address ); ?></td>
						<td>
							<span class="cookie-guard-status cookie-guard-status-<?php echo esc_attr( $cg_log->consent_status ); ?>">
								<?php echo esc_html( ucfirst( $cg_log->consent_status ) ); ?>
							</span>
						</td>
						<td>
							<?php
							$cg_preferences = json_decode( $cg_log->preferences, true );
							if ( $cg_preferences ) {
								$cg_active = array();
								foreach ( $cg_preferences as $cg_key => $cg_value ) {
									if ( $cg_value ) {
										$cg_active[] = ucfirst( $cg_key );
									}
								}
								echo esc_html( implode( ', ', $cg_active ) );
							}
							?>
						</td>
						<td><?php echo esc_html( $cg_log->timestamp ); ?></td>
					</tr>
					<?php
				endforeach;
				// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
				?>
			<?php endif; ?>
		</tbody>
	</table>

	<?php if ( $cg_total_pages > 1 ) : ?>
		<div class="tablenav">
			<div class="tablenav-pages">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'      => add_query_arg( 'paged', '%#%' ),
							'format'    => '',
							'prev_text' => __( '&laquo;', 'cookie-guard' ),
							'next_text' => __( '&raquo;', 'cookie-guard' ),
							'total'     => $cg_total_pages,
							'current'   => $cg_current_page,
						)
					)
				);
				?>
			</div>
		</div>
	<?php endif; ?>


	<div class="cookie-guard-admin-footer">
		<p><?php esc_html_e( 'View and export user consent records. All data is stored securely and complies with GDPR requirements.', 'cookie-guard' ); ?></p>
		<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'export', '1' ), 'cookie_guard_export' ) ); ?>" class="cookie-guard-button cookie-guard-button-primary">
			<?php esc_html_e( 'Export to CSV', 'cookie-guard' ); ?>
		</a>
	</div>

</div>