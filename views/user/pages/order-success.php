<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: /views/user/pages/login.php');
    exit;
}

// Kiểm tra có order_id không
$orderId = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
if ($orderId <= 0) {
    header('Location: /views/user/pages/orders.php');
    exit;
}

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Lấy thông tin đơn hàng
    $stmt = $pdo->prepare("
        SELECT o.*, 
               COALESCE(COUNT(oi.order_item_id), 0) as total_items
        FROM Orders o
        LEFT JOIN Order_Items oi ON o.order_id = oi.order_id
        WHERE o.order_id = ? AND o.user_id = ?
        GROUP BY o.order_id
    ");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        header('Location: /views/user/pages/orders.php');
        exit;
    }
    
    // Lấy thông tin thanh toán từ session nếu có
    $paymentResult = $_SESSION['payment_result'] ?? null;
    
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = "Đặt hàng thành công - WebSaler";
$pageMetaDescription = "Đơn hàng của bạn đã được đặt thành công";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<style>
    .success-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 40px 20px;
    }
    
    .success-card {
        background-color: #fff;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        overflow: hidden;
    }
    
    .success-header {
        background-color: #4CAF50;
        color: white;
        padding: 20px;
        text-align: center;
    }
    
    .success-icon {
        font-size: 60px;
        margin-bottom: 15px;
    }
    
    .success-title {
        font-size: 24px;
        font-weight: 700;
    }
    
    .success-body {
        padding: 30px;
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
    
    .payment-success {
        background-color: #e8f5e9;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
        border-left: 4px solid #4caf50;
    }
    
    .payment-info-title {
        font-weight: 600;
        margin-bottom: 10px;
        color: #2e7d32;
    }
    
    /* Nâng cấp trải nghiệm người dùng */
    .card-body {
        transition: all 0.3s ease;
    }
    
    .btn {
        transition: all 0.2s ease;
    }
    
    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .btn:active {
        transform: translateY(1px);
    }
    
    /* Thêm style cho file upload */
    .file-upload-wrapper {
        transition: all 0.3s ease;
    }
    
    .file-upload-preview {
        transition: all 0.3s ease;
        border: 2px dashed #ced4da;
    }
    
    /* Thanh tiến trình trạng thái đơn hàng */
    .order-progress {
        margin: 40px 0 30px;
    }
    
    .order-progress-track {
        display: flex;
        justify-content: space-between;
        position: relative;
        margin-bottom: 30px;
    }
    
    .order-progress-track:before {
        content: '';
        position: absolute;
        top: 25px;
        left: 0;
        height: 4px;
        width: 100%;
        background-color: #e9ecef;
        z-index: 1;
    }
    
    .order-progress-step {
        position: relative;
        z-index: 2;
        flex: 1;
        text-align: center;
        padding: 0 10px;
    }
    
    .order-progress-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background-color: #e9ecef;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 10px;
        font-size: 24px;
        color: #adb5bd;
        transition: all 0.3s ease;
        border: 4px solid #fff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }
    
    .order-progress-label {
        font-size: 0.85rem;
        font-weight: 500;
        color: #6c757d;
        transition: all 0.3s ease;
    }
    
    /* Trạng thái tiến trình */
    .order-progress-step.completed .order-progress-icon {
        background-color: #4CAF50;
        color: white;
    }
    
    .order-progress-step.completed .order-progress-label {
        color: #4CAF50;
        font-weight: 600;
    }
    
    .order-progress-step.active .order-progress-icon {
        background-color: #3f51b5;
        color: white;
        transform: scale(1.1);
        animation: pulse 1.5s infinite;
    }
    
    .order-progress-step.active .order-progress-label {
        color: #3f51b5;
        font-weight: 600;
    }
    
    .order-progress-step.cancelled .order-progress-icon {
        background-color: #f44336;
        color: white;
    }
    
    .order-progress-step.cancelled .order-progress-label {
        color: #f44336;
    }
    
    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(63, 81, 181, 0.7);
        }
        70% {
            box-shadow: 0 0 0 10px rgba(63, 81, 181, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(63, 81, 181, 0);
        }
    }
    
    /* Bank Account Styling */
    .bank-account-section {
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    
    .bank-info-card {
        background-color: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        padding: 15px;
        margin-bottom: 15px;
        transition: all 0.3s ease;
    }
    
    .bank-info-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    }
    
    .bank-info-header {
        display: flex;
        align-items: center;
        margin-bottom: 10px;
    }
    
    .bank-logo {
        width: 40px;
        height: 40px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        background-color: #fff;
        margin-right: 10px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    }
    
    .bank-name {
        font-weight: 600;
        font-size: 1.1rem;
        margin-bottom: 0;
    }
    
    .bank-account-detail {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
    }
    
    .bank-detail-label {
        color: #6c757d;
        font-size: 0.9rem;
    }
    
    .bank-detail-value {
        font-weight: 600;
        font-size: 0.9rem;
    }
    
    .copy-btn {
        background: none;
        border: none;
        color: #3f51b5;
        padding: 0;
        margin-left: 5px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .copy-btn:hover {
        color: #303f9f;
        transform: scale(1.1);
    }
    
    .copyable-text {
        display: flex;
        align-items: center;
    }
    
    /* QR Code Styling */
    .qr-container {
        background-color: white;
        border-radius: 10px;
        padding: 15px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        display: flex;
        flex-direction: column;
        align-items: center;
        transition: all 0.3s ease;
    }
    
    .qr-container:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 15px rgba(0,0,0,0.15);
    }
    
    .qr-image {
        max-width: 180px;
        border-radius: 5px;
        border: 1px solid #e9ecef;
        padding: 5px;
        background-color: white;
    }
    
    .qr-label {
        margin-top: 10px;
        font-size: 0.9rem;
        color: #495057;
        text-align: center;
    }
    
    /* Styles cho nút xác nhận hiện đại */
    .btn-ripple {
        position: relative;
        overflow: hidden;
        transform: translate3d(0, 0, 0);
    }
    
    .btn-ripple:after {
        content: "";
        display: block;
        position: absolute;
        width: 100%;
        height: 100%;
        top: 0;
        left: 0;
        pointer-events: none;
        background-image: radial-gradient(circle, #fff 10%, transparent 10.01%);
        background-repeat: no-repeat;
        background-position: 50%;
        transform: scale(10, 10);
        opacity: 0;
        transition: transform 0.5s, opacity 1s;
    }
    
    .btn-ripple:active:after {
        transform: scale(0, 0);
        opacity: 0.3;
        transition: 0s;
    }
    
    .btn-shine {
        position: absolute;
        top: 0;
        left: -100%;
        width: 50px;
        height: 100%;
        background: rgba(255, 255, 255, 0.3);
        transform: skewX(-30deg);
        animation: shine 3s infinite;
    }
    
    @keyframes shine {
        0% { left: -100%; }
        20% { left: 100%; }
        100% { left: 100%; }
    }
    
    /* Animated payment icon */
    .animated-icon {
        animation: pulse-icon 2s infinite;
    }
    
    @keyframes pulse-icon {
        0% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.1);
        }
        100% {
            transform: scale(1);
        }
    }
    
    /* Modern file upload */
    .file-upload-modern {
        position: relative;
        width: 100%;
        min-height: 200px;
        border: 2px dashed #ced4da;
        border-radius: 8px;
        transition: all 0.3s ease;
        overflow: hidden;
    }
    
    .file-upload-modern:hover {
        border-color: #3f51b5;
        background-color: rgba(63, 81, 181, 0.03);
    }
    
    .file-upload-placeholder {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        min-height: 180px;
        padding: 20px;
        cursor: pointer;
    }
    
    .file-upload-icon {
        font-size: 3rem;
        color: #3f51b5;
        margin-bottom: 10px;
    }
    
    .file-upload-text {
        font-weight: 500;
        margin-bottom: 5px;
    }
    
    .file-upload-input {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }
    
    .file-upload-preview {
        background-color: #f8f9fa;
        border-radius: 8px;
    }
    
    /* Modern input styling */
    .input-group-with-icon .input-group-text {
        border-right: 0;
    }
    
    .input-group-with-icon .form-control {
        border-left: 0;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: #3f51b5;
        box-shadow: 0 0 0 0.25rem rgba(63, 81, 181, 0.25);
    }
    
    .form-control-modern {
        padding: 0.5rem 1rem;
        height: 46px;
    }
    
    /* Section styling */
    .form-section {
        position: relative;
        padding-top: 10px;
    }
    
    .section-title {
        display: flex;
        align-items: center;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e9ecef;
    }
    
    /* Confirmation card */
    .confirmation-card {
        position: relative;
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.08) !important;
    }
    
    .confirmation-header {
        text-align: center;
        padding-bottom: 15px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .confirmation-icon {
        width: 60px;
        height: 60px;
        background-color: rgba(63, 81, 181, 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
        font-size: 28px;
        color: #3f51b5;
    }
    
    .confirmation-agreement {
        background-color: #f8f9fa;
        border: 1px solid #e9ecef;
    }
    
    /* Button styling */
    .btn-submit-confirm {
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(0, 123, 0, 0.2);
    }
    
    .btn-submit-confirm:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(0, 123, 0, 0.3);
    }
    
    /* Payment confirmation button */
    .payment-confirm-container {
        background-color: rgba(245, 247, 250, 0.6);
        border-radius: 10px;
        border: 1px dashed #3f51b5;
    }
</style>

<main class="py-5">
    <div class="success-container">
        <div class="success-card">
            <div class="success-header">
                <div class="success-icon">
                    <i class="bx bx-check-circle"></i>
                </div>
                <h1 class="success-title">Đặt hàng thành công!</h1>
                <p class="mb-0">Cảm ơn bạn đã đặt hàng tại WebSaler</p>
            </div>
            
            <div class="success-body">
                <?php if (isset($paymentResult) && $paymentResult['status'] == 'paid'): ?>
                <div class="payment-success">
                    <div class="payment-info-title">
                        <i class="bx bx-check-circle me-2"></i> Thanh toán thành công
                    </div>
                    <div class="info-row">
                        <div class="info-label">Số tiền thanh toán:</div>
                        <div class="info-value"><?php echo number_format($paymentResult['amount'], 0, ',', '.'); ?>₫</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Ngân hàng:</div>
                        <div class="info-value"><?php echo htmlspecialchars($paymentResult['bank_code']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Thời gian thanh toán:</div>
                        <div class="info-value"><?php echo htmlspecialchars($paymentResult['transaction_date']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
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
                        <div class="info-label">Số lượng sản phẩm:</div>
                        <div class="info-value"><?php echo $order['total_items']; ?> sản phẩm</div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Tổng tiền:</div>
                        <div class="info-value"><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Phương thức thanh toán:</div>
                        <div class="info-value">
                            <?php 
                            switch ($order['payment_method']) {
                                case 'cod':
                                    echo 'Thanh toán khi nhận hàng (COD)';
                                    break;
                                case 'bank_transfer':
                                    echo 'Chuyển khoản ngân hàng';
                                    break;
                                case 'vnpay':
                                    echo 'Thanh toán qua VNPay';
                                    break;
                                case 'momo':
                                    echo 'Thanh toán qua Ví MoMo';
                                    break;
                                default:
                                    echo htmlspecialchars($order['payment_method']);
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Trạng thái thanh toán:</div>
                        <div class="info-value">
                            <?php 
                            switch ($order['payment_status']) {
                                case 'pending':
                                    echo '<span class="badge bg-warning">Chờ thanh toán</span>';
                                    break;
                                case 'paid':
                                    echo '<span class="badge bg-success">Đã thanh toán</span>';
                                    break;
                                case 'failed':
                                    echo '<span class="badge bg-danger">Thanh toán thất bại</span>';
                                    break;
                                case 'refunded':
                                    echo '<span class="badge bg-info">Đã hoàn tiền</span>';
                                    break;
                                default:
                                    echo '<span class="badge bg-secondary">'. htmlspecialchars($order['payment_status']) .'</span>';
                            }
                            ?>
                        </div>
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
                
                <div class="order-detail">
                    <h4 class="order-info-title">Trạng thái đơn hàng</h4>
                    
                    <div class="order-progress mb-4">
                        <div class="order-progress-track">
                            <?php
                            $orderStatus = $order['status'];
                            $stages = [
                                'pending' => ['icon' => 'bx-receipt', 'label' => 'Đơn hàng đã đặt'],
                                'processing' => ['icon' => 'bx-package', 'label' => 'Đang xử lý'],
                                'shipping' => ['icon' => 'bx-car', 'label' => 'Đang vận chuyển'],
                                'completed' => ['icon' => 'bx-check-circle', 'label' => 'Hoàn thành']
                            ];
                            
                            $stageCompleted = false;
                            $currentFound = false;
                            
                            foreach ($stages as $stage => $details) {
                                if ($orderStatus == 'cancelled') {
                                    $class = 'cancelled';
                                    $stageCompleted = ($stage == 'pending');
                                    $currentFound = ($stage == 'pending');
                                } else {
                                    switch ($stage) {
                                        case 'pending':
                                            $stageCompleted = true;
                                            break;
                                        case 'processing':
                                            $stageCompleted = in_array($orderStatus, ['processing', 'shipping', 'completed']);
                                            break;
                                        case 'shipping':
                                            $stageCompleted = in_array($orderStatus, ['shipping', 'completed']);
                                            break;
                                        case 'completed':
                                            $stageCompleted = ($orderStatus == 'completed');
                                            break;
                                    }
                                    
                                    if (!$currentFound && !$stageCompleted && $stage != 'pending') {
                                        $class = 'active';
                                        $currentFound = true;
                                    } else {
                                        $class = $stageCompleted ? 'completed' : 'pending';
                                    }
                                }
                            ?>
                                <div class="order-progress-step <?php echo $class; ?>">
                                    <div class="order-progress-icon">
                                        <i class="bx <?php echo $details['icon']; ?>"></i>
                                    </div>
                                    <div class="order-progress-label"><?php echo $details['label']; ?></div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                    
                    <?php if ($order['payment_method'] == 'bank_transfer' && $order['payment_status'] == 'pending'): ?>
                    <div class="alert alert-warning">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bx bx-info-circle fs-4 me-2"></i>
                            <div class="fw-medium">Thanh toán đang chờ xác nhận</div>
                        </div>
                        <p class="mb-0">Vui lòng thanh toán đơn hàng của bạn bằng chuyển khoản ngân hàng và gửi thông tin xác nhận để chúng tôi xử lý đơn hàng nhanh chóng.</p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="order-detail">
                    <h4 class="order-info-title">Thông tin giao hàng</h4>
                    
                    <div class="info-row">
                        <div class="info-label">Người nhận:</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['shipping_name']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Số điện thoại:</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['shipping_phone']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Địa chỉ giao hàng:</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['shipping_address']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Phương thức vận chuyển:</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['shipping_method']); ?></div>
                    </div>
                    
                    <?php if (!empty($order['shipping_note'])): ?>
                    <div class="info-row">
                        <div class="info-label">Ghi chú giao hàng:</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['shipping_note']); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($order['payment_method'] == 'bank_transfer' && $order['payment_status'] == 'pending'): ?>
                <div class="order-detail bank-account-section">
                    <h4 class="order-info-title">Thông tin thanh toán chuyển khoản</h4>
                    
                    <?php
                    // Lấy tài khoản ngân hàng mặc định
                    $stmtBank = $pdo->prepare("SELECT * FROM Shop_Bank_Accounts WHERE is_default = 1 AND status = 'active'");
                    $stmtBank->execute();
                    $defaultBank = $stmtBank->fetch(PDO::FETCH_ASSOC);
                    
                    // Lấy tất cả tài khoản ngân hàng
                    $stmtAllBanks = $pdo->prepare("SELECT * FROM Shop_Bank_Accounts WHERE status = 'active' ORDER BY is_default DESC");
                    $stmtAllBanks->execute();
                    $allBanks = $stmtAllBanks->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Kiểm tra xem đã có xác nhận thanh toán chưa
                    $stmtConfirm = $pdo->prepare("SELECT * FROM Bank_Transfer_Confirmations WHERE order_id = ? ORDER BY created_at DESC LIMIT 1");
                    $stmtConfirm->execute([$orderId]);
                    $existingConfirmation = $stmtConfirm->fetch(PDO::FETCH_ASSOC);
                    ?>
                    
                    <div class="alert alert-primary mb-4">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bx bx-info-circle fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h5 class="alert-heading">Hướng dẫn thanh toán</h5>
                                <p>Để hoàn tất đơn hàng, vui lòng chuyển khoản tới một trong các tài khoản dưới đây và xác nhận sau khi thanh toán.</p>
                                <ol class="mb-0">
                                    <li>Chuyển khoản đúng số tiền <strong><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</strong></li>
                                    <li>Nội dung chuyển khoản: <strong><?php echo htmlspecialchars($order['order_code']); ?></strong></li>
                                    <li>Sau khi chuyển khoản, nhấn vào nút "Xác nhận đã thanh toán" bên dưới</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-7">
                            <?php foreach ($allBanks as $bank): ?>
                            <div class="bank-info-card">
                                <div class="bank-info-header">
                                    <div class="bank-logo">
                                        <?php
                                        $bankIcons = [
                                            'Vietcombank' => 'bx bx-building-house',
                                            'Techcombank' => 'bx bx-credit-card',
                                            'BIDV' => 'bx bx-money',
                                            // Các ngân hàng khác
                                        ];
                                        $iconClass = isset($bankIcons[$bank['bank_name']]) ? $bankIcons[$bank['bank_name']] : 'bx bx-bank';
                                        ?>
                                        <i class="<?php echo $iconClass; ?>"></i>
                                    </div>
                                    <h5 class="bank-name"><?php echo htmlspecialchars($bank['bank_name']); ?></h5>
                                </div>
                                
                                <div class="bank-account-detail">
                                    <div class="bank-detail-label">Chủ tài khoản:</div>
                                    <div class="bank-detail-value copyable-text">
                                        <?php echo htmlspecialchars($bank['account_holder']); ?>
                                        <button class="copy-btn" data-copy="<?php echo htmlspecialchars($bank['account_holder']); ?>" title="Sao chép">
                                            <i class="bx bx-copy"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="bank-account-detail">
                                    <div class="bank-detail-label">Số tài khoản:</div>
                                    <div class="bank-detail-value copyable-text">
                                        <strong><?php echo htmlspecialchars($bank['account_number']); ?></strong>
                                        <button class="copy-btn" data-copy="<?php echo htmlspecialchars($bank['account_number']); ?>" title="Sao chép">
                                            <i class="bx bx-copy"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <?php if (!empty($bank['branch'])): ?>
                                <div class="bank-account-detail">
                                    <div class="bank-detail-label">Chi nhánh:</div>
                                    <div class="bank-detail-value"><?php echo htmlspecialchars($bank['branch']); ?></div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="bank-account-detail">
                                    <div class="bank-detail-label">Nội dung CK:</div>
                                    <div class="bank-detail-value copyable-text">
                                        <strong><?php echo htmlspecialchars($order['order_code']); ?></strong>
                                        <button class="copy-btn" data-copy="<?php echo htmlspecialchars($order['order_code']); ?>" title="Sao chép">
                                            <i class="bx bx-copy"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="col-md-5">
                            <?php if (!empty($defaultBank['qr_image'])): ?>
                            <div class="qr-container">
                                <h6 class="mb-2">Quét mã QR để thanh toán nhanh</h6>
                                <img src="<?php echo htmlspecialchars($defaultBank['qr_image']); ?>" alt="QR Code" class="qr-image">
                                <div class="qr-label">Quét mã QR bằng ứng dụng ngân hàng</div>
                                <div class="mt-2">
                                    <button class="btn btn-sm btn-outline-primary" id="downloadQrBtn" data-qr="<?php echo htmlspecialchars($defaultBank['qr_image']); ?>">
                                        <i class="bx bx-download"></i> Tải mã QR
                                    </button>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="bx bx-info-circle"></i> QR code đang được cập nhật
                            </div>
                            <?php endif; ?>
                            
                            <div class="alert alert-success mt-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="bx bx-check-shield fs-3"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="alert-heading">Số tiền cần thanh toán</h5>
                                        <div class="fs-3 fw-bold text-success"><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</div>
                                        <div class="mt-2">
                                            <button class="btn btn-sm btn-outline-success copy-btn" data-copy="<?php echo $order['total']; ?>">
                                                <i class="bx bx-copy"></i> Sao chép số tiền
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <?php if ($existingConfirmation): ?>
                            <div class="alert alert-<?php echo ($existingConfirmation['status'] == 'approved' ? 'success' : ($existingConfirmation['status'] == 'rejected' ? 'danger' : 'info')); ?> alert-dismissible fade show">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <?php if ($existingConfirmation['status'] == 'pending'): ?>
                                            <i class="bx bx-time-five fs-1"></i>
                                        <?php elseif ($existingConfirmation['status'] == 'approved'): ?>
                                            <i class="bx bx-check-circle fs-1"></i>
                                        <?php else: ?>
                                            <i class="bx bx-x-circle fs-1"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="alert-heading">
                                            <?php 
                                            if ($existingConfirmation['status'] == 'pending') {
                                                echo 'Đang chờ xác nhận thanh toán';
                                            } elseif ($existingConfirmation['status'] == 'approved') {
                                                echo 'Thanh toán đã được xác nhận';
                                            } else {
                                                echo 'Xác nhận thanh toán bị từ chối';
                                            }
                                            ?>
                                        </h5>
                                        <?php if ($existingConfirmation['status'] == 'pending'): ?>
                                            <p><i class="bx bx-time me-1"></i> Yêu cầu xác nhận thanh toán của bạn đang được xử lý. Chúng tôi sẽ cập nhật trạng thái đơn hàng sau khi kiểm tra.</p>
                                            <div class="d-flex align-items-center mt-2">
                                                <div class="spinner-grow spinner-grow-sm text-info me-2" role="status"></div>
                                                <span class="text-muted">Vui lòng chờ trong 24 giờ làm việc</span>
                                            </div>
                                        <?php elseif ($existingConfirmation['status'] == 'approved'): ?>
                                            <p><i class="bx bx-check me-1"></i> Thanh toán của bạn đã được xác nhận thành công. Đơn hàng của bạn đang được xử lý.</p>
                                            <p class="mb-0 text-success"><i class="bx bx-calendar-check me-1"></i> Đã xác nhận vào: <?php echo date('d/m/Y H:i', strtotime($existingConfirmation['updated_at'])); ?></p>
                                        <?php else: ?>
                                            <p><i class="bx bx-error-circle me-1"></i> Thanh toán bị từ chối. Lý do: <strong><?php echo htmlspecialchars($existingConfirmation['admin_note']); ?></strong></p>
                                            <p>Vui lòng gửi lại xác nhận thanh toán với thông tin chính xác.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($existingConfirmation['status'] == 'rejected'): ?>
                                <button class="btn btn-primary btn-lg w-100 position-relative overflow-hidden" data-bs-toggle="collapse" data-bs-target="#confirmationForm">
                                    <span class="btn-shine"></span>
                                    <i class="bx bx-refresh me-2"></i> Gửi lại xác nhận thanh toán
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="payment-confirm-container text-center py-4">
                                <div class="animated-icon mb-3">
                                    <i class="bx bx-credit-card-front fs-1 text-primary"></i>
                                </div>
                                <h4 class="mb-3">Bạn đã hoàn tất thanh toán?</h4>
                                <p class="mb-4 text-muted">Sau khi chuyển khoản, vui lòng xác nhận để chúng tôi sớm xử lý đơn hàng của bạn</p>
                                <button class="btn btn-primary btn-lg btn-ripple w-100 d-flex align-items-center justify-content-center" data-bs-toggle="collapse" data-bs-target="#confirmationForm">
                                    <i class="bx bx-check-shield me-2 fs-5"></i>
                                    <span>Xác nhận đã thanh toán</span>
                                </button>
                            </div>
                        <?php endif; ?>
                        
                        <div class="collapse <?php echo (!$existingConfirmation || $existingConfirmation['status'] == 'rejected') ? 'mt-3' : ''; ?>" id="confirmationForm">
                            <div class="card card-body border-0 shadow-sm confirmation-card">
                                <div class="confirmation-header mb-4">
                                    <div class="confirmation-icon">
                                        <i class="bx bx-receipt"></i>
                                    </div>
                                    <h5 class="card-title">Xác nhận thanh toán chuyển khoản</h5>
                                    <p class="text-muted mb-0">Vui lòng cung cấp thông tin chính xác để chúng tôi dễ dàng xác minh</p>
                                </div>
                                
                                <form action="/api/payment-confirmation.php" method="post" enctype="multipart/form-data" id="paymentConfirmForm" class="needs-validation" novalidate>
                                    <input type="hidden" name="order_id" value="<?php echo $orderId; ?>">
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label for="transfer_amount" class="form-label fw-medium">
                                                    <i class="bx bx-money text-primary me-1"></i> Số tiền đã chuyển:
                                                </label>
                                                <div class="input-group input-group-with-icon">
                                                    <span class="input-group-text bg-transparent">
                                                        <i class="bx bx-dollar"></i>
                                                    </span>
                                                    <input type="number" class="form-control" id="transfer_amount" name="transfer_amount" value="<?php echo $order['total']; ?>" required>
                                                    <span class="input-group-text bg-light">VNĐ</span>
                                                    <div class="invalid-feedback">Vui lòng nhập số tiền chuyển khoản</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label for="transfer_date" class="form-label fw-medium">
                                                    <i class="bx bx-calendar text-primary me-1"></i> Ngày chuyển khoản:
                                                </label>
                                                <div class="input-group input-group-with-icon">
                                                    <span class="input-group-text bg-transparent">
                                                        <i class="bx bx-calendar"></i>
                                                    </span>
                                                    <input type="datetime-local" class="form-control" id="transfer_date" name="transfer_date" required>
                                                    <div class="invalid-feedback">Vui lòng chọn ngày chuyển khoản</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group mb-3">
                                        <label for="bank_account" class="form-label fw-medium">
                                            <i class="bx bx-bank text-primary me-1"></i> Tài khoản chuyển khoản:
                                        </label>
                                        <select class="form-select" id="bank_account" name="bank_account" required>
                                            <option value="">-- Chọn tài khoản đã chuyển --</option>
                                            <?php
                                            // Fetch bank accounts from database
                                            $stmt = $pdo->query("SELECT * FROM Shop_Bank_Accounts WHERE status = 'active' ORDER BY is_default DESC");
                                            while($bank = $stmt->fetch(PDO::FETCH_ASSOC)): 
                                            ?>
                                                <option value="<?php echo htmlspecialchars($bank['bank_name'] . ' - ' . $bank['account_number']); ?>">
                                                    <?php echo htmlspecialchars($bank['bank_name'] . ' - ' . $bank['account_holder'] . ' - ' . $bank['account_number']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <div class="invalid-feedback">Vui lòng chọn tài khoản đã chuyển khoản</div>
                                    </div>
                                    
                                    <div class="form-group mb-3">
                                        <label for="receipt_image" class="form-label fw-medium">
                                            <i class="bx bx-image text-primary me-1"></i> Ảnh biên lai chuyển khoản:
                                        </label>
                                        <input type="file" class="form-control" id="receipt_image" name="receipt_image" accept="image/*" required>
                                        <div class="form-text">Hỗ trợ các định dạng: JPG, JPEG, PNG, GIF, WEBP. Kích thước tối đa: 5MB</div>
                                        <div class="invalid-feedback">Vui lòng tải lên ảnh biên lai chuyển khoản</div>
                                    </div>
                                    
                                    <div class="form-group mb-4">
                                        <label for="note" class="form-label fw-medium">
                                            <i class="bx bx-note text-primary me-1"></i> Ghi chú (nếu có):
                                        </label>
                                        <textarea class="form-control" id="note" name="note" rows="3" placeholder="Ví dụ: Thông tin người chuyển khoản, nội dung chuyển khoản..."></textarea>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="bx bx-check-circle me-2"></i> Gửi xác nhận thanh toán
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning mt-4">
                        <p class="mb-0"><i class="bx bx-info-circle me-1"></i> Sau khi chuyển khoản, vui lòng xác nhận thông tin bằng cách tải lên biên lai hoặc gửi về email <a href="mailto:support@websaler.com">convitcon12345678@gmail.com</a> hoặc nhắn tin qua Zalo theo số <strong>0878836354</strong> để được xác nhận thanh toán nhanh chóng.</p>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="action-buttons">
                    <a href="/views/user/pages/orders.php" class="btn btn-primary btn-action">
                        <i class="bx bx-package me-2"></i> Xem đơn hàng của tôi
                    </a>
                    
                    <a href="/views/user/pages/products.php" class="btn btn-outline-primary btn-action">
                        <i class="bx bx-shopping-bag me-2"></i> Tiếp tục mua sắm
                    </a>
                </div>
                
                <div class="mt-4 text-center">
                    <p class="mb-0">Nếu bạn có thắc mắc về đơn hàng, vui lòng liên hệ với chúng tôi qua <a href="mailto:convitcon12345678@gmail.com">convitcon12345678@gmail.com</a> hoặc hotline <strong>0878836354</strong></p>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Xử lý chọn ngân hàng khác trong form
    const bankSelector = document.getElementById('bank_from');
    const otherBankContainer = document.getElementById('otherBankContainer');
    const otherBankInput = document.getElementById('other_bank');
    
    if (bankSelector) {
        bankSelector.addEventListener('change', function() {
            if (this.value === 'other') {
                otherBankContainer.style.display = 'block';
                otherBankInput.setAttribute('required', 'required');
            } else {
                otherBankContainer.style.display = 'none';
                otherBankInput.removeAttribute('required');
            }
        });
    }
    
    // Xử lý preview ảnh upload
    const receiptImage = document.getElementById('receipt_image');
    const imagePreview = document.getElementById('imagePreview');
    const previewImage = document.getElementById('previewImage');
    const clearImageBtn = document.getElementById('clearImageBtn');
    
    if (receiptImage) {
        receiptImage.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImage.src = e.target.result;
                    imagePreview.style.display = 'block';
                    clearImageBtn.style.display = 'block';
                }
                
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
    
    if (clearImageBtn) {
        clearImageBtn.addEventListener('click', function() {
            receiptImage.value = '';
            imagePreview.style.display = 'none';
            this.style.display = 'none';
        });
    }
    
    // Xử lý sao chép nội dung
    const copyButtons = document.querySelectorAll('.copy-btn');
    copyButtons.forEach(button => {
        button.addEventListener('click', function() {
            const textToCopy = this.dataset.copy;
            navigator.clipboard.writeText(textToCopy).then(() => {
                // Thay đổi icon thành check trong thời gian ngắn
                const icon = this.querySelector('i');
                const originalClass = icon.className;
                icon.className = 'bx bx-check';
                
                // Hiển thị tooltip
                showToast('Đã sao chép vào clipboard!');
                
                // Đặt lại icon sau 1.5 giây
                setTimeout(() => {
                    icon.className = originalClass;
                }, 1500);
            });
        });
    });
    
    // Xử lý download QR
    const downloadQrBtn = document.getElementById('downloadQrBtn');
    if (downloadQrBtn) {
        downloadQrBtn.addEventListener('click', function() {
            const qrUrl = this.dataset.qr;
            const link = document.createElement('a');
            link.href = qrUrl;
            link.download = 'qr-payment.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    }
    
    // Validate form trước khi submit
    const paymentConfirmForm = document.getElementById('paymentConfirmForm');
    if (paymentConfirmForm) {
        paymentConfirmForm.addEventListener('submit', function(e) {
            const transferAmount = document.getElementById('transfer_amount').value;
            const orderTotal = <?php echo $order['total']; ?>;
            
            // Kiểm tra số tiền chuyển khoản
            if (parseInt(transferAmount) !== parseInt(orderTotal)) {
                if (!confirm('Số tiền bạn nhập (' + transferAmount + '₫) khác với số tiền đơn hàng (' + orderTotal + '₫). Bạn có chắc chắn muốn tiếp tục?')) {
                    e.preventDefault();
                    return false;
                }
            }
            
            // Kiểm tra ảnh biên lai
            const receiptImage = document.getElementById('receipt_image');
            if (receiptImage.files.length === 0) {
                e.preventDefault();
                showToast('Vui lòng tải lên ảnh biên lai thanh toán', 'error');
                return false;
            }
            
            // Kiểm tra xác nhận
            const confirmCorrect = document.getElementById('confirmCorrect');
            if (!confirmCorrect.checked) {
                e.preventDefault();
                showToast('Vui lòng xác nhận thông tin thanh toán là chính xác', 'error');
                return false;
            }
            
            // Hiển thị loading
            showLoadingOverlay('Đang gửi xác nhận thanh toán...');
        });
    }
    
    // Hiển thị toast message
    function showToast(message, type = 'success') {
        // Xóa toast cũ nếu có
        const existingToast = document.querySelector('.toast-container');
        if (existingToast) {
            existingToast.remove();
        }
        
        const toastHtml = `
        <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080">
            <div class="toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="bx ${type === 'success' ? 'bx-check' : 'bx-x'}-circle me-2"></i> ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', toastHtml);
        const toastElement = document.querySelector('.toast');
        const toast = new bootstrap.Toast(toastElement, { delay: 3000 });
        toast.show();
    }
    
    // Hiển thị overlay loading
    function showLoadingOverlay(message = 'Đang xử lý...') {
        // Tạo và thêm overlay vào body
        const overlay = document.createElement('div');
        overlay.className = 'loading-overlay';
        overlay.style.position = 'fixed';
        overlay.style.top = '0';
        overlay.style.left = '0';
        overlay.style.width = '100%';
        overlay.style.height = '100%';
        overlay.style.backgroundColor = 'rgba(0, 0, 0, 0.5)';
        overlay.style.display = 'flex';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';
        overlay.style.zIndex = '9999';
        
        // Tạo spinner
        const spinner = document.createElement('div');
        spinner.className = 'loading-spinner';
        spinner.style.backgroundColor = 'white';
        spinner.style.borderRadius = '8px';
        spinner.style.padding = '30px';
        spinner.style.textAlign = 'center';
        spinner.style.boxShadow = '0 0 20px rgba(0, 0, 0, 0.2)';
        
        // HTML bên trong spinner
        spinner.innerHTML = `
            <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
                <span class="visually-hidden">Loading...</span>
            </div>
            <h5>${message}</h5>
            <div class="progress mt-3" style="height: 6px;">
                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 100%"></div>
            </div>
        `;
        
        overlay.appendChild(spinner);
        document.body.appendChild(overlay);
        
        return overlay;
    }
    
    // Khởi tạo các tooltips nếu có
    if (typeof bootstrap !== 'undefined' && typeof bootstrap.Tooltip !== 'undefined') {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
    
    // Hiển thị thời gian đếm ngược cho thanh toán (nếu cần)
    const paymentDeadlineElement = document.getElementById('paymentDeadline');
    if (paymentDeadlineElement) {
        const orderDate = new Date('<?php echo $order['created_at']; ?>');
        const deadlineDate = new Date(orderDate.getTime() + (24 * 60 * 60 * 1000)); // 24h deadline
        
        function updateCountdown() {
            const now = new Date();
            const diff = deadlineDate - now;
            
            if (diff <= 0) {
                paymentDeadlineElement.innerHTML = '<span class="text-danger">Hết thời gian thanh toán</span>';
                return;
            }
            
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);
            
            paymentDeadlineElement.innerHTML = `
                <span class="countdown-item">${hours.toString().padStart(2, '0')}</span>:
                <span class="countdown-item">${minutes.toString().padStart(2, '0')}</span>:
                <span class="countdown-item">${seconds.toString().padStart(2, '0')}</span>
            `;
        }
        
        // Cập nhật ban đầu
        updateCountdown();
        
        // Cập nhật mỗi giây
        setInterval(updateCountdown, 1000);
    }
    
    // Thêm hiệu ứng cho các form input
    const formInputs = document.querySelectorAll('.form-control, .form-select');
    formInputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('input-focused');
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('input-focused');
        });
    });
    
    // Auto-format số tài khoản khi nhập
    const accountNumberInput = document.getElementById('account_number');
    if (accountNumberInput) {
        accountNumberInput.addEventListener('input', function() {
            // Chỉ giữ lại số
            this.value = this.value.replace(/\D/g, '');
            
            // Format với dấu cách theo nhóm 4 số
            if (this.value.length > 4) {
                let formatted = '';
                for (let i = 0; i < this.value.length; i += 4) {
                    formatted += this.value.substr(i, 4) + ' ';
                }
                this.value = formatted.trim();
            }
        });
    }
    
    // Xử lý drag and drop cho file upload
    const fileUpload = document.querySelector('.file-upload-modern');
    const fileInput = document.getElementById('receipt_image');
    const uploadPlaceholder = document.getElementById('uploadPlaceholder');
    
    if (fileUpload) {
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            fileUpload.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            fileUpload.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            fileUpload.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            fileUpload.classList.add('border-primary');
            fileUpload.style.backgroundColor = 'rgba(63, 81, 181, 0.05)';
        }
        
        function unhighlight() {
            fileUpload.classList.remove('border-primary');
            fileUpload.style.backgroundColor = '';
        }
        
        fileUpload.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            fileInput.files = files;
            
            if (files && files[0]) {
                handleFiles(files);
            }
        }
        
        function handleFiles(files) {
            const file = files[0];
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImage.src = e.target.result;
                    imagePreview.style.display = 'block';
                    uploadPlaceholder.style.display = 'none';
                }
                reader.readAsDataURL(file);
            }
        }
        
        uploadPlaceholder.addEventListener('click', function() {
            fileInput.click();
        });
    }
    
    // Form validation with Bootstrap
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
    
    // Hiệu ứng khi click vào nút
    const rippleButtons = document.querySelectorAll('.btn-ripple');
    
    rippleButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const posX = e.clientX - this.getBoundingClientRect().left;
            const posY = e.clientY - this.getBoundingClientRect().top;
            
            const rippleElement = document.createElement('span');
            rippleElement.className = 'ripple';
            rippleElement.style.width = `${this.offsetWidth * 2}px`;
            rippleElement.style.height = `${this.offsetWidth * 2}px`;
            rippleElement.style.left = `${posX - this.offsetWidth}px`;
            rippleElement.style.top = `${posY - this.offsetWidth}px`;
            
            this.appendChild(rippleElement);
            
            setTimeout(() => {
                rippleElement.remove();
            }, 500);
        });
    });
    
    // Hiển thị thông báo khi thay đổi số tiền
    const transferAmountInput = document.getElementById('transfer_amount');
    if (transferAmountInput) {
        const orderTotal = <?php echo $order['total']; ?>;
        transferAmountInput.addEventListener('change', function() {
            if (parseInt(this.value) !== parseInt(orderTotal)) {
                const warningEl = document.createElement('div');
                warningEl.className = 'alert alert-warning mt-2 animated fadeIn';
                warningEl.innerHTML = `
                    <div class="d-flex align-items-center">
                        <i class="bx bx-error-circle me-2"></i>
                        <div>Số tiền nhập khác với số tiền đơn hàng (${orderTotal.toLocaleString('vi-VN')}₫)</div>
                    </div>
                `;
                
                // Remove existing warning if any
                const existingWarning = this.parentElement.nextElementSibling;
                if (existingWarning && existingWarning.classList.contains('alert-warning')) {
                    existingWarning.remove();
                }
                
                this.parentElement.after(warningEl);
            } else {
                // Remove warning if amount matches
                const existingWarning = this.parentElement.nextElementSibling;
                if (existingWarning && existingWarning.classList.contains('alert-warning')) {
                    existingWarning.remove();
                }
            }
        });
    }
});
</script>

<?php
// Xóa thông tin thanh toán khỏi session sau khi đã hiển thị
unset($_SESSION['payment_result']);

include_once __DIR__ . '/../layouts/footer.php';
?>