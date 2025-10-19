<?php
if (!defined('ABSPATH')) exit;

class Teesney_Settings {

    const OPTION_ENABLED_CATS = 'teesney_enabled_categories';
    const OPTION_CATEGORY_VARIANTS = 'teesney_category_variants';
    const OPTION_OPENAI_KEY = 'teesney_openai_api_key';
    const OPTION_TOOL_COSTS = 'teesney_tool_costs';

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'add_settings_page']);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'admin_assets']);
        add_action('wp_ajax_teesney_save_variants', [__CLASS__, 'ajax_save_variants']); // AJAX endpoint
    }

    public static function add_settings_page() {
        add_submenu_page(
            'teesney-ai',
            'Teesney Settings',
            'Settings',
            'manage_options',
            'teesney-settings',
            [__CLASS__, 'render_settings_page']
        );
    }

    public static function register_settings() {
        register_setting('teesney_settings_group', self::OPTION_OPENAI_KEY, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting('teesney_settings_group', self::OPTION_TOOL_COSTS, ['sanitize_callback' => [__CLASS__, 'sanitize_tool_costs']]);

        register_setting('teesney_settings_group', self::OPTION_ENABLED_CATS, [
            'sanitize_callback' => function ($val) {
                if (!is_array($val)) return [];
                return array_map('intval', $val);
            }
        ]);

        // Single JSON option for category variants (we also accept AJAX saves)
        register_setting('teesney_settings_group', self::OPTION_CATEGORY_VARIANTS, [
            'sanitize_callback' => [__CLASS__, 'sanitize_category_variants']
        ]);

        add_settings_section('teesney_api_section', 'API & Tool Settings', function () {
            echo '<p>Set API key and tool costs (optional).</p>';
        }, 'teesney-settings');

        add_settings_field('teesney_openai_api_key', 'OpenAI API Key', function () {
            $v = esc_attr(get_option(self::OPTION_OPENAI_KEY, ''));
            echo "<input type='text' name='" . esc_attr(self::OPTION_OPENAI_KEY) . "' value='{$v}' class='regular-text' />";
        }, 'teesney-settings', 'teesney_api_section');

        add_settings_field('teesney_tool_costs', 'Tool Costs (JSON)', function () {
            $default = json_encode(['cartoon'=>1,'txt2img'=>1,'printable'=>1,'engrave'=>1]);
            $v = esc_textarea( get_option(self::OPTION_TOOL_COSTS, $default) );
            echo "<textarea name='" . esc_attr(self::OPTION_TOOL_COSTS) . "' rows='6' cols='60'>{$v}</textarea>";
            echo '<p class="description">JSON mapping (tool_key => coin cost). Example: {"cartoon":1}</p>';
        }, 'teesney-settings', 'teesney_api_section');

        add_settings_section('teesney_cat_section', 'Design Gallery Categories & Variants', function () {
            echo '<p>Select which WooCommerce categories should appear in the Design Gallery, and create plugin variants (name + image) per category.</p>';
        }, 'teesney-settings');

        add_settings_field('teesney_enabled_categories', 'Enabled Categories', [__CLASS__, 'render_enabled_categories_field'], 'teesney-settings', 'teesney_cat_section');
        add_settings_field('teesney_category_variants', 'Category Variants', [__CLASS__, 'render_category_variants_field'], 'teesney-settings', 'teesney_cat_section');
    }

    public static function sanitize_tool_costs($val) {
        if (is_string($val)) {
            $decoded = json_decode($val, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $mapped = array_map('intval', $decoded);
                return wp_json_encode($mapped);
            }
        }
        return wp_json_encode(['cartoon'=>1,'txt2img'=>1,'printable'=>1,'engrave'=>1]);
    }

    /**
     * Accepts either:
     * - top-level JSON string (we now submit like this), or
     * - array structure (legacy)
     * Returns normalized array mapping term_id => [variants...]
     */
    public static function sanitize_category_variants($val) {
        // If top-level string, decode into array
        if (is_string($val)) {
            $decoded = json_decode($val, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $val = $decoded;
            } else {
                // invalid JSON => save empty
                return [];
            }
        }

        if (!is_array($val)) return [];

        $out = [];
        foreach ($val as $term_key => $variants_raw) {
            $term_id = intval($term_key);
            if ($term_id <= 0) continue;

            if (is_string($variants_raw)) {
                $variants_arr = json_decode($variants_raw, true);
                if (json_last_error() !== JSON_ERROR_NONE) $variants_arr = [];
            } elseif (is_array($variants_raw)) {
                $variants_arr = $variants_raw;
            } else {
                $variants_arr = [];
            }

            $cleaned = [];
            foreach ($variants_arr as $v) {
                if (!is_array($v)) continue;
                $name = isset($v['name']) ? sanitize_text_field($v['name']) : '';
                if (empty($name)) continue;
                $img = isset($v['image_id']) ? intval($v['image_id']) : 0;
                $vid = isset($v['id']) && !empty($v['id']) ? sanitize_text_field($v['id']) : uniqid('var_');
                $cleaned[] = ['id' => $vid, 'name' => $name, 'image_id' => $img];
            }

            if (!empty($cleaned)) $out[$term_id] = $cleaned;
        }

        return $out;
    }

    public static function render_enabled_categories_field() {
        $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
        $enabled = get_option(self::OPTION_ENABLED_CATS, []);
        if (!is_array($enabled)) $enabled = [];

        echo '<div id="teesney-enabled-cats">';
        if (!empty($terms) && !is_wp_error($terms)) {
            foreach ($terms as $t) {
                $checked = in_array(intval($t->term_id), $enabled) ? 'checked' : '';
                echo '<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="' . esc_attr(self::OPTION_ENABLED_CATS) . '[]" value="' . esc_attr($t->term_id) . '" ' . $checked . ' /> ' . esc_html($t->name) . ' (ID: ' . intval($t->term_id) . ')</label>';
            }
        } else {
            echo '<p>No product categories found.</p>';
        }
        echo '</div>';
    }

    /**
     * Render the variant manager.
     * IMPORTANT: We write the entire map to a single hidden field named 'teesney_category_variants'
     * so the server receives one JSON string that is easy to sanitize. We also provide an AJAX
     * fallback that saves variants immediately before the form submission.
     */
    public static function render_category_variants_field() {
        $variants_option = get_option(self::OPTION_CATEGORY_VARIANTS, []);
        if (!is_array($variants_option)) $variants_option = [];
        $enabled = get_option(self::OPTION_ENABLED_CATS, []);
        if (!is_array($enabled)) $enabled = [];

        if (empty($enabled)) {
            echo '<p><em>No categories enabled yet. Select categories above and save settings to add variants for them.</em></p>';
            return;
        }

        // We'll keep this map for initial JSON
        $initial_map = [];

        echo '<div id="teesney-variants-manager">';

        foreach ($enabled as $term_id) {
            $term = get_term($term_id, 'product_cat');
            if (!$term || is_wp_error($term)) continue;

            $term_variants = isset($variants_option[$term_id]) ? $variants_option[$term_id] : [];
            $initial_map[$term_id] = $term_variants;

            echo '<div class="teesney-variant-block" data-term-id="' . intval($term_id) . '" style="border:1px solid #ddd;padding:12px;margin-bottom:12px;border-radius:4px;background:#fff">';
            echo '<h4 style="margin-top:0;">' . esc_html($term->name) . ' (ID: ' . intval($term_id) . ')</h4>';

            echo '<div class="teesney-variants-list">';
            if (!empty($term_variants) && is_array($term_variants)) {
                foreach ($term_variants as $v) {
                    $vid = esc_attr($v['id'] ?? uniqid('var_'));
                    $vname = esc_attr($v['name'] ?? '');
                    $imgid = intval($v['image_id'] ?? 0);
                    $imgurl = $imgid ? wp_get_attachment_image_url($imgid, 'thumbnail') : '';
                    echo '<div class="teesney-variant-row" data-variant-id="' . $vid . '" style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">';
                    echo '<input type="text" class="teesney-variant-name" value="' . $vname . '" placeholder="Variant name" style="flex:1;padding:6px;border:1px solid #ddd;border-radius:3px;" />';
                    echo '<button class="button teesney-choose-image" type="button">Choose Image</button>';
                    echo '<img class="teesney-variant-thumb" src="' . esc_url($imgurl) . '" alt="" style="width:60px;height:60px;object-fit:cover;border-radius:4px;display:' . ($imgurl ? 'inline-block' : 'none') . ';" />';
                    echo '<button class="button-link teesney-remove-variant" type="button" style="color:#a00;margin-left:6px;">Remove</button>';
                    echo '<input type="hidden" class="teesney-variant-image-id" value="' . esc_attr($imgid) . '" />';
                    echo '<input type="hidden" class="teesney-variant-id" value="' . $vid . '" />';
                    echo '</div>';
                }
            } else {
                echo '<div class="teesney-no-variants" style="color:#777;margin-bottom:8px;">No variants yet.</div>';
            }
            echo '</div>'; // list

            echo '<p><button class="button teesney-add-variant" type="button">Add Variant</button></p>';

            echo '</div>'; // block
        }

        echo '</div>'; // manager

        // Single global hidden input (the only one with the option name)
        $initial_json = wp_json_encode($initial_map);
        echo '<input type="hidden" id="teesney_category_variants_hidden" name="' . esc_attr(self::OPTION_CATEGORY_VARIANTS) . '" value=\'' . esc_attr($initial_json) . '\' />';

        // Provide nonce for AJAX
        $ajax_nonce = wp_create_nonce('teesney_settings_nonce');
        $ajax_url   = admin_url('admin-ajax.php');

        // Inline JS to manage the UI and write the full map to the single hidden input before submit.
        // It will POST variants via AJAX to ensure they are saved, then allow the form to submit so other options
        // are saved by options.php as usual.
        ?>
        <script>
        (function($){
            var ajaxUrl = '<?php echo esc_js($ajax_url); ?>';
            var ajaxNonce = '<?php echo esc_js($ajax_nonce); ?>';

            // Always create a fresh media frame for each Choose Image click so the select handler is bound to the correct row.
            function openMediaOnce(callback) {
                var frame = wp.media({
                    title  : 'Choose Image',
                    button : { text: 'Use this image' },
                    multiple: false
                });
                frame.on('select', function() {
                    var attachment = frame.state().get('selection').first().toJSON();
                    callback(attachment);
                });
                frame.open();
            }

            // Build the full map from the DOM and set the single hidden input value
            function buildMap() {
                var map = {};
                $('#teesney-variants-manager .teesney-variant-block').each(function() {
                    var termId = $(this).data('term-id');
                    var arr = [];
                    $(this).find('.teesney-variant-row').each(function() {
                        var $r = $(this);
                        var id = $r.find('.teesney-variant-id').val() || ('var_' + Date.now() + Math.floor(Math.random()*1000));
                        var name = ($r.find('.teesney-variant-name').val() || '').trim();
                        var image_id = parseInt($r.find('.teesney-variant-image-id').val() || 0, 10);
                        if (!name) return; // skip empty
                        arr.push({ id: id, name: name, image_id: image_id });
                    });
                    // even if empty array we skip to avoid clutter; sanitizer expects missing term => no variants
                    if (arr.length) map[termId] = arr;
                });
                return map;
            }

            function setHidden(map) {
                $('#teesney_category_variants_hidden').val(JSON.stringify(map));
            }

            // Add variant
            $(document).on('click', '.teesney-add-variant', function(e) {
                e.preventDefault();
                var $block = $(this).closest('.teesney-variant-block');
                var uniq = 'var_' + Date.now() + Math.floor(Math.random()*1000);
                var row = '<div class="teesney-variant-row" data-variant-id="' + uniq + '" style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">'
                        + '<input type="text" class="teesney-variant-name" value="" placeholder="Variant name" style="flex:1;padding:6px;border:1px solid #ddd;border-radius:3px;" />'
                        + '<button class="button teesney-choose-image" type="button">Choose Image</button>'
                        + '<img class="teesney-variant-thumb" src="" alt="" style="width:60px;height:60px;object-fit:cover;border-radius:4px;display:none;" />'
                        + '<button class="button-link teesney-remove-variant" type="button" style="color:#a00;margin-left:6px;">Remove</button>'
                        + '<input type="hidden" class="teesney-variant-image-id" value="" />'
                        + '<input type="hidden" class="teesney-variant-id" value="' + uniq + '" />'
                        + '</div>';
                $block.find('.teesney-variants-list').append(row);
                var m = buildMap();
                setHidden(m);
            });

            // Remove variant
            $(document).on('click', '.teesney-remove-variant', function(e) {
                e.preventDefault();
                var $block = $(this).closest('.teesney-variant-block');
                $(this).closest('.teesney-variant-row').remove();
                var m = buildMap();
                setHidden(m);
            });

            // Choose image - create fresh frame per click
            $(document).on('click', '.teesney-choose-image', function(e) {
                e.preventDefault();
                var $btn = $(this);
                var $row = $btn.closest('.teesney-variant-row');
                openMediaOnce(function(attachment) {
                    var thumb = (attachment.sizes && attachment.sizes.thumbnail && attachment.sizes.thumbnail.url) ? attachment.sizes.thumbnail.url : attachment.url;
                    $row.find('.teesney-variant-image-id').val(attachment.id);
                    $row.find('.teesney-variant-thumb').attr('src', thumb).show();
                    var m = buildMap();
                    setHidden(m);
                });
            });

            // Name change
            $(document).on('input', '.teesney-variant-name', function() {
                var m = buildMap();
                setHidden(m);
            });

            // On submit: send variants via AJAX first, then submit form to save other options.
            var submitting = false;
            $(document).on('submit', 'form#teesney-settings-form', function(e) {
                if (submitting) return true; // allow normal submit when we've already done AJAX
                e.preventDefault();
                var $form = $(this);
                var map = buildMap();
                setHidden(map);

                // show a small saving indicator (non-blocking)
                var $btn = $form.find('input[type="submit"], button[type="submit"]').first();
                var oldText = $btn.prop('disabled', false) && $btn.text ? $btn.text() : '';
                $btn.prop('disabled', true).text('Saving variants…');

                $.ajax({
                    url: ajaxUrl,
                    method: 'POST',
                    data: {
                        action: 'teesney_save_variants',
                        nonce: ajaxNonce,
                        data: JSON.stringify(map)
                    },
                    dataType: 'json'
                }).done(function(resp) {
                    if (resp && resp.success) {
                        // proceed to submit form normally so WP saves other options (enabled categories etc.)
                        submitting = true;
                        // restore button text briefly
                        $btn.prop('disabled', false).text(oldText || 'Save Changes');
                        $form.submit();
                    } else {
                        alert('Could not save variants: ' + (resp && resp.data && resp.data.message ? resp.data.message : 'Unknown error'));
                        $btn.prop('disabled', false).text(oldText || 'Save Changes');
                    }
                }).fail(function(jqXHR, textStatus, err) {
                    alert('AJAX error saving variants: ' + textStatus + ' ' + err);
                    $btn.prop('disabled', false).text(oldText || 'Save Changes');
                });

                return false;
            });

            // Init at ready to ensure hidden reflects current DOM state
            $(document).ready(function() {
                var m = buildMap();
                setHidden(m);
            });
        })(jQuery);
        </script>
        <?php
    }

    public static function admin_assets($hook) {
        if (isset($_GET['page']) && $_GET['page'] === 'teesney-settings') {
            wp_enqueue_media();
            // enqueue optional admin css if available
            $maybe = plugin_dir_url(__FILE__) . '../assets/css/teesney-admin.css';
            wp_enqueue_style('teesney-admin-css', $maybe, [], defined('TEESNEY_VERSION') ? TEESNEY_VERSION : '1.0.0');
        }
    }

    /**
     * AJAX endpoint: save variants map (data is JSON string)
     * Safety: requires manage_options and nonce
     */
    public static function ajax_save_variants() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'teesney_settings_nonce')) {
            wp_send_json_error(['message' => 'Invalid nonce'], 400);
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Forbidden'], 403);
        }
        $raw = isset($_POST['data']) ? wp_unslash($_POST['data']) : '';
        if (is_string($raw) && $raw === '') {
            // empty map -> clear option
            update_option(self::OPTION_CATEGORY_VARIANTS, []);
            wp_send_json_success();
        }

        // raw is JSON string; pass it directly to sanitizer which accepts strings
        $sanitized = self::sanitize_category_variants($raw);
        update_option(self::OPTION_CATEGORY_VARIANTS, $sanitized);
        wp_send_json_success();
    }

    public static function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die('Access denied');
        }
        ?>
        <div class="wrap">
            <h1>Teesney AI Settings</h1>
            <form id="teesney-settings-form" method="post" action="options.php">
                <?php
                settings_fields('teesney_settings_group');
                do_settings_sections('teesney-settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}

Teesney_Settings::init();
