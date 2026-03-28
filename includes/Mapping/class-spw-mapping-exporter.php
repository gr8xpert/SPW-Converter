<?php
/**
 * Mapping import/export handler.
 *
 * @package SPW_Converter
 */

/**
 * Handles import and export of mapping configurations.
 */
class SPW_Mapping_Exporter {

    /**
     * Mapping configuration.
     *
     * @var SPW_Mapping_Config
     */
    private $config;

    /**
     * Constructor.
     *
     * @param SPW_Mapping_Config $config Mapping configuration.
     */
    public function __construct( SPW_Mapping_Config $config = null ) {
        $this->config = $config ?? new SPW_Mapping_Config();
    }

    /**
     * Export all mappings to JSON.
     *
     * @return string JSON string.
     */
    public function export_all() {
        $data = array(
            'version'            => SPW_CONVERTER_VERSION,
            'exported_at'        => current_time( 'c' ),
            'shortcode_mappings' => $this->get_all_shortcode_mappings(),
            'parameter_mappings' => $this->get_all_parameter_mappings(),
        );

        return wp_json_encode( $data, JSON_PRETTY_PRINT );
    }

    /**
     * Export shortcode mappings only.
     *
     * @return string JSON string.
     */
    public function export_shortcodes() {
        $data = array(
            'version'            => SPW_CONVERTER_VERSION,
            'exported_at'        => current_time( 'c' ),
            'shortcode_mappings' => $this->get_all_shortcode_mappings(),
        );

        return wp_json_encode( $data, JSON_PRETTY_PRINT );
    }

    /**
     * Export parameter mappings only.
     *
     * @return string JSON string.
     */
    public function export_parameters() {
        $data = array(
            'version'            => SPW_CONVERTER_VERSION,
            'exported_at'        => current_time( 'c' ),
            'parameter_mappings' => $this->get_all_parameter_mappings(),
        );

        return wp_json_encode( $data, JSON_PRETTY_PRINT );
    }

    /**
     * Get all shortcode mappings for export.
     *
     * @return array
     */
    private function get_all_shortcode_mappings() {
        global $wpdb;

        $table = $wpdb->prefix . 'spw_shortcode_mappings';

        return $wpdb->get_results(
            "SELECT shortcode_name, shortcode_type, target_class, target_tag, description, is_active
            FROM {$table} ORDER BY shortcode_name", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            ARRAY_A
        );
    }

    /**
     * Get all parameter mappings for export.
     *
     * @return array
     */
    private function get_all_parameter_mappings() {
        global $wpdb;

        $table = $wpdb->prefix . 'spw_parameter_mappings';

        return $wpdb->get_results(
            "SELECT parameter_name, data_attribute, value_type, transform_rule, default_value, is_active
            FROM {$table} ORDER BY parameter_name", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            ARRAY_A
        );
    }

    /**
     * Import mappings from JSON.
     *
     * @param string $json       JSON string.
     * @param array  $options    Import options.
     * @return array|WP_Error Import results or error.
     */
    public function import( $json, $options = array() ) {
        $defaults = array(
            'overwrite'          => false,
            'import_shortcodes'  => true,
            'import_parameters'  => true,
        );

        $options = wp_parse_args( $options, $defaults );

        // Parse JSON.
        $data = json_decode( $json, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new WP_Error( 'invalid_json', __( 'Invalid JSON format.', 'spw-converter' ) );
        }

        $results = array(
            'shortcodes' => array(
                'imported' => 0,
                'skipped'  => 0,
                'errors'   => array(),
            ),
            'parameters' => array(
                'imported' => 0,
                'skipped'  => 0,
                'errors'   => array(),
            ),
        );

        // Import shortcode mappings.
        if ( $options['import_shortcodes'] && isset( $data['shortcode_mappings'] ) ) {
            $results['shortcodes'] = $this->import_shortcode_mappings(
                $data['shortcode_mappings'],
                $options['overwrite']
            );
        }

        // Import parameter mappings.
        if ( $options['import_parameters'] && isset( $data['parameter_mappings'] ) ) {
            $results['parameters'] = $this->import_parameter_mappings(
                $data['parameter_mappings'],
                $options['overwrite']
            );
        }

        return $results;
    }

    /**
     * Import shortcode mappings.
     *
     * @param array $mappings  Mappings to import.
     * @param bool  $overwrite Whether to overwrite existing.
     * @return array Results.
     */
    private function import_shortcode_mappings( $mappings, $overwrite ) {
        $results = array(
            'imported' => 0,
            'skipped'  => 0,
            'errors'   => array(),
        );

        foreach ( $mappings as $mapping ) {
            if ( empty( $mapping['shortcode_name'] ) ) {
                continue;
            }

            $existing = $this->config->get_shortcode_mapping( $mapping['shortcode_name'] );

            if ( $existing && ! $overwrite ) {
                $results['skipped']++;
                continue;
            }

            $result = $this->config->save_shortcode_mapping(
                $mapping['shortcode_name'],
                $mapping
            );

            if ( is_wp_error( $result ) ) {
                $results['errors'][] = array(
                    'shortcode' => $mapping['shortcode_name'],
                    'error'     => $result->get_error_message(),
                );
            } else {
                $results['imported']++;
            }
        }

        return $results;
    }

    /**
     * Import parameter mappings.
     *
     * @param array $mappings  Mappings to import.
     * @param bool  $overwrite Whether to overwrite existing.
     * @return array Results.
     */
    private function import_parameter_mappings( $mappings, $overwrite ) {
        $results = array(
            'imported' => 0,
            'skipped'  => 0,
            'errors'   => array(),
        );

        foreach ( $mappings as $mapping ) {
            if ( empty( $mapping['parameter_name'] ) ) {
                continue;
            }

            $existing = $this->config->get_parameter_mapping( $mapping['parameter_name'] );

            if ( $existing && ! $overwrite ) {
                $results['skipped']++;
                continue;
            }

            $result = $this->config->save_parameter_mapping(
                $mapping['parameter_name'],
                $mapping
            );

            if ( is_wp_error( $result ) ) {
                $results['errors'][] = array(
                    'parameter' => $mapping['parameter_name'],
                    'error'     => $result->get_error_message(),
                );
            } else {
                $results['imported']++;
            }
        }

        return $results;
    }

    /**
     * Validate import file.
     *
     * @param string $json JSON string.
     * @return bool|WP_Error True if valid, error otherwise.
     */
    public function validate( $json ) {
        $data = json_decode( $json, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new WP_Error( 'invalid_json', __( 'Invalid JSON format.', 'spw-converter' ) );
        }

        if ( ! isset( $data['shortcode_mappings'] ) && ! isset( $data['parameter_mappings'] ) ) {
            return new WP_Error( 'no_mappings', __( 'No mappings found in file.', 'spw-converter' ) );
        }

        // Validate shortcode mappings structure.
        if ( isset( $data['shortcode_mappings'] ) ) {
            foreach ( $data['shortcode_mappings'] as $mapping ) {
                if ( ! isset( $mapping['shortcode_name'] ) || ! isset( $mapping['target_class'] ) ) {
                    return new WP_Error(
                        'invalid_shortcode_mapping',
                        __( 'Invalid shortcode mapping structure.', 'spw-converter' )
                    );
                }
            }
        }

        // Validate parameter mappings structure.
        if ( isset( $data['parameter_mappings'] ) ) {
            foreach ( $data['parameter_mappings'] as $mapping ) {
                if ( ! isset( $mapping['parameter_name'] ) || ! isset( $mapping['data_attribute'] ) ) {
                    return new WP_Error(
                        'invalid_parameter_mapping',
                        __( 'Invalid parameter mapping structure.', 'spw-converter' )
                    );
                }
            }
        }

        return true;
    }

    /**
     * Get import preview.
     *
     * @param string $json JSON string.
     * @return array|WP_Error Preview data or error.
     */
    public function get_preview( $json ) {
        $valid = $this->validate( $json );

        if ( is_wp_error( $valid ) ) {
            return $valid;
        }

        $data = json_decode( $json, true );

        $preview = array(
            'version'     => $data['version'] ?? 'unknown',
            'exported_at' => $data['exported_at'] ?? 'unknown',
            'shortcodes'  => array(
                'total' => 0,
                'new'   => 0,
                'update' => 0,
            ),
            'parameters'  => array(
                'total' => 0,
                'new'   => 0,
                'update' => 0,
            ),
        );

        // Analyze shortcode mappings.
        if ( isset( $data['shortcode_mappings'] ) ) {
            $preview['shortcodes']['total'] = count( $data['shortcode_mappings'] );

            foreach ( $data['shortcode_mappings'] as $mapping ) {
                $existing = $this->config->get_shortcode_mapping( $mapping['shortcode_name'] );
                if ( $existing ) {
                    $preview['shortcodes']['update']++;
                } else {
                    $preview['shortcodes']['new']++;
                }
            }
        }

        // Analyze parameter mappings.
        if ( isset( $data['parameter_mappings'] ) ) {
            $preview['parameters']['total'] = count( $data['parameter_mappings'] );

            foreach ( $data['parameter_mappings'] as $mapping ) {
                $existing = $this->config->get_parameter_mapping( $mapping['parameter_name'] );
                if ( $existing ) {
                    $preview['parameters']['update']++;
                } else {
                    $preview['parameters']['new']++;
                }
            }
        }

        return $preview;
    }
}
