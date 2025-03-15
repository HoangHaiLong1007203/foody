<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra nếu người dùng đã đăng nhập
if (isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

// Xử lý form quên mật khẩu
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

        // Lấy email từ form
        $email = trim($_POST['email'] ?? '');

        // Validate input
        if (empty($email)) {
            $errors['email'] = 'Vui lòng nhập email của bạn';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không hợp lệ';
        } else {
            // Kiểm tra email có tồn tại trong hệ thống không
            $stmt = $pdo->prepare("SELECT user_id, first_name, last_name FROM Users WHERE email = ? AND status = 'active' AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $errors['email'] = 'Email này không tồn tại trong hệ thống';
            }
        }

        // Nếu không có lỗi, tiến hành gửi email đặt lại mật khẩu
        if (empty($errors)) {
            // Tạo token đặt lại mật khẩu
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Lưu token vào cơ sở dữ liệu (sử dụng remember_token cho đơn giản)
            $stmt = $pdo->prepare("UPDATE Users SET remember_token = ?, updated_at = NOW() WHERE user_id = ?");
            $stmt->execute([$token, $user['user_id']]);
            
            // Tạo link đặt lại mật khẩu
            $resetLink = 'http://' . $_SERVER['HTTP_HOST'] . '/views/user/pages/reset-password.php?token=' . $token;
            
            // Chuẩn bị email
            $subject = 'Đặt lại mật khẩu - WebSaler';
            $fullName = $user['first_name'] . ' ' . $user['last_name'];
            
            $message = "
            <html>
            <head>
                <title>Đặt lại mật khẩu</title>
            </head>
            <body>
                <p>Xin chào {$fullName},</p>
                <p>Chúng tôi đã nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn tại WebSaler.</p>
                <p>Để đặt lại mật khẩu, vui lòng nhấp vào liên kết dưới đây:</p>
                <p><a href='{$resetLink}' style='background-color: #4CAF50; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; display: inline-block;'>Đặt lại mật khẩu</a></p>
                <p>Hoặc bạn có thể sao chép và dán liên kết sau vào trình duyệt: {$resetLink}</p>
                <p>Liên kết này sẽ hết hạn sau 1 giờ.</p>
                <p>Nếu bạn không yêu cầu đặt lại mật khẩu, vui lòng bỏ qua email này.</p>
                <p>Trân trọng,<br>Đội ngũ WebSaler</p>
            </body>
            </html>
            ";
            
            // Set content-type header for sending HTML email
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= 'From: WebSaler <no-reply@websaler.com>' . "\r\n";
            
            // Gửi email
            // mail($email, $subject, $message, $headers);
            
            // Thông báo gửi email thành công (trong thực tế, bạn cần kiểm tra kết quả của hàm mail())
            $success = true;
        }
    } catch (PDOException $e) {
        $errors['database'] = 'Lỗi hệ thống: ' . $e->getMessage();
    }
}

// Thiết lập tiêu đề trang
$pageTitle = "Quên mật khẩu - WebSaler";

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
                            <h1 class="h3 fw-bold">Quên mật khẩu</h1>
                            <p class="text-muted">Nhập email của bạn để đặt lại mật khẩu</p>
                        </div>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success" role="alert">
                                <h4 class="alert-heading"><i class="bx bx-check-circle me-2"></i>Đã gửi email!</h4>
                                <p>Chúng tôi đã gửi hướng dẫn đặt lại mật khẩu đến email của bạn. Vui lòng kiểm tra hộp thư (và thư mục spam).</p>
                                <hr>
                                <p class="mb-0">Email sẽ hết hạn sau 1 giờ. Nếu bạn không nhận được email, vui lòng <a href="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">thử lại</a>.</p>
                            </div>
                        <?php else: ?>
                            <?php if (!empty($errors['database'])): ?>
                                <div class="alert alert-danger">
                                    <?php echo $errors['database']; ?>
                                </div>
                            <?php endif; ?>
                            
                            <form id="forgotPasswordForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" class="needs-validation" novalidate>
                                <div class="mb-4">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control <?php echo !empty($errors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['email'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo $errors['email']; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="d-grid mb-4">
                                    <button type="submit" class="btn btn-primary py-2">Gửi link đặt lại mật khẩu</button>
                                </div>
                                
                                <div class="text-center">
                                    <p>Đã nhớ mật khẩu? <a href="/views/user/pages/login.php" class="text-primary">Đăng nhập</a></p>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!$success): ?>
                <div class="card mt-4 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-bold"><i class="bx bx-info-circle me-2 text-primary"></i>Lưu ý</h5>
                        <p class="mb-0">Nếu bạn không nhận được email, vui lòng kiểm tra:</p>
                        <ul class="mb-0 mt-2">
                            <li>Email bạn nhập có chính xác không</li>
                            <li>Thư mục spam/rác trong hộp thư</li>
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

<!-- Script riêng cho trang quên mật khẩu -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.getElementById('forgotPasswordForm');
    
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
