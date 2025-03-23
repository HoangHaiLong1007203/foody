<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../app/services/VnPayService.php';

// Nạp cấu hình VNPay
$paymentConfig = require_once __DIR__ . '/../../../config/payment_config.php';
$vnp_HashSecret = $paymentConfig['vnpay']['hash_secret']; 
$vnp_TmnCode = $paymentConfig['vnpay']['tmn_code']; 
$isSandbox = $paymentConfig['vnpay']['is_sandbox'];

// Tạo thư mục log riêng cho từng môi trường
$logPrefix = $isSandbox ? 'sandbox_' : 'production_';

// Xây dựng bộ ghi log để theo dõi giao dịch
function logVnpayTransaction($data, $status, $message) {
    global $logPrefix;
    
    $logDir = __DIR__ . '/../../../logs/payments';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/' . $logPrefix . 'vnpay_transactions_' . date('Y-m-d') . '.log';
    $logData = date('Y-m-d H:i:s') . " | Status: $status | Message: $message | Data: " . json_encode($data, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    
    file_put_contents($logFile, $logData, FILE_APPEND);
}

try {
    $vnpayService = new VnPayService();
    $inputData = [];
    
    foreach ($_GET as $key => $value) {
        if (substr($key, 0, 4) == "vnp_") {
            $inputData[$key] = $value;
        }
    }
    
    // Thêm đoạn code này để kiểm tra nếu URL redirect không đúng hoặc thiếu tham số
    if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'bedpage.com') !== false) {
        logVnpayTransaction($_GET, 'error', 'Redirect từ domain không đúng: ' . $_SERVER['HTTP_REFERER']);
        $_SESSION['payment_result'] = [
            'status' => 'failed',
            'message' => 'Lỗi chuyển hướng không đúng từ cổng thanh toán',
            'error_code' => '404_REDIRECT'
        ];
        header('Location: /views/user/pages/payment-failed.php');
        exit;
    }

    // Nếu không có dữ liệu từ VNPay hoặc có lỗi kết nối
    if (empty($_GET) || !isset($_GET['vnp_ResponseCode'])) {
        logVnpayTransaction($_GET, 'error', 'Không nhận được dữ liệu đầy đủ từ VNPay');
        $_SESSION['payment_result'] = [
            'status' => 'failed',
            'message' => 'Quá trình thanh toán bị gián đoạn hoặc không nhận được phản hồi từ cổng thanh toán',
            'error_code' => 'CONNECTION_ERROR'
        ];
        header('Location: /views/user/pages/payment-failed.php');
        exit;
    }
    
    $result = $vnpayService->processReturnData($inputData);
    
    // Kết nối database
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Tìm đơn hàng tương ứng
    $stmt = $pdo->prepare("
        SELECT order_id, order_code, total, status, payment_status, user_id
        FROM Orders 
        WHERE order_code = ?
    ");
    $stmt->execute([$result['order_code']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        // Không tìm thấy đơn hàng
        $_SESSION['payment_result'] = [
            'status' => 'failed',
            'message' => 'Không tìm thấy đơn hàng tương ứng với mã ' . $result['order_code'],
            'order_code' => $result['order_code']
        ];
        logVnpayTransaction($inputData, 'error', 'Không tìm thấy đơn hàng: ' . $result['order_code']);
        header('Location: /views/user/pages/payment-failed.php');
        exit;
    }
    
    // Thêm vào phần xử lý khi thanh toán thành công
    if ($result['success']) {
        // Nếu thanh toán thành công, xóa giỏ hàng
        $stmt = $pdo->prepare("DELETE FROM Cart WHERE user_id = ?");
        $stmt->execute([$order['user_id']]);
        
        // Xóa thông tin giỏ hàng khỏi session
        unset($_SESSION['cart_count']);
        unset($_SESSION['cart_subtotal']);
        unset($_SESSION['shipping_fee']);
        unset($_SESSION['coupon_discount']);
        unset($_SESSION['cart_total']);
        unset($_SESSION['shipping_method_id']);
        unset($_SESSION['shipping_method_name']);
        unset($_SESSION['coupon_code']);
        unset($_SESSION['coupon_id']);
        unset($_SESSION['coupon_type']);
        unset($_SESSION['coupon_value']);
        
        // Xóa thông tin đơn hàng chờ xử lý
        unset($_SESSION['pending_order']);
        
        header('Location: /views/user/pages/order-success.php?order_id=' . $order['order_id']);
        exit;
    } else {
        // Nếu thanh toán thất bại, cập nhật trạng thái đơn hàng thành "cancelled"
        $stmt = $pdo->prepare("
            UPDATE Orders 
            SET status = 'cancelled', payment_status = 'failed', updated_at = NOW()
            WHERE order_id = ?
        ");
        $stmt->execute([$order['order_id']]);
        
        // Khôi phục số lượng tồn kho
        $stmt = $pdo->prepare("
            SELECT product_id, variant_id, quantity FROM Order_Items
            WHERE order_id = ?
        ");
        $stmt->execute([$order['order_id']]);
        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($orderItems as $item) {
            if (!empty($item['variant_id'])) {
                $stockStmt = $pdo->prepare("UPDATE Product_Variants SET stock = stock + ? WHERE variant_id = ?");
                $stockStmt->execute([$item['quantity'], $item['variant_id']]);
            } else {
                $stockStmt = $pdo->prepare("UPDATE Products SET stock = stock + ? WHERE product_id = ?");
                $stockStmt->execute([$item['quantity'], $item['product_id']]);
            }
        }
        
        // KHÔNG xóa giỏ hàng và thông tin session liên quan
        
        // Cập nhật coupon usage nếu có
        if (isset($_SESSION['coupon_id']) && $_SESSION['coupon_id'] > 0) {
            $stmt = $pdo->prepare("UPDATE Coupons SET used_count = used_count - 1 WHERE coupon_id = ?");
            $stmt->execute([$_SESSION['coupon_id']]);
        }
        
        // Thêm vào danh sách mã lỗi đã xử lý
        $errorCode = $_GET['vnp_ResponseCode'];
        $paymentMessage = "";
        switch ($errorCode) {
            case '76':
                $paymentMessage = "Ngân hàng không hỗ trợ cho website này. Vui lòng chọn ngân hàng khác hoặc liên hệ quản trị viên";
                break;
            default:
                $paymentMessage = "Có lỗi xảy ra trong quá trình thanh toán. Vui lòng liên hệ quản trị viên để được hỗ trợ.";
                break;
        }
        
        header('Location: /views/user/pages/payment-failed.php?order_id=' . $order['order_id'] . '&error_message=' . urlencode($paymentMessage));
        exit;
    }
    
} catch (Exception $e) {
    logVnpayTransaction($_GET, 'error', 'Exception: ' . $e->getMessage());
    die("Lỗi xử lý: " . $e->getMessage());
} 