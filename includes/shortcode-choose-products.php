<?php
if (!defined('ABSPATH')) exit;

class Teesney_Shortcode_Choose_Products {

    public static function render($atts = []) {
        global $wpdb;
        ob_start();

        $selected_term = isset($_GET['teesney_category']) ? intval($_GET['teesney_category']) : 0;
        $selected_variant = isset($_GET['teesney_variant']) ? sanitize_text_field($_GET['teesney_variant']) : '';
        $tool = isset($_GET['teesney_tool']) ? sanitize_text_field($_GET['teesney_tool']) : '';

        echo '<div class="teesney-choose-products">';
        $gallery_page = get_page_by_title('Design Gallery');
        $gallery_url = $gallery_page ? get_permalink($gallery_page) : home_url('/');
        echo '<div style="margin-bottom:14px;"><a href="' . esc_url($gallery_url) . '">&larr; Back to designs</a>';
        if ($tool) echo ' &nbsp; | &nbsp; <strong>Tool: ' . esc_html(ucwords(str_replace('-', ' ', $tool))) . '</strong>';
        echo '</div>';

        if (empty($selected_variant)) {
            echo '<p>No variant selected. Please choose a design variant from the gallery first.</p>';
            echo '</div>';
            return ob_get_clean();
        }

        // Primary strict query: variant-only + must be marked customizable + exclude coin packages
        $meta_query = [
            'relation' => 'AND',
            [
                'key' => '_teesney_variant_id',
                'value' => $selected_variant,
                'compare' => '=',
            ],
            [
                'key' => '_teesney_custom_product',
                'value' => '1',
                'compare' => '=',
            ],
            [
                'key' => '_teesney_coin_package',
                'compare' => 'NOT EXISTS',
            ],
        ];

        $args = [
            'post_type' => 'product',
            'posts_per_page' => 24,
            'post_status' => 'publish',
            'meta_query' => $meta_query,
        ];

        $query = new WP_Query($args);

        // ✅ TOOL REDIRECT MAPPING — correct tool pages with exact WordPress page titles
        $tool_redirects = [
            'upload'    => 'Upload & Customize',
            'cartoon'   => 'Cartoon & Sketch',
            'sketch'    => 'Cartoon & Sketch',
            'txt2img'   => 'Text to Image',
            'printable' => 'Printable Business',
            'engrave'   => 'Product Engraving', // ✅ fixed correct page title
        ];

        $redirect_page_title = isset($tool_redirects[$tool]) ? $tool_redirects[$tool] : 'Upload & Customize';
        $redirect_page = get_page_by_title($redirect_page_title);
        $redirect_url = $redirect_page ? get_permalink($redirect_page) : home_url('/');

        // Render products if available
        if ($query->have_posts()) {
            echo '<div class="teesney-products-grid new-crad-setocns01" style="display:flex;flex-wrap:wrap;gap:18px;">';
            while ($query->have_posts()) {
                $query->the_post();
                $pid = get_the_ID();
                $title = get_the_title();
                $thumb = get_the_post_thumbnail($pid, 'medium') ?: wc_placeholder_img();

                // ✅ Build redirect including full tool context
                $customize_link = add_query_arg([
                    'teesney_product'  => $pid,
                    'teesney_variant'  => $selected_variant,
                    'teesney_category' => $selected_term,
                    'teesney_tool'     => $tool,
                ], $redirect_url);

                echo '<div class="teesney-product-card" style="width:220px;border:1px solid #eee;padding:10px;border-radius:6px;background:#fff;">';
                echo '<a href="' . esc_url($customize_link) . '">';
                echo '<div class="teesney-thumb" style="height:160px;text-align:center; overflow:hidden;">' . $thumb . '</div>';
                echo '<h3 style="display:inline-block; width:100%; font-weight:700; font-size:17px;margin:15px 0 6px 0;">' . esc_html($title) . '</h3>';
                echo '</a>';
                echo '<div style="display:inline-block; width:100%; weight:100%;  margin-top:20px;">';
                echo '<a class="button fll-width" style="margin-bottom:10px; text-align:center" href="' . esc_url($customize_link) . '">Customize</a>';
                echo '<a class="button fll-width" style="text-align:center" href="' . esc_url(get_permalink($pid)) . '" target="_blank">View</a>';
                echo '</div>';
                echo '</div>';
            }
            echo '</div>';
            wp_reset_postdata();
            echo '</div>';
            return ob_get_clean();
        }

        // --- No products matched ---
        echo '<p>No customizable products were found for the selected variant.</p>';
        echo '<p style="color:#666;font-size:13px;">If you are an admin: check diagnostics below for details.</p>';

        if (current_user_can('manage_options')) {
            echo '<hr/><h3>Admin diagnostics — variant lookup</h3>';

            $any_variant_args = [
                'post_type' => 'product',
                'posts_per_page' => -1,
                'post_status' => 'publish',
                'meta_query' => [
                    [
                        'key' => '_teesney_variant_id',
                        'value' => $selected_variant,
                        'compare' => '=',
                    ],
                ],
            ];
            $any_q = new WP_Query($any_variant_args);

            echo '<p><strong>Products with _teesney_variant_id="' . esc_html($selected_variant) . '"</strong>: ' . intval($any_q->found_posts) . '</p>';

            if ($any_q->have_posts()) {
                echo '<table class="widefat fixed striped"><thead><tr><th>ID</th><th>Title</th><th>Custom flag</th><th>Coin package?</th><th>Categories</th></tr></thead><tbody>';
                while ($any_q->have_posts()) {
                    $any_q->the_post();
                    $pid = get_the_ID();
                    $title = get_the_title($pid);
                    $is_custom = get_post_meta($pid, '_teesney_custom_product', true);
                    $is_coin = get_post_meta($pid, '_teesney_coin_package', true);
                    $terms = wp_get_post_terms($pid, 'product_cat');
                    $term_list = [];
                    foreach ($terms as $t) $term_list[] = intval($t->term_id) . '|' . esc_html($t->name);
                    echo '<tr><td>' . intval($pid) . '</td><td>' . esc_html($title) . '</td><td>' . esc_html(var_export($is_custom, true)) . '</td><td>' . esc_html(var_export($is_coin ? $is_coin : false, true)) . '</td><td>' . esc_html(implode(', ', $term_list)) . '</td></tr>';
                }
                echo '</tbody></table>';
            } else {
                echo '<p><em>No products have that variant saved in postmeta.</em></p>';
            }
            wp_reset_postdata();

            // Fallback SQL check
            $like = '%' . $wpdb->esc_like($selected_variant) . '%';
            $rows = $wpdb->get_results($wpdb->prepare("
                SELECT pm.post_id, pm.meta_value
                FROM {$wpdb->postmeta} pm
                WHERE pm.meta_key = '_teesney_variant_id'
                  AND pm.meta_value LIKE %s
                LIMIT 200
            ", $like), ARRAY_A);

            if (!empty($rows)) {
                echo '<h4>SQL fallback (postmeta)</h4>';
                echo '<table class="widefat fixed striped"><thead><tr><th>Post ID</th><th>meta_value snippet</th><th>Is product?</th></tr></thead><tbody>';
                foreach ($rows as $r) {
                    $is_post = get_post_type($r['post_id']) === 'product';
                    echo '<tr><td>' . intval($r['post_id']) . '</td><td>' . esc_html(mb_strimwidth($r['meta_value'], 0, 120, '...')) . '</td><td>' . ($is_post ? 'Yes' : 'No') . '</td></tr>';
                }
                echo '</tbody></table>';
            } else {
                echo '<p><em>SQL fallback found no matching postmeta rows for this variant.</em></p>';
            }
        }

        echo '</div>';
        return ob_get_clean();
    }
}
