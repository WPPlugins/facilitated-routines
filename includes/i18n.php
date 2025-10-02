<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/*
 * WordPress carrega traduções do diretório automaticamente desde 4.6.
 * Mitigamos domínios que tentam carregar cedo demais, como ACF.
 */
add_action( 'plugins_loaded', function(){
    add_filter( 'load_textdomain_mofile', function( $mofile, $domain ) {
        if ( in_array( $domain, array( 'acf', 'advanced-custom-fields' ), true ) && ! did_action( 'init' ) ) {
            add_action( 'init', static function() use ( $domain, $mofile ) {
                if ( is_readable( $mofile ) ) {
                    load_textdomain( $domain, $mofile );
                }
            }, 0 );
            return false;
        }
        return $mofile;
    }, 10, 2 );
}, 0 );
