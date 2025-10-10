<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function(){
    add_options_page( 'Facilitated Routines', 'Facilitated Routines', 'manage_options', 'facilitated-routines', 'faciro_render_settings_page' );
} );

add_action( 'admin_init', function(){
    $sanitize = function( $v ){ return isset( $v ) ? (int) (bool) $v : 0; };
    register_setting( 'faciro_settings', 'faciro_rename_on_upload',   array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings', 'faciro_create_thumbs',      array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings', 'faciro_enable_optimize',    array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings', 'faciro_enable_webp',        array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings', 'faciro_fill_image_title',   array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings', 'faciro_fill_image_description', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings', 'faciro_fill_image_caption', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );

    register_setting( 'faciro_settings_wp', 'faciro_hide_wp_version', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_disable_heartbeat', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_disable_dashicons_front', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_remove_shortlink', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_disable_embed', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_disable_xmlrpc', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_remove_rsd', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_remove_fse_global_styles', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_remove_emojis', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );

    register_setting( 'faciro_settings_wp', 'faciro_remove_header_info', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_strip_version_assets', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_hide_login_errors', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_disable_feeds', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_hide_admin_bar', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_prevent_multisite_signup', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_remove_x_pingback', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_wp', 'faciro_disable_rankmath_sitemap_cache', array( 'type'=>'boolean','default'=>1,'sanitize_callback'=>$sanitize ) );

    register_setting( 'faciro_settings_sec', 'faciro_sec_uploads_htaccess', array( 'type'=>'boolean','default'=>0,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_sec', 'faciro_sec_wpcontent_htaccess', array( 'type'=>'boolean','default'=>0,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_sec', 'faciro_sec_wpincludes_htaccess', array( 'type'=>'boolean','default'=>0,'sanitize_callback'=>$sanitize ) );
    register_setting( 'faciro_settings_sec', 'faciro_sec_remove_readme', array( 'type'=>'boolean','default'=>0,'sanitize_callback'=>$sanitize ) );
} );

add_action( 'admin_enqueue_scripts', function( $hook ){
    if ( 'settings_page_facilitated-routines' !== $hook ) { return; }
    wp_register_style( 'faciro-admin', 'data:text/css,', array(), FACIRO_VERSION );
    wp_add_inline_style( 'faciro-admin', '
        /* Modern Admin Layout */
        .wrap { max-width: 1200px; margin: 0 auto; }
        
        /* Header Styling */
        .wrap h1 { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            margin: 20px 0 0 0;
            border-radius: 12px;
            font-size: 28px;
            font-weight: 600;
            text-align: center;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        /* Navigation Tabs */
        .nav-tab-wrapper {
            margin: 30px 0 0 0;
            border-bottom: 2px solid #e1e5e9;
            background: #f8f9fa;
            border-radius: 12px 12px 0 0;
            padding: 0;
            display: flex;
        }
        
        .nav-tab {
            background: transparent;
            border: none;
            padding: 16px 24px;
            margin: 0;
            border-radius: 0;
            font-weight: 500;
            color: #6c757d;
            transition: all 0.3s ease;
            position: relative;
            min-width: 120px;
            text-align: center;
        }
        
        .nav-tab:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea !important;
        }
        
        .nav-tab-active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white !important;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }
        
        .nav-tab-active::after {
            content: "";
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 2px;
            background: #667eea;
        }
        
        /* Panel Styling */
        .fr-panel {
            margin-top: 0;
            background: white;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            padding: 30px;
            border: 1px solid #e1e5e9;
            border-top: none;
        }
        
        /* Card Styling */
        .fr-card {
            background: white;
            border: 1px solid #e1e5e9;
            padding: 24px;
            border-radius: 12px;
            margin: 20px 0;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .fr-card:hover {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .fr-card h2 {
            margin: 0 0 20px 0;
            color: #2c3e50;
            font-size: 20px;
            font-weight: 600;
            border-bottom: 2px solid #f8f9fa;
            padding-bottom: 12px;
        }
        
        /* Form Styling */
        .form-table {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .form-table th {
            font-weight: 600;
            color: #495057;
            padding: 12px 16px;
            background: white;
            border-radius: 6px;
            margin-right: 16px;
            min-width: 200px;
        }
        
        .form-table td {
            padding: 12px 16px;
        }
        
        .form-table label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            color: #495057;
            cursor: pointer;
        }
        
        .form-table input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #667eea;
        }
        
        /* Button Styling */
        .button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }
        
        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .button:disabled {
            opacity: 0.6;
            transform: none;
            cursor: not-allowed;
        }
        
        .button-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            box-shadow: 0 2px 8px rgba(108, 117, 125, 0.3);
        }
        
        .button-secondary:hover {
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.4);
        }
        
        /* Grid Layout */
        .fr-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
            margin: 20px 0;
        }
        
        @media (min-width: 768px) {
            .fr-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media (min-width: 1200px) {
            .fr-grid {
                grid-template-columns: 1fr 1fr 1fr;
            }
        }
        
        .fr-grid label {
            background: white;
            padding: 16px;
            border-radius: 8px;
            border: 1px solid #e1e5e9;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .fr-grid label:hover {
            border-color: #667eea;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.1);
        }
        
        /* Progress Bars */
        #fr-progress, #fr-clean-progress, #fr-find-progress, #fr-broken-progress, #fr-bfix-progress {
            display: none;
            width: 100%;
            background: #f8f9fa;
            height: 24px;
            border-radius: 12px;
            overflow: hidden;
            margin: 16px 0;
            border: 1px solid #e1e5e9;
            position: relative;
        }
        
        #fr-bar, #fr-clean-bar, #fr-find-bar, #fr-broken-bar, #fr-bfix-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            transition: width 0.3s ease;
            border-radius: 12px;
        }
        
        /* Stats */
        #fr-stats, #fr-clean-stats, #fr-find-stats, #fr-broken-stats, #fr-bfix-stats {
            margin-top: 8px;
            font-size: 14px;
            color: #6c757d;
            font-weight: 500;
        }
        
        /* Actions */
        #fr-actions, #fr-clean-actions, #fr-find-actions, #fr-broken-actions, #fr-bfix-actions {
            margin: 20px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e1e5e9;
        }
        
        /* Lists */
        #fr-find-list, #fr-broken-list {
            max-height: 400px;
            overflow-y: auto;
            margin-top: 16px;
            border: 1px solid #e1e5e9;
            background: white;
            padding: 16px;
            border-radius: 8px;
            display: none;
        }
        
        #fr-broken-list li {
            margin-bottom: 12px;
            display: flex;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 6px;
            border: 1px solid #e1e5e9;
        }
        
        .fr-inline-actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        /* Section Headers */
        .fr-panel h2 {
            color: #2c3e50;
            font-size: 22px;
            font-weight: 600;
            margin: 30px 0 20px 0;
            padding-bottom: 12px;
            border-bottom: 2px solid #f8f9fa;
        }
        
        .fr-panel h3 {
            color: #495057;
            font-size: 18px;
            font-weight: 600;
            margin: 20px 0 12px 0;
        }
        
        .fr-panel p {
            color: #6c757d;
            line-height: 1.6;
            margin-bottom: 16px;
        }
        
        /* Dividers */
        hr {
            border: none;
            height: 1px;
            background: linear-gradient(90deg, transparent 0%, #e1e5e9 50%, transparent 100%);
            margin: 30px 0;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .wrap h1 {
                font-size: 24px;
                padding: 16px 20px;
            }
            
            .fr-panel {
                padding: 20px;
            }
            
            .nav-tab {
                padding: 12px 16px;
                font-size: 14px;
            }
            
            .fr-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Loading Animation */
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .button:disabled {
            animation: pulse 1.5s infinite;
        }
        
        /* Notifications */
        .fr-notification {
            position: fixed;
            top: 32px;
            right: 20px;
            background: white;
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            padding: 16px 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            z-index: 999999;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            max-width: 400px;
            font-weight: 500;
        }
        
        .fr-notification.show {
            transform: translateX(0);
        }
        
        .fr-notification-success {
            border-left: 4px solid #28a745;
            background: #f8fff9;
        }
        
        .fr-notification-error {
            border-left: 4px solid #dc3545;
            background: #fff8f8;
        }
        
        .fr-notification-info {
            border-left: 4px solid #17a2b8;
            background: #f8fcff;
        }
        
        /* Enhanced Stats */
        .fr-stats-item {
            display: inline-block;
            margin-right: 8px;
            padding: 2px 6px;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 4px;
            font-size: 12px;
        }
        
        .fr-completed {
            color: #28a745;
            font-weight: 600;
        }
        
        .fr-no-items {
            color: #17a2b8;
            font-weight: 600;
        }
        
        .fr-preparing {
            color: #6c757d;
            font-style: italic;
        }
        
        /* List Items */
        .fr-list-item {
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Loading Button Animation */
        .button.loading {
            position: relative;
            overflow: hidden;
        }
        
        .button.loading::after {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            animation: shimmer 1.5s infinite;
        }
        
        @keyframes shimmer {
            0% { left: -100%; }
            100% { left: 100%; }
        }
        
        /* Card Hover Effects */
        .fr-card {
            position: relative;
            overflow: hidden;
        }
        
        .fr-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(102, 126, 234, 0.05), transparent);
            transition: left 0.5s ease;
        }
        
        .fr-card:hover::before {
            left: 100%;
        }
        
        /* Progress Bar Enhancements */
        #fr-progress, #fr-clean-progress, #fr-find-progress, #fr-broken-progress, #fr-bfix-progress {
            position: relative;
            overflow: visible;
        }
        
        #fr-bar, #fr-clean-bar, #fr-find-bar, #fr-broken-bar, #fr-bfix-bar {
            position: relative;
        }
        
        #fr-bar::after, #fr-clean-bar::after, #fr-find-bar::after, #fr-broken-bar::after, #fr-bfix-bar::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            animation: progressShimmer 2s infinite;
        }
        
        @keyframes progressShimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        /* Button States */
        .fr-fixed {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
            color: white !important;
        }
        
        .fr-error {
            background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%) !important;
            color: white !important;
        }
        
        /* Enhanced Form Styling */
        .form-table label div {
            flex: 1;
        }
        
        .form-table label strong {
            display: block;
            margin-bottom: 4px;
            color: #2c3e50;
        }
        
        .form-table label small {
            color: #6c757d;
            line-height: 1.4;
        }
        
        /* Sitemap Dependent Options */
        .fr-sitemap-dependent {
            transition: all 0.3s ease;
            opacity: 0.7;
        }
        
        .fr-sitemap-dependent:not([style*="display: none"]) {
            opacity: 1;
        }
        
        /* Improved Grid Layout */
        .fr-grid label {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 20px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            transition: all 0.3s ease;
            cursor: pointer;
            background: white;
        }
        
        .fr-grid label:hover {
            border-color: #667eea;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }
        
        .fr-grid label input[type="checkbox"] {
            margin-top: 2px;
            flex-shrink: 0;
        }
        
        /* Success Message Styling */
        .fr-completed, .fr-no-items {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 8px;
        }
        
        .fr-completed {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }
        
        .fr-no-items {
            background: rgba(23, 162, 184, 0.1);
            color: #17a2b8;
        }
    ' );
    wp_enqueue_style( 'faciro-admin' );
    wp_enqueue_script( 'jquery' );
    wp_register_script( 'facilitated-routines-ui', FACIRO_URL . 'includes/ui.js', array('jquery'), FACIRO_VERSION, true );
    wp_enqueue_script( 'facilitated-routines-ui' );
    wp_localize_script( 'facilitated-routines-ui', 'FACIROI18N', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'noncePrepare' => wp_create_nonce( 'faciro_settings_prepare' ),
        'nonceProcess' => wp_create_nonce( 'faciro_settings_process' ),
        'noncePrepareClean' => wp_create_nonce( 'faciro_settings_prepare_clean' ),
        'nonceProcessClean' => wp_create_nonce( 'faciro_settings_process_clean' ),
        'noncePrepareFind' => wp_create_nonce( 'faciro_settings_prepare_find' ),
        'nonceProcessFind' => wp_create_nonce( 'faciro_settings_process_find' ),
        'noncePrepareBroken' => wp_create_nonce( 'faciro_settings_prepare_broken' ),
        'nonceProcessBroken' => wp_create_nonce( 'faciro_settings_process_broken' ),
        'nonceFixBroken'     => wp_create_nonce( 'faciro_settings_fix_broken_post' ),
        'noncePrepareBfixAll'=> wp_create_nonce( 'faciro_settings_prepare_broken_fix_all' ),
        'nonceProcessBfixAll'=> wp_create_nonce( 'faciro_settings_process_broken_fix_all' ),
        'nonceGenerateSitemaps' => wp_create_nonce( 'faciro_generate_sitemaps' ),
        'nonceDebugSitemaps' => wp_create_nonce( 'faciro_debug_sitemaps' ),
    ) );
} );

function faciro_render_settings_page(){
    if ( ! current_user_can( 'manage_options' ) ) { return; } ?>
    <div class="wrap">
        <h1>
            <span style="display: inline-block; margin-right: 12px;">🚀</span>
            <?php echo esc_html__( 'Facilitated Routines', 'facilitated-routines' ); ?>
            <span style="display: block; font-size: 16px; font-weight: 400; margin-top: 8px; opacity: 0.9;">
                <?php echo esc_html__( 'Automate repetitive tasks and optimize your WordPress', 'facilitated-routines' ); ?>
            </span>
        </h1>
        <div class="nav-tab-wrapper">
            <a href="#" class="nav-tab nav-tab-active" data-fr-tab="images">
                <?php echo esc_html__( 'Images', 'facilitated-routines' ); ?>
            </a>
            <a href="#" class="nav-tab" data-fr-tab="tools">
                <?php echo esc_html__( 'Tools', 'facilitated-routines' ); ?>
            </a>
            <a href="#" class="nav-tab" data-fr-tab="settings">
                <?php echo esc_html__( 'Settings', 'facilitated-routines' ); ?>
            </a>
        </div>
        <div class="fr-panel fr-panel-images">
            <div class="fr-card">
            <h2><?php echo esc_html__( 'Bulk rename', 'facilitated-routines' ); ?></h2>
            <p><?php echo esc_html__( 'Renames the featured image files of all posts to the slug of each post title, with progress.', 'facilitated-routines' ); ?></p>
            <div id="fr-actions">
                    <button id="fr-run" class="button button-secondary"><?php echo esc_html__( 'Start rename', 'facilitated-routines' ); ?></button>
                <div id="fr-progress"><div id="fr-bar"></div></div>
                <div id="fr-stats"></div>
                </div>
            </div>
            
            <div class="fr-card">
            <h2><?php echo esc_html__( 'Clean unused media', 'facilitated-routines' ); ?></h2>
            <p><?php echo esc_html__( 'Removes image attachments not used in post and page content and not set as featured.', 'facilitated-routines' ); ?></p>
            <div id="fr-clean-actions">
                    <button id="fr-clean-run" class="button button-secondary"><?php echo esc_html__( 'Clean media', 'facilitated-routines' ); ?></button>
                <div id="fr-clean-progress"><div id="fr-clean-bar"></div></div>
                <div id="fr-clean-stats"></div>
                </div>
            </div>
            
            <div class="fr-card">
            <h2><?php echo esc_html__( 'Find posts without featured image', 'facilitated-routines' ); ?></h2>
            <p><?php echo esc_html__( 'List posts without featured images with progress.', 'facilitated-routines' ); ?></p>
            <div id="fr-find-actions">
                    <button id="fr-find-run" class="button button-secondary"><?php echo esc_html__( 'Find posts', 'facilitated-routines' ); ?></button>
                <div id="fr-find-progress"><div id="fr-find-bar"></div></div>
                <div id="fr-find-stats"></div>
                <h3 style="margin-top:12px; display:none;"><?php echo esc_html__( 'Results', 'facilitated-routines' ); ?></h3>
                <ol id="fr-find-list"></ol>
            </div>
            </div>
            
            <div class="fr-card">
            <h2><?php echo esc_html__( 'Find broken images', 'facilitated-routines' ); ?></h2>
            <p><?php echo esc_html__( 'Search for missing images in post content and featured images, with progress.', 'facilitated-routines' ); ?></p>
            <div id="fr-broken-actions">
                    <button id="fr-broken-run" class="button button-secondary"><?php echo esc_html__( 'Find broken images', 'facilitated-routines' ); ?></button>
                <div id="fr-broken-progress"><div id="fr-broken-bar"></div></div>
                <div id="fr-broken-stats"></div>
                <h3 style="margin-top:12px; display:none;"><?php echo esc_html__( 'Results', 'facilitated-routines' ); ?></h3>
                <ol id="fr-broken-list"></ol>
                <div id="fr-bfix-actions" style="margin-top:12px;">
                    <button id="fr-bfix-run" class="button button-primary"><?php echo esc_html__( 'Remove all broken images', 'facilitated-routines' ); ?></button>
                    <div id="fr-bfix-progress"><div id="fr-bfix-bar"></div></div>
                    <div id="fr-bfix-stats"></div>
                </div>
            </div>
        </div>
        </div>
        
        <div class="fr-panel fr-panel-tools" style="display:none;">
            <div class="fr-card">
                <h2><?php echo esc_html__( 'Sitemaps', 'facilitated-routines' ); ?></h2>
                <p><?php echo esc_html__( 'Generate XML sitemaps for better SEO. Configure which content types to include and enable automatic updates.', 'facilitated-routines' ); ?></p>
                <form method="post" action="options.php">
                    <?php settings_fields( 'faciro_settings_sitemap' ); ?>
                    <div class="fr-grid">
                        <label>
                            <input type="hidden" name="faciro_sitemap_enabled" value="0">
                            <input type="checkbox" name="faciro_sitemap_enabled" id="faciro_sitemap_enabled" value="1" <?php checked(1,(int)get_option('faciro_sitemap_enabled',0)); ?> />
                            <div>
                                <strong><?php esc_html_e('Enable sitemaps','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Enables the generation of XML sitemaps.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label>
                            <input type="hidden" name="faciro_robots_txt_enabled" value="0">
                            <input type="checkbox" name="faciro_robots_txt_enabled" value="1" <?php checked(1,(int)get_option('faciro_robots_txt_enabled',0)); ?> />
                            <div>
                                <strong><?php esc_html_e('Enable robots.txt','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Automatically generates a robots.txt file with SEO settings.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label class="fr-sitemap-dependent" style="display: none;">
                            <input type="hidden" name="faciro_sitemap_posts" value="0">
                            <input type="checkbox" name="faciro_sitemap_posts" value="1" <?php checked(1,(int)get_option('faciro_sitemap_posts',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Include posts','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Generate sitemap for blog posts.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label class="fr-sitemap-dependent" style="display: none;">
                            <input type="hidden" name="faciro_sitemap_pages" value="0">
                            <input type="checkbox" name="faciro_sitemap_pages" value="1" <?php checked(1,(int)get_option('faciro_sitemap_pages',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Include pages','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Generate sitemap for static pages.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label class="fr-sitemap-dependent" style="display: none;">
                            <input type="hidden" name="faciro_sitemap_authors" value="0">
                            <input type="checkbox" name="faciro_sitemap_authors" value="1" <?php checked(1,(int)get_option('faciro_sitemap_authors',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Include authors','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Generate sitemap for author pages.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label class="fr-sitemap-dependent" style="display: none;">
                            <input type="hidden" name="faciro_sitemap_news" value="0">
                            <input type="checkbox" name="faciro_sitemap_news" value="1" <?php checked(1,(int)get_option('faciro_sitemap_news',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Include news sitemap','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Generate news sitemap for recent posts (last 2 days).','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label class="fr-sitemap-dependent" style="display: none;">
                            <input type="hidden" name="faciro_sitemap_custom_posts" value="0">
                            <input type="checkbox" name="faciro_sitemap_custom_posts" value="1" <?php checked(1,(int)get_option('faciro_sitemap_custom_posts',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Include custom post types','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Generate sitemaps for custom post types.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                    </div>
                    <?php submit_button( esc_html__( 'Save sitemap settings', 'facilitated-routines' ) ); ?>
                </form>
                
            </div>
            
            <div class="fr-card">
                <h2><?php echo esc_html__( 'Import and export', 'facilitated-routines' ); ?></h2>
                <p><?php echo esc_html__( 'Use native WordPress tools to import or export posts.', 'facilitated-routines' ); ?></p>
                <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url('import.php') ); ?>" target="_blank" rel="noopener">
                        <?php echo esc_html__( 'Import posts', 'facilitated-routines' ); ?>
                    </a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url('export.php') ); ?>" target="_blank" rel="noopener">
                        <?php echo esc_html__( 'Export posts', 'facilitated-routines' ); ?>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="fr-panel fr-panel-settings" style="display:none;">
            <div class="fr-card">
                <h2><?php echo esc_html__( 'Image settings', 'facilitated-routines' ); ?></h2>
                <p><?php echo esc_html__( 'Configure how the plugin manages your images for better performance and SEO.', 'facilitated-routines' ); ?></p>
                <form method="post" action="options.php">
                    <?php settings_fields( 'faciro_settings' ); ?>
                    <div class="fr-grid">
                        <label>
                            <input type="hidden" name="faciro_rename_on_upload" value="0">
                            <input type="checkbox" name="faciro_rename_on_upload" value="1" <?php checked(1,(int)get_option('faciro_rename_on_upload',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('SEO friendly images','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Renames the image file to the post title slug.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label>
                            <input type="hidden" name="faciro_create_thumbs" value="0">
                            <input type="checkbox" name="faciro_create_thumbs" value="1" <?php checked(1,(int)get_option('faciro_create_thumbs',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Generate all thumbnails on demand','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Generates all sizes when requested.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label>
                            <input type="hidden" name="faciro_enable_optimize" value="0">
                            <input type="checkbox" name="faciro_enable_optimize" value="1" <?php checked(1,(int)get_option('faciro_enable_optimize',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Optimize all images on demand','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Optimize all images when image is requested.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label>
                            <input type="hidden" name="faciro_enable_webp" value="0">
                            <input type="checkbox" name="faciro_enable_webp" value="1" <?php checked(1,(int)get_option('faciro_enable_webp',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Create .webp version for original and sizes when possible.','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Generates WebP files from JPG and PNG whenever possible.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label>
                            <input type="hidden" name="faciro_fill_image_title" value="0">
                            <input type="checkbox" name="faciro_fill_image_title" value="1" <?php checked(1,(int)get_option('faciro_fill_image_title',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Fill image title','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Automatically fills the image title field with the post title when renaming images.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label>
                            <input type="hidden" name="faciro_fill_image_description" value="0">
                            <input type="checkbox" name="faciro_fill_image_description" value="1" <?php checked(1,(int)get_option('faciro_fill_image_description',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Fill image description','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Automatically fills the image description field with the post excerpt or content.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                        <label>
                            <input type="hidden" name="faciro_fill_image_caption" value="0">
                            <input type="checkbox" name="faciro_fill_image_caption" value="1" <?php checked(1,(int)get_option('faciro_fill_image_caption',1)); ?> />
                            <div>
                                <strong><?php esc_html_e('Fill image caption','facilitated-routines'); ?></strong>
                                <br><small><?php esc_html_e('Automatically fills the image caption field with the post excerpt.','facilitated-routines'); ?></small>
                            </div>
                        </label>
                    </div>
                    <?php submit_button( esc_html__( 'Save settings', 'facilitated-routines' ) ); ?>
                </form>
            </div>
            
            <div class="fr-card">
                <h2><?php echo esc_html__( 'Performance and security', 'facilitated-routines' ); ?></h2>
                <p><?php echo esc_html__( 'Optimize your WordPress performance and security with these advanced settings.', 'facilitated-routines' ); ?></p>
                <form method="post" action="options.php">
                    <?php settings_fields( 'faciro_settings_wp' ); ?>
                    <div class="fr-grid">
                        <?php
                        $opts = array(
                            'faciro_hide_wp_version' => array( __( 'Hide WordPress version', 'facilitated-routines' ), __( 'Hides the WordPress version from the source code', 'facilitated-routines' ) ),
                            'faciro_disable_heartbeat' => array( __( 'Disable Heartbeat', 'facilitated-routines' ), __( 'Disables Heartbeat to reduce AJAX requests', 'facilitated-routines' ) ),
                            'faciro_disable_dashicons_front' => array( __( 'Disable Dashicons on the front end', 'facilitated-routines' ), __( 'Removes Dashicons from frontend for better performance', 'facilitated-routines' ) ),
                            'faciro_remove_shortlink' => array( __( 'Remove Shortlink', 'facilitated-routines' ), __( 'Removes WordPress shortlink functionality', 'facilitated-routines' ) ),
                            'faciro_disable_embed' => array( __( 'Disable Embed', 'facilitated-routines' ), __( 'Disables WordPress embed functionality', 'facilitated-routines' ) ),
                            'faciro_disable_xmlrpc' => array( __( 'Disable XML-RPC', 'facilitated-routines' ), __( 'Disables XML-RPC for enhanced security', 'facilitated-routines' ) ),
                            'faciro_remove_rsd' => array( __( 'Remove RSD links', 'facilitated-routines' ), __( 'Removes RSD (Really Simple Discovery) links', 'facilitated-routines' ) ),
                            'faciro_remove_fse_global_styles' => array( __( 'Remove FSE Global Styles', 'facilitated-routines' ), __( 'Removes Full Site Editing global styles', 'facilitated-routines' ) ),
                            'faciro_remove_emojis' => array( __( 'Remove emoticon scripts', 'facilitated-routines' ), __( 'Removes WordPress emoji scripts', 'facilitated-routines' ) ),
                            'faciro_remove_header_info' => array( __( 'Header cleanup', 'facilitated-routines' ), __( 'Cleans unnecessary header information', 'facilitated-routines' ) ),
                            'faciro_strip_version_assets' => array( __( 'Strip version from assets', 'facilitated-routines' ), __( 'Removes version from CSS and JS files', 'facilitated-routines' ) ),
                            'faciro_hide_login_errors' => array( __( 'Hide login errors', 'facilitated-routines' ), __( 'Hides login errors for enhanced security', 'facilitated-routines' ) ),
                            'faciro_disable_feeds' => array( __( 'Disable all RSS and Atom feeds', 'facilitated-routines' ), __( 'Disables all RSS and Atom feeds', 'facilitated-routines' ) ),
                            'faciro_hide_admin_bar' => array( __( 'Hide admin bar on the front end', 'facilitated-routines' ), __( 'Hides admin bar on the frontend', 'facilitated-routines' ) ),
                            'faciro_prevent_multisite_signup' => array( __( 'Prevent multisite signup page', 'facilitated-routines' ), __( 'Prevents multisite signup page', 'facilitated-routines' ) ),
                            'faciro_remove_x_pingback' => array( __( 'Remove X-Pingback header', 'facilitated-routines' ), __( 'Removes X-Pingback header', 'facilitated-routines' ) ),
                            'faciro_disable_rankmath_sitemap_cache' => array( __( 'Disable Rank Math sitemap cache', 'facilitated-routines' ), __( 'Disables Rank Math sitemap cache', 'facilitated-routines' ) ),
                        );
                        foreach ( $opts as $k => $data ) {
                            $label = is_array($data) ? $data[0] : $data;
                            $description = is_array($data) ? $data[1] : '';
                            echo '<label>';
                            echo '<input type="hidden" name="'.esc_attr($k).'" value="0">';
                            echo '<input type="checkbox" name="'.esc_attr($k).'" value="1" '.checked(1,(int)get_option($k,1),false).' />';
                            echo '<div>';
                            echo '<strong>'.esc_html($label).'</strong>';
                            if($description) echo '<br><small>'.esc_html($description).'</small>';
                            echo '</div>';
                            echo '</label>';
                        }
                        ?>
                    </div>
                    <?php submit_button( esc_html__( 'Save settings', 'facilitated-routines' ) ); ?>
                </form>
            </div>
            
            <div class="fr-card">
                <h2><?php echo esc_html__( 'Security settings', 'facilitated-routines' ); ?></h2>
                <p><?php echo esc_html__( 'Protect your WordPress with these advanced security settings.', 'facilitated-routines' ); ?> <strong><?php echo esc_html__( 'Warning:', 'facilitated-routines' ); ?></strong> <?php echo esc_html__( 'Some options may affect site functionality.', 'facilitated-routines' ); ?></p>
                <form method="post" action="options.php">
                    <?php settings_fields( 'faciro_settings_sec' ); ?>
                    <div class="fr-grid">
                        <label>
                            <input type="hidden" name="faciro_sec_uploads_htaccess" value="0">
                            <input type="checkbox" name="faciro_sec_uploads_htaccess" value="1" <?php checked(1,(int)get_option('faciro_sec_uploads_htaccess',0)); ?> />
                            <div>
                                <strong><?php echo esc_html__( 'Create .htaccess in uploads directory', 'facilitated-routines' ); ?></strong>
                                <br><small><?php echo esc_html__( 'Creates .htaccess file in uploads folder to block script execution', 'facilitated-routines' ); ?></small>
                            </div>
                        </label>
                        <label>
                            <input type="hidden" name="faciro_sec_wpcontent_htaccess" value="0">
                            <input type="checkbox" name="faciro_sec_wpcontent_htaccess" value="1" <?php checked(1,(int)get_option('faciro_sec_wpcontent_htaccess',0)); ?> />
                            <div>
                                <strong><?php echo esc_html__( 'Create .htaccess in wp-content directory', 'facilitated-routines' ); ?></strong>
                                <br><small><?php echo esc_html__( 'Creates .htaccess file in wp-content folder for enhanced security', 'facilitated-routines' ); ?></small>
                            </div>
                        </label>
                        <label>
                            <input type="hidden" name="faciro_sec_wpincludes_htaccess" value="0">
                            <input type="checkbox" name="faciro_sec_wpincludes_htaccess" value="1" <?php checked(1,(int)get_option('faciro_sec_wpincludes_htaccess',0)); ?> />
                            <div>
                                <strong><?php echo esc_html__( 'Create .htaccess in wp-includes directory', 'facilitated-routines' ); ?></strong>
                                <br><small><?php echo esc_html__( 'Creates .htaccess file in wp-includes folder for additional protection', 'facilitated-routines' ); ?></small>
                            </div>
                        </label>
                        <label>
                            <input type="hidden" name="faciro_sec_remove_readme" value="0">
                            <input type="checkbox" name="faciro_sec_remove_readme" value="1" <?php checked(1,(int)get_option('faciro_sec_remove_readme',0)); ?> />
                            <div>
                                <strong><?php echo esc_html__( 'Remove WordPress README file', 'facilitated-routines' ); ?></strong>
                                <br><small><?php echo esc_html__( 'Removes README.html file that may expose WordPress version', 'facilitated-routines' ); ?></small>
                            </div>
                        </label>
                    </div>
                    <?php submit_button( esc_html__( 'Save security settings', 'facilitated-routines' ) ); ?>
                </form>
            </div>
        </div>
    </div>
<?php }