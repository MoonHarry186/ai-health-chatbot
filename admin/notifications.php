<?php
/**
 * Admin Notifications for AI Health Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register notification badge in WordPress Admin Toolbar
 */
add_action( 'admin_bar_menu', 'aihc_admin_bar_notification', 999 );

function aihc_admin_bar_notification( $wp_admin_bar ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'aihc_bookings';
    
    // Count unread (new) bookings
    $unread_count = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name WHERE status = 'new'" );

    if ( $unread_count > 0 ) {
        $title = sprintf(
            '<span class="ab-icon dashicons-format-chat"></span><span class="ab-label">%d %s</span>',
            $unread_count,
            esc_html__( 'Lịch hẹn mới', 'ai-health-chatbot' )
        );

        $wp_admin_bar->add_node( array(
            'id'    => 'aihc-notifications',
            'title' => $title,
            'href'  => admin_url( 'admin.php?page=aihc-dashboard' ),
            'meta'  => array(
                'class' => 'aihc-toolbar-badge'
            ),
        ) );
    }
}

/**
 * Add custom CSS for the notification badge
 */
add_action( 'admin_head', 'aihc_notification_styles' );

function aihc_notification_styles() {
    ?>
    <style>
        #wp-admin-bar-aihc-notifications .ab-label {
            background-color: #d63638;
            color: #fff;
            padding: 0 6px;
            border-radius: 10px;
            margin-left: 5px;
            font-weight: bold;
        }
        #wp-admin-bar-aihc-notifications:hover .ab-label {
            background-color: #f0f0f1;
            color: #d63638;
        }
    </style>
    <?php
}
