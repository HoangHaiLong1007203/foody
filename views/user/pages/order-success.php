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
                <div class="order-detail">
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
                    
                    <!-- Nav tabs cho nhiều ngân hàng -->
                    <ul class="nav nav-tabs mb-3" id="bankTabs" role="tablist">
                        <?php foreach ($allBanks as $index => $bank): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo ($index === 0) ? 'active' : ''; ?>" 
                                    id="bank-tab-<?php echo $bank['account_id']; ?>" 
                                    data-bs-toggle="tab" 
                                    data-bs-target="#bank-content-<?php echo $bank['account_id']; ?>" 
                                    type="button" role="tab" 
                                    aria-selected="<?php echo ($index === 0) ? 'true' : 'false'; ?>">
                                <?php echo htmlspecialchars($bank['bank_name']); ?>
                            </button>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    
                    <!-- Tab panes -->
                    <div class="tab-content">
                        <?php foreach ($allBanks as $index => $bank): ?>
                        <div class="tab-pane fade <?php echo ($index === 0) ? 'show active' : ''; ?>" 
                             id="bank-content-<?php echo $bank['account_id']; ?>" 
                             role="tabpanel">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <div class="alert alert-info">
                                        <p class="mb-1"><strong>Vui lòng chuyển khoản theo thông tin sau:</strong></p>
                                        <p class="mb-1">Ngân hàng: <strong><?php echo htmlspecialchars($bank['bank_name']); ?></strong></p>
                                        <p class="mb-1">Chủ tài khoản: <strong><?php echo htmlspecialchars($bank['account_holder']); ?></strong></p>
                                        <p class="mb-1">Số tài khoản: <strong><?php echo htmlspecialchars($bank['account_number']); ?></strong></p>
                                        <?php if (!empty($bank['branch'])): ?>
                                        <p class="mb-1">Chi nhánh: <strong><?php echo htmlspecialchars($bank['branch']); ?></strong></p>
                                        <?php endif; ?>
                                        <p class="mb-1">Nội dung chuyển khoản: <strong><?php echo htmlspecialchars($order['order_code']); ?></strong></p>
                                        <p class="mb-0">Số tiền cần chuyển: <strong><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</strong></p>
                                    </div>
                                </div>
                                <div class="col-md-6 text-center">
                                    <?php if (!empty($bank['qr_image'])): ?>
                                    <div class="qr-code-container">
                                        <img src="<?php echo htmlspecialchars($bank['qr_image']); ?>" alt="QR Code" class="img-fluid" style="max-width: 200px;">
                                        <p class="mt-2">Quét mã QR để thanh toán nhanh</p>
                                    </div>
                                    <?php else: ?>
                                    <div class="alert alert-warning">
                                        <i class="bx bx-info-circle"></i> QR code đang được cập nhật
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="mt-4">
                        <?php if ($existingConfirmation): ?>
                            <div class="alert alert-<?php echo ($existingConfirmation['status'] == 'approved' ? 'success' : ($existingConfirmation['status'] == 'rejected' ? 'danger' : 'info')); ?>">
                                <h5>Trạng thái xác nhận thanh toán</h5>
                                <?php if ($existingConfirmation['status'] == 'pending'): ?>
                                    <p><i class="bx bx-time"></i> Đã gửi xác nhận thanh toán. Vui lòng chờ quản trị viên kiểm tra.</p>
                                <?php elseif ($existingConfirmation['status'] == 'approved'): ?>
                                    <p><i class="bx bx-check"></i> Thanh toán đã được xác nhận. Đơn hàng của bạn đang được xử lý.</p>
                                <?php else: ?>
                                    <p><i class="bx bx-x"></i> Thanh toán bị từ chối. Lý do: <?php echo htmlspecialchars($existingConfirmation['admin_note']); ?></p>
                                    <p>Vui lòng gửi lại xác nhận thanh toán với thông tin chính xác.</p>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($existingConfirmation['status'] == 'rejected'): ?>
                            <button class="btn btn-primary mt-3" data-bs-toggle="collapse" data-bs-target="#confirmationForm">
                                Gửi lại xác nhận thanh toán
                            </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#confirmationForm">
                                Xác nhận đã thanh toán
                            </button>
                        <?php endif; ?>
                        
                        <div class="collapse <?php echo (!$existingConfirmation || $existingConfirmation['status'] == 'rejected') ? 'mt-3' : ''; ?>" id="confirmationForm">
                            <div class="card card-body">
                                <h5 class="card-title">Xác nhận thanh toán chuyển khoản</h5>
                                <form action="/api/payment-confirmation.php" method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="order_id" value="<?php echo $orderId; ?>">
                                    
                                    <div class="mb-3">
                                        <label for="transfer_amount" class="form-label">Số tiền đã chuyển:</label>
                                        <input type="number" class="form-control" id="transfer_amount" name="transfer_amount" value="<?php echo $order['total']; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="transfer_date" class="form-label">Ngày chuyển khoản:</label>
                                        <input type="datetime-local" class="form-control" id="transfer_date" name="transfer_date" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="bank_account" class="form-label">Từ tài khoản/ngân hàng:</label>
                                        <input type="text" class="form-control" id="bank_account" name="bank_account" placeholder="VD: Nguyễn Văn A - Vietcombank" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="receipt_image" class="form-label">Hình ảnh biên lai/chứng từ thanh toán:</label>
                                        <input type="file" class="form-control" id="receipt_image" name="receipt_image" accept="image/*" required>
                                        <div class="form-text">Vui lòng tải lên hình ảnh rõ ràng để chúng tôi dễ dàng xác minh</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="note" class="form-label">Ghi chú (nếu có):</label>
                                        <textarea class="form-control" id="note" name="note" rows="2"></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-success">Gửi xác nhận thanh toán</button>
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

<?php
// Xóa thông tin thanh toán khỏi session sau khi đã hiển thị
unset($_SESSION['payment_result']);

include_once __DIR__ . '/../layouts/footer.php';
?>