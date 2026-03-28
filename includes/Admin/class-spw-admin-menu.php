<?php
/**
 * Admin menu registration.
 *
 * @package SPW_Converter
 */

/**
 * Handles admin menu setup.
 */
class SPW_Admin_Menu {

    /**
     * Plugin instance.
     *
     * @var SPW_Converter
     */
    private $plugin;

    /**
     * Constructor.
     *
     * @param SPW_Converter $plugin Plugin instance.
     */
    public function __construct( SPW_Converter $plugin ) {
        $this->plugin = $plugin;

        add_action( 'admin_menu', array( $this, 'register_menus' ) );
    }

    /**
     * Register admin menus.
     */
    public function register_menus() {
        // Main menu.
        add_menu_page(
            __( 'SPW Converter', 'spw-converter' ),
            __( 'SPW Converter', 'spw-converter' ),
            'manage_options',
            'spw-converter',
            array( $this, 'render_dashboard' ),
            'dashicons-update',
            30
        );

        // Dashboard submenu.
        add_submenu_page(
            'spw-converter',
            __( 'Dashboard', 'spw-converter' ),
            __( 'Dashboard', 'spw-converter' ),
            'manage_options',
            'spw-converter',
            array( $this, 'render_dashboard' )
        );

        // Scanner.
        add_submenu_page(
            'spw-converter',
            __( 'Scanner', 'spw-converter' ),
            __( 'Scanner', 'spw-converter' ),
            'manage_options',
            'spw-converter-scanner',
            array( $this, 'render_scanner' )
        );

        // Preview.
        add_submenu_page(
            'spw-converter',
            __( 'Preview', 'spw-converter' ),
            __( 'Preview', 'spw-converter' ),
            'manage_options',
            'spw-converter-preview',
            array( $this, 'render_preview' )
        );

        // Mappings.
        add_submenu_page(
            'spw-converter',
            __( 'Mappings', 'spw-converter' ),
            __( 'Mappings', 'spw-converter' ),
            'manage_options',
            'spw-converter-mappings',
            array( $this, 'render_mappings' )
        );

        // History.
        add_submenu_page(
            'spw-converter',
            __( 'History', 'spw-converter' ),
            __( 'History', 'spw-converter' ),
            'manage_options',
            'spw-converter-history',
            array( $this, 'render_history' )
        );

        // Settings.
        add_submenu_page(
            'spw-converter',
            __( 'Settings', 'spw-converter' ),
            __( 'Settings', 'spw-converter' ),
            'manage_options',
            'spw-converter-settings',
            array( $this, 'render_settings' )
        );
    }

    /**
     * Render dashboard page.
     */
    public function render_dashboard() {
        $scanner        = $this->plugin->get_scanner();
        $mapping_config = $this->plugin->get_mapping_config();
        $repo           = new SPW_Migration_Repo();
        $backup_manager = new SPW_Backup_Manager();

        $scan_results = $scanner->get_cached_results();

        $data = array(
            'scan_results'   => $scan_results,
            'mapping_stats'  => $mapping_config->get_stats(),
            'conversion_stats' => $repo->get_stats(),
            'backup_stats'   => $backup_manager->get_stats(),
        );

        $this->render_page( 'dashboard', $data );
    }

    /**
     * Render scanner page.
     */
    public function render_scanner() {
        $scanner      = $this->plugin->get_scanner();
        $scan_results = $scanner->get_cached_results();

        $data = array(
            'scan_results'       => $scan_results,
            'listing_shortcodes' => $scanner->get_listing_shortcodes(),
            'search_shortcodes'  => $scanner->get_search_shortcodes(),
        );

        $this->render_page( 'scanner', $data );
    }

    /**
     * Render preview page.
     */
    public function render_preview() {
        $scanner      = $this->plugin->get_scanner();
        $scan_results = $scanner->get_cached_results();

        if ( ! $scan_results ) {
            SPW_Admin::add_notice( __( 'Please run a scan first.', 'spw-converter' ), 'warning' );
            wp_safe_redirect( admin_url( 'admin.php?page=spw-converter-scanner' ) );
            exit;
        }

        $mapping_config = $this->plugin->get_mapping_config();
        $engine         = $this->plugin->get_conversion_engine();

        // Prepare preview data.
        $previews = array();

        foreach ( $scan_results['locations'] as $location ) {
            $shortcode_name = $location['shortcode_name'];
            $has_mapping    = $mapping_config->has_shortcode_mapping( $shortcode_name );

            $preview_data = array(
                'location'    => $location,
                'has_mapping' => $has_mapping,
                'converted'   => null,
                'error'       => null,
            );

            if ( $has_mapping ) {
                $result = $engine->convert_shortcode( $location['shortcode'] );

                if ( is_wp_error( $result ) ) {
                    $preview_data['error'] = $result->get_error_message();
                } else {
                    $preview_data['converted'] = $result['converted'];
                }
            }

            $previews[] = $preview_data;
        }

        $data = array(
            'scan_results' => $scan_results,
            'previews'     => $previews,
        );

        $this->render_page( 'preview', $data );
    }

    /**
     * Render mappings page.
     */
    public function render_mappings() {
        $mapping_config = $this->plugin->get_mapping_config();
        $scanner        = $this->plugin->get_scanner();
        $scan_results   = $scanner->get_cached_results();

        // Handle form submissions.
        if ( isset( $_POST['spw_save_mappings'] ) && check_admin_referer( 'spw_save_mappings' ) ) {
            $this->handle_save_mappings();
        }

        $data = array(
            'shortcode_mappings' => $mapping_config->get_shortcode_mappings( true ),
            'parameter_mappings' => $mapping_config->get_parameter_mappings( true ),
            'listing_templates'  => $mapping_config->get_listing_templates(),
            'search_templates'   => $mapping_config->get_search_templates(),
            'scan_results'       => $scan_results,
        );

        $this->render_page( 'mappings', $data );
    }

    /**
     * Handle save mappings form.
     */
    private function handle_save_mappings() {
        $mapping_config = $this->plugin->get_mapping_config();

        // Process shortcode mappings.
        if ( isset( $_POST['shortcode_mappings'] ) && is_array( $_POST['shortcode_mappings'] ) ) {
            $mappings = array_map( 'SPW_Security::sanitize_mapping', wp_unslash( $_POST['shortcode_mappings'] ) );

            foreach ( $mappings as $shortcode_name => $data ) {
                if ( empty( $data['target_class'] ) ) {
                    continue;
                }

                $mapping_config->save_shortcode_mapping( $shortcode_name, $data );
            }
        }

        SPW_Admin::add_notice( __( 'Mappings saved successfully.', 'spw-converter' ), 'success' );
    }

    /**
     * Render history page.
     */
    public function render_history() {
        $repo           = new SPW_Migration_Repo();
        $backup_manager = new SPW_Backup_Manager();

        $page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;

        $data = array(
            'jobs'    => $repo->get_jobs( array( 'page' => $page ) ),
            'backups' => $backup_manager->get_backups( array( 'page' => $page ) ),
            'stats'   => $repo->get_stats(),
        );

        $this->render_page( 'history', $data );
    }

    /**
     * Render settings page.
     */
    public function render_settings() {
        // Handle form submission.
        if ( isset( $_POST['spw_save_settings'] ) && check_admin_referer( 'spw_save_settings' ) ) {
            $this->handle_save_settings();
        }

        $ai_client = new SPW_AI_Client();

        $data = array(
            'settings'   => get_option( 'spw_converter_settings', array() ),
            'ai_status'  => $ai_client->get_key_status(),
            'ai_models'  => $ai_client->get_available_models(),
        );

        $this->render_page( 'settings', $data );
    }

    /**
     * Handle save settings form.
     */
    private function handle_save_settings() {
        $settings = array(
            'backup_retention_days' => isset( $_POST['backup_retention_days'] )
                ? absint( $_POST['backup_retention_days'] )
                : 30,
            'batch_size'            => isset( $_POST['batch_size'] )
                ? absint( $_POST['batch_size'] )
                : 50,
            'dry_run_mode'          => ! empty( $_POST['dry_run_mode'] ),
            'ai_enabled'            => ! empty( $_POST['ai_enabled'] ),
            'ai_model'              => isset( $_POST['ai_model'] )
                ? sanitize_text_field( wp_unslash( $_POST['ai_model'] ) )
                : 'anthropic/claude-3-haiku',
            'multisite_enabled'     => ! empty( $_POST['multisite_enabled'] ),
            'log_level'             => isset( $_POST['log_level'] )
                ? sanitize_key( $_POST['log_level'] )
                : 'info',
        );

        update_option( 'spw_converter_settings', $settings );

        // Handle API key (only update if a new key is provided).
        if ( ! empty( $_POST['openrouter_api_key'] ) ) {
            $ai_client = new SPW_AI_Client();
            $ai_client->set_api_key( sanitize_text_field( wp_unslash( $_POST['openrouter_api_key'] ) ) );
        }

        SPW_Admin::add_notice( __( 'Settings saved successfully.', 'spw-converter' ), 'success' );
    }

    /**
     * Render admin page template.
     *
     * @param string $page Page name.
     * @param array  $data Page data.
     */
    private function render_page( $page, $data = array() ) {
        $admin = $this->plugin->get_admin();
        $admin->render_template( $page, $data );
    }
}
