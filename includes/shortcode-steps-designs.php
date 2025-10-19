<?php
if (!defined('ABSPATH')) exit;

class Teesney_Shortcode_Steps_Designs {
    public static function render($atts = []) {
        ob_start();

        $cat = intval($_GET['teesney_category'] ?? 0);
        if (!$cat) {
            echo '<p>Please select a category from the Design Gallery.</p>';
            return ob_get_clean();
        }

        $parent_term = get_term($cat, 'product_cat');
        if (!$parent_term || is_wp_error($parent_term)) {
            echo '<p>Invalid category selected.</p>';
            return ob_get_clean();
        }

        echo '<div class="teesney-steps-designs">';
        echo '<h2>' . esc_html($parent_term->name) . '</h2>';
        if (!empty($parent_term->description)) {
            echo '<p>' . esc_html($parent_term->description) . '</p>';
        }

        // Check plugin variants for this category
        $all_variants = get_option('teesney_category_variants', []);
        $term_variants = isset($all_variants[$cat]) ? $all_variants[$cat] : [];

        if (!empty($term_variants)) {
            echo '<div class="teesney-variants-grid" style="display:flex;flex-wrap:wrap;gap:12px;">';
            foreach ($term_variants as $v) {
                $label = esc_html($v['name']);
                $img = !empty($v['image_id']) ? wp_get_attachment_image_url(intval($v['image_id']), 'medium') : '';
                echo '<div class="teesney-variant-item" style="border:1px solid #ddd;padding:8px;width:220px;">';
                if ($img) {
                    echo '<div class="teesney-variant-thumb"><img src="' . esc_url($img) . '" style="max-width:100%;height:auto;" alt="' . $label . '"/></div>';
                }
                echo '<h4>' . $label . '</h4>';

                $link = add_query_arg(['teesney_category' => $cat, 'teesney_variant' => esc_attr($v['id'])]);
                echo '<p><a class="teesney-btn" href="' . esc_url($link) . '">Choose products</a></p>';

                echo '</div>';
            }
            echo '</div>';
        } else {
            // No plugin variants — show child product categories (types) as fallback
            $child_terms = get_terms([
                'taxonomy' => 'product_cat',
                'hide_empty' => false,
                'parent' => $cat,
            ]);

            if (!empty($child_terms) && !is_wp_error($child_terms)) {
                echo '<div class="teesney-types-grid" style="display:flex;flex-wrap:wrap;gap:12px;">';
                foreach ($child_terms as $type) {
                    $thumb_id = get_term_meta($type->term_id, 'thumbnail_id', true);
                    $img = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'medium') : '';
                    echo '<div class="teesney-type-item" style="border:1px solid #ddd;padding:8px;width:220px;">';
                    if ($img) echo '<div class="teesney-type-thumb"><img src="' . esc_url($img) . '" style="max-width:100%;height:auto;" alt="' . esc_attr($type->name) . '"/></div>';
                    echo '<h4>' . esc_html($type->name) . '</h4>';
                    $link = add_query_arg(['teesney_category' => $cat, 'teesney_type' => $type->term_id]);
                    echo '<p><a class="teesney-btn" href="' . esc_url($link) . '">View products</a></p>';
                    echo '</div>';
                }
                echo '</div>';
            } else {
                // No types and no variants => direct link to choose products for the category
                $link = add_query_arg(['teesney_category' => $cat]);
                echo '<p>No types or variants defined for this category. <a class="teesney-btn" href="' . esc_url($link) . '">View customizable products in this category</a></p>';
            }
        }

        echo '</div>';
        return ob_get_clean();
    }
}
