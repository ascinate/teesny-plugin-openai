(function($){
    // wait until DOM ready
    $(function(){

        function renderCustomizer(init) {
            var $root = $('#teesney-customizer-app');
            if (!$root.length) return;

            // Clear
            $root.html('');

            // Header row
            var header = $('<div style="display:flex;gap:18px;align-items:center;margin-bottom:12px;"></div>');
            var thumb = $('<div style="width:180px;height:180px;background:#fafafa;border:1px solid #eee;display:flex;align-items:center;justify-content:center;"></div>');
            var img = init.productImage ? $('<img>').attr('src', init.productImage).css({maxWidth:'100%',maxHeight:'100%'}) : $('<div>').text('No product image');
            thumb.append(img);
            header.append(thumb);

            var meta = $('<div style="flex:1;"></div>');
            meta.append('<div style="font-size:18px;font-weight:600;margin-bottom:6px;">' + (init.productTitle || 'Untitled product') + '</div>');
            meta.append('<div style="color:#666;margin-bottom:8px;">Variant: <strong>' + (init.variantName || init.variant || '—') + '</strong></div>');
            if (init.variantImage) {
                var vimg = $('<div style="width:120px;height:120px;background:#fff;border:1px solid #eee;padding:6px;margin-top:6px;"></div>');
                vimg.append($('<img>').attr('src', init.variantImage).css({maxWidth:'100%',maxHeight:'100%'}));
                meta.append(vimg);
            }
            header.append(meta);
            $root.append(header);

            // Simple editor UI: text overlay and preview stack
            var editor = $('<div style="display:flex;gap:18px;align-items:flex-start;"></div>');
            var left = $('<div style="flex:1;"></div>');
            var right = $('<div style="width:420px;"></div>');

            // Controls
            var controls = $('<div></div>');
            controls.append('<label style="display:block;margin-bottom:6px;"><strong>Overlay Text</strong></label>');
            var txt = $('<input type="text" placeholder="Type your text" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;margin-bottom:8px;" />');
            controls.append(txt);

            controls.append('<label style="display:block;margin:12px 0 6px;"><strong>Text size</strong></label>');
            var size = $('<input type="range" min="10" max="72" value="28" />').css({width:'100%'});
            controls.append(size);

            controls.append('<div style="margin-top:12px;">');
            controls.append('<button class="button button-primary" id="teesney-save-design">Save design</button> ');
            controls.append('<button class="button" id="teesney-add-to-cart" disabled>Add to cart</button>');
            controls.append('<span id="teesney-save-status" style="margin-left:12px;color:#666;"></span>');
            controls.append('</div>');

            left.append(controls);

            // Preview
            var previewWrap = $('<div style="border:1px solid #eee;padding:12px;background:#fff;display:flex;align-items:center;justify-content:center;height:360px;position:relative;"></div>');
            var previewImg = $('<img src="' + (init.productImage || '') + '" style="max-width:100%;max-height:100%;display:block;" />');
            var overlayText = $('<div style="position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);font-size:28px;font-weight:700;color:#000;text-align:center;pointer-events:none;"></div>');

            previewWrap.append(previewImg).append(overlayText);
            right.append(previewWrap);

            editor.append(left).append(right);
            $root.append(editor);

            // Update overlay text on input
            function updateOverlay() {
                var v = txt.val() || '';
                overlayText.text(v);
                overlayText.css('font-size', size.val() + 'px');
            }
            txt.on('input', updateOverlay);
            size.on('input', updateOverlay);
            updateOverlay();

            // Save design (AJAX)
            var lastCustomizationId = 0;
            $('#teesney-save-design').on('click', function(e){
                e.preventDefault();
                var design = {
                    productId: init.productId || 0,
                    variant: init.variant || '',
                    category: init.category || 0,
                    tool: init.tool || '',
                    // simple payload: text overlay, font size and images (we'll include product/variant urls for reference)
                    data: {
                        text: txt.val(),
                        textSize: size.val(),
                        productImage: init.productImage,
                        variantImage: init.variantImage
                    }
                };

                $('#teesney-save-status').text('Saving...');
                $(this).prop('disabled', true);

                $.post( init.ajax.url, {
                    action: 'teesney_save_customization',
                    nonce: init.ajax.nonce,
                    tool: init.tool || 'upload',
                    data: JSON.stringify(design)
                }, function(resp){
                    $('#teesney-save-design').prop('disabled', false);
                    if (resp && resp.success && resp.data && resp.data.customization_id) {
                        lastCustomizationId = resp.data.customization_id;
                        $('#teesney-save-status').html('<span style="color:green;">Saved (ID: '+ lastCustomizationId +')</span>');
                        $('#teesney-add-to-cart').prop('disabled', false);
                        // Optionally show link to saved designs page (if exists)
                    } else {
                        var msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Save failed';
                        $('#teesney-save-status').html('<span style="color:#b71c1c;">' + msg + '</span>');
                    }
                }, 'json').fail(function(){
                    $('#teesney-save-status').html('<span style="color:#b71c1c;">Network error</span>');
                    $('#teesney-save-design').prop('disabled', false);
                });
            });

            // Add to cart using AJAX add-to-cart with customization id
            $('#teesney-add-to-cart').on('click', function(e){
                e.preventDefault();
                if (!lastCustomizationId) {
                    alert('Please save the customization first.');
                    return;
                }
                var $btn = $(this);
                $btn.prop('disabled', true).text('Adding...');
                $.post(init.ajax.url, {
                    action: 'teesney_add_to_cart_customized',
                    nonce: init.ajax.nonce,
                    product_id: init.productId,
                    customization_id: lastCustomizationId
                }, function(resp){
                    if (resp && resp.success) {
                        // Redirect to cart
                        window.location.href = wc_cart_url ? wc_cart_url : (window.location.origin + '/cart/');
                    } else {
                        var msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Could not add to cart';
                        alert(msg);
                        $btn.prop('disabled', false).text('Add to cart');
                    }
                }, 'json').fail(function(){
                    alert('Network error.');
                    $btn.prop('disabled', false).text('Add to cart');
                });
            });
        }

        // Listen for the global event that is dispatched by the shortcode
        window.addEventListener('TeesneyCustomizerInit', function(e){
            try {
                var init = e.detail || window.TeesneyInit || {};
                renderCustomizer(init);
            } catch (err) {
                console.error('Teesney customizer init error', err);
            }
        }, false);

        // Also if TeesneyInit already exists (immediate load), call directly
        if (window.TeesneyInit) {
            try {
                renderCustomizer(window.TeesneyInit);
            } catch (e){ console.error(e); }
        }

        // small helper: get wc_cart_url if present on page (some themes/localizations set it)
        if (typeof wc_cart_url === 'undefined') {
            window.wc_cart_url = (typeof TeesneyAjax !== 'undefined' ? location.origin + '/cart/' : '/cart/');
        }
    });
})(jQuery);
