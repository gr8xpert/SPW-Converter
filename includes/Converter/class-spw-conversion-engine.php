<?php
/**
 * Conversion engine.
 *
 * @package SPW_Converter
 */

/**
 * Main conversion logic.
 */
class SPW_Converter_Engine {

    /**
     * Mapping configuration.
     *
     * @var SPW_Mapping_Config
     */
    private $mapping_config;

    /**
     * Shortcode parser.
     *
     * @var SPW_Shortcode_Parser
     */
    private $parser;

    /**
     * Output generator.
     *
     * @var SPW_Output_Generator
     */
    private $output_generator;

    /**
     * Constructor.
     *
     * @param SPW_Mapping_Config $mapping_config Mapping configuration instance.
     */
    public function __construct( SPW_Mapping_Config $mapping_config ) {
        $this->mapping_config   = $mapping_config;
        $this->parser           = new SPW_Shortcode_Parser();
        $this->output_generator = new SPW_Output_Generator( $mapping_config );
    }

    /**
     * Convert a single shortcode.
     *
     * @param string $shortcode_string Full shortcode string.
     * @return array|WP_Error Conversion result or error.
     */
    public function convert_shortcode( $shortcode_string ) {
        // Parse shortcode.
        $parsed = $this->parser->parse( $shortcode_string );

        if ( is_wp_error( $parsed ) ) {
            return $parsed;
        }

        // Get shortcode mapping.
        $shortcode_mapping = $this->mapping_config->get_shortcode_mapping( $parsed['name'] );

        if ( ! $shortcode_mapping ) {
            return new WP_Error(
                'no_mapping',
                sprintf(
                    /* translators: %s: Shortcode name */
                    __( 'No mapping found for shortcode: %s', 'spw-converter' ),
                    $parsed['name']
                )
            );
        }

        // Get all parameters.
        $parameters = $this->parser->get_all_parameters( $parsed );

        // Generate output.
        $output = $this->output_generator->generate( $shortcode_mapping, $parameters );

        return array(
            'original'   => $shortcode_string,
            'converted'  => $output,
            'shortcode'  => $parsed['name'],
            'parameters' => $parameters,
            'mapping'    => $shortcode_mapping,
        );
    }

    /**
     * Convert all shortcodes in content.
     *
     * @param string $content    Content to convert.
     * @param array  $shortcodes List of shortcode names to convert.
     * @return array Conversion result.
     */
    public function convert_content( $content, $shortcodes = array() ) {
        if ( empty( $shortcodes ) ) {
            $scanner    = new SPW_Database_Scanner();
            $shortcodes = $scanner->get_all_shortcode_names();
        }

        // Parse all shortcodes in content.
        $parsed_shortcodes = $this->parser->parse_all( $content, $shortcodes );

        if ( empty( $parsed_shortcodes ) ) {
            return array(
                'original'    => $content,
                'converted'   => $content,
                'changes'     => array(),
                'skipped'     => array(),
                'has_changes' => false,
            );
        }

        $changes      = array();
        $skipped      = array();
        $new_content  = $content;
        $offset_shift = 0;

        // Process in order (position matters for replacement).
        foreach ( $parsed_shortcodes as $parsed ) {
            $shortcode_string = $parsed['original'];
            $result           = $this->convert_shortcode( $shortcode_string );

            if ( is_wp_error( $result ) ) {
                $skipped[] = array(
                    'shortcode' => $shortcode_string,
                    'reason'    => $result->get_error_message(),
                );
                continue;
            }

            // Replace in content.
            $position     = $parsed['position'] + $offset_shift;
            $length       = $parsed['length'];
            $new_content  = substr_replace( $new_content, $result['converted'], $position, $length );
            $offset_shift += strlen( $result['converted'] ) - $length;

            $changes[] = array(
                'original'  => $shortcode_string,
                'converted' => $result['converted'],
                'position'  => $parsed['position'],
            );
        }

        return array(
            'original'    => $content,
            'converted'   => $new_content,
            'changes'     => $changes,
            'skipped'     => $skipped,
            'has_changes' => ! empty( $changes ),
        );
    }

    /**
     * Preview conversion without applying.
     *
     * @param string $content    Content to preview.
     * @param array  $shortcodes Shortcode names.
     * @return array Preview data.
     */
    public function preview( $content, $shortcodes = array() ) {
        $result = $this->convert_content( $content, $shortcodes );

        // Add diff-style comparison.
        if ( $result['has_changes'] ) {
            $result['diff'] = $this->generate_diff( $result['original'], $result['converted'] );
        }

        return $result;
    }

    /**
     * Generate simple diff between original and converted.
     *
     * @param string $original  Original content.
     * @param string $converted Converted content.
     * @return array
     */
    private function generate_diff( $original, $converted ) {
        $original_lines  = explode( "\n", $original );
        $converted_lines = explode( "\n", $converted );

        $diff = array();

        $max_lines = max( count( $original_lines ), count( $converted_lines ) );

        for ( $i = 0; $i < $max_lines; $i++ ) {
            $orig_line = $original_lines[ $i ] ?? '';
            $conv_line = $converted_lines[ $i ] ?? '';

            if ( $orig_line !== $conv_line ) {
                if ( ! empty( $orig_line ) ) {
                    $diff[] = array(
                        'type' => 'remove',
                        'line' => $i + 1,
                        'text' => $orig_line,
                    );
                }
                if ( ! empty( $conv_line ) ) {
                    $diff[] = array(
                        'type' => 'add',
                        'line' => $i + 1,
                        'text' => $conv_line,
                    );
                }
            }
        }

        return $diff;
    }

    /**
     * Check if shortcode can be converted.
     *
     * @param string $shortcode_name Shortcode name.
     * @return bool
     */
    public function can_convert( $shortcode_name ) {
        return $this->mapping_config->has_shortcode_mapping( $shortcode_name );
    }

    /**
     * Get conversion statistics for content.
     *
     * @param string $content    Content to analyze.
     * @param array  $shortcodes Shortcode names.
     * @return array
     */
    public function get_stats( $content, $shortcodes = array() ) {
        if ( empty( $shortcodes ) ) {
            $scanner    = new SPW_Database_Scanner();
            $shortcodes = $scanner->get_all_shortcode_names();
        }

        $parsed = $this->parser->parse_all( $content, $shortcodes );

        $convertible = 0;
        $unmapped    = 0;
        $by_type     = array(
            'listing' => 0,
            'search'  => 0,
        );

        $scanner = new SPW_Database_Scanner();

        foreach ( $parsed as $item ) {
            if ( $this->can_convert( $item['name'] ) ) {
                $convertible++;
            } else {
                $unmapped++;
            }

            $type = $scanner->get_shortcode_type( $item['name'] );
            $by_type[ $type ]++;
        }

        return array(
            'total'       => count( $parsed ),
            'convertible' => $convertible,
            'unmapped'    => $unmapped,
            'by_type'     => $by_type,
        );
    }

    /**
     * Validate content after conversion.
     *
     * @param string $original  Original content.
     * @param string $converted Converted content.
     * @return bool|WP_Error True if valid, error otherwise.
     */
    public function validate_conversion( $original, $converted ) {
        // Check that no shortcodes remain.
        $scanner    = new SPW_Database_Scanner();
        $shortcodes = $scanner->get_all_shortcode_names();

        $remaining = $this->parser->count_shortcodes( $converted, $shortcodes );

        if ( $remaining > 0 ) {
            return new WP_Error(
                'shortcodes_remaining',
                sprintf(
                    /* translators: %d: Number of remaining shortcodes */
                    __( '%d shortcodes were not converted.', 'spw-converter' ),
                    $remaining
                )
            );
        }

        // Basic HTML validation.
        if ( preg_match( '/<div[^>]*class="rs-[^"]*"[^>]*>/', $converted ) === 0 && ! empty( $converted ) ) {
            return new WP_Error(
                'no_output',
                __( 'Conversion produced no valid output.', 'spw-converter' )
            );
        }

        return true;
    }
}
