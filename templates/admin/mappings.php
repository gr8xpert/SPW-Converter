<?php
/**
 * Mappings admin page template.
 *
 * @package SPW_Converter
 * @var array       $shortcode_mappings Current shortcode mappings.
 * @var array       $parameter_mappings Current parameter mappings.
 * @var array       $listing_templates  Available listing templates.
 * @var array       $search_templates   Available search templates.
 * @var array|false $scan_results       Cached scan results.
 */

defined( 'ABSPATH' ) || exit;

// Check if all shortcodes are mapped
$all_mapped = true;
$listing_count = 0;
$search_count = 0;
$unmapped_count = 0;

if ( $scan_results && ! empty( $scan_results['shortcodes'] ) ) {
    foreach ( $scan_results['shortcodes'] as $name => $data ) {
        $has_mapping = isset( $shortcode_mappings[ $name ] ) && ! empty( $shortcode_mappings[ $name ]['target_class'] );
        if ( ! $has_mapping ) {
            $all_mapped = false;
            $unmapped_count++;
        }
        if ( 'listing' === $data['type'] ) {
            $listing_count++;
        } else {
            $search_count++;
        }
    }
}

$settings   = get_option( 'spw_converter_settings', array() );
$ai_enabled = ! empty( $settings['ai_enabled'] ) && ! empty( $settings['openrouter_api_key'] );
?>

<div class="wrap spw-admin-wrap">
    <!-- Page Header with Step Indicator -->
    <div class="spw-page-header-with-steps">
        <div class="spw-page-title">
            <h1>
                <span class="dashicons dashicons-admin-settings"></span>
                <?php esc_html_e( 'Configure Mappings', 'spw-converter' ); ?>
            </h1>
            <p class="spw-page-description">
                <?php esc_html_e( 'Assign each shortcode to a target template class for conversion.', 'spw-converter' ); ?>
            </p>
        </div>
        <div class="spw-mini-steps">
            <span class="spw-mini-step complete">
                <span class="spw-mini-step-num"><span class="dashicons dashicons-yes"></span></span>
                <?php esc_html_e( 'Scan', 'spw-converter' ); ?>
            </span>
            <span class="spw-mini-step-arrow">&rarr;</span>
            <span class="spw-mini-step active">
                <span class="spw-mini-step-num">2</span>
                <?php esc_html_e( 'Map', 'spw-converter' ); ?>
            </span>
            <span class="spw-mini-step-arrow">&rarr;</span>
            <span class="spw-mini-step <?php echo $all_mapped ? '' : 'disabled'; ?>">
                <span class="spw-mini-step-num">3</span>
                <?php esc_html_e( 'Convert', 'spw-converter' ); ?>
            </span>
        </div>
    </div>

    <?php if ( $scan_results && ! empty( $scan_results['shortcodes'] ) ) : ?>
    <!-- Progress Summary -->
    <div class="spw-mapping-progress">
        <div class="spw-progress-stats">
            <div class="spw-progress-stat">
                <span class="spw-progress-number"><?php echo esc_html( count( $scan_results['shortcodes'] ) ); ?></span>
                <span class="spw-progress-label"><?php esc_html_e( 'Total Shortcodes', 'spw-converter' ); ?></span>
            </div>
            <div class="spw-progress-stat spw-stat-success">
                <span class="spw-progress-number"><?php echo esc_html( count( $scan_results['shortcodes'] ) - $unmapped_count ); ?></span>
                <span class="spw-progress-label"><?php esc_html_e( 'Mapped', 'spw-converter' ); ?></span>
            </div>
            <div class="spw-progress-stat <?php echo $unmapped_count > 0 ? 'spw-stat-warning' : 'spw-stat-success'; ?>">
                <span class="spw-progress-number"><?php echo esc_html( $unmapped_count ); ?></span>
                <span class="spw-progress-label"><?php esc_html_e( 'Remaining', 'spw-converter' ); ?></span>
            </div>
        </div>
        <?php if ( $all_mapped ) : ?>
        <div class="spw-progress-message spw-success-message">
            <span class="dashicons dashicons-yes-alt"></span>
            <?php esc_html_e( 'All shortcodes are mapped! Ready to convert.', 'spw-converter' ); ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="spw-mappings">
        <!-- Tabs -->
        <nav class="nav-tab-wrapper spw-nav-tabs">
            <a href="#shortcode-mappings" class="nav-tab nav-tab-active" data-tab="shortcode-mappings">
                <span class="dashicons dashicons-shortcode"></span>
                <?php esc_html_e( 'Shortcode Mappings', 'spw-converter' ); ?>
            </a>
            <a href="#parameter-mappings" class="nav-tab" data-tab="parameter-mappings">
                <span class="dashicons dashicons-list-view"></span>
                <?php esc_html_e( 'Parameter Mappings', 'spw-converter' ); ?>
            </a>
            <a href="#import-export" class="nav-tab" data-tab="import-export">
                <span class="dashicons dashicons-download"></span>
                <?php esc_html_e( 'Import / Export', 'spw-converter' ); ?>
            </a>
        </nav>

        <!-- Shortcode Mappings Tab -->
        <div id="shortcode-mappings" class="spw-tab-content spw-active">
            <?php if ( $scan_results && ! empty( $scan_results['shortcodes'] ) ) : ?>
            <form method="post" action="" id="spw-mappings-form">
                <?php wp_nonce_field( 'spw_save_mappings' ); ?>

                <!-- Listing Shortcodes -->
                <?php if ( $listing_count > 0 ) : ?>
                <div class="spw-card spw-mapping-card">
                    <div class="spw-card-header spw-card-header-listing">
                        <span class="spw-badge spw-badge-listing"><?php esc_html_e( 'LISTING', 'spw-converter' ); ?></span>
                        <h2><?php esc_html_e( 'Listing Shortcodes', 'spw-converter' ); ?></h2>
                        <span class="spw-count"><?php echo esc_html( $listing_count ); ?> <?php esc_html_e( 'shortcodes', 'spw-converter' ); ?></span>
                    </div>
                    <div class="spw-table-wrap">
                        <table class="spw-table spw-mapping-table">
                            <thead>
                                <tr>
                                    <th class="column-shortcode"><?php esc_html_e( 'Shortcode', 'spw-converter' ); ?></th>
                                    <th class="column-count"><?php esc_html_e( 'Found', 'spw-converter' ); ?></th>
                                    <th class="column-template"><?php esc_html_e( 'Assign Template', 'spw-converter' ); ?></th>
                                    <th class="column-status"><?php esc_html_e( 'Status', 'spw-converter' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                foreach ( $scan_results['shortcodes'] as $name => $data ) :
                                    if ( 'listing' !== $data['type'] ) continue;
                                    $current_mapping = $shortcode_mappings[ $name ] ?? null;
                                    $is_mapped = ! empty( $current_mapping['target_class'] );
                                ?>
                                    <tr class="<?php echo $is_mapped ? 'spw-row-mapped' : 'spw-row-unmapped'; ?>">
                                        <td>
                                            <code class="spw-shortcode-tag">[<?php echo esc_html( $name ); ?>]</code>
                                        </td>
                                        <td>
                                            <strong><?php echo esc_html( $data['count'] ); ?></strong>
                                        </td>
                                        <td>
                                            <select name="shortcode_mappings[<?php echo esc_attr( $name ); ?>][target_class]" class="spw-template-select">
                                                <option value=""><?php esc_html_e( '-- Select Template --', 'spw-converter' ); ?></option>
                                                <?php foreach ( $listing_templates as $class => $description ) : ?>
                                                    <option value="<?php echo esc_attr( $class ); ?>"
                                                        <?php selected( $current_mapping['target_class'] ?? '', $class ); ?>>
                                                        <?php echo esc_html( $class . ' - ' . $description ); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="hidden" name="shortcode_mappings[<?php echo esc_attr( $name ); ?>][shortcode_type]" value="listing">
                                        </td>
                                        <td>
                                            <?php if ( $is_mapped ) : ?>
                                                <span class="spw-status-badge spw-status-ready">
                                                    <span class="dashicons dashicons-yes-alt"></span>
                                                    <?php esc_html_e( 'Mapped', 'spw-converter' ); ?>
                                                </span>
                                            <?php else : ?>
                                                <span class="spw-status-badge spw-status-pending">
                                                    <span class="dashicons dashicons-warning"></span>
                                                    <?php esc_html_e( 'Pending', 'spw-converter' ); ?>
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

                <!-- Search Shortcodes -->
                <?php if ( $search_count > 0 ) : ?>
                <div class="spw-card spw-mapping-card">
                    <div class="spw-card-header spw-card-header-search">
                        <span class="spw-badge spw-badge-search"><?php esc_html_e( 'SEARCH', 'spw-converter' ); ?></span>
                        <h2><?php esc_html_e( 'Search Shortcodes', 'spw-converter' ); ?></h2>
                        <span class="spw-count"><?php echo esc_html( $search_count ); ?> <?php esc_html_e( 'shortcodes', 'spw-converter' ); ?></span>
                    </div>
                    <div class="spw-table-wrap">
                        <table class="spw-table spw-mapping-table">
                            <thead>
                                <tr>
                                    <th class="column-shortcode"><?php esc_html_e( 'Shortcode', 'spw-converter' ); ?></th>
                                    <th class="column-count"><?php esc_html_e( 'Found', 'spw-converter' ); ?></th>
                                    <th class="column-template"><?php esc_html_e( 'Assign Template', 'spw-converter' ); ?></th>
                                    <th class="column-status"><?php esc_html_e( 'Status', 'spw-converter' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                foreach ( $scan_results['shortcodes'] as $name => $data ) :
                                    if ( 'search' !== $data['type'] ) continue;
                                    $current_mapping = $shortcode_mappings[ $name ] ?? null;
                                    $is_mapped = ! empty( $current_mapping['target_class'] );
                                ?>
                                    <tr class="<?php echo $is_mapped ? 'spw-row-mapped' : 'spw-row-unmapped'; ?>">
                                        <td>
                                            <code class="spw-shortcode-tag">[<?php echo esc_html( $name ); ?>]</code>
                                        </td>
                                        <td>
                                            <strong><?php echo esc_html( $data['count'] ); ?></strong>
                                        </td>
                                        <td>
                                            <select name="shortcode_mappings[<?php echo esc_attr( $name ); ?>][target_class]" class="spw-template-select">
                                                <option value=""><?php esc_html_e( '-- Select Template --', 'spw-converter' ); ?></option>
                                                <?php foreach ( $search_templates as $class => $description ) : ?>
                                                    <option value="<?php echo esc_attr( $class ); ?>"
                                                        <?php selected( $current_mapping['target_class'] ?? '', $class ); ?>>
                                                        <?php echo esc_html( $class . ' - ' . $description ); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="hidden" name="shortcode_mappings[<?php echo esc_attr( $name ); ?>][shortcode_type]" value="search">
                                        </td>
                                        <td>
                                            <?php if ( $is_mapped ) : ?>
                                                <span class="spw-status-badge spw-status-ready">
                                                    <span class="dashicons dashicons-yes-alt"></span>
                                                    <?php esc_html_e( 'Mapped', 'spw-converter' ); ?>
                                                </span>
                                            <?php else : ?>
                                                <span class="spw-status-badge spw-status-pending">
                                                    <span class="dashicons dashicons-warning"></span>
                                                    <?php esc_html_e( 'Pending', 'spw-converter' ); ?>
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

                <!-- Save Button -->
                <div class="spw-form-actions">
                    <button type="submit" name="spw_save_mappings" class="button button-primary button-hero">
                        <span class="dashicons dashicons-saved"></span>
                        <?php esc_html_e( 'Save Mappings', 'spw-converter' ); ?>
                    </button>
                </div>

                <!-- Next Step CTA -->
                <div class="spw-next-step-cta <?php echo $all_mapped ? '' : 'spw-cta-disabled'; ?>">
                    <div class="spw-cta-content">
                        <span class="spw-cta-icon">
                            <span class="dashicons dashicons-arrow-right-alt"></span>
                        </span>
                        <div class="spw-cta-text">
                            <h3><?php esc_html_e( 'Next Step: Preview & Convert', 'spw-converter' ); ?></h3>
                            <p>
                                <?php if ( $all_mapped ) : ?>
                                    <?php esc_html_e( 'Review the proposed changes and apply conversions.', 'spw-converter' ); ?>
                                <?php else : ?>
                                    <?php esc_html_e( 'Configure all mappings above to proceed.', 'spw-converter' ); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <?php if ( $all_mapped ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-preview' ) ); ?>" class="button button-primary button-hero">
                        <?php esc_html_e( 'Preview & Convert', 'spw-converter' ); ?>
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                    </a>
                    <?php else : ?>
                    <button type="button" class="button button-secondary button-hero" disabled>
                        <?php esc_html_e( 'Preview & Convert', 'spw-converter' ); ?>
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                    </button>
                    <?php endif; ?>
                </div>
            </form>

            <?php else : ?>
            <!-- No Scan Results -->
            <div class="spw-card spw-empty-state">
                <div class="spw-empty-icon">
                    <span class="dashicons dashicons-search"></span>
                </div>
                <h2><?php esc_html_e( 'No Shortcodes Found', 'spw-converter' ); ?></h2>
                <p><?php esc_html_e( 'Run a database scan first to find shortcodes that need mapping.', 'spw-converter' ); ?></p>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-scanner' ) ); ?>" class="button button-primary button-hero">
                    <span class="dashicons dashicons-search"></span>
                    <?php esc_html_e( 'Go to Scanner', 'spw-converter' ); ?>
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Parameter Mappings Tab -->
        <div id="parameter-mappings" class="spw-tab-content">
            <div class="spw-card">
                <div class="spw-card-header">
                    <span class="dashicons dashicons-editor-code"></span>
                    <h2><?php esc_html_e( 'Parameter to Data Attribute Mappings', 'spw-converter' ); ?></h2>
                </div>
                <p class="spw-card-description">
                    <?php esc_html_e( 'These pre-configured mappings define how shortcode parameters are converted to HTML data attributes. These are automatically applied during conversion.', 'spw-converter' ); ?>
                </p>

                <div class="spw-table-wrap">
                    <table class="spw-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Parameter', 'spw-converter' ); ?></th>
                                <th><?php esc_html_e( 'Data Attribute', 'spw-converter' ); ?></th>
                                <th><?php esc_html_e( 'Type', 'spw-converter' ); ?></th>
                                <th><?php esc_html_e( 'Transform', 'spw-converter' ); ?></th>
                                <th><?php esc_html_e( 'Status', 'spw-converter' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $parameter_mappings as $name => $mapping ) : ?>
                                <tr>
                                    <td><code class="spw-shortcode-tag"><?php echo esc_html( $name ); ?></code></td>
                                    <td><code class="spw-attr-tag"><?php echo esc_html( $mapping['data_attribute'] ); ?></code></td>
                                    <td><span class="spw-type-badge"><?php echo esc_html( $mapping['value_type'] ); ?></span></td>
                                    <td><span class="spw-transform-badge"><?php echo esc_html( $mapping['transform_rule'] ); ?></span></td>
                                    <td>
                                        <?php if ( $mapping['is_active'] ) : ?>
                                            <span class="spw-status-badge spw-status-ready">
                                                <span class="dashicons dashicons-yes-alt"></span>
                                                <?php esc_html_e( 'Active', 'spw-converter' ); ?>
                                            </span>
                                        <?php else : ?>
                                            <span class="spw-status-badge spw-status-error">
                                                <?php esc_html_e( 'Inactive', 'spw-converter' ); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Import/Export Tab -->
        <div id="import-export" class="spw-tab-content">
            <div class="spw-import-export-grid">
                <div class="spw-card">
                    <div class="spw-card-header">
                        <span class="dashicons dashicons-download"></span>
                        <h2><?php esc_html_e( 'Export Mappings', 'spw-converter' ); ?></h2>
                    </div>
                    <p>
                        <?php esc_html_e( 'Export your current mappings as a JSON file for backup or to use on another site.', 'spw-converter' ); ?>
                    </p>
                    <button type="button" class="button button-secondary" id="spw-export-mappings">
                        <span class="dashicons dashicons-download"></span>
                        <?php esc_html_e( 'Export Mappings', 'spw-converter' ); ?>
                    </button>
                </div>

                <div class="spw-card">
                    <div class="spw-card-header">
                        <span class="dashicons dashicons-upload"></span>
                        <h2><?php esc_html_e( 'Import Mappings', 'spw-converter' ); ?></h2>
                    </div>
                    <form id="spw-import-form">
                        <p>
                            <textarea id="spw-import-json" rows="8" class="large-text code" placeholder="<?php esc_attr_e( 'Paste JSON here...', 'spw-converter' ); ?>"></textarea>
                        </p>
                        <p>
                            <label class="spw-checkbox-inline">
                                <input type="checkbox" name="overwrite" value="1">
                                <?php esc_html_e( 'Overwrite existing mappings', 'spw-converter' ); ?>
                            </label>
                        </p>
                        <button type="submit" class="button button-primary" id="spw-import-mappings">
                            <span class="dashicons dashicons-upload"></span>
                            <?php esc_html_e( 'Import Mappings', 'spw-converter' ); ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Page Header */
.spw-page-header-with-steps {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 20px;
}

.spw-page-title h1 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
}

.spw-page-title h1 .dashicons {
    color: var(--spw-primary);
}

.spw-page-description {
    margin: 6px 0 0;
    color: var(--spw-text-light);
}

/* Mini Steps */
.spw-mini-steps {
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--spw-bg-white);
    padding: 12px 20px;
    border-radius: var(--spw-radius);
    border: 1px solid var(--spw-border-light);
}

.spw-mini-step {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: var(--spw-text-light);
}

.spw-mini-step.active {
    color: var(--spw-primary);
    font-weight: 600;
}

.spw-mini-step.complete {
    color: var(--spw-success);
}

.spw-mini-step.disabled {
    opacity: 0.5;
}

.spw-mini-step-num {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: var(--spw-bg-light);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 600;
}

.spw-mini-step.active .spw-mini-step-num {
    background: var(--spw-primary);
    color: white;
}

.spw-mini-step.complete .spw-mini-step-num {
    background: var(--spw-success);
    color: white;
}

.spw-mini-step.complete .spw-mini-step-num .dashicons {
    font-size: 14px;
    width: 14px;
    height: 14px;
}

.spw-mini-step-arrow {
    color: var(--spw-border);
}

/* Mapping Progress */
.spw-mapping-progress {
    background: var(--spw-bg-white);
    border: 1px solid var(--spw-border-light);
    border-radius: var(--spw-radius);
    padding: 20px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}

.spw-progress-stats {
    display: flex;
    gap: 32px;
}

.spw-progress-stat {
    text-align: center;
}

.spw-progress-number {
    display: block;
    font-size: 28px;
    font-weight: 700;
    color: var(--spw-text);
}

.spw-progress-label {
    font-size: 12px;
    color: var(--spw-text-light);
    text-transform: uppercase;
}

.spw-stat-success .spw-progress-number {
    color: var(--spw-success);
}

.spw-stat-warning .spw-progress-number {
    color: var(--spw-warning);
}

.spw-progress-message {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    border-radius: var(--spw-radius-sm);
    font-size: 14px;
}

.spw-success-message {
    background: var(--spw-success-light);
    color: var(--spw-success);
}

/* Nav Tabs */
.spw-nav-tabs .nav-tab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.spw-nav-tabs .nav-tab .dashicons {
    font-size: 16px;
    width: 16px;
    height: 16px;
}

/* Mapping Card Headers */
.spw-card-header-listing {
    background: #e7f5ff !important;
}

.spw-card-header-search {
    background: #f3f0ff !important;
}

.spw-card-header .spw-count {
    margin-left: auto;
    color: var(--spw-text-light);
    font-size: 13px;
    font-weight: normal;
}

/* Mapping Table */
.spw-mapping-table .column-shortcode {
    width: 200px;
}

.spw-mapping-table .column-count {
    width: 80px;
    text-align: center;
}

.spw-mapping-table .column-template {
    width: auto;
}

.spw-mapping-table .column-status {
    width: 120px;
}

.spw-row-unmapped {
    background: #fffaf0;
}

.spw-template-select {
    width: 100%;
    max-width: 400px;
    padding: 8px 12px;
    border-radius: var(--spw-radius-sm);
}

/* Form Actions */
.spw-form-actions {
    margin: 24px 0;
}

.spw-form-actions .button-hero {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

/* Next Step CTA */
.spw-next-step-cta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px;
    background: linear-gradient(135deg, var(--spw-primary-light) 0%, #dbe4ff 100%);
    border-radius: var(--spw-radius);
    border: 1px solid var(--spw-primary);
}

.spw-next-step-cta.spw-cta-disabled {
    background: var(--spw-bg-light);
    border-color: var(--spw-border);
}

.spw-cta-content {
    display: flex;
    align-items: center;
    gap: 16px;
}

.spw-cta-icon {
    width: 48px;
    height: 48px;
    background: var(--spw-primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.spw-cta-disabled .spw-cta-icon {
    background: var(--spw-border);
}

.spw-cta-icon .dashicons {
    color: white;
    font-size: 24px;
    width: 24px;
    height: 24px;
}

.spw-cta-text h3 {
    margin: 0;
    font-size: 16px;
    color: var(--spw-text);
}

.spw-cta-text p {
    margin: 4px 0 0;
    color: var(--spw-text-light);
    font-size: 13px;
}

.spw-next-step-cta .button-hero {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

/* Empty State */
.spw-empty-state {
    text-align: center;
    padding: 60px 40px;
}

.spw-empty-icon {
    width: 80px;
    height: 80px;
    margin: 0 auto 20px;
    background: var(--spw-bg-light);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.spw-empty-icon .dashicons {
    font-size: 40px;
    width: 40px;
    height: 40px;
    color: var(--spw-text-light);
}

.spw-empty-state h2 {
    margin: 0 0 10px;
    border: none;
    padding: 0;
}

.spw-empty-state p {
    margin: 0 0 20px;
    color: var(--spw-text-light);
}

/* Parameter Mappings */
.spw-card-description {
    color: var(--spw-text-light);
    margin: 0 0 20px;
}

.spw-attr-tag {
    background: #e7f5ff;
    color: #1c7ed6;
    padding: 4px 8px;
    border-radius: 4px;
}

.spw-type-badge,
.spw-transform-badge {
    display: inline-block;
    padding: 3px 8px;
    background: var(--spw-bg-light);
    border-radius: 4px;
    font-size: 11px;
    color: var(--spw-text-light);
}

/* Import Export Grid */
.spw-import-export-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 24px;
}

.spw-checkbox-inline {
    display: flex;
    align-items: center;
    gap: 6px;
}

@media (max-width: 782px) {
    .spw-page-header-with-steps {
        flex-direction: column;
    }

    .spw-mapping-progress {
        flex-direction: column;
        text-align: center;
    }

    .spw-next-step-cta {
        flex-direction: column;
        text-align: center;
        gap: 20px;
    }

    .spw-cta-content {
        flex-direction: column;
    }

    .spw-import-export-grid {
        grid-template-columns: 1fr;
    }
}
</style>
