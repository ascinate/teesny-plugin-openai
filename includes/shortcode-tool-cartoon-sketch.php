<?php
if (!defined('ABSPATH')) exit;

class Teesney_Shortcode_Tool_Cartoon_Sketch {
    /**
     * Render the Cartoon & Sketch tool editor.
     * Accepts query args:
     *  - teesney_product (product ID)
     *  - teesney_variant
     *  - teesney_category
     *  - teesney_tool
     */
    public static function render($atts = []) {
        ob_start();

        $product_id = isset($_GET['teesney_product']) ? intval($_GET['teesney_product']) : 0;
        $variant = isset($_GET['teesney_variant']) ? sanitize_text_field($_GET['teesney_variant']) : '';
        $category = isset($_GET['teesney_category']) ? intval($_GET['teesney_category']) : 0;
        $tool = isset($_GET['teesney_tool']) ? sanitize_text_field($_GET['teesney_tool']) : 'cartoon';

        // Basic product info
        $product = null;
        $product_title = '';
        $product_img = '';
        if ($product_id) {
            $product = get_post($product_id);
            $product_title = $product ? get_the_title($product_id) : '';
            if (function_exists('get_the_post_thumbnail')) {
                $product_img = get_the_post_thumbnail($product_id, 'medium') ?: '';
            }
        }

        // Output editor HTML
        ?>
        <div class="teesney-cartoon-tool" data-product-id="<?php echo esc_attr($product_id); ?>" data-variant="<?php echo esc_attr($variant); ?>" data-category="<?php echo esc_attr($category); ?>" data-tool="<?php echo esc_attr($tool); ?>">
            <div style="margin-bottom:18px;"><a href="<?php echo esc_url(get_permalink(get_page_by_title('Choose Products')) ?: home_url('/')); ?>?teesney_category=<?php echo intval($category); ?>&teesney_variant=<?php echo esc_attr($variant); ?>&teesney_tool=<?php echo esc_attr($tool); ?>">&larr; Back to products</a></div>

            <div style="display:flex;gap:30px;align-items:flex-start;flex-wrap:wrap;">
                <div style="flex:0 0 420px;min-width:300px;">
                    <div style="border:1px dashed #e6e6e6;padding:18px;border-radius:6px;background:#fff;">
                        <div id="teesney-canvas-wrap" style="width:360px;height:360px;margin:0 auto;position:relative;">
                            <?php
                            if ($product_img) {
                                echo '<div class="teesney-product-thumb" style="position:absolute;left:0;top:0;right:0;bottom:0;display:flex;align-items:center;justify-content:center;">';
                                echo $product_img;
                                echo '</div>';
                            } else {
                                echo '<div class="teesney-product-thumb" style="width:100%;height:100%;background:#f7f7f7;display:flex;align-items:center;justify-content:center;color:#999;">No product preview</div>';
                            }
                            ?>
                            <!-- dynamic layers will be appended here by JS -->
                        </div>
                        
                    </div>
                </div>
                <div class="inputs-bg01" style="flex:1;min-width:320px;max-width:600px; margin-bottom:80px; border: solid 1px #e9e9e9;padding: 30px;
	background: #fbfbfb;">
                    <h2 style="margin-top:0; font-weight:600;"><?php echo $product_title ? esc_html($product_title) : 'Customize'; ?></h2>
                    <p style="color:#666;">Tool: <strong><?php echo esc_html(ucfirst($tool)); ?></strong> &nbsp; | &nbsp; Variant: <strong><?php echo esc_html($variant); ?></strong></p>

                    <div class="teesney-tool-controls" style="margin-top:14px;">
                        <div style="margin-bottom:12px;">
                            <label class="button" style="display:block;" id="teesney-upload-btn">
                                Upload Image</label>
                            <input type="file" id="teesney-upload-input" accept="image/*" style="display:none" />
                            <span id="teesney-upload-filename" style="margin-left:8px;color:#444;"></span>
                        </div>

                        <div style="margin-bottom:12px;">
                            <label style="display:inline-block;margin-right:8px; color:#000; font-weight:600;">Effect:</label>
                            <select id="teesney-effect-select" style="padding:6px 8px;">
                                <option value="cartoon">Cartoon</option>
                                <option value="sketch">Sketch</option>
                            </select>
                            <button class="button" id="teesney-run-ai" style=" margin-top:18px;  color:#000; font-weight:600;">Generate</button>
                            <span id="teesney-ai-status" style="margin-left:10px;color:#777;"></span>
                        </div>

                        <div style="margin-top:18px;">
                            <strong style="color:#000; font-weight:600;">Selected layer controls</strong>
                            <div style="margin-top:8px;">
                                <input type="text" id="teesney-layer-text" placeholder="Selected layer text" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:4px;" />
                            </div>
                        </div>

                        <div id="teesney-layers" style="margin-top:12px;"></div>
                       
                        <div style="margin-top:18px;" class="cmr-flex">
                            
                            <div style="margin-top:8px;">
                                <label style="color:#000; font-weight:600; display:block; margin-top:8px;">Font size</label>
                                <input type="number" id="teesney-font-size" value="28" style="width:85px;padding:6px;border:1px solid #ddd;border-radius:4px;" />
                            </div>
                            <div style="margin-top:8px;">
                                <label style="color:#000; font-weight:600;display:block; margin-top:8px;">Color</label>
                                <input type="color" id="teesney-color" value="#000000" />
                            </div>
                        </div>

                        <div style="margin-bottom:12px; margin-top:18px;">
                            <button class="button" id="teesney-add-text">Add Text</button>
                            <button class="button" id="teesney-save-design" style="background:#f26b2e;color:#fff;margin-left:8px;">Save Design</button>
                            <button class="button" id="teesney-add-to-cart" style="margin-left:8px;background:#f07a66;color:#fff;" disabled>Add To Cart</button>
                        </div>

                    </div>
                </div>

                
            </div>
        </div>

        <style>
            /* small helper styles */
            #teesney-canvas-wrap img.layer-image { position:absolute; left:0; top:0; max-width:100%; max-height:100%; cursor:move; }
            #teesney-canvas-wrap .layer-text { position:absolute; left:30px; top:30px; font-size:28px; color:#000; cursor:move; }
            .teesney-layer-row { margin-bottom:8px; padding:8px; background:#fafafa; border:1px solid #eee; border-radius:4px; display:flex; justify-content:space-between; align-items:center; }
            .teesney-layer-row button { margin-left:6px; }
        </style>

        <?php

        // Enqueue base script handle (should already be enqueued by main plugin), and ensure our localized data present
        if (!wp_script_is('teesney-ai-tools-js', 'enqueued')) {
            wp_enqueue_script('teesney-ai-tools-js');
        }

        // Provide some inline data for this page
        $local = [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('teesney_ajax_nonce'),
            'product_id' => $product_id,
            'variant' => $variant,
            'category' => $category,
            'tool' => $tool,
        ];
        wp_localize_script('teesney-ai-tools-js', 'TeesneyCartoonData', $local);

        return ob_get_clean();
    }
}
