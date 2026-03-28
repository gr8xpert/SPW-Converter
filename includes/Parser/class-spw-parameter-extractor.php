<?php
/**
 * Parameter extractor for filter strings.
 *
 * @package SPW_Converter
 */

/**
 * Extracts parameters from filter attribute strings.
 */
class SPW_Parameter_Extractor {

    /**
     * Known parameter names and their types.
     *
     * @var array
     */
    private $known_params = array(
        'type'           => 'string',
        'location'       => 'string',
        'features'       => 'string',
        'perpage'        => 'integer',
        'listing_type'   => 'string',
        'ownfirst'       => 'boolean',
        'order'          => 'string',
        'ref_no'         => 'string',
        'shortlist'      => 'boolean',
        'list_price_min' => 'integer',
        'list_price_max' => 'integer',
        'status'         => 'string',
        'tag'            => 'string',
        'beds_min'       => 'integer',
        'beds_max'       => 'integer',
        'baths_min'      => 'integer',
        'baths_max'      => 'integer',
        'built_min'      => 'integer',
        'built_max'      => 'integer',
        'plot_min'       => 'integer',
        'plot_max'       => 'integer',
        'columns'        => 'integer',
        'template'       => 'integer',
        'own'            => 'boolean',
    );

    /**
     * Extract parameters from a filter string.
     *
     * Format: "key=value key2=value2 key3=value3"
     *
     * @param string $filter_string Filter attribute value.
     * @return array
     */
    public function extract_filter_params( $filter_string ) {
        if ( empty( $filter_string ) ) {
            return array();
        }

        $params = array();

        // Pattern for key=value pairs (value can contain commas for lists).
        // Handles: type=2,3,4 location=72 features=163.
        $pattern = '/([a-zA-Z_][a-zA-Z0-9_]*)\s*=\s*([^\s]+)/';

        if ( preg_match_all( $pattern, $filter_string, $matches, PREG_SET_ORDER ) ) {
            foreach ( $matches as $match ) {
                $key   = strtolower( $match[1] );
                $value = $match[2];

                // Type cast based on known parameter types.
                $params[ $key ] = $this->cast_value( $key, $value );
            }
        }

        return $params;
    }

    /**
     * Cast value to appropriate type.
     *
     * @param string $key   Parameter key.
     * @param string $value Raw value.
     * @return mixed
     */
    private function cast_value( $key, $value ) {
        if ( ! isset( $this->known_params[ $key ] ) ) {
            return $value;
        }

        switch ( $this->known_params[ $key ] ) {
            case 'integer':
                return is_numeric( $value ) ? intval( $value ) : $value;

            case 'boolean':
                return $this->to_boolean( $value );

            case 'string':
            default:
                return $value;
        }
    }

    /**
     * Convert value to boolean.
     *
     * @param mixed $value Value to convert.
     * @return bool
     */
    private function to_boolean( $value ) {
        if ( is_bool( $value ) ) {
            return $value;
        }

        if ( is_numeric( $value ) ) {
            return (int) $value !== 0;
        }

        $value = strtolower( trim( $value ) );

        return in_array( $value, array( 'true', 'yes', '1', 'on' ), true );
    }

    /**
     * Extract all parameters from a shortcode.
     *
     * Combines direct attributes and filter params.
     *
     * @param array $attributes Parsed shortcode attributes.
     * @return array
     */
    public function extract_all( $attributes ) {
        $params = array();

        foreach ( $attributes as $key => $value ) {
            // Skip filter string, use parsed params.
            if ( 'filter' === $key ) {
                continue;
            }

            // Merge filter params.
            if ( 'filter_params' === $key && is_array( $value ) ) {
                $params = array_merge( $params, $value );
                continue;
            }

            // Cast known params.
            $params[ $key ] = $this->cast_value( $key, $value );
        }

        return $params;
    }

    /**
     * Get parameter type.
     *
     * @param string $key Parameter key.
     * @return string Type name.
     */
    public function get_param_type( $key ) {
        return $this->known_params[ $key ] ?? 'string';
    }

    /**
     * Check if parameter is known.
     *
     * @param string $key Parameter key.
     * @return bool
     */
    public function is_known_param( $key ) {
        return isset( $this->known_params[ $key ] );
    }

    /**
     * Get all known parameter names.
     *
     * @return array
     */
    public function get_known_params() {
        return array_keys( $this->known_params );
    }

    /**
     * Validate parameter value against expected type.
     *
     * @param string $key   Parameter key.
     * @param mixed  $value Value to validate.
     * @return bool
     */
    public function validate_param( $key, $value ) {
        if ( ! isset( $this->known_params[ $key ] ) ) {
            return true; // Unknown params are allowed.
        }

        switch ( $this->known_params[ $key ] ) {
            case 'integer':
                return is_numeric( $value );

            case 'boolean':
                return is_bool( $value ) || in_array( $value, array( '0', '1', 'true', 'false', 'yes', 'no' ), true );

            case 'string':
            default:
                return is_string( $value );
        }
    }

    /**
     * Parse comma-separated values into array.
     *
     * @param string $value Comma-separated string.
     * @return array
     */
    public function parse_csv_value( $value ) {
        if ( empty( $value ) ) {
            return array();
        }

        return array_map( 'trim', explode( ',', $value ) );
    }
}
