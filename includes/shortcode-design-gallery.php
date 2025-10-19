
<?php
if (!defined('ABSPATH')) exit;

class Teesney_Shortcode_Design_Gallery {
    public static function render($atts = []) {
        ob_start();

        try {
            // Get enabled categories
            $enabled = get_option('teesney_enabled_categories', []);
            if (!is_array($enabled)) $enabled = [];

            if (empty($enabled)) {
                echo '<div class="teesney-design-gallery"><p>No categories have been enabled for the Design Gallery. Go to Teesney Settings to configure.</p></div>';
                return ob_get_clean();
            }

            // Get variants
            $all_variants = get_option('teesney_category_variants', []);
            if (!is_array($all_variants)) $all_variants = [];

            // Get Choose Products page
            $choose_page = get_page_by_title('Choose Products');
            $choose_url = $choose_page ? get_permalink($choose_page) : home_url('/');
            $tool = isset($_GET['teesney_tool']) ? sanitize_text_field($_GET['teesney_tool']) : '';
            if ($tool) $choose_url = add_query_arg('teesney_tool', $tool, $choose_url);

            // Fetch terms
            $terms = get_terms([
                'taxonomy' => 'product_cat',
                'hide_empty' => false,
                'include' => $enabled,
            ]);

            echo '<div class="teesney-design-gallery">';

            // 🔍 AI Search Field with Voice
            echo '<div class="teesney-ai-search" style="margin-bottom: 30px; text-align:center;">';
            echo '<h2 style="margin-bottom: 10px;">Search Designs with AI</h2>';
            echo '<div class="serach-sections">';
            echo '<input type="text" id="teesney-ai-search-input" placeholder="Find the perfect themed gift..." style="padding:12px 16px;font-size:16px;" />';
            echo '<button id="teesney-ai-voice-btn" style="padding:12px 16px;border:none;cursor:pointer;">🎤</button>';
            echo '</div>';
            echo '<p id="teesney-ai-status" style="color:#777;margin-top:8px;font-size:14px;"></p>';
            echo '</div>';

            // 🧩 Display categories and variants
            if (!empty($terms) && !is_wp_error($terms)) {
                echo '<div class="teesney-cats-grid" style="display:flex;flex-direction:column;gap:36px;">';
                foreach ($terms as $t) {
                    if (!$t || empty($t->term_id)) continue;

                    $thumb_id = get_term_meta($t->term_id, 'thumbnail_id', true);
                    $cat_img = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'medium') : '';
                    $variants = isset($all_variants[$t->term_id]) ? $all_variants[$t->term_id] : [];

                    echo '<div class="teesney-design-category" data-category="' . esc_attr(strtolower($t->name)) . '" style="padding:0;margin-bottom:6px;">';
                    echo '<div style="display:flex;align-items:center;gap:16px;margin-bottom:12px;">';
                    if ($cat_img) {
                        echo '<div style=""><img src="' . esc_url($cat_img) . '" alt="' . esc_attr($t->name) . '" style="display:none; width:90px;height:auto;object-fit:cover;border:1px solid #eee;padding:6px;background:#fff;"/></div>';
                    }
                    echo '<div style="flex:1;"><h2 style="margin:0 0 20px 0; font-weight:700;">' . esc_html($t->name) . '</h2>';
                    if (!empty($t->description)) echo '<div style="color:#666;">' . esc_html($t->description) . '</div>';
                    echo '</div></div>';

                    // Variants
                    if (!empty($variants)) {
                        echo '<div class="teesney-variants-row carousel-track" style="margin-top:12px;">';
                        foreach ($variants as $v) {
                            $vname = isset($v['name']) ? $v['name'] : '';
                            $vimg = !empty($v['image_id']) ? wp_get_attachment_image_url(intval($v['image_id']), 'medium') : '';
                            $v_id = isset($v['id']) ? $v['id'] : '';
                            $link = add_query_arg([
                                'teesney_category' => $t->term_id,
                                'teesney_variant' => esc_attr($v_id),
                            ], $choose_url);

                            echo '<div class="teesney-variant carousel-slide" data-name="' . esc_attr(strtolower($vname)) . '" style="width:180px;border:1px solid #e7e7e7;padding:10px;background:#fff;text-align:center;border-radius:6px;">';
                            if ($vimg) {
                                echo '<a href="' . esc_url($link) . '" class="crad-img"><img src="' . esc_url($vimg) . '" alt="' . esc_attr($vname) . '" /></a>';
                            } else {
                                echo '<a href="' . esc_url($link) . '" style="display:inline-block;width:100%;height:120px;background:#f7f7f7;line-height:120px;border-radius:4px;color:#999;text-decoration:none;margin-bottom:8px;">No image</a>';
                            }
                            echo '<div style="font-size:14px;margin-top:4px;"><a class="testi" href="' . esc_url($link) . '" style="color:inherit;text-decoration:none;">' . esc_html($vname) . '</a></div>';
                            echo '</div>';
                        }
                        echo '</div>';
                    } else {
                        echo '<div style="margin-top:12px;color:#777;font-size:13px;">No variants configured for this category.</div>';
                    }

                    echo '</div>';
                }
                echo '</div>';
            } else {
                echo '<p>No categories found.</p>';
            }

            echo '</div>'; // close gallery wrapper
            ?>


<script>
const track = document.querySelector('.carousel-track');
const slides = document.querySelectorAll('.carousel-slide');
const next = document.querySelector('.next');
const prev = document.querySelector('.prev');

let index = 0;

function getSlidesToShow() {
  return window.innerWidth <= 768 ? 1 : 4;
}

function moveToSlide(i) {
  const slideWidth = slides[0].getBoundingClientRect().width;
  const slidesToShow = getSlidesToShow();
  const totalSlides = slides.length;

  index = (i + totalSlides) % totalSlides;
  track.style.transform = `translateX(-${index * (slideWidth)}px)`;
}

next.addEventListener('click', () => {
  index = (index + 1) % slides.length;
  moveToSlide(index);
});

prev.addEventListener('click', () => {
  index = (index - 1 + slides.length) % slides.length;
  moveToSlide(index);
});

window.addEventListener('resize', () => moveToSlide(index));

// Initial setup
moveToSlide(index);

</script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const input = document.getElementById('teesney-ai-search-input');
    const voiceBtn = document.getElementById('teesney-ai-voice-btn');
    const status = document.getElementById('teesney-ai-status');

    const allCategories = document.querySelectorAll('.teesney-design-category');
    const noResultMessage = document.createElement('div');
    noResultMessage.textContent = 'No matching designs found.';
    noResultMessage.style.textAlign = 'center';
    noResultMessage.style.color = '#666';
    noResultMessage.style.fontSize = '15px';
    noResultMessage.style.marginTop = '20px';
    noResultMessage.style.display = 'none';
    document.querySelector('.teesney-design-gallery').appendChild(noResultMessage);

    function filterDesigns(query) {
        query = query.trim().toLowerCase();
        let anyMatch = false;

        allCategories.forEach(cat => {
            const catName = (cat.dataset.category || '').toLowerCase();
            let matchFound = query === '' || catName.includes(query);

            // Search through variants inside category
            const variants = cat.querySelectorAll('.teesney-variant');
            variants.forEach(v => {
                const variantName = (v.dataset.name || '').toLowerCase();
                const match = query === '' || variantName.includes(query);
                v.style.display = match ? 'inline-block' : 'none';
                if (match) matchFound = true;
            });

            cat.style.display = matchFound ? 'block' : 'none';
            if (matchFound) anyMatch = true;
        });

        noResultMessage.style.display = anyMatch ? 'none' : 'block';
    }

    // Keyboard input filter
    input.addEventListener('keyup', e => filterDesigns(e.target.value));

    // --- Voice recognition setup ---
    if ('webkitSpeechRecognition' in window) {
        const recognition = new webkitSpeechRecognition();
        recognition.continuous = false;
        recognition.interimResults = false;
        recognition.lang = 'en-US';

        voiceBtn.addEventListener('click', () => {
            recognition.start();
            status.textContent = 'Listening... 🎙️';
            voiceBtn.style.background = '#ff884d';
        });

        recognition.onresult = (event) => {
            const transcript = event.results[0][0].transcript;
            input.value = transcript;
            status.textContent = 'You said: "' + transcript + '"';
            filterDesigns(transcript);
        };

        recognition.onerror = (err) => {
            status.textContent = 'Voice recognition error: ' + err.error;
        };

        recognition.onend = () => {
            status.textContent += ' (Stopped listening)';
            voiceBtn.style.background = '#ff5a00';
        };
    } else {
        voiceBtn.disabled = true;
        status.textContent = 'Voice search not supported in this browser.';
    }
});
</script>




            <?php
            return ob_get_clean();
        } catch (Throwable $ex) {
            if (defined('WP_DEBUG') && WP_DEBUG)
                error_log('[Teesney Design Gallery] Exception: ' . $ex->getMessage());
            echo '<div class="teesney-design-gallery"><p>An error occurred loading the gallery.</p></div>';
            return ob_get_clean();
        }
    }
}
