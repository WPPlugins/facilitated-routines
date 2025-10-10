<?php
/**
 * Plugin Name: Facilitated Routines
 * Description: Optimizes images on demand and generates webp files to improve SEO. Security tweaks, media cleanup, and more.
 * Version:     2.6.33
 * Author:      Lucas Ferraz SEO
 * Author URI:  https://lucasferrazseo.com
 * Requires at least: 6.8
 * Requires PHP: 8.0
 * Text Domain: facilitated-routines
 * Domain Path: /languages
 * License:     GPL-2.0+
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'FACIRO_MIN_WP',  '6.8' );
define( 'FACIRO_MIN_PHP', '8.0' );
define( 'FACIRO_VERSION', '2.6.33' );
define( 'FACIRO_FILE', __FILE__ );
define( 'FACIRO_DIR', plugin_dir_path( __FILE__ ) );
define( 'FACIRO_URL', plugin_dir_url( __FILE__ ) );


function faciro_requirements_met() {
    global $wp_version;
    if ( version_compare( PHP_VERSION, FACIRO_MIN_PHP, '<' ) ) { return false; }
    if ( isset( $wp_version ) && version_compare( $wp_version, FACIRO_MIN_WP, '<' ) ) { return false; }
    return true;
}
function faciro_activation_check() {
    if ( ! faciro_requirements_met() ) {
        if ( function_exists( 'deactivate_plugins' ) ) { deactivate_plugins( plugin_basename( __FILE__ ) ); }
        wp_die(
            '<h1>' . esc_html__( 'Requirements not met', 'facilitated-routines' ) . '</h1><p>' . sprintf(
                /* translators: %1$s: WordPress version, %2$s: PHP version */
                esc_html__( 'WordPress %1$s and PHP %2$s required.', 'facilitated-routines' ),
                esc_html( FACIRO_MIN_WP ),
                esc_html( FACIRO_MIN_PHP )
            ) . '</p>',
            esc_html__( 'Requirements not met', 'facilitated-routines' ),
            array( 'back_link' => true )
        );
    }
    $must = array(
        'includes/i18n.php',
        'includes/admin-ui.php',
        'includes/jobs.php',
        'includes/rename-on-save.php',
        'includes/bulk-rename.php',
        'includes/clean-unused.php',
        'includes/find-missing-featured.php',
        'includes/broken-images.php',
        'includes/webp-generation.php',
        'includes/wp-tweaks.php',
        'includes/wp-hardening.php',
        'includes/security.php',
        'includes/sitemap.php',
        'includes/ui.js',
    );
    $missing = array();
    foreach ( $must as $rel ) {
        if ( ! file_exists( FACIRO_DIR . $rel ) ) { $missing[] = $rel; }
    }
    if ( $missing ) {
        if ( function_exists( 'deactivate_plugins' ) ) { deactivate_plugins( plugin_basename( __FILE__ ) ); }
        wp_die(
            '<h1>' . esc_html__( 'Missing files', 'facilitated-routines' ) . '</h1><p>' . esc_html__( 'The modules below were not found and activation was interrupted:', 'facilitated-routines' ) . '</p><pre>' . esc_html( implode( "\n", $missing ) ) . '</pre><p>' . esc_html__( 'Please resend the complete plugin.', 'facilitated-routines' ) . '</p>',
            esc_html__( 'Missing files', 'facilitated-routines' ),
            array( 'back_link' => true )
        );
    }
    
    // Flush rewrite rules na ativação do plugin
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'faciro_activation_check' );

if ( ! faciro_requirements_met() ) { return; }

// Register script translations for JavaScript
add_action( 'admin_enqueue_scripts', function() {
    wp_set_script_translations( 'facilitated-routines-ui', 'facilitated-routines', plugin_dir_path( __FILE__ ) . 'languages' );
});

function faciro_register_error( $msg ) {
    $list = get_transient( 'faciro_module_errors' );
    if ( ! is_array( $list ) ) { $list = array(); }
    $list[] = (string) $msg;
    set_transient( 'faciro_module_errors', $list, HOUR_IN_SECONDS );
}
add_action( 'admin_notices', function(){
    $list = get_transient( 'faciro_module_errors' );
    if ( empty( $list ) || ! is_admin() ) { return; }
    delete_transient( 'faciro_module_errors' );
    echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Facilitated Routines', 'facilitated-routines' ) . '</strong>: ' . esc_html__( 'problems loading modules:', 'facilitated-routines' ) . '</p><ul style="margin-left:20px;">';
    foreach ( $list as $m ) { echo '<li>' . esc_html( $m ) . '</li>'; }
    echo '</ul></div>';
} );

function faciro_safe_include( $relative, $label = '' ) {
    $path = FACIRO_DIR . ltrim( $relative, '/' );
    if ( file_exists( $path ) ) { include_once $path; return true; }
    faciro_register_error( ( $label ? $label . ' ' : '' ) . '(' . $relative . ') missing' );
    return false;
}

function faciro_option_default( $key, $default = 1 ) {
    if ( get_option( $key, null ) === null ) { add_option( $key, $default, '', false ); }
}
faciro_option_default( 'faciro_rename_on_upload', 1 );
faciro_option_default( 'faciro_create_thumbs', 1 );
faciro_option_default( 'faciro_enable_optimize', 1 );
faciro_option_default( 'faciro_enable_webp', 1 );
faciro_option_default( 'faciro_fill_image_title', 1 );
faciro_option_default( 'faciro_fill_image_description', 1 );
faciro_option_default( 'faciro_fill_image_caption', 1 );
faciro_option_default( 'faciro_hide_wp_version', 1 );
faciro_option_default( 'faciro_disable_heartbeat', 1 );
faciro_option_default( 'faciro_disable_dashicons_front', 1 );
faciro_option_default( 'faciro_remove_shortlink', 1 );
faciro_option_default( 'faciro_disable_embed', 1 );
faciro_option_default( 'faciro_disable_xmlrpc', 1 );
faciro_option_default( 'faciro_remove_rsd', 1 );
faciro_option_default( 'faciro_remove_fse_global_styles', 1 );
faciro_option_default( 'faciro_remove_emojis', 1 );
faciro_option_default( 'faciro_remove_header_info', 1 );
faciro_option_default( 'faciro_strip_version_assets', 1 );
faciro_option_default( 'faciro_hide_login_errors', 1 );
faciro_option_default( 'faciro_disable_feeds', 1 );
faciro_option_default( 'faciro_hide_admin_bar', 1 );
faciro_option_default( 'faciro_prevent_multisite_signup', 1 );
faciro_option_default( 'faciro_remove_x_pingback', 1 );
faciro_option_default( 'faciro_disable_rankmath_sitemap_cache', 1 );
faciro_option_default( 'faciro_sec_uploads_htaccess', 0 );
faciro_option_default( 'faciro_sec_wpcontent_htaccess', 0 );
faciro_option_default( 'faciro_sec_wpincludes_htaccess', 0 );
faciro_option_default( 'faciro_sec_remove_readme', 0 );

add_action( 'plugins_loaded', function(){
    faciro_safe_include( 'includes/i18n.php', 'Translations' );
    faciro_safe_include( 'includes/admin-ui.php', 'Admin UI' );
    faciro_safe_include( 'includes/jobs.php', 'Jobs' );
    faciro_safe_include( 'includes/rename-on-save.php', 'Rename on save' );
    faciro_safe_include( 'includes/bulk-rename.php', 'Bulk rename' );
    faciro_safe_include( 'includes/clean-unused.php', 'Clean unused media' );
    faciro_safe_include( 'includes/find-missing-featured.php', 'Find missing featured' );
    faciro_safe_include( 'includes/broken-images.php', 'Broken images' );
    faciro_safe_include( 'includes/webp-generation.php', 'WebP generation' );
    faciro_safe_include( 'includes/wp-tweaks.php', 'WordPress tweaks' );
    faciro_safe_include( 'includes/wp-hardening.php', 'WordPress hardening' );
    faciro_safe_include( 'includes/security.php', 'Security' );
    faciro_safe_include( 'includes/sitemap.php', 'Sitemap' );
}, 12 );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function( $links ){
    $url = admin_url( 'options-general.php?page=facilitated-routines' );
    array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'facilitated-routines' ) . '</a>' );
    return $links;
} );
