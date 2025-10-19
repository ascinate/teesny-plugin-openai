<?php
if (!defined('ABSPATH')) exit;

class Teesney_AJAX_Add_To_Cart {

    public static function init() {
        add_action('wp_ajax_teesney_add_to_cart_customized', [__CLASS__, 'handle_add_to_cart']);
        add_action('wp_ajax_nopriv_teesney_add_to_cart_customized', [__CLASS__, 'handle_add_to_cart']);

        // map customization meta into order item meta during checkout
        add_action('woocommerce_checkout_create_order_line_item', [__CLASS__, 'attach_customization_to_order_item'], 10, 4);
    }

    public static function handle_add_to_cart() {
        check_ajax_referer('teesney_ajax_nonce', 'nonce');

        if (!class_exists('WC_Cart')) wp_send_json_error(['message' => 'WooCommerce not active']);
        if (!is_user_logged_in()) wp_send_json_error(['message' => 'User must be logged in']);

        $product_id = intval($_POST['product_id'] ?? 0);
        $customization_id = intval($_POST['customization_id'] ?? 0);
        $quantity = max(1, intval($_POST['quantity'] ?? 1));

        if (!$product_id || !$customization_id) {
            wp_send_json_error(['message' => 'Missing product or customization id']);
        }

        // Ensure product exists
        $product = wc_get_product($product_id);
        if (!$product) wp_send_json_error(['message' => 'Invalid product']);

        // Verify customization belongs to current user (or is public)
        $custom_post = get_post($customization_id);
        if (!$custom_post) wp_send_json_error(['message' => 'Invalid customization']);
        $current_user = get_current_user_id();
        if ($custom_post->post_author != $current_user && !current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'You do not own this customization']);
        }

        // Attach cart item data
        $cart_item_data = ['teesney_customization_id' => $customization_id];

        $added = WC()->cart->add_to_cart($product_id, $quantity, 0, [], $cart_item_data);
        if (!$added) wp_send_json_error(['message' => 'Could not add to cart']);

        wp_send_json_success(['message' => 'Added to cart']);
    }

    // When order items are created, if cart item contains customization, copy to order item meta
    public static function attach_customization_to_order_item($item, $cart_item_key, $values, $order) {
        if (!empty($values['teesney_customization_id'])) {
            $item->add_meta_data('teesney_customization_id', intval($values['teesney_customization_id']), true);
        }
    }
}

Teesney_AJAX_Add_To_Cart::init();
