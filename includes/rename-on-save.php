<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'faciro_get_filesystem' ) ) {
function faciro_get_filesystem() {
    global $wp_filesystem;
    if ( $wp_filesystem && is_object( $wp_filesystem ) ) { return $wp_filesystem; }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $creds = request_filesystem_credentials( admin_url(), '', false, false, null );
    if ( ! WP_Filesystem( $creds ) ) {
        // Attempt direct method silently.
        if ( ! WP_Filesystem() ) { return false; }
    }
    return $wp_filesystem;
}
}
if ( ! function_exists( 'faciro_rename_attachment_to_post_title' ) ) {
function faciro_rename_attachment_to_post_title( $attachment_id, $parent_post_id ) {
    $file_path = get_attached_file( $attachment_id );
    if ( ! $file_path || ! file_exists( $file_path ) ) { return 'skip'; }
    if ( ! faciro_is_image_attachment( $attachment_id ) ) { return 'skip'; }
    $slug = faciro_slug_from_post( $parent_post_id );
    if ( '' === $slug ) { return 'skip'; }
    $pathinfo = pathinfo( $file_path );
    $ext      = isset( $pathinfo['extension'] ) ? strtolower( $pathinfo['extension'] ) : '';
    if ( '' === $ext ) { return 'skip'; }
    $dir  = $pathinfo['dirname'];
    $dest = wp_unique_filename( $dir, $slug . '.' . $ext );
    if ( $dest === $pathinfo['basename'] ) { return 'skip'; }
    $new_path = trailingslashit( $dir ) . $dest;
     $fs = faciro_get_filesystem();
    if ( $fs && is_object( $fs ) ) {
        if ( ! $fs->move( $file_path, $new_path, true ) ) { return 'error'; }
    } else {
        // Fallback only if FS API unavailable.
         $fs = faciro_get_filesystem();
    if ( $fs && is_object( $fs ) ) {
        if ( ! $fs->move( $file_path, $new_path, true ) ) { return 'error'; }
    } else {
         $fs = faciro_get_filesystem();
    if ( $fs && is_object( $fs ) ) {
        if ( ! $fs->move( $file_path, $new_path, true ) ) { return 'error'; }
    } else {
        if ( @copy( $file_path, $new_path ) ) { wp_delete_file( $file_path ); } else { return 'error'; }
    }
    }
    }
    $uploads = wp_get_upload_dir();
    if ( false === strpos( $new_path, $uploads['basedir'] ) ) { return 'error'; }
    $relative = ltrim( str_replace( $uploads['basedir'], '', $new_path ), '/' );
    update_attached_file( $attachment_id, $new_path );
    update_post_meta( $attachment_id, '_wp_attached_file', $relative );
    $meta = wp_generate_attachment_metadata( $attachment_id, $new_path );
    if ( ! is_wp_error( $meta ) && ! empty( $meta ) ) { wp_update_attachment_metadata( $attachment_id, $meta ); }
    $new_url = trailingslashit( $uploads['baseurl'] ) . $relative;
    wp_update_post( array( 'ID'=>$attachment_id, 'guid'=>esc_url_raw($new_url), 'post_name'=>sanitize_title($dest) ) );
    
    // Fill image fields if options are enabled
    faciro_fill_image_fields( $attachment_id, $parent_post_id );
    
    return true;
}}
add_action( 'save_post', function( $post_id, $post, $update ){
    if ( ! (int) get_option( 'faciro_rename_on_upload', 1 ) ) { return; }
    if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) { return; }
    if ( wp_is_post_revision( $post_id ) ) { return; }
    if ( 'auto-draft' === $post->post_status ) { return; }
    $thumb_id = get_post_thumbnail_id( $post_id );
    if ( ! $thumb_id ) { return; }
    faciro_rename_attachment_to_post_title( $thumb_id, $post_id );
}, 20, 3 );

/**
 * Fill image fields (title, description, caption) based on post content
 */
function faciro_fill_image_fields( $attachment_id, $parent_post_id ) {
    if ( ! $attachment_id || ! $parent_post_id ) { return; }
    
    $post = get_post( $parent_post_id );
    if ( ! $post ) { return; }
    
    $attachment = get_post( $attachment_id );
    if ( ! $attachment ) { return; }
    
    $updates = array();
    
    // Fill image title
    if ( (int) get_option( 'faciro_fill_image_title', 1 ) ) {
        $image_title = sanitize_text_field( $post->post_title );
        if ( $image_title && $attachment->post_title !== $image_title ) {
            $updates['post_title'] = $image_title;
        }
    }
    
    // Fill image description
    if ( (int) get_option( 'faciro_fill_image_description', 1 ) ) {
        $description = '';
        if ( $post->post_excerpt ) {
            $description = sanitize_textarea_field( $post->post_excerpt );
        } elseif ( $post->post_content ) {
            // Strip HTML tags and limit length
            $description = wp_trim_words( wp_strip_all_tags( $post->post_content ), 20 );
        }
        
        if ( $description && $attachment->post_content !== $description ) {
            $updates['post_content'] = $description;
        }
    }
    
    // Fill image caption
    if ( (int) get_option( 'faciro_fill_image_caption', 1 ) ) {
        $caption = '';
        if ( $post->post_excerpt ) {
            $caption = sanitize_textarea_field( $post->post_excerpt );
        } elseif ( $post->post_content ) {
            // Strip HTML tags and limit length for caption
            $caption = wp_trim_words( wp_strip_all_tags( $post->post_content ), 15 );
        }
        
        if ( $caption && $attachment->post_excerpt !== $caption ) {
            $updates['post_excerpt'] = $caption;
        }
    }
    
    // Update attachment if there are changes
    if ( ! empty( $updates ) ) {
        $updates['ID'] = $attachment_id;
        wp_update_post( $updates );
    }
}
