<?php
session_start();
require_once __DIR__ . '/../../../app/services/VnPayService.php';

$vnpayService = new VnPayService();
$isValidReturn = false;
$paymentSuccess = false;
$orderCode = isset($_GET['vnp_TxnRef']) ? $_GET['vnp_TxnRef'] : 'N/A';
$amount = isset($_GET['vnp_Amount']) ? $_GET['vnp_Amount'] / 100 : 0;
$paymentMessage = '';

// Debug tham số gửi đến
$debugMode = false; // Đặt thành false khi chạy production

if ($debugMode) {
    echo "<h2>Debug VNPAY Response:</h2>";
    echo "<pre>";
    print_r($_GET);
    echo "</pre>";
}

// Kiểm tra callback từ VNPAY
if (isset($_GET['vnp_TransactionStatus'])) {
    $responseCode = $_GET['vnp_TransactionStatus'];
    $orderCode = $_GET['vnp_TxnRef'];
    $amount = $_GET['vnp_Amount'] / 100; // Chuyển từ xu sang VND
    
    // Mã 00 là thanh toán thành công
    if ($responseCode == '00') {
        $paymentSuccess = true;
        $paymentMessage = 'Thanh toán thành công';
        
        try {
            $pdo = require_once __DIR__ . '/../../../config/database.php';
            
            // Cập nhật trạng thái đơn hàng
            $stmt = $pdo->prepare("
                UPDATE Orders 
                SET status = 'processing', payment_status = 'paid' 
                WHERE order_code = ? AND status = 'pending'
            ");
            $stmt->execute([$orderCode]);
            
            // Thêm lịch sử đơn hàng
            $stmt = $pdo->prepare("
                INSERT INTO Order_History (order_id, user_id, status, note, created_at)
                SELECT order_id, user_id, 'processing', 'Thanh toán VNPAY thành công', NOW()
                FROM Orders WHERE order_code = ?
            ");
            $stmt->execute([$orderCode]);
            
            // Xóa giỏ hàng
            if (isset($_SESSION['user_id'])) {
                $stmt = $pdo->prepare("DELETE FROM Cart WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
            }
            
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
            
            // Lấy thông tin đơn hàng để hiển thị
            $stmt = $pdo->prepare("SELECT order_id FROM Orders WHERE order_code = ?");
            $stmt->execute([$orderCode]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($order) {
                $_SESSION['completed_order_id'] = $order['order_id'];
            }
            
        } catch (PDOException $e) {
            $paymentMessage = 'Lỗi xử lý dữ liệu: ' . $e->getMessage();
        }
    } else {
        // Xác định thông báo lỗi cụ thể dựa trên mã lỗi
        $errorMessages = [
            '01' => 'Giao dịch chưa hoàn tất',
            '02' => 'Giao dịch bị lỗi',
            '04' => 'Giao dịch đảo (Khách hàng đã bị trừ tiền tại Ngân hàng nhưng GD chưa thành công ở VNPAY)',
            '05' => 'VNPAY đang xử lý giao dịch này',
            '06' => 'VNPAY đã gửi yêu cầu hoàn tiền sang Ngân hàng',
            '07' => 'Giao dịch bị nghi ngờ gian lận',
            '09' => 'Giao dịch không thành công do: Thẻ/Tài khoản bị khóa',
            '10' => 'Khách hàng hủy giao dịch',
            '11' => 'Giao dịch thất bại'
        ];
        
        $paymentMessage = isset($errorMessages[$responseCode]) 
            ? 'Thanh toán thất bại: ' . $errorMessages[$responseCode] 
            : 'Thanh toán thất bại với mã lỗi: ' . $responseCode;
        
        // Cập nhật trạng thái đơn hàng
        try {
            $pdo = require_once __DIR__ . '/../../../config/database.php';
            $stmt = $pdo->prepare("
                UPDATE Orders 
                SET status = 'cancelled', payment_status = 'failed' 
                WHERE order_code = ? AND status = 'pending'
            ");
            $stmt->execute([$orderCode]);
            
            // Thêm lịch sử đơn hàng
            $stmt = $pdo->prepare("
                INSERT INTO Order_History (order_id, user_id, status, note, created_at)
                SELECT order_id, user_id, 'cancelled', 'Thanh toán VNPAY thất bại', NOW()
                FROM Orders WHERE order_code = ?
            ");
            $stmt->execute([$orderCode]);
        } catch (PDOException $e) {
            $paymentMessage .= ' (Lỗi xử lý dữ liệu: ' . $e->getMessage() . ')';
        }
    }
} else {
    $paymentMessage = 'Không nhận được dữ liệu từ VNPAY';
}

// Thiết lập tiêu đề trang
$pageTitle = "Kết quả thanh toán - Foody";
$pageMetaDescription = "Kết quả thanh toán đơn hàng của bạn tại Foody";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<style>
    .payment-result-container {
        max-width: 800px;
        margin: 40px auto;
        background-color: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        padding: 30px;
        text-align: center;
    }
    
    .payment-icon {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background-color: <?php echo $paymentSuccess ? '#e8f5e9' : '#ffebee'; ?>;
        color: <?php echo $paymentSuccess ? '#4caf50' : '#f44336'; ?>;
        font-size: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
    }
    
    .payment-title {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 15px;
        color: <?php echo $paymentSuccess ? '#4caf50' : '#f44336'; ?>;
    }
    
    .payment-message {
        font-size: 16px;
        color: #666;
        margin-bottom: 30px;
    }
    
    .payment-details {
        background-color: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 30px;
        text-align: left;
    }
    
    .detail-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        padding-bottom: 10px;
        border-bottom: 1px dashed #eee;
    }
    
    .detail-row:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }
    
    .detail-label {
        font-weight: 600;
        color: #555;
    }
    
    .action-buttons {
        margin-top: 30px;
    }
    
    .action-buttons .btn {
        margin: 0 10px;
        padding: 10px 20px;
    }
</style>

<main class="py-5">
    <div class="container">
        <div class="payment-result-container">
            <div class="payment-icon">
                <i class="bx <?php echo $paymentSuccess ? 'bx-check' : 'bx-x'; ?>"></i>
            </div>
            
            <h1 class="payment-title">
                <?php echo $paymentSuccess ? 'Thanh toán thành công' : 'Thanh toán thất bại'; ?>
            </h1>
            
            <p class="payment-message">
                <?php echo $paymentMessage; ?>
            </p>
            
            <div class="payment-details">
                <div class="detail-row">
                    <div class="detail-label">Mã đơn hàng:</div>
                    <div><?php echo htmlspecialchars($orderCode); ?></div>
                </div>
                
                <?php if ($amount > 0): ?>
                <div class="detail-row">
                    <div class="detail-label">Số tiền:</div>
                    <div><?php echo number_format($amount, 0, ',', '.'); ?>₫</div>
                </div>
                <?php endif; ?>
                
                <div class="detail-row">
                    <div class="detail-label">Thời gian:</div>
                    <div><?php echo date('d/m/Y H:i:s'); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Phương thức thanh toán:</div>
                    <div>VNPAY</div>
                </div>
            </div>
            
            <div class="action-buttons">
                <?php if ($paymentSuccess): ?>
                    <a href="/views/user/pages/order-success.php<?php echo isset($_SESSION['completed_order_id']) ? '?order_id=' . $_SESSION['completed_order_id'] : ''; ?>" class="btn btn-primary">
                        Xem chi tiết đơn hàng
                    </a>
                <?php else: ?>
                    <a href="/views/user/pages/checkout.php" class="btn btn-outline-primary">
                        Thử lại
                    </a>
                <?php endif; ?>
                
                <a href="/" class="btn btn-outline-secondary">
                    Tiếp tục mua sắm
                </a>
            </div>
        </div>
    </div>
</main>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>