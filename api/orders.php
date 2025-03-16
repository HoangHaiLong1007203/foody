<?php
header('Content-Type: application/json');
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    $action = $_GET['action'] ?? 'list';
    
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

        default:
            throw new Exception('Invalid action');
    }
} catch(Exception $e) {
    error_log('Error in orders.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}