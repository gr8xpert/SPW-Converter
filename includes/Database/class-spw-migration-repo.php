<?php
/**
 * Migration repository for conversion history.
 *
 * @package SPW_Converter
 */

/**
 * Handles CRUD operations for conversion history.
 */
class SPW_Migration_Repo {

    /**
     * History table name.
     *
     * @var string
     */
    private $table;

    /**
     * Constructor.
     */
    public function __construct() {
        global $wpdb;
        $this->table = $wpdb->prefix . 'spw_conversion_history';
    }

    /**
     * Create a new history entry.
     *
     * @param array $data Entry data.
     * @return int|WP_Error Entry ID or error.
     */
    public function create( $data ) {
        global $wpdb;

        $defaults = array(
            'job_id'            => '',
            'content_type'      => '',
            'table_name'        => '',
            'row_id'            => 0,
            'column_name'       => '',
            'original_content'  => '',
            'converted_content' => '',
            'shortcodes_found'  => '[]',
            'status'            => 'pending',
        );

        $data = wp_parse_args( $data, $defaults );

        $result = $wpdb->insert(
            $this->table,
            array(
                'job_id'            => $data['job_id'],
                'content_type'      => $data['content_type'],
                'table_name'        => $data['table_name'],
                'row_id'            => $data['row_id'],
                'column_name'       => $data['column_name'],
                'original_content'  => $data['original_content'],
                'converted_content' => $data['converted_content'],
                'shortcodes_found'  => is_array( $data['shortcodes_found'] ) ? wp_json_encode( $data['shortcodes_found'] ) : $data['shortcodes_found'],
                'status'            => $data['status'],
            ),
            array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( false === $result ) {
            return new WP_Error( 'insert_failed', __( 'Failed to create history entry.', 'spw-converter' ) );
        }

        return $wpdb->insert_id;
    }

    /**
     * Get entry by ID.
     *
     * @param int $id Entry ID.
     * @return object|null
     */
    public function get( $id ) {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table} WHERE id = %d",
                $id
            )
        );
    }

    /**
     * Get entries by job ID.
     *
     * @param string $job_id Job ID.
     * @param array  $args   Query arguments.
     * @return array
     */
    public function get_by_job( $job_id, $args = array() ) {
        global $wpdb;

        $defaults = array(
            'status'   => '',
            'per_page' => 100,
            'page'     => 1,
        );

        $args = wp_parse_args( $args, $defaults );

        $where  = array( 'job_id = %s' );
        $values = array( $job_id );

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'status = %s';
            $values[] = $args['status'];
        }

        $where_sql = implode( ' AND ', $where );
        $offset    = ( $args['page'] - 1 ) * $args['per_page'];

        $values[] = $args['per_page'];
        $values[] = $offset;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$this->table} WHERE {$where_sql} ORDER BY id ASC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $values
            )
        );
    }

    /**
     * Update entry status.
     *
     * @param int    $id     Entry ID.
     * @param string $status New status.
     * @param string $error  Error message (optional).
     * @return bool
     */
    public function update_status( $id, $status, $error = '' ) {
        global $wpdb;

        $data = array( 'status' => $status );
        $format = array( '%s' );

        if ( 'converted' === $status ) {
            $data['converted_at'] = current_time( 'mysql' );
            $format[] = '%s';
        }

        if ( ! empty( $error ) ) {
            $data['error_message'] = $error;
            $format[] = '%s';
        }

        return false !== $wpdb->update(
            $this->table,
            $data,
            array( 'id' => $id ),
            $format,
            array( '%d' )
        );
    }

    /**
     * Get job statistics.
     *
     * @param string $job_id Job ID.
     * @return array
     */
    public function get_job_stats( $job_id ) {
        global $wpdb;

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT status, COUNT(*) as count FROM {$this->table} WHERE job_id = %s GROUP BY status",
                $job_id
            ),
            OBJECT_K
        );

        return array(
            'total'      => array_sum( wp_list_pluck( $results, 'count' ) ),
            'pending'    => isset( $results['pending'] ) ? (int) $results['pending']->count : 0,
            'processing' => isset( $results['processing'] ) ? (int) $results['processing']->count : 0,
            'converted'  => isset( $results['converted'] ) ? (int) $results['converted']->count : 0,
            'failed'     => isset( $results['failed'] ) ? (int) $results['failed']->count : 0,
            'skipped'    => isset( $results['skipped'] ) ? (int) $results['skipped']->count : 0,
            'rolled_back' => isset( $results['rolled_back'] ) ? (int) $results['rolled_back']->count : 0,
        );
    }

    /**
     * Get all jobs with their statistics.
     *
     * @param array $args Query arguments.
     * @return array
     */
    public function get_jobs( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'per_page' => 20,
            'page'     => 1,
        );

        $args   = wp_parse_args( $args, $defaults );
        $offset = ( $args['page'] - 1 ) * $args['per_page'];

        // Get unique jobs with stats.
        $jobs = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    job_id,
                    COUNT(*) as total_items,
                    SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                    MIN(created_at) as started_at,
                    MAX(converted_at) as completed_at
                FROM {$this->table}
                GROUP BY job_id
                ORDER BY started_at DESC
                LIMIT %d OFFSET %d",
                $args['per_page'],
                $offset
            )
        );

        return $jobs;
    }

    /**
     * Delete entries by job ID.
     *
     * @param string $job_id Job ID.
     * @return int Number of deleted rows.
     */
    public function delete_job( $job_id ) {
        global $wpdb;

        return $wpdb->delete(
            $this->table,
            array( 'job_id' => $job_id ),
            array( '%s' )
        );
    }

    /**
     * Check if content has been converted.
     *
     * @param string $table_name Table name.
     * @param int    $row_id     Row ID.
     * @param string $column     Column name.
     * @return bool
     */
    public function is_converted( $table_name, $row_id, $column ) {
        global $wpdb;

        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table}
                WHERE table_name = %s AND row_id = %d AND column_name = %s AND status = 'converted'",
                $table_name,
                $row_id,
                $column
            )
        );

        return $count > 0;
    }

    /**
     * Get pending items for a job.
     *
     * @param string $job_id Job ID.
     * @param int    $limit  Limit.
     * @return array
     */
    public function get_pending( $job_id, $limit = 50 ) {
        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$this->table} WHERE job_id = %s AND status = 'pending' ORDER BY id ASC LIMIT %d",
                $job_id,
                $limit
            )
        );
    }

    /**
     * Get overall statistics.
     *
     * @return array
     */
    public function get_stats() {
        global $wpdb;

        return array(
            'total_jobs'       => (int) $wpdb->get_var( "SELECT COUNT(DISTINCT job_id) FROM {$this->table}" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'total_items'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table}" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'total_converted'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table} WHERE status = 'converted'" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'total_failed'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table} WHERE status = 'failed'" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'total_rolled_back' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table} WHERE status = 'rolled_back'" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        );
    }
}
