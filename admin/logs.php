<?php
/**
 * Consent Logs Admin Page
 *
 * @package Cookie_Guard
 * @since 1.0.0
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
$table_name = $wpdb->prefix . 'cookie_guard_consent_logs';

// Check if table exists using $wpdb->prepare().
$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name; // phpcs:ignore WordPress.DB.DirectDatabaseQuery

if ( $table_exists ) {
	// Pagination.
	$per_page = 20;
	$current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$offset = ( $current_page - 1 ) * $per_page;

	// Get total count.
	$total_items = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $table_name ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared

	$total_pages = ceil( $total_items / $per_page );

	// Get logs using $wpdb->prepare().
	$logs = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			'SELECT * FROM ' . $table_name . ' ORDER BY timestamp DESC LIMIT %d OFFSET %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$per_page,
			$offset
		)
	);

	$total_consents = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $table_name ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	$accepted = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . $table_name . " WHERE consent_status = %s", 'accepted' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	$rejected = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . $table_name . " WHERE consent_status = %s", 'rejected' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared

} else {
	// Table doesn't exist yet
	$total_items = 0;
	$total_pages = 0;
	$logs = array();
}

// Export functionality.
if ( isset( $_GET['export'] ) && check_admin_referer( 'cookie_guard_export' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$all_logs = $wpdb->get_results( 'SELECT * FROM ' . $table_name . ' ORDER BY timestamp DESC' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared

	header( 'Content-Type: text/csv' );
	header( 'Content-Disposition: attachment; filename="cookie-consent-logs-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fputcsv( $output, array( 'ID', 'User ID', 'IP Address', 'Consent Status', 'Preferences', 'Timestamp' ) );

	foreach ( $all_logs as $log ) {
		fputcsv(
			$output,
			array(
				$log->id,
				$log->user_id,
				$log->ip_address,
				$log->consent_status,
				$log->preferences,
				$log->timestamp,
			)
		);
	}

	fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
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
				<div class="cookie-guard-stat-value"><?php echo esc_html( number_format_i18n( $total_consents ) ); ?></div>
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
				<div class="cookie-guard-stat-value"><?php echo esc_html( number_format_i18n( $accepted ) ); ?></div>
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
				<div class="cookie-guard-stat-value"><?php echo esc_html( number_format_i18n( $rejected ) ); ?></div>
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
				<div class="cookie-guard-stat-value">
					<?php
					$rate = $total_consents > 0 ? round( ( $accepted / $total_consents ) * 100 ) : 0;
					echo esc_html( $rate . '%' );
					?>
				</div>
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
			<?php if ( empty( $logs ) ) : ?>
				<tr>
					<td colspan="6" style="text-align: center; padding: 20px;">
						<?php esc_html_e( 'No consent logs found.', 'cookie-guard' ); ?>
					</td>
				</tr>
			<?php else : ?>
				<?php foreach ( $logs as $log ) : ?>
					<tr>
						<td><?php echo esc_html( $log->id ); ?></td>
						<td>
							<?php
							if ( $log->user_id ) {
								$user = get_userdata( $log->user_id );
								echo esc_html( $user ? $user->display_name : 'Unknown' );
							} else {
								esc_html_e( 'Guest', 'cookie-guard' );
							}
							?>
						</td>
						<td><?php echo esc_html( $log->ip_address ); ?></td>
						<td>
							<span class="cookie-guard-status cookie-guard-status-<?php echo esc_attr( $log->consent_status ); ?>">
								<?php echo esc_html( ucfirst( $log->consent_status ) ); ?>
							</span>
						</td>
						<td>
							<?php
							$preferences = json_decode( $log->preferences, true );
							if ( $preferences ) {
								$active = array();
								foreach ( $preferences as $key => $value ) {
									if ( $value ) {
										$active[] = ucfirst( $key );
									}
								}
								echo esc_html( implode( ', ', $active ) );
							}
							?>
						</td>
						<td><?php echo esc_html( $log->timestamp ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<?php if ( $total_pages > 1 ) : ?>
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
							'total'     => $total_pages,
							'current'   => $current_page,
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
