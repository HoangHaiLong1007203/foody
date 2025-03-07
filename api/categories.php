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
            $where = ["1=1"];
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
                SELECT c.*,
                       pc.name as parent_name,
                       (SELECT COUNT(*) FROM Products p WHERE p.category_id = c.category_id) as product_count,
                       (SELECT COALESCE(SUM(oi.price * oi.quantity), 0)
                        FROM Order_Items oi 
                        JOIN Products p ON oi.product_id = p.product_id
                        JOIN Orders o ON oi.order_id = o.order_id
                        WHERE p.category_id = c.category_id 
                        AND o.status = 'completed') as total_earnings
                FROM Categories c
                LEFT JOIN Categories pc ON c.parent_id = pc.category_id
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

        case 'get-parents':
            $stmt = $pdo->prepare("
                SELECT category_id, name, level 
                FROM Categories 
                WHERE deleted_at IS NULL 
                ORDER BY position, name
            ");
            $stmt->execute();
            
            echo json_encode([
                'status' => 'success',
                'data' => $stmt->fetchAll()
            ]);
            break;

        case 'create':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['name'])) {
                throw new Exception('Category name is required');
            }
            
            // Generate slug
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['name'])));
            
            // Check for duplicate name/slug
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Categories WHERE (name = ? OR slug = ?) AND deleted_at IS NULL");
            $stmt->execute([$data['name'], $slug]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('A category with this name already exists');
            }

            // Get parent level
            $level = 0;
            if (!empty($data['parent_id'])) {
                $stmt = $pdo->prepare("SELECT level FROM Categories WHERE category_id = ?");
                $stmt->execute([$data['parent_id']]);
                $parentLevel = $stmt->fetchColumn();
                $level = $parentLevel + 1;
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO Categories (
                    name, slug, description, image_url,
                    parent_id, level, position, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['name'],
                $slug,
                $data['description'] ?? null,
                $data['image_url'] ?? null,
                $data['parent_id'] ?: null,
                $level,
                $data['position'] ?? 0,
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
            
            // Generate new slug if name is being updated
            if (isset($data['name'])) {
                $data['slug'] = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['name'])));
            }
            
            // Update level if parent is changed
            if (isset($data['parent_id'])) {
                $level = 0;
                if ($data['parent_id']) {
                    $stmt = $pdo->prepare("SELECT level FROM Categories WHERE category_id = ?");
                    $stmt->execute([$data['parent_id']]);
                    $parentLevel = $stmt->fetchColumn();
                    $level = $parentLevel + 1;
                }
                $data['level'] = $level;
            }
            
            // Build update query
            $updateFields = [];
            $params = [];
            
            foreach ($data as $key => $value) {
                if ($key !== 'category_id' && in_array($key, [
                    'name', 'slug', 'description', 'image_url',
                    'parent_id', 'level', 'position', 'status'
                ])) {
                    $updateFields[] = "`$key` = ?";
                    $params[] = $value === '' ? null : $value;
                }
            }
            
            if (empty($updateFields)) {
                throw new Exception('No fields to update');
            }
            
            $params[] = $data['category_id'];
            
            $stmt = $pdo->prepare("
                UPDATE Categories 
                SET " . implode(', ', $updateFields) . "
                WHERE category_id = ? AND deleted_at IS NULL
            ");
            
            $stmt->execute($params);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception('Category not found or no changes made');
            }
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Category updated successfully'
            ]);
            break;

        case 'toggle-status':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['category_id'])) {
                throw new Exception('Category ID is required');
            }
            
            $stmt = $pdo->prepare("
                UPDATE Categories 
                SET status = CASE 
                    WHEN status = 'active' THEN 'inactive' 
                    ELSE 'active' 
                END
                WHERE category_id = ?
            ");
            
            $stmt->execute([$data['category_id']]);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Category status updated successfully'
            ]);
            break;

        case 'delete':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['category_id'])) {
                throw new Exception('Category ID is required');
            }
            
            // Check if category has child categories
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM Categories 
                WHERE parent_id = ?
            ");
            $stmt->execute([$data['category_id']]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Cannot delete category with child categories');
            }
            
            // Check if category has associated products
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM Products 
                WHERE category_id = ?
            ");
            $stmt->execute([$data['category_id']]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Cannot delete category with associated products');
            }
            
            // Delete category
            $stmt = $pdo->prepare("DELETE FROM Categories WHERE category_id = ?");
            $stmt->execute([$data['category_id']]);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Category deleted successfully'
            ]);
            break;

        default:
            throw new Exception('Invalid action');
    }
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}