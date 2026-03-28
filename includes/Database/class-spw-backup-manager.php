<?php
/**
 * Backup manager for conversion rollbacks.
 *
 * @package SPW_Converter
 */

/**
 * Manages backups and rollbacks.
 */
class SPW_Backup_Manager {

    /**
     * Backup table name.
     *
     * @var string
     */
    private $table;

    /**
     * History table name.
     *
     * @var string
     */
    private $history_table;

    /**
     * Constructor.
     */
    public function __construct() {
        global $wpdb;
        $this->table         = $wpdb->prefix . 'spw_backups';
        $this->history_table = $wpdb->prefix . 'spw_conversion_history';
    }

    /**
     * Create a backup for a conversion job.
     *
     * @param string $job_id Job ID.
     * @param array  $items  Items to backup.
     * @return string|WP_Error Backup ID or error.
     */
    public function create_backup( $job_id, $items ) {
        global $wpdb;

        $backup_id = wp_generate_uuid4();

        // Insert backup record.
        $result = $wpdb->insert(
            $this->table,
            array(
                'backup_id'       => $backup_id,
                'job_id'          => $job_id,
                'backup_type'     => 'conversion',
                'tables_included' => wp_json_encode( $this->get_unique_tables( $items ) ),
                'row_count'       => count( $items ),
                'status'          => 'pending',
            ),
            array( '%s', '%s', '%s', '%s', '%d', '%s' )
        );

        if ( false === $result ) {
            return new WP_Error( 'backup_create_failed', __( 'Failed to create backup record.', 'spw-converter' ) );
        }

        // Store each item in history.
        foreach ( $items as $item ) {
            $wpdb->insert(
                $this->history_table,
                array(
                    'job_id'            => $job_id,
                    'content_type'      => $item['type'],
                    'table_name'        => $item['table'],
                    'row_id'            => $item['row_id'],
                    'column_name'       => $item['column'],
                    'original_content'  => $item['original_content'],
                    'converted_content' => $item['converted_content'],
                    'shortcodes_found'  => wp_json_encode( $item['shortcodes'] ?? array() ),
                    'status'            => 'pending',
                ),
                array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
            );
        }

        // Mark backup as complete.
        $wpdb->update(
            $this->table,
            array(
                'status'       => 'completed',
                'completed_at' => current_time( 'mysql' ),
            ),
            array( 'backup_id' => $backup_id ),
            array( '%s', '%s' ),
            array( '%s' )
        );

        return $backup_id;
    }

    /**
     * Get unique tables from items.
     *
     * @param array $items Items array.
     * @return array
     */
    private function get_unique_tables( $items ) {
        $tables = array();
        foreach ( $items as $item ) {
            if ( ! in_array( $item['table'], $tables, true ) ) {
                $tables[] = $item['table'];
            }
        }
        return $tables;
    }

    /**
     * Rollback a conversion job.
     *
     * @param string $job_id Job ID to rollback.
     * @return array|WP_Error Result or error.
     */
    public function rollback_job( $job_id ) {
        global $wpdb;

        // Get all history items for this job.
        $items = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$this->history_table} WHERE job_id = %s AND status = 'converted'",
                $job_id
            )
        );

        if ( empty( $items ) ) {
            return new WP_Error( 'no_items', __( 'No converted items found for this job.', 'spw-converter' ) );
        }

        $restored = 0;
        $errors   = array();

        foreach ( $items as $item ) {
            $result = $this->restore_item( $item );
            if ( is_wp_error( $result ) ) {
                $errors[] = $result->get_error_message();
            } else {
                $restored++;
            }
        }

        // Update backup status.
        $wpdb->update(
            $this->table,
            array( 'status' => 'rolled_back' ),
            array( 'job_id' => $job_id ),
            array( '%s' ),
            array( '%s' )
        );

        return array(
            'restored' => $restored,
            'errors'   => $errors,
        );
    }

    /**
     * Rollback a single item.
     *
     * @param int $history_id History ID.
     * @return bool|WP_Error
     */
    public function rollback_item( $history_id ) {
        global $wpdb;

        $item = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->history_table} WHERE id = %d",
                $history_id
            )
        );

        if ( ! $item ) {
            return new WP_Error( 'not_found', __( 'History item not found.', 'spw-converter' ) );
        }

        return $this->restore_item( $item );
    }

    /**
     * Restore a single item to its original content.
     *
     * @param object $item History item.
     * @return bool|WP_Error
     */
    private function restore_item( $item ) {
        global $wpdb;

        // Determine the correct ID column based on table.
        $id_column = $this->get_id_column( $item->table_name );

        // Restore original content.
        $result = $wpdb->update(
            $item->table_name,
            array( $item->column_name => $item->original_content ),
            array( $id_column => $item->row_id ),
            array( '%s' ),
            array( '%d' )
        );

        if ( false === $result ) {
            return new WP_Error(
                'restore_failed',
                sprintf(
                    /* translators: %s: Table name and row ID */
                    __( 'Failed to restore item in %s (ID: %d).', 'spw-converter' ),
                    $item->table_name,
                    $item->row_id
                )
            );
        }

        // Update history status.
        $wpdb->update(
            $this->history_table,
            array( 'status' => 'rolled_back' ),
            array( 'id' => $item->id ),
            array( '%s' ),
            array( '%d' )
        );

        return true;
    }

    /**
     * Get the ID column name for a table.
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
     * Get backup by ID.
     *
     * @param string $backup_id Backup ID.
     * @return object|null
     */
    public function get_backup( $backup_id ) {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table} WHERE backup_id = %s",
                $backup_id
            )
        );
    }

    /**
     * Get backups list.
     *
     * @param array $args Query arguments.
     * @return array
     */
    public function get_backups( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'status'   => '',
            'per_page' => 20,
            'page'     => 1,
            'orderby'  => 'created_at',
            'order'    => 'DESC',
        );

        $args = wp_parse_args( $args, $defaults );

        $where = array( '1=1' );
        $values = array();

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'status = %s';
            $values[] = $args['status'];
        }

        $where_sql = implode( ' AND ', $where );
        $orderby   = sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] );
        $offset    = ( $args['page'] - 1 ) * $args['per_page'];

        $query = "SELECT * FROM {$this->table} WHERE {$where_sql} ORDER BY {$orderby} LIMIT %d OFFSET %d";
        $values[] = $args['per_page'];
        $values[] = $offset;

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return $wpdb->get_results( $wpdb->prepare( $query, $values ) );
    }

    /**
     * Get history items for a job.
     *
     * @param string $job_id Job ID.
     * @return array
     */
    public function get_job_history( $job_id ) {
        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$this->history_table} WHERE job_id = %s ORDER BY id ASC",
                $job_id
            )
        );
    }

    /**
     * Cleanup old backups.
     *
     * @param int $retention_days Days to retain backups.
     * @return int Number of backups deleted.
     */
    public function cleanup_old_backups( $retention_days = 30 ) {
        global $wpdb;

        $cutoff_date = gmdate( 'Y-m-d H:i:s', strtotime( "-{$retention_days} days" ) );

        // Get old backup IDs.
        $old_backups = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT backup_id FROM {$this->table} WHERE created_at < %s",
                $cutoff_date
            )
        );

        if ( empty( $old_backups ) ) {
            return 0;
        }

        // Get job IDs for old backups.
        $job_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT job_id FROM {$this->table} WHERE created_at < %s",
                $cutoff_date
            )
        );

        // Delete history for old jobs.
        if ( ! empty( $job_ids ) ) {
            $placeholders = implode( ',', array_fill( 0, count( $job_ids ), '%s' ) );
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$this->history_table} WHERE job_id IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    $job_ids
                )
            );
        }

        // Delete old backups.
        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$this->table} WHERE created_at < %s",
                $cutoff_date
            )
        );

        return $deleted;
    }

    /**
     * Get backup statistics.
     *
     * @return array
     */
    public function get_stats() {
        global $wpdb;

        return array(
            'total'       => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table}" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'completed'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table} WHERE status = 'completed'" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'rolled_back' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table} WHERE status = 'rolled_back'" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'total_rows'  => (int) $wpdb->get_var( "SELECT SUM(row_count) FROM {$this->table}" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        );
    }
}
