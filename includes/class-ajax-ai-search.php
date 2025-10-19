<?php
if (!defined('ABSPATH')) exit;

class Teesney_Ajax_AI_Search {
    public static function init() {
        add_action('wp_ajax_teesney_ai_search', [__CLASS__, 'handle']);
        add_action('wp_ajax_nopriv_teesney_ai_search', [__CLASS__, 'handle']);
    }

    public static function handle() {
        check_ajax_referer('teesney_ai_search_nonce', 'nonce');

        $query = sanitize_text_field($_POST['query'] ?? '');
        if (empty($query)) wp_send_json_success(['results' => []]);

        // 🔍 1. Try normal WooCommerce search first (title + description)
        $args = [
            'post_type' => 'product',
            'posts_per_page' => 20,
            's' => $query,
        ];
        $products = get_posts($args);

        $results = [];
        foreach ($products as $p) {
            $thumb = get_the_post_thumbnail_url($p->ID, 'medium');
            $results[] = [
                'id' => $p->ID,
                'title' => $p->post_title,
                'link' => get_permalink($p->ID),
                'image' => $thumb,
            ];
        }

        // 🔮 2. Optional: Use OpenAI semantic matching for smarter results
        // You can skip if no API key
        $api_key = get_option('teesney_openai_api_key', '');
        if ($api_key && count($results) < 5) {
            $ai_results = self::semantic_expand_search($query, $api_key);
            if (!empty($ai_results)) {
                $results = array_merge($results, $ai_results);
            }
        }

        wp_send_json_success(['results' => $results]);
    }

    private static function semantic_expand_search($query, $api_key) {
        $endpoint = 'https://api.openai.com/v1/chat/completions';
        $body = [
            'model' => 'gpt-4o-mini',
            'messages' => [
                ['role' => 'system', 'content' => 'You are a semantic search assistant that rephrases product search queries into multiple relevant keyword variations.'],
                ['role' => 'user', 'content' => $query],
            ],
            'temperature' => 0.3,
        ];

        $response = wp_remote_post($endpoint, [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ],
            'body' => wp_json_encode($body),
            'timeout' => 15,
        ]);

        if (is_wp_error($response)) return [];
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (empty($data['choices'][0]['message']['content'])) return [];

        $ai_keywords = explode(',', $data['choices'][0]['message']['content']);
        $results = [];

        foreach ($ai_keywords as $kw) {
            $kw = trim($kw);
            if (!$kw) continue;

            $args = [
                'post_type' => 'product',
                'posts_per_page' => 5,
                's' => $kw,
            ];
            $prods = get_posts($args);

            foreach ($prods as $p) {
                $results[] = [
                    'id' => $p->ID,
                    'title' => $p->post_title,
                    'link' => get_permalink($p->ID),
                    'image' => get_the_post_thumbnail_url($p->ID, 'medium'),
                ];
            }
        }
        return $results;
    }
}

Teesney_Ajax_AI_Search::init();
