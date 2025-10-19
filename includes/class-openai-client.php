<?php
if (!defined('ABSPATH')) exit;

/**
 * Simple OpenAI client for image generation.
 * Uses the API key stored in option 'teesney_openai_api_key'.
 * Note: This is a lightweight implementation. For production, add retries, error logging, and rate limit handling.
 */

class Teesney_OpenAI_Client {

    public static function get_api_key() {
        return trim(get_option('teesney_openai_api_key', ''));
    }

    /**
     * Generate image from prompt using OpenAI Images API.
     * Returns array with 'url' on success or WP_Error on failure.
     */
    public static function generate_image($prompt, $size = '1024x1024') {
        $api_key = self::get_api_key();
        if (empty($api_key)) {
            return new WP_Error('no_api_key', 'OpenAI API key not configured. Set it in Teesney Settings.');
        }

        $endpoint = 'https://api.openai.com/v1/images/generations';

        $body = [
            'prompt' => $prompt,
            'n' => 1,
            'size' => $size,
        ];

        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode($body),
            'timeout' => 60,
        ];

        $resp = wp_remote_post($endpoint, $args);
        if (is_wp_error($resp)) return $resp;

        $code = wp_remote_retrieve_response_code($resp);
        $body_raw = wp_remote_retrieve_body($resp);
        $data = json_decode($body_raw, true);

        if ($code !== 200 && $code !== 201) {
            $msg = isset($data['error']['message']) ? $data['error']['message'] : 'OpenAI API error';
            return new WP_Error('openai_error', $msg, ['code'=>$code, 'raw'=>$body_raw]);
        }

        if (empty($data['data'][0])) {
            return new WP_Error('openai_no_image', 'No image returned by OpenAI', ['raw' => $body_raw]);
        }

        $item = $data['data'][0];

        // If API returns a URL, return it. If it returns base64, decode and save.
        if (!empty($item['url'])) {
            return ['url' => esc_url_raw($item['url'])];
        } elseif (!empty($item['b64_json'])) {
            // decode and save to uploads
            $decoded = base64_decode($item['b64_json']);
            if ($decoded === false) return new WP_Error('decode_failed', 'Failed to decode image data');
            $upload = wp_upload_bits('teesney_' . time() . '.png', null, $decoded);
            if ($upload && empty($upload['error'])) {
                return ['url' => esc_url_raw($upload['url']), 'path' => $upload['file']];
            } else {
                return new WP_Error('upload_failed', 'Could not save generated image: ' . ($upload['error'] ?? 'unknown'));
            }
        }

        return new WP_Error('unknown_response', 'Could not parse OpenAI response', ['raw' => $body_raw]);
    }
}
