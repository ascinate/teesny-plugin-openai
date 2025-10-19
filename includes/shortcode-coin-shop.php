<?php
if (!defined('ABSPATH')) exit;

class Teesney_Shortcode_Coin_Shop {

    public static function render($atts = []) {
        ob_start();

        echo '<div class="teesney-coin-shop">';
        echo '<h2 style="margin-bottom:10px;">Buy Coins</h2>';

        // ✅ Show user's balance
        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
            $balance = 0;
            if (class_exists('Teesney_Wallet') && method_exists('Teesney_Wallet', 'get_balance')) {
                try {
                    $balance = intval(Teesney_Wallet::get_balance($user_id));
                } catch (Throwable $e) {
                    $balance = 0;
                }
            } else {
                $balance = intval(get_user_meta($user_id, 'teesney_coins', true));
            }
            echo '<div style="margin-bottom:20px;">Your current balance: <strong>' . intval($balance) . ' coin' . ($balance == 1 ? '' : 's') . '</strong></div>';
        }

        // ✅ Fetch all WooCommerce products that represent coin packages
        $meta_query = [
            'relation' => 'OR',
            [
                'key'     => '_teesney_coin_package',
                'value'   => '1',
                'compare' => '=',
            ],
            [
                'key'     => '_coin_package',
                'value'   => '1',
                'compare' => '=',
            ],
        ];

        $tax_query = [
            'relation' => 'OR',
            [
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => ['coin', 'coins', 'coin-package', 'coin-packages'],
            ],
            [
                'taxonomy' => 'product_tag',
                'field'    => 'slug',
                'terms'    => ['coin', 'coins', 'coin-package', 'coin-packages'],
            ],
        ];

        $args = [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_query'     => $meta_query,
            'tax_query'      => $tax_query,
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ];

        $query = new WP_Query($args);

        // ✅ If still no results, load all simple products as fallback
        if (!$query->have_posts()) {
            $args_fallback = [
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'meta_key'       => '_price',
                'orderby'        => 'meta_value_num',
                'order'          => 'ASC',
            ];
            $query = new WP_Query($args_fallback);
        }

        // ✅ Render the coin packages
        if ($query->have_posts()) {
            echo '<div class="teesney-coin-grid" style="display:flex;flex-wrap:wrap;gap:24px;">';
            while ($query->have_posts()) {
                $query->the_post();
                global $product;

                // Skip variable products if you want only simple packages
                if (!$product || $product->get_type() !== 'simple') continue;

                $price = $product->get_price_html();
                $thumb = $product->get_image('medium');
                $buy_url = $product->add_to_cart_url();
                $coins = get_post_meta(get_the_ID(), '_teesney_coin_value', true);

                echo '<div class="coin-item" style="border:1px solid #eee;padding:16px;border-radius:10px;text-align:center;background:#fff;transition:0.3s;">';
                echo '<div class="coin-thumb" style="height:160px;margin-bottom:10px;">' . $thumb . '</div>';
                echo '<h3 style="font-size:18px;margin:10px 0;">' . esc_html(get_the_title()) . '</h3>';
                if ($coins) echo '<div style="color:#555;margin-bottom:5px;">Worth <strong>' . intval($coins) . '</strong> Coins</div>';
                echo '<div class="coin-price" style="font-size:16px;color:#ff6600;margin-bottom:10px;">' . $price . '</div>';
                echo '<a href="' . esc_url($buy_url) . '" class="button add_to_cart_button" style="background:#ff6600;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none;">Buy Now</a>';
                echo '</div>';
            }
            echo '</div>';
            wp_reset_postdata();
        } else {
            echo '<p style="color:#777;">No coin packages found. Please ensure your products have either:</p>';
            echo '<ul style="color:#777;font-size:14px;margin-top:8px;">';
            echo '<li>Custom field <code>_teesney_coin_package = 1</code>, or</li>';
            echo '<li>Product tag/category: <strong>coin</strong> or <strong>coins</strong>.</li>';
            echo '</ul>';
        }

        echo '</div>';
        return ob_get_clean();
    }
}

add_shortcode('teesney_coin_shop', ['Teesney_Shortcode_Coin_Shop', 'render']);
