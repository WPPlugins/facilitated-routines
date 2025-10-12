<?php
/**
 * Plugin Name: Facilitated Routines
 * Description: Automate technical SEO, image optimization and webp creation, security, unused media cleanup, sitemaps, find broken links, and more.
 * Version:     2.6.39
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
define( 'FACIRO_VERSION', '2.6.39' );
define( 'FACIRO_FILE', __FILE__ );
define( 'FACIRO_DIR', plugin_dir_path( __FILE__ ) );
define( 'FACIRO_URL', plugin_dir_url( __FILE__ ) );


function faciro_requirements_met() {
    global $wp_version;
    if ( version_compare( PHP_VERSION, FACIRO_MIN_PHP, '<' ) ) { return false; }
    if ( isset( $wp_version ) && version_compare( $wp_version, FACIRO_MIN_WP, '<' ) ) { return false; }
    return true;
}
/**
 * Copia arquivos de tradução para a pasta wp-content/languages/plugins/
 */
function faciro_copy_translation_files() {
    $source_dir = FACIRO_DIR . 'languages/';
    $target_dir = WP_CONTENT_DIR . '/languages/plugins/';
    
    // Criar diretório de destino se não existir
    if ( ! file_exists( $target_dir ) ) {
        wp_mkdir_p( $target_dir );
    }
    
    // Verificar se o diretório de origem existe
    if ( ! file_exists( $source_dir ) ) {
        return false;
    }
    
    // Obter lista de arquivos de tradução (.mo e .po)
    $translation_files = array_merge(
        glob( $source_dir . '*.mo' ),
        glob( $source_dir . '*.po' )
    );
    
    $copied_count = 0;
    
    foreach ( $translation_files as $file ) {
        $filename = basename( $file );
        $target_file = $target_dir . $filename;
        
        // Copiar arquivo se o arquivo de destino não existir ou for mais antigo
        if ( ! file_exists( $target_file ) || filemtime( $file ) > filemtime( $target_file ) ) {
            if ( copy( $file, $target_file ) ) {
                $copied_count++;
            }
        }
    }
    
    return $copied_count;
}

/**
 * Lê o conteúdo atual do arquivo robots.txt diretamente do servidor
 */
function faciro_get_robots_content() {
    $robots_file = ABSPATH . 'robots.txt';
    
    if ( file_exists( $robots_file ) && is_readable( $robots_file ) ) {
        $content = file_get_contents( $robots_file );
        // Garantir que retorna string mesmo se file_get_contents falhar
        return $content !== false ? $content : '';
    }
    
    return '';
}

/**
 * Cria ou atualiza o arquivo robots.txt na raiz do WordPress
 */
function faciro_create_robots_txt( $content ) {
    $robots_file = ABSPATH . 'robots.txt';
    
    // Criar arquivo robots.txt
    $result = file_put_contents( $robots_file, $content, LOCK_EX );
    
    if ( $result !== false ) {
        // Verificar se o arquivo foi criado corretamente
        if ( file_exists( $robots_file ) && filesize( $robots_file ) > 0 ) {
            return true;
        }
    }
    
    return false;
}

/**
 * Lê o conteúdo atual do arquivo llms.txt diretamente do servidor
 */
function faciro_get_llms_content() {
    $llms_file = ABSPATH . 'llms.txt';

    if ( file_exists( $llms_file ) && is_readable( $llms_file ) ) {
        $content = file_get_contents( $llms_file );
        
        if ( $content !== false ) {
            // Remover BOM UTF-8 se presente
            if ( substr( $content, 0, 3 ) === "\xEF\xBB\xBF" ) {
                $content = substr( $content, 3 );
            }
            
            // Garantir codificação UTF-8
            $content = mb_convert_encoding( $content, 'UTF-8', 'auto' );
            
            return $content;
        }
    }

    return '';
}

/**
 * Cria ou atualiza o arquivo llms.txt na raiz do WordPress
 */
function faciro_create_llms_txt( $content ) {
    $llms_file = ABSPATH . 'llms.txt';

    // Garantir que o conteúdo está em UTF-8
    $content = mb_convert_encoding( $content, 'UTF-8', 'auto' );
    
    // Adicionar BOM UTF-8 para garantir codificação correta
    $utf8_content = "\xEF\xBB\xBF" . $content;

    // Criar arquivo llms.txt com codificação UTF-8
    $result = file_put_contents( $llms_file, $utf8_content, LOCK_EX );

    if ( $result !== false ) {
        // Verificar se o arquivo foi criado corretamente
        if ( file_exists( $llms_file ) && filesize( $llms_file ) > 0 ) {
            return true;
        }
    }

    return false;
}

/**
 * Lê o conteúdo atual do arquivo ads.txt diretamente do servidor
 */
function faciro_get_ads_content() {
    $ads_file = ABSPATH . 'ads.txt';
    
    if ( file_exists( $ads_file ) && is_readable( $ads_file ) ) {
        $content = file_get_contents( $ads_file );
        // Garantir que retorna string mesmo se file_get_contents falhar
        return $content !== false ? $content : '';
    }
    
    return '';
}

/**
 * Cria ou atualiza o arquivo ads.txt na raiz do WordPress
 */
function faciro_create_ads_txt( $content ) {
    $ads_file = ABSPATH . 'ads.txt';
    
    // Garantir que o conteúdo é uma string
    $content = (string) $content;
    
    // Inicializar WP_Filesystem
    if ( ! function_exists( 'WP_Filesystem' ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    
    $access_type = get_filesystem_method();
    if ( $access_type === 'direct' ) {
        $creds = request_filesystem_credentials( '', '', false, false, array() );
    } else {
        $creds = request_filesystem_credentials( '', '', false, false, array() );
    }
    
    if ( ! WP_Filesystem( $creds ) ) {
        // Se WP_Filesystem falhar, tentar método direto como fallback
        $result = file_put_contents( $ads_file, $content, LOCK_EX );
        
        if ( $result !== false ) {
            // Verificar se o arquivo foi criado corretamente
            if ( file_exists( $ads_file ) ) {
                return true;
            }
        }
        
        return false;
    }
    
    global $wp_filesystem;
    
    // Criar arquivo ads.txt usando WP_Filesystem
    $result = $wp_filesystem->put_contents( $ads_file, $content, FS_CHMOD_FILE );
    
    if ( $result !== false ) {
        return true;
    }
    
    return false;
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
        'includes/technical-seo.php',
        'includes/broken-links.php',
        'includes/404-monitor.php',
        'includes/ia-track.php',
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
    
    // Copiar arquivos de tradução
    faciro_copy_translation_files();
    
    // Criar tabela 404 monitor
    if ( class_exists( 'Faciro404Monitor' ) ) {
        $monitor = new Faciro404Monitor();
        $monitor->create_table();
    }
    
    // Criar tabela IA Track
    if ( class_exists( 'FaciroIATrack' ) ) {
        $ia_track = new FaciroIATrack();
        $ia_track->create_table();
    }
    
    // Flush rewrite rules na ativação do plugin
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'faciro_activation_check' );

// Hook para atualização do plugin
add_action( 'upgrader_process_complete', function( $upgrader_object, $options ) {
    // Verificar se é uma atualização de plugin
    if ( $options['action'] === 'update' && $options['type'] === 'plugin' ) {
        if ( isset( $options['plugins'] ) && is_array( $options['plugins'] ) ) {
            foreach ( $options['plugins'] as $plugin ) {
                if ( strpos( $plugin, 'facilitated-routines' ) !== false ) {
                    // Copiar arquivos de tradução na atualização
                    faciro_copy_translation_files();
                    break;
                }
            }
        }
    }
}, 10, 2 );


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
faciro_option_default( 'faciro_ia_track_enabled', 0 );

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
    faciro_safe_include( 'includes/technical-seo.php', 'Technical SEO' );
    faciro_safe_include( 'includes/broken-links.php', 'Broken Links' );
    faciro_safe_include( 'includes/404-monitor.php', '404 Monitor' );
    faciro_safe_include( 'includes/ia-track.php', 'IA Track' );
}, 12 );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function( $links ){
    $url = admin_url( 'options-general.php?page=facilitated-routines' );
    array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'facilitated-routines' ) . '</a>' );
    return $links;
} );
