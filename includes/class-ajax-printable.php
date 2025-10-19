<?php
if (!defined('ABSPATH')) exit;

class Teesney_Ajax_Printable {

    public static function init() {
        add_action('wp_ajax_teesney_generate_printable', [__CLASS__, 'handle']);
        add_action('wp_ajax_nopriv_teesney_generate_printable', [__CLASS__, 'no_access']);
    }

    public static function no_access() {
        wp_send_json_error(['message' => 'Please log in to generate a printable design.']);
    }

    public static function handle() {
        check_ajax_referer('teesney_ajax_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'You must be logged in to use AI tools.']);
        }

        $user_id = get_current_user_id();
        $text_prompt = sanitize_text_field($_POST['prompt'] ?? '');
        $name = sanitize_text_field($_POST['name'] ?? '');
        $message = sanitize_textarea_field($_POST['message'] ?? '');
        $product_id = intval($_POST['product_id'] ?? 0);

        if (!$text_prompt && !$message) {
            wp_send_json_error(['message' => 'Please enter a message or AI prompt.']);
        }

        // Check user has enough coins
        if (class_exists('Teesney_Wallet') && method_exists('Teesney_Wallet', 'deduct_coins')) {
            $cost = 1;
            $balance = Teesney_Wallet::get_balance($user_id);
            if ($balance < $cost) {
                wp_send_json_error(['message' => 'Insufficient coins. Please buy more coins.']);
            }
            Teesney_Wallet::deduct_coins($user_id, $cost, 'printable_generation');
        }

        // Build final AI prompt
        $final_prompt = "Create a printable business design. Name: {$name}. Message: {$message}. Prompt: {$text_prompt}.";

        // Call AI (uses Teesney_OpenAI_Client)
        if (!class_exists('Teesney_OpenAI_Client')) {
            wp_send_json_error(['message' => 'AI service unavailable.']);
        }

        try {
            $image_url = Teesney_OpenAI_Client::generate_image($final_prompt, [
                'size' => '1024x1024'
            ]);

            if (!$image_url) {
                wp_send_json_error(['message' => 'AI did not return an image.']);
            }

            // Save as customization post
            $post_id = wp_insert_post([
                'post_type'   => 'teesney_customization',
                'post_title'  => 'Printable Design by ' . wp_get_current_user()->user_login,
                'post_status' => 'publish',
                'post_author' => $user_id,
            ]);

            update_post_meta($post_id, 'teesney_image_url', esc_url($image_url));
            update_post_meta($post_id, 'teesney_prompt', sanitize_text_field($final_prompt));
            update_post_meta($post_id, 'teesney_tool', 'printable');
            update_post_meta($post_id, 'teesney_product_id', $product_id);

            wp_send_json_success([
                'message' => 'Printable design generated successfully!',
                'image' => esc_url($image_url),
                'customization_id' => $post_id
            ]);

        } catch (Throwable $e) {
            wp_send_json_error(['message' => 'AI generation failed: ' . $e->getMessage()]);
        }
    }
}

Teesney_Ajax_Printable::init();
