<?php
/**
 * OpenRouter API client.
 *
 * @package SPW_Converter
 */

/**
 * Handles API communication with OpenRouter.
 */
class SPW_AI_Client {

    /**
     * API endpoint.
     *
     * @var string
     */
    private $api_url = 'https://openrouter.ai/api/v1/chat/completions';

    /**
     * API key.
     *
     * @var string
     */
    private $api_key;

    /**
     * Default model.
     *
     * @var string
     */
    private $model = 'anthropic/claude-3-haiku';

    /**
     * Logger instance.
     *
     * @var SPW_Logger
     */
    private $logger;

    /**
     * Constructor.
     */
    public function __construct() {
        $this->logger = new SPW_Logger();
        $this->load_settings();
    }

    /**
     * Load API key and model from settings.
     */
    private function load_settings() {
        // Load API key.
        $encrypted = get_option( 'spw_converter_api_key', '' );

        if ( ! empty( $encrypted ) ) {
            $this->api_key = SPW_Security::decrypt( $encrypted );
        }

        // Load model from settings.
        $settings = get_option( 'spw_converter_settings', array() );
        if ( ! empty( $settings['ai_model'] ) ) {
            $this->model = $settings['ai_model'];
        }
    }

    /**
     * Check if AI is enabled and configured.
     *
     * @return bool
     */
    public function is_enabled() {
        $settings = get_option( 'spw_converter_settings', array() );

        return ! empty( $settings['ai_enabled'] ) && ! empty( $this->api_key );
    }

    /**
     * Send a chat completion request.
     *
     * @param array $messages Messages array.
     * @param array $options  Request options.
     * @return array|WP_Error Response or error.
     */
    public function chat( $messages, $options = array() ) {
        if ( ! $this->is_enabled() ) {
            return new WP_Error( 'ai_disabled', __( 'AI integration is not enabled.', 'spw-converter' ) );
        }

        // Rate limit check.
        if ( ! SPW_Security::rate_limit_check( 'ai_request', 60 ) ) {
            return new WP_Error( 'rate_limited', __( 'Too many AI requests. Please wait.', 'spw-converter' ) );
        }

        $defaults = array(
            'model'       => $this->model,
            'temperature' => 0.3,
            'max_tokens'  => 1000,
        );

        $options = wp_parse_args( $options, $defaults );

        $body = array(
            'model'       => $options['model'],
            'messages'    => $messages,
            'temperature' => $options['temperature'],
            'max_tokens'  => $options['max_tokens'],
        );

        $response = wp_remote_post(
            $this->api_url,
            array(
                'timeout' => 30,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $this->api_key,
                    'Content-Type'  => 'application/json',
                    'HTTP-Referer'  => home_url(),
                    'X-Title'       => 'SPW Converter',
                ),
                'body'    => wp_json_encode( $body ),
            )
        );

        if ( is_wp_error( $response ) ) {
            $this->logger->error( 'AI request failed', array( 'error' => $response->get_error_message() ) );
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code !== 200 ) {
            $error_message = $body['error']['message'] ?? 'Unknown API error';
            $this->logger->error( 'AI API error', array( 'code' => $code, 'message' => $error_message ) );
            return new WP_Error( 'api_error', $error_message );
        }

        $this->logger->debug( 'AI request successful', array(
            'model'  => $options['model'],
            'tokens' => $body['usage'] ?? array(),
        ) );

        return $body;
    }

    /**
     * Get content from chat response.
     *
     * @param array $response API response.
     * @return string|null
     */
    public function get_content( $response ) {
        if ( is_wp_error( $response ) ) {
            return null;
        }

        return $response['choices'][0]['message']['content'] ?? null;
    }

    /**
     * Set API key.
     *
     * @param string $key API key.
     * @return bool
     */
    public function set_api_key( $key ) {
        if ( ! SPW_Security::validate_api_key( $key ) ) {
            return false;
        }

        $encrypted = SPW_Security::encrypt( $key );
        update_option( 'spw_converter_api_key', $encrypted );

        $this->api_key = $key;
        return true;
    }

    /**
     * Remove API key.
     */
    public function remove_api_key() {
        delete_option( 'spw_converter_api_key' );
        $this->api_key = '';
    }

    /**
     * Test API connection.
     *
     * @return bool|WP_Error True if successful, error otherwise.
     */
    public function test_connection() {
        $response = $this->chat(
            array(
                array(
                    'role'    => 'user',
                    'content' => 'Say "connected" if you can read this.',
                ),
            ),
            array(
                'max_tokens' => 10,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        return true;
    }

    /**
     * Get available models.
     *
     * @return array
     */
    public function get_available_models() {
        return array(
            'anthropic/claude-3-haiku'  => 'Claude 3 Haiku (Fast)',
            'anthropic/claude-3-sonnet' => 'Claude 3 Sonnet (Balanced)',
            'openai/gpt-4o-mini'        => 'GPT-4o Mini (Fast)',
            'openai/gpt-4o'             => 'GPT-4o (Best)',
        );
    }

    /**
     * Set model.
     *
     * @param string $model Model ID.
     */
    public function set_model( $model ) {
        $this->model = $model;
    }

    /**
     * Get current model.
     *
     * @return string
     */
    public function get_model() {
        return $this->model;
    }

    /**
     * Get API key status (masked).
     *
     * @return array
     */
    public function get_key_status() {
        return array(
            'configured' => ! empty( $this->api_key ),
            'masked'     => SPW_Security::mask_api_key( $this->api_key ),
        );
    }
}
