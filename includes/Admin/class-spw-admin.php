<?php
/**
 * Admin controller.
 *
 * @package SPW_Converter
 */

/**
 * Main admin class.
 */
class SPW_Admin {

    /**
     * Plugin instance.
     *
     * @var SPW_Converter
     */
    private $plugin;

    /**
     * Admin menu handler.
     *
     * @var SPW_Admin_Menu
     */
    private $menu;

    /**
     * AJAX handler.
     *
     * @var SPW_Admin_Ajax
     */
    private $ajax;

    /**
     * Constructor.
     *
     * @param SPW_Converter $plugin Plugin instance.
     */
    public function __construct( SPW_Converter $plugin ) {
        $this->plugin = $plugin;
    }

    /**
     * Initialize admin.
     */
    public function init() {
        $this->menu = new SPW_Admin_Menu( $this->plugin );
        $this->ajax = new SPW_Admin_Ajax( $this->plugin );

        // Enqueue assets.
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

        // Add plugin action links.
        add_filter( 'plugin_action_links_' . SPW_CONVERTER_BASENAME, array( $this, 'add_action_links' ) );

        // Admin notices.
        add_action( 'admin_notices', array( $this, 'admin_notices' ) );
    }

    /**
     * Enqueue admin assets.
     *
     * @param string $hook Current admin page.
     */
    public function enqueue_assets( $hook ) {
        // Only load on our plugin pages.
        if ( strpos( $hook, 'spw-converter' ) === false ) {
            return;
        }

        // CSS.
        wp_enqueue_style(
            'spw-admin',
            SPW_CONVERTER_URL . 'assets/css/spw-admin.css',
            array(),
            SPW_CONVERTER_VERSION
        );

        // Main admin JS.
        wp_enqueue_script(
            'spw-admin',
            SPW_CONVERTER_URL . 'assets/js/spw-admin.js',
            array( 'jquery' ),
            SPW_CONVERTER_VERSION,
            true
        );

        // Scanner JS (needs wp-util for underscore templates).
        wp_enqueue_script(
            'spw-scanner',
            SPW_CONVERTER_URL . 'assets/js/spw-scanner.js',
            array( 'jquery', 'spw-admin', 'wp-util' ),
            SPW_CONVERTER_VERSION,
            true
        );

        // Preview JS.
        wp_enqueue_script(
            'spw-preview',
            SPW_CONVERTER_URL . 'assets/js/spw-preview.js',
            array( 'jquery', 'spw-admin' ),
            SPW_CONVERTER_VERSION,
            true
        );

        // Localize scripts.
        wp_localize_script( 'spw-admin', 'spwAdmin', array(
            'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
            'nonce'     => wp_create_nonce( 'spw_admin_nonce' ),
            'strings'   => array(
                'confirmConvert'   => __( 'Are you sure you want to convert these shortcodes? A backup will be created automatically.', 'spw-converter' ),
                'confirmRollback'  => __( 'Are you sure you want to rollback this conversion?', 'spw-converter' ),
                'scanning'         => __( 'Scanning database...', 'spw-converter' ),
                'scanComplete'     => __( 'Scan complete!', 'spw-converter' ),
                'converting'       => __( 'Converting...', 'spw-converter' ),
                'conversionComplete' => __( 'Conversion complete!', 'spw-converter' ),
                'error'            => __( 'An error occurred.', 'spw-converter' ),
                'saved'            => __( 'Settings saved.', 'spw-converter' ),
            ),
        ) );
    }

    /**
     * Add plugin action links.
     *
     * @param array $links Existing links.
     * @return array
     */
    public function add_action_links( $links ) {
        $plugin_links = array(
            '<a href="' . admin_url( 'admin.php?page=spw-converter' ) . '">' . __( 'Dashboard', 'spw-converter' ) . '</a>',
            '<a href="' . admin_url( 'admin.php?page=spw-converter-settings' ) . '">' . __( 'Settings', 'spw-converter' ) . '</a>',
        );

        return array_merge( $plugin_links, $links );
    }

    /**
     * Display admin notices.
     */
    public function admin_notices() {
        // Check for unmapped shortcodes.
        $scan_results = get_transient( 'spw_scan_results' );

        if ( $scan_results && $scan_results['summary']['unmapped_count'] > 0 ) {
            $unmapped = $scan_results['summary']['unmapped_count'];
            ?>
            <div class="notice notice-warning">
                <p>
                    <?php
                    printf(
                        /* translators: %1$d: Number of unmapped shortcodes, %2$s: Link to mappings page */
                        esc_html__( 'SPW Converter: %1$d shortcode occurrences need mapping. %2$s', 'spw-converter' ),
                        intval( $unmapped ),
                        '<a href="' . esc_url( admin_url( 'admin.php?page=spw-converter-mappings' ) ) . '">' . esc_html__( 'Configure mappings', 'spw-converter' ) . '</a>'
                    );
                    ?>
                </p>
            </div>
            <?php
        }

        // Display any flash messages.
        $this->display_flash_messages();
    }

    /**
     * Display flash messages.
     */
    private function display_flash_messages() {
        $messages = get_transient( 'spw_admin_notices' );

        if ( ! $messages ) {
            return;
        }

        foreach ( $messages as $message ) {
            $type = $message['type'] ?? 'info';
            $text = $message['message'] ?? '';

            if ( empty( $text ) ) {
                continue;
            }

            printf(
                '<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
                esc_attr( $type ),
                esc_html( $text )
            );
        }

        delete_transient( 'spw_admin_notices' );
    }

    /**
     * Add a flash message.
     *
     * @param string $message Message text.
     * @param string $type    Message type (success, error, warning, info).
     */
    public static function add_notice( $message, $type = 'info' ) {
        $messages   = get_transient( 'spw_admin_notices' ) ?: array();
        $messages[] = array(
            'message' => $message,
            'type'    => $type,
        );
        set_transient( 'spw_admin_notices', $messages, 60 );
    }

    /**
     * Get plugin instance.
     *
     * @return SPW_Converter
     */
    public function get_plugin() {
        return $this->plugin;
    }

    /**
     * Render admin page.
     *
     * @param string $template Template name.
     * @param array  $data     Template data.
     */
    public function render_template( $template, $data = array() ) {
        $template_file = SPW_CONVERTER_PATH . 'templates/admin/' . $template . '.php';

        if ( ! file_exists( $template_file ) ) {
            wp_die( esc_html__( 'Template not found.', 'spw-converter' ) );
        }

        // Extract data for use in template.
        // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
        extract( $data );

        include $template_file;
    }
}
