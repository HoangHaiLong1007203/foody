<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Thêm endpoint xử lý Ajax
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    try {
        $pdo = require_once __DIR__ . '/../../../config/database.php';
        
        // Xử lý xóa sản phẩm qua Ajax
        if (isset($_POST['action']) && $_POST['action'] === 'remove_item') {
            $cartId = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
            $userId = $_SESSION['user_id'] ?? 0;
            
            // Kiểm tra xem cart_id và user_id có hợp lệ không
            if ($cartId <= 0 || $userId <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID giỏ hàng không hợp lệ']);
                exit;
            }
            
            // Thực hiện xóa sản phẩm
            $stmt = $pdo->prepare("DELETE FROM Cart WHERE cart_id = ? AND user_id = ?");
            $result = $stmt->execute([$cartId, $userId]);
            
            if ($result) {
                // Cập nhật số lượng sản phẩm trong session
                $stmt = $pdo->prepare("SELECT COUNT(*) as count, SUM(quantity) as total FROM Cart WHERE user_id = ?");
                $stmt->execute([$userId]);
                $cart = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $_SESSION['cart_count'] = $cart['total'] ?? 0;
                
                // Tính lại tổng giỏ hàng
                $stmt = $pdo->prepare("
                    SELECT 
                        SUM(CASE
                            WHEN c.variant_id IS NOT NULL THEN 
                                IF(pv.sale_price > 0, pv.sale_price, pv.price) * c.quantity
                            ELSE
                                IF(p.sale_price > 0, p.sale_price, p.price) * c.quantity
                        END) as subtotal
                    FROM Cart c
                    JOIN Products p ON c.product_id = p.product_id
                    LEFT JOIN Product_Variants pv ON c.variant_id = pv.variant_id
                    WHERE c.user_id = ?
                ");
                $stmt->execute([$userId]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $subtotal = $result['subtotal'] ?? 0;
                $shippingFee = $_SESSION['shipping_fee'] ?? 0;
                $couponDiscount = $_SESSION['coupon_discount'] ?? 0;
                $total = $subtotal + $shippingFee - $couponDiscount;
                
                $_SESSION['cart_subtotal'] = $subtotal;
                $_SESSION['cart_total'] = $total;
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Đã xóa sản phẩm khỏi giỏ hàng',
                    'cart_count' => $_SESSION['cart_count'],
                    'subtotal' => $subtotal,
                    'shipping_fee' => $shippingFee,
                    'discount' => $couponDiscount,
                    'total' => $total
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Không thể xóa sản phẩm']);
            }
            exit;
        }
        
        // Endpoint Ajax khác có thể thêm ở đây...
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Lỗi server: ' . $e->getMessage()]);
        exit;
    }
}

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
    
    // Khởi tạo biến tổng giỏ hàng
    $cartSubtotal = 0;
    $shippingFee = isset($_SESSION['shipping_fee']) ? $_SESSION['shipping_fee'] : 0;
    $couponDiscount = isset($_SESSION['coupon_discount']) ? $_SESSION['coupon_discount'] : 0;
    $cartTotal = 0;
    $totalWeight = 0;
    
    // Lấy địa chỉ mặc định của người dùng để tính phí vận chuyển
    $stmt = $pdo->prepare("
        SELECT province, ward, district
        FROM User_Addresses
        WHERE user_id = ? AND is_default = 1
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $userAddress = $stmt->fetch(PDO::FETCH_ASSOC);
    $userProvince = $userAddress ? $userAddress['province'] : '';
    
    // Lấy thông tin giỏ hàng với trọng lượng sản phẩm
    $stmt = $pdo->prepare("
        SELECT DISTINCT
            c.cart_id,
            c.product_id,
            c.variant_id,
            c.quantity,
            c.created_at,
            c.updated_at,
            p.name as product_name,
            p.slug as product_slug,
            p.price as product_price,
            p.sale_price as product_sale_price,
            p.sale_start_date as product_sale_start,
            p.sale_end_date as product_sale_end,
            p.stock as product_stock,
            p.weight as product_weight,
            b.name as brand_name,
            (SELECT pi.image_url FROM Product_Images pi 
             WHERE pi.product_id = p.product_id AND pi.is_primary = 1 
             LIMIT 1) as image_url,
            pv.name as variant_name,
            pv.price as variant_price,
            pv.sale_price as variant_sale_price,
            pv.stock as variant_stock,
            pv.weight as variant_weight,
            pv.attributes as variant_attributes
        FROM Cart c
        JOIN Products p ON c.product_id = p.product_id
        LEFT JOIN Brands b ON p.brand_id = b.brand_id
        LEFT JOIN Product_Variants pv ON c.variant_id = pv.variant_id
        WHERE c.user_id = ? 
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Tính tổng giá trị giỏ hàng
    $now = time();
    $cartSubtotal = 0;
    $cartTotalItems = 0;

    foreach ($cartItems as &$item) {
        // Xử lý giá cho biến thể nếu có
        if (!empty($item['variant_id'])) {
            $basePrice = $item['variant_price'];
            $salePrice = $item['variant_sale_price'];
            $stock = $item['variant_stock'];
            $weight = $item['variant_weight'] ?: $item['product_weight'];
        } else {
            $basePrice = $item['product_price'];
            $salePrice = $item['product_sale_price'];
            $stock = $item['product_stock'];
            $weight = $item['product_weight'];
        }
        
        // Đảm bảo available_stock và weight được xác định
        $item['available_stock'] = $stock;
        $item['weight'] = $weight;
        
        // Kiểm tra khuyến mãi
        $saleActive = false;
        if (!empty($salePrice) && $salePrice > 0 && $salePrice < $basePrice) {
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
        $item['current_price'] = $saleActive ? $salePrice : $basePrice;
        $item['item_total'] = $item['current_price'] * $item['quantity'];
        
        // Cập nhật tổng giỏ hàng
        $cartSubtotal += $item['item_total'];
        $cartTotalItems += $item['quantity'];
        
        // Tính tổng trọng lượng
        $totalWeight += ($weight * $item['quantity']);
    }

    // Lấy phương thức vận chuyển có sẵn dựa trên địa chỉ và trọng lượng
    $stmt = $pdo->prepare("
        SELECT sm.shipping_method_id, sm.name, sm.code, sm.description, sm.delivery_time,
               COALESCE(sr.rate_id, 0) as rate_id, 
               COALESCE(sr.name, '') as rate_name,
               CASE
                   WHEN sr.rate IS NOT NULL THEN sr.rate
                   ELSE sm.base_fee
               END as final_fee
        FROM Shipping_Methods sm
        LEFT JOIN Shipping_Rates sr ON sm.shipping_method_id = sr.shipping_method_id 
            AND (sr.region = ? OR sr.region = 'Toàn quốc')
            AND (sr.min_order_amount IS NULL OR sr.min_order_amount <= ?)
            AND (sr.max_weight IS NULL OR sr.max_weight >= ?)
        WHERE sm.status = 'active'
        ORDER BY final_fee ASC
    ");
    $stmt->execute([$userProvince ?: 'Toàn quốc', $cartSubtotal, $totalWeight]);
    $shippingMethods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Tạo mảng với key là ID để dễ truy cập
    $shippingMethodsArray = [];
    foreach ($shippingMethods as $method) {
        $shippingMethodsArray[$method['shipping_method_id']] = $method;
    }
    $shippingMethods = $shippingMethodsArray;
    
    // Lấy phương thức vận chuyển đã chọn
    $selectedShippingMethodId = isset($_SESSION['shipping_method_id']) ? $_SESSION['shipping_method_id'] : 
                           (!empty($shippingMethods) ? array_key_first($shippingMethods) : 0);
    
    // Cập nhật phí vận chuyển dựa trên phương thức đã chọn
    if (isset($shippingMethods[$selectedShippingMethodId])) {
        $shippingFee = $shippingMethods[$selectedShippingMethodId]['final_fee'];
        $_SESSION['shipping_fee'] = $shippingFee;
    }

    // Tính tổng giỏ hàng với shipping và coupon
    $cartTotal = $cartSubtotal + $shippingFee - $couponDiscount;
    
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
        
        // Thêm sản phẩm vào yêu thích
        if (isset($_POST['action']) && $_POST['action'] === 'add_to_wishlist') {
            $productId = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
            
            if ($productId <= 0) {
                $errorMessage = 'ID sản phẩm không hợp lệ';
            } else {
                // Kiểm tra xem sản phẩm đã có trong danh sách yêu thích chưa
                    $stmt = $pdo->prepare("
                    SELECT wishlist_id FROM Wishlist 
                    WHERE user_id = ? AND product_id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id'], $productId]);
                $existingWishlist = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingWishlist) {
                    $successMessage = 'Sản phẩm đã có trong danh sách yêu thích';
                        } else {
                    // Thêm vào danh sách yêu thích
                            $stmt = $pdo->prepare("
                        INSERT INTO Wishlist (user_id, product_id, created_at) 
                        VALUES (?, ?, NOW())
                        ");
                        $stmt->execute([$_SESSION['user_id'], $productId]);
                    $successMessage = 'Đã thêm sản phẩm vào danh sách yêu thích';
                }
            }
        }

        // Xử lý áp dụng mã giảm giá
        if (isset($_POST['action']) && $_POST['action'] === 'apply_coupon') {
            $couponCode = trim($_POST['coupon_code']);
            
            if (empty($couponCode)) {
                $errorMessage = 'Vui lòng nhập mã giảm giá';
            } else {
                // Kiểm tra mã giảm giá có tồn tại và còn hiệu lực không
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
                
                if (!$coupon) {
                    $errorMessage = 'Mã giảm giá không hợp lệ hoặc đã hết hạn';
                } else {
                    // Kiểm tra điều kiện áp dụng mã giảm giá
                    if (!empty($coupon['min_order_amount']) && $cartSubtotal < $coupon['min_order_amount']) {
                        $errorMessage = 'Đơn hàng chưa đạt giá trị tối thiểu để áp dụng mã giảm giá này. Tối thiểu: ' . number_format($coupon['min_order_amount'], 0, ',', '.') . '₫';
                    } else {
                        // Tính giảm giá
                        $discountAmount = 0;
                        if ($coupon['type'] === 'fixed') {
                            $discountAmount = $coupon['value'];
                        } else { // percentage
                            $discountAmount = $cartSubtotal * ($coupon['value'] / 100);
                        }
                        
                        // Kiểm tra giới hạn giảm giá tối đa
                        if (!empty($coupon['max_discount_amount']) && $discountAmount > $coupon['max_discount_amount']) {
                            $discountAmount = $coupon['max_discount_amount'];
                        }
                        
                        // Lưu thông tin giảm giá vào session
                        $_SESSION['coupon_code'] = $coupon['code'];
                        $_SESSION['coupon_discount'] = $discountAmount;
                        $_SESSION['coupon_id'] = $coupon['coupon_id'];
                        $_SESSION['coupon_type'] = $coupon['type'];
                        $_SESSION['coupon_value'] = $coupon['value'];
                        
                        $successMessage = 'Đã áp dụng mã giảm giá: ' . $coupon['code'];
                        
                        // Cập nhật lại biến để hiển thị trang
                        $couponDiscount = $discountAmount;
                        $cartTotal = $cartSubtotal + $shippingFee - $couponDiscount;
                    }
                }
            }
        }

        // Xử lý xóa mã giảm giá
        if (isset($_POST['action']) && $_POST['action'] === 'remove_coupon') {
            unset($_SESSION['coupon_code']);
            unset($_SESSION['coupon_discount']);
            unset($_SESSION['coupon_id']);
            unset($_SESSION['coupon_type']);
            unset($_SESSION['coupon_value']);
            
            $couponDiscount = 0;
            $cartTotal = $cartSubtotal + $shippingFee;
            
            $successMessage = 'Đã xóa mã giảm giá';
        }

        // Xử lý phí vận chuyển
        if (isset($_POST['action']) && $_POST['action'] === 'update_shipping') {
            $shippingMethodId = isset($_POST['shipping_method_id']) ? intval($_POST['shipping_method_id']) : 0;
            
            if ($shippingMethodId <= 0 || !isset($shippingMethods[$shippingMethodId])) {
                $errorMessage = 'Phương thức vận chuyển không hợp lệ';
            } else {
                $method = $shippingMethods[$shippingMethodId];
                $shippingFee = $method['final_fee'];
            
            // Lưu phí vận chuyển vào session
            $_SESSION['shipping_fee'] = $shippingFee;
                $_SESSION['shipping_method_id'] = $shippingMethodId;
                $_SESSION['shipping_method_name'] = $method['name'];
                $_SESSION['shipping_rate_id'] = $method['rate_id'];
            
            // Cập nhật tổng giỏ hàng sau khi thay đổi phí vận chuyển
            $cartTotal = $cartSubtotal + $shippingFee - $couponDiscount;
                $selectedShippingMethodId = $shippingMethodId;
            
            $successMessage = 'Đã cập nhật phương thức vận chuyển';
        }
        }
    }
    
    // Đảm bảo biến $cartTotalItems được định nghĩa
    $cartTotalItems = 0;
    if (!empty($cartItems)) {
        $cartTotalItems = array_sum(array_column($cartItems, 'quantity'));
    }
    
    // Cập nhật giỏ hàng trong session
    $_SESSION['cart_count'] = $cartTotalItems;
    $_SESSION['cart_subtotal'] = $cartSubtotal;
    $_SESSION['cart_total'] = $cartTotal;
    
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

// Hiển thị thông báo nếu có lỗi thanh toán trước đó
if (isset($_SESSION['payment_failed']) && $_SESSION['payment_failed']) {
    echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="bx bx-error-circle me-2"></i>
        Thanh toán không thành công. Giỏ hàng của bạn vẫn được giữ nguyên.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>';
    
    // Xóa flag này sau khi hiển thị
    unset($_SESSION['payment_failed']);
}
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
    
    .cart-product-weight {
        font-size: 0.8rem;
        color: var(--text-muted);
        margin-top: 0.5rem;
        display: flex;
        align-items: center;
    }
    
    .cart-product-weight i {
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
    
    /* Card UI */
    .shipping-method-card {
        border: 1px solid var(--border-color);
        border-radius: 8px;
        overflow: hidden;
        transition: var(--transition);
    }
    
    .shipping-method-card:hover {
        border-color: var(--primary-color);
        box-shadow: var(--shadow-sm);
    }
    
    .shipping-method-card.selected {
        border-color: var(--primary-color);
        background-color: rgba(63, 81, 181, 0.05);
    }
    
    .shipping-method-label {
        display: flex;
        cursor: pointer;
        margin: 0;
        width: 100%;
        padding: 0.75rem;
    }
    
    .shipping-method-input {
        flex-shrink: 0;
        margin-right: 0.75rem;
    }
    
    .shipping-method-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
    }
    
    .shipping-method-name {
        font-weight: 600;
        font-size: 0.95rem;
        margin-bottom: 0.25rem;
    }
    
    .shipping-method-description {
        font-size: 0.8rem;
    }
    
    .shipping-method-fee {
        font-weight: 600;
        white-space: nowrap;
    }
    
    /* Badges and coupon */
    .coupon-badge {
        cursor: pointer;
        transition: var(--transition);
    }
    
    .coupon-badge:hover {
        background-color: rgba(63, 81, 181, 0.1) !important;
        color: var(--primary-color) !important;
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
                                                    
                                                    <?php if (!empty($item['variant_attributes'])): ?>
                                                        <div class="cart-product-attribute">
                                                            <?php 
                                                            // Phân tích chuỗi JSON nếu là chuỗi
                                                            $attributes = $item['variant_attributes'];
                                                            if (is_string($attributes)) {
                                                                $attributes = json_decode($attributes, true);
                                                            }
                                                            
                                                            if (is_array($attributes)) {
                                                                foreach ($attributes as $key => $value): ?>
                                                                    <span class="me-2"><?php echo htmlspecialchars(ucfirst($key)); ?>: <strong><?php echo htmlspecialchars($value); ?></strong></span>
                                                                <?php endforeach;
                                                            }
                                                            ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($item['available_stock'] < 5): ?>
                                                        <div class="cart-product-stock">
                                                            <i class="bx bx-error-circle"></i> Chỉ còn <?php echo $item['available_stock']; ?> sản phẩm
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($item['weight']): ?>
                                                        <div class="cart-product-weight">
                                                            <i class="bx bx-package"></i> Trọng lượng: <?php echo $item['weight']; ?>g
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="delivery-estimate">
                                                        <i class="bx bx-time"></i> Dự kiến giao hàng: 
                                                        <?php 
                                                        if (isset($shippingMethods[$selectedShippingMethodId])) {
                                                            echo $shippingMethods[$selectedShippingMethodId]['delivery_time'];
                                                        } else {
                                                            echo '1-3 ngày làm việc';
                                                        }
                                                        ?>
                                                    </div>
                                                    
                                                    <form method="post" class="mt-2">
                                                        <input type="hidden" name="action" value="add_to_wishlist">
                                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                        <button type="submit" class="btn-save-for-later">
                                                            <i class="bx bx-bookmark"></i> Lưu vào yêu thích
                                                        </button>
                                                    </form>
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
                                                        <?php echo number_format($item['item_total'], 0, ',', '.'); ?>₫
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
                            <h4 class="mb-3">Tóm tắt đơn hàng</h4>
                            
                            <div class="card mb-3">
                                <div class="card-body p-3">
                                    <!-- Thông tin tổng quan -->
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Tạm tính (<?php echo $cartTotalItems; ?> sản phẩm):</span>
                                        <span class="fw-semibold"><?php echo number_format($cartSubtotal, 0, ',', '.'); ?>₫</span>
                                    </div>
                                    <?php if (isset($_SESSION['coupon_discount']) && $_SESSION['coupon_discount'] > 0): ?>
                                    <div class="d-flex justify-content-between mb-2 text-danger">
                                        <span>Giảm giá:</span>
                                        <span>-<?php echo number_format($_SESSION['coupon_discount'], 0, ',', '.'); ?>₫</span>
                                    </div>
                                    <?php endif; ?>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Phí vận chuyển:</span>
                                        <span class="fw-semibold"><?php echo number_format($shippingFee, 0, ',', '.'); ?>₫</span>
                                    </div>
                                    <div class="d-flex justify-content-between fw-bold pt-3 border-top mt-2">
                                        <span>Tổng cộng:</span>
                                        <span class="h5 text-danger mb-0"><?php echo number_format($cartTotal, 0, ',', '.'); ?>₫</span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Phương thức vận chuyển -->
                            <div class="card mb-3">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0"><i class="bx bx-package me-2"></i> Phương thức vận chuyển</h5>
                                </div>
                                <div class="card-body p-3">
                                            <?php if (empty($shippingMethods)): ?>
                                        <div class="alert alert-warning mb-0">
                                                    Không có phương thức vận chuyển nào khả dụng. Vui lòng liên hệ quản trị viên.
                                                </div>
                                            <?php else: ?>
                                        <form method="post">
                                            <input type="hidden" name="action" value="update_shipping">
                                            
                                            <div class="shipping-methods">
                                                <?php foreach ($shippingMethods as $method): ?>
                                                    <div class="shipping-method-card mb-2 p-2 border rounded <?php echo $selectedShippingMethodId == $method['shipping_method_id'] ? 'border-primary bg-light' : ''; ?>">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="radio" name="shipping_method_id" 
                                                                   id="shipping_method_<?php echo $method['shipping_method_id']; ?>" 
                                                                   value="<?php echo $method['shipping_method_id']; ?>"
                                                                   <?php echo $selectedShippingMethodId == $method['shipping_method_id'] ? 'checked' : ''; ?> 
                                                                   onchange="this.form.submit()">
                                                            <label class="form-check-label d-flex justify-content-between align-items-center" 
                                                                   for="shipping_method_<?php echo $method['shipping_method_id']; ?>">
                                                                <div>
                                                                    <div class="fw-semibold"><?php echo htmlspecialchars($method['name']); ?></div>
                                                                    <?php if (isset($method['rate_name']) && $method['rate_name'] != $method['name']): ?>
                                                                        <small class="text-muted"><?php echo htmlspecialchars($method['rate_name']); ?></small><br>
                                                                    <?php endif; ?>
                                                                    <small class="text-muted"><?php echo htmlspecialchars($method['delivery_time']); ?></small>
                                                                </div>
                                                                <div class="ms-2 text-end">
                                                                    <?php if ($method['final_fee'] > 0): ?>
                                                                        <span class="fw-bold"><?php echo number_format($method['final_fee'], 0, ',', '.'); ?>₫</span>
                                                                    <?php else: ?>
                                                                        <span class="text-success fw-bold">Miễn phí</span>
                                                                    <?php endif; ?>
                                                            </div>
                                                        </label>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </form>
                                        
                                        <?php if ($totalWeight > 0): ?>
                                        <div class="mt-2 pt-2 border-top">
                                            <small class="text-muted d-flex align-items-center mb-1">
                                                <i class="bx bx-info-circle me-1"></i> Tổng trọng lượng: <?php echo $totalWeight; ?>g
                                            </small>
                                            <?php if (!empty($userProvince)): ?>
                                            <small class="text-muted d-flex align-items-center">
                                                <i class="bx bx-map me-1"></i> Giao đến: <?php echo htmlspecialchars($userProvince); ?>
                                            </small>
                                            <?php else: ?>
                                            <small class="text-warning d-flex align-items-center">
                                                <i class="bx bx-error-circle me-1"></i> Vui lòng cập nhật địa chỉ giao hàng để có phí vận chuyển chính xác
                                            </small>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Mã giảm giá -->
                            <div class="card mb-3">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0"><i class="bx bx-purchase-tag-alt me-2"></i> Mã giảm giá</h5>
                                </div>
                                <div class="card-body p-3">
                                        <?php if (!isset($_SESSION['coupon_code'])): ?>
                                            <form method="post" class="d-flex gap-2">
                                                <input type="hidden" name="action" value="apply_coupon">
                                                <input type="text" name="coupon_code" class="form-control" placeholder="Nhập mã giảm giá">
                                                <button type="submit" class="btn btn-outline-primary">Áp dụng</button>
                                            </form>
                                        
                                        <div class="mt-2">
                                            <div class="coupon-recommendations">
                                                <div class="d-flex align-items-center">
                                                    <i class="bx bx-bulb text-warning me-2"></i>
                                                    <small>Các mã giảm giá phổ biến:</small>
                                                </div>
                                                <div class="mt-2 d-flex flex-wrap gap-2">
                                                    <span class="badge bg-light text-dark border px-2 py-1 coupon-badge">WELCOME10</span>
                                                    <span class="badge bg-light text-dark border px-2 py-1 coupon-badge">FREESHIP</span>
                                                    <span class="badge bg-light text-dark border px-2 py-1 coupon-badge">SALE20</span>
                                                </div>
                                            </div>
                                        </div>
                                        <?php else: ?>
                                        <div class="d-flex justify-content-between align-items-center p-2 border rounded mb-2 bg-light">
                                                <div>
                                                <span class="badge bg-success me-2">
                                                        <i class="bx bx-check me-1"></i> Đã áp dụng
                                                    </span>
                                                <strong><?php echo $_SESSION['coupon_code']; ?></strong>
                                                
                                                <div class="small text-muted mt-1">
                                                    <?php
                                                    if (isset($_SESSION['coupon_type']) && $_SESSION['coupon_type'] === 'percentage') {
                                                        echo "Giảm " . $_SESSION['coupon_value'] . "% giá trị đơn hàng";
                                                    } else {
                                                        echo "Giảm " . number_format($_SESSION['coupon_value'], 0, ',', '.') . "₫";
                                                    }
                                                    ?>
                                                </div>
                                                </div>
                                                <form method="post">
                                                    <input type="hidden" name="action" value="remove_coupon">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                                        <i class="bx bx-x"></i> Xóa
                                                    </button>
                                                </form>
                                            </div>
                                        <div class="text-success fw-semibold d-flex align-items-center">
                                            <i class="bx bx-check-circle me-1"></i> Bạn đã tiết kiệm: <?php echo number_format($_SESSION['coupon_discount'], 0, ',', '.'); ?>₫
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                        </div>
                                        
                            <!-- Thông tin thanh toán -->
                            <!-- <div class="card mb-3">
                                <div class="card-body p-3">
                                    <h5 class="mb-3">Phương thức thanh toán</h5>
                                    <div class="payment-methods">
                                        <div class="payment-method-preview">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="bx bx-credit-card fs-5 me-2"></i>
                                                <span>Có nhiều phương thức thanh toán</span>
                                        </div>
                                            <small class="text-muted">Bạn có thể chọn phương thức thanh toán ở bước tiếp theo.</small>
                                        </div>
                                        
                                        <div class="payment-logos mt-3 d-flex align-items-center flex-wrap gap-3">
                                            <img src="/assets/img/payment/visa.png" alt="Visa" height="25">
                                            <img src="/assets/img/payment/mastercard.png" alt="Mastercard" height="25">
                                            <img src="/assets/img/payment/momo.png" alt="MoMo" height="25">
                                            <img src="/assets/img/payment/zalopay.png" alt="ZaloPay" height="25">
                                            <small class="text-muted">và nhiều hình thức khác</small>
                                        </div>
                                    </div>
                                        </div>
                                    </div> -->
                                    
                            <!-- Nút thanh toán -->
                                    <div class="d-grid gap-2 mt-4">
                                <a href="/views/user/pages/checkout.php" class="btn btn-primary py-3 fs-5 checkout-button">
                                    <i class="bx bx-credit-card me-2"></i> Tiến hành thanh toán
                                </a>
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
    
    // Xử lý click vào mã giảm giá gợi ý
    document.querySelectorAll('.coupon-badge').forEach(badge => {
        badge.addEventListener('click', function() {
            const couponInput = document.querySelector('input[name="coupon_code"]');
            if (couponInput) {
                couponInput.value = this.textContent.trim();
                
                // Animation để làm nổi bật input
                couponInput.classList.add('border-primary');
                setTimeout(() => couponInput.classList.remove('border-primary'), 1500);
                
                // Focus vào nút áp dụng
                const applyBtn = couponInput.nextElementSibling;
                if (applyBtn) {
                    applyBtn.focus();
                }
            }
        });
    });
    
    // Thay thế hàm removeCartItem để sử dụng Ajax
    function removeCartItem(form, cartId) {
        const cartItem = document.getElementById(`cart-item-${cartId}`);
        
        // Hiệu ứng xóa (vẫn giữ lại hiệu ứng UI nhưng không submit form)
        if (cartItem) {
            cartItem.classList.add('removing');
            
            // Hiệu ứng fade out
            cartItem.style.transition = 'all 0.3s ease';
            cartItem.style.opacity = '0';
            cartItem.style.height = cartItem.offsetHeight + 'px';
            setTimeout(() => {
            cartItem.style.height = '0';
                cartItem.style.padding = '0';
                cartItem.style.margin = '0';
            cartItem.style.overflow = 'hidden';
            }, 300);
        }
        
        // Tạo object FormData từ form
        const formData = new FormData();
        formData.append('action', 'remove_item');
        formData.append('cart_id', cartId);
        
        // Gửi Ajax request
        fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Xóa hoàn toàn phần tử sau khi hiệu ứng kết thúc
                setTimeout(() => {
                    if (cartItem) cartItem.remove();
                    
                    // Cập nhật UI
                    updateCartUIFromResponse(data);
                    
                    // Kiểm tra nếu giỏ hàng trống
                    if (data.cart_count <= 0) {
                        // Chuyển hướng để hiển thị giỏ hàng trống
        setTimeout(() => {
                            window.location.reload();
                        }, 500);
                    }
                    
                    // Hiển thị thông báo thành công
                    showToast(data.message, 'success');
                }, 500);
                } else {
                // Khôi phục phần tử nếu có lỗi
                if (cartItem) {
                    cartItem.classList.remove('removing');
                    cartItem.style.opacity = '1';
                    cartItem.style.height = 'auto';
                }
                showToast(data.message || 'Không thể xóa sản phẩm', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            // Khôi phục phần tử nếu có lỗi
            if (cartItem) {
                cartItem.classList.remove('removing');
                cartItem.style.opacity = '1';
                cartItem.style.height = 'auto';
            }
            showToast('Lỗi kết nối, vui lòng thử lại', 'error');
        });
        
        // Chặn hành vi mặc định của form
        return false;
    }
    window.removeCartItem = removeCartItem;
    
    // Hàm mới để cập nhật UI từ phản hồi Ajax
    function updateCartUIFromResponse(data) {
        // Cập nhật số lượng sản phẩm trong badge
        updateCartBadge(data.cart_count);
        
        // Cập nhật tạm tính
        const subtotalElement = document.querySelector('.card-body .d-flex:first-child .fw-semibold');
        if (subtotalElement) {
            subtotalElement.innerHTML = `${formatCurrency(data.subtotal)}₫`;
            
            // Cập nhật label với số lượng sản phẩm
            const subtotalLabelElement = subtotalElement.closest('.d-flex').querySelector('span:first-child');
            if (subtotalLabelElement) {
                subtotalLabelElement.textContent = `Tạm tính (${data.cart_count} sản phẩm):`;
            }
        }
        
        // Cập nhật phí vận chuyển
        const shippingFeeElement = document.querySelector('.d-flex:nth-child(2) .fw-semibold');
        if (shippingFeeElement) {
            shippingFeeElement.textContent = `${formatCurrency(data.shipping_fee)}₫`;
        }
        
        // Cập nhật giảm giá nếu có
        if (data.discount > 0) {
        const discountElement = document.querySelector('.d-flex.text-danger span:last-child');
        if (discountElement) {
                discountElement.textContent = `-${formatCurrency(data.discount)}₫`;
            }
        }
        
        // Cập nhật tổng cộng
        const totalElement = document.querySelector('.fw-bold.pt-3 .h5');
        if (totalElement) {
            totalElement.textContent = `${formatCurrency(data.total)}₫`;
        }
        
        // Cập nhật tiêu đề giỏ hàng
        const cartHeader = document.querySelector('.cart-header h5');
        if (cartHeader) {
            cartHeader.innerHTML = `<i class="bx bx-cart me-2"></i> Sản phẩm (${data.cart_count})`;
        }
    }
    
    // Hàm để xử lý animation khi submit form
    function submitWithAnimation(form, cartId) {
        const cartItem = document.getElementById(`cart-item-${cartId}`);
        const itemTotalElement = cartItem?.querySelector('.cart-item-total');
        
        // Hiệu ứng đang cập nhật
        if (cartItem) {
            cartItem.classList.add('updating');
            if (itemTotalElement) {
                const currentText = itemTotalElement.innerHTML;
                itemTotalElement.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i>';
                
                // Cập nhật lại sau một thời gian nếu server không phản hồi
            setTimeout(() => {
                    if (cartItem.classList.contains('updating')) {
                        itemTotalElement.innerHTML = currentText;
                        cartItem.classList.remove('updating');
                        showToast('Đang xử lý yêu cầu, vui lòng đợi...', 'info');
                    }
                }, 5000);
            }
        }
        
        // Gửi form để cập nhật
        form.submit();
    }
    window.submitWithAnimation = submitWithAnimation;
    
    // Hàm hiển thị thông báo
    function showToast(message, type = 'info') {
        const toastContainer = document.getElementById('toast-container') || createToastContainer();
        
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
        toastContainer.appendChild(toast);
        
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
    
    // Tạo container cho toast
    function createToastContainer() {
        const container = document.createElement('div');
        container.id = 'toast-container';
        container.style.position = 'fixed';
        container.style.bottom = '20px';
        container.style.right = '20px';
        container.style.zIndex = '9999';
        document.body.appendChild(container);
        return container;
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
            max-width: 350px;
            min-width: 250px;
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
    `;
    document.head.appendChild(style);
    
    // Hiệu ứng cho nút Continue Shopping và Checkout
    document.querySelector('.btn-continue-shopping')?.addEventListener('mouseenter', function() {
        const icon = this.querySelector('i');
        if (icon) icon.style.transform = 'translateX(-3px)';
    });
    
    document.querySelector('.btn-continue-shopping')?.addEventListener('mouseleave', function() {
        const icon = this.querySelector('i');
        if (icon) icon.style.transform = 'translateX(0)';
    });
    
    document.querySelector('.checkout-button')?.addEventListener('mouseenter', function() {
        const icon = this.querySelector('i');
        if (icon) icon.style.transform = 'scale(1.1)';
    });
    
    document.querySelector('.checkout-button')?.addEventListener('mouseleave', function() {
        const icon = this.querySelector('i');
        if (icon) icon.style.transform = 'scale(1)';
    });
    
    // Kiểm tra và xử lý trùng lặp sản phẩm trong giỏ hàng
    function removeDuplicateCartItems() {
        // Sử dụng cart_id làm định danh duy nhất thay vì dựa vào tên sản phẩm
        const seenCartIds = new Set();
        const cartItems = document.querySelectorAll('.cart-item');
        
        cartItems.forEach(item => {
            // Lấy cart_id từ input hidden trong form
            const cartIdInput = item.querySelector('input[name="cart_id"]');
            if (cartIdInput) {
                const cartId = cartIdInput.value;
                
                if (seenCartIds.has(cartId)) {
                    // Đây là bản sao, xóa nó
                    item.remove();
                } else {
                    // Lần xuất hiện đầu tiên, giữ lại
                    seenCartIds.add(cartId);
                }
            }
        });
        
        // Cập nhật số lượng sản phẩm trong giỏ hàng sau khi xóa trùng lặp
        const remainingItems = document.querySelectorAll('.cart-item').length;
        const totalQuantity = Array.from(document.querySelectorAll('.cart-item .quantity-input'))
            .reduce((sum, input) => sum + parseInt(input.value || 0), 0);
            
        // Cập nhật tiêu đề giỏ hàng
        const cartHeader = document.querySelector('.cart-header h5');
        if (cartHeader) {
            cartHeader.innerHTML = `<i class="bx bx-cart me-2"></i> Sản phẩm (${totalQuantity})`;
        }
        
        // Cập nhật tổng số lượng trong phần tóm tắt
        const subtotalLabelElement = document.querySelector('.card-body .d-flex:first-child span:first-child');
        if (subtotalLabelElement) {
            subtotalLabelElement.textContent = `Tạm tính (${totalQuantity} sản phẩm):`;
        }
        
        // Ghi log để kiểm tra
        console.log(`Removed duplicates. Remaining items: ${remainingItems}, Total quantity: ${totalQuantity}`);
    }
    
    // Cải thiện hàm cập nhật tổng giỏ hàng
    function updateCartTotal() {
        const cartItems = document.querySelectorAll('.cart-item:not(.removing)');
        let subtotal = 0;
        let totalItems = 0;
        
        cartItems.forEach(item => {
            const priceText = item.querySelector('.cart-item-total').textContent.trim();
            const price = parseInt(priceText.replace(/[^\d]/g, ''));
            const quantity = parseInt(item.querySelector('.quantity-input').value);
            
            subtotal += price;
            totalItems += quantity;
        });
        
        // Cập nhật số lượng sản phẩm
        const cartItemsCountElement = document.querySelector('.cart-header h5');
        if (cartItemsCountElement) {
            cartItemsCountElement.innerHTML = `<i class="bx bx-cart me-2"></i> Sản phẩm (${totalItems})`;
        }
        
        // Cập nhật tạm tính
        const subtotalElement = document.querySelector('.card-body .d-flex:first-child .fw-semibold');
        if (subtotalElement) {
            subtotalElement.innerHTML = `${formatCurrency(subtotal)}₫`;
            
            // Cập nhật span trước đó để hiển thị số lượng sản phẩm
            const subtotalLabelElement = subtotalElement.closest('.d-flex').querySelector('span:first-child');
            if (subtotalLabelElement) {
                subtotalLabelElement.textContent = `Tạm tính (${totalItems} sản phẩm):`;
            }
        }
        
        // Tính toán tổng cộng
        const shippingFeeText = document.querySelector('.d-flex:nth-child(2) .fw-semibold')?.textContent.trim() || '0₫';
        const shippingFee = parseInt(shippingFeeText.replace(/[^\d]/g, '')) || 0;
        
        let discountAmount = 0;
        const discountElement = document.querySelector('.d-flex.text-danger span:last-child');
        if (discountElement) {
            const discountText = discountElement.textContent.trim();
            discountAmount = parseInt(discountText.replace(/[^\d]/g, '')) || 0;
        }
        
        const total = subtotal + shippingFee - discountAmount;
        
        // Cập nhật tổng cộng
        const totalElement = document.querySelector('.fw-bold.pt-3 .h5');
        if (totalElement) {
            totalElement.textContent = `${formatCurrency(total)}₫`;
        }
        
        // Cập nhật số lượng trong navbar
        updateCartBadge(totalItems);
        
        console.log(`Updated cart totals. Subtotal: ${subtotal}, Total: ${total}, Items: ${totalItems}`);
    }
    
    // Cập nhật badge số lượng sản phẩm trong giỏ hàng trên navbar
    function updateCartBadge(count) {
        const cartBadge = document.querySelector('.cart-count');
        if (cartBadge) {
            if (count > 0) {
                cartBadge.textContent = count;
                cartBadge.style.display = 'flex';
            } else {
                cartBadge.style.display = 'none';
            }
        }
    }
    
    function formatCurrency(amount) {
        return new Intl.NumberFormat('vi-VN', { 
            style: 'decimal',
            maximumFractionDigits: 0,
            minimumFractionDigits: 0
        }).format(amount);
    }
    
    // Lắng nghe các sự kiện xóa sản phẩm để cập nhật giỏ hàng khi trang không reload
    document.addEventListener('submit', function(e) {
        if (e.target.querySelector('[name="action"][value="remove_item"]')) {
            // Đã được xử lý bởi hàm removeCartItem
        } else if (e.target.querySelector('[name="action"][value="clear_cart"]')) {
            // Đối với xóa tất cả, chỉ cần xác nhận
            if (!confirm('Bạn có chắc chắn muốn xóa tất cả sản phẩm?')) {
                e.preventDefault();
            }
        }
    });
    
    // Kiểm tra nếu hết sản phẩm trong giỏ hàng
    function checkEmptyCart() {
        const cartItems = document.querySelectorAll('.cart-item:not(.removing)');
        if (cartItems.length === 0) {
            // Hiển thị giỏ hàng trống sau một chút delay để animation hoàn thành
            setTimeout(() => {
                window.location.reload();
            }, 500);
        }
    }
    
    // Khởi tạo các hiệu ứng ban đầu
    document.querySelectorAll('.cart-item').forEach((item, index) => {
        item.style.animation = 'fadeIn 0.3s ease-out forwards';
        item.style.animationDelay = `${index * 0.05}s`;
    });
    
    // Kiểm tra và xử lý trùng lặp sản phẩm trong giỏ hàng
    removeDuplicateCartItems();
    
    // Update cart totals after removing duplicates
    updateCartTotal();
});
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?> 