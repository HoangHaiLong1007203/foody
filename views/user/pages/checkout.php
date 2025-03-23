<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: /views/user/pages/login.php?redirect=checkout');
    exit;
}

// Kiểm tra giỏ hàng rỗng
if (!isset($_SESSION['cart_count']) || $_SESSION['cart_count'] <= 0) {
    header('Location: /views/user/pages/cart.php');
    exit;
}

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Lấy thông tin người dùng
    $stmt = $pdo->prepare("
        SELECT username, email, first_name, last_name, phone
        FROM Users
        WHERE user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Lấy địa chỉ mặc định của người dùng
    $stmt = $pdo->prepare("
        SELECT * 
        FROM User_Addresses
        WHERE user_id = ? AND is_default = 1
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $defaultAddress = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Lấy tất cả địa chỉ của người dùng
    $stmt = $pdo->prepare("
        SELECT * 
        FROM User_Addresses
        WHERE user_id = ?
        ORDER BY is_default DESC, created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy thông tin giỏ hàng từ session
    $cartSubtotal = isset($_SESSION['cart_subtotal']) ? $_SESSION['cart_subtotal'] : 0;
    $shippingFee = isset($_SESSION['shipping_fee']) ? $_SESSION['shipping_fee'] : 0;
    $couponDiscount = isset($_SESSION['coupon_discount']) ? $_SESSION['coupon_discount'] : 0;
    $cartTotal = isset($_SESSION['cart_total']) ? $_SESSION['cart_total'] : 0;
    $shippingMethodId = isset($_SESSION['shipping_method_id']) ? $_SESSION['shipping_method_id'] : null;
    $shippingMethodName = isset($_SESSION['shipping_method_name']) ? $_SESSION['shipping_method_name'] : '';
    
    // Lấy chi tiết sản phẩm trong giỏ hàng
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
            END as unit_price
        FROM Cart c
        JOIN Products p ON c.product_id = p.product_id
        LEFT JOIN Product_Variants pv ON c.variant_id = pv.variant_id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Xử lý đặt hàng
    $orderSuccess = false;
    $orderError = '';
    $orderId = null;
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        
        if ($action === 'create_order') {
            // Lấy dữ liệu từ form
            $shippingAddressId = isset($_POST['shipping_address_id']) ? intval($_POST['shipping_address_id']) : 0;
            $paymentMethod = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';
            $notes = isset($_POST['order_notes']) ? trim($_POST['order_notes']) : '';
            
            // Validate dữ liệu
            if ($shippingAddressId <= 0) {
                $orderError = 'Vui lòng chọn địa chỉ giao hàng';
            } elseif (empty($paymentMethod)) {
                $orderError = 'Vui lòng chọn phương thức thanh toán';
            } else {
                try {
                    // Bắt đầu transaction
                    $pdo->beginTransaction();
                    
                    // Lấy thông tin địa chỉ giao hàng
                    $stmt = $pdo->prepare("SELECT * FROM User_Addresses WHERE address_id = ? AND user_id = ?");
                    $stmt->execute([$shippingAddressId, $_SESSION['user_id']]);
                    $shippingAddress = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$shippingAddress) {
                        throw new Exception('Địa chỉ giao hàng không hợp lệ');
                    }
                    
                    // Tạo mã đơn hàng
                    $orderCode = 'WS' . date('YmdHis') . rand(100, 999);
                    
                    // Thêm vào bảng Orders
                    $stmt = $pdo->prepare("
                        INSERT INTO Orders (
                            order_code, user_id, subtotal, shipping_fee, tax, discount_amount, total,
                            coupon_code, coupon_id, payment_method, shipping_method, shipping_method_id, 
                            shipping_address, shipping_name, shipping_phone, shipping_email, shipping_note, note, status, created_at
                        ) VALUES (
                            ?, ?, ?, ?, 0, ?, ?,
                            ?, ?, ?, ?, ?,
                            ?, ?, ?, ?, ?, ?, 'pending', NOW()
                        )
                    ");
                    
                    $shippingAddressText = $shippingAddress['address_detail'] . ', ' . 
                                          $shippingAddress['ward'] . ', ' . 
                                          $shippingAddress['district'] . ', ' . 
                                          $shippingAddress['province'];
                    
                    $stmt->execute([
                        $orderCode,
                        $_SESSION['user_id'],
                        $cartSubtotal,
                        $shippingFee,
                        $couponDiscount,
                        $cartTotal,
                        isset($_SESSION['coupon_code']) ? $_SESSION['coupon_code'] : null,
                        isset($_SESSION['coupon_id']) ? $_SESSION['coupon_id'] : null,
                        $paymentMethod,
                        $shippingMethodName,
                        $shippingMethodId,
                        $shippingAddressText,
                        $shippingAddress['receiver_name'],
                        $shippingAddress['receiver_phone'],
                        $user['email'],
                        '',  // shipping note
                        $notes
                    ]);
                    
                    $orderId = $pdo->lastInsertId();
                    
                    // Thêm chi tiết đơn hàng
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_Items (
                            order_id, product_id, variant_id, product_name, variant_name, 
                            variant_attributes, sku, quantity, price, total, created_at
                        ) VALUES (
                            ?, ?, ?, ?, ?,
                            ?, ?, ?, ?, ?, NOW()
                        )
                    ");
                    
                    foreach ($cartItems as $item) {
                        $itemTotal = $item['unit_price'] * $item['quantity'];
                        $variantAttributes = null;
                        
                        // Lấy thông tin về variant attributes nếu có
                        if (!empty($item['variant_id'])) {
                            $variantStmt = $pdo->prepare("SELECT attributes, sku FROM Product_Variants WHERE variant_id = ?");
                            $variantStmt->execute([$item['variant_id']]);
                            $variantInfo = $variantStmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($variantInfo) {
                                $variantAttributes = $variantInfo['attributes'];
                                $sku = $variantInfo['sku'];
                            }
                        } else {
                            $skuStmt = $pdo->prepare("SELECT sku FROM Products WHERE product_id = ?");
                            $skuStmt->execute([$item['product_id']]);
                            $productInfo = $skuStmt->fetch(PDO::FETCH_ASSOC);
                            $sku = $productInfo ? $productInfo['sku'] : null;
                        }
                        
                        $stmt->execute([
                            $orderId,
                            $item['product_id'],
                            $item['variant_id'] ?: null,
                            $item['product_name'],
                            $item['variant_name'],
                            $variantAttributes,
                            $sku,
                            $item['quantity'],
                            $item['unit_price'],
                            $itemTotal,
                        ]);
                        
                        // Cập nhật số lượng tồn kho
                        if (!empty($item['variant_id'])) {
                            $stockStmt = $pdo->prepare("UPDATE Product_Variants SET stock = stock - ? WHERE variant_id = ?");
                            $stockStmt->execute([$item['quantity'], $item['variant_id']]);
                        } else {
                            $stockStmt = $pdo->prepare("UPDATE Products SET stock = stock - ? WHERE product_id = ?");
                            $stockStmt->execute([$item['quantity'], $item['product_id']]);
                        }
                    }
                    
                    // Cập nhật số lượng sử dụng coupon nếu có
                    if (isset($_SESSION['coupon_id']) && $_SESSION['coupon_id'] > 0) {
                        $stmt = $pdo->prepare("UPDATE Coupons SET used_count = used_count + 1 WHERE coupon_id = ?");
                        $stmt->execute([$_SESSION['coupon_id']]);
                    }
                    
                    // Thêm lịch sử đơn hàng
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_History (order_id, user_id, status, note, created_at)
                        VALUES (?, ?, 'pending', 'Đơn hàng mới được tạo', NOW())
                    ");
                    $stmt->execute([$orderId, $_SESSION['user_id']]);
                    
                    // Gửi email xác nhận đơn hàng
                    require_once __DIR__ . '/../../../utils/mail_helper.php';
                    $emailSent = sendOrderConfirmationEmail($user['email'], $orderId, $orderCode, $cartItems, $cartSubtotal, $shippingFee, $couponDiscount, $cartTotal, $shippingAddress, $paymentMethod, $shippingMethodName);
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    // Lưu order_id vào session cho thanh toán
                    $_SESSION['order_id'] = $orderId;
                    $_SESSION['order_code'] = $orderCode;
                    $_SESSION['order_total'] = $cartTotal;
                    
                    // Xóa thông tin giỏ hàng khỏi session
                    unset($_SESSION['cart_count']);
                    unset($_SESSION['cart_subtotal']);
                    unset($_SESSION['shipping_fee']);
                    unset($_SESSION['coupon_discount']);
                    unset($_SESSION['cart_total']);
                    unset($_SESSION['shipping_method_id']);
                    unset($_SESSION['shipping_method_name']);
                    unset($_SESSION['coupon_code']);
                    unset($_SESSION['coupon_id']);
                    unset($_SESSION['coupon_type']);
                    unset($_SESSION['coupon_value']);
                    
                    $orderSuccess = true;
                    
                    // Chuyển hướng đến trang thanh toán nếu là thanh toán online
                    if ($paymentMethod === 'vnpay') {
                        // Lưu thông tin đơn hàng vào session
                        $_SESSION['pending_order'] = [
                            'order_code' => $orderCode,
                            'shipping_address_id' => $shippingAddressId,
                            'shipping_address' => $shippingAddressText,
                            'shipping_name' => $shippingAddress['receiver_name'],
                            'shipping_phone' => $shippingAddress['receiver_phone'],
                            'payment_method' => $paymentMethod,
                            'shipping_method_id' => $shippingMethodId,
                            'shipping_method_name' => $shippingMethodName,
                            'notes' => $notes,
                            'created_at' => date('Y-m-d H:i:s')
                        ];
                        
                        // KHÔNG tạo đơn hàng trong DB, không xóa giỏ hàng
                        
                        require_once __DIR__ . '/../../../app/services/VnPayService.php';
                        
                        $vnpayService = new VnPayService();
                        $amount = $cartTotal;
                        $orderInfo = 'Thanh toan don hang ' . $orderCode;
                        
                        $paymentUrl = $vnpayService->createPaymentUrl($orderCode, $amount, $orderInfo);
                        
                        header('Location: ' . $paymentUrl);
                        exit;
                    } else {
                        // Đối với các phương thức thanh toán khác (COD, bank transfer...)
                        // Vẫn xóa giỏ hàng vì không cần chờ kết quả thanh toán
                        
                        // Xóa giỏ hàng
                        $stmt = $pdo->prepare("DELETE FROM Cart WHERE user_id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        
                        // Xóa thông tin giỏ hàng khỏi session
                        unset($_SESSION['cart_count']);
                        unset($_SESSION['cart_subtotal']);
                        unset($_SESSION['shipping_fee']);
                        unset($_SESSION['coupon_discount']);
                        unset($_SESSION['cart_total']);
                        unset($_SESSION['shipping_method_id']);
                        unset($_SESSION['shipping_method_name']);
                        unset($_SESSION['coupon_code']);
                        unset($_SESSION['coupon_id']);
                        unset($_SESSION['coupon_type']);
                        unset($_SESSION['coupon_value']);
                        
                        // Chuyển hướng đến trang cảm ơn
                        header('Location: /views/user/pages/order-success.php?order_id=' . $orderId);
                        exit;
                    }
                    
                } catch (Exception $e) {
                    // Rollback transaction nếu có lỗi
                    $pdo->rollBack();
                    $orderError = 'Đã xảy ra lỗi: ' . $e->getMessage();
                }
            }
        }
    }
    
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Hàm tạo URL thanh toán VNPay
function createVnPayUrl($orderCode, $amount) {
    // Thông tin cấu hình VNPay Sandbox
    $vnp_TmnCode = "YOUR_MERCHANT_CODE"; // Mã website tại VNPay
    $vnp_HashSecret = "YOUR_SECRET_KEY"; // Chuỗi bí mật
    $vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
    $vnp_Returnurl = "http://" . $_SERVER['HTTP_HOST'] . "/views/user/pages/vnpay-return.php";
    
    // Tạo tham số thanh toán
    $vnp_TxnRef = $orderCode; // Mã đơn hàng
    $vnp_OrderInfo = "Thanh toan don hang " . $orderCode; // Thông tin đơn hàng
    $vnp_OrderType = "billpayment"; // Loại hình thanh toán
    $vnp_Amount = $amount * 100; // Số tiền * 100 (VNPay tính theo đơn vị xu)
    $vnp_Locale = "vn"; // Ngôn ngữ
    $vnp_BankCode = "NCB"; // Mã ngân hàng (có thể để trống để người dùng chọn)
    $vnp_IpAddr = $_SERVER['REMOTE_ADDR']; // IP của khách hàng
    
    // Tạo mảng dữ liệu gửi đi
    $inputData = array(
        "vnp_Version" => "2.1.0",
        "vnp_TmnCode" => $vnp_TmnCode,
        "vnp_Amount" => $vnp_Amount,
        "vnp_Command" => "pay",
        "vnp_CreateDate" => date('YmdHis'),
        "vnp_CurrCode" => "VND",
        "vnp_IpAddr" => $vnp_IpAddr,
        "vnp_Locale" => $vnp_Locale,
        "vnp_OrderInfo" => $vnp_OrderInfo,
        "vnp_OrderType" => $vnp_OrderType,
        "vnp_ReturnUrl" => $vnp_Returnurl,
        "vnp_TxnRef" => $vnp_TxnRef
    );
    
    if (isset($vnp_BankCode) && $vnp_BankCode != "") {
        $inputData['vnp_BankCode'] = $vnp_BankCode;
    }
    
    // Sắp xếp theo key
    ksort($inputData);
    $query = "";
    $i = 0;
    $hashdata = "";
    
    foreach ($inputData as $key => $value) {
        if ($i == 1) {
            $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
        } else {
            $hashdata .= urlencode($key) . "=" . urlencode($value);
            $i = 1;
        }
        $query .= urlencode($key) . "=" . urlencode($value) . '&';
    }
    
    $vnp_Url = $vnp_Url . "?" . $query;
    
    // Thêm hash key vào URL
    if (isset($vnp_HashSecret)) {
        $vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
        $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
    }
    
    return $vnp_Url;
}

// Thêm hàm gửi email xác nhận đơn hàng
function sendOrderConfirmationEmail($email, $orderId, $orderCode, $cartItems, $subtotal, $shippingFee, $discount, $total, $address, $paymentMethod, $shippingMethodName) {
    // Các phương thức thanh toán hiển thị người dùng thân thiện
    $paymentMethodNames = [
        'cod' => 'Thanh toán khi nhận hàng (COD)',
        'bank_transfer' => 'Chuyển khoản ngân hàng',
        'vnpay' => 'Thanh toán qua VNPay',
        'momo' => 'Thanh toán qua MoMo'
    ];
    
    $paymentMethodDisplay = isset($paymentMethodNames[$paymentMethod]) ? $paymentMethodNames[$paymentMethod] : $paymentMethod;
    
    // Tạo bảng sản phẩm
    $productTable = '<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
        <thead>
            <tr style="background-color: #f8f9fa;">
                <th style="padding: 10px; text-align: left; border-bottom: 1px solid #dee2e6;">Sản phẩm</th>
                <th style="padding: 10px; text-align: center; border-bottom: 1px solid #dee2e6;">Số lượng</th>
                <th style="padding: 10px; text-align: right; border-bottom: 1px solid #dee2e6;">Giá</th>
                <th style="padding: 10px; text-align: right; border-bottom: 1px solid #dee2e6;">Tổng</th>
            </tr>
        </thead>
        <tbody>';
    
    foreach ($cartItems as $item) {
        $itemName = $item['product_name'];
        if (!empty($item['variant_name'])) {
            $itemName .= ' - ' . $item['variant_name'];
        }
        
        $itemTotal = $item['unit_price'] * $item['quantity'];
        
        $productTable .= '<tr>
            <td style="padding: 10px; border-bottom: 1px solid #eee;">' . htmlspecialchars($itemName) . '</td>
            <td style="padding: 10px; text-align: center; border-bottom: 1px solid #eee;">' . $item['quantity'] . '</td>
            <td style="padding: 10px; text-align: right; border-bottom: 1px solid #eee;">' . number_format($item['unit_price'], 0, ',', '.') . '₫</td>
            <td style="padding: 10px; text-align: right; border-bottom: 1px solid #eee;">' . number_format($itemTotal, 0, ',', '.') . '₫</td>
        </tr>';
    }
    
    $productTable .= '</tbody></table>';
    
    // Tạo bảng tóm tắt đơn hàng
    $orderSummary = '<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
        <tr>
            <td style="padding: 10px; text-align: left;">Tạm tính</td>
            <td style="padding: 10px; text-align: right;">' . number_format($subtotal, 0, ',', '.') . '₫</td>
        </tr>';
    
    if ($discount > 0) {
        $orderSummary .= '<tr>
            <td style="padding: 10px; text-align: left;">Giảm giá</td>
            <td style="padding: 10px; text-align: right; color: #dc3545;">-' . number_format($discount, 0, ',', '.') . '₫</td>
        </tr>';
    }
    
    $orderSummary .= '<tr>
            <td style="padding: 10px; text-align: left;">Phí vận chuyển</td>
            <td style="padding: 10px; text-align: right;">' . number_format($shippingFee, 0, ',', '.') . '₫</td>
        </tr>
        <tr style="font-weight: bold; background-color: #f8f9fa;">
            <td style="padding: 10px; text-align: left; border-top: 2px solid #dee2e6;">Tổng cộng</td>
            <td style="padding: 10px; text-align: right; border-top: 2px solid #dee2e6; color: #dc3545;">' . number_format($total, 0, ',', '.') . '₫</td>
        </tr>
    </table>';
    
    // Địa chỉ giao hàng
    $shippingAddressHtml = '<p><strong>Người nhận:</strong> ' . htmlspecialchars($address['receiver_name']) . '</p>
    <p><strong>Số điện thoại:</strong> ' . htmlspecialchars($address['receiver_phone']) . '</p>
    <p><strong>Địa chỉ:</strong> ' . htmlspecialchars($address['address_detail']) . ', ' . 
        htmlspecialchars($address['ward']) . ', ' . 
        htmlspecialchars($address['district']) . ', ' . 
        htmlspecialchars($address['province']) . '</p>';
    
    // Tạo nội dung email
    $subject = 'Xác nhận đơn hàng #' . $orderCode . ' - WebSaler';
    
    $message = '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 5px;">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2 style="color: #3f51b5; margin: 0;">Cảm ơn bạn đã đặt hàng!</h2>
            <p>Đơn hàng của bạn đã được xác nhận.</p>
        </div>
        
        <div style="margin-bottom: 20px; background-color: #f8f9fa; padding: 15px; border-radius: 5px;">
            <p style="margin: 5px 0;"><strong>Mã đơn hàng:</strong> #' . $orderCode . '</p>
            <p style="margin: 5px 0;"><strong>Ngày đặt:</strong> ' . date('d/m/Y H:i') . '</p>
            <p style="margin: 5px 0;"><strong>Phương thức thanh toán:</strong> ' . $paymentMethodDisplay . '</p>
            <p style="margin: 5px 0;"><strong>Phương thức vận chuyển:</strong> ' . $shippingMethodName . '</p>
        </div>
        
        <h3 style="margin-top: 30px; margin-bottom: 15px; color: #333;">Chi tiết đơn hàng</h3>
        ' . $productTable . '
        
        <h3 style="margin-top: 30px; margin-bottom: 15px; color: #333;">Tóm tắt thanh toán</h3>
        ' . $orderSummary . '
        
        <h3 style="margin-top: 30px; margin-bottom: 15px; color: #333;">Địa chỉ giao hàng</h3>
        <div style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
            ' . $shippingAddressHtml . '
        </div>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; color: #666; font-size: 14px;">
            <p>Nếu bạn có bất kỳ câu hỏi nào về đơn hàng, vui lòng liên hệ với chúng tôi qua email support@websaler.com hoặc gọi số (123) 456-7890.</p>
            <p>Trân trọng,<br>Đội ngũ WebSaler</p>
        </div>
    </div>';
    
    // Gửi email
    require_once __DIR__ . '/../../../utils/mail_helper.php';
    return sendEmail($email, $subject, $message);
}

// Thiết lập tiêu đề trang
$pageTitle = "Thanh toán - WebSaler";
$pageMetaDescription = "Hoàn tất đơn hàng của bạn tại WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>
<style>
    /* CSS checkout page */
    .checkout-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .checkout-title {
        font-weight: 700;
        margin-bottom: 1.5rem;
        font-size: 2rem;
        color: #333;
    }

    .checkout-section {
        background-color: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }

    .checkout-section-header {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #eaeaea;
        display: flex;
        align-items: center;
        background-color: #f8f9fa;
    }

    .checkout-section-title {
        font-weight: 600;
        margin-bottom: 0;
        font-size: 1.25rem;
    }

    .checkout-section-icon {
        margin-right: 0.75rem;
        font-size: 1.25rem;
        color: #3f51b5;
    }

    .checkout-section-body {
        padding: 1.5rem;
    }

    .checkout-block {
        margin-bottom: 1.5rem;
    }

    .checkout-block:last-child {
        margin-bottom: 0;
    }

    .checkout-block-title {
        font-weight: 600;
        font-size: 1.1rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
    }

    .checkout-block-title i {
        margin-right: 0.5rem;
        color: #3f51b5;
    }

    .address-card {
        border: 1px solid #eaeaea;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1rem;
        transition: all 0.2s ease;
        cursor: pointer;
        position: relative;
    }

    .address-card:hover {
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
    }

    .address-card.selected {
        border-color: #3f51b5;
        background-color: rgba(63, 81, 181, 0.05);
    }

    .address-card-radio {
        position: absolute;
        top: 1rem;
        right: 1rem;
    }

    .address-card-badge {
        position: absolute;
        top: -10px;
        right: 2rem;
        background-color: #4caf50;
        color: white;
        font-size: 0.75rem;
        padding: 0.15rem 0.5rem;
        border-radius: 4px;
    }

    .address-card-name {
        font-weight: 600;
        font-size: 1.1rem;
        margin-bottom: 0.5rem;
    }

    .address-card-phone {
        color: #666;
        margin-bottom: 0.5rem;
    }

    .address-card-address {
        color: #333;
        margin-bottom: 0;
    }

    .payment-method-card {
        border: 1px solid #eaeaea;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .payment-method-card:hover {
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
    }

    .payment-method-card.selected {
        border-color: #3f51b5;
        background-color: rgba(63, 81, 181, 0.05);
    }

    .payment-method-radio {
        margin-right: 1rem;
    }

    .payment-method-icon {
        width: 40px;
        height: 40px;
        margin-right: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: #3f51b5;
    }

    .payment-method-icon img {
        max-width: 100%;
        max-height: 100%;
    }

    .payment-method-content {
        flex: 1;
    }

    .payment-method-title {
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .payment-method-description {
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 0;
    }

    /* Order summary */
    .order-summary-card {
        border-radius: 10px;
        overflow: hidden;
        position: sticky;
        top: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    }

    .order-summary-header {
        background-color: #f8f9fa;
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #eaeaea;
    }

    .order-summary-title {
        font-weight: 600;
        margin-bottom: 0;
        font-size: 1.25rem;
    }

    .order-summary-body {
        padding: 1.5rem;
    }

    .order-summary-items {
        margin-bottom: 1.5rem;
        max-height: 300px;
        overflow-y: auto;
    }

    .order-item {
        display: flex;
        margin-bottom: 1rem;
        border-bottom: 1px dashed #eaeaea;
        padding-bottom: 1rem;
    }

    .order-item:last-child {
        margin-bottom: 0;
        border-bottom: none;
        padding-bottom: 0;
    }

    .order-item-image {
        width: 60px;
        height: 60px;
        border-radius: 6px;
        overflow: hidden;
        margin-right: 1rem;
        border: 1px solid #eaeaea;
    }

    .order-item-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .order-item-details {
        flex: 1;
    }

    .order-item-name {
        font-weight: 600;
        margin-bottom: 0.25rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .order-item-variant {
        color: #666;
        font-size: 0.85rem;
        margin-bottom: 0.25rem;
    }

    .order-item-price {
        color: #3f51b5;
        font-weight: 600;
    }

    .order-item-quantity {
        background-color: #f5f5f5;
        border-radius: 4px;
        padding: 0.1rem 0.5rem;
        font-size: 0.85rem;
        margin-left: 0.5rem;
    }

    .order-summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.75rem;
    }

    .order-summary-row:last-child {
        margin-bottom: 0;
    }

    .order-summary-label {
        color: #666;
    }

    .order-summary-value {
        font-weight: 600;
    }

    .order-total {
        border-top: 1px solid #eaeaea;
        margin-top: 1rem;
        padding-top: 1rem;
    }

    .order-total-label {
        font-weight: 600;
        font-size: 1.1rem;
    }

    .order-total-value {
        font-weight: 700;
        font-size: 1.25rem;
        color: #f44336;
    }

    .checkout-button {
        width: 100%;
        padding: 0.75rem 1rem;
        font-weight: 600;
        font-size: 1rem;
        margin-top: 1.5rem;
    }

    /* Form styling */
    .form-label {
        font-weight: 500;
    }

    .form-control:focus {
        box-shadow: none;
        border-color: #3f51b5;
    }

    .btn-add-address {
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 500;
    }

    .btn-add-address i {
        margin-right: 0.5rem;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .order-summary-card {
            position: relative;
            top: 0;
            margin-top: 1.5rem;
        }
    }
</style>

<main class="py-5">
    <div class="container checkout-container">
        <h1 class="checkout-title">Thanh toán</h1>
        
        <?php if (!empty($orderError)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bx bx-error-circle me-2"></i>
                <?php echo $orderError; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form method="post" id="checkout-form">
            <input type="hidden" name="action" value="create_order">
            
            <div class="row">
                <div class="col-lg-8">
                    <!-- Địa chỉ giao hàng -->
                    <div class="checkout-section">
                        <div class="checkout-section-header">
                            <i class="checkout-section-icon bx bx-map"></i>
                            <h3 class="checkout-section-title">Địa chỉ giao hàng</h3>
                        </div>
                        <div class="checkout-section-body">
                            <?php if (empty($addresses)): ?>
                                <div class="alert alert-warning">
                                    <p class="mb-0">Bạn chưa có địa chỉ giao hàng. Vui lòng thêm địa chỉ mới.</p>
                                </div>
                                <a href="/views/user/pages/addresses.php?redirect=checkout" class="btn btn-primary btn-add-address">
                                    <i class="bx bx-plus"></i> Thêm địa chỉ mới
                                </a>
                            <?php else: ?>
                                <div class="checkout-block">
                                    <div class="row">
                                        <?php foreach ($addresses as $address): ?>
                                            <div class="col-md-6 mb-3">
                                                <label class="address-card <?php echo $address['is_default'] ? 'selected' : ''; ?>" for="address_<?php echo $address['address_id']; ?>">
                                                    <input type="radio" name="shipping_address_id" id="address_<?php echo $address['address_id']; ?>" 
                                                           value="<?php echo $address['address_id']; ?>" 
                                                           class="address-card-radio" 
                                                           <?php echo $address['is_default'] ? 'checked' : ''; ?>>
                                                    
                                                    <?php if ($address['is_default']): ?>
                                                        <span class="address-card-badge">Mặc định</span>
                                                    <?php endif; ?>
                                                    <div class="address-card-name"><?php echo htmlspecialchars($address['receiver_name']); ?></div>
                                                    <div class="address-card-phone"><?php echo htmlspecialchars($address['receiver_phone']); ?></div>
                                                    <div class="address-card-address">
                                                        <?php echo htmlspecialchars($address['address_detail']); ?>,
                                                        <?php echo htmlspecialchars($address['ward']); ?>,
                                                        <?php echo htmlspecialchars($address['district']); ?>,
                                                        <?php echo htmlspecialchars($address['province']); ?>
                                                    </div>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <div class="d-flex justify-content-end mt-2">
                                        <a href="/views/user/pages/addresses.php?redirect=checkout" class="btn btn-outline-primary btn-sm btn-add-address">
                                            <i class="bx bx-plus"></i> Thêm địa chỉ mới
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Phương thức thanh toán -->
                    <div class="checkout-section">
                        <div class="checkout-section-header">
                            <i class="checkout-section-icon bx bx-credit-card"></i>
                            <h3 class="checkout-section-title">Phương thức thanh toán</h3>
                        </div>
                        <div class="checkout-section-body">
                            <div class="checkout-block">
                                <!-- COD -->
                                <label class="payment-method-card selected" for="payment_cod">
                                    <input type="radio" name="payment_method" id="payment_cod" class="payment-method-radio" value="cod" checked>
                                    <div class="payment-method-icon">
                                        <i class="bx bx-money"></i>
                                    </div>
                                    <div class="payment-method-content">
                                        <div class="payment-method-title">Thanh toán khi nhận hàng (COD)</div>
                                        <div class="payment-method-description">Bạn chỉ phải thanh toán khi nhận được hàng</div>
                                    </div>
                                </label>
                                
                                <!-- Bank Transfer -->
                                <label class="payment-method-card" for="payment_bank">
                                    <input type="radio" name="payment_method" id="payment_bank" class="payment-method-radio" value="bank_transfer">
                                    <div class="payment-method-icon">
                                        <i class="bx bx-transfer"></i>
                                    </div>
                                    <div class="payment-method-content">
                                        <div class="payment-method-title">Chuyển khoản ngân hàng</div>
                                        <div class="payment-method-description">Thanh toán qua tài khoản ngân hàng (hướng dẫn sẽ được gửi qua email)</div>
                                    </div>
                                </label>
                                
                                <!-- VNPay -->
                                <label class="payment-method-card" for="payment_vnpay">
                                    <input type="radio" name="payment_method" id="payment_vnpay" class="payment-method-radio" value="vnpay">
                                    <div class="payment-method-icon">
                                        <img src="/assets/img/payment/vnpay.png" alt="VNPay">
                                    </div>
                                    <div class="payment-method-content">
                                        <div class="payment-method-title">Thanh toán qua VNPay</div>
                                        <div class="payment-method-description">Thanh toán an toàn với thẻ ATM, Visa, Master, JCB, QR Code</div>
                                    </div>
                                </label>
                                
                                <!-- Momo -->
                                <label class="payment-method-card" for="payment_momo">
                                    <input type="radio" name="payment_method" id="payment_momo" class="payment-method-radio" value="momo">
                                    <div class="payment-method-icon">
                                        <img src="/assets/img/payment/momo.png" alt="MoMo">
                                    </div>
                                    <div class="payment-method-content">
                                        <div class="payment-method-title">Thanh toán với Ví MoMo</div>
                                        <div class="payment-method-description">Quét mã QR để thanh toán nhanh chóng</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Ghi chú đơn hàng -->
                    <div class="checkout-section">
                        <div class="checkout-section-header">
                            <i class="checkout-section-icon bx bx-note"></i>
                            <h3 class="checkout-section-title">Ghi chú đơn hàng</h3>
                        </div>
                        <div class="checkout-section-body">
                            <div class="checkout-block">
                                <textarea name="order_notes" class="form-control" rows="3" placeholder="Ghi chú về đơn hàng, ví dụ: thời gian hay chỉ dẫn địa điểm giao hàng chi tiết hơn."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <!-- Thông tin đơn hàng -->
                    <div class="order-summary-card">
                        <div class="order-summary-header">
                            <h3 class="order-summary-title">Đơn hàng của bạn</h3>
                        </div>
                        <div class="order-summary-body">
                            <!-- Danh sách sản phẩm -->
                            <div class="order-summary-items">
                                <?php foreach ($cartItems as $item): ?>
                                    <div class="order-item">
                                        <div class="order-item-image">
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
                                                <?php echo number_format($item['unit_price'], 0, ',', '.'); ?>₫
                                                <span class="order-item-quantity">x<?php echo $item['quantity']; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Tóm tắt thanh toán -->
                            <div class="order-summary-row">
                                <div class="order-summary-label">Tạm tính</div>
                                <div class="order-summary-value"><?php echo number_format($cartSubtotal, 0, ',', '.'); ?>₫</div>
                            </div>
                            
                            <?php if ($couponDiscount > 0): ?>
                                <div class="order-summary-row">
                                    <div class="order-summary-label">Giảm giá</div>
                                    <div class="order-summary-value text-danger">-<?php echo number_format($couponDiscount, 0, ',', '.'); ?>₫</div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="order-summary-row">
                                <div class="order-summary-label">Phí vận chuyển</div>
                                <div class="order-summary-value"><?php echo number_format($shippingFee, 0, ',', '.'); ?>₫</div>
                            </div>
                            
                            <div class="order-summary-row">
                                <div class="order-summary-label">Phương thức vận chuyển</div>
                                <div class="order-summary-value"><?php echo htmlspecialchars($shippingMethodName); ?></div>
                            </div>
                            
                            <div class="order-summary-row order-total">
                                <div class="order-total-label">Tổng cộng</div>
                                <div class="order-total-value"><?php echo number_format($cartTotal, 0, ',', '.'); ?>₫</div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary checkout-button">
                                <i class="bx bx-check-circle me-2"></i> Đặt hàng
                            </button>
                            
                            <div class="mt-3 text-center">
                                <p class="mb-1 text-muted small">Bằng cách đặt hàng, bạn đồng ý với</p>
                                <a href="#" class="text-decoration-none small">Điều khoản dịch vụ & Chính sách bảo mật</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</main>

<!-- Thêm trang xử lý thanh toán VNPay khi quay về  -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Xử lý chọn địa chỉ
    const addressCards = document.querySelectorAll('.address-card');
    addressCards.forEach(card => {
        card.addEventListener('click', function() {
            // Bỏ selected từ tất cả card
            addressCards.forEach(c => c.classList.remove('selected'));
            // Thêm selected vào card được chọn
            this.classList.add('selected');
            // Check radio button
            const radio = this.querySelector('input[type="radio"]');
            radio.checked = true;
        });
    });
    
    // Xử lý chọn phương thức thanh toán
    const paymentCards = document.querySelectorAll('.payment-method-card');
    paymentCards.forEach(card => {
        card.addEventListener('click', function() {
            // Bỏ selected từ tất cả card
            paymentCards.forEach(c => c.classList.remove('selected'));
            // Thêm selected vào card được chọn
            this.classList.add('selected');
            // Check radio button
            const radio = this.querySelector('input[type="radio"]');
            radio.checked = true;
            
            // Hiển thị thông tin thêm nếu cần
            const paymentMethod = radio.value;
            togglePaymentInfo(paymentMethod);
        });
    });
    
    // Hiển thị thông tin thêm theo phương thức thanh toán
    function togglePaymentInfo(method) {
        // Implement nếu cần hiển thị thêm thông tin
        // Ví dụ: hiển thị form nhập thông tin thẻ nếu phương thức là credit_card
    }
    
    // Validate form trước khi submit
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(event) {
            // Kiểm tra đã chọn địa chỉ giao hàng chưa
            const selectedAddress = document.querySelector('input[name="shipping_address_id"]:checked');
            if (!selectedAddress) {
                event.preventDefault();
                alert('Vui lòng chọn địa chỉ giao hàng');
                return false;
            }
            
            // Kiểm tra đã chọn phương thức thanh toán chưa
            const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
            if (!selectedPayment) {
                event.preventDefault();
                alert('Vui lòng chọn phương thức thanh toán');
                return false;
            }
            
            // Hiển thị confirmation trước khi đặt hàng
            if (!confirm('Bạn có chắc chắn muốn đặt hàng?')) {
                event.preventDefault();
                return false;
            }
            
            // Hiển thị loading khi đặt hàng
            showLoading();
            return true;
        });
    }
    
    // Hiển thị loading khi đặt hàng
    function showLoading() {
        // Tạo overlay loading
        const overlay = document.createElement('div');
        overlay.className = 'loading-overlay';
        overlay.innerHTML = `
            <div class="loading-spinner">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <div class="mt-3">Đang xử lý đơn hàng...</div>
            </div>
        `;
        
        // CSS cho overlay
        overlay.style.position = 'fixed';
        overlay.style.top = '0';
        overlay.style.left = '0';
        overlay.style.width = '100%';
        overlay.style.height = '100%';
        overlay.style.backgroundColor = 'rgba(0,0,0,0.5)';
        overlay.style.display = 'flex';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';
        overlay.style.zIndex = '9999';
        
        // CSS cho loading spinner container
        const spinnerContainer = overlay.querySelector('.loading-spinner');
        spinnerContainer.style.backgroundColor = 'white';
        spinnerContainer.style.padding = '30px';
        spinnerContainer.style.borderRadius = '10px';
        spinnerContainer.style.textAlign = 'center';
        spinnerContainer.style.boxShadow = '0 0 20px rgba(0,0,0,0.2)';
        
        // Thêm vào body
        document.body.appendChild(overlay);
    }
});
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>