<?php
if (!defined('ABSPATH')) exit;

class Teesney_Shortcode_Design_Gallery {
    public static function render($atts = []) {
        ob_start();

        // Get enabled category IDs (set in Teesney Settings)
        $enabled = get_option('teesney_enabled_categories', []);
        if (!is_array($enabled)) $enabled = [];

        if (empty($enabled)) {
            echo '<p>No categories have been enabled for the Design Gallery. Go to Teesney Settings to configure.</p>';
            return ob_get_clean();
        }

        // Get variants map (term_id => array of variants)
        $all_variants = get_option('teesney_category_variants', []);
        if (!is_array($all_variants)) $all_variants = [];

        // Get permalinks for choose products page (fallback)
        $choose_page = get_page_by_title('Choose Products');
        $choose_url = $choose_page ? get_permalink($choose_page) : home_url('/');

        // Fetch terms by include
        $terms = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
            'include' => $enabled,
        ]);

        echo '<div class="teesney-design-gallery">';

        if (!empty($terms) && !is_wp_error($terms)) {
            echo '<div class="teesney-cats-grid" style="display:flex;flex-direction:column;gap:36px;">';

            foreach ($terms as $t) {
                $thumb_id = get_term_meta($t->term_id, 'thumbnail_id', true);
                $cat_img = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'medium') : '';
                $variants = isset($all_variants[$t->term_id]) ? $all_variants[$t->term_id] : [];

                echo '<div class="teesney-design-category" style="padding:0;margin-bottom:6px;">';

                // Category heading row
                echo '<div style="display:flex;align-items:center;gap:16px;margin-bottom:12px;">';
                if ($cat_img) echo '<div style="flex:0 0 90px;"><img src="' . esc_url($cat_img) . '" alt="' . esc_attr($t->name) . '" style="width:90px;height:auto;object-fit:cover;border:1px solid #eee;padding:6px;background:#fff;"/></div>';
                echo '<div style="flex:1;"><h2 style="margin:0 0 6px 0;">' . esc_html($t->name) . '</h2>';
                if (!empty($t->description)) echo '<div style="color:#666;">' . esc_html($t->description) . '</div>';
                echo '</div>';
                echo '</div>';

                // Variants row
                if (!empty($variants)) {
                    echo '<div class="teesney-variants-row" style="display:flex;gap:14px;flex-wrap:wrap;margin-top:12px;">';
                    foreach ($variants as $v) {
                        $vname = isset($v['name']) ? $v['name'] : '';
                        $vimg = !empty($v['image_id']) ? wp_get_attachment_image_url(intval($v['image_id']), 'medium') : '';
                        $link = add_query_arg(['teesney_category' => $t->term_id, 'teesney_variant' => esc_attr($v['id'])], $choose_url);
                        echo '<div class="teesney-variant" style="width:180px;border:1px solid #e7e7e7;padding:10px;background:#fff;text-align:center;border-radius:6px;">';
                        if ($vimg) echo '<a href="' . esc_url($link) . '"><img src="' . esc_url($vimg) . '" alt="' . esc_attr($vname) . '" style="max-width:100%;height:120px;object-fit:cover;border-radius:4px;margin-bottom:8px;"/></a>';
                        else echo '<a href="' . esc_url($link) . '" style="display:inline-block;width:100%;height:120px;background:#f7f7f7;line-height:120px;border-radius:4px;color:#999;text-decoration:none;margin-bottom:8px;">No image</a>';
                        echo '<div style="font-size:14px;margin-top:4px;"><a href="' . esc_url($link) . '" style="color:inherit;text-decoration:none;">' . esc_html($vname) . '</a></div>';
                        echo '</div>';
                    }
                    echo '</div>';
                } else {
                    echo '<div style="margin-top:12px;color:#777;font-size:13px;">No variants configured for this category. Click "View types & products" to browse products.</div>';
                }

                echo '</div>';
            }

            echo '</div>';
        } else {
            echo '<p>No categories found (check Teesney Settings or ensure the categories exist).</p>';
        }

        echo '</div>';

        return ob_get_clean();
    }
}
