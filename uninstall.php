<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package SPW_Converter
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// Define table prefix.
$table_prefix = $wpdb->prefix . 'spw_';

// Tables to drop.
$tables = array(
    $table_prefix . 'shortcode_mappings',
    $table_prefix . 'parameter_mappings',
    $table_prefix . 'conversion_history',
    $table_prefix . 'backups',
    $table_prefix . 'ai_suggestions',
);

// Drop all plugin tables.
foreach ( $tables as $table ) {
    $wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// Delete plugin options.
$options = array(
    'spw_converter_settings',
    'spw_converter_version',
    'spw_converter_db_version',
    'spw_converter_api_key',
);

foreach ( $options as $option ) {
    delete_option( $option );
}

// Delete transients.
delete_transient( 'spw_scan_results' );
delete_transient( 'spw_scan_progress' );

// Clear any scheduled cron events.
wp_clear_scheduled_hook( 'spw_batch_conversion_event' );
wp_clear_scheduled_hook( 'spw_cleanup_backups_event' );

// For multisite, clean up each site.
if ( is_multisite() ) {
    $sites = get_sites( array( 'fields' => 'ids' ) );
    foreach ( $sites as $site_id ) {
        switch_to_blog( $site_id );

        // Drop tables for this site.
        $site_table_prefix = $wpdb->prefix . 'spw_';
        $site_tables       = array(
            $site_table_prefix . 'shortcode_mappings',
            $site_table_prefix . 'parameter_mappings',
            $site_table_prefix . 'conversion_history',
            $site_table_prefix . 'backups',
            $site_table_prefix . 'ai_suggestions',
        );

        foreach ( $site_tables as $table ) {
            $wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }

        // Delete options for this site.
        foreach ( $options as $option ) {
            delete_option( $option );
        }

        // Delete transients.
        delete_transient( 'spw_scan_results' );
        delete_transient( 'spw_scan_progress' );

        // Clear scheduled events.
        wp_clear_scheduled_hook( 'spw_batch_conversion_event' );
        wp_clear_scheduled_hook( 'spw_cleanup_backups_event' );

        restore_current_blog();
    }
}
