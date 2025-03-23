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
    
    /* Cải thiện layout cho trang wishlist - Phiên bản gọn gàng hơn */
    .wishlist-card {
        display: flex;
        flex-direction: row;
        height: auto;
        transition: all 0.3s ease;
        border-radius: 12px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        margin-bottom: 16px;
        overflow: hidden;
        border: 1px solid #f0f0f0;
    }
    
    .wishlist-img {
        width: 150px;
        min-width: 150px;
        height: 150px;
        background-color: #f8f9fa;
        position: relative;
    }
    
    .wishlist-img img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 8px;
    }
    
    .wishlist-badge {
        position: absolute;
        top: 8px;
        left: 8px;
        z-index: 2;
    }
    
    .wishlist-body {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: 15px;
        position: relative;
    }
    
    .wishlist-footer {
        width: 180px;
        min-width: 180px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 15px;
        background-color: #f9f9f9;
        border-left: 1px solid #f0f0f0;
    }
    
    /* Responsive cho layout mới */
    @media (max-width: 768px) {
        .wishlist-card {
            flex-direction: column;
        }
        
        .wishlist-img {
            width: 100%;
            height: 200px;
    }
    
    .wishlist-footer {
            width: 100%;
            border-left: none;
        border-top: 1px solid #f0f0f0;
            flex-direction: row;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .wishlist-footer > * {
            flex: 1;
            min-width: 120px;
        }
    }
    
    /* Điều chỉnh tiêu đề và các phần tử khác */
    .wishlist-title {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 8px;
        line-height: 1.3;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }
    
    .wishlist-title a {
        color: #333;
        text-decoration: none;
    }
    
    .wishlist-title a:hover {
        color: #0d6efd;
    }
    
    .wishlist-meta {
        display: flex;
        gap: 15px;
        font-size: 0.8rem;
        color: #6c757d;
        margin-bottom: 10px;
    }
    
    .wishlist-price {
        margin-bottom: 10px;
        font-weight: 500;
    }
    
    .wishlist-desc {
        font-size: 0.875rem;
        color: #6c757d;
        margin-bottom: 10px;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }
    
    .brand-info {
        margin-top: auto;
        padding-top: 10px;
    }
    
    /* Cải thiện các nút hành động */
    .btn-wishlist-action {
        width: 100%;
        padding: 8px 12px;
        margin-bottom: 8px;
        border-radius: 6px;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.2s ease;
    }
    
    .btn-wishlist-action:last-child {
        margin-bottom: 0;
    }
    
    .stock-badge {
        margin-bottom: 12px;
        padding: 5px 10px;
        border-radius: 6px;
        font-size: 0.8rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    /* Cải thiện thanh điều khiển */
    .wishlist-controls {
        background-color: #fff;
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        border: 1px solid #f0f0f0;
    }
    
    .wishlist-count {
        font-weight: 500;
        color: #333;
    }
    
    .sort-select {
        padding: 6px 12px;
        border-radius: 6px;
        border: 1px solid #dee2e6;
        font-size: 0.875rem;
        background-color: white;
        cursor: pointer;
    }
    
    /* Hiệu chỉnh cho empty state */
    .empty-wishlist {
        padding: 50px 20px;
        text-align: center;
        background-color: #fff;
        border-radius: 12px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
    }
    
    .empty-wishlist i {
        font-size: 60px;
        color: #e0e0e0;
        margin-bottom: 20px;
    }
    
    .empty-wishlist h4 {
        margin-bottom: 10px;
        color: #333;
    }
    
    /* Hiệu ứng hover */
    .wishlist-card:hover {
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }
    
    /* Thiết lập form */
    .remove-wishlist-form, .add-to-cart-form {
        width: 100%;
        margin-bottom: 8px;
    }
    
    .remove-wishlist-form:last-child, .add-to-cart-form:last-child {
        margin-bottom: 0;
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
                        
                            <div class="wishlist-container">
                            <?php if (!empty($wishlistItems)): ?>
                                <div class="wishlist-controls">
                                    <div class="wishlist-count">
                                        <span><i class="bx bx-heart-circle me-1"></i> <?php echo count($wishlistItems); ?> sản phẩm yêu thích</span>
                                    </div>
                                    <div class="wishlist-actions-top">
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
                                
                                <!-- Danh sách sản phẩm với layout cải tiến -->
                                <div class="wishlist-items" id="wishlistItems">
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
                                                    
                                                    <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>">
                                                        <img src="<?php echo !empty($item['image_url']) ? htmlspecialchars($item['image_url']) : '/assets/img/product-placeholder.jpg'; ?>" 
                                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" loading="lazy">
                                                    </a>
                                                </div>
                                                
                                                <div class="wishlist-body">
                                                    <h5 class="wishlist-title">
                                                        <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>">
                                                            <?php echo htmlspecialchars($item['product_name']); ?>
                                                        </a>
                                                    </h5>
                                                    
                                                    <div class="wishlist-meta">
                                                        <?php if (!empty($item['category_name'])): ?>
                                                            <div class="wishlist-category">
                                                                <i class="bx bx-category"></i> <?php echo htmlspecialchars($item['category_name']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <?php if (!empty($item['brand_name'])): ?>
                                                            <div class="wishlist-brand">
                                                                <i class="bx bx-store"></i> <?php echo htmlspecialchars($item['brand_name']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <div class="wishlist-date">
                                                            <i class="bx bx-calendar"></i> <?php echo date('d/m/Y', strtotime($item['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                    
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
                                                </div>
                                                
                                                <div class="wishlist-footer">
                                                    <?php if ($item['product_stock'] > 0): ?>
                                                        <span class="stock-badge bg-success">
                                                            <i class="bx bx-check"></i> Còn hàng
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="stock-badge bg-danger">
                                                            <i class="bx bx-x"></i> Hết hàng
                                                        </span>
                                                    <?php endif; ?>
                                                    
                                                        <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>" class="btn btn-outline-primary btn-sm btn-wishlist-action">
                                                            <i class="bx bx-show-alt"></i> Xem chi tiết
                                                        </a>
                                                        
                                                        <?php if ($item['product_stock'] > 0): ?>
                                                            <form method="post" class="add-to-cart-form">
                                                                <input type="hidden" name="action" value="add_to_cart">
                                                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                                <button type="submit" class="btn btn-primary btn-sm btn-wishlist-action">
                                                                <i class="bx bx-cart-add"></i> Thêm vào giỏ
                                                            </button>
                                                            </form>
                                                        <?php else: ?>
                                                            <button class="btn btn-secondary btn-sm btn-wishlist-action" disabled>
                                                                <i class="bx bx-x-circle"></i> Hết hàng
                                                            </button>
                                                        <?php endif; ?>
                                                        
                                                        <form method="post" class="remove-wishlist-form">
                                                            <input type="hidden" name="action" value="remove_wishlist">
                                                            <input type="hidden" name="wishlist_id" value="<?php echo $item['wishlist_id']; ?>">
                                                            <button type="submit" class="btn btn-outline-danger btn-sm btn-wishlist-action">
                                                                <i class="bx bx-trash"></i> Xóa
                                                            </button>
                                                        </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-wishlist">
                                    <i class="bx bx-heart"></i>
                                    <h4>Danh sách yêu thích trống</h4>
                                    <p class="text-muted mb-4">Bạn chưa có sản phẩm nào trong danh sách yêu thích</p>
                                    <a href="/views/user/pages/products.php" class="btn btn-primary px-4 py-2">
                                        <i class="bx bx-shopping-bag me-1"></i> Khám phá sản phẩm
                                    </a>
                            </div>
                        <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($wishlistItems)): ?>
                        <div class="card-footer bg-white border-top-0 py-3">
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
    const sortSelect = document.getElementById('wishlistSort');
    
    if (!wishlistItems) return; // Nếu không có wishlist thì thoát
    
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