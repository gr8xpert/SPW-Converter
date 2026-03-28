<?php
/**
 * Dashboard admin page template.
 *
 * @package SPW_Converter
 * @var array $scan_results     Cached scan results.
 * @var array $mapping_stats    Mapping statistics.
 * @var array $conversion_stats Conversion statistics.
 * @var array $backup_stats     Backup statistics.
 */

defined( 'ABSPATH' ) || exit;

// Calculate workflow progress.
// If conversions exist, all previous steps are implicitly complete.
$has_conversions = $conversion_stats['total_converted'] > 0;
$has_scan_data   = ! empty( $scan_results ) && isset( $scan_results['summary']['total_found'] );
$has_shortcodes  = $has_scan_data && $scan_results['summary']['total_found'] > 0;
$all_mapped      = $has_scan_data && $scan_results['summary']['unmapped_count'] === 0;

// Step completion logic - conversions imply all previous steps were done
$step1_complete = $has_shortcodes || $has_conversions;
$step2_complete = ( $has_shortcodes && $all_mapped ) || $has_conversions;
$step3_complete = $has_conversions;

// Determine current step
if ( $has_conversions && ! $has_scan_data ) {
    // Conversions done, no active scan - show complete state
    $current_step = 4;
} elseif ( $has_conversions && $has_shortcodes ) {
    // Has conversions but also new scan data - ready for more conversions
    $current_step = $all_mapped ? 3 : 2;
} elseif ( $has_shortcodes && $all_mapped ) {
    // Scan done, all mapped, ready to convert
    $current_step = 3;
} elseif ( $has_shortcodes && ! $all_mapped ) {
    // Scan done, needs mapping
    $current_step = 2;
} else {
    // Fresh start
    $current_step = 1;
}

$settings   = get_option( 'spw_converter_settings', array() );
$ai_enabled = ! empty( $settings['ai_enabled'] );
?>

<div class="wrap spw-admin-wrap spw-dashboard-wrap">
    <div class="spw-dashboard-header">
        <h1>
            <span class="spw-logo">
                <span class="dashicons dashicons-update"></span>
            </span>
            <?php esc_html_e( 'SPW Converter', 'spw-converter' ); ?>
        </h1>
        <p class="spw-tagline"><?php esc_html_e( 'Convert legacy shortcodes to modern HTML5 format', 'spw-converter' ); ?></p>
    </div>

    <!-- Workflow Progress -->
    <div class="spw-workflow-progress">
        <div class="spw-workflow-steps">
            <!-- Step 1: Scan -->
            <div class="spw-workflow-step <?php echo $current_step === 1 ? 'current' : ''; ?> <?php echo $step1_complete ? 'complete' : ''; ?>">
                <div class="spw-step-number">
                    <?php if ( $step1_complete ) : ?>
                        <span class="dashicons dashicons-yes"></span>
                    <?php else : ?>
                        1
                    <?php endif; ?>
                </div>
                <div class="spw-step-content">
                    <h3><?php esc_html_e( 'Scan Database', 'spw-converter' ); ?></h3>
                    <p><?php esc_html_e( 'Find shortcodes in your content', 'spw-converter' ); ?></p>
                </div>
            </div>

            <div class="spw-step-connector <?php echo $step1_complete ? 'complete' : ''; ?>"></div>

            <!-- Step 2: Map -->
            <div class="spw-workflow-step <?php echo $current_step === 2 ? 'current' : ''; ?> <?php echo $step2_complete ? 'complete' : ''; ?>">
                <div class="spw-step-number">
                    <?php if ( $step2_complete ) : ?>
                        <span class="dashicons dashicons-yes"></span>
                    <?php else : ?>
                        2
                    <?php endif; ?>
                </div>
                <div class="spw-step-content">
                    <h3><?php esc_html_e( 'Configure Mappings', 'spw-converter' ); ?></h3>
                    <p><?php esc_html_e( 'Assign target templates', 'spw-converter' ); ?></p>
                </div>
            </div>

            <div class="spw-step-connector <?php echo $step2_complete ? 'complete' : ''; ?>"></div>

            <!-- Step 3: Convert -->
            <div class="spw-workflow-step <?php echo $current_step === 3 ? 'current' : ''; ?> <?php echo $step3_complete ? 'complete' : ''; ?>">
                <div class="spw-step-number">
                    <?php if ( $step3_complete ) : ?>
                        <span class="dashicons dashicons-yes"></span>
                    <?php else : ?>
                        3
                    <?php endif; ?>
                </div>
                <div class="spw-step-content">
                    <h3><?php esc_html_e( 'Preview & Convert', 'spw-converter' ); ?></h3>
                    <p><?php esc_html_e( 'Review and apply changes', 'spw-converter' ); ?></p>
                </div>
            </div>

            <div class="spw-step-connector <?php echo $step3_complete ? 'complete' : ''; ?>"></div>

            <!-- Step 4: Done -->
            <div class="spw-workflow-step <?php echo $current_step === 4 ? 'current complete' : ''; ?>">
                <div class="spw-step-number">
                    <?php if ( $step3_complete ) : ?>
                        <span class="dashicons dashicons-yes"></span>
                    <?php else : ?>
                        4
                    <?php endif; ?>
                </div>
                <div class="spw-step-content">
                    <h3><?php esc_html_e( 'Complete', 'spw-converter' ); ?></h3>
                    <p><?php esc_html_e( 'All shortcodes converted', 'spw-converter' ); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Current Step Action Card -->
    <div class="spw-current-action">
        <?php if ( $current_step === 1 ) : ?>
            <!-- Step 1: Need to scan -->
            <div class="spw-action-card spw-action-scan">
                <div class="spw-action-icon">
                    <span class="dashicons dashicons-search"></span>
                </div>
                <div class="spw-action-content">
                    <h2><?php esc_html_e( 'Start by Scanning Your Database', 'spw-converter' ); ?></h2>
                    <p><?php esc_html_e( 'The scanner will search your posts, pages, widgets, and settings for legacy shortcodes that need to be converted.', 'spw-converter' ); ?></p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-scanner' ) ); ?>" class="button button-primary button-hero">
                        <span class="dashicons dashicons-search"></span>
                        <?php esc_html_e( 'Run Database Scan', 'spw-converter' ); ?>
                    </a>
                </div>
            </div>

        <?php elseif ( $current_step === 2 ) : ?>
            <!-- Step 2: Need to configure mappings -->
            <div class="spw-action-card spw-action-map">
                <div class="spw-action-icon">
                    <span class="dashicons dashicons-admin-settings"></span>
                </div>
                <div class="spw-action-content">
                    <h2><?php esc_html_e( 'Configure Shortcode Mappings', 'spw-converter' ); ?></h2>
                    <p>
                        <?php
                        printf(
                            /* translators: %d: Number of unmapped shortcodes */
                            esc_html__( 'Found %d shortcode occurrences that need mapping. Assign each shortcode to a target template class.', 'spw-converter' ),
                            $scan_results['summary']['unmapped_count']
                        );
                        ?>
                    </p>
                    <?php if ( $ai_enabled ) : ?>
                        <p class="spw-ai-hint">
                            <span class="dashicons dashicons-lightbulb"></span>
                            <?php esc_html_e( 'AI suggestions are enabled - get automatic mapping recommendations!', 'spw-converter' ); ?>
                        </p>
                    <?php endif; ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-mappings' ) ); ?>" class="button button-primary button-hero">
                        <span class="dashicons dashicons-admin-settings"></span>
                        <?php esc_html_e( 'Configure Mappings', 'spw-converter' ); ?>
                    </a>
                </div>
            </div>

        <?php elseif ( $current_step === 3 ) : ?>
            <!-- Step 3: Ready to convert -->
            <div class="spw-action-card spw-action-convert">
                <div class="spw-action-icon">
                    <span class="dashicons dashicons-yes-alt"></span>
                </div>
                <div class="spw-action-content">
                    <h2><?php esc_html_e( 'Ready to Convert!', 'spw-converter' ); ?></h2>
                    <p><?php esc_html_e( 'All shortcodes are mapped. Preview the conversions and apply them when ready. A backup will be created automatically.', 'spw-converter' ); ?></p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-preview' ) ); ?>" class="button button-primary button-hero">
                        <span class="dashicons dashicons-visibility"></span>
                        <?php esc_html_e( 'Preview & Convert', 'spw-converter' ); ?>
                    </a>
                </div>
            </div>

        <?php else : ?>
            <!-- Step 4: Complete -->
            <div class="spw-action-card spw-action-complete">
                <div class="spw-action-icon">
                    <span class="dashicons dashicons-awards"></span>
                </div>
                <div class="spw-action-content">
                    <h2><?php esc_html_e( 'Conversions Complete!', 'spw-converter' ); ?></h2>
                    <p>
                        <?php
                        printf(
                            /* translators: %d: Number of converted items */
                            esc_html__( 'Successfully converted %d items. You can run another scan to check for any remaining shortcodes, or rollback changes from the History page.', 'spw-converter' ),
                            $conversion_stats['total_converted']
                        );
                        ?>
                    </p>
                    <div class="spw-action-buttons">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-scanner' ) ); ?>" class="button button-secondary">
                            <span class="dashicons dashicons-search"></span>
                            <?php esc_html_e( 'Run New Scan', 'spw-converter' ); ?>
                        </a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-history' ) ); ?>" class="button button-secondary">
                            <span class="dashicons dashicons-backup"></span>
                            <?php esc_html_e( 'View History', 'spw-converter' ); ?>
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Statistics Grid -->
    <div class="spw-stats-section">
        <h2><?php esc_html_e( 'Overview', 'spw-converter' ); ?></h2>
        <div class="spw-stats-grid">
            <!-- Scan Stats -->
            <div class="spw-stat-card">
                <div class="spw-stat-icon">
                    <span class="dashicons dashicons-search"></span>
                </div>
                <div class="spw-stat-content">
                    <?php if ( $has_scan_data ) : ?>
                        <div class="spw-stat-number"><?php echo esc_html( $scan_results['summary']['total_found'] ); ?></div>
                        <div class="spw-stat-label"><?php esc_html_e( 'Shortcodes Found', 'spw-converter' ); ?></div>
                        <div class="spw-stat-breakdown">
                            <span class="spw-badge spw-badge-listing"><?php echo esc_html( $scan_results['summary']['listing_count'] ); ?> Listing</span>
                            <span class="spw-badge spw-badge-search"><?php echo esc_html( $scan_results['summary']['search_count'] ); ?> Search</span>
                        </div>
                    <?php elseif ( $has_conversions ) : ?>
                        <div class="spw-stat-number spw-stat-success-text">
                            <span class="dashicons dashicons-yes-alt"></span>
                        </div>
                        <div class="spw-stat-label"><?php esc_html_e( 'Shortcodes Found', 'spw-converter' ); ?></div>
                        <div class="spw-stat-success">
                            <span class="dashicons dashicons-yes"></span>
                            <?php esc_html_e( 'All converted', 'spw-converter' ); ?>
                        </div>
                    <?php else : ?>
                        <div class="spw-stat-number">0</div>
                        <div class="spw-stat-label"><?php esc_html_e( 'Shortcodes Found', 'spw-converter' ); ?></div>
                        <div class="spw-stat-breakdown">
                            <span><?php esc_html_e( 'Run a scan to start', 'spw-converter' ); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Mapping Stats -->
            <div class="spw-stat-card">
                <div class="spw-stat-icon">
                    <span class="dashicons dashicons-admin-settings"></span>
                </div>
                <div class="spw-stat-content">
                    <div class="spw-stat-number"><?php echo esc_html( $mapping_stats['shortcode_mappings'] ); ?></div>
                    <div class="spw-stat-label"><?php esc_html_e( 'Mappings Configured', 'spw-converter' ); ?></div>
                    <?php if ( $scan_results && $scan_results['summary']['unmapped_count'] > 0 ) : ?>
                        <div class="spw-stat-warning">
                            <span class="dashicons dashicons-warning"></span>
                            <?php echo esc_html( $scan_results['summary']['unmapped_count'] ); ?> <?php esc_html_e( 'need mapping', 'spw-converter' ); ?>
                        </div>
                    <?php elseif ( $mapping_stats['shortcode_mappings'] > 0 ) : ?>
                        <div class="spw-stat-success">
                            <span class="dashicons dashicons-yes"></span>
                            <?php esc_html_e( 'All mapped', 'spw-converter' ); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Conversion Stats -->
            <div class="spw-stat-card">
                <div class="spw-stat-icon">
                    <span class="dashicons dashicons-update"></span>
                </div>
                <div class="spw-stat-content">
                    <div class="spw-stat-number"><?php echo esc_html( $conversion_stats['total_converted'] ); ?></div>
                    <div class="spw-stat-label"><?php esc_html_e( 'Items Converted', 'spw-converter' ); ?></div>
                    <div class="spw-stat-breakdown">
                        <span><?php echo esc_html( $conversion_stats['total_jobs'] ); ?> <?php esc_html_e( 'jobs', 'spw-converter' ); ?></span>
                        <?php if ( $conversion_stats['total_failed'] > 0 ) : ?>
                            <span class="spw-text-error"><?php echo esc_html( $conversion_stats['total_failed'] ); ?> <?php esc_html_e( 'failed', 'spw-converter' ); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Backup Stats -->
            <div class="spw-stat-card">
                <div class="spw-stat-icon">
                    <span class="dashicons dashicons-backup"></span>
                </div>
                <div class="spw-stat-content">
                    <div class="spw-stat-number"><?php echo esc_html( $backup_stats['total'] ); ?></div>
                    <div class="spw-stat-label"><?php esc_html_e( 'Backups Available', 'spw-converter' ); ?></div>
                    <div class="spw-stat-breakdown">
                        <span><?php echo esc_html( $backup_stats['total_rows'] ); ?> <?php esc_html_e( 'rows saved', 'spw-converter' ); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ( $scan_results && ! empty( $scan_results['shortcodes'] ) ) : ?>
    <!-- Shortcodes Table -->
    <div class="spw-section">
        <div class="spw-section-header">
            <h2><?php esc_html_e( 'Detected Shortcodes', 'spw-converter' ); ?></h2>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-mappings' ) ); ?>" class="button button-secondary">
                <?php esc_html_e( 'Manage Mappings', 'spw-converter' ); ?>
            </a>
        </div>
        <div class="spw-table-wrap">
            <table class="spw-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Shortcode', 'spw-converter' ); ?></th>
                        <th><?php esc_html_e( 'Type', 'spw-converter' ); ?></th>
                        <th><?php esc_html_e( 'Found', 'spw-converter' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'spw-converter' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $mapping_config = new SPW_Mapping_Config();
                    foreach ( $scan_results['shortcodes'] as $name => $data ) :
                        $has_mapping = $mapping_config->has_shortcode_mapping( $name );
                    ?>
                        <tr>
                            <td><code class="spw-shortcode-tag">[<?php echo esc_html( $name ); ?>]</code></td>
                            <td>
                                <span class="spw-badge spw-badge-<?php echo esc_attr( $data['type'] ); ?>">
                                    <?php echo esc_html( ucfirst( $data['type'] ) ); ?>
                                </span>
                            </td>
                            <td><strong><?php echo esc_html( $data['count'] ); ?></strong> <?php esc_html_e( 'occurrences', 'spw-converter' ); ?></td>
                            <td>
                                <?php if ( $has_mapping ) : ?>
                                    <span class="spw-status-badge spw-status-ready">
                                        <span class="dashicons dashicons-yes-alt"></span>
                                        <?php esc_html_e( 'Mapped', 'spw-converter' ); ?>
                                    </span>
                                <?php else : ?>
                                    <span class="spw-status-badge spw-status-pending">
                                        <span class="dashicons dashicons-warning"></span>
                                        <?php esc_html_e( 'Needs Mapping', 'spw-converter' ); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- AI Feature Promo (if not enabled) -->
    <?php if ( ! $ai_enabled ) : ?>
    <div class="spw-promo-card">
        <div class="spw-promo-icon">
            <span class="dashicons dashicons-superhero"></span>
        </div>
        <div class="spw-promo-content">
            <h3><?php esc_html_e( 'Enable AI-Powered Suggestions', 'spw-converter' ); ?></h3>
            <p><?php esc_html_e( 'Let AI help you map shortcodes to templates automatically. Get intelligent suggestions based on shortcode names and patterns.', 'spw-converter' ); ?></p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-settings' ) ); ?>" class="button button-secondary">
                <span class="dashicons dashicons-admin-generic"></span>
                <?php esc_html_e( 'Enable in Settings', 'spw-converter' ); ?>
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>
