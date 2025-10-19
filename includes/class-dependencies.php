<?php
if (!defined('ABSPATH')) exit;

class Teesney_Dependencies {

    public static function init() {
        add_action('admin_notices', [__CLASS__, 'admin_notices']);
    }

    public static function admin_notices() {
        if (!current_user_can('activate_plugins')) return;

        // Check WooCommerce
        if (!class_exists('WooCommerce')) {
            echo '<div class="notice notice-error"><p><strong>Teesney AI Tools:</strong> WooCommerce is not active. This plugin requires WooCommerce to manage products and categories. Please install & activate WooCommerce.</p></div>';
        }

        // Check WCDP (WC Designer Pro) -> try common plugin slugs
        $wcdp_found = false;
        // common class names to check (best-effort)
        $maybe_classes = ['WC_Designer', 'WC_Designer_Pro', 'WCDP', 'Wc_Designer'];
        foreach ($maybe_classes as $c) {
            if (class_exists($c)) { $wcdp_found = true; break; }
        }

        // Also try plugin active check (if available)
        if (function_exists('is_plugin_active')) {
            $try_paths = ['wc-designer-pro/wc-designer-pro.php', 'woo-designer/woo-designer.php', 'wcdp/wcdp.php'];
            foreach ($try_paths as $p) {
                if (is_plugin_active($p)) { $wcdp_found = true; break; }
            }
        } else {
            // include plugin.php and re-check
            if (file_exists(ABSPATH . 'wp-admin/includes/plugin.php')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
                $try_paths = ['wc-designer-pro/wc-designer-pro.php', 'woo-designer/woo-designer.php', 'wcdp/wcdp.php'];
                foreach ($try_paths as $p) {
                    if (is_plugin_active($p)) { $wcdp_found = true; break; }
                }
            }
        }

        if (!$wcdp_found) {
            echo '<div class="notice notice-warning"><p><strong>Teesney AI Tools:</strong> WCDP (WC Designer / Designer Pro) was not detected. For certain product design features, WCDP is recommended. The plugin will still work for category/variant/product flows but some designer integrations may not be available.</p></div>';
        }
    }
}

Teesney_Dependencies::init();
