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
    
    // Lấy danh sách địa chỉ của người dùng
    $stmt = $pdo->prepare("SELECT * FROM User_Addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Biến để lưu trạng thái thông báo
    $success = false;
    $error = false;
    $errorMsg = '';
    $successMsg = '';
    
    // Xử lý thêm/sửa địa chỉ
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            // XỬ LÝ THÊM/SỬA ĐỊA CHỈ
            if ($_POST['action'] === 'create' || $_POST['action'] === 'update') {
                $address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;
                $receiver_name = trim($_POST['receiver_name'] ?? '');
                $receiver_phone = trim($_POST['receiver_phone'] ?? '');
                $province = trim($_POST['province'] ?? '');
                $district = trim($_POST['district'] ?? '');
                $ward = trim($_POST['ward'] ?? '');
                $address_detail = trim($_POST['address_detail'] ?? '');
                $is_default = isset($_POST['is_default']) ? 1 : 0;
                
                // Validate dữ liệu
                if (empty($receiver_name)) {
                    $error = true;
                    $errorMsg = 'Vui lòng nhập tên người nhận';
                } elseif (empty($receiver_phone)) {
                    $error = true;
                    $errorMsg = 'Vui lòng nhập số điện thoại người nhận';
                } elseif (!preg_match('/^[0-9]{10,11}$/', $receiver_phone)) {
                    $error = true;
                    $errorMsg = 'Số điện thoại không hợp lệ';
                } elseif (empty($province)) {
                    $error = true;
                    $errorMsg = 'Vui lòng chọn tỉnh/thành phố';
                } elseif (empty($district)) {
                    $error = true;
                    $errorMsg = 'Vui lòng chọn quận/huyện';
                } elseif (empty($ward)) {
                    $error = true;
                    $errorMsg = 'Vui lòng chọn phường/xã';
                } elseif (empty($address_detail)) {
                    $error = true;
                    $errorMsg = 'Vui lòng nhập địa chỉ chi tiết';
                } else {
                    try {
                        // Nếu địa chỉ này được đánh dấu là mặc định, cập nhật tất cả các địa chỉ khác thành không mặc định
                        if ($is_default) {
                            $stmt = $pdo->prepare("UPDATE User_Addresses SET is_default = 0 WHERE user_id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                        }
                        
                        if ($_POST['action'] === 'create') {
                            // Thêm địa chỉ mới
                            $stmt = $pdo->prepare("
                                INSERT INTO User_Addresses 
                                    (user_id, receiver_name, receiver_phone, province, district, ward, address_detail, is_default) 
                                VALUES 
                                    (?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([
                                $_SESSION['user_id'],
                                $receiver_name,
                                $receiver_phone,
                                $province,
                                $district,
                                $ward,
                                $address_detail,
                                $is_default
                            ]);
                            
                            $success = true;
                            $successMsg = 'Thêm địa chỉ mới thành công!';
                        } else {
                            // Cập nhật địa chỉ
                            $stmt = $pdo->prepare("
                                UPDATE User_Addresses SET 
                                    receiver_name = ?,
                                    receiver_phone = ?,
                                    province = ?,
                                    district = ?,
                                    ward = ?,
                                    address_detail = ?,
                                    is_default = ?
                                WHERE address_id = ? AND user_id = ?
                            ");
                            $stmt->execute([
                                $receiver_name,
                                $receiver_phone,
                                $province,
                                $district,
                                $ward,
                                $address_detail,
                                $is_default,
                                $address_id,
                                $_SESSION['user_id']
                            ]);
                            
                            $success = true;
                            $successMsg = 'Cập nhật địa chỉ thành công!';
                        }
                        
                        // Refresh danh sách địa chỉ
                        $stmt = $pdo->prepare("SELECT * FROM User_Addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
                        $stmt->execute([$_SESSION['user_id']]);
                        $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    } catch (PDOException $e) {
                        $error = true;
                        $errorMsg = 'Lỗi hệ thống: ' . $e->getMessage();
                    }
                }
            }
            
            // XỬ LÝ XÓA ĐỊA CHỈ
            if ($_POST['action'] === 'delete' && isset($_POST['address_id'])) {
                $address_id = intval($_POST['address_id']);
                
                try {
                    // Kiểm tra địa chỉ có thuộc về người dùng này không
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM User_Addresses WHERE address_id = ? AND user_id = ?");
                    $stmt->execute([$address_id, $_SESSION['user_id']]);
                    $count = $stmt->fetchColumn();
                    
                    if ($count > 0) {
                        // Xóa địa chỉ
                        $stmt = $pdo->prepare("DELETE FROM User_Addresses WHERE address_id = ? AND user_id = ?");
                        $stmt->execute([$address_id, $_SESSION['user_id']]);
                        
                        $success = true;
                        $successMsg = 'Xóa địa chỉ thành công!';
                        
                        // Refresh danh sách địa chỉ
                        $stmt = $pdo->prepare("SELECT * FROM User_Addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
                        $stmt->execute([$_SESSION['user_id']]);
                        $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    } else {
                        $error = true;
                        $errorMsg = 'Địa chỉ không tồn tại hoặc không thuộc về bạn!';
                    }
                } catch (PDOException $e) {
                    $error = true;
                    $errorMsg = 'Lỗi hệ thống: ' . $e->getMessage();
                }
            }
            
            // XỬ LÝ ĐẶT ĐỊA CHỈ MẶC ĐỊNH
            if ($_POST['action'] === 'set_default' && isset($_POST['address_id'])) {
                $address_id = intval($_POST['address_id']);
                
                try {
                    // Đặt tất cả địa chỉ thành không mặc định
                    $stmt = $pdo->prepare("UPDATE User_Addresses SET is_default = 0 WHERE user_id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    
                    // Đặt địa chỉ được chọn thành mặc định
                    $stmt = $pdo->prepare("UPDATE User_Addresses SET is_default = 1 WHERE address_id = ? AND user_id = ?");
                    $stmt->execute([$address_id, $_SESSION['user_id']]);
                    
                    $success = true;
                    $successMsg = 'Đã đặt địa chỉ mặc định thành công!';
                    
                    // Refresh danh sách địa chỉ
                    $stmt = $pdo->prepare("SELECT * FROM User_Addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
                    $stmt->execute([$_SESSION['user_id']]);
                    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    $error = true;
                    $errorMsg = 'Lỗi hệ thống: ' . $e->getMessage();
                }
            }
        }
    }
} catch (PDOException $e) {
    $error = true;
    $errorMsg = 'Lỗi hệ thống: ' . $e->getMessage();
}

// Thiết lập tiêu đề trang
$pageTitle = "Địa chỉ giao hàng - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<!-- CSS cho trang địa chỉ -->
<style>
    /* Body và container giống profile */
    body {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }
    
    /* Thêm CSS để menu sidebar giống profile */
    .account-page {
        overflow-x: hidden;
        width: 100%;
        display: block;
    }
    
    .container {
        max-width: 1320px;
        width: 100%;
        margin-left: auto !important;
        margin-right: auto !important;
    }
    
    /* Cải thiện avatar */
    .account-avatar {
        position: relative;
    }
    
    .account-avatar img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border: 3px solid #fff;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    
    /* Account user section */
    .account-user {
        text-align: center;
        margin-bottom: 20px;
    }
    
    .account-name {
        font-size: 18px;
        font-weight: 600;
        margin-top: 10px;
        margin-bottom: 5px;
    }
    
    .account-email {
        color: #6c757d;
        font-size: 14px;
    }
    
    /* Account menu styling */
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
    
    .account-menu .list-group-item:hover {
        background-color: #f8f9fa;
    }
    
    .account-menu .list-group-item:hover a {
        color: #0d6efd;
    }
    
    /* Cải thiện layout chính */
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
    
    /* Nâng cấp card địa chỉ */
    .address-card {
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 22px;
        height: 100%;
        position: relative;
        transition: all 0.3s ease;
        background-color: #fff;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
    }
    
    .address-card:hover {
        border-color: #0d6efd;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        transform: translateY(-5px);
    }
    
    .address-card.default {
        border-color: #0d6efd;
        background-color: rgba(13, 110, 253, 0.03);
    }
    
    .address-card .badge-default {
        position: absolute;
        top: 12px;
        right: 12px;
        background-color: #0d6efd;
        color: white;
        border-radius: 30px;
        padding: 5px 12px;
        font-size: 11px;
        font-weight: 500;
        box-shadow: 0 2px 5px rgba(13, 110, 253, 0.2);
    }
    
    .address-card .address-title {
        font-weight: 600;
        font-size: 16px;
        margin-bottom: 10px;
        padding-right: 85px;
        color: #212529;
    }
    
    .address-card .address-phone {
        font-weight: 500;
        color: #495057;
        margin-bottom: 10px;
    }
    
    .address-card .address-details {
        color: #6c757d;
        margin-bottom: 18px;
        line-height: 1.5;
    }
    
    .address-actions {
        display: flex;
        justify-content: space-between;
        margin-top: 18px;
        border-top: 1px solid #f0f0f0;
        padding-top: 15px;
    }
    
    .address-actions .btn {
        padding: 7px 12px;
        font-size: 13px;
        border-radius: 6px;
        transition: all 0.2s;
    }
    
    .address-actions .btn:hover {
        transform: translateY(-2px);
    }
    
    /* Cải thiện nút "Thêm địa chỉ mới" */
    .btn-add-address {
        height: 100%;
        min-height: 200px;
        border: 2px dashed #dee2e6;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background-color: #f8f9fa;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .btn-add-address:hover {
        border-color: #0d6efd;
        background-color: rgba(13, 110, 253, 0.05);
        transform: translateY(-5px);
    }
    
    .btn-add-address i {
        font-size: 3rem;
        margin-bottom: 15px;
        color: #0d6efd;
        transition: all 0.3s;
    }
    
    .btn-add-address:hover i {
        transform: scale(1.1);
    }
    
    /* Nâng cấp form controls giống profile */
    .form-floating {
        position: relative;
        margin-bottom: 20px;
    }
    
    .form-floating > label {
        position: absolute;
        top: 0;
        left: 0;
        height: 100%;
        padding: 1rem 0.75rem;
        pointer-events: none;
        border: 1px solid transparent;
        transform-origin: 0 0;
        transition: opacity .1s ease-in-out, transform .1s ease-in-out;
    }
    
    .form-floating > .form-control {
        padding: 1.625rem 0.75rem 0.625rem;
        height: calc(3.5rem + 2px);
    }
    
    .form-floating > .form-control:focus,
    .form-floating > .form-control:not(:placeholder-shown) {
        padding-top: 1.625rem;
        padding-bottom: 0.625rem;
    }
    
    .form-floating > .form-control:focus ~ label,
    .form-floating > .form-control:not(:placeholder-shown) ~ label {
        opacity: .65;
        transform: scale(.85) translateY(-0.5rem) translateX(0.15rem);
    }
    
    /* Animation cho alerts */
    .alert {
        border-radius: 10px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        animation: slideInDown 0.5s ease;
    }
    
    @keyframes slideInDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* CSS cho select khi loading */
    .is-loading {
        position: relative;
    }
    
    .is-loading::after {
        content: '';
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        width: 20px;
        height: 20px;
        border: 2px solid rgba(0, 0, 0, 0.1);
        border-top-color: #0d6efd;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }
    
    @keyframes spin {
        to { transform: translateY(-50%) rotate(360deg); }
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
                                <li class="list-group-item active">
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
                                <li class="list-group-item">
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
                <!-- Nội dung trang địa chỉ -->
                <div class="card">
                    <div class="card-header bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0 d-flex align-items-center">
                                <i class="bx bx-map-pin me-2 text-primary"></i>
                                Địa chỉ giao hàng
                            </h4>
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                                <i class="bx bx-plus me-1"></i> Thêm địa chỉ mới
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bx bx-check-circle me-1"></i> <?php echo $successMsg; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bx bx-error-circle me-1"></i> <?php echo $errorMsg; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <div class="row g-4">
                            <!-- Nút thêm địa chỉ -->
                            <div class="col-lg-4">
                                <div class="btn-add-address h-100" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                                    <i class="bx bx-plus-circle"></i>
                                    <span>Thêm địa chỉ mới</span>
                                </div>
                            </div>
                            
                            <!-- Danh sách địa chỉ -->
                            <?php if (empty($addresses)): ?>
                                <div class="col-12">
                                    <div class="alert alert-info mb-0" role="alert">
                                        <i class="bx bx-info-circle me-1"></i> Bạn chưa có địa chỉ giao hàng nào. Vui lòng thêm địa chỉ mới.
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($addresses as $address): ?>
                                    <div class="col-lg-4">
                                        <div class="address-card <?php echo $address['is_default'] ? 'default' : ''; ?>">
                                            <?php if ($address['is_default']): ?>
                                                <span class="badge-default">Mặc định</span>
                                            <?php endif; ?>
                                            
                                            <div class="address-title"><?php echo htmlspecialchars($address['receiver_name']); ?></div>
                                            <div class="address-phone">
                                                <i class="bx bx-phone me-1"></i> <?php echo htmlspecialchars($address['receiver_phone']); ?>
                                            </div>
                                            <div class="address-details mt-2">
                                                <?php echo htmlspecialchars($address['address_detail']); ?>, 
                                                <?php echo htmlspecialchars($address['ward']); ?>, 
                                                <?php echo htmlspecialchars($address['district']); ?>, 
                                                <?php echo htmlspecialchars($address['province']); ?>
                                            </div>
                                            
                                            <div class="address-actions">
                                                <?php if (!$address['is_default']): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="set_default">
                                                        <input type="hidden" name="address_id" value="<?php echo $address['address_id']; ?>">
                                                        <button type="submit" class="btn btn-outline-primary btn-sm">Đặt mặc định</button>
                                                    </form>
                                                <?php else: ?>
                                                    <div></div> <!-- Empty div to maintain layout -->
                                                <?php endif; ?>
                                                
                                                <div>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm me-1" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editAddressModal"
                                                        data-address-id="<?php echo $address['address_id']; ?>"
                                                        data-receiver-name="<?php echo htmlspecialchars($address['receiver_name']); ?>"
                                                        data-receiver-phone="<?php echo htmlspecialchars($address['receiver_phone']); ?>"
                                                        data-province="<?php echo htmlspecialchars($address['province']); ?>"
                                                        data-district="<?php echo htmlspecialchars($address['district']); ?>"
                                                        data-ward="<?php echo htmlspecialchars($address['ward']); ?>"
                                                        data-address-detail="<?php echo htmlspecialchars($address['address_detail']); ?>"
                                                        data-is-default="<?php echo $address['is_default']; ?>">
                                                        <i class="bx bx-edit-alt"></i>
                                                    </button>
                                                    
                                                    <button type="button" class="btn btn-outline-danger btn-sm"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#deleteAddressModal"
                                                        data-address-id="<?php echo $address['address_id']; ?>">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal thêm địa chỉ mới -->
<div class="modal fade" id="addAddressModal" tabindex="-1" aria-labelledby="addAddressModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addAddressModalLabel">Thêm địa chỉ mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addAddressForm" method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="create">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="receiver_name" name="receiver_name" placeholder="Họ tên người nhận" required>
                                <label for="receiver_name">Họ tên người nhận <span class="text-danger">*</span></label>
                            <div class="invalid-feedback">
                                Vui lòng nhập họ tên người nhận
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="tel" class="form-control" id="receiver_phone" name="receiver_phone" placeholder="Số điện thoại" required>
                                <label for="receiver_phone">Số điện thoại <span class="text-danger">*</span></label>
                            <div class="invalid-feedback">
                                Vui lòng nhập số điện thoại hợp lệ
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating">
                            <select class="form-select" id="province" name="province" required>
                                <option value="">Chọn Tỉnh/Thành phố</option>
                                <!-- Dữ liệu tỉnh/thành phố sẽ được load bằng JavaScript -->
                            </select>
                                <label for="province">Tỉnh/Thành phố <span class="text-danger">*</span></label>
                            <div class="invalid-feedback">
                                Vui lòng chọn tỉnh/thành phố
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating">
                            <select class="form-select" id="district" name="district" required disabled>
                                <option value="">Chọn Quận/Huyện</option>
                            </select>
                                <label for="district">Quận/Huyện <span class="text-danger">*</span></label>
                            <div class="invalid-feedback">
                                Vui lòng chọn quận/huyện
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating">
                            <select class="form-select" id="ward" name="ward" required disabled>
                                <option value="">Chọn Phường/Xã</option>
                            </select>
                                <label for="ward">Phường/Xã <span class="text-danger">*</span></label>
                            <div class="invalid-feedback">
                                Vui lòng chọn phường/xã
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <textarea class="form-control" id="address_detail" name="address_detail" placeholder="Địa chỉ chi tiết" style="height: 100px" required></textarea>
                                <label for="address_detail">Địa chỉ chi tiết <span class="text-danger">*</span></label>
                            <div class="invalid-feedback">
                                Vui lòng nhập địa chỉ chi tiết
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="is_default" name="is_default">
                                <label class="form-check-label" for="is_default">
                                    Đặt làm địa chỉ mặc định
                                </label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary" form="addAddressForm">Thêm địa chỉ</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal sửa địa chỉ -->
<div class="modal fade" id="editAddressModal" tabindex="-1" aria-labelledby="editAddressModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editAddressModalLabel">Sửa địa chỉ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editAddressForm" method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="address_id" id="edit_address_id">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="edit_receiver_name" name="receiver_name" placeholder="Họ tên người nhận" required>
                                <label for="edit_receiver_name">Họ tên người nhận <span class="text-danger">*</span></label>
                            <div class="invalid-feedback">
                                Vui lòng nhập họ tên người nhận
                            </div>
                        </div>
                            </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="tel" class="form-control" id="edit_receiver_phone" name="receiver_phone" placeholder="Số điện thoại" required>
                                <label for="edit_receiver_phone">Số điện thoại <span class="text-danger">*</span></label>
                                <div class="invalid-feedback">
                                    Vui lòng nhập số điện thoại hợp lệ
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating">
                                <select class="form-select" id="edit_province" name="province" required>
                                    <option value="">Chọn Tỉnh/Thành phố</option>
                                    <!-- Dữ liệu tỉnh/thành phố sẽ được load bằng JavaScript -->
                                </select>
                                <label for="edit_province">Tỉnh/Thành phố <span class="text-danger">*</span></label>
                                <div class="invalid-feedback">
                                    Vui lòng chọn tỉnh/thành phố
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating">
                                <select class="form-select" id="edit_district" name="district" required>
                                    <option value="">Chọn Quận/Huyện</option>
                                </select>
                                <label for="edit_district">Quận/Huyện <span class="text-danger">*</span></label>
                                <div class="invalid-feedback">
                                    Vui lòng chọn quận/huyện
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating">
                                <select class="form-select" id="edit_ward" name="ward" required>
                                    <option value="">Chọn Phường/Xã</option>
                                </select>
                                <label for="edit_ward">Phường/Xã <span class="text-danger">*</span></label>
                                <div class="invalid-feedback">
                                    Vui lòng chọn phường/xã
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating">
                                <textarea class="form-control" id="edit_address_detail" name="address_detail" placeholder="Địa chỉ chi tiết" style="height: 100px" required></textarea>
                                <label for="edit_address_detail">Địa chỉ chi tiết <span class="text-danger">*</span></label>
                                <div class="invalid-feedback">
                                    Vui lòng nhập địa chỉ chi tiết
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="edit_is_default" name="is_default">
                                <label class="form-check-label" for="edit_is_default">
                                    Đặt làm địa chỉ mặc định
                                </label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary" form="editAddressForm">Cập nhật địa chỉ</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal xóa địa chỉ -->
<div class="modal fade" id="deleteAddressModal" tabindex="-1" aria-labelledby="deleteAddressModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteAddressModalLabel">Xác nhận xóa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
            <p>Bạn có chắc chắn muốn xóa địa chỉ này không? Hành động này không thể hoàn tác.</p>
                <form id="deleteAddressForm" method="POST">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="address_id" id="delete_address_id">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-danger" form="deleteAddressForm">Xóa địa chỉ</button>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sử dụng API Vietnam Provinces (VN-API) để lấy dữ liệu địa chỉ hành chính
    // https://provinces.open-api.vn/
    
    // Lấy danh sách Tỉnh/Thành phố
    async function fetchProvinces() {
        try {
            const response = await fetch('https://provinces.open-api.vn/api/p/');
            if (!response.ok) {
                throw new Error('Không thể kết nối đến API');
            }
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Lỗi khi lấy dữ liệu tỉnh/thành phố:', error);
            return [];
        }
    }
    
    // Lấy danh sách Quận/Huyện
    async function fetchDistricts(provinceCode) {
        try {
            const response = await fetch(`https://provinces.open-api.vn/api/p/${provinceCode}?depth=2`);
            if (!response.ok) {
                throw new Error('Không thể kết nối đến API');
            }
            const data = await response.json();
            return data.districts || [];
        } catch (error) {
            console.error('Lỗi khi lấy dữ liệu quận/huyện:', error);
            return [];
        }
    }
    
    // Lấy danh sách Phường/Xã
    async function fetchWards(districtCode) {
        try {
            const response = await fetch(`https://provinces.open-api.vn/api/d/${districtCode}?depth=2`);
            if (!response.ok) {
                throw new Error('Không thể kết nối đến API');
            }
            const data = await response.json();
            return data.wards || [];
        } catch (error) {
            console.error('Lỗi khi lấy dữ liệu phường/xã:', error);
            return [];
        }
    }
    
    // Lưu trữ dữ liệu tỉnh/thành phố để tái sử dụng
    let provincesData = [];
    
    // Thêm các tỉnh/thành phố vào select
    async function populateProvinces() {
        const provinceSelects = document.querySelectorAll('#province, #edit_province');
        provinceSelects.forEach(select => {
            select.innerHTML = '<option value="">Chọn Tỉnh/Thành phố</option>';
            select.classList.add('is-loading');
        });
        
        try {
            provincesData = await fetchProvinces();
            
            provincesData.forEach(province => {
                provinceSelects.forEach(select => {
                    const option = document.createElement('option');
                    // Lưu tên tỉnh thay vì code
                    option.value = province.name;
                    option.dataset.code = province.code;
                    option.textContent = province.name;
                    select.appendChild(option);
                });
            });
        } catch (error) {
            console.error('Lỗi:', error);
            // Fallback to default data if API fails
            useFallbackData();
        } finally {
            provinceSelects.forEach(select => {
                select.classList.remove('is-loading');
            });
        }
    }
    
    // Fallback data nếu API không hoạt động
    function useFallbackData() {
        const provinces = [
            { code: "01", name: "Hà Nội" },
            { code: "79", name: "Hồ Chí Minh" },
            { code: "48", name: "Đà Nẵng" },
            { code: "31", name: "Hải Phòng" },
            { code: "92", name: "Cần Thơ" }
        ];
        
        provincesData = provinces;
        
        const provinceSelects = document.querySelectorAll('#province, #edit_province');
        provinceSelects.forEach(select => {
            select.innerHTML = '<option value="">Chọn Tỉnh/Thành phố</option>';
            
            provinces.forEach(province => {
                const option = document.createElement('option');
                // Lưu tên tỉnh thay vì code
                option.value = province.name;
                option.dataset.code = province.code;
                option.textContent = province.name;
                select.appendChild(option);
            });
        });
    }
    
    // Xử lý khi chọn tỉnh/thành phố
    async function handleProvinceChange(provinceSelect, districtSelect, wardSelect) {
        const provinceName = provinceSelect.value;
        let provinceCode = '';
        
        // Tìm code dựa vào tên tỉnh đã chọn
        if (provinceName) {
            // Tìm code từ option đã chọn
            const selectedOption = provinceSelect.options[provinceSelect.selectedIndex];
            provinceCode = selectedOption.dataset.code;
        }
        
        // Reset quận/huyện và phường/xã
        districtSelect.innerHTML = '<option value="">Chọn Quận/Huyện</option>';
        districtSelect.disabled = true;
        
        if (wardSelect) {
            wardSelect.innerHTML = '<option value="">Chọn Phường/Xã</option>';
            wardSelect.disabled = true;
        }
        
        if (!provinceCode) return;
        
        try {
            districtSelect.classList.add('is-loading');
            const districts = await fetchDistricts(provinceCode);
            
            if (districts.length > 0) {
                districtSelect.disabled = false;
                
                districts.forEach(district => {
                    const option = document.createElement('option');
                    // Lưu tên quận/huyện thay vì code
                    option.value = district.name;
                    option.dataset.code = district.code;
                    option.textContent = district.name;
                    districtSelect.appendChild(option);
                });
            }
        } catch (error) {
            console.error('Lỗi khi lấy dữ liệu quận/huyện:', error);
            // Use fallback data for districts
            useFallbackDistricts(provinceCode, provinceName, districtSelect);
        } finally {
            districtSelect.classList.remove('is-loading');
        }
    }
    
    // Fallback data cho quận/huyện
    function useFallbackDistricts(provinceCode, provinceName, districtSelect) {
        let districts = [];
        
        // Hà Nội
        if (provinceName === "Hà Nội" || provinceCode === "01") {
            districts = [
                { code: "001", name: "Ba Đình" },
                { code: "002", name: "Hoàn Kiếm" },
                { code: "003", name: "Tây Hồ" },
                { code: "004", name: "Long Biên" },
                { code: "005", name: "Cầu Giấy" },
                { code: "006", name: "Đống Đa" },
                { code: "007", name: "Hai Bà Trưng" }
            ];
        } 
        // Hồ Chí Minh
        else if (provinceName === "Hồ Chí Minh" || provinceCode === "79") {
            districts = [
                { code: "760", name: "Quận 1" },
                { code: "770", name: "Quận 3" },
                { code: "773", name: "Quận 4" },
                { code: "774", name: "Quận 5" },
                { code: "775", name: "Quận 6" },
                { code: "778", name: "Quận 8" }
            ];
        } else {
            districts = [
                { code: "001", name: "Quận/Huyện 1" },
                { code: "002", name: "Quận/Huyện 2" },
                { code: "003", name: "Quận/Huyện 3" }
            ];
        }
        
        districtSelect.disabled = false;
        
        districts.forEach(district => {
            const option = document.createElement('option');
            // Lưu tên quận/huyện thay vì code
            option.value = district.name;
            option.dataset.code = district.code;
            option.textContent = district.name;
            districtSelect.appendChild(option);
        });
    }
    
    // Xử lý khi chọn quận/huyện
    async function handleDistrictChange(districtSelect, wardSelect) {
        const districtName = districtSelect.value;
        let districtCode = '';
        
        // Tìm code dựa vào tên quận/huyện đã chọn
        if (districtName) {
            // Tìm code từ option đã chọn
            const selectedOption = districtSelect.options[districtSelect.selectedIndex];
            districtCode = selectedOption.dataset.code;
        }
        
        // Reset phường/xã
        wardSelect.innerHTML = '<option value="">Chọn Phường/Xã</option>';
        wardSelect.disabled = true;
        
        if (!districtCode) return;
        
        try {
            wardSelect.classList.add('is-loading');
            const wards = await fetchWards(districtCode);
            
            if (wards.length > 0) {
                wardSelect.disabled = false;
                
                wards.forEach(ward => {
                    const option = document.createElement('option');
                    // Lưu tên phường/xã thay vì code
                    option.value = ward.name;
                    option.dataset.code = ward.code;
                    option.textContent = ward.name;
                    wardSelect.appendChild(option);
                });
            }
        } catch (error) {
            console.error('Lỗi khi lấy dữ liệu phường/xã:', error);
            // Use fallback data for wards
            useFallbackWards(districtName, wardSelect);
        } finally {
            wardSelect.classList.remove('is-loading');
        }
    }
    
    // Fallback data cho phường/xã
    function useFallbackWards(districtName, wardSelect) {
        const wards = [
            { code: "00001", name: "Phường/Xã 1" },
            { code: "00002", name: "Phường/Xã 2" },
            { code: "00003", name: "Phường/Xã 3" },
            { code: "00004", name: "Phường/Xã 4" }
        ];
        
        wardSelect.disabled = false;
        
        wards.forEach(ward => {
            const option = document.createElement('option');
            // Lưu tên phường/xã thay vì code
            option.value = ward.name;
            option.dataset.code = ward.code;
            option.textContent = ward.name;
            wardSelect.appendChild(option);
        });
    }
    
    // Thiết lập event handlers cho form thêm địa chỉ
    const provinceSelect = document.getElementById('province');
    const districtSelect = document.getElementById('district');
    const wardSelect = document.getElementById('ward');
    
    if (provinceSelect && districtSelect && wardSelect) {
        provinceSelect.addEventListener('change', () => {
            handleProvinceChange(provinceSelect, districtSelect, wardSelect);
        });
        
        districtSelect.addEventListener('change', () => {
            handleDistrictChange(districtSelect, wardSelect);
        });
    }
    
    // Thiết lập event handlers cho form sửa địa chỉ
    const editProvinceSelect = document.getElementById('edit_province');
    const editDistrictSelect = document.getElementById('edit_district');
    const editWardSelect = document.getElementById('edit_ward');
    
    if (editProvinceSelect && editDistrictSelect && editWardSelect) {
        editProvinceSelect.addEventListener('change', () => {
            handleProvinceChange(editProvinceSelect, editDistrictSelect, editWardSelect);
        });
        
        editDistrictSelect.addEventListener('change', () => {
            handleDistrictChange(editDistrictSelect, editWardSelect);
        });
    }
    
    // Xử lý modal sửa địa chỉ
    const editAddressModal = document.getElementById('editAddressModal');
    if (editAddressModal) {
        editAddressModal.addEventListener('show.bs.modal', async function (event) {
            const button = event.relatedTarget;
            
            // Lấy thông tin địa chỉ từ data attributes
            const addressId = button.getAttribute('data-address-id');
            const receiverName = button.getAttribute('data-receiver-name');
            const receiverPhone = button.getAttribute('data-receiver-phone');
            const province = button.getAttribute('data-province');
            const district = button.getAttribute('data-district');
            const ward = button.getAttribute('data-ward');
            const addressDetail = button.getAttribute('data-address-detail');
            const isDefault = button.getAttribute('data-is-default') === '1';
            
            // Cập nhật form
            document.getElementById('edit_address_id').value = addressId;
            document.getElementById('edit_receiver_name').value = receiverName;
            document.getElementById('edit_receiver_phone').value = receiverPhone;
            document.getElementById('edit_address_detail').value = addressDetail;
            document.getElementById('edit_is_default').checked = isDefault;
            
            // Đảm bảo các tỉnh/thành phố đã được load
            if (provincesData.length === 0) {
                await populateProvinces();
            }
            
            // Tìm tỉnh/thành phố, quận/huyện, phường/xã tương ứng
            setTimeout(async () => {
                // Tìm và chọn tỉnh/thành phố bằng tên
                for (let i = 0; i < editProvinceSelect.options.length; i++) {
                    if (editProvinceSelect.options[i].textContent === province) {
                        editProvinceSelect.selectedIndex = i;
                        break;
                    }
                }
                
                // Load quận/huyện
                await handleProvinceChange(editProvinceSelect, editDistrictSelect, editWardSelect);
                
                // Tìm và chọn quận/huyện bằng tên sau khi đã load
                setTimeout(async () => {
                    for (let i = 0; i < editDistrictSelect.options.length; i++) {
                        if (editDistrictSelect.options[i].textContent === district) {
                            editDistrictSelect.selectedIndex = i;
                            break;
                        }
                    }
                    
                    // Load phường/xã
                    await handleDistrictChange(editDistrictSelect, editWardSelect);
                    
                    // Tìm và chọn phường/xã bằng tên sau khi đã load
                    setTimeout(() => {
                        for (let i = 0; i < editWardSelect.options.length; i++) {
                            if (editWardSelect.options[i].textContent === ward) {
                                editWardSelect.selectedIndex = i;
                                break;
                            }
                        }
                    }, 500);
                }, 500);
            }, 100);
        });
    }
    
    // Xử lý modal xóa địa chỉ
    const deleteAddressModal = document.getElementById('deleteAddressModal');
    if (deleteAddressModal) {
        deleteAddressModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const addressId = button.getAttribute('data-address-id');
            document.getElementById('delete_address_id').value = addressId;
        });
    }
    
    // Animation và hiệu ứng cho card địa chỉ
    const addressCards = document.querySelectorAll('.address-card');
    addressCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 8px 20px rgba(0, 0, 0, 0.08)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '0 2px 10px rgba(0, 0, 0, 0.03)';
        });
    });
    
    // Tự động ẩn thông báo thành công sau 5 giây
    const alertSuccess = document.querySelector('.alert-success');
    if (alertSuccess) {
        setTimeout(() => {
            const closeBtn = alertSuccess.querySelector('.btn-close');
            if (closeBtn) {
                closeBtn.click();
            }
        }, 5000);
    }
    
    // Căn chỉnh container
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
    
    // Load dữ liệu tỉnh/thành phố khi trang tải xong
    populateProvinces();
});
</script>