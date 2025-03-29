<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

// Kiểm tra ID đơn hàng
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: /views/user/pages/orders.php");
    exit;
}

$orderId = (int)$_GET['id'];
$userId = $_SESSION['user_id'];

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Lấy thông tin đơn hàng
    $stmt = $pdo->prepare("
        SELECT o.*, u.email as user_email, CONCAT(u.first_name, ' ', u.last_name) as user_name, u.phone as user_phone
        FROM Orders o
        JOIN Users u ON o.user_id = u.user_id
        WHERE o.order_id = ? AND o.user_id = ?
    ");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        // Không tìm thấy đơn hàng hoặc đơn hàng không thuộc về người dùng này
        header("Location: /views/user/pages/orders.php");
        exit;
    }
    
    // Lấy danh sách sản phẩm trong đơn hàng
    $stmt = $pdo->prepare("
        SELECT oi.*, 
               p.slug as product_slug,
               (SELECT pi.image_url FROM Product_Images pi 
                WHERE pi.product_id = oi.product_id AND 
                      (
                        (oi.variant_id IS NOT NULL AND pi.variant_id = oi.variant_id) OR 
                        (oi.variant_id IS NULL AND pi.is_primary = 1) OR
                        (pi.is_primary = 1)
                      )
                ORDER BY 
                    CASE 
                        WHEN oi.variant_id IS NOT NULL AND pi.variant_id = oi.variant_id THEN 1
                        WHEN pi.is_primary = 1 THEN 2
                        ELSE 3
                    END
                LIMIT 1) as image_url
        FROM Order_Items oi
        LEFT JOIN Products p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$orderId]);
    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy lịch sử trạng thái đơn hàng (nếu có bảng lưu lịch sử)
    $hasOrderHistory = $pdo->query("SHOW TABLES LIKE 'Order_History'")->rowCount() > 0;
    $orderHistory = [];
    
    if ($hasOrderHistory) {
        $stmt = $pdo->prepare("
            SELECT * FROM Order_History
            WHERE order_id = ?
            ORDER BY created_at ASC
        ");
        $stmt->execute([$orderId]);
        $orderHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = "Chi tiết đơn hàng #" . $order['order_code'] . " - WebSaler";
$pageMetaDescription = "Thông tin chi tiết về đơn hàng #" . $order['order_code'];

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';

// Hàm hỗ trợ định dạng trạng thái đơn hàng
function getOrderStatusLabel($status) {
    $statusClasses = [
        'pending' => ['class' => 'status-pending', 'text' => 'Chờ xác nhận', 'icon' => 'bx-time'],
        'confirmed' => ['class' => 'status-confirmed', 'text' => 'Đã xác nhận', 'icon' => 'bx-check-circle'],
        'processing' => ['class' => 'status-processing', 'text' => 'Đang xử lý', 'icon' => 'bx-package'],
        'shipping' => ['class' => 'status-shipping', 'text' => 'Đang giao hàng', 'icon' => 'bx-car'],
        'delivered' => ['class' => 'status-delivered', 'text' => 'Đã giao hàng', 'icon' => 'bx-check-double'],
        'completed' => ['class' => 'status-completed', 'text' => 'Hoàn thành', 'icon' => 'bx-trophy'],
        'cancelled' => ['class' => 'status-cancelled', 'text' => 'Đã hủy', 'icon' => 'bx-x-circle'],
        'refunded' => ['class' => 'status-refunded', 'text' => 'Đã hoàn tiền', 'icon' => 'bx-revision']
    ];
    
    return $statusClasses[$status] ?? ['class' => 'status-pending', 'text' => ucfirst($status), 'icon' => 'bx-help-circle'];
}

// Hàm hỗ trợ định dạng trạng thái thanh toán
function getPaymentStatusLabel($status) {
    $statusClasses = [
        'pending' => ['class' => 'payment-pending', 'text' => 'Chờ thanh toán', 'icon' => 'bx-time'],
        'paid' => ['class' => 'payment-paid', 'text' => 'Đã thanh toán', 'icon' => 'bx-check-circle'],
        'refunded' => ['class' => 'payment-refunded', 'text' => 'Đã hoàn tiền', 'icon' => 'bx-revision'],
        'failed' => ['class' => 'payment-failed', 'text' => 'Thanh toán thất bại', 'icon' => 'bx-x-circle']
    ];
    
    return $statusClasses[$status] ?? ['class' => 'payment-pending', 'text' => ucfirst($status), 'icon' => 'bx-help-circle'];
}

// Hàm định dạng phương thức thanh toán
function getPaymentMethodLabel($method) {
    $methods = [
        'cod' => 'Thanh toán khi nhận hàng (COD)',
        'bank_transfer' => 'Chuyển khoản ngân hàng',
        'momo' => 'Ví điện tử MoMo',
        'vnpay' => 'Thanh toán VNPAY',
        'credit_card' => 'Thẻ tín dụng/ghi nợ'
    ];
    
    return $methods[$method] ?? ucfirst($method);
}

// Kiểm tra xem đơn hàng có thể hủy hay không
function canCancelOrder($order) {
    $cancellableStatuses = ['pending', 'confirmed'];
    return in_array($order['status'], $cancellableStatuses);
}

$orderStatusInfo = getOrderStatusLabel($order['status']);
$paymentStatusInfo = getPaymentStatusLabel($order['payment_status']);
?>

<style>
    /* Màu sắc và biến chung */
    :root {
        --primary-color: #3f51b5;
        --primary-hover: #303f9f;
        --secondary-color: #f44336;
        --accent-color: #ff4081;
        --success-color: #4CAF50;
        --warning-color: #ff9800;
        --info-color: #2196F3;
        --light-color: #f5f5f5;
        --border-color: #e0e0e0;
        --text-color: #333333;
        --text-muted: #757575;
        --shadow-sm: 0 2px 5px rgba(0,0,0,0.05);
        --shadow-md: 0 4px 10px rgba(0,0,0,0.1);
        --border-radius: 10px;
        --transition: all 0.3s ease;
    }

    /* Container và layout */
    .order-detail-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 2rem 1rem;
    }
    
    .order-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .order-id {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-color);
        margin-bottom: 0.25rem;
    }
    
    .order-date {
        color: var(--text-muted);
        font-size: 0.9rem;
    }
    
    .order-actions {
        display: flex;
        gap: 0.75rem;
    }
    
    /* Order status styles */
    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.5rem 1rem;
        border-radius: 50px;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 1rem;
    }
    
    .status-badge i {
        margin-right: 0.5rem;
        font-size: 1.1rem;
    }
    
    .status-pending {
        background-color: rgba(255, 152, 0, 0.1);
        color: #f57c00;
    }
    
    .status-confirmed {
        background-color: rgba(33, 150, 243, 0.1);
        color: #1976d2;
    }
    
    .status-processing {
        background-color: rgba(156, 39, 176, 0.1);
        color: #7b1fa2;
    }
    
    .status-shipping {
        background-color: rgba(33, 150, 243, 0.1);
        color: #1976d2;
    }
    
    .status-delivered {
        background-color: rgba(76, 175, 80, 0.1);
        color: #388e3c;
    }
    
    .status-completed {
        background-color: rgba(76, 175, 80, 0.1);
        color: #388e3c;
    }
    
    .status-cancelled {
        background-color: rgba(244, 67, 54, 0.1);
        color: #d32f2f;
    }
    
    .status-refunded {
        background-color: rgba(156, 39, 176, 0.1);
        color: #7b1fa2;
    }
    
    /* Payment status styles */
    .payment-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.35rem 0.75rem;
        border-radius: 50px;
        font-weight: 600;
        font-size: 0.85rem;
    }
    
    .payment-badge i {
        margin-right: 0.375rem;
        font-size: 1rem;
    }
    
    .payment-pending {
        background-color: rgba(255, 152, 0, 0.1);
        color: #f57c00;
    }
    
    .payment-paid {
        background-color: rgba(76, 175, 80, 0.1);
        color: #388e3c;
    }
    
    .payment-refunded {
        background-color: rgba(156, 39, 176, 0.1);
        color: #7b1fa2;
    }
    
    .payment-failed {
        background-color: rgba(244, 67, 54, 0.1);
        color: #d32f2f;
    }
    
    /* Cards */
    .order-card {
        background-color: white;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-sm);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        transition: var(--transition);
    }
    
    .order-card:hover {
        box-shadow: var(--shadow-md);
    }
    
    .card-header {
        margin-bottom: 1.25rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--border-color);
    }
    
    .card-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--text-color);
        margin-bottom: 0;
        display: flex;
        align-items: center;
    }
    
    .card-title i {
        margin-right: 0.5rem;
        color: var(--primary-color);
        font-size: 1.2rem;
    }
    
    /* Progress tracker */
    .order-progress {
        margin-bottom: 2rem;
    }
    
    .progress-track {
        display: flex;
        margin-top: 2rem;
    }
    
    .progress-step {
        flex: 1;
        position: relative;
        text-align: center;
    }
    
    .progress-step:not(:last-child):after {
        content: '';
        position: absolute;
        top: 20px;
        left: 50%;
        width: 100%;
        height: 2px;
        background-color: var(--border-color);
        z-index: 1;
    }
    
    .progress-step.active:not(:last-child):after {
        background-color: var(--primary-color);
    }
    
    .progress-step.completed:not(:last-child):after {
        background-color: var(--success-color);
    }
    
    .progress-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #f5f5f5;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 10px;
        border: 2px solid var(--border-color);
        position: relative;
        z-index: 2;
    }
    
    .progress-icon i {
        color: var(--text-muted);
    }
    
    .progress-step.active .progress-icon {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
    }
    
    .progress-step.active .progress-icon i {
        color: white;
    }
    
    .progress-step.completed .progress-icon {
        background-color: var(--success-color);
        border-color: var(--success-color);
    }
    
    .progress-step.completed .progress-icon i {
        color: white;
    }
    
    .progress-label {
        font-size: 0.85rem;
        font-weight: 500;
        color: var(--text-muted);
        margin-bottom: 0.25rem;
    }
    
    .progress-step.active .progress-label {
        color: var(--primary-color);
        font-weight: 600;
    }
    
    .progress-step.completed .progress-label {
        color: var(--success-color);
    }
    
    .progress-date {
        font-size: 0.75rem;
        color: var(--text-muted);
    }
    
    /* Info lists */
    .info-list {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
    }
    
    .info-group {
        margin-bottom: 1.5rem;
    }
    
    .info-label {
        font-size: 0.85rem;
        color: var(--text-muted);
        margin-bottom: 0.25rem;
    }
    
    .info-value {
        font-weight: 600;
        color: var(--text-color);
    }
    
    /* Order items */
    .order-items-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .order-items-table th {
        background-color: var(--light-color);
        padding: 0.75rem 1rem;
        font-weight: 600;
        text-align: left;
        color: var(--text-color);
        border-bottom: 1px solid var(--border-color);
    }
    
    .order-items-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--border-color);
        vertical-align: middle;
    }
    
    .order-items-table tr:last-child td {
        border-bottom: none;
    }
    
    .item-img {
        width: 60px;
        height: 60px;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid var(--border-color);
    }
    
    .item-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .item-name {
        font-weight: 600;
        margin-bottom: 0.25rem;
    }
    
    .item-variant {
        font-size: 0.85rem;
        color: var(--text-muted);
    }
    
    .item-price {
        font-weight: 600;
    }
    
    .item-total {
        font-weight: 700;
        color: var(--primary-color);
    }
    
    /* Price summary */
    .price-summary {
        width: 100%;
        margin-top: 1.5rem;
    }
    
    .price-row {
        display: flex;
        justify-content: space-between;
        padding: 0.5rem 0;
    }
    
    .price-label {
        color: var(--text-muted);
    }
    
    .price-value {
        font-weight: 600;
    }
    
    .price-total-row {
        display: flex;
        justify-content: space-between;
        padding: 1rem 0;
        border-top: 2px solid var(--border-color);
        margin-top: 0.5rem;
    }
    
    .price-total-label {
        font-weight: 600;
        font-size: 1.1rem;
    }
    
    .price-total-value {
        font-weight: 700;
        font-size: 1.1rem;
        color: var(--primary-color);
    }
    
    /* Buttons */
    .btn {
        padding: 0.5rem 1rem;
        font-weight: 500;
        border-radius: 8px;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .btn-primary {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
        color: white;
    }
    
    .btn-primary:hover {
        background-color: var(--primary-hover);
        border-color: var(--primary-hover);
        transform: translateY(-2px);
    }
    
    .btn-outline-primary {
        color: var(--primary-color);
        border-color: var(--primary-color);
        background-color: transparent;
    }
    
    .btn-outline-primary:hover {
        background-color: rgba(63, 81, 181, 0.05);
        transform: translateY(-2px);
    }
    
    .btn-outline-danger {
        color: var(--secondary-color);
        border-color: var(--secondary-color);
        background-color: transparent;
    }
    
    .btn-outline-danger:hover {
        background-color: rgba(244, 67, 54, 0.05);
        transform: translateY(-2px);
    }
    
    /* Order history */
    .history-timeline {
        padding-left: 2rem;
        position: relative;
    }
    
    .history-timeline::before {
        content: '';
        position: absolute;
        top: 0;
        bottom: 0;
        left: 8px;
        width: 2px;
        background-color: var(--border-color);
    }
    
    .history-item {
        margin-bottom: 1.5rem;
        position: relative;
    }
    
    .history-item:last-child {
        margin-bottom: 0;
    }
    
    .history-dot {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background-color: var(--light-color);
        border: 2px solid var(--primary-color);
        position: absolute;
        left: -2.05rem;
        top: 0.25rem;
        z-index: 2;
    }
    
    .history-date {
        font-size: 0.85rem;
        color: var(--text-muted);
        margin-bottom: 0.25rem;
    }
    
    .history-status {
        font-weight: 600;
        margin-bottom: 0.25rem;
    }
    
    .history-note {
        font-size: 0.9rem;
        color: var(--text-color);
    }
    
    /* Responsive styles */
    @media (max-width: 768px) {
        .order-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .info-list {
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        
        .order-items-table {
            display: block;
            overflow-x: auto;
        }
        
        .progress-track {
            overflow-x: auto;
            padding-bottom: 1rem;
        }
        
        .progress-step {
            min-width: 120px;
        }
        
        .order-actions {
            flex-wrap: wrap;
            justify-content: flex-start;
        }
    }
    
    @media (max-width: 576px) {
        .order-detail-container {
            padding: 1rem;
        }
        
        .order-card {
            padding: 1rem;
        }
        
        .item-name {
            font-size: 0.9rem;
        }
        
        .order-items-table th, .order-items-table td {
            padding: 0.75rem 0.5rem;
        }
    }
</style>

<main>
    <div class="container order-detail-container">
        <div class="order-header">
            <div>
                <a href="/views/user/pages/orders.php" class="d-inline-flex align-items-center mb-3 text-decoration-none text-muted">
                    <i class="bx bx-arrow-back me-2"></i> Quay lại danh sách đơn hàng
                </a>
                <h1 class="order-id">Đơn hàng #<?php echo htmlspecialchars($order['order_code']); ?></h1>
                <div class="order-date">Ngày đặt hàng: <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
                <div class="mt-2">
                    <span class="status-badge <?php echo $orderStatusInfo['class']; ?>">
                        <i class="bx <?php echo $orderStatusInfo['icon']; ?>"></i>
                        <?php echo $orderStatusInfo['text']; ?>
                    </span>
                </div>
            </div>
            
            <div class="order-actions">
                <a href="javascript:window.print();" class="btn btn-outline-primary">
                    <i class="bx bx-printer"></i> In đơn hàng
                </a>
                
                <?php if (canCancelOrder($order)): ?>
                <a href="#" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
                    <i class="bx bx-x-circle"></i> Hủy đơn hàng
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Tiến độ đơn hàng -->
        <div class="order-card order-progress">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="bx bx-line-chart"></i> Tiến độ đơn hàng
                </h2>
            </div>
            
            <div class="progress-track">
                <?php
                $steps = [
                    'pending' => ['label' => 'Đặt hàng', 'icon' => 'bx-receipt'],
                    'confirmed' => ['label' => 'Xác nhận', 'icon' => 'bx-check-circle'],
                    'processing' => ['label' => 'Đóng gói', 'icon' => 'bx-package'],
                    'shipping' => ['label' => 'Đang giao', 'icon' => 'bx-car'],
                    'delivered' => ['label' => 'Đã giao', 'icon' => 'bx-check-double']
                ];
                
                $currentStatus = $order['status'];
                $statusFound = false;
                $isActive = false;
                
                // Handle "completed" and "cancelled" status specially
                if ($currentStatus === 'completed') {
                    $completedAllSteps = true;
                } elseif ($currentStatus === 'cancelled') {
                    $cancelledOrder = true;
                }
                
                foreach ($steps as $status => $step) {
                    if (isset($cancelledOrder) && $cancelledOrder) {
                        // If order is cancelled, only the first step is completed
                        $isCompleted = $status === 'pending';
                        $isActive = false;
                    } elseif (isset($completedAllSteps) && $completedAllSteps) {
                        // If order is completed, all steps are completed
                        $isCompleted = true;
                        $isActive = $status === 'delivered';
                    } else {
                        // Normal flow
                        if ($status === $currentStatus) {
                            $statusFound = true;
                            $isActive = true;
                            $isCompleted = false;
                        } elseif (!$statusFound) {
                            $isCompleted = true;
                            $isActive = false;
                        } else {
                            $isCompleted = false;
                            $isActive = false;
                        }
                    }
                    
                    $class = $isActive ? 'active' : ($isCompleted ? 'completed' : '');
                ?>
                <div class="progress-step <?php echo $class; ?>">
                    <div class="progress-icon">
                        <i class="bx <?php echo $step['icon']; ?>"></i>
                    </div>
                    <div class="progress-label"><?php echo $step['label']; ?></div>
                    <?php if ($isCompleted || $isActive): ?>
                    <div class="progress-date">
                        <?php
                        // Find the date for this status from order history
                        $statusDate = null;
                        foreach ($orderHistory as $history) {
                            if ($history['status'] === $status) {
                                $statusDate = date('d/m/Y', strtotime($history['created_at']));
                                break;
                            }
                        }
                        
                        // If no date found in history, use order created date for the first step
                        if ($status === 'pending' && !$statusDate) {
                            $statusDate = date('d/m/Y', strtotime($order['created_at']));
                        }
                        
                        echo $statusDate ?? '';
                        ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php } ?>
                
                <?php if ($currentStatus === 'cancelled'): ?>
                <div class="progress-step active">
                    <div class="progress-icon">
                        <i class="bx bx-x-circle"></i>
                    </div>
                    <div class="progress-label">Đã hủy</div>
                    <div class="progress-date">
                        <?php
                        // Find the cancellation date from order history
                        $cancellationDate = null;
                        foreach ($orderHistory as $history) {
                            if ($history['status'] === 'cancelled') {
                                $cancellationDate = date('d/m/Y', strtotime($history['created_at']));
                                break;
                            }
                        }
                        
                        echo $cancellationDate ?? date('d/m/Y');
                        ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-8">
                <!-- Thông tin đơn hàng -->
                <div class="order-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="bx bx-info-circle"></i> Thông tin đơn hàng
                        </h2>
                    </div>
                    
                    <div class="info-list">
                        <div class="info-group">
                            <div class="info-label">Mã đơn hàng</div>
                            <div class="info-value">#<?php echo htmlspecialchars($order['order_code']); ?></div>
                        </div>
                        
                        <div class="info-group">
                            <div class="info-label">Ngày đặt hàng</div>
                            <div class="info-value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
                        </div>
                        
                        <div class="info-group">
                            <div class="info-label">Trạng thái đơn hàng</div>
                            <div class="info-value">
                                <span class="status-badge <?php echo $orderStatusInfo['class']; ?>" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;">
                                    <i class="bx <?php echo $orderStatusInfo['icon']; ?>"></i>
                                    <?php echo $orderStatusInfo['text']; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="info-group">
                            <div class="info-label">Phương thức thanh toán</div>
                            <div class="info-value"><?php echo htmlspecialchars(getPaymentMethodLabel($order['payment_method'])); ?></div>
                        </div>
                        
                        <div class="info-group">
                            <div class="info-label">Trạng thái thanh toán</div>
                            <div class="info-value">
                                <span class="payment-badge <?php echo $paymentStatusInfo['class']; ?>">
                                    <i class="bx <?php echo $paymentStatusInfo['icon']; ?>"></i>
                                    <?php echo $paymentStatusInfo['text']; ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if (!empty($order['note'])): ?>
                        <div class="info-group" style="grid-column: 1 / -1;">
                            <div class="info-label">Ghi chú đơn hàng</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['note']); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Thông tin giao hàng -->
                <div class="order-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="bx bx-map"></i> Thông tin giao hàng
                        </h2>
                    </div>
                    
                    <div class="info-list">
                        <div class="info-group">
                            <div class="info-label">Người nhận</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['shipping_name']); ?></div>
                        </div>
                        
                        <div class="info-group">
                            <div class="info-label">Số điện thoại</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['shipping_phone']); ?></div>
                        </div>
                        
                        <div class="info-group">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['shipping_email']); ?></div>
                        </div>
                        
                        <div class="info-group" style="grid-column: 1 / -1;">
                            <div class="info-label">Địa chỉ giao hàng</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['shipping_address']); ?></div>
                        </div>
                        
                        <?php if (!empty($order['shipping_note'])): ?>
                        <div class="info-group" style="grid-column: 1 / -1;">
                            <div class="info-label">Ghi chú giao hàng</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['shipping_note']); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Chi tiết sản phẩm -->
                <div class="order-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="bx bx-package"></i> Sản phẩm đã đặt
                        </h2>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="order-items-table">
                            <thead>
                                <tr>
                                    <th width="70">Ảnh</th>
                                    <th>Sản phẩm</th>
                                    <th width="90" class="text-center">Số lượng</th>
                                    <th width="120" class="text-end">Đơn giá</th>
                                    <th width="120" class="text-end">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="item-img">
                                            <?php if (!empty($item['image_url'])): ?>
                                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                                     onerror="this.onerror=null; this.src='/assets/img/no-image.png';">
                                            <?php else: ?>
                                                <div class="d-flex align-items-center justify-content-center h-100 bg-light">
                                                    <i class="bx bx-image text-muted" style="font-size: 1.5rem;"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="item-name">
                                            <?php if (!empty($item['product_slug'])): ?>
                                                <a href="/views/user/pages/product.php?slug=<?php echo htmlspecialchars($item['product_slug']); ?>" class="text-decoration-none text-dark">
                                                    <?php echo htmlspecialchars($item['product_name']); ?>
                                                </a>
                                            <?php else: ?>
                                                <?php echo htmlspecialchars($item['product_name']); ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($item['variant_name'])): ?>
                                            <div class="item-variant"><?php echo htmlspecialchars($item['variant_name']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                                    <td class="text-end item-price"><?php echo number_format($item['price'], 0, ',', '.'); ?>₫</td>
                                    <td class="text-end item-total"><?php echo number_format($item['total'], 0, ',', '.'); ?>₫</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="price-summary">
                        <div class="price-row">
                            <div class="price-label">Tạm tính</div>
                            <div class="price-value"><?php echo number_format($order['subtotal'], 0, ',', '.'); ?>₫</div>
                        </div>
                        
                        <div class="price-row">
                            <div class="price-label">Phí vận chuyển</div>
                            <div class="price-value"><?php echo number_format($order['shipping_fee'], 0, ',', '.'); ?>₫</div>
                        </div>
                        
                        <?php if ($order['discount_amount'] > 0): ?>
                        <div class="price-row">
                            <div class="price-label">Giảm giá</div>
                            <div class="price-value">-<?php echo number_format($order['discount_amount'], 0, ',', '.'); ?>₫</div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($order['tax'] > 0): ?>
                        <div class="price-row">
                            <div class="price-label">Thuế</div>
                            <div class="price-value"><?php echo number_format($order['tax'], 0, ',', '.'); ?>₫</div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="price-total-row">
                            <div class="price-total-label">Tổng thanh toán</div>
                            <div class="price-total-value"><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <!-- Tóm tắt đơn hàng -->
                <div class="order-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="bx bx-receipt"></i> Tóm tắt đơn hàng
                        </h2>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Số lượng sản phẩm</div>
                        <div class="info-value"><?php echo count($orderItems); ?> sản phẩm</div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Tổng thanh toán</div>
                        <div class="info-value" style="color: var(--primary-color); font-size: 1.2rem; font-weight: 700;">
                            <?php echo number_format($order['total'], 0, ',', '.'); ?>₫
                        </div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Phương thức thanh toán</div>
                        <div class="info-value"><?php echo htmlspecialchars(getPaymentMethodLabel($order['payment_method'])); ?></div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Trạng thái thanh toán</div>
                        <div class="info-value">
                            <span class="payment-badge <?php echo $paymentStatusInfo['class']; ?>">
                                <i class="bx <?php echo $paymentStatusInfo['icon']; ?>"></i>
                                <?php echo $paymentStatusInfo['text']; ?>
                            </span>
                        </div>
                    </div>
                    
                    <hr class="my-3">
                    
                    <div class="d-grid gap-2 mt-3">
                        <a href="/views/user/pages/orders.php" class="btn btn-outline-primary">
                            <i class="bx bx-arrow-back"></i> Quay lại đơn hàng của tôi
                        </a>
                        
                        <?php if (canCancelOrder($order)): ?>
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
                            <i class="bx bx-x-circle"></i> Hủy đơn hàng
                        </button>
                        <?php endif; ?>
                        
                        <?php if ($order['payment_status'] == 'pending'): ?>
                        <?php if ($order['payment_method'] == 'bank_transfer'): ?>
                        <a href="/views/user/pages/order-success.php?order_id=<?php echo $orderId; ?>" class="btn btn-success">
                            <i class="bx bx-credit-card"></i> Thanh toán ngay
                        </a>
                        <?php elseif ($order['payment_method'] == 'vnpay'): ?>
                        <a href="/views/user/pages/vnpay-return.php?order_id=<?php echo $orderId; ?>" class="btn btn-success">
                            <i class="bx bx-credit-card"></i> Thanh toán qua VNPAY
                        </a>
                        <?php endif; ?>
                        <?php endif; ?>
                        
                        <a href="javascript:window.print();" class="btn btn-outline-primary">
                            <i class="bx bx-printer"></i> In đơn hàng
                        </a>
                        
                        <?php if (in_array($order['status'], ['delivered', 'completed'])): ?>
                        <a href="/views/user/pages/write-review.php?order_id=<?php echo $orderId; ?>" class="btn btn-primary">
                            <i class="bx bx-star"></i> Đánh giá sản phẩm
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Lịch sử đơn hàng -->
                <?php if (!empty($orderHistory)): ?>
                <div class="order-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="bx bx-history"></i> Lịch sử đơn hàng
                        </h2>
                    </div>
                    
                    <div class="history-timeline">
                        <?php foreach ($orderHistory as $history): ?>
                        <div class="history-item">
                            <div class="history-dot"></div>
                            <div class="history-date"><?php echo date('d/m/Y H:i', strtotime($history['created_at'])); ?></div>
                            <div class="history-status">
                                <?php 
                                $historyStatus = getOrderStatusLabel($history['status']);
                                echo $historyStatus['text'];
                                ?>
                            </div>
                            <?php if (!empty($history['note'])): ?>
                            <div class="history-note"><?php echo htmlspecialchars($history['note']); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Hỗ trợ -->
                <div class="order-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="bx bx-support"></i> Bạn cần hỗ trợ?
                        </h2>
                    </div>
                    
                    <p>Nếu bạn có bất kỳ câu hỏi hoặc vấn đề với đơn hàng này, vui lòng liên hệ với chúng tôi.</p>
                    
                    <div class="d-grid">
                        <a href="/views/user/pages/contact.php?ref=order-<?php echo $order['order_code']; ?>" class="btn btn-primary">
                            <i class="bx bx-envelope"></i> Liên hệ hỗ trợ
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal hủy đơn hàng -->
<?php if (canCancelOrder($order)): ?>
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cancelOrderModalLabel">Hủy đơn hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Bạn có chắc chắn muốn hủy đơn hàng #<?php echo htmlspecialchars($order['order_code']); ?>?</p>
                
                <div class="alert alert-warning">
                    <i class="bx bx-info-circle me-2"></i>
                    Lưu ý: Sau khi hủy, bạn không thể khôi phục lại đơn hàng này.
                </div>
                
                <form id="cancelOrderForm" action="/views/user/actions/cancel-order.php" method="post">
                    <input type="hidden" name="order_id" value="<?php echo $orderId; ?>">
                    
                    <div class="mb-3">
                        <label for="cancel_reason" class="form-label">Lý do hủy đơn hàng</label>
                        <select class="form-select" id="cancel_reason" name="cancel_reason" required>
                            <option value="">Chọn lý do hủy...</option>
                            <option value="changed_mind">Tôi đổi ý, không muốn mua nữa</option>
                            <option value="found_better_price">Tôi tìm thấy sản phẩm giá tốt hơn</option>
                            <option value="wrong_order">Tôi đặt nhầm sản phẩm</option>
                            <option value="shipping_too_long">Thời gian giao hàng quá lâu</option>
                            <option value="payment_issues">Vấn đề về thanh toán</option>
                            <option value="other">Lý do khác</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="otherReasonContainer" style="display: none;">
                        <label for="other_reason" class="form-label">Lý do khác</label>
                        <textarea class="form-control" id="other_reason" name="other_reason" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-danger" id="confirmCancelOrder">
                    <i class="bx bx-x-circle me-1"></i> Xác nhận hủy
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Xử lý hiển thị trường lý do khác khi chọn "Lý do khác"
    const cancelReason = document.getElementById('cancel_reason');
    const otherReasonContainer = document.getElementById('otherReasonContainer');
    
    if (cancelReason && otherReasonContainer) {
        cancelReason.addEventListener('change', function() {
            if (this.value === 'other') {
                otherReasonContainer.style.display = 'block';
            } else {
                otherReasonContainer.style.display = 'none';
            }
        });
    }
    
    // Xử lý submit form hủy đơn hàng
    const confirmCancelButton = document.getElementById('confirmCancelOrder');
    const cancelOrderForm = document.getElementById('cancelOrderForm');
    
    if (confirmCancelButton && cancelOrderForm) {
        confirmCancelButton.addEventListener('click', function() {
            const reasonSelect = document.getElementById('cancel_reason');
            const otherReasonTextarea = document.getElementById('other_reason');
            
            if (!reasonSelect.value) {
                alert('Vui lòng chọn lý do hủy đơn hàng');
                return;
            }
            
            if (reasonSelect.value === 'other' && (!otherReasonTextarea.value || otherReasonTextarea.value.trim() === '')) {
                alert('Vui lòng nhập lý do hủy đơn hàng');
                return;
            }
            
            if (confirm('Bạn có chắc chắn muốn hủy đơn hàng này?')) {
                cancelOrderForm.submit();
            }
        });
    }
    
    // Hiệu ứng nút
    document.querySelectorAll('.btn').forEach(button => {
        button.addEventListener('mouseenter', function() {
            const icon = this.querySelector('i');
            if (icon) {
                icon.style.transform = 'scale(1.2)';
                icon.style.transition = 'transform 0.3s ease';
            }
        });
        
        button.addEventListener('mouseleave', function() {
            const icon = this.querySelector('i');
            if (icon) {
                icon.style.transform = 'scale(1)';
            }
        });
    });
    
    // Cải thiện trải nghiệm in đơn hàng
    const printOrderButtons = document.querySelectorAll('a[href="javascript:window.print();"]');
    
    if (printOrderButtons.length > 0) {
        printOrderButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                prepareForPrinting();
                setTimeout(() => {
                    window.print();
                }, 300);
            });
        });
    }
    
    function prepareForPrinting() {
        // Thêm thông tin header cho trang in
        const printHeader = document.createElement('div');
        printHeader.className = 'print-only print-header';
        printHeader.innerHTML = `
            <div class="print-logo">
                <img src="/assets/images/logo.png" alt="WebSaler Logo" onerror="this.style.display='none'">
                <h2>WebSaler</h2>
            </div>
            <div class="print-contact">
                <p>Email: support@websaler.com</p>
                <p>Điện thoại: 1900 1234</p>
                <p>Địa chỉ: 123 Đường ABC, Quận XYZ, Thành phố HCM</p>
            </div>
        `;
        
        const printFooter = document.createElement('div');
        printFooter.className = 'print-only print-footer';
        printFooter.innerHTML = `
            <p>Cảm ơn quý khách đã mua hàng tại WebSaler!</p>
            <p>Mọi thắc mắc về đơn hàng, vui lòng liên hệ hotline: 1900 1234</p>
            <p>Ngày in: ${new Date().toLocaleDateString('vi-VN')}</p>
        `;
        
        // Thêm vào DOM trước khi in
        const container = document.querySelector('.order-detail-container');
        if (container) {
            container.prepend(printHeader);
            container.append(printFooter);
            
            // Đánh dấu trang đang chuẩn bị in
            document.body.classList.add('preparing-to-print');
        }
    }
    
    // Xử lý sau khi in xong
    window.addEventListener('afterprint', function() {
        // Xóa các phần tử in tạm thời
        document.querySelectorAll('.print-only').forEach(el => el.remove());
        document.body.classList.remove('preparing-to-print', 'printing');
    });
});

function showLoadingMessage(event) {
    // Hiển thị thông báo loading trước khi chuyển trang
    if (!confirm('Đang tải trang đánh giá, quá trình này có thể mất một chút thời gian. Bạn có muốn tiếp tục?')) {
        event.preventDefault();
    }
}
</script>

<style>
/* Print styles */
@media print {
    @page {
        size: A4;
        margin: 10mm;
    }
    
    body {
        font-family: Arial, sans-serif;
        font-size: 12pt;
        line-height: 1.5;
        background: white !important;
        color: black !important;
    }
    
    header, footer, .navbar, .order-actions, .btn:not(.print-btn), 
    .history-timeline::before, .history-dot {
        display: none !important;
    }
    
    .container {
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    
    .order-card {
        break-inside: avoid;
        page-break-inside: avoid;
        box-shadow: none !important;
        border: 1px solid #ddd !important;
        margin-bottom: 15mm !important;
    }
    
    .order-header {
        break-after: avoid;
        page-break-after: avoid;
    }
    
    .col-lg-8, .col-lg-4 {
        width: 100% !important;
        flex: 0 0 100% !important;
        max-width: 100% !important;
        float: none !important;
    }
    
    .table-responsive {
        overflow: visible !important;
    }
    
    .history-item {
        padding-left: 0;
    }
    
    .order-detail-container {
        padding: 0 !important;
    }
    
    /* Header và footer in */
    .print-header {
        display: flex !important;
        justify-content: space-between;
        align-items: center;
        border-bottom: 2px solid #3f51b5;
        padding-bottom: 10mm;
        margin-bottom: 10mm;
    }
    
    .print-logo {
        display: flex;
        align-items: center;
    }
    
    .print-logo img {
        max-height: 50px;
        margin-right: 10px;
    }
    
    .print-logo h2 {
        font-size: 24pt;
        margin: 0;
        color: #3f51b5;
    }
    
    .print-contact p {
        margin: 0;
        font-size: 10pt;
        text-align: right;
    }
    
    .print-footer {
        display: flex !important;
        flex-direction: column;
        align-items: center;
        border-top: 1px solid #ddd;
        padding-top: 5mm;
        margin-top: 10mm;
        font-size: 10pt;
        text-align: center;
    }
    
    .print-footer p {
        margin: 2mm 0;
    }
    
    /* Mã QR cho đơn hàng (thêm nếu cần) */
    .order-qr-code {
        display: block !important;
        text-align: center;
        margin: 5mm 0;
    }
    
    /* Chữ ký điện tử (nếu có) */
    .digital-signature {
        display: block !important;
        margin-top: 10mm;
        text-align: right;
    }
}

/* Ẩn các phần tử chỉ dành cho in khi không ở chế độ in */
.print-only {
    display: none;
}

body.preparing-to-print .order-card:not(.order-progress) {
    page-break-inside: avoid;
}

body.printing {
    background-color: white !important;
}
</style>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?> 