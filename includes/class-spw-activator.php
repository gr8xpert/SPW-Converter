<?php
/**
 * Fired during plugin activation.
 *
 * @package SPW_Converter
 */

/**
 * Activator class.
 */
class SPW_Activator {

    /**
     * Database version.
     *
     * @var string
     */
    const DB_VERSION = '1.0.0';

    /**
     * Activate the plugin.
     */
    public static function activate() {
        self::create_tables();
        self::install_default_mappings();
        self::set_default_options();
        self::schedule_events();

        // Store version numbers.
        update_option( 'spw_converter_version', SPW_CONVERTER_VERSION );
        update_option( 'spw_converter_db_version', self::DB_VERSION );

        // Flush rewrite rules.
        flush_rewrite_rules();
    }

    /**
     * Create database tables.
     */
    private static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $table_prefix    = $wpdb->prefix . 'spw_';

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // Shortcode mappings table.
        $sql = "CREATE TABLE {$table_prefix}shortcode_mappings (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            shortcode_name varchar(100) NOT NULL,
            shortcode_type varchar(20) NOT NULL DEFAULT 'listing',
            target_class varchar(100) NOT NULL,
            target_tag varchar(20) NOT NULL DEFAULT 'div',
            description text,
            is_active tinyint(1) NOT NULL DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY shortcode_name (shortcode_name),
            KEY shortcode_type (shortcode_type),
            KEY is_active (is_active)
        ) $charset_collate;";
        dbDelta( $sql );

        // Parameter mappings table.
        $sql = "CREATE TABLE {$table_prefix}parameter_mappings (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            parameter_name varchar(100) NOT NULL,
            data_attribute varchar(100) NOT NULL,
            value_type varchar(20) NOT NULL DEFAULT 'string',
            transform_rule varchar(255),
            default_value varchar(255),
            is_active tinyint(1) NOT NULL DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY parameter_name (parameter_name),
            KEY is_active (is_active)
        ) $charset_collate;";
        dbDelta( $sql );

        // Conversion history table.
        $sql = "CREATE TABLE {$table_prefix}conversion_history (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            job_id varchar(36) NOT NULL,
            content_type varchar(50) NOT NULL,
            table_name varchar(100) NOT NULL,
            row_id bigint(20) unsigned NOT NULL,
            column_name varchar(100) NOT NULL,
            original_content longtext NOT NULL,
            converted_content longtext NOT NULL,
            shortcodes_found text,
            status varchar(20) NOT NULL DEFAULT 'pending',
            error_message text,
            converted_at datetime,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY job_id (job_id),
            KEY status (status),
            KEY table_row (table_name, row_id),
            KEY converted_at (converted_at)
        ) $charset_collate;";
        dbDelta( $sql );

        // Backups table.
        $sql = "CREATE TABLE {$table_prefix}backups (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            backup_id varchar(36) NOT NULL,
            job_id varchar(36),
            backup_type varchar(20) NOT NULL DEFAULT 'full',
            tables_included text,
            row_count int(11) unsigned NOT NULL DEFAULT 0,
            file_path varchar(500),
            file_size bigint(20) unsigned NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'pending',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            completed_at datetime,
            PRIMARY KEY (id),
            UNIQUE KEY backup_id (backup_id),
            KEY job_id (job_id),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";
        dbDelta( $sql );

        // AI suggestions table.
        $sql = "CREATE TABLE {$table_prefix}ai_suggestions (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            shortcode varchar(100) NOT NULL,
            shortcode_context text,
            suggested_mapping text NOT NULL,
            confidence_score decimal(3,2) NOT NULL DEFAULT 0.00,
            reasoning text,
            user_accepted tinyint(1),
            reviewed_at datetime,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY shortcode (shortcode),
            KEY confidence_score (confidence_score),
            KEY user_accepted (user_accepted)
        ) $charset_collate;";
        dbDelta( $sql );
    }

    /**
     * Install default parameter mappings.
     */
    private static function install_default_mappings() {
        global $wpdb;

        $table = $wpdb->prefix . 'spw_parameter_mappings';

        // Check if mappings already exist.
        $existing = $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ( $existing > 0 ) {
            return;
        }

        $default_mappings = array(
            array(
                'parameter_name' => 'ref_no',
                'data_attribute' => 'data-rs-ref',
                'value_type'     => 'string',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'ownfirst',
                'data_attribute' => 'data-rs-own-first',
                'value_type'     => 'boolean',
                'transform_rule' => '1_to_true',
            ),
            array(
                'parameter_name' => 'shortlist',
                'data_attribute' => 'data-rs-standalone',
                'value_type'     => 'boolean',
                'transform_rule' => '1_to_present',
            ),
            array(
                'parameter_name' => 'location',
                'data_attribute' => 'data-rs-location',
                'value_type'     => 'string',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'type',
                'data_attribute' => 'data-rs-property-type',
                'value_type'     => 'string',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'features',
                'data_attribute' => 'data-rs-features',
                'value_type'     => 'string',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'list_price_min',
                'data_attribute' => 'data-rs-price-min',
                'value_type'     => 'string',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'list_price_max',
                'data_attribute' => 'data-rs-price-max',
                'value_type'     => 'string',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'order',
                'data_attribute' => 'data-rs-sort',
                'value_type'     => 'string',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'listing_type',
                'data_attribute' => 'data-rs-listing-type',
                'value_type'     => 'string',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'status',
                'data_attribute' => 'data-rs-featured',
                'value_type'     => 'boolean',
                'transform_rule' => 'sale_to_true',
            ),
            array(
                'parameter_name' => 'perpage',
                'data_attribute' => 'data-rs-limit',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'tag',
                'data_attribute' => 'data-rs-tag',
                'value_type'     => 'string',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'beds_min',
                'data_attribute' => 'data-rs-beds-min',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'beds_max',
                'data_attribute' => 'data-rs-beds-max',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'baths_min',
                'data_attribute' => 'data-rs-baths-min',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'baths_max',
                'data_attribute' => 'data-rs-baths-max',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'built_min',
                'data_attribute' => 'data-rs-built-min',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'built_max',
                'data_attribute' => 'data-rs-built-max',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'plot_min',
                'data_attribute' => 'data-rs-plot-min',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'plot_max',
                'data_attribute' => 'data-rs-plot-max',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'columns',
                'data_attribute' => 'data-rs-columns',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'template',
                'data_attribute' => 'data-rs-template',
                'value_type'     => 'integer',
                'transform_rule' => 'direct',
            ),
            array(
                'parameter_name' => 'own',
                'data_attribute' => 'data-rs-own',
                'value_type'     => 'boolean',
                'transform_rule' => '1_to_true',
            ),
        );

        foreach ( $default_mappings as $mapping ) {
            $wpdb->insert(
                $table,
                array(
                    'parameter_name' => $mapping['parameter_name'],
                    'data_attribute' => $mapping['data_attribute'],
                    'value_type'     => $mapping['value_type'],
                    'transform_rule' => $mapping['transform_rule'],
                    'is_active'      => 1,
                ),
                array( '%s', '%s', '%s', '%s', '%d' )
            );
        }
    }

    /**
     * Set default plugin options.
     */
    private static function set_default_options() {
        $defaults = array(
            'backup_retention_days' => 30,
            'batch_size'            => 50,
            'dry_run_mode'          => false,
            'enable_ai'             => false,
            'multisite_enabled'     => false,
            'log_level'             => 'info',
        );

        $existing = get_option( 'spw_converter_settings', array() );
        $merged   = array_merge( $defaults, $existing );
        update_option( 'spw_converter_settings', $merged );
    }

    /**
     * Schedule cron events.
     */
    private static function schedule_events() {
        if ( ! wp_next_scheduled( 'spw_cleanup_backups_event' ) ) {
            wp_schedule_event( time(), 'daily', 'spw_cleanup_backups_event' );
        }
    }
}
