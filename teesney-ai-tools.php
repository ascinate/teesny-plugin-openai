<?php
/**
 * Plugin Name: Teesney AI Design Tools
 * Plugin URI:  https://example.com/teesney-ai-tools
 * Description: AI-powered product customization with coin-based wallet and WooCommerce integration.
 * Version:     0.9.7
 * Author:      Ascinate Technology
 * Author URI:  https://ascinatetech.com
 * Text Domain: teesney-ai-tools
 */

if (!defined('ABSPATH')) exit;

// Plugin constants
define('TEESNEY_DIR', plugin_dir_path(__FILE__));
define('TEESNEY_URL', plugin_dir_url(__FILE__));
define('TEESNEY_VERSION', '0.9.7');

/**
 * Safe require helper
 */
if (!function_exists('teesney_require_if_exists')) {
    function teesney_require_if_exists($rel_path) {
        $full = TEESNEY_DIR . ltrim($rel_path, '/\\');
        if (file_exists($full)) {
            require_once $full;
            return true;
        }
        return false;
    }
}

/**
 * Includes
 */
teesney_require_if_exists('includes/class-design-cpt.php');
teesney_require_if_exists('includes/class-teesney-admin.php');
teesney_require_if_exists('includes/class-teesney-wallet.php');
teesney_require_if_exists('includes/class-entry-page.php');
teesney_require_if_exists('includes/shortcode-design-gallery.php');
teesney_require_if_exists('includes/shortcode-steps-designs.php');
teesney_require_if_exists('includes/shortcode-choose-products.php');
teesney_require_if_exists('includes/class-ajax-upload-customize.php');
teesney_require_if_exists('includes/class-ajax-add-to-cart.php');
teesney_require_if_exists('includes/class-rest-ai.php');
teesney_require_if_exists('includes/class-openai-client.php');
teesney_require_if_exists('includes/shortcode-tool-upload-customize.php');
teesney_require_if_exists('includes/class-teesney-settings.php');
teesney_require_if_exists('includes/class-customization-admin.php');
teesney_require_if_exists('includes/class-transactions.php');
teesney_require_if_exists('includes/class-product-meta.php');
teesney_require_if_exists('includes/class-frontend-wallet.php');
teesney_require_if_exists('includes/class-ajax-text-to-image.php');
teesney_require_if_exists('includes/shortcode-tool-cartoon-sketch.php');
teesney_require_if_exists('includes/class-ajax-cartoon-sketch.php');
teesney_require_if_exists('includes/shortcode-tool-text-to-image.php');
teesney_require_if_exists('includes/shortcode-tool-engraving.php');
teesney_require_if_exists('includes/shortcode-tool-printable.php');
teesney_require_if_exists('includes/class-ajax-printable.php');
teesney_require_if_exists('includes/class-ai-dashboard.php');


/**
 * Enqueue frontend assets
 */
function teesney_enqueue_assets() {
    wp_register_style('teesney-ai-tools-css', TEESNEY_URL . 'assets/css/teesney-ai-tools.css', [], TEESNEY_VERSION);
    wp_enqueue_style('teesney-ai-tools-css');

    if (!wp_script_is('teesney-ai-tools-js', 'registered')) {
        wp_register_script('teesney-ai-tools-js', TEESNEY_URL . 'assets/js/teesney-ai-tools.js', ['jquery'], TEESNEY_VERSION, true);
    }
    wp_enqueue_script('teesney-ai-tools-js');

    if (file_exists(TEESNEY_DIR . 'assets/js/teesney-customizer.js')) {
        if (!wp_script_is('teesney-customizer-js', 'registered')) {
            wp_register_script('teesney-customizer-js', TEESNEY_URL . 'assets/js/teesney-customizer.js', ['jquery', 'teesney-ai-tools-js'], TEESNEY_VERSION, true);
        }
        wp_enqueue_script('teesney-customizer-js');
    }

    wp_localize_script('teesney-ai-tools-js', 'TeesneyAjax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('teesney_ajax_nonce'),
        'rest_base'=> esc_url_raw(rest_url('teesney-ai/v1')),
    ]);
}
add_action('wp_enqueue_scripts', 'teesney_enqueue_assets');

/**
 * Activation hook: create pages, set defaults, create/update coin packages
 */
function teesney_plugin_activate() {

    // Register CPTs early
    if (class_exists('Teesney_Design_CPT') && method_exists('Teesney_Design_CPT', 'register')) {
        try { Teesney_Design_CPT::register(); } catch (Throwable $e) {}
    }

    // Create plugin pages
    $pages = [
        'AI Tool Entry'          => '[teesney_ai_entry]',
        'Design Gallery'         => '[teesney_design_gallery]',
        'Steps Designs'          => '[teesney_steps_designs]',
        'Choose Products'        => '[teesney_choose_products]',
        'Upload & Customize'     => '[teesney_tool_upload_customize]',
        'Cartoon & Sketch'       => '[teesney_tool_cartoon_sketch]',
        'Text to Image'          => '[teesney_tool_txt2img]',
        'Product Engraving'      => '[teesney_tool_engrave]',
        'Printable Business'     => '[teesney_tool_printable]',
        'AI Dashboard'           => '[teesney_ai_dashboard]',
        'Coins Info'             => '[teesney_coins_info]',
        'Coin Shop'              => '[teesney_coin_shop]',
    ];
    foreach ($pages as $title => $shortcode) {
        $existing = get_page_by_title($title, OBJECT, 'page');
        if (!$existing) {
            wp_insert_post([
                'post_title'   => wp_strip_all_tags($title),
                'post_content' => $shortcode,
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ]);
        }
    }

    // Default tool costs
    $default_costs = [
        'upload'    => 0,
        'engrave'   => 0,
        'cartoon'   => 1,
        'txt2img'   => 1,
        'printable' => 1
    ];
    if (get_option('teesney_tool_costs') === false) {
        update_option('teesney_tool_costs', wp_json_encode($default_costs));
    }

    /**
     * 🪙 Create or update default coin packages (3, 5, 10)
     */
    if (class_exists('WC_Product_Simple')) {
        $coin_packages = [
            ['name' => '3 Coins',  'price' => 3.00,  'coins' => 3],
            ['name' => '5 Coins',  'price' => 5.00,  'coins' => 5],
            ['name' => '10 Coins', 'price' => 10.00, 'coins' => 10],
        ];

        // Default image if exists
        $default_img_path = TEESNEY_DIR . 'assets/img/default-coin.jpg';
        $default_img_id = 0;
        if (file_exists($default_img_path)) {
            $upload_dir = wp_upload_dir();
            $dest_path  = $upload_dir['path'] . '/default-coin.jpg';
            if (!file_exists($dest_path)) {
                copy($default_img_path, $dest_path);
            }
            $filetype = wp_check_filetype('default-coin.jpg', null);
            $attachment = [
                'post_mime_type' => $filetype['type'],
                'post_title'     => 'Default Coin Image',
                'post_content'   => '',
                'post_status'    => 'inherit'
            ];
            $default_img_id = wp_insert_attachment($attachment, $dest_path);
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            $attach_data = wp_generate_attachment_metadata($default_img_id, $dest_path);
            wp_update_attachment_metadata($default_img_id, $attach_data);
        }

        foreach ($coin_packages as $pkg) {
            $existing = get_page_by_title($pkg['name'], OBJECT, 'product');
            $product_id = 0;

            if (!$existing) {
                $product = new WC_Product_Simple();
                $product->set_name($pkg['name']);
                $product->set_regular_price($pkg['price']);
                $product->set_catalog_visibility('visible');
                $product->set_status('publish');
                $product->set_virtual(true);
                $product->set_sold_individually(true);
                $product->save();
                $product_id = $product->get_id();
            } else {
                $product_id = $existing->ID;
            }

            update_post_meta($product_id, '_teesney_coin_package', 1);
            update_post_meta($product_id, '_teesney_coin_value', $pkg['coins']);
            update_post_meta($product_id, '_sku', 'COIN-' . $pkg['coins']);
            update_post_meta($product_id, '_stock_status', 'instock');

            // Assign default image if available
            if ($default_img_id && !has_post_thumbnail($product_id)) {
                set_post_thumbnail($product_id, $default_img_id);
            }
        }
    }

    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'teesney_plugin_activate');

/**
 * Deactivation cleanup
 */
function teesney_plugin_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'teesney_plugin_deactivate');

/**
 * Minimal REST route
 */
add_action('rest_api_init', function () {
    register_rest_route('teesney-ai/v1', '/status', [
        'methods'  => 'GET',
        'callback' => fn() => rest_ensure_response(['status' => 'ok', 'version' => TEESNEY_VERSION]),
        'permission_callback' => '__return_true',
    ]);
});

/**
 * Customization CPT fallback
 */
add_action('init', function () {
    if (!post_type_exists('teesney_customization')) {
        register_post_type('teesney_customization', [
            'label' => 'Customizations',
            'public' => false,
            'show_ui' => true,
            'supports' => ['title', 'author', 'custom-fields'],
        ]);
    }
});

/**
 * Credit new users with default coins
 */
add_action('user_register', function ($user_id) {
    if (!class_exists('Teesney_Wallet')) return;
    try {
        $balance = method_exists('Teesney_Wallet', 'get_balance') ? intval(Teesney_Wallet::get_balance($user_id)) : 0;
        if ($balance <= 0 && method_exists('Teesney_Wallet', 'add_coins')) {
            Teesney_Wallet::add_coins($user_id, 3, 'welcome_signup');
        }
    } catch (Throwable $e) {}
});
add_action('woocommerce_created_customer', function ($user_id) {
    if (!class_exists('Teesney_Wallet')) return;
    try {
        $balance = method_exists('Teesney_Wallet', 'get_balance') ? intval(Teesney_Wallet::get_balance($user_id)) : 0;
        if ($balance <= 0 && method_exists('Teesney_Wallet', 'add_coins')) {
            Teesney_Wallet::add_coins($user_id, 3, 'welcome_signup');
        }
    } catch (Throwable $e) {}
});

/**
 * Auto-complete + Auto-credit coins on successful payment
 *
 * Uses woocommerce_thankyou to credit and mark order completed automatically.
 */
add_action('woocommerce_thankyou', function ($order_id) {
    if (!$order_id || !class_exists('WC_Order') || !class_exists('Teesney_Wallet')) return;

    $order = wc_get_order($order_id);
    if (!$order) return;

    $user_id = $order->get_user_id();
    if (!$user_id) return;

    $is_coin_order = false;
    $total_added = 0;

    foreach ($order->get_items() as $item) {
        $product_id = $item->get_product_id();
        if (!$product_id) continue;

        $is_coin_pkg = get_post_meta($product_id, '_teesney_coin_package', true);
        if ($is_coin_pkg) {
            $coin_value = intval(get_post_meta($product_id, '_teesney_coin_value', true));
            if ($coin_value > 0) {
                $is_coin_order = true;
                Teesney_Wallet::add_coins($user_id, $coin_value, 'auto_credit_order_' . $order_id);
                $total_added += $coin_value;
            }
        }
    }

    if ($is_coin_order) {
        if ($order->get_status() !== 'completed') {
            $order->update_status('completed', 'Coin package auto-approved and credited.');
        }

        if (class_exists('Teesney_Transactions') && $total_added > 0) {
            try {
                Teesney_Transactions::record(
                    $user_id,
                    $total_added,
                    'coin_purchase',
                    'Auto-credited coins via order #' . $order_id,
                    $order_id
                );
            } catch (Throwable $e) {
                // ignore
            }
        }
    }
});

/**
 * -----------------------------------------------------------------------------
 * Fail-safe shortcode registration for core shortcodes
 * If a class+method exists it will be used, otherwise a user-friendly fallback
 * -----------------------------------------------------------------------------
 */
add_action('init', function () {
    $shortcodes = [
        // core pages / tools (map to [class, method] if available)
        'teesney_ai_entry'               => ['Teesney_Entry_Page', 'render_shortcode'],
        'teesney_design_gallery'         => ['Teesney_Shortcode_Design_Gallery', 'render'],
        'teesney_steps_designs'          => ['Teesney_Shortcode_Steps_Designs', 'render'],
        'teesney_choose_products'        => ['Teesney_Shortcode_Choose_Products', 'render'],
        'teesney_tool_upload_customize'  => ['Teesney_Shortcode_Tool_Upload_Customize', 'render'],
        'teesney_tool_cartoon_sketch'    => ['Teesney_Shortcode_Tool_Cartoon_Sketch', 'render'],
        'teesney_tool_txt2img'           => ['Teesney_Shortcode_Tool_Txt2Img', 'render'],
        'teesney_tool_engrave'           => ['Teesney_Shortcode_Tool_Engrave', 'render'],
        'teesney_tool_printable'         => ['Teesney_Shortcode_Tool_Printable', 'render'],
        'teesney_ai_dashboard'           => ['Teesney_Dashboard', 'render'],
        // coins shortcodes handled separately below
    ];

    foreach ($shortcodes as $tag => $callback) {
        if (!shortcode_exists($tag)) {
            if ($callback && class_exists($callback[0]) && method_exists($callback[0], $callback[1])) {
                add_shortcode($tag, $callback);
            } else {
                // Fallback - friendly message (keeps site from showing raw shortcode)
                add_shortcode($tag, function () use ($tag) {
                    // For entry page give a more actionable message
                    if ($tag === 'teesney_ai_entry') {
                        return '<div class="teesney-entry-unavailable"><p>The Teesney AI entry interface is currently unavailable. Please contact the site administrator.</p></div>';
                    }
                    return '<p>' . esc_html($tag) . ' is temporarily unavailable.</p>';
                });
            }
        }
    }

    // coins info shortcode fallback
    if (!shortcode_exists('teesney_coins_info')) {
        add_shortcode('teesney_coins_info', function () {
            if (!is_user_logged_in()) {
                return '<a href="' . esc_url(wp_login_url()) . '">Log in</a> to view your coins.';
            }
            $balance = 0;
            if (class_exists('Teesney_Wallet') && method_exists('Teesney_Wallet', 'get_balance')) {
                try {
                    $balance = intval(Teesney_Wallet::get_balance(get_current_user_id()));
                } catch (Throwable $e) {
                    $balance = 0;
                }
            }
            return '<div class="teesney-coins-info">Balance: <strong>' . intval($balance) . '</strong> coin' . ($balance==1 ? '' : 's') . '</div>';
        });
    }

    // coin shop shortcode handled if not exists
    if (!shortcode_exists('teesney_coin_shop')) {
        add_shortcode('teesney_coin_shop', function () {
            ob_start();
            echo '<div class="teesney-coin-shop" style="max-width:100%;margin:0 auto;">';
            echo '<h2 style="text-align:center;margin-bottom:20px;">Buy Coin Packages</h2>';

            $args = [
                'post_type' => 'product',
                'post_status' => 'publish',
                'meta_query' => [[
                    'key' => '_teesney_coin_package',
                    'compare' => 'EXISTS'
                ]],
            ];
            $products = new WP_Query($args);

            $svg_icon = '<svg width="80" height="80" viewBox="0 0 80 80" xmlns="http://www.w3.org/2000/svg"><circle cx="40" cy="40" r="35" fill="#f8b400"/><text x="40" y="48" text-anchor="middle" fill="#fff" font-size="26" font-weight="bold">$</text></svg>';

            if ($products->have_posts()) {
                echo '<div style="display:flex; gap:0 30px;justify-content:center; width:100%; margin-bottom:80px;">';
                while ($products->have_posts()) {
                    $products->the_post();
                    global $product;
                    $price = $product ? $product->get_price_html() : '';
                    echo '<div class="coin-item-nwes">';
                    if (has_post_thumbnail()) {
                        echo get_the_post_thumbnail(get_the_ID(), 'medium');
                    } else {
                        echo '<div style="margin:15px auto;width:80px;">' . $svg_icon . '</div>';
                    }
                    echo '<h3>' . esc_html(get_the_title()) . '</h3>';
                    echo '<div style="margin-bottom:6px;">' . $price . '</div>';
                    echo '<a href="' . esc_url(get_permalink()) . '" class="button">View & Buy</a>';
                    echo '</div>';
                }
                echo '</div>';
                wp_reset_postdata();
            } else {
                echo '<p style="text-align:center;color:#666;">No coin packages found.</p>';
            }

            echo '</div>';
            return ob_get_clean();
        });
    }
});

/**
 * Admin notice for missing WooCommerce
 */
add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) return;
    if (!class_exists('WooCommerce')) {
        echo '<div class="notice notice-warning"><p><strong>Teesney AI Tools:</strong> WooCommerce is required for coin purchases.</p></div>';
    }
});

/**
 * Debug helper
 */
if (!function_exists('teesney_log')) {
    function teesney_log($msg) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Teesney: ' . (is_scalar($msg) ? $msg : print_r($msg, true)));
        }
    }
}
