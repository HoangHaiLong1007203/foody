<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

// Kiểm tra dữ liệu POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['order_id']) || !isset($_POST['cancel_reason'])) {
    header("Location: /views/user/pages/orders.php");
    exit;
}

$orderId = (int)$_POST['order_id'];
$userId = $_SESSION['user_id'];
$cancelReason = trim($_POST['cancel_reason']);
$otherReason = isset($_POST['other_reason']) ? trim($_POST['other_reason']) : '';

// Tạo ghi chú hủy đơn
$cancellationNote = $cancelReason;
if ($cancelReason === 'other' && !empty($otherReason)) {
    $cancellationNote = $otherReason;
} else {
    // Chuyển mã lý do thành văn bản có ý nghĩa
    $reasonTexts = [
        'changed_mind' => 'Khách hàng đổi ý, không muốn mua nữa',
        'found_better_price' => 'Khách hàng tìm thấy sản phẩm giá tốt hơn',
        'wrong_order' => 'Khách hàng đặt nhầm sản phẩm',
        'shipping_too_long' => 'Thời gian giao hàng quá lâu',
        'payment_issues' => 'Vấn đề về thanh toán'
    ];
    
    $cancellationNote = $reasonTexts[$cancelReason] ?? $cancelReason;
}

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Kiểm tra đơn hàng tồn tại và thuộc về người dùng
    $stmt = $pdo->prepare("
        SELECT * FROM Orders 
        WHERE order_id = ? AND user_id = ?
    ");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        $_SESSION['error_message'] = "Đơn hàng không tồn tại hoặc không thuộc về bạn";
        header("Location: /views/user/pages/orders.php");
        exit;
    }
    
    // Kiểm tra trạng thái đơn hàng có thể hủy không
    $cancellableStatuses = ['pending', 'confirmed'];
    if (!in_array($order['status'], $cancellableStatuses)) {
        $_SESSION['error_message'] = "Đơn hàng không thể hủy ở trạng thái hiện tại";
        header("Location: /views/user/pages/order-detail.php?id=" . $orderId);
        exit;
    }
    
    // Bắt đầu transaction
    $pdo->beginTransaction();
    
    // Cập nhật trạng thái đơn hàng thành "cancelled"
    $stmt = $pdo->prepare("
        UPDATE Orders
        SET status = 'cancelled', updated_at = NOW()
        WHERE order_id = ?
    ");
    $stmt->execute([$orderId]);
    
    // Thêm vào lịch sử đơn hàng nếu có bảng lịch sử
    $hasOrderHistory = $pdo->query("SHOW TABLES LIKE 'Order_History'")->rowCount() > 0;
    
    if ($hasOrderHistory) {
        $stmt = $pdo->prepare("
            INSERT INTO Order_History (order_id, user_id, status, note, created_at)
            VALUES (?, ?, 'cancelled', ?, NOW())
        ");
        $stmt->execute([$orderId, $userId, $cancellationNote]);
    }
    
    // Khôi phục lại tồn kho sản phẩm
    $stmt = $pdo->prepare("
        SELECT product_id, variant_id, quantity 
        FROM Order_Items 
        WHERE order_id = ?
    ");
    $stmt->execute([$orderId]);
    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($orderItems as $item) {
        if ($item['variant_id']) {
            // Cập nhật tồn kho biến thể
            $stmt = $pdo->prepare("
                UPDATE Product_Variants
                SET stock = stock + ?
                WHERE variant_id = ?
            ");
            $stmt->execute([$item['quantity'], $item['variant_id']]);
        } else {
            // Cập nhật tồn kho sản phẩm
            $stmt = $pdo->prepare("
                UPDATE Products
                SET stock = stock + ?
                WHERE product_id = ?
            ");
            $stmt->execute([$item['quantity'], $item['product_id']]);
        }
    }
    
    // Xử lý hoàn tiền (nếu đã thanh toán)
    if ($order['payment_status'] === 'paid') {
        $stmt = $pdo->prepare("
            UPDATE Orders
            SET payment_status = 'refunded'
            WHERE order_id = ?
        ");
        $stmt->execute([$orderId]);
        
        // Ghi lại lịch sử thanh toán nếu cần
        // (Phần này cần phát triển thêm theo logic nghiệp vụ cụ thể)
    }
    
    // Commit transaction
    $pdo->commit();
    
    // Thông báo thành công
    $_SESSION['success_message'] = "Đơn hàng #" . $order['order_code'] . " đã được hủy thành công";
    header("Location: /views/user/pages/orders.php");
    exit;
    
} catch (PDOException $e) {
    // Rollback transaction nếu có lỗi
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    
    $_SESSION['error_message'] = "Đã xảy ra lỗi khi hủy đơn hàng: " . $e->getMessage();
    header("Location: /views/user/pages/order-detail.php?id=" . $orderId);
    exit;
}
?> 