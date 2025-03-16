<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: /views/user/pages/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';

    // Lấy thông tin người dùng
    $stmt = $pdo->prepare("SELECT * FROM Users WHERE user_id = ? AND deleted_at IS NULL");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // Nếu không tìm thấy user, đăng xuất và chuyển về trang đăng nhập
        header('Location: /views/user/pages/logout.php');
        exit;
    }

    // Xử lý cập nhật mật khẩu
    $success = false;
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Lấy dữ liệu từ form
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate dữ liệu
        if (empty($current_password)) {
            $errors['current_password'] = 'Vui lòng nhập mật khẩu hiện tại';
        } elseif (!password_verify($current_password, $user['password'])) {
            $errors['current_password'] = 'Mật khẩu hiện tại không đúng';
        }
        
        if (empty($new_password)) {
            $errors['new_password'] = 'Vui lòng nhập mật khẩu mới';
        } elseif (strlen($new_password) < 8) {
            $errors['new_password'] = 'Mật khẩu mới phải có ít nhất 8 ký tự';
        } elseif (!preg_match('/[A-Z]/', $new_password) || 
                  !preg_match('/[a-z]/', $new_password) || 
                  !preg_match('/[0-9]/', $new_password)) {
            $errors['new_password'] = 'Mật khẩu phải chứa ít nhất một chữ hoa, một chữ thường và một số';
        }
        
        if (empty($confirm_password)) {
            $errors['confirm_password'] = 'Vui lòng xác nhận mật khẩu mới';
        } elseif ($new_password !== $confirm_password) {
            $errors['confirm_password'] = 'Xác nhận mật khẩu không khớp';
        }
        
        // Cập nhật mật khẩu nếu không có lỗi
        if (empty($errors)) {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE Users SET password = ? WHERE user_id = ?");
            $stmt->execute([$hash, $_SESSION['user_id']]);
            
            // Thông báo thành công
            $success = true;
            
            // Xóa trường mật khẩu để tránh hiển thị lại trong form
            $_POST = array();
        }
    }
    
} catch (PDOException $e) {
    $errors['database'] = 'Lỗi hệ thống: ' . $e->getMessage();
}

// Thiết lập tiêu đề trang
$pageTitle = "Đổi mật khẩu - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<style>
    /* Giữ nguyên CSS từ trang profile để đảm bảo tính nhất quán */
    body {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }
    
    .container {
        width: 100%;
        padding-right: var(--bs-gutter-x, 0.75rem);
        padding-left: var(--bs-gutter-x, 0.75rem);
        margin-right: auto;
        margin-left: auto;
    }
    
    /* Đảm bảo các hàng luôn căn giữa */
    .row {
        display: flex;
        flex-wrap: wrap;
        margin-right: calc(var(--bs-gutter-x) * -0.5);
        margin-left: calc(var(--bs-gutter-x) * -0.5);
        justify-content: center; /* Luôn căn giữa các cột */
    }
    
    /* Căn lề cho các cột */
    .row > * {
        padding-right: calc(var(--bs-gutter-x) * 0.5);
        padding-left: calc(var(--bs-gutter-x) * 0.5);
    }
    
    /* Đảm bảo main content luôn chiếm full width */
    main {
        width: 100%;
    }
    
    /* Đảm bảo các card không lệch */
    .card {
        width: 100%;
    }
    
    /* CSS cho trang đổi mật khẩu */
    .account-page .card {
        border: none;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        border-radius: 10px;
        overflow: hidden;
    }
    
    .account-page .card-header {
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        padding: 20px;
    }
    
    .account-page .card-body {
        padding: 30px;
    }
    
    .account-menu .list-group-item {
        border: none;
        padding: 10px 15px;
        margin-bottom: 5px;
        border-radius: 8px !important;
        transition: all 0.2s ease;
    }
    
    .account-menu .list-group-item a {
        color: #495057;
        text-decoration: none;
        display: block;
    }
    
    .account-menu .list-group-item.active {
        background-color: rgba(13, 110, 253, 0.1);
    }
    
    .account-menu .list-group-item.active a {
        color: #0d6efd;
        font-weight: 500;
    }
    
    .account-avatar {
        width: 80px;
        height: 80px;
        overflow: hidden;
        margin: 0 auto;
    }
    
    .account-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid #fff;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    
    /* Password strength indicator */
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
    
    /* Password toggle buttons */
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
        z-index: 10;
    }
    
    .form-floating .password-toggle {
        top: 55%;
    }
    
    .password-field .form-control {
        padding-right: 40px;
    }
    
    /* Animation */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .alert, .password-tips {
        animation: fadeIn 0.4s ease-out;
    }
</style>

<main class="account-page py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-3">
                <!-- Sidebar tài khoản -->
                <div class="card account-sidebar mb-4">
                    <div class="card-body p-4">
                        <div class="account-user text-center mb-4">
                            <div class="account-avatar mb-3">
                                <img src="<?php echo $user['avatar'] ? htmlspecialchars($user['avatar']) : '/assets/img/avatar-default.png'; ?>" alt="Avatar" class="rounded-circle">
                            </div>
                            <h5 class="account-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h5>
                            <p class="account-email text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                        
                        <div class="account-menu">
                            <ul class="list-group">
                                <li class="list-group-item">
                                    <a href="/views/user/pages/profile.php"><i class="bx bx-user me-2"></i> Thông tin tài khoản</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/addresses.php"><i class="bx bx-map me-2"></i> Địa chỉ giao hàng</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/orders.php"><i class="bx bx-package me-2"></i> Đơn hàng của tôi</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/wishlist.php"><i class="bx bx-heart me-2"></i> Sản phẩm yêu thích</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/reviews.php"><i class="bx bx-star me-2"></i> Đánh giá của tôi</a>
                                </li>
                                <li class="list-group-item active">
                                    <a href="/views/user/pages/change-password.php"><i class="bx bx-lock me-2"></i> Đổi mật khẩu</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/logout.php" class="text-danger"><i class="bx bx-log-out me-2"></i> Đăng xuất</a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-9">
                <!-- Nội dung trang đổi mật khẩu -->
                <div class="card">
                    <div class="card-header bg-white">
                            <h4 class="mb-0 d-flex align-items-center">
                            <i class="bx bx-lock-alt me-2 text-primary"></i>
                                Đổi mật khẩu
                            </h4>
                        </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bx bx-check-circle me-1"></i> Mật khẩu của bạn đã được cập nhật thành công!
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($errors['database'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bx bx-error-circle me-1"></i> <?php echo $errors['database']; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form id="changePasswordForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="needs-validation" novalidate>
                            <div class="row">
                                <div class="col-lg-7">
                                    <div class="mb-4">
                                        <label for="current_password" class="form-label">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                                        <div class="password-field">
                                            <input type="password" class="form-control <?php echo !empty($errors['current_password']) ? 'is-invalid' : ''; ?>" 
                                                id="current_password" name="current_password" required>
                                            <button type="button" class="password-toggle" data-target="current_password">
                                                <i class="bx bx-hide"></i>
                                            </button>
                                            <?php if (!empty($errors['current_password'])): ?>
                                                <div class="invalid-feedback">
                                                    <?php echo $errors['current_password']; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="new_password" class="form-label">Mật khẩu mới <span class="text-danger">*</span></label>
                                        <div class="password-field">
                                            <input type="password" class="form-control <?php echo !empty($errors['new_password']) ? 'is-invalid' : ''; ?>" 
                                                id="new_password" name="new_password" required>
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
                                        <label for="confirm_password" class="form-label">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                                        <div class="password-field">
                                            <input type="password" class="form-control <?php echo !empty($errors['confirm_password']) ? 'is-invalid' : ''; ?>" 
                                                id="confirm_password" name="confirm_password" required>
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
                                    
                                    <div class="mt-4">
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="bx bx-lock me-1"></i> Cập nhật mật khẩu
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="col-lg-5">
                                    <div class="password-tips">
                                        <h6><i class="bx bx-info-circle me-1"></i> Tiêu chuẩn mật khẩu an toàn</h6>
                                        <ul>
                                            <li>Ít nhất 8 ký tự</li>
                                            <li>Ít nhất một chữ cái viết hoa (A-Z)</li>
                                            <li>Ít nhất một chữ cái viết thường (a-z)</li>
                                            <li>Ít nhất một chữ số (0-9)</li>
                                            <li>Nên có ít nhất một ký tự đặc biệt (như @, #, $, %, &, *)</li>
                                            <li>Không nên sử dụng thông tin cá nhân dễ đoán như tên, ngày sinh</li>
                                            <li>Không nên sử dụng những mật khẩu phổ biến dễ đoán</li>
                                        </ul>
                                        
                                        <hr class="my-3">
                                        
                                        <p class="small text-muted mb-0"><i class="bx bx-shield-quarter me-1"></i> Mật khẩu của bạn được mã hóa an toàn bằng thuật toán mã hóa một chiều. Chúng tôi không thể xem được mật khẩu của bạn.</p>
                                    </div>
                                    
                                    <div class="text-center mt-4">
                                        <a href="/views/user/pages/forgot-password.php" class="btn btn-link text-decoration-none">
                                            <i class="bx bx-help-circle me-1"></i> Quên mật khẩu?
                                        </a>
                            </div>
                            </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Đảm bảo container luôn căn giữa
    function fixAlignment() {
        document.querySelectorAll('.container').forEach(container => {
            container.style.marginLeft = 'auto';
            container.style.marginRight = 'auto';
        });
        
        document.querySelectorAll('.row').forEach(row => {
            if (!row.classList.contains('justify-content-center') && 
                row.closest('.account-page')) {
                row.classList.add('justify-content-center');
            }
        });
    }
    
    // Gọi hàm căn chỉnh khi trang tải xong
    fixAlignment();
    
    // Chạy lại khi window resize để đảm bảo layout đúng
    window.addEventListener('resize', fixAlignment);
    
    // Chạy lại sau khi trang đã load hoàn toàn
    window.addEventListener('load', fixAlignment);
    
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
            
            // Kiểm tra độ dài
            if (password.length >= 8) {
                score += 1;
            }
            
            // Kiểm tra chữ cái thường
            if (/[a-z]/.test(password)) {
                score += 1;
            }
            
            // Kiểm tra chữ cái hoa
            if (/[A-Z]/.test(password)) {
                score += 1;
            }
            
            // Kiểm tra chữ số
            if (/[0-9]/.test(password)) {
                score += 1;
            }
            
            // Kiểm tra ký tự đặc biệt
            if (/[^A-Za-z0-9]/.test(password)) {
                score += 1;
            }
            
            // Cập nhật thanh độ mạnh và thông báo
            strengthBar.className = 'password-strength';
            strengthText.textContent = '';
            
            if (password.length === 0) {
                strengthBar.style.width = '0%';
                strengthText.textContent = '';
            } else if (score < 2) {
                strengthBar.classList.add('strength-weak');
                strengthText.textContent = 'Yếu';
                strengthText.style.color = '#dc3545';
            } else if (score < 4) {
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
    const form = document.getElementById('changePasswordForm');
    const confirmPassword = document.getElementById('confirm_password');
        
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
    
    // Đánh dấu các thông báo để tự động ẩn sau 5 giây
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?> 