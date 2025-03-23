<?php
header('Content-Type: application/json');
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Thêm hàm debug này vào đầu file
function debugQuery($query, $params) {
    // Thay thế ? bằng giá trị tham số để xem câu truy vấn hoàn chỉnh
    $i = 0;
    $fullQuery = preg_replace_callback('/\?/', function($matches) use ($params, &$i) {
        $value = $params[$i++] ?? 'NULL';
        if (is_string($value)) {
            return "'" . addslashes($value) . "'";
        } elseif (is_null($value)) {
            return 'NULL';
        } elseif (is_bool($value)) {
            return $value ? '1' : '0';
        }
        return $value;
    }, $query);
    
    error_log('Debug SQL: ' . $fullQuery);
    error_log('Params count: ' . count($params));
}

try {
    $action = $_GET['action'] ?? 'list';
    
    // Kiểm tra lỗi
    error_log('Debug payments.php - action: ' . $action);
    
    switch($action) {
        case 'list':
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            $paymentMethod = isset($_GET['payment_method']) ? trim($_GET['payment_method']) : '';
            $dateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
            $dateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
            
            $offset = ($page - 1) * $limit;
            
            // Build where clause
            $where = ["1=1"];
            $params = [];
            
            if ($search !== '') {
                $where[] = "(
                    pt.provider_transaction_id LIKE ? OR 
                    o.order_code LIKE ? OR 
                    CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR 
                    u.email LIKE ? OR 
                    pt.bank_code LIKE ?
                )";
                $searchParam = "%$search%";
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }
            
            if ($status !== '') {
                $where[] = "pt.status = ?";
                $params[] = $status;
            }
            
            if ($paymentMethod !== '') {
                $where[] = "pt.provider = ?";
                $params[] = $paymentMethod;
            }
            
            if ($dateFrom !== '') {
                $where[] = "DATE(pt.transaction_date) >= ?";
                $params[] = $dateFrom;
            }
            
            if ($dateTo !== '') {
                $where[] = "DATE(pt.transaction_date) <= ?";
                $params[] = $dateTo;
            }
            
            $whereClause = 'WHERE ' . implode(' AND ', $where);
            
            // DEBUG: Ghi log các tham số để kiểm tra
            error_log('Debug - where clause: ' . json_encode($where));
            error_log('Debug - params for count query: ' . json_encode($params));
            
            // Tạo bản sao của mảng tham số cho mỗi truy vấn
            $countParams = $params;
            
            // Get total records
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                LEFT JOIN Users u ON pt.user_id = u.user_id
                $whereClause
            ");
            
            $stmt->execute($countParams);
            $total = $stmt->fetchColumn();
            
            // DEBUG: Ghi log số lượng tham số cho truy vấn paginated
            error_log('Debug - params count for paginated query: ' . (count($params) + 2)); // +2 for LIMIT and OFFSET
            
            // Tạo bản sao mới cho truy vấn lấy dữ liệu phân trang
            $dataParams = $params;
            // Thêm tham số LIMIT và OFFSET
            $dataParams[] = $limit;
            $dataParams[] = $offset;
            
            // Get paginated data
            $stmt = $pdo->prepare("
                SELECT 
                    pt.*,
                    o.order_code,
                    o.status as order_status,
                    o.total as order_total,
                    CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                    u.email as customer_email,
                    u.phone as customer_phone
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                LEFT JOIN Users u ON pt.user_id = u.user_id
                $whereClause
                ORDER BY pt.transaction_date DESC
                LIMIT ? OFFSET ?
            ");
            
            error_log('Debug - dataParams: ' . json_encode($dataParams));
            $stmt->execute($dataParams);
            
            $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Tạo bản sao mới cho truy vấn summary
            $summaryParams = $params;
            
            // Get summary data
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_count,
                    SUM(CASE WHEN pt.status = 'success' THEN 1 ELSE 0 END) as success_count,
                    SUM(CASE WHEN pt.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN pt.status = 'failed' THEN 1 ELSE 0 END) as failed_count,
                    SUM(CASE WHEN pt.status = 'refunded' THEN 1 ELSE 0 END) as refunded_count,
                    SUM(CASE WHEN pt.status = 'success' THEN pt.amount ELSE 0 END) as success_amount,
                    SUM(CASE WHEN pt.status = 'pending' THEN pt.amount ELSE 0 END) as pending_amount,
                    SUM(CASE WHEN pt.status = 'refunded' THEN pt.amount ELSE 0 END) as refunded_amount
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                LEFT JOIN Users u ON pt.user_id = u.user_id
                $whereClause
            ");
            
            $stmt->execute($summaryParams);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'status' => 'success',
                'data' => $payments,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ],
                'summary' => $summary
            ]);
            break;
            
        case 'detail':
            if (!isset($_GET['transaction_id'])) {
                throw new Exception('Transaction ID is required');
            }
            
            $transactionId = (int)$_GET['transaction_id'];
            
            // Get payment transaction details
            $stmt = $pdo->prepare("
                SELECT 
                    pt.*,
                    o.order_code,
                    o.status as order_status,
                    o.total as order_total,
                    o.payment_status,
                    CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                    u.email as customer_email,
                    u.phone as customer_phone
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                LEFT JOIN Users u ON pt.user_id = u.user_id
                WHERE pt.transaction_id = ?
            ");
            
            $stmt->execute([$transactionId]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
                throw new Exception('Transaction not found');
            }
            
            // For bank transfers, get additional data from Bank_Transfer_Confirmations
            if ($transaction['provider'] === 'bank_transfer') {
                $stmt = $pdo->prepare("
                    SELECT *
                    FROM Bank_Transfer_Confirmations
                    WHERE order_id = ? AND status = 'approved'
                    ORDER BY created_at DESC
                    LIMIT 1
                ");
                
                $stmt->execute([$transaction['order_id']]);
                $bankTransferData = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($bankTransferData) {
                    $transaction['bank_transfer_data'] = $bankTransferData;
                }
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => $transaction
            ]);
            break;
            
        case 'update-status':
            // Get input data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['transaction_id']) || !isset($data['status'])) {
                throw new Exception('Transaction ID and status are required');
            }
            
            $transactionId = (int)$data['transaction_id'];
            $status = $data['status'];
            $adminNote = isset($data['admin_note']) ? trim($data['admin_note']) : '';
            
            // Check if status is valid
            $validStatuses = ['success', 'pending', 'failed', 'refunded'];
            if (!in_array($status, $validStatuses)) {
                throw new Exception('Invalid status');
            }
            
            // Check if transaction exists
            $stmt = $pdo->prepare("
                SELECT pt.*, o.order_id, o.payment_status, o.status as order_status
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                WHERE pt.transaction_id = ?
            ");
            
            $stmt->execute([$transactionId]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
                throw new Exception('Transaction not found');
            }
            
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Update payment transaction status
                $stmt = $pdo->prepare("
                    UPDATE Payment_Transactions
                    SET status = ?, response_message = CONCAT(IFNULL(response_message, ''), '\nAdmin note: ', ?)
                    WHERE transaction_id = ?
                ");
                
                $stmt->execute([$status, $adminNote, $transactionId]);
                
                // If status is 'success', update order payment status if needed
                if ($status === 'success' && $transaction['order_id'] && $transaction['payment_status'] !== 'paid') {
                    $stmt = $pdo->prepare("
                        UPDATE Orders
                        SET payment_status = 'paid', updated_at = NOW()
                        WHERE order_id = ?
                    ");
                    
                    $stmt->execute([$transaction['order_id']]);
                    
                    // Update order status to processing if it's pending
                    if ($transaction['order_status'] === 'pending') {
                        $stmt = $pdo->prepare("
                            UPDATE Orders
                            SET status = 'processing', updated_at = NOW()
                            WHERE order_id = ? AND status = 'pending'
                        ");
                        
                        $stmt->execute([$transaction['order_id']]);
                    }
                    
                    // Add order history
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_History (order_id, user_id, status, note)
                        VALUES (?, ?, 'payment_confirmed', ?)
                    ");
                    
                    $stmt->execute([
                        $transaction['order_id'],
                        isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null,
                        'Thanh toán đã được xác nhận bởi quản trị viên'
                    ]);
                }
                // If status is 'failed', update order payment status if needed
                else if ($status === 'failed' && $transaction['order_id'] && $transaction['payment_status'] === 'pending') {
                    $stmt = $pdo->prepare("
                        UPDATE Orders
                        SET payment_status = 'failed', updated_at = NOW()
                        WHERE order_id = ?
                    ");
                    
                    $stmt->execute([$transaction['order_id']]);
                    
                    // Add order history
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_History (order_id, user_id, status, note)
                        VALUES (?, ?, 'payment_failed', ?)
                    ");
                    
                    $stmt->execute([
                        $transaction['order_id'],
                        isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null,
                        'Thanh toán thất bại: ' . $adminNote
                    ]);
                }
                // If status is 'refunded', update order payment status
                else if ($status === 'refunded' && $transaction['order_id']) {
                    $stmt = $pdo->prepare("
                        UPDATE Orders
                        SET payment_status = 'refunded', updated_at = NOW()
                        WHERE order_id = ?
                    ");
                    
                    $stmt->execute([$transaction['order_id']]);
                    
                    // Add order history
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_History (order_id, user_id, status, note)
                        VALUES (?, ?, 'payment_refunded', ?)
                    ");
                    
                    $stmt->execute([
                        $transaction['order_id'],
                        isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null,
                        'Thanh toán đã hoàn tiền: ' . $adminNote
                    ]);
                }
                
                // Commit the transaction
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Payment status updated successfully'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;
            
        case 'approve-payment':
            // Get input data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['transaction_id'])) {
                throw new Exception('Transaction ID is required');
            }
            
            $transactionId = (int)$data['transaction_id'];
            
            // Check if transaction exists
            $stmt = $pdo->prepare("
                SELECT pt.*, o.order_id, o.payment_status, o.status as order_status
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                WHERE pt.transaction_id = ?
            ");
            
            $stmt->execute([$transactionId]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
                throw new Exception('Transaction not found');
            }
            
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Update payment transaction status
                $stmt = $pdo->prepare("
                    UPDATE Payment_Transactions
                    SET status = 'success', response_message = CONCAT(IFNULL(response_message, ''), '\nApproved by admin')
                    WHERE transaction_id = ?
                ");
                
                $stmt->execute([$transactionId]);
                
                // Update order payment status if needed
                if ($transaction['order_id'] && $transaction['payment_status'] !== 'paid') {
                    $stmt = $pdo->prepare("
                        UPDATE Orders
                        SET payment_status = 'paid', updated_at = NOW()
                        WHERE order_id = ?
                    ");
                    
                    $stmt->execute([$transaction['order_id']]);
                    
                    // Update order status to processing if it's pending
                    if ($transaction['order_status'] === 'pending') {
                        $stmt = $pdo->prepare("
                            UPDATE Orders
                            SET status = 'processing', updated_at = NOW()
                            WHERE order_id = ? AND status = 'pending'
                        ");
                        
                        $stmt->execute([$transaction['order_id']]);
                    }
                    
                    // Add order history
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_History (order_id, user_id, status, note)
                        VALUES (?, ?, 'payment_confirmed', 'Thanh toán đã được xác nhận bởi quản trị viên')
                    ");
                    
                    $stmt->execute([
                        $transaction['order_id'],
                        isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null
                    ]);
                }
                
                // Commit the transaction
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Payment approved successfully'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;
            
        case 'reject-payment':
            // Get input data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['transaction_id'])) {
                throw new Exception('Transaction ID is required');
            }
            
            $transactionId = (int)$data['transaction_id'];
            $reason = isset($data['reason']) ? trim($data['reason']) : 'Rejected by admin';
            
            // Check if transaction exists
            $stmt = $pdo->prepare("
                SELECT pt.*, o.order_id, o.payment_status, o.status as order_status
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                WHERE pt.transaction_id = ?
            ");
            
            $stmt->execute([$transactionId]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
                throw new Exception('Transaction not found');
            }
            
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Update payment transaction status
                $stmt = $pdo->prepare("
                    UPDATE Payment_Transactions
                    SET status = 'failed', response_message = CONCAT(IFNULL(response_message, ''), '\nRejected by admin: ', ?)
                    WHERE transaction_id = ?
                ");
                
                $stmt->execute([$reason, $transactionId]);
                
                // Update order payment status if needed
                if ($transaction['order_id'] && $transaction['payment_status'] === 'pending') {
                    $stmt = $pdo->prepare("
                        UPDATE Orders
                        SET payment_status = 'failed', updated_at = NOW()
                        WHERE order_id = ?
                    ");
                    
                    $stmt->execute([$transaction['order_id']]);
                    
                    // Add order history
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_History (order_id, user_id, status, note)
                        VALUES (?, ?, 'payment_failed', ?)
                    ");
                    
                    $stmt->execute([
                        $transaction['order_id'],
                        isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null,
                        'Thanh toán bị từ chối: ' . $reason
                    ]);
                }
                
                // Commit the transaction
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Payment rejected successfully'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;
            
        case 'refund-payment':
            // Get input data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['transaction_id'])) {
                throw new Exception('Transaction ID is required');
            }
            
            $transactionId = (int)$data['transaction_id'];
            $reason = isset($data['reason']) ? trim($data['reason']) : 'Refunded by admin';
            
            // Check if transaction exists
            $stmt = $pdo->prepare("
                SELECT pt.*, o.order_id, o.payment_status, o.status as order_status
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                WHERE pt.transaction_id = ?
            ");
            
            $stmt->execute([$transactionId]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
                throw new Exception('Transaction not found');
            }
            
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Update payment transaction status
                $stmt = $pdo->prepare("
                    UPDATE Payment_Transactions
                    SET status = 'refunded', response_message = CONCAT(IFNULL(response_message, ''), '\nRefunded by admin: ', ?)
                    WHERE transaction_id = ?
                ");
                
                $stmt->execute([$reason, $transactionId]);
                
                // Update order payment status
                if ($transaction['order_id']) {
                    $stmt = $pdo->prepare("
                        UPDATE Orders
                        SET payment_status = 'refunded', updated_at = NOW()
                        WHERE order_id = ?
                    ");
                    
                    $stmt->execute([$transaction['order_id']]);
                    
                    // Add order history
                    $stmt = $pdo->prepare("
                        INSERT INTO Order_History (order_id, user_id, status, note)
                        VALUES (?, ?, 'payment_refunded', ?)
                    ");
                    
                    $stmt->execute([
                        $transaction['order_id'],
                        isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null,
                        'Thanh toán đã hoàn tiền: ' . $reason
                    ]);
                }
                
                // Commit the transaction
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Payment marked as refunded successfully'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;
            
        case 'export':
            // Implement export to Excel functionality
            // This would normally use a library like PhpSpreadsheet, but for simplicity, we'll create a CSV file
            
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            $paymentMethod = isset($_GET['payment_method']) ? trim($_GET['payment_method']) : '';
            $dateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
            $dateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
            
            // Build where clause
            $where = ["1=1"];
            $params = [];
            
            if ($search !== '') {
                $where[] = "(
                    pt.provider_transaction_id LIKE ? OR 
                    o.order_code LIKE ? OR 
                    CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR 
                    u.email LIKE ? OR 
                    pt.bank_code LIKE ?
                )";
                $searchParam = "%$search%";
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }
            
            if ($status !== '') {
                $where[] = "pt.status = ?";
                $params[] = $status;
            }
            
            if ($paymentMethod !== '') {
                $where[] = "pt.provider = ?";
                $params[] = $paymentMethod;
            }
            
            if ($dateFrom !== '') {
                $where[] = "DATE(pt.transaction_date) >= ?";
                $params[] = $dateFrom;
            }
            
            if ($dateTo !== '') {
                $where[] = "DATE(pt.transaction_date) <= ?";
                $params[] = $dateTo;
            }
            
            $whereClause = 'WHERE ' . implode(' AND ', $where);
            
            // Get export data
            $stmt = $pdo->prepare("
                SELECT 
                    pt.transaction_id,
                    pt.provider_transaction_id,
                    o.order_code,
                    pt.provider,
                    pt.payment_method,
                    pt.bank_code,
                    pt.amount,
                    pt.status,
                    pt.transaction_date,
                    CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                    u.email as customer_email,
                    u.phone as customer_phone
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                LEFT JOIN Users u ON pt.user_id = u.user_id
                $whereClause
                ORDER BY pt.transaction_date DESC
            ");
            
            $stmt->execute($params);
            $exportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Set headers for CSV download
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=payment_transactions_' . date('Y-m-d') . '.csv');
            
            // Create output stream
            $output = fopen('php://output', 'w');
            
            // Add BOM (Byte Order Mark) for UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Write header row
            fputcsv($output, [
                'ID',
                'Mã giao dịch',
                'Mã đơn hàng',
                'Phương thức',
                'Cổng thanh toán',
                'Ngân hàng',
                'Số tiền',
                'Trạng thái',
                'Ngày giao dịch',
                'Khách hàng',
                'Email',
                'Số điện thoại'
            ]);
            
            // Write data rows
            foreach ($exportData as $row) {
                // Format status
                switch ($row['status']) {
                    case 'success':
                        $status = 'Thành công';
                        break;
                    case 'pending':
                        $status = 'Chờ xác nhận';
                        break;
                    case 'failed':
                        $status = 'Thất bại';
                        break;
                    case 'refunded':
                        $status = 'Đã hoàn tiền';
                        break;
                    default:
                        $status = $row['status'];
                }
                
                // Format payment method
                switch ($row['provider']) {
                    case 'vnpay':
                        $provider = 'VNPay';
                        break;
                    case 'momo':
                        $provider = 'MoMo';
                        break;
                    case 'bank_transfer':
                        $provider = 'Chuyển khoản';
                        break;
                    case 'cod':
                        $provider = 'Tiền mặt (COD)';
                        break;
                    default:
                        $provider = $row['provider'];
                }
                
                fputcsv($output, [
                    $row['transaction_id'],
                    $row['provider_transaction_id'],
                    $row['order_code'],
                    $provider,
                    $row['payment_method'],
                    $row['bank_code'],
                    number_format($row['amount'], 0, ',', '.'),
                    $status,
                    date('d/m/Y H:i:s', strtotime($row['transaction_date'])),
                    $row['customer_name'],
                    $row['customer_email'],
                    $row['customer_phone']
                ]);
            }
            
            fclose($output);
            exit;
            break;
            
        case 'refund-detail':
            $refundId = isset($_GET['refund_id']) ? intval($_GET['refund_id']) : 0;
            
            if (!$refundId) {
                throw new Exception('Refund ID is required');
            }
            
            $query = "
                SELECT r.*, 
                       o.order_code, 
                       o.total as order_total, 
                       o.status as order_status,
                       o.payment_method,
                       o.cancel_reason,
                       CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                       u.email as customer_email,
                       u.phone as customer_phone,
                       pa.username as processed_by_name
                FROM Order_Refunds r
                LEFT JOIN Orders o ON r.order_id = o.order_id
                LEFT JOIN Users u ON r.user_id = u.user_id
                LEFT JOIN Users pa ON r.processed_by = pa.user_id
                WHERE r.refund_id = ?
            ";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([$refundId]);
            $refund = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$refund) {
                throw new Exception('Refund request not found');
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => $refund
            ]);
            break;
            
        case 'refund-history':
            $refundId = isset($_GET['refund_id']) ? intval($_GET['refund_id']) : 0;
            
            if (!$refundId) {
                throw new Exception('Refund ID is required');
            }
            
            $query = "
                SELECT rh.*, u.username as user_name
                FROM Refund_History rh
                LEFT JOIN Users u ON rh.user_id = u.user_id
                WHERE rh.refund_id = ?
                ORDER BY rh.created_at DESC
            ";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([$refundId]);
            $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'status' => 'success',
                'data' => $history
            ]);
            break;
            
        case 'refund-processors':
            $query = "
                SELECT DISTINCT u.user_id, u.username
                FROM Order_Refunds r
                JOIN Users u ON r.processed_by = u.user_id
                WHERE r.processed_by IS NOT NULL
                ORDER BY u.username
            ";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute();
            $processors = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'status' => 'success',
                'data' => $processors
            ]);
            break;
            
        case 'export-cancelled-orders':
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $refundStatus = isset($_GET['refund_status']) ? $_GET['refund_status'] : '';
            $paymentMethod = isset($_GET['payment_method']) ? $_GET['payment_method'] : '';
            $dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
            $dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
            
            // Xây dựng câu query
            $whereConditions = ["o.status = 'cancelled'"];
            $params = [];
            
            if (!empty($search)) {
                $whereConditions[] = "(o.order_code LIKE ? OR o.shipping_name LIKE ? OR o.shipping_phone LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            
            if ($refundStatus === '1') {
                $whereConditions[] = "o.is_refunded = 1";
            } else if ($refundStatus === '0') {
                $whereConditions[] = "o.is_refunded = 0 AND o.payment_method != 'cod' AND o.payment_status = 'paid'";
            } else if ($refundStatus === 'none') {
                $whereConditions[] = "(o.payment_method = 'cod' OR o.payment_status = 'pending' OR o.payment_status = 'failed')";
            }
            
            if (!empty($paymentMethod)) {
                $whereConditions[] = "o.payment_method = ?";
                $params[] = $paymentMethod;
            }
            
            if (!empty($dateFrom)) {
                $whereConditions[] = "o.cancelled_at >= ?";
                $params[] = $dateFrom . ' 00:00:00';
            }
            
            if (!empty($dateTo)) {
                $whereConditions[] = "o.cancelled_at <= ?";
                $params[] = $dateTo . ' 23:59:59';
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            // Lấy dữ liệu để xuất
            $query = "
                SELECT o.order_id, 
                       o.order_code, 
                       o.shipping_name, 
                       o.shipping_phone, 
                       o.shipping_email,
                       o.total, 
                       o.payment_method, 
                       o.payment_status,
                       o.cancel_reason, 
                       o.cancelled_at, 
                       o.is_refunded,
                       u.username as cancelled_by_name
                FROM Orders o
                LEFT JOIN Users u ON o.cancelled_by = u.user_id
                WHERE " . $whereClause . "
                ORDER BY o.cancelled_at DESC
            ";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Set headers for CSV download
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=cancelled_orders_' . date('Y-m-d') . '.csv');
            
            // Create output stream
            $output = fopen('php://output', 'w');
            
            // Add BOM (Byte Order Mark) for UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Write header row
            fputcsv($output, [
                'Mã đơn hàng',
                'Tên khách hàng',
                'Số điện thoại',
                'Email',
                'Tổng tiền',
                'Phương thức thanh toán',
                'Trạng thái thanh toán',
                'Lý do hủy',
                'Ngày hủy',
                'Đã hoàn tiền',
                'Người hủy'
            ]);
            
            // Write data rows
            foreach ($orders as $order) {
                // Format payment method
                switch ($order['payment_method']) {
                    case 'vnpay':
                        $paymentMethod = 'VNPay';
                        break;
                    case 'momo':
                        $paymentMethod = 'MoMo';
                        break;
                    case 'bank_transfer':
                        $paymentMethod = 'Chuyển khoản';
                        break;
                    case 'cod':
                        $paymentMethod = 'Tiền mặt (COD)';
                        break;
                    default:
                        $paymentMethod = $order['payment_method'];
                }
                
                // Format payment status
                switch ($order['payment_status']) {
                    case 'paid':
                        $paymentStatus = 'Đã thanh toán';
                        break;
                    case 'pending':
                        $paymentStatus = 'Chờ thanh toán';
                        break;
                    case 'failed':
                        $paymentStatus = 'Thất bại';
                        break;
                    case 'refunded':
                        $paymentStatus = 'Đã hoàn tiền';
                        break;
                    default:
                        $paymentStatus = $order['payment_status'];
                }
                
                fputcsv($output, [
                    $order['order_code'],
                    $order['shipping_name'],
                    $order['shipping_phone'],
                    $order['shipping_email'],
                    number_format($order['total'], 0, ',', '.'),
                    $paymentMethod,
                    $paymentStatus,
                    $order['cancel_reason'],
                    date('d/m/Y H:i:s', strtotime($order['cancelled_at'])),
                    $order['is_refunded'] ? 'Có' : 'Không',
                    $order['cancelled_by_name']
                ]);
            }
            
            fclose($output);
            exit;
            break;
            
        case 'export-refund-requests':
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $refundMethod = isset($_GET['refund_method']) ? $_GET['refund_method'] : '';
            $status = isset($_GET['status']) ? $_GET['status'] : '';
            $dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
            $dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
            
            // Xây dựng câu query
            $whereConditions = ["1=1"];
            $params = [];
            
            if (!empty($search)) {
                $whereConditions[] = "(o.order_code LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.email LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            
            if (!empty($refundMethod)) {
                $whereConditions[] = "r.refund_method = ?";
                $params[] = $refundMethod;
            }
            
            if (!empty($status)) {
                $whereConditions[] = "r.status = ?";
                $params[] = $status;
            }
            
            if (!empty($dateFrom)) {
                $whereConditions[] = "r.created_at >= ?";
                $params[] = $dateFrom . ' 00:00:00';
            }
            
            if (!empty($dateTo)) {
                $whereConditions[] = "r.created_at <= ?";
                $params[] = $dateTo . ' 23:59:59';
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            // Lấy dữ liệu để xuất
            $query = "
                SELECT r.refund_id, 
                       o.order_code, 
                       CONCAT(u.first_name, ' ', u.last_name) as customer_name, 
                       u.email as customer_email, 
                       u.phone as customer_phone,
                       r.refund_amount, 
                       r.refund_method, 
                       r.bank_account_info,
                       r.refund_reason, 
                       r.status, 
                       r.created_at,
                       r.processing_date,
                       r.completed_date,
                       pa.username as processed_by_name
                FROM Order_Refunds r
                LEFT JOIN Orders o ON r.order_id = o.order_id
                LEFT JOIN Users u ON r.user_id = u.user_id
                LEFT JOIN Users pa ON r.processed_by = pa.user_id
                WHERE " . $whereClause . "
                ORDER BY r.created_at DESC
            ";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $refunds = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Set headers for CSV download
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=refund_requests_' . date('Y-m-d') . '.csv');
            
            // Create output stream
            $output = fopen('php://output', 'w');
            
            // Add BOM (Byte Order Mark) for UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Write header row
            fputcsv($output, [
                'ID',
                'Mã đơn hàng',
                'Tên khách hàng',
                'Email',
                'Số điện thoại',
                'Số tiền hoàn',
                'Phương thức hoàn tiền',
                'Thông tin tài khoản',
                'Lý do hoàn tiền',
                'Trạng thái',
                'Ngày tạo',
                'Ngày xử lý',
                'Ngày hoàn tất',
                'Người xử lý'
            ]);
            
            // Write data rows
            foreach ($refunds as $refund) {
                // Format refund status
                switch ($refund['status']) {
                    case 'pending':
                        $status = 'Chờ xử lý';
                        break;
                    case 'processing':
                        $status = 'Đang xử lý';
                        break;
                    case 'completed':
                        $status = 'Đã hoàn tất';
                        break;
                    case 'rejected':
                        $status = 'Đã từ chối';
                        break;
                    default:
                        $status = $refund['status'];
                }
                
                // Format refund method
                switch ($refund['refund_method']) {
                    case 'bank_transfer':
                        $method = 'Chuyển khoản ngân hàng';
                        break;
                    case 'cash':
                        $method = 'Tiền mặt';
                        break;
                    case 'wallet':
                        $method = 'Ví điện tử';
                        break;
                    default:
                        $method = $refund['refund_method'];
                }
                
                fputcsv($output, [
                    $refund['refund_id'],
                    $refund['order_code'],
                    $refund['customer_name'],
                    $refund['customer_email'],
                    $refund['customer_phone'],
                    number_format($refund['refund_amount'], 0, ',', '.'),
                    $method,
                    $refund['bank_account_info'],
                    $refund['refund_reason'],
                    $status,
                    date('d/m/Y H:i:s', strtotime($refund['created_at'])),
                    $refund['processing_date'] ? date('d/m/Y H:i:s', strtotime($refund['processing_date'])) : '',
                    $refund['completed_date'] ? date('d/m/Y H:i:s', strtotime($refund['completed_date'])) : '',
                    $refund['processed_by_name']
                ]);
            }
            
            fclose($output);
            exit;
            break;
            
        case 'export-completed-refunds':
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $refundMethod = isset($_GET['refund_method']) ? $_GET['refund_method'] : '';
            $processedBy = isset($_GET['processed_by']) ? $_GET['processed_by'] : '';
            $dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
            $dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
            
            // Xây dựng câu query
            $whereConditions = ["r.status = 'completed'"];
            $params = [];
            
            if (!empty($search)) {
                $whereConditions[] = "(o.order_code LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.email LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            
            if (!empty($refundMethod)) {
                $whereConditions[] = "r.refund_method = ?";
                $params[] = $refundMethod;
            }
            
            if (!empty($processedBy)) {
                $whereConditions[] = "r.processed_by = ?";
                $params[] = $processedBy;
            }
            
            if (!empty($dateFrom)) {
                $whereConditions[] = "r.completed_date >= ?";
                $params[] = $dateFrom . ' 00:00:00';
            }
            
            if (!empty($dateTo)) {
                $whereConditions[] = "r.completed_date <= ?";
                $params[] = $dateTo . ' 23:59:59';
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            // Lấy dữ liệu để xuất
            $query = "
                SELECT r.refund_id, 
                       o.order_code, 
                       CONCAT(u.first_name, ' ', u.last_name) as customer_name, 
                       u.email as customer_email, 
                       u.phone as customer_phone,
                       r.refund_amount, 
                       r.refund_method, 
                       r.bank_account_info,
                       r.refund_reason, 
                       r.created_at,
                       r.completed_date,
                       pa.username as processed_by_name,
                       r.evidence_image,
                       r.admin_note
                FROM Order_Refunds r
                LEFT JOIN Orders o ON r.order_id = o.order_id
                LEFT JOIN Users u ON r.user_id = u.user_id
                LEFT JOIN Users pa ON r.processed_by = pa.user_id
                WHERE " . $whereClause . "
                ORDER BY r.completed_date DESC
            ";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $refunds = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Set headers for CSV download
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=completed_refunds_' . date('Y-m-d') . '.csv');
            
            // Create output stream
            $output = fopen('php://output', 'w');
            
            // Add BOM (Byte Order Mark) for UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Write header row
            fputcsv($output, [
                'ID',
                'Mã đơn hàng',
                'Tên khách hàng',
                'Email',
                'Số điện thoại',
                'Số tiền hoàn',
                'Phương thức hoàn tiền',
                'Thông tin tài khoản',
                'Lý do hoàn tiền',
                'Ngày tạo yêu cầu',
                'Ngày hoàn tất',
                'Người xử lý',
                'Ghi chú'
            ]);
            
            // Write data rows
            foreach ($refunds as $refund) {
                // Format refund method
                switch ($refund['refund_method']) {
                    case 'bank_transfer':
                        $method = 'Chuyển khoản ngân hàng';
                        break;
                    case 'cash':
                        $method = 'Tiền mặt';
                        break;
                    case 'wallet':
                        $method = 'Ví điện tử';
                        break;
                    default:
                        $method = $refund['refund_method'];
                }
                
                fputcsv($output, [
                    $refund['refund_id'],
                    $refund['order_code'],
                    $refund['customer_name'],
                    $refund['customer_email'],
                    $refund['customer_phone'],
                    number_format($refund['refund_amount'], 0, ',', '.'),
                    $method,
                    $refund['bank_account_info'],
                    $refund['refund_reason'],
                    date('d/m/Y H:i:s', strtotime($refund['created_at'])),
                    date('d/m/Y H:i:s', strtotime($refund['completed_date'])),
                    $refund['processed_by_name'],
                    $refund['admin_note']
                ]);
            }
            
            fclose($output);
            exit;
            break;
            
        case 'update-refund-status':
            // Get input data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['refund_id']) || !isset($data['status'])) {
                throw new Exception('Refund ID and status are required');
            }
            
            $refundId = (int)$data['refund_id'];
            $status = $data['status'];
            $adminNote = isset($data['admin_note']) ? trim($data['admin_note']) : '';
            
            // Check if status is valid
            $validStatuses = ['success', 'pending', 'failed', 'refunded'];
            if (!in_array($status, $validStatuses)) {
                throw new Exception('Invalid status');
            }
            
            // Check if refund request exists
            $stmt = $pdo->prepare("
                SELECT r.*, o.order_id, o.is_refunded, r.transaction_id
                FROM Order_Refunds r
                LEFT JOIN Orders o ON r.order_id = o.order_id
                WHERE r.refund_id = ?
            ");
            
            $stmt->execute([$refundId]);
            $refund = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$refund) {
                throw new Exception('Refund request not found');
            }
            
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Update refund status
                $stmt = $pdo->prepare("
                    UPDATE Order_Refunds
                    SET status = ?
                    WHERE refund_id = ?
                ");
                
                $stmt->execute([$status, $refundId]);
                
                // If status is 'completed' and order is not refunded, update transaction status
                if ($status === 'completed' && $refund['order_id'] && !$refund['is_refunded']) {
                    // Cập nhật trạng thái giao dịch thành 'refunded'
                    if ($refund['transaction_id']) {
                        $stmt = $pdo->prepare("
                            UPDATE Payment_Transactions
                            SET status = 'refunded', 
                                response_message = CONCAT(IFNULL(response_message, ''), '\nRefunded: ', ?)
                            WHERE transaction_id = ?
                        ");
                        
                        $stmt->execute([
                            $adminNote,
                            $refund['transaction_id']
                        ]);
                    }
                }
                
                // Commit the transaction
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Refund status updated successfully'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;
            
        case 'complete-refund':
            // Get input data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['refund_id'])) {
                throw new Exception('Refund ID is required');
            }
            
            $refundId = (int)$data['refund_id'];
            
            // Check if refund request exists
            $stmt = $pdo->prepare("
                SELECT r.*, o.order_id, o.is_refunded, r.transaction_id
                FROM Order_Refunds r
                LEFT JOIN Orders o ON r.order_id = o.order_id
                WHERE r.refund_id = ?
            ");
            
            $stmt->execute([$refundId]);
            $refund = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$refund) {
                throw new Exception('Refund request not found');
            }
            
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Update refund status
                $stmt = $pdo->prepare("
                    UPDATE Order_Refunds
                    SET status = ?
                    WHERE refund_id = ?
                ");
                
                $stmt->execute([$data['status'], $refundId]);
                
                // If status is 'completed' and order is not refunded, update transaction status
                if ($data['status'] === 'completed' && $refund['order_id'] && !$refund['is_refunded']) {
                    // Cập nhật trạng thái giao dịch thành 'refunded'
                    if ($refund['transaction_id']) {
                        $stmt = $pdo->prepare("
                            UPDATE Payment_Transactions
                            SET status = 'refunded', 
                                response_message = CONCAT(IFNULL(response_message, ''), '\nRefunded: ', ?)
                            WHERE transaction_id = ?
                        ");
                        
                        $stmt->execute([
                            $data['admin_note'],
                            $refund['transaction_id']
                        ]);
                    }
                }
                
                // Commit the transaction
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Refund completed successfully'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;
            
        case 'create-refund':
            // Get input data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['order_id'])) {
                throw new Exception('Order ID is required');
            }
            
            $orderId = (int)$data['order_id'];
            
            // Kiểm tra đơn hàng tồn tại và lấy thông tin giao dịch
            $stmt = $pdo->prepare("
                SELECT o.*, u.user_id, pt.transaction_id
                FROM Orders o
                LEFT JOIN Users u ON o.user_id = u.user_id
                LEFT JOIN Payment_Transactions pt ON o.order_id = pt.order_id AND pt.status = 'success'
                WHERE o.order_id = ?
            ");
            
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                throw new Exception('Order not found');
            }
            
            // Thay đổi giá trị transaction_id từ input (không đáng tin cậy) sang giá trị từ database
            $transactionId = $order['transaction_id']; // Lấy từ kết quả truy vấn
            
            // Kiểm tra xem đơn hàng đã được hủy hay chưa
            if ($order['status'] !== 'cancelled') {
                throw new Exception('Order must be cancelled to create a refund request');
            }
            
            // Kiểm tra xem đơn hàng đã hoàn tiền hay chưa
            if ($order['is_refunded']) {
                throw new Exception('Order has already been refunded');
            }
            
            // Đối với đơn COD hoặc chưa thanh toán, không cần hoàn tiền
            if ($order['payment_method'] === 'cod' || $order['payment_status'] !== 'paid') {
                throw new Exception('This order does not require a refund');
            }
            
            // Kiểm tra xem đơn hàng này đã có yêu cầu hoàn tiền chưa
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM Order_Refunds 
                WHERE order_id = ? AND status IN ('pending', 'processing')
            ");
            
            $stmt->execute([$orderId]);
            $existingRefunds = $stmt->fetchColumn();
            
            if ($existingRefunds > 0) {
                throw new Exception('There is already an active refund request for this order');
            }
            
            // Kiểm tra các trường dữ liệu bắt buộc
            if (!isset($data['refund_amount']) || !is_numeric($data['refund_amount'])) {
                throw new Exception('Valid refund amount is required');
            }
            
            if (!isset($data['refund_method']) || !in_array($data['refund_method'], ['bank_transfer', 'cash', 'wallet'])) {
                throw new Exception('Valid refund method is required');
            }
            
            if (!isset($data['refund_reason']) || empty(trim($data['refund_reason']))) {
                throw new Exception('Refund reason is required');
            }
            
            // Nếu phương thức hoàn tiền là chuyển khoản, cần thông tin tài khoản
            if ($data['refund_method'] === 'bank_transfer' && empty(trim($data['bank_account_info'] ?? ''))) {
                throw new Exception('Bank account information is required for bank transfers');
            }
            
            // Lấy thông tin admin đang thực hiện
            $adminId = isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null;
            
            // Bắt đầu giao dịch
            $pdo->beginTransaction();
            
            try {
                // Tạo yêu cầu hoàn tiền mới
                $stmt = $pdo->prepare("
                    INSERT INTO Order_Refunds (
                        order_id, 
                        transaction_id, 
                        user_id, 
                        refund_amount, 
                        refund_reason, 
                        refund_method, 
                        bank_account_info, 
                        admin_note, 
                        status, 
                        processed_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
                ");
                
                $stmt->execute([
                    $orderId,
                    $transactionId,
                    $order['user_id'],
                    $data['refund_amount'],
                    $data['refund_reason'],
                    $data['refund_method'],
                    $data['bank_account_info'] ?? null,
                    $data['admin_note'] ?? null,
                    $adminId
                ]);
                
                $refundId = $pdo->lastInsertId();
                
                // Thêm lịch sử yêu cầu hoàn tiền
                $stmt = $pdo->prepare("
                    INSERT INTO Refund_History (refund_id, user_id, status, note)
                    VALUES (?, ?, 'pending', ?)
                ");
                
                $stmt->execute([
                    $refundId,
                    $adminId,
                    'Yêu cầu hoàn tiền được tạo bởi quản trị viên'
                ]);
                
                // Hoàn tất giao dịch
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Refund request created successfully',
                    'data' => [
                        'refund_id' => $refundId
                    ]
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;
            case 'refund-summary':
                // Lấy tổng số đơn hàng đã hủy
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as total_cancelled
                    FROM Orders
                    WHERE status = 'cancelled'
                ");
                $stmt->execute();
                $totalCancelled = $stmt->fetch(PDO::FETCH_ASSOC)['total_cancelled'];
                
                // Lấy số đơn hàng đã hủy cần hoàn tiền
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as need_refund
                    FROM Orders
                    WHERE status = 'cancelled' 
                    AND is_refunded = 0 
                    AND payment_method != 'cod' 
                    AND payment_status = 'paid'
                ");
                $stmt->execute();
                $needRefund = $stmt->fetch(PDO::FETCH_ASSOC)['need_refund'];
                
                // Lấy số đơn không cần hoàn tiền (COD hoặc chưa thanh toán)
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as no_refund_needed
                    FROM Orders
                    WHERE status = 'cancelled' 
                    AND (payment_method = 'cod' OR payment_status = 'pending' OR payment_status = 'failed')
                ");
                $stmt->execute();
                $noRefundNeeded = $stmt->fetch(PDO::FETCH_ASSOC)['no_refund_needed'];
                
                // Lấy số đơn đã được hoàn tiền
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as already_refunded
                    FROM Orders
                    WHERE status = 'cancelled' 
                    AND is_refunded = 1
                ");
                $stmt->execute();
                $alreadyRefunded = $stmt->fetch(PDO::FETCH_ASSOC)['already_refunded'];
                
                // Lấy tổng tiền đã hoàn
                $stmt = $pdo->prepare("
                    SELECT SUM(refund_amount) as total_refund_amount
                    FROM Order_Refunds
                    WHERE status = 'completed'
                ");
                $stmt->execute();
                $totalRefundAmount = $stmt->fetch(PDO::FETCH_ASSOC)['total_refund_amount'] ?: 0;
                
                // Lấy số lượng yêu cầu hoàn tiền đang chờ xử lý
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as pending_refunds
                    FROM Order_Refunds
                    WHERE status = 'pending'
                ");
                $stmt->execute();
                $pendingRefunds = $stmt->fetch(PDO::FETCH_ASSOC)['pending_refunds'];
                
                // Lấy số lượng yêu cầu hoàn tiền đang xử lý
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as processing_refunds
                    FROM Order_Refunds
                    WHERE status = 'processing'
                ");
                $stmt->execute();
                $processingRefunds = $stmt->fetch(PDO::FETCH_ASSOC)['processing_refunds'];
                
                // Lấy số lượng yêu cầu hoàn tiền đã hoàn tất
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as completed_refunds
                    FROM Order_Refunds
                    WHERE status = 'completed'
                ");
                $stmt->execute();
                $completedRefunds = $stmt->fetch(PDO::FETCH_ASSOC)['completed_refunds'];
                
                // Lấy số lượng yêu cầu hoàn tiền đã từ chối
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as rejected_refunds
                    FROM Order_Refunds
                    WHERE status = 'rejected'
                ");
                $stmt->execute();
                $rejectedRefunds = $stmt->fetch(PDO::FETCH_ASSOC)['rejected_refunds'];
                
                // Tính tỷ lệ hoàn tiền
                $refundRate = $totalCancelled > 0 ? round(($alreadyRefunded / $totalCancelled) * 100, 2) : 0;
                
                echo json_encode([
                    'status' => 'success',
                    'data' => [
                        'total_cancelled' => $totalCancelled,
                        'need_refund' => $needRefund,
                        'no_refund_needed' => $noRefundNeeded,
                        'already_refunded' => $alreadyRefunded,
                        'total_refund_amount' => $totalRefundAmount,
                        'pending_refunds' => $pendingRefunds,
                        'processing_refunds' => $processingRefunds,
                        'completed_refunds' => $completedRefunds,
                        'rejected_refunds' => $rejectedRefunds,
                        'refund_rate' => $refundRate
                    ]
                ]);
                break;
                
            case 'cancelled-orders':
                $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
                $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                $refundStatus = isset($_GET['refund_status']) ? trim($_GET['refund_status']) : '';
                $paymentMethod = isset($_GET['payment_method']) ? trim($_GET['payment_method']) : '';
                $dateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
                $dateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
                
                $offset = ($page - 1) * $limit;
                
                // Xây dựng câu query
                $whereConditions = ["o.status = 'cancelled'"];
                $params = [];
                
                if (!empty($search)) {
                    $whereConditions[] = "(o.order_code LIKE ? OR o.shipping_name LIKE ? OR o.shipping_phone LIKE ?)";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                }
                
                if ($refundStatus === '1') {
                    $whereConditions[] = "o.is_refunded = 1";
                } else if ($refundStatus === '0') {
                    $whereConditions[] = "o.is_refunded = 0 AND o.payment_method != 'cod' AND o.payment_status = 'paid'";
                } else if ($refundStatus === 'none') {
                    $whereConditions[] = "(o.payment_method = 'cod' OR o.payment_status = 'pending' OR o.payment_status = 'failed')";
                }
                
                if (!empty($paymentMethod)) {
                    $whereConditions[] = "o.payment_method = ?";
                    $params[] = $paymentMethod;
                }
                
                if (!empty($dateFrom)) {
                    $whereConditions[] = "o.cancelled_at >= ?";
                    $params[] = $dateFrom . ' 00:00:00';
                }
                
                if (!empty($dateTo)) {
                    $whereConditions[] = "o.cancelled_at <= ?";
                    $params[] = $dateTo . ' 23:59:59';
                }
                
                $whereClause = implode(' AND ', $whereConditions);
                
                // Tạo bản sao của mảng tham số cho truy vấn đếm
                $countParams = $params;
                
                // Đếm tổng số đơn hàng
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM Orders o
                    WHERE " . $whereClause
                );
                
                $stmt->execute($countParams);
                $total = $stmt->fetchColumn();
                
                // Thêm tham số LIMIT và OFFSET
                $params[] = $limit;
                $params[] = $offset;
                
                // Lấy danh sách đơn hàng đã hủy với phân trang
                $stmt = $pdo->prepare("
                    SELECT o.order_id, 
                           o.order_code, 
                           o.total,
                           o.payment_method,
                           o.payment_status,
                           o.cancel_reason,
                           o.cancelled_at,
                           o.is_refunded,
                           o.shipping_name,
                           o.shipping_phone,
                           o.shipping_email,
                           u.username as cancelled_by_name
                    FROM Orders o
                    LEFT JOIN Users u ON o.cancelled_by = u.user_id
                    WHERE " . $whereClause . " 
                    ORDER BY o.cancelled_at DESC
                    LIMIT ? OFFSET ?
                ");
                
                $stmt->execute($params);
                $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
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
                
            case 'cancelled-order-detail':
                $orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
                
                if (!$orderId) {
                    throw new Exception('Order ID is required');
                }
                
                // Lấy thông tin chi tiết đơn hàng
                $stmt = $pdo->prepare("
                    SELECT o.*,
                           u_cancelled.username as cancelled_by_name,
                           pt.transaction_id,
                           pt.provider_transaction_id
                    FROM Orders o
                    LEFT JOIN Users u_cancelled ON o.cancelled_by = u_cancelled.user_id
                    LEFT JOIN Payment_Transactions pt ON o.order_id = pt.order_id AND pt.status = 'success'
                    WHERE o.order_id = ? AND o.status = 'cancelled'
                ");
                
                $stmt->execute([$orderId]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$order) {
                    throw new Exception('Cancelled order not found');
                }
                
                // Kiểm tra xem đơn hàng này đã có yêu cầu hoàn tiền hay chưa
                $stmt = $pdo->prepare("
                    SELECT *
                    FROM Order_Refunds
                    WHERE order_id = ?
                    ORDER BY created_at DESC
                ");
                
                $stmt->execute([$orderId]);
                $refundRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Thêm thông tin về yêu cầu hoàn tiền vào kết quả
                $order['refund_requests'] = $refundRequests;
                
                echo json_encode([
                    'status' => 'success',
                    'data' => $order
                ]);
                break;
                
            case 'refund-requests':
                $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
                $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                $refundMethod = isset($_GET['refund_method']) ? trim($_GET['refund_method']) : '';
                $status = isset($_GET['status']) ? trim($_GET['status']) : '';
                $dateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
                $dateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
                
                $offset = ($page - 1) * $limit;
                
                // Xây dựng câu query
                $whereConditions = ["1=1"];
                $params = [];
                
                if (!empty($search)) {
                    $whereConditions[] = "(o.order_code LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.email LIKE ?)";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                }
                
                if (!empty($refundMethod)) {
                    $whereConditions[] = "r.refund_method = ?";
                    $params[] = $refundMethod;
                }
                
                if (!empty($status)) {
                    $whereConditions[] = "r.status = ?";
                    $params[] = $status;
                }
                
                if (!empty($dateFrom)) {
                    $whereConditions[] = "r.created_at >= ?";
                    $params[] = $dateFrom . ' 00:00:00';
                }
                
                if (!empty($dateTo)) {
                    $whereConditions[] = "r.created_at <= ?";
                    $params[] = $dateTo . ' 23:59:59';
                }
                
                $whereClause = implode(' AND ', $whereConditions);
                
                // Tạo bản sao của mảng tham số cho truy vấn đếm
                $countParams = $params;
                
                // Đếm tổng số yêu cầu hoàn tiền
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM Order_Refunds r
                    LEFT JOIN Orders o ON r.order_id = o.order_id
                    LEFT JOIN Users u ON r.user_id = u.user_id
                    WHERE " . $whereClause
                );
                
                $stmt->execute($countParams);
                $total = $stmt->fetchColumn();
                
                // Thêm tham số LIMIT và OFFSET
                $params[] = $limit;
                $params[] = $offset;
                
                // Lấy danh sách yêu cầu hoàn tiền với phân trang
                $stmt = $pdo->prepare("
                    SELECT r.refund_id, 
                           r.order_id,
                           o.order_code, 
                           CONCAT(u.first_name, ' ', u.last_name) as customer_name, 
                           u.email as customer_email, 
                           u.phone as customer_phone,
                           r.refund_amount, 
                           r.refund_method, 
                           r.status, 
                           r.created_at,
                           r.processing_date,
                           r.completed_date,
                           r.bank_account_info,
                           pa.username as processed_by_name
                    FROM Order_Refunds r
                    LEFT JOIN Orders o ON r.order_id = o.order_id
                    LEFT JOIN Users u ON r.user_id = u.user_id
                    LEFT JOIN Users pa ON r.processed_by = pa.user_id
                    WHERE " . $whereClause . " 
                    ORDER BY r.created_at DESC
                    LIMIT ? OFFSET ?
                ");
                
                $stmt->execute($params);
                $refunds = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'status' => 'success',
                    'data' => $refunds,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'total_pages' => ceil($total / $limit)
                    ]
                ]);
                break;
                
            case 'completed-refunds':
                $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
                $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                $refundMethod = isset($_GET['refund_method']) ? trim($_GET['refund_method']) : '';
                $processedBy = isset($_GET['processed_by']) ? (int)$_GET['processed_by'] : 0;
                $dateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
                $dateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
                
                $offset = ($page - 1) * $limit;
                
                // Xây dựng câu query
                $whereConditions = ["r.status = 'completed'"];
                $params = [];
                
                if (!empty($search)) {
                    $whereConditions[] = "(o.order_code LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.email LIKE ?)";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                }
                
                if (!empty($refundMethod)) {
                    $whereConditions[] = "r.refund_method = ?";
                    $params[] = $refundMethod;
                }
                
                if ($processedBy > 0) {
                    $whereConditions[] = "r.processed_by = ?";
                    $params[] = $processedBy;
                }
                
                if (!empty($dateFrom)) {
                    $whereConditions[] = "r.completed_date >= ?";
                    $params[] = $dateFrom . ' 00:00:00';
                }
                
                if (!empty($dateTo)) {
                    $whereConditions[] = "r.completed_date <= ?";
                    $params[] = $dateTo . ' 23:59:59';
                }
                
                $whereClause = implode(' AND ', $whereConditions);
                
                // Tạo bản sao của mảng tham số cho truy vấn đếm
                $countParams = $params;
                
                // Đếm tổng số yêu cầu hoàn tiền đã hoàn tất
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM Order_Refunds r
                    LEFT JOIN Orders o ON r.order_id = o.order_id
                    LEFT JOIN Users u ON r.user_id = u.user_id
                    WHERE " . $whereClause
                );
                
                $stmt->execute($countParams);
                $total = $stmt->fetchColumn();
                
                // Thêm tham số LIMIT và OFFSET
                $params[] = $limit;
                $params[] = $offset;
                
                // Lấy danh sách yêu cầu hoàn tiền đã hoàn tất với phân trang
                $stmt = $pdo->prepare("
                    SELECT r.refund_id, 
                           r.order_id,
                           o.order_code, 
                           CONCAT(u.first_name, ' ', u.last_name) as customer_name, 
                           u.email as customer_email, 
                           u.phone as customer_phone,
                           r.refund_amount, 
                           r.refund_method, 
                           r.completed_date,
                           r.evidence_image,
                           r.bank_account_info,
                           pa.username as processed_by_name
                    FROM Order_Refunds r
                    LEFT JOIN Orders o ON r.order_id = o.order_id
                    LEFT JOIN Users u ON r.user_id = u.user_id
                    LEFT JOIN Users pa ON r.processed_by = pa.user_id
                    WHERE " . $whereClause . " 
                    ORDER BY r.completed_date DESC
                    LIMIT ? OFFSET ?
                ");
                
                $stmt->execute($params);
                $refunds = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'status' => 'success',
                    'data' => $refunds,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'total_pages' => ceil($total / $limit)
                    ]
                ]);
                break;
                
            case 'update-refund-status':
                // Lấy dữ liệu gửi lên
                $data = json_decode(file_get_contents('php://input'), true);
                
                if (!isset($data['refund_id']) || !isset($data['status'])) {
                    throw new Exception('Refund ID and status are required');
                }
                
                $refundId = (int)$data['refund_id'];
                $status = $data['status'];
                $adminNote = isset($data['admin_note']) ? trim($data['admin_note']) : '';
                $adminId = isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null;
                
                // Kiểm tra trạng thái hợp lệ
                $validStatuses = ['pending', 'processing', 'completed', 'rejected'];
                if (!in_array($status, $validStatuses)) {
                    throw new Exception('Invalid status');
                }
                
                // Kiểm tra yêu cầu hoàn tiền tồn tại
                $stmt = $pdo->prepare("
                    SELECT r.*, o.order_id, o.is_refunded, pt.transaction_id
                    FROM Order_Refunds r
                    LEFT JOIN Orders o ON r.order_id = o.order_id
                    LEFT JOIN Payment_Transactions pt ON o.order_id = pt.order_id AND pt.status = 'success'
                    WHERE r.refund_id = ?
                ");
                
                $stmt->execute([$refundId]);
                $refund = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$refund) {
                    throw new Exception('Refund request not found');
                }
                
                // Bắt đầu giao dịch
                $pdo->beginTransaction();
                
                try {
                    // Cập nhật thời gian xử lý/hoàn tất tùy theo trạng thái
                    $updateFields = ['status = ?'];
                    $updateParams = [$status];
                    
                    if ($status === 'processing') {
                        $updateFields[] = 'processing_date = NOW()';
                        $updateFields[] = 'processed_by = ?';
                        $updateParams[] = $adminId;
                    } else if ($status === 'completed') {
                        $updateFields[] = 'completed_date = NOW()';
                        if (!$refund['processed_by']) {
                            $updateFields[] = 'processed_by = ?';
                            $updateParams[] = $adminId;
                        }
                        // Cập nhật is_refunded của đơn hàng
                        $stmt = $pdo->prepare("
                            UPDATE Orders
                            SET is_refunded = 1, updated_at = NOW()
                            WHERE order_id = ?
                        ");
                        
                        $stmt->execute([$refund['order_id']]);
                        
                        // Cập nhật trạng thái thanh toán nếu có transaction
                        if ($refund['transaction_id']) {
                            $stmt = $pdo->prepare("
                                UPDATE Payment_Transactions
                                SET status = 'refunded', 
                                    response_message = CONCAT(IFNULL(response_message, ''), '\nRefunded: ', ?)
                                WHERE transaction_id = ?
                            ");
                            
                            $stmt->execute([$adminNote, $refund['transaction_id']]);
                        }
                    }
                    
                    // Cập nhật trạng thái yêu cầu hoàn tiền
                    $updateParams[] = $refundId;
                    
                    $stmt = $pdo->prepare("
                        UPDATE Order_Refunds
                        SET " . implode(', ', $updateFields) . "
                        WHERE refund_id = ?
                    ");
                    
                    $stmt->execute($updateParams);
                    
                    // Thêm lịch sử cập nhật trạng thái
                    $stmt = $pdo->prepare("
                        INSERT INTO Refund_History (refund_id, user_id, status, note)
                        VALUES (?, ?, ?, ?)
                    ");
                    
                    $stmt->execute([
                        $refundId,
                        $adminId,
                        $status,
                        $adminNote
                    ]);
                    
                    // Hoàn tất giao dịch
                    $pdo->commit();
                    
                    echo json_encode([
                        'status' => 'success',
                        'message' => 'Refund status updated successfully'
                    ]);
                } catch (Exception $e) {
                    $pdo->rollBack();
                    throw $e;
                }
                break;
                
            case 'complete-refund':
                // Xử lý upload hình ảnh chứng từ và hoàn tất yêu cầu hoàn tiền
                $refundId = isset($_POST['refund_id']) ? (int)$_POST['refund_id'] : 0;
                $adminNote = isset($_POST['admin_note']) ? trim($_POST['admin_note']) : '';
                $adminId = isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null;
                
                if (!$refundId) {
                    throw new Exception('Refund ID is required');
                }
                
                // Kiểm tra yêu cầu hoàn tiền tồn tại
                $stmt = $pdo->prepare("
                    SELECT r.*, o.order_id, o.is_refunded, pt.transaction_id
                    FROM Order_Refunds r
                    LEFT JOIN Orders o ON r.order_id = o.order_id
                    LEFT JOIN Payment_Transactions pt ON o.order_id = pt.order_id AND pt.status = 'success'
                    WHERE r.refund_id = ?
                ");
                
                $stmt->execute([$refundId]);
                $refund = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$refund) {
                    throw new Exception('Refund request not found');
                }
                
                // Xử lý upload hình ảnh chứng từ nếu có
                $evidenceImage = '';
                if (isset($_FILES['evidence_image']) && $_FILES['evidence_image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/refunds/';
                    
                    // Tạo thư mục nếu chưa tồn tại
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    $fileName = 'refund_' . $refundId . '_' . time() . '_' . basename($_FILES['evidence_image']['name']);
                    $uploadFile = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['evidence_image']['tmp_name'], $uploadFile)) {
                        $evidenceImage = '/uploads/refunds/' . $fileName;
                    } else {
                        throw new Exception('Failed to upload evidence image');
                    }
                }
                
                // Bắt đầu giao dịch
                $pdo->beginTransaction();
                
                try {
                    // Cập nhật trạng thái yêu cầu hoàn tiền
                    $updateFields = ['status = ?', 'completed_date = NOW()'];
                    $updateParams = ['completed'];
                    
                    if (!empty($adminNote)) {
                        $updateFields[] = 'admin_note = ?';
                        $updateParams[] = $adminNote;
                    }
                    
                    if (!$refund['processed_by']) {
                        $updateFields[] = 'processed_by = ?';
                        $updateParams[] = $adminId;
                    }
                    
                    if (!empty($evidenceImage)) {
                        $updateFields[] = 'evidence_image = ?';
                        $updateParams[] = $evidenceImage;
                    }
                    
                    $updateParams[] = $refundId;
                    
                    $stmt = $pdo->prepare("
                        UPDATE Order_Refunds
                        SET " . implode(', ', $updateFields) . "
                        WHERE refund_id = ?
                    ");
                    
                    $stmt->execute($updateParams);
                    
                    // Cập nhật is_refunded của đơn hàng
                    $stmt = $pdo->prepare("
                        UPDATE Orders
                        SET is_refunded = 1, updated_at = NOW()
                        WHERE order_id = ?
                    ");
                    
                    $stmt->execute([$refund['order_id']]);
                    
                    // Cập nhật trạng thái thanh toán nếu có transaction
                    if ($refund['transaction_id']) {
                        $stmt = $pdo->prepare("
                            UPDATE Payment_Transactions
                            SET status = 'refunded', 
                                response_message = CONCAT(IFNULL(response_message, ''), '\nRefunded: ', ?)
                            WHERE transaction_id = ?
                        ");
                        
                        $stmt->execute([$adminNote, $refund['transaction_id']]);
                    }
                    
                    // Thêm lịch sử cập nhật trạng thái
                    $stmt = $pdo->prepare("
                        INSERT INTO Refund_History (refund_id, user_id, status, note)
                        VALUES (?, ?, ?, ?)
                    ");
                    
                    $stmt->execute([
                        $refundId,
                        $adminId,
                        'completed',
                        $adminNote
                    ]);
                    
                    // Hoàn tất giao dịch
                    $pdo->commit();
                    
                    echo json_encode([
                        'status' => 'success',
                        'message' => 'Refund completed successfully'
                    ]);
                } catch (Exception $e) {
                    $pdo->rollBack();
                    throw $e;
                }
                break;
            
        default:
            throw new Exception('Invalid action: ' . $action);
    }
} catch (Exception $e) {
    error_log('Error in payments.php: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}