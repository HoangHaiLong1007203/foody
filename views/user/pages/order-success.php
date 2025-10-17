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
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    header("Location: /views/user/pages/orders.php");
    exit;
}

$orderId = (int)$_GET['order_id'];
$userId = $_SESSION['user_id'];

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Lấy thông tin đơn hàng
    $stmt = $pdo->prepare("
        SELECT o.*, u.email as user_email, CONCAT(u.first_name, ' ', u.last_name) as user_name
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
    
    // Lấy thông tin ngân hàng từ bảng Shop_Bank_Accounts
    $bankStmt = $pdo->prepare("
        SELECT * FROM Shop_Bank_Accounts 
        WHERE status = 'active' AND is_default = 1 
        LIMIT 1
    ");
    $bankStmt->execute();
    $bankAccount = $bankStmt->fetch(PDO::FETCH_ASSOC);
    
    // Nếu không tìm thấy tài khoản mặc định, lấy tài khoản đầu tiên có trạng thái active
    if (!$bankAccount) {
        $bankStmt = $pdo->prepare("
            SELECT * FROM Shop_Bank_Accounts 
            WHERE status = 'active' 
            LIMIT 1
        ");
        $bankStmt->execute();
        $bankAccount = $bankStmt->fetch(PDO::FETCH_ASSOC);
    }
     
    // Tạo cấu trúc tương thích với code hiện tại
    $bankConfig = [
        'bank_name' => $bankAccount ? $bankAccount['bank_name'] : 'MBBank',
        'account_number' => $bankAccount ? $bankAccount['account_number'] : '0385496190',
        'account_name' => $bankAccount ? $bankAccount['account_holder'] : 'HOANG HAI LONG',
        'bank_branch' => $bankAccount ? $bankAccount['branch'] : 'Chi nhánh Yên Phong, Bắc Ninh',
        'qr_code' => $bankAccount && !empty($bankAccount['qr_image']) ? $bankAccount['qr_image'] : ''
    ];
    
    // Kiểm tra xem có phải đơn hàng thanh toán chuyển khoản không
    if ($order['payment_method'] != 'bank_transfer') {
        // Nếu không phải, chuyển hướng đến trang chi tiết đơn hàng
        header("Location: /views/user/pages/order-detail.php?id=" . $orderId);
        exit;
    }
    
    // Lấy thông tin về đơn hàng đã được thanh toán chưa
    $isPaymentConfirmed = $order['payment_status'] === 'paid';
    
    // Kiểm tra xem khách hàng đã có xác nhận chuyển khoản trước đó hay chưa
    $checkConfirmStmt = $pdo->prepare("
        SELECT * FROM Bank_Transfer_Confirmations
        WHERE order_id = ? AND user_id = ?
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $checkConfirmStmt->execute([$orderId, $userId]);
    $existingConfirmation = $checkConfirmStmt->fetch(PDO::FETCH_ASSOC);
    
    // Biến để kiểm soát form và thông báo
    $paymentConfirmed = false;
    $errorMessage = '';
    $successMessage = '';
    
    // Xử lý khi người dùng gửi form xác nhận thanh toán
    if (isset($_POST['confirm_payment']) && !$isPaymentConfirmed) {
        $transferAmount = isset($_POST['transfer_amount']) ? (float)$_POST['transfer_amount'] : 0;
        $transferDate = isset($_POST['transfer_date']) ? $_POST['transfer_date'] : null;
        $transferBank = isset($_POST['transfer_bank']) ? trim($_POST['transfer_bank']) : '';
        $transferNote = isset($_POST['transfer_note']) ? trim($_POST['transfer_note']) : '';
        
        // Kiểm tra thông tin
        $errors = [];
        if ($transferAmount <= 0 || $transferAmount != $order['total']) {
            $errors[] = "Số tiền chuyển khoản phải bằng tổng đơn hàng";
        }
        
        if (empty($transferDate)) {
            $errors[] = "Vui lòng chọn ngày chuyển khoản";
        } else {
            // Chuyển định dạng ngày
            $transferDateTime = date('Y-m-d H:i:s', strtotime($transferDate));
        }
        
        if (empty($transferBank)) {
            $errors[] = "Vui lòng nhập thông tin ngân hàng của bạn";
        }
        
        // Xử lý upload biên lai (nếu có)
        $receiptImage = '';
        if (isset($_FILES['receipt_image']) && $_FILES['receipt_image']['error'] == 0) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            $maxFileSize = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($_FILES['receipt_image']['type'], $allowedTypes)) {
                $errors[] = "Chỉ chấp nhận file ảnh định dạng JPG, JPEG hoặc PNG";
            }
            
            if ($_FILES['receipt_image']['size'] > $maxFileSize) {
                $errors[] = "Kích thước file không được vượt quá 5MB";
            }
            
            if (empty($errors)) {
                $uploadDir = __DIR__ . '/../../../uploads/receipts/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $fileName = time() . '_' . $orderId . '_' . basename($_FILES['receipt_image']['name']);
                $filePath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['receipt_image']['tmp_name'], $filePath)) {
                    $receiptImage = '/uploads/receipts/' . $fileName;
                } else {
                    $errors[] = "Có lỗi khi tải lên biên lai chuyển khoản";
                }
            }
        }
        
        // Nếu không có lỗi, thực hiện lưu thông tin
        if (empty($errors)) {
            try {
                // Bắt đầu transaction
                $pdo->beginTransaction();
                
                // Thêm xác nhận chuyển khoản vào bảng Bank_Transfer_Confirmations
                $confirmStmt = $pdo->prepare("
                    INSERT INTO Bank_Transfer_Confirmations (
                        order_id, user_id, transfer_amount, bank_account, 
                        transfer_date, receipt_image, note, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                ");
                $confirmStmt->execute([
                    $orderId,
                    $userId,
                    $transferAmount,
                    $transferBank,
                    $transferDateTime,
                    $receiptImage,
                    $transferNote
                ]);
                
                // Cập nhật trạng thái thanh toán trong bảng Orders
                $stmt = $pdo->prepare("
                    UPDATE Orders 
                    SET payment_status = 'pending_confirmation', updated_at = NOW() 
                    WHERE order_id = ? AND user_id = ?
                ");
                $stmt->execute([$orderId, $userId]);
                
                // Thêm vào lịch sử đơn hàng
                $stmt = $pdo->prepare("
                    INSERT INTO Order_History (order_id, user_id, status, note)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $orderId, 
                    $userId, 
                    'pending', 
                    'Khách hàng đã xác nhận thanh toán chuyển khoản, đang chờ xác minh'
                ]);
                
                // Thêm thông tin giao dịch
                $stmt = $pdo->prepare("
                    INSERT INTO Payment_Transactions (
                        order_id, user_id, provider, amount, currency, status, 
                        payment_method, response_message, transaction_date
                    ) VALUES (?, ?, 'manual', ?, 'VND', 'pending_confirmation', 'bank_transfer', ?, ?)
                ");
                $stmt->execute([
                    $orderId,
                    $userId,
                    $transferAmount,
                    'Khách hàng xác nhận đã chuyển khoản: ' . $transferBank,
                    $transferDateTime
                ]);
                
                // Commit transaction
                $pdo->commit();
                
                $paymentConfirmed = true;
                $successMessage = "Bạn đã xác nhận thanh toán thành công! Chúng tôi sẽ kiểm tra và cập nhật trong thời gian sớm nhất.";
                
                // Tải lại thông tin đơn hàng và xác nhận
                $stmt = $pdo->prepare("
                    SELECT o.*, u.email as user_email, CONCAT(u.first_name, ' ', u.last_name) as user_name
                    FROM Orders o
                    JOIN Users u ON o.user_id = u.user_id
                    WHERE o.order_id = ? AND o.user_id = ?
                ");
                $stmt->execute([$orderId, $userId]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $checkConfirmStmt->execute([$orderId, $userId]);
                $existingConfirmation = $checkConfirmStmt->fetch(PDO::FETCH_ASSOC);
                
                $isPaymentConfirmed = $order['payment_status'] === 'paid' || $order['payment_status'] === 'pending_confirmation';
                
            } catch (Exception $e) {
                // Rollback transaction nếu có lỗi
                $pdo->rollBack();
                $errorMessage = "Có lỗi xảy ra khi xác nhận thanh toán: " . $e->getMessage();
            }
        } else {
            // Nếu có lỗi validation, hiển thị thông báo
            $errorMessage = implode("<br>", $errors);
        }
    }
    
    // Sau khi lấy thông tin đơn hàng thành công

    // Gửi email cảm ơn nếu đơn hàng đã hoàn tất
    if ($order['status'] === 'completed' && !isset($_SESSION['thank_you_email_sent_' . $orderId])) {
        require_once __DIR__ . '/../../../utils/email_templates.php';
        require_once __DIR__ . '/../../../utils/mail_helper.php';
        
        $emailTemplate = getThankYouEmailTemplate($order['shipping_email'], $order['shipping_name'], $order['order_code']);
        $emailSent = sendEmail($order['shipping_email'], $emailTemplate['subject'], $emailTemplate['message']);
        
        if ($emailSent) {
            $_SESSION['thank_you_email_sent_' . $orderId] = true;
        }
    }

} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = "Xác nhận thanh toán đơn hàng #" . $order['order_code'];
$pageMetaDescription = "Xác nhận thanh toán cho đơn hàng #" . $order['order_code'];

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';

// Hàm định dạng trạng thái thanh toán
function getPaymentStatusInfo($status) {
    $statusList = [
        'pending' => [
            'text' => 'Chờ thanh toán',
            'color' => 'warning',
            'icon' => 'bx-time'
        ],
        'pending_confirmation' => [
            'text' => 'Đã thanh toán, chờ xác nhận',
            'color' => 'info',
            'icon' => 'bx-check'
        ],
        'paid' => [
            'text' => 'Đã thanh toán',
            'color' => 'success',
            'icon' => 'bx-check-double'
        ],
        'failed' => [
            'text' => 'Thanh toán thất bại',
            'color' => 'danger',
            'icon' => 'bx-x-circle'
        ],
        'refunded' => [
            'text' => 'Đã hoàn tiền',
            'color' => 'secondary',
            'icon' => 'bx-revision'
        ]
    ];
    
    return $statusList[$status] ?? $statusList['pending'];
}

$paymentStatus = getPaymentStatusInfo($order['payment_status']);

// Hàm gửi email thông báo trạng thái đơn hàng
function sendOrderStatusEmail($email, $orderId, $orderCode, $status, $note = '') {
    require_once __DIR__ . '/../../../utils/email_templates.php';
    require_once __DIR__ . '/../../../utils/mail_helper.php';

    $emailTemplate = getOrderStatusEmailTemplate($email, $orderId, $orderCode, $status, $note);
    return sendEmail($email, $emailTemplate['subject'], $emailTemplate['message']);
}


?>

<!-- Giữ nguyên phần style đã có -->

<main>
    <div class="payment-container">
        <!-- QR Success Message -->
        <div id="qr-success-message" class="alert alert-success" style="display: none;">
            <i class="bx bx-check-circle me-2"></i> Thành công
        </div>

        <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger">
            <i class="bx bx-error-circle me-2"></i> <?php echo $errorMessage; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($successMessage)): ?>
        <div class="alert alert-success">
            <i class="bx bx-check-circle me-2"></i> <?php echo $successMessage; ?>
        </div>
        <?php endif; ?>
        
        <div class="payment-card">
            <div class="payment-header">
                <h1 class="payment-title">Thanh toán đơn hàng #<?php echo htmlspecialchars($order['order_code']); ?></h1>
                <p class="payment-subtitle">Vui lòng hoàn tất thanh toán để đơn hàng được xử lý</p>
            </div>
            
            <div class="payment-body">
                <div class="payment-status status-<?php echo $paymentStatus['color']; ?>">
                    <div class="status-icon">
                        <i class='bx <?php echo $paymentStatus['icon']; ?>'></i>
                    </div>
                    <h2 class="status-text"><?php echo $paymentStatus['text']; ?></h2>
                    <?php if ($order['payment_status'] == 'pending'): ?>
                    <p class="status-description">Vui lòng thanh toán theo thông tin bên dưới để hoàn tất đơn hàng</p>
                    <?php elseif ($order['payment_status'] == 'pending_confirmation'): ?>
                    <p class="status-description">Chúng tôi đang xác minh giao dịch của bạn. Vui lòng đợi trong ít phút.</p>
                    <?php elseif ($order['payment_status'] == 'paid'): ?>
                    <p class="status-description">Đơn hàng của bạn đã được thanh toán thành công và đang được xử lý</p>
                    <?php endif; ?>
                </div>
                
                <?php if ($order['payment_status'] == 'pending'): ?>

                <div class="payment-info">
                    <div class="bank-details">
                        <h3 class="bank-title">
                            <i class='bx bx-credit-card'></i> Thông tin chuyển khoản
                        </h3>
                        
                        <?php if ($bankAccount): ?>
                        <div class="bank-card">
                            <div class="bank-logo">
                                <?php if (!empty($bankAccount['bank_logo'])): ?>
                                <img src="<?php echo htmlspecialchars($bankAccount['bank_logo']); ?>" alt="<?php echo htmlspecialchars($bankAccount['bank_name']); ?>" class="bank-logo-img">
                                <?php else: ?>
                                <div class="bank-logo-placeholder">
                                    <i class='bx bxs-bank'></i>
                                </div>
                                <?php endif; ?>
                                <span class="bank-name-badge"><?php echo htmlspecialchars($bankAccount['bank_name']); ?></span>
                            </div>
                            
                            <div class="bank-account-number">
                                <span class="label">Số tài khoản</span>
                                <div class="value-container">
                                    <span class="value"><?php echo htmlspecialchars($bankAccount['account_number']); ?></span>
                                    <button class="copy-btn" data-copy="<?php echo htmlspecialchars($bankAccount['account_number']); ?>" title="Sao chép">
                                        <i class='bx bx-copy'></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="bank-account-name">
                                <span class="label">Tên tài khoản</span>
                                <div class="value-container">
                                    <span class="value"><?php echo htmlspecialchars($bankAccount['account_holder']); ?></span>
                                    <button class="copy-btn" data-copy="<?php echo htmlspecialchars($bankAccount['account_holder']); ?>" title="Sao chép">
                                        <i class='bx bx-copy'></i>
                                    </button>
                                </div>
                            </div>
                            
                            <?php if (!empty($bankAccount['branch'])): ?>
                            <div class="bank-branch">
                                <span class="label">Chi nhánh</span>
                                <div class="value-container">
                                    <span class="value"><?php echo htmlspecialchars($bankAccount['branch']); ?></span>
                                    <button class="copy-btn" data-copy="<?php echo htmlspecialchars($bankAccount['branch']); ?>" title="Sao chép">
                                        <i class='bx bx-copy'></i>
                                    </button>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="bank-transfer-content">
                                <span class="label">Nội dung chuyển khoản</span>
                                <div class="value-container">
                                    <span class="value highlight-content"><?php echo htmlspecialchars($order['order_code']); ?></span>
                                    <button class="copy-btn" data-copy="<?php echo htmlspecialchars($order['order_code']); ?>" title="Sao chép">
                                        <i class='bx bx-copy'></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="bank-transfer-amount">
                                <span class="label">Số tiền cần chuyển</span>
                                <div class="value-container">
                                    <span class="value highlight-amount"><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</span>
                                    <button class="copy-btn" data-copy="<?php echo $order['total']; ?>" title="Sao chép">
                                        <i class='bx bx-copy'></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="qr-code-container">
                            <div class="qr-header">
                                <i class='bx bx-qr-scan'></i>
                                <span>Quét mã QR để thanh toán nhanh</span>
                            </div>
                            <div class="qr-image">
                                <div id="qr-container" data-bank-name="<?php echo htmlspecialchars($bankAccount ? $bankAccount['bank_name'] : 'MBBank'); ?>" data-account-number="<?php echo htmlspecialchars($bankAccount ? $bankAccount['account_number'] : '0385496190'); ?>" data-account-name="<?php echo htmlspecialchars($bankAccount ? $bankAccount['account_holder'] : 'HOANG HAI LONG'); ?>" data-amount="<?php echo $order['total']; ?>" data-order-code="<?php echo htmlspecialchars($order['order_code']); ?>">
                                    <?php if ($bankAccount && !empty($bankAccount['qr_image'])): ?>
                                    <!-- Hiển thị QR từ database trước -->
                                    <img src="<?php echo htmlspecialchars($bankAccount['qr_image']); ?>" alt="QR Code thanh toán" class="qr-img" style="max-width: 200px; height: auto;">
                                    <?php else: ?>
                                    <!-- Loading khi chưa có QR từ database -->
                                    <div id="qr-loading" class="qr-loading">
                                        <i class='bx bx-loader-alt bx-spin'></i>
                                        <span>Đang tải mã QR...</span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="qr-instructions">
                                <p>Sử dụng chức năng quét mã QR trong ứng dụng ngân hàng để thanh toán nhanh chóng và chính xác.</p>
                            </div>
                        </div>
                        
                        <?php else: ?>
                        <!-- Hiển thị thông tin ngân hàng mặc định nếu không tìm thấy trong database -->
                        <div class="bank-card">
                            <div class="bank-logo">
                                <div class="bank-logo-placeholder">
                                    <i class='bx bxs-bank'></i>
                                </div>
                                <span class="bank-name-badge">MBBank</span>
                            </div>

                            <div class="bank-account-number">
                                <span class="label">Số tài khoản</span>
                                <div class="value-container">
                                    <span class="value">0385496190</span>
                                    <button class="copy-btn" data-copy="0385496190" title="Sao chép">
                                        <i class='bx bx-copy'></i>
                                    </button>
                                </div>
                            </div>

                            <div class="bank-account-name">
                                <span class="label">Tên tài khoản</span>
                                <div class="value-container">
                                    <span class="value">HOANG HAI LONG</span>
                                    <button class="copy-btn" data-copy="HOANG HAI LONG" title="Sao chép">
                                        <i class='bx bx-copy'></i>
                                    </button>
                                </div>
                            </div>

                            <div class="bank-branch">
                                <span class="label">Chi nhánh</span>
                                <div class="value-container">
                                    <span class="value">Chi nhánh Yên Phong, Bắc Ninh</span>
                                    <button class="copy-btn" data-copy="Chi nhánh Yên Phong, Bắc Ninh" title="Sao chép">
                                        <i class='bx bx-copy'></i>
                                    </button>
                                </div>
                            </div>

                            <div class="bank-transfer-content">
                                <span class="label">Nội dung chuyển khoản</span>
                                <div class="value-container">
                                    <span class="value highlight-content"><?php echo htmlspecialchars($order['order_code']); ?></span>
                                    <button class="copy-btn" data-copy="<?php echo htmlspecialchars($order['order_code']); ?>" title="Sao chép">
                                        <i class='bx bx-copy'></i>
                                    </button>
                                </div>
                            </div>

                            <div class="bank-transfer-amount">
                                <span class="label">Số tiền cần chuyển</span>
                                <div class="value-container">
                                    <span class="value highlight-amount"><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</span>
                                    <button class="copy-btn" data-copy="<?php echo $order['total']; ?>" title="Sao chép">
                                        <i class='bx bx-copy'></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="qr-code-container">
                            <div class="qr-header">
                                <i class='bx bx-qr-scan'></i>
                                <span>Quét mã QR để thanh toán nhanh</span>
                            </div>
                            <div class="qr-image">
                                <div id="qr-container">
                                    <!-- QR code will be loaded here -->
                                </div>
                            </div>
                            <div class="qr-instructions">
                                <p>Sử dụng chức năng quét mã QR trong ứng dụng ngân hàng để thanh toán nhanh chóng và chính xác.</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="order-details">
                        <h3 class="order-title">
                            <i class='bx bx-receipt'></i> Thông tin đơn hàng
                        </h3>
                        
                        <div class="order-item">
                            <div class="order-label">Mã đơn hàng</div>
                            <div class="order-value">#<?php echo htmlspecialchars($order['order_code']); ?></div>
                        </div>
                        
                        <div class="order-item">
                            <div class="order-label">Ngày đặt hàng</div>
                            <div class="order-value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
                        </div>
                        
                        <div class="order-item">
                            <div class="order-label">Khách hàng</div>
                            <div class="order-value"><?php echo htmlspecialchars($order['user_name']); ?></div>
                        </div>
                        
                        <div class="order-item">
                            <div class="order-label">Phương thức thanh toán</div>
                            <div class="order-value">Chuyển khoản ngân hàng</div>
                        </div>
                        
                        <div class="order-item">
                            <div class="order-label">Tạm tính</div>
                            <div class="order-value"><?php echo number_format($order['subtotal'], 0, ',', '.'); ?>₫</div>
                        </div>
                        
                        <?php if ($order['discount_amount'] > 0): ?>
                        <div class="order-item">
                            <div class="order-label">Giảm giá</div>
                            <div class="order-value">-<?php echo number_format($order['discount_amount'], 0, ',', '.'); ?>₫</div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="order-item">
                            <div class="order-label">Phí vận chuyển</div>
                            <div class="order-value"><?php echo number_format($order['shipping_fee'], 0, ',', '.'); ?>₫</div>
                        </div>
                        
                        <div class="order-total">
                            <div class="order-total-label">Tổng thanh toán</div>
                            <div class="order-total-value"><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</div>
                        </div>
                    </div>
                </div>
                
                <div class="divider"></div>
                
                <div class="payment-instructions">
                    <h4><i class='bx bx-info-circle me-2'></i> Hướng dẫn thanh toán</h4>
                    <ol class="instruction-list">
                        <li>Thực hiện chuyển khoản theo thông tin ngân hàng ở trên</li>
                        <li>Nhập đúng nội dung chuyển khoản là: <span class="highlight"><?php echo htmlspecialchars($order['order_code']); ?></span></li>
                        <li>Số tiền chuyển khoản chính xác: <span class="highlight"><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</span></li>
                        <li>Sau khi chuyển khoản thành công, điền thông tin và nhấn nút "Tôi đã thanh toán" bên dưới</li>
                        <li>Đơn hàng của bạn sẽ được xử lý sau khi chúng tôi xác nhận thanh toán</li>
                    </ol>
                </div>
                
                <!-- Form xác nhận thanh toán nâng cao -->
                <div class="confirmation-form mt-4">
                    <h4 class="mb-3"><i class='bx bx-check-shield me-2'></i> Xác nhận thanh toán</h4>
                    
                    <form action="" method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <input type="hidden" name="confirm_payment" value="1">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="transfer_amount" class="form-label">Số tiền đã chuyển <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="transfer_amount" name="transfer_amount" 
                                           value="<?php echo $order['total']; ?>" required>
                                    <span class="input-group-text">VNĐ</span>
                                </div>
                                <div class="form-text">Vui lòng nhập đúng số tiền bạn đã chuyển khoản</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="transfer_date" class="form-label">Thời gian chuyển khoản <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" id="transfer_date" name="transfer_date" 
                                       value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="transfer_bank" class="form-label">Ngân hàng/Tài khoản chuyển tiền <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="transfer_bank" name="transfer_bank" 
                                   placeholder="VD: Vietcombank - Nguyen Van A - 1234567890" required>
                            <div class="form-text">Vui lòng nhập tên ngân hàng, tên chủ tài khoản và số tài khoản bạn đã dùng để chuyển tiền</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="receipt_image" class="form-label">Hình ảnh biên lai (không bắt buộc)</label>
                            <input type="file" class="form-control" id="receipt_image" name="receipt_image" accept="image/jpeg,image/png,image/jpg">
                            <div class="form-text">Bạn có thể tải lên hình ảnh biên lai hoặc ảnh chụp màn hình xác nhận chuyển khoản (JPG, PNG, tối đa 5MB)</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="transfer_note" class="form-label">Ghi chú (không bắt buộc)</label>
                            <textarea class="form-control" id="transfer_note" name="transfer_note" rows="3" 
                                      placeholder="Nhập thêm thông tin về giao dịch nếu cần"></textarea>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-success">
                                <i class='bx bx-check-circle me-2'></i> Tôi đã thanh toán
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
                
                <?php if ($order['payment_status'] == 'pending_confirmation' && $existingConfirmation): ?>
                <div class="divider"></div>
                
                <!-- Hiển thị thông tin xác nhận đã gửi -->
                <div class="confirmation-details">
                    <h4 class="mb-3"><i class='bx bx-receipt me-2'></i> Thông tin xác nhận thanh toán của bạn</h4>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <ul class="list-group mb-4">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Ngày gửi xác nhận:</span>
                                    <span class="fw-bold"><?php echo date('d/m/Y H:i', strtotime($existingConfirmation['created_at'])); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Số tiền đã chuyển:</span>
                                    <span class="fw-bold"><?php echo number_format($existingConfirmation['transfer_amount'], 0, ',', '.'); ?>₫</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Thời gian chuyển khoản:</span>
                                    <span class="fw-bold"><?php echo date('d/m/Y H:i', strtotime($existingConfirmation['transfer_date'])); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Từ tài khoản:</span>
                                    <span class="fw-bold"><?php echo htmlspecialchars($existingConfirmation['bank_account']); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Trạng thái:</span>
                                    <span class="badge bg-<?php echo $existingConfirmation['status'] == 'pending' ? 'warning' : ($existingConfirmation['status'] == 'approved' ? 'success' : 'danger'); ?>">
                                        <?php 
                                        if ($existingConfirmation['status'] == 'pending') {
                                            echo 'Đang chờ xác nhận';
                                        } elseif ($existingConfirmation['status'] == 'approved') {
                                            echo 'Đã xác nhận';
                                        } else {
                                            echo 'Từ chối';
                                        }
                                        ?>
                                    </span>
                                </li>
                                <?php if (!empty($existingConfirmation['note'])): ?>
                                <li class="list-group-item">
                                    <span class="text-muted">Ghi chú của bạn:</span>
                                    <p class="mt-1 mb-0"><?php echo nl2br(htmlspecialchars($existingConfirmation['note'])); ?></p>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        
                        <?php if (!empty($existingConfirmation['receipt_image'])): ?>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Biên lai đã tải lên</h5>
                                </div>
                                <div class="card-body text-center">
                                    <a href="<?php echo htmlspecialchars($existingConfirmation['receipt_image']); ?>" target="_blank" class="d-block receipt-preview">
                                        <img src="<?php echo htmlspecialchars($existingConfirmation['receipt_image']); ?>" alt="Biên lai chuyển khoản" class="img-fluid rounded" style="max-height: 300px;">
                                    </a>
                                    <a href="<?php echo htmlspecialchars($existingConfirmation['receipt_image']); ?>" target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                                        <i class='bx bx-fullscreen me-1'></i> Xem đầy đủ
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class='bx bx-info-circle me-2'></i> Xác nhận thanh toán của bạn đang được xử lý. Chúng tôi sẽ kiểm tra và cập nhật trạng thái đơn hàng trong thời gian sớm nhất.
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($order['payment_status'] == 'paid'): ?>
                <div class="divider"></div>
                
                <div class="payment-completion text-center">
                    <div class="mb-4">
                        <i class='bx bx-check-circle' style="font-size: 72px; color: var(--success-color);"></i>
                    </div>
                    <h3>Cảm ơn bạn đã đặt hàng!</h3>
                    <p>Đơn hàng của bạn đã được thanh toán thành công và đang được xử lý.</p>
                    <p>Bạn sẽ nhận được email xác nhận về đơn hàng trong thời gian sớm nhất.</p>
                </div>
                <?php endif; ?>
                
                <div class="payment-actions mt-4">
                    <?php if ($order['payment_status'] == 'pending' && !$existingConfirmation): ?>
                    <!-- Nút xác nhận thanh toán đã được thay thế bằng form ở trên -->
                    <?php endif; ?>
                    
                    <a href="/views/user/pages/order-detail.php?id=<?php echo $orderId; ?>" class="btn btn-outline">
                        <i class='bx bx-receipt'></i> Xem chi tiết đơn hàng
                    </a>
                    
                    <a href="/views/user/pages/orders.php" class="btn btn-outline">
                        <i class='bx bx-arrow-back'></i> Quay lại đơn hàng của tôi
                    </a>
                </div>
                
                <?php if ($order['payment_status'] == 'pending_confirmation'): ?>
                <div class="divider"></div>
                
                <div class="payment-note">
                    <div class="alert alert-info">
                        <i class='bx bx-info-circle me-2'></i>
                        <strong>Lưu ý:</strong> Việc xác nhận thanh toán sẽ mất từ 5-15 phút trong khung giờ 6h-23h hàng ngày.
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($order['payment_status'] == 'pending'): ?>
        <div class="payment-faq">
            <h3 class="mb-4"><i class='bx bx-help-circle me-2'></i> Câu hỏi thường gặp</h3>
            
            <div class="accordion" id="paymentFAQ">
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingOne">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">
                            Mất bao lâu để xác nhận thanh toán?
                        </button>
                    </h2>
                    <div id="collapseOne" class="accordion-collapse collapse" aria-labelledby="headingOne" data-bs-parent="#paymentFAQ">
                        <div class="accordion-body">
                            Thông thường, hệ thống sẽ xác nhận thanh toán trong vòng 5-15 phút trong giờ hành chính. Ngoài giờ hành chính, thời gian xác nhận có thể kéo dài hơn.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingTwo">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                            Tôi đã chuyển khoản nhưng chưa nhận được xác nhận?
                        </button>
                    </h2>
                    <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#paymentFAQ">
                        <div class="accordion-body">
                            Vui lòng kiểm tra lại thông tin chuyển khoản và đảm bảo đã nhập đúng nội dung chuyển khoản. Nếu bạn đã chuyển khoản đúng nhưng vẫn chưa nhận được xác nhận sau 24 giờ, vui lòng liên hệ với chúng tôi qua email hỗ trợ hoặc hotline.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingThree">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                            Tôi có thể thay đổi phương thức thanh toán không?
                        </button>
                    </h2>
                    <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#paymentFAQ">
                        <div class="accordion-body">
                            Hiện tại, bạn không thể thay đổi phương thức thanh toán sau khi đã đặt hàng. Vui lòng liên hệ với bộ phận chăm sóc khách hàng nếu bạn gặp khó khăn trong việc thanh toán.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingFour">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                            Tôi cần giữ lại biên lai chuyển khoản không?
                        </button>
                    </h2>
                    <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour" data-bs-parent="#paymentFAQ">
                        <div class="accordion-body">
                            Chúng tôi khuyến nghị bạn nên giữ lại biên lai hoặc chụp màn hình xác nhận chuyển khoản để làm bằng chứng thanh toán trong trường hợp cần thiết.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingFive">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
                            Tại sao tôi nên tải lên biên lai chuyển khoản?
                        </button>
                    </h2>
                    <div id="collapseFive" class="accordion-collapse collapse" aria-labelledby="headingFive" data-bs-parent="#paymentFAQ">
                        <div class="accordion-body">
                            Việc tải lên biên lai chuyển khoản sẽ giúp chúng tôi xác minh giao dịch của bạn nhanh chóng và chính xác hơn, đặc biệt trong trường hợp ngân hàng chậm cập nhật giao dịch hoặc có sự cố về hệ thống.
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<style>
/* Variables cho màu sắc và thiết kế nhất quán */
:root {
  --primary-color: #4F46E5;
  --primary-hover: #4338CA;
  --success-color: #10B981;
  --warning-color: #F59E0B;
  --danger-color: #EF4444; 
  --info-color: #3B82F6;
  --light-color: #F9FAFB;
  --dark-color: #1F2937;
  --text-muted: #6B7280;
  --border-color: #E5E7EB;
  --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
  --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
  --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
  --border-radius: 0.5rem;
  --transition: all 0.3s ease;
}

/* Container chính */
.payment-container {
  max-width: 1200px;
  margin: 2rem auto;
  padding: 0 1rem;
}

/* Card thanh toán */
.payment-card {
  background-color: white;
  border-radius: var(--border-radius);
  box-shadow: var(--shadow-md);
  overflow: hidden;
  margin-bottom: 2rem;
  transition: var(--transition);
}

.payment-card:hover {
  box-shadow: var(--shadow-lg);
}

/* Header thanh toán */
.payment-header {
  background: linear-gradient(135deg, var(--primary-color), #6366F1);
  color: white;
  padding: 1.5rem 2rem;
  position: relative;
  overflow: hidden;
}

.payment-header::before {
  content: '';
  position: absolute;
  top: -50%;
  right: -50%;
  width: 100%;
  height: 200%;
  background: rgba(255, 255, 255, 0.1);
  transform: rotate(30deg);
  pointer-events: none;
}

.payment-title {
  font-size: 1.75rem;
  font-weight: 700;
  margin-bottom: 0.5rem;
}

.payment-subtitle {
  font-size: 1rem;
  opacity: 0.9;
}

/* Body của thanh toán */
.payment-body {
  padding: 2rem;
}

/* Trạng thái thanh toán */
.payment-status {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  margin-bottom: 2.5rem;
  padding: 1.5rem;
  border-radius: var(--border-radius);
  position: relative;
  overflow: hidden;
}

.payment-status::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: currentColor;
  opacity: 0.05;
  pointer-events: none;
}

.status-success {
  color: var(--success-color);
}

.status-warning {
  color: var(--warning-color);
}

.status-danger {
  color: var(--danger-color);
}

.status-info {
  color: var(--info-color);
}

.status-icon {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background-color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1.25rem;
  border: 3px solid currentColor;
  box-shadow: 0 0 0 8px rgba(currentColor, 0.1);
}

.status-icon i {
  font-size: 2.25rem;
  color: currentColor;
}

.status-text {
  font-size: 1.5rem;
  font-weight: 600;
  margin-bottom: 0.75rem;
  color: currentColor;
}

.status-description {
  color: var(--text-muted);
  max-width: 500px;
}

/* Thông tin thanh toán */
.payment-info {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1.5rem;
  margin-bottom: 2rem;
}

@media (min-width: 768px) {
  .payment-info {
    grid-template-columns: 1.2fr 0.8fr;
  }
}

/* Chi tiết ngân hàng */
.bank-details, .order-details {
  background-color: var(--light-color);
  border-radius: var(--border-radius);
  padding: 1.5rem;
  height: 100%;
}

.bank-title, .order-title {
  display: flex;
  align-items: center;
  font-size: 1.25rem;
  font-weight: 600;
  color: var(--dark-color);
  margin-bottom: 1.25rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid var(--border-color);
}

.bank-title i, .order-title i {
  font-size: 1.5rem;
  margin-right: 0.75rem;
  color: var(--primary-color);
}

.bank-item, .order-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
  padding-bottom: 1rem;
  border-bottom: 1px dashed var(--border-color);
}

.bank-item:last-child, .order-item:last-child {
  border-bottom: none;
  margin-bottom: 0;
  padding-bottom: 0;
}

.bank-label, .order-label {
  font-size: 0.9rem;
  color: var(--text-muted);
}

.bank-value, .order-value {
  font-weight: 500;
  color: var(--dark-color);
  display: flex;
  align-items: center;
  text-align: right;
}

.order-total {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 2px solid var(--border-color);
}

.order-total-label {
  font-weight: 600;
  color: var(--dark-color);
  font-size: 1.1rem;
}

.order-total-value {
  font-weight: 700;
  color: var(--primary-color);
  font-size: 1.25rem;
}

/* QR Code */
.qr-code {
  display: flex;
  flex-direction: column;
  align-items: center;
  margin-top: 1.5rem;
  padding-top: 1.5rem;
  border-top: 1px solid var(--border-color);
}

.qr-code img {
  max-width: 100%;
  height: auto;
  max-height: 200px;
  border: 1px solid var(--border-color);
  border-radius: var(--border-radius);
  padding: 0.5rem;
  background-color: white;
}

.qr-text {
  margin-top: 0.75rem;
  font-size: 0.9rem;
  color: var(--text-muted);
}

/* Nút sao chép */
.copy-btn {
  background-color: transparent;
  border: none;
  cursor: pointer;
  margin-left: 0.5rem;
  color: var(--text-muted);
  transition: var(--transition);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border-radius: 50%;
}

.copy-btn:hover {
  background-color: rgba(0, 0, 0, 0.05);
  color: var(--primary-color);
}

/* Divider */
.divider {
  border-top: 1px solid var(--border-color);
  margin: 2rem 0;
}

/* Hướng dẫn thanh toán */
.payment-instructions {
  background-color: var(--light-color);
  border-radius: var(--border-radius);
  padding: 1.5rem;
  border-left: 4px solid var(--info-color);
  margin-bottom: 2rem;
}

.payment-instructions h4 {
  color: var(--dark-color);
  font-weight: 600;
  display: flex;
  align-items: center;
  margin-bottom: 1rem;
}

.payment-instructions h4 i {
  color: var(--info-color);
  font-size: 1.25rem;
}

.instruction-list {
  padding-left: 1.5rem;
  margin-bottom: 0;
}

.instruction-list li {
  margin-bottom: 0.75rem;
  padding-left: 0.5rem;
}

.instruction-list li:last-child {
  margin-bottom: 0;
}

.highlight {
  background-color: rgba(79, 70, 229, 0.1);
  color: var(--primary-color);
  font-weight: 600;
  padding: 0.25rem 0.5rem;
  border-radius: 4px;
  display: inline-block;
}

/* Form xác nhận thanh toán hiện đại */
.confirmation-form {
  background-color: white;
  border-radius: var(--border-radius);
  padding: 2rem;
  box-shadow: var(--shadow-md);
  position: relative;
  overflow: hidden;
  margin-top: 2rem;
  border: 1px solid var(--border-color);
}

.confirmation-form::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 6px;
  height: 100%;
  background: linear-gradient(to bottom, var(--primary-color), var(--info-color));
}

.confirmation-form h4 {
  color: var(--primary-color);
  font-weight: 700;
  margin-bottom: 1.5rem;
  display: flex;
  align-items: center;
}

.confirmation-form h4 i {
  font-size: 1.5rem;
  margin-right: 0.75rem;
  background: linear-gradient(45deg, var(--primary-color), var(--info-color));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.form-label {
  font-weight: 600;
  color: var(--dark-color);
  margin-bottom: 0.5rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.form-control {
  border: 2px solid var(--border-color);
  border-radius: 0.5rem;
  padding: 0.75rem 1rem;
  font-size: 1rem;
  transition: var(--transition);
}

.form-control:focus {
  border-color: var(--primary-color);
  box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
}

.form-control.is-invalid {
  border-color: var(--danger-color);
}

.form-text {
  color: var(--text-muted);
  font-size: 0.85rem;
  margin-top: 0.25rem;
}

.input-group {
  position: relative;
}

.input-group .form-control {
  border-top-right-radius: 0;
  border-bottom-right-radius: 0;
}

.input-group-text {
  background-color: var(--light-color);
  border: 2px solid var(--border-color);
  border-left: 0;
  padding: 0.75rem 1rem;
  border-top-right-radius: 0.5rem;
  border-bottom-right-radius: 0.5rem;
  color: var(--text-muted);
  font-weight: 500;
}

textarea.form-control {
  min-height: 100px;
  resize: vertical;
}

.btn {
  padding: 0.75rem 1.5rem;
  font-weight: 600;
  border-radius: 0.5rem;
  transition: var(--transition);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  cursor: pointer;
}

.btn-success {
  background: linear-gradient(45deg, var(--success-color), #059669);
  border: none;
  color: white;
  box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
}

.btn-success:hover {
  background: linear-gradient(45deg, #059669, var(--success-color));
  transform: translateY(-2px);
  box-shadow: 0 6px 8px rgba(16, 185, 129, 0.3);
}

.btn-success:active {
  transform: translateY(0);
}

.btn-success i {
  font-size: 1.25rem;
}

.btn-outline {
  background: transparent;
  border: 2px solid var(--border-color);
  color: var(--dark-color);
  margin-right: 1rem;
}

.btn-outline:hover {
  border-color: var(--primary-color);
  color: var(--primary-color);
  background-color: rgba(79, 70, 229, 0.05);
}

.btn-outline i {
  font-size: 1.25rem;
}

.d-grid {
  display: grid;
}

.gap-2 {
  gap: 0.5rem;
}

.invalid-feedback {
  color: var(--danger-color);
  font-size: 0.85rem;
  margin-top: 0.25rem;
}

/* Xem trước ảnh */
#receipt-preview-container {
  background-color: var(--light-color);
  border-radius: var(--border-radius);
  padding: 1rem;
  border: 1px dashed var(--border-color);
  transition: var(--transition);
}

#receipt-preview-container:hover {
  border-color: var(--primary-color);
}

#receipt-preview-image {
  border-radius: var(--border-radius);
  box-shadow: var(--shadow-sm);
  transition: var(--transition);
}

#receipt-preview-image:hover {
  transform: scale(1.02);
}

/* Chi tiết xác nhận */
.confirmation-details {
  background-color: white;
  border-radius: var(--border-radius);
  padding: 2rem;
  box-shadow: var(--shadow-md);
  position: relative;
  overflow: hidden;
}

.confirmation-details::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 6px;
  height: 100%;
  background: linear-gradient(to bottom, var(--info-color), var(--primary-color));
}

.confirmation-details h4 {
  color: var(--info-color);
  font-weight: 700;
  margin-bottom: 1.5rem;
  display: flex;
  align-items: center;
}

.confirmation-details h4 i {
  font-size: 1.5rem;
  margin-right: 0.75rem;
  background: linear-gradient(45deg, var(--info-color), var(--primary-color));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.list-group {
  border-radius: var(--border-radius);
  overflow: hidden;
  box-shadow: var(--shadow-sm);
}

.list-group-item {
  border: 1px solid var(--border-color);
  padding: 1rem 1.25rem;
}

.list-group-item:first-child {
  border-top-left-radius: var(--border-radius);
  border-top-right-radius: var(--border-radius);
}

.list-group-item:last-child {
  border-bottom-left-radius: var(--border-radius);
  border-bottom-right-radius: var(--border-radius);
}

.card {
  border-radius: var(--border-radius);
  overflow: hidden;
  border: 1px solid var(--border-color);
  box-shadow: var(--shadow-sm);
  height: 100%;
}

.card-header {
  background-color: var(--light-color);
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
}

.card-header h5 {
  margin: 0;
  color: var(--dark-color);
  font-weight: 600;
}

.card-body {
  padding: 1.25rem;
}

.receipt-preview {
  transition: var(--transition);
  border-radius: var(--border-radius);
  overflow: hidden;
  display: block;
  position: relative;
}

.receipt-preview img {
  transition: var(--transition);
  max-width: 100%;
  height: auto;
  border-radius: var(--border-radius);
}

.receipt-preview:hover img {
  transform: scale(1.03);
}

.btn-outline-primary {
  border: 1px solid var(--primary-color);
  background-color: transparent;
  color: var(--primary-color);
}

.btn-outline-primary:hover {
  background-color: var(--primary-color);
  color: white;
}

.btn-sm {
  padding: 0.375rem 0.75rem;
  font-size: 0.85rem;
}

/* Hoàn thành thanh toán */
.payment-completion {
  padding: 2rem;
  background-color: var(--light-color);
  border-radius: var(--border-radius);
  text-align: center;
}

.payment-completion i {
  font-size: 4rem;
  color: var(--success-color);
  margin-bottom: 1.5rem;
  display: inline-block;
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% {
    transform: scale(1);
    opacity: 1;
  }
  50% {
    transform: scale(1.1);
    opacity: 0.8;
  }
  100% {
    transform: scale(1);
    opacity: 1;
  }
}

.payment-completion h3 {
  color: var(--dark-color);
  font-weight: 700;
  margin-bottom: 1rem;
}

.payment-completion p {
  color: var(--text-muted);
  max-width: 500px;
  margin: 0 auto 0.5rem;
}

/* Nút actions */
.payment-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
  margin-top: 2rem;
  justify-content: center;
}

@media (min-width: 576px) {
  .payment-actions {
    justify-content: flex-start;
  }
}

/* Ghi chú thanh toán */
.payment-note {
  margin-top: 1.5rem;
}

.alert {
  border-radius: var(--border-radius);
  padding: 1rem 1.25rem;
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
}

.alert i {
  font-size: 1.25rem;
  margin-top: 0.125rem;
}

.alert-info {
  background-color: rgba(59, 130, 246, 0.1);
  color: var(--info-color);
  border-left: 4px solid var(--info-color);
}

.alert-success {
  background-color: rgba(16, 185, 129, 0.1);
  color: var(--success-color);
  border-left: 4px solid var(--success-color);
}

.alert-danger {
  background-color: rgba(239, 68, 68, 0.1);
  color: var(--danger-color);
  border-left: 4px solid var(--danger-color);
}

.alert-warning {
  background-color: rgba(245, 158, 11, 0.1);
  color: var(--warning-color);
  border-left: 4px solid var(--warning-color);
}

/* FAQ */
.payment-faq {
  background-color: white;
  border-radius: var(--border-radius);
  box-shadow: var(--shadow-md);
  padding: 2rem;
  margin-bottom: 2rem;
}

.payment-faq h3 {
  display: flex;
  align-items: center;
  color: var(--dark-color);
  font-weight: 700;
  margin-bottom: 1.5rem;
}

.payment-faq h3 i {
  font-size: 1.5rem;
  margin-right: 0.75rem;
  color: var(--primary-color);
}

.accordion-item {
  border: 1px solid var(--border-color);
  border-radius: var(--border-radius) !important;
  overflow: hidden;
  margin-bottom: 1rem;
  background-color: white;
  transition: var(--transition);
}

.accordion-item:hover {
  box-shadow: var(--shadow-sm);
  border-color: var(--primary-color);
}

.accordion-button {
  padding: 1.25rem;
  font-weight: 600;
  color: var(--dark-color);
  background-color: white;
  transition: var(--transition);
}

.accordion-button:not(.collapsed) {
  color: var(--primary-color);
  background-color: rgba(79, 70, 229, 0.05);
}

.accordion-button:focus {
  box-shadow: none;
  outline: none;
}

.accordion-button::after {
  transition: var(--transition);
}

.accordion-body {
  padding: 1.25rem;
  color: var(--text-muted);
  line-height: 1.6;
}

/* Responsive */
@media (max-width: 767px) {
  .payment-container {
    padding: 0 0.5rem;
  }
  
  .payment-body {
    padding: 1.5rem;
  }
  
  .payment-header {
    padding: 1.25rem 1.5rem;
  }
  
  .payment-title {
    font-size: 1.5rem;
  }
  
  .bank-details, .order-details {
    padding: 1.25rem;
  }
  
  .confirmation-form, .confirmation-details {
    padding: 1.5rem;
  }
  
  .payment-faq {
    padding: 1.5rem;
  }
  
  .accordion-button {
    padding: 1rem;
  }
  
  .accordion-body {
    padding: 1rem;
  }
}

/* Các hiệu ứng hover và focus */
.form-control:hover:not(:focus) {
  border-color: #D1D5DB;
}

.btn:focus, .form-control:focus {
  outline: none;
  box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.25);
}

/* Animation khi load trang */
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.payment-status, .payment-info, .payment-instructions, 
.confirmation-form, .confirmation-details, .payment-completion,
.payment-actions, .payment-faq {
  animation: fadeInUp 0.6s ease-out;
}

/* Dark mode support */
@media (prefers-color-scheme: dark) {
  :root {
    --light-color: #1E293B;
    --dark-color: #F8FAFC;
    --text-muted: #94A3B8;
    --border-color: #334155;
  }
  
  body {
    background-color: #0F172A;
    color: #F8FAFC;
  }
  
  .payment-card, .confirmation-form, .confirmation-details, .payment-faq,
  .accordion-item, .accordion-button, .card, .card-header {
    background-color: #1E293B;
  }
  
  .form-control, .input-group-text, #receipt-preview-container {
    background-color: #334155;
    color: #F8FAFC;
    border-color: #475569;
  }
  
  .form-control::placeholder {
    color: #94A3B8;
  }
  
  .alert-info, .alert-success, .alert-danger, .alert-warning {
    background-color: rgba(30, 41, 59, 0.8);
  }
}

/* Print styles */
@media print {
  .payment-container {
    margin: 0;
    padding: 0;
  }
  
  .payment-card {
    box-shadow: none;
    border: 1px solid #ddd;
  }
  
  .payment-actions, .payment-faq, .copy-btn, .payment-note,
  .confirmation-form, .btn-outline-primary {
    display: none !important;
  }
  
  .payment-header {
    background: #f5f5f5 !important;
    color: #333 !important;
  }
  
  .status-icon {
    border: 2px solid currentColor;
    box-shadow: none;
  }
  
  @page {
    size: A4;
    margin: 1cm;
  }
}

/* CSS mới cho phần hiển thị thông tin ngân hàng */
.bank-card {
  background: white;
  border-radius: var(--border-radius);
  padding: 1.5rem;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
  position: relative;
  overflow: hidden;
  border: 1px solid var(--border-color);
  margin-bottom: 1.5rem;
}

.bank-card::before {
  content: '';
  position: absolute;
  top: 0;
  right: 0;
  width: 150px;
  height: 150px;
  background: linear-gradient(135deg, rgba(79, 70, 229, 0.1) 0%, rgba(79, 70, 229, 0.05) 50%, transparent 100%);
  border-radius: 0 0 0 100%;
  z-index: 0;
  pointer-events: none;
}

.bank-logo {
  display: flex;
  align-items: center;
  margin-bottom: 1.5rem;
  position: relative;
}

.bank-logo-img {
  height: 40px;
  width: auto;
  max-width: 120px;
  object-fit: contain;
  margin-right: 1rem;
}

.bank-logo-placeholder {
  width: 40px;
  height: 40px;
  background: linear-gradient(45deg, var(--primary-color), #6366F1);
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-right: 1rem;
}

.bank-logo-placeholder i {
  color: white;
  font-size: 1.5rem;
}

.bank-name-badge {
  background: var(--light-color);
  padding: 0.35rem 0.75rem;
  border-radius: 50px;
  font-weight: 600;
  font-size: 0.9rem;
  color: var(--primary-color);
  border: 1px solid rgba(79, 70, 229, 0.2);
}

.bank-account-number, .bank-account-name, .bank-branch, .bank-transfer-content, .bank-transfer-amount {
  margin-bottom: 1rem;
  padding-bottom: 1rem;
  border-bottom: 1px dashed var(--border-color);
  position: relative;
}

.bank-transfer-amount {
  margin-bottom: 0;
  padding-bottom: 0;
  border-bottom: none;
}

.bank-account-number .label, 
.bank-account-name .label, 
.bank-branch .label, 
.bank-transfer-content .label,
.bank-transfer-amount .label {
  display: block;
  font-size: 0.85rem;
  color: var(--text-muted);
  margin-bottom: 0.5rem;
}

.value-container {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.bank-account-number .value, 
.bank-account-name .value, 
.bank-branch .value, 
.bank-transfer-content .value,
.bank-transfer-amount .value {
  font-weight: 600;
  font-size: 1.1rem;
  color: var(--dark-color);
  letter-spacing: 0.5px;
  font-family: monospace;
  background: var(--light-color);
  padding: 0.5rem 1rem;
  border-radius: 6px;
  flex-grow: 1;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.highlight-content {
  color: var(--primary-color) !important;
  font-weight: 700 !important;
  background: rgba(79, 70, 229, 0.1) !important;
  border: 1px dashed var(--primary-color);
}

.highlight-amount {
  color: var(--success-color) !important;
  font-weight: 700 !important;
  background: rgba(16, 185, 129, 0.1) !important;
  border: 1px dashed var(--success-color);
}

.copy-btn {
  background-color: var(--light-color);
  border: 1px solid var(--border-color);
  cursor: pointer;
  margin-left: 0.75rem;
  color: var(--text-muted);
  transition: var(--transition);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border-radius: 6px;
  flex-shrink: 0;
}

.copy-btn:hover {
  background-color: var(--primary-color);
  color: white;
  border-color: var(--primary-color);
  transform: translateY(-2px);
}

.copy-btn:active {
  transform: translateY(0);
}

/* QR Code styles */
.qr-code-container {
  background: white;
  border-radius: var(--border-radius);
  padding: 1.5rem;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
  text-align: center;
  border: 1px solid var(--border-color);
}

.qr-header {
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1rem;
  color: var(--primary-color);
  font-weight: 600;
}

.qr-header i {
  font-size: 1.5rem;
  margin-right: 0.5rem;
}

.qr-image {
  margin: 1rem auto;
  padding: 0.5rem;
  background: white;
  border: 1px solid var(--border-color);
  border-radius: var(--border-radius);
  display: inline-block;
  position: relative;
}

.qr-img {
  max-width: 200px;
  height: auto;
}

.qr-image::before {
  content: '';
  position: absolute;
  top: -5px;
  left: -5px;
  right: -5px;
  bottom: -5px;
  border: 2px dashed var(--primary-color);
  border-radius: calc(var(--border-radius) + 3px);
  opacity: 0.3;
  animation: dashedBorder 20s linear infinite;
  pointer-events: none;
}

@keyframes dashedBorder {
  0% {
    transform: rotate(0deg);
  }
  100% {
    transform: rotate(360deg);
  }
}

.qr-instructions {
  margin-top: 1rem;
  color: var(--text-muted);
  font-size: 0.9rem;
}

/* Responsive for bank details */
@media (max-width: 576px) {
  .value-container {
    flex-direction: column;
    align-items: stretch;
  }
  
  .bank-account-number .value, 
  .bank-account-name .value, 
  .bank-branch .value, 
  .bank-transfer-content .value,
  .bank-transfer-amount .value {
    margin-bottom: 0.5rem;
    font-size: 1rem;
    white-space: normal;
    word-break: break-all;
  }
  
  .copy-btn {
    align-self: flex-end;
    margin-left: 0;
  }
}

/* ... rest of existing CSS ... */
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const qrContainer = document.getElementById('qr-container');
        console.log('Dataset từ HTML:', qrContainer?.dataset);

        // Check if database QR exists
        const existingDbQr = qrContainer?.querySelector('img.qr-img');

        if (qrContainer) {
            const bankName = qrContainer.dataset.bankName || 'MBBank';
            const accountNumber = qrContainer.dataset.accountNumber || '0385496190';
            const accountName = qrContainer.dataset.accountName || 'HOANG HAI LONG';
            const amount = qrContainer.dataset.amount || '0';
            const orderCode = qrContainer.dataset.orderCode || '';

            // Remove loading indicator
            const loading = document.getElementById('qr-loading');
            if (loading) {
                loading.remove();
            }

            // If database QR exists, show it first, then try to replace with API QR
            if (existingDbQr) {
                existingDbQr.style.display = 'block';
                // Asynchronously generate API QR and replace if successful
                generateVietQR(bankName, accountNumber, accountName, amount, orderCode)
                    .then(apiQrImg => {
                        // Replace database QR with API QR
                        qrContainer.replaceChild(apiQrImg, existingDbQr);
                    })
                    .catch(error => {
                        console.log('Failed to load API QR, keeping database QR:', error);
                        // Keep database QR, do nothing
                    });
            } else {
                // No database QR, generate API QR directly
                generateVietQR(bankName, accountNumber, accountName, amount, orderCode)
                    .then(apiQrImg => {
                        qrContainer.appendChild(apiQrImg);
                    })
                    .catch(error => {
                        qrContainer.innerHTML = '<p class="text-danger">Không thể tải mã QR</p>';
                    });
            }
        }
    });

    // Asynchronous function to generate VietQR image
    function generateVietQR(bankName, accountNumber, accountName, amount, orderCode) {
        return new Promise((resolve, reject) => {
            // Function to get bank code from bank name
            function getBankCode(bankName) {
                const bankMap = {
                    'vietcombank': 'VCB',
                    'bidv': 'BIDV',
                    'vietinbank': 'VTB',
                    'agribank': 'VPB',
                    'mbbank': 'MB',
                    'techcombank': 'TCB',
                    'acb': 'ACB',
                    'sacombank': 'STB',
                    'tpbank': 'TPB',
                    'vpbank': 'VPB',
                    'shb': 'SHB',
                    'scb': 'SCB',
                    'vib': 'VIB',
                    'hdbank': 'HDB',
                    'ocb': 'OCB',
                    'msb': 'MSB',
                };

                const lowerBankName = bankName.toLowerCase().replace(/\s+/g, '');
                return bankMap[lowerBankName] || 'MB'; // Default to MB if not found
            }

            const bankCode = getBankCode(bankName);

            // Build QR image URL
            const qrImageUrl = `https://img.vietqr.io/image/${bankCode}-${accountNumber}-compact2.jpg?amount=${amount}&addInfo=${encodeURIComponent(orderCode)}&accountName=${encodeURIComponent(accountName)}`;

            // Create QR image element
            const qrImg = document.createElement('img');
            qrImg.src = qrImageUrl;
            qrImg.alt = 'QR Code thanh toán';
            qrImg.className = 'qr-img';
            qrImg.style.maxWidth = '200px';
            qrImg.style.height = 'auto';

            // Handle successful load
            qrImg.onload = function() {
                resolve(qrImg);
            };

            // Handle load error
            qrImg.onerror = function() {
                reject(new Error('Failed to load QR image from API'));
            };
        });
    }
    

    // Xử lý nút sao chép
    const copyButtons = document.querySelectorAll('.copy-btn');

    copyButtons.forEach(button => {
        button.addEventListener('click', function() {
            const textToCopy = this.getAttribute('data-copy');
            const originalIcon = this.innerHTML;

            // Tạo textarea ẩn để copy
            const textarea = document.createElement('textarea');
            textarea.value = textToCopy;
            textarea.style.position = 'fixed';
            textarea.style.opacity = 0;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);

            // Thay đổi icon khi copy thành công
            this.innerHTML = '<i class="bx bx-check"></i>';
            this.style.color = 'var(--success-color)';

            // Sau 1.5 giây, đổi lại icon ban đầu
            setTimeout(() => {
                this.innerHTML = originalIcon;
                this.style.color = '';
            }, 1500);
        });
    });
    
    // Animation cho status icon
    const statusIcon = document.querySelector('.status-icon');
    if (statusIcon) {
        statusIcon.style.transform = 'scale(0.5)';
        statusIcon.style.opacity = '0';
        statusIcon.style.transition = 'all 0.5s ease';
        
        setTimeout(() => {
            statusIcon.style.transform = 'scale(1)';
            statusIcon.style.opacity = '1';
        }, 100);
    }
    
    // Animation cho các phần tử khác
    const fadeInElements = document.querySelectorAll('.payment-info, .payment-instructions, .payment-actions, .confirmation-form, .confirmation-details');
    fadeInElements.forEach((element, index) => {
        element.style.opacity = '0';
        element.style.transform = 'translateY(20px)';
        element.style.transition = 'all 0.5s ease';
        
        setTimeout(() => {
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
        }, 300 + (index * 200));
    });
    
    // Form validation
    const form = document.querySelector('.needs-validation');
    if (form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            } else {
                // Hiển thị xác nhận 
                if (!confirm('Bạn xác nhận đã chuyển khoản đầy đủ số tiền cho đơn hàng? Sau khi xác nhận, chúng tôi sẽ kiểm tra và cập nhật trạng thái đơn hàng của bạn.')) {
                    event.preventDefault();
                }
            }
            
            form.classList.add('was-validated');
        });
    }
    
    // Xem trước ảnh khi chọn file
    const receiptInput = document.getElementById('receipt_image');
    if (receiptInput) {
        receiptInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Tạo xem trước ảnh nếu chưa có
                    let previewContainer = document.getElementById('receipt-preview-container');
                    if (!previewContainer) {
                        previewContainer = document.createElement('div');
                        previewContainer.id = 'receipt-preview-container';
                        previewContainer.className = 'mt-3 text-center';
                        previewContainer.innerHTML = '<p class="mb-2">Xem trước:</p>';
                        const img = document.createElement('img');
                        img.id = 'receipt-preview-image';
                        img.className = 'img-fluid rounded';
                        img.style.maxHeight = '200px';
                        previewContainer.appendChild(img);
                        receiptInput.parentNode.appendChild(previewContainer);
                    }
                    // Cập nhật ảnh xem trước
                    const previewImage = document.getElementById('receipt-preview-image');
                    previewImage.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Hiệu ứng hover cho các nút
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            const icon = this.querySelector('i');
            if (icon) {
                icon.style.transform = 'translateY(-3px)';
                icon.style.transition = 'transform 0.3s ease';
            }
        });
        
        button.addEventListener('mouseleave', function() {
            const icon = this.querySelector('i');
            if (icon) {
                icon.style.transform = 'translateY(0)';
            }
        });
    });

</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>