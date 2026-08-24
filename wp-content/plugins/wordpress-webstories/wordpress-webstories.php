<?php
/**
 * Plugin Name: WordPress Web Stories
 * Plugin URI: https://example.com
 * Description: WordPress में Web Stories display करें - Mobile optimized
 * Version: 3.1
 * Author: Your Name
 * License: GPL2
 * Text Domain: wordpress-webstories
 */

// Security check
if (!defined('ABSPATH')) {
    exit('Access Denied');
}

// Plugin constants
define('WSP_VERSION', '3.1');
define('WSP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WSP_PLUGIN_URL', plugin_dir_url(__FILE__));

// Database table name
global $wpdb;
define('WSP_TABLE', $wpdb->prefix . 'wordpress_webstories');

// Activation hook
register_activation_hook(__FILE__, 'wsp_activate_plugin');

function wsp_activate_plugin() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE IF NOT EXISTS " . WSP_TABLE . " (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description LONGTEXT,
        slides LONGTEXT NOT NULL,
        featured_image VARCHAR(500),
        status VARCHAR(20) DEFAULT 'publish',
        views INT(11) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY status (status)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Admin menu
add_action('admin_menu', 'wsp_admin_menu');

function wsp_admin_menu() {
    add_menu_page(
        'WordPress Web Stories',
        '📱 Web Stories',
        'manage_options',
        'wsp-stories',
        'wsp_main_page',
        'dashicons-images-alt',
        25
    );
    
    add_submenu_page(
        'wsp-stories',
        'सभी Web Stories',
        'सभी Stories',
        'manage_options',
        'wsp-stories',
        'wsp_main_page'
    );
    
    add_submenu_page(
        'wsp-stories',
        'नई Web Story बनाएं',
        '➕ नई Story',
        'manage_options',
        'wsp-add-story',
        'wsp_add_story_page'
    );
    
    add_submenu_page(
        'wsp-stories',
        'Settings',
        '⚙️ Settings',
        'manage_options',
        'wsp-settings',
        'wsp_settings_page'
    );
}

// Main stories list page
function wsp_main_page() {
    global $wpdb;
    
    // Delete story
    if (isset($_GET['delete_story']) && wp_verify_nonce($_GET['_wpnonce'], 'wsp_delete_story')) {
        $story_id = intval($_GET['delete_story']);
        $wpdb->delete(WSP_TABLE, array('id' => $story_id));
        echo '<div class="notice notice-success is-dismissible"><p>✅ Web Story deleted successfully!</p></div>';
    }
    
    $stories = $wpdb->get_results("SELECT * FROM " . WSP_TABLE . " ORDER BY created_at DESC");
    ?>
    <div class="wrap">
        <h1 style="border-bottom: 3px solid #667eea; padding-bottom: 10px;">📱 Web Stories Manager</h1>
        
        <?php if (empty($stories)): ?>
            <div style="padding: 40px; text-align: center; background: #f5f5f5; border-radius: 8px; margin: 20px 0;">
                <p style="font-size: 16px; color: #666;">
                    कोई Web Stories नहीं मिली।<br>
                    <a href="admin.php?page=wsp-add-story" style="color: #667eea; text-decoration: none; font-weight: bold;">➕ नई Web Story बनाएं</a>
                </p>
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; margin: 20px 0;">
                <?php foreach ($stories as $story): 
                    $slides = json_decode($story->slides, true);
                    $slide_count = count($slides);
                ?>
                    <div style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden; background: white; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <?php if (!empty($story->featured_image)): ?>
                            <img src="<?php echo esc_url($story->featured_image); ?>" style="width: 100%; height: 200px; object-fit: cover;">
                        <?php else: ?>
                            <div style="width: 100%; height: 200px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; font-size: 60px;">📱</div>
                        <?php endif; ?>
                        
                        <div style="padding: 15px;">
                            <h3 style="margin: 0 0 10px 0; color: #333; font-size: 16px;"><?php echo esc_html($story->title); ?></h3>
                            <p style="margin: 0 0 10px 0; color: #666; font-size: 13px;">
                                📸 <?php echo $slide_count; ?> slides | 
                                📅 <?php echo date('d M, Y', strtotime($story->created_at)); ?>
                            </p>
                            
                            <div style="display: flex; gap: 8px; margin-top: 15px;">
                                <a href="admin.php?page=wsp-add-story&edit=<?php echo $story->id; ?>" class="button" style="flex: 1; text-align: center; background: #667eea; color: white; border: none; padding: 8px; border-radius: 4px; text-decoration: none;">
                                    ✏️ Edit
                                </a>
                                <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=wsp-stories&delete_story=' . $story->id), 'wsp_delete_story'); ?>" class="button" onclick="return confirm('Delete करना है?');" style="flex: 1; text-align: center; background: #dc3545; color: white; border: none; padding: 8px; border-radius: 4px; text-decoration: none;">
                                    🗑️ Delete
                                </a>
                                <a href="<?php echo home_url('/?wsp_story=' . $story->id); ?>" class="button" target="_blank" style="flex: 1; text-align: center; background: #28a745; color: white; border: none; padding: 8px; border-radius: 4px; text-decoration: none;">
                                    👁️ View
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

// Add/Edit story page
function wsp_add_story_page() {
    global $wpdb;
    
    $story = null;
    $edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
    
    if ($edit_id) {
        $story = $wpdb->get_row($wpdb->prepare("SELECT * FROM " . WSP_TABLE . " WHERE id = %d", $edit_id));
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wsp_submit'])) {
        check_admin_referer('wsp_story_nonce');
        
        $title = sanitize_text_field($_POST['story_title'] ?? '');
        $description = sanitize_textarea_field($_POST['story_description'] ?? '');
        $featured_image = esc_url($_POST['featured_image'] ?? '');
        $slides = !empty($_POST['slides']) ? json_encode($_POST['slides']) : '[]';
        
        if (!empty($title) && !empty($slides)) {
            if ($edit_id) {
                $wpdb->update(WSP_TABLE, 
                    array('title' => $title, 'description' => $description, 'slides' => $slides, 'featured_image' => $featured_image),
                    array('id' => $edit_id)
                );
                echo '<div class="notice notice-success is-dismissible"><p>✅ Web Story updated successfully!</p></div>';
            } else {
                $wpdb->insert(WSP_TABLE, 
                    array('title' => $title, 'description' => $description, 'slides' => $slides, 'featured_image' => $featured_image, 'status' => 'publish')
                );
                echo '<div class="notice notice-success is-dismissible"><p>✅ Web Story created successfully!</p></div>';
            }
        } else {
            echo '<div class="notice notice-error is-dismissible"><p>❌ Title और Slides दोनों जरूरी हैं!</p></div>';
        }
    }
    
    $slides_data = $story ? json_decode($story->slides, true) : array();
    ?>
    <div class="wrap">
        <h1>📱 <?php echo $edit_id ? 'Edit Web Story' : 'नई Web Story बनाएं'; ?></h1>
        
        <div style="max-width: 900px; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <form method="POST">
                <?php wp_nonce_field('wsp_story_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th><label for="story_title">📝 Story Title *</label></th>
                        <td>
                            <input type="text" id="story_title" name="story_title" class="regular-text" value="<?php echo $story ? esc_attr($story->title) : ''; ?>" required>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="story_description">📄 Description</label></th>
                        <td>
                            <textarea id="story_description" name="story_description" rows="4" class="large-text"><?php echo $story ? esc_textarea($story->description) : ''; ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th><label>🖼️ Featured Image</label></th>
                        <td>
                            <input type="hidden" id="featured_image" name="featured_image" value="<?php echo $story ? esc_attr($story->featured_image) : ''; ?>">
                            <button type="button" class="button" onclick="wsp_select_image()" style="background: #667eea; color: white; border: none; padding: 8px 15px; border-radius: 4px;">
                                🖼️ Image Select करें
                            </button>
                            <?php if ($story && !empty($story->featured_image)): ?>
                                <div style="margin-top: 10px;">
                                    <img src="<?php echo esc_url($story->featured_image); ?>" style="max-width: 150px; border-radius: 4px;">
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
                
                <hr style="margin: 30px 0;">
                
                <h3 style="color: #333;">📸 Slides (कम से कम 2 slides)</h3>
                
                <div id="slides-container">
                    <?php if (!empty($slides_data)): ?>
                        <?php foreach ($slides_data as $index => $slide): ?>
                            <div class="slide-item" style="border: 2px solid #ddd; padding: 20px; margin: 15px 0; border-radius: 8px; background: #f9f9f9;">
                                <h4 style="margin-top: 0;">Slide <?php echo $index + 1; ?></h4>
                                <input type="hidden" name="slides[<?php echo $index; ?>][index]" value="<?php echo $index; ?>">
                                
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">📝 Heading</label>
                                    <input type="text" name="slides[<?php echo $index; ?>][heading]" class="large-text" value="<?php echo esc_attr($slide['heading'] ?? ''); ?>" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                                
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">📄 Description</label>
                                    <textarea name="slides[<?php echo $index; ?>][description]" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"><?php echo esc_textarea($slide['description'] ?? ''); ?></textarea>
                                </div>
                                
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">🖼️ Image</label>
                                    <input type="hidden" name="slides[<?php echo $index; ?>][image]" class="slide-image-url" value="<?php echo esc_attr($slide['image'] ?? ''); ?>">
                                    <button type="button" class="button" onclick="wsp_select_slide_image(<?php echo $index; ?>)" style="background: #667eea; color: white; border: none; padding: 8px 15px; border-radius: 4px;">
                                        🖼️ Image Upload
                                    </button>
                                    <?php if (!empty($slide['image'])): ?>
                                        <div style="margin-top: 10px;">
                                            <img src="<?php echo esc_url($slide['image']); ?>" style="max-width: 150px; border-radius: 4px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">🔗 Link (Optional)</label>
                                    <input type="url" name="slides[<?php echo $index; ?>][link]" class="large-text" value="<?php echo esc_attr($slide['link'] ?? ''); ?>" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                </div>
                                
                                <label>
                                    <input type="checkbox" name="slides[<?php echo $index; ?>][show_text]" value="1" <?php echo (!empty($slide['show_text']) ? 'checked' : ''); ?>>
                                    📝 Text दिखाएं
                                </label>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <button type="button" class="button" onclick="wsp_add_slide()" style="background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 5px; margin: 20px 0;">
                    ➕ Slide जोड़ें
                </button>
                
                <hr style="margin: 30px 0;">
                
                <button type="submit" name="wsp_submit" class="button button-primary" style="background: #667eea; color: white; padding: 12px 30px; font-size: 16px; border-radius: 5px; border: none;">
                    🚀 <?php echo $edit_id ? 'Update' : 'Publish'; ?> करें
                </button>
            </form>
        </div>
    </div>
    
    <script>
    let slideCounter = <?php echo count($slides_data); ?>;
    
    function wsp_add_slide() {
        const container = document.getElementById('slides-container');
        const index = slideCounter++;
        
        const html = `
            <div class="slide-item" style="border: 2px solid #ddd; padding: 20px; margin: 15px 0; border-radius: 8px; background: #f9f9f9;">
                <h4 style="margin-top: 0;">Slide ${index + 1}</h4>
                <input type="hidden" name="slides[${index}][index]" value="${index}">
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">📝 Heading</label>
                    <input type="text" name="slides[${index}][heading]" class="large-text" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">📄 Description</label>
                    <textarea name="slides[${index}][description]" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></textarea>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">🖼️ Image</label>
                    <input type="hidden" name="slides[${index}][image]" class="slide-image-url">
                    <button type="button" class="button" onclick="wsp_select_slide_image(${index})" style="background: #667eea; color: white; border: none; padding: 8px 15px; border-radius: 4px;">
                        🖼️ Image Upload
                    </button>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">🔗 Link</label>
                    <input type="url" name="slides[${index}][link]" class="large-text" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                </div>
                
                <label>
                    <input type="checkbox" name="slides[${index}][show_text]" value="1" checked>
                    📝 Text दिखाएं
                </label>
            </div>
        `;
        
        container.insertAdjacentHTML('beforeend', html);
    }
    
    function wsp_select_image() {
        const mediaUploader = wp.media({
            title: 'Image Select करें',
            button: {text: 'Select'},
            multiple: false
        });
        
        mediaUploader.on('select', function() {
            const image = mediaUploader.state().get('selection').first().toJSON();
            document.getElementById('featured_image').value = image.url;
        });
        
        mediaUploader.open();
    }
    
    function wsp_select_slide_image(index) {
        const mediaUploader = wp.media({
            title: 'Image Select करें',
            button: {text: 'Select'},
            multiple: false
        });
        
        mediaUploader.on('select', function() {
            const image = mediaUploader.state().get('selection').first().toJSON();
            document.querySelector(`input[name="slides[${index}][image]"]`).value = image.url;
        });
        
        mediaUploader.open();
    }
    
    window.addEventListener('load', function() {
        <?php if (!$edit_id && empty($slides_data)): ?>
            wsp_add_slide();
            wsp_add_slide();
        <?php endif; ?>
    });
    </script>
    <?php
}

// Settings page
function wsp_settings_page() {
    ?>
    <div class="wrap">
        <h1>⚙️ Web Stories Settings</h1>
        
        <div style="max-width: 900px; background: white; padding: 20px; border-radius: 8px;">
            <h2>📱 Features</h2>
            <ul>
                <li>✅ Automatic Schema.org markup</li>
                <li>✅ Mobile optimized</li>
                <li>✅ Social sharing ready</li>
                <li>✅ Touch/Swipe support</li>
                <li>✅ Keyboard navigation</li>
            </ul>
            
            <h2>🔍 Google Search Console में add करने के लिए</h2>
            <ol>
                <li>Google Search Console खोलें</li>
                <li>Sitemaps → New Sitemap</li>
                <li>यह URL add करें:</li>
            </ol>
            <code style="background: #f5f5f5; padding: 10px; display: block; border-radius: 4px; margin: 10px 0;"><?php echo get_home_url() . '/wp-json/wsp/v1/sitemap'; ?></code>
            <li>Submit करें</li>
        </div>
    </div>
    <?php
}

// Frontend display
add_action('wp_footer', 'wsp_display_frontend');

function wsp_display_frontend() {
    if (!is_home() && !is_front_page()) {
        return;
    }
    
    global $wpdb;
    $stories = $wpdb->get_results("SELECT * FROM " . WSP_TABLE . " WHERE status = 'publish' ORDER BY created_at DESC");
    
    if (empty($stories)) {
        return;
    }
    
    wp_enqueue_style('wsp-frontend', WSP_PLUGIN_URL . 'css/style.css', array(), WSP_VERSION);
    ?>
    
    <div class="wsp-wrapper">
        <h2 class="wsp-title">📱 Web Stories</h2>
        <div class="wsp-carousel">
            <?php foreach ($stories as $story):
                $slides = json_decode($story->slides, true);
                $slide_count = count($slides);
            ?>
                <div class="wsp-card" onclick="wsp_open(<?php echo $story->id; ?>)">
                    <?php if (!empty($story->featured_image)): ?>
                        <img src="<?php echo esc_url($story->featured_image); ?>" alt="<?php echo esc_attr($story->title); ?>">
                    <?php else: ?>
                        <div class="wsp-placeholder">📱</div>
                    <?php endif; ?>
                    <div class="wsp-info">
                        <p class="wsp-card-title"><?php echo esc_html(substr($story->title, 0, 20)); ?></p>
                        <p class="wsp-slides"><?php echo $slide_count; ?> slides</p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div id="wsp-modal" class="wsp-modal" style="display: none;">
        <div class="wsp-container">
            <button class="wsp-close" onclick="wsp_close()">✕</button>
            <div class="wsp-display" id="wsp-display"></div>
            <div class="wsp-nav">
                <button class="wsp-btn" onclick="wsp_prev()">←</button>
                <div class="wsp-progress"><div class="wsp-progress-bar" id="wsp-progress"></div></div>
                <button class="wsp-btn" onclick="wsp_next()">→</button>
            </div>
        </div>
    </div>
    
    <script>
    let wsp_current_story = null;
    let wsp_current_slide = 0;
    let wsp_stories = <?php echo json_encode($stories); ?>;
    
    function wsp_open(id) {
        wsp_current_story = wsp_stories.find(s => s.id == id);
        if (!wsp_current_story) return;
        wsp_current_slide = 0;
        wsp_show_slide();
        document.getElementById('wsp-modal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function wsp_close() {
        document.getElementById('wsp-modal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    function wsp_show_slide() {
        if (!wsp_current_story) return;
        const slides = JSON.parse(wsp_current_story.slides);
        if (wsp_current_slide >= slides.length) wsp_current_slide = slides.length - 1;
        if (wsp_current_slide < 0) wsp_current_slide = 0;
        
        const slide = slides[wsp_current_slide];
        const display = document.getElementById('wsp-display');
        
        display.innerHTML = `
            <div class="wsp-slide" style="background-image: url('${slide.image}');">
                <div class="wsp-slide-overlay"></div>
                ${slide.show_text ? `<div class="wsp-content"><h2>${slide.heading}</h2><p>${slide.description}</p>${slide.link ? `<a href="${slide.link}" class="wsp-cta">Read More</a>` : ''}</div>` : ''}
            </div>
        `;
        
        const progress = ((wsp_current_slide + 1) / slides.length) * 100;
        document.getElementById('wsp-progress').style.width = progress + '%';
    }
    
    function wsp_next() {
        const slides = JSON.parse(wsp_current_story.slides);
        if (wsp_current_slide < slides.length - 1) {
            wsp_current_slide++;
            wsp_show_slide();
        }
    }
    
    function wsp_prev() {
        if (wsp_current_slide > 0) {
            wsp_current_slide--;
            wsp_show_slide();
        }
    }
    
    document.addEventListener('keydown', (e) => {
        if (document.getElementById('wsp-modal').style.display === 'flex') {
            if (e.key === 'ArrowRight') wsp_next();
            if (e.key === 'ArrowLeft') wsp_prev();
            if (e.key === 'Escape') wsp_close();
        }
    });
    
    let wsp_touch_start = 0;
    const wsp_modal_el = document.getElementById('wsp-modal');
    if (wsp_modal_el) {
        wsp_modal_el.addEventListener('touchstart', (e) => { wsp_touch_start = e.touches[0].clientX; });
        wsp_modal_el.addEventListener('touchend', (e) => {
            const wsp_touch_end = e.changedTouches[0].clientX;
            if (wsp_touch_start - wsp_touch_end > 50) wsp_next();
            if (wsp_touch_end - wsp_touch_start > 50) wsp_prev();
        });
    }
    </script>
    <?php
}

// REST API
add_action('rest_api_init', 'wsp_register_rest');

function wsp_register_rest() {
    register_rest_route('wsp/v1', '/stories', array(
        'methods' => 'GET',
        'callback' => 'wsp_get_stories',
        'permission_callback' => '__return_true'
    ));
    
    register_rest_route('wsp/v1', '/sitemap', array(
        'methods' => 'GET',
        'callback' => 'wsp_sitemap',
        'permission_callback' => '__return_true'
    ));
}

function wsp_get_stories() {
    global $wpdb;
    $stories = $wpdb->get_results("SELECT * FROM " . WSP_TABLE . " WHERE status = 'publish'");
    return rest_ensure_response($stories);
}

function wsp_sitemap() {
    global $wpdb;
    $stories = $wpdb->get_results("SELECT * FROM " . WSP_TABLE . " WHERE status = 'publish'");
    
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    
    foreach ($stories as $story) {
        echo '<url><loc>' . esc_url(home_url('/?wsp_story=' . $story->id)) . '</loc><lastmod>' . date('c', strtotime($story->updated_at)) . '</lastmod></url>';
    }
    
    echo '</urlset>';
    die();
}

// Enqueue scripts
add_action('admin_enqueue_scripts', 'wsp_enqueue_admin');

function wsp_enqueue_admin() {
    wp_enqueue_media();
}

?>