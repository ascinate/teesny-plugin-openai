<?php
if (!defined('ABSPATH')) exit;

class Teesney_Customization_Admin {

    public static function init() {
        add_filter('manage_edit-teesney_customization_columns', [__CLASS__, 'columns']);
        add_action('manage_teesney_customization_posts_custom_column', [__CLASS__, 'column_content'], 10, 2);
        add_filter('bulk_actions-edit-teesney_customization', '__return_empty_array');

        // Export action: add a simple export link to list table
        add_action('admin_notices', [__CLASS__, 'maybe_export']);
    }

    public static function columns($cols) {
        $new = [
            'cb' => $cols['cb'],
            'title' => 'Title',
            'author' => 'User',
            'custom_id' => 'Customization ID',
            'preview' => 'Preview',
            'date' => $cols['date']
        ];
        return $new;
    }

    public static function column_content($column, $post_id) {
        if ($column === 'custom_id') echo esc_html($post_id);
        if ($column === 'preview') {
            $meta = get_post_meta($post_id, 'teesney_payload', true);
            if ($meta) {
                // payload may be JSON; try to parse
                $d = json_decode(wp_unslash($meta), true);
                if ($d && !empty($d['image_url'])) echo '<img src="' . esc_url($d['image_url']) . '" style="max-width:100px;" />';
                else echo '<em>No preview</em>';
            } else echo '<em>No data</em>';
        }
    }

    public static function maybe_export() {
        if (!is_admin()) return;
        if (isset($_GET['teesney_export_customizations']) && current_user_can('manage_options')) {
            // produce CSV of customizations
            $args = ['post_type' => 'teesney_customization', 'posts_per_page' => -1];
            $q = new WP_Query($args);
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="teesney-customizations.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'title', 'author', 'meta']);
            while ($q->have_posts()) { $q->the_post(); fputcsv($out, [get_the_ID(), get_the_title(), get_the_author_meta('user_login', get_post_field('post_author', get_the_ID())), get_post_meta(get_the_ID(), 'teesney_payload', true)]); }
            wp_reset_postdata();
            exit;
        }
    }
}

Teesney_Customization_Admin::init();
