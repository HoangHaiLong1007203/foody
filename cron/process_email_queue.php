<?php
/**
 * Script xử lý hàng đợi email
 * Chạy định kỳ bằng cron job (ví dụ: mỗi 5 phút)
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/utils/mail_helper.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/utils/email_templates.php';

try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    
    // Lấy các email đến hạn gửi (status = pending và scheduled_at <= now)
    $stmt = $pdo->prepare("
        SELECT * FROM Email_Queue 
        WHERE status = 'pending' 
          AND scheduled_at <= NOW() 
          AND retry_count < 3
        ORDER BY scheduled_at 
        LIMIT 50
    ");
    $stmt->execute();
    $emailsToSend = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($emailsToSend as $email) {
        try {
            $emailContent = null;
            
            // Xử lý các loại email khác nhau
            switch ($email['email_type']) {
                case 'review_request':
                    // Lấy thông tin đơn hàng
                    $stmt = $pdo->prepare("
                        SELECT o.order_code FROM Orders o WHERE o.order_id = ?
                    ");
                    $stmt->execute([$email['related_id']]);
                    $order = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Lấy danh sách sản phẩm trong đơn hàng
                    $stmt = $pdo->prepare("
                        SELECT oi.product_id, oi.product_name, oi.variant_name,
                        (SELECT pi.image_url FROM Product_Images pi 
                         WHERE pi.product_id = oi.product_id AND pi.is_primary = 1 
                         LIMIT 1) as image_url
                        FROM Order_Items oi
                        WHERE oi.order_id = ?
                    ");
                    $stmt->execute([$email['related_id']]);
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Tạo nội dung email đánh giá
                    $emailTemplate = getOrderReviewEmailTemplate(
                        $email['email_to'],
                        $email['related_id'],
                        $order['order_code'],
                        $products
                    );
                    
                    $emailContent = $emailTemplate['message'];
                    break;
                    
                // Thêm các loại email khác nếu cần
                default:
                    // Sử dụng nội dung đã lưu trong DB
                    $emailContent = $email['email_body'];
                    break;
            }
            
            if (!empty($emailContent)) {
                // Gửi email
                $sent = sendEmail(
                    $email['email_to'],
                    $email['email_subject'],
                    $emailContent
                );
                
                if ($sent) {
                    // Cập nhật trạng thái thành công
                    $stmt = $pdo->prepare("
                        UPDATE Email_Queue 
                        SET status = 'sent', sent_at = NOW(), updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$email['id']]);
                } else {
                    throw new Exception("Failed to send email");
                }
            } else {
                throw new Exception("Empty email content");
            }
        } catch (Exception $e) {
            // Cập nhật trạng thái thất bại và tăng số lần thử
            $stmt = $pdo->prepare("
                UPDATE Email_Queue 
                SET status = 'failed', 
                    error_message = ?, 
                    retry_count = retry_count + 1,
                    updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$e->getMessage(), $email['id']]);
            
            // Log lỗi
            error_log('Email queue error: ' . $e->getMessage() . ' for email ID: ' . $email['id']);
        }
    }
    
} catch (PDOException $e) {
    error_log('Database error in email queue processing: ' . $e->getMessage());
} 