<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra nếu user đã đăng nhập thì chuyển hướng về trang chủ
if (isset($_SESSION['user_id'])) {
    header('Location: /');
    exit;
}

// Add this near the top of the file to check for session timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    // If last activity was more than 30 minutes ago
    session_unset();
    session_destroy();
}
$_SESSION['last_activity'] = time(); // Update last activity time

// At the top of the file after session_start()
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = false;
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors['security'] = 'Security verification failed. Please try again.';
    } else {
        try {
            $pdo = require_once __DIR__ . '/../../../config/database.php';
            
            // Lấy email từ form
            $email = trim($_POST['email'] ?? '');
            
            // Validate email
            if (empty($email)) {
                $errors['email'] = 'Vui lòng nhập địa chỉ email';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Địa chỉ email không hợp lệ';
            } else {
                // Kiểm tra email có tồn tại trong hệ thống không
                $stmt = $pdo->prepare("SELECT user_id, email, first_name, last_name FROM Users WHERE email = ? AND status = 'active' AND deleted_at IS NULL");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$user) {
                    // Giảm thiểu rủi ro bảo mật bằng cách không tiết lộ email không tồn tại
                    // Nhưng vẫn hiển thị thông báo thành công để tránh lộ thông tin
                    $success = true;
                } else {
                    // Tạo token phục hồi mật khẩu
                    $token = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    
                    // Kiểm tra bảng Password_Resets và tạo nếu cần
                    try {
                        // Kiểm tra xem bảng reset_tokens có tồn tại không
                        $hasResetTable = $pdo->query("SHOW TABLES LIKE 'Password_Resets'")->rowCount() > 0;
                        
                        if (!$hasResetTable) {
                            // Tạo bảng nếu chưa tồn tại
                            $pdo->exec("
                                CREATE TABLE Password_Resets (
                                    id INT PRIMARY KEY AUTO_INCREMENT,
                                    user_id INT NOT NULL,
                                    token VARCHAR(64) NOT NULL,
                                    expires_at TIMESTAMP NOT NULL,
                                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
                                )
                            ");
                        }
                        
                        // Xóa token cũ nếu có
                        $stmt = $pdo->prepare("DELETE FROM Password_Resets WHERE user_id = ?");
                        $stmt->execute([$user['user_id']]);
                        
                        // Thêm token mới
                        $stmt = $pdo->prepare("INSERT INTO Password_Resets (user_id, token, expires_at) VALUES (?, ?, ?)");
                        $stmt->execute([$user['user_id'], $token, $expires]);
                        
                        // Gửi email phục hồi mật khẩu
                        $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/views/user/pages/reset-password.php?token=" . $token;
                        $userName = $user['first_name'] . ' ' . $user['last_name'];
                        
                        // Nội dung email
                        $subject = "Đặt lại mật khẩu tài khoản WebSaler";
                        $message = "
                            <html>
                            <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto;'>
                                <div style='background-color: #f9f9f9; padding: 20px; border-radius: 10px; border: 1px solid #e0e0e0;'>
                                    <div style='text-align: center; margin-bottom: 20px;'>
                                        <h2 style='color: #0d6efd;'>WebSaler - Đặt lại mật khẩu</h2>
                                    </div>
                                    
                                    <p>Xin chào <strong>$userName</strong>,</p>
                                    
                                    <p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn. Vui lòng nhấp vào liên kết dưới đây để đặt lại mật khẩu:</p>
                                    
                                    <div style='text-align: center; margin: 30px 0;'>
                                        <a href='$resetLink' style='background-color: #0d6efd; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>
                                            Đặt lại mật khẩu
                                        </a>
                                    </div>
                                    
                                    <p>Liên kết này sẽ hết hạn sau 1 giờ. Nếu bạn không yêu cầu đặt lại mật khẩu, vui lòng bỏ qua email này hoặc liên hệ bộ phận hỗ trợ nếu bạn có bất kỳ thắc mắc nào.</p>
                                    
                                    <p style='margin-bottom: 5px;'>Hoặc copy đường dẫn này vào trình duyệt của bạn:</p>
                                    <p style='background-color: #eef1f5; padding: 10px; border-radius: 5px; word-break: break-all;'><a href='$resetLink'>$resetLink</a></p>
                                    
                                    <div style='margin-top: 30px; padding-top: 20px; border-top: 1px solid #e0e0e0; font-size: 12px; color: #777;'>
                                        <p>Đây là email tự động, vui lòng không trả lời. Nếu bạn cần hỗ trợ, vui lòng liên hệ <a href='mailto:support@websaler.com'>support@websaler.com</a></p>
                                        <p>&copy; " . date('Y') . " WebSaler. Tất cả các quyền được bảo lưu.</p>
                                    </div>
                                </div>
                            </body>
                            </html>
                        ";
                        
                        // Headers
                        $headers = "MIME-Version: 1.0" . "\r\n";
                        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                        $headers .= 'From: WebSaler <noreply@websaler.com>' . "\r\n";
                        
                        // Thử gửi email và kiểm tra kết quả
                        $mailSent = mail($email, $subject, $message, $headers);
                        
                        // Đặt success = true ngay cả khi email không gửi được 
                        // (để tránh tiết lộ thông tin email đã đăng ký)
                        $success = true;
                        
                        // Ghi log lỗi nếu không gửi được email (trong môi trường thực tế)
                        if (!$mailSent) {
                            // error_log("Không thể gửi email phục hồi mật khẩu đến: " . $email);
                        }
                    } catch (PDOException $tableException) {
                        // Ghi log lỗi nhưng không hiển thị cho người dùng
                        error_log("Lỗi xử lý bảng Password_Resets: " . $tableException->getMessage());
                        $success = true; // Vẫn báo thành công để tránh lộ thông tin
                    }
                }
            }
        } catch (PDOException $e) {
            $errors['database'] = 'Lỗi hệ thống: ' . $e->getMessage();
        }
    }
}

// Thiết lập tiêu đề trang
$pageTitle = "Quên mật khẩu - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<style>
    .forgot-password-page {
        background-color: #f8f9fa;
        min-height: 100vh;
        padding: 80px 0;
    }
    
    .forgot-password-container {
        max-width: 500px;
        margin: 0 auto;
    }
    
    .forgot-password-card {
        background-color: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        overflow: hidden;
        border: none;
    }
    
    .forgot-password-header {
        text-align: center;
        padding: 30px;
        border-bottom: 1px solid #f1f1f1;
    }
    
    .forgot-password-header .logo {
        width: 120px;
        margin-bottom: 20px;
    }
    
    .forgot-password-body {
        padding: 30px;
    }
    
    .forgot-password-footer {
        text-align: center;
        padding: 20px;
        border-top: 1px solid #f1f1f1;
        background-color: #f9f9f9;
    }
    
    .success-message {
        text-align: center;
        padding: 40px 30px;
    }
    
    .success-message i {
        font-size: 60px;
        color: #28a745;
        margin-bottom: 20px;
    }
    
    .success-message h3 {
        color: #333;
        margin-bottom: 15px;
    }
    
    .success-message p {
        color: #6c757d;
        margin-bottom: 30px;
    }
    
    @media (max-width: 576px) {
        .forgot-password-page {
            padding: 40px 0;
        }
        
        .forgot-password-container {
            max-width: 100%;
            padding: 0 15px;
        }
    }
</style>

<main class="forgot-password-page">
    <div class="forgot-password-container">
        <div class="card forgot-password-card">
            <div class="forgot-password-header">
                <img src="/assets/img/logo.png" alt="WebSaler Logo" class="logo">
                <h3>Quên mật khẩu</h3>
                <p class="text-muted">Nhập email của bạn để lấy lại mật khẩu</p>
            </div>
            
            <div class="forgot-password-body">
                <?php if ($success): ?>
                    <div class="success-message">
                        <i class="bx bx-check-circle"></i>
                        <h3>Email đã được gửi!</h3>
                        <p>Chúng tôi đã gửi hướng dẫn đặt lại mật khẩu đến email của bạn. Vui lòng kiểm tra hộp thư đến (và thư mục spam nếu cần).</p>
                        <a href="/views/user/pages/login.php" class="btn btn-primary">
                            <i class="bx bx-log-in me-1"></i> Quay lại đăng nhập
                        </a>
                    </div>
                <?php else: ?>
                    <?php if (!empty($errors['database'])): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo $errors['database']; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <div class="mb-4">
                            <label for="email" class="form-label">Email của bạn</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                                <input type="email" class="form-control <?php echo !empty($errors['email']) ? 'is-invalid' : ''; ?>" 
                                    id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" 
                                    placeholder="Nhập địa chỉ email" required>
                                <?php if (!empty($errors['email'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo $errors['email']; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="form-text">Chúng tôi sẽ gửi liên kết đặt lại mật khẩu đến email của bạn.</div>
                        </div>
                        
                        <div class="d-grid gap-2 mb-3">
                            <button type="submit" class="btn btn-primary py-2">
                                <i class="bx bx-mail-send me-1"></i> Gửi liên kết đặt lại mật khẩu
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
            
            <div class="forgot-password-footer">
                <div class="mb-2">
                    <span class="text-muted me-2">Đã nhớ mật khẩu?</span>
                    <a href="/views/user/pages/login.php" class="text-decoration-none">Đăng nhập</a>
                </div>
                <div>
                    <span class="text-muted me-2">Chưa có tài khoản?</span>
                    <a href="/views/user/pages/register.php" class="text-decoration-none">Đăng ký ngay</a>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <a href="/" class="text-decoration-none">
                <i class="bx bx-arrow-back me-1"></i> Trở về trang chủ
            </a>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.querySelector('form');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            this.classList.add('was-validated');
        });
    }
});
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>
