<?php
if (!defined('ABSPATH')) exit;

class Teesney_Shortcode_Tool_Printable {

    public static function render($atts = []) {
        ob_start();

        // Capture query vars from URL (passed from Choose Products page)
        $product_id  = isset($_GET['teesney_product']) ? intval($_GET['teesney_product']) : 0;
        $variant     = isset($_GET['teesney_variant']) ? sanitize_text_field($_GET['teesney_variant']) : '';
        $category_id = isset($_GET['teesney_category']) ? intval($_GET['teesney_category']) : 0;
        $tool        = isset($_GET['teesney_tool']) ? sanitize_text_field($_GET['teesney_tool']) : 'printable';

        echo '<div class="teesney-printable-tool" style="max-width:960px;margin:0 auto;">';

        // Product preview section
        if ($product_id) {
            $product = wc_get_product($product_id);
            if ($product) {
                echo '<div class="teesney-product-header" style="display:flex;gap:18px;margin-bottom:20px;border-bottom:1px solid #eee;padding-bottom:10px;">';
                echo '<div style="flex:0 0 200px;">' . $product->get_image('medium') . '</div>';
                echo '<div style="flex:1;">';
                echo '<h2 style="margin:0;">' . esc_html($product->get_name()) . '</h2>';
                echo '<p style="color:#666;">Category: ' . esc_html(get_term($category_id, 'product_cat')->name ?? '') . '</p>';
                echo '<p style="color:#666;">Variant ID: ' . esc_html($variant) . '</p>';
                echo '<a href="' . esc_url(get_permalink($product_id)) . '" target="_blank" class="button">View Product</a>';
                echo '</div>';
                echo '</div>';
            }
        }

        // User interface
        echo '<div class="teesney-printable-ui" style="background:#fafafa;border:1px solid #ddd;padding:20px;border-radius:8px;">';
        echo '<h3>Create Your Business Design</h3>';
        echo '<p style="color:#666;">Use the AI to generate beautiful stationery — like business cards, greeting cards, and bookmarks. Each generation costs <strong>1 coin</strong>.</p>';

        // Suggested prompts
        echo '<div class="teesney-suggestions" style="margin:15px 0;">';
        echo '<strong>Suggested ideas:</strong><br>';
        echo '<ul style="margin-left:20px;color:#555;list-style:square;">';
        echo '<li>"Modern minimalist business card with gold accents"</li>';
        echo '<li>"Elegant thank you card with floral borders"</li>';
        echo '<li>"Creative bookmark design with motivational quote"</li>';
        echo '<li>"Festive greeting card with snowflakes and warm colors"</li>';
        echo '</ul>';
        echo '</div>';

        // Input form
        echo '<div class="teesney-printable-form">';
        echo '<label><strong>Your Name or Brand:</strong></label><br>';
        echo '<input type="text" id="teesney-printable-name" style="width:100%;padding:8px;margin-bottom:10px;border:1px solid #ccc;border-radius:4px;">';
        echo '<label><strong>Custom Message or Text:</strong></label><br>';
        echo '<textarea id="teesney-printable-message" rows="3" style="width:100%;padding:8px;margin-bottom:10px;border:1px solid #ccc;border-radius:4px;"></textarea>';
        echo '<label><strong>AI Prompt (optional):</strong></label><br>';
        echo '<textarea id="teesney-printable-prompt" rows="2" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;" placeholder="e.g. Elegant holiday greeting card with snowflakes and cozy typography"></textarea>';
        echo '<div style="margin-top:12px;">';
        echo '<button id="teesney-generate-printable" class="button button-primary" data-cost="1" data-tool="printable">Generate Design (1 coin)</button>';
        echo '</div>';
        echo '</div>';

        // Preview
        echo '<div id="teesney-printable-preview" style="margin-top:24px;display:none;text-align:center;">';
        echo '<h4>Your Generated Design:</h4>';
        echo '<img id="teesney-printable-image" src="" alt="Generated Design" style="max-width:100%;border:1px solid #ccc;border-radius:8px;display:block;margin:10px auto;">';
        echo '<div style="margin-top:14px;">';
        echo '<button id="teesney-printable-continue" class="button button-secondary" style="display:none;">Continue to Customize</button>';
        echo '</div>';
        echo '</div>';

        echo '</div>'; // close wrapper
        ?>

        <script>
        (function($){
            $('#teesney-generate-printable').on('click', function(e){
                e.preventDefault();

                var name = $('#teesney-printable-name').val();
                var message = $('#teesney-printable-message').val();
                var prompt = $('#teesney-printable-prompt').val();

                if (!name && !message && !prompt) {
                    alert('Please enter some text or description.');
                    return;
                }

                var btn = $(this);
                btn.prop('disabled', true).text('Generating...');
                $('#teesney-printable-preview').hide();

                $.post(TeesneyAjax.ajax_url, {
                    action: 'teesney_generate_printable',
                    nonce: TeesneyAjax.nonce,
                    name: name,
                    message: message,
                    prompt: prompt,
                    product_id: '<?php echo esc_js($product_id); ?>',
                    category_id: '<?php echo esc_js($category_id); ?>',
                    variant: '<?php echo esc_js($variant); ?>'
                }, function(resp){
                    btn.prop('disabled', false).text('Generate Design (1 coin)');
                    if (!resp || !resp.success) {
                        alert((resp && resp.data && resp.data.message) ? resp.data.message : 'Generation failed.');
                        return;
                    }

                    var img = resp.data.image_url;
                    $('#teesney-printable-image').attr('src', img);
                    $('#teesney-printable-preview').fadeIn(200);
                    $('#teesney-printable-continue').fadeIn(200).off('click').on('click', function(){
                        // redirect to design editor
                        window.location.href = resp.data.editor_url;
                    });
                }, 'json').fail(function(){
                    btn.prop('disabled', false).text('Generate Design (1 coin)');
                    alert('Request failed. Please try again.');
                });
            });
        })(jQuery);
        </script>

        <?php
        return ob_get_clean();
    }
}
