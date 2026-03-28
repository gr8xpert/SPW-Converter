<?php
/**
 * Security utilities.
 *
 * @package SPW_Converter
 */

/**
 * Handles security-related functionality.
 */
class SPW_Security {

    /**
     * Verify user has capability for admin actions.
     *
     * @param string $capability Capability to check.
     * @return bool
     */
    public static function check_capability( $capability = 'manage_options' ) {
        return current_user_can( $capability );
    }

    /**
     * Verify nonce for AJAX requests.
     *
     * @param string $action Nonce action.
     * @param string $param  POST parameter name.
     * @return bool
     */
    public static function verify_ajax_nonce( $action, $param = 'nonce' ) {
        $nonce = isset( $_POST[ $param ] ) ? sanitize_text_field( wp_unslash( $_POST[ $param ] ) ) : '';

        if ( empty( $nonce ) ) {
            return false;
        }

        return wp_verify_nonce( $nonce, $action );
    }

    /**
     * Verify nonce for admin forms.
     *
     * @param string $action Nonce action.
     * @param string $param  Form field name.
     * @return bool
     */
    public static function verify_admin_nonce( $action, $param = '_wpnonce' ) {
        return check_admin_referer( $action, $param );
    }

    /**
     * Create nonce for AJAX.
     *
     * @param string $action Nonce action.
     * @return string
     */
    public static function create_ajax_nonce( $action ) {
        return wp_create_nonce( $action );
    }

    /**
     * Sanitize mapping data.
     *
     * @param array $data Raw data.
     * @return array Sanitized data.
     */
    public static function sanitize_mapping( $data ) {
        return array(
            'shortcode_name' => isset( $data['shortcode_name'] )
                ? sanitize_key( $data['shortcode_name'] )
                : '',
            'shortcode_type' => isset( $data['shortcode_type'] )
                ? sanitize_key( $data['shortcode_type'] )
                : 'listing',
            'target_class'   => isset( $data['target_class'] )
                ? sanitize_text_field( $data['target_class'] )
                : '',
            'target_tag'     => isset( $data['target_tag'] )
                ? sanitize_key( $data['target_tag'] )
                : 'div',
            'description'    => isset( $data['description'] )
                ? sanitize_textarea_field( $data['description'] )
                : '',
            'is_active'      => isset( $data['is_active'] )
                ? (int) $data['is_active']
                : 1,
        );
    }

    /**
     * Sanitize parameter mapping data.
     *
     * @param array $data Raw data.
     * @return array Sanitized data.
     */
    public static function sanitize_parameter_mapping( $data ) {
        return array(
            'parameter_name' => isset( $data['parameter_name'] )
                ? sanitize_key( $data['parameter_name'] )
                : '',
            'data_attribute' => isset( $data['data_attribute'] )
                ? sanitize_text_field( $data['data_attribute'] )
                : '',
            'value_type'     => isset( $data['value_type'] )
                ? sanitize_key( $data['value_type'] )
                : 'string',
            'transform_rule' => isset( $data['transform_rule'] )
                ? sanitize_key( $data['transform_rule'] )
                : 'direct',
            'default_value'  => isset( $data['default_value'] )
                ? sanitize_text_field( $data['default_value'] )
                : '',
            'is_active'      => isset( $data['is_active'] )
                ? (int) $data['is_active']
                : 1,
        );
    }

    /**
     * Encrypt sensitive data.
     *
     * @param string $data Data to encrypt.
     * @return string Encrypted data.
     */
    public static function encrypt( $data ) {
        if ( empty( $data ) ) {
            return '';
        }

        // Use WordPress auth key for encryption.
        $key    = wp_salt( 'auth' );
        $method = 'aes-256-cbc';
        $iv     = openssl_random_pseudo_bytes( openssl_cipher_iv_length( $method ) );

        $encrypted = openssl_encrypt( $data, $method, $key, 0, $iv );

        return base64_encode( $iv . $encrypted );
    }

    /**
     * Decrypt sensitive data.
     *
     * @param string $data Encrypted data.
     * @return string Decrypted data.
     */
    public static function decrypt( $data ) {
        if ( empty( $data ) ) {
            return '';
        }

        $key    = wp_salt( 'auth' );
        $method = 'aes-256-cbc';
        $data   = base64_decode( $data );

        $iv_length = openssl_cipher_iv_length( $method );
        $iv        = substr( $data, 0, $iv_length );
        $encrypted = substr( $data, $iv_length );

        return openssl_decrypt( $encrypted, $method, $key, 0, $iv );
    }

    /**
     * Validate API key format.
     *
     * @param string $key API key.
     * @return bool
     */
    public static function validate_api_key( $key ) {
        // OpenRouter API keys typically start with 'sk-'.
        if ( empty( $key ) ) {
            return false;
        }

        return preg_match( '/^sk-[a-zA-Z0-9-_]+$/', $key ) === 1;
    }

    /**
     * Mask API key for display.
     *
     * @param string $key API key.
     * @return string Masked key.
     */
    public static function mask_api_key( $key ) {
        if ( empty( $key ) || strlen( $key ) < 8 ) {
            return '****';
        }

        return substr( $key, 0, 7 ) . str_repeat( '*', strlen( $key ) - 11 ) . substr( $key, -4 );
    }

    /**
     * Rate limit check.
     *
     * @param string $action Action name.
     * @param int    $limit  Limit per hour.
     * @return bool True if allowed, false if rate limited.
     */
    public static function rate_limit_check( $action, $limit = 60 ) {
        $user_id   = get_current_user_id();
        $cache_key = "spw_rate_{$action}_{$user_id}";

        $count = get_transient( $cache_key );

        if ( false === $count ) {
            set_transient( $cache_key, 1, HOUR_IN_SECONDS );
            return true;
        }

        if ( $count >= $limit ) {
            return false;
        }

        set_transient( $cache_key, $count + 1, HOUR_IN_SECONDS );
        return true;
    }

    /**
     * Sanitize HTML output.
     *
     * @param string $html HTML to sanitize.
     * @return string Sanitized HTML.
     */
    public static function sanitize_html_output( $html ) {
        $allowed = array(
            'div'  => array(
                'class'              => true,
                'data-rs-*'          => true,
            ),
        );

        // Allow all data-rs-* attributes.
        add_filter( 'safe_style_css', function( $styles ) {
            return $styles;
        });

        return wp_kses( $html, $allowed );
    }

    /**
     * Log security event.
     *
     * @param string $event Event description.
     * @param array  $data  Event data.
     */
    public static function log_security_event( $event, $data = array() ) {
        $logger = new SPW_Logger();
        $logger->warning(
            'Security: ' . $event,
            array_merge(
                $data,
                array(
                    'user_id' => get_current_user_id(),
                    'ip'      => self::get_client_ip(),
                )
            )
        );
    }

    /**
     * Get client IP address.
     *
     * @return string
     */
    private static function get_client_ip() {
        $ip_keys = array(
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR',
        );

        foreach ( $ip_keys as $key ) {
            if ( isset( $_SERVER[ $key ] ) ) {
                $ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
                // Handle comma-separated IPs.
                if ( strpos( $ip, ',' ) !== false ) {
                    $ip = trim( explode( ',', $ip )[0] );
                }
                if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                    return $ip;
                }
            }
        }

        return 'unknown';
    }
}
