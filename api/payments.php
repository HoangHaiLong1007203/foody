<?php
// Đặt header Content-Type ngay từ đầu
header('Content-Type: application/json; charset=utf-8');

// Tắt báo cáo lỗi PHP để tránh output HTML
error_reporting(0);
ini_set('display_errors', 0);

// Bắt đầu output buffering và đảm bảo xóa bất kỳ output nào trước đó
while (ob_get_level()) ob_end_clean();
ob_start();

session_start();

// Tạm thời bỏ qua xác thực để debug
// if (!isset($_SESSION['admin_user_id'])) {
//     http_response_code(401);
//     echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
//     exit();
// }

// Tạm thời bỏ qua kiểm tra quyền để debug
// if ($_SESSION['admin_role'] !== 'admin') {
//     http_response_code(403);
//     echo json_encode(['status' => 'error', 'message' => 'Forbidden. Admin access required.']);
//     exit();
// }

try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $action = $_GET['action'] ?? '';
    
    switch($action) {
        case 'list-transactions':
            // Liệt kê giao dịch
            $page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
            $limit = max(1, min(100, isset($_GET['limit']) ? (int)$_GET['limit'] : 10));
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            $method = isset($_GET['method']) ? trim($_GET['method']) : '';
            $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
            $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';
            $offset = ($page - 1) * $limit;
            
            // Build where clause
            $where = ["1=1"];
            $params = [];
            
            if ($search) {
                $where[] = "(pt.provider_transaction_id LIKE ? OR pt.transaction_id = ? OR pt.order_id = ?)";
                $params[] = "%$search%";
                $params[] = is_numeric($search) ? $search : 0;
                $params[] = is_numeric($search) ? $search : 0;
            }
            
            if ($status) {
                $where[] = "pt.status = ?";
                $params[] = $status;
            }
            
            if ($method) {
                $where[] = "pt.provider = ?";
                $params[] = $method;
            }
            
            if ($startDate) {
                $where[] = "DATE(pt.transaction_date) >= ?";
                $params[] = $startDate;
            }
            
            if ($endDate) {
                $where[] = "DATE(pt.transaction_date) <= ?";
                $params[] = $endDate;
            }
            
            $whereClause = implode(' AND ', $where);
            
            // Get total records
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Payment_Transactions pt WHERE $whereClause");
            $stmt->execute($params);
            $total = $stmt->fetchColumn();
            
            // Get transactions
            $sql = "
                SELECT 
                    pt.*,
                    o.order_code,
                    (SELECT COUNT(*) FROM Order_Refunds r WHERE r.transaction_id = pt.transaction_id) as refund_count
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                WHERE $whereClause
                ORDER BY pt.transaction_date DESC
                LIMIT ? OFFSET ?
            ";
            
            $params[] = $limit;
            $params[] = $offset;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Tính toán số tiền có thể hoàn trả
            foreach ($transactions as &$transaction) {
                // Lấy tổng số tiền đã hoàn
                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(refund_amount), 0) 
                    FROM Order_Refunds 
                    WHERE transaction_id = ? AND status != 'rejected'
                ");
                $stmt->execute([$transaction['transaction_id']]);
                $refundedAmount = $stmt->fetchColumn();
                
                $transaction['refunded_amount'] = $refundedAmount;
                $transaction['refundable_amount'] = max(0, $transaction['amount'] - $refundedAmount);
                $transaction['is_fully_refunded'] = $transaction['refundable_amount'] <= 0;
                
                // Định dạng lại các trường dữ liệu
                $transaction['transaction_code'] = $transaction['provider_transaction_id'];
                $transaction['reference_code'] = $transaction['provider'] . '-' . $transaction['transaction_id'];
                $transaction['payment_method'] = $transaction['provider'];
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => $transactions,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
            break;
            
        case 'get-transaction':
            // Lấy chi tiết giao dịch
            $transactionId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            
            if (!$transactionId) {
                throw new Exception('ID giao dịch không hợp lệ');
            }
            
            $stmt = $pdo->prepare("
                SELECT 
                    pt.*,
                    o.order_code
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                WHERE pt.transaction_id = ?
            ");
            $stmt->execute([$transactionId]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
                throw new Exception('Không tìm thấy giao dịch');
            }
            
            // Lấy thông tin hoàn tiền
            $stmt = $pdo->prepare("
                SELECT * FROM Order_Refunds 
                WHERE transaction_id = ?
                ORDER BY created_at DESC
            ");
            $stmt->execute([$transactionId]);
            $transaction['refunds'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Tính số tiền đã hoàn
            $refundedAmount = 0;
            foreach ($transaction['refunds'] as $refund) {
                if ($refund['status'] !== 'rejected') {
                    $refundedAmount += $refund['refund_amount'];
                }
            }
            
            $transaction['refunded_amount'] = $refundedAmount;
            $transaction['refundable_amount'] = max(0, $transaction['amount'] - $refundedAmount);
            $transaction['is_fully_refunded'] = $transaction['refundable_amount'] <= 0;
            
            // Định dạng lại các trường dữ liệu để phù hợp với giao diện
            $transaction['transaction_code'] = $transaction['provider_transaction_id'];
            $transaction['reference_code'] = $transaction['provider'] . '-' . $transaction['transaction_id'];
            $transaction['payment_method'] = $transaction['provider'];
            $transaction['payment_data'] = $transaction['raw_response'];
            
            echo json_encode([
                'status' => 'success',
                'data' => $transaction
            ]);
            break;
            
        case 'list-refunds':
            // Liệt kê hoàn tiền
            $page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
            $limit = max(1, min(100, isset($_GET['limit']) ? (int)$_GET['limit'] : 10));
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
            $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';
            $offset = ($page - 1) * $limit;
            
            // Build where clause
            $where = ["1=1"];
            $params = [];
            
            if ($search) {
                $where[] = "(r.refund_id = ? OR o.order_code LIKE ? OR r.order_id = ?)";
                $params[] = is_numeric($search) ? $search : 0;
                $params[] = "%$search%";
                $params[] = is_numeric($search) ? $search : 0;
            }
            
            if ($status) {
                $where[] = "r.status = ?";
                $params[] = $status;
            }
            
            if ($startDate) {
                $where[] = "DATE(r.created_at) >= ?";
                $params[] = $startDate;
            }
            
            if ($endDate) {
                $where[] = "DATE(r.created_at) <= ?";
                $params[] = $endDate;
            }
            
            $whereClause = implode(' AND ', $where);
            
            // Get total records
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM Order_Refunds r
                LEFT JOIN Payment_Transactions pt ON r.transaction_id = pt.transaction_id
                LEFT JOIN Orders o ON r.order_id = o.order_id
                WHERE $whereClause
            ");
            $stmt->execute($params);
            $total = $stmt->fetchColumn();
            
            // Get refunds
            $sql = "
                SELECT 
                    r.*,
                    pt.provider_transaction_id as transaction_code,
                    o.order_code
                FROM Order_Refunds r
                LEFT JOIN Payment_Transactions pt ON r.transaction_id = pt.transaction_id
                LEFT JOIN Orders o ON r.order_id = o.order_id
                WHERE $whereClause
                ORDER BY r.created_at DESC
                LIMIT ? OFFSET ?
            ";
            
            $params[] = $limit;
            $params[] = $offset;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $refunds = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Định dạng lại dữ liệu để phù hợp với giao diện
            foreach ($refunds as &$refund) {
                $refund['refund_code'] = 'RF' . str_pad($refund['refund_id'], 6, '0', STR_PAD_LEFT);
                $refund['amount'] = $refund['refund_amount'];
                $refund['reason'] = $refund['refund_reason'];
            }
            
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
            
        case 'get-refund':
            // Lấy chi tiết hoàn tiền
            $refundId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            
            if (!$refundId) {
                throw new Exception('ID hoàn tiền không hợp lệ');
            }
            
            $stmt = $pdo->prepare("
                SELECT 
                    r.*,
                    pt.provider_transaction_id as transaction_code,
                    o.order_code
                FROM Order_Refunds r
                LEFT JOIN Payment_Transactions pt ON r.transaction_id = pt.transaction_id
                LEFT JOIN Orders o ON r.order_id = o.order_id
                WHERE r.refund_id = ?
            ");
            $stmt->execute([$refundId]);
            $refund = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$refund) {
                throw new Exception('Không tìm thấy hoàn tiền');
            }
            
            // Định dạng lại dữ liệu
            $refund['refund_code'] = 'RF' . str_pad($refund['refund_id'], 6, '0', STR_PAD_LEFT);
            $refund['amount'] = $refund['refund_amount'];
            $refund['reason'] = $refund['refund_reason'];
            $refund['notes'] = $refund['admin_note'];
            
            // Lấy lịch sử cập nhật
            $stmt = $pdo->prepare("
                SELECT 
                    rh.*,
                    u.first_name || ' ' || u.last_name as user_name
                FROM Refund_History rh
                LEFT JOIN Users u ON rh.user_id = u.user_id
                WHERE rh.refund_id = ?
                ORDER BY rh.created_at DESC
            ");
            $stmt->execute([$refundId]);
            $refund['history'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'status' => 'success',
                'data' => $refund
            ]);
            break;
            
        case 'create-refund':
            // Tạo hoàn tiền mới
            $transactionId = filter_input(INPUT_POST, 'transaction_id', FILTER_VALIDATE_INT);
            $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
            
            // Xử lý số tiền hoàn - loại bỏ các ký tự định dạng
            $amount = filter_input(INPUT_POST, 'refund_amount', FILTER_SANITIZE_STRING);
            $amount = preg_replace('/[^\d]/', '', $amount);
            
            $reasonType = filter_input(INPUT_POST, 'reason_type', FILTER_SANITIZE_STRING);
            $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_STRING);
            
            if (!$transactionId || !$orderId) {
                throw new Exception('Thông tin giao dịch hoặc đơn hàng không hợp lệ');
            }
            
            if (!$amount || $amount <= 0) {
                throw new Exception('Số tiền hoàn không hợp lệ');
            }
            
            // Kiểm tra giao dịch
            $stmt = $pdo->prepare("SELECT * FROM Payment_Transactions WHERE transaction_id = ? AND status = 'success'");
            $stmt->execute([$transactionId]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
                throw new Exception('Giao dịch không tồn tại hoặc không ở trạng thái thành công');
            }
            
            // Kiểm tra số tiền đã hoàn trước đó
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(refund_amount), 0) 
                FROM Order_Refunds 
                WHERE transaction_id = ? AND status != 'rejected'
            ");
            $stmt->execute([$transactionId]);
            $refundedAmount = $stmt->fetchColumn();
            
            $refundableAmount = $transaction['amount'] - $refundedAmount;
            
            if ($amount > $refundableAmount) {
                throw new Exception('Số tiền hoàn vượt quá số tiền còn lại có thể hoàn: ' . number_format($refundableAmount, 0, ',', '.') . ' VND');
            }
            
            // Xác định lý do từ loại
            $reasonText = '';
            switch ($reasonType) {
                case 'customer_requested':
                    $reasonText = 'Khách hàng yêu cầu';
                    break;
                case 'duplicate_payment':
                    $reasonText = 'Thanh toán trùng lặp';
                    break;
                case 'fraudulent':
                    $reasonText = 'Giao dịch gian lận';
                    break;
                case 'order_cancelled':
                    $reasonText = 'Đơn hàng bị hủy';
                    break;
                case 'other':
                    $reasonText = 'Lý do khác';
                    break;
                default:
                    $reasonText = $reasonType;
            }
            
            $pdo->beginTransaction();
            
            try {
                // Thêm hoàn tiền
                $stmt = $pdo->prepare("
                    INSERT INTO Order_Refunds (
                        transaction_id, order_id, refund_amount, refund_reason, 
                        admin_note, status, refund_method, processed_by
                    ) VALUES (?, ?, ?, ?, ?, 'pending', 'payment_reversal', ?)
                ");
                $stmt->execute([
                    $transactionId,
                    $orderId,
                    $amount,
                    $reasonText,
                    $notes,
                    $_SESSION['admin_user_id']
                ]);
                
                $refundId = $pdo->lastInsertId();
                
                // Thêm lịch sử
                $stmt = $pdo->prepare("
                    INSERT INTO Refund_History (
                        refund_id, user_id, status, note
                    ) VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $refundId,
                    $_SESSION['admin_user_id'],
                    'pending',
                    'Tạo yêu cầu hoàn tiền'
                ]);
                
                // Cập nhật trạng thái giao dịch nếu hoàn toàn bộ
                if ($amount == $transaction['amount']) {
                    $stmt = $pdo->prepare("UPDATE Payment_Transactions SET status = 'refunded' WHERE transaction_id = ?");
                    $stmt->execute([$transactionId]);
                } else if ($amount > 0) {
                    $stmt = $pdo->prepare("UPDATE Payment_Transactions SET status = 'partial_refund' WHERE transaction_id = ?");
                    $stmt->execute([$transactionId]);
                }
                
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Tạo yêu cầu hoàn tiền thành công',
                    'refund_id' => $refundId
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;
            
        case 'update-refund-status':
            // Cập nhật trạng thái hoàn tiền
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['refund_id']) || !isset($data['status'])) {
                throw new Exception('Dữ liệu không hợp lệ');
            }
            
            $refundId = (int)$data['refund_id'];
            $status = $data['status'];
            
            if (!in_array($status, ['completed', 'rejected'])) {
                throw new Exception('Trạng thái không hợp lệ');
            }
            
            // Kiểm tra hoàn tiền
            $stmt = $pdo->prepare("SELECT * FROM Order_Refunds WHERE refund_id = ? AND status = 'pending'");
            $stmt->execute([$refundId]);
            $refund = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$refund) {
                throw new Exception('Hoàn tiền không tồn tại hoặc không ở trạng thái chờ xử lý');
            }
            
            $pdo->beginTransaction();
            
            try {
                // Cập nhật trạng thái
                if ($status === 'completed') {
                    $stmt = $pdo->prepare("
                        UPDATE Order_Refunds 
                        SET status = ?, processing_date = NOW(), completed_date = NOW(), updated_at = NOW() 
                        WHERE refund_id = ?
                    ");
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE Order_Refunds 
                        SET status = ?, processing_date = NOW(), updated_at = NOW() 
                        WHERE refund_id = ?
                    ");
                }
                $stmt->execute([$status, $refundId]);
                
                // Thêm lịch sử
                $actionText = $status === 'completed' ? 'Hoàn tiền thành công' : 'Từ chối hoàn tiền';
                
                $stmt = $pdo->prepare("
                    INSERT INTO Refund_History (
                        refund_id, user_id, status, note
                    ) VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $refundId,
                    $_SESSION['admin_user_id'],
                    $status,
                    $actionText
                ]);
                
                // Nếu hoàn tiền thành công và là toàn bộ số tiền giao dịch, cập nhật trạng thái giao dịch
                if ($status === 'completed' && $refund['transaction_id']) {
                    $stmt = $pdo->prepare("
                        SELECT 
                            pt.amount as transaction_amount,
                            (SELECT COALESCE(SUM(r.refund_amount), 0) FROM Order_Refunds r 
                             WHERE r.transaction_id = pt.transaction_id AND r.status = 'completed') as refunded_amount
                        FROM Payment_Transactions pt
                        WHERE pt.transaction_id = ?
                    ");
                    $stmt->execute([$refund['transaction_id']]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($result) {
                        if ($result['transaction_amount'] <= $result['refunded_amount']) {
                            $stmt = $pdo->prepare("UPDATE Payment_Transactions SET status = 'refunded' WHERE transaction_id = ?");
                            $stmt->execute([$refund['transaction_id']]);
                        } else if ($result['refunded_amount'] > 0) {
                            $stmt = $pdo->prepare("UPDATE Payment_Transactions SET status = 'partial_refund' WHERE transaction_id = ?");
                            $stmt->execute([$refund['transaction_id']]);
                        }
                    }
                    
                    // Cập nhật trạng thái đơn hàng
                    $stmt = $pdo->prepare("UPDATE Orders SET is_refunded = 1 WHERE order_id = ?");
                    $stmt->execute([$refund['order_id']]);
                }
                
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => $status === 'completed' ? 'Hoàn tiền thành công' : 'Đã từ chối yêu cầu hoàn tiền'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;
            
        case 'list-bank-accounts':
            // Liệt kê tài khoản ngân hàng
            $stmt = $pdo->prepare("
                SELECT * FROM Shop_Bank_Accounts
                ORDER BY is_default DESC, account_id DESC
            ");
            $stmt->execute();
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Định dạng lại dữ liệu
            foreach ($accounts as &$account) {
                $account['bank_account_id'] = $account['account_id'];
                $account['bank_name'] = $account['bank_name'];
                $account['account_name'] = $account['account_holder'];
                $account['account_number'] = $account['account_number'];
                $account['bank_logo'] = '/assets/img/banks/' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $account['bank_name'])) . '.png';
                $account['status'] = $account['status'];
            }
            
            // Lấy danh sách ngân hàng phổ biến để hiển thị trong dropdown
            $banks = [
                ['bank_id' => 1, 'name' => 'Vietcombank'],
                ['bank_id' => 2, 'name' => 'BIDV'],
                ['bank_id' => 3, 'name' => 'Vietinbank'],
                ['bank_id' => 4, 'name' => 'Techcombank'],
                ['bank_id' => 5, 'name' => 'ACB'],
                ['bank_id' => 6, 'name' => 'MBBank'],
                ['bank_id' => 7, 'name' => 'TPBank'],
                ['bank_id' => 8, 'name' => 'VPBank'],
                ['bank_id' => 9, 'name' => 'Sacombank'],
                ['bank_id' => 10, 'name' => 'Agribank']
            ];
            
            echo json_encode([
                'status' => 'success',
                'data' => $accounts,
                'banks' => $banks
            ]);
            break;
            
        case 'get-bank-account':
            // Lấy chi tiết tài khoản ngân hàng
            $accountId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            
            if (!$accountId) {
                throw new Exception('ID tài khoản không hợp lệ');
            }
            
            $stmt = $pdo->prepare("
                SELECT * FROM Shop_Bank_Accounts WHERE account_id = ?
            ");
            $stmt->execute([$accountId]);
            $account = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$account) {
                throw new Exception('Không tìm thấy tài khoản ngân hàng');
            }
            
            // Định dạng lại dữ liệu
            $account['bank_account_id'] = $account['account_id'];
            $account['bank_id'] = $account['account_id']; // Giả lập ID ngân hàng
            $account['account_name'] = $account['account_holder'];
            
            echo json_encode([
                'status' => 'success',
                'data' => $account
            ]);
            break;
            
        case 'save-bank-account':
            // Lưu tài khoản ngân hàng
            $accountId = filter_input(INPUT_POST, 'bank_account_id', FILTER_VALIDATE_INT);
            $bankName = filter_input(INPUT_POST, 'bank_id', FILTER_SANITIZE_STRING);
            $accountName = filter_input(INPUT_POST, 'account_name', FILTER_SANITIZE_STRING);
            $accountNumber = filter_input(INPUT_POST, 'account_number', FILTER_SANITIZE_STRING);
            $branch = filter_input(INPUT_POST, 'branch', FILTER_SANITIZE_STRING);
            $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
            
            if (!$bankName || !$accountName || !$accountNumber) {
                throw new Exception('Vui lòng điền đầy đủ thông tin bắt buộc');
            }
            
            // Xử lý tên ngân hàng - nếu nhận được ID thì lấy tên từ danh sách
            if (is_numeric($bankName)) {
                $bankId = (int)$bankName;
                $banks = [
                    1 => 'Vietcombank',
                    2 => 'BIDV',
                    3 => 'Vietinbank',
                    4 => 'Techcombank',
                    5 => 'ACB',
                    6 => 'MBBank',
                    7 => 'TPBank',
                    8 => 'VPBank',
                    9 => 'Sacombank',
                    10 => 'Agribank'
                ];
                $bankName = $banks[$bankId] ?? 'Unknown Bank';
            }
            
            $status = $status === 'active' ? 'active' : 'inactive';
            
            if ($accountId) {
                // Cập nhật
                $stmt = $pdo->prepare("
                    UPDATE Shop_Bank_Accounts 
                    SET bank_name = ?, account_holder = ?, account_number = ?, branch = ?, status = ?
                    WHERE account_id = ?
                ");
                $stmt->execute([$bankName, $accountName, $accountNumber, $branch, $status, $accountId]);
                
                $message = 'Cập nhật tài khoản ngân hàng thành công';
            } else {
                // Thêm mới
                $stmt = $pdo->prepare("
                    INSERT INTO Shop_Bank_Accounts (bank_name, account_holder, account_number, branch, status)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$bankName, $accountName, $accountNumber, $branch, $status]);
                
                $accountId = $pdo->lastInsertId();
                $message = 'Thêm tài khoản ngân hàng thành công';
            }
            
            echo json_encode([
                'status' => 'success',
                'message' => $message,
                'bank_account_id' => $accountId
            ]);
            break;
            
        case 'toggle-bank-account-status':
            // Bật/tắt trạng thái tài khoản ngân hàng
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['bank_account_id'])) {
                throw new Exception('ID tài khoản không hợp lệ');
            }
            
            $accountId = (int)$data['bank_account_id'];
            
            $stmt = $pdo->prepare("
                UPDATE Shop_Bank_Accounts 
                SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END
                WHERE account_id = ?
            ");
            $stmt->execute([$accountId]);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Cập nhật trạng thái tài khoản thành công'
            ]);
            break;
            
        case 'delete-bank-account':
            // Xóa tài khoản ngân hàng
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['bank_account_id'])) {
                throw new Exception('ID tài khoản không hợp lệ');
            }
            
            $accountId = (int)$data['bank_account_id'];
            
            // Kiểm tra xem tài khoản có đang là mặc định không
            $stmt = $pdo->prepare("SELECT is_default FROM Shop_Bank_Accounts WHERE account_id = ?");
            $stmt->execute([$accountId]);
            $isDefault = $stmt->fetchColumn();
            
            if ($isDefault) {
                throw new Exception('Không thể xóa tài khoản mặc định. Vui lòng đặt tài khoản khác làm mặc định trước khi xóa.');
            }
            
            // Kiểm tra xem tài khoản có đang được sử dụng trong giao dịch không
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM Bank_Transfer_Confirmations 
                WHERE bank_account LIKE ?
            ");
            $stmt->execute(['%' . $accountId . '%']);
            $usageCount = $stmt->fetchColumn();
            
            if ($usageCount > 0) {
                throw new Exception('Không thể xóa tài khoản ngân hàng đã được sử dụng trong giao dịch');
            }
            
            $stmt = $pdo->prepare("DELETE FROM Shop_Bank_Accounts WHERE account_id = ?");
            $stmt->execute([$accountId]);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Xóa tài khoản ngân hàng thành công'
            ]);
            break;
            
        case 'list-payment-methods':
            // Liệt kê phương thức thanh toán
            $paymentMethods = [
                [
                    'payment_method_id' => 1,
                    'code' => 'cod',
                    'name' => 'Thanh toán khi nhận hàng',
                    'description' => 'Thanh toán bằng tiền mặt khi nhận hàng',
                    'icon' => '/assets/img/payment/cod.png',
                    'fee' => 0,
                    'sort_order' => 1,
                    'status' => 'active'
                ],
                [
                    'payment_method_id' => 2,
                    'code' => 'bank_transfer',
                    'name' => 'Chuyển khoản ngân hàng',
                    'description' => 'Thanh toán bằng cách chuyển khoản qua tài khoản ngân hàng',
                    'icon' => '/assets/img/payment/bank.png',
                    'fee' => 0,
                    'sort_order' => 2,
                    'status' => 'active'
                ],
                [
                    'payment_method_id' => 3,
                    'code' => 'vnpay',
                    'name' => 'VNPay',
                    'description' => 'Thanh toán qua cổng thanh toán VNPay',
                    'icon' => '/assets/img/payment/vnpay.png',
                    'fee' => 0,
                    'sort_order' => 3,
                    'status' => 'active',
                    'settings' => json_encode([
                        'tmn_code' => '',
                        'secret_key' => ''
                    ])
                ],
                [
                    'payment_method_id' => 4,
                    'code' => 'momo',
                    'name' => 'MoMo',
                    'description' => 'Thanh toán qua ví điện tử MoMo',
                    'icon' => '/assets/img/payment/momo.png',
                    'fee' => 0,
                    'sort_order' => 4,
                    'status' => 'active',
                    'settings' => json_encode([
                        'partner_code' => '',
                        'access_key' => '',
                        'secret_key' => ''
                    ])
                ]
            ];
            
            echo json_encode([
                'status' => 'success',
                'data' => $paymentMethods
            ]);
            break;
            
        case 'get-payment-method':
            // Lấy chi tiết phương thức thanh toán
            $methodId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            
            if (!$methodId || $methodId < 1 || $methodId > 4) {
                throw new Exception('ID phương thức không hợp lệ');
            }
            
            $paymentMethods = [
                1 => [
                    'payment_method_id' => 1,
                    'code' => 'cod',
                    'name' => 'Thanh toán khi nhận hàng',
                    'description' => 'Thanh toán bằng tiền mặt khi nhận hàng',
                    'icon' => '/assets/img/payment/cod.png',
                    'fee' => 0,
                    'sort_order' => 1,
                    'status' => 'active'
                ],
                2 => [
                    'payment_method_id' => 2,
                    'code' => 'bank_transfer',
                    'name' => 'Chuyển khoản ngân hàng',
                    'description' => 'Thanh toán bằng cách chuyển khoản qua tài khoản ngân hàng',
                    'icon' => '/assets/img/payment/bank.png',
                    'fee' => 0,
                    'sort_order' => 2,
                    'status' => 'active'
                ],
                3 => [
                    'payment_method_id' => 3,
                    'code' => 'vnpay',
                    'name' => 'VNPay',
                    'description' => 'Thanh toán qua cổng thanh toán VNPay',
                    'icon' => '/assets/img/payment/vnpay.png',
                    'fee' => 0,
                    'sort_order' => 3,
                    'status' => 'active',
                    'settings' => json_encode([
                        'tmn_code' => '',
                        'secret_key' => ''
                    ])
                ],
                4 => [
                    'payment_method_id' => 4,
                    'code' => 'momo',
                    'name' => 'MoMo',
                    'description' => 'Thanh toán qua ví điện tử MoMo',
                    'icon' => '/assets/img/payment/momo.png',
                    'fee' => 0,
                    'sort_order' => 4,
                    'status' => 'active',
                    'settings' => json_encode([
                        'partner_code' => '',
                        'access_key' => '',
                        'secret_key' => ''
                    ])
                ]
            ];
            
            echo json_encode([
                'status' => 'success',
                'data' => $paymentMethods[$methodId]
            ]);
            break;
            
        case 'save-payment-method':
            // Lưu phương thức thanh toán
            $methodId = filter_input(INPUT_POST, 'payment_method_id', FILTER_VALIDATE_INT);
            $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
            $fee = filter_input(INPUT_POST, 'fee', FILTER_VALIDATE_FLOAT);
            $sortOrder = filter_input(INPUT_POST, 'sort_order', FILTER_VALIDATE_INT);
            $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
            
            // Xử lý cài đặt
            $settings = [];
            if (isset($_POST['settings']) && is_array($_POST['settings'])) {
                foreach ($_POST['settings'] as $key => $value) {
                    $settings[$key] = filter_var($value, FILTER_SANITIZE_STRING);
                }
            }
            
            $settingsJson = !empty($settings) ? json_encode($settings) : null;
            
            $status = $status === 'active' ? 'active' : 'inactive';
            
            // Mô phỏng lưu cài đặt (vì không có bảng thực)
            echo json_encode([
                'status' => 'success',
                'message' => 'Cập nhật phương thức thanh toán thành công',
                'data' => [
                    'payment_method_id' => $methodId,
                    'description' => $description,
                    'fee' => $fee,
                    'sort_order' => $sortOrder,
                    'status' => $status,
                    'settings' => $settingsJson
                ]
            ]);
            break;
            
        case 'toggle-payment-method-status':
            // Bật/tắt trạng thái phương thức thanh toán
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['payment_method_id'])) {
                throw new Exception('ID phương thức không hợp lệ');
            }
            
            $methodId = (int)$data['payment_method_id'];
            
            // Mô phỏng chuyển đổi trạng thái
            echo json_encode([
                'status' => 'success',
                'message' => 'Cập nhật trạng thái phương thức thanh toán thành công'
            ]);
            break;
            
        case 'dashboard-stats':
            // Thống kê cho dashboard
            $period = filter_input(INPUT_GET, 'period', FILTER_SANITIZE_STRING) ?: 'month';
            
            // Tạo câu truy vấn phù hợp với khoảng thời gian
            switch ($period) {
                case 'week':
                    $dateCondition = "WHERE transaction_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)";
                    break;
                case 'month':
                    $dateCondition = "WHERE transaction_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)";
                    break;
                case 'year':
                    $dateCondition = "WHERE transaction_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 1 YEAR)";
                    break;
                default:
                    $dateCondition = "WHERE transaction_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)";
            }
            
            // Tổng doanh thu
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(amount), 0) 
                FROM Payment_Transactions 
                $dateCondition AND status = 'success'
            ");
            $stmt->execute();
            $totalRevenue = $stmt->fetchColumn();
            
            // Số lượng giao dịch
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM Payment_Transactions 
                $dateCondition AND status = 'success'
            ");
            $stmt->execute();
            $transactionCount = $stmt->fetchColumn();
            
            // Số lượng hoàn tiền
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM Order_Refunds 
                WHERE created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
            ");
            $stmt->execute();
            $refundCount = $stmt->fetchColumn();
            
            // Tổng tiền hoàn
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(refund_amount), 0) 
                FROM Order_Refunds 
                WHERE created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY) 
                AND status = 'completed'
            ");
            $stmt->execute();
            $totalRefunded = $stmt->fetchColumn();
            
            // Thống kê theo phương thức thanh toán
            $stmt = $pdo->prepare("
                SELECT provider, COUNT(*) as count, SUM(amount) as total
                FROM Payment_Transactions
                $dateCondition AND status = 'success'
                GROUP BY provider
                ORDER BY total DESC
            ");
            $stmt->execute();
            $paymentMethodStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'status' => 'success',
                'data' => [
                    'total_revenue' => $totalRevenue,
                    'transaction_count' => $transactionCount,
                    'refund_count' => $refundCount,
                    'total_refunded' => $totalRefunded,
                    'payment_methods' => $paymentMethodStats
                ]
            ]);
            break;
            
        case 'get-available-payment-methods':
            // Lấy danh sách phương thức thanh toán khả dụng cho đơn hàng
            $orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
            
            if (!$orderId) {
                throw new Exception('ID đơn hàng không hợp lệ');
            }
            
            // Lấy thông tin đơn hàng
            $stmt = $pdo->prepare("
                SELECT * FROM Orders WHERE order_id = ?
            ");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                throw new Exception('Đơn hàng không tồn tại');
            }
            
            // Lấy phương thức thanh toán hiện tại của đơn hàng
            $currentPaymentMethod = $order['payment_method'];
            
            // Lấy danh sách các phương thức thanh toán khả dụng
            $paymentMethods = [
                [
                    'code' => 'cod',
                    'name' => 'Thanh toán khi nhận hàng',
                    'description' => 'Thanh toán bằng tiền mặt khi nhận hàng',
                    'icon' => '/assets/img/payment/cod.png',
                    'is_current' => $currentPaymentMethod === 'cod'
                ],
                [
                    'code' => 'bank_transfer',
                    'name' => 'Chuyển khoản ngân hàng',
                    'description' => 'Thanh toán bằng cách chuyển khoản qua tài khoản ngân hàng',
                    'icon' => '/assets/img/payment/bank.png',
                    'is_current' => $currentPaymentMethod === 'bank_transfer'
                ],
                [
                    'code' => 'vnpay',
                    'name' => 'VNPay',
                    'description' => 'Thanh toán qua cổng thanh toán VNPay',
                    'icon' => '/assets/img/payment/vnpay.png',
                    'is_current' => $currentPaymentMethod === 'vnpay'
                ],
                [
                    'code' => 'momo',
                    'name' => 'MoMo',
                    'description' => 'Thanh toán qua ví điện tử MoMo',
                    'icon' => '/assets/img/payment/momo.png',
                    'is_current' => $currentPaymentMethod === 'momo'
                ]
            ];
            
            // Nếu đơn hàng đã có thanh toán thành công, không cho phép thay đổi
            if ($order['payment_status'] === 'paid') {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Đơn hàng đã được thanh toán, không thể thay đổi phương thức thanh toán'
                ]);
                exit;
            }
            
            // Lấy danh sách tài khoản ngân hàng nếu cần
            $bankAccounts = [];
            if (in_array($currentPaymentMethod, ['bank_transfer']) || 
                (!$currentPaymentMethod || $currentPaymentMethod === 'pending')) {
                $stmt = $pdo->prepare("
                    SELECT * FROM Shop_Bank_Accounts
                    WHERE status = 'active'
                    ORDER BY is_default DESC, account_id ASC
                ");
                $stmt->execute();
                $bankAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Định dạng lại dữ liệu
                foreach ($bankAccounts as &$account) {
                    $account['bank_logo'] = '/assets/img/banks/' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $account['bank_name'])) . '.png';
                }
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => [
                    'payment_methods' => $paymentMethods,
                    'bank_accounts' => $bankAccounts,
                    'order_total' => $order['total_amount'],
                    'current_method' => $currentPaymentMethod
                ]
            ]);
            break;
            
        case 'process-payment':
            // Xử lý thanh toán đơn hàng
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['order_id']) || !isset($data['payment_method'])) {
                throw new Exception('Thiếu thông tin thanh toán');
            }
            
            $orderId = (int)$data['order_id'];
            $paymentMethod = $data['payment_method'];
            
            // Lấy thông tin đơn hàng
            $stmt = $pdo->prepare("SELECT * FROM Orders WHERE order_id = ?");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                throw new Exception('Đơn hàng không tồn tại');
            }
            
            // Kiểm tra trạng thái đơn hàng
            if ($order['payment_status'] === 'paid') {
                throw new Exception('Đơn hàng đã được thanh toán');
            }
            
            // Cập nhật phương thức thanh toán
            $stmt = $pdo->prepare("UPDATE Orders SET payment_method = ? WHERE order_id = ?");
            $stmt->execute([$paymentMethod, $orderId]);
            
            $responseData = [
                'order_id' => $orderId,
                'payment_method' => $paymentMethod
            ];
            
            // Xử lý tùy theo phương thức thanh toán
            switch ($paymentMethod) {
                case 'cod':
                    // Thanh toán khi nhận hàng - không cần xử lý gì thêm
                    $responseData['next_action'] = 'none';
                    $responseData['message'] = 'Đơn hàng sẽ được thanh toán khi nhận hàng';
                    break;
                    
                case 'bank_transfer':
                    // Thanh toán chuyển khoản - trả về thông tin tài khoản ngân hàng
                    $stmt = $pdo->prepare("
                        SELECT * FROM Shop_Bank_Accounts
                        WHERE status = 'active'
                        ORDER BY is_default DESC 
                        LIMIT 1
                    ");
                    $stmt->execute();
                    $bankAccount = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$bankAccount) {
                        throw new Exception('Không tìm thấy thông tin tài khoản ngân hàng');
                    }
                    
                    $responseData['next_action'] = 'show_bank_info';
                    $responseData['bank_info'] = [
                        'bank_name' => $bankAccount['bank_name'],
                        'account_name' => $bankAccount['account_holder'],
                        'account_number' => $bankAccount['account_number'],
                        'branch' => $bankAccount['branch'],
                        'transfer_amount' => $order['total_amount'],
                        'transfer_content' => 'DH' . $order['order_code']
                    ];
                    $responseData['message'] = 'Vui lòng chuyển khoản theo thông tin bên dưới';
                    break;
                    
                case 'vnpay':
                    // Thanh toán VNPay - tạo URL thanh toán
                    $responseData['next_action'] = 'redirect';
                    $responseData['redirect_url'] = '/payment/vnpay?order_id=' . $orderId;
                    $responseData['message'] = 'Chuyển hướng đến cổng thanh toán VNPay';
                    break;
                    
                case 'momo':
                    // Thanh toán MoMo - tạo URL thanh toán
                    $responseData['next_action'] = 'redirect';
                    $responseData['redirect_url'] = '/payment/momo?order_id=' . $orderId;
                    $responseData['message'] = 'Chuyển hướng đến cổng thanh toán MoMo';
                    break;
                    
                default:
                    throw new Exception('Phương thức thanh toán không hợp lệ');
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => $responseData
            ]);
            break;
            
        default:
            throw new Exception('Action không hợp lệ: ' . $action);
    }
} catch(Exception $e) {
    // Ensure clean output
    while (ob_get_level()) ob_end_clean();
    
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}

// Đảm bảo không có output nào sau JSON response
exit;