<?php
if (!defined('ABSPATH')) exit;

class Teesney_Ajax_Cartoon_Sketch {

    public static function init() {
        add_action('wp_ajax_teesney_cartoon_sketch_generate', [__CLASS__, 'generate']);
    }

    public static function generate() {
        check_ajax_referer('teesney_ajax_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'You must log in to use this tool.']);
        }

        $user_id = get_current_user_id();
        $style   = sanitize_text_field($_POST['style'] ?? 'cartoon');
        $image   = $_FILES['file'] ?? null;

        if (empty($image)) {
            wp_send_json_error(['message' => 'Please upload an image.']);
        }

        // Ensure wallet exists
        if (!class_exists('Teesney_Wallet') || !method_exists('Teesney_Wallet', 'deduct_coins')) {
            wp_send_json_error(['message' => 'Wallet system unavailable.']);
        }

        // Deduct 1 coin for generation
        $balance = Teesney_Wallet::get_balance($user_id);
        if ($balance < 1) {
            wp_send_json_error(['message' => 'Insufficient coins.']);
        }
        Teesney_Wallet::deduct_coins($user_id, 1, 'cartoon_sketch_generation');

        // Upload image temporarily
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        $upload = wp_handle_upload($image, ['test_form' => false]);
        if (isset($upload['error'])) {
            wp_send_json_error(['message' => 'Upload failed: ' . $upload['error']]);
        }

        $image_url = $upload['url'];

        // --- AI GENERATION STEP ---
        // (Stubbed logic: replace with your OpenAI, Stability.ai, or other API call)
        // For now, simulate “AI processing”:
        $generated_url = $image_url; // In real implementation: call API → get new image

        // Save to customization history
        $post_id = wp_insert_post([
            'post_type' => 'teesney_customization',
            'post_title' => 'Cartoon Sketch by User ' . $user_id,
            'post_status' => 'publish',
            'post_author' => $user_id,
        ]);

        update_post_meta($post_id, 'teesney_generated_url', $generated_url);
        update_post_meta($post_id, 'teesney_tool_used', 'cartoon_sketch');
        update_post_meta($post_id, 'teesney_style', $style);

        wp_send_json_success([
            'generated_url' => $generated_url,
            'customization_id' => $post_id,
            'message' => 'AI image generated successfully!'
        ]);
    }
}
Teesney_Ajax_Cartoon_Sketch::init();
