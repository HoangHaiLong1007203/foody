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
                            <div class="no-wishlist-items">
                                <i class="bx bx-heart"></i>
                                <h4>Danh sách yêu thích trống</h4>
                                <p class="text-muted mb-4">Bạn chưa có sản phẩm nào trong danh sách yêu thích</p>
                                <a href="/views/user/pages/shop.php" class="btn btn-primary px-4">
                                    <i class="bx bx-shopping-bag me-1"></i> Khám phá sản phẩm
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row g-4">
                                <?php foreach ($wishlistItems as $index => $item): ?>
                                    <div class="col-12 col-md-6 col-lg-4" style="animation-delay: <?php echo $index * 0.1; ?>s">
                                        <div class="wishlist-card">
                                            <div class="wishlist-img">
                                                <?php if ($item['sale_active'] && isset($item['discount_percent'])): ?>
                                                    <div class="wishlist-badge">
                                                        <span class="badge bg-danger">-<?php echo $item['discount_percent']; ?>%</span>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <div class="wishlist-actions">
                                                    <form method="post">
                                                        <input type="hidden" name="action" value="remove_wishlist">
                                                        <input type="hidden" name="wishlist_id" value="<?php echo $item['wishlist_id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-light rounded-circle shadow-sm" title="Xóa khỏi yêu thích">
                                                            <i class="bx bx-x"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                                
                                                <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>">
                                                    <img src="<?php echo !empty($item['image_url']) ? htmlspecialchars($item['image_url']) : '/assets/img/product-placeholder.jpg'; ?>" 
                                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                                </a>
                                            </div>
                                            
                                            <div class="wishlist-body">
                                                <h5 class="wishlist-title">
                                                    <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>" class="text-decoration-none text-dark">
                                                        <?php echo htmlspecialchars($item['product_name']); ?>
                                                    </a>
                                                </h5>
                                                
                                                <div class="wishlist-price">
                                                    <?php if ($item['sale_active']): ?>
                                                        <span class="text-danger fw-bold me-2"><?php echo number_format($item['product_sale_price'], 0, ',', '.'); ?>₫</span>
                                                        <span class="text-muted text-decoration-line-through"><?php echo number_format($item['product_price'], 0, ',', '.'); ?>₫</span>
                                                    <?php else: ?>
                                                        <span class="fw-bold"><?php echo number_format($item['product_price'], 0, ',', '.'); ?>₫</span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <?php if (!empty($item['short_description'])): ?>
                                                    <div class="wishlist-desc">
                                                        <?php echo htmlspecialchars(strip_tags($item['short_description'])); ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <div class="d-flex gap-2 mt-3">
                                                    <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>" class="btn btn-outline-primary btn-sm flex-grow-1 btn-wishlist-action">
                                                        <i class="bx bx-show-alt me-1"></i> Xem chi tiết
                                                    </a>
                                                    
                                                    <?php if ($item['product_stock'] > 0): ?>
                                                        <form method="post" class="flex-grow-1">
                                                            <input type="hidden" name="action" value="add_to_cart">
                                                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                            <button type="submit" class="btn btn-primary btn-sm w-100 btn-wishlist-action">
                                                                <i class="bx bx-cart-add me-1"></i> Thêm vào giỏ
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <button class="btn btn-secondary btn-sm flex-grow-1 btn-wishlist-action" disabled>
                                                            <i class="bx bx-x-circle me-1"></i> Hết hàng
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="wishlist-footer">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <?php if (!empty($item['brand_name'])): ?>
                                                        <span class="text-muted small"><i class="bx bx-store me-1"></i> <?php echo htmlspecialchars($item['brand_name']); ?></span>
                                                    <?php endif; ?>
                                                    <span class="text-muted small"><i class="bx bx-time me-1"></i> <?php echo date('d/m/Y', strtotime($item['created_at'])); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($wishlistItems)): ?>
                        <div class="card-footer bg-white border-top-0">
                            <a href="/views/user/pages/shop.php" class="btn btn-outline-primary">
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
    
    // Toast notification function
    function showToast(icon, message) {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });
        
        Toast.fire({
            icon: icon,
            title: message
        });
    }
    
    // Xử lý các nút thêm vào giỏ hàng với AJAX
    document.querySelectorAll('[name="action"][value="add_to_cart"]').forEach(input => {
        const form = input.form;
        const submitButton = form.querySelector('button[type="submit"]');
        
        form.addEventListener('submit', function(e) {
            e.preventDefault(); // Prevent traditional form submit
            
            const productId = this.querySelector('[name="product_id"]').value;
            const originalText = submitButton.innerHTML;
            
            // Show loading state
            submitButton.innerHTML = '<i class="bx bx-loader-alt bx-spin me-1"></i> Đang thêm...';
            submitButton.disabled = true;
            
            // Send AJAX request to add to cart
            fetch('/views/user/pages/wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=add_to_cart&product_id=${productId}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                // Success animation
                submitButton.innerHTML = '<i class="bx bx-check me-1"></i> Đã thêm';
                showToast('success', 'Đã thêm sản phẩm vào giỏ hàng');
                
                // Update cart count if there's a cart counter in header
                updateCartCounter();
                
                // Restore button after delay
                setTimeout(() => {
                    submitButton.innerHTML = originalText;
                    submitButton.disabled = false;
                }, 2000);
            })
            .catch(error => {
                console.error('Error:', error);
                submitButton.innerHTML = originalText;
                submitButton.disabled = false;
                showToast('error', 'Không thể thêm vào giỏ hàng. Vui lòng thử lại.');
            });
        });
    });
    
    // AJAX xử lý xóa sản phẩm khỏi wishlist
    document.querySelectorAll('.wishlist-actions form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const wishlistId = this.querySelector('[name="wishlist_id"]').value;
            const wishlistCard = this.closest('.col-12');
            
            if (!confirm('Bạn có chắc chắn muốn xóa sản phẩm này khỏi danh sách yêu thích?')) {
                return;
            }
            
            // Add loading effect
            const removeBtn = this.querySelector('button');
            const originalBtnHtml = removeBtn.innerHTML;
            removeBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i>';
            removeBtn.disabled = true;
            
            fetch('/api/user/wishlist.php?action=remove', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${wishlistId}`
            })
            .then(response => response.json())
            .then(result => {
                if (result.status === 'success') {
                    // Animate removal
                    wishlistCard.style.opacity = '0';
                    wishlistCard.style.transform = 'translateY(-20px)';
                    wishlistCard.style.transition = 'all 0.3s ease';
                    
                    setTimeout(() => {
                        wishlistCard.remove();
                        
                        // Check if wishlist is now empty
                        const remainingItems = document.querySelectorAll('.wishlist-card');
                        if (remainingItems.length === 0) {
                            // Replace with empty state
                            const cardBody = document.querySelector('.card-body');
                            cardBody.innerHTML = `
                                <div class="no-wishlist-items">
                                    <i class="bx bx-heart"></i>
                                    <h4>Danh sách yêu thích trống</h4>
                                    <p class="text-muted mb-4">Bạn chưa có sản phẩm nào trong danh sách yêu thích</p>
                                    <a href="/views/user/pages/shop.php" class="btn btn-primary px-4">
                                        <i class="bx bx-shopping-bag me-1"></i> Khám phá sản phẩm
                                    </a>
                                </div>
                            `;
                            
                            // Remove clear all button and footer
                            const clearAllBtn = document.querySelector('form [name="action"][value="clear_wishlist"]');
                            if (clearAllBtn) {
                                clearAllBtn.closest('form').remove();
                            }
                            
                            const cardFooter = document.querySelector('.card-footer');
                            if (cardFooter) {
                                cardFooter.remove();
                            }
                        }
                        
                        showToast('success', 'Đã xóa sản phẩm khỏi danh sách yêu thích');
                    }, 300);
                } else {
                    // Restore button state
                    removeBtn.innerHTML = originalBtnHtml;
                    removeBtn.disabled = false;
                    showToast('error', 'Không thể xóa sản phẩm. Vui lòng thử lại.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                removeBtn.innerHTML = originalBtnHtml;
                removeBtn.disabled = false;
                showToast('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
            });
        });
    });
    
    // AJAX xử lý xóa tất cả
    const clearAllForm = document.querySelector('form [name="action"][value="clear_wishlist"]');
    if (clearAllForm) {
        clearAllForm.form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!confirm('Bạn có chắc chắn muốn xóa tất cả sản phẩm khỏi danh sách yêu thích?')) {
                return;
            }
            
            // Add loading effect
            const clearBtn = this.querySelector('button');
            const originalBtnHtml = clearBtn.innerHTML;
            clearBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin me-1"></i> Đang xóa...';
            clearBtn.disabled = true;
            
            fetch('/api/user/wishlist.php?action=clear', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                }
            })
            .then(response => response.json())
            .then(result => {
                if (result.status === 'success') {
                    // Replace with empty state
                    const cardBody = document.querySelector('.card-body');
                    cardBody.innerHTML = `
                        <div class="no-wishlist-items">
                            <i class="bx bx-heart"></i>
                            <h4>Danh sách yêu thích trống</h4>
                            <p class="text-muted mb-4">Bạn chưa có sản phẩm nào trong danh sách yêu thích</p>
                            <a href="/views/user/pages/shop.php" class="btn btn-primary px-4">
                                <i class="bx bx-shopping-bag me-1"></i> Khám phá sản phẩm
                            </a>
                        </div>
                    `;
                    
                    // Remove clear all button and footer
                    this.remove();
                    
                    const cardFooter = document.querySelector('.card-footer');
                    if (cardFooter) {
                        cardFooter.remove();
                    }
                    
                    showToast('success', 'Đã xóa tất cả sản phẩm khỏi danh sách yêu thích');
                } else {
                    // Restore button state
                    clearBtn.innerHTML = originalBtnHtml;
                    clearBtn.disabled = false;
                    showToast('error', 'Không thể xóa sản phẩm. Vui lòng thử lại.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                clearBtn.innerHTML = originalBtnHtml;
                clearBtn.disabled = false;
                showToast('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
            });
        });
    }
    
    // Function to update cart counter
    function updateCartCounter() {
        const cartCounters = document.querySelectorAll('.cart-counter');
        if (cartCounters.length === 0) return;
        
        fetch('/api/user/cart.php?action=count')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    cartCounters.forEach(counter => {
                        counter.textContent = data.count;
                        
                        // Flash animation
                        counter.classList.add('flash-update');
                        setTimeout(() => counter.classList.remove('flash-update'), 1000);
                    });
                }
            })
            .catch(error => console.error('Error updating cart count:', error));
    }
    
    // Auto-dismiss alerts
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            if (alert && alert.parentNode) {
                // Check if Bootstrap is available
                if (typeof bootstrap !== 'undefined') {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                } else {
                    // Fallback to manual removal
                    alert.classList.add('fade');
                    setTimeout(() => alert.remove(), 150);
                }
            }
        }, 5000);
});
</script>

<style>
/* Additional styles for animations */
@keyframes flash-update {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.3); background-color: #dc3545; }
}

.flash-update {
    animation: flash-update 0.5s ease;
}

.wishlist-card {
    position: relative;
    transition: all 0.3s ease, opacity 0.3s ease, transform 0.3s ease;
}

.wishlist-actions button {
    transition: all 0.2s ease;
}

.wishlist-actions button:hover {
    transform: scale(1.1);
    box-shadow: 0 3px 8px rgba(0,0,0,0.2);
}
</style>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>