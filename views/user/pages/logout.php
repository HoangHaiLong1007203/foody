<?php
session_start();

// Kiểm tra nếu người dùng chưa đăng nhập, chuyển hướng về trang chủ
if (!isset($_SESSION['user_id'])) {
    header("Location: /index.php");
    exit;
}

// Lưu tên người dùng để hiển thị thông báo
$username = $_SESSION['username'] ?? '';

// Hủy tất cả các biến session
$_SESSION = array();

// Xóa cookie session nếu có
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Xóa cookie remember token nếu có
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 42000, '/');
}

// Hủy phiên
session_destroy();

// Tạo thông báo đăng xuất thành công
$_SESSION['logout_message'] = "Bạn đã đăng xuất thành công!";
$_SESSION['logout_username'] = $username;

// Chuyển hướng về trang chủ
header("Location: /index.php?logged_out=true");
exit;