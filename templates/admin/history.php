<?php
/**
 * History admin page template.
 *
 * @package SPW_Converter
 * @var array $jobs    Conversion jobs.
 * @var array $backups Backups list.
 * @var array $stats   Overall statistics.
 */

defined( 'ABSPATH' ) || exit;

$has_conversions = $stats['total_converted'] > 0;
$just_converted  = isset( $_GET['converted'] ) && $_GET['converted'] === '1';
?>

<style>
/* History Page Specific Styles */
.spw-step-indicator {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0;
    margin: 0 0 30px 0;
    padding: 20px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 12px;
    border: 1px solid #dee2e6;
}

.spw-step {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 20px;
    border-radius: 8px;
    font-weight: 500;
    color: #6c757d;
    background: white;
    border: 2px solid #dee2e6;
    transition: all 0.3s ease;
}

.spw-step.completed {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border-color: #28a745;
    color: #155724;
}

.spw-step.active {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-color: #2196f3;
    color: #0d47a1;
    box-shadow: 0 4px 15px rgba(33, 150, 243, 0.3);
    transform: scale(1.05);
}

.spw-step-number {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: currentColor;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 600;
}

.spw-step.completed .spw-step-number {
    background: #28a745;
}

.spw-step.active .spw-step-number {
    background: #2196f3;
}

.spw-step-arrow {
    font-size: 24px;
    color: #adb5bd;
    margin: 0 10px;
}

.spw-history-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.spw-history-header h1 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.spw-history-header h1 .dashicons {
    font-size: 28px;
    width: 28px;
    height: 28px;
    color: #6c757d;
}

.spw-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    padding: 25px;
    margin-bottom: 25px;
    border: 1px solid #e9ecef;
}

.spw-card h2 {
    margin: 0 0 20px 0;
    padding-bottom: 15px;
    border-bottom: 2px solid #e9ecef;
    color: #212529;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 18px;
    font-weight: 600;
}

.spw-card h2 .dashicons {
    font-size: 22px;
    width: 22px;
    height: 22px;
    color: #2196f3;
}

/* Stats Grid */
.spw-stats-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 20px;
}

.spw-stat-card {
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border: 1px solid #dee2e6;
    transition: transform 0.2s ease;
}

.spw-stat-card:hover {
    transform: translateY(-2px);
}

.spw-stat-card.primary {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-color: #2196f3;
}

.spw-stat-card.success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border-color: #28a745;
}

.spw-stat-card.danger {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    border-color: #dc3545;
}

.spw-stat-card.warning {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
    border-color: #ffc107;
}

.spw-stat-value {
    font-size: 32px;
    font-weight: 700;
    display: block;
    margin-bottom: 5px;
}

.spw-stat-card.primary .spw-stat-value { color: #0d47a1; }
.spw-stat-card.success .spw-stat-value { color: #155724; }
.spw-stat-card.danger .spw-stat-value { color: #721c24; }
.spw-stat-card.warning .spw-stat-value { color: #856404; }

.spw-stat-label {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6c757d;
}

/* Success Banner */
.spw-success-banner {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border: 2px solid #28a745;
    border-radius: 12px;
    padding: 25px 30px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
}

.spw-success-banner .spw-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: #28a745;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.spw-success-banner .spw-icon .dashicons {
    font-size: 30px;
    width: 30px;
    height: 30px;
    color: white;
}

.spw-success-banner .spw-content h3 {
    margin: 0 0 5px 0;
    color: #155724;
    font-size: 18px;
}

.spw-success-banner .spw-content p {
    margin: 0;
    color: #155724;
    opacity: 0.8;
}

/* Tables */
.spw-table {
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #dee2e6;
}

.spw-table thead th {
    background: linear-gradient(135deg, #495057 0%, #343a40 100%);
    color: white;
    padding: 15px 12px;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: 0.5px;
    border: none;
}

.spw-table tbody tr {
    transition: background-color 0.2s ease;
}

.spw-table tbody tr:hover {
    background-color: #f8f9fa;
}

.spw-table td {
    padding: 15px 12px;
    vertical-align: middle;
    border-bottom: 1px solid #e9ecef;
}

.spw-job-id, .spw-backup-id {
    background: #f8f9fa;
    padding: 4px 8px;
    border-radius: 4px;
    font-family: 'Monaco', 'Consolas', monospace;
    font-size: 12px;
}

.spw-count-success {
    background: #d4edda;
    color: #155724;
    padding: 4px 10px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 13px;
}

.spw-count-error {
    background: #f8d7da;
    color: #721c24;
    padding: 4px 10px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 13px;
}

.spw-count-zero {
    color: #adb5bd;
    font-weight: 500;
}

/* Buttons */
.spw-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 8px 14px;
    border-radius: 6px;
    font-weight: 500;
    font-size: 13px;
    text-decoration: none;
    cursor: pointer;
    border: none;
    transition: all 0.2s ease;
}

.spw-btn-view {
    background: #e3f2fd;
    color: #0d47a1;
    border: 1px solid #2196f3;
}

.spw-btn-view:hover {
    background: #bbdefb;
}

.spw-btn-rollback {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffc107;
}

.spw-btn-rollback:hover {
    background: #ffeeba;
}

.spw-btn-primary {
    background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
    color: white;
    border: none;
}

.spw-btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(33, 150, 243, 0.3);
    color: white;
}

/* Status badges */
.spw-status {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.spw-status-completed, .spw-status-valid {
    background: #d4edda;
    color: #155724;
}

.spw-status-pending, .spw-status-in_progress {
    background: #fff3cd;
    color: #856404;
}

.spw-status-failed, .spw-status-invalid {
    background: #f8d7da;
    color: #721c24;
}

.spw-status-used {
    background: #e3f2fd;
    color: #0d47a1;
}

/* Empty state */
.spw-empty-state {
    text-align: center;
    padding: 50px 20px;
}

.spw-empty-state .dashicons {
    font-size: 48px;
    width: 48px;
    height: 48px;
    color: #dee2e6;
    margin-bottom: 15px;
}

.spw-empty-state h3 {
    margin: 0 0 10px 0;
    color: #6c757d;
}

.spw-empty-state p {
    color: #adb5bd;
    margin: 0 0 20px 0;
}

/* Action buttons in header */
.spw-header-actions {
    display: flex;
    gap: 10px;
}

/* Modal */
.spw-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 100000;
}

.spw-modal-content {
    background: white;
    border-radius: 16px;
    padding: 30px;
    max-width: 800px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}

.spw-modal-content h3 {
    margin: 0 0 20px 0;
    font-size: 20px;
    color: #212529;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.spw-modal-close {
    cursor: pointer;
    font-size: 28px;
    color: #6c757d;
    line-height: 1;
}

.spw-modal-close:hover {
    color: #212529;
}
</style>

<div class="wrap spw-admin-wrap">
    <!-- Step Indicator -->
    <div class="spw-step-indicator">
        <div class="spw-step completed">
            <span class="spw-step-number"><span class="dashicons dashicons-yes"></span></span>
            <span>Scan Database</span>
        </div>
        <span class="spw-step-arrow">&#8594;</span>
        <div class="spw-step completed">
            <span class="spw-step-number"><span class="dashicons dashicons-yes"></span></span>
            <span>Configure Mappings</span>
        </div>
        <span class="spw-step-arrow">&#8594;</span>
        <div class="spw-step completed">
            <span class="spw-step-number"><span class="dashicons dashicons-yes"></span></span>
            <span>Preview & Convert</span>
        </div>
        <span class="spw-step-arrow">&#8594;</span>
        <div class="spw-step <?php echo $has_conversions ? 'completed' : 'active'; ?>">
            <span class="spw-step-number"><?php echo $has_conversions ? '<span class="dashicons dashicons-yes"></span>' : '4'; ?></span>
            <span>History & Rollback</span>
        </div>
    </div>

    <!-- Header -->
    <div class="spw-history-header">
        <h1>
            <span class="dashicons dashicons-backup"></span>
            <?php esc_html_e( 'Conversion History', 'spw-converter' ); ?>
        </h1>
        <div class="spw-header-actions">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-scanner' ) ); ?>" class="spw-btn spw-btn-primary">
                <span class="dashicons dashicons-update"></span>
                <?php esc_html_e( 'New Scan', 'spw-converter' ); ?>
            </a>
        </div>
    </div>

    <?php if ( $just_converted ) : ?>
        <!-- Just Converted Notice -->
        <div class="spw-success-banner" style="animation: slideIn 0.5s ease;">
            <div class="spw-icon" style="background: #28a745;">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <div class="spw-content">
                <h3><?php esc_html_e( 'Conversion Successful!', 'spw-converter' ); ?></h3>
                <p><?php esc_html_e( 'Your shortcodes have been converted. You can view details below or rollback if needed.', 'spw-converter' ); ?></p>
            </div>
        </div>
        <style>
        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        </style>
    <?php elseif ( $has_conversions ) : ?>
        <!-- Success Banner -->
        <div class="spw-success-banner">
            <div class="spw-icon">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <div class="spw-content">
                <h3><?php esc_html_e( 'Conversions Complete!', 'spw-converter' ); ?></h3>
                <p><?php printf(
                    esc_html__( 'You have successfully converted %d shortcode(s). All changes are backed up and can be rolled back if needed.', 'spw-converter' ),
                    $stats['total_converted']
                ); ?></p>
            </div>
        </div>
    <?php endif; ?>

    <div class="spw-history">
        <!-- Statistics -->
        <div class="spw-card">
            <h2>
                <span class="dashicons dashicons-chart-bar"></span>
                <?php esc_html_e( 'Conversion Statistics', 'spw-converter' ); ?>
            </h2>
            <div class="spw-stats-grid">
                <div class="spw-stat-card primary">
                    <span class="spw-stat-value"><?php echo esc_html( $stats['total_jobs'] ); ?></span>
                    <span class="spw-stat-label"><?php esc_html_e( 'Total Jobs', 'spw-converter' ); ?></span>
                </div>
                <div class="spw-stat-card">
                    <span class="spw-stat-value"><?php echo esc_html( $stats['total_items'] ); ?></span>
                    <span class="spw-stat-label"><?php esc_html_e( 'Total Items', 'spw-converter' ); ?></span>
                </div>
                <div class="spw-stat-card success">
                    <span class="spw-stat-value"><?php echo esc_html( $stats['total_converted'] ); ?></span>
                    <span class="spw-stat-label"><?php esc_html_e( 'Converted', 'spw-converter' ); ?></span>
                </div>
                <div class="spw-stat-card danger">
                    <span class="spw-stat-value"><?php echo esc_html( $stats['total_failed'] ); ?></span>
                    <span class="spw-stat-label"><?php esc_html_e( 'Failed', 'spw-converter' ); ?></span>
                </div>
                <div class="spw-stat-card warning">
                    <span class="spw-stat-value"><?php echo esc_html( $stats['total_rolled_back'] ); ?></span>
                    <span class="spw-stat-label"><?php esc_html_e( 'Rolled Back', 'spw-converter' ); ?></span>
                </div>
            </div>
        </div>

        <!-- Jobs Table -->
        <div class="spw-card">
            <h2>
                <span class="dashicons dashicons-list-view"></span>
                <?php esc_html_e( 'Conversion Jobs', 'spw-converter' ); ?>
            </h2>

            <?php if ( ! empty( $jobs ) ) : ?>
                <table class="wp-list-table widefat fixed striped spw-table">
                    <thead>
                        <tr>
                            <th style="width: 120px;"><?php esc_html_e( 'Job ID', 'spw-converter' ); ?></th>
                            <th style="width: 80px;"><?php esc_html_e( 'Items', 'spw-converter' ); ?></th>
                            <th style="width: 100px;"><?php esc_html_e( 'Converted', 'spw-converter' ); ?></th>
                            <th style="width: 80px;"><?php esc_html_e( 'Failed', 'spw-converter' ); ?></th>
                            <th><?php esc_html_e( 'Started', 'spw-converter' ); ?></th>
                            <th><?php esc_html_e( 'Completed', 'spw-converter' ); ?></th>
                            <th style="width: 180px;"><?php esc_html_e( 'Actions', 'spw-converter' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $jobs as $job ) : ?>
                            <tr>
                                <td>
                                    <code class="spw-job-id"><?php echo esc_html( substr( $job->job_id, 0, 8 ) ); ?>...</code>
                                </td>
                                <td><strong><?php echo esc_html( $job->total_items ); ?></strong></td>
                                <td>
                                    <span class="spw-count-success"><?php echo esc_html( $job->converted ); ?></span>
                                </td>
                                <td>
                                    <?php if ( $job->failed > 0 ) : ?>
                                        <span class="spw-count-error"><?php echo esc_html( $job->failed ); ?></span>
                                    <?php else : ?>
                                        <span class="spw-count-zero">0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    echo esc_html(
                                        $job->started_at
                                            ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $job->started_at ) )
                                            : '-'
                                    );
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    echo esc_html(
                                        $job->completed_at
                                            ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $job->completed_at ) )
                                            : '-'
                                    );
                                    ?>
                                </td>
                                <td>
                                    <button type="button"
                                            class="spw-btn spw-btn-view spw-view-job"
                                            data-job-id="<?php echo esc_attr( $job->job_id ); ?>">
                                        <span class="dashicons dashicons-visibility"></span>
                                        <?php esc_html_e( 'View', 'spw-converter' ); ?>
                                    </button>
                                    <button type="button"
                                            class="spw-btn spw-btn-rollback spw-rollback-job"
                                            data-job-id="<?php echo esc_attr( $job->job_id ); ?>">
                                        <span class="dashicons dashicons-undo"></span>
                                        <?php esc_html_e( 'Rollback', 'spw-converter' ); ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <div class="spw-empty-state">
                    <span class="dashicons dashicons-portfolio"></span>
                    <h3><?php esc_html_e( 'No Conversion Jobs Yet', 'spw-converter' ); ?></h3>
                    <p><?php esc_html_e( 'Once you convert shortcodes, they will appear here with rollback options.', 'spw-converter' ); ?></p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-scanner' ) ); ?>" class="spw-btn spw-btn-primary">
                        <span class="dashicons dashicons-search"></span>
                        <?php esc_html_e( 'Start Scanning', 'spw-converter' ); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Backups Table -->
        <div class="spw-card">
            <h2>
                <span class="dashicons dashicons-database"></span>
                <?php esc_html_e( 'Automatic Backups', 'spw-converter' ); ?>
            </h2>

            <?php if ( ! empty( $backups ) ) : ?>
                <table class="wp-list-table widefat fixed striped spw-table">
                    <thead>
                        <tr>
                            <th style="width: 120px;"><?php esc_html_e( 'Backup ID', 'spw-converter' ); ?></th>
                            <th style="width: 100px;"><?php esc_html_e( 'Type', 'spw-converter' ); ?></th>
                            <th style="width: 80px;"><?php esc_html_e( 'Rows', 'spw-converter' ); ?></th>
                            <th style="width: 120px;"><?php esc_html_e( 'Status', 'spw-converter' ); ?></th>
                            <th><?php esc_html_e( 'Created', 'spw-converter' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $backups as $backup ) : ?>
                            <tr>
                                <td>
                                    <code class="spw-backup-id"><?php echo esc_html( substr( $backup->backup_id, 0, 8 ) ); ?>...</code>
                                </td>
                                <td><?php echo esc_html( ucfirst( $backup->backup_type ) ); ?></td>
                                <td><strong><?php echo esc_html( $backup->row_count ); ?></strong></td>
                                <td>
                                    <span class="spw-status spw-status-<?php echo esc_attr( $backup->status ); ?>">
                                        <span class="dashicons dashicons-<?php echo $backup->status === 'valid' ? 'yes' : ( $backup->status === 'used' ? 'update' : 'warning' ); ?>"></span>
                                        <?php echo esc_html( ucfirst( str_replace( '_', ' ', $backup->status ) ) ); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    echo esc_html(
                                        date_i18n(
                                            get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
                                            strtotime( $backup->created_at )
                                        )
                                    );
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <div class="spw-empty-state">
                    <span class="dashicons dashicons-database"></span>
                    <h3><?php esc_html_e( 'No Backups Found', 'spw-converter' ); ?></h3>
                    <p><?php esc_html_e( 'Backups are automatically created before each conversion for safety.', 'spw-converter' ); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Job Details Modal -->
<div id="spw-job-modal" class="spw-modal" style="display: none;">
    <div class="spw-modal-content">
        <h3>
            <?php esc_html_e( 'Job Details', 'spw-converter' ); ?>
            <span class="spw-modal-close">&times;</span>
        </h3>
        <div id="spw-job-details">
            <p style="text-align: center; padding: 40px; color: #6c757d;">
                <span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span>
                <?php esc_html_e( 'Loading...', 'spw-converter' ); ?>
            </p>
        </div>
    </div>
</div>

<style>
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>

<script>
jQuery(document).ready(function($) {
    // View job details
    $('.spw-view-job').on('click', function() {
        var jobId = $(this).data('job-id');
        var $modal = $('#spw-job-modal');
        var $details = $('#spw-job-details');

        $modal.show();
        $details.html('<p style="text-align: center; padding: 40px; color: #6c757d;"><span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Loading...</p>');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'spw_get_job_details',
                nonce: '<?php echo esc_js( wp_create_nonce( 'spw_admin_nonce' ) ); ?>',
                job_id: jobId
            },
            success: function(response) {
                if (response.success && response.data.items) {
                    var html = '<table class="wp-list-table widefat fixed striped spw-table" style="margin-top: 15px;">';
                    html += '<thead><tr><th>Location</th><th>Status</th><th>Original</th><th>Converted</th></tr></thead><tbody>';

                    response.data.items.forEach(function(item) {
                        html += '<tr>';
                        html += '<td><strong>' + (item.row_id || '-') + '</strong><br><span style="color:#6c757d;font-size:11px;">' + (item.table_name || '-') + '</span></td>';
                        html += '<td><span class="spw-status spw-status-' + item.status + '">' + item.status + '</span></td>';
                        html += '<td><code style="font-size:11px;word-break:break-all;">' + (item.original_content ? item.original_content.substring(0, 100) + '...' : '-') + '</code></td>';
                        html += '<td><code style="font-size:11px;word-break:break-all;">' + (item.converted_content ? item.converted_content.substring(0, 100) + '...' : '-') + '</code></td>';
                        html += '</tr>';
                    });

                    html += '</tbody></table>';
                    $details.html(html);
                } else {
                    $details.html('<p style="color: #721c24;">Error loading job details.</p>');
                }
            },
            error: function() {
                $details.html('<p style="color: #721c24;">Connection error.</p>');
            }
        });
    });

    // Rollback job
    $('.spw-rollback-job').on('click', function() {
        var jobId = $(this).data('job-id');

        if (!confirm('<?php esc_html_e( 'Are you sure you want to rollback this job? This will restore the original content for all converted items.', 'spw-converter' ); ?>')) {
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text('Rolling back...');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'spw_rollback_job',
                nonce: '<?php echo esc_js( wp_create_nonce( 'spw_admin_nonce' ) ); ?>',
                job_id: jobId
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php esc_html_e( 'Rollback completed successfully!', 'spw-converter' ); ?>');
                    location.reload();
                } else {
                    alert('Error: ' + (response.data ? response.data.message : 'Unknown error'));
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-undo"></span> Rollback');
                }
            },
            error: function() {
                alert('Connection error. Please try again.');
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-undo"></span> Rollback');
            }
        });
    });

    // Close modal
    $('.spw-modal-close').on('click', function() {
        $(this).closest('.spw-modal').hide();
    });

    // Close modal on outside click
    $('.spw-modal').on('click', function(e) {
        if ($(e.target).hasClass('spw-modal')) {
            $(this).hide();
        }
    });
});
</script>
