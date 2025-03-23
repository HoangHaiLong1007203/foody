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

// Hàm hỗ trợ chuyển đổi định dạng ngày từ VNPay (YYYYMMDDHHmmss) sang format SQL
function formatVnpayDate($vnpayDate) {
    if (!$vnpayDate) return date('Y-m-d H:i:s');
    
    return date('Y-m-d H:i:s', strtotime(
        substr($vnpayDate, 0, 4) . '-' . 
        substr($vnpayDate, 4, 2) . '-' .
        substr($vnpayDate, 6, 2) . ' ' .
        substr($vnpayDate, 8, 2) . ':' .
        substr($vnpayDate, 10, 2) . ':' .
        substr($vnpayDate, 12, 2)
    ));
}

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
    
    // Kiểm tra xem có phải là test từ merchant view không
    $isMerchantViewTest = false;
    if (isset($_GET['test_mode']) && $_GET['test_mode'] == '1' && $isSandbox) {
        $isMerchantViewTest = true;
        
        // Giả lập dữ liệu test cho merchant view
        $inputData = [
            'vnp_Amount' => isset($_GET['amount']) ? intval($_GET['amount']) * 100 : 10000000,
            'vnp_BankCode' => 'NCB',
            'vnp_CardType' => 'ATM',
            'vnp_OrderInfo' => 'Thanh toan don hang test tu merchant view',
            'vnp_PayDate' => date('YmdHis'),
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => $vnp_TmnCode,
            'vnp_TransactionNo' => 'TEST' . time(),
            'vnp_TransactionStatus' => '00',
            'vnp_TxnRef' => isset($_GET['order_code']) ? $_GET['order_code'] : 'TEST' . time(),
            'vnp_SecureHash' => '',
        ];
        
        // Tạo SecureHash giả lập
        $tempHash = $inputData;
        unset($tempHash['vnp_SecureHash']);
        ksort($tempHash);
        $i = 0;
        $hashData = "";
        foreach ($tempHash as $key => $value) {
            if ($i == 1) {
                $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
        }
        $inputData['vnp_SecureHash'] = hash_hmac('sha512', $hashData, $vnp_HashSecret);
        
        logVnpayTransaction($inputData, 'test', 'Testing with Merchant View Simulation');
    }
    
    // Thêm đoạn code này để kiểm tra nếu URL redirect không đúng hoặc thiếu tham số
    if (!$isMerchantViewTest && isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'bedpage.com') !== false) {
        logVnpayTransaction($_GET, 'error', 'Redirect từ domain không đúng: ' . $_SERVER['HTTP_REFERER']);
        $_SESSION['payment_result'] = [
            'status' => 'failed',
            'message' => 'Lỗi chuyển hướng không đúng từ cổng thanh toán',
            'error_code' => '404_REDIRECT'
        ];
        header('Location: /views/user/pages/payment-failed.php');
        exit;
    }

    // Nếu không có dữ liệu từ VNPay hoặc có lỗi kết nối (không áp dụng cho test mode)
    if (!$isMerchantViewTest && (empty($_GET) || !isset($_GET['vnp_ResponseCode']))) {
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
    
    // Nếu đang sử dụng trong môi trường merchant view và chế độ test
    if ($isMerchantViewTest) {
        echo '<div style="text-align:center; margin-top:50px; font-family: Arial, sans-serif;">';
        echo '<h2>Kết quả test thanh toán VNPay (Merchant View)</h2>';
        echo '<div style="max-width:800px; margin:0 auto; background:#f5f5f5; padding:20px; border-radius:5px; text-align:left;">';
        echo '<h3>Thông tin giao dịch:</h3>';
        echo '<ul>';
        echo '<li><strong>Mã đơn hàng:</strong> ' . $result['order_code'] . '</li>';
        echo '<li><strong>Số tiền:</strong> ' . number_format($result['amount']) . ' VND</li>';
        echo '<li><strong>Trạng thái:</strong> ' . ($result['success'] ? '<span style="color:green">Thành công</span>' : '<span style="color:red">Thất bại</span>') . '</li>';
        echo '<li><strong>Mã giao dịch:</strong> ' . ($inputData['vnp_TransactionNo'] ?? 'N/A') . '</li>';
        echo '<li><strong>Mã phản hồi:</strong> ' . ($inputData['vnp_ResponseCode'] ?? 'N/A') . '</li>';
        echo '<li><strong>Ngân hàng:</strong> ' . ($inputData['vnp_BankCode'] ?? 'N/A') . '</li>';
        echo '<li><strong>Thời gian:</strong> ' . formatVnpayDate($inputData['vnp_PayDate'] ?? '') . '</li>';
        echo '<li><strong>Thông báo:</strong> ' . $result['message'] . '</li>';
        echo '</ul>';
        
        echo '<p><a href="/views/user/pages/orders.php" style="display:inline-block; padding:10px 15px; background:#4CAF50; color:white; text-decoration:none; border-radius:3px;">Xem đơn hàng</a></p>';
        echo '</div></div>';
        exit; // Kết thúc xử lý nếu là test mode
    }

    // Thêm vào phần xử lý khi thanh toán thành công
    if ($result['success']) {
        try {
            // Bắt đầu transaction để đảm bảo tính toàn vẹn dữ liệu
            $pdo->beginTransaction();
            
            // Lưu thông tin giao dịch vào bảng Payment_Transactions
            $transactionStmt = $pdo->prepare("
                INSERT INTO Payment_Transactions (
                    order_id, 
                    user_id, 
                    provider, 
                    provider_transaction_id, 
                    amount, 
                    currency, 
                    status, 
                    payment_method, 
                    bank_code, 
                    response_code, 
                    response_message, 
                    raw_response, 
                    transaction_date
                ) VALUES (
                    ?, ?, 'vnpay', ?, ?, 'VND', ?, ?, ?, ?, ?, ?, ?
                )
            ");
            
            $transactionStmt->execute([
                $order['order_id'],
                $order['user_id'],
                $inputData['vnp_TransactionNo'] ?? '',
                $result['amount'],
                $result['success'] ? 'success' : 'failed',
                $inputData['vnp_CardType'] ?? '',
                $inputData['vnp_BankCode'] ?? '',
                $inputData['vnp_ResponseCode'] ?? '',
                $result['message'],
                json_encode($inputData, JSON_UNESCAPED_UNICODE),
                formatVnpayDate($inputData['vnp_PayDate'] ?? '')
            ]);
            
            // Cập nhật trạng thái đơn hàng thành "processing" và payment_status thành "paid"
            $updateOrderStmt = $pdo->prepare("
                UPDATE Orders 
                SET status = 'processing', payment_status = 'paid', updated_at = NOW()
                WHERE order_id = ?
            ");
            $updateOrderStmt->execute([$order['order_id']]);
            
            // Thêm lịch sử đơn hàng
            $historyStmt = $pdo->prepare("
                INSERT INTO Order_History (order_id, user_id, status, note)
                VALUES (?, ?, 'processing', 'Thanh toán VNPay thành công. Mã giao dịch: " . ($inputData['vnp_TransactionNo'] ?? 'N/A') . "')
            ");
            $historyStmt->execute([$order['order_id'], $order['user_id']]);
            
            // Commit transaction
            $pdo->commit();
            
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
            
            // Ghi log giao dịch thành công
            logVnpayTransaction($inputData, 'success', 'Giao dịch thành công. Đơn hàng: ' . $result['order_code']);
            
            header('Location: /views/user/pages/order-success.php?order_id=' . $order['order_id']);
            exit;
        } catch (Exception $dbException) {
            // Nếu có lỗi, rollback transaction
            $pdo->rollBack();
            logVnpayTransaction($inputData, 'error', 'Lỗi cơ sở dữ liệu: ' . $dbException->getMessage());
            $_SESSION['payment_result'] = [
                'status' => 'error',
                'message' => 'Giao dịch thành công nhưng không thể cập nhật dữ liệu. Vui lòng liên hệ quản trị viên.',
                'order_code' => $result['order_code']
            ];
            header('Location: /views/user/pages/payment-failed.php');
            exit;
        }
    } else {
        try {
            // Bắt đầu transaction
            $pdo->beginTransaction();
            
            // Lưu thông tin giao dịch thất bại vào bảng Payment_Transactions
            $transactionStmt = $pdo->prepare("
                INSERT INTO Payment_Transactions (
                    order_id, 
                    user_id, 
                    provider, 
                    provider_transaction_id, 
                    amount, 
                    currency, 
                    status, 
                    payment_method, 
                    bank_code, 
                    response_code, 
                    response_message, 
                    raw_response, 
                    transaction_date
                ) VALUES (
                    ?, ?, 'vnpay', ?, ?, 'VND', 'failed', ?, ?, ?, ?, ?, ?
                )
            ");
            
            $transactionStmt->execute([
                $order['order_id'],
                $order['user_id'],
                $inputData['vnp_TransactionNo'] ?? '',
                $result['amount'],
                $inputData['vnp_CardType'] ?? '',
                $inputData['vnp_BankCode'] ?? '',
                $inputData['vnp_ResponseCode'] ?? '',
                $result['message'],
                json_encode($inputData, JSON_UNESCAPED_UNICODE),
                formatVnpayDate($inputData['vnp_PayDate'] ?? '')
            ]);
            
            // Nếu thanh toán thất bại, cập nhật trạng thái đơn hàng thành "cancelled"
            $stmt = $pdo->prepare("
                UPDATE Orders 
                SET status = 'cancelled', payment_status = 'failed', updated_at = NOW()
                WHERE order_id = ?
            ");
            $stmt->execute([$order['order_id']]);
            
            // Thêm lịch sử đơn hàng
            $historyStmt = $pdo->prepare("
                INSERT INTO Order_History (order_id, user_id, status, note)
                VALUES (?, ?, 'cancelled', 'Thanh toán VNPay thất bại. Mã lỗi: " . ($inputData['vnp_ResponseCode'] ?? 'N/A') . "')
            ");
            $historyStmt->execute([$order['order_id'], $order['user_id']]);
            
            // Commit transaction
            $pdo->commit();
            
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
            
            // Ghi log giao dịch thất bại
            logVnpayTransaction($inputData, 'failed', 'Giao dịch thất bại. Đơn hàng: ' . $result['order_code'] . ', Mã lỗi: ' . ($inputData['vnp_ResponseCode'] ?? 'N/A'));
            
            // Thêm vào danh sách mã lỗi đã xử lý
            $errorCode = $_GET['vnp_ResponseCode'];
            $paymentMessage = "";
            switch ($errorCode) {
                case '24':
                    $paymentMessage = "Giao dịch không thành công do: Khách hàng đã hủy giao dịch";
                    break;
                case '09':
                    $paymentMessage = "Giao dịch không thành công do: Thẻ/Tài khoản của khách hàng chưa đăng ký dịch vụ InternetBanking tại ngân hàng";
                    break;
                case '10':
                    $paymentMessage = "Giao dịch không thành công do: Khách hàng xác thực thông tin thẻ/tài khoản không đúng quá 3 lần";
                    break;
                case '11':
                    $paymentMessage = "Giao dịch không thành công do: Đã hết hạn chờ thanh toán";
                    break;
                case '12':
                    $paymentMessage = "Giao dịch không thành công do: Thẻ/Tài khoản của khách hàng bị khóa";
                    break;
                case '13':
                    $paymentMessage = "Giao dịch không thành công do: Khách hàng nhập sai mật khẩu xác thực giao dịch";
                    break;
                case '51':
                    $paymentMessage = "Giao dịch không thành công do: Tài khoản của quý khách không đủ số dư để thực hiện giao dịch";
                    break;
                case '65':
                    $paymentMessage = "Giao dịch không thành công do: Tài khoản của Quý khách đã vượt quá hạn mức giao dịch trong ngày";
                    break;
                case '75':
                    $paymentMessage = "Ngân hàng thanh toán đang bảo trì";
                    break;
                case '79':
                    $paymentMessage = "Giao dịch không thành công do: KH nhập sai mật khẩu thanh toán quá số lần quy định";
                    break;
                case '76':
                    $paymentMessage = "Ngân hàng không hỗ trợ cho website này. Vui lòng chọn ngân hàng khác hoặc liên hệ quản trị viên";
                    break;
                default:
                    $paymentMessage = "Có lỗi xảy ra trong quá trình thanh toán. Vui lòng liên hệ quản trị viên để được hỗ trợ.";
                    break;
            }
            
            header('Location: /views/user/pages/payment-failed.php?order_id=' . $order['order_id'] . '&error_message=' . urlencode($paymentMessage));
            exit;
        } catch (Exception $dbException) {
            // Nếu có lỗi, rollback transaction
            $pdo->rollBack();
            logVnpayTransaction($inputData, 'error', 'Lỗi cơ sở dữ liệu khi xử lý giao dịch thất bại: ' . $dbException->getMessage());
            header('Location: /views/user/pages/payment-failed.php?order_id=' . $order['order_id']);
            exit;
        }
    }
    
} catch (Exception $e) {
    logVnpayTransaction($_GET, 'error', 'Exception: ' . $e->getMessage());
    die("Lỗi xử lý: " . $e->getMessage());
} 