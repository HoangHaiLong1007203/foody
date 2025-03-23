<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Bạn cần đăng nhập để thực hiện chức năng này']);
    exit;
}

try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    
    // Kiểm tra method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Phương thức không hợp lệ');
    }
    
    // Kiểm tra dữ liệu đầu vào
    $orderId = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
    $transferAmount = isset($_POST['transfer_amount']) ? floatval($_POST['transfer_amount']) : 0;
    $transferDate = isset($_POST['transfer_date']) ? $_POST['transfer_date'] : '';
    $bankAccount = isset($_POST['bank_account']) ? trim($_POST['bank_account']) : '';
    $note = isset($_POST['note']) ? trim($_POST['note']) : '';
    
    if ($orderId <= 0 || $transferAmount <= 0 || empty($transferDate) || empty($bankAccount)) {
        throw new Exception('Vui lòng điền đầy đủ thông tin bắt buộc');
    }
    
    // Kiểm tra quyền truy cập đơn hàng
    $stmt = $pdo->prepare("SELECT * FROM Orders WHERE order_id = ? AND user_id = ?");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Đơn hàng không tồn tại hoặc bạn không có quyền truy cập');
    }
    
    // Kiểm tra phương thức thanh toán
    if ($order['payment_method'] != 'bank_transfer') {
        throw new Exception('Đơn hàng này không sử dụng phương thức thanh toán chuyển khoản');
    }
    
    // Kiểm tra ảnh biên lai
    if (!isset($_FILES['receipt_image']) || $_FILES['receipt_image']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Vui lòng tải lên hình ảnh biên lai thanh toán');
    }
    
    // Xử lý upload ảnh
    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/receipts/';
    
    // Tạo thư mục nếu chưa tồn tại
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileExtension = pathinfo($_FILES['receipt_image']['name'], PATHINFO_EXTENSION);
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (!in_array(strtolower($fileExtension), $allowedTypes)) {
        throw new Exception('Chỉ chấp nhận file ảnh có định dạng JPG, JPEG, PNG, GIF hoặc WEBP');
    }
    
    // Đổi tên file để tránh trùng lặp
    $newFileName = 'receipt_' . $orderId . '_' . time() . '.' . $fileExtension;
    $uploadPath = $uploadDir . $newFileName;
    $relativeFilePath = '/uploads/receipts/' . $newFileName;
    
    // Di chuyển file tạm thời đến thư mục đích
    if (!move_uploaded_file($_FILES['receipt_image']['tmp_name'], $uploadPath)) {
        throw new Exception('Có lỗi xảy ra khi tải lên file. Vui lòng thử lại');
    }
    
    // Bắt đầu transaction
    $pdo->beginTransaction();
    
    // Lưu thông tin xác nhận chuyển khoản
    $stmt = $pdo->prepare("
        INSERT INTO Bank_Transfer_Confirmations (
            order_id, user_id, transfer_amount, transfer_date, bank_account, receipt_image, note, status
        ) VALUES (
            :order_id, :user_id, :transfer_amount, :transfer_date, :bank_account, :receipt_image, :note, 'pending'
        )
    ");
    
    $stmt->execute([
        ':order_id' => $orderId,
        ':user_id' => $_SESSION['user_id'],
        ':transfer_amount' => $transferAmount,
        ':transfer_date' => $transferDate,
        ':bank_account' => $bankAccount,
        ':receipt_image' => $relativeFilePath,
        ':note' => $note
    ]);
    
    // Cập nhật lịch sử đơn hàng
    $stmt = $pdo->prepare("
        INSERT INTO Order_History (
            order_id, user_id, status, note
        ) VALUES (
            :order_id, :user_id, 'payment_confirmation_submitted', 'Khách hàng đã gửi xác nhận thanh toán chuyển khoản'
        )
    ");
    
    $stmt->execute([
        ':order_id' => $orderId,
        ':user_id' => $_SESSION['user_id']
    ]);
    
    // Commit transaction
    $pdo->commit();
    
    // Chuyển hướng về trang chi tiết đơn hàng với thông báo thành công
    $_SESSION['success_message'] = 'Bạn đã gửi xác nhận thanh toán thành công. Chúng tôi sẽ kiểm tra và cập nhật trạng thái đơn hàng sớm nhất có thể.';
    header('Location: /views/user/pages/order-success.php?order_id=' . $orderId);
    exit;
    
} catch (Exception $e) {
    // Rollback transaction nếu có lỗi
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Xóa file đã upload nếu có lỗi
    if (isset($uploadPath) && file_exists($uploadPath)) {
        unlink($uploadPath);
    }
    
    $_SESSION['error_message'] = $e->getMessage();
    header('Location: /views/user/pages/order-success.php?order_id=' . $orderId);
    exit;
} 