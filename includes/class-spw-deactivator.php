<?php
/**
 * Fired during plugin deactivation.
 *
 * @package SPW_Converter
 */

/**
 * Deactivator class.
 */
class SPW_Deactivator {

    /**
     * Deactivate the plugin.
     */
    public static function deactivate() {
        // Clear scheduled events.
        self::clear_scheduled_events();

        // Clear transients.
        self::clear_transients();

        // Flush rewrite rules.
        flush_rewrite_rules();
    }

    /**
     * Clear all scheduled cron events.
     */
    private static function clear_scheduled_events() {
        wp_clear_scheduled_hook( 'spw_batch_conversion_event' );
        wp_clear_scheduled_hook( 'spw_cleanup_backups_event' );
    }

    /**
     * Clear plugin transients.
     */
    private static function clear_transients() {
        delete_transient( 'spw_scan_results' );
        delete_transient( 'spw_scan_progress' );
        delete_transient( 'spw_conversion_progress' );
    }
}
