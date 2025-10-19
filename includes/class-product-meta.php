<?php
if (!defined('ABSPATH')) exit;

class Teesney_Product_Meta {

    const META_CUSTOM_FLAG = '_teesney_custom_product';
    const META_VARIANT_ID  = '_teesney_variant_id';
    const META_COIN_KEY    = '_teesney_coin_package'; // coin packages use this meta

    public static function init() {
        add_action('add_meta_boxes', [__CLASS__, 'add_meta_box']);
        add_action('save_post_product', [__CLASS__, 'save_meta'], 10, 2);
        // optional: show column in product list (you can enable if desired)
        // add_filter('manage_edit-product_columns', [__CLASS__, 'add_products_column']);
        // add_action('manage_product_posts_custom_column', [__CLASS__, 'render_products_column'], 10, 2);
    }

    public static function add_meta_box() {
        add_meta_box(
            'teesney_custom_product_box',
            'Teesney — Custom Product',
            [__CLASS__, 'render_meta_box'],
            'product',
            'side',
            'high'
        );
    }

    public static function render_meta_box($post) {
        wp_nonce_field('teesney_product_meta', 'teesney_product_meta_nonce');

        $is_custom = get_post_meta($post->ID, self::META_CUSTOM_FLAG, true);
        $variant_id = get_post_meta($post->ID, self::META_VARIANT_ID, true);

        // Fetch configured variants to build dropdown (grouped by category)
        $variants_map = get_option('teesney_category_variants', []);
        if (!is_array($variants_map)) $variants_map = [];

        echo '<p><label><input type="checkbox" name="teesney_custom_product_flag" value="1" ' . checked($is_custom, '1', false) . ' /> Enable Custom Product</label></p>';

        echo '<p><label for="teesney_variant_id">Assign Variant (optional)</label><br/>';
        echo '<select name="teesney_variant_id" id="teesney_variant_id" style="width:100%;">';
        echo '<option value="">— none —</option>';

        // Show grouped options by category name
        foreach ($variants_map as $term_id => $variants) {
            $term = get_term($term_id, 'product_cat');
            $group_label = $term && !is_wp_error($term) ? $term->name : ('Category ' . intval($term_id));
            echo '<optgroup label="' . esc_attr($group_label) . '">';
            if (is_array($variants)) {
                foreach ($variants as $v) {
                    $vid = isset($v['id']) ? $v['id'] : '';
                    $vname = isset($v['name']) ? $v['name'] : '';
                    echo '<option value="' . esc_attr($vid) . '" ' . selected($variant_id, $vid, false) . '>' . esc_html($vname) . '</option>';
                }
            }
            echo '</optgroup>';
        }
        echo '</select></p>';

        // Provide small help text and show if product is a coin package
        $is_coin = get_post_meta($post->ID, self::META_COIN_KEY, true);
        if (!empty($is_coin)) {
            echo '<p style="color:#a00;font-size:12px;">Note: This product is a coin package (internal) and should not be used as a customizable product.</p>';
        } else {
            echo '<p style="font-size:12px;color:#666;">If enabled, the product will appear in Teesney → Customizable Products and users can add customizations of this product to cart.</p>';
        }
    }

    public static function save_meta($post_id, $post) {
        // nonce
        if (!isset($_POST['teesney_product_meta_nonce']) || !wp_verify_nonce($_POST['teesney_product_meta_nonce'], 'teesney_product_meta')) {
            return;
        }
        // autosave or revision check
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (wp_is_post_revision($post_id)) return;

        // Save custom flag
        $flag = isset($_POST['teesney_custom_product_flag']) && $_POST['teesney_custom_product_flag'] ? '1' : '0';
        update_post_meta($post_id, self::META_CUSTOM_FLAG, $flag);

        // Save variant id (validate against configured variants)
        $submitted_vid = isset($_POST['teesney_variant_id']) ? sanitize_text_field($_POST['teesney_variant_id']) : '';
        if ($submitted_vid !== '') {
            // ensure variant exists in configured map
            $variants_map = get_option('teesney_category_variants', []);
            $found = false;
            foreach ($variants_map as $term_id => $variants) {
                if (!is_array($variants)) continue;
                foreach ($variants as $v) {
                    if (isset($v['id']) && $v['id'] === $submitted_vid) {
                        $found = true;
                        break 2;
                    }
                }
            }
            if ($found) {
                update_post_meta($post_id, self::META_VARIANT_ID, $submitted_vid);
            } else {
                // unknown variant -> clear
                delete_post_meta($post_id, self::META_VARIANT_ID);
            }
        } else {
            // empty -> remove meta
            delete_post_meta($post_id, self::META_VARIANT_ID);
        }
    }

    // Optional: add column to products list (not necessary for page)
    /*
    public static function add_products_column($columns) {
        $columns['teesney_custom'] = 'Teesney';
        return $columns;
    }

    public static function render_products_column($column, $post_id) {
        if ($column === 'teesney_custom') {
            $flag = get_post_meta($post_id, self::META_CUSTOM_FLAG, true);
            if ($flag === '1') {
                $vid = get_post_meta($post_id, self::META_VARIANT_ID, true);
                echo '<strong>Custom</strong>';
                if ($vid) echo '<div style="font-size:11px;color:#666;">Variant: ' . esc_html($vid) . '</div>';
            } else {
                echo '-';
            }
        }
    }
    */
}

Teesney_Product_Meta::init();
