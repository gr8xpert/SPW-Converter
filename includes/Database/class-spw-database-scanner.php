<?php
/**
 * Database scanner for finding shortcodes.
 *
 * @package SPW_Converter
 */

/**
 * Scans WordPress database for legacy shortcodes.
 */
class SPW_Database_Scanner {

    /**
     * Known listing shortcodes.
     *
     * @var array
     */
    private static $listing_shortcodes = array(
        '2020manilva', '2020ibiza', '2020estepona', '2020sotogrande', '2020elviria',
        '2020madrid', '2020marbella', '2020extra', '2020costablanca', '2020puertobanus',
        '2020homepro', '2020cordoba', '2020inmolink', '2020quintestate', '2020alicante',
        '2020malaga', '2020almeria', '2020agentpro', '2020cdsproperty', '2020valencia', '2020barcelona',
        'footer_prop', 'ft_prop_style1', 'ft_prop_style2', 'ft_prop_style3',
        'property_slider_style01', 'property_slider_style02', 'property_slider_style03',
    );

    /**
     * Known search shortcodes.
     *
     * @var array
     */
    private static $search_shortcodes = array(
        'horizontal_search', 'inmotech_search', 'tab_search', 'one_line_search',
        'valencia_search', 'agentpro_search', 'inmolink_search', 'homepro_search',
        'vertical_search', 'vertical_expand_search', 'kyero_search',
    );

    /**
     * Get all known shortcode names.
     *
     * @return array
     */
    public function get_all_shortcode_names() {
        return array_merge( self::$listing_shortcodes, self::$search_shortcodes );
    }

    /**
     * Get listing shortcode names.
     *
     * @return array
     */
    public function get_listing_shortcodes() {
        return self::$listing_shortcodes;
    }

    /**
     * Get search shortcode names.
     *
     * @return array
     */
    public function get_search_shortcodes() {
        return self::$search_shortcodes;
    }

    /**
     * Run full database scan.
     *
     * @param array $options Scan options.
     * @return array Scan results.
     */
    public function scan( $options = array() ) {
        global $wpdb;

        // FIRST: Clear ALL previous results.
        delete_transient( 'spw_scan_results' );
        delete_transient( 'spw_scan_progress' );

        $defaults = array(
            'scan_posts'    => true,
            'scan_postmeta' => true,
            'scan_options'  => true,
        );

        $options = wp_parse_args( $options, $defaults );

        // Initialize fresh results array.
        $results = array(
            'shortcodes' => array(),
            'locations'  => array(),
            'summary'    => array(
                'total_found'       => 0,
                'unique_shortcodes' => 0,
                'listing_count'     => 0,
                'search_count'      => 0,
                'unmapped_count'    => 0,
            ),
            'scan_time'  => 0,
            'debug'      => array(),
        );

        $start_time = microtime( true );

        // Build the shortcode pattern once.
        $all_shortcodes = $this->get_all_shortcode_names();
        $pattern = $this->build_pattern( $all_shortcodes );

        // Scan posts.
        if ( $options['scan_posts'] ) {
            $this->scan_posts_table( $results, $pattern, $all_shortcodes );
        }

        // Scan postmeta.
        if ( $options['scan_postmeta'] ) {
            $this->scan_postmeta_table( $results, $pattern, $all_shortcodes );
        }

        // Scan options.
        if ( $options['scan_options'] ) {
            $this->scan_options_table( $results, $pattern, $all_shortcodes );
        }

        $results['scan_time'] = microtime( true ) - $start_time;

        // Calculate summary.
        $this->calculate_summary( $results );

        // Store in transient.
        set_transient( 'spw_scan_results', $results, HOUR_IN_SECONDS );

        return $results;
    }

    /**
     * Build regex pattern for shortcode detection.
     *
     * @param array $shortcodes List of shortcode names.
     * @return string Regex pattern.
     */
    private function build_pattern( $shortcodes ) {
        // Sort by length DESC to match longer names first.
        usort( $shortcodes, function( $a, $b ) {
            return strlen( $b ) - strlen( $a );
        });

        $escaped = array_map( function( $s ) {
            return preg_quote( $s, '/' );
        }, $shortcodes );

        $names = implode( '|', $escaped );

        // Pattern matches [shortcode] or [shortcode attr="value"]
        // The (?:...) is non-capturing group
        return '/\[(' . $names . ')(?:\]|\s+[^\]]*\])/i';
    }

    /**
     * Scan wp_posts table.
     *
     * @param array  $results    Results array (by reference).
     * @param string $pattern    Regex pattern.
     * @param array  $shortcodes All shortcode names.
     */
    private function scan_posts_table( &$results, $pattern, $shortcodes ) {
        global $wpdb;

        // Simple query - get ALL posts with any bracket that might be a shortcode.
        // We'll filter with PHP regex for accuracy.
        $posts = $wpdb->get_results(
            "SELECT ID, post_title, post_content, post_type, post_status
            FROM {$wpdb->posts}
            WHERE post_content LIKE '%[%'
            AND post_content LIKE '%]%'
            AND post_status IN ('publish', 'draft', 'private', 'pending', 'future')
            AND post_type NOT IN ('revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'wp_global_styles')"
        );

        $results['debug']['posts_checked'] = count( $posts );

        if ( empty( $posts ) ) {
            return;
        }

        foreach ( $posts as $post ) {
            if ( empty( $post->post_content ) ) {
                continue;
            }

            $this->extract_from_content(
                $post->post_content,
                $pattern,
                $shortcodes,
                $results,
                array(
                    'type'        => 'post',
                    'table'       => $wpdb->posts,
                    'row_id'      => $post->ID,
                    'column'      => 'post_content',
                    'post_title'  => $post->post_title,
                    'post_type'   => $post->post_type,
                    'post_status' => $post->post_status,
                    'edit_link'   => admin_url( 'post.php?post=' . $post->ID . '&action=edit' ),
                )
            );
        }
    }

    /**
     * Scan wp_postmeta table.
     *
     * @param array  $results    Results array (by reference).
     * @param string $pattern    Regex pattern.
     * @param array  $shortcodes All shortcode names.
     */
    private function scan_postmeta_table( &$results, $pattern, $shortcodes ) {
        global $wpdb;

        $metas = $wpdb->get_results(
            "SELECT pm.meta_id, pm.post_id, pm.meta_key, pm.meta_value, p.post_title
            FROM {$wpdb->postmeta} pm
            LEFT JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_value LIKE '%[%'
            AND pm.meta_value LIKE '%]%'
            AND pm.meta_key NOT LIKE '\_%'"
        );

        $results['debug']['postmeta_checked'] = count( $metas );

        if ( empty( $metas ) ) {
            return;
        }

        foreach ( $metas as $meta ) {
            if ( empty( $meta->meta_value ) ) {
                continue;
            }

            $this->extract_from_content(
                $meta->meta_value,
                $pattern,
                $shortcodes,
                $results,
                array(
                    'type'       => 'postmeta',
                    'table'      => $wpdb->postmeta,
                    'row_id'     => $meta->meta_id,
                    'column'     => 'meta_value',
                    'meta_key'   => $meta->meta_key,
                    'post_id'    => $meta->post_id,
                    'post_title' => $meta->post_title ?: 'Post #' . $meta->post_id,
                    'edit_link'  => admin_url( 'post.php?post=' . $meta->post_id . '&action=edit' ),
                )
            );
        }
    }

    /**
     * Scan wp_options table.
     *
     * @param array  $results    Results array (by reference).
     * @param string $pattern    Regex pattern.
     * @param array  $shortcodes All shortcode names.
     */
    private function scan_options_table( &$results, $pattern, $shortcodes ) {
        global $wpdb;

        $options = $wpdb->get_results(
            "SELECT option_id, option_name, option_value
            FROM {$wpdb->options}
            WHERE option_value LIKE '%[%'
            AND option_value LIKE '%]%'
            AND option_name NOT LIKE '_transient%'
            AND option_name NOT LIKE '_site_transient%'"
        );

        $results['debug']['options_checked'] = count( $options );

        if ( empty( $options ) ) {
            return;
        }

        foreach ( $options as $option ) {
            if ( empty( $option->option_value ) ) {
                continue;
            }

            // Handle serialized data.
            $value = maybe_unserialize( $option->option_value );

            if ( is_array( $value ) || is_object( $value ) ) {
                $this->scan_nested_data( $value, $pattern, $shortcodes, $results, $option );
            } else {
                $this->extract_from_content(
                    $option->option_value,
                    $pattern,
                    $shortcodes,
                    $results,
                    array(
                        'type'        => 'option',
                        'table'       => $wpdb->options,
                        'row_id'      => $option->option_id,
                        'column'      => 'option_value',
                        'option_name' => $option->option_name,
                    )
                );
            }
        }
    }

    /**
     * Recursively scan nested/serialized data.
     *
     * @param mixed  $data       Data to scan.
     * @param string $pattern    Regex pattern.
     * @param array  $shortcodes Shortcode names.
     * @param array  $results    Results array (by reference).
     * @param object $option     Option object.
     * @param string $path       Current path.
     */
    private function scan_nested_data( $data, $pattern, $shortcodes, &$results, $option, $path = '' ) {
        global $wpdb;

        if ( is_array( $data ) ) {
            foreach ( $data as $key => $value ) {
                $new_path = $path ? $path . '.' . $key : (string) $key;
                $this->scan_nested_data( $value, $pattern, $shortcodes, $results, $option, $new_path );
            }
        } elseif ( is_object( $data ) ) {
            foreach ( get_object_vars( $data ) as $key => $value ) {
                $new_path = $path ? $path . '.' . $key : $key;
                $this->scan_nested_data( $value, $pattern, $shortcodes, $results, $option, $new_path );
            }
        } elseif ( is_string( $data ) && strlen( $data ) > 3 && strpos( $data, '[' ) !== false ) {
            $this->extract_from_content(
                $data,
                $pattern,
                $shortcodes,
                $results,
                array(
                    'type'        => 'option',
                    'table'       => $wpdb->options,
                    'row_id'      => $option->option_id,
                    'column'      => 'option_value',
                    'option_name' => $option->option_name,
                    'path'        => $path,
                )
            );
        }
    }

    /**
     * Extract shortcodes from content using regex.
     *
     * @param string $content    Content to scan.
     * @param string $pattern    Regex pattern.
     * @param array  $shortcodes Known shortcode names.
     * @param array  $results    Results array (by reference).
     * @param array  $location   Location metadata.
     */
    private function extract_from_content( $content, $pattern, $shortcodes, &$results, $location ) {
        if ( empty( $content ) || ! is_string( $content ) ) {
            return;
        }

        // Run regex matching.
        if ( ! preg_match_all( $pattern, $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
            return;
        }

        foreach ( $matches as $match ) {
            $full_shortcode = $match[0][0];
            $shortcode_name = strtolower( $match[1][0] );
            $position       = $match[0][1];

            // Double-verify it's a known shortcode.
            if ( ! in_array( $shortcode_name, $shortcodes, true ) ) {
                continue;
            }

            // Determine type.
            $shortcode_type = in_array( $shortcode_name, self::$search_shortcodes, true )
                ? 'search'
                : 'listing';

            // Initialize shortcode entry if needed.
            if ( ! isset( $results['shortcodes'][ $shortcode_name ] ) ) {
                $results['shortcodes'][ $shortcode_name ] = array(
                    'name'       => $shortcode_name,
                    'type'       => $shortcode_type,
                    'count'      => 0,
                    'locations'  => array(),
                    'variations' => array(),
                );
            }

            // Increment count.
            $results['shortcodes'][ $shortcode_name ]['count']++;

            // Track unique variations.
            $normalized = trim( $full_shortcode );
            if ( ! in_array( $normalized, $results['shortcodes'][ $shortcode_name ]['variations'], true ) ) {
                $results['shortcodes'][ $shortcode_name ]['variations'][] = $normalized;
            }

            // Build location entry.
            $location_entry = array_merge( $location, array(
                'shortcode'      => $full_shortcode,
                'shortcode_name' => $shortcode_name,
                'position'       => $position,
            ));

            $results['shortcodes'][ $shortcode_name ]['locations'][] = $location_entry;
            $results['locations'][] = $location_entry;
        }
    }

    /**
     * Calculate summary statistics.
     *
     * @param array $results Results array (by reference).
     */
    private function calculate_summary( &$results ) {
        $listing_count = 0;
        $search_count  = 0;

        foreach ( $results['shortcodes'] as $data ) {
            if ( 'listing' === $data['type'] ) {
                $listing_count += $data['count'];
            } else {
                $search_count += $data['count'];
            }
        }

        $results['summary'] = array(
            'total_found'       => count( $results['locations'] ),
            'unique_shortcodes' => count( $results['shortcodes'] ),
            'listing_count'     => $listing_count,
            'search_count'      => $search_count,
            'unmapped_count'    => $this->count_unmapped( $results ),
        );
    }

    /**
     * Count unmapped shortcodes.
     *
     * @param array $results Results array.
     * @return int
     */
    private function count_unmapped( $results ) {
        global $wpdb;

        $table = $wpdb->prefix . 'spw_shortcode_mappings';

        // Check table exists.
        $exists = $wpdb->get_var( $wpdb->prepare(
            "SHOW TABLES LIKE %s",
            $table
        ));

        if ( ! $exists ) {
            // All are unmapped.
            return count( $results['locations'] );
        }

        $mapped = $wpdb->get_col(
            "SELECT shortcode_name FROM {$table} WHERE is_active = 1"
        );

        $count = 0;
        foreach ( $results['shortcodes'] as $name => $data ) {
            if ( ! in_array( $name, $mapped, true ) ) {
                $count += $data['count'];
            }
        }

        return $count;
    }

    /**
     * Get cached scan results.
     *
     * @return array|false
     */
    public function get_cached_results() {
        return get_transient( 'spw_scan_results' );
    }

    /**
     * Clear cached results.
     */
    public function clear_cache() {
        delete_transient( 'spw_scan_results' );
        delete_transient( 'spw_scan_progress' );
    }

    /**
     * Get shortcode type.
     *
     * @param string $shortcode_name Shortcode name.
     * @return string 'listing' or 'search'.
     */
    public function get_shortcode_type( $shortcode_name ) {
        return in_array( strtolower( $shortcode_name ), self::$search_shortcodes, true )
            ? 'search'
            : 'listing';
    }
}
