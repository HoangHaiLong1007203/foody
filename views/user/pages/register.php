<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Require helper mail (thay đổi dòng này)
require_once __DIR__ . '/../../../utils/mail_helper.php';

// Kiểm tra nếu người dùng đã đăng nhập
if (isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

// Xử lý form đăng ký
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = require_once __DIR__ . '/../../../config/database.php';

        // Lấy dữ liệu từ form
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        // Validate input
        if (empty($first_name)) {
            $errors['first_name'] = 'Vui lòng nhập họ';
        }

        if (empty($last_name)) {
            $errors['last_name'] = 'Vui lòng nhập tên';
        }

        if (empty($username)) {
            $errors['username'] = 'Vui lòng nhập tên đăng nhập';
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            $errors['username'] = 'Tên đăng nhập chỉ được chứa chữ cái, số và dấu gạch dưới, độ dài từ 3-20 ký tự';
        } else {
            // Kiểm tra username đã tồn tại chưa
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                $errors['username'] = 'Tên đăng nhập này đã được sử dụng';
            }
        }

        if (empty($email)) {
            $errors['email'] = 'Vui lòng nhập email';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không hợp lệ';
        } else {
            // Kiểm tra email đã tồn tại chưa
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                $errors['email'] = 'Email này đã được sử dụng';
            }
        }

        if (!empty($phone) && !preg_match('/^[0-9]{10,11}$/', $phone)) {
            $errors['phone'] = 'Số điện thoại không hợp lệ';
        }

        if (empty($password)) {
            $errors['password'] = 'Vui lòng nhập mật khẩu';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Mật khẩu phải có ít nhất 8 ký tự';
        }

        if ($password !== $password_confirm) {
            $errors['password_confirm'] = 'Xác nhận mật khẩu không khớp';
        }

        // Nếu không có lỗi, tiến hành đăng ký
        if (empty($errors)) {
            // Mã hóa mật khẩu
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Tạo token xác minh email
            $verification_token = bin2hex(random_bytes(32));
            
            // Thêm người dùng mới với trạng thái chưa kích hoạt
            $stmt = $pdo->prepare("
                INSERT INTO Users (username, password, email, first_name, last_name, phone, role, status, remember_token) 
                VALUES (?, ?, ?, ?, ?, ?, 'customer', 'inactive', ?)
            ");
            
            $stmt->execute([
                $username,
                $hashed_password,
                $email,
                $first_name,
                $last_name,
                $phone,
                $verification_token
            ]);
            
            $user_id = $pdo->lastInsertId();
            
            // Tạo link xác minh email
            $verificationLink = 'http://' . $_SERVER['HTTP_HOST'] . '/views/user/pages/verify-email.php?token=' . $verification_token;
            
            // Thiết lập nội dung email
            $subject = 'Xác minh tài khoản - WebSaler';
            $fullName = $first_name . ' ' . $last_name;
            
            $message = "
            <div style='max-width:600px; margin:0 auto; font-family:Arial, sans-serif;'>
                <div style='background:#3498db; color:white; padding:20px; text-align:center;'>
                    <h1>Xác minh tài khoản WebSaler</h1>
                </div>
                <div style='padding:20px; border:1px solid #ddd; background:#fff;'>
                    <p>Xin chào <strong>{$fullName}</strong>,</p>
                    <p>Cảm ơn bạn đã đăng ký tài khoản tại WebSaler. Để hoàn tất quá trình đăng ký, vui lòng xác minh địa chỉ email của bạn bằng cách nhấp vào nút bên dưới:</p>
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
            
            // Hiển thị trang thành công
            $success = true;
        }
    } catch (PDOException $e) {
        $errors['database'] = 'Lỗi hệ thống: ' . $e->getMessage();
    }
}

// Thiết lập tiêu đề trang
$pageTitle = "Đăng ký - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <?php if ($success): ?>
                <div class="card shadow-sm">
                    <div class="card-body p-4 p-md-5 text-center">
                        <div class="mb-4">
                            <i class="bx bx-check-circle text-success" style="font-size: 5rem;"></i>
                        </div>
                        <h1 class="h3 fw-bold mb-3">Đăng ký thành công!</h1>
                        <p class="mb-4">Chúng tôi đã gửi một email xác minh đến địa chỉ <strong><?php echo htmlspecialchars($email); ?></strong>. Vui lòng kiểm tra hộp thư đến và nhấp vào liên kết xác minh để kích hoạt tài khoản của bạn.</p>
                        <div class="alert alert-warning">
                            <p class="mb-0"><i class="bx bx-info-circle me-2"></i> Nếu bạn không thấy email trong hộp thư đến, vui lòng kiểm tra thư mục spam hoặc thùng rác.</p>
                        </div>
                        <a href="/views/user/pages/login.php" class="btn btn-primary mt-3">Đi đến trang đăng nhập</a>
                    </div>
                </div>
                <?php else: ?>
                <div class="card shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <h1 class="h3 fw-bold">Đăng ký tài khoản</h1>
                            <p class="text-muted">Tạo tài khoản mới để mua sắm và theo dõi đơn hàng dễ dàng hơn</p>
                        </div>
                        
                        <?php if (!empty($errors['database'])): ?>
                            <div class="alert alert-danger">
                                <?php echo $errors['database']; ?>
                            </div>
                        <?php endif; ?>

                        <form id="registerForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" class="needs-validation" novalidate>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="first_name" class="form-label">Họ <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?php echo !empty($errors['first_name']) ? 'is-invalid' : ''; ?>" id="first_name" name="first_name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['first_name'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo $errors['first_name']; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-6">
                                    <label for="last_name" class="form-label">Tên <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?php echo !empty($errors['last_name']) ? 'is-invalid' : ''; ?>" id="last_name" name="last_name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['last_name'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo $errors['last_name']; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-6">
                                    <label for="username" class="form-label">Tên đăng nhập <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?php echo !empty($errors['username']) ? 'is-invalid' : ''; ?>" id="username" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['username'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo $errors['username']; ?>
                                        </div>
                                    <?php endif; ?>
                                    <small class="form-text text-muted">Chỉ được chứa chữ cái, số và dấu gạch dưới, độ dài từ 3-20 ký tự</small>
                                </div>
                                
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control <?php echo !empty($errors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['email'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo $errors['email']; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Số điện thoại</label>
                                    <input type="tel" class="form-control <?php echo !empty($errors['phone']) ? 'is-invalid' : ''; ?>" id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                                    <?php if (!empty($errors['phone'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo $errors['phone']; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-6">
                                    <label for="password" class="form-label">Mật khẩu <span class="text-danger">*</span></label>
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
                                
                                <div class="col-md-6">
                                    <label for="password_confirm" class="form-label">Xác nhận mật khẩu <span class="text-danger">*</span></label>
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
                                
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                        <label class="form-check-label" for="terms">
                                            Tôi đồng ý với <a href="/views/user/pages/terms.php" target="_blank">Điều khoản dịch vụ</a> và <a href="/views/user/pages/privacy.php" target="_blank">Chính sách bảo mật</a>
                                        </label>
                                        <div class="invalid-feedback">
                                            Bạn phải đồng ý với điều khoản để tiếp tục
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-12">
                                    <div class="d-grid mt-3">
                                        <button type="submit" class="btn btn-primary py-2">Đăng ký</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4">
                            <p>Đã có tài khoản? <a href="/views/user/pages/login.php" class="text-primary">Đăng nhập</a></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>

<!-- Script riêng cho trang đăng ký -->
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
    const form = document.getElementById('registerForm');
    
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