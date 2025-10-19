<?php
if (!defined('ABSPATH')) exit;

class Teesney_Admin {

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'add_admin_menu']);
        add_action('admin_init', [__CLASS__, 'maybe_redirect_old_menu']);
    }

    public static function add_admin_menu() {
        // Top-level menu
        add_menu_page(
            'Teesney AI',                 // page title
            'Teesney AI',                 // menu title
            'manage_options',             // capability
            'teesney-ai',                 // menu slug
            [__CLASS__, 'render_dashboard'], // callback
            'dashicons-art',              // icon
            56                            // position
        );

        // Submenus
        add_submenu_page('teesney-ai', 'Dashboard', 'Dashboard', 'manage_options', 'teesney-ai', [__CLASS__, 'render_dashboard']);
        add_submenu_page('teesney-ai', 'Wallet / Coins', 'Wallet / Coins', 'manage_options', 'teesney-wallet', [__CLASS__, 'render_wallet']);
        add_submenu_page('teesney-ai', 'Design Categories', 'Design Categories', 'manage_options', 'teesney-design-categories', [__CLASS__, 'render_design_categories']);
        // Customizable products now has its own Teesney page (not the generic products list)
        add_submenu_page('teesney-ai', 'Custom Products', 'Customizable Products', 'manage_options', 'teesney-custom-products', [__CLASS__, 'render_custom_products']);
        add_submenu_page('teesney-ai', 'Saved Customizations', 'Saved Customizations', 'manage_options', 'edit.php?post_type=teesney_customization');
        // Settings is added by Teesney_Settings class itself (do not duplicate)
    }

    public static function maybe_redirect_old_menu() {
        if (!is_admin()) return;
        $p = isset($_GET['page']) ? sanitize_text_field($_GET['page']) : '';
        $map = [
            'teesney_design_category' => admin_url('edit-tags.php?taxonomy=product_cat&post_type=product'),
            'teesney_custom_product'  => admin_url('edit.php?post_type=product'),
        ];
        if ($p && isset($map[$p])) {
            wp_safe_redirect($map[$p]);
            exit;
        }
    }

    public static function render_dashboard() {
        if (!current_user_can('manage_options')) wp_die('Access denied');
        echo '<div class="wrap"><h1>Teesney AI — Dashboard</h1>';
        echo '<p>Welcome to Teesney admin. Use the Design Categories page to manage which WooCommerce categories are available in the Design Gallery.</p>';
        echo '<p><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=teesney-design-categories')) . '">View Design Categories</a> ';
        echo '<a class="button" href="' . esc_url(admin_url('admin.php?page=teesney-settings')) . '">Open Settings</a></p>';
        echo '</div>';
    }

    public static function render_wallet() {
        if (!current_user_can('manage_options')) wp_die('Access denied');
        echo '<div class="wrap"><h1>Wallet / Coins</h1><p>Manage coin packages (WooCommerce products with <code>_teesney_coin_package</code> meta) and view transactions in the Wallet/Transactions pages.</p></div>';
    }

    public static function render_design_categories() {
        if (!current_user_can('manage_options')) wp_die('Access denied');

        $enabled = get_option('teesney_enabled_categories', []);
        if (!is_array($enabled)) $enabled = [];
        $all_variants = get_option('teesney_category_variants', []);
        if (!is_array($all_variants)) $all_variants = [];

        echo '<div class="wrap">';
        echo '<h1>Design Categories</h1>';
        echo '<p>These are the WooCommerce product categories you have enabled for the Teesney Design Gallery.</p>';
        echo '<p><a class="button" href="' . esc_url(admin_url('admin.php?page=teesney-settings')) . '">Open Teesney Settings</a></p>';

        if (empty($enabled)) {
            echo '<div class="notice notice-info"><p>No categories have been enabled yet.</p></div>';
            echo '</div>';
            return;
        }

        $terms = get_terms(['taxonomy' => 'product_cat','hide_empty' => false,'include' => $enabled]);
        $enabled_lookup = array_flip($enabled);
        usort($terms, function($a,$b) use ($enabled_lookup){ $pa = $enabled_lookup[$a->term_id] ?? 9999; $pb = $enabled_lookup[$b->term_id] ?? 9999; return $pa - $pb; });

        echo '<table class="widefat fixed striped">';
        echo '<thead><tr><th>Thumbnail</th><th>Category</th><th>ID</th><th>Variants</th><th>Actions</th></tr></thead><tbody>';
        foreach ($terms as $t) {
            $thumb_id = get_term_meta($t->term_id, 'thumbnail_id', true);
            $thumb = $thumb_id ? wp_get_attachment_image($thumb_id, [80,80]) : '<div style="width:80px;height:80px;background:#f7f7f7;border:1px solid #eee;display:inline-block;"></div>';
            $variants = $all_variants[$t->term_id] ?? [];
            echo '<tr>';
            echo '<td>' . $thumb . '</td>';
            echo '<td><strong>' . esc_html($t->name) . '</strong><div style="color:#666;margin-top:6px;">' . esc_html(wp_trim_words($t->description,20)) . '</div></td>';
            echo '<td>' . intval($t->term_id) . '</td>';
            echo '<td>';
            if (!empty($variants)) {
                echo '<div style="display:flex;gap:8px;flex-wrap:wrap;">';
                foreach ($variants as $v) {
                    $vimg = !empty($v['image_id']) ? wp_get_attachment_image(intval($v['image_id']), [48,48]) : '<div style="width:48px;height:48px;background:#fafafa;border:1px solid #eee;"></div>';
                    echo '<div style="text-align:center;">' . $vimg . '<div style="font-size:12px;">' . esc_html($v['name']) . '</div></div>';
                }
                echo '</div>';
            } else {
                echo '<em style="color:#777;">No variants</em>';
            }
            echo '</td>';
            echo '<td><a class="button" href="' . esc_url(add_query_arg(['taxonomy'=>'product_cat','tag_ID'=>$t->term_id,'post_type'=>'product'], admin_url('term.php'))) . '">Edit Category</a> ';
            echo '<a class="button" href="' . esc_url(admin_url('admin.php?page=teesney-settings')) . '">Edit Variants</a></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
        echo '</div>';
    }

    /**
     * Custom page: list only customizable products and exclude coin packages.
     */
    public static function render_custom_products() {
        if (!current_user_can('manage_options')) wp_die('Access denied');

        echo '<div class="wrap"><h1>Customizable Products</h1>';
        echo '<p>These are products marked as customizable for Teesney. Coin packages and other internal products are excluded.</p>';
        echo '<p><a class="button" href="' . esc_url(admin_url('edit.php?post_type=product&post_status=publish')) . '">All Products</a> ';
        echo '<a class="button" href="' . esc_url(admin_url('admin.php?page=teesney-settings')) . '">Teesney Settings</a></p>';

        // Pagination
        $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 20;

        // Query products where _teesney_custom_product = '1' and exclude products that have _teesney_coin_package meta
        $args = [
            'post_type' => 'product',
            'posts_per_page' => $per_page,
            'paged' => $paged,
            'meta_query' => [
                'relation' => 'AND',
                // must be customizable
                [
                    'key' => '_teesney_custom_product',
                    'value' => '1',
                    'compare' => '=',
                ],
                // exclude coin packages (meta not exists)
                [
                    'key' => '_teesney_coin_package',
                    'compare' => 'NOT EXISTS',
                ],
            ],
        ];

        $q = new WP_Query($args);

        if (!$q->have_posts()) {
            echo '<div class="notice notice-info"><p>No customizable products found. Mark products as customizable on the product edit screen.</p></div>';
            echo '</div>';
            return;
        }

        echo '<table class="widefat fixed striped">';
        echo '<thead><tr><th width="80">Thumb</th><th>Product</th><th>Product ID</th><th>Categories</th><th>Variant</th><th>Actions</th></tr></thead><tbody>';

        while ($q->have_posts()) {
            $q->the_post();
            $pid = get_the_ID();
            $title = get_the_title();
            $edit_link = get_edit_post_link($pid);
            $thumb = get_the_post_thumbnail($pid, [80,80]) ?: '<div style="width:80px;height:80px;background:#f7f7f7;border:1px solid #eee;"></div>';
            $cats = wc_get_product_category_list($pid, ', ');
            $variant = get_post_meta($pid, '_teesney_variant_id', true);

            // Try to turn variant ID into variant name by looking in option map
            $variants_map = get_option('teesney_category_variants', []);
            $variant_name = '';
            if (!empty($variant) && is_array($variants_map)) {
                foreach ($variants_map as $term_id => $variants) {
                    foreach ($variants as $v) {
                        if (isset($v['id']) && $v['id'] === $variant) {
                            $variant_name = $v['name'];
                            break 2;
                        }
                    }
                }
            }

            echo '<tr>';
            echo '<td style="vertical-align:middle;">' . $thumb . '</td>';
            echo '<td style="vertical-align:middle;"><strong>' . esc_html($title) . '</strong></td>';
            echo '<td style="vertical-align:middle;">' . intval($pid) . '</td>';
            echo '<td style="vertical-align:middle;">' . wp_kses_post($cats) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html($variant_name ?: $variant) . '</td>';
            echo '<td style="vertical-align:middle;"><a class="button" href="' . esc_url($edit_link) . '">Edit</a> ';
            echo '<a class="button" href="' . esc_url(get_permalink($pid)) . '" target="_blank">View</a></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';

        // pagination
        $big = 999999999;
        $pages = paginate_links([
            'base' => add_query_arg('paged','%#%'),
            'format' => '?paged=%#%',
            'current' => $paged,
            'total' => $q->max_num_pages,
            'type' => 'array',
        ]);
        if (is_array($pages)) {
            echo '<div class="tablenav"><div class="tablenav-pages">';
            foreach ($pages as $p) echo $p;
            echo '</div></div>';
        }

        wp_reset_postdata();
        echo '</div>';
    }
}

Teesney_Admin::init();
