<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class FaciroIATrack {
    
    private $table_name;
    private $ai_platforms = array(
        'chatgpt' => array(
            'name' => 'ChatGPT',
            'patterns' => array(
                'chat.openai.com',
                'chatgpt.com',
                'openai.com',
                'platform.openai.com',
                'api.openai.com'
            )
        ),
        'gemini' => array(
            'name' => 'Gemini',
            'patterns' => array(
                'gemini.google.com',
                'bard.google.com',
                'ai.google.dev',
                'aistudio.google.com',
                'makersuite.google.com',
                'ai.google'
            )
        ),
        'claude' => array(
            'name' => 'Claude',
            'patterns' => array(
                'claude.ai',
                'anthropic.com'
            )
        ),
        'copilot' => array(
            'name' => 'Copilot',
            'patterns' => array(
                'copilot.microsoft.com',
                'bing.com/chat'
            )
        ),
        'perplexity' => array(
            'name' => 'Perplexity',
            'patterns' => array(
                'perplexity.ai',
                'www.perplexity.ai'
            )
        ),
        'you' => array(
            'name' => 'You.com',
            'patterns' => array(
                'you.com',
                'www.you.com'
            )
        ),
        'poe' => array(
            'name' => 'Poe',
            'patterns' => array(
                'poe.com',
                'www.poe.com'
            )
        ),
        'character_ai' => array(
            'name' => 'Character.AI',
            'patterns' => array(
                'character.ai',
                'www.character.ai'
            )
        ),
        'other' => array(
            'name' => 'Other AI',
            'patterns' => array()
        )
    );
    
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'faciro_ia_track';
        
        // Criar tabela na ativação
        register_activation_hook( FACIRO_FILE, array( $this, 'create_table' ) );
        
        // Hooks para capturar visitas
        add_action( 'init', array( $this, 'track_visit' ) );
        
        // AJAX handlers
        add_action( 'wp_ajax_faciro_ia_track_save_settings', array( $this, 'ajax_save_settings' ) );
        add_action( 'wp_ajax_faciro_ia_track_get_stats', array( $this, 'ajax_get_stats' ) );
        add_action( 'wp_ajax_faciro_ia_track_get_recent_visits', array( $this, 'ajax_get_recent_visits' ) );
    }
    
    /**
     * Criar tabela para armazenar dados do IA Track
     */
    public function create_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE {$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            url varchar(500) NOT NULL,
            ai_platform varchar(50) NOT NULL,
            referrer varchar(500) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            ip_address varchar(45) DEFAULT NULL,
            visit_date datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY ai_platform (ai_platform),
            KEY visit_date (visit_date),
            KEY url (url(191))
        ) $charset_collate;";
        
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }
    
    /**
     * Capturar visita de IA
     */
    public function track_visit() {
        // Só funciona se o módulo estiver ativo
        if ( ! get_option( 'faciro_ia_track_enabled', 0 ) ) {
            return;
        }
        
        // Só capturar no frontend
        if ( is_admin() ) {
            return;
        }
        
        // Só capturar requisições GET com status 200
        if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'GET' ) {
            return;
        }
        
        $referrer = isset( $_SERVER['HTTP_REFERER'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
        $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
        
        // Identificar plataforma de IA
        $ai_platform = $this->identify_ai_platform( $referrer, $user_agent );
        
        if ( $ai_platform === 'other' ) {
            return; // Não registrar visitas de "outras" IAs
        }
        
        $url = $this->get_current_url();
        $ip_address = $this->get_client_ip();
        
        // Inserir no banco de dados
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Necessary for tracking functionality
        $result = $wpdb->insert(
            $this->table_name,
            array(
                'url' => $url,
                'ai_platform' => $ai_platform,
                'referrer' => $referrer,
                'user_agent' => $user_agent,
                'ip_address' => $ip_address,
                'visit_date' => current_time( 'mysql' )
            ),
            array(
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s'
            )
        );
        
        // Limpar cache de estatísticas quando nova visita é registrada
        if ( $result ) {
            wp_cache_delete( 'faciro_ia_track_stats', 'facilitated-routines' );
            wp_cache_delete( 'faciro_ia_track_recent_visits', 'facilitated-routines' );
        }
    }
    
    /**
     * Identificar plataforma de IA baseada no referrer e user agent
     */
    private function identify_ai_platform( $referrer, $user_agent ) {
        $referrer_lower = strtolower( $referrer );
        $user_agent_lower = strtolower( $user_agent );
        
        // Verificar referrer primeiro
        foreach ( $this->ai_platforms as $platform_key => $platform_data ) {
            if ( $platform_key === 'other' ) {
                continue;
            }
            
            foreach ( $platform_data['patterns'] as $pattern ) {
                $pattern_lower = strtolower( $pattern );
                if ( strpos( $referrer_lower, $pattern_lower ) !== false ) {
                    return $platform_key;
                }
            }
        }
        
        // Verificar user agent para algumas IAs
        $user_agent_patterns = array(
            'chatgpt' => array( 'chatgpt', 'openai', 'gpt-4', 'gpt-3.5' ),
            'gemini' => array( 'gemini', 'bard', 'google-ai', 'palm' ),
            'claude' => array( 'claude', 'anthropic' ),
            'copilot' => array( 'copilot', 'github-copilot', 'microsoft-copilot' ),
            'perplexity' => array( 'perplexity' ),
            'you' => array( 'you.com', 'you-search' ),
            'poe' => array( 'poe.com', 'quora-poe' ),
            'character_ai' => array( 'character.ai', 'character-ai' )
        );
        
        foreach ( $user_agent_patterns as $platform => $patterns ) {
            foreach ( $patterns as $pattern ) {
                if ( strpos( $user_agent_lower, $pattern ) !== false ) {
                    return $platform;
                }
            }
        }
        
        // Verificar se é um bot/crawler conhecido (mesmo que não seja IA específica)
        $bot_patterns = array( 'bot', 'crawler', 'spider', 'scraper', 'ai', 'assistant', 'agent' );
        foreach ( $bot_patterns as $bot_pattern ) {
            if ( strpos( $user_agent_lower, $bot_pattern ) !== false ) {
                return 'other';
            }
        }
        
        return 'other';
    }
    
    /**
     * Obter URL atual
     */
    private function get_current_url() {
        $protocol = is_ssl() ? 'https://' : 'http://';
        $host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        
        return $protocol . $host . $request_uri;
    }
    
    /**
     * Obter IP do cliente
     */
    private function get_client_ip() {
        $ip_keys = array(
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        );
        
        foreach ( $ip_keys as $key ) {
            if ( array_key_exists( $key, $_SERVER ) === true ) {
                foreach ( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[$key] ) ) ) as $ip ) {
                    $ip = trim( $ip );
                    if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) !== false ) {
                        return $ip;
                    }
                }
            }
        }
        
        return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
    }
    
    /**
     * AJAX: Salvar configurações
     */
    public function ajax_save_settings() {
        check_ajax_referer( 'faciro_ia_track_settings', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        
        $enabled = isset( $_POST['enabled'] ) ? (int) $_POST['enabled'] : 0;
        update_option( 'faciro_ia_track_enabled', $enabled );
        
        wp_send_json_success( array(
            'message' => __( 'Settings saved successfully.', 'facilitated-routines' )
        ) );
    }
    
    /**
     * AJAX: Obter estatísticas
     */
    public function ajax_get_stats() {
        check_ajax_referer( 'faciro_ia_track_settings', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        
        // Tentar obter dados do cache primeiro
        $cached_stats = wp_cache_get( 'faciro_ia_track_stats', 'facilitated-routines' );
        
        if ( false === $cached_stats ) {
            // Cache não existe, buscar do banco de dados
            $cached_stats = $this->get_stats_from_database();
            
            // Armazenar no cache por 5 minutos
            wp_cache_set( 'faciro_ia_track_stats', $cached_stats, 'facilitated-routines', 300 );
        }
        
        $total_visits = $cached_stats['total_visits'];
        $today_visits = $cached_stats['today_visits'];
        $week_visits = $cached_stats['week_visits'];
        $month_visits = $cached_stats['month_visits'];
        $platform_stats = $cached_stats['platform_stats'];
        
        $platform_data = array();
        foreach ( $platform_stats as $stat ) {
            $platform_name = isset( $this->ai_platforms[$stat->ai_platform] ) ? 
                $this->ai_platforms[$stat->ai_platform]['name'] : 
                ucfirst( $stat->ai_platform );
            
            $platform_data[] = array(
                'platform' => $platform_name,
                'count' => (int) $stat->count
            );
        }
        
        wp_send_json_success( array(
            'total_visits' => (int) $total_visits,
            'today_visits' => (int) $today_visits,
            'week_visits' => (int) $week_visits,
            'month_visits' => (int) $month_visits,
            'platform_stats' => $platform_data
        ) );
    }
    
    /**
     * Obter estatísticas do banco de dados
     */
    private function get_stats_from_database() {
        global $wpdb;
        
        // Estatísticas gerais
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Necessary for stats functionality with caching handled externally
        $total_visits = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i", $this->table_name ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Necessary for stats functionality with caching handled externally
        $today_visits = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE DATE(visit_date) = CURDATE()", $this->table_name ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Necessary for stats functionality with caching handled externally
        $week_visits = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE visit_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)", $this->table_name ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Necessary for stats functionality with caching handled externally
        $month_visits = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE visit_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)", $this->table_name ) );
        
        // Estatísticas por plataforma
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Necessary for stats functionality with caching handled externally
        $platform_stats = $wpdb->get_results( $wpdb->prepare( "
            SELECT ai_platform, COUNT(*) as count 
            FROM %i 
            GROUP BY ai_platform 
            ORDER BY count DESC
        ", $this->table_name ) );
        
        return array(
            'total_visits' => $total_visits,
            'today_visits' => $today_visits,
            'week_visits' => $week_visits,
            'month_visits' => $month_visits,
            'platform_stats' => $platform_stats
        );
    }
    
    /**
     * AJAX: Obter visitas recentes
     */
    public function ajax_get_recent_visits() {
        check_ajax_referer( 'faciro_ia_track_settings', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        
        // Tentar obter dados do cache primeiro
        $cached_visits = wp_cache_get( 'faciro_ia_track_recent_visits', 'facilitated-routines' );
        
        if ( false === $cached_visits ) {
            // Cache não existe, buscar do banco de dados
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Necessary for recent visits functionality
            $recent_visits = $wpdb->get_results( $wpdb->prepare( "
                SELECT url, ai_platform, referrer, visit_date 
                FROM %i 
                ORDER BY visit_date DESC 
                LIMIT 20
            ", $this->table_name ) );
            
            // Armazenar no cache por 2 minutos
            wp_cache_set( 'faciro_ia_track_recent_visits', $recent_visits, 'facilitated-routines', 120 );
            $cached_visits = $recent_visits;
        }
        
        $visits_data = array();
        foreach ( $cached_visits as $visit ) {
            $platform_name = isset( $this->ai_platforms[$visit->ai_platform] ) ? 
                $this->ai_platforms[$visit->ai_platform]['name'] : 
                ucfirst( $visit->ai_platform );
            
            $visits_data[] = array(
                'url' => esc_html( $visit->url ),
                'platform' => $platform_name,
                'referrer' => esc_html( $visit->referrer ),
                'visit_date' => $visit->visit_date
            );
        }
        
        wp_send_json_success( array(
            'recent_visits' => $visits_data
        ) );
    }
    
    /**
     * Obter dados para exibição
     */
    public function get_display_data() {
        // Tentar obter dados do cache primeiro
        $cached_stats = wp_cache_get( 'faciro_ia_track_stats', 'facilitated-routines' );
        
        if ( false === $cached_stats ) {
            // Cache não existe, buscar do banco de dados
            $cached_stats = $this->get_stats_from_database();
            
            // Armazenar no cache por 5 minutos
            wp_cache_set( 'faciro_ia_track_stats', $cached_stats, 'facilitated-routines', 300 );
        }
        
        return array(
            'total_visits' => $cached_stats['total_visits'],
            'today_visits' => $cached_stats['today_visits'],
            'week_visits' => $cached_stats['week_visits'],
            'month_visits' => $cached_stats['month_visits']
        );
    }
    
}

// Inicializar a classe
new FaciroIATrack();

