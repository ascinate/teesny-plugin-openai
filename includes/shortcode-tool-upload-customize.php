<?php
if (!defined('ABSPATH')) exit;

/**
 * Upload & Customize shortcode (advanced editor)
 * - Upload images (front / back)
 * - Add image/text layers
 * - Drag & drop and resize layers (built-in JS)
 * - Save design (calls teesney_save_customization AJAX)
 * - Add to cart (calls teesney_add_to_cart_customized AJAX)
 *
 * Requires: your ajax upload handler (teesney_upload_image) or you can still use this
 * to upload files via admin-ajax (the plugin already included a handler earlier).
 */

class Teesney_Shortcode_Tool_Upload_Customize {

    public static function render($atts = []) {
        // ensure jQuery is present
        wp_enqueue_script('jquery');

        // Read incoming query params
        $product_id = isset($_GET['teesney_product']) ? intval($_GET['teesney_product']) : 0;
        $variant = isset($_GET['teesney_variant']) ? sanitize_text_field($_GET['teesney_variant']) : '';
        $category = isset($_GET['teesney_category']) ? intval($_GET['teesney_category']) : 0;
        $tool = isset($_GET['teesney_tool']) ? sanitize_text_field($_GET['teesney_tool']) : 'upload';

        // Gather product details (if available)
        $product_title = $product_id ? get_the_title($product_id) : '';
        $product_image = $product_id ? (get_the_post_thumbnail_url($product_id, 'large') ?: wc_placeholder_img_src()) : '';

        // Ajax data
        $ajax = [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('teesney_ajax_nonce'),
        ];

        // Prepare init object for JS
        $init = [
            'productId'    => $product_id,
            'productTitle' => $product_title,
            'productImage' => $product_image,
            'variant'      => $variant,
            'category'     => $category,
            'tool'         => $tool,
            'ajax'         => $ajax,
        ];

        ob_start();
        ?>

        <style>
        /* minimal editor styles */
        .teesney-editor { display:flex; gap:20px; align-items:flex-start; }
        .teesney-left { flex:1; }
        .teesney-canvas { width:420px; height:420px; border:1px solid #eee; position:relative; background:#fff; overflow:hidden; }
        .teesney-layer { position:absolute; cursor:move; box-sizing:border-box; }
        .teesney-layer.selected { outline: 2px dashed #2f80ed; }
        .teesney-resizer { position:absolute; width:12px; height:12px; background:#fff; border:2px solid #2f80ed; right:-8px; bottom:-8px; cursor:se-resize; border-radius:2px; }
        .teesney-toolbar { margin-bottom:12px; display:flex; gap:8px; flex-wrap:wrap; }
        .teesney-controls label { display:block; margin-bottom:6px; font-weight:600; }
        .teesney-side-tabs button { margin-right:6px; }
        .teesney-layers-list { max-height:180px; overflow:auto; border:1px solid #eee; padding:8px; background:#fafafa; }
        </style>

        <div id="teesney-customizer-root">
            <div style="margin-bottom:12px;"><a href="<?php echo esc_url( get_permalink(get_page_by_title('Choose Products') ?: home_url('/')) ); ?>">&larr; Back to products</a></div>

            <div class="teesney-editor">
                 <div class="canvse-letd">
                    <div class="teesney-canvas" id="teesney-canvas" data-side="front" aria-label="Design canvas">
                        <!-- product base as background -->
                        <?php if ($product_image): ?>
                            <img src="<?php echo esc_url($product_image); ?>" alt="" style="position:absolute;left:0;top:0;width:100%;height:100%;object-fit:contain;pointer-events:none;opacity:0.95;" />
                        <?php endif; ?>
                    </div>
                </div>
                <div class="teesney-left">
                    <div style="margin-bottom:8px;">
                        <strong class="po-titesls"><?php echo esc_html($product_title ?: 'Product'); ?></strong>
                        <div style="color:#000;"> <strong> Variant: </strong> <?php echo esc_html($variant ?: '—'); ?></div>
                    </div>

                    <div class="teesney-toolbar">
                        <div class="teesney-side-tabs" style="display:flex;align-items:center; width:100%; border-bottom:solid 1px #e6e6e6;">
                            <button class="button button-primary active cmr-btn01" id="teesney-side-front">Front</button>
                            <button class="button cmr-btn01" id="teesney-side-back">Back</button>
                        </div>
                        <div style="margin-left:0;">
                            <label class="" style="color:#000; margin-bottom:5px; display:block; font-weight:600">Upload images</label>
                            <input type="file" id="teesney-file-input" accept="image/*" multiple />
                        </div>
                        <div style="display:block; width:100%;">

                        <button class="button" id="teesney-add-text" style="margin-top:5px;">Add Text</button>
                       
                        </div>
                    </div>
                   <div style="display:block; width:100%; margin-top:15px;"> 
                          <label style="color:#000; font-weight:600; margin-bottom:5px;">Selected layer controls</label>
                        <div>
                            <input type="text" id="teesney-layer-text" placeholder="Text content" style="width:100%;padding:6px;border:1px solid #ddd;" />
                        </div>
                    </div>
                    <div style="display:block; width:100%;margin-top:15px;"> 
                       
                            <label style="display:block;margin-bottom:6px;color:#000; font-weight:600;">Layers</label>
                            <div class="teesney-layers-list" id="teesney-layers-list"></div>
                        
                    </div>   

                    <div style="display:flex;gap:16px; margin-top:15px;">
                        <div style="flex:1;">
                            <div class="teesney-controls cmr-flex">
                               
                                <div style="margin-top:8px;">
                                    <label style="font-weight:600; color:#000;">Font size</label>
                                    <input type="number" id="teesney-layer-size" min="6" max="200" value="28" style="width:100px;padding:6px;border:1px solid #ddd;" />
                                </div>
                                <div style="margin-top:8px;">
                                    <label style="font-weight:600; color:#000;">Color</label>
                                    <input type="color" id="teesney-layer-color" value="#000000" />
                                </div>
                                <div style="margin-top:8px;">
                                    <label style="font-weight:600; color:#000;">Opacity</label>
                                    <input type="range" id="teesney-layer-opacity" min="0" max="1" step="0.05" value="1" />
                                </div>
                            </div>
                        </div>

                        
                    </div>

                    <div style="display:flex; width:100%; align-items-center; margin-top:15px;">
                        <button class="button button-primary" id="teesney-save-design">Save design</button>
                        <button class="button" style="margin-left:10px;" id="teesney-add-to-cart" disabled>Add to cart</button>
                    </div>
                </div>

               
            </div>

            <div style="margin-top:12px;color:#666;font-size:13px;">
                Tip: Click an uploaded image or text layer to select it. Drag to move. Drag the small square handle at bottom-right to resize. Use the layer controls to edit text, size, color and opacity.
            </div>
        </div>

        <script>
            const buttons = document.querySelectorAll('.cmr-btn01');

                buttons.forEach(button => {
                button.addEventListener('click', () => {
                    // Remove 'active' from all buttons
                    buttons.forEach(btn => btn.classList.remove('active'));

                    // Add 'active' to the clicked one
                    button.classList.add('active');
                });
                });

        </script>

        <script>
        (function($){
            var init = <?php echo wp_json_encode($init, JSON_UNESCAPED_SLASHES|JSON_HEX_TAG); ?>;
            var ajax = init.ajax;

            // state: layers per side
            var sides = {
                front: [],
                back: []
            };
            var selectedLayer = null;
            var canvas = document.getElementById('teesney-canvas');

            // helper to create DOM layer element
            function createLayerElement(layer) {
                var el = document.createElement('div');
                el.className = 'teesney-layer';
                el.style.left = layer.x + '%';
                el.style.top = layer.y + '%';
                el.style.width = layer.w + '%';
                el.style.height = layer.h + '%';
                el.dataset.id = layer.id;
                el.dataset.type = layer.type;
                el.dataset.z = layer.z || 0;
                el.style.zIndex = (layer.z || 0);

                if (layer.type === 'image') {
                    var img = document.createElement('img');
                    img.src = layer.url;
                    img.style.width = '100%';
                    img.style.height = '100%';
                    img.style.objectFit = 'contain';
                    img.style.display = 'block';
                    el.appendChild(img);
                } else if (layer.type === 'text') {
                    var span = document.createElement('div');
                    span.textContent = layer.text || '';
                    span.style.width = '100%';
                    span.style.height = '100%';
                    span.style.display = 'flex';
                    span.style.alignItems = 'center';
                    span.style.justifyContent = 'center';
                    span.style.fontSize = (layer.fontSize || 28) + 'px';
                    span.style.color = layer.color || '#000';
                    span.style.textAlign = 'center';
                    el.appendChild(span);
                }

                // resizer
                var res = document.createElement('div');
                res.className = 'teesney-resizer';
                el.appendChild(res);

                // click to select
                el.addEventListener('mousedown', function(e){
                    e.stopPropagation();
                    selectLayer(layer.id);
                    startDrag(e, el, layer);
                });

                // resizer mousedown
                res.addEventListener('mousedown', function(e){
                    e.stopPropagation();
                    selectLayer(layer.id);
                    startResize(e, el, layer);
                });

                return el;
            }

            // render current side layers
            function renderCanvas(side) {
                if (!canvas) return;
                canvas.innerHTML = '';
                // add base product image as background (we added earlier in PHP markup) - re-add in case it was cleared
                <?php if ($product_image): ?>
                var bg = document.createElement('img');
                bg.src = <?php echo json_encode($product_image); ?>;
                bg.style.position = 'absolute';
                bg.style.left = '0'; bg.style.top = '0';
                bg.style.width = '100%'; bg.style.height = '100%';
                bg.style.objectFit = 'contain'; bg.style.pointerEvents = 'none'; bg.style.opacity = '0.95';
                canvas.appendChild(bg);
                <?php endif; ?>

                var list = sides[side] || [];
                // sort by z
                list.sort(function(a,b){ return (a.z||0) - (b.z||0); });
                list.forEach(function(layer){
                    var el = createLayerElement(layer);
                    canvas.appendChild(el);
                });

                updateLayersList(side);
            }

            // generate unique id
            function uid(prefix) {
                return prefix + '_' + Math.random().toString(36).substr(2,9);
            }

            // add uploaded file as image layer
            function addImageLayer(side, attachmentId, url) {
                var layer = {
                    id: uid('layer'),
                    type: 'image',
                    attachment_id: parseInt(attachmentId,10),
                    url: url,
                    x: 10, y: 10, w: 40, h: 40,
                    z: (sides[side].length + 1)
                };
                sides[side].push(layer);
                renderCanvas(side);
                selectLayer(layer.id);
            }

            // add text layer
            function addTextLayer(side, text) {
                var layer = {
                    id: uid('layer'),
                    type: 'text',
                    text: text || 'New Text',
                    fontSize: 28,
                    color: '#000000',
                    x: 20, y: 20, w: 40, h: 20,
                    z: (sides[side].length + 1)
                };
                sides[side].push(layer);
                renderCanvas(side);
                selectLayer(layer.id);
            }

            // update layers list UI
            function updateLayersList(side) {
                var list = $('#teesney-layers-list');
                list.empty();
                var arr = sides[side] || [];
                if (!arr.length) {
                    list.append('<div style="color:#999">No layers yet.</div>');
                    return;
                }
                // show reverse (top first)
                var rev = arr.slice().sort(function(a,b){ return (b.z||0) - (a.z||0); });
                rev.forEach(function(layer){
                    var label = layer.type === 'image' ? ('Image: ' + (layer.attachment_id || '')) : ('Text: ' + (layer.text||''));
                    var $row = $('<div style="padding:6px;border-bottom:1px solid #f0f0f0;display:flex;justify-content:space-between;align-items:center;"></div>');
                    $row.append('<div style="font-size:13px;color:#333;">' + label + '</div>');
                    var $btns = $('<div></div>');
                    var $sel = $('<button class="button" style="margin-right:6px;">Select</button>');
                    var $del = $('<button class="button" style="color:#b71c1c;">Remove</button>');
                    $sel.on('click', function(){ selectLayer(layer.id); });
                    $del.on('click', function(){
                        removeLayer(layer.id);
                    });
                    $btns.append($sel).append($del);
                    $row.append($btns);
                    list.append($row);
                });
            }

            // remove layer
            function removeLayer(id) {
                ['front','back'].forEach(function(side){
                    var arr = sides[side];
                    var idx = arr.findIndex(function(l){ return l.id === id; });
                    if (idx !== -1) {
                        arr.splice(idx,1);
                    }
                });
                selectedLayer = null;
                renderCanvas(canvas.dataset.side);
            }

            // select a layer by id
            function selectLayer(id){
                selectedLayer = findLayerById(id);
                // toggle classes in DOM
                $('.teesney-layer').removeClass('selected');
                var dom = document.querySelector('.teesney-layer[data-id="'+id+'"]');
                if (dom) dom.classList.add('selected');
                // populate controls
                if (!selectedLayer) {
                    $('#teesney-layer-text').val('');
                    $('#teesney-layer-size').val(28);
                    $('#teesney-layer-color').val('#000000');
                    $('#teesney-layer-opacity').val(1);
                    return;
                }
                if (selectedLayer.type === 'text') {
                    $('#teesney-layer-text').val(selectedLayer.text || '');
                    $('#teesney-layer-size').val(selectedLayer.fontSize || 28);
                    $('#teesney-layer-color').val(selectedLayer.color || '#000000');
                    $('#teesney-layer-opacity').val((selectedLayer.opacity !== undefined) ? selectedLayer.opacity : 1);
                } else {
                    $('#teesney-layer-text').val('');
                    $('#teesney-layer-size').val(28);
                    $('#teesney-layer-color').val('#000000');
                    $('#teesney-layer-opacity').val((selectedLayer.opacity !== undefined) ? selectedLayer.opacity : 1);
                }
            }

            function findLayerById(id) {
                var side = canvas.dataset.side;
                var arr = sides[side] || [];
                return arr.find(function(l){ return l.id === id; });
            }

            // apply control changes to selected layer
            function applyLayerControls() {
                if (!selectedLayer) return;
                var side = canvas.dataset.side;
                var arr = sides[side];
                var idx = arr.findIndex(function(l){ return l.id === selectedLayer.id; });
                if (idx === -1) return;
                if (selectedLayer.type === 'text') {
                    selectedLayer.text = $('#teesney-layer-text').val();
                    selectedLayer.fontSize = parseInt($('#teesney-layer-size').val() || 28, 10);
                    selectedLayer.color = $('#teesney-layer-color').val();
                }
                selectedLayer.opacity = parseFloat($('#teesney-layer-opacity').val() || 1);
                arr[idx] = selectedLayer;
                renderCanvas(side);
            }

            // drag logic
            var dragState = null;
            function startDrag(e, el, layer) {
                e.preventDefault();
                var rect = canvas.getBoundingClientRect();
                var startX = e.clientX;
                var startY = e.clientY;
                var layerRect = el.getBoundingClientRect();
                var relLeft = layerRect.left - rect.left;
                var relTop = layerRect.top - rect.top;
                dragState = {
                    el: el,
                    layer: layer,
                    startX: startX,
                    startY: startY,
                    relLeft: relLeft,
                    relTop: relTop,
                    canvasRect: rect
                };
                document.addEventListener('mousemove', onDragMove);
                document.addEventListener('mouseup', endDrag);
            }
            function onDragMove(e) {
                if (!dragState) return;
                var s = dragState;
                var dx = e.clientX - s.startX;
                var dy = e.clientY - s.startY;
                var newLeft = s.relLeft + dx;
                var newTop = s.relTop + dy;
                // clamp inside canvas
                var cw = s.canvasRect.width;
                var ch = s.canvasRect.height;
                newLeft = Math.max(0, Math.min(newLeft, cw - s.el.offsetWidth));
                newTop = Math.max(0, Math.min(newTop, ch - s.el.offsetHeight));
                // convert to percent
                var xPct = (newLeft / cw) * 100;
                var yPct = (newTop / ch) * 100;
                s.layer.x = parseFloat(xPct.toFixed(2));
                s.layer.y = parseFloat(yPct.toFixed(2));
                // apply style
                s.el.style.left = s.layer.x + '%';
                s.el.style.top = s.layer.y + '%';
            }
            function endDrag(e) {
                if (!dragState) return;
                document.removeEventListener('mousemove', onDragMove);
                document.removeEventListener('mouseup', endDrag);
                dragState = null;
                // refresh layers list
                updateLayersList(canvas.dataset.side);
            }

            // resize logic
            var resizeState = null;
            function startResize(e, el, layer) {
                e.preventDefault();
                var rect = canvas.getBoundingClientRect();
                var startX = e.clientX;
                var startY = e.clientY;
                var elRect = el.getBoundingClientRect();
                resizeState = {
                    el: el,
                    layer: layer,
                    startX: startX,
                    startY: startY,
                    startW: elRect.width,
                    startH: elRect.height,
                    canvasRect: rect
                };
                document.addEventListener('mousemove', onResizeMove);
                document.addEventListener('mouseup', endResize);
            }
            function onResizeMove(e) {
                if (!resizeState) return;
                var s = resizeState;
                var dx = e.clientX - s.startX;
                var dy = e.clientY - s.startY;
                var newW = s.startW + dx;
                var newH = s.startH + dy;
                // clamp
                var cw = s.canvasRect.width;
                var ch = s.canvasRect.height;
                newW = Math.max(10, Math.min(newW, cw));
                newH = Math.max(10, Math.min(newH, ch));
                // percent
                var wPct = (newW / cw) * 100;
                var hPct = (newH / ch) * 100;
                s.layer.w = parseFloat(wPct.toFixed(2));
                s.layer.h = parseFloat(hPct.toFixed(2));
                s.el.style.width = s.layer.w + '%';
                s.el.style.height = s.layer.h + '%';
            }
            function endResize(e) {
                if (!resizeState) return;
                document.removeEventListener('mousemove', onResizeMove);
                document.removeEventListener('mouseup', endResize);
                resizeState = null;
                updateLayersList(canvas.dataset.side);
            }

            // wire upload input
            $('#teesney-file-input').on('change', function(){
                var files = this.files;
                if (!files || files.length === 0) return;
                var idx = 0;
                var side = canvas.dataset.side || 'front';
                function next() {
                    if (idx >= files.length) return;
                    var f = files[idx++];
                    var fd = new FormData();
                    fd.append('action','teesney_upload_image');
                    fd.append('nonce', ajax.nonce);
                    fd.append('file', f);
                    $.ajax({
                        url: ajax.ajax_url,
                        data: fd,
                        processData: false,
                        contentType: false,
                        type: 'POST',
                        dataType: 'json'
                    }).done(function(resp){
                        if (resp && resp.success) {
                            addImageLayer(side, resp.data.attachment_id, resp.data.url);
                        } else {
                            alert('Upload error: ' + (resp && resp.data && resp.data.message ? resp.data.message : 'Unknown'));
                        }
                    }).fail(function(xhr){
                        alert('Upload request failed.');
                    }).always(function(){ next(); });
                }
                next();
            });

            // Add text
            $('#teesney-add-text').on('click', function(){
                addTextLayer(canvas.dataset.side || 'front');
            });

            // side toggle
            $('#teesney-side-front').on('click', function(e){
                e.preventDefault();
                canvas.dataset.side = 'front';
                $(this).addClass('button-primary');
                $('#teesney-side-back').removeClass('button-primary');
                renderCanvas('front');
            });
            $('#teesney-side-back').on('click', function(e){
                e.preventDefault();
                canvas.dataset.side = 'back';
                $(this).addClass('button-primary');
                $('#teesney-side-front').removeClass('button-primary');
                renderCanvas('back');
            });

            // click on canvas to deselect
            canvas.addEventListener('mousedown', function(e){
                // deselect if click on canvas background
                if (e.target === canvas || e.target === canvas.querySelector('img')) {
                    selectedLayer = null;
                    $('.teesney-layer').removeClass('selected');
                    $('#teesney-layer-text').val('');
                }
            });

            // controls binding
            $('#teesney-layer-text').on('input', function(){
                if (!selectedLayer) return;
                selectedLayer.text = $(this).val();
                applyLayerControls();
            });
            $('#teesney-layer-size').on('input', function(){
                if (!selectedLayer) return;
                selectedLayer.fontSize = parseInt($(this).val()||28,10);
                applyLayerControls();
            });
            $('#teesney-layer-color').on('change', function(){
                if (!selectedLayer) return;
                selectedLayer.color = $(this).val();
                applyLayerControls();
            });
            $('#teesney-layer-opacity').on('input', function(){
                if (!selectedLayer) return;
                selectedLayer.opacity = parseFloat($(this).val()||1);
                applyLayerControls();
            });

            // Save design
            var lastCustomizationId = 0;

            // Save design (improved)
$('#teesney-save-design').on('click', function(){
    var payload = {
        productId: init.productId || 0,
        variant: init.variant || '',
        category: init.category || 0,
        tool: init.tool || 'upload',
        images: {
            front: sides.front.map(function(l){ return l.type==='image' ? l.attachment_id : null; }).filter(Boolean),
            back: sides.back.map(function(l){ return l.type==='image' ? l.attachment_id : null; }).filter(Boolean)
        },
        design: {
            layers: sides
        }
    };

    $.ajax({
        url: ajax.ajax_url,
        method: 'POST',
        dataType: 'json',
        data: {
            action: 'teesney_save_customization',
            nonce: ajax.nonce,
            data: JSON.stringify(payload)
        },
    }).done(function(resp){
        if (resp && resp.success) {
            lastCustomizationId = resp.data.customization_id;
            alert('Saved design (ID: ' + lastCustomizationId + ')');
            $('#teesney-add-to-cart').prop('disabled', false);
        } else {
            var msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Unknown error saving design';
            alert('Save failed: ' + msg);
            console.error('Teesney save error:', resp);
        }
    }).fail(function(xhr, status, err){
        // Try to parse a JSON body if present
        var parsed = null;
        try {
            parsed = JSON.parse(xhr.responseText);
        } catch (e) {
            parsed = null;
        }
        var message = 'Save request failed.';
        if (parsed && parsed.data && parsed.data.message) {
            message = parsed.data.message;
        } else if (xhr.responseText) {
            message = xhr.responseText;
        } else if (err) {
            message = err;
        }
        alert(message);
        console.error('Save AJAX failed:', status, err, xhr, parsed);
    });
});


            // Add to cart
            $('#teesney-add-to-cart').on('click', function(){
                if (!lastCustomizationId) {
                    alert('Please save design first.');
                    return;
                }
                $.post(ajax.ajax_url, {
                    action: 'teesney_add_to_cart_customized',
                    nonce: ajax.nonce,
                    product_id: init.productId,
                    customization_id: lastCustomizationId
                }, function(resp){
                    if (resp && resp.success) {
                        var cartUrl = (typeof wc_cart_url !== 'undefined') ? wc_cart_url : (window.location.origin + '/cart/');
                        window.location.href = cartUrl;
                    } else {
                        alert('Add to cart failed: ' + (resp && resp.data && resp.data.message ? resp.data.message : 'Unknown'));
                    }
                }, 'json').fail(function(){
                    alert('Add-to-cart request failed.');
                });
            });

            // initial render
            $(function(){
                canvas.dataset.side = 'front';
                renderCanvas('front');
            });

        })(jQuery);
        </script>

        <?php
        return ob_get_clean();
    }

}
