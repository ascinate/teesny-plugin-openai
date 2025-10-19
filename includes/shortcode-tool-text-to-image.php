<?php
if (!defined('ABSPATH')) exit;

class Teesney_Shortcode_Tool_Text_To_Image {

    public static function render($atts = []) {
        ob_start();

        $product_id  = isset($_GET['teesney_product']) ? intval($_GET['teesney_product']) : 0;
        $variant_id  = isset($_GET['teesney_variant']) ? sanitize_text_field($_GET['teesney_variant']) : '';
        $category_id = isset($_GET['teesney_category']) ? intval($_GET['teesney_category']) : 0;

        // Product info
        $product = $product_id ? wc_get_product($product_id) : null;
        $category = $category_id ? get_term($category_id, 'product_cat') : null;

        echo '<div class="teesney-tool-text2image">';
       

        // ✅ Show selected product, category, variant
        if ($product) {
            echo '<div class="off-letds" style="margin-bottom:500px; display:block">';
            echo '<strong>Selected Product:</strong> ' . esc_html($product->get_name()) . '<br>';
            if ($category) echo '<strong>Category:</strong> ' . esc_html($category->name) . '<br>';
            if ($variant_id) echo '<strong>Variant:</strong> ' . esc_html($variant_id) . '<br>';
            echo $product->get_image('medium') . '</div>';
        }

        // ✅ Guidance / prompt suggestions
        echo '<div class="off-text" style="margin-bottom:500px; display:block">';
         echo '<h2 style="margin-bottom:10px; margin-top:0; font-weight:600;">Text to Image Generator</h2>';
        echo '<h3>Prompt Suggestions</h3>';
        echo '<ul style="margin:0;padding-left:20px;">';
        echo '<li>“A watercolor painting of a sunrise over mountains.”</li>';
        echo '<li>“A cartoon-style cat playing guitar.”</li>';
        echo '<li>“An elegant floral pattern for T-shirt design.”</li>';
        echo '</ul>';
         echo '<div id="text2img-form" style="margin-top:15px;">';
        echo '<textarea id="text2img-input" rows="4" style="width:100%;max-width:600px; background:#fff;" placeholder="Describe the image you want to create..."></textarea><br>';
        echo '<button id="text2img-generate" class="button" style="margin-top:10px;">Generate Image</button>';
        echo '</div>';
        echo '</div>';

        // ✅ Text input field
       

        // ✅ Result placeholder
        echo '<div id="text2img-result" style="margin-top:20px;"></div>';

        // ✅ JS for AJAX call
        ?>
        <script>
        jQuery(document).ready(function($){
            $('#text2img-generate').on('click', function(){
                var prompt = $('#text2img-input').val();
                if(!prompt) { alert('Please enter a description first.'); return; }

                $('#text2img-result').html('<p>Generating image, please wait...</p>');

                $.post(TeesneyAjax.ajax_url, {
                    action: 'teesney_text_to_image',
                    nonce: TeesneyAjax.nonce,
                    prompt: prompt,
                    product_id: '<?php echo esc_js($product_id); ?>',
                    variant: '<?php echo esc_js($variant_id); ?>',
                    category_id: '<?php echo esc_js($category_id); ?>'
                }, function(response){
                    if(response.success && response.data.image_url){
                        $('#text2img-result').html('<img src="'+response.data.image_url+'" style="max-width:400px;border:1px solid #ccc;border-radius:8px;">');
                    } else {
                        $('#text2img-result').html('<p style="color:red;">'+(response.data?.message || 'Something went wrong.')+'</p>');
                    }
                });
            });
        });
        </script>
        <?php

        echo '</div>';
        return ob_get_clean();
    }
}

add_shortcode('teesney_tool_text_to_image', ['Teesney_Shortcode_Tool_Text_To_Image', 'render']);
