<?php
// Đảm bảo rằng bất kỳ lỗi nào cũng trả về dạng JSON, không phải HTML
header('Content-Type: application/json');

// Tắt hiển thị lỗi trực tiếp
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Bắt lỗi PHP và trả về dạng JSON
function handleErrors($errno, $errstr, $errfile, $errline) {
    $error = [
        'status' => 'error',
        'message' => 'PHP Error: ' . $errstr,
        'details' => [
            'file' => basename($errfile),
            'line' => $errline,
            'error_type' => $errno
        ]
    ];
    
    // Ghi log lỗi
    error_log("PHP Error in orders.php: $errstr in $errfile on line $errline");
    
    // Chỉ trả về lỗi JSON cho lỗi nghiêm trọng
    if ($errno == E_ERROR || $errno == E_CORE_ERROR || $errno == E_COMPILE_ERROR || $errno == E_USER_ERROR) {
        echo json_encode($error);
        exit;
    }
    
    // Trả về true để PHP tiếp tục xử lý với lỗi không nghiêm trọng
    return true;
}

// Đăng ký handler xử lý lỗi
set_error_handler('handleErrors');

// Bắt các exception không được xử lý
set_exception_handler(function($e) {
    $error = [
        'status' => 'error',
        'message' => 'Uncaught Exception: ' . $e->getMessage(),
        'details' => [
            'file' => basename($e->getFile()),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]
    ];
    
    // Ghi log lỗi
    error_log("Uncaught Exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    
    echo json_encode($error);
    exit;
});

// Đảm bảo database.php đã được include
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    $action = $_GET['action'] ?? 'list';
    
    // Log action để dễ debug
    error_log('Debug orders.php - action: ' . $action);
    
    switch($action) {
        case 'list':
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            $dateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
            $dateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
            
            $offset = ($page - 1) * $limit;

            // Build where clause - adjusted to match your actual database schema
            $where = ["1=1"]; // Removed deleted_at check since that column doesn't exist
            $params = [];

            if ($search !== '') {
                $where[] = "(o.order_code LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR o.shipping_phone LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }

            if ($status !== '') {
                $where[] = "o.status = ?";
                $params[] = $status;
            }

            if ($dateFrom !== '') {
                $where[] = "DATE(o.created_at) >= ?";
                $params[] = $dateFrom;
            }

            if ($dateTo !== '') {
                $where[] = "DATE(o.created_at) <= ?";
                $params[] = $dateTo;
            }
            
            $whereClause = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            // Get total records
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM Orders o
                LEFT JOIN Users u ON o.user_id = u.user_id
                $whereClause
            ");
            
            try {
                $stmt->execute($params);
                $total = $stmt->fetchColumn();
            } catch (PDOException $e) {
                error_log("Database error: " . $e->getMessage());
                throw new Exception("Database error when counting orders: " . $e->getMessage());
            }

            // Get paginated data - adjusted to match your database schema
            $stmt = $pdo->prepare("
                SELECT o.order_id, 
                       o.order_code, 
                       o.user_id,
                       o.subtotal,
                       o.shipping_fee,
                       o.tax,
                       o.discount_amount,
                       o.total,
                       o.payment_method,
                       o.payment_status,
                       o.shipping_method,
                       o.status,
                       o.created_at,
                       o.updated_at,
                       CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                       COALESCE(u.email, o.shipping_email, '') as email,
                       o.shipping_name,
                       o.shipping_phone,
                       (SELECT COUNT(*) FROM Order_Items WHERE order_id = o.order_id) as items_count
                FROM Orders o
                LEFT JOIN Users u ON o.user_id = u.user_id
                $whereClause
                ORDER BY o.created_at DESC
                LIMIT ? OFFSET ?
            ");
            
            $params[] = $limit;
            $params[] = $offset;
            $stmt->execute($params);
            
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Adjust field names to match what the frontend expects
            foreach($orders as &$order) {
                $order['order_number'] = $order['order_code']; // Map order_code to order_number
                $order['total_amount'] = $order['total']; // Map total to total_amount
            }

            echo json_encode([
                'status' => 'success',
                'data' => $orders,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
            break;

        case 'detail':
            if (!isset($_GET['order_id'])) {
                throw new Exception('Order ID is required');
            }
            
            $orderId = (int)$_GET['order_id'];
            
            // Get order details - adjusted for your schema
            $stmt = $pdo->prepare("
                SELECT o.*,
                       CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                       u.email
                FROM Orders o
                LEFT JOIN Users u ON o.user_id = u.user_id
                WHERE o.order_id = ?
            ");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                throw new Exception('Order not found');
            }
            
            // Set fields frontend expects
            $order['order_number'] = $order['order_code'];
            $order['total_amount'] = $order['total'];
            $order['phone'] = $order['shipping_phone'];
            $order['discount'] = $order['discount_amount'];
            
            // Get order items
            $stmt = $pdo->prepare("
                SELECT oi.*, 
                       p.name as product_name,
                       pv.name as variant_name
                FROM Order_Items oi
                LEFT JOIN Products p ON oi.product_id = p.product_id
                LEFT JOIN Product_Variants pv ON oi.variant_id = pv.variant_id
                WHERE oi.order_id = ?
            ");
            $stmt->execute([$orderId]);
            $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // The shipping_address is TEXT in your database, so we need to handle it differently
            // For now, let's create a simple structured address from the available fields
            $order['shipping_address'] = [
                'name' => $order['shipping_name'],
                'phone' => $order['shipping_phone'],
                'address_line1' => $order['shipping_address'],
                'email' => $order['shipping_email']
            ];
            
            // Create a billing address fallback
            $order['billing_address'] = $order['shipping_address'];
            
            echo json_encode([
                'status' => 'success',
                'data' => $order
            ]);
            break;

        case 'update-status':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['order_id']) || !isset($data['status'])) {
                throw new Exception('Order ID and status are required');
            }
            
            $validStatuses = ['pending', 'processing', 'shipping', 'completed', 'cancelled'];
            if (!in_array($data['status'], $validStatuses)) {
                throw new Exception('Invalid status');
            }
            
            // Check if order exists
            $stmt = $pdo->prepare("SELECT order_id FROM Orders WHERE order_id = ?");
            $stmt->execute([$data['order_id']]);
            if (!$stmt->fetch()) {
                throw new Exception('Order not found');
            }
            
            // Update status
            $stmt = $pdo->prepare("UPDATE Orders SET status = ?, updated_at = NOW() WHERE order_id = ?");
            $stmt->execute([$data['status'], $data['order_id']]);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Order status updated successfully'
            ]);
            break;

        case 'check-connection':
            try {
                // Simple query to check DB connection
                $stmt = $pdo->query("SELECT 1");
                $stmt->fetch();
                
                // Check Orders table
                $tables = $pdo->query("SHOW TABLES LIKE 'Orders'")->fetchAll();
                if (empty($tables)) {
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'Orders table does not exist in the database.'
                    ]);
                    break;
                }
                
                // Get all columns from Orders table to see what we're working with
                $columns = $pdo->query("SHOW COLUMNS FROM Orders")->fetchAll(PDO::FETCH_COLUMN);
                
                // Count orders
                $orderCount = $pdo->query("SELECT COUNT(*) FROM Orders")->fetchColumn();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => "Database connection successful. Found {$orderCount} orders. Available columns: " . implode(", ", $columns)
                ]);
            } catch (PDOException $e) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Database connection error: ' . $e->getMessage()
                ]);
            }
            break;

        case 'summary':
            try {
                // Lấy tham số bộ lọc
                $search = $_GET['search'] ?? '';
                $status = $_GET['status'] ?? '';
                $dateFrom = $_GET['date_from'] ?? '';
                $dateTo = $_GET['date_to'] ?? '';
                
                // Tạo các câu SQL với điều kiện lọc tương tự action=list
                $conditions = [];
                $params = [];
                
                if (!empty($search)) {
                    $conditions[] = "(o.order_code LIKE :search OR u.first_name LIKE :search OR u.last_name LIKE :search OR u.email LIKE :search OR o.shipping_name LIKE :search OR o.shipping_email LIKE :search OR o.shipping_phone LIKE :search)";
                    $params[':search'] = "%$search%";
                }
                
                if (!empty($status)) {
                    $conditions[] = "o.status = :status";
                    $params[':status'] = $status;
                }
                
                if (!empty($dateFrom)) {
                    $conditions[] = "DATE(o.created_at) >= :date_from";
                    $params[':date_from'] = $dateFrom;
                }
                
                if (!empty($dateTo)) {
                    $conditions[] = "DATE(o.created_at) <= :date_to";
                    $params[':date_to'] = $dateTo;
                }
                
                $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
                
                // Thống kê đơn hàng và doanh thu theo bộ lọc
                $stmt = $pdo->prepare("
                    SELECT 
                        COUNT(o.order_id) as filtered_orders,
                        SUM(o.total) as filtered_revenue,
                        SUM(CASE WHEN o.status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                        SUM(CASE WHEN o.status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                        COUNT(DISTINCT o.order_id) as total_orders,
                        SUM(CASE WHEN o.status = 'pending' AND DATEDIFF(NOW(), o.created_at) > 1 THEN 1 ELSE 0 END) as urgent_orders
                    FROM Orders o
                    LEFT JOIN Users u ON o.user_id = u.user_id
                    $whereClause
                ");
                
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                
                $stmt->execute();
                $summary = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Trả về thông tin thống kê
                echo json_encode([
                    'status' => 'success',
                    'filtered_orders' => (int)$summary['filtered_orders'],
                    'filtered_revenue' => (float)$summary['filtered_revenue'],
                    'pending_orders' => (int)$summary['pending_orders'],
                    'completed_orders' => (int)$summary['completed_orders'],
                    'total_orders' => (int)$summary['total_orders'],
                    'urgent_orders' => (int)$summary['urgent_orders']
                ]);
            } catch (PDOException $e) {
                echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            }
            break;

        case 'bank-accounts':
            try {
                // Lấy tất cả tài khoản ngân hàng của shop
                $stmt = $pdo->prepare("
                    SELECT * FROM Shop_Bank_Accounts 
                    ORDER BY is_default DESC, created_at DESC
                ");
                $stmt->execute();
                $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'status' => 'success',
                    'data' => $accounts
                ]);
            } catch (PDOException $e) {
                throw new Exception('Lỗi khi lấy dữ liệu tài khoản ngân hàng: ' . $e->getMessage());
            }
            break;

        case 'bank-account-detail':
            if (!isset($_GET['account_id'])) {
                throw new Exception('Account ID is required');
            }
            
            $accountId = (int)$_GET['account_id'];
            
            try {
                $stmt = $pdo->prepare("SELECT * FROM Shop_Bank_Accounts WHERE account_id = ?");
                $stmt->execute([$accountId]);
                $account = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$account) {
                    throw new Exception('Tài khoản ngân hàng không tồn tại');
                }
                
                echo json_encode([
                    'status' => 'success',
                    'data' => $account
                ]);
            } catch (PDOException $e) {
                throw new Exception('Lỗi khi lấy thông tin tài khoản ngân hàng: ' . $e->getMessage());
            }
            break;

        case 'save-bank-account':
            // Kiểm tra dữ liệu đầu vào
            if (!isset($_POST['bank_name']) || !isset($_POST['account_number']) || !isset($_POST['account_holder'])) {
                throw new Exception('Vui lòng điền đầy đủ thông tin bắt buộc');
            }
            
            $accountId = isset($_POST['account_id']) ? (int)$_POST['account_id'] : 0;
            $bankName = trim($_POST['bank_name']);
            $accountNumber = trim($_POST['account_number']);
            $accountHolder = trim($_POST['account_holder']);
            $branch = isset($_POST['branch']) ? trim($_POST['branch']) : '';
            $isDefault = isset($_POST['is_default']) && $_POST['is_default'] == '1' ? 1 : 0;
            $status = isset($_POST['status']) ? trim($_POST['status']) : 'active';
            
            if (empty($bankName) || empty($accountNumber) || empty($accountHolder)) {
                throw new Exception('Vui lòng điền đầy đủ thông tin bắt buộc');
            }
            
            try {
                // Bắt đầu transaction
                $pdo->beginTransaction();
                
                // Xử lý upload QR image nếu có
                $qrImage = null;
                if (isset($_FILES['qr_image']) && $_FILES['qr_image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/qrcodes/';
                    
                    // Tạo thư mục nếu chưa tồn tại
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    $fileExtension = pathinfo($_FILES['qr_image']['name'], PATHINFO_EXTENSION);
                    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    
                    if (!in_array(strtolower($fileExtension), $allowedTypes)) {
                        throw new Exception('Chỉ chấp nhận file ảnh có định dạng JPG, JPEG, PNG, GIF hoặc WEBP');
                    }
                    
                    $newFileName = 'qrcode_' . time() . '_' . uniqid() . '.' . $fileExtension;
                    $uploadPath = $uploadDir . $newFileName;
                    $qrImage = '/uploads/qrcodes/' . $newFileName;
                    
                    // Di chuyển file tạm thời đến thư mục đích
                    if (!move_uploaded_file($_FILES['qr_image']['tmp_name'], $uploadPath)) {
                        throw new Exception('Có lỗi xảy ra khi tải lên file. Vui lòng thử lại');
                    }
                }
                
                // Nếu đặt làm mặc định, cập nhật tất cả các tài khoản khác thành không mặc định
                if ($isDefault) {
                    $stmt = $pdo->prepare("UPDATE Shop_Bank_Accounts SET is_default = 0");
                    $stmt->execute();
                }
                
                if ($accountId > 0) {
                    // Cập nhật tài khoản hiện có
                    
                    // Lấy thông tin tài khoản hiện tại để kiểm tra QR image
                    if ($qrImage === null) {
                        $stmt = $pdo->prepare("SELECT qr_image FROM Shop_Bank_Accounts WHERE account_id = ?");
                        $stmt->execute([$accountId]);
                        $currentAccount = $stmt->fetch(PDO::FETCH_ASSOC);
                        $qrImage = $currentAccount['qr_image'];
                    }
                    
                    $stmt = $pdo->prepare("
                        UPDATE Shop_Bank_Accounts
                        SET bank_name = ?, account_number = ?, account_holder = ?, 
                            branch = ?, qr_image = ?, is_default = ?, status = ?, 
                            updated_at = NOW()
                        WHERE account_id = ?
                    ");
                    
                    $stmt->execute([
                        $bankName, $accountNumber, $accountHolder, 
                        $branch, $qrImage, $isDefault, $status, 
                        $accountId
                    ]);
                    
                    $message = 'Đã cập nhật tài khoản ngân hàng thành công';
                } else {
                    // Thêm tài khoản mới
                    $stmt = $pdo->prepare("
                        INSERT INTO Shop_Bank_Accounts (
                            bank_name, account_number, account_holder, branch, 
                            qr_image, is_default, status, created_at, updated_at
                        ) VALUES (
                            ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
                        )
                    ");
                    
                    $stmt->execute([
                        $bankName, $accountNumber, $accountHolder, $branch, 
                        $qrImage, $isDefault, $status
                    ]);
                    
                    $message = 'Đã thêm tài khoản ngân hàng mới thành công';
                }
                
                // Commit transaction
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => $message
                ]);
            } catch (PDOException $e) {
                // Rollback transaction nếu có lỗi
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                
                // Xóa file đã upload nếu có lỗi
                if (isset($qrImage) && isset($uploadPath) && file_exists($uploadPath)) {
                    unlink($uploadPath);
                }
                
                throw new Exception('Lỗi khi lưu tài khoản ngân hàng: ' . $e->getMessage());
            }
            break;

        case 'delete-bank-account':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['account_id'])) {
                throw new Exception('Account ID is required');
            }
            
            $accountId = (int)$data['account_id'];
            
            try {
                // Kiểm tra xem tài khoản có tồn tại không
                $stmt = $pdo->prepare("SELECT * FROM Shop_Bank_Accounts WHERE account_id = ?");
                $stmt->execute([$accountId]);
                $account = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$account) {
                    throw new Exception('Tài khoản ngân hàng không tồn tại');
                }
                
                // Nếu là tài khoản mặc định, không cho phép xóa
                if ($account['is_default']) {
                    throw new Exception('Không thể xóa tài khoản mặc định. Vui lòng đặt một tài khoản khác làm mặc định trước khi xóa.');
                }
                
                // Xóa tài khoản
                $stmt = $pdo->prepare("DELETE FROM Shop_Bank_Accounts WHERE account_id = ?");
                $stmt->execute([$accountId]);
                
                // Xóa file QR code nếu có
                if (!empty($account['qr_image'])) {
                    $filePath = $_SERVER['DOCUMENT_ROOT'] . $account['qr_image'];
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Đã xóa tài khoản ngân hàng thành công'
                ]);
            } catch (PDOException $e) {
                throw new Exception('Lỗi khi xóa tài khoản ngân hàng: ' . $e->getMessage());
            }
            break;

        case 'set-default-bank-account':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['account_id'])) {
                throw new Exception('Account ID is required');
            }
            
            $accountId = (int)$data['account_id'];
            
            try {
                // Kiểm tra xem tài khoản có tồn tại không
                $stmt = $pdo->prepare("SELECT * FROM Shop_Bank_Accounts WHERE account_id = ?");
                $stmt->execute([$accountId]);
                $account = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$account) {
                    throw new Exception('Tài khoản ngân hàng không tồn tại');
                }
                
                // Bắt đầu transaction
                $pdo->beginTransaction();
                
                // Đặt tất cả các tài khoản thành không mặc định
                $stmt = $pdo->prepare("UPDATE Shop_Bank_Accounts SET is_default = 0");
                $stmt->execute();
                
                // Đặt tài khoản được chọn làm mặc định
                $stmt = $pdo->prepare("UPDATE Shop_Bank_Accounts SET is_default = 1 WHERE account_id = ?");
                $stmt->execute([$accountId]);
                
                // Commit transaction
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Đã đặt tài khoản ngân hàng mặc định thành công'
                ]);
            } catch (PDOException $e) {
                // Rollback transaction nếu có lỗi
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                
                throw new Exception('Lỗi khi đặt tài khoản mặc định: ' . $e->getMessage());
            }
            break;

        case 'bank-transfers':
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            $dateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
            $dateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
            
            $offset = ($page - 1) * $limit;
            
            // Build where clause
            $where = ["1=1"];
            $params = [];
            
            if ($search !== '') {
                $where[] = "(
                    o.order_code LIKE ? OR 
                    btc.bank_account LIKE ? OR 
                    CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR 
                    u.email LIKE ?
                )";
                $searchParam = "%$search%";
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }
            
            if ($status !== '') {
                $where[] = "btc.status = ?";
                $params[] = $status;
            }
            
            if ($dateFrom !== '') {
                $where[] = "DATE(btc.transfer_date) >= ?";
                $params[] = $dateFrom;
            }
            
            if ($dateTo !== '') {
                $where[] = "DATE(btc.transfer_date) <= ?";
                $params[] = $dateTo;
            }
            
            $whereClause = 'WHERE ' . implode(' AND ', $where);
            
            // Khắc phục lỗi bằng cách tạo bản sao của $params để sử dụng cho các truy vấn khác nhau
            $countParams = $params;
            
            // Get total records
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM Bank_Transfer_Confirmations btc
                JOIN Orders o ON btc.order_id = o.order_id
                JOIN Users u ON btc.user_id = u.user_id
                $whereClause
            ");
            
            $stmt->execute($countParams);
            $total = $stmt->fetchColumn();
            
            // Get paginated data - sử dụng một bản sao khác của mảng tham số
            $dataParams = $params;
            $dataParams[] = $limit;
            $dataParams[] = $offset;
            
            $stmt = $pdo->prepare("
                SELECT 
                    btc.*,
                    o.order_code,
                    o.total as order_total,
                    o.payment_status,
                    o.status as order_status,
                    CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                    u.email as customer_email,
                    u.phone as customer_phone
                FROM Bank_Transfer_Confirmations btc
                JOIN Orders o ON btc.order_id = o.order_id
                JOIN Users u ON btc.user_id = u.user_id
                $whereClause
                ORDER BY btc.created_at DESC
                LIMIT ? OFFSET ?
            ");
            
            $stmt->execute($dataParams);
            $transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Sử dụng lại bản sao của mảng tham số gốc cho truy vấn summary
            $summaryParams = $params;
            
            // Get summary data
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN btc.status = 'approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN btc.status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN btc.status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                    SUM(CASE WHEN btc.status = 'approved' THEN btc.transfer_amount ELSE 0 END) as approved_amount,
                    SUM(CASE WHEN btc.status = 'pending' THEN btc.transfer_amount ELSE 0 END) as pending_amount,
                    SUM(CASE WHEN btc.status = 'rejected' THEN btc.transfer_amount ELSE 0 END) as rejected_amount
                FROM Bank_Transfer_Confirmations btc
                JOIN Orders o ON btc.order_id = o.order_id
                JOIN Users u ON btc.user_id = u.user_id
                $whereClause
            ");
            
            $stmt->execute($summaryParams);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'status' => 'success',
                'data' => $transfers,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ],
                'summary' => $summary
            ]);
            break;

        case 'bank-transfer-detail':
            if (!isset($_GET['confirmation_id'])) {
                throw new Exception('Confirmation ID is required');
            }
            
            $confirmationId = (int)$_GET['confirmation_id'];
            
            // Get confirmation details
            $stmt = $pdo->prepare("
                SELECT 
                    btc.*,
                    o.order_code,
                    o.total as order_total,
                    o.payment_status,
                    o.status as order_status,
                    CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                    u.email as customer_email,
                    u.phone as customer_phone
                FROM Bank_Transfer_Confirmations btc
                JOIN Orders o ON btc.order_id = o.order_id
                JOIN Users u ON btc.user_id = u.user_id
                WHERE btc.confirmation_id = ?
            ");
            
            $stmt->execute([$confirmationId]);
            $confirmation = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$confirmation) {
                throw new Exception('Confirmation not found');
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => $confirmation
            ]);
            break;

        case 'update-transfer-status':
            // Get input data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['confirmation_id']) || !isset($data['status'])) {
                throw new Exception('Confirmation ID and status are required');
            }
            
            $confirmationId = (int)$data['confirmation_id'];
            $status = $data['status'];
            $adminNote = isset($data['admin_note']) ? trim($data['admin_note']) : '';
            
            // Check status validity
            if (!in_array($status, ['approved', 'rejected'])) {
                throw new Exception('Invalid status');
            }
            
            // Check if confirmation exists and get related information
            $stmt = $pdo->prepare("
                SELECT 
                    btc.*,
                    o.order_id,
                    o.payment_status,
                    o.status as order_status,
                    o.user_id
                FROM Bank_Transfer_Confirmations btc
                JOIN Orders o ON btc.order_id = o.order_id
                WHERE btc.confirmation_id = ?
            ");
            
            $stmt->execute([$confirmationId]);
            $confirmation = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$confirmation) {
                throw new Exception('Confirmation not found');
            }
            
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Update confirmation status
                $stmt = $pdo->prepare("
                    UPDATE Bank_Transfer_Confirmations
                    SET status = ?, admin_note = ?, updated_at = NOW()
                    WHERE confirmation_id = ?
                ");
                
                $stmt->execute([$status, $adminNote, $confirmationId]);
                
                // If status is approved, update order payment status and create payment transaction
                if ($status === 'approved') {
                    // Update order payment status
                    $stmt = $pdo->prepare("
                        UPDATE Orders
                        SET payment_status = 'paid', updated_at = NOW()
                        WHERE order_id = ? AND payment_status = 'pending'
                    ");
                    
                    $stmt->execute([$confirmation['order_id']]);
                    
                    // Update order status if it's pending
                    if ($confirmation['order_status'] === 'pending') {
                        $stmt = $pdo->prepare("
                            UPDATE Orders
                            SET status = 'processing', updated_at = NOW()
                            WHERE order_id = ?
                        ");
                        
                        $stmt->execute([$confirmation['order_id']]);
                    }
                    
                    // Add order history
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_History (order_id, user_id, status, note)
                        VALUES (?, ?, 'payment_confirmed', ?)
                    ");
                    
                    $stmt->execute([
                        $confirmation['order_id'],
                        isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null,
                        'Thanh toán chuyển khoản đã được xác nhận'
                    ]);
                    
                    // Create payment transaction record
                    $stmt = $pdo->prepare("
                        INSERT INTO Payment_Transactions (
                            order_id, user_id, provider, provider_transaction_id, amount, 
                            status, payment_method, bank_code, response_message, raw_response, 
                            transaction_date, created_at
                        ) VALUES (
                            ?, ?, 'bank_transfer', ?, ?, 
                            'success', 'bank_transfer', ?, ?, ?, 
                            ?, NOW()
                        )
                    ");
                    
                    $transactionInfo = [
                        'confirmation_id' => $confirmation['confirmation_id'],
                        'bank_account' => $confirmation['bank_account'],
                        'transfer_date' => $confirmation['transfer_date'],
                        'receipt_image' => $confirmation['receipt_image'],
                        'note' => $confirmation['note'],
                        'admin_note' => $adminNote
                    ];
                    
                    $stmt->execute([
                        $confirmation['order_id'],
                        $confirmation['user_id'],
                        'BT' . $confirmation['confirmation_id'],
                        $confirmation['transfer_amount'],
                        $confirmation['bank_account'],
                        'Thanh toán chuyển khoản đã được xác nhận bởi quản trị viên',
                        json_encode($transactionInfo),
                        $confirmation['transfer_date']
                    ]);
                    
                    $message = 'Đã xác nhận thanh toán chuyển khoản thành công';
                } else {
                    // If status is rejected, add order history
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_History (order_id, user_id, status, note)
                        VALUES (?, ?, 'payment_rejected', ?)
                    ");
                    
                    $stmt->execute([
                        $confirmation['order_id'],
                        isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null,
                        'Thanh toán chuyển khoản bị từ chối: ' . $adminNote
                    ]);
                    
                    $message = 'Đã từ chối xác nhận thanh toán chuyển khoản';
                }
                
                // Commit transaction
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => $message
                ]);
            } catch (Exception $e) {
                // Rollback transaction on error
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                
                throw $e;
            }
            break;

        case 'export-transfers':
            // Similar to the export in payments.php but for bank transfers
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            $dateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
            $dateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
            
            // Build where clause
            $where = ["1=1"];
            $params = [];
            
            if ($search !== '') {
                $where[] = "(
                    o.order_code LIKE ? OR 
                    btc.bank_account LIKE ? OR 
                    CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR 
                    u.email LIKE ?
                )";
                $searchParam = "%$search%";
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }
            
            if ($status !== '') {
                $where[] = "btc.status = ?";
                $params[] = $status;
            }
            
            if ($dateFrom !== '') {
                $where[] = "DATE(btc.transfer_date) >= ?";
                $params[] = $dateFrom;
            }
            
            if ($dateTo !== '') {
                $where[] = "DATE(btc.transfer_date) <= ?";
                $params[] = $dateTo;
            }
            
            $whereClause = 'WHERE ' . implode(' AND ', $where);
            
            // Get export data
            $stmt = $pdo->prepare("
                SELECT 
                    btc.confirmation_id,
                    o.order_code,
                    btc.transfer_amount,
                    btc.bank_account,
                    btc.transfer_date,
                    btc.note,
                    btc.status,
                    btc.admin_note,
                    btc.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                    u.email as customer_email,
                    u.phone as customer_phone
                FROM Bank_Transfer_Confirmations btc
                JOIN Orders o ON btc.order_id = o.order_id
                JOIN Users u ON btc.user_id = u.user_id
                $whereClause
                ORDER BY btc.created_at DESC
            ");
            
            $stmt->execute($params);
            $exportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Set headers for CSV download
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=bank_transfers_' . date('Y-m-d') . '.csv');
            
            // Create output stream
            $output = fopen('php://output', 'w');
            
            // Add BOM for UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Write header row
            fputcsv($output, [
                'ID',
                'Mã đơn hàng',
                'Số tiền chuyển',
                'Tài khoản nguồn',
                'Ngày chuyển',
                'Ghi chú KH',
                'Trạng thái',
                'Ghi chú admin',
                'Ngày tạo',
                'Khách hàng',
                'Email',
                'Số điện thoại'
            ]);
            
            // Write data rows
            foreach ($exportData as $row) {
                // Format status
                switch ($row['status']) {
                    case 'approved':
                        $status = 'Đã xác nhận';
                        break;
                    case 'pending':
                        $status = 'Chờ xác nhận';
                        break;
                    case 'rejected':
                        $status = 'Đã từ chối';
                        break;
                    default:
                        $status = $row['status'];
                }
                
                fputcsv($output, [
                    $row['confirmation_id'],
                    $row['order_code'],
                    number_format($row['transfer_amount'], 0, ',', '.'),
                    $row['bank_account'],
                    date('d/m/Y H:i:s', strtotime($row['transfer_date'])),
                    $row['note'],
                    $status,
                    $row['admin_note'],
                    date('d/m/Y H:i:s', strtotime($row['created_at'])),
                    $row['customer_name'],
                    $row['customer_email'],
                    $row['customer_phone']
                ]);
            }
            
            fclose($output);
            exit;
            break;

        case 'export':
            // Lấy tham số bộ lọc
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            $dateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
            $dateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
            
            // Build where clause
            $where = ["1=1"];
            $params = [];
            
            if ($search !== '') {
                $where[] = "(o.order_code LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR o.shipping_phone LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            
            if ($status !== '') {
                $where[] = "o.status = ?";
                $params[] = $status;
            }
            
            if ($dateFrom !== '') {
                $where[] = "DATE(o.created_at) >= ?";
                $params[] = $dateFrom;
            }
            
            if ($dateTo !== '') {
                $where[] = "DATE(o.created_at) <= ?";
                $params[] = $dateTo;
            }
            
            $whereClause = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';
            
            // Lấy dữ liệu đơn hàng để xuất
            $stmt = $pdo->prepare("
                SELECT 
                    o.order_id,
                    o.order_code as order_number,
                    CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                    COALESCE(u.email, o.shipping_email, '') as email,
                    o.shipping_phone as phone,
                    o.shipping_address,
                    o.payment_method,
                    o.payment_status,
                    o.subtotal,
                    o.shipping_fee,
                    o.tax,
                    o.discount_amount as discount,
                    o.total as total_amount,
                    o.status,
                    o.created_at,
                    o.updated_at,
                    (SELECT COUNT(*) FROM Order_Items WHERE order_id = o.order_id) as items_count
                FROM Orders o
                LEFT JOIN Users u ON o.user_id = u.user_id
                $whereClause
                ORDER BY o.created_at DESC
            ");
            
            $stmt->execute($params);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Set headers for CSV download
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=orders_export_' . date('Y-m-d') . '.csv');
            
            // Create output stream
            $output = fopen('php://output', 'w');
            
            // Add BOM for UTF-8 (hỗ trợ tiếng Việt trong Excel)
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Write header row
            fputcsv($output, [
                'Mã đơn hàng',
                'Khách hàng',
                'Email',
                'Số điện thoại',
                'Địa chỉ',
                'Ngày đặt hàng',
                'Phương thức TT',
                'Trạng thái TT',
                'Tạm tính',
                'Phí vận chuyển',
                'Thuế',
                'Giảm giá',
                'Tổng cộng',
                'Trạng thái',
                'Số lượng SP'
            ]);
            
            // Mapping trạng thái thành tiếng Việt
            $statusLabels = [
                'pending' => 'Chờ xử lý',
                'processing' => 'Đang xử lý',
                'shipping' => 'Đang giao hàng',
                'completed' => 'Hoàn thành',
                'cancelled' => 'Đã hủy',
                'refunded' => 'Hoàn tiền'
            ];
            
            $paymentStatusLabels = [
                'pending' => 'Chưa thanh toán',
                'paid' => 'Đã thanh toán',
                'failed' => 'Thanh toán thất bại',
                'refunded' => 'Đã hoàn tiền'
            ];
            
            // Write data rows
            foreach ($orders as $order) {
                // Format address
                $address = $order['shipping_address'];
                if (is_string($address) && !empty($address)) {
                    // Try to decode if it's JSON
                    $jsonAddress = @json_decode($address, true);
                    if (is_array($jsonAddress)) {
                        $formattedAddress = implode(', ', array_filter($jsonAddress));
                    } else {
                        $formattedAddress = $address;
                    }
                } else {
                    $formattedAddress = 'Không có';
                }
                
                fputcsv($output, [
                    $order['order_number'],
                    $order['customer_name'],
                    $order['email'],
                    $order['phone'],
                    $formattedAddress,
                    date('d/m/Y H:i:s', strtotime($order['created_at'])),
                    $order['payment_method'],
                    $paymentStatusLabels[$order['payment_status']] ?? $order['payment_status'],
                    number_format($order['subtotal'], 0, ',', '.'),
                    number_format($order['shipping_fee'], 0, ',', '.'),
                    number_format($order['tax'], 0, ',', '.'),
                    number_format($order['discount'], 0, ',', '.'),
                    number_format($order['total_amount'], 0, ',', '.'),
                    $statusLabels[$order['status']] ?? $order['status'],
                    $order['items_count']
                ]);
            }
            
            fclose($output);
            exit;
            break;

        case 'update-payment-status':
            updatePaymentStatus();
            break;

        case 'get-payment-methods':
            getPaymentMethods();
            break;

        case 'check-payment-status':
            checkPaymentStatus();
            break;

        case 'payment-details':
            getPaymentDetails();
            break;

        default:
            throw new Exception('Invalid action: ' . $action);
    }
} catch (Exception $e) {
    error_log('Error in orders.php: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}

// Hàm cập nhật trạng thái thanh toán
function updatePaymentStatus() {
    global $pdo;
    
    // Đảm bảo luôn trả về JSON
    header('Content-Type: application/json');
    
    try {
        // Nhận dữ liệu từ request
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['order_id']) || !isset($data['payment_status'])) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
            return;
        }
        
        $orderId = (int)$data['order_id'];
        $paymentStatus = $data['payment_status'];
        $note = isset($data['note']) ? $data['note'] : '';
        
        // Validate payment status
        $validStatuses = ['pending', 'pending_confirmation', 'paid', 'failed', 'refunded', 'partially_refunded'];
        if (!in_array($paymentStatus, $validStatuses)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid payment status']);
            return;
        }
        
        // Lấy thông tin đơn hàng hiện tại
        $stmt = $pdo->prepare("SELECT * FROM Orders WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            echo json_encode(['status' => 'error', 'message' => 'Order not found']);
            return;
        }
        
        // Lưu trạng thái thanh toán cũ để kiểm tra thay đổi
        $oldStatus = $order['payment_status'];
        
        // Cập nhật trạng thái thanh toán
        $stmt = $pdo->prepare("UPDATE Orders SET payment_status = ?, updated_at = NOW() WHERE order_id = ?");
        $stmt->execute([$paymentStatus, $orderId]);
        
        // Thêm vào lịch sử đơn hàng
        $historyNote = "Cập nhật trạng thái thanh toán từ '$oldStatus' thành '$paymentStatus'";
        if (!empty($note)) {
            $historyNote .= ": $note";
        }
        
        // Kiểm tra xem bảng Order_History có tồn tại không
        $stmt = $pdo->prepare("SHOW TABLES LIKE 'Order_History'");
        $stmt->execute();
        $tableExists = $stmt->rowCount() > 0;
        
        if ($tableExists) {
            try {
                $stmt = $pdo->prepare("INSERT INTO Order_History (order_id, user_id, status, note) 
                                    VALUES (?, ?, ?, ?)");
                                    
                $userId = isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null;
                $historyStatus = 'payment_' . $paymentStatus;
                
                $stmt->execute([
                    $orderId,
                    $userId,
                    $historyStatus,
                    $historyNote
                ]);
            } catch (PDOException $e) {
                // Ghi log lỗi nhưng không dừng quy trình
                error_log("Error inserting into Order_History: " . $e->getMessage());
            }
        }
        
        // Xử lý trường hợp đặc biệt khi thanh toán thành công
        if ($paymentStatus === 'paid' && $oldStatus !== 'paid') {
            // Cập nhật trạng thái đơn hàng nếu đang chờ xử lý
            if ($order['status'] === 'pending') {
                $stmt = $pdo->prepare("UPDATE Orders SET status = 'processing', updated_at = NOW() WHERE order_id = ?");
                $stmt->execute([$orderId]);
                
                if ($tableExists) {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO Order_History (order_id, user_id, status, note) 
                                            VALUES (?, ?, 'processing', 'Tự động cập nhật trạng thái đơn hàng sau khi thanh toán')");
                        
                        $userId = isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null;
                        
                        $stmt->execute([
                            $orderId,
                            $userId
                        ]);
                    } catch (PDOException $e) {
                        error_log("Error inserting processing status: " . $e->getMessage());
                    }
                }
            }
        }
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Payment status updated successfully',
            'data' => [
                'old_status' => $oldStatus,
                'new_status' => $paymentStatus
            ]
        ]);
    } catch (PDOException $e) {
        error_log("Database error in updatePaymentStatus: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    } catch (Exception $e) {
        error_log("General error in updatePaymentStatus: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    }
}

// Hàm lấy danh sách phương thức thanh toán
function getPaymentMethods() {
    try {
        // Danh sách phương thức thanh toán mặc định
        $paymentMethods = [
            [
                'code' => 'bank_transfer',
                'name' => 'Chuyển khoản ngân hàng',
                'description' => 'Thanh toán bằng chuyển khoản ngân hàng',
                'icon' => 'bx-bank',
                'enabled' => true
            ],
            [
                'code' => 'cod',
                'name' => 'Thanh toán khi nhận hàng (COD)',
                'description' => 'Thanh toán bằng tiền mặt khi nhận hàng',
                'icon' => 'bx-money',
                'enabled' => true
            ],
            [
                'code' => 'vnpay',
                'name' => 'Thanh toán VNPay',
                'description' => 'Thanh toán bằng VNPAY (ATM/QR/Thẻ tín dụng)',
                'icon' => 'bx-credit-card',
                'enabled' => true
            ],
            [
                'code' => 'momo',
                'name' => 'Ví MoMo',
                'description' => 'Thanh toán qua ví điện tử MoMo',
                'icon' => 'bx-wallet',
                'enabled' => true
            ]
        ];
        
        echo json_encode([
            'status' => 'success',
            'data' => $paymentMethods
        ]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// Hàm kiểm tra trạng thái thanh toán
function checkPaymentStatus() {
    global $pdo;
    
    $orderId = isset($_GET['order_id']) ? $_GET['order_id'] : null;
    
    if (!$orderId) {
        echo json_encode(['status' => 'error', 'message' => 'Missing order ID']);
        return;
    }
    
    try {
        // Kiểm tra xem đơn hàng có tồn tại không
        $stmt = $pdo->prepare("SELECT payment_status, payment_method, total FROM Orders WHERE order_id = ? OR order_code = ?");
        $stmt->execute([$orderId, $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            echo json_encode(['status' => 'error', 'message' => 'Order not found']);
            return;
        }
        
        // Kiểm tra giao dịch thanh toán gần nhất
        $stmt = $pdo->prepare("
            SELECT * FROM Payment_Transactions 
            WHERE order_id = ? 
            ORDER BY transaction_date DESC 
            LIMIT 1
        ");
        $stmt->execute([$orderId]);
        $lastTransaction = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $result = [
            'payment_status' => $order['payment_status'] ?? 'pending',
            'payment_method' => $order['payment_method'] ?? '',
            'total_amount' => $order['total'] ?? 0,
            'last_transaction' => $lastTransaction ?: null
        ];
        
        // Nếu là chuyển khoản, kiểm tra xem có xác nhận nào không
        if ($order['payment_method'] === 'bank_transfer') {
            $stmt = $pdo->prepare("
                SELECT * FROM Bank_Transfer_Confirmations 
                WHERE order_id = ? 
                ORDER BY created_at DESC 
                LIMIT 1
            ");
            $stmt->execute([$orderId]);
            $bankTransfer = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($bankTransfer) {
                $result['bank_transfer'] = $bankTransfer;
            }
        }
        
        echo json_encode([
            'status' => 'success',
            'data' => $result
        ]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getPaymentDetails() {
    global $pdo;
    
    $orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
    
    if ($orderId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid order ID']);
        return;
    }
    
    try {
        // Lấy thông tin đơn hàng
        $stmt = $pdo->prepare("SELECT o.*, 
                               CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                               u.email, u.phone
                              FROM Orders o
                              LEFT JOIN Users u ON o.user_id = u.user_id
                              WHERE o.order_id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            echo json_encode(['status' => 'error', 'message' => 'Order not found']);
            return;
        }
        
        // Lấy giao dịch thanh toán
        $stmt = $pdo->prepare("SELECT * FROM Payment_Transactions 
                              WHERE order_id = ? 
                              ORDER BY transaction_date DESC");
        $stmt->execute([$orderId]);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Lấy thông tin xác nhận chuyển khoản (nếu có)
        $bankTransfer = null;
        if ($order['payment_method'] === 'bank_transfer') {
            $stmt = $pdo->prepare("SELECT * FROM Bank_Transfer_Confirmations 
                                  WHERE order_id = ? 
                                  ORDER BY created_at DESC 
                                  LIMIT 1");
            $stmt->execute([$orderId]);
            $bankTransfer = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        // Lấy thông tin hoàn tiền (nếu có)
        $refunds = [];
        if ($order['payment_status'] === 'refunded' || $order['payment_status'] === 'partially_refunded') {
            $stmt = $pdo->prepare("SELECT r.*, CONCAT(u.first_name, ' ', u.last_name) as processed_by_name 
                                  FROM Order_Refunds r 
                                  LEFT JOIN Users u ON r.processed_by = u.user_id
                                  WHERE r.order_id = ? 
                                  ORDER BY r.processing_date DESC");
            $stmt->execute([$orderId]);
            $refunds = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        echo json_encode([
            'status' => 'success', 
            'data' => [
                'order' => $order,
                'transactions' => $transactions,
                'bankTransfer' => $bankTransfer,
                'refunds' => $refunds
            ]
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}