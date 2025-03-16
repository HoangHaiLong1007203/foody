<?php
session_start();
header('Content-Type: application/json');

// Kiểm tra quyền admin
if (!isset($_SESSION['admin_user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện thao tác này']);
    exit();
}

// Kết nối CSDL
$conn = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Lấy action từ request
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            // Lấy tham số từ query string
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? '';
            $type = $_GET['type'] ?? '';
            
            // Tính offset
            $offset = ($page - 1) * $limit;
            
            // Xây dựng query
            $conditions = [];
            $params = [];
            
            if (!empty($search)) {
                $conditions[] = "(code LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            if (!empty($status)) {
                // Xử lý trạng thái hết hạn
                if ($status === 'expired') {
                    $conditions[] = "(end_date < NOW() AND status = 'active')";
                } else {
                    $conditions[] = "status = :status";
                    $params[':status'] = $status;
                }
            }
            
            if (!empty($type)) {
                $conditions[] = "type = :type";
                $params[':type'] = $type;
            }
            
            $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
            
            // Đếm tổng số mã giảm giá
            $countSql = "SELECT COUNT(*) FROM Coupons $whereClause";
            $stmt = $conn->prepare($countSql);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            $total = $stmt->fetchColumn();
            
            // Lấy danh sách mã giảm giá
            $sql = "SELECT * FROM Coupons $whereClause ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $conn->prepare($sql);
            
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Xử lý trạng thái hết hạn cho mỗi mã giảm giá
            foreach ($coupons as &$coupon) {
                if ($coupon['status'] === 'active' && strtotime($coupon['end_date']) < time()) {
                    $coupon['status'] = 'expired';
                }
            }
            
            // Tính số trang
            $totalPages = ceil($total / $limit);
            
            // Trả về kết quả
            echo json_encode([
                'status' => 'success',
                'data' => $coupons,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'total_pages' => $totalPages
                ]
            ]);
            break;
            
        case 'detail':
            // Lấy thông tin chi tiết mã giảm giá
            $couponId = $_GET['coupon_id'] ?? 0;
            
            $sql = "SELECT * FROM Coupons WHERE coupon_id = :coupon_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':coupon_id', $couponId, PDO::PARAM_INT);
            $stmt->execute();
            
            $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$coupon) {
                echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy mã giảm giá']);
                exit();
            }
            
            echo json_encode(['status' => 'success', 'data' => $coupon]);
            break;
            
        case 'save':
            // Lấy dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            // Validate dữ liệu
            if (empty($data['code'])) {
                echo json_encode(['status' => 'error', 'message' => 'Mã giảm giá không được để trống']);
                exit();
            }
            
            if (empty($data['value'])) {
                echo json_encode(['status' => 'error', 'message' => 'Giá trị giảm giá không được để trống']);
                exit();
            }
            
            if (empty($data['start_date']) || empty($data['end_date'])) {
                echo json_encode(['status' => 'error', 'message' => 'Thời gian không được để trống']);
                exit();
            }
            
            // Kiểm tra mã giảm giá đã tồn tại chưa
            $sql = "SELECT COUNT(*) FROM Coupons WHERE code = :code AND coupon_id != :coupon_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':code', $data['code']);
            $stmt->bindValue(':coupon_id', !empty($data['coupon_id']) ? $data['coupon_id'] : 0, PDO::PARAM_INT);
            $stmt->execute();
            
            if ($stmt->fetchColumn() > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Mã giảm giá đã tồn tại']);
                exit();
            }
            
            // Lưu mã giảm giá
            if (!empty($data['coupon_id'])) {
                // Cập nhật
                $sql = "UPDATE Coupons SET 
                        code = :code,
                        type = :type,
                        value = :value,
                        min_order_amount = :min_order_amount,
                        max_discount_amount = :max_discount_amount,
                        start_date = :start_date,
                        end_date = :end_date,
                        usage_limit = :usage_limit,
                        status = :status,
                        updated_at = NOW()
                        WHERE coupon_id = :coupon_id";
                
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':coupon_id', $data['coupon_id'], PDO::PARAM_INT);
                $stmt->bindValue(':code', $data['code']);
                $stmt->bindValue(':type', $data['type']);
                $stmt->bindValue(':value', $data['value']);
                $stmt->bindValue(':min_order_amount', $data['min_order_amount']);
                $stmt->bindValue(':max_discount_amount', $data['max_discount_amount']);
                $stmt->bindValue(':start_date', $data['start_date']);
                $stmt->bindValue(':end_date', $data['end_date']);
                $stmt->bindValue(':usage_limit', $data['usage_limit']);
                $stmt->bindValue(':status', $data['status']);
                $stmt->execute();
                
                echo json_encode(['status' => 'success', 'message' => 'Cập nhật mã giảm giá thành công']);
            } else {
                // Thêm mới
                $sql = "INSERT INTO Coupons (
                        code, type, value, min_order_amount, max_discount_amount,
                        start_date, end_date, usage_limit, status, created_at, updated_at
                        ) VALUES (
                        :code, :type, :value, :min_order_amount, :max_discount_amount,
                        :start_date, :end_date, :usage_limit, :status, NOW(), NOW()
                        )";
                
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':code', $data['code']);
                $stmt->bindValue(':type', $data['type']);
                $stmt->bindValue(':value', $data['value']);
                $stmt->bindValue(':min_order_amount', $data['min_order_amount']);
                $stmt->bindValue(':max_discount_amount', $data['max_discount_amount']);
                $stmt->bindValue(':start_date', $data['start_date']);
                $stmt->bindValue(':end_date', $data['end_date']);
                $stmt->bindValue(':usage_limit', $data['usage_limit']);
                $stmt->bindValue(':status', $data['status']);
                $stmt->execute();
                
                echo json_encode(['status' => 'success', 'message' => 'Thêm mã giảm giá thành công']);
            }
            break;
            
        case 'update-status':
            // Lấy dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['coupon_id']) || empty($data['status'])) {
                echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ']);
                exit();
            }
            
            // Cập nhật trạng thái
            $sql = "UPDATE Coupons SET status = :status, updated_at = NOW() WHERE coupon_id = :coupon_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':coupon_id', $data['coupon_id'], PDO::PARAM_INT);
            $stmt->bindValue(':status', $data['status']);
            $stmt->execute();
            
            echo json_encode(['status' => 'success', 'message' => 'Cập nhật trạng thái thành công']);
            break;
            
        case 'delete':
            // Lấy dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['coupon_id'])) {
                echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ']);
                exit();
            }
            
            // Kiểm tra mã giảm giá đã được sử dụng chưa
            $sql = "SELECT used_count FROM Coupons WHERE coupon_id = :coupon_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':coupon_id', $data['coupon_id'], PDO::PARAM_INT);
            $stmt->execute();
            
            $usedCount = $stmt->fetchColumn();
            
            if ($usedCount > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Không thể xóa mã giảm giá đã được sử dụng']);
                exit();
            }
            
            // Xóa mã giảm giá
            $sql = "DELETE FROM Coupons WHERE coupon_id = :coupon_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':coupon_id', $data['coupon_id'], PDO::PARAM_INT);
            $stmt->execute();
            
            echo json_encode(['status' => 'success', 'message' => 'Xóa mã giảm giá thành công']);
            break;
            
        default:
            echo json_encode(['status' => 'error', 'message' => 'Hành động không hợp lệ']);
            break;
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Lỗi cơ sở dữ liệu: ' . $e->getMessage()]);
} 