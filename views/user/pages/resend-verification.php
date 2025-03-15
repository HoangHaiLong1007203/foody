<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Require helper mail (thay đổi dòng này)
require_once $_SERVER['DOCUMENT_ROOT'] . '/utils/mail_helper.php';

// Xử lý gửi lại email xác minh
$success = false;
$error = false;
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = true;
        $errorMessage = 'Email không hợp lệ';
    } else {
        try {
            $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
            
            // Tìm người dùng với email tương ứng
            $stmt = $pdo->prepare("
                SELECT user_id, username, email, first_name, last_name 
                FROM Users 
                WHERE email = ? AND status = 'inactive' AND deleted_at IS NULL 
                LIMIT 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Tạo token xác minh mới
                $verification_token = bin2hex(random_bytes(32));
                
                // Cập nhật token mới
                $stmt = $pdo->prepare("
                    UPDATE Users 
                    SET 
                        remember_token = ?, 
                        updated_at = NOW() 
                    WHERE user_id = ?
                ");
                $stmt->execute([$verification_token, $user['user_id']]);
                
                // Tạo link xác minh email
                $verificationLink = 'http://' . $_SERVER['HTTP_HOST'] . '/views/user/pages/verify-email.php?token=' . $verification_token;
                
                // Thiết lập nội dung email
                $subject = 'Xác minh tài khoản - WebSaler';
                $fullName = $user['first_name'] . ' ' . $user['last_name'];
                
                $message = "
                <div style='max-width:600px; margin:0 auto; font-family:Arial, sans-serif;'>
                    <div style='background:#3498db; color:white; padding:20px; text-align:center;'>
                        <h1>Xác minh tài khoản WebSaler</h1>
                    </div>
                    <div style='padding:20px; border:1px solid #ddd; background:#fff;'>
                        <p>Xin chào <strong>{$fullName}</strong>,</p>
                        <p>Dưới đây là liên kết xác minh email mới cho tài khoản WebSaler của bạn. Để hoàn tất quá trình đăng ký, vui lòng nhấp vào nút bên dưới:</p>
                        <p style='text-align:center;'>
                            <a href='{$verificationLink}' style='background-color:#3498db; color:white; padding:12px 20px; text-decoration:none; border-radius:5px; display:inline-block; font-weight:bold;'>Xác minh email</a>
                        </p>
                        <p>Hoặc bạn có thể sao chép và dán liên kết này vào trình duyệt: <br>{$verificationLink}</p>
                        <p>Liên kết này sẽ hết hạn sau 24 giờ.</p>
                        <p>Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này hoặc liên hệ với chúng tôi nếu bạn có câu hỏi.</p>
                        <p>Trân trọng,<br>Đội ngũ WebSaler</p>
                    </div>
                    <div style='padding:10px; text-align:center; color:#666; font-size:12px;'>
                        <p>© " . date('Y') . " WebSaler. Tất cả quyền được bảo lưu.</p>
                    </div>
                </div>
                ";
                
                // Gửi email sử dụng PHPMailer
                $mailSent = sendEmail($email, $subject, $message);
                
                $success = true;
            } else {
                $error = true;
                $errorMessage = 'Không tìm thấy tài khoản với email này hoặc tài khoản đã được kích hoạt';
            }
        } catch (PDOException $e) {
            $error = true;
            $errorMessage = 'Lỗi hệ thống: ' . $e->getMessage();
        }
    }
}

// Thiết lập tiêu đề trang
$pageTitle = "Gửi lại email xác minh - WebSaler";

// Load header
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/user/layouts/header.php';

// Load navbar
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/user/layouts/navbar.php';
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <h1 class="h3 fw-bold">Gửi lại email xác minh</h1>
                            <p class="text-muted">Nhập email đăng ký để nhận lại liên kết xác minh</p>
                        </div>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success" role="alert">
                                <h4 class="alert-heading"><i class="bx bx-check-circle me-2"></i>Đã gửi email!</h4>
                                <p>Chúng tôi đã gửi một email xác minh mới đến địa chỉ <strong><?php echo htmlspecialchars($email); ?></strong>. Vui lòng kiểm tra hộp thư đến và nhấp vào liên kết xác minh để kích hoạt tài khoản của bạn.</p>
                                <hr>
                                <p class="mb-0">Email sẽ hết hạn sau 24 giờ. Nếu bạn không nhận được email, vui lòng kiểm tra thư mục spam hoặc thùng rác.</p>
                            </div>
                            <div class="text-center mt-4">
                                <a href="/views/user/pages/login.php" class="btn btn-primary">Quay lại trang đăng nhập</a>
                            </div>
                        <?php elseif ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <h4 class="alert-heading"><i class="bx bx-error-circle me-2"></i>Lỗi!</h4>
                                <p><?php echo $errorMessage; ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!$success): ?>
                            <form id="resendVerificationForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" class="needs-validation" novalidate>
                                <div class="mb-4">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">
                                        Vui lòng nhập email hợp lệ
                                    </div>
                                </div>
                                
                                <div class="d-grid mb-4">
                                    <button type="submit" class="btn btn-primary py-2">Gửi lại email xác minh</button>
                                </div>
                                
                                <div class="text-center">
                                    <p>Đã có tài khoản kích hoạt? <a href="/views/user/pages/login.php" class="text-primary">Đăng nhập</a></p>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!$success): ?>
                <div class="card mt-4 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-bold"><i class="bx bx-info-circle me-2 text-primary"></i>Lưu ý</h5>
                        <p class="mb-0">Nếu bạn không nhận được email xác minh, vui lòng kiểm tra:</p>
                        <ul class="mb-0 mt-2">
                            <li>Email bạn nhập có chính xác không</li>
                            <li>Thư mục spam/rác trong hộp thư</li>
                            <li>Tài khoản đã được kích hoạt hay chưa</li>
                            <li>Liên hệ với chúng tôi nếu vẫn gặp vấn đề</li>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/user/layouts/footer.php'; ?>

<!-- Script riêng cho trang gửi lại email xác minh -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.getElementById('resendVerificationForm');
    
    if (form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    }
});
</script>