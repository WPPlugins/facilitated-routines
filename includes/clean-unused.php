<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'wp_ajax_faciro_settings_prepare_clean', function(){
    if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); }
    check_ajax_referer( 'faciro_settings_prepare_clean' );

    $q = new WP_Query( array(
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'post_mime_type' => 'image',
        'fields'         => 'ids',
        'posts_per_page' => 1,
    ) );

    $total = (int) $q->found_posts;
    $batch = 25;

    wp_send_json_success( array( 'total' => $total, 'batch' => $batch ) );
} );

function faciro_attachment_used_in_content( $attachment_id ){
    $file = get_attached_file( $attachment_id );
    if ( ! $file ) { return false; }

    $basename = basename( $file );
    if ( '' === $basename ) { return false; }

    global $wpdb;
    $like = '%' . $wpdb->esc_like( $basename ) . '%';

    $filter = function( $where ) use ( $wpdb, $like ){
        return $where . $wpdb->prepare( " AND {$wpdb->posts}.post_content LIKE %s ", $like );
    };

    add_filter( 'posts_where', $filter );
    $post_types = get_post_types( array( 'public' => true ), 'names' );
    $q = new WP_Query( array(
        'post_type'              => array_values( $post_types ),
        'post_status'            => array( 'publish','future','draft','pending','private' ),
        'fields'                 => 'ids',
        'posts_per_page'         => 1,
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ) );
    remove_filter( 'posts_where', $filter );

    return $q->have_posts();
}

function faciro_attachment_is_featured( $attachment_id ){
    /* phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Verificação de destaque por meta query; consulta paginada e fields=ids. */
    /* phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Verificação por meta reduzida a 1 registro e sem found_rows. */
    $args = array(
        'post_type'              => 'any',
        'post_status'            => array( 'publish','future','draft','pending','private' ),
        /* phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Verificação de destaque exige meta query, consulta paginada e fields=ids. */
        /* phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Verificação pontual por destaque, consulta limitada e fields=ids. */
        'meta_query'             => array(
            array(
                'key'     => '_thumbnail_id',
                'value'   => (int) $attachment_id,
                'compare' => '=',
                'type'    => 'NUMERIC',
            ),
        ),
        'fields'                 => 'ids',
        'posts_per_page'         => 1,
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    );

    $q = new WP_Query( $args );
    return $q->have_posts();
}

add_action( 'wp_ajax_faciro_settings_process_clean', function(){
    if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); }
    check_ajax_referer( 'faciro_settings_process_clean' );

    $page  = max( 1, absint( $_POST['page'] ?? 1 ) );
    $batch = max( 1, min( 100, absint( $_POST['batch'] ?? 25 ) ) );

    $q = new WP_Query( array(
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'post_mime_type' => 'image',
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'posts_per_page' => $batch,
        'paged'          => $page,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ) );

    $processed = 0;
    $deleted   = 0;
    $skipped   = 0;
    $errors    = 0;

    foreach ( $q->posts as $att_id ) {
        $processed++;

        if ( faciro_is_logo_or_icon( $att_id ) ) { $skipped++; continue; }
        if ( faciro_attachment_is_featured( $att_id ) ) { $skipped++; continue; }
        if ( faciro_attachment_used_in_content( $att_id ) ) { $skipped++; continue; }

        $r = wp_delete_attachment( $att_id, true );
        if ( $r ) { $deleted++; } else { $errors++; }
    }

    $done = ( count( $q->posts ) < $batch || 0 === $processed );

    wp_send_json_success( array(
        'processed' => $processed,
        'deleted'   => $deleted,
        'skipped'   => $skipped,
        'errors'    => $errors,
        'done'      => $done,
    ) );
} );
