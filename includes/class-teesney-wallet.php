<?php
if (!defined('ABSPATH')) exit;

class Teesney_Wallet {

    public static function get_balance($user_id = null) {
        $user_id = $user_id ?: get_current_user_id();
        return intval(get_user_meta($user_id, 'teesney_coins_balance', true) ?: 0);
    }

    public static function add_coins($user_id, $amount, $context = '') {
        $user_id = intval($user_id);
        $amount = intval($amount);
        if ($amount <= 0 || $user_id <= 0) return false;

        $balance = self::get_balance($user_id);
        $new = $balance + $amount;
        update_user_meta($user_id, 'teesney_coins_balance', $new);

        // Record transaction (future): store in user meta array or custom table
        return $new;
    }

    public static function deduct_coins($user_id, $amount) {
        $user_id = intval($user_id);
        $amount = intval($amount);
        if ($amount <= 0 || $user_id <= 0) return false;

        $balance = self::get_balance($user_id);
        if ($balance < $amount) return false;
        $new = $balance - $amount;
        update_user_meta($user_id, 'teesney_coins_balance', $new);
        return $new;
    }

    public static function create_default_coin_products() {
        if (!class_exists('WC_Product')) return;

        $packages = [
            ['coins' => 3, 'price' => '1.90'],
            ['coins' => 10, 'price' => '4.90'],
            ['coins' => 30, 'price' => '9.90'],
        ];

        foreach ($packages as $pkg) {
            $post_name = 'teesney-coin-pack-' . $pkg['coins'];
            if (get_page_by_path($post_name, OBJECT, 'product')) continue;

            $product = new WC_Product_Simple();
            $product->set_name('Teesney Coins — ' . $pkg['coins']);
            $product->set_regular_price($pkg['price']);
            $product->set_status('publish');
            $product->set_catalog_visibility('hidden');
            $product->save();

            // add meta marker for detection
            update_post_meta($product->get_id(), '_teesney_coin_package', $pkg['coins']);
        }
    }

    // Hook into order complete to credit coins
    public static function maybe_credit_coins_on_order($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) return;

        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            $coins = intval(get_post_meta($product_id, '_teesney_coin_package', true));
            if ($coins > 0) {
                $user_id = $order->get_user_id();
                if (!$user_id) continue;
                self::add_coins($user_id, $coins, 'purchase_order_' . $order_id);
            }
        }
    }
}

add_action('woocommerce_order_status_completed', ['Teesney_Wallet', 'maybe_credit_coins_on_order']);
