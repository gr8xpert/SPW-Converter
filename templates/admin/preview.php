<?php
/**
 * Preview admin page template.
 *
 * @package SPW_Converter
 * @var array $scan_results Cached scan results.
 * @var array $previews     Preview data for each location.
 */

defined( 'ABSPATH' ) || exit;

$ready_count   = 0;
$unmapped_count = 0;

foreach ( $previews as $preview ) {
    if ( $preview['has_mapping'] ) {
        $ready_count++;
    } else {
        $unmapped_count++;
    }
}

$total_count = $ready_count + $unmapped_count;
$all_mapped  = ( $unmapped_count === 0 && $ready_count > 0 );
?>

<style>
/* Preview Page Specific Styles */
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

.spw-preview-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.spw-preview-header h1 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.spw-preview-header h1 .dashicons {
    font-size: 28px;
    width: 28px;
    height: 28px;
    color: #2196f3;
}

.spw-preview-stats {
    display: flex;
    gap: 20px;
}

.spw-stat-box {
    padding: 15px 25px;
    border-radius: 10px;
    text-align: center;
    min-width: 120px;
}

.spw-stat-box.ready {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border: 1px solid #28a745;
}

.spw-stat-box.unmapped {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
    border: 1px solid #ffc107;
}

.spw-stat-box.total {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border: 1px solid #2196f3;
}

.spw-stat-number {
    font-size: 28px;
    font-weight: 700;
    display: block;
}

.spw-stat-box.ready .spw-stat-number { color: #155724; }
.spw-stat-box.unmapped .spw-stat-number { color: #856404; }
.spw-stat-box.total .spw-stat-number { color: #0d47a1; }

.spw-stat-label {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6c757d;
    margin-top: 5px;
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
}

.spw-selection-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 20px;
    border: 1px solid #dee2e6;
}

.spw-selection-bar label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
    cursor: pointer;
}

.spw-selection-bar label input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.spw-selection-info {
    display: flex;
    align-items: center;
    gap: 15px;
    color: #6c757d;
}

.spw-selected-badge {
    background: #2196f3;
    color: white;
    padding: 5px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 14px;
}

#spw-preview-table {
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #dee2e6;
}

#spw-preview-table thead th {
    background: linear-gradient(135deg, #495057 0%, #343a40 100%);
    color: white;
    padding: 15px 12px;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 12px;
    letter-spacing: 0.5px;
    border: none;
}

#spw-preview-table tbody tr {
    transition: background-color 0.2s ease;
}

#spw-preview-table tbody tr:hover {
    background-color: #f1f8ff;
}

#spw-preview-table tbody tr.selected {
    background-color: #e3f2fd;
}

#spw-preview-table td {
    padding: 15px 12px;
    vertical-align: top;
    border-bottom: 1px solid #e9ecef;
}

.spw-code-block {
    display: block;
    padding: 10px 12px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    font-family: 'Monaco', 'Consolas', monospace;
    font-size: 12px;
    word-break: break-all;
    max-width: 300px;
    overflow-x: auto;
}

.spw-code-block.spw-converted {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border-color: #28a745;
}

.spw-status {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.spw-status-ready {
    background: #d4edda;
    color: #155724;
}

.spw-status-error {
    background: #f8d7da;
    color: #721c24;
}

.spw-status-needs-mapping {
    background: #fff3cd;
    color: #856404;
}

.spw-location-meta {
    color: #6c757d;
    font-size: 12px;
}

.spw-edit-link {
    font-size: 12px;
    text-decoration: none;
    color: #2196f3;
}

.spw-edit-link:hover {
    text-decoration: underline;
}

/* Bottom Action Bar - Fixed at bottom */
.spw-bottom-action-bar {
    position: sticky;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border-top: 3px solid #2196f3;
    padding: 20px 30px;
    margin: 30px -25px -25px -25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 -5px 20px rgba(0,0,0,0.1);
    border-radius: 0 0 12px 12px;
}

.spw-action-info {
    display: flex;
    align-items: center;
    gap: 20px;
}

.spw-action-info .spw-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    display: flex;
    align-items: center;
    justify-content: center;
}

.spw-action-info .spw-icon .dashicons {
    font-size: 24px;
    width: 24px;
    height: 24px;
    color: #2196f3;
}

.spw-action-text h3 {
    margin: 0 0 5px 0;
    font-size: 16px;
    color: #212529;
}

.spw-action-text p {
    margin: 0;
    color: #6c757d;
    font-size: 14px;
}

.spw-action-buttons {
    display: flex;
    gap: 15px;
    align-items: center;
}

.spw-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 14px 28px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 15px;
    text-decoration: none;
    cursor: pointer;
    border: none;
    transition: all 0.3s ease;
}

.spw-btn-primary {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
}

.spw-btn-primary:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.5);
    color: white;
}

.spw-btn-primary:disabled {
    background: #adb5bd;
    box-shadow: none;
    cursor: not-allowed;
    opacity: 0.7;
}

.spw-btn-secondary {
    background: white;
    color: #495057;
    border: 2px solid #dee2e6;
}

.spw-btn-secondary:hover {
    background: #f8f9fa;
    border-color: #adb5bd;
    color: #212529;
}

/* Modal Styles */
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
    padding: 40px;
    max-width: 500px;
    width: 90%;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}

.spw-modal-content h3 {
    margin: 0 0 25px 0;
    font-size: 22px;
    color: #212529;
}

.spw-progress-container {
    margin: 25px 0;
}

.spw-progress-bar {
    height: 12px;
    background: #e9ecef;
    border-radius: 6px;
    overflow: hidden;
}

.spw-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
    width: 0%;
    transition: width 0.3s ease;
    border-radius: 6px;
}

.spw-progress-status {
    margin-top: 15px;
    color: #6c757d;
    font-size: 14px;
}

.spw-success-message {
    color: #155724;
    font-size: 16px;
    margin-bottom: 20px;
}

/* Warning notice */
.spw-warning-notice {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
    border: 1px solid #ffc107;
    border-radius: 8px;
    padding: 15px 20px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.spw-warning-notice .dashicons {
    color: #856404;
    font-size: 20px;
    width: 20px;
    height: 20px;
}

.spw-warning-notice p {
    margin: 0;
    color: #856404;
}

.spw-warning-notice a {
    color: #533f03;
    font-weight: 600;
}

/* Empty state */
.spw-empty-state {
    text-align: center;
    padding: 60px 20px;
}

.spw-empty-state .dashicons {
    font-size: 64px;
    width: 64px;
    height: 64px;
    color: #dee2e6;
    margin-bottom: 20px;
}

.spw-empty-state h3 {
    margin: 0 0 10px 0;
    color: #6c757d;
}

.spw-empty-state p {
    color: #adb5bd;
    margin: 0 0 20px 0;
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
        <div class="spw-step active">
            <span class="spw-step-number">3</span>
            <span>Preview & Convert</span>
        </div>
    </div>

    <!-- Header with Stats -->
    <div class="spw-preview-header">
        <h1>
            <span class="dashicons dashicons-visibility"></span>
            <?php esc_html_e( 'Preview Conversions', 'spw-converter' ); ?>
        </h1>
        <div class="spw-preview-stats">
            <div class="spw-stat-box total">
                <span class="spw-stat-number"><?php echo esc_html( $total_count ); ?></span>
                <span class="spw-stat-label"><?php esc_html_e( 'Total Found', 'spw-converter' ); ?></span>
            </div>
            <div class="spw-stat-box ready">
                <span class="spw-stat-number"><?php echo esc_html( $ready_count ); ?></span>
                <span class="spw-stat-label"><?php esc_html_e( 'Ready', 'spw-converter' ); ?></span>
            </div>
            <div class="spw-stat-box unmapped">
                <span class="spw-stat-number"><?php echo esc_html( $unmapped_count ); ?></span>
                <span class="spw-stat-label"><?php esc_html_e( 'Need Mapping', 'spw-converter' ); ?></span>
            </div>
        </div>
    </div>

    <div class="spw-preview">
        <?php if ( $unmapped_count > 0 ) : ?>
            <div class="spw-warning-notice">
                <span class="dashicons dashicons-warning"></span>
                <p>
                    <?php esc_html_e( 'Some shortcodes need mapping configuration before they can be converted.', 'spw-converter' ); ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-mappings' ) ); ?>">
                        <?php esc_html_e( 'Configure Mappings', 'spw-converter' ); ?> &rarr;
                    </a>
                </p>
            </div>
        <?php endif; ?>

        <?php if ( empty( $previews ) ) : ?>
            <!-- Empty State -->
            <div class="spw-card">
                <div class="spw-empty-state">
                    <span class="dashicons dashicons-search"></span>
                    <h3><?php esc_html_e( 'No Shortcodes Found', 'spw-converter' ); ?></h3>
                    <p><?php esc_html_e( 'Run a database scan first to find shortcodes to convert.', 'spw-converter' ); ?></p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-scanner' ) ); ?>" class="spw-btn spw-btn-primary">
                        <span class="dashicons dashicons-search"></span>
                        <?php esc_html_e( 'Go to Scanner', 'spw-converter' ); ?>
                    </a>
                </div>
            </div>
        <?php else : ?>
            <!-- Preview Table -->
            <div class="spw-card">
                <h2>
                    <span class="dashicons dashicons-editor-table"></span>
                    <?php esc_html_e( 'Conversion Preview', 'spw-converter' ); ?>
                </h2>

                <form id="spw-conversion-form">
                    <!-- Selection Bar -->
                    <div class="spw-selection-bar">
                        <label>
                            <input type="checkbox" id="spw-select-all" <?php echo $ready_count === 0 ? 'disabled' : ''; ?>>
                            <?php esc_html_e( 'Select All Ready Items', 'spw-converter' ); ?>
                        </label>
                        <div class="spw-selection-info">
                            <span class="spw-selected-badge">
                                <span id="spw-selected-count">0</span> <?php esc_html_e( 'selected', 'spw-converter' ); ?>
                            </span>
                        </div>
                    </div>

                    <table class="wp-list-table widefat fixed striped" id="spw-preview-table">
                        <thead>
                            <tr>
                                <th class="check-column" style="width: 40px;"></th>
                                <th class="column-location" style="width: 200px;"><?php esc_html_e( 'Location', 'spw-converter' ); ?></th>
                                <th class="column-original"><?php esc_html_e( 'Original Shortcode', 'spw-converter' ); ?></th>
                                <th class="column-converted"><?php esc_html_e( 'Converted HTML', 'spw-converter' ); ?></th>
                                <th class="column-status" style="width: 130px;"><?php esc_html_e( 'Status', 'spw-converter' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $previews as $index => $preview ) : ?>
                                <?php
                                $location   = $preview['location'];
                                $has_mapping = $preview['has_mapping'];
                                $converted  = $preview['converted'];
                                $error      = $preview['error'];
                                ?>
                                <tr class="spw-preview-row <?php echo $has_mapping ? 'spw-ready' : 'spw-unmapped'; ?>">
                                    <th scope="row" class="check-column">
                                        <?php if ( $has_mapping && ! $error ) : ?>
                                            <input type="checkbox"
                                                   class="spw-convert-checkbox"
                                                   name="convert[]"
                                                   value="<?php echo esc_attr( $index ); ?>"
                                                   data-item='<?php echo esc_attr( wp_json_encode( array(
                                                       'type'      => $location['type'],
                                                       'table'     => $location['table'],
                                                       'row_id'    => $location['row_id'],
                                                       'column'    => $location['column'],
                                                       'shortcode' => $location['shortcode'],
                                                   ) ) ); ?>'>
                                        <?php endif; ?>
                                    </th>
                                    <td class="column-location">
                                        <strong>
                                            <?php
                                            if ( ! empty( $location['post_title'] ) ) {
                                                echo esc_html( $location['post_title'] );
                                            } elseif ( ! empty( $location['option_name'] ) ) {
                                                echo esc_html( $location['option_name'] );
                                            } else {
                                                esc_html_e( 'Unknown', 'spw-converter' );
                                            }
                                            ?>
                                        </strong>
                                        <br>
                                        <span class="spw-location-meta">
                                            <?php echo esc_html( ucfirst( $location['type'] ) ); ?>
                                            <?php if ( ! empty( $location['post_type'] ) ) : ?>
                                                (<?php echo esc_html( $location['post_type'] ); ?>)
                                            <?php endif; ?>
                                        </span>
                                        <?php if ( ! empty( $location['edit_link'] ) ) : ?>
                                            <br>
                                            <a href="<?php echo esc_url( $location['edit_link'] ); ?>" target="_blank" class="spw-edit-link">
                                                <span class="dashicons dashicons-external" style="font-size: 12px; width: 12px; height: 12px;"></span>
                                                <?php esc_html_e( 'Edit', 'spw-converter' ); ?>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="column-original">
                                        <code class="spw-code-block"><?php echo esc_html( $location['shortcode'] ); ?></code>
                                    </td>
                                    <td class="column-converted">
                                        <?php if ( $converted ) : ?>
                                            <code class="spw-code-block spw-converted"><?php echo esc_html( $converted ); ?></code>
                                        <?php elseif ( $error ) : ?>
                                            <span class="spw-error" style="color: #721c24;"><?php echo esc_html( $error ); ?></span>
                                        <?php else : ?>
                                            <span class="spw-pending" style="color: #856404; font-style: italic;"><?php esc_html_e( 'Configure mapping first', 'spw-converter' ); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="column-status">
                                        <?php if ( $has_mapping && ! $error ) : ?>
                                            <span class="spw-status spw-status-ready">
                                                <span class="dashicons dashicons-yes-alt"></span>
                                                <?php esc_html_e( 'Ready', 'spw-converter' ); ?>
                                            </span>
                                        <?php elseif ( $error ) : ?>
                                            <span class="spw-status spw-status-error">
                                                <span class="dashicons dashicons-dismiss"></span>
                                                <?php esc_html_e( 'Error', 'spw-converter' ); ?>
                                            </span>
                                        <?php else : ?>
                                            <span class="spw-status spw-status-needs-mapping">
                                                <span class="dashicons dashicons-warning"></span>
                                                <?php esc_html_e( 'Needs Mapping', 'spw-converter' ); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Bottom Action Bar -->
                    <div class="spw-bottom-action-bar">
                        <div class="spw-action-info">
                            <div class="spw-icon">
                                <span class="dashicons dashicons-update"></span>
                            </div>
                            <div class="spw-action-text">
                                <h3><?php esc_html_e( 'Ready to Convert?', 'spw-converter' ); ?></h3>
                                <p id="spw-action-description">
                                    <?php if ( $ready_count > 0 ) : ?>
                                        <?php printf(
                                            esc_html__( 'Select items above and click Convert. %d items ready to convert.', 'spw-converter' ),
                                            $ready_count
                                        ); ?>
                                    <?php else : ?>
                                        <?php esc_html_e( 'No items ready. Configure mappings first.', 'spw-converter' ); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <div class="spw-action-buttons">
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-mappings' ) ); ?>" class="spw-btn spw-btn-secondary">
                                <span class="dashicons dashicons-admin-settings"></span>
                                <?php esc_html_e( 'Back to Mappings', 'spw-converter' ); ?>
                            </a>
                            <button type="submit" class="spw-btn spw-btn-primary" id="spw-run-conversion" disabled>
                                <span class="dashicons dashicons-update"></span>
                                <?php esc_html_e( 'Convert Selected', 'spw-converter' ); ?>
                                <span id="spw-btn-count">(0)</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- Conversion Progress Modal -->
        <div id="spw-conversion-modal" class="spw-modal" style="display: none;">
            <div class="spw-modal-content">
                <h3>
                    <span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span>
                    <?php esc_html_e( 'Converting Shortcodes', 'spw-converter' ); ?>
                </h3>
                <div class="spw-progress-container">
                    <div class="spw-progress-bar">
                        <div class="spw-progress-fill" id="spw-conversion-progress"></div>
                    </div>
                    <p class="spw-progress-status" id="spw-conversion-status">
                        <?php esc_html_e( 'Preparing conversion...', 'spw-converter' ); ?>
                    </p>
                </div>
                <div id="spw-conversion-result" style="display: none;">
                    <p class="spw-success-message"></p>
                    <p style="display: flex; gap: 10px; justify-content: center;">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-history' ) ); ?>" class="spw-btn spw-btn-primary">
                            <span class="dashicons dashicons-backup"></span>
                            <?php esc_html_e( 'View History', 'spw-converter' ); ?>
                        </a>
                        <button type="button" class="spw-btn spw-btn-secondary spw-modal-close-btn">
                            <?php esc_html_e( 'Close', 'spw-converter' ); ?>
                        </button>
                    </p>
                </div>
            </div>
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
    var $selectAll = $('#spw-select-all');
    var $checkboxes = $('.spw-convert-checkbox');
    var $convertBtn = $('#spw-run-conversion');
    var $selectedCount = $('#spw-selected-count');
    var $btnCount = $('#spw-btn-count');
    var $actionDesc = $('#spw-action-description');

    function updateSelection() {
        var count = $checkboxes.filter(':checked').length;
        $selectedCount.text(count);
        $btnCount.text('(' + count + ')');
        $convertBtn.prop('disabled', count === 0);

        // Update action description
        if (count > 0) {
            $actionDesc.text(count + ' item(s) selected. Click "Convert Selected" to apply changes.');
        } else {
            $actionDesc.text('Select items above and click Convert. <?php echo esc_js( $ready_count ); ?> items ready to convert.');
        }

        // Highlight selected rows
        $checkboxes.each(function() {
            $(this).closest('tr').toggleClass('selected', $(this).is(':checked'));
        });

        // Update select all checkbox state
        var allChecked = $checkboxes.length > 0 && $checkboxes.length === $checkboxes.filter(':checked').length;
        $selectAll.prop('checked', allChecked);
    }

    // Select all functionality
    $selectAll.on('change', function() {
        $checkboxes.prop('checked', $(this).is(':checked'));
        updateSelection();
    });

    // Individual checkbox change
    $checkboxes.on('change', function() {
        updateSelection();
    });

    // Row click to toggle selection
    $('.spw-preview-row').on('click', function(e) {
        if (!$(e.target).is('input, a, button')) {
            var $checkbox = $(this).find('.spw-convert-checkbox');
            if ($checkbox.length) {
                $checkbox.prop('checked', !$checkbox.is(':checked'));
                updateSelection();
            }
        }
    });

    // Form submission
    $('#spw-conversion-form').on('submit', function(e) {
        e.preventDefault();

        var items = [];
        $checkboxes.filter(':checked').each(function() {
            items.push(JSON.parse($(this).attr('data-item')));
        });

        if (items.length === 0) {
            alert('<?php esc_html_e( 'Please select at least one item to convert.', 'spw-converter' ); ?>');
            return;
        }

        // Disable button to prevent double-click
        $convertBtn.prop('disabled', true).html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Converting...');

        // Show modal
        $('#spw-conversion-modal').show();
        $('#spw-conversion-progress').css('width', '10%');
        $('#spw-conversion-status').text('Starting conversion...');
        $('#spw-conversion-result').hide();

        // Run conversion
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'spw_run_conversion',
                nonce: '<?php echo esc_js( wp_create_nonce( 'spw_admin_nonce' ) ); ?>',
                items: JSON.stringify(items)
            },
            success: function(response) {
                $('#spw-conversion-progress').css('width', '100%');

                if (response.success) {
                    // Get the count from results.succeeded
                    var convertedCount = 0;
                    if (response.data.results && response.data.results.succeeded !== undefined) {
                        convertedCount = response.data.results.succeeded;
                    } else if (response.data.converted !== undefined) {
                        convertedCount = response.data.converted;
                    }

                    $('#spw-conversion-status').hide();
                    $('#spw-conversion-result').show();
                    $('#spw-conversion-result .spw-success-message').html(
                        '<span class="dashicons dashicons-yes-alt" style="color: #28a745; font-size: 32px; display: block; margin-bottom: 15px;"></span>' +
                        '<strong style="font-size: 18px;">Conversion Complete!</strong><br>' +
                        '<span style="color: #6c757d;">Successfully converted ' + convertedCount + ' shortcode(s).</span>'
                    );

                    // Update the View History button to be more prominent
                    $('#spw-conversion-result').find('.spw-btn-primary').focus();

                    // Auto-redirect to history page after 2 seconds
                    setTimeout(function() {
                        window.location.href = '<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-history&converted=1' ) ); ?>';
                    }, 2000);
                } else {
                    var errorMsg = response.data && response.data.message ? response.data.message : 'Unknown error';

                    // Check if it's the "no convertible items" error - likely means already converted
                    if (errorMsg.indexOf('No convertible items') !== -1) {
                        errorMsg = 'These shortcodes may have already been converted. The preview was showing cached data. Please run a new scan to see current status.';
                    }

                    $('#spw-conversion-status').html(
                        '<span class="dashicons dashicons-warning" style="color: #ffc107; font-size: 20px; margin-right: 8px;"></span>' +
                        '<span style="color: #856404;">' + errorMsg + '</span>'
                    );

                    // Show button to go back
                    $('#spw-conversion-result').show().html(
                        '<p style="display: flex; gap: 10px; justify-content: center; margin-top: 20px;">' +
                        '<a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-scanner' ) ); ?>" class="spw-btn spw-btn-primary">' +
                        '<span class="dashicons dashicons-search"></span> Run New Scan</a>' +
                        '<button type="button" class="spw-btn spw-btn-secondary spw-modal-close-btn">Close</button>' +
                        '</p>'
                    );

                    // Re-bind close button
                    $('#spw-conversion-result .spw-modal-close-btn').on('click', function() {
                        $('#spw-conversion-modal').hide();
                        $convertBtn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Convert Selected <span id="spw-btn-count">(' + $checkboxes.filter(':checked').length + ')</span>');
                    });
                }
            },
            error: function(xhr, status, error) {
                $('#spw-conversion-status').html(
                    '<span class="dashicons dashicons-dismiss" style="color: #dc3545; font-size: 20px; margin-right: 8px;"></span>' +
                    '<span style="color: #721c24;">Connection error: ' + error + '. Please try again.</span>'
                );
                $convertBtn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Convert Selected <span id="spw-btn-count">(' + $checkboxes.filter(':checked').length + ')</span>');
            }
        });
    });

    // Close modal and redirect to history
    $('.spw-modal-close-btn').on('click', function() {
        $('#spw-conversion-modal').hide();
    });

    // Initialize count
    updateSelection();
});
</script>
