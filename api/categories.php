<?php
header('Content-Type: application/json');
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

try {
    $action = $_GET['action'] ?? 'list';
    
    switch($action) {
        case 'list':
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $offset = ($page - 1) * $limit;

            // Build where clause
            $where = ["c.deleted_at IS NULL"];
            $params = [];

            if ($search !== '') {
                $where[] = "(c.name LIKE ? OR c.description LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }

            $whereClause = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            // Get total records
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM Categories c 
                $whereClause
            ");
            $stmt->execute($params);
            $total = $stmt->fetchColumn();

            // Get paginated data
            $stmt = $pdo->prepare("
                SELECT 
                    c.*,
                    p.name as parent_name,
                    (SELECT COUNT(*) FROM Products WHERE category_id = c.category_id) as product_count,
                    COALESCE((
                        SELECT SUM(oi.total)
                        FROM Order_Items oi
                        JOIN Products pr ON oi.product_id = pr.product_id
                        WHERE pr.category_id = c.category_id
                        AND oi.created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)
                    ), 0) as total_earnings
                FROM Categories c
                LEFT JOIN Categories p ON c.parent_id = p.category_id
                $whereClause
                ORDER BY c.position, c.name
                LIMIT ? OFFSET ?
            ");
            
            $params[] = $limit;
            $params[] = $offset;
            $stmt->execute($params);

            echo json_encode([
                'status' => 'success',
                'data' => $stmt->fetchAll(),
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
            break;

        case 'create':
            $data = json_decode(file_get_contents('php://input'), true);
            
            // Generate slug
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['name'])));
            
            $stmt = $pdo->prepare("
                INSERT INTO Categories (
                    name, slug, description, image_url, parent_id,
                    level, position, is_featured, meta_title,
                    meta_description, status
                ) VALUES (
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?
                )
            ");
            
            $stmt->execute([
                $data['name'],
                $slug,
                $data['description'] ?? null,
                $data['image_url'] ?? null,
                $data['parent_id'] ?? null,
                $data['level'] ?? 0,
                $data['position'] ?? 0,
                $data['is_featured'] ?? false,
                $data['meta_title'] ?? $data['name'],
                $data['meta_description'] ?? null,
                $data['status'] ?? 'active'
            ]);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Category created successfully',
                'id' => $pdo->lastInsertId()
            ]);
            break;

        case 'update':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['category_id'])) {
                throw new Exception('Category ID is required');
            }
            
            // Validate status value
            if (isset($data['status']) && !in_array($data['status'], ['active', 'inactive'])) {
                throw new Exception('Invalid status value');
            }
            
            // Build update query
            $updateFields = [];
            $params = [];
            
            foreach ($data as $key => $value) {
                if ($key !== 'category_id' && in_array($key, [
                    'name', 'slug', 'description', 'image_url', 'parent_id',
                    'level', 'position', 'is_featured', 'meta_title',
                    'meta_description', 'status'
                ])) {
                    $updateFields[] = "`$key` = ?";
                    $params[] = $value;
                }
            }
            
            $params[] = $data['category_id'];
            
            $stmt = $pdo->prepare("
                UPDATE Categories 
                SET " . implode(', ', $updateFields) . ",
                    updated_at = CURRENT_TIMESTAMP
                WHERE category_id = ?
            ");
            
            $stmt->execute($params);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Category updated successfully'
            ]);
            break;

        case 'delete':
            $data = json_decode(file_get_contents('php://input'), true);
            $id = $data['category_id'] ?? null;
            
            if (!$id) {
                throw new Exception('Category ID is required');
            }
            
            try {
                // Check if category exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM Categories WHERE category_id = ?");
                $stmt->execute([$id]);
                if ($stmt->fetchColumn() == 0) {
                    throw new Exception('Category not found');
                }
                
                // Check if category has products
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM Products WHERE category_id = ?");
                $stmt->execute([$id]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception('Cannot delete category: There are products using this category');
                }
                
                // Check if category has child categories
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM Categories WHERE parent_id = ?");
                $stmt->execute([$id]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception('Cannot delete category: There are subcategories linked to this category');
                }
                
                // Soft delete the category
                $stmt = $pdo->prepare("UPDATE Categories SET deleted_at = CURRENT_TIMESTAMP WHERE category_id = ?");
                $stmt->execute([$id]);
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Category deleted successfully'
                ]);
            } catch (PDOException $e) {
                throw new Exception('Database error: ' . $e->getMessage());
            }
            break;

        case 'get-tree':
            // Get category tree for dropdowns
            function buildTree($categories, $parentId = null) {
                $branch = [];
                foreach ($categories as $category) {
                    if ($category['parent_id'] === $parentId) {
                        $children = buildTree($categories, $category['category_id']);
                        if ($children) {
                            $category['children'] = $children;
                        }
                        $branch[] = $category;
                    }
                }
                return $branch;
            }
            
            $stmt = $pdo->query("
                SELECT category_id, name, parent_id, level 
                FROM Categories 
                WHERE deleted_at IS NULL AND status = 'active'
                ORDER BY position, name
            ");
            $categories = $stmt->fetchAll();
            $tree = buildTree($categories);
            
            echo json_encode([
                'status' => 'success',
                'data' => $tree
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid action'
            ]);
    }
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}