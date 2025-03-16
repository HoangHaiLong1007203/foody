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
                <h1 class="mb-4">Thanh toán</h1>
                <div class="alert alert-warning">
                    <p>Vui lòng <a href="/login.php">đăng nhập</a> để tiến hành thanh toán.</p>
                </div>
                <a href="/" class="btn btn-primary mt-3">Quay lại trang chủ</a>
              </div>';
        include_once __DIR__ . '/../layouts/footer.php';
        exit;
    }
    
    // Kiểm tra xem giỏ hàng có trống không
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cartCount = $stmt->fetchColumn();
    
    if ($cartCount == 0) {
        header("Location: /views/user/pages/cart.php");
        exit;
    }
    
    // Lấy thông tin người dùng
    $stmt = $pdo->prepare("SELECT * FROM Users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Lấy tất cả địa chỉ người dùng
    $stmt = $pdo->prepare("
        SELECT * FROM User_Addresses 
        WHERE user_id = ? 
        ORDER BY is_default DESC, created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $userAddresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Kiểm tra nếu có address_id được chọn từ URL
    $selectedAddressId = isset($_GET['address_id']) ? intval($_GET['address_id']) : 0;
    $selectedAddress = null;
    
    if ($selectedAddressId > 0) {
        // Tìm địa chỉ được chọn
        foreach ($userAddresses as $addr) {
            if ($addr['address_id'] == $selectedAddressId) {
                $selectedAddress = $addr;
                break;
            }
        }
    }
    
    // Nếu không có địa chỉ được chọn, lấy địa chỉ mặc định
    if (!$selectedAddress && !empty($userAddresses)) {
        foreach ($userAddresses as $addr) {
            if ($addr['is_default']) {
                $selectedAddress = $addr;
                break;
            }
        }
        
        // Nếu không có địa chỉ mặc định, lấy địa chỉ đầu tiên
        if (!$selectedAddress) {
            $selectedAddress = $userAddresses[0];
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
    
    // Xử lý đặt hàng
    $successMessage = '';
    $errorMessage = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Kiểm tra nếu sử dụng địa chỉ đã lưu
        if (isset($_POST['use_saved_address'])) {
            $addressId = (int)$_POST['use_saved_address'];
            
            // Lấy thông tin địa chỉ từ database
            $stmt = $pdo->prepare("SELECT * FROM User_Addresses WHERE address_id = ? AND user_id = ?");
            $stmt->execute([$addressId, $_SESSION['user_id']]);
            $savedAddress = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($savedAddress) {
                // Sử dụng thông tin từ địa chỉ đã lưu
                $fullName = $savedAddress['receiver_name'];
                $phone = $savedAddress['receiver_phone'];
                $email = isset($savedAddress['email']) ? $savedAddress['email'] : $user['email'];
                $address = $savedAddress['address_detail'];
                $city = $savedAddress['province'];
                $district = $savedAddress['district'];
                $ward = $savedAddress['ward'];
                
                // Đặt các biến này để logic tiếp theo xử lý đúng
                $_POST['full_name'] = $fullName;
                $_POST['phone'] = $phone;
                $_POST['email'] = $email;
                $_POST['address'] = $address;
                $_POST['city'] = $city;
                $_POST['district'] = $district;
                $_POST['ward'] = $ward;
            } else {
                $errorMessage = "Không thể tìm thấy địa chỉ đã chọn";
            }
        }
        
        // Lấy thông tin từ form
        $fullName = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $address = isset($_POST['address']) ? trim($_POST['address']) : '';
        $city = isset($_POST['city']) ? trim($_POST['city']) : '';
        $district = isset($_POST['district']) ? trim($_POST['district']) : '';
        $ward = isset($_POST['ward']) ? trim($_POST['ward']) : '';
        $note = isset($_POST['note']) ? trim($_POST['note']) : '';
        $paymentMethod = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';
        $saveAddress = isset($_POST['save_address']) ? true : false;
        
        // Validation
        $isValid = true;
        $errors = [];
        
        if (empty($fullName)) {
            $isValid = false;
            $errors['full_name'] = 'Vui lòng nhập họ tên';
        }
        
        if (empty($phone)) {
            $isValid = false;
            $errors['phone'] = 'Vui lòng nhập số điện thoại';
        } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
            $isValid = false;
            $errors['phone'] = 'Số điện thoại không hợp lệ';
        }
        
        if (empty($email)) {
            $isValid = false;
            $errors['email'] = 'Vui lòng nhập email';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $isValid = false;
            $errors['email'] = 'Email không hợp lệ';
        }
        
        if (empty($address)) {
            $isValid = false;
            $errors['address'] = 'Vui lòng nhập địa chỉ';
        }
        
        if (empty($city)) {
            $isValid = false;
            $errors['city'] = 'Vui lòng chọn tỉnh/thành phố';
        }
        
        if (empty($district)) {
            $isValid = false;
            $errors['district'] = 'Vui lòng chọn quận/huyện';
        }
        
        if (empty($ward)) {
            $isValid = false;
            $errors['ward'] = 'Vui lòng chọn phường/xã';
        }
        
        if (empty($paymentMethod)) {
            $isValid = false;
            $errors['payment_method'] = 'Vui lòng chọn phương thức thanh toán';
        }
        
        if ($isValid) {
            try {
                $pdo->beginTransaction();
                
                // Lưu địa chỉ giao hàng nếu được yêu cầu
                if ($saveAddress) {
                    $stmt = $pdo->prepare("
                        INSERT INTO User_Addresses (user_id, receiver_name, receiver_phone, email, province, district, ward, address_detail, is_default, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, NOW())
                    ");
                    $stmt->execute([
                        $_SESSION['user_id'], $fullName, $phone, $email, $city, $district, $ward, $address
                    ]);
                }
                
                // Tạo đơn hàng
                $orderCode = 'ORD' . time() . rand(1000, 9999);
                $shippingAddress = "$address, $ward, $district, $city";
                
                $stmt = $pdo->prepare("
                    INSERT INTO Orders (
                        user_id, order_code, subtotal, shipping_fee, tax, discount_amount, total,
                        payment_method, payment_status, shipping_method, shipping_address, 
                        shipping_name, shipping_phone, shipping_email, shipping_note, 
                        status, note, created_at
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $_SESSION['user_id'], $orderCode, $cartTotal, 0, 0, 0, $cartTotal,
                    $paymentMethod, 'pending', 'standard', $shippingAddress,
                    $fullName, $phone, $email, $note,
                    'pending', $note, 
                ]);
                
                $orderId = $pdo->lastInsertId();
                
                // Lưu chi tiết đơn hàng
                foreach ($cartItems as $item) {
                    $productName = $item['product_name'];
                    $variantName = $item['variant_name'] ?? null;
                    $variantAttributes = $item['variant_attributes'] ?? null;
                    $sku = isset($item['variant_id']) ? ($item['variant_sku'] ?? '') : ($item['product_sku'] ?? '');
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_Items (
                            order_id, product_id, variant_id, product_name, variant_name,
                            variant_attributes, sku, quantity, price, total, created_at
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $orderId, $item['product_id'], $item['variant_id'], $productName, $variantName,
                        $variantAttributes, $sku, $item['quantity'], $item['current_price'], $item['total_price']
                    ]);
                    
                    // Cập nhật tồn kho
                    if ($item['variant_id']) {
                        $stmt = $pdo->prepare("
                            UPDATE Product_Variants 
                            SET stock = stock - ? 
                            WHERE variant_id = ? AND stock >= ?
                        ");
                        $stmt->execute([$item['quantity'], $item['variant_id'], $item['quantity']]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE Products 
                            SET stock = stock - ? 
                            WHERE product_id = ? AND stock >= ?
                        ");
                        $stmt->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
                    }
                }
                
                // Xóa giỏ hàng
                $stmt = $pdo->prepare("DELETE FROM Cart WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                
                $pdo->commit();
                
                // Lưu thông tin đơn hàng vào session để hiển thị trang thành công
                $_SESSION['order_success'] = [
                    'order_id' => $orderId,
                    'order_code' => $orderCode,
                    'total' => $cartTotal
                ];
                
                // Chuyển hướng đến trang hoàn thành đơn hàng
                header("Location: /views/user/pages/order-success.php");
                exit;
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                $errorMessage = "Đã xảy ra lỗi khi xử lý đơn hàng: " . $e->getMessage();
            }
        } else {
            $errorMessage = "Vui lòng kiểm tra lại thông tin đặt hàng";
        }
    }
    
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = "Thanh toán - WebSaler";
$pageMetaDescription = "Thanh toán đơn hàng của bạn";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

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
    .checkout-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .checkout-title {
        font-weight: 700;
        color: var(--text-color);
        margin-bottom: 1.5rem;
        font-size: 2rem;
        position: relative;
        padding-bottom: 0.5rem;
    }
    
    .checkout-title:after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 80px;
        height: 3px;
        background: var(--primary-color);
        border-radius: 3px;
    }

    /* Checkout Cards */
    .checkout-card {
        border: none;
        border-radius: var(--border-radius);
        overflow: hidden;
        transition: var(--transition);
        box-shadow: var(--shadow-sm);
        margin-bottom: 1.5rem;
        background-color: #fff;
    }
    
    .checkout-card:hover {
        box-shadow: var(--shadow-md);
    }
    
    .checkout-header {
        background-color: #fff;
        border-bottom: 1px solid var(--border-color);
        padding: 1rem 1.5rem;
        display: flex;
        align-items: center;
    }
    
    .checkout-header h5 {
        font-weight: 600;
        margin-bottom: 0;
        display: flex;
        align-items: center;
    }
    
    .checkout-header h5 i {
        margin-right: 10px;
        font-size: 1.25rem;
    }
    
    .checkout-header .step-number {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background-color: var(--primary-color);
        color: white;
        font-weight: 600;
        margin-right: 12px;
    }
    
    .checkout-body {
        padding: 1.5rem;
    }

    /* Address section */
    .address-section {
        margin-bottom: 2rem;
    }
    
    .address-list {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .address-card {
        cursor: pointer;
        position: relative;
        flex: 1;
        min-width: 250px;
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius);
        padding: 1.25rem;
        transition: var(--transition);
    }
    
    .address-card:hover {
        border-color: var(--primary-color);
        box-shadow: var(--shadow-sm);
    }
    
    .address-card.selected {
        border-color: var(--primary-color);
        background-color: rgba(63, 81, 181, 0.05);
    }
    
    .address-card.selected:before {
        content: '';
        position: absolute;
        top: -1px;
        left: -1px;
        right: -1px;
        bottom: -1px;
        border: 2px solid var(--primary-color);
        border-radius: var(--border-radius);
        pointer-events: none;
    }
    
    .address-card.default:after {
        content: 'Mặc định';
        position: absolute;
        top: -10px;
        right: 10px;
        background-color: var(--primary-color);
        color: white;
        font-size: 0.7rem;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 10px;
    }
    
    .address-card-radio {
        position: absolute;
        top: 1rem;
        right: 1rem;
        margin: 0;
    }
    
    .address-name {
        font-weight: 600;
        font-size: 1rem;
        margin-bottom: 0.5rem;
        color: var(--text-color);
        padding-right: 30px;
    }
    
    .address-phone {
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        color: var(--primary-color);
    }
    
    .address-details {
        font-size: 0.9rem;
        color: var(--text-muted);
        line-height: 1.5;
    }
    
    .add-address-card {
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        flex: 1;
        min-width: 250px;
        min-height: 150px;
        border: 1px dashed var(--border-color);
        border-radius: var(--border-radius);
        padding: 1.25rem;
        transition: var(--transition);
        text-align: center;
    }
    
    .add-address-card:hover {
        border-color: var(--primary-color);
        background-color: rgba(63, 81, 181, 0.02);
    }
    
    .add-address-card i {
        font-size: 2rem;
        color: var(--primary-color);
        margin-bottom: 0.5rem;
    }
    
    .add-address-card-title {
        font-weight: 600;
        font-size: 1rem;
        color: var(--text-color);
    }
    
    .address-toggle-btn {
        margin-top: 1rem;
        font-weight: 500;
        color: var(--primary-color);
        background: transparent;
        border: none;
        padding: 0;
        display: flex;
        align-items: center;
    }
    
    .address-toggle-btn:hover {
        text-decoration: underline;
    }
    
    .address-toggle-btn i {
        margin-right: 0.5rem;
    }

    /* Form styles */
    .form-group {
        margin-bottom: 1.25rem;
    }
    
    .form-label {
        font-weight: 500;
        margin-bottom: 0.5rem;
        color: var(--text-color);
    }
    
    .form-control {
        padding: 0.75rem 1rem;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        font-size: 1rem;
        transition: all 0.2s;
    }
    
    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(63, 81, 181, 0.15);
    }
    
    .invalid-feedback {
        color: var(--secondary-color);
        font-size: 0.85rem;
        margin-top: 0.25rem;
    }
    
    .form-group.is-invalid .form-control {
        border-color: var(--secondary-color);
    }
    
    .form-select {
        height: 48px;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        font-size: 1rem;
        transition: all 0.2s;
        background-position: right 1rem center;
    }
    
    .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(63, 81, 181, 0.15);
    }

    /* Payment methods */
    .payment-methods {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .payment-method-card {
        display: flex;
        align-items: center;
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 1rem;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .payment-method-card:hover {
        border-color: var(--primary-color);
        background-color: rgba(63, 81, 181, 0.02);
    }
    
    .payment-method-card.selected {
        border-color: var(--primary-color);
        background-color: rgba(63, 81, 181, 0.05);
    }
    
    .payment-method-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #f5f5f5;
        border-radius: 8px;
        margin-right: 1rem;
        font-size: 1.5rem;
    }
    
    .payment-method-details {
        flex: 1;
    }
    
    .payment-method-title {
        font-weight: 600;
        margin-bottom: 0.25rem;
    }
    
    .payment-method-description {
        font-size: 0.875rem;
        color: var(--text-muted);
    }

    /* Order summary */
    .order-summary-title {
        font-weight: 600;
        font-size: 1.1rem;
        margin-bottom: 1rem;
        color: var(--text-color);
    }
    
    .order-items {
        margin-bottom: 1.5rem;
    }
    
    .order-item {
        display: flex;
        padding: 1rem 0;
        border-bottom: 1px solid var(--border-color);
    }
    
    .order-item:first-child {
        padding-top: 0;
    }
    
    .order-item:last-child {
        border-bottom: none;
    }
    
    .order-item-img {
        width: 60px;
        height: 60px;
        border-radius: 8px;
        overflow: hidden;
        margin-right: 1rem;
        border: 1px solid var(--border-color);
        flex-shrink: 0;
    }
    
    .order-item-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .order-item-details {
        flex: 1;
    }
    
    .order-item-name {
        font-weight: 600;
        font-size: 1rem;
        margin-bottom: 0.25rem;
        color: var(--text-color);
    }
    
    .order-item-variant {
        font-size: 0.85rem;
        color: var(--text-muted);
        margin-bottom: 0.25rem;
    }
    
    .order-item-price {
        display: flex;
        align-items: baseline;
    }
    
    .order-current-price {
        font-weight: 600;
        color: var(--primary-color);
    }
    
    .order-old-price {
        text-decoration: line-through;
        color: var(--text-muted);
        font-size: 0.875rem;
        margin-left: 0.5rem;
    }
    
    .order-item-quantity {
        flex-shrink: 0;
        margin-left: 1rem;
        text-align: right;
        color: var(--text-muted);
        font-size: 0.875rem;
    }
    
    .order-item-quantity span {
        display: inline-block;
        min-width: 24px;
        text-align: center;
        font-weight: 600;
        color: var(--text-color);
    }
    
    .order-item-total {
        flex-shrink: 0;
        margin-left: 1rem;
        text-align: right;
        font-weight: 700;
        color: var(--primary-color);
    }
    
    .order-summary-row {
        display: flex;
        justify-content: space-between;
        padding: 0.75rem 0;
        font-size: 0.95rem;
    }
    
    .order-summary-row.border-top {
        border-top: 1px solid var(--border-color);
        margin-top: 0.75rem;
        padding-top: 1.25rem;
    }
    
    .order-summary-label {
        color: var(--text-muted);
    }
    
    .order-summary-value {
        font-weight: 600;
    }
    
    .order-total-row {
        display: flex;
        justify-content: space-between;
        padding: 1.25rem 0;
        font-size: 1.25rem;
        border-top: 2px solid var(--border-color);
        margin-top: 1rem;
    }
    
    .order-total-label {
        font-weight: 600;
    }
    
    .order-total-value {
        font-weight: 700;
        color: var(--primary-color);
    }

    /* Submit order button */
    .btn-submit-order {
        width: 100%;
        padding: 1rem 1.5rem;
        font-weight: 700;
        font-size: 1.1rem;
        background-color: var(--primary-color);
        border-color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        box-shadow: 0 4px 12px rgba(63, 81, 181, 0.2);
        transition: all 0.3s;
        border-radius: 8px;
        margin-top: 1rem;
    }
    
    .btn-submit-order:hover {
        background-color: var(--primary-hover);
        border-color: var(--primary-hover);
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(63, 81, 181, 0.3);
    }
    
    .btn-submit-order:active {
        transform: translateY(0);
    }
    
    .btn-submit-order i {
        font-size: 1.5rem;
    }

    /* Progress steps */
    .checkout-steps {
        display: flex;
        margin-bottom: 2rem;
    }
    
    .checkout-step {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
    }
    
    .checkout-step:not(:last-child):after {
        content: '';
        position: absolute;
        top: 16px;
        right: calc(-50% + 20px);
        width: calc(100% - 40px);
        height: 2px;
        background-color: var(--border-color);
        z-index: 1;
    }
    
    .checkout-step.active:not(:last-child):after {
        background-color: var(--primary-color);
    }
    
    .step-icon {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background-color: #f5f5f5;
        border: 2px solid var(--border-color);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.5rem;
        position: relative;
        z-index: 2;
    }
    
    .step-icon i {
        color: var(--text-muted);
        font-size: 1rem;
    }
    
    .checkout-step.active .step-icon {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
    }
    
    .checkout-step.active .step-icon i {
        color: white;
    }
    
    .checkout-step.completed .step-icon {
        background-color: var(--success-color);
        border-color: var(--success-color);
    }
    
    .checkout-step.completed .step-icon i {
        color: white;
    }
    
    .step-label {
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--text-muted);
        text-align: center;
    }
    
    .checkout-step.active .step-label {
        color: var(--primary-color);
        font-weight: 600;
    }
    
    .checkout-step.completed .step-label {
        color: var(--success-color);
    }

    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .checkout-card {
        animation: fadeIn 0.4s ease forwards;
    }
    
    .checkout-card:nth-child(2) {
        animation-delay: 0.1s;
    }
    
    .checkout-card:nth-child(3) {
        animation-delay: 0.2s;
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
    
    .address-toggle-section {
        margin-top: 1.5rem;
        border-top: 1px solid var(--border-color);
        padding-top: 1.5rem;
    }
    
    /* Loading indicators */
    .loading {
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 2px solid rgba(63, 81, 181, 0.3);
        border-radius: 50%;
        border-top-color: var(--primary-color);
        animation: spin 1s linear infinite;
        margin-right: 10px;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    
    /* Responsive styles */
    @media (max-width: 768px) {
        .checkout-steps {
            display: none;
        }
        
        .address-card {
            flex: 0 0 100%;
        }
        
        .add-address-card {
            flex: 0 0 100%;
        }
        
        .payment-method-card {
            padding: 0.75rem;
        }
        
        .order-item {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .order-item-total, .order-item-quantity {
            margin-left: 0;
            margin-top: 0.5rem;
        }
    }
</style>

<main class="py-5">
    <div class="container checkout-container">
        <a href="/views/user/pages/cart.php" class="d-inline-flex align-items-center mb-4 text-decoration-none text-muted">
            <i class="bx bx-arrow-back me-2"></i> Quay lại giỏ hàng
        </a>
        
        <h1 class="checkout-title">Thanh toán</h1>
        
        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bx bx-error-circle me-2"></i>
                <?php echo $errorMessage; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Tiến trình thanh toán -->
        <div class="checkout-steps mb-4">
            <div class="checkout-step completed">
                <div class="step-icon">
                    <i class="bx bx-cart"></i>
                </div>
                <div class="step-label">Giỏ hàng</div>
            </div>
            <div class="checkout-step active">
                <div class="step-icon">
                    <i class="bx bx-credit-card"></i>
                </div>
                <div class="step-label">Thanh toán</div>
            </div>
            <div class="checkout-step">
                <div class="step-icon">
                    <i class="bx bx-check-circle"></i>
                </div>
                <div class="step-label">Hoàn tất</div>
            </div>
        </div>
        
        <form method="post" id="checkout-form">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Địa chỉ giao hàng -->
                    <?php if (!empty($userAddresses)): ?>
                    <div class="checkout-card">
                        <div class="checkout-header">
                            <h5>
                                <div class="step-number">1</div>
                                <i class="bx bx-map"></i> Địa chỉ giao hàng
                            </h5>
                        </div>
                        <div class="checkout-body">
                            <div class="address-section">
                                <div class="address-list">
                                    <?php foreach ($userAddresses as $address): ?>
                                    <div class="address-card <?php echo $address['is_default'] ? 'default' : ''; ?> <?php echo ($selectedAddress && $address['address_id'] == $selectedAddress['address_id']) ? 'selected' : ''; ?>" 
                                         data-address-id="<?php echo $address['address_id']; ?>"
                                         onclick="selectAddress(this)">
                                        <div class="address-name"><?php echo htmlspecialchars($address['receiver_name']); ?></div>
                                        <div class="address-phone"><?php echo htmlspecialchars($address['receiver_phone']); ?></div>
                                        <div class="address-details">
                                            <?php echo htmlspecialchars($address['address_detail']); ?>, 
                                            <?php echo htmlspecialchars($address['ward']); ?>, 
                                            <?php echo htmlspecialchars($address['district']); ?>, 
                                            <?php echo htmlspecialchars($address['province']); ?>
                                        </div>
                                        <input type="radio" name="selected_address_id" value="<?php echo $address['address_id']; ?>" 
                                              <?php echo ($selectedAddress && $address['address_id'] == $selectedAddress['address_id']) ? 'checked' : ''; ?> class="address-card-radio">
                                    </div>
                                    <?php endforeach; ?>
                                    
                                    <a href="/views/user/pages/addresses.php" class="add-address-card">
                                        <i class="bx bx-plus-circle"></i>
                                        <div class="add-address-card-title">Thêm địa chỉ mới</div>
                                    </a>
                                </div>
                                
                                <div class="address-toggle-section">
                                    <button type="button" class="address-toggle-btn" id="toggle-address-form">
                                        <i class="bx bx-pencil"></i> Sử dụng địa chỉ khác
                                    </button>
                                </div>
                            </div>
                            
                            <div id="manual-address-form" style="display: none;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="full_name" class="form-label">Họ tên <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="phone" class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                                            <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : $user['email']; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="address" class="form-label">Địa chỉ chi tiết <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="address" name="address" value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>" placeholder="Số nhà, tên đường...">
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="city" class="form-label">Tỉnh/Thành phố <span class="text-danger">*</span></label>
                                            <select class="form-select" id="city" name="city">
                                                <option value="">Chọn tỉnh/thành phố</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="district" class="form-label">Quận/Huyện <span class="text-danger">*</span></label>
                                            <select class="form-select" id="district" name="district" disabled>
                                                <option value="">Chọn quận/huyện</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="ward" class="form-label">Phường/Xã <span class="text-danger">*</span></label>
                                            <select class="form-select" id="ward" name="ward" disabled>
                                                <option value="">Chọn phường/xã</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-check mt-3">
                                    <input class="form-check-input" type="checkbox" id="save_address" name="save_address">
                                    <label class="form-check-label" for="save_address">
                                        Lưu địa chỉ này cho lần sau
                                    </label>
                                </div>
                                
                                <button type="button" class="btn btn-outline-secondary mt-3" id="cancel-manual-address">
                                    <i class="bx bx-arrow-back"></i> Quay lại địa chỉ đã lưu
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <!-- Hiển thị form thông tin khi không có địa chỉ đã lưu -->
                    <div class="checkout-card">
                        <div class="checkout-header">
                            <h5>
                                <div class="step-number">1</div>
                                <i class="bx bx-map"></i> Thông tin giao hàng
                            </h5>
                        </div>
                        <div class="checkout-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="full_name" class="form-label">Họ tên <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : (isset($user['full_name']) ? htmlspecialchars($user['full_name']) : ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="phone" class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : (isset($user['phone']) ? htmlspecialchars($user['phone']) : ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : $user['email']; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="address" class="form-label">Địa chỉ chi tiết <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="address" name="address" value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>" placeholder="Số nhà, tên đường...">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="city" class="form-label">Tỉnh/Thành phố <span class="text-danger">*</span></label>
                                        <select class="form-select" id="city" name="city">
                                            <option value="">Chọn tỉnh/thành phố</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="district" class="form-label">Quận/Huyện <span class="text-danger">*</span></label>
                                        <select class="form-select" id="district" name="district" disabled>
                                            <option value="">Chọn quận/huyện</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="ward" class="form-label">Phường/Xã <span class="text-danger">*</span></label>
                                        <select class="form-select" id="ward" name="ward" disabled>
                                            <option value="">Chọn phường/xã</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" id="save_address" name="save_address" checked>
                                <label class="form-check-label" for="save_address">
                                    Lưu địa chỉ này cho lần sau
                                </label>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Ghi chú đơn hàng -->
                    <div class="checkout-card">
                        <div class="checkout-header">
                            <h5>
                                <i class="bx bx-note"></i> Ghi chú đơn hàng
                            </h5>
                        </div>
                        <div class="checkout-body">
                            <div class="form-group">
                                <label for="note" class="form-label">Ghi chú</label>
                                <textarea class="form-control" id="note" name="note" rows="3" placeholder="Nhập ghi chú hoặc yêu cầu đặc biệt khi giao hàng"><?php echo isset($_POST['note']) ? htmlspecialchars($_POST['note']) : ''; ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Phương thức thanh toán -->
                    <div class="checkout-card">
                        <div class="checkout-header">
                            <h5>
                                <div class="step-number">2</div>
                                <i class="bx bx-credit-card"></i> Phương thức thanh toán
                            </h5>
                        </div>
                        <div class="checkout-body">
                            <div class="payment-methods">
                                <div class="payment-method-card selected" data-payment="cod">
                                    <div class="payment-method-icon">
                                        <i class="bx bx-money text-success"></i>
                                    </div>
                                    <div class="payment-method-details">
                                        <div class="payment-method-title">Thanh toán khi nhận hàng (COD)</div>
                                        <div class="payment-method-description">Bạn chỉ phải thanh toán khi nhận được hàng</div>
                                    </div>
                                    <input type="radio" name="payment_method" value="cod" checked style="display: none;">
                                </div>
                                
                                <div class="payment-method-card" data-payment="bank_transfer">
                                    <div class="payment-method-icon">
                                        <i class="bx bx-transfer text-primary"></i>
                                    </div>
                                    <div class="payment-method-details">
                                        <div class="payment-method-title">Chuyển khoản ngân hàng</div>
                                        <div class="payment-method-description">Thanh toán qua tài khoản ngân hàng</div>
                                    </div>
                                    <input type="radio" name="payment_method" value="bank_transfer" style="display: none;">
                                </div>
                                
                                <div class="payment-method-card" data-payment="momo">
                                    <div class="payment-method-icon">
                                        <i class="bx bx-wallet text-danger"></i>
                                    </div>
                                    <div class="payment-method-details">
                                        <div class="payment-method-title">Ví MoMo</div>
                                        <div class="payment-method-description">Thanh toán qua ví điện tử MoMo</div>
                                    </div>
                                    <input type="radio" name="payment_method" value="momo" style="display: none;">
                                </div>
                                
                                <div class="payment-method-card" data-payment="vnpay">
                                    <div class="payment-method-icon">
                                        <i class="bx bx-credit-card-front text-info"></i>
                                    </div>
                                    <div class="payment-method-details">
                                        <div class="payment-method-title">Thanh toán VNPAY</div>
                                        <div class="payment-method-description">Thanh toán qua cổng VNPAY với Visa, Master, JCB...</div>
                                    </div>
                                    <input type="radio" name="payment_method" value="vnpay" style="display: none;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <!-- Tổng quan đơn hàng -->
                    <div class="checkout-card">
                        <div class="checkout-header">
                            <h5>
                                <div class="step-number">3</div>
                                <i class="bx bx-receipt"></i> Tổng quan đơn hàng
                            </h5>
                        </div>
                        <div class="checkout-body">
                            <h6 class="order-summary-title">Sản phẩm (<?php echo $cartTotalItems; ?>)</h6>
                            
                            <div class="order-items">
                                <?php foreach ($cartItems as $item): ?>
                                <div class="order-item">
                                    <div class="order-item-img">
                                        <?php if (!empty($item['image_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                        <?php else: ?>
                                            <div class="no-image">
                                                <i class="bx bx-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="order-item-details">
                                        <div class="order-item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                        <?php if (!empty($item['variant_name'])): ?>
                                            <div class="order-item-variant"><?php echo htmlspecialchars($item['variant_name']); ?></div>
                                        <?php endif; ?>
                                        <div class="order-item-price">
                                            <span class="order-current-price"><?php echo number_format($item['current_price'], 0, ',', '.'); ?>₫</span>
                                            <?php 
                                            $regularPrice = $item['variant_id'] ? $item['variant_price'] : $item['product_price'];
                                            if ($item['current_price'] < $regularPrice): 
                                            ?>
                                                <span class="order-old-price"><?php echo number_format($regularPrice, 0, ',', '.'); ?>₫</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="order-item-quantity">
                                        x<span><?php echo $item['quantity']; ?></span>
                                    </div>
                                    <div class="order-item-total">
                                        <?php echo number_format($item['total_price'], 0, ',', '.'); ?>₫
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="order-summary-row">
                                <div class="order-summary-label">Tạm tính</div>
                                <div class="order-summary-value"><?php echo number_format($cartTotal, 0, ',', '.'); ?>₫</div>
                            </div>
                            
                            <div class="order-summary-row">
                                <div class="order-summary-label">Phí vận chuyển</div>
                                <div class="order-summary-value">Miễn phí</div>
                            </div>
                            
                            <div class="order-summary-row border-top">
                                <div class="order-summary-label">Mã giảm giá</div>
                                <div class="order-summary-value">0₫</div>
                            </div>
                            
                            <div class="order-total-row">
                                <div class="order-total-label">Tổng thanh toán</div>
                                <div class="order-total-value"><?php echo number_format($cartTotal, 0, ',', '.'); ?>₫</div>
                            </div>
                            
                            <button type="submit" class="btn-submit-order">
                                <i class="bx bx-check-circle"></i> Đặt hàng
                            </button>
                            
                            <div class="mt-3 d-flex align-items-center justify-content-center text-center text-muted small">
                                <i class="bx bx-lock-alt me-1"></i> Thông tin thanh toán của bạn được bảo mật
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Xử lý chọn địa chỉ
    window.selectAddress = function(card) {
        // Bỏ chọn tất cả các địa chỉ
        document.querySelectorAll('.address-card').forEach(item => {
            item.classList.remove('selected');
        });
        
        // Chọn địa chỉ này
        card.classList.add('selected');
        
        // Chọn radio button tương ứng
        const radio = card.querySelector('input[type="radio"]');
        radio.checked = true;
        
        // Ẩn form nhập địa chỉ thủ công
        const manualAddressForm = document.getElementById('manual-address-form');
        if (manualAddressForm) {
            manualAddressForm.style.display = 'none';
        }
    };
    
    // Xử lý chọn phương thức thanh toán
    const paymentCards = document.querySelectorAll('.payment-method-card');
    paymentCards.forEach(card => {
        card.addEventListener('click', function() {
            // Bỏ chọn tất cả các phương thức
            paymentCards.forEach(c => c.classList.remove('selected'));
            
            // Chọn phương thức hiện tại
            this.classList.add('selected');
            
            // Chọn radio button tương ứng
            const radio = this.querySelector('input[type="radio"]');
            radio.checked = true;
        });
    });
    
    // Xử lý nút toggle địa chỉ mới
    const toggleAddressBtn = document.getElementById('toggle-address-form');
    const manualAddressForm = document.getElementById('manual-address-form');
    const cancelManualAddressBtn = document.getElementById('cancel-manual-address');
    
    if (toggleAddressBtn && manualAddressForm) {
        toggleAddressBtn.addEventListener('click', function() {
            manualAddressForm.style.display = 'block';
            
            // Bỏ chọn tất cả các địa chỉ đã lưu
            document.querySelectorAll('.address-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.querySelectorAll('input[name="selected_address_id"]').forEach(radio => {
                radio.checked = false;
            });
            
            // Thêm hidden input để đánh dấu sử dụng địa chỉ mới
            let useNewAddressInput = document.getElementById('use_new_address_input');
            if (!useNewAddressInput) {
                useNewAddressInput = document.createElement('input');
                useNewAddressInput.type = 'hidden';
                useNewAddressInput.name = 'use_new_address';
                useNewAddressInput.value = '1';
                useNewAddressInput.id = 'use_new_address_input';
                document.getElementById('checkout-form').appendChild(useNewAddressInput);
            }
        });
    }
    
    if (cancelManualAddressBtn && manualAddressForm) {
        cancelManualAddressBtn.addEventListener('click', function() {
            manualAddressForm.style.display = 'none';
            
            // Chọn lại địa chỉ mặc định
            const defaultAddress = document.querySelector('.address-card.default') || 
                                  document.querySelector('.address-card');
            if (defaultAddress) {
                selectAddress(defaultAddress);
            }
            
            // Xóa input use_new_address
            const useNewAddressInput = document.getElementById('use_new_address_input');
            if (useNewAddressInput) {
                useNewAddressInput.remove();
            }
        });
    }
    
    // Dữ liệu địa chỉ Việt Nam
    const cities = [
        { id: '01', name: 'Hà Nội' },
        { id: '79', name: 'TP Hồ Chí Minh' },
        { id: '48', name: 'Đà Nẵng' },
        { id: '31', name: 'Hải Phòng' },
        { id: '92', name: 'Cần Thơ' },
        { id: '02', name: 'Hà Giang' },
        { id: '04', name: 'Cao Bằng' },
        { id: '06', name: 'Bắc Kạn' },
        { id: '08', name: 'Tuyên Quang' },
        { id: '10', name: 'Lào Cai' },
        { id: '11', name: 'Điện Biên' },
        { id: '12', name: 'Lai Châu' },
        { id: '14', name: 'Sơn La' },
        { id: '15', name: 'Yên Bái' },
        { id: '17', name: 'Hòa Bình' },
        { id: '19', name: 'Thái Nguyên' },
        { id: '20', name: 'Lạng Sơn' },
        { id: '22', name: 'Quảng Ninh' },
        { id: '24', name: 'Bắc Giang' },
        { id: '25', name: 'Phú Thọ' },
        { id: '26', name: 'Vĩnh Phúc' },
        { id: '27', name: 'Bắc Ninh' },
        { id: '30', name: 'Hải Dương' },
        { id: '33', name: 'Hưng Yên' },
        { id: '34', name: 'Thái Bình' },
        { id: '35', name: 'Hà Nam' },
        { id: '36', name: 'Nam Định' },
        { id: '37', name: 'Ninh Bình' },
        { id: '38', name: 'Thanh Hóa' },
        { id: '40', name: 'Nghệ An' },
        { id: '42', name: 'Hà Tĩnh' }
    ];

    // Dữ liệu mẫu cho quận/huyện
    const districts = {
        '01': [ // Hà Nội
            { id: '001', name: 'Ba Đình' },
            { id: '002', name: 'Hoàn Kiếm' },
            { id: '003', name: 'Tây Hồ' },
            { id: '004', name: 'Long Biên' },
            { id: '005', name: 'Cầu Giấy' },
            { id: '006', name: 'Đống Đa' },
            { id: '007', name: 'Hai Bà Trưng' }
        ],
        '79': [ // TP HCM
            { id: '760', name: 'Quận 1' },
            { id: '761', name: 'Quận 12' },
            { id: '764', name: 'Gò Vấp' },
            { id: '765', name: 'Bình Thạnh' },
            { id: '766', name: 'Tân Bình' },
            { id: '767', name: 'Tân Phú' },
            { id: '768', name: 'Phú Nhuận' }
        ]
    };

    // Dữ liệu mẫu cho phường/xã
    const wards = {
        '001': [ // Ba Đình
            { id: '00001', name: 'Phúc Xá' },
            { id: '00004', name: 'Trúc Bạch' },
            { id: '00006', name: 'Vĩnh Phúc' },
            { id: '00007', name: 'Cống Vị' },
            { id: '00008', name: 'Liễu Giai' }
        ],
        '760': [ // Quận 1
            { id: '26734', name: 'Bến Nghé' },
            { id: '26737', name: 'Bến Thành' },
            { id: '26740', name: 'Cầu Kho' },
            { id: '26743', name: 'Cầu Ông Lãnh' },
            { id: '26746', name: 'Đa Kao' }
        ]
    };

    // Populate city select
    const citySelect = document.getElementById('city');
    if (citySelect) {
        cities.forEach(city => {
            const option = document.createElement('option');
            option.value = city.name;
            option.textContent = city.name;
            option.dataset.id = city.id;
            citySelect.appendChild(option);
        });

        // City change event
        citySelect.addEventListener('change', function() {
            const districtSelect = document.getElementById('district');
            const wardSelect = document.getElementById('ward');
            
            // Reset district and ward
            districtSelect.innerHTML = '<option value="">Chọn quận/huyện</option>';
            wardSelect.innerHTML = '<option value="">Chọn phường/xã</option>';
            
            const selectedOption = this.options[this.selectedIndex];
            const cityId = selectedOption ? selectedOption.dataset.id : null;
            
            if (cityId && districts[cityId]) {
                districts[cityId].forEach(district => {
                    const option = document.createElement('option');
                    option.value = district.name;
                    option.textContent = district.name;
                    option.dataset.id = district.id;
                    districtSelect.appendChild(option);
                });
                
                districtSelect.disabled = false;
            } else {
                districtSelect.disabled = true;
                wardSelect.disabled = true;
            }
        });
    }

    // District change event
    const districtSelect = document.getElementById('district');
    if (districtSelect) {
        districtSelect.addEventListener('change', function() {
            const wardSelect = document.getElementById('ward');
            
            // Reset ward
            wardSelect.innerHTML = '<option value="">Chọn phường/xã</option>';
            
            const selectedOption = this.options[this.selectedIndex];
            const districtId = selectedOption ? selectedOption.dataset.id : null;
            
            if (districtId && wards[districtId]) {
                wards[districtId].forEach(ward => {
                    const option = document.createElement('option');
                    option.value = ward.name;
                    option.textContent = ward.name;
                    option.dataset.id = ward.id;
                    wardSelect.appendChild(option);
                });
                
                wardSelect.disabled = false;
            } else {
                wardSelect.disabled = true;
            }
        });
    }

    // Form validation
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            let isValid = true;
            
            // Check if using saved address or new address
            const useNewAddress = document.getElementById('use_new_address_input');
            const selectedAddressRadio = document.querySelector('input[name="selected_address_id"]:checked');
            
            if (!useNewAddress && (!selectedAddressRadio || !selectedAddressRadio.value)) {
                // No saved address selected
                isValid = false;
                showToast('Vui lòng chọn địa chỉ giao hàng', 'error');
                e.preventDefault();
                return;
            }
            
            // Validate payment method
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
            if (!paymentMethod) {
                isValid = false;
                showToast('Vui lòng chọn phương thức thanh toán', 'error');
                
                // Scroll to payment methods section
                const paymentMethodsSection = document.querySelector('.payment-methods');
                if (paymentMethodsSection) {
                    paymentMethodsSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    paymentMethodsSection.classList.add('shake');
                    setTimeout(() => paymentMethodsSection.classList.remove('shake'), 500);
                }
                
                e.preventDefault();
                return;
            }
            
            // If using new address, validate address fields
            if (useNewAddress || document.getElementById('manual-address-form')?.style.display !== 'none' || !selectedAddressRadio) {
                // Validate fullname
                if (!validateField('full_name', 'Vui lòng nhập họ tên')) {
                    isValid = false;
                }
                
                // Validate phone
                if (!validateField('phone', 'Vui lòng nhập số điện thoại')) {
                    isValid = false;
                } else if (!validatePhone('phone')) {
                    isValid = false;
                    showFieldError('phone', 'Số điện thoại không hợp lệ (10 số)');
                }
                
                // Validate email
                if (!validateField('email', 'Vui lòng nhập email')) {
                    isValid = false;
                } else if (!validateEmail('email')) {
                    isValid = false;
                    showFieldError('email', 'Email không hợp lệ');
                }
                
                // Validate address
                if (!validateField('address', 'Vui lòng nhập địa chỉ chi tiết')) {
                    isValid = false;
                }
                
                // Validate city
                if (!validateSelect('city', 'Vui lòng chọn tỉnh/thành phố')) {
                    isValid = false;
                }
                
                // Validate district
                if (!validateSelect('district', 'Vui lòng chọn quận/huyện')) {
                    isValid = false;
                }
                
                // Validate ward
                if (!validateSelect('ward', 'Vui lòng chọn phường/xã')) {
                    isValid = false;
                }
            }
            
            if (!isValid) {
                e.preventDefault();
                
                // Scroll to first error field
                const firstError = document.querySelector('.is-invalid') || document.querySelector('.text-danger');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } else {
                // Show processing overlay
                showProcessingOverlay();
            }
        });
    }
});

// Xử lý thêm cho form khi submit
document.getElementById('checkout-form')?.addEventListener('submit', function() {
    // Thêm hidden input cho địa chỉ đã lưu nếu được chọn
    const selectedAddress = document.querySelector('.address-card.selected');
    if (selectedAddress) {
        const addressId = selectedAddress.dataset.addressId;
        
        // Kiểm tra xem đã có input use_saved_address chưa
        let savedAddressInput = document.querySelector('input[name="use_saved_address"]');
        if (!savedAddressInput) {
            savedAddressInput = document.createElement('input');
            savedAddressInput.type = 'hidden';
            savedAddressInput.name = 'use_saved_address';
            this.appendChild(savedAddressInput);
        }
        
        savedAddressInput.value = addressId;
    }
});
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>