<?php
if (!defined('ABSPATH')) exit;

class Teesney_Entry_Page {

    /**
     * Render the [teesney_ai_entry] shortcode.
     * Displays available tools with proper coin/free indicators.
     */
    public static function render_shortcode($atts = []) {
        ob_start();

        // Define default tools
        $default_tools = [
            'upload'    => ['title' => 'Upload Customizer', 'desc' => 'Upload & edit your own image', 'icon' => '📤'],
            'cartoon'   => ['title' => 'Cartoon & Sketch', 'desc' => 'Cartoonize or sketch with AI', 'icon' => '🎨'],
            'txt2img'   => ['title' => 'Text to Image', 'desc' => 'Generate images from text', 'icon' => '📝'],
            'printable' => ['title' => 'Printable Business', 'desc' => 'Printable designs for business', 'icon' => '📄'],
            'engrave'   => ['title' => 'Laser Engraving', 'desc' => 'Engraving-ready designs (Free Tool)', 'icon' => '🔩'],
        ];

        // Load cost settings from DB with fallback
        $default_costs = ['upload'=>0,'engrave'=>0,'cartoon'=>1,'txt2img'=>1,'printable'=>1];
        $costs_json = get_option('teesney_tool_costs', wp_json_encode($default_costs));
        $costs = json_decode($costs_json, true);
        if (!is_array($costs)) $costs = $default_costs;

        echo '<div class="teesney-tools-grid special-style" >';
        foreach ($default_tools as $slug => $tool) {
            $title = esc_html($tool['title']);
            $desc  = esc_html($tool['desc']);
            $icon  = esc_html($tool['icon']);
            $cost  = isset($costs[$slug]) ? intval($costs[$slug]) : 0;
            $cost_label = $cost > 0 ? esc_html($cost) . ' coin' . ($cost > 1 ? 's' : '') : 'Free';

            echo '<div class="teesney-tool-card" data-tool="' . esc_attr($slug) . '" style="width:220px;border:1px solid #eee;padding:12px;border-radius:6px;background:#fff;">';
            echo '<div style="font-size:28px;margin-bottom:8px;">' . $icon . '</div>';
            echo '<h3 style="margin:0 0 6px 0;">' . $title . '</h3>';
            echo '<div style="color:#666;font-size:13px;margin-bottom:10px;">' . $desc . '</div>';
            echo '<div class="card-names">';
            echo '<div style="font-weight:600;">' . $cost_label . '</div>';
            echo '<div><button class="button teesney-open-tool" data-tool="' . esc_attr($slug) . '">Use</button></div>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';

        // Modal HTML
        ?>
        <div id="teesney-entry-modal" style="display:none;position:fixed;z-index:99999;left:0;top:0;width:100%;height:100%;background:rgba(0,0,0,0.5);">
            <div style="max-width:600px;margin:6% auto;background:#fff;border-radius:8px;padding:20px;position:relative;">
                <button id="teesney-entry-close" style="position:absolute;right:12px;top:12px;border:0;background:transparent;font-size:20px;">&times;</button>
                <div id="teesney-entry-content">
                    <div style="text-align:center;padding:30px 10px;color:#666;">Loading…</div>
                </div>
            </div>
        </div>
        <script>
        (function($){
            function openModal(html){$('#teesney-entry-content').html(html);$('#teesney-entry-modal').fadeIn(150);}
            function closeModal(){$('#teesney-entry-modal').fadeOut(120,function(){$('#teesney-entry-content').html('');});}

            $(document).on('click','.teesney-open-tool',function(e){
                e.preventDefault();
                var tool=$(this).data('tool');
                openModal('<div style="text-align:center;padding:40px 10px;">Checking...<br/><br/><div class="spinner"></div></div>');

                $.post(TeesneyAjax.ajax_url,{
                    action:'teesney_enter_tool',
                    nonce:TeesneyAjax.nonce,
                    mode:'check',
                    tool:tool
                },function(resp){
                    if(!resp||!resp.success){
                        var msg=(resp&&resp.data&&resp.data.message)?resp.data.message:'Unknown error';
                        openModal('<div style="padding:18px;color:#c00;">'+msg+'</div>');
                        return;
                    }
                    var data=resp.data;
                    if(data.status==='login_required'){
                       html+='<div class="fll-wpages w-100">';
                        
                          
                       
                            html+='<div class="right-div-text text-align: center;">';
                                var html='<h2 style="font-weight:700; text-align: center;">Please sign in or register</h2>';
                                 html+='<img style="width:49%;  margin: auto; text-align: center; display:block;"g src="https://icontrove.com/projects/teensy/wp-content/uploads/2025/09/banner-pic10.png" alt="nams"/>';
                                html+='<p>You need an account to use this tool. New users get <strong>3 free coins</strong> on signup.</p>';
                                html+='<div class="modls-group" style="margin-top:18px; display:flex; justify-content: center; width:100%; align-items: center;">';
                                    html+='<p class="only-flex" style="margin-top:18px;  justify-content: center; width:100%; align-items: center;"><a class="button button-primary" href="'+data.login_url+'">Log in</a> ';
                                    if(data.register_url)html+='<a class="button" href="'+data.register_url+'">Register</a>';
                                    html+='</p>';
                                html+='</div>';
                            html+='</div>';
                        html+='</div>';
                        openModal(html);
                        return;
                    }

                    // show tool details modal
                    var costDisplay = (data.cost && data.cost > 0) ? data.cost + ' coin(s)' : 'Free';
                    
                    var html='<h2 style=" text-align: center; font-weight:700; ">'+data.tool_title+'</h2>';
                    html+='<img style="width:49%;  margin: auto; text-align: center; display:block;"  src="https://icontrove.com/projects/teensy/wp-content/uploads/2025/09/banner-pic10.png" alt="nams"/>';
                    html+='<p style="color:#666;  text-align: center;">Cost: <strong>'+costDisplay+'</strong></p>';
                    html+='<p style="color:#333;font-size:16px;  text-align: center;">Your balance: <strong>'+data.balance+' coin(s)</strong></p>';
                    html+='<div class="modls-group only-flex" style="margin-top:18px;  justify-content: center; width:100%; align-items: center;">';
                    html+='<button id="teesney-continue-tool" class="button button-primary" data-tool="'+tool+'">Continue</button> ';
                    html+='<a class="button" href="'+data.coin_shop_url+'">Buy coins</a>';
                    html+='</div>';
                    openModal(html);
                },'json').fail(function(){
                    openModal('<div style="padding:18px;color:#c00;">Request failed. Please reload and try again.</div>');
                });
            });

            $(document).on('click','#teesney-continue-tool',function(e){
                e.preventDefault();
                var tool=$(this).data('tool');
                $('#teesney-continue-tool').prop('disabled',true).text('Processing…');
                $.post(TeesneyAjax.ajax_url,{
                    action:'teesney_enter_tool',
                    nonce:TeesneyAjax.nonce,
                    mode:'enter',
                    tool:tool
                },function(resp){
                    if(!resp||!resp.success){
                        alert((resp&&resp.data&&resp.data.message)?resp.data.message:'Could not start tool.');
                        $('#teesney-continue-tool').prop('disabled',false).text('Continue');
                        return;
                    }
                    var url=resp.data.redirect_url;
                    if(url){window.location.href=url;}
                    else{$('#teesney-entry-content').html('<div style="padding:18px;">Unknown destination.</div>');}
                },'json').fail(function(){
                    alert('Network error. Please try again.');
                    $('#teesney-continue-tool').prop('disabled',false).text('Continue');
                });
            });

            $(document).on('click','#teesney-entry-close',function(e){e.preventDefault();closeModal();});
            $(document).on('click','#teesney-entry-modal',function(e){if(e.target.id==='teesney-entry-modal'){closeModal();}});
        })(jQuery);
        </script>
        <?php

        return ob_get_clean();
    }

    /**
     * AJAX: Check or Enter tool
     */
    public static function ajax_enter_tool() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'],'teesney_ajax_nonce')) {
            wp_send_json_error(['message'=>'Invalid nonce'],400);
        }

        $mode = sanitize_text_field($_POST['mode'] ?? 'check');
        $tool = sanitize_text_field($_POST['tool'] ?? 'upload');

        $default_costs = ['upload'=>0,'engrave'=>0,'cartoon'=>1,'txt2img'=>1,'printable'=>1];
        $costs = json_decode(get_option('teesney_tool_costs', wp_json_encode($default_costs)), true);
        if (!is_array($costs)) $costs = $default_costs;
        $cost = isset($costs[$tool]) ? intval($costs[$tool]) : 0;

        if ($mode === 'check') {
            if (!is_user_logged_in()) {
                wp_send_json_success([
                    'status'=>'login_required',
                    'login_url'=>wp_login_url(),
                    'register_url'=>function_exists('wp_registration_url')?wp_registration_url():''
                ]);
            }
            $user_id = get_current_user_id();
            $balance = 0;
            if (class_exists('Teesney_Wallet')) {
                try { $balance = intval(Teesney_Wallet::get_balance($user_id)); } catch (Throwable $e) {}
            }
            $coin_shop = get_page_by_title('Coin Shop');
            $coin_shop_url = $coin_shop ? get_permalink($coin_shop) : admin_url('admin.php?page=teesney-wallet');
            wp_send_json_success([
                'status'=>'ok',
                'balance'=>$balance,
                'cost'=>$cost,
                'tool_title'=>self::get_tool_title($tool),
                'coin_shop_url'=>$coin_shop_url
            ]);
        }

        if ($mode === 'enter') {
            if (!is_user_logged_in()) wp_send_json_error(['message'=>'You must be logged in'],403);

            $user_id = get_current_user_id();

            // deduct only if cost > 0
            if ($cost > 0 && class_exists('Teesney_Wallet')) {
                try {
                    $ok = Teesney_Wallet::deduct_coins($user_id, $cost);
                    if (!$ok) wp_send_json_error(['message'=>'Insufficient coins.'],402);
                    if (class_exists('Teesney_Transactions')) {
                        Teesney_Transactions::record($user_id,-$cost,'tool_entry','Entered tool: '.$tool,0);
                    }
                } catch (Throwable $e) {
                    wp_send_json_error(['message'=>'Wallet deduction failed.'],500);
                }
            }

            $gallery = get_page_by_title('Design Gallery');
            $redirect = add_query_arg(['teesney_tool'=>$tool], $gallery ? get_permalink($gallery) : home_url('/'));
            wp_send_json_success(['redirect_url'=>$redirect]);
        }

        wp_send_json_error(['message'=>'Invalid mode'],400);
    }

    private static function get_tool_title($slug) {
        $map = [
            'upload'=>'Upload Customizer',
            'cartoon'=>'Cartoon & Sketch',
            'txt2img'=>'Text to Image',
            'printable'=>'Printable Business',
            'engrave'=>'Laser Engraving'
        ];
        return $map[$slug] ?? ucfirst($slug);
    }
}

add_action('wp_ajax_teesney_enter_tool', ['Teesney_Entry_Page','ajax_enter_tool']);
add_action('wp_ajax_nopriv_teesney_enter_tool', ['Teesney_Entry_Page','ajax_enter_tool']);
