<?php
/**
 * Admin Bookings Management for AI Health Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function aihc_render_bookings_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'aihc_bookings';

    // Handle Status Updates
    if ( isset( $_GET['action'] ) && isset( $_GET['id'] ) && check_admin_referer( 'aihc_booking_action' ) ) {
        $id = intval( $_GET['id'] );
        $action = sanitize_text_field( $_GET['action'] );
        
        $status_map = array(
            'confirm' => 'confirmed',
            'cancel'  => 'cancelled',
            'see'     => 'seen'
        );

        if ( array_key_exists( $action, $status_map ) ) {
            $wpdb->update( $table_name, array( 'status' => $status_map[$action] ), array( 'id' => $id ) );
            echo '<div class="updated"><p>' . esc_html__( 'Cập nhật trạng thái thành công!', 'ai-health-chatbot' ) . '</p></div>';
        }
    }

    // Fetch Bookings
    $bookings = $wpdb->get_results( "SELECT * FROM $table_name ORDER BY created_at DESC" );

    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'Quản lý Lịch hẹn', 'ai-health-chatbot' ); ?></h1>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php echo esc_html__( 'ID', 'ai-health-chatbot' ); ?></th>
                    <th><?php echo esc_html__( 'Người đặt', 'ai-health-chatbot' ); ?></th>
                    <th><?php echo esc_html__( 'SĐT', 'ai-health-chatbot' ); ?></th>
                    <th><?php echo esc_html__( 'Lý do / Triệu chứng', 'ai-health-chatbot' ); ?></th>
                    <th><?php echo esc_html__( 'Ngày giờ hẹn', 'ai-health-chatbot' ); ?></th>
                    <th><?php echo esc_html__( 'Trạng thái', 'ai-health-chatbot' ); ?></th>
                    <th><?php echo esc_html__( 'Thao tác', 'ai-health-chatbot' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( $bookings ) : ?>
                    <?php foreach ( $bookings as $booking ) : ?>
                        <?php
                        $name = $booking->user_id ? get_userdata( $booking->user_id )->display_name : $booking->guest_name;
                        $phone = $booking->guest_phone;
                        ?>
                        <tr>
                            <td><?php echo esc_html( $booking->id ); ?></td>
                            <td><?php echo esc_html( $name ); ?> <?php echo $booking->user_id ? '<span class="dashicons dashicons-admin-users" title="Thành viên"></span>' : '<span class="dashicons dashicons-businessman" title="Khách"></span>'; ?></td>
                            <td><?php echo esc_html( $phone ); ?></td>
                            <td><?php echo esc_html( $booking->reason ); ?></td>
                            <td>
                                <?php 
                                $timestamp = strtotime( $booking->desired_datetime );
                                if ( $timestamp ) {
                                    echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp ) );
                                } else {
                                    echo esc_html( $booking->desired_datetime );
                                }
                                ?>
                            </td>
                            <td>
                                <?php
                                $status_labels = array(
                                    'new'       => '<span class="badge-new" style="background:#d63638;color:#fff;padding:2px 6px;border-radius:4px;">Mới</span>',
                                    'seen'      => '<span style="background:#72aee6;color:#fff;padding:2px 6px;border-radius:4px;">Đã xem</span>',
                                    'confirmed' => '<span style="background:#00a32a;color:#fff;padding:2px 6px;border-radius:4px;">Đã xác nhận</span>',
                                    'cancelled' => '<span style="background:#646970;color:#fff;padding:2px 6px;border-radius:4px;">Đã hủy</span>',
                                );
                                echo isset( $status_labels[$booking->status] ) ? $status_labels[$booking->status] : esc_html( $booking->status );
                                ?>
                            </td>
                            <td>
                                <?php $nonce = wp_create_nonce( 'aihc_booking_action' ); ?>
                                <a href="<?php echo esc_url( add_query_arg( array( 'action' => 'see', 'id' => $booking->id, '_wpnonce' => $nonce ) ) ); ?>" class="button button-small">Xem</a>
                                <a href="<?php echo esc_url( add_query_arg( array( 'action' => 'confirm', 'id' => $booking->id, '_wpnonce' => $nonce ) ) ); ?>" class="button button-small button-primary">Xác nhận</a>
                                <a href="<?php echo esc_url( add_query_arg( array( 'action' => 'cancel', 'id' => $booking->id, '_wpnonce' => $nonce ) ) ); ?>" class="button button-small">Hủy</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="7"><?php echo esc_html__( 'Chưa có lịch hẹn nào.', 'ai-health-chatbot' ); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
