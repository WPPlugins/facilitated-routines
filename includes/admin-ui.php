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
    wp_add_inline_style( 'faciro-admin', '.nav-tab-wrapper{margin-top:20px}.fr-panel{margin-top:16px}.fr-card{background:#fff;border:1px solid #e2e4e7;padding:12px;border-radius:6px;margin-top:10px;max-width:960px}.fr-card .button{margin-right:6px}.fr-grid{display:grid;grid-template-columns:1fr;gap:8px}@media(min-width:940px){.fr-grid{grid-template-columns:1fr 1fr}}#fr-progress,#fr-clean-progress,#fr-find-progress,#fr-broken-progress,#fr-bfix-progress{display:none;width:100%;background:#f0f0f1;height:18px;border-radius:4px;overflow:hidden;margin-top:8px;border:1px solid #dcdcde}#fr-bar,#fr-clean-bar,#fr-find-bar,#fr-broken-bar,#fr-bfix-bar{height:100%;width:0%}#fr-stats,#fr-clean-stats,#fr-find-stats,#fr-broken-stats,#fr-bfix-stats{margin-top:6px;font-size:12px;color:#2c3338}#fr-actions,#fr-clean-actions,#fr-find-actions,#fr-broken-actions,#fr-bfix-actions{margin:12px 0}#fr-find-list,#fr-broken-list{max-height:360px;overflow:auto;margin-top:8px;border:1px solid #e2e4e7;background:#fff;padding:8px;display:none}#fr-broken-list li{margin-bottom:6px;display:flex;gap:8px;align-items:center;justify-content:space-between}.fr-inline-actions{display:flex;gap:6px;align-items:center}#fr-progress,#fr-clean-progress,#fr-find-progress,#fr-broken-progress,#fr-bfix-progress{display:block;width:100%;background:#f0f0f1;height:18px;border:1px solid #dcdcde;border-radius:4px;overflow:hidden;margin-top:8px;position:relative}#fr-bar,#fr-clean-bar,#fr-find-bar,#fr-broken-bar,#fr-bfix-bar{height:100%;width:0%;background:#2271b1;transition:width .25s linear}#fr-stats,#fr-clean-stats,#fr-find-stats,#fr-broken-stats,#fr-bfix-stats{margin-top:6px;font-size:12px;color:#2c3338}' );
    wp_enqueue_style( 'faciro-admin' );
    wp_enqueue_script( 'jquery' );
    wp_register_script( 'faciro-admin', FACIRO_URL . 'includes/ui.js', array('jquery'), FACIRO_VERSION, true );
    wp_enqueue_script( 'faciro-admin' );
    wp_localize_script( 'faciro-admin', 'FACIROI18N', array(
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
    ) );
} );

function faciro_render_settings_page(){
    if ( ! current_user_can( 'manage_options' ) ) { return; } ?>
    <div class="wrap">
        <h1>Facilitated Routines</h1>
        <h2 class="nav-tab-wrapper">
            <a href="#" class="nav-tab nav-tab-active" data-fr-tab="images"><?php echo esc_html__( 'Images', 'facilitated-routines' ); ?></a>
            <a href="#" class="nav-tab" data-fr-tab="wordpress"><?php echo esc_html__( 'WordPress', 'facilitated-routines' ); ?></a>
            <a href="#" class="nav-tab" data-fr-tab="security"><?php echo esc_html__( 'Security', 'facilitated-routines' ); ?></a>
        </h2>
        <div class="fr-panel fr-panel-images">
            <form method="post" action="options.php">
                <?php settings_fields( 'faciro_settings' ); ?>
                <table class="form-table" role="presentation"><tbody>
                    <tr><th><?php esc_html_e('Imagens SEO friendly','facilitated-routines'); ?></th><td><label><input type="hidden" name="faciro_rename_on_upload" value="0"><input type="checkbox" name="faciro_rename_on_upload" value="1" <?php checked(1,(int)get_option('faciro_rename_on_upload',1)); ?> /> <?php esc_html_e('Renomeia o arquivo da imagem para o slug do título do post.','facilitated-routines'); ?></label></td></tr>
                    <tr><th><?php esc_html_e('Gera todas as thumbnails sob demanda','facilitated-routines'); ?></th><td><label><input type="hidden" name="faciro_create_thumbs" value="0"><input type="checkbox" name="faciro_create_thumbs" value="1" <?php checked(1,(int)get_option('faciro_create_thumbs',1)); ?> /> <?php esc_html_e('Gera todos os tamanhos quando necessário pelo site.','facilitated-routines'); ?></label></td></tr>
                    <tr><th><?php esc_html_e('Otimiza todas as imagens sob demanda','facilitated-routines'); ?></th><td><label><input type="hidden" name="faciro_enable_optimize" value="0"><input type="checkbox" name="faciro_enable_optimize" value="1" <?php checked(1,(int)get_option('faciro_enable_optimize',1)); ?> /> <?php esc_html_e('Ativa o módulo incluído para otimização quando solicitado.','facilitated-routines'); ?></label></td></tr>
                    <tr><th><?php esc_html_e('Criar versão .webp para original e tamanhos quando possível.','facilitated-routines'); ?></th><td><label><input type="hidden" name="faciro_enable_webp" value="0"><input type="checkbox" name="faciro_enable_webp" value="1" <?php checked(1,(int)get_option('faciro_enable_webp',1)); ?> /> <?php esc_html_e('Gera arquivos WebP a partir de JPG e PNG sempre que possível.','facilitated-routines'); ?></label></td></tr>
                </tbody></table>
                <?php submit_button( esc_html__( 'Save changes', 'facilitated-routines' ) ); ?>
            </form>
            <hr />
            <h2><?php echo esc_html__( 'Bulk rename', 'facilitated-routines' ); ?></h2>
            <p><?php echo esc_html__( 'Renames the featured image files of all posts to the slug of each post title, with progress.', 'facilitated-routines' ); ?></p>
            <div id="fr-actions">
                <button id="fr-run" class="button button-secondary"><?php echo esc_html__( 'Bulk rename', 'facilitated-routines' ); ?></button>
                <div id="fr-progress"><div id="fr-bar"></div></div>
                <div id="fr-stats"></div>
            </div>
            <hr />
            <h2><?php echo esc_html__( 'Clean unused media', 'facilitated-routines' ); ?></h2>
            <p><?php echo esc_html__( 'Removes image attachments not used in post and page content and not set as featured.', 'facilitated-routines' ); ?></p>
            <div id="fr-clean-actions">
                <button id="fr-clean-run" class="button button-secondary"><?php echo esc_html__( 'Clean unused media', 'facilitated-routines' ); ?></button>
                <div id="fr-clean-progress"><div id="fr-clean-bar"></div></div>
                <div id="fr-clean-stats"></div>
            </div>
            <hr />
            <h2><?php echo esc_html__( 'Find posts without featured image', 'facilitated-routines' ); ?></h2>
            <p><?php echo esc_html__( 'List posts without featured images with progress.', 'facilitated-routines' ); ?></p>
            <div id="fr-find-actions">
                <button id="fr-find-run" class="button button-secondary"><?php echo esc_html__( 'Run', 'facilitated-routines' ); ?></button>
                <div id="fr-find-progress"><div id="fr-find-bar"></div></div>
                <div id="fr-find-stats"></div>
                <h3 style="margin-top:12px; display:none;"><?php echo esc_html__( 'Results', 'facilitated-routines' ); ?></h3>
                <ol id="fr-find-list"></ol>
            </div>
            <hr />
            <h2><?php echo esc_html__( 'Find broken images', 'facilitated-routines' ); ?></h2>
            <p><?php echo esc_html__( 'Search for missing images in post content and featured images, with progress.', 'facilitated-routines' ); ?></p>
            <div id="fr-broken-actions">
                <button id="fr-broken-run" class="button button-secondary"><?php echo esc_html__( 'Run', 'facilitated-routines' ); ?></button>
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
        <div class="fr-panel fr-panel-wordpress" style="display:none;">
            <div class="fr-card">
                <h2 style="margin:0 0 8px 0;"><?php echo esc_html__( 'Performance and security', 'facilitated-routines' ); ?></h2>
                <form method="post" action="options.php">
                    <?php settings_fields( 'faciro_settings_wp' ); ?>
                    <div class="fr-grid">
                        <?php
                        $opts = array(
                            'faciro_hide_wp_version' => __( 'Hide WordPress version', 'facilitated-routines' ),
                            'faciro_disable_heartbeat' => __( 'Disable Heartbeat', 'facilitated-routines' ),
                            'faciro_disable_dashicons_front' => __( 'Disable Dashicons on the front end', 'facilitated-routines' ),
                            'faciro_remove_shortlink' => __( 'Remove Shortlink', 'facilitated-routines' ),
                            'faciro_disable_embed' => __( 'Disable Embed', 'facilitated-routines' ),
                            'faciro_disable_xmlrpc' => __( 'Disable XML-RPC', 'facilitated-routines' ),
                            'faciro_remove_rsd' => __( 'Remove RSD links', 'facilitated-routines' ),
                            'faciro_remove_fse_global_styles' => __( 'Remove FSE Global Styles', 'facilitated-routines' ),
                            'faciro_remove_emojis' => __( 'Remove emoticon scripts', 'facilitated-routines' ),
                            'faciro_remove_header_info' => __( 'Header cleanup', 'facilitated-routines' ),
                            'faciro_strip_version_assets' => __( 'Strip version from assets', 'facilitated-routines' ),
                            'faciro_hide_login_errors' => __( 'Hide login errors', 'facilitated-routines' ),
                            'faciro_disable_feeds' => __( 'Disable all RSS and Atom feeds', 'facilitated-routines' ),
                            'faciro_hide_admin_bar' => __( 'Hide admin bar on the front end', 'facilitated-routines' ),
                            'faciro_prevent_multisite_signup' => __( 'Prevent multisite signup page', 'facilitated-routines' ),
                            'faciro_remove_x_pingback' => __( 'Remove X-Pingback header', 'facilitated-routines' ),
                            'faciro_disable_rankmath_sitemap_cache' => __( 'Disable Rank Math sitemap cache', 'facilitated-routines' ),
                        );
                        foreach ( $opts as $k => $label ) {
                            echo '<label><input type="hidden" name="'.esc_attr($k).'" value="0"><input type="checkbox" name="'.esc_attr($k).'" value="1" '.checked(1,(int)get_option($k,1),false).' /> '.esc_html($label).'</label>';
                        }
                        ?>
                    </div>
                    <?php submit_button( esc_html__( 'Save changes', 'facilitated-routines' ) ); ?>
                </form>
            </div>
            <div class="fr-card">
                <h2 style="margin:0 0 8px 0;"><?php echo esc_html__( 'Import and Export', 'facilitated-routines' ); ?></h2>
                <p><?php echo esc_html__( 'Use the native WordPress tools to import or export posts.', 'facilitated-routines' ); ?></p>
                <a class="button button-secondary" href="<?php echo esc_url( admin_url('import.php') ); ?>" target="_blank" rel="noopener"><?php echo esc_html__( 'Import posts', 'facilitated-routines' ); ?></a>
                <a class="button button-secondary" href="<?php echo esc_url( admin_url('export.php') ); ?>" target="_blank" rel="noopener"><?php echo esc_html__( 'Export posts', 'facilitated-routines' ); ?></a>
            </div>
        </div>
        <div class="fr-panel fr-panel-security" style="display:none;">
            <div class="fr-card">
                <h2 style="margin:0 0 8px 0;"><?php echo esc_html__( 'Security', 'facilitated-routines' ); ?></h2>
                <form method="post" action="options.php">
                    <?php settings_fields( 'faciro_settings_sec' ); ?>
                    <div class="fr-grid">
                        <label><input type="hidden" name="faciro_sec_uploads_htaccess" value="0"><input type="checkbox" name="faciro_sec_uploads_htaccess" value="1" <?php checked(1,(int)get_option('faciro_sec_uploads_htaccess',0)); ?> /> <?php echo esc_html__( 'Create .htaccess in uploads directory', 'facilitated-routines' ); ?></label>
                        <label><input type="hidden" name="faciro_sec_wpcontent_htaccess" value="0"><input type="checkbox" name="faciro_sec_wpcontent_htaccess" value="1" <?php checked(1,(int)get_option('faciro_sec_wpcontent_htaccess',0)); ?> /> <?php echo esc_html__( 'Create .htaccess in wp-content directory', 'facilitated-routines' ); ?></label>
                        <label><input type="hidden" name="faciro_sec_wpincludes_htaccess" value="0"><input type="checkbox" name="faciro_sec_wpincludes_htaccess" value="1" <?php checked(1,(int)get_option('faciro_sec_wpincludes_htaccess',0)); ?> /> <?php echo esc_html__( 'Create .htaccess in wp-includes directory', 'facilitated-routines' ); ?></label>
                        <label><input type="hidden" name="faciro_sec_remove_readme" value="0"><input type="checkbox" name="faciro_sec_remove_readme" value="1" <?php checked(1,(int)get_option('faciro_sec_remove_readme',0)); ?> /> <?php echo esc_html__( 'Remove WordPress README file', 'facilitated-routines' ); ?></label>
                    </div>
                    <?php submit_button( esc_html__( 'Save changes', 'facilitated-routines' ) ); ?>
                </form>
            </div>
        </div>
    </div>
<?php }
