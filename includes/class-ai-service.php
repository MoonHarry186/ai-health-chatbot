<?php
/**
 * AI Service for AI Health Chatbot (Google Gemini Integration)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AIHC_AI_Service {
    private $api_key;
    private $model;
    private $system_prompt;

    public function __construct() {
        $settings = get_option( 'aihc_settings', array() );
        $this->api_key = isset( $settings['api_key'] ) ? $settings['api_key'] : '';
        // Standard stable model for April 2026
        $this->model = isset( $settings['model'] ) ? $settings['model'] : 'gemini-2.5-flash';
        $this->system_prompt = isset( $settings['system_prompt'] ) ? $settings['system_prompt'] : 'Bạn là một trợ lý y tế chuyên nghiệp.';
    }

    /**
     * Get response from Google Gemini
     * Using v1beta as confirmed by direct diagnostics for 2026 models
     */
    public function get_ai_response( $messages ) {
        if ( empty( $this->api_key ) ) {
            return array( 'role' => 'bot', 'text' => 'Chào bạn! Vui lòng nhờ Quản trị viên cấu hình Gemini API Key để tôi có thể hỗ trợ bạn tốt hơn.' );
        }

        // v1beta supports system_instruction and newer model features in 2026
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->api_key}";

        $contents = array();
        foreach ( $messages as $msg ) {
            $contents[] = array(
                'role'  => ( $msg['sender'] === 'user' ) ? 'user' : 'model',
                'parts' => array(
                    array( 'text' => $msg['text'] )
                )
            );
        }

        $body = array(
            'contents' => $contents,
            'system_instruction' => array(
                'parts' => array(
                    array( 'text' => $this->system_prompt )
                )
            ),
            'generationConfig' => array(
                'temperature' => 0.7,
                'maxOutputTokens' => 1024,
            )
        );

        $response = wp_remote_post( $url, array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body' => json_encode( $body ),
        ) );

        if ( is_wp_error( $response ) ) {
            return array( 'error' => $response->get_error_message() );
        }

        $response_code = wp_remote_retrieve_response_code( $response );
        $body_response = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $response_code !== 200 ) {
            $error_msg = isset( $body_response['error']['message'] ) ? $body_response['error']['message'] : 'Lỗi không xác định từ API.';
            return array( 'error' => "API Error ({$response_code}): " . $error_msg );
        }

        if ( ! isset( $body_response['candidates'][0]['content']['parts'][0]['text'] ) ) {
            return array( 'error' => 'Không nhận được phản hồi hợp lệ từ Gemini. Hãy thử lại sau ít phút.' );
        }

        return array( 'text' => $body_response['candidates'][0]['content']['parts'][0]['text'] );
    }
}
