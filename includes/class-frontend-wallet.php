<?php
if (!defined('ABSPATH')) exit;

class Teesney_Frontend_Wallet {

    public static function init() {
        add_action('wp_footer', [__CLASS__, 'render_wallet_box'], 20);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
        add_action('wp_ajax_teesney_get_balance', [__CLASS__, 'ajax_get_balance']); // logged-in users only
    }

    public static function enqueue_assets() {
        // Minimal inline CSS, but register an asset handle in case you want to override later
        wp_register_style('teesney-wallet-inline', false);
        $css = "
        #teesney-wallet-box { position: fixed; top: 14px; right: 14px; z-index: 99999; background:#fff; border:1px solid rgba(0,0,0,0.08); padding:8px 12px; border-radius:6px; box-shadow:0 6px 18px rgba(0,0,0,0.06); font-family: sans-serif; font-size:14px; display:flex; gap:10px; align-items:center; }
        #teesney-wallet-box .teesney-wallet-balance { font-weight:700; color:#222; }
        #teesney-wallet-box .teesney-wallet-actions a { margin-left:6px; }
        #teesney-wallet-box .teesney-wallet-avatar { width:32px;height:32px;border-radius:50%;overflow:hidden;flex:0 0 32px; }
        @media(max-width:780px){ #teesney-wallet-box { right:10px; left:10px; top:auto; bottom:16px; } }
        /* toast container */
        #teesney-toast-wrap { position: fixed; top: 18px; right: 18px; z-index: 110000; pointer-events: none; }
        .teesney-toast { min-width:200px; margin-bottom:8px; padding:10px 14px; border-radius:6px; color:#fff; background:#333; box-shadow:0 6px 18px rgba(0,0,0,0.12); pointer-events:auto; font-family: sans-serif; }
        .teesney-toast.success{ background: #2e7d32; }
        .teesney-toast.info{ background: #1565c0; }
        .teesney-toast.warn{ background: #ff8f00; }
        .teesney-toast.error{ background: #b71c1c; }
        ";
        wp_add_inline_style('teesney-wallet-inline', $css);
        wp_enqueue_style('teesney-wallet-inline');

        // Enqueue main script (register only if not already)
        $handle = 'teesney-ai-tools-js';
        if (!wp_script_is($handle, 'registered')) {
            wp_register_script($handle, TEESNEY_URL . 'assets/js/teesney-ai-tools.js', ['jquery'], TEESNEY_VERSION, true);
        }
        wp_enqueue_script($handle);

        // Localize ajax URL + nonce (if not present already)
        if (!wp_script_is('teesney-localize', 'enqueued')) {
            wp_localize_script($handle, 'TeesneyAjax', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('teesney_ajax_nonce'),
            ]);
            wp_enqueue_script('teesney-localize');
        }
    }

    public static function render_wallet_box() {
        // Determine coin shop URL and login/register URLs
        $coin_shop_page = get_page_by_title('Coin Shop');
        $coin_shop_url = $coin_shop_page ? get_permalink($coin_shop_page) : site_url('/');

        $login_url = wp_login_url();
        $register_url = function_exists('wp_registration_url') ? wp_registration_url() : '';

        if (!is_user_logged_in()) {
            // Show login/register prompt
            echo '<div id="teesney-wallet-box" aria-live="polite">';
            echo '<div style="display:flex;align-items:center;gap:10px;">';
            echo '<div class="teesney-wallet-avatar" style="background:#f3f3f3;display:flex;align-items:center;justify-content:center;color:#bbb;">🔒</div>';
            echo '<div style="line-height:1;">';
            echo '<div style="font-size:13px;color:#333;">Guest</div>';
            echo '<div style="font-size:12px;color:#666;">Please <a href="' . esc_url($login_url) . '">log in</a> to use tools</div>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
            return;
        }

        $user_id = get_current_user_id();
        $balance = 0;
        if (class_exists('Teesney_Wallet')) {
            try { $balance = intval(Teesney_Wallet::get_balance($user_id)); } catch (Throwable $e) { $balance = 0; }
        }

        // Optional user avatar (gravatar)
        $user = wp_get_current_user();
        $avatar = get_avatar($user->ID, 32);

        echo '<div id="teesney-wallet-box" aria-live="polite">';
        echo '<div class="teesney-wallet-avatar">' . $avatar . '</div>';
        echo '<div style="line-height:1.05;">';
        echo '<div style="font-size:13px;color:#333;">Hello, ' . esc_html($user->display_name ? $user->display_name : $user->user_login) . '</div>';
        echo '<div class="teesney-wallet-balance" style="font-size:14px;color:#111;">' . intval($balance) . ' coin' . ($balance==1?'':'s') . '</div>';
        echo '</div>';
        echo '<div class="teesney-wallet-actions" style="margin-left:12px;">';
        echo '<a class="button button-small" href="' . esc_url($coin_shop_url) . '">Buy coins</a>';
        $dash_page = get_page_by_title('AI Dashboard');
        if ($dash_page) {
            echo '<a class="button button-small" href="' . esc_url(get_permalink($dash_page)) . '">My Designs</a>';
        } else {
            echo '<a class="button button-small" href="' . esc_url(admin_url('admin.php?page=teesney-wallet')) . '">My Wallet</a>';
        }
        echo '</div>';
        echo '</div>';

        // Toast container
        echo '<div id="teesney-toast-wrap" aria-hidden="true"></div>';
    }

    /**
     * AJAX: returns balance for current user
     */
    public static function ajax_get_balance() {
        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'Not logged in'], 401);
        }
        $user_id = get_current_user_id();
        $balance = 0;
        if (class_exists('Teesney_Wallet')) {
            try { $balance = intval(Teesney_Wallet::get_balance($user_id)); } catch (Throwable $e) { $balance = 0; }
        }
        wp_send_json_success(['balance' => $balance]);
    }
}

Teesney_Frontend_Wallet::init();
