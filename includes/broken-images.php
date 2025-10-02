<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
function faciro_extract_img_srcs( $html ){
    $out = array();
    if ( preg_match_all( '#<img[^>]+src=["\']([^"\']+)#i', $html, $m ) ) {
        $out = array_map( 'esc_url_raw', array_unique( $m[1] ) );
    }
    return $out;
}
function faciro_url_is_broken( $url ){
    $uploads = wp_get_upload_dir();
    if ( strpos( $url, $uploads['baseurl'] ) === 0 ) {
        $path = $uploads['basedir'] . str_replace( $uploads['baseurl'], '', $url );
        $path = wp_normalize_path( $path );
        return ! file_exists( $path );
    }
    $res = wp_remote_head( $url, array( 'timeout'=>5 ) );
    if ( is_wp_error( $res ) ) { return true; }
    $code = (int) wp_remote_retrieve_response_code( $res );
    return $code >= 400;
}
add_action( 'wp_ajax_faciro_settings_prepare_broken', function(){
    if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); }
    check_ajax_referer( 'faciro_settings_prepare_broken' );
    $q = new WP_Query( array( 'post_type' => 'post', 'post_status' => array('publish','future','draft','pending','private'), 'fields' => 'ids', 'posts_per_page' => 1 ) );
    wp_send_json_success( array( 'total'=>(int)$q->found_posts, 'batch'=>25 ) );
} );
add_action( 'wp_ajax_faciro_settings_process_broken', function(){
    if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); }
    check_ajax_referer( 'faciro_settings_process_broken' );
    $page  = max(1, absint($_POST['page'] ?? 1));
    $batch = max(1, min(100, absint($_POST['batch'] ?? 25)));
    $q = new WP_Query( array(
        'post_type' => 'post','post_status' => array('publish','future','draft','pending','private'),
        'orderby' => 'ID','order'=>'ASC','posts_per_page' => $batch,'paged'=>$page,'fields' => 'ids','no_found_rows'=>true
    ) );
    $processed=0; $found_total=0; $items = array();
    foreach( $q->posts as $pid ){
        $processed++;
        $post = get_post( $pid );
        $broken = 0;
        $srcs = faciro_extract_img_srcs( $post->post_content );
        foreach( $srcs as $u ){ if ( faciro_url_is_broken( $u ) ) { $broken++; } }
        $thumb_id = get_post_thumbnail_id( $pid );
        if ( $thumb_id ) {
            $src = wp_get_attachment_url( $thumb_id );
            if ( $src && faciro_url_is_broken( $src ) ) { $broken++; }
        }
        if ( $broken > 0 ) {
            $found_total += $broken;
            $edit = esc_url( get_edit_post_link( $pid, 'raw' ) );
            $title = esc_html( get_the_title( $pid ) );
            $items[] = '<li>' . $title . ' - ' . $broken . ' ' . esc_html__( 'Broken images','facilitated-routines' ) . ' - <a href="'.$edit.'" target="_blank" rel="noopener">'.esc_html__( 'Edit post','facilitated-routines' ).'</a> <span class="fr-inline-actions"><button class="button fr-fix-post" data-post="'.esc_attr($pid).'">'.esc_html__('Remove broken images','facilitated-routines').'</button></span></li>';
        }
    }
    $done = ( count($q->posts) < $batch || 0 === $processed );
    wp_send_json_success( array( 'processed'=>$processed, 'found'=>$found_total, 'items'=>$items, 'done'=>$done ) );
} );
add_action( 'wp_ajax_faciro_settings_fix_broken_post', function(){
    if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); }
    check_ajax_referer( 'faciro_settings_fix_broken_post' );
    $pid = absint( $_POST['post_id'] ?? 0 );
    if ( ! $pid ) { wp_send_json_error(); }
    $p = get_post( $pid );
    if ( ! $p ) { wp_send_json_error(); }
    $content = $p->post_content;
    $uploads = wp_get_upload_dir();
    $content = preg_replace_callback( '#<img[^>]+src=["\']([^"\']+)["\'][^>]*>#i', function( $m ) use ( $uploads ){
        $u = $m[1]; $broken = false;
        if ( strpos( $u, $uploads['baseurl'] ) === 0 ) {
            $path = $uploads['basedir'] . str_replace( $uploads['baseurl'], '', $u );
            $broken = ! file_exists( $path );
        } else {
            $res = wp_remote_head( $u, array( 'timeout'=>5 ) );
            $broken = is_wp_error( $res ) || (int) wp_remote_retrieve_response_code( $res ) >= 400;
        }
        return $broken ? '' : $m[0];
    }, $content );
    wp_update_post( array( 'ID'=>$pid, 'post_content'=>$content ) );
    $thumb_id = get_post_thumbnail_id( $pid );
    if ( $thumb_id ) {
        $src = wp_get_attachment_url( $thumb_id );
        if ( $src && faciro_url_is_broken( $src ) ) { delete_post_thumbnail( $pid ); }
    }
    wp_send_json_success( array( 'done'=>true ) );
} );
add_action( 'wp_ajax_faciro_settings_prepare_broken_fix_all', function(){
    if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); }
    check_ajax_referer( 'faciro_settings_prepare_broken_fix_all' );
    $q = new WP_Query( array( 'post_type' => 'post', 'post_status' => array('publish','future','draft','pending','private'), 'fields' => 'ids', 'posts_per_page' => 1 ) );
    wp_send_json_success( array( 'total'=>(int)$q->found_posts, 'batch'=>20 ) );
} );
add_action( 'wp_ajax_faciro_settings_process_broken_fix_all', function(){
    if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); }
    check_ajax_referer( 'faciro_settings_process_broken_fix_all' );
    $page  = max(1, absint($_POST['page'] ?? 1));
    $batch = max(1, min(100, absint($_POST['batch'] ?? 20)));
    $q = new WP_Query( array(
        'post_type' => 'post','post_status' => array('publish','future','draft','pending','private'),
        'orderby' => 'ID','order'=>'ASC','posts_per_page' => $batch,'paged'=>$page,'fields' => 'ids','no_found_rows'=>true
    ) );
    $processed=0;
    foreach( $q->posts as $pid ){
        $processed++;
        $post = get_post( $pid );
        $content = $post->post_content;
        $uploads = wp_get_upload_dir();
        $content = preg_replace_callback( '#<img[^>]+src=["\']([^"\']+)["\'][^>]*>#i', function( $m ) use ( $uploads ){
            $u = $m[1]; $broken = false;
            if ( strpos( $u, $uploads['baseurl'] ) === 0 ) {
                $path = $uploads['basedir'] . str_replace( $uploads['baseurl'], '', $u );
                $broken = ! file_exists( $path );
            } else {
                $res = wp_remote_head( $u, array( 'timeout'=>5 ) );
                $broken = is_wp_error( $res ) || (int) wp_remote_retrieve_response_code( $res ) >= 400;
            }
            return $broken ? '' : $m[0];
        }, $content );
        wp_update_post( array( 'ID'=>$pid, 'post_content'=>$content ) );
        $thumb_id = get_post_thumbnail_id( $pid );
        if ( $thumb_id ) {
            $src = wp_get_attachment_url( $thumb_id );
            if ( $src && faciro_url_is_broken( $src ) ) { delete_post_thumbnail( $pid ); }
        }
    }
    $done = ( count($q->posts) < $batch || 0 === $processed );
    wp_send_json_success( array( 'processed'=>$processed, 'done'=>$done ) );
} );
