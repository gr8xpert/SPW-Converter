<?php
/**
 * Settings admin page template.
 *
 * @package SPW_Converter
 * @var array $settings  Current settings.
 * @var array $ai_status AI key status.
 * @var array $ai_models Available AI models.
 */

defined( 'ABSPATH' ) || exit;

$ai_enabled = ! empty( $settings['ai_enabled'] ) && $ai_status['configured'];
?>

<div class="wrap spw-admin-wrap">
    <div class="spw-page-header">
        <h1>
            <span class="dashicons dashicons-admin-generic"></span>
            <?php esc_html_e( 'Settings', 'spw-converter' ); ?>
        </h1>
        <p class="spw-page-description">
            <?php esc_html_e( 'Configure conversion options, backup settings, and AI integration.', 'spw-converter' ); ?>
        </p>
    </div>

    <div class="spw-settings-layout">
        <form method="post" action="">
            <?php wp_nonce_field( 'spw_save_settings' ); ?>

            <!-- General Settings -->
            <div class="spw-card">
                <div class="spw-card-header">
                    <span class="dashicons dashicons-admin-tools"></span>
                    <h2><?php esc_html_e( 'General Settings', 'spw-converter' ); ?></h2>
                </div>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="backup_retention_days">
                                <?php esc_html_e( 'Backup Retention', 'spw-converter' ); ?>
                            </label>
                        </th>
                        <td>
                            <div class="spw-input-group">
                                <input type="number"
                                       id="backup_retention_days"
                                       name="backup_retention_days"
                                       value="<?php echo esc_attr( $settings['backup_retention_days'] ?? 30 ); ?>"
                                       min="1"
                                       max="365"
                                       class="small-text">
                                <span class="spw-input-suffix"><?php esc_html_e( 'days', 'spw-converter' ); ?></span>
                            </div>
                            <p class="description">
                                <?php esc_html_e( 'How long to keep backup data for rollbacks. After this period, old backups are automatically deleted.', 'spw-converter' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="batch_size">
                                <?php esc_html_e( 'Batch Size', 'spw-converter' ); ?>
                            </label>
                        </th>
                        <td>
                            <div class="spw-input-group">
                                <input type="number"
                                       id="batch_size"
                                       name="batch_size"
                                       value="<?php echo esc_attr( $settings['batch_size'] ?? 50 ); ?>"
                                       min="10"
                                       max="500"
                                       class="small-text">
                                <span class="spw-input-suffix"><?php esc_html_e( 'items per batch', 'spw-converter' ); ?></span>
                            </div>
                            <p class="description">
                                <?php esc_html_e( 'Number of items to process in each batch. Lower values reduce server load but take longer.', 'spw-converter' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <?php esc_html_e( 'Dry Run Mode', 'spw-converter' ); ?>
                        </th>
                        <td>
                            <label class="spw-toggle">
                                <input type="checkbox"
                                       name="dry_run_mode"
                                       value="1"
                                       <?php checked( ! empty( $settings['dry_run_mode'] ) ); ?>>
                                <span class="spw-toggle-slider"></span>
                                <span class="spw-toggle-label"><?php esc_html_e( 'Enable dry run mode', 'spw-converter' ); ?></span>
                            </label>
                            <p class="description">
                                <?php esc_html_e( 'When enabled, conversions will only preview changes without actually modifying the database.', 'spw-converter' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="log_level">
                                <?php esc_html_e( 'Log Level', 'spw-converter' ); ?>
                            </label>
                        </th>
                        <td>
                            <select id="log_level" name="log_level" class="spw-select">
                                <option value="debug" <?php selected( $settings['log_level'] ?? 'info', 'debug' ); ?>>
                                    <?php esc_html_e( 'Debug - All messages', 'spw-converter' ); ?>
                                </option>
                                <option value="info" <?php selected( $settings['log_level'] ?? 'info', 'info' ); ?>>
                                    <?php esc_html_e( 'Info - Standard logging', 'spw-converter' ); ?>
                                </option>
                                <option value="warning" <?php selected( $settings['log_level'] ?? 'info', 'warning' ); ?>>
                                    <?php esc_html_e( 'Warning - Issues only', 'spw-converter' ); ?>
                                </option>
                                <option value="error" <?php selected( $settings['log_level'] ?? 'info', 'error' ); ?>>
                                    <?php esc_html_e( 'Error - Errors only', 'spw-converter' ); ?>
                                </option>
                            </select>
                            <p class="description">
                                <?php esc_html_e( 'Controls what information is saved to the debug log.', 'spw-converter' ); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- AI Settings -->
            <div class="spw-card spw-card-ai <?php echo $ai_enabled ? 'spw-ai-active' : ''; ?>">
                <div class="spw-card-header">
                    <span class="dashicons dashicons-superhero"></span>
                    <h2><?php esc_html_e( 'AI Integration', 'spw-converter' ); ?></h2>
                    <span class="spw-badge spw-badge-optional"><?php esc_html_e( 'Optional', 'spw-converter' ); ?></span>
                </div>

                <div class="spw-ai-intro">
                    <p>
                        <?php esc_html_e( 'AI can help automatically suggest template mappings for your shortcodes, saving time and reducing manual configuration.', 'spw-converter' ); ?>
                    </p>
                </div>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <?php esc_html_e( 'Enable AI Suggestions', 'spw-converter' ); ?>
                        </th>
                        <td>
                            <label class="spw-toggle">
                                <input type="checkbox"
                                       name="ai_enabled"
                                       id="spw-ai-toggle"
                                       value="1"
                                       <?php checked( ! empty( $settings['ai_enabled'] ) ); ?>>
                                <span class="spw-toggle-slider"></span>
                                <span class="spw-toggle-label"><?php esc_html_e( 'Enable AI-assisted mapping suggestions', 'spw-converter' ); ?></span>
                            </label>
                            <p class="description">
                                <?php esc_html_e( 'When enabled, you can request AI suggestions for unmapped shortcodes on the Mappings page.', 'spw-converter' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr class="spw-ai-config" <?php echo empty( $settings['ai_enabled'] ) ? 'style="display:none;"' : ''; ?>>
                        <th scope="row">
                            <label for="openrouter_api_key">
                                <?php esc_html_e( 'OpenRouter API Key', 'spw-converter' ); ?>
                            </label>
                        </th>
                        <td>
                            <?php if ( $ai_status['configured'] ) : ?>
                                <div class="spw-api-status spw-configured">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <?php esc_html_e( 'API key configured:', 'spw-converter' ); ?>
                                    <code><?php echo esc_html( $ai_status['masked'] ); ?></code>
                                </div>
                            <?php endif; ?>
                            <input type="password"
                                   id="openrouter_api_key"
                                   name="openrouter_api_key"
                                   class="regular-text"
                                   placeholder="<?php esc_attr_e( 'sk-or-...', 'spw-converter' ); ?>"
                                   autocomplete="off">
                            <p class="description">
                                <?php if ( $ai_status['configured'] ) : ?>
                                    <?php esc_html_e( 'Leave blank to keep the existing key. Enter a new key to replace it.', 'spw-converter' ); ?>
                                <?php else : ?>
                                    <?php esc_html_e( 'Enter your OpenRouter API key to enable AI features.', 'spw-converter' ); ?>
                                <?php endif; ?>
                            </p>
                            <p class="spw-help-link">
                                <a href="https://openrouter.ai/keys" target="_blank" rel="noopener">
                                    <span class="dashicons dashicons-external"></span>
                                    <?php esc_html_e( 'Get a free API key from OpenRouter', 'spw-converter' ); ?>
                                </a>
                            </p>
                            <?php if ( $ai_status['configured'] ) : ?>
                                <div class="spw-ai-test">
                                    <button type="button" class="button" id="spw-test-ai">
                                        <span class="dashicons dashicons-rest-api"></span>
                                        <?php esc_html_e( 'Test Connection', 'spw-converter' ); ?>
                                    </button>
                                    <span id="spw-ai-test-result"></span>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr class="spw-ai-config" <?php echo empty( $settings['ai_enabled'] ) ? 'style="display:none;"' : ''; ?>>
                        <th scope="row">
                            <label for="ai_model">
                                <?php esc_html_e( 'AI Model', 'spw-converter' ); ?>
                            </label>
                        </th>
                        <td>
                            <select id="ai_model" name="ai_model" class="spw-select">
                                <option value="anthropic/claude-3-haiku" <?php selected( $settings['ai_model'] ?? '', 'anthropic/claude-3-haiku' ); ?>>
                                    Claude 3 Haiku (Fast & Affordable)
                                </option>
                                <option value="anthropic/claude-3-sonnet" <?php selected( $settings['ai_model'] ?? '', 'anthropic/claude-3-sonnet' ); ?>>
                                    Claude 3 Sonnet (Balanced)
                                </option>
                                <option value="openai/gpt-4o-mini" <?php selected( $settings['ai_model'] ?? '', 'openai/gpt-4o-mini' ); ?>>
                                    GPT-4o Mini (Fast & Affordable)
                                </option>
                                <option value="openai/gpt-4o" <?php selected( $settings['ai_model'] ?? '', 'openai/gpt-4o' ); ?>>
                                    GPT-4o (High Quality)
                                </option>
                            </select>
                            <p class="description">
                                <?php esc_html_e( 'Choose the AI model for generating suggestions. Faster models cost less.', 'spw-converter' ); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Multisite Settings -->
            <?php if ( is_multisite() ) : ?>
            <div class="spw-card">
                <div class="spw-card-header">
                    <span class="dashicons dashicons-networking"></span>
                    <h2><?php esc_html_e( 'Multisite Settings', 'spw-converter' ); ?></h2>
                </div>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <?php esc_html_e( 'Network Mode', 'spw-converter' ); ?>
                        </th>
                        <td>
                            <label class="spw-toggle">
                                <input type="checkbox"
                                       name="multisite_enabled"
                                       value="1"
                                       <?php checked( ! empty( $settings['multisite_enabled'] ) ); ?>>
                                <span class="spw-toggle-slider"></span>
                                <span class="spw-toggle-label"><?php esc_html_e( 'Enable network-wide operations', 'spw-converter' ); ?></span>
                            </label>
                            <p class="description">
                                <?php esc_html_e( 'Allow scanning and converting across all sites in the network.', 'spw-converter' ); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
            <?php endif; ?>

            <div class="spw-form-actions">
                <button type="submit" name="spw_save_settings" class="button button-primary button-hero">
                    <span class="dashicons dashicons-saved"></span>
                    <?php esc_html_e( 'Save Settings', 'spw-converter' ); ?>
                </button>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=spw-converter' ) ); ?>" class="button button-secondary">
                    <?php esc_html_e( 'Back to Dashboard', 'spw-converter' ); ?>
                </a>
            </div>
        </form>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Toggle AI config visibility
    $('#spw-ai-toggle').on('change', function() {
        if ($(this).is(':checked')) {
            $('.spw-ai-config').slideDown();
            $('.spw-card-ai').addClass('spw-ai-active');
        } else {
            $('.spw-ai-config').slideUp();
            $('.spw-card-ai').removeClass('spw-ai-active');
        }
    });
});
</script>

<style>
/* Page Header */
.spw-page-header {
    margin-bottom: 30px;
}

.spw-page-header h1 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
}

.spw-page-header h1 .dashicons {
    font-size: 28px;
    width: 28px;
    height: 28px;
    color: var(--spw-primary);
}

.spw-page-description {
    margin: 8px 0 0;
    color: var(--spw-text-light);
    font-size: 14px;
}

/* Card Header */
.spw-card-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: -24px -24px 24px;
    padding: 16px 24px;
    background: var(--spw-bg-light);
    border-bottom: 1px solid var(--spw-border-light);
    border-radius: var(--spw-radius) var(--spw-radius) 0 0;
}

.spw-card-header .dashicons {
    font-size: 20px;
    width: 20px;
    height: 20px;
    color: var(--spw-primary);
}

.spw-card-header h2 {
    margin: 0;
    padding: 0;
    border: none;
    font-size: 16px;
}

.spw-badge-optional {
    background: #e9ecef;
    color: var(--spw-text-light);
    font-size: 10px;
    padding: 3px 8px;
    border-radius: 10px;
    margin-left: auto;
}

/* AI Intro */
.spw-ai-intro {
    background: var(--spw-primary-light);
    border-radius: var(--spw-radius-sm);
    padding: 16px;
    margin-bottom: 20px;
}

.spw-ai-intro p {
    margin: 0;
    color: var(--spw-primary);
}

/* Toggle Switch */
.spw-toggle {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
}

.spw-toggle input {
    display: none;
}

.spw-toggle-slider {
    width: 44px;
    height: 24px;
    background: #ccc;
    border-radius: 12px;
    position: relative;
    transition: background 0.3s;
}

.spw-toggle-slider::before {
    content: '';
    position: absolute;
    top: 2px;
    left: 2px;
    width: 20px;
    height: 20px;
    background: white;
    border-radius: 50%;
    transition: transform 0.3s;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}

.spw-toggle input:checked + .spw-toggle-slider {
    background: var(--spw-success);
}

.spw-toggle input:checked + .spw-toggle-slider::before {
    transform: translateX(20px);
}

.spw-toggle-label {
    font-weight: 500;
}

/* Input Group */
.spw-input-group {
    display: flex;
    align-items: center;
    gap: 8px;
}

.spw-input-suffix {
    color: var(--spw-text-light);
}

/* Select */
.spw-select {
    min-width: 250px;
    padding: 8px 12px;
}

/* Help Link */
.spw-help-link {
    margin-top: 8px;
}

.spw-help-link a {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    text-decoration: none;
}

.spw-help-link .dashicons {
    font-size: 14px;
    width: 14px;
    height: 14px;
}

/* AI Test */
.spw-ai-test {
    margin-top: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.spw-ai-test .button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Form Actions */
.spw-form-actions {
    display: flex;
    gap: 12px;
    padding: 24px 0;
}

.spw-form-actions .button-hero {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

/* AI Active State */
.spw-card-ai.spw-ai-active {
    border-color: var(--spw-success);
    box-shadow: 0 0 0 1px var(--spw-success);
}

.spw-card-ai.spw-ai-active .spw-card-header {
    background: var(--spw-success-light);
}

.spw-card-ai.spw-ai-active .spw-card-header .dashicons {
    color: var(--spw-success);
}
</style>
