<?php
// Bật báo cáo lỗi để dễ dàng debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Đảm bảo không có output nào trước header
ob_start();

session_start();
header('Content-Type: application/json');

// Kiểm tra quyền admin
if (!isset($_SESSION['admin_user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện thao tác này']);
    exit();
}

// Kết nối CSDL
try {
    $conn = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    
    // Kiểm tra kết nối bằng cách thực hiện truy vấn đơn giản
    $testStmt = $conn->query("SELECT 1");
    if (!$testStmt) {
        throw new Exception("Không thể thực hiện truy vấn cơ bản");
    }

    // Kiểm tra cấu trúc bảng Users
    $checkTableStmt = $conn->query("DESCRIBE Users");
    if (!$checkTableStmt) {
        throw new Exception("Bảng Users không tồn tại");
    }
    
    // Lấy danh sách các cột
    $columns = [];
    while ($col = $checkTableStmt->fetch(PDO::FETCH_ASSOC)) {
        $columns[] = $col['Field'];
    }
    
    // Kiểm tra các cột cần thiết
    $requiredColumns = ['user_id', 'username', 'email', 'first_name', 'last_name', 
                       'role', 'status', 'created_at', 'updated_at', 'deleted_at'];
    $missingColumns = array_diff($requiredColumns, $columns);
    
    if (!empty($missingColumns)) {
        throw new Exception("Bảng Users thiếu các cột: " . implode(', ', $missingColumns));
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Lỗi kết nối cơ sở dữ liệu: ' . $e->getMessage()]);
    exit();
}

// Lấy action từ request
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            // Lấy tham số từ request
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = 10; // Số lượng người dùng mỗi trang
            $offset = ($page - 1) * $limit;
            
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $role = isset($_GET['role']) ? trim($_GET['role']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            
            // Xây dựng câu truy vấn
            $conditions = ["deleted_at IS NULL"]; // Chỉ lấy những người dùng chưa bị xóa
            $params = [];
            
            if (!empty($search)) {
                // Đơn giản hóa điều kiện tìm kiếm
                $conditions[] = "(username LIKE :search OR email LIKE :search OR CONCAT(first_name, ' ', last_name) LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            if (!empty($role)) {
                $conditions[] = "role = :role";
                $params[':role'] = $role;
            }
            
            if (!empty($status)) {
                $conditions[] = "status = :status";
                $params[':status'] = $status;
            }
            
            $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
            
            try {
                // Log để debug
                error_log("Users where clause: $whereClause");
                error_log("Users params: " . print_r($params, true));
                
                // Đếm tổng số người dùng - Tách biệt
                $countSql = "SELECT COUNT(*) FROM Users $whereClause";
                $countStmt = $conn->prepare($countSql);
                
                // Binding tham số cho query đếm
                foreach ($params as $key => $value) {
                    $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                    $countStmt->bindValue($key, $value, $type);
                }
                
                $countStmt->execute();
                $totalUsers = $countStmt->fetchColumn();
                
                // Lấy danh sách người dùng với phân trang - Query mới
                $listSql = "SELECT * FROM Users $whereClause ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
                $listStmt = $conn->prepare($listSql);
                
                // Binding tham số cho tìm kiếm và lọc
                foreach ($params as $key => $value) {
                    $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                    $listStmt->bindValue($key, $value, $type);
                }
                
                // Binding riêng biệt cho limit và offset
                $listStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                
                // Log để debug
                error_log("Users list SQL: $listSql");
                
                $listStmt->execute();
                $users = $listStmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Tính toán thông tin phân trang
                $totalPages = ceil($totalUsers / $limit);
                $pagination = [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $totalUsers,
                    'total_pages' => $totalPages
                ];
                
                // Lấy thống kê người dùng
                $statisticsSql = "SELECT 
                                    (SELECT COUNT(*) FROM Users WHERE deleted_at IS NULL) as total_users,
                                    (SELECT COUNT(*) FROM Users WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as new_users,
                                    (SELECT COUNT(*) FROM Users WHERE deleted_at IS NULL AND status = 'inactive') as inactive_users,
                                    (SELECT COUNT(*) FROM Users WHERE deleted_at IS NULL AND last_login >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)) as online_users,
                                    (
                                        SELECT 
                                            CASE 
                                                WHEN prev_month = 0 THEN 0
                                                ELSE ROUND(((curr_month - prev_month) / prev_month) * 100, 1)
                                            END
                                        FROM (
                                            SELECT 
                                                (SELECT COUNT(*) FROM Users WHERE deleted_at IS NULL AND created_at >= DATE_FORMAT(NOW() ,'%Y-%m-01')) as curr_month,
                                                (SELECT COUNT(*) FROM Users WHERE deleted_at IS NULL AND created_at >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH) ,'%Y-%m-01') AND created_at < DATE_FORMAT(NOW() ,'%Y-%m-01')) as prev_month
                                        ) as growth
                                    ) as growth_rate";
                                    
                $stmt = $conn->prepare($statisticsSql);
                $stmt->execute();
                $statistics = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'status' => 'success',
                    'data' => $users,
                    'pagination' => $pagination,
                    'statistics' => $statistics
                ]);
            } catch (PDOException $e) {
                // Log chi tiết hơn để debug
                error_log("List users SQL error: " . $e->getMessage());
                error_log("SQL: " . ($listSql ?? 'SQL query not defined'));
                error_log("Params: " . json_encode($params));
                error_log("Limit: $limit, Offset: $offset");
                
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Lỗi cơ sở dữ liệu: ' . $e->getMessage()
                ]);
                exit();
            }
            break;
            
        case 'detail':
            // Lấy thông tin chi tiết người dùng
            $userId = $_GET['user_id'] ?? 0;
            $includeAddresses = isset($_GET['include_addresses']) && $_GET['include_addresses'] == 1;
            $includePermissions = isset($_GET['include_permissions']) && $_GET['include_permissions'] == 1;
            
            $sql = "SELECT user_id, username, email, first_name, last_name, phone, avatar, gender, 
                    birthday, role, status, email_verified_at, last_login, created_at, updated_at 
                    FROM Users WHERE user_id = :user_id AND deleted_at IS NULL";
            
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy người dùng']);
                exit();
            }
            
            // Lấy địa chỉ mặc định nếu yêu cầu
            if ($includeAddresses) {
                $addressSql = "SELECT * FROM User_Addresses 
                               WHERE user_id = :user_id AND is_default = 1 
                               LIMIT 1";
                
                $stmt = $conn->prepare($addressSql);
                $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
                $stmt->execute();
                
                $user['default_address'] = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            // Lấy quyền nếu yêu cầu
            if ($includePermissions && ($user['role'] === 'admin' || $user['role'] === 'staff')) {
                $permissionSql = "SELECT permission FROM User_Permissions 
                                  WHERE user_id = :user_id";
                
                $stmt = $conn->prepare($permissionSql);
                $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
                $stmt->execute();
                
                $permissions = $stmt->fetchAll(PDO::FETCH_COLUMN);
                $user['permissions'] = $permissions;
            }
            
            echo json_encode(['status' => 'success', 'data' => $user]);
            break;
            
        case 'save':
            // Kiểm tra nếu là cập nhật hay thêm mới
            $isUpdate = !empty($_POST['user_id']);
            
            // Validate dữ liệu
            if (empty($_POST['username']) || (!$isUpdate && empty($_POST['password'])) || empty($_POST['email']) || 
                empty($_POST['first_name']) || empty($_POST['last_name']) || empty($_POST['role'])) {
                echo json_encode(['status' => 'error', 'message' => 'Vui lòng nhập đầy đủ thông tin bắt buộc']);
                exit();
            }
            
            // Kiểm tra username và email đã tồn tại chưa
            $checkSql = "SELECT COUNT(*) FROM Users WHERE 
                         (username = :username OR email = :email) 
                         AND user_id != :user_id 
                         AND deleted_at IS NULL";
            
            $stmt = $conn->prepare($checkSql);
            $stmt->bindValue(':username', $_POST['username']);
            $stmt->bindValue(':email', $_POST['email']);
            $stmt->bindValue(':user_id', $_POST['user_id'] ?? 0);
            $stmt->execute();
            
            if ($stmt->fetchColumn() > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Tên đăng nhập hoặc email đã tồn tại']);
                exit();
            }
            
            // Xử lý upload avatar nếu có
            $avatarPath = null;
            if (isset($_FILES['avatar']) && $_FILES['avatar']['size'] > 0) {
                $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/';
                
                // Tạo thư mục nếu chưa tồn tại
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $filename = uniqid() . '_' . basename($_FILES['avatar']['name']);
                $uploadFile = $uploadDir . $filename;
                
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadFile)) {
                    $avatarPath = '/uploads/avatars/' . $filename;
                }
            }
            
            // Xử lý email verified
            $emailVerified = null;
            if (isset($_POST['verify_email']) && $_POST['verify_email'] == '1') {
                $emailVerified = date('Y-m-d H:i:s');
            }
            
            if ($isUpdate) {
                // Cập nhật người dùng
                $sql = "UPDATE Users SET 
                        username = :username,
                        email = :email,
                        first_name = :first_name,
                        last_name = :last_name,
                        phone = :phone,
                        gender = :gender,
                        birthday = :birthday,
                        role = :role,
                        status = :status,
                        updated_at = NOW()";
                
                // Thêm password nếu có
                if (!empty($_POST['password'])) {
                    $sql .= ", password = :password";
                }
                
                // Thêm avatar nếu có
                if ($avatarPath) {
                    $sql .= ", avatar = :avatar";
                }
                
                // Thêm email verified nếu có
                if ($emailVerified) {
                    $sql .= ", email_verified_at = :email_verified_at";
                }
                
                $sql .= " WHERE user_id = :user_id";
                
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':username', $_POST['username']);
                $stmt->bindValue(':email', $_POST['email']);
                $stmt->bindValue(':first_name', $_POST['first_name']);
                $stmt->bindValue(':last_name', $_POST['last_name']);
                $stmt->bindValue(':phone', $_POST['phone'] ?? null);
                $stmt->bindValue(':gender', $_POST['gender'] ?? 'other');
                $stmt->bindValue(':birthday', $_POST['birthday'] ?? null);
                $stmt->bindValue(':role', $_POST['role']);
                $stmt->bindValue(':status', $_POST['status'] ?? 'active');
                $stmt->bindValue(':user_id', $_POST['user_id']);
                
                if (!empty($_POST['password'])) {
                    $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $stmt->bindValue(':password', $hashedPassword);
                }
                
                if ($avatarPath) {
                    $stmt->bindValue(':avatar', $avatarPath);
                }
                
                if ($emailVerified) {
                    $stmt->bindValue(':email_verified_at', $emailVerified);
                }
                
                $stmt->execute();
                
                echo json_encode(['status' => 'success', 'message' => 'Cập nhật người dùng thành công']);
            } else {
                // Thêm mới người dùng
                $sql = "INSERT INTO Users (
                        username, password, email, first_name, last_name, phone, avatar, gender, 
                        birthday, role, status, email_verified_at, created_at, updated_at
                        ) VALUES (
                        :username, :password, :email, :first_name, :last_name, :phone, :avatar, :gender, 
                        :birthday, :role, :status, :email_verified_at, NOW(), NOW()
                        )";
                
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':username', $_POST['username']);
                $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt->bindValue(':password', $hashedPassword);
                $stmt->bindValue(':email', $_POST['email']);
                $stmt->bindValue(':first_name', $_POST['first_name']);
                $stmt->bindValue(':last_name', $_POST['last_name']);
                $stmt->bindValue(':phone', $_POST['phone'] ?? null);
                $stmt->bindValue(':avatar', $avatarPath);
                $stmt->bindValue(':gender', $_POST['gender'] ?? 'other');
                $stmt->bindValue(':birthday', $_POST['birthday'] ?? null);
                $stmt->bindValue(':role', $_POST['role']);
                $stmt->bindValue(':status', $_POST['status'] ?? 'active');
                $stmt->bindValue(':email_verified_at', $emailVerified);
                
                $stmt->execute();
                
                echo json_encode(['status' => 'success', 'message' => 'Thêm người dùng thành công']);
            }
            break;
            
        case 'update-status':
            // Lấy dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['user_id']) || empty($data['status'])) {
                echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ']);
                exit();
            }
            
            // Không thể thay đổi trạng thái của chính mình
            if ($data['user_id'] == $_SESSION['admin_user_id']) {
                echo json_encode(['status' => 'error', 'message' => 'Bạn không thể thay đổi trạng thái của chính mình']);
                exit();
            }
            
            // Cập nhật trạng thái
            $sql = "UPDATE Users SET status = :status, updated_at = NOW() WHERE user_id = :user_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':user_id', $data['user_id'], PDO::PARAM_INT);
            $stmt->bindValue(':status', $data['status']);
            $stmt->execute();
            
            $message = '';
            switch ($data['status']) {
                case 'active':
                    $message = 'Kích hoạt tài khoản thành công';
                    break;
                case 'inactive':
                    $message = 'Vô hiệu hóa tài khoản thành công';
                    break;
                case 'banned':
                    $message = 'Khóa tài khoản thành công';
                    break;
                default:
                    $message = 'Cập nhật trạng thái thành công';
            }
            
            echo json_encode(['status' => 'success', 'message' => $message]);
            break;
            
        case 'reset-password':
            // Lấy dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['user_id']) || empty($data['new_password'])) {
                echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ']);
                exit();
            }
            
            // Cập nhật mật khẩu
            $hashedPassword = password_hash($data['new_password'], PASSWORD_DEFAULT);
            $sql = "UPDATE Users SET password = :password, updated_at = NOW() WHERE user_id = :user_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':user_id', $data['user_id'], PDO::PARAM_INT);
            $stmt->bindValue(':password', $hashedPassword);
            $stmt->execute();
            
            echo json_encode(['status' => 'success', 'message' => 'Đặt lại mật khẩu thành công']);
            break;
            
        case 'delete':
            // Lấy dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['user_id'])) {
                echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ']);
                exit();
            }
            
            // Không thể xóa chính mình
            if ($data['user_id'] == $_SESSION['admin_user_id']) {
                echo json_encode(['status' => 'error', 'message' => 'Bạn không thể xóa tài khoản của chính mình']);
                exit();
            }
            
            // Kiểm tra xem người dùng có đơn hàng không
            $sql = "SELECT COUNT(*) FROM Orders WHERE user_id = :user_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':user_id', $data['user_id'], PDO::PARAM_INT);
            $stmt->execute();
            
            if ($stmt->fetchColumn() > 0) {
                // Có đơn hàng, thực hiện soft delete
                $sql = "UPDATE Users SET deleted_at = NOW(), status = 'inactive', updated_at = NOW() WHERE user_id = :user_id";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':user_id', $data['user_id'], PDO::PARAM_INT);
                $stmt->execute();
                
                echo json_encode(['status' => 'success', 'message' => 'Người dùng đã được đánh dấu xóa thành công']);
            } else {
                // Không có đơn hàng, có thể xóa hoàn toàn
                // Xóa địa chỉ của người dùng
                $sql = "DELETE FROM User_Addresses WHERE user_id = :user_id";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':user_id', $data['user_id'], PDO::PARAM_INT);
                $stmt->execute();
                
                // Xóa quyền của người dùng
                $sql = "DELETE FROM User_Permissions WHERE user_id = :user_id";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':user_id', $data['user_id'], PDO::PARAM_INT);
                $stmt->execute();
                
                // Xóa giỏ hàng của người dùng
                $sql = "DELETE FROM Cart WHERE user_id = :user_id";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':user_id', $data['user_id'], PDO::PARAM_INT);
                $stmt->execute();
                
                // Xóa wishlist của người dùng
                $sql = "DELETE FROM Wishlist WHERE user_id = :user_id";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':user_id', $data['user_id'], PDO::PARAM_INT);
                $stmt->execute();
                
                // Xóa người dùng
                $sql = "DELETE FROM Users WHERE user_id = :user_id";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':user_id', $data['user_id'], PDO::PARAM_INT);
                $stmt->execute();
                
                echo json_encode(['status' => 'success', 'message' => 'Người dùng đã được xóa thành công']);
            }
            break;
            
        default:
            echo json_encode(['status' => 'error', 'message' => 'Hành động không hợp lệ']);
            break;
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Lỗi cơ sở dữ liệu: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Lỗi: ' . $e->getMessage()]);
}