<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
function faciro_is_image_attachment( $attachment_id ) {
    $mime = get_post_mime_type( $attachment_id );
    return is_string( $mime ) && strpos( $mime, 'image/' ) === 0;
}
function faciro_is_logo_or_icon( $attachment_id ) {
    $logo = (int) get_theme_mod( 'custom_logo' );
    $icon = (int) get_option( 'site_icon' );
    return ( $attachment_id && ( $attachment_id === $logo || $attachment_id === $icon ) );
}
function faciro_slug_from_post( $post_id ) {
    $post = get_post( $post_id );
    if ( ! $post || 'auto-draft' === $post->post_status ) { return ''; }
    $title = trim( $post->post_title );
    if ( '' === $title ) { return ''; }
    return sanitize_title( $title );
}
