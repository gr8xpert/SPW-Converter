<?php
/**
 * Batch processor for large conversions.
 *
 * @package SPW_Converter
 */

/**
 * Handles batch conversion via WP Cron.
 */
class SPW_Batch_Processor {

    /**
     * Conversion engine.
     *
     * @var SPW_Converter_Engine
     */
    private $engine;

    /**
     * Migration repository.
     *
     * @var SPW_Migration_Repo
     */
    private $repo;

    /**
     * Backup manager.
     *
     * @var SPW_Backup_Manager
     */
    private $backup_manager;

    /**
     * Batch size.
     *
     * @var int
     */
    private $batch_size = 50;

    /**
     * Constructor.
     *
     * @param SPW_Converter_Engine $engine Conversion engine.
     */
    public function __construct( SPW_Converter_Engine $engine ) {
        $this->engine         = $engine;
        $this->repo           = new SPW_Migration_Repo();
        $this->backup_manager = new SPW_Backup_Manager();

        // Get batch size from settings.
        $settings = get_option( 'spw_converter_settings', array() );
        if ( isset( $settings['batch_size'] ) ) {
            $this->batch_size = intval( $settings['batch_size'] );
        }
    }

    /**
     * Create a new conversion job.
     *
     * @param array $items Items to convert.
     * @return string Job ID.
     */
    public function create_job( $items ) {
        $job_id = wp_generate_uuid4();

        // Create backup.
        $this->backup_manager->create_backup( $job_id, $items );

        // Store each item in the conversion history table.
        foreach ( $items as $item ) {
            $this->repo->create( array(
                'job_id'            => $job_id,
                'content_type'      => $item['type'] ?? 'post',
                'table_name'        => $item['table'],
                'row_id'            => $item['row_id'],
                'column_name'       => $item['column'],
                'original_content'  => $item['original_content'],
                'converted_content' => $item['converted_content'],
                'shortcodes_found'  => $item['shortcodes'] ?? array(),
                'status'            => 'pending',
            ) );
        }

        // Store job progress.
        set_transient(
            'spw_job_' . $job_id,
            array(
                'status'    => 'pending',
                'total'     => count( $items ),
                'processed' => 0,
                'succeeded' => 0,
                'failed'    => 0,
                'started'   => current_time( 'mysql' ),
            ),
            DAY_IN_SECONDS
        );

        return $job_id;
    }

    /**
     * Start processing a job.
     *
     * @param string $job_id Job ID.
     * @param bool   $async  Whether to process asynchronously.
     * @return bool|WP_Error
     */
    public function start_job( $job_id, $async = true ) {
        $progress = get_transient( 'spw_job_' . $job_id );

        if ( ! $progress ) {
            return new WP_Error( 'job_not_found', __( 'Job not found.', 'spw-converter' ) );
        }

        // Update status.
        $progress['status'] = 'processing';
        set_transient( 'spw_job_' . $job_id, $progress, DAY_IN_SECONDS );

        if ( $async ) {
            // Schedule cron event.
            wp_schedule_single_event( time(), 'spw_batch_conversion_event', array( $job_id ) );
            return true;
        }

        // Process synchronously.
        return $this->process_job( $job_id );
    }

    /**
     * Process a job.
     *
     * @param string $job_id Job ID.
     * @return bool|WP_Error
     */
    public function process_job( $job_id ) {
        $progress = get_transient( 'spw_job_' . $job_id );

        if ( ! $progress ) {
            return new WP_Error( 'job_not_found', __( 'Job not found.', 'spw-converter' ) );
        }

        // Get pending items.
        $items = $this->repo->get_pending( $job_id, $this->batch_size );

        if ( empty( $items ) ) {
            // Job complete.
            $progress['status']    = 'completed';
            $progress['completed'] = current_time( 'mysql' );
            set_transient( 'spw_job_' . $job_id, $progress, DAY_IN_SECONDS );
            return true;
        }

        foreach ( $items as $item ) {
            $this->process_item( $item, $progress );
        }

        // Update progress.
        set_transient( 'spw_job_' . $job_id, $progress, DAY_IN_SECONDS );

        // Check if more items remain.
        $remaining = $this->repo->get_pending( $job_id, 1 );

        if ( ! empty( $remaining ) ) {
            // Schedule next batch.
            wp_schedule_single_event( time() + 1, 'spw_batch_conversion_event', array( $job_id ) );
        } else {
            // Job complete.
            $progress['status']    = 'completed';
            $progress['completed'] = current_time( 'mysql' );
            set_transient( 'spw_job_' . $job_id, $progress, DAY_IN_SECONDS );
        }

        return true;
    }

    /**
     * Process a single item.
     *
     * @param object $item     History item.
     * @param array  $progress Progress array (by reference).
     */
    private function process_item( $item, &$progress ) {
        global $wpdb;

        // Mark as processing.
        $this->repo->update_status( $item->id, 'processing' );

        try {
            // Determine ID column.
            $id_column = $this->get_id_column( $item->table_name );

            // Update the database.
            $result = $wpdb->update(
                $item->table_name,
                array( $item->column_name => $item->converted_content ),
                array( $id_column => $item->row_id ),
                array( '%s' ),
                array( '%d' )
            );

            if ( false === $result ) {
                throw new Exception( $wpdb->last_error );
            }

            // Mark as converted.
            $this->repo->update_status( $item->id, 'converted' );
            $progress['succeeded']++;

        } catch ( Exception $e ) {
            // Mark as failed.
            $this->repo->update_status( $item->id, 'failed', $e->getMessage() );
            $progress['failed']++;
        }

        $progress['processed']++;
    }

    /**
     * Get the ID column for a table.
     *
     * @param string $table Table name.
     * @return string
     */
    private function get_id_column( $table ) {
        global $wpdb;

        if ( $table === $wpdb->posts ) {
            return 'ID';
        } elseif ( $table === $wpdb->postmeta ) {
            return 'meta_id';
        } elseif ( $table === $wpdb->options ) {
            return 'option_id';
        }

        return 'id';
    }

    /**
     * Get job progress.
     *
     * @param string $job_id Job ID.
     * @return array|false
     */
    public function get_progress( $job_id ) {
        return get_transient( 'spw_job_' . $job_id );
    }

    /**
     * Cancel a job.
     *
     * @param string $job_id Job ID.
     * @return bool
     */
    public function cancel_job( $job_id ) {
        $progress = get_transient( 'spw_job_' . $job_id );

        if ( ! $progress ) {
            return false;
        }

        // Clear scheduled events.
        wp_clear_scheduled_hook( 'spw_batch_conversion_event', array( $job_id ) );

        // Update status.
        $progress['status'] = 'cancelled';
        set_transient( 'spw_job_' . $job_id, $progress, DAY_IN_SECONDS );

        return true;
    }

    /**
     * Get all active jobs.
     *
     * @return array
     */
    public function get_active_jobs() {
        global $wpdb;

        // Get unique job IDs from history.
        $job_ids = $wpdb->get_col(
            "SELECT DISTINCT job_id FROM {$wpdb->prefix}spw_conversion_history
            WHERE status IN ('pending', 'processing')
            ORDER BY created_at DESC"
        );

        $jobs = array();

        foreach ( $job_ids as $job_id ) {
            $progress = $this->get_progress( $job_id );
            if ( $progress && in_array( $progress['status'], array( 'pending', 'processing' ), true ) ) {
                $jobs[] = array(
                    'job_id'   => $job_id,
                    'progress' => $progress,
                );
            }
        }

        return $jobs;
    }

    /**
     * Retry failed items in a job.
     *
     * @param string $job_id Job ID.
     * @return int Number of items reset.
     */
    public function retry_failed( $job_id ) {
        global $wpdb;

        $table = $wpdb->prefix . 'spw_conversion_history';

        return $wpdb->update(
            $table,
            array(
                'status'        => 'pending',
                'error_message' => null,
            ),
            array(
                'job_id' => $job_id,
                'status' => 'failed',
            ),
            array( '%s', '%s' ),
            array( '%s', '%s' )
        );
    }

    /**
     * Process job synchronously (for dry-run or small jobs).
     *
     * @param string $job_id Job ID.
     * @param bool   $dry_run Only preview, don't apply.
     * @return array Results.
     */
    public function process_sync( $job_id, $dry_run = false ) {
        $items = $this->repo->get_by_job( $job_id );

        $results = array(
            'total'     => count( $items ),
            'processed' => 0,
            'succeeded' => 0,
            'failed'    => 0,
            'errors'    => array(),
        );

        foreach ( $items as $item ) {
            if ( $dry_run ) {
                $results['processed']++;
                $results['succeeded']++;
                continue;
            }

            $progress = array(
                'processed' => $results['processed'],
                'succeeded' => $results['succeeded'],
                'failed'    => $results['failed'],
            );

            $this->process_item( $item, $progress );

            $results['processed'] = $progress['processed'];
            $results['succeeded'] = $progress['succeeded'];
            $results['failed']    = $progress['failed'];

            // Check for error.
            $updated = $this->repo->get( $item->id );
            if ( 'failed' === $updated->status ) {
                $results['errors'][] = array(
                    'id'    => $item->id,
                    'error' => $updated->error_message,
                );
            }
        }

        return $results;
    }
}
