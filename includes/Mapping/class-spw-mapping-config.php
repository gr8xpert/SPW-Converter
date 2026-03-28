<?php
/**
 * Mapping configuration.
 *
 * @package SPW_Converter
 */

/**
 * Handles mapping configuration for shortcodes and parameters.
 */
class SPW_Mapping_Config {

    /**
     * Shortcode mappings table.
     *
     * @var string
     */
    private $shortcode_table;

    /**
     * Parameter mappings table.
     *
     * @var string
     */
    private $parameter_table;

    /**
     * Cached shortcode mappings.
     *
     * @var array|null
     */
    private $shortcode_cache = null;

    /**
     * Cached parameter mappings.
     *
     * @var array|null
     */
    private $parameter_cache = null;

    /**
     * Listing templates.
     *
     * @var array
     */
    private $listing_templates = array(
        'rs-listing-template-01' => 'Location-first cards',
        'rs-listing-template-02' => 'Price on image overlay',
        'rs-listing-template-03' => 'Tag + icon specs',
        'rs-listing-template-04' => 'Airbnb style',
        'rs-listing-template-05' => 'Hover overlay',
        'rs-listing-template-06' => 'Gradient overlay',
        'rs-listing-template-07' => 'Dark overlay badges',
        'rs-listing-template-08' => 'Minimal card',
        'rs-listing-template-09' => 'Modern with accent',
        'rs-listing-template-10' => 'Compact list-style',
        'rs-listing-template-11' => 'Full-featured + tags',
        'rs-listing-template-12' => 'Magazine layout',
        'rs-listing-template-13' => 'Additional style',
    );

    /**
     * Search templates.
     *
     * @var array
     */
    private $search_templates = array(
        'rs-search-template-01' => 'Compact 2-row horizontal',
        'rs-search-template-02' => 'Single-row search bar',
        'rs-search-template-03' => 'Tab-based with listing type tabs',
        'rs-search-template-04' => 'Dark horizontal bar',
        'rs-search-template-05' => 'Vertical card/sidebar',
        'rs-search-template-06' => 'Minimal single row',
    );

    /**
     * Constructor.
     */
    public function __construct() {
        global $wpdb;
        $this->shortcode_table = $wpdb->prefix . 'spw_shortcode_mappings';
        $this->parameter_table = $wpdb->prefix . 'spw_parameter_mappings';
    }

    /**
     * Get listing templates.
     *
     * @return array
     */
    public function get_listing_templates() {
        return $this->listing_templates;
    }

    /**
     * Get search templates.
     *
     * @return array
     */
    public function get_search_templates() {
        return $this->search_templates;
    }

    /**
     * Get all shortcode mappings.
     *
     * @param bool $force_refresh Force cache refresh.
     * @return array
     */
    public function get_shortcode_mappings( $force_refresh = false ) {
        if ( null !== $this->shortcode_cache && ! $force_refresh ) {
            return $this->shortcode_cache;
        }

        global $wpdb;

        $results = $wpdb->get_results(
            "SELECT * FROM {$this->shortcode_table} WHERE is_active = 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            ARRAY_A
        );

        $this->shortcode_cache = array();

        foreach ( $results as $row ) {
            $this->shortcode_cache[ $row['shortcode_name'] ] = $row;
        }

        return $this->shortcode_cache;
    }

    /**
     * Get mapping for a specific shortcode.
     *
     * @param string $shortcode_name Shortcode name.
     * @return array|null
     */
    public function get_shortcode_mapping( $shortcode_name ) {
        $mappings = $this->get_shortcode_mappings();
        return $mappings[ strtolower( $shortcode_name ) ] ?? null;
    }

    /**
     * Check if shortcode has mapping.
     *
     * @param string $shortcode_name Shortcode name.
     * @return bool
     */
    public function has_shortcode_mapping( $shortcode_name ) {
        return null !== $this->get_shortcode_mapping( $shortcode_name );
    }

    /**
     * Save shortcode mapping.
     *
     * @param string $shortcode_name Shortcode name.
     * @param array  $data           Mapping data.
     * @return int|WP_Error Mapping ID or error.
     */
    public function save_shortcode_mapping( $shortcode_name, $data ) {
        global $wpdb;

        $shortcode_name = strtolower( sanitize_key( $shortcode_name ) );

        $existing = $this->get_shortcode_mapping( $shortcode_name );

        $insert_data = array(
            'shortcode_name' => $shortcode_name,
            'shortcode_type' => $data['shortcode_type'] ?? 'listing',
            'target_class'   => sanitize_text_field( $data['target_class'] ?? '' ),
            'target_tag'     => sanitize_key( $data['target_tag'] ?? 'div' ),
            'description'    => sanitize_textarea_field( $data['description'] ?? '' ),
            'is_active'      => isset( $data['is_active'] ) ? (int) $data['is_active'] : 1,
        );

        if ( $existing ) {
            // Update.
            $result = $wpdb->update(
                $this->shortcode_table,
                $insert_data,
                array( 'shortcode_name' => $shortcode_name ),
                array( '%s', '%s', '%s', '%s', '%s', '%d' ),
                array( '%s' )
            );

            if ( false === $result ) {
                return new WP_Error( 'update_failed', __( 'Failed to update mapping.', 'spw-converter' ) );
            }

            $this->clear_cache();
            return (int) $existing['id'];
        }

        // Insert.
        $result = $wpdb->insert(
            $this->shortcode_table,
            $insert_data,
            array( '%s', '%s', '%s', '%s', '%s', '%d' )
        );

        if ( false === $result ) {
            return new WP_Error( 'insert_failed', __( 'Failed to create mapping.', 'spw-converter' ) );
        }

        $this->clear_cache();
        return $wpdb->insert_id;
    }

    /**
     * Delete shortcode mapping.
     *
     * @param string $shortcode_name Shortcode name.
     * @return bool
     */
    public function delete_shortcode_mapping( $shortcode_name ) {
        global $wpdb;

        $result = $wpdb->delete(
            $this->shortcode_table,
            array( 'shortcode_name' => strtolower( $shortcode_name ) ),
            array( '%s' )
        );

        $this->clear_cache();
        return false !== $result;
    }

    /**
     * Get all parameter mappings.
     *
     * @param bool $force_refresh Force cache refresh.
     * @return array
     */
    public function get_parameter_mappings( $force_refresh = false ) {
        if ( null !== $this->parameter_cache && ! $force_refresh ) {
            return $this->parameter_cache;
        }

        global $wpdb;

        $results = $wpdb->get_results(
            "SELECT * FROM {$this->parameter_table} WHERE is_active = 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            ARRAY_A
        );

        $this->parameter_cache = array();

        foreach ( $results as $row ) {
            $this->parameter_cache[ $row['parameter_name'] ] = $row;
        }

        return $this->parameter_cache;
    }

    /**
     * Get mapping for a specific parameter.
     *
     * @param string $parameter_name Parameter name.
     * @return array|null
     */
    public function get_parameter_mapping( $parameter_name ) {
        $mappings = $this->get_parameter_mappings();
        return $mappings[ strtolower( $parameter_name ) ] ?? null;
    }

    /**
     * Save parameter mapping.
     *
     * @param string $parameter_name Parameter name.
     * @param array  $data           Mapping data.
     * @return int|WP_Error Mapping ID or error.
     */
    public function save_parameter_mapping( $parameter_name, $data ) {
        global $wpdb;

        $parameter_name = strtolower( sanitize_key( $parameter_name ) );

        $existing = $this->get_parameter_mapping( $parameter_name );

        $insert_data = array(
            'parameter_name' => $parameter_name,
            'data_attribute' => sanitize_text_field( $data['data_attribute'] ?? '' ),
            'value_type'     => sanitize_key( $data['value_type'] ?? 'string' ),
            'transform_rule' => sanitize_key( $data['transform_rule'] ?? 'direct' ),
            'default_value'  => sanitize_text_field( $data['default_value'] ?? '' ),
            'is_active'      => isset( $data['is_active'] ) ? (int) $data['is_active'] : 1,
        );

        if ( $existing ) {
            $result = $wpdb->update(
                $this->parameter_table,
                $insert_data,
                array( 'parameter_name' => $parameter_name ),
                array( '%s', '%s', '%s', '%s', '%s', '%d' ),
                array( '%s' )
            );

            if ( false === $result ) {
                return new WP_Error( 'update_failed', __( 'Failed to update mapping.', 'spw-converter' ) );
            }

            $this->clear_cache();
            return (int) $existing['id'];
        }

        $result = $wpdb->insert(
            $this->parameter_table,
            $insert_data,
            array( '%s', '%s', '%s', '%s', '%s', '%d' )
        );

        if ( false === $result ) {
            return new WP_Error( 'insert_failed', __( 'Failed to create mapping.', 'spw-converter' ) );
        }

        $this->clear_cache();
        return $wpdb->insert_id;
    }

    /**
     * Delete parameter mapping.
     *
     * @param string $parameter_name Parameter name.
     * @return bool
     */
    public function delete_parameter_mapping( $parameter_name ) {
        global $wpdb;

        $result = $wpdb->delete(
            $this->parameter_table,
            array( 'parameter_name' => strtolower( $parameter_name ) ),
            array( '%s' )
        );

        $this->clear_cache();
        return false !== $result;
    }

    /**
     * Clear mapping caches.
     */
    public function clear_cache() {
        $this->shortcode_cache = null;
        $this->parameter_cache = null;
    }

    /**
     * Get mapping statistics.
     *
     * @return array
     */
    public function get_stats() {
        global $wpdb;

        return array(
            'shortcode_mappings' => (int) $wpdb->get_var(
                "SELECT COUNT(*) FROM {$this->shortcode_table} WHERE is_active = 1" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            ),
            'parameter_mappings' => (int) $wpdb->get_var(
                "SELECT COUNT(*) FROM {$this->parameter_table} WHERE is_active = 1" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            ),
            'listing_mappings'   => (int) $wpdb->get_var(
                "SELECT COUNT(*) FROM {$this->shortcode_table} WHERE is_active = 1 AND shortcode_type = 'listing'" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            ),
            'search_mappings'    => (int) $wpdb->get_var(
                "SELECT COUNT(*) FROM {$this->shortcode_table} WHERE is_active = 1 AND shortcode_type = 'search'" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            ),
        );
    }

    /**
     * Bulk save shortcode mappings.
     *
     * @param array $mappings Array of mappings.
     * @return array Results with success/error counts.
     */
    public function bulk_save_shortcode_mappings( $mappings ) {
        $results = array(
            'success' => 0,
            'failed'  => 0,
            'errors'  => array(),
        );

        foreach ( $mappings as $shortcode_name => $data ) {
            $result = $this->save_shortcode_mapping( $shortcode_name, $data );

            if ( is_wp_error( $result ) ) {
                $results['failed']++;
                $results['errors'][ $shortcode_name ] = $result->get_error_message();
            } else {
                $results['success']++;
            }
        }

        return $results;
    }
}
