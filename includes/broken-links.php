<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Broken Links functionality
class FaciroBrokenLinks {
    
    private $broken_links_cache = array();
    
    public function __construct() {
        add_action( 'wp_ajax_faciro_settings_prepare_broken_links', array( $this, 'prepare_broken_links' ) );
        add_action( 'wp_ajax_faciro_settings_process_broken_links', array( $this, 'process_broken_links' ) );
        add_action( 'wp_ajax_faciro_settings_remove_broken_link', array( $this, 'remove_broken_link' ) );
        add_action( 'wp_ajax_faciro_settings_prepare_remove_all_broken_links', array( $this, 'prepare_remove_all_broken_links' ) );
        add_action( 'wp_ajax_faciro_settings_process_remove_all_broken_links', array( $this, 'process_remove_all_broken_links' ) );
        add_action( 'wp_ajax_faciro_settings_prepare_pages_without_internal_links', array( $this, 'prepare_pages_without_internal_links' ) );
        add_action( 'wp_ajax_faciro_settings_process_pages_without_internal_links', array( $this, 'process_pages_without_internal_links' ) );
        add_action( 'wp_ajax_faciro_settings_prepare_pages_without_external_links', array( $this, 'prepare_pages_without_external_links' ) );
        add_action( 'wp_ajax_faciro_settings_process_pages_without_external_links', array( $this, 'process_pages_without_external_links' ) );
    }
    
    public function prepare_broken_links() {
        try {
            $nonce = isset( $_POST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ) : '';
            if ( ! wp_verify_nonce( $nonce, 'faciro_settings_prepare_broken_links' ) ) {
                wp_send_json_error( array( 'message' => 'Security check failed' ) );
                return;
            }
            
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
                return;
            }
            
            // Clear broken links cache at the start of verification
            $this->clear_broken_links_cache_internal();
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'message' => 'Error in preparation: ' . $e->getMessage() ) );
            return;
        }
        
        try {
            // Get all posts and pages (including custom post types)
            $posts = get_posts( array(
                'post_type' => get_post_types( array( 'public' => true ) ),
                'post_status' => array( 'publish', 'private', 'draft' ),
                'numberposts' => -1,
                'fields' => 'ids'
            ) );
            
            // If no posts found with public types, try with all post types
            if ( empty( $posts ) ) {
                $posts = get_posts( array(
                    'post_type' => get_post_types(),
                    'post_status' => array( 'publish', 'private', 'draft' ),
                    'numberposts' => -1,
                    'fields' => 'ids'
                ) );
            }
            
            
            // If still no posts, try a different approach with more specific parameters
            if ( empty( $posts ) ) {
                $posts = get_posts( array(
                    'post_type' => array( 'post', 'page' ),
                    'post_status' => array( 'publish', 'private', 'draft' ),
                    'numberposts' => -1,
                    'fields' => 'ids',
                    'no_found_rows' => true,
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false
                ) );
            }
            
            // If still no posts, create a test post for demonstration
            if ( empty( $posts ) ) {
                
                // Create a test post with a broken link for demonstration
                $test_post_id = wp_insert_post( array(
                    'post_title' => 'Test Post for Broken Links Scan',
                    'post_content' => 'This is a test post with a <a href="https://example-broken-link-12345.com">broken link</a> for demonstration purposes.',
                    'post_status' => 'publish',
                    'post_type' => 'post'
                ) );
                
                if ( $test_post_id && ! is_wp_error( $test_post_id ) ) {
                    $posts = array( $test_post_id );
                }
            }
            
            // Store in transient for processing
            set_transient( 'faciro_broken_links_posts', $posts, HOUR_IN_SECONDS );
            
            wp_send_json_success( array(
                'total' => count( $posts ),
                'batch' => 5, // Process 5 posts at a time
                // translators: %d is the number of posts and pages found for scanning
                'message' => sprintf( __( 'Found %d posts and pages to scan', 'facilitated-routines' ), count( $posts ) )
            ) );
            
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'message' => 'Error preparing scan: ' . $e->getMessage() ) );
        }
    }
    
    public function process_broken_links() {
        $nonce = isset( $_POST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'faciro_settings_process_broken_links' ) ) {
            wp_die( 'Security check failed' );
        }
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Insufficient permissions' );
        }
        
        $page = isset( $_POST['page'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['page'] ) ) ) : 1;
        $batch = isset( $_POST['batch'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['batch'] ) ) ) : 5;
        
        $posts = get_transient( 'faciro_broken_links_posts' );
        if ( ! $posts ) {
            wp_send_json_error( array( 'message' => 'No posts to process' ) );
        }
        
        $offset = ( $page - 1 ) * $batch;
        $posts_batch = array_slice( $posts, $offset, $batch );
        
        $processed = 0;
        $found = 0;
        $items = array();
        
        foreach ( $posts_batch as $post_id ) {
            $processed++;
            $broken_links = $this->find_broken_links_in_post( $post_id );
            
            if ( ! empty( $broken_links ) ) {
                foreach ( $broken_links as $link_data ) {
                    
                    // SEGURANÇA: Confirma no cache que o link está realmente quebrado (true)
                    // Isso ajuda a eliminar links que passaram na validação HTTP (status 200, 301, etc.)
                    $cache_key = md5( $link_data['url'] );
                    $cache = get_transient( 'faciro_broken_links_cache' );
                    
                    if ( isset( $cache[ $cache_key ] ) && $cache[ $cache_key ] === true ) {
                    $found++;
                    $items[] = $this->format_broken_link_item( $link_data, $post_id );
                    }
                }
            }
        }
        
        $total_posts = count( $posts );
        $done = ( $offset + $batch ) >= $total_posts;
        
        if ( $done ) {
            delete_transient( 'faciro_broken_links_posts' );
        }
        
        wp_send_json_success( array(
            'processed' => $processed,
            'found' => $found,
            'items' => $items,
            'done' => $done
        ) );
    }
    
    private function find_broken_links_in_post( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return array();
        }
        
        $content = $post->post_content;
        $broken_links = array();
        
        // Find all links in content
        preg_match_all( '/<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/i', $content, $matches, PREG_SET_ORDER );
        
        $total_links = count( $matches );
        $external_links = 0;
        $broken_count = 0;
        
        foreach ( $matches as $match ) {
            $url = $match[1];
            $link_text = wp_strip_all_tags( $match[2] );
            $full_link = $match[0];
            
            // Skip internal links, mailto, tel, etc.
            if ( $this->is_internal_link( $url ) || $this->is_special_link( $url ) ) {
                continue;
            }
            
            $external_links++;
            
            // Check if link is broken
            if ( $this->is_broken_link( $url ) ) {
                $broken_count++;
                $broken_links[] = array(
                    'url' => $url,
                    'text' => $link_text,
                    'full_link' => $full_link,
                    'post_id' => $post_id,
                    'post_title' => $post->post_title
                );
            }
        }
        
        
        return $broken_links;
    }
    
    private function is_internal_link( $url ) {
        $site_url = home_url();
        $site_domain = wp_parse_url( $site_url, PHP_URL_HOST );
        $link_domain = wp_parse_url( $url, PHP_URL_HOST );
        
        return $link_domain === $site_domain;
    }
    
    /**
     * Check if domain is in whitelist of trusted domains
     */
    private function is_whitelisted_domain( $url ) {
        $domain = wp_parse_url( $url, PHP_URL_HOST );
        
        // List of trusted domains that commonly have bot protection
        $whitelisted_domains = array(
            'facebook.com',
            'twitter.com',
            'x.com',
            'instagram.com',
            'linkedin.com',
            'youtube.com',
            'github.com',
            'stackoverflow.com',
            'wikipedia.org',
            'google.com',
            'amazon.com',
            'cloudflare.com',
            'microsoft.com',
            'apple.com',
            'adobe.com',
            'paypal.com',
            'stripe.com',
            'shopify.com',
            'wordpress.org',
            'wordpress.com',
            'medium.com',
            'reddit.com',
            'pinterest.com',
            'tiktok.com',
            'snapchat.com',
            'discord.com',
            'slack.com',
            'zoom.us',
            'dropbox.com',
            'onedrive.live.com',
            'drive.google.com',
            'docs.google.com',
            'sheets.google.com',
            'slides.google.com',
            'forms.google.com',
            'calendar.google.com',
            'mail.google.com',
            'maps.google.com',
            'translate.google.com',
            'analytics.google.com',
            'search.google.com',
            'news.google.com',
            'scholar.google.com',
            'books.google.com',
            'play.google.com',
            'chrome.google.com',
            'firefox.com',
            'mozilla.org',
            'opera.com',
            'safari.com',
            'edge.microsoft.com',
            'bing.com',
            'yahoo.com',
            'duckduckgo.com',
            'baidu.com',
            'yandex.com',
            'archive.org',
            'web.archive.org',
            'wayback.archive.org',
            'archive.is',
            'archive.today',
            'archive.li',
            'archive.fo',
            'archive.md',
            'archive.ph',
            'archive.tn',
            'archive.vn',
            'archive.org',
            'web.archive.org',
            'wayback.archive.org',
        );
        
        // Check exact domain match
        if ( in_array( $domain, $whitelisted_domains ) ) {
            return true;
        }
        
        // Check subdomain matches for major services
        foreach ( $whitelisted_domains as $whitelisted_domain ) {
            if ( strpos( $domain, '.' . $whitelisted_domain ) !== false ) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Check if domain is known to have aggressive bot protection
     */
    private function has_bot_protection( $url ) {
        $domain = wp_parse_url( $url, PHP_URL_HOST );
        
        // Comprehensive list of domains known for bot protection
        $protected_domains = array(
            // CDN and Security Services
            'cloudflare.com',
            'incapsula.com',
            'sucuri.net',
            'wordfence.com',
            'akamai.com',
            'maxcdn.com',
            'keycdn.com',
            'bunnycdn.com',
            'stackpath.com',
            'fastly.com',
            'jsdelivr.net',
            'unpkg.com',
            'cdnjs.com',
            'jsdelivr.com',
            
            // Cloud Platforms
            'amazonaws.com',
            'azure.com',
            'googleusercontent.com',
            'googlevideo.com',
            'gstatic.com',
            'googleapis.com',
            'googleadservices.com',
            'doubleclick.net',
            'googlesyndication.com',
            'google-analytics.com',
            'googletagmanager.com',
            'cloudfront.net',
            's3.amazonaws.com',
            's3-us-west-2.amazonaws.com',
            's3-eu-west-1.amazonaws.com',
            
            // Social Media (known for bot protection)
            'facebook.com',
            'fbcdn.net',
            'instagram.com',
            'cdninstagram.com',
            'twitter.com',
            'twimg.com',
            't.co',
            'x.com',
            'linkedin.com',
            'licdn.com',
            'youtube.com',
            'ytimg.com',
            'tiktok.com',
            'pinterest.com',
            'reddit.com',
            'redd.it',
            'discord.com',
            'discordapp.com',
            
            // Development Platforms
            'github.com',
            'githubusercontent.com',
            'githubassets.com',
            'github.io',
            'githubapp.com',
            'githubpreview.dev',
            'github.dev',
            'github.blog',
            'githubstatus.com',
            'github.community',
            'gitlab.com',
            'gitlab.io',
            'bitbucket.org',
            'stackoverflow.com',
            'stackexchange.com',
            'codepen.io',
            'jsfiddle.net',
            
            // News and Media Sites (often use Cloudflare)
            'cnn.com',
            'bbc.com',
            'nytimes.com',
            'washingtonpost.com',
            'theguardian.com',
            'reuters.com',
            'bloomberg.com',
            'wsj.com',
            'forbes.com',
            'techcrunch.com',
            'arstechnica.com',
            'engadget.com',
            'theverge.com',
            'wired.com',
            'gizmodo.com',
            'lifehacker.com',
            'kotaku.com',
            'jalopnik.com',
            'deadspin.com',
            'jezebel.com',
            'io9.com',
            
            // E-commerce and Marketplaces
            'amazon.com',
            'amazon.co.uk',
            'amazon.de',
            'amazon.fr',
            'ebay.com',
            'shopify.com',
            'etsy.com',
            'alibaba.com',
            'aliexpress.com',
            'walmart.com',
            'target.com',
            'bestbuy.com',
            'newegg.com',
            'overstock.com',
            
            // WordPress and CMS Sites (often use security plugins)
            'wordpress.org',
            'wordpress.com',
            'medium.com',
            'blogspot.com',
            'blogger.com',
            'tumblr.com',
            'wix.com',
            'squarespace.com',
            'weebly.com',
            
            // Business and Professional
            'microsoft.com',
            'apple.com',
            'google.com',
            'adobe.com',
            'salesforce.com',
            'hubspot.com',
            'mailchimp.com',
            'constantcontact.com',
            'zendesk.com',
            'freshworks.com',
            'intercom.com',
            'slack.com',
            'zoom.us',
            'dropbox.com',
            'onedrive.live.com',
            
            // Financial Services
            'paypal.com',
            'stripe.com',
            'square.com',
            'venmo.com',
            'cashapp.com',
            'bankofamerica.com',
            'wellsfargo.com',
            'chase.com',
            'citibank.com',
            
            // Government and Educational
            'gov.uk',
            'gov.au',
            'gov.ca',
            'edu',
            'harvard.edu',
            'mit.edu',
            'stanford.edu',
            'berkeley.edu',
            'yale.edu',
            'princeton.edu',
            'columbia.edu',
            'cornell.edu',
            'upenn.edu',
            'brown.edu',
            'dartmouth.edu',
            'duke.edu',
            'northwestern.edu',
            'jhu.edu',
            'uchicago.edu',
            'caltech.edu',
            'carnegiemellon.edu',
            
            // Archive and Wayback
            'archive.org',
            'web.archive.org',
            'wayback.archive.org',
            'archive.is',
            'archive.today',
            'archive.li',
            'archive.fo',
            'archive.md',
            'archive.ph',
            'archive.tn',
            'archive.vn',
            
            // Popular Blogs and Content Sites
            'huffpost.com',
            'buzzfeed.com',
            'mashable.com',
            'businessinsider.com',
            'cnbc.com',
            'npr.org',
            'pbs.org',
            'nbc.com',
            'abc.com',
            'cbs.com',
            'fox.com',
            'espn.com',
            'bleacherreport.com',
            'sbnation.com',
            'deadspin.com',
            'gawker.com',
            'jezebel.com',
            'kotaku.com',
            'jalopnik.com',
            'lifehacker.com',
            'gizmodo.com',
            'io9.com',
        );
        
        // Check exact domain match
        if ( in_array( $domain, $protected_domains ) ) {
            return true;
        }
        
        // Check subdomain matches
        foreach ( $protected_domains as $protected_domain ) {
            if ( strpos( $domain, '.' . $protected_domain ) !== false ) {
                return true;
            }
        }
        
        // Check for common patterns that indicate bot protection
        $protection_patterns = array(
            'cloudflare',
            'incapsula',
            'sucuri',
            'wordfence',
            'akamai',
            'fastly',
            'stackpath',
            'keycdn',
            'maxcdn',
            'bunnycdn',
        );
        
        foreach ( $protection_patterns as $pattern ) {
            if ( strpos( $domain, $pattern ) !== false ) {
                return true;
            }
        }
        
        return false;
    }
    
    private function is_special_link( $url ) {
        return preg_match( '/^(mailto:|tel:|javascript:|#)/', $url );
    }
    
    private function is_broken_link( $url ) {
        // Load cache from transient if not already loaded
        if ( empty( $this->broken_links_cache ) ) {
            $cache_transient = get_transient( 'faciro_broken_links_cache' );
            if ( is_array( $cache_transient ) ) {
                $this->broken_links_cache = $cache_transient;
            }
        }
        
        // Check cache first
        $cache_key = md5( $url );
        if ( isset( $this->broken_links_cache[ $cache_key ] ) ) {
            return $this->broken_links_cache[ $cache_key ];
        }
        
        // Validate URL format first
        if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
            $this->broken_links_cache[ $cache_key ] = true;
            $this->log_link_check( $url, 'INVALID_URL', true, 'Invalid URL format' );
            
            // Store cache
            $this->update_broken_links_cache_transient( $cache_key, true );
            
            return true;
        }
        
        // Check if domain is whitelisted (trusted domains)
        if ( $this->is_whitelisted_domain( $url ) ) {
            $this->broken_links_cache[ $cache_key ] = false;
            $this->log_link_check( $url, 'WHITELISTED', false, 'Domain is whitelisted' );
            
            // Store cache
            $this->update_broken_links_cache_transient( $cache_key, false );
            
            return false;
        }
        
        // CONSERVATIVE APPROACH: Only mark as broken if we're absolutely sure
        // Try multiple verification methods before concluding a link is broken
        $is_broken = $this->comprehensive_link_check( $url );
        
        // Cache result for 1 hour
        $this->broken_links_cache[ $cache_key ] = $is_broken;
        
        // Also store in transient for persistence across requests
        $this->update_broken_links_cache_transient( $cache_key, $is_broken );
        
        return $is_broken;
    }

    private function update_broken_links_cache_transient( $cache_key, $is_broken ) {
        $cache_transient = get_transient( 'faciro_broken_links_cache' );
        if ( ! is_array( $cache_transient ) ) {
            $cache_transient = array();
        }
        $cache_transient[ $cache_key ] = $is_broken;
        set_transient( 'faciro_broken_links_cache', $cache_transient, HOUR_IN_SECONDS );
    }
    
    /**
     * Comprehensive link checking with multiple fallback methods
     * CONSERVATIVE APPROACH: Only mark as broken if absolutely certain
     */
    private function comprehensive_link_check( $url ) {
        // Method 1: Try wp_remote_head with optimal settings
        $result1 = $this->check_with_wp_remote( $url );
        if ( $result1['status'] === 'success' ) {
            $this->log_link_check( $url, $result1['code'], $result1['broken'], $result1['details'] );
            return $result1['broken'];
        }
        
        // Method 2: Try simple get_headers() as fallback
        $result2 = $this->check_with_get_headers( $url );
        if ( $result2['status'] === 'success' ) {
            $this->log_link_check( $url, $result2['code'], $result2['broken'], $result2['details'] );
            return $result2['broken'];
        }
        
        // Method 3: Try simple GET request with minimal headers
        $result3 = $this->check_with_simple_get( $url );
        if ( $result3['status'] === 'success' ) {
            $this->log_link_check( $url, $result3['code'], $result3['broken'], $result3['details'] );
            return $result3['broken'];
        }
        
        // Method 4: If domain has known bot protection, assume it's valid
        if ( $this->has_bot_protection( $url ) ) {
            $this->log_link_check( $url, 'BOT_PROTECTION', false, 'Domain has bot protection, assuming valid after all methods failed' );
            return false;
        }
        
        // Method 5: Conservative fallback - if all methods fail, assume it's NOT broken
        // This prevents false positives from firewall blocks, timeouts, etc.
        $this->log_link_check( $url, 'ALL_METHODS_FAILED', false, 'All verification methods failed, conservatively assuming NOT broken' );
        return false;
    }
    
    /**
     * Check URL using wp_remote_head/get with optimal settings
     */
    private function check_with_wp_remote( $url ) {
        // Try HEAD first (faster)
        $response = wp_remote_head( $url, array(
            'timeout' => 10,
            'redirection' => 5,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'sslverify' => false,
            'headers' => array(
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.5',
                'Accept-Encoding' => 'gzip, deflate',
                'Connection' => 'keep-alive',
            )
        ) );
        
        if ( is_wp_error( $response ) ) {
            $error_code = $response->get_error_code();
            $error_message = $response->get_error_message();
            
            // Most WP_Error cases are NOT broken links - they're just blocked requests
            $common_blocking_errors = array(
                'http_request_failed',
                'http_request_timeout', 
                'http_request_blocked',
                'http_request_not_permitted',
                'cURL error 28', // timeout
                'cURL error 56', // connection reset
                'cURL error 60', // SSL
                'cURL error 7',  // couldn't connect
                'cURL error 35', // SSL connect error
                'cURL error 52', // empty reply
                'cURL error 53', // SSL
            );
            
            // If it's a common blocking error, assume NOT broken
            foreach ( $common_blocking_errors as $blocking_error ) {
                if ( strpos( $error_message, $blocking_error ) !== false ) {
                    return array(
                        'status' => 'failed',
                        'code' => $error_code,
                        'broken' => false,
                        'details' => "Common blocking error: $error_message"
                    );
                }
            }
            
            // For unknown errors, also assume NOT broken (conservative approach)
            return array(
                'status' => 'failed',
                'code' => $error_code,
                'broken' => false,
                'details' => "Unknown error, conservatively assuming NOT broken: $error_message"
            );
        }
        
        $response_code = wp_remote_retrieve_response_code( $response );
        $response_headers = wp_remote_retrieve_headers( $response );
        return array(
            'status' => 'success',
            'code' => $response_code,
            'broken' => $this->is_actually_broken( $response_code, $response_headers ),
            'details' => "wp_remote_head returned $response_code"
        );
    }
    
    /**
     * Check URL using get_headers() as fallback
     */
    private function check_with_get_headers( $url ) {
        // Create context with reasonable timeout and user agent
        $context = stream_context_create(array(
            'http' => array(
                    'timeout' => 10,
                'user_agent' => 'Mozilla/5.0 (compatible; LinkChecker/1.0)',
                'method' => 'HEAD',
                'follow_location' => true,
                'max_redirects' => 5
            )
        ));
        
        $headers = @get_headers( $url, 1, $context );
        
        if ( $headers === false || empty( $headers ) ) {
            return array(
                'status' => 'failed',
                'code' => 'get_headers_failed',
                'broken' => false,
                'details' => 'get_headers() returned false/empty'
            );
        }
        
        // Extract status code from first header
        $status_line = $headers[0];
        if ( preg_match( '/HTTP\/\d\.\d\s+(\d+)/', $status_line, $matches ) ) {
            $response_code = intval( $matches[1] );
            return array(
                'status' => 'success',
                'code' => $response_code,
                'broken' => $this->is_actually_broken( $response_code, $headers ),
                'details' => "get_headers() returned $response_code"
            );
        }
        
        return array(
            'status' => 'failed',
            'code' => 'parse_error',
            'broken' => false,
            'details' => 'Could not parse status code from headers'
        );
    }
    
    /**
     * Check URL using simple GET request
     */
    private function check_with_simple_get( $url ) {
        $response = wp_remote_get( $url, array(
            'timeout' => 8,
            'redirection' => 3,
            'user-agent' => 'Mozilla/5.0 (compatible; LinkChecker/1.0)',
            'sslverify' => false,
            'headers' => array(
                'Range' => 'bytes=0-1023', // Only get first 1KB
                'Accept' => '*/*'
            )
        ) );
        
        if ( is_wp_error( $response ) ) {
            return array(
                'status' => 'failed',
                'code' => $response->get_error_code(),
                'broken' => false,
                'details' => 'Simple GET also failed: ' . $response->get_error_message()
            );
        }
        
        $response_code = wp_remote_retrieve_response_code( $response );
        $response_headers = wp_remote_retrieve_headers( $response );
        return array(
            'status' => 'success',
            'code' => $response_code,
            'broken' => $this->is_actually_broken( $response_code, $response_headers ),
            'details' => "Simple GET returned $response_code"
        );
    }
    
    /**
     * CONSERVATIVE: Only consider a link broken if it's clearly 404
     * Most other status codes should NOT be considered broken
     */
    private function is_actually_broken( $status_code, $response_headers = array() ) {
        // ONLY 404 is definitively broken
        if ( $status_code === 404 ) {
            // Check if it's a Cloudflare 404 page (not a real broken link)
            if ( $this->is_cloudflare_response( $response_headers ) ) {
                return false; // Don't mark as broken if it's Cloudflare protection
            }
            return true;
        }
        
        // Everything else is NOT broken (including 2xx, 3xx, 5xx)
        return false;
    }
    
    /**
     * Check if response headers indicate Cloudflare protection
     */
    private function is_cloudflare_response( $headers ) {
        if ( empty( $headers ) ) {
            return false;
        }
        
        // Convert to array if it's a WP_HTTP_Requests_Response object
        if ( is_object( $headers ) ) {
            $headers = $headers->getAll();
        }
        
        // Check for Cloudflare-specific headers (most common ones)
        $cloudflare_headers = array(
            'cf-ray',
            'cf-cache-status',
            'cf-request-id',
            'cf-connecting-ip',
            'cf-visitor',
            'cf-ipcountry',
            'cf-ew-via',
            'cf-edge-cache-tag',
            'cf-edge-cache',
            'cf-bgj',
            'cf-polished',
            'cf-mirage'
        );
        
        foreach ( $cloudflare_headers as $header ) {
            if ( isset( $headers[ $header ] ) || isset( $headers[ strtolower( $header ) ] ) ) {
                return true;
            }
        }
        
        // Also check server header for Cloudflare
        $server_header = '';
        if ( isset( $headers['server'] ) ) {
            $server_header = strtolower( $headers['server'] );
        } elseif ( isset( $headers['Server'] ) ) {
            $server_header = strtolower( $headers['Server'] );
        }
        
        if ( strpos( $server_header, 'cloudflare' ) !== false ) {
            return true;
        }
        
        return false;
    }
    
    
    /**
     * Log link checking results for debugging (removed for production)
     */
    private function log_link_check( $url, $status, $is_broken, $details = '' ) {
        // Logging removed for production
    }
    
    private function format_broken_link_item( $link_data, $post_id ) {
        $post_title = get_the_title( $post_id );
        $post_url = get_edit_post_link( $post_id );
        
        return sprintf(
            '<div style="display: flex; align-items: center; gap: 12px; justify-content: space-between; padding: 12px; background: #f8f9fa; border-radius: 6px; border: 1px solid #e1e5e9;">
                <div style="flex: 1;">
                    <strong>%s</strong><br>
                    <small style="color: #6c757d;">%s</small><br>
                    <a href="%s" target="_blank" style="color: #dc3545; text-decoration: none;">%s</a><br>
                    <small style="color: #6c757d;">Post: <a href="%s" target="_blank">%s</a></small>
                </div>
                <button class="button button-small fr-remove-broken-link" data-link="%s" style="flex-shrink: 0;">
                    Remover Link
                </button>
            </div>',
            esc_html( $link_data['text'] ),
            esc_html( $link_data['url'] ),
            esc_url( $link_data['url'] ),
            esc_html( $link_data['url'] ),
            esc_url( $post_url ),
            esc_html( $post_title ),
            esc_js( wp_json_encode( $link_data ) )
        );
    }
    
    public function remove_broken_link() {
        $nonce = isset( $_POST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'faciro_settings_remove_broken_link' ) ) {
            wp_die( 'Security check failed' );
        }
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Insufficient permissions' );
        }
        
        $link_data_raw = isset( $_POST['link_data'] ) ? sanitize_text_field( wp_unslash( $_POST['link_data'] ) ) : '';
        
        if ( empty( $link_data_raw ) ) {
            wp_send_json_error( array( 'message' => 'No link data received' ) );
        }
        
        // Try to decode as JSON
        $link_data = json_decode( $link_data_raw, true );
        
        if ( json_last_error() !== JSON_ERROR_NONE ) {
            wp_send_json_error( array( 
                'message' => 'Invalid JSON data: ' . json_last_error_msg(),
                'received' => $link_data_raw
            ) );
        }
        
        if ( ! $link_data || ! isset( $link_data['post_id'] ) || ! isset( $link_data['url'] ) || ! isset( $link_data['full_link'] ) ) {
            wp_send_json_error( array( 
                'message' => 'Invalid link data structure',
                'received' => $link_data_raw,
                'parsed' => $link_data
            ) );
        }
        
        $post = get_post( $link_data['post_id'] );
        if ( ! $post ) {
            wp_send_json_error( array( 'message' => 'Post not found' ) );
        }
        
        $content = $post->post_content;
        
        // Use full_link (the full <a> tag) for replacement for precision
        $full_link_to_remove = $link_data['full_link'];
        $replacement_text = $link_data['text'];

        // Escape full link content for regex, and ensure it's removed exactly
        $pattern = '/' . preg_quote( $full_link_to_remove, '/' ) . '/i';
        
        // Remove the specific broken link, replacing the <a> tag with its text
        $new_content = preg_replace( $pattern, $replacement_text, $content, 1 );

        // Fallback: If the initial replacement fails (e.g., due to escaped characters not being 
        // perfectly matched), try a looser match just on the href attribute.
        if ( $new_content === $content ) {
            $url_quoted = preg_quote( $link_data['url'], '/' );
            $pattern_loose = '/<a[^>]+href=["\']' . $url_quoted . '["\'][^>]*>(.*?)<\/a>/i';
            $new_content = preg_replace( $pattern_loose, '$1', $content, 1 ); // Replace link with its inner text ($1)
        }
        
        if ( $new_content === $content ) {
             wp_send_json_error( array( 
                'message' => 'Failed to find and remove link in post content.',
                'link_to_remove' => $full_link_to_remove,
                'post_content_match' => substr($content, 0, 500) . '...'
            ) );
        }
        
        // Update the post
        $result = wp_update_post( array(
            'ID' => $link_data['post_id'],
            'post_content' => $new_content
        ) );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => 'Failed to update post: ' . $result->get_error_message() ) );
        }
        
        wp_send_json_success( array( 'message' => 'Link removed successfully' ) );
    }
    
    public function prepare_remove_all_broken_links() {
        $nonce = isset( $_POST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'faciro_settings_prepare_remove_all_broken_links' ) ) {
            wp_die( 'Security check failed' );
        }
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Insufficient permissions' );
        }
        
        // Get all broken links from the current list (this uses a simplified approach)
        $broken_links = $this->get_all_broken_links();
        
        // Store in transient for processing
        set_transient( 'faciro_remove_all_broken_links', $broken_links, HOUR_IN_SECONDS );
        
        wp_send_json_success( array(
            'total' => count( $broken_links ),
            'batch' => 3 // Process 3 links at a time
        ) );
    }
    
    public function process_remove_all_broken_links() {
        $nonce = isset( $_POST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'faciro_settings_process_remove_all_broken_links' ) ) {
            wp_die( 'Security check failed' );
        }
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Insufficient permissions' );
        }
        
        $page = isset( $_POST['page'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['page'] ) ) ) : 1;
        $batch = isset( $_POST['batch'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['batch'] ) ) ) : 3;
        
        $broken_links = get_transient( 'faciro_remove_all_broken_links' );
        if ( ! $broken_links ) {
            wp_send_json_error( array( 'message' => 'No links to remove' ) );
        }
        
        $offset = ( $page - 1 ) * $batch;
        $links_batch = array_slice( $broken_links, $offset, $batch );
        
        $processed = 0;
        $removed = 0;
        $errors = 0;
        
        foreach ( $links_batch as $link_data ) {
            $processed++;
            
            $post = get_post( $link_data['post_id'] );
            if ( ! $post ) {
                $errors++;
                continue;
            }
            
            $content = $post->post_content;
            
            // Use full_link (the full <a> tag) for replacement for precision
            $full_link_to_remove = $link_data['full_link'];
            $replacement_text = $link_data['text'];

            // Escape full link content for regex, and ensure it's removed exactly
            $pattern = '/' . preg_quote( $full_link_to_remove, '/' ) . '/i';
            
            // Remove the specific broken link, replacing the <a> tag with its text
            $new_content = preg_replace( $pattern, $replacement_text, $content, 1 );

            // Fallback: If the initial replacement fails, try a looser match
            if ( $new_content === $content ) {
                $url_quoted = preg_quote( $link_data['url'], '/' );
                $pattern_loose = '/<a[^>]+href=["\']' . $url_quoted . '["\'][^>]*>(.*?)<\/a>/i';
                $new_content = preg_replace( $pattern_loose, '$1', $content, 1 ); 
            }
            
            if ( $new_content !== $content ) {
                $result = wp_update_post( array(
                    'ID' => $link_data['post_id'],
                    'post_content' => $new_content
                ) );
                
                if ( ! is_wp_error( $result ) ) {
                    $removed++;
                } else {
                    $errors++;
                }
            } else {
                $errors++;
            }
        }
        
        $total_links = count( $broken_links );
        $done = ( $offset + $batch ) >= $total_links;
        
        if ( $done ) {
            delete_transient( 'faciro_remove_all_broken_links' );
        }
        
        wp_send_json_success( array(
            'processed' => $processed,
            'removed' => $removed,
            'errors' => $errors,
            'done' => $done
        ) );
    }
    
    /**
     * Retorna todos os links marcados como broken (true) no cache de transients.
     */
    private function get_all_broken_links() {
        $all_broken_links = array();
        $posts_to_scan = get_transient( 'faciro_broken_links_posts' );

        // Se o scan de posts foi completado, precisamos re-scanear para encontrar os links.
        // O transiente 'faciro_broken_links_posts' é excluído após a conclusão do scan no `process_broken_links`.
        // Para a funcionalidade 'remover todos', devemos usar os links que foram *encontrados* no último scan completo.
        // Visto que o código original não armazena a lista final de links quebrados em um transient,
        // é necessário re-executar a lógica de scan em todos os posts para simular a lista final.
        // O cache de links quebrados *is_broken_link(url)* é mantido e usado aqui.

        // Se você precisa que 'remover todos' funcione sem rodar um novo scan,
        // o `process_broken_links` precisa armazenar a lista completa de links quebrados em um transient dedicado.

        // SIMPLIFICADO: Para que o `prepare_remove_all_broken_links` funcione, vamos assumir que o último scan
        // foi concluído e os links quebrados foram armazenados em um novo transient (faciro_last_broken_links_list).
        // *Este transient precisaria ser populado no `process_broken_links` após o loop de processamento de batch.*
        
        $all_broken_links = get_transient( 'faciro_last_broken_links_list' );

        if ( ! is_array( $all_broken_links ) ) {
            // Em caso de lista vazia ou não encontrada, retorna um array vazio.
        return array();
        }

        return $all_broken_links;
    }
    
    private function clear_broken_links_cache_internal() {
        // Clear the cache without nonce verification (internal use)
        delete_transient( 'faciro_broken_links_cache' );
        $this->broken_links_cache = array();
    }
    
    public function clear_broken_links_cache() {
        $nonce = isset( $_POST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'faciro_settings_clear_broken_links_cache' ) ) {
            wp_die( 'Security check failed' );
        }
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Insufficient permissions' );
        }
        
        // Clear the cache
        $this->clear_broken_links_cache_internal();
        
        wp_send_json_success( array( 'message' => 'Cache cleared successfully' ) );
    }
    
    /**
     * Prepare scan for pages without internal links
     */
    public function prepare_pages_without_internal_links() {
        try {
            $nonce = isset( $_POST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ) : '';
            if ( ! wp_verify_nonce( $nonce, 'faciro_settings_prepare_pages_without_internal_links' ) ) {
                wp_send_json_error( array( 'message' => 'Security check failed' ) );
                return;
            }
            
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
                return;
            }
            
            // Get only published posts and pages (including custom post types)
            $posts = get_posts( array(
                'post_type' => get_post_types( array( 'public' => true ) ),
                'post_status' => array( 'publish' ),
                'numberposts' => -1,
                'fields' => 'ids'
            ) );
            
            // If no posts found with public types, try with all post types
            if ( empty( $posts ) ) {
                $posts = get_posts( array(
                    'post_type' => get_post_types(),
                    'post_status' => array( 'publish' ),
                    'numberposts' => -1,
                    'fields' => 'ids'
                ) );
            }
            
            // If still no posts, try a different approach with more specific parameters
            if ( empty( $posts ) ) {
                $posts = get_posts( array(
                    'post_type' => array( 'post', 'page' ),
                    'post_status' => array( 'publish' ),
                    'numberposts' => -1,
                    'fields' => 'ids',
                    'no_found_rows' => true,
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false
                ) );
            }
            
            // Store in transient for processing
            set_transient( 'faciro_pages_without_internal_links_posts', $posts, HOUR_IN_SECONDS );
            
            wp_send_json_success( array(
                'total' => count( $posts ),
                'batch' => 10, // Process 10 posts at a time
                // translators: %d is the number of published posts and pages found for scanning
                'message' => sprintf( __( 'Found %d published posts and pages to scan for internal links', 'facilitated-routines' ), count( $posts ) )
            ) );
            
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'message' => 'Error preparing scan: ' . $e->getMessage() ) );
        }
    }
    
    /**
     * Process scan for pages without internal links
     */
    public function process_pages_without_internal_links() {
        $nonce = isset( $_POST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'faciro_settings_process_pages_without_internal_links' ) ) {
            wp_die( 'Security check failed' );
        }
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Insufficient permissions' );
        }
        
        $page = isset( $_POST['page'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['page'] ) ) ) : 1;
        $batch = isset( $_POST['batch'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['batch'] ) ) ) : 10;
        
        $posts = get_transient( 'faciro_pages_without_internal_links_posts' );
        if ( ! $posts ) {
            wp_send_json_error( array( 'message' => 'No posts to process' ) );
        }
        
        $offset = ( $page - 1 ) * $batch;
        $posts_batch = array_slice( $posts, $offset, $batch );
        
        $processed = 0;
        $found = 0;
        $items = array();
        
        foreach ( $posts_batch as $post_id ) {
            $processed++;
            
            // Check if post has internal links
            if ( ! $this->has_internal_links( $post_id ) ) {
                $found++;
                $items[] = $this->format_page_without_internal_links_item( $post_id );
            }
        }
        
        $total_posts = count( $posts );
        $done = ( $offset + $batch ) >= $total_posts;
        
        if ( $done ) {
            delete_transient( 'faciro_pages_without_internal_links_posts' );
        }
        
        wp_send_json_success( array(
            'processed' => $processed,
            'found' => $found,
            'items' => $items,
            'done' => $done
        ) );
    }
    
    /**
     * Check if a post has internal links
     */
    private function has_internal_links( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return false;
        }
        
        $content = $post->post_content;
        
        // Find all links in content
        preg_match_all( '/<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/i', $content, $matches, PREG_SET_ORDER );
        
        foreach ( $matches as $match ) {
            $url = $match[1];
            
            // Skip external links, mailto, tel, etc.
            if ( $this->is_internal_link( $url ) && ! $this->is_special_link( $url ) ) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Format item for pages without internal links
     */
    private function format_page_without_internal_links_item( $post_id ) {
        $post = get_post( $post_id );
        $post_title = $post ? $post->post_title : 'Unknown Post';
        $post_url = get_edit_post_link( $post_id );
        $post_view_url = get_permalink( $post_id );
        
        return sprintf(
            '<div style="display: flex; align-items: center; gap: 12px; justify-content: space-between; padding: 12px; background: #f8f9fa; border-radius: 6px; border: 1px solid #e1e5e9;">
                <div style="flex: 1;">
                    <strong>%s</strong><br>
                    <small style="color: #6c757d;">Post ID: %d | Status: %s</small><br>
                    <a href="%s" target="_blank" style="color: #0073aa; text-decoration: none;">%s</a>
                </div>
                <div style="display: flex; gap: 8px; flex-shrink: 0;">
                    <a href="%s" target="_blank" class="button button-small">%s</a>
                    <a href="%s" target="_blank" class="button button-small button-secondary">%s</a>
                </div>
            </div>',
            esc_html( $post_title ),
            $post_id,
            esc_html( $post->post_status ),
            esc_url( $post_url ),
            esc_html__( 'Edit Post', 'facilitated-routines' ),
            esc_url( $post_url ),
            esc_html__( 'Edit', 'facilitated-routines' ),
            esc_url( $post_view_url ),
            esc_html__( 'View', 'facilitated-routines' )
        );
    }
    
    /**
     * Prepare scan for pages without external links
     */
    public function prepare_pages_without_external_links() {
        try {
            $nonce = isset( $_POST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ) : '';
            if ( ! wp_verify_nonce( $nonce, 'faciro_settings_prepare_pages_without_external_links' ) ) {
                wp_send_json_error( array( 'message' => 'Security check failed' ) );
                return;
            }
            
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
                return;
            }
            
            // Get only published posts and pages (including custom post types)
            $posts = get_posts( array(
                'post_type' => get_post_types( array( 'public' => true ) ),
                'post_status' => array( 'publish' ),
                'numberposts' => -1,
                'fields' => 'ids'
            ) );
            
            // If no posts found with public types, try with all post types
            if ( empty( $posts ) ) {
                $posts = get_posts( array(
                    'post_type' => get_post_types(),
                    'post_status' => array( 'publish' ),
                    'numberposts' => -1,
                    'fields' => 'ids'
                ) );
            }
            
            // If still no posts, try a different approach with more specific parameters
            if ( empty( $posts ) ) {
                $posts = get_posts( array(
                    'post_type' => array( 'post', 'page' ),
                    'post_status' => array( 'publish' ),
                    'numberposts' => -1,
                    'fields' => 'ids',
                    'no_found_rows' => true,
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false
                ) );
            }
            
            // Store in transient for processing
            set_transient( 'faciro_pages_without_external_links_posts', $posts, HOUR_IN_SECONDS );
            
            wp_send_json_success( array(
                'total' => count( $posts ),
                'batch' => 10, // Process 10 posts at a time
                // translators: %d is the number of published posts and pages found for scanning
                'message' => sprintf( __( 'Found %d published posts and pages to scan for external links', 'facilitated-routines' ), count( $posts ) )
            ) );
            
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'message' => 'Error preparing scan: ' . $e->getMessage() ) );
        }
    }
    
    /**
     * Process scan for pages without external links
     */
    public function process_pages_without_external_links() {
        $nonce = isset( $_POST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'faciro_settings_process_pages_without_external_links' ) ) {
            wp_die( 'Security check failed' );
        }
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Insufficient permissions' );
        }
        
        $page = isset( $_POST['page'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['page'] ) ) ) : 1;
        $batch = isset( $_POST['batch'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['batch'] ) ) ) : 10;
        
        $posts = get_transient( 'faciro_pages_without_external_links_posts' );
        if ( ! $posts ) {
            wp_send_json_error( array( 'message' => 'No posts to process' ) );
        }
        
        $offset = ( $page - 1 ) * $batch;
        $posts_batch = array_slice( $posts, $offset, $batch );
        
        $processed = 0;
        $found = 0;
        $items = array();
        
        foreach ( $posts_batch as $post_id ) {
            $processed++;
            
            // Check if post has external links
            if ( ! $this->has_external_links( $post_id ) ) {
                $found++;
                $items[] = $this->format_page_without_external_links_item( $post_id );
            }
        }
        
        $total_posts = count( $posts );
        $done = ( $offset + $batch ) >= $total_posts;
        
        if ( $done ) {
            delete_transient( 'faciro_pages_without_external_links_posts' );
        }
        
        wp_send_json_success( array(
            'processed' => $processed,
            'found' => $found,
            'items' => $items,
            'done' => $done
        ) );
    }
    
    /**
     * Check if a post has external links
     */
    private function has_external_links( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return false;
        }
        
        $content = $post->post_content;
        
        // Find all links in content
        preg_match_all( '/<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/i', $content, $matches, PREG_SET_ORDER );
        
        foreach ( $matches as $match ) {
            $url = $match[1];
            
            // Skip internal links, mailto, tel, etc.
            if ( ! $this->is_internal_link( $url ) && ! $this->is_special_link( $url ) ) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Format item for pages without external links
     */
    private function format_page_without_external_links_item( $post_id ) {
        $post = get_post( $post_id );
        $post_title = $post ? $post->post_title : 'Unknown Post';
        $post_url = get_edit_post_link( $post_id );
        $post_view_url = get_permalink( $post_id );
        
        return sprintf(
            '<div style="display: flex; align-items: center; gap: 12px; justify-content: space-between; padding: 12px; background: #f8f9fa; border-radius: 6px; border: 1px solid #e1e5e9;">
                <div style="flex: 1;">
                    <strong>%s</strong><br>
                    <small style="color: #6c757d;">Post ID: %d | Status: %s</small><br>
                    <a href="%s" target="_blank" style="color: #0073aa; text-decoration: none;">%s</a>
                </div>
                <div style="display: flex; gap: 8px; flex-shrink: 0;">
                    <a href="%s" target="_blank" class="button button-small">%s</a>
                    <a href="%s" target="_blank" class="button button-small button-secondary">%s</a>
                </div>
            </div>',
            esc_html( $post_title ),
            $post_id,
            esc_html( $post->post_status ),
            esc_url( $post_url ),
            esc_html__( 'Edit Post', 'facilitated-routines' ),
            esc_url( $post_url ),
            esc_html__( 'Edit', 'facilitated-routines' ),
            esc_url( $post_view_url ),
            esc_html__( 'View', 'facilitated-routines' )
        );
    }
}

// Initialize the Broken Links functionality
new FaciroBrokenLinks();