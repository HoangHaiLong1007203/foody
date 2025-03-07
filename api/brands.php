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
                $where[] = "(name LIKE ? OR description LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }

            $whereClause = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            // Get total records
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM Brands
                $whereClause
            ");
            $stmt->execute($params);
            $total = $stmt->fetchColumn();

            // Get paginated data with product count and earnings
            $stmt = $pdo->prepare("
                SELECT b.*,
                       (SELECT COUNT(*) FROM Products p WHERE p.brand_id = b.brand_id) as product_count,
                       (SELECT COALESCE(SUM(oi.price * oi.quantity), 0)
                        FROM Order_Items oi 
                        JOIN Products p ON oi.product_id = p.product_id
                        JOIN Orders o ON oi.order_id = o.order_id
                        WHERE p.brand_id = b.brand_id 
                        AND o.status = 'completed') as total_earnings
                FROM Brands b
                $whereClause
                ORDER BY b.name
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
            
            if (empty($data['name'])) {
                throw new Exception('Brand name is required');
            }
            
            // Generate slug
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['name'])));
            
            // Check for duplicate name/slug
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Brands WHERE (name = ? OR slug = ?) AND deleted_at IS NULL");
            $stmt->execute([$data['name'], $slug]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('A brand with this name already exists');
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO Brands (
                    name, slug, description, logo_url,
                    website, status
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['name'],
                $slug,
                $data['description'] ?? null,
                $data['logo_url'] ?? null,
                $data['website'] ?? null,
                $data['status'] ?? 'active'
            ]);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Brand created successfully',
                'id' => $pdo->lastInsertId()
            ]);
            break;

        case 'update':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['brand_id'])) {
                throw new Exception('Brand ID is required');
            }
            
            // Generate new slug if name is being updated
            if (isset($data['name'])) {
                $data['slug'] = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['name'])));
            }
            
            // Validate status
            if (isset($data['status']) && !in_array($data['status'], ['active', 'inactive'])) {
                throw new Exception('Invalid status value');
            }
            
            // Build update query
            $updateFields = [];
            $params = [];
            
            foreach ($data as $key => $value) {
                if ($key !== 'brand_id' && in_array($key, [
                    'name', 'slug', 'description', 'logo_url',
                    'website', 'status'
                ])) {
                    $updateFields[] = "`$key` = ?";
                    $params[] = $value;
                }
            }
            
            if (empty($updateFields)) {
                throw new Exception('No fields to update');
            }
            
            $params[] = $data['brand_id'];
            
            $stmt = $pdo->prepare("
                UPDATE Brands 
                SET " . implode(', ', $updateFields) . "
                WHERE brand_id = ? AND deleted_at IS NULL
            ");
            
            $stmt->execute($params);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception('Brand not found or no changes made');
            }
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Brand updated successfully'
            ]);
            break;

        case 'toggle-status':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['brand_id'])) {
                throw new Exception('Brand ID is required');
            }
            
            $stmt = $pdo->prepare("
                UPDATE Brands 
                SET status = CASE 
                    WHEN status = 'active' THEN 'inactive' 
                    ELSE 'active' 
                END
                WHERE brand_id = ?
            ");
            
            $stmt->execute([$data['brand_id']]);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Brand status updated successfully'
            ]);
            break;

        case 'delete':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['brand_id'])) {
                throw new Exception('Brand ID is required');
            }
            
            // Check if brand has associated products
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM Products 
                WHERE brand_id = ?
            ");
            $stmt->execute([$data['brand_id']]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Cannot delete brand with associated products');
            }
            
            // Delete permanently
            $stmt = $pdo->prepare("DELETE FROM Brands WHERE brand_id = ?");
            $stmt->execute([$data['brand_id']]);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Brand deleted successfully'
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