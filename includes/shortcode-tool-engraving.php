<?php
if (!defined('ABSPATH')) exit;

class Teesney_Shortcode_Tool_Engraving {

    public static function render($atts = []) {
        ob_start();

        // Get selected details
        $product_id  = isset($_GET['teesney_product']) ? intval($_GET['teesney_product']) : 0;
        $variant_id  = isset($_GET['teesney_variant']) ? sanitize_text_field($_GET['teesney_variant']) : '';
        $category_id = isset($_GET['teesney_category']) ? intval($_GET['teesney_category']) : 0;

        $product  = $product_id ? wc_get_product($product_id) : null;
        $category = $category_id ? get_term($category_id, 'product_cat') : null;

        echo '<div class="teesney-tool-engraving flex-ens">';
        

        // ✅ Show selected product & details
        if ($product) {
            echo '<div style="border:1px solid #ddd;padding:12px;border-radius:8px; display:block; margin-bottom:80px;">';
            echo '<strong>Selected Product:</strong> ' . esc_html($product->get_name()) . '<br>';
            if ($category) echo '<strong>Category:</strong> ' . esc_html($category->name) . '<br>';
            if ($variant_id) echo '<strong>Variant:</strong> ' . esc_html($variant_id) . '<br>';
            echo $product->get_image('medium') . '</div>';
        }

        // ✅ Upload + Text Input Section
        echo '<div id="engraving-controls" class="controls-sec" style="margin-bottom:20px;">';
        echo '<h2 style="margin-bottom:10px; font-weight:600; margin-bottom:8px; color:#000;">Product Engraving Tool</h2>';
        echo '<label style="font-weight:600; color:#000; margin-bottom:8px; display:block"><strong>Upload Image (optional):</strong></label>';
        echo '<input type="file" id="engraving-upload" accept="image/*"><br><br>';
        echo '<label style="font-weight:600; color:#000; margin-bottom:8px; display:block"><strong>Or Enter Text to Engrave:</strong></label>';
        echo '<input type="text" id="engraving-text" placeholder="Type your engraving text..." style="width:100%;max-width:400px;"><br>';
        echo '<button id="engraving-preview-btn" class="button" style="margin-top:10px;">Preview Engraving</button>';
         // ✅ Preview Section
        echo '<div id="engraving-preview" style="margin-top:20px;">';
        echo '<p><em>Your engraving preview will appear here...</em></p>';
        echo '</div>';
          // ✅ Actions (Save / Add to Cart)
        echo '<div style="margin-top:20px;">';
        echo '<button id="engraving-save-design" class="button" style="background:#0073aa;color:#fff;">Save Design</button> ';
        echo '<button id="engraving-add-to-cart" class="button" style="background:#28a745;color:#fff; margin-left:15px;">Add to Cart</button>';
        echo '</div>';
        echo '</div>';

       

      

        // ✅ JS for Live Preview and AJAX
        ?>
        <script>
        jQuery(document).ready(function($){

            function applyEngravingEffect(imageSrc, text) {
                let canvas = $('<canvas>')[0];
                let ctx = canvas.getContext('2d');
                let img = new Image();

                img.onload = function() {
                    canvas.width = img.width;
                    canvas.height = img.height;
                    ctx.drawImage(img, 0, 0);
                    ctx.globalCompositeOperation = 'overlay';
                    ctx.fillStyle = '#aaa';
                    ctx.font = 'bold 40px serif';
                    if(text) ctx.fillText(text, 50, 80);
                    let engraved = canvas.toDataURL();
                    $('#engraving-preview').html('<img src="'+engraved+'" style="max-width:400px;border:1px solid #ccc;border-radius:8px;">');
                };
                img.src = imageSrc;
            }

            $('#engraving-preview-btn').on('click', function(){
                let file = $('#engraving-upload')[0].files[0];
                let text = $('#engraving-text').val().trim();

                if(!file && !text) {
                    alert('Please upload an image or enter text.');
                    return;
                }

                if(file) {
                    let reader = new FileReader();
                    reader.onload = function(e){ applyEngravingEffect(e.target.result, text); };
                    reader.readAsDataURL(file);
                } else {
                    // Default engraving background
                    applyEngravingEffect('<?php echo esc_url($product ? wp_get_attachment_url($product->get_image_id()) : ""); ?>', text);
                }
            });

            $('#engraving-save-design').on('click', function(){
                alert('Design saved (mockup). Save logic can be integrated later.');
            });

            $('#engraving-add-to-cart').on('click', function(){
                alert('Added to cart (mockup). Integrate WooCommerce add-to-cart next.');
            });

        });
        </script>
        <?php

        echo '</div>';
        return ob_get_clean();
    }
}

add_shortcode('teesney_tool_engraving', ['Teesney_Shortcode_Tool_Engraving', 'render']);
