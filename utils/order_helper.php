<?php
/**
 * Các hàm tiện ích xử lý đơn hàng
 */

require_once __DIR__ . '/mail_helper.php';
require_once __DIR__ . '/email_templates.php';

/**
 * Cập nhật trạng thái đơn hàng và gửi email thông báo
 * 
 * @param PDO $pdo Kết nối PDO
 * @param int $orderId ID đơn hàng
 * @param string $status Trạng thái mới
 * @param int $userId ID người dùng thực hiện hành động
 * @param string $note Ghi chú về trạng thái
 * @return bool Kết quả cập nhật
 */
function updateOrderStatus($pdo, $orderId, $status, $userId, $note = '') {
    try {
        // Bắt đầu transaction
        $pdo->beginTransaction();
        
        // Cập nhật trạng thái đơn hàng
        $stmt = $pdo->prepare("UPDATE Orders SET status = ?, updated_at = NOW() WHERE order_id = ?");
        $stmt->execute([$status, $orderId]);
        
        // Thêm vào lịch sử đơn hàng
        $stmt = $pdo->prepare("
            INSERT INTO Order_History (order_id, user_id, status, note, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$orderId, $userId, $status, $note]);
        
        // Lấy thông tin đơn hàng để gửi email
        $stmt = $pdo->prepare("
            SELECT o.order_code, o.shipping_email, o.shipping_name
            FROM Orders o
            WHERE o.order_id = ?
        ");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Commit transaction
        $pdo->commit();
        
        // Gửi email thông báo nếu có email
        if ($order && !empty($order['shipping_email'])) {
            $emailTemplate = getOrderStatusEmailTemplate(
                $order['shipping_email'], 
                $orderId, 
                $order['order_code'], 
                $status, 
                $note
            );
            
            sendEmail(
                $order['shipping_email'], 
                $emailTemplate['subject'], 
                $emailTemplate['message']
            );
            
            // Gửi email đánh giá nếu đơn hàng đã giao thành công
            if ($status === 'delivered') {
                // Lấy danh sách sản phẩm trong đơn hàng
                $stmt = $pdo->prepare("
                    SELECT oi.product_id, oi.product_name, oi.variant_name,
                    (SELECT pi.image_url FROM Product_Images pi 
                     WHERE pi.product_id = oi.product_id AND pi.is_primary = 1 
                     LIMIT 1) as image_url
                    FROM Order_Items oi
                    WHERE oi.order_id = ?
                ");
                $stmt->execute([$orderId]);
                $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Gửi email mời đánh giá sau 3 ngày
                // Trong thực tế, nên sử dụng hệ thống cron job hoặc queue để làm việc này
                // Ở đây chỉ tạo một bản ghi trong DB để xử lý sau
                $stmt = $pdo->prepare("
                    INSERT INTO Email_Queue (
                        email_to, email_subject, email_type, related_id, 
                        scheduled_at, status, created_at
                    ) VALUES (
                        ?, ?, 'review_request', ?,
                        DATE_ADD(NOW(), INTERVAL 3 DAY), 'pending', NOW()
                    )
                ");
                
                $emailTemplate = getOrderReviewEmailTemplate(
                    $order['shipping_email'],
                    $orderId,
                    $order['order_code'],
                    $products
                );
                
                $stmt->execute([
                    $order['shipping_email'],
                    $emailTemplate['subject'],
                    $orderId
                ]);
            }
            
            // Gửi email cảm ơn khi đơn hàng hoàn tất
            if ($status === 'completed') {
                $emailTemplate = getThankYouEmailTemplate(
                    $order['shipping_email'],
                    $order['shipping_name'],
                    $order['order_code']
                );
                
                sendEmail(
                    $order['shipping_email'],
                    $emailTemplate['subject'],
                    $emailTemplate['message']
                );
            }
        }
        
        return true;
    } catch (Exception $e) {
        // Rollback transaction nếu có lỗi
        $pdo->rollBack();
        error_log('Error updating order status: ' . $e->getMessage());
        return false;
    }
}

/**
 * Xử lý đơn hàng hoàn tất (sau khi đã nhận hàng và không có khiếu nại)
 * 
 * @param PDO $pdo Kết nối PDO
 * @param int $orderId ID đơn hàng
 * @return bool Kết quả xử lý
 */
function completeOrder($pdo, $orderId) {
    try {
        // Lấy thông tin đơn hàng
        $stmt = $pdo->prepare("SELECT user_id, payment_method, total FROM Orders WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            return false;
        }
        
        // Bắt đầu transaction
        $pdo->beginTransaction();
        
        // Cập nhật trạng thái đơn hàng thành 'completed'
        $stmt = $pdo->prepare("UPDATE Orders SET status = 'completed', completed_at = NOW(), updated_at = NOW() WHERE order_id = ?");
        $stmt->execute([$orderId]);
        
        // Thêm vào lịch sử đơn hàng
        $stmt = $pdo->prepare("
            INSERT INTO Order_History (order_id, user_id, status, note, created_at)
            VALUES (?, ?, 'completed', 'Đơn hàng đã hoàn tất', NOW())
        ");
        $stmt->execute([$orderId, $order['user_id']]);
        
        // Cập nhật điểm thưởng cho người dùng (nếu có hệ thống điểm thưởng)
        $rewardPoints = floor($order['total'] / 10000); // Ví dụ: 1 điểm cho mỗi 10,000 VNĐ
        
        if ($rewardPoints > 0) {
            // Kiểm tra xem bảng user_points có tồn tại không
            $stmt = $pdo->prepare("SHOW TABLES LIKE 'User_Points'");
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                // Thêm điểm thưởng
                $stmt = $pdo->prepare("
                    INSERT INTO User_Points (user_id, points, source, source_id, note, created_at)
                    VALUES (?, ?, 'order', ?, 'Điểm thưởng cho đơn hàng', NOW())
                ");
                $stmt->execute([$order['user_id'], $rewardPoints, $orderId]);
                
                // Cập nhật tổng điểm của người dùng
                $stmt = $pdo->prepare("
                    UPDATE Users SET reward_points = COALESCE(reward_points, 0) + ? WHERE user_id = ?
                ");
                $stmt->execute([$rewardPoints, $order['user_id']]);
            }
        }
        
        // Commit transaction
        $pdo->commit();
        
        return true;
    } catch (Exception $e) {
        // Rollback transaction nếu có lỗi
        $pdo->rollBack();
        error_log('Error completing order: ' . $e->getMessage());
        return false;
    }
}

/**
 * Hủy đơn hàng và hoàn trả hàng tồn kho
 * 
 * @param PDO $pdo Kết nối PDO
 * @param int $orderId ID đơn hàng
 * @param int $userId ID người dùng thực hiện hành động
 * @param string $reason Lý do hủy đơn
 * @return bool Kết quả xử lý
 */
function cancelOrder($pdo, $orderId, $userId, $reason = '') {
    try {
        // Bắt đầu transaction
        $pdo->beginTransaction();
        
        // Kiểm tra trạng thái đơn hàng hiện tại
        $stmt = $pdo->prepare("SELECT status, payment_method, shipping_email FROM Orders WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            return false;
        }
        
        // Chỉ hủy được đơn hàng trong các trạng thái nhất định
        $cancelableStatuses = ['pending', 'processing'];
        
        if (!in_array($order['status'], $cancelableStatuses)) {
            $pdo->rollBack();
            return false;
        }
        
        // Cập nhật trạng thái đơn hàng thành 'cancelled'
        $stmt = $pdo->prepare("UPDATE Orders SET status = 'cancelled', updated_at = NOW() WHERE order_id = ?");
        $stmt->execute([$orderId]);
        
        // Thêm vào lịch sử đơn hàng
        $stmt = $pdo->prepare("
            INSERT INTO Order_History (order_id, user_id, status, note, created_at)
            VALUES (?, ?, 'cancelled', ?, NOW())
        ");
        $stmt->execute([$orderId, $userId, $reason]);
        
        // Hoàn trả hàng tồn kho
        $stmt = $pdo->prepare("
            SELECT product_id, variant_id, quantity 
            FROM Order_Items 
            WHERE order_id = ?
        ");
        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($items as $item) {
            if (!empty($item['variant_id'])) {
                $stmt = $pdo->prepare("UPDATE Product_Variants SET stock = stock + ? WHERE variant_id = ?");
                $stmt->execute([$item['quantity'], $item['variant_id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE Products SET stock = stock + ? WHERE product_id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }
        }
        
        // Hoàn trả coupon nếu có
        $stmt = $pdo->prepare("
            SELECT coupon_id FROM Orders WHERE order_id = ? AND coupon_id IS NOT NULL
        ");
        $stmt->execute([$orderId]);
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($coupon && $coupon['coupon_id']) {
            $stmt = $pdo->prepare("UPDATE Coupons SET used_count = used_count - 1 WHERE coupon_id = ?");
            $stmt->execute([$coupon['coupon_id']]);
        }
        
        // Commit transaction
        $pdo->commit();
        
        // Gửi email thông báo hủy đơn hàng
        if (!empty($order['shipping_email'])) {
            // Lấy thông tin đơn hàng để gửi email
            $stmt = $pdo->prepare("SELECT order_code FROM Orders WHERE order_id = ?");
            $stmt->execute([$orderId]);
            $orderInfo = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($orderInfo) {
                $emailTemplate = getOrderStatusEmailTemplate(
                    $order['shipping_email'],
                    $orderId,
                    $orderInfo['order_code'],
                    'cancelled',
                    $reason
                );
                
                sendEmail(
                    $order['shipping_email'],
                    $emailTemplate['subject'],
                    $emailTemplate['message']
                );
            }
        }
        
        return true;
    } catch (Exception $e) {
        // Rollback transaction nếu có lỗi
        $pdo->rollBack();
        error_log('Error cancelling order: ' . $e->getMessage());
        return false;
    }
}