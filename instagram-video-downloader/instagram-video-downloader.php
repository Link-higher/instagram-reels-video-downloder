<?php
/**
 * Plugin Name: Instagram Video Downloader Pro
 * Version: 1.0.5
 * Description: Instagram & Reels video downloader with Apify API
 */

if (!defined('ABSPATH')) exit;

define('IVD_VERSION', '1.0.5');
define('IVD_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('IVD_PLUGIN_URL', plugin_dir_url(__FILE__));

class Instagram_Video_Downloader {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_shortcode('instagram_downloader', array($this, 'render_shortcode'));
        add_action('wp_ajax_ivd_download_video', array($this, 'download_video'));
        add_action('wp_ajax_nopriv_ivd_download_video', array($this, 'download_video'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    public function add_admin_menu() {
        add_menu_page('Instagram Downloader Settings', 'IG Downloader', 'manage_options', 'instagram-downloader', array($this, 'settings_page'), 'dashicons-download', 90);
    }
    
    public function register_settings() {
        register_setting('ivd_settings_group', 'ivd_apify_api_token');
        register_setting('ivd_settings_group', 'ivd_apify_actor_id');
        register_setting('ivd_settings_group', 'ivd_button_text');
    }
    
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1>📱 Instagram Video Downloader Settings</h1>
            
            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;">
                <h3 style="margin-top: 0;">⚠️ IMPORTANT: Test Your Actor First!</h3>
                <p><strong>Before using this plugin, test your actor in Apify Console:</strong></p>
                <ol>
                    <li>Go to <a href="https://console.apify.com/" target="_blank">Apify Console</a></li>
                    <li>Open your actor: <code>thenetaji/instagram-video-downloader</code></li>
                    <li>Click "Try it" and paste: <code>https://www.instagram.com/reels/DMXnXSEsQYd/</code></li>
                    <li>Check the <strong>INPUT tab</strong> to see the exact JSON format required</li>
                    <li>Copy that exact format and tell us what it looks like!</li>
                </ol>
            </div>
            
            <form method="post" action="options.php">
                <?php settings_fields('ivd_settings_group'); ?>
                
                <table class="form-table">
                    <tr>
                        <th><label>Apify API Token *</label></th>
                        <td>
                            <input type="text" name="ivd_apify_api_token" value="<?php echo esc_attr(get_option('ivd_apify_api_token')); ?>" class="regular-text" required />
                            <p class="description">Get from: <a href="https://console.apify.com/account/integrations" target="_blank">Apify Integrations</a></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th><label>Actor ID</label></th>
                        <td>
                            <input type="text" name="ivd_apify_actor_id" value="<?php echo esc_attr(get_option('ivd_apify_actor_id', 'apify/instagram-scraper')); ?>" class="regular-text" />
                            <p class="description">Recommended: <code>apify/instagram-scraper</code> (more reliable)</p>
                            <p class="description" style="color: #d32f2f;"><strong>⚠️ The old actor <code>thenetaji/instagram-video-downloader</code> is broken - it returns cached results!</strong></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th><label>Button Text</label></th>
                        <td>
                            <input type="text" name="ivd_button_text" value="<?php echo esc_attr(get_option('ivd_button_text', 'Download Video')); ?>" class="regular-text" />
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
            
            <hr>
            
            <div style="background: #f0f0f1; padding: 20px; border-radius: 8px;">
                <h2>🔍 Troubleshooting</h2>
                <p><strong>Getting "Invalid URL" errors?</strong></p>
                <ol>
                    <li>The actor might expect a different input format (not just <code>"urls": ["..."]</code>)</li>
                    <li>Try these alternative input formats in Apify Console:
                        <pre style="background: #fff; padding: 10px; border-radius: 4px; overflow-x: auto;">
// Format 1 (current):
{"urls": ["https://www.instagram.com/reels/DMXnXSEsQYd/"]}

// Format 2:
{"url": "https://www.instagram.com/reels/DMXnXSEsQYd/"}

// Format 3:
{"postUrls": ["https://www.instagram.com/reels/DMXnXSEsQYd/"]}

// Format 4:
{"directUrls": ["https://www.instagram.com/reels/DMXnXSEsQYd/"]}

// Format 5:
{"links": ["https://www.instagram.com/reels/DMXnXSEsQYd/"]}
                        </pre>
                    </li>
                    <li>Once you find the working format, tell us and we'll update the plugin!</li>
                </ol>
                
                <h3 style="margin-top: 20px;">Alternative Solution:</h3>
                <p>Try the official <code>apify/instagram-scraper</code> actor instead - it's more reliable!</p>
            </div>
        </div>
        <?php
    }
    
    public function enqueue_scripts() {
        wp_enqueue_style('ivd-styles', IVD_PLUGIN_URL . 'assets/style.css', array(), IVD_VERSION);
        wp_enqueue_script('ivd-script', IVD_PLUGIN_URL . 'assets/script.js', array('jquery'), IVD_VERSION, true);
        wp_localize_script('ivd-script', 'ivdAjax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ivd_nonce')
        ));
    }
    
 public function render_shortcode($atts) {
    ob_start();
    ?>
    <div class="ivd-main-wrapper">
        <!-- Top Tabs -->
        <div class="ivd-tabs">
            <div class="ivd-tab active">
                <span class="ivd-tab-icon">📹</span>
                <span>Video</span>
            </div>
            <div class="ivd-tab">
                <span class="ivd-tab-icon">📷</span>
                <span>Photo</span>
            </div>
            <div class="ivd-tab">
                <span class="ivd-tab-icon">🎬</span>
                <span>Reels</span>
            </div>
            <div class="ivd-tab">
                <span class="ivd-tab-icon">📖</span>
                <span>Story</span>
            </div>
            <div class="ivd-tab">
                <span class="ivd-tab-icon">⭐</span>
                <span>Highlights</span>
            </div>
        </div>

        <div class="ivd-container">
            <!-- Header -->
            <div class="ivd-header">
                <h1 class="ivd-title">Instagram Video Download</h1>
            </div>
            
            <!-- Form Section -->
            <div class="ivd-form-wrapper">
                <div class="ivd-input-wrapper">
                    <input type="text" id="ivd-url-input" placeholder="Paste link here" class="ivd-input" />
                    <button class="ivd-paste-btn" id="ivd-paste-btn">
                        <span>📋 Paste</span>
                    </button>
                </div>
                
                <button id="ivd-download-btn" class="ivd-download-btn">
                    <span class="ivd-btn-text"><?php echo esc_html(get_option('ivd_button_text', 'Download')); ?></span>
                    <span class="ivd-btn-loader" style="display: none;">
                        <svg class="ivd-spinner" viewBox="0 0 50 50">
                            <circle class="path" cx="25" cy="25" r="20" fill="none" stroke-width="5"></circle>
                        </svg>
                    </span>
                </button>
                
                <div id="ivd-message" class="ivd-message" style="display: none;"></div>
                
                <div id="ivd-result" class="ivd-result" style="display: none;">
                    <div class="ivd-video-preview">
                        <video id="ivd-video" controls></video>
                    </div>
                    <div class="ivd-download-actions">
                        <a id="ivd-download-link" href="#" download class="ivd-download-link">Download Video</a>
                    </div>
                </div>
            </div>

            <!-- Feature Tags -->
            <div class="ivd-tags">
                <span class="ivd-tag">Discover more</span>
                <span class="ivd-tag">📺 IGTV</span>
                <span class="ivd-tag">🎥 Video sharing tools</span>
                <span class="ivd-tag">📚 Instagram marketing ebooks</span>
                <span class="ivd-tag">📱 Android downloader app</span>
                <span class="ivd-tag">📲 mobile app</span>
                <span class="ivd-tag">📸 Photography courses online</span>
                <span class="ivd-tag">🎨 Graphic design software</span>
                <span class="ivd-tag">📱 Tripods phone mounts</span>
                <span class="ivd-tag">🎬 Digital video cameras</span>
                <span class="ivd-tag">⬇️ Video download service</span>
            </div>
        </div>
    </div>

    <!-- Bottom Content Section -->
    <div class="ivd-content-section">
        <div class="ivd-content-wrapper">
            <div class="ivd-content-text">
                <h2>Instagram Videos Download</h2>
                <p>Have you ever wanted to save a video from Instagram? Maybe you want to share it with someone else, or perhaps you want to keep it for later. Whatever the case may be, we have the tool for you. Instagram Video Downloader is a simple and easy-to-use tool that lets you download your videos from Instagram. It's never been easier to save and share your favorite Instagram videos with friends, family, and anyone who loves them as much as you do. With our simple and easy-to-use tool, you can download all the videos you want from Instagram and save them on your computer or mobile device.</p>
                <a href="#" class="ivd-cta-button">
                    <span>📚</span>
                    <span>Influencer marketing courses</span>
                </a>
            </div>
            <div class="ivd-content-image">
                <div class="ivd-ig-icon">
                    <div class="ivd-ig-icon-inner">
                        <div class="ivd-ig-camera"></div>
                        <div class="ivd-ig-dot"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
    
    public function download_video() {
        check_ajax_referer('ivd_nonce', 'nonce');
        
        $url = isset($_POST['url']) ? sanitize_text_field($_POST['url']) : '';
        
        error_log('[IVD] ========== NEW REQUEST ==========');
        error_log('[IVD] URL: ' . $url);
        
        if (empty($url)) {
            wp_send_json_error(array('message' => 'Please enter a URL'));
        }
        
        $api_token = get_option('ivd_apify_api_token');
        if (empty($api_token)) {
            wp_send_json_error(array('message' => 'API token not configured'));
        }
        
        $result = $this->fetch_from_apify($url);
        
        if ($result && isset($result['downloadUrl'])) {
            wp_send_json_success(array(
                'video_url' => $result['downloadUrl'],
                'message' => 'Video ready!',
                'filename' => 'instagram_video.mp4'
            ));
        } else {
            wp_send_json_error(array('message' => isset($result['error']) ? $result['error'] : 'Failed to fetch video'));
        }
    }
    
    private function fetch_from_apify($url) {
        $api_token = get_option('ivd_apify_api_token');
        $actor_id = get_option('ivd_apify_actor_id', 'thenetaji/instagram-video-downloader');
        
        // Clean URL
        $url = trim($url);
        if (!preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://' . $url;
        }
        $url = preg_replace('/^(https?:\/\/)instagram\.com/i', '$1www.instagram.com', $url);
        $url = preg_replace('/[?#].*$/', '', $url);
        $url = rtrim($url, '/');
        
        error_log('[IVD] Clean URL: ' . $url);
        error_log('[IVD] Using Actor: ' . $actor_id);
        
        // Try multiple input formats for different actors
        $input_formats = array(
            array('reel_urls' => array(array('url' => $url))),     // Format 0 - For scrapearchitect/instagram-reels-downloader (as object)
            array('reel_urls' => array($url)),                     // Format 1 - reel_urls as string array (alternate)
            array('startUrls' => array(array('url' => $url))),     // Format 2 - For apify/instagram-scraper
            array('startUrls' => array(array('url' => $url . '/'))), // Format 3 - With trailing slash
            array('videoUrls' => array($url)),                     // Format 4 - For thenetaji actor
            array('urls' => array($url)),                          // Format 5
            array('url' => $url),                                  // Format 6  
            array('postUrls' => array($url)),                      // Format 7
        );
        
        $normalized_actor_id = str_replace('/', '~', $actor_id);
        
        foreach ($input_formats as $index => $input) {
            error_log('[IVD] Trying format ' . $index . ': ' . json_encode($input));
            
            $run_url = sprintf(
                'https://api.apify.com/v2/acts/%s/runs?token=%s',
                rawurlencode($normalized_actor_id),
                $api_token
            );
            
            $response = wp_remote_post($run_url, array(
                'headers' => array('Content-Type' => 'application/json'),
                'body' => json_encode($input, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'timeout' => 120
            ));
            
            if (is_wp_error($response)) {
                error_log('[IVD] Format ' . $index . ' - WP Error: ' . $response->get_error_message());
                continue;
            }
            
            $code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            
            error_log('[IVD] Format ' . $index . ' - Response code: ' . $code);
            
            if ($code === 201 || $code === 200) {
                $data = json_decode($body, true);
                $run_id = isset($data['data']['id']) ? $data['data']['id'] : null;
                
                if ($run_id) {
                    error_log('[IVD] ✅ Format ' . $index . ' WORKED! Run ID: ' . $run_id);
                    return $this->poll_and_get_result($normalized_actor_id, $run_id, $api_token, $url);
                }
            } else {
                $error_data = json_decode($body, true);
                $error_msg = isset($error_data['error']['message']) ? $error_data['error']['message'] : 'Unknown error';
                error_log('[IVD] Format ' . $index . ' failed: ' . $error_msg);
            }
        }
        
        return array('error' => 'All actors failed. The video may be private, deleted, or Instagram is blocking access. Try a different public video.');
    }
    
    private function poll_and_get_result($actor_id, $run_id, $api_token, $requested_url = '') {
        $max_attempts = 90;
        $attempt = 0;
        
        while ($attempt < $max_attempts) {
            sleep(1);
            $attempt++;
            
            $status_url = sprintf(
                'https://api.apify.com/v2/acts/%s/runs/%s?token=%s',
                $actor_id,
                $run_id,
                $api_token
            );
            
            $response = wp_remote_get($status_url, array('timeout' => 30));
            
            if (is_wp_error($response)) {
                continue;
            }
            
            $data = json_decode(wp_remote_retrieve_body($response), true);
            $status = isset($data['data']['status']) ? $data['data']['status'] : null;
            
            if ($attempt % 10 === 0) {
                error_log('[IVD] Status (attempt ' . $attempt . '): ' . $status);
            }
            
            if ($status === 'SUCCEEDED') {
                $dataset_id = isset($data['data']['defaultDatasetId']) ? $data['data']['defaultDatasetId'] : null;
                
                if (!$dataset_id) {
                    return array('error' => 'No dataset ID returned');
                }
                
                $dataset_url = sprintf(
                    'https://api.apify.com/v2/datasets/%s/items?token=%s',
                    $dataset_id,
                    $api_token
                );
                
                $items_response = wp_remote_get($dataset_url, array('timeout' => 30));
                
                if (is_wp_error($items_response)) {
                    return array('error' => 'Failed to fetch dataset items');
                }
                
                $items = json_decode(wp_remote_retrieve_body($items_response), true);
                
                if (empty($items)) {
                    return array('error' => 'No results found for this URL');
                }
                
                // Check if first item is an error response (no_items, empty, etc)
                $first_item = $items[0];
                if (isset($first_item['error'])) {
                    $error_desc = isset($first_item['errorDescription']) ? $first_item['errorDescription'] : $first_item['error'];
                    error_log('[IVD] Actor returned error: ' . $error_desc);
                    return array('error' => 'The actor returned: ' . $error_desc . '. The video may be private, deleted, or Instagram is blocking access.');
                }
                
                // Extract video ID from requested URL for matching
                $requested_video_id = '';
                if (!empty($requested_url)) {
                    if (preg_match('#/(p|reel|reels|tv)/([A-Za-z0-9_-]+)#i', $requested_url, $matches)) {
                        $requested_video_id = $matches[2];
                        error_log('[IVD] Requested video ID: ' . $requested_video_id);
                    }
                }
                
                // First pass: try to find exact match by checking URL field
                foreach ($items as $item) {
                    $item_url = isset($item['url']) ? $item['url'] : '';
                    
                    // Check if the item's URL contains the requested video ID
                    if (!empty($item_url) && strpos($item_url, $requested_video_id) !== false) {
                        error_log('[IVD] Found exact match by URL field containing video ID: ' . $item_url);
                        $video_url = $this->extract_video_url_from_item($item);
                        if ($video_url) {
                            error_log('[IVD] Matched video URL: ' . $video_url);
                            return array('downloadUrl' => $video_url);
                        }
                    }
                    
                    // Also check fileTitle if it contains Instagram URL
                    $file_title = isset($item['fileTitle']) ? $item['fileTitle'] : '';
                    if (!empty($file_title) && strpos($file_title, $requested_video_id) !== false) {
                        error_log('[IVD] Found exact match by fileTitle containing video ID');
                        $video_url = $this->extract_video_url_from_item($item);
                        if ($video_url) {
                            error_log('[IVD] Matched video URL: ' . $video_url);
                            return array('downloadUrl' => $video_url);
                        }
                    }
                }
                
                // If no match found by ID, log all items and use first one with warning
                error_log('[IVD] No exact match found for video ID: ' . $requested_video_id);
                error_log('[IVD] Available items:');
                foreach ($items as $idx => $item) {
                    error_log('[IVD]   Item ' . $idx . ': url=' . (isset($item['url']) ? $item['url'] : 'N/A') . ', fileTitle=' . (isset($item['fileTitle']) ? $item['fileTitle'] : 'N/A'));
                }
                
                // Fallback: use first item
                $item = $items[0];
                error_log('[IVD] Using first item as fallback. Keys: ' . implode(', ', array_keys($item)));
                
                $video_url = $this->extract_video_url_from_item($item);
                if ($video_url) {
                    return array('downloadUrl' => $video_url);
                }
                
                error_log('[IVD] Full item structure: ' . json_encode($item, JSON_PRETTY_PRINT));
                return array('error' => 'Video URL not found in response. Check logs for full structure.');
                
            } elseif ($status === 'FAILED' || $status === 'ABORTED' || $status === 'TIMED-OUT') {
                return array('error' => 'Run ' . strtolower($status) . '. Check Apify logs.');
            }
        }
        
        return array('error' => 'Request timeout after 90 seconds');
    }
    
    private function extract_video_url_from_item($item) {
        // PRIORITY 1: Check download_links object (used by neuro-scraper actor)
        if (isset($item['download_links']) && is_array($item['download_links'])) {
            // Prefer merged_video (includes audio), fall back to video_without_audio
            if (!empty($item['download_links']['merged_video'])) {
                error_log('[IVD] Found video in download_links.merged_video');
                return $item['download_links']['merged_video'];
            }
            if (!empty($item['download_links']['video_without_audio'])) {
                error_log('[IVD] Found video in download_links.video_without_audio');
                return $item['download_links']['video_without_audio'];
            }
            if (!empty($item['download_links']['video'])) {
                error_log('[IVD] Found video in download_links.video');
                return $item['download_links']['video'];
            }
            // Check any other keys in download_links
            foreach ($item['download_links'] as $key => $url) {
                if (!empty($url) && is_string($url) && strpos($url, 'http') === 0) {
                    error_log('[IVD] Found video in download_links.' . $key);
                    return $url;
                }
            }
        }
        
        // PRIORITY 2: Check all_video_formats (used by scrapearchitect actor)
        if (isset($item['all_video_formats']) && is_array($item['all_video_formats']) && !empty($item['all_video_formats'])) {
            // Return the first available video format
            foreach ($item['all_video_formats'] as $format) {
                if (is_array($format) && isset($format['url']) && !empty($format['url'])) {
                    error_log('[IVD] Found video in all_video_formats[0].url');
                    return $format['url'];
                } elseif (is_string($format) && strpos($format, 'http') === 0) {
                    error_log('[IVD] Found video in all_video_formats[0]');
                    return $format;
                }
            }
        }
        
        // PRIORITY 3: Try to find ACTUAL video download URLs in standard fields (not Instagram page URLs)
        $video_fields = array(
            'video_url', 'videoUrl', 'downloadUrl', 
            'videoDownloadUrl', 'video', 'media_url', 'download_url',
            'displayUrl', 'mediaUrl', 'imgDisplay', 'productionUrl', 'src',
            'audio_url', 'audioUrl'
        );
        
        // First pass: look for actual CDN/download URLs (not instagram.com)
        foreach ($video_fields as $field) {
            if (isset($item[$field]) && !empty($item[$field]) && is_string($item[$field])) {
                $value = $item[$field];
                // Must be a URL and NOT an Instagram page URL
                if ((strpos($value, 'http') === 0 || strpos($value, 'blob') === 0 || strpos($value, 'data:video') === 0)) {
                    // Skip Instagram page URLs - we need actual video files
                    if (strpos($value, 'instagram.com') === false && strpos($value, 'blob:') !== 0) {
                        error_log('[IVD] Found video in field: ' . $field . ' = ' . substr($value, 0, 100));
                        return $value;
                    }
                }
            }
        }
        
        // Second pass: check nested structures
        if (isset($item['node']) && is_array($item['node'])) {
            foreach ($video_fields as $field) {
                if (isset($item['node'][$field]) && !empty($item['node'][$field])) {
                    $value = $item['node'][$field];
                    if ((strpos($value, 'http') === 0 || strpos($value, 'blob') === 0 || strpos($value, 'data:video') === 0)) {
                        if (strpos($value, 'instagram.com') === false && strpos($value, 'blob:') !== 0) {
                            error_log('[IVD] Found video in node.' . $field);
                            return $value;
                        }
                    }
                }
            }
        }
        
        // Third pass: check edge structure
        if (isset($item['edge']) && is_array($item['edge'])) {
            foreach ($video_fields as $field) {
                if (isset($item['edge'][$field]) && !empty($item['edge'][$field])) {
                    $value = $item['edge'][$field];
                    if ((strpos($value, 'http') === 0 || strpos($value, 'blob') === 0 || strpos($value, 'data:video') === 0)) {
                        if (strpos($value, 'instagram.com') === false && strpos($value, 'blob:') !== 0) {
                            error_log('[IVD] Found video in edge.' . $field);
                            return $value;
                        }
                    }
                }
            }
        }
        
        // No video URL found - log the full item structure for debugging
        error_log('[IVD] WARNING: No video download URL found. Full item structure:');
        error_log('[IVD] ' . json_encode($item, JSON_PRETTY_PRINT));
        
        return null;
    }
}

new Instagram_Video_Downloader();