<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: /views/user/pages/login.php');
    exit;
}

// Lấy order_id từ GET nếu có
$orderId = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// Lấy thông tin thanh toán từ session nếu có
$paymentResult = $_SESSION['payment_result'] ?? null;

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Nếu có order_id, lấy thông tin đơn hàng
    if ($orderId > 0) {
        $stmt = $pdo->prepare("
            SELECT * FROM Orders
            WHERE order_id = ? AND user_id = ?
        ");
        $stmt->execute([$orderId, $_SESSION['user_id']]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $order = null;
    }
    
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = "Thanh toán thất bại - WebSaler";
$pageMetaDescription = "Có lỗi xảy ra trong quá trình thanh toán đơn hàng";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';

// Đặt flag để báo hiệu thanh toán thất bại
$_SESSION['payment_failed'] = true;
?>

<style>
    .failed-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 40px 20px;
    }
    
    .failed-card {
        background-color: #fff;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        overflow: hidden;
    }
    
    .failed-header {
        background-color: #f44336;
        color: white;
        padding: 20px;
        text-align: center;
    }
    
    .failed-icon {
        font-size: 60px;
        margin-bottom: 15px;
    }
    
    .failed-title {
        font-size: 24px;
        font-weight: 700;
    }
    
    .failed-body {
        padding: 30px;
    }
    
    .error-detail {
        background-color: #ffebee;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        border-left: 4px solid #f44336;
    }
    
    .action-buttons {
        margin-top: 30px;
        display: flex;
        gap: 15px;
    }
    
    .btn-action {
        flex: 1;
        padding: 12px;
        border-radius: 8px;
        font-weight: 600;
        text-align: center;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    
    .order-detail {
        background-color: #f9f9f9;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    
    .order-info-title {
        font-weight: 600;
        margin-bottom: 15px;
        font-size: 18px;
    }
    
    .info-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    
    .info-label {
        color: #666;
    }
    
    .info-value {
        font-weight: 600;
        text-align: right;
    }
</style>

<main class="py-5">
    <div class="failed-container">
        <div class="failed-card">
            <div class="failed-header">
                <div class="failed-icon">
                    <i class="bx bx-x-circle"></i>
                </div>
                <h1 class="failed-title">Thanh toán thất bại!</h1>
                <p class="mb-0">Đã xảy ra lỗi trong quá trình thanh toán</p>
            </div>
            
            <div class="failed-body">
                <div class="error-detail">
                    <h4 class="mb-3">Thông tin lỗi:</h4>
                    <?php if (isset($paymentResult)): ?>
                        <p><strong>Lý do:</strong> <?php echo htmlspecialchars($paymentResult['message'] ?? 'Không xác định'); ?></p>
                        <?php if (isset($paymentResult['order_code'])): ?>
                            <p><strong>Mã đơn hàng:</strong> <?php echo htmlspecialchars($paymentResult['order_code']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (isset($paymentResult['transaction_no']) && !empty($paymentResult['transaction_no'])): ?>
                            <p><strong>Mã giao dịch VNPay:</strong> <?php echo htmlspecialchars($paymentResult['transaction_no']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (isset($paymentResult['transaction_date']) && !empty($paymentResult['transaction_date'])): ?>
                            <p><strong>Thời gian giao dịch:</strong> 
                                <?php 
                                $paymentDate = $paymentResult['transaction_date'];
                                // Format từ YYYYMMDDHHmmss sang định dạng thân thiện hơn
                                if (strlen($paymentDate) == 14) {
                                    $year = substr($paymentDate, 0, 4);
                                    $month = substr($paymentDate, 4, 2);
                                    $day = substr($paymentDate, 6, 2);
                                    $hour = substr($paymentDate, 8, 2);
                                    $minute = substr($paymentDate, 10, 2);
                                    $second = substr($paymentDate, 12, 2);
                                    echo date('d/m/Y H:i:s', strtotime("$year-$month-$day $hour:$minute:$second"));
                                } else {
                                    echo htmlspecialchars($paymentDate);
                                }
                                ?>
                            </p>
                        <?php endif; ?>
                        
                        <?php if (isset($paymentResult['bank_code']) && !empty($paymentResult['bank_code'])): ?>
                            <p><strong>Ngân hàng:</strong> <?php echo htmlspecialchars($paymentResult['bank_code']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (isset($paymentResult['amount']) && $paymentResult['amount'] > 0): ?>
                            <p><strong>Số tiền:</strong> <?php echo number_format($paymentResult['amount'], 0, ',', '.'); ?>₫</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p>Giao dịch không thành công. Vui lòng kiểm tra lại thông tin thanh toán hoặc chọn phương thức thanh toán khác.</p>
                    <?php endif; ?>
                </div>
                
                <?php 
                // Hiển thị hướng dẫn cụ thể dựa trên lỗi
                $errorType = '';
                if (isset($paymentResult['message'])) {
                    $errorMessage = strtolower($paymentResult['message']);
                    if (strpos($errorMessage, 'không đủ số dư') !== false) {
                        $errorType = 'insufficient_funds';
                    } elseif (strpos($errorMessage, 'sai mật khẩu') !== false) {
                        $errorType = 'wrong_password';
                    } elseif (strpos($errorMessage, 'hủy giao dịch') !== false) {
                        $errorType = 'canceled';
                    } elseif (strpos($errorMessage, 'hết hạn mức') !== false) {
                        $errorType = 'limit_exceeded';
                    } elseif (strpos($errorMessage, 'ngân hàng không hỗ trợ') !== false) {
                        $errorType = 'bank_not_supported';
                    }
                }

                // Thêm vào phần xử lý error type
                if (isset($paymentResult['error_code'])) {
                    if ($paymentResult['error_code'] == '404_REDIRECT') {
                        $errorType = 'redirect_error';
                    } elseif ($paymentResult['error_code'] == 'CONNECTION_ERROR') {
                        $errorType = 'connection_error';
                    }
                }
                ?>
                
                <?php if ($errorType == 'insufficient_funds'): ?>
                <div class="alert alert-warning">
                    <h5 class="alert-heading">Tài khoản không đủ số dư</h5>
                    <p>Vui lòng thực hiện một trong các cách sau:</p>
                    <ul>
                        <li>Nạp thêm tiền vào tài khoản và thử lại</li>
                        <li>Sử dụng một thẻ/tài khoản khác để thanh toán</li>
                        <li>Chọn phương thức thanh toán khác như COD hoặc chuyển khoản</li>
                    </ul>
                </div>
                <?php elseif ($errorType == 'wrong_password'): ?>
                <div class="alert alert-warning">
                    <h5 class="alert-heading">Sai mật khẩu xác thực</h5>
                    <p>Có thể bạn đã nhập sai mật khẩu OTP hoặc mật khẩu thanh toán.</p>
                    <p>Vui lòng thử lại và nhập chính xác mật khẩu xác thực từ ngân hàng của bạn.</p>
                </div>
                <?php elseif ($errorType == 'canceled'): ?>
                <div class="alert alert-info">
                    <h5 class="alert-heading">Bạn đã hủy giao dịch</h5>
                    <p>Bạn có thể thử lại khi sẵn sàng hoặc chọn phương thức thanh toán khác.</p>
                </div>
                <?php elseif ($errorType == 'limit_exceeded'): ?>
                <div class="alert alert-warning">
                    <h5 class="alert-heading">Hết hạn mức giao dịch</h5>
                    <p>Tài khoản/thẻ của bạn đã đạt giới hạn giao dịch trong ngày/tháng.</p>
                    <p>Vui lòng:</p>
                    <ul>
                        <li>Sử dụng thẻ/tài khoản khác</li>
                        <li>Liên hệ ngân hàng để tăng hạn mức</li>
                        <li>Thử lại vào ngày mai hoặc chọn phương thức thanh toán khác</li>
                    </ul>
                </div>
                <?php elseif ($errorType == 'redirect_error'): ?>
                <div class="alert alert-danger">
                    <h5 class="alert-heading">Lỗi chuyển hướng từ cổng thanh toán</h5>
                    <p>Đã xảy ra lỗi trong quá trình chuyển hướng từ cổng thanh toán về website.</p>
                    <p>Nguyên nhân có thể do:</p>
                    <ul>
                        <li>Cấu hình return_url trong tài khoản VNPay không đúng</li>
                        <li>Kết nối internet bị gián đoạn trong quá trình thanh toán</li>
                        <li>Cổng thanh toán đang gặp sự cố kỹ thuật</li>
                    </ul>
                </div>
                <?php elseif ($errorType == 'connection_error'): ?>
                <div class="alert alert-danger">
                    <h5 class="alert-heading">Lỗi kết nối cổng thanh toán</h5>
                    <p>Không thể kết nối hoặc nhận dữ liệu từ cổng thanh toán.</p>
                    <p>Vui lòng:</p>
                    <ul>
                        <li>Kiểm tra kết nối internet của bạn</li>
                        <li>Tải lại trang và thử lại</li>
                        <li>Nếu vẫn gặp lỗi, hãy chọn phương thức thanh toán khác</li>
                    </ul>
                </div>
                <?php elseif ($errorType == 'bank_not_supported'): ?>
                <div class="alert alert-warning">
                    <h5 class="alert-heading">Ngân hàng không được hỗ trợ</h5>
                    <p>Ngân hàng bạn đã chọn hiện không hỗ trợ thanh toán cho website này.</p>
                    <p>Vui lòng:</p>
                    <ul>
                        <li>Chọn ngân hàng khác (ví dụ: NCB) khi thanh toán</li>
                        <li>Hoặc sử dụng phương thức thanh toán khác</li>
                    </ul>
                </div>
                <?php endif; ?>
                
                <?php if ($order): ?>
                <div class="order-detail">
                    <h4 class="order-info-title">Thông tin đơn hàng</h4>
                    
                    <div class="info-row">
                        <div class="info-label">Mã đơn hàng:</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['order_code']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Ngày đặt hàng:</div>
                        <div class="info-value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Tổng tiền:</div>
                        <div class="info-value"><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Trạng thái đơn hàng:</div>
                        <div class="info-value">
                            <?php 
                            switch ($order['status']) {
                                case 'pending':
                                    echo '<span class="badge bg-warning">Chờ xử lý</span>';
                                    break;
                                case 'processing':
                                    echo '<span class="badge bg-primary">Đang xử lý</span>';
                                    break;
                                case 'shipping':
                                    echo '<span class="badge bg-info">Đang vận chuyển</span>';
                                    break;
                                case 'completed':
                                    echo '<span class="badge bg-success">Hoàn thành</span>';
                                    break;
                                case 'cancelled':
                                    echo '<span class="badge bg-danger">Đã hủy</span>';
                                    break;
                                default:
                                    echo '<span class="badge bg-secondary">'. htmlspecialchars($order['status']) .'</span>';
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="alert alert-info">
                    <h5 class="alert-heading">Bạn có thể thử những cách sau:</h5>
                    <ul class="mb-0">
                        <li>Kiểm tra lại thông tin thẻ thanh toán</li>
                        <li>Chọn phương thức thanh toán khác</li>
                        <li>Liên hệ ngân hàng để biết thêm chi tiết về giao dịch của bạn</li>
                        <li>Liên hệ với chúng tôi nếu bạn đã bị trừ tiền nhưng đơn hàng chưa được xác nhận</li>
                    </ul>
                </div>
                
                <div class="action-buttons">
                    <?php if ($order): ?>
                    <a href="/views/user/pages/order-detail.php?id=<?php echo $order['order_id']; ?>" class="btn btn-primary btn-action">
                        <i class="bx bx-package me-2"></i> Xem chi tiết đơn hàng
                    </a>
                    <?php else: ?>
                    <a href="/views/user/pages/orders.php" class="btn btn-primary btn-action">
                        <i class="bx bx-package me-2"></i> Xem đơn hàng của tôi
                    </a>
                    <?php endif; ?>
                    
                    <a href="/views/user/pages/cart.php" class="btn btn-danger btn-action">
                        <i class="bx bx-cart me-2"></i> Quay lại giỏ hàng
                    </a>
                </div>
                
                <div class="mt-4 text-center">
                    <p class="mb-0">Nếu bạn cần hỗ trợ, vui lòng liên hệ với chúng tôi qua <a href="mailto:support@websaler.com">support@websaler.com</a> hoặc hotline <strong>1900 1234</strong></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
// Xóa thông tin thanh toán khỏi session sau khi đã hiển thị
unset($_SESSION['payment_result']);

include_once __DIR__ . '/../layouts/footer.php';
?> 