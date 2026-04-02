<?php
/**
 * Booking Handler for AI Health Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AIHC_Booking_Handler {
    private $table_name;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'aihc_bookings';
    }

    /**
     * Handle AJAX Chat Message
     */
    public function handle_chat_ajax() {
        check_ajax_referer( 'aihc_nonce', 'nonce' );

        $message = sanitize_text_field( $_POST['message'] );
        $history = isset( $_POST['history'] ) ? $_POST['history'] : array();

        // 1. Analyze if user wants to book (Simple heuristic for v1.0)
        $booking_keywords = array( 'đặt lịch', 'khám', 'hẹn', 'booking', 'appointment' );
        $is_booking_intent = false;
        foreach ( $booking_keywords as $keyword ) {
            if ( stripos( $message, $keyword ) !== false ) {
                $is_booking_intent = true;
                break;
            }
        }

        // 2. AI Response
        $ai_service = new AIHC_AI_Service();
        $response = $ai_service->get_ai_response( $history );

        if ( isset( $response['error'] ) ) {
            wp_send_json_error( array( 'message' => $response['error'] ) );
        }

        // 3. Special handling for booking if intent detected
        // Note: In a real-world scenario, we'd use function calling or more complex NLP.
        // For v1.0, we prioritize the AI's natural response but add a hook for the booking flow 
        // to be triggered by the client if the AI confirms a booking is possible.

        wp_send_json_success( array(
            'bot_response' => $response['text'],
            'intent'       => $is_booking_intent ? 'booking' : 'general'
        ) );
    }

    /**
     * Finalize Booking via AJAX
     */
    public function submit_booking_ajax() {
        check_ajax_referer( 'aihc_nonce', 'nonce' );

        global $wpdb;
        $user_id = is_user_logged_in() ? get_current_user_id() : NULL;
        
        // Ensure guest_name is taken from the submitted 'name' which is what we collected in chat
        $guest_name = sanitize_text_field( $_POST['name'] );
        $guest_phone = sanitize_text_field( $_POST['phone'] );
        $reason = sanitize_textarea_field( $_POST['reason'] );
        $datetime = sanitize_text_field( $_POST['datetime'] );

        $data = array(
            'user_id'          => $user_id,
            'guest_name'       => $guest_name,
            'guest_phone'      => $guest_phone,
            'reason'           => $reason,
            'desired_datetime' => $datetime,
            'status'           => 'new',
            'created_at'       => current_time( 'mysql' ),
        );

        $result = $wpdb->insert( $this->table_name, $data );

        if ( $result ) {
            $this->send_admin_email( $data );
            wp_send_json_success( array( 'message' => 'Lịch hẹn đã được lưu thành công!' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Lỗi khi lưu lịch hẹn.' ) );
        }
    }

    private function send_admin_email( $data ) {
        $settings = get_option( 'aihc_settings' );
        $to = ! empty( $settings['admin_email'] ) ? $settings['admin_email'] : get_option( 'admin_email' );
        
        $subject = '[AI Health Chatbot] Lịch hẹn mới từ ' . ( $data['user_id'] ? 'Thành viên' : 'Khách' );
        
        $message = "Bạn có một yêu cầu đặt lịch khám mới:\n\n";
        $message .= "Họ tên: " . $data['guest_name'] . "\n";
        $message .= "Số điện thoại: " . $data['guest_phone'] . "\n";
        $message .= "Lý do khám: " . $data['reason'] . "\n";
        $message .= "Thời gian mong muốn: " . $data['desired_datetime'] . "\n";
        $message .= "\nQuản lý tại: " . admin_url( 'admin.php?page=aihc-dashboard' );

        wp_mail( $to, $subject, $message );
    }
}
