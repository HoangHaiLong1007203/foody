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
            $category = isset($_GET['category']) ? trim($_GET['category']) : '';
            $brand = isset($_GET['brand']) ? trim($_GET['brand']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            $offset = ($page - 1) * $limit;

            // Build where clause
            $where = ["p.deleted_at IS NULL"];
            $params = [];

            if ($search !== '') {
                $where[] = "(p.name LIKE ? OR p.sku LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }

            if ($category !== '') {
                $where[] = "p.category_id = ?";
                $params[] = $category;
            }

            if ($brand !== '') {
                $where[] = "p.brand_id = ?";
                $params[] = $brand;
            }

            if ($status !== '') {
                $where[] = "p.status = ?";
                $params[] = $status;
            }

            $whereClause = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            // Get total records
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM Products p
                $whereClause
            ");
            $stmt->execute($params);
            $total = $stmt->fetchColumn();

            // Get paginated data
            $stmt = $pdo->prepare("
                SELECT p.*,
                       c.name as category_name,
                       b.name as brand_name,
                       (SELECT GROUP_CONCAT(image_url) FROM Product_Images pi WHERE pi.product_id = p.product_id) as images,
                       (SELECT COUNT(*) FROM Product_Variants pv WHERE pv.product_id = p.product_id) as variant_count
                FROM Products p
                LEFT JOIN Categories c ON p.category_id = c.category_id
                LEFT JOIN Brands b ON p.brand_id = b.brand_id
                $whereClause
                ORDER BY p.created_at DESC
                LIMIT ? OFFSET ?
            ");
            
            $params[] = $limit;
            $params[] = $offset;
            $stmt->execute($params);
            $products = $stmt->fetchAll();

            // Format data
            foreach ($products as &$product) {
                $product['images'] = $product['images'] ? explode(',', $product['images']) : [];
                
                // Get variants if exist
                if ($product['variant_count'] > 0) {
                    $stmt = $pdo->prepare("
                        SELECT * FROM Product_Variants 
                        WHERE product_id = ?
                    ");
                    $stmt->execute([$product['product_id']]);
                    $product['variants'] = $stmt->fetchAll();
                }
            }

            echo json_encode([
                'status' => 'success',
                'data' => $products,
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
                throw new Exception('Product name is required');
            }
            
            // Generate slug
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['name'])));
            
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Insert product
                $stmt = $pdo->prepare("
                    INSERT INTO Products (
                        category_id, brand_id, name, slug, sku,
                        short_description, description, price,
                        cost_price, sale_price, stock,
                        is_featured, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $data['category_id'],
                    $data['brand_id'] ?: null,
                    $data['name'],
                    $slug,
                    $data['sku'] ?: null,
                    $data['short_description'] ?: null,
                    $data['description'] ?: null,
                    $data['price'],
                    $data['cost_price'] ?: null,
                    $data['sale_price'] ?: null,
                    $data['stock'],
                    $data['is_featured'] ?? false,
                    $data['status'] ?? 'active'
                ]);
                
                $productId = $pdo->lastInsertId();

                // Insert images
                if (!empty($data['images'])) {
                    $stmt = $pdo->prepare("
                        INSERT INTO Product_Images (
                            product_id, image_url, position, is_primary
                        ) VALUES (?, ?, ?, ?)
                    ");

                    foreach ($data['images'] as $index => $image) {
                        $stmt->execute([
                            $productId,
                            $image,
                            $index,
                            $index === 0
                        ]);
                    }
                }

                // Insert variants
                if (!empty($data['variants'])) {
                    $stmt = $pdo->prepare("
                        INSERT INTO Product_Variants (
                            product_id, sku, name,
                            price_adjustment, stock
                        ) VALUES (?, ?, ?, ?, ?)
                    ");

                    foreach ($data['variants'] as $variant) {
                        $stmt->execute([
                            $productId,
                            $variant['sku'] ?: null,
                            $variant['name'],
                            $variant['price_adjustment'] ?: 0,
                            $variant['stock'] ?: 0
                        ]);
                    }
                }

                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Product created successfully',
                    'id' => $productId
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        case 'update':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['product_id'])) {
                throw new Exception('Product ID is required');
            }
            
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Update product
                $updateFields = [];
                $params = [];
                
                $allowedFields = [
                    'category_id', 'brand_id', 'name', 'sku',
                    'short_description', 'description', 'price',
                    'cost_price', 'sale_price', 'stock',
                    'is_featured', 'status'
                ];
                
                foreach ($data as $key => $value) {
                    if ($key !== 'product_id' && in_array($key, $allowedFields)) {
                        $updateFields[] = "`$key` = ?";
                        $params[] = $value;
                    }
                }
                
                if (!empty($updateFields)) {
                    $params[] = $data['product_id'];
                    
                    $stmt = $pdo->prepare("
                        UPDATE Products 
                        SET " . implode(', ', $updateFields) . "
                        WHERE product_id = ? AND deleted_at IS NULL
                    ");
                    
                    $stmt->execute($params);
                }

                // Update images
                if (isset($data['images'])) {
                    // Delete old images
                    $stmt = $pdo->prepare("DELETE FROM Product_Images WHERE product_id = ?");
                    $stmt->execute([$data['product_id']]);

                    // Insert new images
                    if (!empty($data['images'])) {
                        $stmt = $pdo->prepare("
                            INSERT INTO Product_Images (
                                product_id, image_url, position, is_primary
                            ) VALUES (?, ?, ?, ?)
                        ");

                        foreach ($data['images'] as $index => $image) {
                            $stmt->execute([
                                $data['product_id'],
                                $image,
                                $index,
                                $index === 0
                            ]);
                        }
                    }
                }

                // Update variants
                if (isset($data['variants'])) {
                    // Delete old variants
                    $stmt = $pdo->prepare("DELETE FROM Product_Variants WHERE product_id = ?");
                    $stmt->execute([$data['product_id']]);

                    // Insert new variants
                    if (!empty($data['variants'])) {
                        $stmt = $pdo->prepare("
                            INSERT INTO Product_Variants (
                                product_id, sku, name,
                                price_adjustment, stock
                            ) VALUES (?, ?, ?, ?, ?)
                        ");

                        foreach ($data['variants'] as $variant) {
                            $stmt->execute([
                                $data['product_id'],
                                $variant['sku'] ?: null,
                                $variant['name'],
                                $variant['price_adjustment'] ?: 0,
                                $variant['stock'] ?: 0
                            ]);
                        }
                    }
                }

                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Product updated successfully'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        case 'delete':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['product_id'])) {
                throw new Exception('Product ID is required');
            }
            
            // Soft delete
            $stmt = $pdo->prepare("
                UPDATE Products 
                SET deleted_at = CURRENT_TIMESTAMP 
                WHERE product_id = ? AND deleted_at IS NULL
            ");
            $stmt->execute([$data['product_id']]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception('Product not found');
            }
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Product deleted successfully'
            ]);
            break;

        case 'get-filters':
            // Get categories
            $stmt = $pdo->prepare("
                SELECT category_id, name, level
                FROM Categories 
                WHERE deleted_at IS NULL 
                ORDER BY position, name
            ");
            $stmt->execute();
            $categories = $stmt->fetchAll();

            // Get brands
            $stmt = $pdo->prepare("
                SELECT brand_id, name
                FROM Brands 
                WHERE deleted_at IS NULL 
                ORDER BY name
            ");
            $stmt->execute();
            $brands = $stmt->fetchAll();

            echo json_encode([
                'status' => 'success',
                'data' => [
                    'categories' => $categories,
                    'brands' => $brands
                ]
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