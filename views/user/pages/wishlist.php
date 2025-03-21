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

    // Xử lý các hành động
    $successMessage = '';
    $errorMessage = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Xử lý xóa sản phẩm khỏi danh sách yêu thích
        if (isset($_POST['action']) && $_POST['action'] === 'remove_wishlist') {
            $wishlistId = isset($_POST['wishlist_id']) ? intval($_POST['wishlist_id']) : 0;
            
            if ($wishlistId <= 0) {
                $errorMessage = 'ID yêu thích không hợp lệ';
            } else {
                $stmt = $pdo->prepare("DELETE FROM Wishlist WHERE wishlist_id = ? AND user_id = ?");
                $stmt->execute([$wishlistId, $_SESSION['user_id']]);
                $successMessage = 'Đã xóa sản phẩm khỏi danh sách yêu thích';
            }
        }
        
        // Xử lý xóa tất cả
        if (isset($_POST['action']) && $_POST['action'] === 'clear_wishlist') {
            $stmt = $pdo->prepare("DELETE FROM Wishlist WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $successMessage = 'Đã xóa tất cả sản phẩm khỏi danh sách yêu thích';
        }
        
        // Thêm sản phẩm vào giỏ hàng từ yêu thích
        if (isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
            $productId = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
            
            if ($productId <= 0) {
                $errorMessage = 'ID sản phẩm không hợp lệ';
            } else {
                // Kiểm tra tồn kho
                $stmt = $pdo->prepare("SELECT stock FROM Products WHERE product_id = ? AND status = 'active'");
                $stmt->execute([$productId]);
                $stock = $stmt->fetchColumn();
                
                if (!$stock || $stock <= 0) {
                    $errorMessage = 'Sản phẩm đã hết hàng';
                } else {
                    // Kiểm tra xem sản phẩm đã có trong giỏ hàng chưa
                    $stmt = $pdo->prepare("
                        SELECT cart_id, quantity FROM Cart 
                        WHERE user_id = ? AND product_id = ? AND variant_id IS NULL
                    ");
                    $stmt->execute([$_SESSION['user_id'], $productId]);
                    $existingItem = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($existingItem) {
                        // Cập nhật số lượng
                        $newQuantity = $existingItem['quantity'] + 1;
                        
                        if ($newQuantity > $stock) {
                            $errorMessage = 'Tổng số lượng vượt quá tồn kho';
                        } else {
                            $stmt = $pdo->prepare("
                                UPDATE Cart SET quantity = ?, updated_at = NOW() 
                                WHERE cart_id = ?
                            ");
                            $stmt->execute([$newQuantity, $existingItem['cart_id']]);
                            $successMessage = 'Đã cập nhật số lượng sản phẩm trong giỏ hàng';
                        }
                    } else {
                        // Thêm mới vào giỏ hàng
                        $stmt = $pdo->prepare("
                            INSERT INTO Cart (user_id, product_id, variant_id, quantity, created_at) 
                            VALUES (?, ?, NULL, 1, NOW())
                        ");
                        $stmt->execute([$_SESSION['user_id'], $productId]);
                        $successMessage = 'Đã thêm sản phẩm vào giỏ hàng';
                    }
                }
            }
        }
    }
    
    // Lấy danh sách yêu thích
    $stmt = $pdo->prepare("
        SELECT 
            w.wishlist_id, 
            w.product_id,
            p.name as product_name, 
            p.slug as product_slug,
            p.price as product_price, 
            p.sale_price as product_sale_price,
            p.sale_start_date as product_sale_start,
            p.sale_end_date as product_sale_end,
            p.stock as product_stock,
            p.short_description,
            b.name as brand_name,
            c.name as category_name,
            (SELECT pi.image_url FROM Product_Images pi 
             WHERE pi.product_id = p.product_id AND pi.is_primary = 1 
             LIMIT 1) as image_url,
            w.created_at
        FROM Wishlist w
        JOIN Products p ON w.product_id = p.product_id
        LEFT JOIN Brands b ON p.brand_id = b.brand_id
        LEFT JOIN Categories c ON p.category_id = c.category_id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Xử lý giá và trạng thái khuyến mãi
    $now = time();
    foreach ($wishlistItems as &$item) {
        // Kiểm tra khuyến mãi
        $saleActive = false;
        if (!empty($item['product_sale_price']) && $item['product_sale_price'] > 0 && $item['product_sale_price'] < $item['product_price']) {
            if (!empty($item['product_sale_start']) && !empty($item['product_sale_end'])) {
                $saleStartDate = strtotime($item['product_sale_start']);
                $saleEndDate = strtotime($item['product_sale_end']);
                
                if ($now >= $saleStartDate && $now <= $saleEndDate) {
                    $saleActive = true;
                }
            } else {
                $saleActive = true;
            }
        }
        
        $item['sale_active'] = $saleActive;
        $item['current_price'] = $saleActive ? $item['product_sale_price'] : $item['product_price'];
        
        if ($saleActive) {
            $item['discount_percent'] = round(($item['product_price'] - $item['product_sale_price']) / $item['product_price'] * 100);
        }
    }
    
} catch (PDOException $e) {
    $errorMessage = 'Lỗi kết nối cơ sở dữ liệu: ' . $e->getMessage();
}

// Thiết lập tiêu đề trang
$pageTitle = "Sản phẩm yêu thích - WebSaler";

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
    
    /* CSS cho trang wishlist */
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
    
    /* Wishlist items */
    .wishlist-card {
        transition: all 0.3s ease;
        height: 100%;
        border: 1px solid #f0f0f0;
        border-radius: 10px;
        overflow: hidden;
    }
    
    .wishlist-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
    }
    
    .wishlist-img {
        height: 200px;
        overflow: hidden;
        position: relative;
    }
    
    .wishlist-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }
    
    .wishlist-card:hover .wishlist-img img {
        transform: scale(1.05);
    }
    
    .wishlist-badge {
        position: absolute;
        top: 10px;
        left: 10px;
        z-index: 2;
    }
    
    .wishlist-actions {
        position: absolute;
        top: 10px;
        right: 10px;
        z-index: 2;
    }
    
    .wishlist-body {
        padding: 20px;
    }
    
    .wishlist-title {
        font-weight: 600;
        font-size: 1rem;
        height: 48px;
        overflow: hidden;
        margin-bottom: 10px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }
    
    .wishlist-price {
        margin-bottom: 15px;
    }
    
    .wishlist-desc {
        font-size: 0.85rem;
        color: #6c757d;
        height: 60px;
        overflow: hidden;
        margin-bottom: 15px;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
    }
    
    .wishlist-footer {
        padding: 15px 20px;
        background-color: #f9f9f9;
        border-top: 1px solid #f0f0f0;
    }
    
    .btn-wishlist-action {
        border-radius: 8px;
        font-size: 0.9rem;
    }
    
    .no-wishlist-items {
        text-align: center;
        padding: 60px 20px;
    }
    
    .no-wishlist-items i {
        font-size: 60px;
        color: #e0e0e0;
        margin-bottom: 20px;
    }
    
    /* Animation */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .wishlist-card {
        animation: fadeInUp 0.5s ease-out;
    }
    
    /* Responsive */
    @media (max-width: 992px) {
        .account-page .card-body {
            padding: 20px;
        }
    }
    
    @media (max-width: 576px) {
        .wishlist-img {
            height: 160px;
        }
        
        .wishlist-body {
            padding: 15px;
        }
        
        .wishlist-footer {
            padding: 10px 15px;
        }
    }
    
    /* Cải thiện layout và sắp xếp sản phẩm */
    .wishlist-container {
        margin-bottom: 30px;
    }
    
    .wishlist-controls {
        background-color: #f8f9fa;
        border-radius: 10px;
        padding: 15px 20px;
        margin-bottom: 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.03);
    }
    
    .wishlist-count {
        font-weight: 500;
        color: #4361ee;
    }
    
    .wishlist-actions-top {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    .view-options {
        display: flex;
        background: #fff;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .view-option {
        border: none;
        background: transparent;
        padding: 8px 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .view-option.active {
        background-color: #4361ee;
        color: white;
    }
    
    .view-option:hover:not(.active) {
        background-color: #f0f0f0;
    }
    
    .sort-select {
        padding: 8px 15px;
        border-radius: 8px;
        border: 1px solid #e0e0e0;
        font-size: 0.9rem;
        background-color: white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .sort-select:focus {
        border-color: #4361ee;
        box-shadow: 0 2px 12px rgba(67, 97, 238, 0.1);
        outline: none;
    }
    
    /* Thay đổi CSS cho layout sản phẩm */
    
    /* Chuyển từ grid sang flexbox */
    .wishlist-grid {
        display: flex;
        flex-wrap: wrap;
        margin: -12px; /* Tạo khoảng cách âm để bù lại padding của items */
    }
    
    .wishlist-item {
        padding: 12px;
        transition: all 0.3s ease;
    }
    
    /* Các kích thước khác nhau cho chế độ xem */
    .grid-3 .wishlist-item {
        width: 33.333%;
    }
    
    .grid-4 .wishlist-item {
        width: 25%;
    }
    
    .grid-2 .wishlist-item {
        width: 50%;
    }
    
    /* Chế độ xem list */
    .wishlist-list {
        display: flex;
        flex-direction: column;
        margin: 0;
    }
    
    .wishlist-list .wishlist-item {
        width: 100%;
        padding: 0;
        margin-bottom: 20px;
    }
    
    /* Responsive adjustments */
    @media (max-width: 1200px) {
        .grid-4 .wishlist-item {
            width: 33.333%;
        }
    }
    
    @media (max-width: 992px) {
        .grid-3 .wishlist-item,
        .grid-4 .wishlist-item {
            width: 50%;
        }
    }
    
    @media (max-width: 576px) {
        .grid-2 .wishlist-item,
        .grid-3 .wishlist-item,
        .grid-4 .wishlist-item {
            width: 100%;
        }
    }
    
    /* Hiệu ứng hover cải tiến */
    .wishlist-item {
        transform: translateY(0); /* Reset transform ở item thay vì card */
    }
    
    .wishlist-item:hover {
        transform: translateY(-8px);
        z-index: 2; /* Đảm bảo card hiển thị đè lên các card khác khi hover */
    }
    
    .wishlist-card {
        height: 100%;
        margin: 0;
        transform: none; /* Bỏ transform ở card */
    }
    
    .wishlist-card:hover {
        transform: none; /* Không cần transform ở card nữa */
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
    }
    
    /* Cải thiện hiệu ứng hover cho image */
    .wishlist-img {
        overflow: hidden;
        background-color: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /* Hiệu ứng ripple khi click */
    .btn-wishlist-action {
        position: relative;
        overflow: hidden;
    }
    
    .btn-wishlist-action::after {
        content: '';
        position: absolute;
        width: 100px;
        height: 100px;
        background: rgba(255, 255, 255, 0.3);
        border-radius: 50%;
        transform: scale(0);
        transform-origin: center;
        opacity: 0;
        pointer-events: none;
    }
    
    .btn-wishlist-action:active::after {
        animation: ripple 0.5s ease-out;
    }
    
    @keyframes ripple {
        0% {
            transform: scale(0);
            opacity: 0.5;
        }
        100% {
            transform: scale(2);
            opacity: 0;
        }
    }
    
    /* Cải thiện empty state */
    .empty-wishlist {
        width: 100%;
        max-width: 600px;
        margin: 0 auto;
    }
    
    /* Hiển thị nội dung theo chiều ngang */
    .wishlist-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        font-size: 0.8rem;
        color: #6c757d;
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
                                <li class="list-group-item active">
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
                <!-- Nội dung trang yêu thích -->
                <div class="card">
                    <div class="card-header bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0 d-flex align-items-center">
                                <i class="bx bx-heart me-2 text-danger"></i>
                                Sản phẩm yêu thích
                            </h4>
                            
                            <?php if (!empty($wishlistItems)): ?>
                                <form method="post" onsubmit="return confirm('Bạn có chắc chắn muốn xóa tất cả sản phẩm khỏi danh sách yêu thích?');">
                                    <input type="hidden" name="action" value="clear_wishlist">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bx bx-trash me-1"></i> Xóa tất cả
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <?php if (!empty($successMessage)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bx bx-check-circle me-1"></i> <?php echo $successMessage; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($errorMessage)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bx bx-error-circle me-1"></i> <?php echo $errorMessage; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (empty($wishlistItems)): ?>
                            <div class="empty-wishlist">
                                <i class="bx bx-heart"></i>
                                <h4>Danh sách yêu thích trống</h4>
                                <p class="text-muted mb-4">Bạn chưa có sản phẩm nào trong danh sách yêu thích</p>
                                <a href="/views/user/pages/products.php" class="btn btn-primary px-4 py-2">
                                    <i class="bx bx-shopping-bag me-1"></i> Khám phá sản phẩm
                                </a>
                            </div>
                        <?php else: ?>
                            <!-- Thêm thanh công cụ cho danh sách yêu thích -->
                            <div class="wishlist-container">
                                <div class="wishlist-controls">
                                    <div class="wishlist-count">
                                        <span><?php echo count($wishlistItems); ?> sản phẩm yêu thích</span>
                                    </div>
                                    <div class="wishlist-actions-top">
                                        <!-- Tùy chọn chế độ xem -->
                                        <div class="view-options">
                                            <button type="button" class="view-option active" data-view="grid" data-columns="3">
                                                <i class="bx bxs-grid"></i>
                                            </button>
                                            <button type="button" class="view-option" data-view="grid" data-columns="4">
                                                <i class="bx bxs-grid-alt"></i>
                                            </button>
                                            <button type="button" class="view-option" data-view="list">
                                                <i class="bx bx-list-ul"></i>
                                            </button>
                                        </div>
                                        
                                        <!-- Tùy chọn sắp xếp -->
                                        <select class="sort-select" id="wishlistSort">
                                            <option value="date-desc">Mới nhất</option>
                                            <option value="date-asc">Cũ nhất</option>
                                            <option value="price-asc">Giá thấp → cao</option>
                                            <option value="price-desc">Giá cao → thấp</option>
                                            <option value="name-asc">Tên A → Z</option>
                                            <option value="name-desc">Tên Z → A</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Danh sách sản phẩm đã cải tiến -->
                                <div class="wishlist-grid grid-3" id="wishlistItems">
                                    <?php foreach ($wishlistItems as $index => $item): ?>
                                        <div class="wishlist-item" data-id="<?php echo $item['wishlist_id']; ?>"
                                             data-date="<?php echo strtotime($item['created_at']); ?>"
                                             data-price="<?php echo $item['sale_active'] ? $item['product_sale_price'] : $item['product_price']; ?>"
                                             data-name="<?php echo htmlspecialchars($item['product_name']); ?>">
                                            <div class="wishlist-card">
                                                <div class="wishlist-img">
                                                    <?php if ($item['sale_active'] && isset($item['discount_percent'])): ?>
                                                        <div class="wishlist-badge">
                                                            <span class="badge bg-danger">-<?php echo $item['discount_percent']; ?>%</span>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="wishlist-actions">
                                                        <button type="button" class="remove-from-wishlist" data-id="<?php echo $item['wishlist_id']; ?>" title="Xóa khỏi yêu thích">
                                                            <i class="bx bx-x"></i>
                                                        </button>
                                                    </div>
                                                    
                                                    <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>">
                                                        <img src="<?php echo !empty($item['image_url']) ? htmlspecialchars($item['image_url']) : '/assets/img/product-placeholder.jpg'; ?>" 
                                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" loading="lazy">
                                                    </a>
                                                </div>
                                                
                                                <div class="wishlist-body">
                                                    <div class="wishlist-meta">
                                                        <?php if (!empty($item['category_name'])): ?>
                                                            <div class="wishlist-category">
                                                                <i class="bx bx-category"></i> <?php echo htmlspecialchars($item['category_name']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <div class="wishlist-date">
                                                            <i class="bx bx-calendar"></i> <?php echo date('d/m/Y', strtotime($item['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <h5 class="wishlist-title">
                                                        <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>">
                                                            <?php echo htmlspecialchars($item['product_name']); ?>
                                                        </a>
                                                    </h5>
                                                    
                                                    <div class="wishlist-price">
                                                        <?php if ($item['sale_active']): ?>
                                                            <span class="text-danger me-2"><?php echo number_format($item['product_sale_price'], 0, ',', '.'); ?>₫</span>
                                                            <span class="text-muted text-decoration-line-through"><?php echo number_format($item['product_price'], 0, ',', '.'); ?>₫</span>
                                                        <?php else: ?>
                                                            <span class="text-danger"><?php echo number_format($item['product_price'], 0, ',', '.'); ?>₫</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <?php if (!empty($item['short_description'])): ?>
                                                        <div class="wishlist-desc">
                                                            <?php echo htmlspecialchars(strip_tags($item['short_description'])); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="d-flex gap-2 mt-3">
                                                        <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>" class="btn btn-outline-primary btn-sm flex-grow-1 btn-wishlist-action">
                                                            <i class="bx bx-show-alt"></i> Xem chi tiết
                                                        </a>
                                                        
                                                        <?php if ($item['product_stock'] > 0): ?>
                                                            <button type="button" class="btn btn-primary btn-sm flex-grow-1 btn-wishlist-action add-to-cart-btn" 
                                                                    data-product-id="<?php echo $item['product_id']; ?>">
                                                                <i class="bx bx-cart-add"></i> Thêm vào giỏ
                                                            </button>
                                                        <?php else: ?>
                                                            <button class="btn btn-secondary btn-sm flex-grow-1 btn-wishlist-action" disabled>
                                                                <i class="bx bx-x-circle"></i> Hết hàng
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                
                                                <div class="wishlist-footer">
                                                    <div class="d-flex align-items-center">
                                                        <?php if (!empty($item['brand_name'])): ?>
                                                            <span class="text-muted small me-3">
                                                                <i class="bx bx-store me-1"></i> <?php echo htmlspecialchars($item['brand_name']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <?php if ($item['product_stock'] > 0): ?>
                                                        <span class="badge bg-success">
                                                            <i class="bx bx-check me-1"></i> Còn hàng
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">
                                                            <i class="bx bx-x me-1"></i> Hết hàng
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($wishlistItems)): ?>
                        <div class="card-footer bg-white border-top-0">
                            <a href="/views/user/pages/products.php" class="btn btn-outline-primary">
                                <i class="bx bx-shopping-bag me-1"></i> Tiếp tục mua sắm
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Khởi tạo các biến
    const wishlistItems = document.getElementById('wishlistItems');
    const viewOptions = document.querySelectorAll('.view-option');
    const sortSelect = document.getElementById('wishlistSort');
    
    if (!wishlistItems) return; // Nếu không có wishlist thì thoát
    
    // Chuyển đổi chế độ xem (grid/list)
    viewOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Gỡ bỏ active từ tất cả options
            viewOptions.forEach(opt => opt.classList.remove('active'));
            
            // Thêm active cho option được chọn
            this.classList.add('active');
            
            const viewType = this.getAttribute('data-view');
            const columns = this.getAttribute('data-columns');
            
            // Thay đổi class của container - cập nhật logic này
            if (viewType === 'list') {
                wishlistItems.className = 'wishlist-list';
            } else {
                wishlistItems.className = `wishlist-grid grid-${columns}`;
            }
                
            // Lưu vào localStorage
            localStorage.setItem('wishlist_view', viewType);
            localStorage.setItem('wishlist_columns', columns);
            
            // Thêm một chút delay để hiệu ứng smooth hơn
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 300);
        });
    });
    
    // Khôi phục chế độ xem đã lưu
    const savedView = localStorage.getItem('wishlist_view');
    const savedColumns = localStorage.getItem('wishlist_columns');
    
    if (savedView) {
        const option = document.querySelector(`.view-option[data-view="${savedView}"]${
            savedView === 'grid' && savedColumns ? `[data-columns="${savedColumns}"]` : ''
        }`);
        
        if (option) {
            option.click();
        }
    }
    
    // Sắp xếp sản phẩm
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            const [property, direction] = this.value.split('-');
            sortWishlistItems(property, direction);
            
            // Lưu vào localStorage
            localStorage.setItem('wishlist_sort', this.value);
        });
        
        // Khôi phục sắp xếp đã lưu
        const savedSort = localStorage.getItem('wishlist_sort');
        if (savedSort) {
            sortSelect.value = savedSort;
            const [property, direction] = savedSort.split('-');
            sortWishlistItems(property, direction);
        }
    }
    
    // Hàm sắp xếp sản phẩm
    function sortWishlistItems(property, direction) {
        const items = Array.from(document.querySelectorAll('.wishlist-item'));
        
        items.sort((a, b) => {
            let valueA, valueB;
            
            switch (property) {
                case 'date':
                    valueA = parseInt(a.getAttribute('data-date'));
                    valueB = parseInt(b.getAttribute('data-date'));
                    break;
                case 'price':
                    valueA = parseFloat(a.getAttribute('data-price'));
                    valueB = parseFloat(b.getAttribute('data-price'));
                    break;
                case 'name':
                    valueA = a.getAttribute('data-name').toLowerCase();
                    valueB = b.getAttribute('data-name').toLowerCase();
                    break;
            }
            
            // So sánh
            if (direction === 'asc') {
                return valueA > valueB ? 1 : -1;
            } else {
                return valueA < valueB ? 1 : -1;
            }
        });
        
        // Thêm lại vào container theo thứ tự mới
        items.forEach(item => {
            wishlistItems.appendChild(item);
        });
    }
    
    // Xử lý nút xóa sản phẩm khỏi wishlist
    document.querySelectorAll('.remove-from-wishlist').forEach(button => {
        button.addEventListener('click', function() {
            const wishlistId = this.getAttribute('data-id');
            const wishlistItem = document.querySelector(`.wishlist-item[data-id="${wishlistId}"]`);
            
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Xóa sản phẩm?',
                    text: 'Bạn có chắc chắn muốn xóa sản phẩm này khỏi danh sách yêu thích?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Xóa',
                    cancelButtonText: 'Hủy'
                }).then((result) => {
                    if (result.isConfirmed) {
                        removeWishlistItem(wishlistId, wishlistItem, this);
                    }
                });
            } else {
                if (confirm('Bạn có chắc chắn muốn xóa sản phẩm này khỏi danh sách yêu thích?')) {
                    removeWishlistItem(wishlistId, wishlistItem, this);
                }
            }
        });
    });
    
    // Xử lý nút thêm vào giỏ hàng
    document.querySelectorAll('.add-to-cart-btn').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            
            // Kiểm tra đăng nhập
            if (!<?php if (!isset($_SESSION['user_id'])): ?>
                window.location.href = '/views/user/pages/login.php?redirect=' + encodeURIComponent(window.location.href);
                return;
            <?php endif; ?>
            
            // Hiển thị loading
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Đang thêm...';
            this.disabled = true;
            
            fetch('/api/user/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=add&product_id=${productId}&quantity=1`
            })
            .then(response => response.json())
            .then(result => {
                // Xử lý kết quả
                if (result.success) {
                    this.innerHTML = '<i class="bx bx-check me-1"></i> Đã thêm';
                    showToast('success', 'Đã thêm sản phẩm vào giỏ hàng');
                } else {
                    this.innerHTML = originalText;
                    this.disabled = false;
                    showToast('error', result.message || 'Không thể thêm vào giỏ hàng. Vui lòng thử lại.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.innerHTML = originalText;
                this.disabled = false;
                showToast('error', 'Không thể thêm vào giỏ hàng. Vui lòng thử lại.');
            });
        });
    });
    
    // Thêm hiệu ứng ripple cho các nút
    document.querySelectorAll('.btn-wishlist-action').forEach(button => {
        button.addEventListener('mousedown', function(e) {
            const rect = this.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            const ripple = document.createElement('span');
            ripple.className = 'ripple-effect';
            ripple.style.left = `${x}px`;
            ripple.style.top = `${y}px`;
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });
    
    // Hiệu ứng mượt mà khi các items đang sắp xếp
    function smoothTransition() {
        const items = document.querySelectorAll('.wishlist-item');
        items.forEach((item, index) => {
            item.style.transitionDelay = `${index * 0.05}s`;
            item.classList.add('fade-in');
            
            setTimeout(() => {
                item.style.transitionDelay = '0s';
            }, 500);
        });
    }
    
    // Thêm hiệu ứng smooth transition sau khi sắp xếp
    const originalSortFunction = sortWishlistItems;
    sortWishlistItems = function(property, direction) {
        originalSortFunction(property, direction);
        smoothTransition();
    };
});
</script>

<style>
/* Animation styles */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.fade-in {
    animation: fadeIn 0.3s ease forwards;
}

/* Ripple effect */
.ripple-effect {
    position: absolute;
    border-radius: 50%;
    background-color: rgba(255, 255, 255, 0.4);
    width: 100px;
    height: 100px;
    margin-top: -50px;
    margin-left: -50px;
    animation: ripple-animation 0.6s ease-out;
    pointer-events: none;
}

@keyframes ripple-animation {
    from { transform: scale(0); opacity: 1; }
    to { transform: scale(2.5); opacity: 0; }
}
</style>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>