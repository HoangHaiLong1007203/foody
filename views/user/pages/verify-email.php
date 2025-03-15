<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Xử lý xác minh email
$token = $_GET['token'] ?? '';
$verified = false;
$expired = false;
$error = false;
$user = null;

if (empty($token)) {
    $error = true;
    $errorMessage = 'Token xác minh không hợp lệ';
} else {
    try {
        $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
        
        // Tìm người dùng với token tương ứng
        $stmt = $pdo->prepare("
            SELECT user_id, username, email, first_name, last_name, status, created_at 
            FROM Users 
            WHERE remember_token = ? AND status = 'inactive' AND deleted_at IS NULL 
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Kiểm tra token có hết hạn chưa (24 giờ)
            $createdTime = strtotime($user['created_at']);
            $currentTime = time();
            $expiryTime = $createdTime + (24 * 60 * 60); // 24 giờ
            
            if ($currentTime <= $expiryTime) {
                // Cập nhật trạng thái người dùng thành active và đặt thời gian xác minh email
                $stmt = $pdo->prepare("
                    UPDATE Users 
                    SET 
                        status = 'active',
                        email_verified_at = NOW(),
                        remember_token = NULL 
                    WHERE user_id = ?
                ");
                $stmt->execute([$user['user_id']]);
                
                $verified = true;
            } else {
                // Token đã hết hạn
                $expired = true;
            }
        } else {
            // Không tìm thấy người dùng hoặc token không hợp lệ
            $error = true;
            $errorMessage = 'Token xác minh không hợp lệ hoặc tài khoản đã được xác minh';
        }
    } catch (PDOException $e) {
        $error = true;
        $errorMessage = 'Lỗi hệ thống: ' . $e->getMessage();
    }
}

// Thiết lập tiêu đề trang
$pageTitle = "Xác minh tài khoản - WebSaler";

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
                    <div class="card-body p-4 p-md-5 text-center">
                        <?php if ($verified): ?>
                            <div class="mb-4">
                                <i class="bx bx-check-circle text-success" style="font-size: 5rem;"></i>
                            </div>
                            <h1 class="h3 fw-bold mb-3">Xác minh thành công!</h1>
                            <p class="mb-4">Tài khoản của bạn đã được xác minh thành công. Bây giờ bạn đã có thể đăng nhập và sử dụng đầy đủ các tính năng của WebSaler.</p>
                            <a href="/views/user/pages/login.php" class="btn btn-primary mt-3">Đăng nhập ngay</a>
                        <?php elseif ($expired): ?>
                            <div class="mb-4">
                                <i class="bx bx-time text-warning" style="font-size: 5rem;"></i>
                            </div>
                            <h1 class="h3 fw-bold mb-3">Liên kết đã hết hạn</h1>
                            <p class="mb-4">Liên kết xác minh đã hết hạn. Vui lòng yêu cầu liên kết mới để tiếp tục.</p>
                            <form action="/views/user/pages/resend-verification.php" method="post" class="d-inline">
                                <?php if ($user): ?>
                                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
                                <?php endif; ?>
                                <button type="submit" class="btn btn-primary mt-3">Gửi lại email xác minh</button>
                            </form>
                        <?php else: ?>
                            <div class="mb-4">
                                <i class="bx bx-error-circle text-danger" style="font-size: 5rem;"></i>
                            </div>
                            <h1 class="h3 fw-bold mb-3">Xác minh thất bại</h1>
                            <p class="mb-4"><?php echo $errorMessage ?? 'Đã xảy ra lỗi khi xác minh tài khoản của bạn.'; ?></p>
                            <a href="/views/user/pages/login.php" class="btn btn-primary mt-3">Quay lại trang đăng nhập</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/user/layouts/footer.php'; ?> 