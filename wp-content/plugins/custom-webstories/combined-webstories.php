<?php
/**
 * Plugin Name: Combined Web Stories (पुरानी + नई)
 * Description: पुरानी और नई Web Stories को एक साथ दिखाएं
 * Version: 1.0
 * Author: Your Name
 * License: GPL2
 */

// Direct access को रोकें
if (!defined('ABSPATH')) {
    exit;
}

// Frontend में दोनों Web Stories display करें
add_action('wp_footer', 'cws_display_all_webstories');

function cws_display_all_webstories() {
    if (!is_home() && !is_front_page()) {
        return;
    }

    global $wpdb;
    
    // नई Web Stories (custom-webstories table से)
    $new_stories = array();
    $new_table = $wpdb->prefix . 'custom_webstories';
    
    if ($wpdb->get_var("SHOW TABLES LIKE '$new_table'") == $new_table) {
        $new_stories = $wpdb->get_results("SELECT * FROM $new_table WHERE status = 'published' ORDER BY created_date DESC");
    }
    
    // पुरानी Web Stories (sf_webstory_pages या अन्य table से)
    $old_stories = array();
    
    // तरीका 1: sf-webstory-pages plugin से
    $old_table_1 = $wpdb->prefix . 'sf_webstory_pages';
    if ($wpdb->get_var("SHOW TABLES LIKE '$old_table_1'") == $old_table_1) {
        $old_stories = array_merge($old_stories, (array)$wpdb->get_results("SELECT * FROM $old_table_1 WHERE status = 'publish' ORDER BY post_date DESC"));
    }
    
    // तरीका 2: Posts table से (अगर Web Stories post type में store हैं)
    $old_posts = $wpdb->get_results("
        SELECT ID, post_title, post_content, post_excerpt, post_date 
        FROM $wpdb->posts 
        WHERE post_type = 'web-story' 
        AND post_status = 'publish' 
        ORDER BY post_date DESC
    ");
    if ($old_posts) {
        $old_stories = array_merge($old_stories, (array)$old_posts);
    }
    
    // अगर कोई story नहीं है
    if (empty($new_stories) && empty($old_stories)) {
        return;
    }
    
    // सभी stories को merge करो
    $all_stories = array_merge($new_stories, $old_stories);
    
    ?>
    <link rel="stylesheet" href="<?php echo plugin_dir_url(__FILE__); ?>css/webstories.css">
    
    <div id="cws-webstories-container" class="cws-webstories-wrapper">
        <div class="cws-stories-slider">
            <h2 class="cws-section-title">📱 Web Stories</h2>
            <div class="cws-stories-carousel">
                <?php foreach ($all_stories as $story) {
                    // नई story के लिए
                    if (isset($story->slides)) {
                        $slides = json_decode($story->slides, true);
                        $slide_count = is_array($slides) ? count($slides) : 0;
                        $title = isset($story->title) ? $story->title : 'Story';
                        $image = isset($story->featured_image) ? $story->featured_image : '';
                        $id = $story->id;
                        $is_new = true;
                    }
                    // पुरानी story के लिए
                    else {
                        $slide_count = 1;
                        $title = isset($story->post_title) ? $story->post_title : 'Story';
                        $image = get_the_post_thumbnail_url($story->ID);
                        $id = $story->ID;
                        $is_new = false;
                    }
                    
                    if ($is_new) {
                        ?>
                        <div class="cws-story-item" onclick="cws_open_story(<?php echo $story->id; ?>)">
                            <?php if (!empty($image)) { ?>
                                <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($title); ?>">
                            <?php } else { ?>
                                <div class="cws-placeholder">📱</div>
                            <?php } ?>
                            <div class="cws-story-info">
                                <p class="cws-story-title"><?php echo esc_html(substr($title, 0, 20)); ?>...</p>
                                <p class="cws-slide-count"><?php echo $slide_count; ?> slides</p>
                            </div>
                        </div>
                        <?php
                    } else {
                        // पुरानी story को link से खोलो
                        $story_link = get_permalink($story->ID);
                        ?>
                        <div class="cws-story-item" onclick="window.location.href='<?php echo esc_url($story_link); ?>'">
                            <?php if ($image) { ?>
                                <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($title); ?>">
                            <?php } else { ?>
                                <div class="cws-placeholder">📱</div>
                            <?php } ?>
                            <div class="cws-story-info">
                                <p class="cws-story-title"><?php echo esc_html(substr($title, 0, 20)); ?>...</p>
                                <p class="cws-slide-count">👁️ View</p>
                            </div>
                        </div>
                        <?php
                    }
                } ?>
            </div>
        </div>
    </div>

    <!-- Web Story Modal/Viewer (सिर्फ नई stories के लिए) -->
    <div id="cws-story-viewer" class="cws-story-viewer-modal" style="display: none;">
        <div class="cws-viewer-container">
            <button class="cws-close-btn" onclick="cws_close_story()">✕</button>
            <div class="cws-story-display" id="cws-story-display"></div>
            <div class="cws-navigation">
                <button class="cws-nav-btn prev" onclick="cws_prev_slide()">←</button>
                <div class="cws-progress-bar">
                    <div id="cws-progress" class="cws-progress-fill"></div>
                </div>
                <button class="cws-nav-btn next" onclick="cws_next_slide()">→</button>
            </div>
        </div>
    </div>

    <script>
    let currentStory = null;
    let currentSlide = 0;
    let allNewStories = <?php echo json_encode($new_stories); ?>;

    function cws_open_story(storyId) {
        const story = allNewStories.find(s => s.id == storyId);
        if (!story) return;

        currentStory = story;
        currentSlide = 0;
        cws_display_slide();
        document.getElementById('cws-story-viewer').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function cws_close_story() {
        document.getElementById('cws-story-viewer').style.display = 'none';
        document.body.style.overflow = 'auto';
        currentStory = null;
    }

    function cws_display_slide() {
        if (!currentStory) return;

        const slides = JSON.parse(currentStory.slides);
        if (currentSlide >= slides.length) currentSlide = slides.length - 1;
        if (currentSlide < 0) currentSlide = 0;

        const slide = slides[currentSlide];
        const display = document.getElementById('cws-story-display');
        
        display.innerHTML = `
            <div class="cws-slide" style="background-image: url('${slide.image}');">
                <div class="cws-slide-overlay"></div>
                ${slide.show_text ? `
                    <div class="cws-slide-content">
                        <h2>${slide.heading}</h2>
                        <p>${slide.description}</p>
                        ${slide.link ? `<a href="${slide.link}" class="cws-cta-btn">Read More</a>` : ''}
                    </div>
                ` : ''}
            </div>
        `;

        const progress = ((currentSlide + 1) / slides.length) * 100;
        document.getElementById('cws-progress').style.width = progress + '%';
    }

    function cws_next_slide() {
        const slides = JSON.parse(currentStory.slides);
        if (currentSlide < slides.length - 1) {
            currentSlide++;
            cws_display_slide();
        }
    }

    function cws_prev_slide() {
        if (currentSlide > 0) {
            currentSlide--;
            cws_display_slide();
        }
    }

    // Keyboard navigation
    document.addEventListener('keydown', function(e) {
        if (document.getElementById('cws-story-viewer').style.display === 'flex') {
            if (e.key === 'ArrowRight') cws_next_slide();
            if (e.key === 'ArrowLeft') cws_prev_slide();
            if (e.key === 'Escape') cws_close_story();
        }
    });

    // Touch/Swipe support
    let touchStartX = 0;
    document.getElementById('cws-story-viewer')?.addEventListener('touchstart', function(e) {
        touchStartX = e.touches[0].clientX;
    });

    document.getElementById('cws-story-viewer')?.addEventListener('touchend', function(e) {
        const touchEndX = e.changedTouches[0].clientX;
        if (touchStartX - touchEndX > 50) cws_next_slide();
        if (touchEndX - touchStartX > 50) cws_prev_slide();
    });
    </script>
    <?php
}

// REST API endpoints
add_action('rest_api_init', 'cws_register_combined_rest_routes');

function cws_register_combined_rest_routes() {
    register_rest_route('cwstories/v1', '/all-stories', array(
        'methods' => 'GET',
        'callback' => 'cws_get_all_stories_api'
    ));
}

function cws_get_all_stories_api() {
    global $wpdb;
    
    $new_stories = array();
    $new_table = $wpdb->prefix . 'custom_webstories';
    
    if ($wpdb->get_var("SHOW TABLES LIKE '$new_table'") == $new_table) {
        $new_stories = $wpdb->get_results("SELECT * FROM $new_table WHERE status = 'published'");
    }
    
    $old_stories = $wpdb->get_results("
        SELECT ID as id, post_title as title, post_content as content, post_date as created_date 
        FROM $wpdb->posts 
        WHERE post_type = 'web-story' 
        AND post_status = 'publish'
    ");
    
    $all_stories = array_merge((array)$new_stories, (array)$old_stories);
    
    return rest_ensure_response($all_stories);
}

?>
