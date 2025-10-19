<?php
if (!defined('ABSPATH')) exit;

class Teesney_REST_AI {

    public static function init() {
        add_action('rest_api_init', [__CLASS__, 'register_routes']);
    }

    public static function register_routes() {
        register_rest_route('teesney-ai/v1', '/generate-image', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'generate_image'],
            'permission_callback' => function () { return is_user_logged_in(); }
        ]);
    }

    public static function generate_image(
        WP_REST_Request $request
    ) {
        $body = $request->get_json_params();
        $prompt = isset($body['prompt']) ? sanitize_text_field($body['prompt']) : '';
        $size = isset($body['size']) ? sanitize_text_field($body['size']) : '1024x1024';

        if (empty($prompt)) return new WP_REST_Response(['error' => 'Prompt required'], 400);

        if (!class_exists('Teesney_OpenAI_Client')) {
            return new WP_REST_Response(['error' => 'OpenAI client not available'], 500);
        }

        $result = Teesney_OpenAI_Client::generate_image($prompt, $size);

        if (is_wp_error($result)) {
            return new WP_REST_Response(['error' => $result->get_error_message(), 'data' => $result->get_error_data()], 500);
        }

        // If result returns a URL, send it back
        return rest_ensure_response(['url' => $result['url']]);
    }
}

Teesney_REST_AI::init();
