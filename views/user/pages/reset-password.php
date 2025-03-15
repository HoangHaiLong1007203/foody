<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra nếu người dùng đã đăng nhập
if (isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

// Kiểm tra token
$token = $_GET['token'] ?? '';
$tokenValid = false;
$user = null;
$errors = [];
$success = false;

if (empty($token)) {
    $errors['token'] = 'Mã token không hợp lệ hoặc đã hết hạn';
} else {
    try {
        $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
        
        // Kiểm tra token có tồn tại trong cơ sở dữ liệu không
        $stmt = $pdo->prepare("SELECT user_id, email, username, first_name, last_name, updated_at FROM Users WHERE remember_token = ? AND status = 'active' AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Kiểm tra token có còn hiệu lực không (1 giờ kể từ khi tạo)
            $tokenTime = strtotime($user['updated_at']);
            $now = time();
            $tokenExpiry = $tokenTime + 3600; // 1 giờ = 3600 giây
            
            if ($now <= $tokenExpiry) {
                $tokenValid = true;
            } else {
                $errors['token'] = 'Mã token đã hết hạn, vui lòng yêu cầu đặt lại mật khẩu mới';
            }
        } else {
            $errors['token'] = 'Mã token không hợp lệ hoặc đã hết hạn';
        }
        
    } catch (PDOException $e) {
        $errors['database'] = 'Lỗi hệ thống: ' . $e->getMessage();
    }
}

// Xử lý form đặt lại mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid) {
    try {
        // Lấy dữ liệu từ form
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        
        // Validate input
        if (empty($password)) {
            $errors['password'] = 'Vui lòng nhập mật khẩu mới';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Mật khẩu phải có ít nhất 8 ký tự';
        }
        
        if ($password !== $password_confirm) {
            $errors['password_confirm'] = 'Xác nhận mật khẩu không khớp';
        }
        
        // Nếu không có lỗi, tiến hành đổi mật khẩu
        if (empty($errors)) {
            // Mã hóa mật khẩu mới
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Cập nhật mật khẩu và xóa token
            $stmt = $pdo->prepare("UPDATE Users SET password = ?, remember_token = NULL, updated_at = NOW() WHERE user_id = ?");
            $stmt->execute([$hashed_password, $user['user_id']]);
            
            // Đánh dấu thành công
            $success = true;
        }
    } catch (PDOException $e) {
        $errors['database'] = 'Lỗi hệ thống: ' . $e->getMessage();
    }
}

// Thiết lập tiêu đề trang
$pageTitle = "Đặt lại mật khẩu - WebSaler";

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
                            <h1 class="h3 fw-bold">Đặt lại mật khẩu</h1>
                            <p class="text-muted">Tạo mật khẩu mới cho tài khoản của bạn</p>
                        </div>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success" role="alert">
                                <h4 class="alert-heading"><i class="bx bx-check-circle me-2"></i>Thành công!</h4>
                                <p>Mật khẩu của bạn đã được đặt lại thành công.</p>
                                <hr>
                                <div class="d-grid">
                                    <a href="/views/user/pages/login.php" class="btn btn-primary">Đăng nhập ngay</a>
                                </div>
                            </div>
                        <?php elseif (!empty($errors['token']) || !empty($errors['database'])): ?>
                            <div class="alert alert-danger" role="alert">
                                <h4 class="alert-heading"><i class="bx bx-error-circle me-2"></i>Có lỗi xảy ra</h4>
                                <p><?php echo !empty($errors['token']) ? $errors['token'] : $errors['database']; ?></p>
                                <hr>
                                <div class="d-grid">
                                    <a href="/views/user/pages/forgot-password.php" class="btn btn-primary">Yêu cầu đặt lại mật khẩu mới</a>
                                </div>
                            </div>
                        <?php elseif ($tokenValid && $user): ?>
                            <form id="resetPasswordForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" class="needs-validation" novalidate>
                                <p class="mb-3">Bạn đang đặt lại mật khẩu cho tài khoản: <strong><?php echo htmlspecialchars($user['email']); ?></strong></p>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">Mật khẩu mới</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control <?php echo !empty($errors['password']) ? 'is-invalid' : ''; ?>" id="password" name="password" required>
                                        <button class="btn btn-outline-secondary toggle-password" type="button" tabindex="-1">
                                            <i class="bx bx-hide"></i>
                                        </button>
                                        <?php if (!empty($errors['password'])): ?>
                                            <div class="invalid-feedback">
                                                <?php echo $errors['password']; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <small class="form-text text-muted">Mật khẩu phải có ít nhất 8 ký tự</small>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="password_confirm" class="form-label">Xác nhận mật khẩu mới</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control <?php echo !empty($errors['password_confirm']) ? 'is-invalid' : ''; ?>" id="password_confirm" name="password_confirm" required>
                                        <button class="btn btn-outline-secondary toggle-password" type="button" tabindex="-1">
                                            <i class="bx bx-hide"></i>
                                        </button>
                                        <?php if (!empty($errors['password_confirm'])): ?>
                                            <div class="invalid-feedback">
                                                <?php echo $errors['password_confirm']; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary py-2">Đặt lại mật khẩu</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/user/layouts/footer.php'; ?>

<!-- Script riêng cho trang đặt lại mật khẩu -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Hiển thị/ẩn mật khẩu
    const togglePasswordButtons = document.querySelectorAll('.toggle-password');
    
    togglePasswordButtons.forEach(button => {
        button.addEventListener('click', function() {
            const passwordField = this.previousElementSibling;
            const icon = this.querySelector('i');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                icon.classList.remove('bx-hide');
                icon.classList.add('bx-show');
            } else {
                passwordField.type = 'password';
                icon.classList.remove('bx-show');
                icon.classList.add('bx-hide');
            }
        });
    });
    
    // Form validation
    const form = document.getElementById('resetPasswordForm');
    
    if (form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
        
        // Kiểm tra mật khẩu khớp nhau
        const password = document.getElementById('password');
        const passwordConfirm = document.getElementById('password_confirm');
        
        function validatePasswordMatch() {
            if (password.value !== passwordConfirm.value) {
                passwordConfirm.setCustomValidity('Xác nhận mật khẩu không khớp');
            } else {
                passwordConfirm.setCustomValidity('');
            }
        }
        
        password.addEventListener('change', validatePasswordMatch);
        passwordConfirm.addEventListener('keyup', validatePasswordMatch);
    }
});
</script> 