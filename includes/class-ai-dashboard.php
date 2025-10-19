<?php
if (!defined('ABSPATH')) exit;

class Teesney_Ai_Dashboard {

    public static function init() {
        add_shortcode('teesney_ai_dashboard', [__CLASS__, 'render']);
    }

    public static function render() {
        if (!is_user_logged_in()) {
            return '<div class="teesney-dashboard-login">
                <p>You must <a href="' . esc_url(wp_login_url(get_permalink())) . '">log in</a> to access your AI Dashboard.</p>
            </div>';
        }

        $user_id = get_current_user_id();
        $username = wp_get_current_user()->display_name;

        // Wallet balance
        $balance = 0;
        if (class_exists('Teesney_Wallet') && method_exists('Teesney_Wallet', 'get_balance')) {
            $balance = intval(Teesney_Wallet::get_balance($user_id));
        }

        ob_start();
         echo '<div class="teesney-ai-dashboard" style="max-width:100%;margin:0 auto;">';
          echo '<h2 style="margin-bottom:20px;">👤 Welcome</h2>';  
         echo '</div>';
        echo '<div class="teesney-ai-dashboard" style="max-width:100%;margin:0 auto;">';
        echo '<div class="teesney-ai-dashboard-lefts">';
        echo '<div class="teesney-ai-dashboard-lefts-user">';
         echo '<h4 style="margin-bottom:20px;text-align:center; display:flex; align-items:center;"> <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="48" height="48" fill="rgba(0,0,0,1)"><path d="M12 2C17.52 2 22 6.48 22 12C22 17.52 17.52 22 12 22C6.48 22 2 17.52 2 12C2 6.48 6.48 2 12 2ZM6.02332 15.4163C7.49083 17.6069 9.69511 19 12.1597 19C14.6243 19 16.8286 17.6069 18.2961 15.4163C16.6885 13.9172 14.5312 13 12.1597 13C9.78821 13 7.63095 13.9172 6.02332 15.4163ZM12 11C13.6569 11 15 9.65685 15 8C15 6.34315 13.6569 5 12 5C10.3431 5 9 6.34315 9 8C9 9.65685 10.3431 11 12 11Z"></path></svg> <span class="namest-text"> ' . esc_html($username) . ' </span> </h4>';  
        echo '</div>';
         // Wallet section
        echo '<div class="teesney-wallet-box" style="background:#f7f7f7;padding:20px;border-radius:8px;margin-bottom:30px;text-align:center;">';
         echo '<img style="width:27%; text-align:center; display:block; margin:auto;" src="https://icontrove.com/projects/teensy/wp-content/uploads/2025/10/584026.png" alt="name"/>  ';
        echo '<h3> Your Wallet Balance</h3>';
        echo '<p style="font-size:22px;margin:10px 0;"><strong>' . intval($balance) . '</strong> coin' . ($balance == 1 ? '' : 's') . '</p>';
        echo '<a href="' . esc_url(site_url('/coin-shop')) . '" class="button" style="background:#ff6600;color:#fff;border-radius:4px;text-decoration:none;">Buy More Coins</a>';
        echo '</div>';
          
        echo '</div>';
        

        echo '<div class="teesney-customrights01" style="margin-bottom:40px;">';
                  // Custom products section
        echo '<div class="teesney-custom-products" style="margin-bottom:40px;border: solid 1px #e9e9e9; min-height: 200px;">';
        echo '<h3 style="font: weight 600px; color:#000; padding-left:15px; width:100%; padding-bottom:10px; border-bottom: solid 1px #e9e9e9;" >🎨 Your Created Designs</h3>';

        $args = [
            'post_type'      => 'teesney_customization',
            'post_status'    => 'publish',
            'posts_per_page' => 12,
            'author'         => $user_id,
        ];
        $customs = new WP_Query($args);

        if ($customs->have_posts()) {
            echo '<div style="display:flex;flex-wrap:wrap;gap:18px;">';
            while ($customs->have_posts()) {
                $customs->the_post();
                $pid = get_the_ID();
                $thumb = get_post_meta($pid, 'teesney_image_url', true);
                $title = get_the_title();
                $tool = get_post_meta($pid, 'teesney_tool', true);
                $tool_label = $tool ? ucfirst($tool) : 'Custom';
                echo '<div style="width:220px;border:1px solid #eee;border-radius:8px;padding:10px;text-align:center;background:#fff;">';
                if ($thumb) {
                    echo '<img src="' . esc_url($thumb) . '" alt="" style="width:100%;height:180px;object-fit:cover;border-radius:6px;">';
                } else {
                    echo '<div style="height:180px;background:#fafafa;display:flex;align-items:center;justify-content:center;border-radius:6px;">No Image</div>';
                }
                echo '<h4 style="margin:10px 0 4px;font-size:15px;">' . esc_html($title) . '</h4>';
                echo '<p style="font-size:13px;color:#777; text-align:center;">Tool: ' . esc_html($tool_label) . '</p>';
                echo '<a href="' . esc_url(get_edit_post_link($pid)) . '" class="button" style="font-size:13px;">Edit</a>';
                echo '</div>';
            }
            echo '</div>';
        } else {
            echo '<p style="color:#777; text-align:center;">You haven’t created any designs yet.</p>';
        }
        wp_reset_postdata();
        echo '</div>';
                // WooCommerce order history
        if (class_exists('WooCommerce')) {
            echo '<div class="teesney-order-history" style="margin-bottom:40px; margin-top:30px; border: solid 1px #e9e9e9;min-height: 200px;">';
            echo '<h3  style="font: weight 600px; color:#000; padding-left:15px; width:100%; padding-bottom:10px; border-bottom: solid 1px #e9e9e9" >🛒 Your Order History</h3>';

            $customer_orders = wc_get_orders([
                'customer_id' => $user_id,
                'limit'       => 10,
                'orderby'     => 'date',
                'order'       => 'DESC',
            ]);

            if ($customer_orders) {
                echo '<table style="width:100%;border-collapse:collapse;margin-top:10px;">';
                echo '<thead><tr style="background:#f3f3f3;"><th style="padding:8px;border:1px solid #ddd;">Order #</th><th style="padding:8px;border:1px solid #ddd;">Date</th><th style="padding:8px;border:1px solid #ddd;">Status</th><th style="padding:8px;border:1px solid #ddd;">Total</th><th style="padding:8px;border:1px solid #ddd;">Actions</th></tr></thead><tbody>';
                foreach ($customer_orders as $order) {
                    echo '<tr>';
                    echo '<td style="padding:8px;border:1px solid #ddd;">' . esc_html($order->get_id()) . '</td>';
                    echo '<td style="padding:8px;border:1px solid #ddd;">' . esc_html($order->get_date_created()->date_i18n('M j, Y')) . '</td>';
                    echo '<td style="padding:8px;border:1px solid #ddd;">' . wc_get_order_status_name($order->get_status()) . '</td>';
                    echo '<td style="padding:8px;border:1px solid #ddd;">' . wp_kses_post($order->get_formatted_order_total()) . '</td>';
                    echo '<td style="padding:8px;border:1px solid #ddd;"><a href="' . esc_url($order->get_view_order_url()) . '" class="button" style="font-size:12px;">View</a></td>';
                    echo '</tr>';
                }
                echo '</tbody></table>';
            } else {
                echo '<p style="color:#777; text-align:center;">No orders found yet.</p>';
            }
            echo '</div>';
        }
        echo '</div>';




        echo '</div>';
        return ob_get_clean();
    }
}

Teesney_Ai_Dashboard::init();
