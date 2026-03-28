<?php
/**
 * AI suggestion engine.
 *
 * @package SPW_Converter
 */

/**
 * Generates mapping suggestions using AI.
 */
class SPW_AI_Suggestion_Engine {

    /**
     * AI client.
     *
     * @var SPW_AI_Client
     */
    private $client;

    /**
     * Mapping configuration.
     *
     * @var SPW_Mapping_Config
     */
    private $mapping_config;

    /**
     * Suggestions table.
     *
     * @var string
     */
    private $table;

    /**
     * Constructor.
     */
    public function __construct() {
        global $wpdb;

        $this->client         = new SPW_AI_Client();
        $this->mapping_config = new SPW_Mapping_Config();
        $this->table          = $wpdb->prefix . 'spw_ai_suggestions';
    }

    /**
     * Suggest mapping for a shortcode.
     *
     * @param string $shortcode_name Shortcode name.
     * @param array  $context        Context data (example usages, etc.).
     * @return array|WP_Error Suggestion or error.
     */
    public function suggest_mapping( $shortcode_name, $context = array() ) {
        if ( ! $this->client->is_enabled() ) {
            return new WP_Error( 'ai_disabled', __( 'AI is not enabled.', 'spw-converter' ) );
        }

        // Build prompt.
        $prompt = $this->build_mapping_prompt( $shortcode_name, $context );

        // Get AI response.
        $response = $this->client->chat(
            array(
                array(
                    'role'    => 'system',
                    'content' => $this->get_system_prompt(),
                ),
                array(
                    'role'    => 'user',
                    'content' => $prompt,
                ),
            ),
            array(
                'temperature' => 0.2,
                'max_tokens'  => 500,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $content = $this->client->get_content( $response );

        if ( empty( $content ) ) {
            return new WP_Error( 'empty_response', __( 'AI returned empty response.', 'spw-converter' ) );
        }

        // Parse AI response.
        $suggestion = $this->parse_suggestion( $content, $shortcode_name );

        // Store suggestion.
        $this->store_suggestion( $shortcode_name, $suggestion, $context );

        return $suggestion;
    }

    /**
     * Get system prompt for AI.
     *
     * @return string
     */
    private function get_system_prompt() {
        $listing_templates = implode( ', ', array_keys( $this->mapping_config->get_listing_templates() ) );
        $search_templates  = implode( ', ', array_keys( $this->mapping_config->get_search_templates() ) );

        return <<<PROMPT
You are a WordPress shortcode migration assistant. You help map legacy InmoTech real estate shortcodes to modern HTML5 templates.

Available listing templates: {$listing_templates}
Available search templates: {$search_templates}

When suggesting mappings, respond in JSON format:
{
    "shortcode_type": "listing" or "search",
    "target_class": "suggested template class",
    "confidence": 0.0-1.0,
    "reasoning": "brief explanation"
}

Base your suggestion on:
1. Shortcode name patterns (e.g., "2020marbella" suggests a listing template)
2. Any context provided about how the shortcode is used
3. Search-related keywords for search templates (search, horizontal, vertical, tab)
4. Listing-related patterns for listing templates (prop, slider, style numbers)
PROMPT;
    }

    /**
     * Build mapping prompt.
     *
     * @param string $shortcode_name Shortcode name.
     * @param array  $context        Context data.
     * @return string
     */
    private function build_mapping_prompt( $shortcode_name, $context ) {
        $prompt = "Suggest a template mapping for the shortcode: [{$shortcode_name}]\n\n";

        if ( ! empty( $context['examples'] ) ) {
            $prompt .= "Example usages found:\n";
            foreach ( array_slice( $context['examples'], 0, 3 ) as $example ) {
                $prompt .= "- {$example}\n";
            }
            $prompt .= "\n";
        }

        if ( ! empty( $context['count'] ) ) {
            $prompt .= "This shortcode appears {$context['count']} times in the database.\n\n";
        }

        $prompt .= "Based on the shortcode name and any context, suggest the most appropriate template mapping.";

        return $prompt;
    }

    /**
     * Parse AI suggestion response.
     *
     * @param string $content        AI response content.
     * @param string $shortcode_name Shortcode name.
     * @return array
     */
    private function parse_suggestion( $content, $shortcode_name ) {
        // Try to extract JSON from response.
        $json_match = preg_match( '/\{[^}]+\}/', $content, $matches );

        if ( $json_match ) {
            $parsed = json_decode( $matches[0], true );

            if ( $parsed && isset( $parsed['target_class'] ) ) {
                return array(
                    'shortcode_name'  => $shortcode_name,
                    'shortcode_type'  => $parsed['shortcode_type'] ?? 'listing',
                    'target_class'    => $parsed['target_class'],
                    'confidence'      => floatval( $parsed['confidence'] ?? 0.5 ),
                    'reasoning'       => $parsed['reasoning'] ?? '',
                );
            }
        }

        // Fallback: try to extract template name from text.
        $scanner = new SPW_Database_Scanner();
        $type    = $scanner->get_shortcode_type( $shortcode_name );

        $default_class = 'listing' === $type
            ? 'rs-listing-template-01'
            : 'rs-search-template-01';

        return array(
            'shortcode_name'  => $shortcode_name,
            'shortcode_type'  => $type,
            'target_class'    => $default_class,
            'confidence'      => 0.3,
            'reasoning'       => 'Could not parse AI response. Using default template.',
        );
    }

    /**
     * Store suggestion in database.
     *
     * @param string $shortcode_name Shortcode name.
     * @param array  $suggestion     Suggestion data.
     * @param array  $context        Original context.
     */
    private function store_suggestion( $shortcode_name, $suggestion, $context ) {
        global $wpdb;

        $wpdb->insert(
            $this->table,
            array(
                'shortcode'         => $shortcode_name,
                'shortcode_context' => wp_json_encode( $context ),
                'suggested_mapping' => wp_json_encode( $suggestion ),
                'confidence_score'  => $suggestion['confidence'],
                'reasoning'         => $suggestion['reasoning'],
            ),
            array( '%s', '%s', '%s', '%f', '%s' )
        );
    }

    /**
     * Get stored suggestions.
     *
     * @param array $args Query arguments.
     * @return array
     */
    public function get_suggestions( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'status'       => '',
            'min_confidence' => 0,
            'per_page'     => 50,
            'page'         => 1,
        );

        $args = wp_parse_args( $args, $defaults );

        $where  = array( '1=1' );
        $values = array();

        if ( ! empty( $args['status'] ) ) {
            if ( 'pending' === $args['status'] ) {
                $where[] = 'user_accepted IS NULL';
            } elseif ( 'accepted' === $args['status'] ) {
                $where[] = 'user_accepted = 1';
            } elseif ( 'rejected' === $args['status'] ) {
                $where[] = 'user_accepted = 0';
            }
        }

        if ( $args['min_confidence'] > 0 ) {
            $where[]  = 'confidence_score >= %f';
            $values[] = $args['min_confidence'];
        }

        $where_sql = implode( ' AND ', $where );
        $offset    = ( $args['page'] - 1 ) * $args['per_page'];

        $values[] = $args['per_page'];
        $values[] = $offset;

        $sql = "SELECT * FROM {$this->table} WHERE {$where_sql} ORDER BY created_at DESC LIMIT %d OFFSET %d";

        return $wpdb->get_results( $wpdb->prepare( $sql, $values ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }

    /**
     * Accept a suggestion.
     *
     * @param int $suggestion_id Suggestion ID.
     * @return bool|WP_Error
     */
    public function accept_suggestion( $suggestion_id ) {
        global $wpdb;

        // Get suggestion.
        $suggestion = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table} WHERE id = %d",
                $suggestion_id
            )
        );

        if ( ! $suggestion ) {
            return new WP_Error( 'not_found', __( 'Suggestion not found.', 'spw-converter' ) );
        }

        $mapping_data = json_decode( $suggestion->suggested_mapping, true );

        // Create the mapping.
        $result = $this->mapping_config->save_shortcode_mapping(
            $suggestion->shortcode,
            array(
                'shortcode_type' => $mapping_data['shortcode_type'],
                'target_class'   => $mapping_data['target_class'],
                'description'    => 'AI suggested: ' . $mapping_data['reasoning'],
            )
        );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        // Mark as accepted.
        $wpdb->update(
            $this->table,
            array(
                'user_accepted' => 1,
                'reviewed_at'   => current_time( 'mysql' ),
            ),
            array( 'id' => $suggestion_id ),
            array( '%d', '%s' ),
            array( '%d' )
        );

        return true;
    }

    /**
     * Reject a suggestion.
     *
     * @param int $suggestion_id Suggestion ID.
     * @return bool
     */
    public function reject_suggestion( $suggestion_id ) {
        global $wpdb;

        return false !== $wpdb->update(
            $this->table,
            array(
                'user_accepted' => 0,
                'reviewed_at'   => current_time( 'mysql' ),
            ),
            array( 'id' => $suggestion_id ),
            array( '%d', '%s' ),
            array( '%d' )
        );
    }

    /**
     * Bulk suggest mappings for unmapped shortcodes.
     *
     * @param array $shortcodes Shortcodes to suggest for.
     * @return array Results.
     */
    public function bulk_suggest( $shortcodes ) {
        $results = array(
            'suggested' => 0,
            'failed'    => 0,
            'errors'    => array(),
        );

        foreach ( $shortcodes as $shortcode ) {
            $name    = is_array( $shortcode ) ? $shortcode['name'] : $shortcode;
            $context = is_array( $shortcode ) ? $shortcode : array();

            $result = $this->suggest_mapping( $name, $context );

            if ( is_wp_error( $result ) ) {
                $results['failed']++;
                $results['errors'][ $name ] = $result->get_error_message();
            } else {
                $results['suggested']++;
            }

            // Small delay to avoid rate limiting.
            usleep( 500000 ); // 0.5 seconds.
        }

        return $results;
    }

    /**
     * Get suggestion statistics.
     *
     * @return array
     */
    public function get_stats() {
        global $wpdb;

        return array(
            'total'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table}" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'pending'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table} WHERE user_accepted IS NULL" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'accepted' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table} WHERE user_accepted = 1" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'rejected' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table} WHERE user_accepted = 0" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'avg_confidence' => (float) $wpdb->get_var( "SELECT AVG(confidence_score) FROM {$this->table}" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        );
    }
}
