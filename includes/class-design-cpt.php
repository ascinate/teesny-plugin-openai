<?php
if (!defined('ABSPATH')) exit;

class Teesney_Design_CPT {

    public static function register() {
        // Register taxonomy (design categories)
        $labels = [
            'name' => 'Design Categories',
            'singular_name' => 'Design Category',
            'menu_name' => 'Design Categories',
        ];
        register_taxonomy('teesney_design_category', ['product', 'teesney_custom_product'], [
            'hierarchical' => true,
            'labels' => $labels,
            'show_ui' => true,
            'show_in_rest' => true,
            'rewrite' => ['slug' => 'teesney-design-category'],
        ]);

        // Register custom product CPT (lightweight mapping to Woo products)
        $labels = [
            'name' => 'Teesney Custom Products',
            'singular_name' => 'Teesney Custom Product',
        ];
        register_post_type('teesney_custom_product', [
            'labels' => $labels,
            'public' => false,
            'show_ui' => true,
            'supports' => ['title', 'editor', 'thumbnail', 'custom-fields'],
            'show_in_rest' => true,
        ]);
    }
}
