<?php
if (!defined('ABSPATH')) exit;

/**
 * AJAX upload handler for Teesney Upload Customizer
 * - action: wp_ajax_teesney_upload_image
 * Returns: JSON { success: true, data: { attachment_id, url } }
 */

class Teesney_AJAX_Upload_Customize {
    public static function init() {
        add_action('wp_ajax_teesney_upload_image', [__CLASS__, 'ajax_upload_image']);
    }

    public static function ajax_upload_image() {
        check_ajax_referer('teesney_ajax_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'You must be logged in to upload images.'], 401);
        }

        if (empty($_FILES) || ! isset($_FILES['file'])) {
            wp_send_json_error(['message' => 'No file uploaded.'], 400);
        }

        $file = $_FILES['file'];
        // Allow common image mime types
        $allowed = [
            'image/jpeg','image/jpg','image/png','image/gif','image/webp'
        ];
        if (!in_array($file['type'], $allowed, true)) {
            wp_send_json_error(['message' => 'Unsupported file type.'], 400);
        }

        // Required WP includes for media handling
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        // Use media_handle_upload to save file to the Media Library
        $attach_id = media_handle_upload('file', 0);
        if (is_wp_error($attach_id)) {
            wp_send_json_error(['message' => 'Upload failed: ' . $attach_id->get_error_message()], 500);
        }

        $url = wp_get_attachment_url($attach_id);
        wp_send_json_success(['attachment_id' => intval($attach_id), 'url' => esc_url_raw($url)]);
    }
}

Teesney_AJAX_Upload_Customize::init();
