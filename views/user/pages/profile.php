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

    // Xử lý cập nhật thông tin
    $success = false;
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Lấy dữ liệu từ form
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $gender = $_POST['gender'] ?? 'other';
        $birthday = !empty($_POST['birthday']) ? $_POST['birthday'] : null;
        
        // Validate thông tin
        if (empty($first_name)) {
            $errors['first_name'] = 'Vui lòng nhập họ';
        }

        if (empty($last_name)) {
            $errors['last_name'] = 'Vui lòng nhập tên';
        }

        if (empty($email)) {
            $errors['email'] = 'Vui lòng nhập email';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không hợp lệ';
        } elseif ($email !== $user['email']) {
            // Kiểm tra email đã tồn tại chưa nếu thay đổi
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Users WHERE email = ? AND user_id != ?");
            $stmt->execute([$email, $_SESSION['user_id']]);
            if ($stmt->fetchColumn() > 0) {
                $errors['email'] = 'Email này đã được sử dụng';
            }
        }

        if (!empty($phone) && !preg_match('/^[0-9]{10,11}$/', $phone)) {
            $errors['phone'] = 'Số điện thoại không hợp lệ';
        }

        // Xử lý upload avatar nếu có
        $avatar = $user['avatar'];
        if (isset($_FILES['avatar']) && $_FILES['avatar']['size'] > 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $file_name = $_FILES['avatar']['name'];
            $file_tmp = $_FILES['avatar']['tmp_name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if (!in_array($file_ext, $allowed)) {
                $errors['avatar'] = 'Chỉ chấp nhận file ảnh (jpg, jpeg, png, gif)';
            } else {
                $new_filename = 'avatar_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_ext;
                $upload_dir = __DIR__ . '/../../../assets/img/avatars/';
                
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    $avatar = '/assets/img/avatars/' . $new_filename;
                } else {
                    $errors['avatar'] = 'Không thể tải lên avatar';
                }
            }
        }

        // Cập nhật thông tin nếu không có lỗi
        if (empty($errors)) {
            $stmt = $pdo->prepare("
                UPDATE Users 
                SET 
                    first_name = ?,
                    last_name = ?,
                    email = ?,
                    phone = ?,
                    gender = ?,
                    birthday = ?,
                    avatar = ?
                WHERE user_id = ?
            ");
            
            $stmt->execute([
                $first_name,
                $last_name,
                $email,
                $phone,
                $gender,
                $birthday,
                $avatar,
                $_SESSION['user_id']
            ]);
            
            // Cập nhật session
            $_SESSION['user_name'] = $first_name . ' ' . $last_name;
            $_SESSION['user_email'] = $email;
            
            // Thông báo thành công
            $success = true;
            
            // Refresh dữ liệu người dùng
            $stmt = $pdo->prepare("SELECT * FROM Users WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }

} catch (PDOException $e) {
    $errors['database'] = 'Lỗi hệ thống: ' . $e->getMessage();
}

// Thiết lập tiêu đề trang
$pageTitle = "Thông tin tài khoản - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<!-- Thêm CSS để đảm bảo căn giữa từ lúc tải trang -->
<style>
    /* Đảm bảo bootstrap container luôn căn giữa */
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
    
    /* Đảm bảo layout không bị thay đổi khi có validation */
    .was-validated .form-control:valid, 
    .was-validated .form-control:invalid {
        background-position: right calc(0.375em + 0.1875rem) center;
    }
    
    /* Đảm bảo không có CSS mâu thuẫn từ thư viện khác */
    .account-page .container,
    .account-page .row,
    .account-page .col-lg-3,
    .account-page .col-lg-9 {
        position: relative;
    }
    
    /* Tránh margin collapse */
    .account-page {
        overflow-x: hidden;
        width: 100%;
        display: block;
    }
    
    /* Cải thiện avatar upload */
    .avatar-upload {
        position: relative;
        max-width: 180px;
        margin: 0 auto;
    }
    
    .avatar-edit {
        position: absolute;
        right: 5px;
        bottom: 5px;
        z-index: 1;
    }
    
    .avatar-edit input {
        display: none;
    }
    
    .avatar-edit label {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid #ddd;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        cursor: pointer;
        font-weight: normal;
        transition: all 0.2s ease-in-out;
    }
    
    .avatar-edit label:hover {
        background: #f8f9fa;
        transform: scale(1.05);
    }
    
    .avatar-preview {
        width: 180px;
        height: 180px;
        position: relative;
        border-radius: 50%;
        border: 3px solid #f8f9fa;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }
    
    .avatar-preview > div {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background-size: cover;
        background-repeat: no-repeat;
        background-position: center;
        transition: all 0.3s ease;
    }
    
    /* Cải thiện form */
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
    
    .account-user .account-avatar img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border: 3px solid #fff;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    
    .account-sidebar {
        position: sticky;
        top: 20px;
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
    
    .account-menu .list-group-item:hover {
        background-color: #f8f9fa;
    }
    
    .account-info-box {
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }
    
    .form-control, .form-select {
        padding: 10px 15px;
        border-radius: 8px;
        border: 1px solid #ced4da;
        transition: all 0.2s ease;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: #86b7fe;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
    }
    
    .btn-primary {
        padding: 10px 20px;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(13, 110, 253, 0.2);
    }
    
    /* Animation cho thông báo thành công */
    .alert-success {
        animation: fadeInDown 0.5s ease-out;
    }
    
    @keyframes fadeInDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* Hiệu ứng cho form fields */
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
    
    /* Thêm các styles mới để đảm bảo tính nhất quán */
    html, body {
        overflow-x: hidden;
    }
    
    /* Fix vấn đề container không nhất quán */
    .container {
        max-width: 1320px;
        width: 100%;
        margin-left: auto !important;
        margin-right: auto !important;
    }
    
    /* Đảm bảo container trong profile và navbar giống nhau */
    .account-page .container {
        width: 100%;
        padding-right: var(--bs-gutter-x, 0.75rem);
        padding-left: var(--bs-gutter-x, 0.75rem);
    }
    
    /* Đảm bảo dropdown menu hiển thị chính xác */
    .dropdown-menu {
        position: absolute;
    }
    
    /* Đảm bảo CSS không bị ghi đè */
    .row.justify-content-center {
        justify-content: center !important;
    }
    
    /* Sửa lỗi form không căn giữa */
    #profileForm {
        margin: 0 auto;
        width: 100%;
    }
    
    /* Đảm bảo header và footer không ảnh hưởng đến căn giữa */
    .main-header, .footer {
        width: 100%;
    }
    
    /* Sửa lỗi collapse navbar */
    @media (max-width: 991.98px) {
        .navbar-collapse {
            width: 100%;
        }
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
                                <!-- NƠI HIỂN THỊ ẢNH AVATAR TRONG SIDEBAR -->
                                <img src="<?php echo $user['avatar'] ? htmlspecialchars($user['avatar']) : '/assets/img/logo.png'; ?>" alt="Avatar" class="rounded-circle">
                            </div>
                            <h5 class="account-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h5>
                            <p class="account-email text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                        
                        <div class="account-menu">
                            <ul class="list-group">
                                <li class="list-group-item active">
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
                <!-- Nội dung trang tài khoản với form cải tiến -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h4 class="mb-0 d-flex align-items-center">
                            <i class="bx bx-user-circle me-2 text-primary"></i>
                            Thông tin tài khoản
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bx bx-check-circle me-1"></i> Thông tin tài khoản đã được cập nhật thành công!
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($errors['database'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bx bx-error-circle me-1"></i> <?php echo $errors['database']; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form id="profileForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data" class="needs-validation" novalidate>
                            <!-- Avatar Upload Cải tiến -->
                            <div class="row mb-4 align-items-center">
                                <div class="col-md-4 text-center">
                                    <div class="avatar-upload mb-3">
                                        <div class="avatar-edit">
                                            <input type="file" id="avatar" name="avatar" accept=".png, .jpg, .jpeg, .gif">
                                            <label for="avatar" title="Thay đổi ảnh đại diện"><i class="bx bx-camera"></i></label>
                                        </div>
                                        <div class="avatar-preview">
                                            <div id="avatarPreview" style="background-image: url('<?php echo $user['avatar'] ? htmlspecialchars($user['avatar']) : '/assets/img/logo.png'; ?>');">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="small text-muted">
                                        Click vào biểu tượng camera để thay đổi ảnh đại diện
                                    </div>
                                    <?php if (!empty($errors['avatar'])): ?>
                                        <div class="text-danger mt-2 small">
                                            <?php echo $errors['avatar']; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-8">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="text" class="form-control <?php echo !empty($errors['first_name']) ? 'is-invalid' : ''; ?>" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" placeholder="Họ" required>
                                                <label for="first_name">Họ <span class="text-danger">*</span></label>
                                                <?php if (!empty($errors['first_name'])): ?>
                                                    <div class="invalid-feedback">
                                                        <?php echo $errors['first_name']; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="text" class="form-control <?php echo !empty($errors['last_name']) ? 'is-invalid' : ''; ?>" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" placeholder="Tên" required>
                                                <label for="last_name">Tên <span class="text-danger">*</span></label>
                                                <?php if (!empty($errors['last_name'])): ?>
                                                    <div class="invalid-feedback">
                                                        <?php echo $errors['last_name']; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="email" class="form-control <?php echo !empty($errors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="Email" required>
                                        <label for="email">Email <span class="text-danger">*</span></label>
                                        <?php if (!empty($errors['email'])): ?>
                                            <div class="invalid-feedback">
                                                <?php echo $errors['email']; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="tel" class="form-control <?php echo !empty($errors['phone']) ? 'is-invalid' : ''; ?>" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Số điện thoại">
                                        <label for="phone">Số điện thoại</label>
                                        <?php if (!empty($errors['phone'])): ?>
                                            <div class="invalid-feedback">
                                                <?php echo $errors['phone']; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <select class="form-select" id="gender" name="gender">
                                            <option value="male" <?php echo $user['gender'] === 'male' ? 'selected' : ''; ?>>Nam</option>
                                            <option value="female" <?php echo $user['gender'] === 'female' ? 'selected' : ''; ?>>Nữ</option>
                                            <option value="other" <?php echo $user['gender'] === 'other' ? 'selected' : ''; ?>>Khác</option>
                                        </select>
                                        <label for="gender">Giới tính</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="date" class="form-control" id="birthday" name="birthday" value="<?php echo $user['birthday'] ?? ''; ?>" placeholder="Ngày sinh">
                                        <label for="birthday">Ngày sinh</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-12">
                                    <div class="account-info-box bg-light p-4 rounded">
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="bx bx-info-circle fs-4 me-2 text-primary"></i>
                                            <h5 class="mb-0">Thông tin tài khoản</h5>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <p class="mb-2"><strong>Tên đăng nhập:</strong> <span class="badge bg-light text-dark p-2 ms-2"><?php echo htmlspecialchars($user['username']); ?></span></p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-2"><strong>Trạng thái:</strong> 
                                                    <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?> p-2 ms-2">
                                                        <?php echo $user['status'] === 'active' ? 'Hoạt động' : 'Bị khóa'; ?>
                                                    </span>
                                                </p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-2"><strong>Ngày tham gia:</strong> <span class="badge bg-light text-dark p-2 ms-2"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></span></p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-2"><strong>Đăng nhập gần đây:</strong> <span class="badge bg-light text-dark p-2 ms-2"><?php echo $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'Chưa có'; ?></span></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-end">
                                <button type="reset" class="btn btn-outline-secondary me-2">
                                    <i class="bx bx-reset me-1"></i> Khôi phục
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bx bx-save me-1"></i> Lưu thay đổi
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Preview avatar trước khi upload - cải tiến với hiệu ứng
    const avatar = document.getElementById('avatar');
    const avatarPreview = document.getElementById('avatarPreview');
    
    avatar.addEventListener('change', function() {
        const file = this.files[0];
        
        if (file) {
            const reader = new FileReader();
            
            // Thêm hiệu ứng khi đổi avatar
            avatarPreview.style.opacity = '0.5';
            
            reader.addEventListener('load', function() {
                setTimeout(function() {
                    avatarPreview.style.backgroundImage = `url(${reader.result})`;
                    avatarPreview.style.opacity = '1';
                }, 200);
            });
            
            reader.readAsDataURL(file);
        }
    });
    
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
    
    // Fix ngay sau khi form submit
    const form = document.getElementById('profileForm');
    if (form) {
        form.addEventListener('submit', function() {
            setTimeout(fixAlignment, 100);
        });
    }
});
</script> 