<?php
/**
 * Multisite support.
 *
 * @package SPW_Converter
 */

/**
 * Handles multisite functionality.
 */
class SPW_Multisite {

    /**
     * Check if multisite is enabled.
     *
     * @return bool
     */
    public static function is_multisite_enabled() {
        if ( ! is_multisite() ) {
            return false;
        }

        $settings = get_option( 'spw_converter_settings', array() );
        return ! empty( $settings['multisite_enabled'] );
    }

    /**
     * Get all sites.
     *
     * @param array $args Query arguments.
     * @return array
     */
    public static function get_sites( $args = array() ) {
        if ( ! is_multisite() ) {
            return array();
        }

        $defaults = array(
            'number' => 0,
            'fields' => 'all',
        );

        return get_sites( wp_parse_args( $args, $defaults ) );
    }

    /**
     * Run callback on all sites.
     *
     * @param callable $callback Callback function.
     * @param array    $args     Arguments for callback.
     * @return array Results from each site.
     */
    public static function run_on_all_sites( $callback, $args = array() ) {
        if ( ! is_multisite() ) {
            return array( 1 => call_user_func_array( $callback, $args ) );
        }

        $results = array();
        $sites   = self::get_sites();

        foreach ( $sites as $site ) {
            switch_to_blog( $site->blog_id );

            $results[ $site->blog_id ] = call_user_func_array( $callback, $args );

            restore_current_blog();
        }

        return $results;
    }

    /**
     * Activate plugin on all sites.
     *
     * @param callable $activation_callback Activation callback.
     */
    public static function network_activate( $activation_callback ) {
        if ( ! is_multisite() ) {
            call_user_func( $activation_callback );
            return;
        }

        self::run_on_all_sites( $activation_callback );
    }

    /**
     * Deactivate plugin on all sites.
     *
     * @param callable $deactivation_callback Deactivation callback.
     */
    public static function network_deactivate( $deactivation_callback ) {
        if ( ! is_multisite() ) {
            call_user_func( $deactivation_callback );
            return;
        }

        self::run_on_all_sites( $deactivation_callback );
    }

    /**
     * Get aggregated stats from all sites.
     *
     * @return array
     */
    public static function get_network_stats() {
        if ( ! is_multisite() ) {
            $repo = new SPW_Migration_Repo();
            return array(
                'sites' => 1,
                'stats' => $repo->get_stats(),
            );
        }

        $all_stats = self::run_on_all_sites( function() {
            $repo = new SPW_Migration_Repo();
            return $repo->get_stats();
        } );

        // Aggregate stats.
        $aggregated = array(
            'total_jobs'        => 0,
            'total_items'       => 0,
            'total_converted'   => 0,
            'total_failed'      => 0,
            'total_rolled_back' => 0,
        );

        foreach ( $all_stats as $site_stats ) {
            foreach ( $aggregated as $key => $value ) {
                $aggregated[ $key ] += $site_stats[ $key ] ?? 0;
            }
        }

        return array(
            'sites'    => count( $all_stats ),
            'stats'    => $aggregated,
            'by_site'  => $all_stats,
        );
    }

    /**
     * Run scan on all sites.
     *
     * @param array $options Scan options.
     * @return array Results from each site.
     */
    public static function network_scan( $options = array() ) {
        return self::run_on_all_sites( function() use ( $options ) {
            $scanner = new SPW_Database_Scanner();
            return $scanner->scan( $options );
        } );
    }

    /**
     * Sync mappings across network.
     *
     * @param int $source_site_id Source site ID.
     * @return array Results.
     */
    public static function sync_mappings( $source_site_id ) {
        if ( ! is_multisite() ) {
            return array( 'error' => 'Not a multisite installation.' );
        }

        // Get mappings from source site.
        switch_to_blog( $source_site_id );
        $exporter = new SPW_Mapping_Exporter();
        $json     = $exporter->export_all();
        restore_current_blog();

        // Import to all other sites.
        $results = array();
        $sites   = self::get_sites();

        foreach ( $sites as $site ) {
            if ( (int) $site->blog_id === (int) $source_site_id ) {
                continue;
            }

            switch_to_blog( $site->blog_id );

            $importer = new SPW_Mapping_Exporter();
            $result   = $importer->import( $json, array( 'overwrite' => true ) );

            $results[ $site->blog_id ] = $result;

            restore_current_blog();
        }

        return $results;
    }

    /**
     * Check if current user is network admin.
     *
     * @return bool
     */
    public static function is_network_admin() {
        return is_multisite() && current_user_can( 'manage_network_options' );
    }

    /**
     * Get current site info.
     *
     * @return array
     */
    public static function get_current_site_info() {
        if ( ! is_multisite() ) {
            return array(
                'id'   => 1,
                'name' => get_bloginfo( 'name' ),
                'url'  => home_url(),
            );
        }

        return array(
            'id'   => get_current_blog_id(),
            'name' => get_bloginfo( 'name' ),
            'url'  => home_url(),
        );
    }
}
