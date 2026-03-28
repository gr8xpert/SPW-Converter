<?php
/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks,
 * and coordinate all plugin functionality.
 *
 * @package SPW_Converter
 */

/**
 * Main plugin class (Singleton).
 */
class SPW_Converter {

    /**
     * Singleton instance.
     *
     * @var SPW_Converter
     */
    private static $instance = null;

    /**
     * Admin handler instance.
     *
     * @var SPW_Admin
     */
    private $admin;

    /**
     * Database scanner instance.
     *
     * @var SPW_Database_Scanner
     */
    private $scanner;

    /**
     * Conversion engine instance.
     *
     * @var SPW_Converter_Engine
     */
    private $conversion_engine;

    /**
     * Mapping configuration instance.
     *
     * @var SPW_Mapping_Config
     */
    private $mapping_config;

    /**
     * Get singleton instance.
     *
     * @return SPW_Converter
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor for singleton pattern.
     */
    private function __construct() {
        $this->load_dependencies();
    }

    /**
     * Load required dependencies.
     */
    private function load_dependencies() {
        // Database classes.
        require_once SPW_CONVERTER_PATH . 'includes/Database/class-spw-database-scanner.php';
        require_once SPW_CONVERTER_PATH . 'includes/Database/class-spw-backup-manager.php';
        require_once SPW_CONVERTER_PATH . 'includes/Database/class-spw-migration-repo.php';

        // Parser classes.
        require_once SPW_CONVERTER_PATH . 'includes/Parser/class-spw-shortcode-parser.php';
        require_once SPW_CONVERTER_PATH . 'includes/Parser/class-spw-parameter-extractor.php';

        // Converter classes.
        require_once SPW_CONVERTER_PATH . 'includes/Converter/class-spw-conversion-engine.php';
        require_once SPW_CONVERTER_PATH . 'includes/Converter/class-spw-output-generator.php';
        require_once SPW_CONVERTER_PATH . 'includes/Converter/class-spw-batch-processor.php';

        // Mapping classes.
        require_once SPW_CONVERTER_PATH . 'includes/Mapping/class-spw-mapping-config.php';
        require_once SPW_CONVERTER_PATH . 'includes/Mapping/class-spw-mapping-exporter.php';

        // AI classes.
        require_once SPW_CONVERTER_PATH . 'includes/AI/class-spw-ai-client.php';
        require_once SPW_CONVERTER_PATH . 'includes/AI/class-spw-ai-suggestion-engine.php';

        // Utility classes.
        require_once SPW_CONVERTER_PATH . 'includes/Utils/class-spw-logger.php';
        require_once SPW_CONVERTER_PATH . 'includes/Utils/class-spw-security.php';
        require_once SPW_CONVERTER_PATH . 'includes/Utils/class-spw-multisite.php';

        // Admin classes (only in admin context).
        if ( is_admin() ) {
            require_once SPW_CONVERTER_PATH . 'includes/Admin/class-spw-admin.php';
            require_once SPW_CONVERTER_PATH . 'includes/Admin/class-spw-admin-menu.php';
            require_once SPW_CONVERTER_PATH . 'includes/Admin/class-spw-admin-ajax.php';
        }
    }

    /**
     * Run the plugin.
     */
    public function run() {
        // Initialize core components.
        $this->scanner           = new SPW_Database_Scanner();
        $this->mapping_config    = new SPW_Mapping_Config();
        $this->conversion_engine = new SPW_Converter_Engine( $this->mapping_config );

        // Initialize admin.
        if ( is_admin() ) {
            $this->admin = new SPW_Admin( $this );
            $this->admin->init();
        }

        // Register cron hooks.
        $this->register_cron_hooks();

        // Load text domain.
        add_action( 'init', array( $this, 'load_textdomain' ) );
    }

    /**
     * Register cron hooks for background processing.
     */
    private function register_cron_hooks() {
        add_action( 'spw_batch_conversion_event', array( $this, 'process_batch_conversion' ) );
        add_action( 'spw_cleanup_backups_event', array( $this, 'cleanup_old_backups' ) );
    }

    /**
     * Process batch conversion via cron.
     *
     * @param int $job_id The job ID to process.
     */
    public function process_batch_conversion( $job_id ) {
        $batch_processor = new SPW_Batch_Processor( $this->conversion_engine );
        $batch_processor->process_job( $job_id );
    }

    /**
     * Cleanup old backups via cron.
     */
    public function cleanup_old_backups() {
        $backup_manager = new SPW_Backup_Manager();
        $settings       = get_option( 'spw_converter_settings', array() );
        $retention_days = isset( $settings['backup_retention_days'] ) ? intval( $settings['backup_retention_days'] ) : 30;
        $backup_manager->cleanup_old_backups( $retention_days );
    }

    /**
     * Load plugin text domain.
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'spw-converter',
            false,
            dirname( SPW_CONVERTER_BASENAME ) . '/languages/'
        );
    }

    /**
     * Get scanner instance.
     *
     * @return SPW_Database_Scanner
     */
    public function get_scanner() {
        return $this->scanner;
    }

    /**
     * Get conversion engine instance.
     *
     * @return SPW_Converter_Engine
     */
    public function get_conversion_engine() {
        return $this->conversion_engine;
    }

    /**
     * Get mapping configuration instance.
     *
     * @return SPW_Mapping_Config
     */
    public function get_mapping_config() {
        return $this->mapping_config;
    }

    /**
     * Get admin instance.
     *
     * @return SPW_Admin|null
     */
    public function get_admin() {
        return $this->admin;
    }
}
