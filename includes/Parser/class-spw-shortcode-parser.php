<?php
/**
 * Shortcode parser.
 *
 * @package SPW_Converter
 */

/**
 * Parses shortcode strings into structured data.
 */
class SPW_Shortcode_Parser {

    /**
     * Parameter extractor instance.
     *
     * @var SPW_Parameter_Extractor
     */
    private $extractor;

    /**
     * Constructor.
     */
    public function __construct() {
        $this->extractor = new SPW_Parameter_Extractor();
    }

    /**
     * Parse a single shortcode string.
     *
     * @param string $shortcode_string Full shortcode string including brackets.
     * @return array|WP_Error Parsed data or error.
     */
    public function parse( $shortcode_string ) {
        // Validate input.
        if ( empty( $shortcode_string ) || ! is_string( $shortcode_string ) ) {
            return new WP_Error( 'invalid_input', __( 'Invalid shortcode string.', 'spw-converter' ) );
        }

        // Remove whitespace.
        $shortcode_string = trim( $shortcode_string );

        // Match shortcode pattern.
        if ( ! preg_match( '/^\[([a-zA-Z0-9_]+)([^\]]*)\]$/', $shortcode_string, $matches ) ) {
            return new WP_Error( 'parse_failed', __( 'Could not parse shortcode.', 'spw-converter' ) );
        }

        $name       = strtolower( $matches[1] );
        $attrs_str  = trim( $matches[2] );

        // Parse attributes.
        $attributes = $this->parse_attributes( $attrs_str );

        return array(
            'original'   => $shortcode_string,
            'name'       => $name,
            'attributes' => $attributes,
            'raw_attrs'  => $attrs_str,
        );
    }

    /**
     * Parse shortcode attributes string.
     *
     * @param string $attrs_str Attributes string.
     * @return array
     */
    public function parse_attributes( $attrs_str ) {
        if ( empty( $attrs_str ) ) {
            return array();
        }

        $attributes = array();

        // Handle quoted attributes (e.g., filter="...")
        $pattern = '/([a-zA-Z_][a-zA-Z0-9_]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s\]]+))/';

        if ( preg_match_all( $pattern, $attrs_str, $matches, PREG_SET_ORDER ) ) {
            foreach ( $matches as $match ) {
                $key = strtolower( $match[1] );
                // Value is in one of the capture groups depending on quote type.
                $value = isset( $match[2] ) && '' !== $match[2] ? $match[2] :
                        ( isset( $match[3] ) && '' !== $match[3] ? $match[3] :
                        ( isset( $match[4] ) ? $match[4] : '' ) );

                // Check if this is a filter attribute with nested key=value pairs.
                if ( 'filter' === $key ) {
                    $attributes['filter']        = $value;
                    $attributes['filter_params'] = $this->extractor->extract_filter_params( $value );
                } else {
                    $attributes[ $key ] = $value;
                }
            }
        }

        return $attributes;
    }

    /**
     * Parse all shortcodes in content.
     *
     * @param string $content     Content to parse.
     * @param array  $shortcodes  List of shortcode names to find.
     * @return array Array of parsed shortcodes with positions.
     */
    public function parse_all( $content, $shortcodes ) {
        if ( empty( $content ) || empty( $shortcodes ) ) {
            return array();
        }

        $results = array();

        // Build regex pattern.
        $shortcode_names = implode( '|', array_map( 'preg_quote', $shortcodes ) );
        $pattern         = '/\[(' . $shortcode_names . ')([^\]]*)\]/i';

        if ( preg_match_all( $pattern, $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
            foreach ( $matches as $match ) {
                $full_shortcode = $match[0][0];
                $position       = $match[0][1];

                $parsed = $this->parse( $full_shortcode );

                if ( ! is_wp_error( $parsed ) ) {
                    $parsed['position'] = $position;
                    $parsed['length']   = strlen( $full_shortcode );
                    $results[]          = $parsed;
                }
            }
        }

        return $results;
    }

    /**
     * Get all parameters from a parsed shortcode.
     *
     * @param array $parsed Parsed shortcode data.
     * @return array Flat array of all parameters.
     */
    public function get_all_parameters( $parsed ) {
        $params = array();

        if ( ! isset( $parsed['attributes'] ) ) {
            return $params;
        }

        foreach ( $parsed['attributes'] as $key => $value ) {
            // Skip the raw filter string, use parsed params instead.
            if ( 'filter' === $key ) {
                continue;
            }

            // Merge filter params.
            if ( 'filter_params' === $key && is_array( $value ) ) {
                $params = array_merge( $params, $value );
                continue;
            }

            $params[ $key ] = $value;
        }

        return $params;
    }

    /**
     * Validate parsed shortcode has required data.
     *
     * @param array $parsed Parsed shortcode data.
     * @return bool|WP_Error True if valid, error otherwise.
     */
    public function validate( $parsed ) {
        if ( empty( $parsed['name'] ) ) {
            return new WP_Error( 'missing_name', __( 'Shortcode name is required.', 'spw-converter' ) );
        }

        if ( ! is_array( $parsed['attributes'] ) ) {
            return new WP_Error( 'invalid_attributes', __( 'Attributes must be an array.', 'spw-converter' ) );
        }

        return true;
    }

    /**
     * Check if content contains any of the specified shortcodes.
     *
     * @param string $content    Content to check.
     * @param array  $shortcodes Shortcode names.
     * @return bool
     */
    public function has_shortcodes( $content, $shortcodes ) {
        if ( empty( $content ) || empty( $shortcodes ) ) {
            return false;
        }

        $shortcode_names = implode( '|', array_map( 'preg_quote', $shortcodes ) );
        $pattern         = '/\[(' . $shortcode_names . ')[\s\]]/i';

        return preg_match( $pattern, $content ) === 1;
    }

    /**
     * Count shortcodes in content.
     *
     * @param string $content    Content to check.
     * @param array  $shortcodes Shortcode names.
     * @return int
     */
    public function count_shortcodes( $content, $shortcodes ) {
        if ( empty( $content ) || empty( $shortcodes ) ) {
            return 0;
        }

        $shortcode_names = implode( '|', array_map( 'preg_quote', $shortcodes ) );
        $pattern         = '/\[(' . $shortcode_names . ')[^\]]*\]/i';

        return preg_match_all( $pattern, $content, $matches );
    }
}
