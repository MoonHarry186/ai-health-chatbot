<?php
/**
 * Plugin Name: AI Health Chatbot
 * Description: Plugin tích hợp AI để tư vấn sức khỏe và hệ thống đặt lịch khám tự động.
 * Version: 1.0.0
 * Author: Antigravity
 * Text Domain: ai-health-chatbot
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// Define Constants
define( 'AIHC_VERSION', '1.0.0' );
define( 'AIHC_PATH', plugin_dir_path( __FILE__ ) );
define( 'AIHC_URL', plugin_dir_url( __FILE__ ) );
define( 'AIHC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Activation Hook
 */
register_activation_hook( __FILE__, 'aihc_activate_plugin' );

function aihc_activate_plugin() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'aihc_bookings';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) DEFAULT NULL,
        guest_name varchar(100) DEFAULT '',
        guest_phone varchar(20) DEFAULT '',
        guest_dob date DEFAULT NULL,
        reason text NOT NULL,
        desired_datetime varchar(255) NOT NULL DEFAULT '',
        status varchar(20) DEFAULT 'new',
        created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        chat_session_id varchar(64) DEFAULT '',
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

// Include required files
require_once AIHC_PATH . 'admin/settings.php';
require_once AIHC_PATH . 'admin/bookings.php';
require_once AIHC_PATH . 'admin/notifications.php';
require_once AIHC_PATH . 'includes/class-ai-service.php';
require_once AIHC_PATH . 'includes/class-booking-handler.php';

/**
 * Main Plugin Class
 */
class AI_Health_Chatbot {
    private static $instance = null;
    private $booking_handler;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->booking_handler = new AIHC_Booking_Handler();
        $this->init_hooks();
    }

    private function init_hooks() {
        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_scripts' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
        add_shortcode( 'ai_health_chat', array( $this, 'render_shortcode' ) );

        // AJAX Handlers
        add_action( 'wp_ajax_aihc_chat_message', array( $this->booking_handler, 'handle_chat_ajax' ) );
        add_action( 'wp_ajax_nopriv_aihc_chat_message', array( $this->booking_handler, 'handle_chat_ajax' ) );
        add_action( 'wp_ajax_aihc_submit_booking', array( $this->booking_handler, 'submit_booking_ajax' ) );
        add_action( 'wp_ajax_nopriv_aihc_submit_booking', array( $this->booking_handler, 'submit_booking_ajax' ) );
    }

    public function register_admin_menu() {
        add_menu_page(
            __( 'AI Chatbot', 'ai-health-chatbot' ),
            __( 'AI Chatbot', 'ai-health-chatbot' ),
            'manage_options',
            'aihc-dashboard',
            'aihc_render_bookings_page',
            'dashicons-format-chat',
            25
        );

        add_submenu_page(
            'aihc-dashboard',
            __( 'Lịch hẹn', 'ai-health-chatbot' ),
            __( 'Lịch hẹn', 'ai-health-chatbot' ),
            'manage_options',
            'aihc-dashboard',
            'aihc_render_bookings_page'
        );

        add_submenu_page(
            'aihc-dashboard',
            __( 'Cài đặt', 'ai-health-chatbot' ),
            __( 'Cài đặt', 'ai-health-chatbot' ),
            'manage_options',
            'aihc-settings',
            'aihc_render_settings_page'
        );
    }

    public function enqueue_public_scripts() {
        wp_enqueue_style( 'aihc-public-css', AIHC_URL . 'public/css/chatbot-widget.css', array(), AIHC_VERSION );
        wp_enqueue_script( 'aihc-public-js', AIHC_URL . 'public/js/chatbot-widget.js', array( 'jquery' ), AIHC_VERSION, true );

        $settings = get_option( 'aihc_settings', array(
            'bot_name' => 'AI Health Assistant',
            'primary_color' => '#007bff',
            'bot_avatar' => ''
        ) );

        $user_data = array(
            'is_logged_in' => is_user_logged_in(),
            'user_name'    => '',
            'user_phone'   => ''
        );

        if ( is_user_logged_in() ) {
            $user = wp_get_current_user();
            $user_data['user_name'] = $user->display_name;
            $user_data['user_phone'] = get_user_meta( $user->ID, 'billing_phone', true ) ?: get_user_meta( $user->ID, 'phone', true );
        }

        wp_localize_script( 'aihc-public-js', 'aihc_data', array(
            'ajax_url'     => admin_url( 'admin-ajax.php' ),
            'nonce'        => wp_create_nonce( 'aihc_nonce' ),
            'bot_name'     => $settings['bot_name'],
            'is_logged_in' => $user_data['is_logged_in'],
            'user_name'    => $user_data['user_name'],
            'user_phone'   => $user_data['user_phone']
        ) );

        // Dynamic Primary Color
        $custom_css = "
            :root {
                --aihc-primary-color: " . esc_attr( $settings['primary_color'] ) . ";
            }
        ";
        wp_add_inline_style( 'aihc-public-css', $custom_css );
    }

    public function enqueue_admin_scripts() {
        // Admin styling if needed
    }

    public function render_shortcode() {
        $settings = get_option( 'aihc_settings', array(
            'bot_name' => 'AI Health Assistant',
            'bot_avatar' => ''
        ) );

        ob_start();
        ?>
        <div id="aihc-chat-widget">
            <div id="aihc-chat-trigger">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
            </div>
            <div id="aihc-chat-container">
                <div id="aihc-chat-header">
                    <div id="aihc-chat-header-info">
                        <div id="aihc-chat-header-avatar">
                            <?php if ( $settings['bot_avatar'] ) : ?>
                                <img src="<?php echo esc_url( $settings['bot_avatar'] ); ?>" alt="Avatar">
                            <?php else : ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            <?php endif; ?>
                        </div>
                        <div id="aihc-chat-header-title"><?php echo esc_html( $settings['bot_name'] ); ?></div>
                    </div>
                    <div id="aihc-chat-close">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </div>
                </div>
                <div id="aihc-chat-messages">
                    <!-- Messages loaded here -->
                </div>
                <div id="aihc-chat-input-area">
                    <input type="text" id="aihc-chat-input" placeholder="<?php echo esc_attr__( 'Nhập câu hỏi của bạn...', 'ai-health-chatbot' ); ?>">
                    <button id="aihc-chat-send">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Initialize the plugin
AI_Health_Chatbot::get_instance();
