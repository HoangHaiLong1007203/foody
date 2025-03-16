<?php
session_start();
// Bắt giá trị trả về từ database.php để có kết nối PDO
$conn = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

// Kiểm tra order_id
if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    echo "<div style='padding: 20px; text-align: center;'>
            <h3>Lỗi: ID đơn hàng không hợp lệ</h3>
            <p><a href='/views/admin/pages/orders/index.php'>Quay lại trang quản lý đơn hàng</a></p>
          </div>";
    exit();
}

$order_id = $_GET['order_id'];

try {
    // Lấy thông tin đơn hàng và thông tin người dùng
    $stmt = $conn->prepare("SELECT o.*, 
                             COALESCE(CONCAT(u.first_name, ' ', u.last_name), o.shipping_name) as customer_name,
                             COALESCE(u.email, o.shipping_email) as customer_email,
                             COALESCE(u.phone, o.shipping_phone) as customer_phone 
                          FROM Orders o 
                          LEFT JOIN Users u ON o.user_id = u.user_id 
                          WHERE o.order_id = :order_id");
    $stmt->bindParam(':order_id', $order_id);
    $stmt->execute();
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo "<div style='padding: 20px; text-align: center;'>
                <h3>Lỗi: Không tìm thấy đơn hàng</h3>
                <p><a href='/views/admin/pages/orders/index.php'>Quay lại trang quản lý đơn hàng</a></p>
              </div>";
        exit();
    }
    
    // Lấy các mục đơn hàng
    $stmt = $conn->prepare("SELECT oi.*, p.name as product_name 
                          FROM Order_Items oi 
                          LEFT JOIN Products p ON oi.product_id = p.product_id 
                          WHERE oi.order_id = :order_id");
    $stmt->bindParam(':order_id', $order_id);
    $stmt->execute();
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Thiết lập thông tin cửa hàng mặc định thay vì lấy từ bảng settings
    $store_info = [
        'name' => 'Shop Bán Hàng',
        'address' => '123 Đường ABC, Quận XYZ, TP HCM',
        'phone' => '0123456789',
        'email' => 'contact@example.com',
        'website' => 'www.example.com',
        'logo' => '/assets/img/logo.png',
        'tax_id' => '0123456789',
    ];
    
    // Cố gắng lấy thông tin từ settings nếu bảng tồn tại, nếu không dùng giá trị mặc định
    try {
        $settingsStmt = $conn->prepare("SELECT * FROM Settings WHERE setting_key IN ('store_name', 'store_address', 'store_phone', 'store_email', 'store_website', 'store_logo', 'store_tax_id')");
        $settingsStmt->execute();
        $settings = $settingsStmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        if ($settings) {
            $store_info = [
                'name' => $settings['store_name'] ?? $store_info['name'],
                'address' => $settings['store_address'] ?? $store_info['address'],
                'phone' => $settings['store_phone'] ?? $store_info['phone'],
                'email' => $settings['store_email'] ?? $store_info['email'],
                'website' => $settings['store_website'] ?? $store_info['website'],
                'logo' => $settings['store_logo'] ?? $store_info['logo'],
                'tax_id' => $settings['store_tax_id'] ?? $store_info['tax_id'],
            ];
        }
    } catch (PDOException $e) {
        // Bỏ qua lỗi và sử dụng thông tin mặc định
    }
    
} catch (PDOException $e) {
    echo "<div style='padding: 20px; text-align: center;'>
            <h3>Lỗi kết nối cơ sở dữ liệu: " . htmlspecialchars($e->getMessage()) . "</h3>
            <p><a href='/views/admin/pages/orders/index.php'>Quay lại trang quản lý đơn hàng</a></p>
          </div>";
    exit();
}

// Định dạng trạng thái đơn hàng
$status_text = [
    'pending' => 'Chờ xử lý',
    'processing' => 'Đang xử lý',
    'shipping' => 'Đang giao hàng',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
    'refunded' => 'Hoàn tiền'
];

// Xử lý địa chỉ giao hàng
$shipping_address = [];
if (!empty($order['shipping_address'])) {
    try {
        $shipping_address = json_decode($order['shipping_address'], true);
    } catch (Exception $e) {
        $shipping_address = [];
    }
}

// Định dạng tiền tệ
function formatCurrency($amount) {
    return number_format($amount, 0, ',', '.') . ' đ';
}

// Định dạng ngày
function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hóa đơn #<?php echo htmlspecialchars($order['order_id']); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            color: #333;
        }
        .invoice-container {
            max-width: 800px;
            margin: 20px auto;
            background-color: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        .invoice-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
        }
        .invoice-header .logo {
            max-height: 60px;
        }
        .invoice-title {
            text-align: center;
            margin: 20px 0;
            color: #2c3e50;
        }
        .invoice-title h2 {
            margin: 0;
            font-weight: 600;
        }
        .invoice-details {
            display: flex;
            justify-content: space-between;
            padding: 20px;
        }
        .invoice-details .col {
            flex: 1;
        }
        .invoice-details h4 {
            margin-top: 0;
            color: #2c3e50;
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
        }
        .invoice-items {
            padding: 20px;
        }
        .invoice-items table {
            width: 100%;
            border-collapse: collapse;
        }
        .invoice-items table th,
        .invoice-items table td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        .invoice-items table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .invoice-total {
            padding: 20px;
            display: flex;
            justify-content: flex-end;
        }
        .invoice-total table {
            width: 300px;
            border-collapse: collapse;
        }
        .invoice-total table th,
        .invoice-total table td {
            padding: 8px;
            border: none;
            text-align: left;
        }
        .invoice-total table th {
            font-weight: normal;
        }
        .invoice-total table td {
            text-align: right;
        }
        .invoice-total table tr.total th,
        .invoice-total table tr.total td {
            font-weight: bold;
            border-top: 1px solid #eee;
            font-size: 1.1em;
        }
        .invoice-footer {
            padding: 20px;
            text-align: center;
            font-size: 0.9em;
            color: #777;
            border-top: 1px solid #eee;
        }
        .invoice-action {
            text-align: center;
            margin: 20px;
        }
        .invoice-action button {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 16px;
            cursor: pointer;
            border-radius: 4px;
            margin: 0 5px;
        }
        .invoice-action button:hover {
            background-color: #2980b9;
        }
        @media print {
            body {
                background-color: #fff;
            }
            .invoice-container {
                box-shadow: none;
                margin: 0;
            }
            .invoice-action {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="invoice-header">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3><?php echo htmlspecialchars($store_info['name']); ?></h3>
                    <p><?php echo htmlspecialchars($store_info['address']); ?></p>
                    <p>SĐT: <?php echo htmlspecialchars($store_info['phone']); ?></p>
                    <p>Email: <?php echo htmlspecialchars($store_info['email']); ?></p>
                </div>
                <div style="text-align: right;">
                    <h2>HÓA ĐƠN</h2>
                    <p>Số: #<?php echo htmlspecialchars($order['order_id']); ?></p>
                    <p>Ngày: <?php echo formatDate($order['created_at']); ?></p>
                    <p>Trạng thái: <?php echo $status_text[$order['status']] ?? $order['status']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="invoice-details">
            <div class="col">
                <h4>Thông tin khách hàng</h4>
                <p><strong>Khách hàng:</strong> <?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email'] ?? 'N/A'); ?></p>
                <p><strong>Điện thoại:</strong> <?php echo htmlspecialchars($order['customer_phone'] ?? 'N/A'); ?></p>
            </div>
            <div class="col">
                <h4>Thông tin giao hàng</h4>
                <p><strong>Người nhận:</strong> <?php echo htmlspecialchars($shipping_address['name'] ?? $order['shipping_name'] ?? 'N/A'); ?></p>
                <p><strong>Địa chỉ:</strong> 
                    <?php 
                        $address_parts = [];
                        if (!empty($shipping_address['address_line1'])) $address_parts[] = $shipping_address['address_line1'];
                        if (!empty($shipping_address['address_line2'])) $address_parts[] = $shipping_address['address_line2'];
                        if (!empty($shipping_address['city'])) $address_parts[] = $shipping_address['city'];
                        echo htmlspecialchars(implode(', ', $address_parts) ?: ($order['shipping_address'] ?? 'N/A')); 
                    ?>
                </p>
                <p><strong>Điện thoại:</strong> <?php echo htmlspecialchars($shipping_address['phone'] ?? $order['shipping_phone'] ?? 'N/A'); ?></p>
            </div>
        </div>
        
        <div class="invoice-items">
            <h4>Danh sách sản phẩm</h4>
            <table>
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Sản phẩm</th>
                        <th>Đơn giá</th>
                        <th>Số lượng</th>
                        <th>Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach($order_items as $item): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td><?php echo htmlspecialchars($item['product_name'] ?? $item['name'] ?? 'Sản phẩm #'.$item['product_id']); ?></td>
                        <td><?php echo formatCurrency($item['price']); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><?php echo formatCurrency($item['price'] * $item['quantity']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="invoice-total">
            <table>
                <tr>
                    <th>Tạm tính:</th>
                    <td><?php echo formatCurrency($order['subtotal'] ?? array_sum(array_map(function($item) { return $item['price'] * $item['quantity']; }, $order_items))); ?></td>
                </tr>
                <tr>
                    <th>Phí vận chuyển:</th>
                    <td><?php echo formatCurrency($order['shipping_fee'] ?? 0); ?></td>
                </tr>
                <tr>
                    <th>Giảm giá:</th>
                    <td><?php echo formatCurrency($order['discount_amount'] ?? 0); ?></td>
                </tr>
                <tr>
                    <th>Thuế VAT:</th>
                    <td><?php echo formatCurrency($order['tax'] ?? 0); ?></td>
                </tr>
                <tr class="total">
                    <th>Tổng cộng:</th>
                    <td><?php echo formatCurrency($order['total'] ?? 0); ?></td>
                </tr>
            </table>
        </div>
        
        <div class="invoice-footer">
            <p>Cảm ơn quý khách đã mua hàng tại <?php echo htmlspecialchars($store_info['name']); ?>!</p>
            <p>Mọi thắc mắc xin vui lòng liên hệ: <?php echo htmlspecialchars($store_info['phone']); ?> hoặc <?php echo htmlspecialchars($store_info['email']); ?></p>
        </div>
    </div>
    
    <div class="invoice-action">
        <button onclick="window.print()">In hóa đơn</button>
        <button onclick="window.location.href='/views/admin/pages/orders/index.php'">Quay lại</button>
    </div>
</body>
</html> 