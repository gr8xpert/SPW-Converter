<?php
/**
 * Admin AJAX handlers.
 *
 * @package SPW_Converter
 */

/**
 * Handles AJAX requests for admin.
 */
class SPW_Admin_Ajax {

    /**
     * Plugin instance.
     *
     * @var SPW_Converter
     */
    private $plugin;

    /**
     * Constructor.
     *
     * @param SPW_Converter $plugin Plugin instance.
     */
    public function __construct( SPW_Converter $plugin ) {
        $this->plugin = $plugin;

        // Register AJAX actions.
        add_action( 'wp_ajax_spw_run_scan', array( $this, 'run_scan' ) );
        add_action( 'wp_ajax_spw_preview_conversion', array( $this, 'preview_conversion' ) );
        add_action( 'wp_ajax_spw_run_conversion', array( $this, 'run_conversion' ) );
        add_action( 'wp_ajax_spw_rollback_job', array( $this, 'rollback_job' ) );
        add_action( 'wp_ajax_spw_rollback_item', array( $this, 'rollback_item' ) );
        add_action( 'wp_ajax_spw_save_mapping', array( $this, 'save_mapping' ) );
        add_action( 'wp_ajax_spw_delete_mapping', array( $this, 'delete_mapping' ) );
        add_action( 'wp_ajax_spw_export_mappings', array( $this, 'export_mappings' ) );
        add_action( 'wp_ajax_spw_import_mappings', array( $this, 'import_mappings' ) );
        add_action( 'wp_ajax_spw_ai_suggest', array( $this, 'ai_suggest' ) );
        add_action( 'wp_ajax_spw_accept_suggestion', array( $this, 'accept_suggestion' ) );
        add_action( 'wp_ajax_spw_reject_suggestion', array( $this, 'reject_suggestion' ) );
        add_action( 'wp_ajax_spw_test_ai', array( $this, 'test_ai' ) );
        add_action( 'wp_ajax_spw_get_job_progress', array( $this, 'get_job_progress' ) );
    }

    /**
     * Verify request.
     *
     * @return bool
     */
    private function verify_request() {
        if ( ! SPW_Security::check_capability() ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'spw-converter' ) ) );
            return false;
        }

        if ( ! SPW_Security::verify_ajax_nonce( 'spw_admin_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid nonce.', 'spw-converter' ) ) );
            return false;
        }

        return true;
    }

    /**
     * Run database scan.
     */
    public function run_scan() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $options = array(
            'scan_posts'    => ! empty( $_POST['scan_posts'] ),
            'scan_postmeta' => ! empty( $_POST['scan_postmeta'] ),
            'scan_options'  => ! empty( $_POST['scan_options'] ),
        );

        $scanner = $this->plugin->get_scanner();
        $results = $scanner->scan( $options );

        wp_send_json_success( array(
            'results' => $results,
            'message' => sprintf(
                /* translators: %d: Number of shortcodes found */
                __( 'Scan complete. Found %d shortcode occurrences.', 'spw-converter' ),
                $results['summary']['total_found']
            ),
        ) );
    }

    /**
     * Preview conversion.
     */
    public function preview_conversion() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $content = isset( $_POST['content'] ) ? wp_unslash( $_POST['content'] ) : '';

        if ( empty( $content ) ) {
            wp_send_json_error( array( 'message' => __( 'No content provided.', 'spw-converter' ) ) );
            return;
        }

        $engine = $this->plugin->get_conversion_engine();
        $result = $engine->preview( $content );

        wp_send_json_success( array(
            'preview'     => $result,
            'has_changes' => $result['has_changes'],
        ) );
    }

    /**
     * Run conversion.
     */
    public function run_conversion() {
        if ( ! $this->verify_request() ) {
            return;
        }

        global $wpdb;

        $items = isset( $_POST['items'] ) ? json_decode( wp_unslash( $_POST['items'] ), true ) : array();

        if ( empty( $items ) || ! is_array( $items ) ) {
            wp_send_json_error( array( 'message' => __( 'No items selected.', 'spw-converter' ) ) );
            return;
        }

        $engine          = $this->plugin->get_conversion_engine();
        $batch_processor = new SPW_Batch_Processor( $engine );

        // Group items by location (table + row_id + column) to convert all shortcodes in one pass.
        $grouped = array();

        foreach ( $items as $item ) {
            // Validate required fields.
            if ( empty( $item['table'] ) || empty( $item['row_id'] ) || empty( $item['column'] ) || empty( $item['shortcode'] ) ) {
                continue;
            }

            // Create unique key for this content location.
            $key = $item['table'] . '|' . $item['row_id'] . '|' . $item['column'];

            if ( ! isset( $grouped[ $key ] ) ) {
                $grouped[ $key ] = array(
                    'type'       => $item['type'],
                    'table'      => $item['table'],
                    'row_id'     => $item['row_id'],
                    'column'     => $item['column'],
                    'shortcodes' => array(),
                );
            }

            $grouped[ $key ]['shortcodes'][] = $item['shortcode'];
        }

        // Now process each unique location, converting ALL shortcodes in one pass.
        $conversion_items = array();

        foreach ( $grouped as $location ) {
            // Fetch ACTUAL content from database.
            $original_content = $this->get_content_from_db(
                $location['table'],
                $location['row_id'],
                $location['column']
            );

            if ( empty( $original_content ) ) {
                continue;
            }

            // Convert ALL shortcodes in this content.
            $converted_content = $original_content;
            $converted_shortcodes = array();

            foreach ( $location['shortcodes'] as $shortcode ) {
                // Convert the shortcode.
                $result = $engine->convert_shortcode( $shortcode );

                if ( is_wp_error( $result ) ) {
                    continue;
                }

                // Replace this shortcode in the content.
                $converted_content = str_replace(
                    $shortcode,
                    $result['converted'],
                    $converted_content
                );

                $converted_shortcodes[] = $shortcode;
            }

            // Only add if content actually changed.
            if ( $converted_content === $original_content || empty( $converted_shortcodes ) ) {
                continue;
            }

            $conversion_items[] = array(
                'type'              => $location['type'],
                'table'             => $location['table'],
                'row_id'            => $location['row_id'],
                'column'            => $location['column'],
                'original_content'  => $original_content,
                'converted_content' => $converted_content,
                'shortcodes'        => $converted_shortcodes,
            );
        }

        if ( empty( $conversion_items ) ) {
            wp_send_json_error( array( 'message' => __( 'No convertible items found.', 'spw-converter' ) ) );
            return;
        }

        // Create job.
        $job_id = $batch_processor->create_job( $conversion_items );

        // Check settings for sync/async.
        $settings = get_option( 'spw_converter_settings', array() );

        if ( ! empty( $settings['dry_run_mode'] ) ) {
            // Dry run - just preview.
            $results = $batch_processor->process_sync( $job_id, true );
            wp_send_json_success( array(
                'job_id'  => $job_id,
                'dry_run' => true,
                'results' => $results,
                'message' => __( 'Dry run complete. No changes made.', 'spw-converter' ),
            ) );
            return;
        }

        // Start conversion synchronously for reliability.
        $results = $batch_processor->process_sync( $job_id, false );

        // Clear scan cache so preview shows fresh data.
        delete_transient( 'spw_scan_results' );

        wp_send_json_success( array(
            'job_id'    => $job_id,
            'results'   => $results,
            'converted' => $results['succeeded'], // For backward compatibility.
            'message'   => sprintf(
                /* translators: %d: Number of items converted */
                __( 'Conversion complete. %d items converted.', 'spw-converter' ),
                $results['succeeded']
            ),
        ) );
    }

    /**
     * Get content from database.
     *
     * @param string $table  Table name.
     * @param int    $row_id Row ID.
     * @param string $column Column name.
     * @return string|null Content or null.
     */
    private function get_content_from_db( $table, $row_id, $column ) {
        global $wpdb;

        // Validate table is one we expect.
        $allowed_tables = array( $wpdb->posts, $wpdb->postmeta, $wpdb->options );
        if ( ! in_array( $table, $allowed_tables, true ) ) {
            return null;
        }

        // Validate column is allowed.
        $allowed_columns = array( 'post_content', 'meta_value', 'option_value' );
        if ( ! in_array( $column, $allowed_columns, true ) ) {
            return null;
        }

        // Determine ID column based on table.
        if ( $table === $wpdb->posts ) {
            $id_column = 'ID';
        } elseif ( $table === $wpdb->postmeta ) {
            $id_column = 'meta_id';
        } elseif ( $table === $wpdb->options ) {
            $id_column = 'option_id';
        } else {
            return null;
        }

        // Fetch content.
        $content = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT `{$column}` FROM `{$table}` WHERE `{$id_column}` = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $row_id
            )
        );

        return $content;
    }

    /**
     * Rollback a job.
     */
    public function rollback_job() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $job_id = isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '';

        if ( empty( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'No job ID provided.', 'spw-converter' ) ) );
            return;
        }

        $backup_manager = new SPW_Backup_Manager();
        $result         = $backup_manager->rollback_job( $job_id );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array(
            'result'  => $result,
            'message' => sprintf(
                /* translators: %d: Number of items restored */
                __( 'Rollback complete. %d items restored.', 'spw-converter' ),
                $result['restored']
            ),
        ) );
    }

    /**
     * Rollback a single item.
     */
    public function rollback_item() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $history_id = isset( $_POST['history_id'] ) ? absint( $_POST['history_id'] ) : 0;

        if ( empty( $history_id ) ) {
            wp_send_json_error( array( 'message' => __( 'No history ID provided.', 'spw-converter' ) ) );
            return;
        }

        $backup_manager = new SPW_Backup_Manager();
        $result         = $backup_manager->rollback_item( $history_id );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array(
            'message' => __( 'Item restored successfully.', 'spw-converter' ),
        ) );
    }

    /**
     * Save a mapping.
     */
    public function save_mapping() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $shortcode_name = isset( $_POST['shortcode_name'] )
            ? sanitize_key( wp_unslash( $_POST['shortcode_name'] ) )
            : '';

        if ( empty( $shortcode_name ) ) {
            wp_send_json_error( array( 'message' => __( 'Shortcode name required.', 'spw-converter' ) ) );
            return;
        }

        $data = SPW_Security::sanitize_mapping( $_POST );

        $mapping_config = $this->plugin->get_mapping_config();
        $result         = $mapping_config->save_shortcode_mapping( $shortcode_name, $data );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array(
            'id'      => $result,
            'message' => __( 'Mapping saved.', 'spw-converter' ),
        ) );
    }

    /**
     * Delete a mapping.
     */
    public function delete_mapping() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $shortcode_name = isset( $_POST['shortcode_name'] )
            ? sanitize_key( wp_unslash( $_POST['shortcode_name'] ) )
            : '';

        if ( empty( $shortcode_name ) ) {
            wp_send_json_error( array( 'message' => __( 'Shortcode name required.', 'spw-converter' ) ) );
            return;
        }

        $mapping_config = $this->plugin->get_mapping_config();
        $result         = $mapping_config->delete_shortcode_mapping( $shortcode_name );

        if ( ! $result ) {
            wp_send_json_error( array( 'message' => __( 'Failed to delete mapping.', 'spw-converter' ) ) );
            return;
        }

        wp_send_json_success( array(
            'message' => __( 'Mapping deleted.', 'spw-converter' ),
        ) );
    }

    /**
     * Export mappings.
     */
    public function export_mappings() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $exporter = new SPW_Mapping_Exporter();
        $json     = $exporter->export_all();

        wp_send_json_success( array(
            'json'     => $json,
            'filename' => 'spw-mappings-' . gmdate( 'Y-m-d' ) . '.json',
        ) );
    }

    /**
     * Import mappings.
     */
    public function import_mappings() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $json = isset( $_POST['json'] ) ? wp_unslash( $_POST['json'] ) : '';

        if ( empty( $json ) ) {
            wp_send_json_error( array( 'message' => __( 'No import data provided.', 'spw-converter' ) ) );
            return;
        }

        $exporter = new SPW_Mapping_Exporter();

        // Validate first.
        $valid = $exporter->validate( $json );

        if ( is_wp_error( $valid ) ) {
            wp_send_json_error( array( 'message' => $valid->get_error_message() ) );
            return;
        }

        // Import.
        $overwrite = ! empty( $_POST['overwrite'] );
        $results   = $exporter->import( $json, array( 'overwrite' => $overwrite ) );

        if ( is_wp_error( $results ) ) {
            wp_send_json_error( array( 'message' => $results->get_error_message() ) );
            return;
        }

        wp_send_json_success( array(
            'results' => $results,
            'message' => sprintf(
                /* translators: %1$d: Shortcodes imported, %2$d: Parameters imported */
                __( 'Imported %1$d shortcode mappings and %2$d parameter mappings.', 'spw-converter' ),
                $results['shortcodes']['imported'],
                $results['parameters']['imported']
            ),
        ) );
    }

    /**
     * Get AI suggestion.
     */
    public function ai_suggest() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $shortcode = isset( $_POST['shortcode'] )
            ? sanitize_key( wp_unslash( $_POST['shortcode'] ) )
            : '';

        if ( empty( $shortcode ) ) {
            wp_send_json_error( array( 'message' => __( 'Shortcode name required.', 'spw-converter' ) ) );
            return;
        }

        $context = isset( $_POST['context'] )
            ? json_decode( wp_unslash( $_POST['context'] ), true )
            : array();

        $suggestion_engine = new SPW_AI_Suggestion_Engine();
        $result            = $suggestion_engine->suggest_mapping( $shortcode, $context );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array(
            'suggestion' => $result,
        ) );
    }

    /**
     * Accept AI suggestion.
     */
    public function accept_suggestion() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $suggestion_id = isset( $_POST['suggestion_id'] ) ? absint( $_POST['suggestion_id'] ) : 0;

        if ( empty( $suggestion_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Suggestion ID required.', 'spw-converter' ) ) );
            return;
        }

        $suggestion_engine = new SPW_AI_Suggestion_Engine();
        $result            = $suggestion_engine->accept_suggestion( $suggestion_id );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array(
            'message' => __( 'Suggestion accepted and mapping created.', 'spw-converter' ),
        ) );
    }

    /**
     * Reject AI suggestion.
     */
    public function reject_suggestion() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $suggestion_id = isset( $_POST['suggestion_id'] ) ? absint( $_POST['suggestion_id'] ) : 0;

        if ( empty( $suggestion_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Suggestion ID required.', 'spw-converter' ) ) );
            return;
        }

        $suggestion_engine = new SPW_AI_Suggestion_Engine();
        $result            = $suggestion_engine->reject_suggestion( $suggestion_id );

        if ( ! $result ) {
            wp_send_json_error( array( 'message' => __( 'Failed to reject suggestion.', 'spw-converter' ) ) );
            return;
        }

        wp_send_json_success( array(
            'message' => __( 'Suggestion rejected.', 'spw-converter' ),
        ) );
    }

    /**
     * Test AI connection.
     */
    public function test_ai() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $ai_client = new SPW_AI_Client();
        $result    = $ai_client->test_connection();

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array(
            'message' => __( 'AI connection successful!', 'spw-converter' ),
        ) );
    }

    /**
     * Get job progress.
     */
    public function get_job_progress() {
        if ( ! $this->verify_request() ) {
            return;
        }

        $job_id = isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '';

        if ( empty( $job_id ) ) {
            wp_send_json_error( array( 'message' => __( 'No job ID provided.', 'spw-converter' ) ) );
            return;
        }

        $batch_processor = new SPW_Batch_Processor( $this->plugin->get_conversion_engine() );
        $progress        = $batch_processor->get_progress( $job_id );

        if ( ! $progress ) {
            wp_send_json_error( array( 'message' => __( 'Job not found.', 'spw-converter' ) ) );
            return;
        }

        wp_send_json_success( array(
            'progress' => $progress,
        ) );
    }
}
