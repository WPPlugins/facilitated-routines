<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }
$opts = array(
    'faciro_rename_on_upload','faciro_create_thumbs','faciro_enable_optimize','faciro_enable_webp',
    'faciro_hide_wp_version','faciro_disable_heartbeat','faciro_disable_dashicons_front','faciro_remove_shortlink','faciro_disable_embed',
    'faciro_disable_xmlrpc','faciro_remove_rsd','faciro_remove_fse_global_styles','faciro_remove_emojis',
    'faciro_remove_header_info','faciro_strip_version_assets','faciro_hide_login_errors','faciro_disable_feeds','faciro_hide_admin_bar',
    'faciro_prevent_multisite_signup','faciro_remove_x_pingback','faciro_disable_rankmath_sitemap_cache',
    'faciro_sec_uploads_htaccess','faciro_sec_wpcontent_htaccess','faciro_sec_wpincludes_htaccess','faciro_sec_remove_readme',
);
foreach( $opts as $k ){ delete_option( $k ); }
delete_transient( 'faciro_module_errors' );
