<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

try {
    $pdo = require_once __DIR__ . '/../config/database.php';
    
    // Lấy các tham số tìm kiếm
    $query = isset($_GET['q']) ? trim($_GET['q']) : '';
    $category = isset($_GET['category']) ? trim($_GET['category']) : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
    
    if (empty($query) || strlen($query) < 2) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng nhập ít nhất 2 ký tự']);
        exit;
    }
    
    // Xây dựng câu lệnh SQL tìm kiếm
    $sql = "
        SELECT p.product_id, p.name, p.slug, p.price, p.sale_price, 
               p.sale_start_date, p.sale_end_date, c.name as category_name,
               pi.image_url as image
        FROM Products p
        LEFT JOIN Categories c ON p.category_id = c.category_id
        LEFT JOIN Product_Images pi ON p.product_id = pi.product_id AND pi.is_primary = 1
        WHERE p.status = 'active'
        AND (
            p.name LIKE :query 
            OR p.short_description LIKE :query_desc
            OR p.sku LIKE :query_sku
        )
    ";
    
    $params = [
        ':query' => "%$query%",
        ':query_desc' => "%$query%",
        ':query_sku' => "%$query%"
    ];
    
    // Thêm điều kiện lọc theo danh mục nếu có
    if (!empty($category)) {
        $sql .= " AND c.slug = :category";
        $params[':category'] = $category;
    }
    
    // Kết thúc query với LIMIT và ORDER
    $sql .= " ORDER BY p.is_featured DESC, p.views DESC LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    
    // Bind các tham số
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    // Bind limit riêng vì là kiểu integer
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Kiểm tra xem sản phẩm có đang sale không
    $now = date('Y-m-d H:i:s');
    foreach ($results as &$product) {
        $product['on_sale'] = false;
        
        if (!empty($product['sale_price']) && $product['sale_price'] > 0 && $product['sale_price'] < $product['price']) {
            // Kiểm tra thời gian sale nếu có
            if (!empty($product['sale_start_date']) && !empty($product['sale_end_date'])) {
                if ($now >= $product['sale_start_date'] && $now <= $product['sale_end_date']) {
                    $product['on_sale'] = true;
                }
            } else {
                $product['on_sale'] = true;
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'results' => $results,
        'count' => count($results),
        'query' => $query
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi khi tìm kiếm: ' . $e->getMessage()
    ]);
}
?> 