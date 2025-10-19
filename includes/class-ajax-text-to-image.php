<?php
if (!defined('ABSPATH')) exit;

class Teesney_Ajax_Text_To_Image {

    public static function init() {
        add_action('wp_ajax_teesney_text_to_image', [__CLASS__, 'generate']);
        add_action('wp_ajax_nopriv_teesney_text_to_image', [__CLASS__, 'generate']);
    }

    public static function generate() {
        check_ajax_referer('teesney_ajax_nonce', 'nonce');

        $prompt = sanitize_text_field($_POST['prompt'] ?? '');
        if (!$prompt) wp_send_json_error(['message' => 'Prompt missing.']);

        // ✅ Use OpenAI API
        $client = new WP_Http();
        $response = $client->post('https://api.openai.com/v1/images/generations', [
            'headers' => [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . get_option('teesney_openai_key'),
            ],
            'body' => json_encode([
                'model' => 'gpt-image-1',
                'prompt' => $prompt,
                'size' => '512x512'
            ]),
            'timeout' => 60
        ]);

        if (is_wp_error($response)) {
            wp_send_json_error(['message' => 'OpenAI request failed.']);
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        $image_url = $body['data'][0]['url'] ?? '';

        if (!$image_url) {
            wp_send_json_error(['message' => 'No image received from OpenAI.']);
        }

        wp_send_json_success(['image_url' => esc_url_raw($image_url)]);
    }
}

Teesney_Ajax_Text_To_Image::init();
