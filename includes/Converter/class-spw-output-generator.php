<?php
/**
 * Output generator for converted shortcodes.
 *
 * @package SPW_Converter
 */

/**
 * Generates HTML output from shortcode data.
 */
class SPW_Output_Generator {

    /**
     * Mapping configuration.
     *
     * @var SPW_Mapping_Config
     */
    private $mapping_config;

    /**
     * Constructor.
     *
     * @param SPW_Mapping_Config $mapping_config Mapping configuration instance.
     */
    public function __construct( SPW_Mapping_Config $mapping_config ) {
        $this->mapping_config = $mapping_config;
    }

    /**
     * Generate HTML output.
     *
     * @param array $shortcode_mapping Shortcode mapping data.
     * @param array $parameters        Extracted parameters.
     * @return string Generated HTML.
     */
    public function generate( $shortcode_mapping, $parameters ) {
        $tag        = $shortcode_mapping['target_tag'] ?? 'div';
        $class      = $shortcode_mapping['target_class'] ?? '';
        $attributes = $this->build_data_attributes( $parameters );

        // Build HTML.
        $html = sprintf(
            '<%s class="%s"%s></%s>',
            esc_attr( $tag ),
            esc_attr( $class ),
            $attributes,
            esc_attr( $tag )
        );

        return $html;
    }

    /**
     * Build data attributes string from parameters.
     *
     * @param array $parameters Parameters to convert.
     * @return string Data attributes string.
     */
    private function build_data_attributes( $parameters ) {
        if ( empty( $parameters ) ) {
            return '';
        }

        $attributes   = array();
        $param_mappings = $this->mapping_config->get_parameter_mappings();

        foreach ( $parameters as $param_name => $value ) {
            // Skip filter_params as they're already expanded.
            if ( 'filter_params' === $param_name || 'filter' === $param_name ) {
                continue;
            }

            // Get mapping for this parameter.
            $mapping = $param_mappings[ $param_name ] ?? null;

            if ( ! $mapping ) {
                // Unknown parameter - skip or add as-is.
                continue;
            }

            // Transform value.
            $transformed_value = $this->transform_value(
                $value,
                $mapping['value_type'],
                $mapping['transform_rule']
            );

            // Skip if transform returns null (e.g., for 1_to_present with 0).
            if ( null === $transformed_value ) {
                continue;
            }

            // Add attribute.
            $data_attr = $mapping['data_attribute'];

            // Handle boolean presence attributes.
            if ( 'present' === $transformed_value ) {
                $attributes[] = $data_attr;
            } else {
                $attributes[] = sprintf( '%s="%s"', $data_attr, esc_attr( $transformed_value ) );
            }
        }

        if ( empty( $attributes ) ) {
            return '';
        }

        return "\n     " . implode( "\n     ", $attributes );
    }

    /**
     * Transform parameter value according to rules.
     *
     * @param mixed  $value          Original value.
     * @param string $value_type     Value type (string, integer, boolean).
     * @param string $transform_rule Transform rule to apply.
     * @return mixed|null Transformed value or null to skip.
     */
    private function transform_value( $value, $value_type, $transform_rule ) {
        switch ( $transform_rule ) {
            case 'direct':
                return $this->cast_value( $value, $value_type );

            case '1_to_true':
                // Convert 1/0 to "true"/"false".
                $bool_val = $this->to_boolean( $value );
                return $bool_val ? 'true' : 'false';

            case '1_to_present':
                // Only add attribute if truthy.
                return $this->to_boolean( $value ) ? 'present' : null;

            case 'sale_to_true':
                // status="sale" becomes data-rs-featured="true".
                return 'sale' === strtolower( $value ) ? 'true' : 'false';

            default:
                return $value;
        }
    }

    /**
     * Cast value to specified type.
     *
     * @param mixed  $value Value to cast.
     * @param string $type  Target type.
     * @return mixed
     */
    private function cast_value( $value, $type ) {
        switch ( $type ) {
            case 'integer':
                return (string) intval( $value );

            case 'boolean':
                return $this->to_boolean( $value ) ? 'true' : 'false';

            case 'string':
            default:
                return (string) $value;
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

        $value = strtolower( trim( (string) $value ) );
        return in_array( $value, array( 'true', 'yes', '1', 'on' ), true );
    }

    /**
     * Generate preview HTML with highlighting.
     *
     * @param array $shortcode_mapping Shortcode mapping data.
     * @param array $parameters        Parameters.
     * @return string HTML with preview styling.
     */
    public function generate_preview( $shortcode_mapping, $parameters ) {
        $html = $this->generate( $shortcode_mapping, $parameters );

        // Add preview wrapper.
        return sprintf(
            '<div class="spw-preview-output"><code>%s</code></div>',
            esc_html( $html )
        );
    }

    /**
     * Format HTML output for display.
     *
     * @param string $html HTML to format.
     * @return string Formatted HTML.
     */
    public function format_for_display( $html ) {
        // Pretty print with indentation.
        $formatted = preg_replace( '/>\s*</', ">\n<", $html );
        $formatted = preg_replace( '/\s+/', ' ', $formatted );

        return trim( $formatted );
    }

    /**
     * Get attribute preview for a single parameter.
     *
     * @param string $param_name Parameter name.
     * @param mixed  $value      Parameter value.
     * @return string|null Attribute string or null.
     */
    public function preview_attribute( $param_name, $value ) {
        $param_mappings = $this->mapping_config->get_parameter_mappings();
        $mapping        = $param_mappings[ $param_name ] ?? null;

        if ( ! $mapping ) {
            return null;
        }

        $transformed = $this->transform_value(
            $value,
            $mapping['value_type'],
            $mapping['transform_rule']
        );

        if ( null === $transformed ) {
            return null;
        }

        if ( 'present' === $transformed ) {
            return $mapping['data_attribute'];
        }

        return sprintf( '%s="%s"', $mapping['data_attribute'], esc_attr( $transformed ) );
    }
}
