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

    // Kiểm tra bảng Reviews có tồn tại không
    $checkTableStmt = $conn->query("SHOW TABLES LIKE 'Reviews'");
    if ($checkTableStmt->rowCount() === 0) {
        throw new Exception("Bảng Reviews không tồn tại");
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
            $limit = 10; // Số lượng đánh giá mỗi trang
            $offset = ($page - 1) * $limit;
            
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $product = isset($_GET['product']) ? intval($_GET['product']) : 0;
            $rating = isset($_GET['rating']) ? intval($_GET['rating']) : 0;
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            
            // Xây dựng câu truy vấn
            $conditions = [];
            $params = [];
            
            if (!empty($search)) {
                // Sử dụng tham số có tên khác nhau cho tìm kiếm
                $conditions[] = "(r.title LIKE :search_title OR r.content LIKE :search_content)";
                $params[':search_title'] = "%$search%";
                $params[':search_content'] = "%$search%";
            }
            
            if ($product > 0) {
                $conditions[] = "r.product_id = :product_id";
                $params[':product_id'] = $product;
            }
            
            if ($rating > 0) {
                $conditions[] = "r.rating = :rating";
                $params[':rating'] = $rating;
            }
            
            if (!empty($status)) {
                $conditions[] = "r.status = :status";
                $params[':status'] = $status;
            }
            
            $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
            
            try {
                // Đếm tổng số đánh giá
                $countSql = "SELECT COUNT(*) FROM Reviews r $whereClause";
                $stmt = $conn->prepare($countSql);
                
                // Binding tham số
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                
                $stmt->execute();
                $totalReviews = $stmt->fetchColumn();
                
                // Lấy danh sách đánh giá với phân trang
                $sql = "SELECT r.*, p.name as product_name, 
                        (SELECT image_url FROM Product_Images pi WHERE pi.product_id = p.product_id AND pi.is_primary = TRUE LIMIT 1) as product_image, 
                        CONCAT(u.first_name, ' ', u.last_name) as user_name, 
                        v.name as variant_name
                        FROM Reviews r
                        LEFT JOIN Products p ON r.product_id = p.product_id
                        LEFT JOIN Users u ON r.user_id = u.user_id
                        LEFT JOIN Product_Variants v ON r.order_item_id IN (
                            SELECT order_item_id FROM Order_Items WHERE variant_id = v.variant_id
                        )
                        $whereClause
                        ORDER BY r.created_at DESC
                        LIMIT :limit OFFSET :offset";
                
                $stmt = $conn->prepare($sql);
                
                // Binding tham số cho tìm kiếm và lọc
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                
                // Binding tham số cho phân trang
                $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                
                $stmt->execute();
                $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Lấy thống kê đánh giá
                $statsSql = "SELECT 
                    COUNT(*) as total_reviews,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_reviews,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_reviews,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_reviews,
                    AVG(rating) as avg_rating,
                    SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as rating_5,
                    SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as rating_4,
                    SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as rating_3,
                    SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as rating_2,
                    SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as rating_1
                    FROM Reviews";
                
                $statsStmt = $conn->query($statsSql);
                $statistics = $statsStmt->fetch(PDO::FETCH_ASSOC);
                
                // Tính toán thông tin phân trang
                $totalPages = ceil($totalReviews / $limit);
                $pagination = [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $totalReviews,
                    'total_pages' => $totalPages
                ];
                
                echo json_encode([
                    'status' => 'success',
                    'data' => $reviews,
                    'pagination' => $pagination,
                    'statistics' => $statistics
                ]);
            } catch (PDOException $e) {
                error_log("List reviews SQL error: " . $e->getMessage());
                error_log("SQL: $sql");
                error_log("Params: " . json_encode($params));
                
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Lỗi cơ sở dữ liệu: ' . $e->getMessage()
                ]);
                exit();
            }
            break;
            
        case 'detail':
            $reviewId = isset($_GET['review_id']) ? intval($_GET['review_id']) : 0;
            
            if ($reviewId <= 0) {
                throw new Exception('ID đánh giá không hợp lệ');
            }
            
            $sql = "SELECT r.*, p.name as product_name, 
                   (SELECT image_url FROM Product_Images pi WHERE pi.product_id = p.product_id AND pi.is_primary = TRUE LIMIT 1) as product_image,
                    CONCAT(u.first_name, ' ', u.last_name) as user_name, 
                    v.name as variant_name,
                    oi.order_id
                    FROM Reviews r
                    LEFT JOIN Products p ON r.product_id = p.product_id
                    LEFT JOIN Users u ON r.user_id = u.user_id
                    LEFT JOIN Order_Items oi ON r.order_item_id = oi.order_item_id
                    LEFT JOIN Product_Variants v ON oi.variant_id = v.variant_id
                    WHERE r.review_id = :review_id";
            
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':review_id', $reviewId, PDO::PARAM_INT);
            $stmt->execute();
            
            $review = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$review) {
                throw new Exception('Không tìm thấy đánh giá');
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => $review
            ]);
            break;
            
        case 'update-status':
            // Đảm bảo là request POST
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Phương thức không được hỗ trợ');
            }
            
            // Lấy và kiểm tra dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['review_id']) || !isset($data['status'])) {
                throw new Exception('Thiếu thông tin cần thiết');
            }
            
            $reviewId = intval($data['review_id']);
            $status = $data['status'];
            
            if (!in_array($status, ['pending', 'approved', 'rejected'])) {
                throw new Exception('Trạng thái không hợp lệ');
            }
            
            // Bắt đầu transaction
            $conn->beginTransaction();
            
            try {
                // Cập nhật trạng thái của đánh giá
                $sql = "UPDATE Reviews SET status = :status, updated_at = NOW() WHERE review_id = :review_id";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':status', $status, PDO::PARAM_STR);
                $stmt->bindValue(':review_id', $reviewId, PDO::PARAM_INT);
                $stmt->execute();
                
                // Nếu duyệt/từ chối đánh giá, cập nhật rating trung bình cho sản phẩm
                // Lấy thông tin sản phẩm từ đánh giá
                $reviewSql = "SELECT product_id FROM Reviews WHERE review_id = :review_id";
                $reviewStmt = $conn->prepare($reviewSql);
                $reviewStmt->bindValue(':review_id', $reviewId, PDO::PARAM_INT);
                $reviewStmt->execute();
                $productId = $reviewStmt->fetchColumn();
                
                // Cập nhật rating trung bình cho sản phẩm
                $updateRatingSql = "UPDATE Products p SET
                    avg_rating = (SELECT AVG(rating) FROM Reviews WHERE product_id = :product_id AND status = 'approved'),
                    review_count = (SELECT COUNT(*) FROM Reviews WHERE product_id = :product_id AND status = 'approved'),
                    updated_at = NOW()
                    WHERE p.product_id = :product_id";
                
                $updateRatingStmt = $conn->prepare($updateRatingSql);
                $updateRatingStmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
                $updateRatingStmt->execute();
                
                $conn->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Cập nhật trạng thái đánh giá thành công'
                ]);
            } catch (Exception $e) {
                $conn->rollBack();
                throw $e;
            }
            break;
            
        case 'delete':
            // Đảm bảo là request POST
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Phương thức không được hỗ trợ');
            }
            
            // Lấy và kiểm tra dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['review_id'])) {
                throw new Exception('Thiếu ID đánh giá');
            }
            
            $reviewId = intval($data['review_id']);
            
            // Bắt đầu transaction
            $conn->beginTransaction();
            
            try {
                // Lấy thông tin sản phẩm từ đánh giá
                $reviewSql = "SELECT product_id, status FROM Reviews WHERE review_id = :review_id";
                $reviewStmt = $conn->prepare($reviewSql);
                $reviewStmt->bindValue(':review_id', $reviewId, PDO::PARAM_INT);
                $reviewStmt->execute();
                $reviewInfo = $reviewStmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$reviewInfo) {
                    throw new Exception('Không tìm thấy đánh giá');
}

// Xóa đánh giá
                $sql = "DELETE FROM Reviews WHERE review_id = :review_id";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':review_id', $reviewId, PDO::PARAM_INT);
                $stmt->execute();
                
                // Nếu đánh giá đã được duyệt, cập nhật lại rating trung bình cho sản phẩm
                if ($reviewInfo['status'] === 'approved') {
                    $updateRatingSql = "UPDATE Products p SET
                        avg_rating = (SELECT AVG(rating) FROM Reviews WHERE product_id = :product_id AND status = 'approved'),
                        review_count = (SELECT COUNT(*) FROM Reviews WHERE product_id = :product_id AND status = 'approved'),
                        updated_at = NOW()
                        WHERE p.product_id = :product_id";
                    
                    $updateRatingStmt = $conn->prepare($updateRatingSql);
                    $updateRatingStmt->bindValue(':product_id', $reviewInfo['product_id'], PDO::PARAM_INT);
                    $updateRatingStmt->execute();
                }
                
                $conn->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Xóa đánh giá thành công'
                ]);
            } catch (Exception $e) {
                $conn->rollBack();
                throw $e;
            }
            break;
            
        case 'products':
            // Lấy danh sách sản phẩm có đánh giá
            $sql = "SELECT DISTINCT p.product_id, p.name
                    FROM Products p
                    INNER JOIN Reviews r ON p.product_id = r.product_id
                    ORDER BY p.name";
            
            $stmt = $conn->query($sql);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'status' => 'success',
                'data' => $products
            ]);
            break;
            
        default:
            throw new Exception('Action không hợp lệ');
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Lỗi cơ sở dữ liệu: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Lỗi: ' . $e->getMessage()]);
}