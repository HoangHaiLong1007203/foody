<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Kiểm tra đăng nhập
    if (!isset($_SESSION['user_id'])) {
        include_once __DIR__ . '/../layouts/header.php';
        include_once __DIR__ . '/../layouts/navbar.php';
        echo '<div class="container my-5 text-center">
                <h1 class="mb-4">Giỏ hàng</h1>
                <div class="alert alert-warning">
                    <p>Vui lòng <a href="/views/user/pages/login.php">đăng nhập</a> để xem giỏ hàng của bạn.</p>
                </div>
                <a href="/" class="btn btn-primary mt-3">Quay lại trang chủ</a>
              </div>';
        include_once __DIR__ . '/../layouts/footer.php';
        exit;
    }
    
    // Xử lý các hành động
    $successMessage = '';
    $errorMessage = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Xử lý cập nhật số lượng
        if (isset($_POST['action']) && $_POST['action'] === 'update_quantity') {
            $cartId = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
            $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;
            
            if ($cartId <= 0) {
                $errorMessage = 'ID giỏ hàng không hợp lệ';
            } elseif ($quantity <= 0) {
                // Xóa sản phẩm khỏi giỏ hàng
                $stmt = $pdo->prepare("DELETE FROM Cart WHERE cart_id = ? AND user_id = ?");
                $stmt->execute([$cartId, $_SESSION['user_id']]);
                $successMessage = 'Đã xóa sản phẩm khỏi giỏ hàng';
            } else {
                // Kiểm tra tồn kho
                $stmt = $pdo->prepare("
                    SELECT c.product_id, c.variant_id, p.stock as product_stock, v.stock as variant_stock 
                    FROM Cart c
                    LEFT JOIN Products p ON c.product_id = p.product_id
                    LEFT JOIN Product_Variants v ON c.variant_id = v.variant_id
                    WHERE c.cart_id = ? AND c.user_id = ?
                ");
                $stmt->execute([$cartId, $_SESSION['user_id']]);
                $item = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$item) {
                    $errorMessage = 'Sản phẩm không tồn tại trong giỏ hàng';
                } else {
                    $stock = $item['variant_id'] ? $item['variant_stock'] : $item['product_stock'];
                    
                    if ($quantity > $stock) {
                        $errorMessage = 'Số lượng vượt quá tồn kho';
                    } else {
                        // Cập nhật số lượng
                        $stmt = $pdo->prepare("
                            UPDATE Cart SET quantity = ?, updated_at = NOW() 
                            WHERE cart_id = ? AND user_id = ?
                        ");
                        $stmt->execute([$quantity, $cartId, $_SESSION['user_id']]);
                        $successMessage = 'Đã cập nhật số lượng sản phẩm';
                    }
                }
            }
        }
        
        // Xử lý xóa sản phẩm
        if (isset($_POST['action']) && $_POST['action'] === 'remove_item') {
            $cartId = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
            
            if ($cartId <= 0) {
                $errorMessage = 'ID giỏ hàng không hợp lệ';
            } else {
                $stmt = $pdo->prepare("DELETE FROM Cart WHERE cart_id = ? AND user_id = ?");
                $stmt->execute([$cartId, $_SESSION['user_id']]);
                $successMessage = 'Đã xóa sản phẩm khỏi giỏ hàng';
            }
        }
        
        // Xử lý xóa tất cả
        if (isset($_POST['action']) && $_POST['action'] === 'clear_cart') {
            $stmt = $pdo->prepare("DELETE FROM Cart WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $successMessage = 'Đã xóa tất cả sản phẩm khỏi giỏ hàng';
        }
        
        // Thêm sản phẩm vào giỏ hàng từ yêu thích
        if (isset($_POST['action']) && $_POST['action'] === 'add_to_cart_from_wishlist') {
            $productId = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
            
            if ($productId <= 0) {
                $errorMessage = 'ID sản phẩm không hợp lệ';
            } else {
                // Kiểm tra tồn kho
                $stmt = $pdo->prepare("SELECT stock FROM Products WHERE product_id = ?");
                $stmt->execute([$productId]);
                $stock = $stmt->fetchColumn();
                
                if ($stock <= 0) {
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
    
    // Lấy dữ liệu giỏ hàng
    $stmt = $pdo->prepare("
        SELECT 
            c.cart_id, 
            c.product_id, 
            c.variant_id, 
            c.quantity,
            p.name as product_name, 
            p.slug as product_slug,
            p.price as product_price, 
            p.sale_price as product_sale_price,
            p.sale_start_date as product_sale_start,
            p.sale_end_date as product_sale_end,
            p.stock as product_stock,
            v.name as variant_name,
            v.price as variant_price,
            v.sale_price as variant_sale_price,
            v.stock as variant_stock,
            v.attributes as variant_attributes,
            (SELECT pi.image_url FROM Product_Images pi 
             WHERE pi.product_id = p.product_id AND 
                   (c.variant_id IS NULL OR pi.variant_id = c.variant_id) AND 
                   pi.is_primary = 1 
             LIMIT 1) as image_url
        FROM Cart c
        JOIN Products p ON c.product_id = p.product_id
        LEFT JOIN Product_Variants v ON c.variant_id = v.variant_id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Tính tổng giá trị giỏ hàng
    $cartTotal = 0;
    $cartTotalItems = 0;
    $now = time();
    
    foreach ($cartItems as &$item) {
        // Lấy giá sản phẩm
        if ($item['variant_id']) {
            $price = $item['variant_price'];
            $salePrice = $item['variant_sale_price'];
            $stock = $item['variant_stock'];
        } else {
            $price = $item['product_price'];
            $salePrice = $item['product_sale_price'];
            $stock = $item['product_stock'];
            
            // Kiểm tra khuyến mãi
            $saleActive = false;
            if (!empty($salePrice) && $salePrice > 0 && $salePrice < $price) {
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
            
            if ($saleActive) {
                $price = $salePrice;
            }
        }
        
        // Tính tổng giá trị sản phẩm
        $item['total_price'] = $price * $item['quantity'];
        $item['current_price'] = $price;
        $item['available_stock'] = $stock;
        
        // Cập nhật tổng giỏ hàng
        $cartTotal += $item['total_price'];
        $cartTotalItems += $item['quantity'];
        
        // Parse variant attributes
        if (!empty($item['variant_attributes'])) {
            $item['attributes'] = json_decode($item['variant_attributes'], true);
        }
    }
    
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = "Giỏ hàng - WebSaler";
$pageMetaDescription = "Giỏ hàng của bạn tại WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>
<!-- Thêm CSS để cải thiện giao diện -->
<style>
    /* Màu sắc và biến chung */
    :root {
        --primary-color: #3f51b5;
        --primary-hover: #303f9f;
        --secondary-color: #f44336;
        --accent-color: #ff4081;
        --success-color: #4CAF50;
        --warning-color: #ff9800;
        --light-color: #f5f5f5;
        --border-color: #e0e0e0;
        --text-color: #333333;
        --text-muted: #757575;
        --shadow-sm: 0 2px 5px rgba(0,0,0,0.05);
        --shadow-md: 0 4px 10px rgba(0,0,0,0.1);
        --border-radius: 10px;
        --transition: all 0.3s ease;
    }

    /* Container và layout */
    .cart-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .cart-page-title {
        font-weight: 700;
        color: var(--text-color);
        margin-bottom: 1.5rem;
        font-size: 2rem;
        position: relative;
        padding-bottom: 0.5rem;
    }
    
    .cart-page-title:after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 80px;
        height: 3px;
        background: var(--primary-color);
        border-radius: 3px;
    }

    /* Cart Cards */
    .cart-card {
        border: none;
        border-radius: var(--border-radius);
        overflow: hidden;
        transition: var(--transition);
        box-shadow: var(--shadow-sm);
        margin-bottom: 1.5rem;
        background-color: #fff;
    }
    
    .cart-card:hover {
        box-shadow: var(--shadow-md);
    }
    
    .cart-header {
        background-color: #fff;
        border-bottom: 1px solid var(--border-color);
        padding: 1rem 1.5rem;
    }
    
    .cart-header h5 {
        font-weight: 600;
        margin-bottom: 0;
    }
    
    .cart-body {
        padding: 0;
    }
    
    .cart-summary {
        padding: 1.5rem;
    }
    
    /* Cart items */
    .cart-table {
        margin-bottom: 0;
    }
    
    .cart-table th {
        padding: 1rem;
        font-weight: 600;
        border-bottom-width: 1px;
        color: var(--text-muted);
    }
    
    .cart-table td {
        padding: 1.25rem 1rem;
        vertical-align: middle;
        border-color: var(--border-color);
    }
    
    .cart-item {
        transition: var(--transition);
    }
    
    .cart-item:hover {
        background-color: rgba(0, 0, 0, 0.01);
    }
    
    .cart-item.removing {
        opacity: 0.5;
        background-color: rgba(244, 67, 54, 0.05);
    }
    
    .cart-empty {
        padding: 3rem 1.5rem;
        text-align: center;
    }
    
    .cart-empty i {
        font-size: 3rem;
        margin-bottom: 1.5rem;
        opacity: 0.3;
    }
    
    .cart-empty h3 {
        font-weight: 600;
        margin-bottom: 1rem;
    }
    
    /* Sản phẩm */
    .cart-product-img {
        width: 90px;
        height: 90px;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border-color);
        position: relative;
    }
    
    .cart-product-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: var(--transition);
    }
    
    .cart-product-img:hover img {
        transform: scale(1.05);
    }
    
    .cart-product-name {
        font-weight: 600;
        font-size: 1rem;
        margin-bottom: 0.35rem;
        line-height: 1.4;
    }
    
    .cart-product-name a {
        color: var(--text-color);
        text-decoration: none;
        transition: var(--transition);
    }
    
    .cart-product-name a:hover {
        color: var(--primary-color);
    }
    
    .cart-product-variant {
        font-size: 0.85rem;
        color: var(--text-muted);
        background-color: var(--light-color);
        padding: 0.15rem 0.5rem;
        border-radius: 4px;
        display: inline-block;
        margin-right: 0.5rem;
    }
    
    .cart-product-attribute {
        font-size: 0.85rem;
        color: var(--text-muted);
    }
    
    .cart-product-stock {
        font-size: 0.8rem;
        color: var(--secondary-color);
        margin-top: 0.5rem;
        display: flex;
        align-items: center;
    }
    
    .cart-product-stock i {
        margin-right: 0.25rem;
        font-size: 0.9rem;
    }
    
    /* Quantity control */
    .quantity-control {
        display: flex;
        align-items: center;
        max-width: 130px;
        height: 40px;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid var(--border-color);
        background-color: #fff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        margin: 0 auto;
    }
    
    .quantity-btn {
        width: 38px;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        background-color: #fafafa;
        border: none;
        transition: var(--transition);
        color: var(--text-color);
    }
    
    .quantity-btn:hover {
        background-color: var(--light-color);
        color: var(--primary-color);
    }
    
    .quantity-btn:focus {
        outline: none;
        box-shadow: none;
    }
    
    .quantity-btn:active {
        transform: scale(0.97);
    }
    
    .quantity-btn.disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    
    .quantity-input {
        width: 50px;
        height: 100%;
        text-align: center;
        border: none;
        outline: none;
        font-weight: 600;
        background-color: transparent;
        flex: 1;
        padding: 0;
        font-size: 0.95rem;
    }
    
    .quantity-input::-webkit-inner-spin-button, 
    .quantity-input::-webkit-outer-spin-button { 
        -webkit-appearance: none;
        margin: 0;
    }
    
    /* Pricing */
    .cart-price {
        font-weight: 600;
        font-size: 1rem;
        color: var(--text-color);
    }
    
    .cart-item-total {
        color: var(--primary-color);
        font-weight: 700;
        font-size: 1.05rem;
    }
    
    /* Tổng cộng và thanh toán */
    .cart-summary-row {
        display: flex;
        justify-content: space-between;
        padding: 0.75rem 0;
        font-size: 0.95rem;
    }
    
    .cart-summary-row.border-row {
        border-top: 1px solid var(--border-color);
        border-bottom: 1px solid var(--border-color);
        padding: 1rem 0;
        margin: 0.75rem 0;
    }
    
    .cart-summary-label {
        color: var(--text-muted);
    }
    
    .cart-summary-value {
        font-weight: 600;
    }
    
    .cart-total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }
    
    .cart-total-label {
        font-size: 1.1rem;
        font-weight: 600;
    }
    
    .cart-total-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary-color);
    }
    
    .checkout-button {
        width: 100%;
        padding: 0.75rem 1rem;
        font-weight: 600;
        font-size: 1rem;
        background-color: var(--primary-color);
        border-color: var(--primary-color);
        box-shadow: 0 4px 12px rgba(63, 81, 181, 0.15);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }
    
    .checkout-button:hover {
        background-color: var(--primary-hover);
        border-color: var(--primary-hover);
        box-shadow: 0 6px 15px rgba(63, 81, 181, 0.25);
        transform: translateY(-2px);
    }
    
    .checkout-button:active {
        transform: translateY(0);
    }
    
    .checkout-button i {
        font-size: 1.25rem;
    }
    
    /* Coupon area */
    .coupon-card {
        background-color: #fff;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-sm);
        margin-bottom: 1.5rem;
        border: none;
        overflow: hidden;
    }
    
    .coupon-header {
        background-color: #fff;
        border-bottom: 1px solid var(--border-color);
        padding: 1rem 1.5rem;
    }
    
    .coupon-body {
        padding: 1.5rem;
    }
    
    .coupon-input {
        height: 48px;
        border-color: var(--border-color);
        box-shadow: none;
        transition: var(--transition);
    }
    
    .coupon-input:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(63, 81, 181, 0.15);
    }
    
    .coupon-button {
        height: 48px;
        min-width: 100px;
        font-weight: 600;
        background-color: var(--primary-color);
        border-color: var(--primary-color);
    }
    
    .coupon-button:hover {
        background-color: var(--primary-hover);
        border-color: var(--primary-hover);
    }
    
    /* Action buttons */
    .btn-continue-shopping {
        padding: 0.6rem 1.25rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 500;
        transition: var(--transition);
        border-color: #ddd;
    }
    
    .btn-continue-shopping:hover {
        background-color: var(--light-color);
        border-color: #ccc;
    }
    
    .btn-continue-shopping i {
        font-size: 1.1rem;
    }
    
    .btn-action {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        cursor: pointer;
        background-color: transparent;
        border: none;
        transition: var(--transition);
        color: var(--text-muted);
    }
    
    .btn-action:hover {
        background-color: rgba(0, 0, 0, 0.05);
        color: var(--text-color);
    }
    
    .btn-action.btn-remove {
        color: var(--text-muted);
    }
    
    .btn-action.btn-remove:hover {
        color: var(--secondary-color);
        background-color: rgba(244, 67, 54, 0.1);
    }
    
    .btn-action i {
        font-size: 1.25rem;
    }
    
    .btn-save-for-later {
        color: var(--primary-color);
        background-color: transparent;
        border: none;
        font-size: 0.875rem;
        padding: 0;
        margin-top: 0.5rem;
        display: inline-flex;
        align-items: center;
        transition: var(--transition);
    }
    
    .btn-save-for-later:hover {
        color: var(--primary-hover);
        text-decoration: underline;
    }
    
    .btn-save-for-later i {
        margin-right: 0.25rem;
        font-size: 1rem;
    }
    
    /* Card styles */
    .promo-card {
        display: block;
        background-color: rgba(3, 169, 244, 0.05);
        border: 1px dashed #03a9f4;
        padding: 1rem;
        border-radius: 8px;
        margin-top: 1rem;
        text-decoration: none;
        color: #0288d1;
        font-weight: 500;
        font-size: 0.875rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .promo-card i {
        font-size: 1.25rem;
    }
    
    .promo-card:hover {
        background-color: rgba(3, 169, 244, 0.1);
        color: #0277bd;
    }
    
    /* Savings display */
    .savings-badge {
        display: inline-block;
        background-color: rgba(76, 175, 80, 0.1);
        color: var(--success-color);
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.15rem 0.5rem;
        border-radius: 4px;
        margin-left: 0.5rem;
    }
    
    .old-price {
        text-decoration: line-through;
        color: var(--text-muted);
        font-size: 0.875rem;
        margin-left: 0.5rem;
        font-weight: normal;
    }
    
    /* Free shipping highlight */
    .free-shipping {
        font-size: 0.75rem;
        color: var(--success-color);
        margin-top: 0.25rem;
        display: flex;
        align-items: center;
        font-weight: 500;
    }
    
    .free-shipping i {
        margin-right: 0.25rem;
        font-size: 0.875rem;
    }
    
    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    
    /* Responsive */
    @media (max-width: 767.98px) {
        .cart-table thead {
            display: none;
        }
        
        .cart-item {
            display: flex;
            flex-wrap: wrap;
            position: relative;
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .cart-item td {
            border: none;
            padding: 0.25rem;
        }
        
        .cart-item td:first-child {
            width: 100px;
            padding-right: 1rem;
        }
        
        .cart-item td:nth-child(2) {
            width: calc(100% - 100px);
        }
        
        .cart-item td:nth-child(3),
        .cart-item td:nth-child(4),
        .cart-item td:nth-child(5) {
            width: 33.333%;
            text-align: center;
            padding-top: 1rem;
        }
        
        .cart-item td:nth-child(6) {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: auto;
            padding: 0;
        }
        
        .cart-price:before,
        .cart-item-total:before {
            content: attr(data-title);
            display: block;
            font-weight: normal;
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-bottom: 0.25rem;
        }
        
        .quantity-control {
            margin: 0 auto;
        }
    }
    
    /* Added badge styles */
    .cart-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background-color: var(--secondary-color);
        color: white;
        border-radius: 12px;
        padding: 2px 6px;
        font-size: 10px;
        font-weight: 600;
        z-index: 1;
        min-width: 20px;
        text-align: center;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    
    /* Delivery estimate styles */
    .delivery-estimate {
        font-size: 0.875rem;
        color: var(--text-muted);
        margin-top: 0.5rem;
        display: flex;
        align-items: center;
    }
    
    .delivery-estimate i {
        margin-right: 0.375rem;
        font-size: 1rem;
        color: var(--warning-color);
    }
</style>

<main class="py-5">
    <div class="container cart-container">
        <h1 class="cart-page-title mb-4">Giỏ hàng của bạn</h1>
        
        <!-- Thông báo -->
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bx bx-check-circle me-2"></i>
                <?php echo $successMessage; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bx bx-error-circle me-2"></i>
                <?php echo $errorMessage; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (empty($cartItems)): ?>
            <!-- Giỏ hàng trống -->
            <div class="card cart-card">
                <div class="cart-empty">
                    <i class="bx bx-cart"></i>
                    <h3>Giỏ hàng của bạn đang trống</h3>
                    <p class="text-muted mb-4">Trông có vẻ như bạn chưa thêm bất kỳ sản phẩm nào vào giỏ hàng.</p>
                    <a href="/views/user/pages/products.php" class="btn btn-primary px-4 py-2">
                        <i class="bx bx-shopping-bag me-2"></i> Khám phá sản phẩm ngay
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Hiển thị giỏ hàng -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="card cart-card">
                        <div class="cart-header d-flex justify-content-between align-items-center">
                            <h5>
                                <i class="bx bx-cart me-2"></i>
                                Sản phẩm (<?php echo $cartTotalItems; ?>)
                            </h5>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="action" value="clear_cart">
                                <button type="submit" class="btn btn-sm btn-outline-danger d-flex align-items-center" 
                                        onclick="return confirm('Bạn có chắc chắn muốn xóa tất cả sản phẩm?')">
                                    <i class="bx bx-trash me-1"></i> Xóa tất cả
                                </button>
                            </form>
                        </div>
                        
                        <div class="cart-body">
                            <div class="table-responsive">
                                <table class="table cart-table">
                                    <thead>
                                        <tr>
                                            <th width="100">Sản phẩm</th>
                                            <th>Thông tin</th>
                                            <th width="110" class="text-center">Đơn giá</th>
                                            <th width="150" class="text-center">Số lượng</th>
                                            <th width="130" class="text-center">Thành tiền</th>
                                            <th width="40"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cartItems as $item): ?>
                                            <tr class="cart-item" id="cart-item-<?php echo $item['cart_id']; ?>">
                                                <!-- Hình ảnh -->
                                                <td>
                                                    <div class="cart-product-img">
                                                        <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>">
                                                            <?php if (!empty($item['image_url'])): ?>
                                                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                                            <?php else: ?>
                                                                <div class="no-image">
                                                                    <i class="bx bx-image"></i>
                                                                </div>
                                                            <?php endif; ?>
                                                        </a>
                                                        <?php if ($item['quantity'] > 1): ?>
                                                            <span class="cart-badge"><?php echo $item['quantity']; ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                
                                                <!-- Thông tin sản phẩm -->
                                                <td>
                                                    <h5 class="cart-product-name">
                                                        <a href="/views/user/pages/product.php?slug=<?php echo $item['product_slug']; ?>">
                                                            <?php echo htmlspecialchars($item['product_name']); ?>
                                                        </a>
                                                    </h5>
                                                    
                                                    <?php if (!empty($item['variant_name'])): ?>
                                                        <div class="cart-product-variant mb-1">
                                                            <?php echo htmlspecialchars($item['variant_name']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (!empty($item['attributes'])): ?>
                                                        <div class="cart-product-attribute">
                                                            <?php foreach ($item['attributes'] as $key => $value): ?>
                                                                <span class="me-2"><?php echo htmlspecialchars(ucfirst($key)); ?>: <strong><?php echo htmlspecialchars($value); ?></strong></span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($item['available_stock'] < 5): ?>
                                                        <div class="cart-product-stock">
                                                            <i class="bx bx-error-circle"></i> Chỉ còn <?php echo $item['available_stock']; ?> sản phẩm
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="free-shipping">
                                                            <i class="bx bx-check-circle"></i> Đủ điều kiện giao hàng miễn phí
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="delivery-estimate">
                                                        <i class="bx bx-time"></i> Dự kiến giao hàng: 1-3 ngày làm việc
                                                    </div>
                                                    
                                                    <button type="button" class="btn-save-for-later">
                                                        <i class="bx bx-bookmark"></i> Để dành mua sau
                                                    </button>
                                                </td>
                                                
                                                <!-- Đơn giá -->
                                                <td class="text-center">
                                                    <div class="cart-price" data-title="Đơn giá">
                                                        <?php echo number_format($item['current_price'], 0, ',', '.'); ?>₫
                                                        
                                                        <?php 
                                                        $regularPrice = $item['variant_id'] ? $item['variant_price'] : $item['product_price'];
                                                        if ($item['current_price'] < $regularPrice): 
                                                            $savingPercent = round(($regularPrice - $item['current_price']) / $regularPrice * 100);
                                                        ?>
                                                            <div>
                                                                <span class="old-price"><?php echo number_format($regularPrice, 0, ',', '.'); ?>₫</span>
                                                            </div>
                                                            <div class="savings-badge">-<?php echo $savingPercent; ?>%</div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                
                                                <!-- Số lượng -->
                                                <td class="text-center">
                                                    <div class="quantity-form-wrapper" data-title="Số lượng">
                                                        <form method="post" class="quantity-form">
                                                            <input type="hidden" name="action" value="update_quantity">
                                                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                                            <div class="quantity-control">
                                                                <button type="button" class="quantity-btn quantity-minus <?php echo ($item['quantity'] <= 1) ? 'disabled' : ''; ?>">
                                                                    <i class="bx bx-minus"></i>
                                                                </button>
                                                                <input type="number" name="quantity" class="quantity-input" 
                                                                       value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['available_stock']; ?>"
                                                                       onchange="submitWithAnimation(this.form, <?php echo $item['cart_id']; ?>)">
                                                                <button type="button" class="quantity-btn quantity-plus <?php echo ($item['quantity'] >= $item['available_stock']) ? 'disabled' : ''; ?>">
                                                                    <i class="bx bx-plus"></i>
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </td>
                                                
                                                <!-- Thành tiền -->
                                                <td class="text-center">
                                                    <div class="cart-item-total" data-title="Thành tiền">
                                                        <?php echo number_format($item['total_price'], 0, ',', '.'); ?>₫
                                                    </div>
                                                </td>
                                                
                                                <!-- Xóa -->
                                                <td>
                                                    <form method="post" onsubmit="return removeCartItem(this, <?php echo $item['cart_id']; ?>)">
                                                        <input type="hidden" name="action" value="remove_item">
                                                        <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                                        <button type="submit" class="btn-action btn-remove" title="Xóa sản phẩm">
                                                            <i class="bx bx-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Các nút hành động -->
                    <div class="d-flex flex-wrap align-items-center mb-4 gap-3">
                        <a href="/views/user/pages/products.php" class="btn btn-outline-secondary btn-continue-shopping">
                            <i class="bx bx-left-arrow-alt"></i> Tiếp tục mua sắm
                        </a>
                        
                        <a href="/views/user/pages/wishlist.php" class="btn btn-light btn-continue-shopping ms-auto">
                            <i class="bx bx-heart"></i> Xem danh sách yêu thích
                        </a>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <!-- Tổng đơn hàng -->
                    <div class="card cart-card">
                        <div class="cart-header">
                            <h5><i class="bx bx-receipt me-2"></i> Tổng đơn hàng</h5>
                        </div>
                        <div class="cart-summary">
                            <div class="cart-summary-row">
                                <span class="cart-summary-label">Tạm tính</span>
                                <span class="cart-summary-value"><?php echo number_format($cartTotal, 0, ',', '.'); ?>₫</span>
                            </div>
                            
                            <div class="cart-summary-row">
                                <span class="cart-summary-label">Giảm giá</span>
                                <span class="cart-summary-value">0₫</span>
                            </div>
                            
                            <div class="cart-summary-row border-row">
                                <span class="cart-summary-label">Phí vận chuyển</span>
                                <span class="cart-summary-value">Miễn phí</span>
                            </div>
                            
                            <div class="cart-total-row">
                                <span class="cart-total-label">Tổng thanh toán</span>
                                <span class="cart-total-value"><?php echo number_format($cartTotal, 0, ',', '.'); ?>₫</span>
                            </div>
                            
                            <a href="/views/user/pages/checkout.php" class="btn btn-primary checkout-button">
                                <i class="bx bx-check-circle"></i> Tiến hành thanh toán
                            </a>
                            
                            <a href="#" class="promo-card mt-3">
                                <i class="bx bx-credit-card"></i>
                                <span>Thanh toán qua ví MoMo - Giảm thêm 5% tối đa 100.000₫</span>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Mã giảm giá -->
                    <div class="card coupon-card">
                        <div class="coupon-header">
                            <h5 class="mb-0"><i class="bx bx-purchase-tag-alt me-2"></i> Mã giảm giá</h5>
                        </div>
                        <div class="coupon-body">
                            <form action="" method="post" class="coupon-form">
                                <div class="input-group">
                                    <input type="text" class="form-control coupon-input" placeholder="Nhập mã giảm giá" name="coupon_code">
                                    <button class="btn btn-primary coupon-button" type="submit">Áp dụng</button>
                                </div>
                            </form>
                            
                            <div class="mt-3">
                                <p class="small text-muted mb-0">Nhập mã giảm giá để nhận ưu đãi khi thanh toán.</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Có thể bạn cũng thích -->
                    <div class="card cart-card d-none d-lg-block">
                        <div class="cart-header">
                            <h5 class="mb-0"><i class="bx bx-bulb me-2"></i> Có thể bạn cũng thích</h5>
                        </div>
                        <div class="list-group list-group-flush">
                            <!-- Placeholder cho sản phẩm đề xuất -->
                            <div class="list-group-item d-flex align-items-center">
                                <div class="flex-shrink-0" style="width: 50px; height: 50px;">
                                    <div class="bg-light w-100 h-100 rounded"></div>
                                </div>
                                <div class="ms-3 flex-grow-1">
                                    <div class="mb-1 bg-light rounded" style="width: 70%; height: 12px;"></div>
                                    <div class="bg-light rounded" style="width: 40%; height: 12px;"></div>
                                </div>
                            </div>
                            <div class="list-group-item d-flex align-items-center">
                                <div class="flex-shrink-0" style="width: 50px; height: a50px;">
                                    <div class="bg-light w-100 h-100 rounded"></div>
                                </div>
                                <div class="ms-3 flex-grow-1">
                                    <div class="mb-1 bg-light rounded" style="width: 70%; height: 12px;"></div>
                                    <div class="bg-light rounded" style="width: 40%; height: 12px;"></div>
                                </div>
                            </div>
                            <div class="p-3 text-center">
                                <span class="text-muted small">Đang tải đề xuất...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Xử lý nút tăng giảm số lượng
    document.querySelectorAll('.quantity-minus').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.parentNode.querySelector('.quantity-input');
            const form = input.closest('form');
            const currentValue = parseInt(input.value);
            const cartId = form.querySelector('[name="cart_id"]').value;
            
            if (currentValue > 1) {
                // Hiệu ứng khi nhấn nút
                this.classList.add('active');
                setTimeout(() => this.classList.remove('active'), 150);
                
                // Cập nhật giá trị và hiệu ứng loading
                input.value = currentValue - 1;
                
                // Animation và submit form
                submitWithAnimation(form, cartId);
            }
        });
    });
    
    document.querySelectorAll('.quantity-plus').forEach(button => {
        button.addEventListener('click', function() {
            if (this.classList.contains('disabled')) return;
            
            const input = this.parentNode.querySelector('.quantity-input');
            const form = input.closest('form');
            const currentValue = parseInt(input.value);
            const max = parseInt(input.getAttribute('max'));
            const cartId = form.querySelector('[name="cart_id"]').value;
            
            if (currentValue < max) {
                // Hiệu ứng khi nhấn nút
                this.classList.add('active');
                setTimeout(() => this.classList.remove('active'), 150);
                
                // Cập nhật giá trị
                input.value = currentValue + 1;
                
                // Animation và submit form
                submitWithAnimation(form, cartId);
            } else {
                // Hiệu ứng rung khi đạt giới hạn
                input.classList.add('shake');
                setTimeout(() => input.classList.remove('shake'), 500);
                showToast('Số lượng đã đạt giới hạn tồn kho', 'warning');
            }
        });
    });
    
    // Xử lý hiệu ứng khi cập nhật số lượng
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            let value = parseInt(this.value);
            const min = parseInt(this.getAttribute('min'));
            const max = parseInt(this.getAttribute('max'));
            const form = this.closest('form');
            const cartId = form.querySelector('[name="cart_id"]').value;
            
            // Kiểm tra giá trị hợp lệ
            if (isNaN(value) || value < min) {
                value = min;
                this.value = min;
            } else if (value > max) {
                value = max;
                this.value = max;
                showToast('Số lượng đã được điều chỉnh theo tồn kho', 'warning');
            }
            
            // Gửi form nếu giá trị thay đổi
            submitWithAnimation(form, cartId);
        });
    });
    
    // Ngăn người dùng nhập không phải số
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('keypress', function(e) {
            if (!/[0-9]/.test(e.key)) {
                e.preventDefault();
            }
        });
    });
    
    // Thêm hiệu ứng và xử lý xóa sản phẩm
    function removeCartItem(form, cartId) {
        const cartItem = document.getElementById(`cart-item-${cartId}`);
        
        // Thêm hiệu ứng xóa
        if (cartItem) {
            cartItem.classList.add('removing');
            
            // Hiệu ứng fade out
            cartItem.style.transition = 'all 0.3s ease';
            cartItem.style.opacity = '0';
            cartItem.style.height = '0';
            cartItem.style.overflow = 'hidden';
            
            // Cập nhật tổng tiền ngay lập tức (client-side)
            updateCartTotal();
            
            // Hiển thị thông báo
            showToast('Sản phẩm đã được xóa khỏi giỏ hàng', 'success');
        }
        
        // Vẫn gửi form để xử lý phía server
        return true;
    }
    window.removeCartItem = removeCartItem;
    
    // Hàm để xử lý animation khi submit form
    function submitWithAnimation(form, cartId) {
        const cartItem = document.getElementById(`cart-item-${cartId}`);
        const itemTotalElement = cartItem?.querySelector('.cart-item-total');
        
        // Hiệu ứng đang cập nhật
        if (cartItem) {
            cartItem.classList.add('updating');
            if (itemTotalElement) {
                itemTotalElement.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i>';
            }
        }
        
        // Gửi form để cập nhật
        form.submit();
    }
    window.submitWithAnimation = submitWithAnimation;
    
    // Hàm hiển thị thông báo
    function showToast(message, type = 'info') {
        const toastContainer = document.getElementById('toast-container');
        
        // Tạo container nếu chưa có
        if (!toastContainer) {
            const container = document.createElement('div');
            container.id = 'toast-container';
            container.style.position = 'fixed';
            container.style.bottom = '20px';
            container.style.right = '20px';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }
        
        // Tạo toast
        const toast = document.createElement('div');
        toast.className = `toast-notification toast-${type}`;
        toast.innerHTML = `
            <div class="toast-icon">
                <i class="bx ${getToastIcon(type)}"></i>
            </div>
            <div class="toast-content">${message}</div>
            <button class="toast-close"><i class="bx bx-x"></i></button>
        `;
        
        // Thêm CSS
        toast.style.display = 'flex';
        toast.style.alignItems = 'center';
        toast.style.backgroundColor = getToastBgColor(type);
        toast.style.color = '#fff';
        toast.style.padding = '12px 16px';
        toast.style.borderRadius = '8px';
        toast.style.marginBottom = '10px';
        toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
        toast.style.animation = 'slideInRight 0.3s, fadeOut 0.3s 3s forwards';
        toast.style.cursor = 'pointer';
        
        // Thêm toast vào container
        document.getElementById('toast-container').appendChild(toast);
        
        // Xóa toast sau 3 giây
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
        
        // Xử lý sự kiện đóng
        toast.querySelector('.toast-close').addEventListener('click', () => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        });
    }
    
    // Helper functions for toast
    function getToastIcon(type) {
        switch (type) {
            case 'success': return 'bx-check-circle';
            case 'error': return 'bx-error-circle';
            case 'warning': return 'bx-error';
            default: return 'bx-info-circle';
        }
    }
    
    function getToastBgColor(type) {
        switch (type) {
            case 'success': return '#4CAF50';
            case 'error': return '#F44336';
            case 'warning': return '#FFC107';
            default: return '#2196F3';
        }
    }
    
    // Thêm CSS cho animations
    const style = document.createElement('style');
    style.innerHTML = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            50% { transform: translateX(5px); }
            75% { transform: translateX(-5px); }
        }
        
        .shake {
            animation: shake 0.5s ease-in-out;
        }
        
        .updating {
            position: relative;
        }
        
        .updating::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(255, 255, 255, 0.4);
            z-index: 1;
        }
        
        .toast-notification {
            position: relative;
            max-width: 300px;
        }
        
        .toast-icon {
            margin-right: 12px;
            font-size: 20px;
        }
        
        .toast-content {
            flex: 1;
        }
        
        .toast-close {
            background: transparent;
            border: none;
            color: white;
            opacity: 0.7;
            cursor: pointer;
            font-size: 16px;
            padding: 0;
            margin-left: 8px;
        }
        
        .toast-close:hover {
            opacity: 1;
        }
        
        .quantity-btn.active {
            background-color: var(--primary-color);
            color: white;
        }
    `;
    document.head.appendChild(style);
    
    // Hiệu ứng cho nút Continue Shopping và Checkout
    document.querySelector('.btn-continue-shopping')?.addEventListener('mouseenter', function() {
        this.querySelector('i').style.transform = 'translateX(-3px)';
    });
    
    document.querySelector('.btn-continue-shopping')?.addEventListener('mouseleave', function() {
        this.querySelector('i').style.transform = 'translateX(0)';
    });
    
    document.querySelector('.checkout-button')?.addEventListener('mouseenter', function() {
        this.querySelector('i').style.transform = 'scale(1.1)';
    });
    
    document.querySelector('.checkout-button')?.addEventListener('mouseleave', function() {
        this.querySelector('i').style.transform = 'scale(1)';
    });
    
    // Cập nhật tổng tiền (client-side)
    function updateCartTotal() {
        const cartItems = document.querySelectorAll('.cart-item:not(.removing)');
        let total = 0;
        let totalItems = 0;
        
        cartItems.forEach(item => {
            const priceText = item.querySelector('.cart-item-total').textContent.trim();
            const price = parseInt(priceText.replace(/[^\d]/g, ''));
            const quantity = parseInt(item.querySelector('.quantity-input').value);
            
            total += price;
            totalItems += quantity;
        });
        
        // Cập nhật hiển thị tổng tiền
        const totalValueElement = document.querySelector('.cart-total-value');
        const subtotalValueElement = document.querySelector('.cart-summary-value');
        
        if (totalValueElement) {
            totalValueElement.textContent = formatCurrency(total);
        }
        
        if (subtotalValueElement) {
            subtotalValueElement.textContent = formatCurrency(total);
        }
        
        // Cập nhật số lượng sản phẩm trong header
        const cartCountElement = document.querySelector('.cart-count');
        if (cartCountElement && totalItems > 0) {
            cartCountElement.textContent = totalItems;
            cartCountElement.style.display = 'flex';
        } else if (cartCountElement) {
            cartCountElement.style.display = 'none';
        }
        
        // Dispatch sự kiện để thông báo cho các thành phần khác
        document.dispatchEvent(new CustomEvent('cart:updated'));
    }
    
    function formatCurrency(amount) {
        return new Intl.NumberFormat('vi-VN', { 
            style: 'currency', 
            currency: 'VND',
            maximumFractionDigits: 0,
            minimumFractionDigits: 0
        }).format(amount).replace('₫', '') + '₫';
    }
    
    // Khởi tạo các hiệu ứng ban đầu
    document.querySelectorAll('.cart-item').forEach(item => {
        item.style.animation = 'fadeIn 0.3s ease-out forwards';
        item.style.animationDelay = `${Math.random() * 0.4}s`;
    });
    
    // Xử lý nút "Để dành mua sau"
    document.querySelectorAll('.btn-save-for-later').forEach(button => {
        button.addEventListener('click', function() {
            const cartItem = this.closest('.cart-item');
            const productName = cartItem.querySelector('.cart-product-name').textContent.trim();
            
            showToast(`Đã lưu "${productName}" vào danh sách mua sau`, 'success');
            
            // Simulated API call - in real implementation, this would add to a "buy later" list
            this.innerHTML = '<i class="bx bx-check"></i> Đã lưu';
            this.style.color = 'var(--success-color)';
            this.disabled = true;
        });
    });
});
</script>

<style>
.quantity-input {
    width: 40px;
    padding: 0.25rem;
}

.cart-item-img img {
    object-fit: cover;
    height: 80px;
}

.no-image {
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #f8f9fa;
    color: #adb5bd;
    font-size: 24px;
}

.cart-item-name a {
    color: #212529;
}

.cart-item-name a:hover {
    color: #0d6efd;
}
</style>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?> 