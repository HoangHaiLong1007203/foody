<?php
/**
 * File chứa các mẫu email trong hệ thống
 */

/**
 * Tạo email thông báo thay đổi trạng thái đơn hàng
 * 
 * @param string $email Email khách hàng
 * @param int $orderId Mã đơn hàng
 * @param string $orderCode Mã đơn hàng hiển thị
 * @param string $status Trạng thái mới
 * @param string $note Ghi chú về trạng thái
 * @return array Mảng chứa subject và nội dung email
 */
function getOrderStatusEmailTemplate($email, $orderId, $orderCode, $status, $note = '') {
    // Tiêu đề tương ứng với từng trạng thái
    $statusTitles = [
        'pending' => 'Đơn hàng của bạn đã được tiếp nhận',
        'processing' => 'Đơn hàng của bạn đang được xử lý',
        'shipping' => 'Đơn hàng của bạn đang được giao',
        'delivered' => 'Đơn hàng của bạn đã được giao thành công',
        'completed' => 'Đơn hàng của bạn đã hoàn tất',
        'cancelled' => 'Đơn hàng của bạn đã bị hủy',
        'refunded' => 'Đơn hàng của bạn đã được hoàn tiền'
    ];
    
    // Mô tả chi tiết về từng trạng thái
    $statusDescriptions = [
        'pending' => 'Đơn hàng của bạn đã được tiếp nhận và đang chờ xác nhận.',
        'processing' => 'Đơn hàng của bạn đã được xác nhận và đang được chuẩn bị.',
        'shipping' => 'Đơn hàng của bạn đang được giao đến địa chỉ của bạn.',
        'delivered' => 'Đơn hàng của bạn đã được giao thành công. Cảm ơn bạn đã mua sắm tại WebSaler!',
        'completed' => 'Đơn hàng của bạn đã hoàn tất. Chúng tôi rất mong nhận được đánh giá từ bạn!',
        'cancelled' => 'Đơn hàng của bạn đã bị hủy. Nếu bạn có thắc mắc, vui lòng liên hệ với chúng tôi.',
        'refunded' => 'Đơn hàng của bạn đã được hoàn tiền. Số tiền sẽ được hoàn về phương thức thanh toán gốc của bạn trong vòng 5-7 ngày làm việc.'
    ];
    
    // Màu sắc tương ứng với từng trạng thái
    $statusColors = [
        'pending' => '#3f51b5',
        'processing' => '#ff9800',
        'shipping' => '#2196f3',
        'delivered' => '#4caf50',
        'completed' => '#4caf50',
        'cancelled' => '#f44336',
        'refunded' => '#9c27b0'
    ];
    
    // Nếu trạng thái không tồn tại trong danh sách, sử dụng giá trị mặc định
    $statusTitle = isset($statusTitles[$status]) ? $statusTitles[$status] : 'Cập nhật trạng thái đơn hàng';
    $statusDescription = isset($statusDescriptions[$status]) ? $statusDescriptions[$status] : 'Trạng thái đơn hàng của bạn đã được cập nhật.';
    $statusColor = isset($statusColors[$status]) ? $statusColors[$status] : '#333333';
    
    // Tạo tiêu đề email
    $subject = $statusTitle . ' #' . $orderCode . ' - WebSaler';
    
    // Tạo nội dung email
    $message = '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 5px;">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2 style="color: ' . $statusColor . '; margin: 0;">' . $statusTitle . '</h2>
            <p>' . $statusDescription . '</p>
        </div>
        
        <div style="margin-bottom: 20px; background-color: #f8f9fa; padding: 15px; border-radius: 5px;">
            <p style="margin: 5px 0;"><strong>Mã đơn hàng:</strong> #' . $orderCode . '</p>
            <p style="margin: 5px 0;"><strong>Thời gian cập nhật:</strong> ' . date('d/m/Y H:i') . '</p>
            <p style="margin: 5px 0;"><strong>Trạng thái:</strong> <span style="color: ' . $statusColor . ';">' . $statusTitle . '</span></p>';
    
    if (!empty($note)) {
        $message .= '<p style="margin: 5px 0;"><strong>Ghi chú:</strong> ' . $note . '</p>';
    }
    
    $message .= '</div>
        
        <div style="margin-top: 20px;">
            <a href="http://yourdomain.com/views/user/pages/order-detail.php?order_id=' . $orderId . '" style="display: inline-block; padding: 10px 20px; background-color: ' . $statusColor . '; color: #ffffff; text-decoration: none; border-radius: 5px; font-weight: bold;">Xem chi tiết đơn hàng</a>
        </div>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; color: #666; font-size: 14px;">
            <p>Nếu bạn có bất kỳ câu hỏi nào về đơn hàng, vui lòng liên hệ với chúng tôi qua email support@websaler.com hoặc gọi số (123) 456-7890.</p>
            <p>Trân trọng,<br>Đội ngũ WebSaler</p>
        </div>
    </div>';
    
    return [
        'subject' => $subject,
        'message' => $message
    ];
}

/**
 * Tạo email thông báo đơn hàng đã hoàn tất và yêu cầu đánh giá
 * 
 * @param string $email Email khách hàng
 * @param int $orderId Mã đơn hàng
 * @param string $orderCode Mã đơn hàng hiển thị
 * @param array $products Danh sách sản phẩm trong đơn hàng
 * @return array Mảng chứa subject và nội dung email
 */
function getOrderReviewEmailTemplate($email, $orderId, $orderCode, $products) {
    $subject = 'Mời bạn đánh giá đơn hàng #' . $orderCode . ' - WebSaler';
    
    // Tạo phần sản phẩm để đánh giá
    $productHtml = '';
    foreach ($products as $product) {
        $productHtml .= '<div style="margin-bottom: 20px; padding: 15px; border: 1px solid #eee; border-radius: 5px;">
            <table width="100%">
                <tr>
                    <td width="80" valign="top">
                        <img src="' . (!empty($product['image_url']) ? $product['image_url'] : 'https://via.placeholder.com/80') . '" alt="' . htmlspecialchars($product['product_name']) . '" style="width: 80px; height: 80px; object-fit: cover; border-radius: 5px;">
                    </td>
                    <td valign="top" style="padding-left: 15px;">
                        <h4 style="margin-top: 0; margin-bottom: 5px;">' . htmlspecialchars($product['product_name']) . '</h4>
                        ' . (!empty($product['variant_name']) ? '<p style="margin-top: 0; color: #666; font-size: 14px;">' . htmlspecialchars($product['variant_name']) . '</p>' : '') . '
                        <a href="http://yourdomain.com/views/user/pages/review.php?order_id=' . $orderId . '&product_id=' . $product['product_id'] . '" style="display: inline-block; margin-top: 10px; padding: 8px 15px; background-color: #4caf50; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 14px;">Đánh giá sản phẩm</a>
                    </td>
                </tr>
            </table>
        </div>';
    }
    
    $message = '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 5px;">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2 style="color: #4caf50; margin: 0;">Đơn hàng của bạn đã được giao thành công!</h2>
            <p>Cảm ơn bạn đã mua sắm tại WebSaler. Hãy cho chúng tôi biết cảm nhận của bạn về sản phẩm.</p>
        </div>
        
        <div style="margin-bottom: 20px; background-color: #f8f9fa; padding: 15px; border-radius: 5px;">
            <p style="margin: 5px 0;"><strong>Mã đơn hàng:</strong> #' . $orderCode . '</p>
        </div>
        
        <h3 style="margin-top: 30px; margin-bottom: 15px; color: #333;">Sản phẩm để đánh giá</h3>
        ' . $productHtml . '
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="http://yourdomain.com/views/user/pages/order-detail.php?order_id=' . $orderId . '" style="display: inline-block; padding: 10px 20px; background-color: #3f51b5; color: #ffffff; text-decoration: none; border-radius: 5px; font-weight: bold;">Xem toàn bộ đơn hàng</a>
        </div>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; color: #666; font-size: 14px;">
            <p>Nếu bạn có bất kỳ câu hỏi nào về đơn hàng, vui lòng liên hệ với chúng tôi qua email support@websaler.com hoặc gọi số (123) 456-7890.</p>
            <p>Trân trọng,<br>Đội ngũ WebSaler</p>
        </div>
    </div>';
    
    return [
        'subject' => $subject,
        'message' => $message
    ];
}

/**
 * Tạo email cảm ơn khách hàng sau khi hoàn tất đơn hàng
 * 
 * @param string $email Email khách hàng
 * @param string $name Tên khách hàng
 * @param string $orderCode Mã đơn hàng
 * @return array Mảng chứa subject và nội dung email
 */
function getThankYouEmailTemplate($email, $name, $orderCode) {
    $subject = 'Cảm ơn bạn đã mua sắm tại WebSaler!';
    
    $message = '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 5px;">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2 style="color: #4caf50; margin: 0;">Cảm ơn bạn, ' . htmlspecialchars($name) . '!</h2>
            <p>Đơn hàng #' . $orderCode . ' của bạn đã hoàn tất.</p>
        </div>
        
        <div style="text-align: center; margin: 30px 0;">
            <p style="font-size: 16px; line-height: 1.6;">Chúng tôi rất vui khi được phục vụ bạn và mong rằng bạn hài lòng với trải nghiệm mua sắm tại WebSaler.</p>
            <p style="font-size: 16px; line-height: 1.6;">Dưới đây là mã giảm giá cho lần mua hàng tiếp theo của bạn:</p>
            <div style="background-color: #f8f9fa; border: 2px dashed #3f51b5; border-radius: 5px; padding: 15px; display: inline-block; margin: 20px 0;">
                <h3 style="margin: 0; color: #3f51b5; font-size: 24px;">THANKS10</h3>
                <p style="margin: 5px 0 0; font-size: 14px; color: #666;">Giảm 10% cho đơn hàng tiếp theo</p>
            </div>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="http://yourdomain.com" style="display: inline-block; padding: 10px 20px; background-color: #3f51b5; color: #ffffff; text-decoration: none; border-radius: 5px; font-weight: bold;">Tiếp tục mua sắm</a>
        </div>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; color: #666; font-size: 14px;">
            <p>Nếu bạn có bất kỳ câu hỏi nào, vui lòng liên hệ với chúng tôi qua email support@websaler.com hoặc gọi số (123) 456-7890.</p>
            <p>Trân trọng,<br>Đội ngũ WebSaler</p>
        </div>
    </div>';
    
    return [
        'subject' => $subject,
        'message' => $message
    ];
}