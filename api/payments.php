<?php
header('Content-Type: application/json');
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit();
}

// Kiểm tra đăng nhập và quyền
if (!isset($_SESSION['admin_user_id']) || !isset($_SESSION['admin_role'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

// Kiểm tra role
if (!in_array($_SESSION['admin_role'], ['admin', 'staff'])) {
    echo json_encode(['status' => 'error', 'message' => 'Insufficient permissions']);
    exit();
}

// Lấy hành động từ request
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
        case 'list-transactions':
        listTransactions();
        break;
    case 'get-transaction':
        getTransaction();
        break;
    case 'refund-transaction':
        refundTransaction();
        break;
    case 'list-bank-transfers':
        listBankTransfers();
        break;
    case 'get-bank-transfer':
        getBankTransfer();
        break;
    case 'update-bank-transfer':
        updateBankTransfer();
        break;
    case 'list-bank-accounts':
        listBankAccounts();
        break;
    case 'get-bank-account':
        getBankAccount();
        break;
    case 'save-bank-account':
        saveBankAccount();
        break;
    case 'delete-bank-account':
        deleteBankAccount();
        break;
    case 'set-default-bank-account':
        setDefaultBankAccount();
        break;
    case 'get-payment-statistics':
        getPaymentStatistics();
        break;
    case 'list-refunds':
        listRefunds();
        break;
    case 'get-refund':
        getRefund();
        break;
    case 'update-refund-status':
        updateRefundStatus();
        break;
    case 'sync-vnpay-transaction':
        syncVnPayTransaction();
        break;
    case 'list-vnpay-transactions':
        listVnPayTransactions();
        break;
    case 'sync-all-vnpay-transactions':
        syncAllVnPayTransactions();
        break;
    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
}

// Lấy danh sách các giao dịch thanh toán
function listTransactions() {
    global $pdo;
    
    // Pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $offset = ($page - 1) * $limit;
            
    // Filters
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    $provider = isset($_GET['provider']) ? $_GET['provider'] : '';
    $dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
    $dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
    
    try {
        // SQL cơ bản
        $sql = "SELECT pt.*, o.order_code, u.username, u.email, u.first_name, u.last_name 
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                LEFT JOIN Users u ON pt.user_id = u.user_id
                WHERE 1=1";
        
        $countSql = "SELECT COUNT(*) as total FROM Payment_Transactions pt
                     LEFT JOIN Orders o ON pt.order_id = o.order_id
                     LEFT JOIN Users u ON pt.user_id = u.user_id
                     WHERE 1=1";
        
            $params = [];
            
        // Thêm điều kiện tìm kiếm
        if (!empty($search)) {
            $searchTerm = "%$search%";
            $sql .= " AND (o.order_code LIKE ? OR pt.provider_transaction_id LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
            $countSql .= " AND (o.order_code LIKE ? OR pt.provider_transaction_id LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        if (!empty($status)) {
            $sql .= " AND pt.status = ?";
            $countSql .= " AND pt.status = ?";
                $params[] = $status;
            }
            
        if (!empty($provider)) {
            $sql .= " AND pt.provider = ?";
            $countSql .= " AND pt.provider = ?";
            $params[] = $provider;
        }
        
        if (!empty($dateFrom)) {
            $sql .= " AND DATE(pt.transaction_date) >= ?";
            $countSql .= " AND DATE(pt.transaction_date) >= ?";
            $params[] = $dateFrom;
        }
        
        if (!empty($dateTo)) {
            $sql .= " AND DATE(pt.transaction_date) <= ?";
            $countSql .= " AND DATE(pt.transaction_date) <= ?";
            $params[] = $dateTo;
        }
        
        // Thêm order by và limit cho query chính
        $sql .= " ORDER BY pt.transaction_date DESC LIMIT ?, ?";
        
        // Thực hiện query đếm tổng số bản ghi
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $totalCount = $countStmt->fetchColumn();
        
        // Cần tạo bản sao của mảng params để giữ nguyên các tham số gốc
        $queryParams = $params;
        // Thêm tham số limit và offset vào cuối mảng
        $queryParams[] = $offset;
        $queryParams[] = $limit;
        
        // Thực hiện query lấy dữ liệu
            $stmt = $pdo->prepare($sql);
        $stmt->execute($queryParams);
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        // Tính toán thông tin phân trang
        $totalPages = ceil($totalCount / $limit);
            
            echo json_encode([
                'status' => 'success',
                'data' => $transactions,
                'pagination' => [
                'total' => $totalCount,
                    'page' => $page,
                    'limit' => $limit,
                'total_pages' => $totalPages
            ]
        ]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Lấy thông tin chi tiết của một giao dịch
function getTransaction() {
    global $pdo;
    
    $transactionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($transactionId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid transaction ID']);
        return;
    }
    
    try {
        $sql = "SELECT pt.*, o.order_code, o.total as order_total, o.status as order_status,
                u.username, u.email, u.first_name, u.last_name 
                FROM Payment_Transactions pt
                LEFT JOIN Orders o ON pt.order_id = o.order_id
                LEFT JOIN Users u ON pt.user_id = u.user_id
                WHERE pt.transaction_id = ?";
        
        $stmt = $pdo->prepare($sql);
            $stmt->execute([$transactionId]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
            echo json_encode(['status' => 'error', 'message' => 'Transaction not found']);
            return;
        }
        
        echo json_encode(['status' => 'success', 'data' => $transaction]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Lấy danh sách xác nhận chuyển khoản
function listBankTransfers() {
    global $pdo;
    
    // Pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = ($page - 1) * $limit;
    
    // Filters
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    $dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
    $dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
    
    try {
        // SQL cơ bản
        $sql = "SELECT btc.*, o.order_code, o.total as order_total, 
                u.username, u.email, u.first_name, u.last_name 
                FROM Bank_Transfer_Confirmations btc
                LEFT JOIN Orders o ON btc.order_id = o.order_id
                LEFT JOIN Users u ON btc.user_id = u.user_id
                WHERE 1=1";
        
        $countSql = "SELECT COUNT(*) as total FROM Bank_Transfer_Confirmations btc
                     LEFT JOIN Orders o ON btc.order_id = o.order_id
                     LEFT JOIN Users u ON btc.user_id = u.user_id
                     WHERE 1=1";
        
            $params = [];
            
        // Thêm điều kiện tìm kiếm
        if (!empty($search)) {
            $searchTerm = "%$search%";
            $sql .= " AND (o.order_code LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
            $countSql .= " AND (o.order_code LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        if (!empty($status)) {
            $sql .= " AND btc.status = ?";
            $countSql .= " AND btc.status = ?";
                $params[] = $status;
            }
            
        if (!empty($dateFrom)) {
            $sql .= " AND DATE(btc.transfer_date) >= ?";
            $countSql .= " AND DATE(btc.transfer_date) >= ?";
            $params[] = $dateFrom;
        }
        
        if (!empty($dateTo)) {
            $sql .= " AND DATE(btc.transfer_date) <= ?";
            $countSql .= " AND DATE(btc.transfer_date) <= ?";
            $params[] = $dateTo;
        }
        
        // Thêm order by và limit cho query chính
        $sql .= " ORDER BY btc.created_at DESC LIMIT ?, ?";
        
        // Thực hiện query đếm tổng số bản ghi
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $totalCount = $countStmt->fetchColumn();
        
        // Cần tạo bản sao của mảng params để giữ nguyên các tham số gốc
        $queryParams = $params;
        // Thêm tham số limit và offset vào cuối mảng
        $queryParams[] = $offset;
        $queryParams[] = $limit;
        
        // Thực hiện query lấy dữ liệu
            $stmt = $pdo->prepare($sql);
        $stmt->execute($queryParams);
        $transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Tính toán thông tin phân trang
        $totalPages = ceil($totalCount / $limit);
            
            echo json_encode([
                'status' => 'success',
            'data' => $transfers,
                'pagination' => [
                'total' => $totalCount,
                    'page' => $page,
                    'limit' => $limit,
                'total_pages' => $totalPages
            ]
        ]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Cập nhật trạng thái xác nhận chuyển khoản
function updateBankTransfer() {
    global $pdo;
    
    // Nhận dữ liệu từ request
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['confirmation_id']) || !isset($data['status'])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
        return;
    }
    
    $confirmationId = (int)$data['confirmation_id'];
    $status = $data['status'];
    $adminNote = isset($data['admin_note']) ? $data['admin_note'] : '';
    $orderStatus = isset($data['order_status']) ? $data['order_status'] : '';
    
    // Validate status
    if (!in_array($status, ['pending', 'approved', 'rejected'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid status']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Lấy thông tin xác nhận chuyển khoản
        $stmt = $pdo->prepare("SELECT btc.*, o.status as order_status, o.payment_status 
                               FROM Bank_Transfer_Confirmations btc
                               JOIN Orders o ON btc.order_id = o.order_id
                               WHERE btc.confirmation_id = ?");
        $stmt->execute([$confirmationId]);
        $transfer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$transfer) {
            echo json_encode(['status' => 'error', 'message' => 'Bank transfer confirmation not found']);
            return;
        }
        
        // Cập nhật trạng thái xác nhận chuyển khoản
        $stmt = $pdo->prepare("UPDATE Bank_Transfer_Confirmations SET status = ?, admin_note = ?, updated_at = NOW() WHERE confirmation_id = ?");
        $stmt->execute([$status, $adminNote, $confirmationId]);
        
        // Nếu xác nhận thành công, cập nhật trạng thái đơn hàng và thanh toán
        if ($status === 'approved') {
            // Cập nhật trạng thái thanh toán của đơn hàng sang đã thanh toán
            $stmt = $pdo->prepare("UPDATE Orders SET payment_status = 'paid', updated_at = NOW() WHERE order_id = ?");
            $stmt->execute([$transfer['order_id']]);
            
            // Nếu có trạng thái đơn hàng mới, cập nhật trạng thái đơn hàng
            if (!empty($orderStatus) && in_array($orderStatus, ['pending', 'processing', 'shipping', 'completed'])) {
                $stmt = $pdo->prepare("UPDATE Orders SET status = ?, updated_at = NOW() WHERE order_id = ?");
                $stmt->execute([$orderStatus, $transfer['order_id']]);
                
                // Thêm vào lịch sử đơn hàng
                $stmt = $pdo->prepare("INSERT INTO Order_History (order_id, user_id, status, note) 
                                      VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    $transfer['order_id'],
                    $_SESSION['admin_user_id'],
                    $orderStatus,
                    'Cập nhật trạng thái đơn hàng sang ' . getOrderStatusText($orderStatus)
                ]);
            } else if ($transfer['order_status'] === 'pending') {
                // Nếu không cung cấp trạng thái mới và đơn hàng đang ở trạng thái chờ xử lý,
                // tự động chuyển sang trạng thái đang xử lý
                $stmt = $pdo->prepare("UPDATE Orders SET status = 'processing', updated_at = NOW() WHERE order_id = ?");
                $stmt->execute([$transfer['order_id']]);
                
                // Thêm vào lịch sử đơn hàng
                $stmt = $pdo->prepare("INSERT INTO Order_History (order_id, user_id, status, note) 
                                      VALUES (?, ?, 'processing', 'Tự động chuyển sang trạng thái đang xử lý sau khi xác nhận thanh toán')");
                $stmt->execute([
                    $transfer['order_id'],
                    $_SESSION['admin_user_id']
                ]);
            }
            
            // Thêm giao dịch thanh toán vào bảng Payment_Transactions
            $stmt = $pdo->prepare("INSERT INTO Payment_Transactions (
                                  order_id, user_id, provider, provider_transaction_id, amount, 
                                  currency, status, payment_method, bank_code, 
                                  response_message, transaction_date, created_at) 
                                  VALUES (?, ?, 'bank_transfer', ?, ?, 'VND', 'success', 
                                  'bank_transfer', ?, ?, NOW(), NOW())");
            $stmt->execute([
                $transfer['order_id'],
                $transfer['user_id'],
                'BT' . $transfer['confirmation_id'],
                $transfer['transfer_amount'],
                $transfer['bank_account'],
                'Xác nhận chuyển khoản thành công bởi quản trị viên: ' . $adminNote
            ]);
            
            // Thêm vào lịch sử đơn hàng
            $stmt = $pdo->prepare("INSERT INTO Order_History (order_id, user_id, status, note) 
                                 VALUES (?, ?, 'payment_confirmed', 'Xác nhận thanh toán chuyển khoản thành công')");
                $stmt->execute([
                $transfer['order_id'],
                    $_SESSION['admin_user_id']
                ]);
                
            $message = 'Đã xác nhận thanh toán chuyển khoản thành công';
            
        } elseif ($status === 'rejected') {
            // Thêm vào lịch sử đơn hàng
            $stmt = $pdo->prepare("INSERT INTO Order_History (order_id, user_id, status, note) 
                                 VALUES (?, ?, 'payment_rejected', ?)");
                $stmt->execute([
                $transfer['order_id'],
                    $_SESSION['admin_user_id'],
                'Từ chối xác nhận thanh toán chuyển khoản: ' . $adminNote
            ]);
            
            $message = 'Đã từ chối xác nhận thanh toán chuyển khoản';
            
        } elseif ($status === 'pending') {
            // Đặt lại trạng thái chuyển khoản về pending và ghi vào lịch sử
            $stmt = $pdo->prepare("INSERT INTO Order_History (order_id, user_id, status, note) 
                                 VALUES (?, ?, 'payment_pending', 'Đã hủy xác nhận thanh toán, đặt lại trạng thái thành chờ xử lý')");
            $stmt->execute([
                $transfer['order_id'],
                $_SESSION['admin_user_id']
            ]);
            
            $message = 'Đã hủy xác nhận thanh toán chuyển khoản';
        }
        
        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => $message]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Hàm hỗ trợ chuyển đổi trạng thái sang text
function getOrderStatusText($status) {
    $statusMap = [
        'pending' => 'Chờ xử lý',
        'processing' => 'Đang xử lý',
        'shipping' => 'Đang giao hàng',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy'
    ];
    
    return $statusMap[$status] ?? $status;
}

// Lấy danh sách tài khoản ngân hàng của cửa hàng
function listBankAccounts() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM Shop_Bank_Accounts ORDER BY is_default DESC, bank_name ASC");
            $stmt->execute();
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        echo json_encode(['status' => 'success', 'data' => $accounts]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Lấy thông tin chi tiết của một tài khoản ngân hàng
function getBankAccount() {
    global $pdo;
    
    $accountId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($accountId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid account ID']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM Shop_Bank_Accounts WHERE account_id = ?");
            $stmt->execute([$accountId]);
            $account = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$account) {
            echo json_encode(['status' => 'error', 'message' => 'Bank account not found']);
            return;
        }
        
        echo json_encode(['status' => 'success', 'data' => $account]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Lưu thông tin tài khoản ngân hàng (thêm mới hoặc cập nhật)
function saveBankAccount() {
    global $pdo;

    // Nhận dữ liệu từ request - hỗ trợ cả JSON và form data
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        $data = $_POST;
    }

    // Validate dữ liệu
    if (!isset($data['bank_name']) || !isset($data['account_number']) || !isset($data['account_holder'])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
        return;
    }

    $accountId = isset($data['account_id']) ? (int)$data['account_id'] : 0;
    $bankName = $data['bank_name'];
    $accountNumber = $data['account_number'];
    $accountHolder = $data['account_holder'];
    $branch = isset($data['branch']) ? $data['branch'] : '';
    $isDefault = isset($data['is_default']) ? (int)$data['is_default'] : 0;
    $status = isset($data['status']) ? $data['status'] : 'active';

    // Xử lý QR image - hỗ trợ cả base64 và file upload
    $qrImage = null;
    if (isset($data['qr_image']) && !empty($data['qr_image'])) {
        $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/qrcodes/';

        // Tạo thư mục nếu chưa tồn tại
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Kiểm tra xem là base64 hay file upload
        if (strpos($data['qr_image'], 'data:image/') === 0) {
            // Xử lý base64 image
            $base64Data = $data['qr_image'];
            $imageData = explode(',', $base64Data);
            $imageType = explode(';', explode(':', $imageData[0])[1])[0];
            $imageExtension = str_replace('image/', '', $imageType);

            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array(strtolower($imageExtension), $allowedTypes)) {
                echo json_encode(['status' => 'error', 'message' => 'Chỉ chấp nhận file ảnh có định dạng JPG, JPEG, PNG, GIF hoặc WEBP']);
                return;
            }

            $newFileName = 'qrcode_' . time() . '_' . uniqid() . '.' . $imageExtension;
            $uploadPath = $uploadDir . $newFileName;
            $qrImage = '/uploads/qrcodes/' . $newFileName;

            // Decode và lưu file
            $decodedData = base64_decode($imageData[1]);
            if (!file_put_contents($uploadPath, $decodedData)) {
                echo json_encode(['status' => 'error', 'message' => 'Có lỗi xảy ra khi tải lên file. Vui lòng thử lại']);
                return;
            }
        } elseif (isset($_FILES['qr_image']) && $_FILES['qr_image']['error'] === UPLOAD_ERR_OK) {
            // Xử lý file upload truyền thống
            $fileExtension = pathinfo($_FILES['qr_image']['name'], PATHINFO_EXTENSION);
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            if (!in_array(strtolower($fileExtension), $allowedTypes)) {
                echo json_encode(['status' => 'error', 'message' => 'Chỉ chấp nhận file ảnh có định dạng JPG, JPEG, PNG, GIF hoặc WEBP']);
                return;
            }

            $newFileName = 'qrcode_' . time() . '_' . uniqid() . '.' . $fileExtension;
            $uploadPath = $uploadDir . $newFileName;
            $qrImage = '/uploads/qrcodes/' . $newFileName;

            // Di chuyển file tạm thời đến thư mục đích
            if (!move_uploaded_file($_FILES['qr_image']['tmp_name'], $uploadPath)) {
                echo json_encode(['status' => 'error', 'message' => 'Có lỗi xảy ra khi tải lên file. Vui lòng thử lại']);
                return;
            }
        }
    }
    
    try {
        $pdo->beginTransaction();
        
        // Nếu tài khoản này được đặt làm mặc định, cập nhật tất cả tài khoản khác thành không mặc định
            if ($isDefault) {
            $stmt = $pdo->prepare("UPDATE Shop_Bank_Accounts SET is_default = 0");
            $stmt->execute();
        }
        
        if ($accountId > 0) {
            // Cập nhật tài khoản hiện có
            $stmt = $pdo->prepare("UPDATE Shop_Bank_Accounts
                                 SET bank_name = ?, account_number = ?, account_holder = ?, 
                                     branch = ?, qr_image = ?, is_default = ?, status = ?, 
                                     updated_at = NOW()
                                 WHERE account_id = ?");
            $stmt->execute([
                $bankName, $accountNumber, $accountHolder, 
                $branch, $qrImage, $isDefault, $status, 
                $accountId
            ]);
            
            $message = 'Bank account updated successfully';
        } else {
            // Thêm tài khoản mới
            $stmt = $pdo->prepare("INSERT INTO Shop_Bank_Accounts
                                (bank_name, account_number, account_holder, branch, qr_image, is_default, status)
                                VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $bankName, $accountNumber, $accountHolder, 
                $branch, $qrImage, $isDefault, $status
            ]);
            
            $accountId = $pdo->lastInsertId();
            $message = 'Bank account added successfully';
        }
        
        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => $message, 'account_id' => $accountId]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Xóa tài khoản ngân hàng
function deleteBankAccount() {
    global $pdo;
    
    // Nhận dữ liệu từ request
            $data = json_decode(file_get_contents('php://input'), true);
            
    if (!isset($data['account_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing account ID']);
        return;
    }
    
    $accountId = (int)$data['account_id'];
    
    try {
        // Kiểm tra xem tài khoản có tồn tại không
        $stmt = $pdo->prepare("SELECT * FROM Shop_Bank_Accounts WHERE account_id = ?");
        $stmt->execute([$accountId]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$account) {
            echo json_encode(['status' => 'error', 'message' => 'Bank account not found']);
            return;
        }
        
        // Nếu đây là tài khoản mặc định, không cho phép xóa
        if ($account['is_default'] == 1) {
            echo json_encode(['status' => 'error', 'message' => 'Không thể xóa tài khoản ngân hàng mặc định']);
            return;
        }
        
        // Xóa tài khoản
        $stmt = $pdo->prepare("DELETE FROM Shop_Bank_Accounts WHERE account_id = ?");
        $stmt->execute([$accountId]);
        
        echo json_encode(['status' => 'success', 'message' => 'Bank account deleted successfully']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Đặt tài khoản ngân hàng làm mặc định
function setDefaultBankAccount() {
    global $pdo;
    
    // Nhận dữ liệu từ request
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['account_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing account ID']);
        return;
    }
    
    $accountId = (int)$data['account_id'];
    
    try {
        $pdo->beginTransaction();
        
        // Kiểm tra xem tài khoản có tồn tại không
        $stmt = $pdo->prepare("SELECT * FROM Shop_Bank_Accounts WHERE account_id = ?");
        $stmt->execute([$accountId]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$account) {
            echo json_encode(['status' => 'error', 'message' => 'Bank account not found']);
            return;
        }
        
        // Cập nhật tất cả tài khoản không phải là mặc định
        $stmt = $pdo->prepare("UPDATE Shop_Bank_Accounts SET is_default = 0");
        $stmt->execute();
        
        // Đặt tài khoản này làm mặc định
        $stmt = $pdo->prepare("UPDATE Shop_Bank_Accounts SET is_default = 1 WHERE account_id = ?");
        $stmt->execute([$accountId]);
        
        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Default bank account set successfully']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Thêm endpoint mới để lấy chi tiết xác nhận chuyển khoản
function getBankTransfer() {
    global $pdo;
    
    $confirmationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($confirmationId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid confirmation ID']);
        return;
    }
    
    try {
        $sql = "SELECT btc.*, o.order_code, o.total as order_total, o.status as order_status,
                u.username, u.email, u.first_name, u.last_name 
                FROM Bank_Transfer_Confirmations btc
                LEFT JOIN Orders o ON btc.order_id = o.order_id
                LEFT JOIN Users u ON btc.user_id = u.user_id
                WHERE btc.confirmation_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$confirmationId]);
        $transfer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$transfer) {
            echo json_encode(['status' => 'error', 'message' => 'Bank transfer confirmation not found']);
            return;
        }
        
        echo json_encode(['status' => 'success', 'data' => $transfer]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Hàm xử lý hoàn tiền
function refundTransaction() {
    global $pdo;
    
    // Nhận dữ liệu từ request
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['transaction_id']) || !isset($data['refund_amount'])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
        return;
    }
    
    $transactionId = (int)$data['transaction_id'];
    $refundAmount = (float)$data['refund_amount'];
    $reason = isset($data['reason']) ? $data['reason'] : '';
    $note = isset($data['note']) ? $data['note'] : '';
    
    if ($refundAmount <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Refund amount must be greater than 0']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Lấy thông tin giao dịch thanh toán
        $stmt = $pdo->prepare("SELECT * FROM Payment_Transactions WHERE transaction_id = ?");
        $stmt->execute([$transactionId]);
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$transaction) {
            echo json_encode(['status' => 'error', 'message' => 'Transaction not found']);
            return;
        }
        
        // Kiểm tra trạng thái giao dịch
        if ($transaction['status'] !== 'success') {
            echo json_encode(['status' => 'error', 'message' => 'Cannot refund transaction with status: ' . $transaction['status']]);
            return;
        }
        
        // Kiểm tra số tiền hoàn lại không vượt quá số tiền giao dịch
        if ($refundAmount > $transaction['amount']) {
            echo json_encode(['status' => 'error', 'message' => 'Refund amount cannot exceed transaction amount']);
            return;
        }
        
        // Cập nhật trạng thái giao dịch gốc
        $newStatus = ($refundAmount < $transaction['amount']) ? 'partial_refund' : 'refunded';
        $stmt = $pdo->prepare("UPDATE Payment_Transactions SET status = ? WHERE transaction_id = ?");
        $stmt->execute([$newStatus, $transactionId]);
        
        // Tạo giao dịch hoàn tiền mới
        $stmt = $pdo->prepare("INSERT INTO Payment_Transactions (
                                order_id, user_id, provider, provider_transaction_id, amount,
                                currency, status, payment_method, bank_code, response_message,
                                transaction_date, created_at) 
                                VALUES (?, ?, ?, ?, ?, ?, 'success', ?, ?, ?, NOW(), NOW())");
        $stmt->execute([
            $transaction['order_id'],
            $transaction['user_id'],
            $transaction['provider'],
            'REFUND-' . $transaction['provider_transaction_id'],
            -$refundAmount, // Giá trị âm để thể hiện hoàn tiền
            $transaction['currency'],
            $transaction['payment_method'],
            $transaction['bank_code'],
            'Hoàn tiền cho giao dịch #' . $transaction['transaction_id'] . ': ' . $reason
        ]);
        
        $refundTransactionId = $pdo->lastInsertId();
        
        // Cập nhật trạng thái thanh toán của đơn hàng nếu cần
        if ($newStatus === 'refunded') {
            $stmt = $pdo->prepare("UPDATE Orders SET payment_status = 'refunded', updated_at = NOW() WHERE order_id = ?");
            $stmt->execute([$transaction['order_id']]);
        }
        
        // Tạo bản ghi hoàn tiền
        $stmt = $pdo->prepare("INSERT INTO Order_Refunds (
                                order_id, transaction_id, user_id, refund_amount, refund_reason,
                                refund_method, admin_note, status, processed_by, processing_date) 
                                VALUES (?, ?, ?, ?, ?, 'payment_reversal', ?, 'completed', ?, NOW())");
        $stmt->execute([
            $transaction['order_id'],
            $transactionId,
            $transaction['user_id'],
            $refundAmount,
            $reason,
            $note,
            $_SESSION['admin_user_id']
        ]);
        
        $refundId = $pdo->lastInsertId();
        
        // Thêm vào lịch sử hoàn tiền
        $stmt = $pdo->prepare("INSERT INTO Refund_History (refund_id, user_id, status, note) 
                               VALUES (?, ?, 'completed', ?)");
        $stmt->execute([
            $refundId,
            $_SESSION['admin_user_id'],
            'Hoàn tiền thành công: ' . $reason
        ]);
        
        // Thêm vào lịch sử đơn hàng
        $stmt = $pdo->prepare("INSERT INTO Order_History (order_id, user_id, status, note) 
                               VALUES (?, ?, 'payment_refunded', ?)");
        $stmt->execute([
            $transaction['order_id'],
            $_SESSION['admin_user_id'],
            'Hoàn tiền ' . number_format($refundAmount, 0, ',', '.') . 'đ: ' . $reason
        ]);
        
        $pdo->commit();
        echo json_encode([
            'status' => 'success', 
            'message' => 'Refund processed successfully',
            'refund_id' => $refundId,
            'refund_transaction_id' => $refundTransactionId
        ]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Thêm hàm mới để đồng bộ giao dịch VNPay
function syncVnPayTransaction() {
    global $pdo;
    
    // Nhận dữ liệu từ request
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['order_code']) || !isset($data['transaction_data'])) {
        echo json_encode(['status' => 'error', 'message' => 'Thiếu thông tin giao dịch']);
        return;
    }
    
    $orderCode = $data['order_code'];
    $transactionData = $data['transaction_data'];
    $adminNote = isset($data['admin_note']) ? $data['admin_note'] : '';
    $updateOrderStatus = isset($data['update_order_status']) ? (bool)$data['update_order_status'] : false;
    $newOrderStatus = isset($data['order_status']) ? $data['order_status'] : '';
    
    try {
        $pdo->beginTransaction();
        
        // Tìm đơn hàng
        $stmt = $pdo->prepare("SELECT * FROM Orders WHERE order_code = ?");
        $stmt->execute([$orderCode]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            throw new Exception('Không tìm thấy đơn hàng');
        }
        
        // Kiểm tra xem đã có giao dịch VNPay cho đơn hàng này chưa
        $stmt = $pdo->prepare("
            SELECT * FROM Payment_Transactions 
            WHERE order_id = ? AND provider = 'vnpay' AND provider_transaction_id = ?
        ");
        $stmt->execute([$order['order_id'], $transactionData['vnp_TransactionNo']]);
        $existingTransaction = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existingTransaction) {
            // Cập nhật giao dịch hiện có
            $stmt = $pdo->prepare("
                UPDATE Payment_Transactions
                SET status = ?, response_message = ?, raw_response = ?, updated_at = NOW()
                WHERE transaction_id = ?
            ");
            
            $status = ($transactionData['vnp_ResponseCode'] === '00') ? 'success' : 'failed';
            $responseMessage = $adminNote ?: 'Cập nhật thủ công từ quản trị viên';
            
            $stmt->execute([
                $status,
                $responseMessage,
                json_encode($transactionData),
                $existingTransaction['transaction_id']
            ]);
            
            $transactionId = $existingTransaction['transaction_id'];
        } else {
            // Tạo giao dịch mới
            $stmt = $pdo->prepare("
                INSERT INTO Payment_Transactions (
                    order_id, user_id, provider, provider_transaction_id,
                    amount, currency, status, payment_method, bank_code,
                    response_code, response_message, raw_response, transaction_date
                ) VALUES (
                    ?, ?, 'vnpay', ?, ?, 'VND', ?, ?, ?, ?, ?, ?, ?
                )
            ");
            
            $status = ($transactionData['vnp_ResponseCode'] === '00') ? 'success' : 'failed';
            $responseMessage = $adminNote ?: (($status === 'success') ? 'Thanh toán thành công' : 'Thanh toán thất bại');
            $amount = isset($transactionData['vnp_Amount']) ? (int)$transactionData['vnp_Amount'] / 100 : $order['total'];
            $bankCode = isset($transactionData['vnp_BankCode']) ? $transactionData['vnp_BankCode'] : '';
            $responseCode = isset($transactionData['vnp_ResponseCode']) ? $transactionData['vnp_ResponseCode'] : '';
            $transactionDate = isset($transactionData['vnp_PayDate']) ? 
                date('Y-m-d H:i:s', strtotime(substr($transactionData['vnp_PayDate'], 0, 4) . '-' . 
                substr($transactionData['vnp_PayDate'], 4, 2) . '-' . 
                substr($transactionData['vnp_PayDate'], 6, 2) . ' ' . 
                substr($transactionData['vnp_PayDate'], 8, 2) . ':' . 
                substr($transactionData['vnp_PayDate'], 10, 2) . ':' . 
                substr($transactionData['vnp_PayDate'], 12, 2))) : 
                date('Y-m-d H:i:s');
            
            $stmt->execute([
                $order['order_id'],
                $order['user_id'],
                $transactionData['vnp_TransactionNo'],
                $amount,
                $status,
                $bankCode,
                $responseCode,
                $responseMessage,
                json_encode($transactionData),
                $transactionDate
            ]);
            
            $transactionId = $pdo->lastInsertId();
        }
        
        // Cập nhật trạng thái thanh toán của đơn hàng
        $paymentStatus = ($transactionData['vnp_ResponseCode'] === '00') ? 'paid' : 'failed';
        $stmt = $pdo->prepare("UPDATE Orders SET payment_status = ?, updated_at = NOW() WHERE order_id = ?");
        $stmt->execute([$paymentStatus, $order['order_id']]);
        
        // Thêm vào lịch sử đơn hàng
        $stmt = $pdo->prepare("
            INSERT INTO Order_History (order_id, user_id, status, note)
            VALUES (?, ?, ?, ?)
        ");
        
        $historyStatus = ($paymentStatus === 'paid') ? 'payment_confirmed' : 'payment_failed';
        $historyNote = ($paymentStatus === 'paid') ? 
            'Thanh toán VNPay thành công, mã giao dịch: ' . $transactionData['vnp_TransactionNo'] : 
            'Thanh toán VNPay thất bại, mã lỗi: ' . $transactionData['vnp_ResponseCode'];
        
        if ($adminNote) {
            $historyNote .= ' - Ghi chú admin: ' . $adminNote;
        }
        
        $stmt->execute([
            $order['order_id'],
            isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null,
            $historyStatus,
            $historyNote
        ]);
        
        // Cập nhật trạng thái đơn hàng nếu được yêu cầu
        if ($updateOrderStatus && $newOrderStatus && $paymentStatus === 'paid') {
            $stmt = $pdo->prepare("UPDATE Orders SET status = ?, updated_at = NOW() WHERE order_id = ?");
            $stmt->execute([$newOrderStatus, $order['order_id']]);
            
            // Thêm vào lịch sử đơn hàng
            $stmt = $pdo->prepare("
                INSERT INTO Order_History (order_id, user_id, status, note)
                VALUES (?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $order['order_id'],
                isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null,
                $newOrderStatus,
                'Cập nhật trạng thái đơn hàng sang "' . getOrderStatusText($newOrderStatus) . '" sau khi xác nhận thanh toán VNPay'
            ]);
        }
        
        $pdo->commit();
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Đã cập nhật thông tin giao dịch VNPay thành công',
            'transaction_id' => $transactionId,
            'payment_status' => $paymentStatus,
            'order_status' => $order['status']
        ]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Lỗi cơ sở dữ liệu: ' . $e->getMessage()]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// Hàm hỗ trợ format ngày giờ VNPay
function formatVnPayDate($vnpayDate) {
    if (!$vnpayDate || strlen($vnpayDate) < 14) {
        return date('Y-m-d H:i:s');
    }
    
    try {
        $year = substr($vnpayDate, 0, 4);
        $month = substr($vnpayDate, 4, 2);
        $day = substr($vnpayDate, 6, 2);
        $hour = substr($vnpayDate, 8, 2);
        $minute = substr($vnpayDate, 10, 2);
        $second = substr($vnpayDate, 12, 2);
        
        return "$year-$month-$day $hour:$minute:$second";
    } catch (Exception $e) {
        return date('Y-m-d H:i:s');
    }
}

/**
 * List VNPay transactions with search and filter options
 */
function listVnPayTransactions() {
    // Ensure user has appropriate permissions
    if (!isAdmin() && !isStaff()) {
        sendError('Unauthorized', 403);
    }

    global $pdo;
    
    // Get filtering parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    $dateFrom = $_GET['date_from'] ?? '';
    $dateTo = $_GET['date_to'] ?? '';
    
    // Calculate offset for pagination
    $offset = ($page - 1) * $limit;
    
    // Build base query
    $query = "
        SELECT 
            pt.transaction_id,
            pt.order_id,
            o.order_code,
            pt.user_id,
            u.username,
            CONCAT(u.first_name, ' ', u.last_name) as customer_name,
            pt.provider_transaction_id,
            pt.amount,
            pt.status,
            pt.bank_code,
            pt.payment_method,
            pt.transaction_date
        FROM 
            Payment_Transactions pt
        LEFT JOIN 
            Orders o ON pt.order_id = o.order_id
        LEFT JOIN 
            Users u ON pt.user_id = u.user_id
        WHERE 
            pt.provider = 'vnpay'
    ";
    
    // Add search conditions
    $params = [];
    $conditions = [];
    
    if (!empty($search)) {
        $conditions[] = "(o.order_code LIKE ? OR pt.provider_transaction_id LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($status)) {
        $conditions[] = "pt.status = ?";
        $params[] = $status;
    }
    
    if (!empty($dateFrom)) {
        $conditions[] = "DATE(pt.transaction_date) >= ?";
        $params[] = $dateFrom;
    }
    
    if (!empty($dateTo)) {
        $conditions[] = "DATE(pt.transaction_date) <= ?";
        $params[] = $dateTo;
    }
    
    // Combine all conditions
    if (!empty($conditions)) {
        $query .= " AND " . implode(" AND ", $conditions);
    }
    
    // Add order by
    $query .= " ORDER BY pt.transaction_date DESC";
    
    // Get total record count for pagination
    $countQuery = str_replace("SELECT 
            pt.transaction_id,
            pt.order_id,
            o.order_code,
            pt.user_id,
            u.username,
            CONCAT(u.first_name, ' ', u.last_name) as customer_name,
            pt.provider_transaction_id,
            pt.amount,
            pt.status,
            pt.bank_code,
            pt.payment_method,
            pt.transaction_date", "SELECT COUNT(*)", $query);
    
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalRecords = $stmt->fetchColumn();
    
    // Add pagination
    $query .= " LIMIT ?, ?";
    $params[] = $offset;
    $params[] = $limit;
    
    // Execute the query
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the results
    foreach ($transactions as &$transaction) {
        // Format date
        $transaction['transaction_date'] = date('d/m/Y H:i:s', strtotime($transaction['transaction_date']));
        // Format amount
        $transaction['amount_formatted'] = number_format($transaction['amount'], 0, ',', '.') . ' ₫';
    }
    
    // Return data
    sendResponse([
        'transactions' => $transactions,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $totalRecords,
            'pages' => ceil($totalRecords / $limit)
        ]
    ]);
}

/**
 * Sync all VNPay transactions with VNPay system
 * Note: This is a placeholder function. In a real implementation,
 * you would integrate with VNPay's API to synchronize transaction statuses.
 */
function syncAllVnPayTransactions() {
    // Ensure user has appropriate permissions
    if (!isAdmin()) {
        sendError('Unauthorized', 403);
    }

    // In a real implementation, this would call VNPay's API
    // For now, just return a success message
    sendResponse([
        'message' => 'All VNPay transactions have been queued for synchronization',
        'synced_count' => 0
    ]);
}

/**
 * Get payment statistics
 */
function getPaymentStatistics() {
    global $pdo;

    try {
        // Get total transactions and amounts
        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) as total_transactions,
                SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as total_success_amount,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as total_failed_transactions,
                SUM(CASE WHEN status = 'refunded' THEN 1 ELSE 0 END) as total_refunded_transactions
            FROM Payment_Transactions
            WHERE DATE(transaction_date) = CURDATE()
        ");
        $stmt->execute();
        $todayStats = $stmt->fetch(PDO::FETCH_ASSOC);

        // Get monthly statistics
        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) as monthly_transactions,
                SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as monthly_success_amount
            FROM Payment_Transactions
            WHERE MONTH(transaction_date) = MONTH(CURDATE()) AND YEAR(transaction_date) = YEAR(CURDATE())
        ");
        $stmt->execute();
        $monthlyStats = $stmt->fetch(PDO::FETCH_ASSOC);

        // Get statistics by provider
        $stmt = $pdo->prepare("
            SELECT
                provider,
                COUNT(*) as transaction_count,
                SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as total_amount
            FROM Payment_Transactions
            WHERE DATE(transaction_date) = CURDATE()
            GROUP BY provider
        ");
        $stmt->execute();
        $providerStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        sendResponse([
            'today' => [
                'total_transactions' => (int)$todayStats['total_transactions'],
                'total_success_amount' => (float)$todayStats['total_success_amount'],
                'total_failed_transactions' => (int)$todayStats['total_failed_transactions'],
                'total_refunded_transactions' => (int)$todayStats['total_refunded_transactions']
            ],
            'monthly' => [
                'total_transactions' => (int)$monthlyStats['monthly_transactions'],
                'total_success_amount' => (float)$monthlyStats['monthly_success_amount']
            ],
            'by_provider' => $providerStats
        ]);
    } catch (PDOException $e) {
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}

/**
 * List refunds with pagination and filters
 */
function listRefunds() {
    global $pdo;

    // Pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = ($page - 1) * $limit;

    // Filters
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    $dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
    $dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';

    try {
        // Build query
        $sql = "
            SELECT
                r.*,
                o.order_code,
                u.username,
                u.email,
                u.first_name,
                u.last_name,
                pt.provider_transaction_id,
                pt.amount as original_amount
            FROM Order_Refunds r
            LEFT JOIN Orders o ON r.order_id = o.order_id
            LEFT JOIN Users u ON r.user_id = u.user_id
            LEFT JOIN Payment_Transactions pt ON r.transaction_id = pt.transaction_id
            WHERE 1=1
        ";

        $countSql = "
            SELECT COUNT(*) as total
            FROM Order_Refunds r
            LEFT JOIN Orders o ON r.order_id = o.order_id
            LEFT JOIN Users u ON r.user_id = u.user_id
            WHERE 1=1
        ";

        $params = [];

        // Add search conditions
        if (!empty($search)) {
            $searchTerm = "%$search%";
            $sql .= " AND (o.order_code LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
            $countSql .= " AND (o.order_code LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }

        if (!empty($status)) {
            $sql .= " AND r.status = ?";
            $countSql .= " AND r.status = ?";
            $params[] = $status;
        }

        if (!empty($dateFrom)) {
            $sql .= " AND DATE(r.processing_date) >= ?";
            $countSql .= " AND DATE(r.processing_date) >= ?";
            $params[] = $dateFrom;
        }

        if (!empty($dateTo)) {
            $sql .= " AND DATE(r.processing_date) <= ?";
            $countSql .= " AND DATE(r.processing_date) <= ?";
            $params[] = $dateTo;
        }

        // Add order by and limit
        $sql .= " ORDER BY r.processing_date DESC LIMIT ?, ?";
        $queryParams = array_merge($params, [$offset, $limit]);

        // Get total count
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $totalCount = $countStmt->fetchColumn();

        // Get refunds
        $stmt = $pdo->prepare($sql);
        $stmt->execute($queryParams);
        $refunds = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format data
        foreach ($refunds as &$refund) {
            $refund['processing_date'] = date('d/m/Y H:i:s', strtotime($refund['processing_date']));
            $refund['refund_amount_formatted'] = number_format($refund['refund_amount'], 0, ',', '.') . ' ₫';
            $refund['original_amount_formatted'] = number_format($refund['original_amount'], 0, ',', '.') . ' ₫';
        }

        sendResponse([
            'refunds' => $refunds,
            'pagination' => [
                'total' => (int)$totalCount,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($totalCount / $limit)
            ]
        ]);
    } catch (PDOException $e) {
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}

/**
 * Get refund details
 */
function getRefund() {
    global $pdo;

    $refundId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($refundId <= 0) {
        sendError('Invalid refund ID', 400);
        return;
    }

    try {
        $sql = "
            SELECT
                r.*,
                o.order_code,
                u.username,
                u.email,
                u.first_name,
                u.last_name,
                pt.provider_transaction_id,
                pt.amount as original_amount,
                pt.provider,
                pt.payment_method
            FROM Order_Refunds r
            LEFT JOIN Orders o ON r.order_id = o.order_id
            LEFT JOIN Users u ON r.user_id = u.user_id
            LEFT JOIN Payment_Transactions pt ON r.transaction_id = pt.transaction_id
            WHERE r.refund_id = ?
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$refundId]);
        $refund = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$refund) {
            sendError('Refund not found', 404);
            return;
        }

        // Get refund history
        $stmt = $pdo->prepare("
            SELECT * FROM Refund_History
            WHERE refund_id = ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$refundId]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format data
        $refund['processing_date'] = date('d/m/Y H:i:s', strtotime($refund['processing_date']));
        $refund['refund_amount_formatted'] = number_format($refund['refund_amount'], 0, ',', '.') . ' ₫';
        $refund['original_amount_formatted'] = number_format($refund['original_amount'], 0, ',', '.') . ' ₫';

        foreach ($history as &$item) {
            $item['created_at'] = date('d/m/Y H:i:s', strtotime($item['created_at']));
        }

        sendResponse([
            'refund' => $refund,
            'history' => $history
        ]);
    } catch (PDOException $e) {
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}

/**
 * Update refund status
 */
function updateRefundStatus() {
    global $pdo;

    // Get data from request
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['refund_id']) || !isset($data['status'])) {
        sendError('Missing required parameters', 400);
        return;
    }

    $refundId = (int)$data['refund_id'];
    $status = $data['status'];
    $note = isset($data['note']) ? $data['note'] : '';

    // Validate status
    if (!in_array($status, ['pending', 'processing', 'completed', 'cancelled'])) {
        sendError('Invalid status', 400);
        return;
    }

    try {
        $pdo->beginTransaction();

        // Get current refund
        $stmt = $pdo->prepare("SELECT * FROM Order_Refunds WHERE refund_id = ?");
        $stmt->execute([$refundId]);
        $refund = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$refund) {
            sendError('Refund not found', 404);
            return;
        }

        // Update refund status
        $stmt = $pdo->prepare("
            UPDATE Order_Refunds
            SET status = ?, updated_at = NOW()
            WHERE refund_id = ?
        ");
        $stmt->execute([$status, $refundId]);

        // Add to refund history
        $stmt = $pdo->prepare("
            INSERT INTO Refund_History (refund_id, user_id, status, note)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $refundId,
            $_SESSION['admin_user_id'],
            $status,
            $note ?: 'Status updated to ' . $status
        ]);

        // If refund is completed, update payment transaction status
        if ($status === 'completed') {
            $stmt = $pdo->prepare("
                UPDATE Payment_Transactions
                SET status = 'refunded', updated_at = NOW()
                WHERE transaction_id = ?
            ");
            $stmt->execute([$refund['transaction_id']]);

            // Update order payment status
            $stmt = $pdo->prepare("
                UPDATE Orders
                SET payment_status = 'refunded', updated_at = NOW()
                WHERE order_id = ?
            ");
            $stmt->execute([$refund['order_id']]);
        }

        $pdo->commit();

        sendResponse([
            'message' => 'Refund status updated successfully',
            'refund_id' => $refundId,
            'status' => $status
        ]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}

/**
 * Check if current user is admin
 */
function isAdmin() {
    return isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'admin';
}

/**
 * Check if current user is staff
 */
function isStaff() {
    return isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'staff';
}

/**
 * Send error response
 */
function sendError($message, $code = 400) {
    http_response_code($code);
    echo json_encode([
        'status' => 'error',
        'message' => $message
    ]);
    exit();
}

/**
 * Send success response
 */
function sendResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode(array_merge([
        'status' => 'success'
    ], $data));
    exit();
}
