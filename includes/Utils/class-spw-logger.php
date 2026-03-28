<?php
/**
 * Logger utility.
 *
 * @package SPW_Converter
 */

/**
 * Handles logging for the plugin.
 */
class SPW_Logger {

    /**
     * Log levels.
     */
    const LEVEL_DEBUG   = 'debug';
    const LEVEL_INFO    = 'info';
    const LEVEL_WARNING = 'warning';
    const LEVEL_ERROR   = 'error';

    /**
     * Current log level.
     *
     * @var string
     */
    private $level;

    /**
     * Log file path.
     *
     * @var string
     */
    private $log_file;

    /**
     * Constructor.
     */
    public function __construct() {
        $settings = get_option( 'spw_converter_settings', array() );
        $this->level = $settings['log_level'] ?? self::LEVEL_INFO;

        // Set log file path.
        $upload_dir = wp_upload_dir();
        $log_dir    = $upload_dir['basedir'] . '/spw-converter-logs';

        // Create log directory if needed.
        if ( ! file_exists( $log_dir ) ) {
            wp_mkdir_p( $log_dir );

            // Add .htaccess for security.
            file_put_contents( $log_dir . '/.htaccess', 'deny from all' );
        }

        $this->log_file = $log_dir . '/spw-converter-' . gmdate( 'Y-m-d' ) . '.log';
    }

    /**
     * Log a debug message.
     *
     * @param string $message Message.
     * @param array  $context Context data.
     */
    public function debug( $message, $context = array() ) {
        $this->log( self::LEVEL_DEBUG, $message, $context );
    }

    /**
     * Log an info message.
     *
     * @param string $message Message.
     * @param array  $context Context data.
     */
    public function info( $message, $context = array() ) {
        $this->log( self::LEVEL_INFO, $message, $context );
    }

    /**
     * Log a warning message.
     *
     * @param string $message Message.
     * @param array  $context Context data.
     */
    public function warning( $message, $context = array() ) {
        $this->log( self::LEVEL_WARNING, $message, $context );
    }

    /**
     * Log an error message.
     *
     * @param string $message Message.
     * @param array  $context Context data.
     */
    public function error( $message, $context = array() ) {
        $this->log( self::LEVEL_ERROR, $message, $context );
    }

    /**
     * Log a message.
     *
     * @param string $level   Log level.
     * @param string $message Message.
     * @param array  $context Context data.
     */
    public function log( $level, $message, $context = array() ) {
        if ( ! $this->should_log( $level ) ) {
            return;
        }

        $entry = sprintf(
            "[%s] [%s] %s%s\n",
            current_time( 'c' ),
            strtoupper( $level ),
            $message,
            ! empty( $context ) ? ' ' . wp_json_encode( $context ) : ''
        );

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        file_put_contents( $this->log_file, $entry, FILE_APPEND | LOCK_EX );
    }

    /**
     * Check if level should be logged.
     *
     * @param string $level Level to check.
     * @return bool
     */
    private function should_log( $level ) {
        $levels = array(
            self::LEVEL_DEBUG   => 0,
            self::LEVEL_INFO    => 1,
            self::LEVEL_WARNING => 2,
            self::LEVEL_ERROR   => 3,
        );

        $current_level = $levels[ $this->level ] ?? 1;
        $check_level   = $levels[ $level ] ?? 1;

        return $check_level >= $current_level;
    }

    /**
     * Get log file contents.
     *
     * @param int $lines Number of lines to get.
     * @return array
     */
    public function get_logs( $lines = 100 ) {
        if ( ! file_exists( $this->log_file ) ) {
            return array();
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
        $content = file_get_contents( $this->log_file );
        $all_lines = explode( "\n", trim( $content ) );

        return array_slice( $all_lines, -$lines );
    }

    /**
     * Clear log file.
     *
     * @return bool
     */
    public function clear() {
        if ( file_exists( $this->log_file ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_unlink
            return unlink( $this->log_file );
        }
        return true;
    }

    /**
     * Get all log files.
     *
     * @return array
     */
    public function get_log_files() {
        $upload_dir = wp_upload_dir();
        $log_dir    = $upload_dir['basedir'] . '/spw-converter-logs';

        if ( ! is_dir( $log_dir ) ) {
            return array();
        }

        $files = glob( $log_dir . '/spw-converter-*.log' );

        return array_map( function( $file ) {
            return array(
                'path'     => $file,
                'name'     => basename( $file ),
                'size'     => filesize( $file ),
                'modified' => filemtime( $file ),
            );
        }, $files );
    }

    /**
     * Cleanup old log files.
     *
     * @param int $days Days to keep.
     * @return int Number of files deleted.
     */
    public function cleanup( $days = 30 ) {
        $files   = $this->get_log_files();
        $cutoff  = time() - ( $days * DAY_IN_SECONDS );
        $deleted = 0;

        foreach ( $files as $file ) {
            if ( $file['modified'] < $cutoff ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_unlink
                if ( unlink( $file['path'] ) ) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }
}
