(function($){
    "use strict";

    // ensure TeesneyAjax exists
    window.Teesney = window.Teesney || {};

    // Initialize when document ready
    $(function(){
        // If localized data present (Cartoon tool), wire UI there
        if (typeof TeesneyCartoonData !== 'undefined') {
            initCartoonTool(TeesneyCartoonData);
        }

        // Generic handlers may go here
    });

    function initCartoonTool(data) {
        var $wrap = $('.teesney-cartoon-tool');
        if (!$wrap.length) return;

        var layers = []; // simple layer model: {type:'image'|'text', id: <attachment_id or tmp_id>, src:..., text:..., left, top, fontSize, color}
        var productId = parseInt(data.product_id || 0, 10);
        var variant = data.variant || '';
        var category = parseInt(data.category || 0, 10);
        var tool = data.tool || 'cartoon';

        // UI elements
        var $uploadBtn = $('#teesney-upload-btn');
        var $uploadInput = $('#teesney-upload-input');
        var $uploadFilename = $('#teesney-upload-filename');
        var $runAi = $('#teesney-run-ai');
        var $aiStatus = $('#teesney-ai-status');
        var $addText = $('#teesney-add-text');
        var $saveDesign = $('#teesney-save-design');
        var $addToCart = $('#teesney-add-to-cart');
        var $canvas = $('#teesney-canvas-wrap');
        var $layersList = $('#teesney-layers');
        var $layerText = $('#teesney-layer-text');
        var $fontSize = $('#teesney-font-size');
        var $color = $('#teesney-color');

        // Upload flow: show file name and preview on canvas as a new image layer
        $uploadBtn.on('click', function(e){
            e.preventDefault();
            $uploadInput.trigger('click');
        });

        $uploadInput.on('change', function(e){
            var file = this.files && this.files[0];
            if (!file) return;
            $uploadFilename.text(file.name);

            // preview locally using FileReader
            var reader = new FileReader();
            reader.onload = function(ev) {
                var src = ev.target.result;
                addLayerImage(src, 'uploaded-' + Date.now());
            };
            reader.readAsDataURL(file);
        });

        // Add text
        $addText.on('click', function(e){
            e.preventDefault();
            var txt = prompt('Enter text to add:','Your text');
            if (!txt) return;
            addLayerText(txt, 'layer-text-' + Date.now());
        });

        // Run AI (cartoon/sketch) - placeholder: in real implementation call your REST/AI endpoint
        $runAi.on('click', function(e){
            e.preventDefault();
            var effect = $('#teesney-effect-select').val();
            $aiStatus.text('Generating...');
            // Example: you would call your REST AI route, but here we simulate
            setTimeout(function(){
                $aiStatus.text('AI image ready (simulated). Use Save to persist.');
                // For demo we add a placeholder image layer (you'll receive a real image URL from your AI)
                var demoImg = 'data:image/svg+xml;utf8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400"><rect width="100%" height="100%" fill="#fff"/><text x="50%" y="50%" font-size="22" text-anchor="middle" fill="#333">'+ effect.toUpperCase() +'</text></svg>');
                addLayerImage(demoImg, 'ai-' + Date.now());
            }, 1100);
        });

        // Save design
        $saveDesign.on('click', function(e){
            e.preventDefault();
            $saveDesign.prop('disabled', true).text('Saving...');
            var payload = {
                productId: productId,
                variant: variant,
                category: category,
                tool: tool,
                layers: layers,
                timestamp: Date.now(),
            };

            // Use jQuery AJAX to save via WP AJAX action (server: teesney_save_customization)
            $.ajax({
                url: TeesneyAjax.ajax_url,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'teesney_save_customization',
                    nonce: TeesneyAjax.nonce,
                    data: JSON.stringify(payload)
                }
            }).done(function(resp){
                if (resp && resp.success) {
                    alert('Saved! Your design id: ' + resp.data.customization_id);
                    // enable add to cart and attach customization id to button
                    $addToCart.data('customization-id', resp.data.customization_id).prop('disabled', false);
                } else {
                    var msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Save request failed.';
                    alert(msg);
                }
            }).fail(function(xhr, s, err){
                alert('Save request failed (server).');
            }).always(function(){
                $saveDesign.prop('disabled', false).text('Save Design');
            });
        });

        // Add to cart
        $addToCart.on('click', function(e){
            e.preventDefault();
            var customization_id = $addToCart.data('customization-id') || 0;
            if (!customization_id) {
                alert('Please save your design first.');
                return;
            }

            $addToCart.prop('disabled', true).text('Adding...');
            $.ajax({
                url: TeesneyAjax.ajax_url,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'teesney_add_to_cart_customized',
                    nonce: TeesneyAjax.nonce,
                    product_id: productId,
                    customization_id: customization_id
                }
            }).done(function(resp){
                if (resp && resp.success) {
                    alert('Added to cart.');
                    // optionally redirect to cart
                    // window.location.href = '/cart/';
                } else {
                    var msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Could not add to cart.';
                    alert(msg);
                }
            }).fail(function(){
                alert('Add to cart failed (server).');
            }).always(function(){
                $addToCart.prop('disabled', false).text('Add To Cart');
            });
        });

        // Layer helpers
        function addLayerImage(src, id) {
            var $img = $('<img class="layer-image" />').attr('src', src).attr('data-id', id).css({left:10,top:10});
            $canvas.append($img);
            var layerObj = { type:'image', id: id, src: src, left:10, top:10, width:null, height:null };
            layers.push(layerObj);
            renderLayerList();
            makeLayerDraggable($img, layerObj);
        }

        function addLayerText(text, id) {
            var $txt = $('<div class="layer-text" />').text(text).attr('data-id', id).css({left:30,top:30, fontSize: parseInt($fontSize.val()||28,10) + 'px', color: $color.val()});
            $canvas.append($txt);
            var layerObj = { type:'text', id: id, text: text, left:30, top:30, fontSize: parseInt($fontSize.val()||28,10), color: $color.val() };
            layers.push(layerObj);
            renderLayerList();
            makeLayerDraggable($txt, layerObj);
        }

        function renderLayerList() {
            $layersList.empty();
            layers.forEach(function(l, idx){
                var $row = $('<div class="teesney-layer-row"></div>');
                var label = (l.type === 'text') ? 'Text: '+ (l.text ? l.text.substring(0,30) : '') : 'Image: ' + (l.id || '');
                $row.append('<div style="flex:1;">'+ label +'</div>');
                var $sel = $('<button class="button">Select</button>');
                var $rem = $('<button class="button">Remove</button>');
                $sel.on('click', function(e){ selectLayer(idx); });
                $rem.on('click', function(e){ removeLayer(idx); });
                $row.append($('<div style="display:flex;"></div>').append($sel).append($rem));
                $layersList.append($row);
            });
        }

        function selectLayer(idx) {
            var l = layers[idx];
            if (!l) return;
            // populate controls
            if (l.type === 'text') {
                $layerText.val(l.text);
                $fontSize.val(l.fontSize || 28);
                $color.val(l.color || '#000000');
            } else {
                $layerText.val('');
            }

            // clicking controls should change the selected layer (basic)
            $layerText.off('input').on('input', function(){
                var val = $(this).val();
                l.text = val;
                // update DOM
                $canvas.find('[data-id="'+l.id+'"]').text(val);
            });

            $fontSize.off('change').on('change', function(){
                var s = parseInt($(this).val(),10) || 28;
                l.fontSize = s;
                $canvas.find('[data-id="'+l.id+'"]').css('font-size', s + 'px');
            });

            $color.off('change').on('change', function(){
                var c = $(this).val();
                l.color = c;
                $canvas.find('[data-id="'+l.id+'"]').css('color', c);
            });
        }

        function removeLayer(idx) {
            var l = layers[idx];
            if (!l) return;
            // remove DOM
            $canvas.find('[data-id="'+l.id+'"]').remove();
            layers.splice(idx,1);
            renderLayerList();
        }

        // make layer draggable (very simple)
        function makeLayerDraggable($el, layerObj) {
            var dragging = false;
            var start = {x:0,y:0};
            var orig = {left:0,top:0};

            $el.on('mousedown touchstart', function(e){
                e.preventDefault();
                dragging = true;
                var pageX = e.pageX || (e.originalEvent && e.originalEvent.touches && e.originalEvent.touches[0].pageX);
                var pageY = e.pageY || (e.originalEvent && e.originalEvent.touches && e.originalEvent.touches[0].pageY);
                start.x = pageX;
                start.y = pageY;
                var pos = $el.position();
                orig.left = pos.left;
                orig.top = pos.top;
                $(document).on('mousemove.teesney touchmove.teesney', function(ev){
                    var pX = ev.pageX || (ev.originalEvent && ev.originalEvent.touches && ev.originalEvent.touches[0].pageX);
                    var pY = ev.pageY || (ev.originalEvent && ev.originalEvent.touches && ev.originalEvent.touches[0].pageY);
                    if (!dragging) return;
                    var dx = pX - start.x;
                    var dy = pY - start.y;
                    var left = orig.left + dx;
                    var top = orig.top + dy;
                    $el.css({left:left, top:top});
                    layerObj.left = left;
                    layerObj.top = top;
                });
                $(document).on('mouseup.teesney touchend.teesney', function(){
                    dragging = false;
                    $(document).off('.teesney');
                });
            });
        }
    }

})(jQuery);
