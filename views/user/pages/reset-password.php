<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra nếu user đã đăng nhập thì chuyển hướng về trang chủ
if (isset($_SESSION['user_id'])) {
    header('Location: /');
    exit;
}

// Kiểm tra token
if (!isset($_GET['token']) || empty($_GET['token'])) {
    header('Location: /views/user/pages/forgot-password.php');
    exit;
}

$token = $_GET['token'];
$tokenValid = false;
$tokenExpired = false;
$success = false;
$errors = [];
$email = '';
$userId = null;
$userName = '';

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Kiểm tra token trong database
    $stmt = $pdo->prepare("
        SELECT pr.*, u.email, u.first_name, u.last_name 
        FROM Password_Resets pr
        JOIN Users u ON pr.user_id = u.user_id
        WHERE pr.token = ? AND u.status = 'active' AND u.deleted_at IS NULL
    ");
    $stmt->execute([$token]);
    $resetInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$resetInfo) {
        $errors['token'] = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã được sử dụng';
    } else {
        $now = new DateTime();
        $expires = new DateTime($resetInfo['expires_at']);
        
        if ($now > $expires) {
            $tokenExpired = true;
            $errors['token'] = 'Liên kết đặt lại mật khẩu đã hết hạn';
            $email = $resetInfo['email'];
        } else {
            $tokenValid = true;
            $userId = $resetInfo['user_id'];
            $email = $resetInfo['email'];
            $userName = $resetInfo['first_name'] . ' ' . $resetInfo['last_name'];
        }
    }
    
    // Xử lý đặt lại mật khẩu
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid) {
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate dữ liệu chặt chẽ hơn
        if (empty($new_password)) {
            $errors['new_password'] = 'Vui lòng nhập mật khẩu mới';
        } elseif (strlen($new_password) < 8) {
            $errors['new_password'] = 'Mật khẩu mới phải có ít nhất 8 ký tự';
        } elseif (!preg_match('/[A-Z]/', $new_password)) {
            $errors['new_password'] = 'Mật khẩu phải chứa ít nhất một chữ cái viết hoa (A-Z)';
        } elseif (!preg_match('/[a-z]/', $new_password)) {
            $errors['new_password'] = 'Mật khẩu phải chứa ít nhất một chữ cái viết thường (a-z)';
        } elseif (!preg_match('/[0-9]/', $new_password)) {
            $errors['new_password'] = 'Mật khẩu phải chứa ít nhất một chữ số (0-9)';
        }
        
        if (empty($confirm_password)) {
            $errors['confirm_password'] = 'Vui lòng xác nhận mật khẩu mới';
        } elseif ($new_password !== $confirm_password) {
            $errors['confirm_password'] = 'Xác nhận mật khẩu không khớp';
        }
        
        // Cập nhật mật khẩu nếu không có lỗi
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                
                // Hash mật khẩu với cost cao hơn để tăng cường bảo mật
                $hash = password_hash($new_password, PASSWORD_DEFAULT, ['cost' => 12]);
                $stmt = $pdo->prepare("UPDATE Users SET password = ? WHERE user_id = ?");
                $stmt->execute([$hash, $userId]);
                
                // Xóa token sau khi đã đặt lại mật khẩu
                $stmt = $pdo->prepare("DELETE FROM Password_Resets WHERE user_id = ?");
                $stmt->execute([$userId]);
                
                // Ghi lại hoạt động này vào log nếu có bảng activity log
                // $stmt = $pdo->prepare("INSERT INTO User_Activity_Logs (user_id, activity_type, details, ip_address) VALUES (?, 'password_reset', 'Đặt lại mật khẩu thành công', ?)");
                // $stmt->execute([$userId, $_SERVER['REMOTE_ADDR']]);
                
                $pdo->commit();
                
                // Thông báo thành công
                $success = true;
            } catch (PDOException $e) {
                $pdo->rollBack();
                $errors['database'] = 'Lỗi khi cập nhật mật khẩu. Vui lòng thử lại sau.';
                error_log("Reset password error: " . $e->getMessage());
            }
        }
    }
} catch (PDOException $e) {
    $errors['database'] = 'Lỗi hệ thống. Vui lòng thử lại sau.';
    error_log("Database error in reset password: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = "Đặt lại mật khẩu - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<style>
    .reset-password-page {
        background-color: #f8f9fa;
        min-height: 100vh;
        padding: 80px 0;
    }
    
    .reset-password-container {
        max-width: 500px;
        margin: 0 auto;
    }
    
    .reset-password-card {
        background-color: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        overflow: hidden;
        border: none;
    }
    
    .reset-password-header {
        text-align: center;
        padding: 30px;
        border-bottom: 1px solid #f1f1f1;
    }
    
    .reset-password-header .logo {
        width: 120px;
        margin-bottom: 20px;
    }
    
    .reset-password-body {
        padding: 30px;
    }
    
    .reset-password-footer {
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
    
    .error-token {
        text-align: center;
        padding: 30px;
    }
    
    .error-token i {
        font-size: 50px;
        color: #dc3545;
        margin-bottom: 20px;
    }
    
    .password-field {
        position: relative;
    }
    
    .password-toggle {
        position: absolute;
        top: 50%;
        right: 10px;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #6c757d;
        cursor: pointer;
        z-index: 5;
    }
    
    .password-strength {
        margin-top: 8px;
        height: 5px;
        border-radius: 3px;
        transition: all 0.3s ease;
    }
    
    .strength-text {
        font-size: 0.8rem;
        font-weight: 500;
        margin-top: 5px;
        transition: all 0.3s ease;
    }
    
    .strength-weak {
        background-color: #dc3545;
        width: 30%;
    }
    
    .strength-medium {
        background-color: #ffc107;
        width: 60%;
    }
    
    .strength-strong {
        background-color: #28a745;
        width: 100%;
    }
    
    .password-tips {
        background-color: #f8f9fa;
        border-radius: 8px;
        padding: 15px;
        margin-top: 20px;
        margin-bottom: 20px;
    }
    
    .password-tips h6 {
        color: #0d6efd;
        margin-bottom: 10px;
    }
    
    .password-tips ul {
        padding-left: 20px;
        margin-bottom: 0;
    }
    
    .password-tips li {
        font-size: 0.85rem;
        color: #6c757d;
        margin-bottom: 5px;
    }
    
    @media (max-width: 576px) {
        .reset-password-page {
            padding: 40px 0;
        }
        
        .reset-password-container {
            max-width: 100%;
            padding: 0 15px;
        }
    }
</style>

<main class="reset-password-page">
    <div class="reset-password-container">
        <div class="card reset-password-card">
            <div class="reset-password-header">
                <img src="/assets/img/logo.png" alt="WebSaler Logo" class="logo">
                <h3>Đặt lại mật khẩu</h3>
                <p class="text-muted">Tạo mật khẩu mới cho tài khoản của bạn</p>
            </div>
            
            <div class="reset-password-body">
                <?php if ($success): ?>
                    <div class="success-message">
                        <i class="bx bx-check-circle"></i>
                        <h3>Đặt lại mật khẩu thành công!</h3>
                        <p>Mật khẩu của bạn đã được cập nhật an toàn. Bạn có thể đăng nhập với mật khẩu mới ngay bây giờ.</p>
                        <div class="d-grid gap-2">
                            <a href="/views/user/pages/login.php" class="btn btn-primary btn-lg">
                                <i class="bx bx-log-in me-1"></i> Đăng nhập ngay
                            </a>
                        </div>
                    </div>
                <?php elseif (!empty($errors['token'])): ?>
                    <div class="error-token">
                        <i class="bx bx-error-circle"></i>
                        <h4 class="mb-3"><?php echo $errors['token']; ?></h4>
                        
                        <?php if ($tokenExpired && !empty($email)): ?>
                            <p>Bạn có thể yêu cầu một liên kết mới bằng cách nhấp vào nút bên dưới.</p>
                            <form method="POST" action="/views/user/pages/forgot-password.php" class="mt-3">
                                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bx bx-mail-send me-1"></i> Gửi lại liên kết
                                </button>
                            </form>
                        <?php else: ?>
                            <p>Vui lòng thử lại hoặc yêu cầu một liên kết mới.</p>
                            <a href="/views/user/pages/forgot-password.php" class="btn btn-primary btn-lg mt-2">
                                <i class="bx bx-mail-send me-1"></i> Yêu cầu liên kết mới
                            </a>
                        <?php endif; ?>
                    </div>
                <?php elseif ($tokenValid): ?>
                    <div class="mb-4 text-center">
                        <p>Xin chào <strong><?php echo htmlspecialchars($userName); ?></strong>, bạn đang đặt lại mật khẩu cho tài khoản <strong><?php echo htmlspecialchars($email); ?></strong></p>
                    </div>

                    <?php if (!empty($errors['database'])): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="bx bx-error-circle me-1"></i> <?php echo $errors['database']; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" class="needs-validation" novalidate>
                        <div class="mb-4">
                            <label for="new_password" class="form-label">Mật khẩu mới</label>
                            <div class="password-field">
                                <input type="password" class="form-control <?php echo !empty($errors['new_password']) ? 'is-invalid' : ''; ?>" 
                                    id="new_password" name="new_password" placeholder="Nhập mật khẩu mới" required>
                                <button type="button" class="password-toggle" data-target="new_password">
                                    <i class="bx bx-hide"></i>
                                </button>
                                <?php if (!empty($errors['new_password'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo $errors['new_password']; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Password strength indicator -->
                            <div class="password-strength mt-2"></div>
                            <div class="strength-text small"></div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Xác nhận mật khẩu mới</label>
                            <div class="password-field">
                                <input type="password" class="form-control <?php echo !empty($errors['confirm_password']) ? 'is-invalid' : ''; ?>" 
                                    id="confirm_password" name="confirm_password" placeholder="Nhập lại mật khẩu mới" required>
                                <button type="button" class="password-toggle" data-target="confirm_password">
                                    <i class="bx bx-hide"></i>
                                </button>
                                <?php if (!empty($errors['confirm_password'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo $errors['confirm_password']; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="password-tips">
                            <h6><i class="bx bx-info-circle me-1"></i> Tiêu chuẩn mật khẩu an toàn</h6>
                            <ul>
                                <li>Ít nhất 8 ký tự</li>
                                <li>Ít nhất một chữ cái viết hoa (A-Z)</li>
                                <li>Ít nhất một chữ cái viết thường (a-z)</li>
                                <li>Ít nhất một chữ số (0-9)</li>
                                <li>Nên có ít nhất một ký tự đặc biệt (như @, #, $, %, &, *)</li>
                            </ul>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary py-2">
                                <i class="bx bx-lock-open me-1"></i> Đặt lại mật khẩu
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
            
            <div class="reset-password-footer">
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
    // Toggle hiển thị/ẩn mật khẩu
    const toggleButtons = document.querySelectorAll('.password-toggle');
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const passwordInput = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('bx-hide');
                icon.classList.add('bx-show');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('bx-show');
                icon.classList.add('bx-hide');
            }
        });
    });
    
    // Kiểm tra độ mạnh mật khẩu
    const newPasswordInput = document.getElementById('new_password');
    const strengthBar = document.querySelector('.password-strength');
    const strengthText = document.querySelector('.strength-text');
    
    if (newPasswordInput && strengthBar && strengthText) {
        newPasswordInput.addEventListener('input', function() {
            const password = this.value;
            let score = 0;
            const feedbacks = [];
            
            // Kiểm tra độ dài
            if (password.length < 8) {
                feedbacks.push('Cần ít nhất 8 ký tự');
            } else {
                score += 1;
            }
            
            // Kiểm tra chữ cái thường
            if (!/[a-z]/.test(password)) {
                feedbacks.push('Cần ít nhất một chữ cái thường');
            } else {
                score += 1;
            }
            
            // Kiểm tra chữ cái hoa
            if (!/[A-Z]/.test(password)) {
                feedbacks.push('Cần ít nhất một chữ cái hoa');
            } else {
                score += 1;
            }
            
            // Kiểm tra chữ số
            if (!/[0-9]/.test(password)) {
                feedbacks.push('Cần ít nhất một chữ số');
            } else {
                score += 1;
            }
            
            // Kiểm tra ký tự đặc biệt
            if (!/[^A-Za-z0-9]/.test(password)) {
                feedbacks.push('Nên có ít nhất một ký tự đặc biệt');
            } else {
                score += 1;
            }
            
            // Hiển thị gợi ý cụ thể nếu cần
            const requirementsList = document.querySelectorAll('.password-tips li');
            requirementsList.forEach((item, index) => {
                if (index < feedbacks.length) {
                    item.innerHTML = feedbacks[index];
                    item.style.color = '#dc3545';
                } else {
                    item.style.color = '#6c757d';
                }
            });
            
            // Cập nhật thanh độ mạnh và thông báo
            strengthBar.className = 'password-strength';
            
            if (password.length === 0) {
                strengthBar.style.width = '0%';
                strengthText.textContent = '';
            } else if (score < 3) {
                strengthBar.classList.add('strength-weak');
                strengthText.textContent = 'Yếu';
                strengthText.style.color = '#dc3545';
            } else if (score < 5) {
                strengthBar.classList.add('strength-medium');
                strengthText.textContent = 'Trung bình';
                strengthText.style.color = '#ffc107';
            } else {
                strengthBar.classList.add('strength-strong');
                strengthText.textContent = 'Mạnh';
                strengthText.style.color = '#28a745';
            }
        });
    }
    
    // Form validation
    const form = document.querySelector('form');
    const confirmPassword = document.getElementById('confirm_password');
    
    if (form && confirmPassword && newPasswordInput) {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            // Kiểm tra mật khẩu xác nhận có khớp không
            if (newPasswordInput.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Mật khẩu xác nhận không khớp');
                e.preventDefault();
            } else {
                confirmPassword.setCustomValidity('');
            }
            
            form.classList.add('was-validated');
        });
        
        // Xử lý reset validation khi nhập lại
        newPasswordInput.addEventListener('input', function() {
            if (confirmPassword.value) {
                if (this.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Mật khẩu xác nhận không khớp');
                } else {
                    confirmPassword.setCustomValidity('');
                }
            }
        });
        
        confirmPassword.addEventListener('input', function() {
            if (this.value !== newPasswordInput.value) {
                this.setCustomValidity('Mật khẩu xác nhận không khớp');
            } else {
                this.setCustomValidity('');
            }
        });
    }
    
    // Add auto-focus to first input when page loads
    window.addEventListener('load', function() {
        const firstInput = document.querySelector('form input:first-of-type');
        if (firstInput) {
            firstInput.focus();
        }
    });
    
    // Add countdown timer for token expiration if needed
    if (document.querySelector('.reset-password-body') && !document.querySelector('.success-message') && !document.querySelector('.error-token')) {
        // Token is valid, add a countdown timer for expiration
        const timerContainer = document.createElement('div');
        timerContainer.className = 'text-center mb-4 text-muted small';
        timerContainer.innerHTML = '<i class="bx bx-time-five me-1"></i> Liên kết này sẽ hết hạn sau <span id="countdown">60:00</span>';
        
        const headerElement = document.querySelector('.reset-password-header');
        headerElement.parentNode.insertBefore(timerContainer, headerElement.nextSibling);
        
        // Set up countdown timer (60 minutes)
        let timeLeft = 60 * 60;
        const countdownElement = document.getElementById('countdown');
        
        const countdownTimer = setInterval(function() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            
            countdownElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                clearInterval(countdownTimer);
                window.location.reload(); // Reload to show expired message
            }
            
            timeLeft--;
        }, 1000);
    }
});
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?> 