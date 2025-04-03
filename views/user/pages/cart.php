<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: /views/user/pages/login.php?redirect=cart');
    exit;
}

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Xử lý các action từ form
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        
        switch ($action) {
            case 'update_quantity':
                $cartId = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
                $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
                
                if ($cartId > 0 && $quantity > 0) {
                    $stmt = $pdo->prepare("UPDATE Cart SET quantity = ? WHERE cart_id = ? AND user_id = ?");
                    $stmt->execute([$quantity, $cartId, $_SESSION['user_id']]);
                }
                break;
                
            case 'remove_item':
                $cartId = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
                
                if ($cartId > 0) {
                    $stmt = $pdo->prepare("DELETE FROM Cart WHERE cart_id = ? AND user_id = ?");
                    $stmt->execute([$cartId, $_SESSION['user_id']]);
                }
                break;
                
            case 'apply_coupon':
                $couponCode = isset($_POST['coupon_code']) ? trim($_POST['coupon_code']) : '';
                
                if (!empty($couponCode)) {
                    // Kiểm tra mã giảm giá
                    $stmt = $pdo->prepare("
                        SELECT * FROM Coupons 
                        WHERE code = ? 
                        AND status = 'active'
                        AND start_date <= NOW()
                        AND end_date >= NOW()
                        AND (usage_limit IS NULL OR used_count < usage_limit)
                    ");
                    $stmt->execute([$couponCode]);
                    $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($coupon) {
                        $_SESSION['coupon_code'] = $coupon['code'];
                        $_SESSION['coupon_id'] = $coupon['coupon_id'];
                        $_SESSION['coupon_type'] = $coupon['type'];
                        $_SESSION['coupon_value'] = $coupon['value'];
                    } else {
                        $_SESSION['error'] = 'Mã giảm giá không hợp lệ hoặc đã hết hạn';
                    }
                }
                break;
                
            case 'remove_coupon':
                unset($_SESSION['coupon_code']);
                unset($_SESSION['coupon_id']);
                unset($_SESSION['coupon_type']);
                unset($_SESSION['coupon_value']);
                break;
            
            case 'update_shipping':
                $shippingMethodId = isset($_POST['shipping_method']) ? intval($_POST['shipping_method']) : 0;
                
                if ($shippingMethodId > 0) {
                    // Lấy thông tin phương thức vận chuyển
                    $stmt = $pdo->prepare("SELECT * FROM Shipping_Methods WHERE shipping_method_id = ? AND status = 'active'");
                    $stmt->execute([$shippingMethodId]);
                    $shippingMethod = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($shippingMethod) {
                        $_SESSION['shipping_method_id'] = $shippingMethod['shipping_method_id'];
                        $_SESSION['shipping_method_name'] = $shippingMethod['name'];
                        $_SESSION['shipping_fee'] = $shippingMethod['base_fee'];
                    }
                }
                break;
        }
        
        // Refresh trang sau khi xử lý action
        header('Location: /views/user/pages/cart.php');
        exit;
    }
    
    // Lấy thông tin giỏ hàng
    $stmt = $pdo->prepare("
        SELECT 
            c.cart_id,
            c.product_id,
            c.variant_id,
            c.quantity,
            p.name as product_name,
            p.slug as product_slug,
            p.weight as product_weight,
            (SELECT pi.image_url FROM Product_Images pi 
             WHERE pi.product_id = p.product_id AND pi.is_primary = 1 
             LIMIT 1) as image_url,
            COALESCE(pv.name, '') as variant_name,
            CASE 
                WHEN c.variant_id IS NOT NULL THEN 
                    CASE 
                        WHEN pv.sale_price > 0 THEN pv.sale_price 
                        ELSE pv.price 
                    END
                ELSE 
                    CASE 
                        WHEN p.sale_price > 0 THEN p.sale_price 
                        ELSE p.price 
                    END
            END as unit_price,
            p.price,
            p.sale_price
        FROM Cart c
        JOIN Products p ON c.product_id = p.product_id
        LEFT JOIN Product_Variants pv ON c.variant_id = pv.variant_id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Tính toán tổng tiền
    $cartSubtotal = 0;
    $totalWeight = 0;
    foreach ($cartItems as $item) {
        $cartSubtotal += $item['unit_price'] * $item['quantity'];
        $totalWeight += $item['product_weight'] * $item['quantity'];
    }
    
    // Lấy phí vận chuyển từ bảng Shipping_Rates
    $stmt = $pdo->prepare("
        SELECT 
            sm.*,
            COALESCE(
                (SELECT rate 
                 FROM Shipping_Rates sr 
                 WHERE sr.shipping_method_id = sm.shipping_method_id 
                 AND sr.min_order_amount <= ? 
                 ORDER BY sr.rate ASC 
                 LIMIT 1),
                sm.base_fee
            ) as calculated_fee
        FROM Shipping_Methods sm
        WHERE sm.status = 'active'
        ORDER BY calculated_fee ASC
    ");
    $stmt->execute([$cartSubtotal]);
    $shippingMethods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy phí vận chuyển hiện tại hoặc mặc định
    $currentShippingMethodId = $_SESSION['shipping_method_id'] ?? $shippingMethods[0]['shipping_method_id'] ?? null;
    $shippingFee = 0;

    foreach ($shippingMethods as $method) {
        if ($method['shipping_method_id'] == $currentShippingMethodId) {
            $shippingFee = $method['calculated_fee'];
            break;
        }
    }
    
    // Tính giảm giá nếu có áp dụng mã
    $couponDiscount = 0;
    if (isset($_SESSION['coupon_code'])) {
        if ($_SESSION['coupon_type'] === 'fixed') {
            $couponDiscount = $_SESSION['coupon_value'];
        } else {
            $couponDiscount = ($cartSubtotal * $_SESSION['coupon_value']) / 100;
        }
    }
    
    // Tính tổng đơn hàng
    $cartTotal = $cartSubtotal - $couponDiscount + $shippingFee;
    
    // Lưu thông tin vào session để dùng ở trang checkout
    $_SESSION['cart_count'] = count($cartItems);
    $_SESSION['cart_subtotal'] = $cartSubtotal;
    $_SESSION['shipping_fee'] = $shippingFee;
    $_SESSION['coupon_discount'] = $couponDiscount;
    $_SESSION['cart_total'] = $cartTotal;
    $_SESSION['shipping_method_id'] = $currentShippingMethodId;
    $_SESSION['shipping_method_name'] = $shippingMethods[0]['name'] ?? '';
    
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

<style>
    .cart-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .cart-title {
        font-weight: 700;
        margin-bottom: 1.5rem;
        font-size: 2rem;
        color: #333;
    }
    
    .cart-table {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        overflow: hidden;
    }
    
    .cart-header {
        background: #f8f9fa;
        padding: 1rem;
        border-bottom: 1px solid #eaeaea;
    }
    
    .cart-item {
        padding: 1.25rem;
        border-bottom: 1px solid #eaeaea;
        transition: all 0.3s ease;
    }
    
    .cart-item:hover {
        background-color: #f9f9f9;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.03);
    }
    
    .cart-item-image {
        width: 100px;
        height: 100px;
        flex-shrink: 0;
        margin-right: 1.25rem;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #eaeaea;
        background-color: #f9f9f9;
        position: relative;
    }
    
    .cart-item-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }
    
    .cart-item:hover .cart-item-image img {
        transform: scale(1.05);
    }
    
    .no-image {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ccc;
    }
    
    .cart-item-details {
        min-width: 0;
        flex: 1;
    }
    
    .cart-item-name {
        font-weight: 600;
        font-size: 1.1rem;
        margin-bottom: 6px;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        white-space: normal;
        line-height: 1.4;
        color: #333;
        transition: color 0.2s ease;
    }
    
    .cart-item-name:hover {
        color: #3f51b5;
    }
    
    .cart-item-variant {
        margin-bottom: 8px;
    }
    
    .cart-item-variant .badge {
        font-size: 0.85rem;
        padding: 0.35em 0.65em;
        background-color: #f5f5f5;
        color: #666;
        border: 1px solid #eee;
    }
    
    .cart-item-price {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 6px;
    }
    
    .cart-item-price .original-price {
        color: #999;
        text-decoration: line-through;
        font-size: 0.9rem;
        font-weight: normal;
    }
    
    .cart-item-price .sale-price {
        color: #f44336;
        font-weight: 600;
        font-size: 1.1rem;
    }
    
    .quantity-controls {
        display: flex;
        align-items: center;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        overflow: hidden;
        width: 110px;
        height: 40px;
        margin: 0 auto;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    
    .quantity-btn {
        border: none;
        background: #f8f9fa;
        padding: 0;
        cursor: pointer;
        transition: all 0.2s;
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 100%;
    }
    
    .quantity-btn i {
        font-size: 18px;
        line-height: 1;
        color: #555;
    }
    
    .quantity-input {
        width: 40px;
        border: none;
        text-align: center;
        padding: 0;
        -moz-appearance: textfield;
        flex: 1;
        font-size: 15px;
        font-weight: 500;
        background: white;
        height: 100%;
    }
    
    .quantity-input:focus {
        outline: none;
    }
    
    .quantity-btn:hover {
        background: #e9ecef;
    }
    
    .quantity-btn:active {
        background: #dee2e6;
    }
    
    .cart-item-total {
        font-size: 1.15rem;
        color: #3f51b5;
        font-weight: 600;
    }
    
    .remove-item-btn {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #f44336;
        border: none;
        background: none;
        padding: 0;
        border-radius: 50%;
        transition: all 0.3s ease;
        opacity: 0.7;
    }
    
    .remove-item-btn:hover {
        opacity: 1;
        background-color: rgba(244, 67, 54, 0.1);
        transform: scale(1.1);
    }
    
    .cart-summary {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        padding: 1.5rem;
    }
    
    .cart-summary-title {
        font-weight: 600;
        font-size: 1.25rem;
        margin-bottom: 1rem;
    }
    
    .cart-summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #eaeaea;
    }
    
    .cart-summary-row:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }
    
    .cart-summary-label {
        color: #666;
    }
    
    .cart-summary-value {
        font-weight: 600;
    }
    
    .cart-total {
        font-size: 1.25rem;
        color: #f44336;
    }
    
    .coupon-form {
        margin-bottom: 1rem;
    }
    
    .empty-cart {
        text-align: center;
        padding: 3rem;
    }
    
    .empty-cart-icon {
        font-size: 4rem;
        color: #ccc;
        margin-bottom: 1rem;
    }
    
    .form-select {
        font-size: 0.9rem;
        border-radius: 6px;
        border-color: #ddd;
    }
    
    .form-select:focus {
        border-color: #3f51b5;
        box-shadow: 0 0 0 0.2rem rgba(63, 81, 181, 0.25);
    }
    
    .cart-summary-value .small {
        color: #666;
    }
    
    /* Nút bấm và form controls */
    .btn {
        padding: 0.5rem 1rem;
        border-radius: 8px;
        transition: all 0.3s ease;
        font-weight: 500;
    }
    
    .btn-primary {
        background: #3f51b5;
        border-color: #3f51b5;
        box-shadow: 0 2px 4px rgba(63, 81, 181, 0.15);
    }
    
    .btn-primary:hover {
        background: #303f9f;
        border-color: #303f9f;
        box-shadow: 0 4px 8px rgba(63, 81, 181, 0.2);
        transform: translateY(-1px);
    }
    
    .btn-outline-primary {
        color: #3f51b5;
        border-color: #3f51b5;
    }
    
    .btn-outline-primary:hover {
        background: #3f51b5;
        border-color: #3f51b5;
        box-shadow: 0 4px 8px rgba(63, 81, 181, 0.2);
        transform: translateY(-1px);
    }
    
    .btn-outline-danger {
        color: #f44336;
        border-color: #f44336;
    }
    
    .btn-outline-danger:hover {
        background: #f44336;
        border-color: #f44336;
        box-shadow: 0 4px 8px rgba(244, 67, 54, 0.2);
        transform: translateY(-1px);
    }
    
    /* Animation cho các thay đổi */
    .cart-item {
        transition: all 0.3s ease;
    }
    
    .cart-item:hover {
        background-color: #f8f9fa;
    }
    
    /* Nút xóa sản phẩm */
    .remove-item-btn {
        color: #f44336;
        border: none;
        background: none;
        padding: 0.5rem;
        border-radius: 50%;
        line-height: 1;
        transition: all 0.3s ease;
        opacity: 0.7;
    }
    
    .remove-item-btn:hover {
        opacity: 1;
        background-color: rgba(244, 67, 54, 0.1);
        transform: scale(1.1);
    }
    
    /* Badge cho mã giảm giá */
    .coupon-badge {
        background: #e8f5e9;
        color: #2e7d32;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1rem;
    }
    
    .coupon-badge .remove-coupon {
        background: none;
        border: none;
        color: #f44336;
        padding: 0.25rem;
        border-radius: 50%;
        line-height: 1;
        transition: all 0.3s ease;
    }
    
    .coupon-badge .remove-coupon:hover {
        background-color: rgba(244, 67, 54, 0.1);
        transform: scale(1.1);
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .cart-item .row {
            flex-direction: column;
        }
        
        .cart-item-image {
            margin-bottom: 1rem;
        }
        
        .quantity-controls {
            margin: 1rem auto;
        }
        
        .cart-item-total {
            margin: 1rem 0;
        }
        
        .remove-item-btn {
            margin-top: 1rem;
        }
    }
    
    /* Style cải tiến cho form phương thức vận chuyển */
    .shipping-methods-wrapper {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        overflow: hidden;
        transition: all 0.3s;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    
    .shipping-methods-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 15px;
        cursor: pointer;
        background-color: #fff;
        transition: all 0.2s;
        position: relative;
    }
    
    .shipping-methods-header:hover {
        background-color: #f8f9fa;
    }
    
    .shipping-methods-header-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 500;
        color: #444;
        font-size: 0.95rem;
    }
    
    .shipping-methods-header-title i {
        color: #3f51b5;
        font-size: 18px;
    }
    
    .shipping-methods-header-value {
        display: flex;
        align-items: center;
        color: #3f51b5;
        font-weight: 600;
        font-size: 0.95rem;
    }
    
    .shipping-methods-header-value i {
        transition: transform 0.2s;
    }
    
    .shipping-methods-content {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.25s ease, opacity 0.25s ease;
        opacity: 0;
        background-color: #fcfcfc;
        border-top: 1px solid transparent;
    }
    
    .shipping-methods-content.active {
        max-height: 250px;
        opacity: 1;
        border-top-color: #eee;
    }
    
    .shipping-method-item {
        padding: 10px 15px;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        gap: 12px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .shipping-method-item:last-child {
        border-bottom: none;
    }
    
    .shipping-method-item:hover {
        background-color: #f5f7ff;
    }
    
    .shipping-method-item.active {
        background-color: #f0f4ff;
    }
    
    .shipping-method-radio {
        width: 16px;
        height: 16px;
        accent-color: #3f51b5;
        cursor: pointer;
    }
    
    .shipping-method-info {
        flex: 1;
    }
    
    .shipping-method-name {
        font-weight: 500;
        font-size: 0.9rem;
        margin-bottom: 2px;
    }
    
    .shipping-method-fee {
        color: #666;
        font-size: 0.85rem;
    }
    
    .shipping-method-fee strong {
        color: #3f51b5;
    }
    
    /* Badge hiển thị phương thức vận chuyển đã chọn */
    .shipping-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.85rem;
        padding: 3px 8px;
        border-radius: 4px;
        background-color: #eef2ff;
        color: #3f51b5;
        margin-right: 5px;
    }
</style>

<main class="py-5">
    <div class="container cart-container">
        <h1 class="cart-title">Giỏ hàng</h1>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (empty($cartItems)): ?>
            <div class="cart-table">
                <div class="empty-cart">
                    <div class="empty-cart-icon">
                        <i class="bx bx-cart"></i>
                    </div>
                    <h3>Giỏ hàng trống</h3>
                    <p class="text-muted">Hãy thêm sản phẩm vào giỏ hàng của bạn</p>
                    <a href="/views/user/pages/products.php" class="btn btn-primary">
                        <i class="bx bx-shopping-bag me-2"></i>
                        Tiếp tục mua sắm
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row">
                <div class="col-lg-8">
                    <div class="cart-table mb-4">
                        <div class="cart-header">
                            <div class="row align-items-center">
                                <div class="col-md-6">Sản phẩm</div>
                                <div class="col-md-2 text-center">Số lượng</div>
                                <div class="col-md-3 text-end">Thành tiền</div>
                                <div class="col-md-1"></div>
                            </div>
                        </div>
                        
                        <?php foreach ($cartItems as $item): ?>
                            <div class="cart-item" data-cart-id="<?php echo $item['cart_id']; ?>">
                                <div class="row align-items-center w-100">
                                    <div class="col-md-6 d-flex align-items-center">
                                        <div class="cart-item-image">
                                            <?php if (!empty($item['image_url'])): ?>
                                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                                     class="img-fluid">
                                            <?php else: ?>
                                                <div class="no-image d-flex align-items-center justify-content-center">
                                                    <i class="bx bx-image-alt fs-1 text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="cart-item-details">
                                            <a href="/views/user/pages/product-detail.php?slug=<?php echo htmlspecialchars($item['product_slug']); ?>" 
                                               class="cart-item-name text-decoration-none">
                                                <?php echo htmlspecialchars($item['product_name']); ?>
                                            </a>
                                            <?php if (!empty($item['variant_name'])): ?>
                                                <div class="cart-item-variant">
                                                    <span class="badge bg-light text-dark">
                                                        <?php echo htmlspecialchars($item['variant_name']); ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                            <div class="cart-item-price">
                                                <?php if ($item['sale_price'] > 0): ?>
                                                    <span class="original-price"><?php echo number_format($item['price'], 0, ',', '.'); ?>₫</span>
                                                    <span class="sale-price"><?php echo number_format($item['sale_price'], 0, ',', '.'); ?>₫</span>
                                                <?php else: ?>
                                                    <span class="sale-price"><?php echo number_format($item['price'], 0, ',', '.'); ?>₫</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-2">
                                        <div class="quantity-controls mx-auto">
                                            <button type="button" class="quantity-btn" onclick="updateQuantity(this, -1)">
                                                <i class="bx bx-minus"></i>
                                            </button>
                                            <input type="number" value="<?php echo $item['quantity']; ?>" 
                                                   min="1" class="quantity-input"
                                                   data-cart-id="<?php echo $item['cart_id']; ?>"
                                                   onchange="handleQuantityChange(this)">
                                            <button type="button" class="quantity-btn" onclick="updateQuantity(this, 1)">
                                                <i class="bx bx-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-3 text-end">
                                        <div class="cart-item-total fw-bold">
                                            <?php echo number_format($item['unit_price'] * $item['quantity'], 0, ',', '.'); ?>₫
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-1 text-end">
                                        <button type="button" class="remove-item-btn" 
                                                aria-label="Xóa sản phẩm"
                                                onclick="removeCartItem(<?php echo $item['cart_id']; ?>)">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="/views/user/pages/products.php" class="btn btn-outline-primary">
                            <i class="bx bx-arrow-back me-2"></i>
                            Tiếp tục mua sắm
                        </a>
                        
                        <form method="post" onsubmit="return confirm('Bạn có chắc chắn muốn xóa tất cả sản phẩm?')">
                            <input type="hidden" name="action" value="clear_cart">
                            <button type="submit" class="btn btn-outline-danger">
                                <i class="bx bx-trash me-2"></i>
                                Xóa giỏ hàng
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="cart-summary">
                        <h3 class="cart-summary-title">Tóm tắt đơn hàng</h3>
                        
                        <!-- Form mã giảm giá -->
                        <div class="coupon-form">
                            <?php if (isset($_SESSION['coupon_code'])): ?>
                                <div class="coupon-badge">
                                    <div>
                                        <i class="bx bx-tag-alt me-2"></i>
                                        <strong><?php echo $_SESSION['coupon_code']; ?></strong>
                                    </div>
                                    <button type="button" class="remove-coupon" onclick="removeCoupon()">
                                            <i class="bx bx-x"></i>
                                        </button>
                                </div>
                            <?php else: ?>
                                <div class="input-group">
                                    <input type="text" id="couponCode" class="form-control" 
                                           placeholder="Nhập mã giảm giá">
                                    <button type="button" class="btn btn-primary" onclick="applyCoupon()">
                                        <i class="bx bx-check me-1"></i> Áp dụng
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="cart-summary-row">
                            <!-- <div class="cart-summary-label">Phương thức vận chuyển</div> -->
                            <div class="cart-summary-value p-0">
                                <div class="shipping-methods-wrapper">
                                    <div class="shipping-methods-header" onclick="toggleShippingMethods()">
                                        <div class="shipping-methods-header-title">
                                            <i class="bx bx-package"></i>
                                            <span id="current-shipping-method-name">
                                                <?php 
                                                foreach ($shippingMethods as $method) {
                                                    if ($method['shipping_method_id'] == $currentShippingMethodId) {
                                                        echo htmlspecialchars($method['name']);
                                                        break;
                                                    }
                                                }
                                                ?>
                                            </span>
                                        </div>
                                        <div class="shipping-methods-header-value">
                                            <?php echo number_format($shippingFee, 0, ',', '.'); ?>₫
                                            <i class="bx bx-chevron-down ms-1" id="shipping-toggle-icon"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="shipping-methods-content" id="shipping-methods-content">
                                        <form method="post" id="shippingForm">
                                            <input type="hidden" name="action" value="update_shipping">
                                            <?php foreach ($shippingMethods as $method): ?>
                                                <label class="shipping-method-item <?php echo ($currentShippingMethodId == $method['shipping_method_id']) ? 'active' : ''; ?>">
                                                    <input type="radio" name="shipping_method" 
                                                           value="<?php echo $method['shipping_method_id']; ?>"
                                                           class="shipping-method-radio"
                                                           <?php echo ($currentShippingMethodId == $method['shipping_method_id']) ? 'checked' : ''; ?>
                                                           onchange="updateShippingMethod(this)">
                                                    <div class="shipping-method-info">
                                                        <div class="shipping-method-name">
                                                            <?php echo htmlspecialchars($method['name']); ?>
                                                            <?php if ($currentShippingMethodId == $method['shipping_method_id']): ?>
                                                                <span class="shipping-badge"><i class="bx bx-check"></i> Đã chọn</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="shipping-method-fee">
                                                            Phí: <strong><?php echo number_format($method['calculated_fee'], 0, ',', '.'); ?>₫</strong>
                                                        </div>
                                                    </div>
                                                </label>
                                            <?php endforeach; ?>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="cart-summary-row">
                            <div class="cart-summary-label">Tạm tính</div>
                            <div class="cart-summary-value cart-subtotal" data-value="<?php echo $cartSubtotal; ?>">
                                <?php echo number_format($cartSubtotal, 0, ',', '.'); ?>₫
                            </div>
                        </div>
                        
                        <?php if ($couponDiscount > 0): ?>
                            <div class="cart-summary-row">
                                <div class="cart-summary-label">Giảm giá</div>
                                <div class="cart-summary-value cart-discount text-danger" data-value="<?php echo $couponDiscount; ?>">
                                    -<?php echo number_format($couponDiscount, 0, ',', '.'); ?>₫
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="cart-summary-row">
                            <div class="cart-summary-label">Phí vận chuyển</div>
                            <div class="cart-summary-value cart-shipping" data-value="<?php echo $shippingFee; ?>">
                                <?php echo number_format($shippingFee, 0, ',', '.'); ?>₫
                            </div>
                        </div>
                        
                        <div class="cart-summary-row">
                            <div class="cart-summary-label fw-bold">Tổng cộng</div>
                            <div class="cart-summary-value cart-total">
                                <?php echo number_format($cartTotal, 0, ',', '.'); ?>₫
                            </div>
                        </div>
                        
                        <a href="/views/user/pages/checkout.php" class="btn btn-primary w-100">
                            <i class="bx bx-check-circle me-2"></i>
                            Tiến hành thanh toán
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function handleQuantityChange(input) {
    const quantity = parseInt(input.value);
    const cartId = input.dataset.cartId;
    if (quantity > 0) {
        updateCartItem(cartId, quantity);
    }
}

function updateQuantity(btn, change) {
    const input = btn.parentElement.querySelector('.quantity-input');
    const newValue = parseInt(input.value) + change;
    if (newValue > 0) {
        input.value = newValue;
        handleQuantityChange(input);
    }
}

function updateCartItem(cartId, quantity) {
    const item = document.querySelector(`[data-cart-id="${cartId}"]`);
    item.style.opacity = '0.7';

    fetch('/views/user/ajax/cart_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=update_quantity&cart_id=${cartId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            item.style.opacity = '1';
            // Cập nhật tổng tiền của item
            item.querySelector('.cart-item-total').textContent = 
                new Intl.NumberFormat('vi-VN').format(data.item_total) + '₫';
            updateCartSummary(data.cart_total);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        item.style.opacity = '1';
    });
}

function removeCartItem(cartId) {
    if (!confirm('Bạn có chắc chắn muốn xóa sản phẩm này?')) return;
    
    const item = document.querySelector(`[data-cart-id="${cartId}"]`);
    item.style.opacity = '0.5';
    
    fetch('/views/user/ajax/cart_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=remove_item&cart_id=${cartId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            item.style.height = item.offsetHeight + 'px';
            item.style.opacity = '0';
            setTimeout(() => {
                item.style.height = '0';
                item.style.padding = '0';
                item.style.margin = '0';
                setTimeout(() => {
                    item.remove();
                    updateCartSummary(data.cart_total);
                    
                    if (document.querySelectorAll('.cart-item').length === 0) {
                        location.reload();
                    }
                }, 300);
            }, 300);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        item.style.opacity = '1';
    });
}

function updateCartSummary(total) {
    // Cập nhật tạm tính
    document.querySelector('.cart-subtotal').textContent = 
        new Intl.NumberFormat('vi-VN').format(total) + '₫';
    
    // Tính lại tổng cộng
    const discount = parseFloat(document.querySelector('.cart-discount')?.dataset.value || 0);
    const shipping = parseFloat(document.querySelector('.cart-shipping')?.dataset.value || 0);
    const finalTotal = total - discount + shipping;
    
    document.querySelector('.cart-total').textContent = 
        new Intl.NumberFormat('vi-VN').format(finalTotal) + '₫';
}

function applyCoupon() {
    const code = document.getElementById('couponCode').value.trim();
    if (!code) return;

    fetch('/views/user/ajax/cart_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=apply_coupon&coupon_code=${code}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Mã giảm giá không hợp lệ');
        }
    });
}

function removeCoupon() {
    fetch('/views/user/ajax/cart_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=remove_coupon'
    })
    .then(() => location.reload());
}

function toggleShippingMethods() {
    const content = document.getElementById('shipping-methods-content');
    const icon = document.getElementById('shipping-toggle-icon');
    
    content.classList.toggle('active');
    
    if (content.classList.contains('active')) {
        icon.classList.remove('bx-chevron-down');
        icon.classList.add('bx-chevron-up');
        icon.style.transform = 'rotate(180deg)';
    } else {
        icon.classList.remove('bx-chevron-up');
        icon.classList.add('bx-chevron-down');
        icon.style.transform = 'rotate(0deg)';
    }
}

// Đóng shipping methods khi click bên ngoài
document.addEventListener('click', function(event) {
    const content = document.getElementById('shipping-methods-content');
    const header = document.querySelector('.shipping-methods-header');
    
    if (content.classList.contains('active') && 
        !event.target.closest('.shipping-methods-wrapper')) {
        content.classList.remove('active');
        
        const icon = document.getElementById('shipping-toggle-icon');
        icon.classList.remove('bx-chevron-up');
        icon.classList.add('bx-chevron-down');
    }
});

// Thêm hàm JavaScript mới để cập nhật phương thức vận chuyển mà không cần tải lại trang
function updateShippingMethod(radio) {
    const formData = new FormData();
    formData.append('action', 'update_shipping');
    formData.append('shipping_method', radio.value);
    
    const selectedItem = radio.closest('.shipping-method-item');
    const allItems = document.querySelectorAll('.shipping-method-item');
    const methodName = selectedItem.querySelector('.shipping-method-name').textContent.trim().replace('Đã chọn', '').trim();
    const methodFee = selectedItem.querySelector('.shipping-method-fee strong').textContent;
    
    // Hiển thị trạng thái loading
    document.querySelector('.shipping-methods-wrapper').style.opacity = '0.7';
    
    fetch('/views/user/pages/cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        // Cập nhật UI mà không cần reload trang
        document.querySelector('.shipping-methods-wrapper').style.opacity = '1';
        
        // Cập nhật hiển thị phương thức đã chọn
        document.getElementById('current-shipping-method-name').textContent = methodName;
        document.querySelector('.shipping-methods-header-value').innerHTML = 
            methodFee + ' <i class="bx bx-chevron-down ms-1" id="shipping-toggle-icon"></i>';
        
        // Cập nhật giá vận chuyển trong tổng hợp
        document.querySelector('.cart-shipping').textContent = methodFee;
        
        // Cập nhật các lớp active
        allItems.forEach(item => {
            item.classList.remove('active');
            const badge = item.querySelector('.shipping-badge');
            if (badge) badge.remove();
        });
        
        selectedItem.classList.add('active');
        
        // Thêm badge "Đã chọn" cho item đã chọn
        if (!selectedItem.querySelector('.shipping-badge')) {
            const nameElement = selectedItem.querySelector('.shipping-method-name');
            const badge = document.createElement('span');
            badge.className = 'shipping-badge';
            badge.innerHTML = '<i class="bx bx-check"></i> Đã chọn';
            nameElement.appendChild(badge);
        }
        
        // Đóng dropdown
        setTimeout(() => toggleShippingMethods(), 300);
        
        // Cập nhật tổng cộng
        const subtotal = parseFloat(document.querySelector('.cart-subtotal').dataset.value || 0);
        const discount = parseFloat(document.querySelector('.cart-discount')?.dataset.value || 0);
        const shipping = parseFloat(methodFee.replace(/\D/g, ''));
        const finalTotal = subtotal - discount + shipping;
        
        document.querySelector('.cart-total').textContent = 
            new Intl.NumberFormat('vi-VN').format(finalTotal) + '₫';
    })
    .catch(error => {
        console.error('Error:', error);
        document.querySelector('.shipping-methods-wrapper').style.opacity = '1';
    });
}
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>
