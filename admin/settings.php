<?php
/**
 * Admin Settings for AI Health Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function aihc_render_settings_page() {
    // Check user capabilities
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // Handle form submission
    if ( isset( $_POST['aihc_save_settings'] ) && check_admin_referer( 'aihc_settings_nonce' ) ) {
        $settings = array(
            'api_key' => sanitize_text_field( $_POST['aihc_api_key'] ),
            'model' => sanitize_text_field( $_POST['aihc_model'] ),
            'system_prompt' => sanitize_textarea_field( $_POST['aihc_system_prompt'] ),
            'bot_name' => sanitize_text_field( $_POST['aihc_bot_name'] ),
            'bot_avatar' => esc_url_raw( $_POST['aihc_bot_avatar'] ),
            'primary_color' => sanitize_hex_color( $_POST['aihc_primary_color'] ),
            'admin_email' => sanitize_email( $_POST['aihc_admin_email'] ),
            'enable_booking' => isset( $_POST['aihc_enable_booking'] ) ? 'yes' : 'no',
        );

        update_option( 'aihc_settings', $settings );
        echo '<div class="updated"><p>' . esc_html__( 'Cài đặt đã được lưu!', 'ai-health-chatbot' ) . '</p></div>';
    }

    $settings = get_option( 'aihc_settings', array(
        'api_key' => '',
        'model' => 'gemini-2.5-flash',
        'system_prompt' => 'Bạn là một trợ lý y tế chuyên nghiệp cho phòng khám. HỆ THỐNG CỦA CHÚNG TÔI CÓ CHỨC NĂNG ĐẶT LỊCH KHÁM TỰ ĐỘNG. Khi người dùng muốn đặt lịch, bạn hãy đồng ý giúp đỡ (ví dụ: "Vâng, tôi sẽ giúp bạn đặt lịch ngay") và giải thích rằng bạn sẽ thu thập thông tin của họ. KHÔNG được nói rằng bạn không thể đặt lịch. QUAN TRỌNG: Hãy trình bày câu trả lời dễ đọc bằng cách sử dụng **chữ in đậm** cho các ý chính và danh sách gạch đầu dòng (-) cho các hướng dẫn.',
        'bot_name' => 'AI Health Assistant',
        'bot_avatar' => '',
        'primary_color' => '#007bff',
        'admin_email' => get_option( 'admin_email' ),
        'enable_booking' => 'yes',
    ) );

    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'Cấu hình AI Health Chatbot (Google Gemini)', 'ai-health-chatbot' ); ?></h1>
        <form method="post" action="">
            <?php wp_nonce_field( 'aihc_settings_nonce' ); ?>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row"><?php echo esc_html__( 'Gemini API Key', 'ai-health-chatbot' ); ?></th>
                    <td><input type="password" name="aihc_api_key" value="<?php echo esc_attr( $settings['api_key'] ); ?>" class="regular-text" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><?php echo esc_html__( 'Mô hình AI', 'ai-health-chatbot' ); ?></th>
                    <td>
                        <select name="aihc_model">
                            <option value="gemini-2.5-flash" <?php selected( $settings['model'], 'gemini-2.5-flash' ); ?>>Gemini 2.5 Flash (Nhanh nhất & Hiệu quả)</option>
                            <option value="gemini-2.5-pro" <?php selected( $settings['model'], 'gemini-2.5-pro' ); ?>>Gemini 2.5 Pro (Thông minh nhất - Đề xuất)</option>
                            <option value="gemini-3.1-flash-preview" <?php selected( $settings['model'], 'gemini-3.1-flash-preview' ); ?>>Gemini 3.1 Flash (Bản thử nghiệm mới)</option>
                        </select>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row"><?php echo esc_html__( 'System Prompt', 'ai-health-chatbot' ); ?></th>
                    <td><textarea name="aihc_system_prompt" rows="5" class="large-text"><?php echo esc_textarea( $settings['system_prompt'] ); ?></textarea></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><?php echo esc_html__( 'Tên Chatbot', 'ai-health-chatbot' ); ?></th>
                    <td><input type="text" name="aihc_bot_name" value="<?php echo esc_attr( $settings['bot_name'] ); ?>" class="regular-text" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><?php echo esc_html__( 'Avatar URL', 'ai-health-chatbot' ); ?></th>
                    <td><input type="text" name="aihc_bot_avatar" value="<?php echo esc_attr( $settings['bot_avatar'] ); ?>" class="regular-text" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><?php echo esc_html__( 'Màu sắc chủ đạo', 'ai-health-chatbot' ); ?></th>
                    <td><input type="color" name="aihc_primary_color" value="<?php echo esc_attr( $settings['primary_color'] ); ?>" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><?php echo esc_html__( 'Email nhận thông báo', 'ai-health-chatbot' ); ?></th>
                    <td><input type="email" name="aihc_admin_email" value="<?php echo esc_attr( $settings['admin_email'] ); ?>" class="regular-text" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row"><?php echo esc_html__( 'Bật tính năng đặt lịch', 'ai-health-chatbot' ); ?></th>
                    <td><input type="checkbox" name="aihc_enable_booking" <?php checked( $settings['enable_booking'], 'yes' ); ?> /></td>
                </tr>
            </table>
            <p class="submit">
                <input type="submit" name="aihc_save_settings" class="button-primary" value="<?php echo esc_attr__( 'Lưu cài đặt', 'ai-health-chatbot' ); ?>" />
            </p>
        </form>
    </div>
    <?php
}
