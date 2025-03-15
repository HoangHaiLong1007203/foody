<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra nếu người dùng đã đăng nhập
if (isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

// Xử lý form đăng nhập
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = require_once __DIR__ . '/../../../config/database.php';

        // Lấy dữ liệu từ form
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']) ? true : false;

        // Validate input
        if (empty($username)) {
            $errors['username'] = 'Vui lòng nhập tên đăng nhập hoặc email';
        }

        if (empty($password)) {
            $errors['password'] = 'Vui lòng nhập mật khẩu';
        }

        // Nếu không có lỗi, tiến hành kiểm tra đăng nhập
        if (empty($errors)) {
            // Lưu thông tin đăng nhập không thành công
            $ip = $_SERVER['REMOTE_ADDR'];
            $stmt = $pdo->prepare("INSERT INTO Login_Attempts (username, ip_address) VALUES (?, ?)");
            $stmt->execute([$username, $ip]);

            // Kiểm tra giới hạn số lần đăng nhập
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Login_Attempts WHERE username = ? AND ip_address = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
            $stmt->execute([$username, $ip]);
            $attempt_count = $stmt->fetchColumn();

            if ($attempt_count > 5) {
                $errors['login'] = 'Bạn đã vượt quá số lần đăng nhập cho phép. Vui lòng thử lại sau 15 phút.';
            } else {
                // Kiểm tra tên đăng nhập hoặc email
                $stmt = $pdo->prepare("SELECT * FROM Users WHERE (username = ? OR email = ?) AND deleted_at IS NULL LIMIT 1");
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password'])) {
                    // Kiểm tra trạng thái tài khoản
                    if ($user['status'] === 'inactive') {
                        $errors['login'] = 'Tài khoản của bạn chưa được kích hoạt. Vui lòng kiểm tra email để xác minh tài khoản hoặc <a href="/views/user/pages/resend-verification.php">gửi lại email xác minh</a>.';
                    } elseif ($user['status'] === 'banned') {
                        $errors['login'] = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên để biết thêm chi tiết.';
                    } else {
                        // Đăng nhập thành công
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];

                        // Cập nhật last_login
                        $stmt = $pdo->prepare("UPDATE Users SET last_login = NOW() WHERE user_id = ?");
                        $stmt->execute([$user['user_id']]);

                        // Xóa các lần đăng nhập không thành công
                        $stmt = $pdo->prepare("DELETE FROM Login_Attempts WHERE username = ? AND ip_address = ?");
                        $stmt->execute([$username, $ip]);

                        // Tạo remember token nếu được chọn
                        if ($remember) {
                            $token = bin2hex(random_bytes(32));
                            $stmt = $pdo->prepare("UPDATE Users SET remember_token = ? WHERE user_id = ?");
                            $stmt->execute([$token, $user['user_id']]);

                            // Lưu cookie remember trong 30 ngày
                            setcookie('remember_token', $token, time() + 30 * 24 * 60 * 60, '/', '', true, true);
                        }

                        // Chuyển hướng tùy theo vai trò người dùng
                        if ($user['role'] === 'admin' || $user['role'] === 'staff') {
                            header('Location: /index.php');
                        } else {
                            // Kiểm tra và chuyển hướng trở lại trang trước đó nếu có
                            if (isset($_GET['redirect']) && !empty($_GET['redirect'])) {
                                header('Location: ' . $_GET['redirect']);
                            } else {
                                header('Location: /index.php');
                            }
                        }
                        exit;
                    }
                } else {
                    $errors['login'] = 'Tên đăng nhập hoặc mật khẩu không chính xác';
                }
            }
        }
    } catch (PDOException $e) {
        $errors['database'] = 'Lỗi hệ thống: ' . $e->getMessage();
    }
}

// Thiết lập tiêu đề trang
$pageTitle = "Đăng nhập - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <h1 class="h3 fw-bold">Đăng nhập</h1>
                            <p class="text-muted">Vui lòng đăng nhập để tiếp tục</p>
                        </div>

                        <?php if (!empty($errors['login']) || !empty($errors['database'])): ?>
                            <div class="alert alert-danger">
                                <?php echo !empty($errors['login']) ? $errors['login'] : $errors['database']; ?>
                            </div>
                        <?php endif; ?>

                        <form id="loginForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" class="needs-validation" novalidate>
                            <div class="mb-3">
                                <label for="username" class="form-label">Tên đăng nhập hoặc Email</label>
                                <input type="text" class="form-control <?php echo !empty($errors['username']) ? 'is-invalid' : ''; ?>" id="username" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                                <?php if (!empty($errors['username'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo $errors['username']; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Mật khẩu</label>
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
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">
                                        Ghi nhớ đăng nhập
                                    </label>
                                </div>
                                <a href="/views/user/pages/forgot-password.php" class="text-primary">Quên mật khẩu?</a>
                            </div>

                            <div class="d-grid mb-4">
                                <button type="submit" class="btn btn-primary py-2">Đăng nhập</button>
                            </div>

                            <div class="text-center">
                                <p>Chưa có tài khoản? <a href="/views/user/pages/register.php" class="text-primary">Đăng ký</a></p>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>

<!-- Script riêng cho trang đăng nhập -->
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
    const form = document.getElementById('loginForm');
    
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        form.classList.add('was-validated');
    }, false);
});
</script> 