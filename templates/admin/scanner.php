<?php
/**
 * Scanner admin page template.
 *
 * @package SPW_Converter
 * @var array|false $scan_results       Cached scan results.
 * @var array       $listing_shortcodes Known listing shortcodes.
 * @var array       $search_shortcodes  Known search shortcodes.
 */

defined( 'ABSPATH' ) || exit;

$has_results   = $scan_results && ! empty( $scan_results['shortcodes'] );
$has_unmapped  = $has_results && $scan_results['summary']['unmapped_count'] > 0;
?>

<div class="wrap spw-admin-wrap">
    <!-- Page Header with Step Indicator -->
    <div class="spw-page-header-with-steps">
        <div class="spw-page-title">
            <h1>
                <span class="dashicons dashicons-search"></span>
                <?php esc_html_e( 'Database Scanner', 'spw-converter' ); ?>
            </h1>
            <p class="spw-page-description">
                <?php esc_html_e( 'Scan your WordPress database to find all legacy shortcodes that need conversion.', 'spw-converter' ); ?>
            </p>
        </div>
        <div class="spw-mini-steps">
            <span class="spw-mini-step active">
                <span class="spw-mini-step-num">1</span>
                <?php esc_html_e( 'Scan', 'spw-converter' ); ?>
            </span>
            <span class="spw-mini-step-arrow">&rarr;</span>
            <span class="spw-mini-step <?php echo $has_results ? '' : 'disabled'; ?>">
                <span class="spw-mini-step-num">2</span>
                <?php esc_html_e( 'Map', 'spw-converter' ); ?>
            </span>
            <span class="spw-mini-step-arrow">&rarr;</span>
            <span class="spw-mini-step disabled">
                <span class="spw-mini-step-num">3</span>
                <?php esc_html_e( 'Convert', 'spw-converter' ); ?>
            </span>
        </div>
    </div>

    <div class="spw-scanner">
        <!-- Scan Options -->
        <div class="spw-card">
            <div class="spw-card-header">
                <span class="dashicons dashicons-admin-generic"></span>
                <h2><?php esc_html_e( 'Scan Options', 'spw-converter' ); ?></h2>
            </div>

            <form id="spw-scan-form">
                <div class="spw-scan-options">
                    <label class="spw-checkbox-card">
                        <input type="checkbox" name="scan_posts" value="1" checked>
                        <span class="spw-checkbox-content">
                            <span class="dashicons dashicons-admin-post"></span>
                            <span class="spw-checkbox-title"><?php esc_html_e( 'Posts & Pages', 'spw-converter' ); ?></span>
                            <span class="spw-checkbox-desc"><?php esc_html_e( 'Post content, page content', 'spw-converter' ); ?></span>
                        </span>
                    </label>

                    <label class="spw-checkbox-card">
                        <input type="checkbox" name="scan_postmeta" value="1" checked>
                        <span class="spw-checkbox-content">
                            <span class="dashicons dashicons-database"></span>
                            <span class="spw-checkbox-title"><?php esc_html_e( 'Post Meta', 'spw-converter' ); ?></span>
                            <span class="spw-checkbox-desc"><?php esc_html_e( 'Custom fields, page builder data', 'spw-converter' ); ?></span>
                        </span>
                    </label>

                    <label class="spw-checkbox-card">
                        <input type="checkbox" name="scan_options" value="1" checked>
                        <span class="spw-checkbox-content">
                            <span class="dashicons dashicons-admin-settings"></span>
                            <span class="spw-checkbox-title"><?php esc_html_e( 'Site Options', 'spw-converter' ); ?></span>
                            <span class="spw-checkbox-desc"><?php esc_html_e( 'Widgets, theme settings', 'spw-converter' ); ?></span>
                        </span>
                    </label>
                </div>

                <div class="spw-scan-action">
                    <button type="submit" class="button button-primary button-hero" id="spw-run-scan">
                        <span class="dashicons dashicons-search"></span>
                        <?php esc_html_e( 'Run Database Scan', 'spw-converter' ); ?>
                    </button>
                </div>
            </form>

            <div id="spw-scan-progress" class="spw-progress-container" style="display: none;">
                <div class="spw-progress-bar">
                    <div class="spw-progress-fill"></div>
                </div>
                <p class="spw-progress-status"><?php esc_html_e( 'Scanning...', 'spw-converter' ); ?></p>
            </div>
        </div>

        <!-- Results -->
        <?php if ( $has_results ) : ?>
        <div class="spw-card spw-results-card" id="spw-scan-results">
            <div class="spw-card-header">
                <span class="dashicons dashicons-yes-alt"></span>
                <h2><?php esc_html_e( 'Scan Results', 'spw-converter' ); ?></h2>
                <span class="spw-scan-time-badge">
                    <?php
                    printf(
                        esc_html__( 'Completed in %ss', 'spw-converter' ),
                        number_format( $scan_results['scan_time'], 2 )
                    );
                    ?>
                </span>
            </div>

            <div class="spw-results-summary">
                <div class="spw-result-stat spw-result-primary">
                    <span class="spw-result-number"><?php echo esc_html( $scan_results['summary']['total_found'] ); ?></span>
                    <span class="spw-result-label"><?php esc_html_e( 'Total Found', 'spw-converter' ); ?></span>
                </div>
                <div class="spw-result-stat">
                    <span class="spw-result-number"><?php echo esc_html( $scan_results['summary']['unique_shortcodes'] ); ?></span>
                    <span class="spw-result-label"><?php esc_html_e( 'Unique Types', 'spw-converter' ); ?></span>
                </div>
                <div class="spw-result-stat">
                    <span class="spw-result-number spw-result-listing"><?php echo esc_html( $scan_results['summary']['listing_count'] ); ?></span>
                    <span class="spw-result-label"><?php esc_html_e( 'Listing', 'spw-converter' ); ?></span>
                </div>
                <div class="spw-result-stat">
                    <span class="spw-result-number spw-result-search"><?php echo esc_html( $scan_results['summary']['search_count'] ); ?></span>
                    <span class="spw-result-label"><?php esc_html_e( 'Search', 'spw-converter' ); ?></span>
                </div>
            </div>

            <?php if ( ! empty( $scan_results['debug'] ) ) : ?>
            <p class="spw-scan-debug">
                <span class="dashicons dashicons-info-outline"></span>
                <?php
                printf(
                    esc_html__( 'Scanned: %d posts, %d meta entries, %d options', 'spw-converter' ),
                    $scan_results['debug']['posts_checked'] ?? 0,
                    $scan_results['debug']['postmeta_checked'] ?? 0,
                    $scan_results['debug']['options_checked'] ?? 0
                );
                ?>
            </p>
            <?php endif; ?>

            <div class="spw-table-wrap">
                <table class="spw-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Shortcode', 'spw-converter' ); ?></th>
                            <th><?php esc_html_e( 'Type', 'spw-converter' ); ?></th>
                            <th><?php esc_html_e( 'Found', 'spw-converter' ); ?></th>
                            <th><?php esc_html_e( 'Variations', 'spw-converter' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'spw-converter' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $scan_results['shortcodes'] as $name => $data ) : ?>
                            <tr>
                                <td><code class="spw-shortcode-tag">[<?php echo esc_html( $name ); ?>]</code></td>
                                <td>
                                    <span class="spw-badge spw-badge-<?php echo esc_attr( $data['type'] ); ?>">
                                        <?php echo esc_html( ucfirst( $data['type'] ) ); ?>
                                    </span>
                                </td>
                                <td><strong><?php echo esc_html( $data['count'] ); ?></strong></td>
                                <td><?php echo esc_html( count( $data['variations'] ) ); ?></td>
                                <td>
                                    <button type="button" class="button button-small spw-view-details" data-shortcode="<?php echo esc_attr( $name ); ?>">
                                        <?php esc_html_e( 'View Details', 'spw-converter' ); ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Next Step CTA -->
            <div class="spw-next-step-cta">
                <div class="spw-cta-content">
                    <span class="spw-cta-icon">
                        <span class="dashicons dashicons-arrow-right-alt"></span>
                    </span>
                    <div class="spw-cta-text">
                        <h3><?php esc_html_e( 'Next Step: Configure Mappings', 'spw-converter' ); ?></h3>
                        <p><?php esc_html_e( 'Assign each shortcode to a target template class.', 'spw-converter' ); ?></p>
                    </div>
                </div>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter-mappings' ) ); ?>" class="button button-primary button-hero">
                    <?php esc_html_e( 'Configure Mappings', 'spw-converter' ); ?>
                    <span class="dashicons dashicons-arrow-right-alt2"></span>
                </a>
            </div>
        </div>

        <!-- Pass scan results to JavaScript -->
        <script type="text/javascript">
            window.spwScanResults = <?php echo wp_json_encode( $scan_results ); ?>;
        </script>

        <!-- Details Modal -->
        <div id="spw-details-modal" class="spw-modal" style="display: none;">
            <div class="spw-modal-content spw-modal-large">
                <span class="spw-modal-close">&times;</span>
                <h3 id="spw-modal-title"></h3>
                <div id="spw-modal-body"></div>
            </div>
        </div>

        <?php elseif ( $scan_results ) : ?>
        <!-- No shortcodes found -->
        <div class="spw-card spw-empty-state">
            <div class="spw-empty-icon">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <h2><?php esc_html_e( 'No Shortcodes Found', 'spw-converter' ); ?></h2>
            <p><?php esc_html_e( 'Great news! No legacy shortcodes were found in your database.', 'spw-converter' ); ?></p>
            <?php if ( ! empty( $scan_results['debug'] ) ) : ?>
            <p class="spw-scan-debug">
                <?php
                printf(
                    esc_html__( 'Checked: %d posts, %d meta entries, %d options', 'spw-converter' ),
                    $scan_results['debug']['posts_checked'] ?? 0,
                    $scan_results['debug']['postmeta_checked'] ?? 0,
                    $scan_results['debug']['options_checked'] ?? 0
                );
                ?>
            </p>
            <?php endif; ?>
        </div>

        <?php else : ?>
        <!-- No scan run yet -->
        <div class="spw-card spw-empty-state">
            <div class="spw-empty-icon">
                <span class="dashicons dashicons-search"></span>
            </div>
            <h2><?php esc_html_e( 'Ready to Scan', 'spw-converter' ); ?></h2>
            <p><?php esc_html_e( 'Click "Run Database Scan" above to search your database for legacy shortcodes.', 'spw-converter' ); ?></p>
        </div>
        <?php endif; ?>

        <!-- Shortcodes Reference (collapsible) -->
        <details class="spw-card spw-reference-card">
            <summary>
                <span class="dashicons dashicons-editor-code"></span>
                <?php esc_html_e( 'Shortcodes Being Searched', 'spw-converter' ); ?>
                <span class="spw-count"><?php echo count( $listing_shortcodes ) + count( $search_shortcodes ); ?> <?php esc_html_e( 'shortcodes', 'spw-converter' ); ?></span>
            </summary>
            <div class="spw-shortcode-lists">
                <div class="spw-shortcode-list">
                    <h3>
                        <span class="spw-badge spw-badge-listing"><?php esc_html_e( 'Listing', 'spw-converter' ); ?></span>
                        <?php echo count( $listing_shortcodes ); ?> <?php esc_html_e( 'shortcodes', 'spw-converter' ); ?>
                    </h3>
                    <div class="spw-shortcode-tags">
                        <?php foreach ( $listing_shortcodes as $shortcode ) : ?>
                            <code>[<?php echo esc_html( $shortcode ); ?>]</code>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="spw-shortcode-list">
                    <h3>
                        <span class="spw-badge spw-badge-search"><?php esc_html_e( 'Search', 'spw-converter' ); ?></span>
                        <?php echo count( $search_shortcodes ); ?> <?php esc_html_e( 'shortcodes', 'spw-converter' ); ?>
                    </h3>
                    <div class="spw-shortcode-tags">
                        <?php foreach ( $search_shortcodes as $shortcode ) : ?>
                            <code>[<?php echo esc_html( $shortcode ); ?>]</code>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </details>
    </div>
</div>

<script type="text/html" id="tmpl-spw-shortcode-details">
    <div class="spw-detail-section">
        <h4><?php esc_html_e( 'Variations Found', 'spw-converter' ); ?> ({{{ data.variations.length }}})</h4>
        <div class="spw-variations">
            <# _.each(data.variations, function(variation) { #>
                <code class="spw-variation">{{{ variation }}}</code>
            <# }); #>
        </div>
    </div>

    <div class="spw-detail-section">
        <h4><?php esc_html_e( 'Locations', 'spw-converter' ); ?> ({{{ data.locations.length }}})</h4>
        <table class="spw-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Location', 'spw-converter' ); ?></th>
                    <th><?php esc_html_e( 'Type', 'spw-converter' ); ?></th>
                    <th><?php esc_html_e( 'Actions', 'spw-converter' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <# _.each(data.locations.slice(0, 20), function(loc) { #>
                    <tr>
                        <td>
                            <# if (loc.post_title) { #>
                                {{{ loc.post_title }}}
                            <# } else if (loc.option_name) { #>
                                {{{ loc.option_name }}}
                            <# } else { #>
                                <?php esc_html_e( 'Unknown', 'spw-converter' ); ?>
                            <# } #>
                        </td>
                        <td>
                            <span class="spw-badge spw-badge-{{{ loc.type }}}">{{{ loc.type }}}</span>
                        </td>
                        <td>
                            <# if (loc.edit_link) { #>
                                <a href="{{{ loc.edit_link }}}" target="_blank" class="button button-small">
                                    <?php esc_html_e( 'Edit', 'spw-converter' ); ?>
                                </a>
                            <# } #>
                        </td>
                    </tr>
                <# }); #>
                <# if (data.locations.length > 20) { #>
                    <tr>
                        <td colspan="3" class="spw-more-locations">
                            <?php esc_html_e( '... and', 'spw-converter' ); ?> {{{ data.locations.length - 20 }}} <?php esc_html_e( 'more locations', 'spw-converter' ); ?>
                        </td>
                    </tr>
                <# } #>
            </tbody>
        </table>
    </div>
</script>

<style>
/* Page Header with Steps */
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

.spw-mini-step-arrow {
    color: var(--spw-border);
}

/* Scan Options Cards */
.spw-scan-options {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.spw-checkbox-card {
    display: block;
    cursor: pointer;
}

.spw-checkbox-card input {
    display: none;
}

.spw-checkbox-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 20px;
    background: var(--spw-bg-light);
    border: 2px solid var(--spw-border-light);
    border-radius: var(--spw-radius);
    transition: all 0.2s;
}

.spw-checkbox-card input:checked + .spw-checkbox-content {
    background: var(--spw-primary-light);
    border-color: var(--spw-primary);
}

.spw-checkbox-content .dashicons {
    font-size: 32px;
    width: 32px;
    height: 32px;
    color: var(--spw-text-light);
    margin-bottom: 8px;
}

.spw-checkbox-card input:checked + .spw-checkbox-content .dashicons {
    color: var(--spw-primary);
}

.spw-checkbox-title {
    font-weight: 600;
    color: var(--spw-text);
}

.spw-checkbox-desc {
    font-size: 12px;
    color: var(--spw-text-light);
    margin-top: 4px;
}

/* Scan Action */
.spw-scan-action {
    text-align: center;
}

/* Results Card */
.spw-results-card .spw-card-header {
    background: var(--spw-success-light);
}

.spw-results-card .spw-card-header .dashicons {
    color: var(--spw-success);
}

.spw-scan-time-badge {
    margin-left: auto;
    font-size: 12px;
    color: var(--spw-text-light);
    background: white;
    padding: 4px 10px;
    border-radius: 12px;
}

/* Result Stats */
.spw-result-primary .spw-result-number {
    color: var(--spw-primary);
}

.spw-result-listing {
    color: #1c7ed6 !important;
}

.spw-result-search {
    color: #7950f2 !important;
}

/* Scan Debug */
.spw-scan-debug {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--spw-text-muted);
    font-size: 13px;
    margin: 16px 0;
}

.spw-scan-debug .dashicons {
    font-size: 16px;
    width: 16px;
    height: 16px;
}

/* Next Step CTA */
.spw-next-step-cta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 24px;
    padding: 20px 24px;
    background: linear-gradient(135deg, var(--spw-primary-light) 0%, #dbe4ff 100%);
    border-radius: var(--spw-radius);
    border: 1px solid var(--spw-primary);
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
    margin: 0;
    color: var(--spw-text-light);
}

/* Reference Card */
.spw-reference-card {
    cursor: pointer;
}

.spw-reference-card summary {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 16px 20px;
    margin: -24px;
    font-weight: 600;
    list-style: none;
}

.spw-reference-card summary::-webkit-details-marker {
    display: none;
}

.spw-reference-card summary .dashicons {
    color: var(--spw-primary);
}

.spw-reference-card summary .spw-count {
    margin-left: auto;
    font-weight: normal;
    color: var(--spw-text-light);
    font-size: 13px;
}

.spw-reference-card[open] summary {
    border-bottom: 1px solid var(--spw-border-light);
    margin-bottom: 20px;
    padding-bottom: 16px;
}

.spw-more-locations {
    font-style: italic;
    color: var(--spw-text-muted);
}

@media (max-width: 782px) {
    .spw-page-header-with-steps {
        flex-direction: column;
    }

    .spw-next-step-cta {
        flex-direction: column;
        text-align: center;
        gap: 20px;
    }

    .spw-cta-content {
        flex-direction: column;
    }
}
</style>
