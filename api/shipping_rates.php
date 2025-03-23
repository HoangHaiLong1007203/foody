<?php
// Đặt header Content-Type ngay từ đầu
header('Content-Type: application/json; charset=utf-8');

// Tắt báo cáo lỗi PHP để tránh output HTML
error_reporting(0);
ini_set('display_errors', 0);

// Bắt đầu output buffering
if (ob_get_level()) ob_end_clean();
ob_start();

session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

error_log("Request to shipping_rates.php: " . $_SERVER['REQUEST_METHOD'] . " " . $_SERVER['QUERY_STRING']);

try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $action = $_GET['action'] ?? 'list';
    
    switch($action) {
        case 'list':
            try {
                $page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
                $limit = max(1, min(100, isset($_GET['limit']) ? (int)$_GET['limit'] : 10));
                $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                $method = isset($_GET['method']) ? (int)$_GET['method'] : null;
                $status = isset($_GET['status']) ? trim($_GET['status']) : '';
                $offset = ($page - 1) * $limit;

                // Build where clause
                $where = ["1=1"];
                $params = [];

                if ($search) {
                    $where[] = "(sr.name LIKE ? OR sr.region LIKE ?)";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                }

                if ($method) {
                    $where[] = "sr.shipping_method_id = ?";
                    $params[] = $method;
                }

                if ($status) {
                    $where[] = "sr.status = ?";
                    $params[] = $status;
                }

                $whereClause = implode(' AND ', $where);

                // Get total records
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM Shipping_Rates sr
                    WHERE $whereClause
                ");
                $stmt->execute($params);
                $total = $stmt->fetchColumn();

                // Get shipping rates with method info
                $sql = "
                    SELECT 
                        sr.*,
                        sm.name as method_name,
                        sm.code as method_code
                    FROM Shipping_Rates sr
                    JOIN Shipping_Methods sm ON sr.shipping_method_id = sm.shipping_method_id
                    WHERE $whereClause
                    ORDER BY sr.shipping_method_id, sr.name
                    LIMIT ? OFFSET ?
                ";
                
                $params[] = $limit;
                $params[] = $offset;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $shippingRates = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'status' => 'success',
                    'data' => $shippingRates,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'total_pages' => ceil($total / $limit)
                    ]
                ]);
            } catch (Exception $e) {
                throw new Exception('Lỗi khi tải danh sách giá vận chuyển: ' . $e->getMessage());
            }
            break;

        case 'get-methods':
            try {
                $stmt = $pdo->prepare("
                    SELECT 
                        shipping_method_id,
                        name,
                        code,
                        base_fee,
                        has_regional_rates,
                        status
                    FROM Shipping_Methods
                    WHERE status = 'active'
                    ORDER BY name
                ");
                $stmt->execute();
                $methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'status' => 'success',
                    'data' => $methods
                ]);
            } catch (Exception $e) {
                throw new Exception('Lỗi khi tải phương thức vận chuyển: ' . $e->getMessage());
            }
            break;

        case 'get':
            try {
                $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
                
                if (!$id) {
                    throw new Exception('ID không hợp lệ');
                }

                $stmt = $pdo->prepare("
                    SELECT 
                        sr.*,
                        sm.name as method_name,
                        sm.code as method_code
                    FROM Shipping_Rates sr
                    JOIN Shipping_Methods sm ON sr.shipping_method_id = sm.shipping_method_id
                    WHERE sr.rate_id = ?
                ");
                $stmt->execute([$id]);
                $shippingRate = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$shippingRate) {
                    throw new Exception('Không tìm thấy thông tin giá vận chuyển');
                }

                // Clear any previous output
                if (ob_get_length()) ob_clean();
                
                // Send response
                echo json_encode([
                    'status' => 'success',
                    'data' => $shippingRate
                ]);
                
            } catch (Exception $e) {
                error_log("Error in get shipping rate: " . $e->getMessage());
                // Clear any previous output
                if (ob_get_length()) ob_clean();
                
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;

        case 'save':
            if ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'staff') {
                throw new Exception('Không có quyền thực hiện thao tác này');
            }

            try {
                $id = filter_input(INPUT_POST, 'rate_id', FILTER_VALIDATE_INT);
                $isUpdate = !empty($id);

                // Validate required fields
                if (empty($_POST['name'])) {
                    throw new Exception('Tên không được để trống');
                }

                if (!isset($_POST['shipping_method_id']) || !is_numeric($_POST['shipping_method_id'])) {
                    throw new Exception('Phương thức vận chuyển không hợp lệ');
                }

                if (!isset($_POST['rate']) || !is_numeric($_POST['rate'])) {
                    throw new Exception('Giá vận chuyển không hợp lệ');
                }

                $data = [
                    'shipping_method_id' => (int)$_POST['shipping_method_id'],
                    'name' => $_POST['name'],
                    'region' => $_POST['region'] ?: null,
                    'rate' => (float)$_POST['rate'],
                    'min_order_amount' => !empty($_POST['min_order_amount']) ? (float)$_POST['min_order_amount'] : null,
                    'max_weight' => !empty($_POST['max_weight']) ? (float)$_POST['max_weight'] : null,
                    'conditions' => $_POST['conditions'] ?: null,
                    'status' => $_POST['status'] ?: 'active'
                ];

                $pdo->beginTransaction();

                if ($isUpdate) {
                    // Update existing shipping rate
                    $sql = "UPDATE Shipping_Rates SET " . 
                           implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data))) .
                           " WHERE rate_id = :rate_id";
                    $data['rate_id'] = $id;
                } else {
                    // Insert new shipping rate
                    $sql = "INSERT INTO Shipping_Rates (" . implode(', ', array_keys($data)) . ") 
                            VALUES (:" . implode(', :', array_keys($data)) . ")";
                }

                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);

                if (!$isUpdate) {
                    $id = $pdo->lastInsertId();
                }

                // Update the shipping method to use regional rates if needed
                $stmt = $pdo->prepare("
                    UPDATE Shipping_Methods 
                    SET has_regional_rates = TRUE 
                    WHERE shipping_method_id = ?
                ");
                $stmt->execute([$data['shipping_method_id']]);

                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => $isUpdate ? 'Cập nhật giá vận chuyển thành công' : 'Thêm giá vận chuyển thành công',
                    'rate_id' => $id
                ]);
                
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw new Exception('Lỗi khi lưu giá vận chuyển: ' . $e->getMessage());
            }
            break;

        case 'delete':
            if ($_SESSION['admin_role'] !== 'admin') {
                throw new Exception('Không có quyền thực hiện thao tác này');
            }

            try {
                $data = json_decode(file_get_contents('php://input'), true);
                
                if (empty($data['rate_id'])) {
                    throw new Exception('ID không hợp lệ');
                }
                
                $stmt = $pdo->prepare("DELETE FROM Shipping_Rates WHERE rate_id = ?");
                $stmt->execute([$data['rate_id']]);
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Xóa giá vận chuyển thành công'
                ]);
            } catch (Exception $e) {
                throw new Exception('Lỗi khi xóa giá vận chuyển: ' . $e->getMessage());
            }
            break;

        case 'bulk-delete':
            if ($_SESSION['admin_role'] !== 'admin') {
                throw new Exception('Không có quyền thực hiện thao tác này');
            }

            try {
                $data = json_decode(file_get_contents('php://input'), true);
                
                if (empty($data['rate_ids']) || !is_array($data['rate_ids'])) {
                    throw new Exception('Danh sách ID không hợp lệ');
                }
                
                $placeholders = str_repeat('?,', count($data['rate_ids']) - 1) . '?';
                $stmt = $pdo->prepare("DELETE FROM Shipping_Rates WHERE rate_id IN ($placeholders)");
                $stmt->execute($data['rate_ids']);
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Xóa ' . count($data['rate_ids']) . ' giá vận chuyển thành công'
                ]);
            } catch (Exception $e) {
                throw new Exception('Lỗi khi xóa giá vận chuyển: ' . $e->getMessage());
            }
            break;

        case 'toggle-status':
            try {
                $data = json_decode(file_get_contents('php://input'), true);
                if (empty($data['rate_id'])) {
                    throw new Exception('ID không hợp lệ');
                }
                
                $stmt = $pdo->prepare("
                    UPDATE Shipping_Rates 
                    SET status = CASE 
                        WHEN status = 'active' THEN 'inactive' 
                        ELSE 'active' 
                    END
                    WHERE rate_id = ?
                ");
                
                $stmt->execute([$data['rate_id']]);
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Cập nhật trạng thái thành công'
                ]);
            } catch (Exception $e) {
                throw new Exception('Lỗi khi cập nhật trạng thái: ' . $e->getMessage());
            }
            break;

        default:
            throw new Exception('Invalid action');
    }
} catch(Exception $e) {
    ob_clean(); // Xóa mọi output trước khi gửi JSON error
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}

// Đảm bảo không có output nào sau JSON response
exit();
?> 