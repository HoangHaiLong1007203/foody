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

error_log("Request to products.php: " . $_SERVER['REQUEST_METHOD'] . " " . $_SERVER['QUERY_STRING']);

try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $action = $_GET['action'] ?? 'list';
    
    switch($action) {
        case 'get':
            try {
                $productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
                error_log("Getting product with ID: " . $productId);
                
                if (!$productId) {
                    throw new Exception('ID sản phẩm không hợp lệ');
                }

                // Lấy thông tin sản phẩm
                $stmt = $pdo->prepare("
                    SELECT 
                        p.*,
                        c.name as category_name,
                        b.name as brand_name
                    FROM Products p
                    LEFT JOIN Categories c ON p.category_id = c.category_id
                    LEFT JOIN Brands b ON p.brand_id = b.brand_id
                    WHERE p.product_id = ?
                ");
                $stmt->execute([$productId]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new Exception('Không thể lấy thông tin sản phẩm');
                }

                // Lấy hình ảnh
                $stmt = $pdo->prepare("
                    SELECT 
                        image_id,
                        image_url,
                        is_primary,
                        position 
                    FROM Product_Images 
                    WHERE product_id = ?
                    ORDER BY position, is_primary DESC
                ");
                $stmt->execute([$productId]);
                $product['images'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Lấy variants
                $stmt = $pdo->prepare("
                    SELECT 
                        variant_id,
                        name,
                        sku,
                        price,
                        sale_price,
                        stock,
                        attributes,
                        status
                    FROM Product_Variants 
                    WHERE product_id = ?
                    ORDER BY variant_id
                ");
                $stmt->execute([$productId]);
                $product['variants'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Tính tổng tồn kho (bao gồm cả biến thể)
                $product['total_stock'] = calculateTotalStock($pdo, $productId);

                // Clear any previous output
                if (ob_get_length()) ob_clean();
                
                // Send response
                echo json_encode([
                    'status' => 'success',
                    'data' => $product
                ]);
                
            } catch (Exception $e) {
                error_log("Error in get product: " . $e->getMessage());
                // Clear any previous output
                if (ob_get_length()) ob_clean();
                
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;

        case 'create':
        case 'update':
            if ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'staff') {
                throw new Exception('Không có quyền thực hiện thao tác này');
            }

            $productId = $_POST['product_id'] ?? null;
            $isUpdate = $action === 'update';

            if ($isUpdate && !$productId) {
                throw new Exception('ID sản phẩm không hợp lệ');
            }

            if (empty($_POST['name'])) {
                throw new Exception('Tên sản phẩm không được để trống');
            }

            $pdo->beginTransaction();
            
            try {
                // Cập nhật dữ liệu theo schema mới
                $data = [
                    'name' => $_POST['name'],
                    'slug' => createSlug($_POST['name']),
                    'sku' => $_POST['sku'] ?? null,
                    'category_id' => $_POST['category_id'] ?: null,
                    'brand_id' => $_POST['brand_id'] ?: null,
                    'short_description' => $_POST['short_description'] ?: null,
                    'description' => $_POST['description'] ?: null,
                    'specifications' => $_POST['specifications'] ?: null,
                    'price' => $_POST['price'],
                    'cost_price' => $_POST['cost_price'] ?: null,
                    'sale_price' => $_POST['sale_price'] ?: null,
                    'sale_start_date' => $_POST['sale_start_date'] ?: null,
                    'sale_end_date' => $_POST['sale_end_date'] ?: null,
                    'stock' => $_POST['stock'] ?? 0,
                    'weight' => $_POST['weight'] ?: null,
                    'length' => $_POST['length'] ?: null,
                    'width' => $_POST['width'] ?: null,
                    'height' => $_POST['height'] ?: null,
                    'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
                    'is_new' => isset($_POST['is_new']) ? 1 : 0,
                    'meta_title' => $_POST['meta_title'] ?: null,
                    'meta_description' => $_POST['meta_description'] ?: null,
                    'status' => $_POST['status'] ?? 'active'
                ];

                if ($isUpdate) {
                    $sql = "UPDATE Products SET " . 
                           implode(', ', array_map(fn($k) => "$k = ?", array_keys($data))) .
                           " WHERE product_id = ?";
                    $data['product_id'] = $productId;
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(array_values($data));
                } else {
                    $columns = implode(', ', array_keys($data));
                    $values = implode(', ', array_fill(0, count($data), '?'));
                    $stmt = $pdo->prepare("INSERT INTO Products ($columns) VALUES ($values)");
                    $stmt->execute(array_values($data));
                    $productId = $pdo->lastInsertId();
                }

                // Xử lý hình ảnh
                if (!empty($_FILES['images'])) {
                    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/products/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }

                    if ($isUpdate) {
                        $stmt = $pdo->prepare("DELETE FROM Product_Images WHERE product_id = ?");
                        $stmt->execute([$productId]);
                    }

                    foreach ($_FILES['images']['tmp_name'] as $i => $tmp_name) {
                        if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                            $fileName = uniqid() . '_' . cleanFileName($_FILES['images']['name'][$i]);
                            if (move_uploaded_file($tmp_name, $uploadDir . $fileName)) {
                                $stmt = $pdo->prepare("
                                    INSERT INTO Product_Images (product_id, image_url, position, is_primary)
                                    VALUES (?, ?, ?, ?)
                                ");
                                $stmt->execute([
                                    $productId,
                                    '/uploads/products/' . $fileName,
                                    $i,
                                    $i === 0 ? 1 : 0
                                ]);
                            }
                        }
                    }
                }

                // Xử lý variants với schema mới
                $variants = json_decode($_POST['variants'] ?? '[]', true);
                if (!empty($variants)) {
                    if ($isUpdate) {
                        $stmt = $pdo->prepare("DELETE FROM Product_Variants WHERE product_id = ?");
                        $stmt->execute([$productId]);
                    }

                    handleProductVariants($pdo, $productId, $variants);
                }

                $pdo->commit();
                echo json_encode([
                    'status' => 'success',
                    'message' => $isUpdate ? 'Cập nhật sản phẩm thành công' : 'Thêm sản phẩm thành công',
                    'product_id' => $productId
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        case 'upload-images':
            if (empty($_FILES['files'])) {
                throw new Exception('Không có file được tải lên');
            }

            $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/products/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $urls = [];
            foreach ($_FILES['files']['tmp_name'] as $i => $tmp_name) {
                if ($_FILES['files']['error'][$i] === UPLOAD_ERR_OK) {
                    $fileName = uniqid() . '_' . cleanFileName($_FILES['files']['name'][$i]);
                    if (move_uploaded_file($tmp_name, $uploadDir . $fileName)) {
                        $urls[] = '/uploads/products/' . $fileName;
                    }
                }
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Tải ảnh thành công',
                'urls' => $urls
            ]);
            break;

        case 'list':
            try {
                $page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
                $limit = max(1, min(100, isset($_GET['limit']) ? (int)$_GET['limit'] : 10));
                $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                $category = isset($_GET['category']) ? trim($_GET['category']) : '';
                $brand = isset($_GET['brand']) ? trim($_GET['brand']) : '';
                $status = isset($_GET['status']) ? trim($_GET['status']) : '';
                $offset = ($page - 1) * $limit;

                // Build where clause
                $where = ["1=1"];
                $params = [];

                if ($search) {
                    $where[] = "(p.name LIKE ? OR p.sku LIKE ?)";
                    $params[] = "%$search%";
                    $params[] = "%$search%";
                }

                if ($category) {
                    $where[] = "p.category_id = ?";
                    $params[] = $category;
                }

                if ($brand) {
                    $where[] = "p.brand_id = ?";
                    $params[] = $brand;
                }

                if ($status) {
                    $where[] = "p.status = ?";
                    $params[] = $status;
                }

                $whereClause = implode(' AND ', $where);

                // Get total records
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM Products p WHERE $whereClause");
                $stmt->execute($params);
                $total = $stmt->fetchColumn();

                // Get products with related data
                $sql = "
                    SELECT 
                        p.*,
                        c.name as category_name,
                        b.name as brand_name,
                        (SELECT pi.image_url FROM Product_Images pi 
                         WHERE pi.product_id = p.product_id AND pi.is_primary = 1 LIMIT 1) as primary_image,
                        (SELECT COUNT(*) FROM Product_Variants pv WHERE pv.product_id = p.product_id) as variant_count,
                        (SELECT COALESCE(SUM(pv.stock), 0) FROM Product_Variants pv WHERE pv.product_id = p.product_id) as variant_stock
                    FROM Products p
                    LEFT JOIN Categories c ON p.category_id = c.category_id
                    LEFT JOIN Brands b ON p.brand_id = b.brand_id
                    WHERE $whereClause
                    ORDER BY p.created_at DESC
                    LIMIT ? OFFSET ?
                ";
                
                $params[] = $limit;
                $params[] = $offset;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get variants and images for each product
                foreach ($products as &$product) {
                    // Get all images
                    $stmt = $pdo->prepare("
                        SELECT image_url, is_primary 
                        FROM Product_Images 
                        WHERE product_id = ? 
                        ORDER BY position
                    ");
                    $stmt->execute([$product['product_id']]);
                    $product['images'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    // Get variants if exists
                    if ($product['variant_count'] > 0) {
                        $stmt = $pdo->prepare("
                            SELECT * FROM Product_Variants 
                            WHERE product_id = ? 
                            ORDER BY variant_id
                        ");
                        $stmt->execute([$product['product_id']]);
                        $product['variants'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    }

                    // Tổng tồn kho = tồn kho sản phẩm chính + tổng tồn kho biến thể
                    $product['total_stock'] = $product['stock'] + $product['variant_stock'];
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
            } catch (Exception $e) {
                throw new Exception('Lỗi khi tải danh sách sản phẩm: ' . $e->getMessage());
            }
            break;

        case 'delete':
            if ($_SESSION['admin_role'] !== 'admin') {
                throw new Exception('Không có quyền thực hiện thao tác này');
            }

            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['product_id'])) {
                throw new Exception('ID sản phẩm không hợp lệ');
            }
            
            $pdo->beginTransaction();
            try {
                // Xóa variants
                $stmt = $pdo->prepare("DELETE FROM Product_Variants WHERE product_id = ?");
                $stmt->execute([$data['product_id']]);
                
                // Xóa images
                $stmt = $pdo->prepare("
                    SELECT image_url FROM Product_Images WHERE product_id = ?
                ");
                $stmt->execute([$data['product_id']]);
                $images = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($images as $imageUrl) {
                    $filePath = $_SERVER['DOCUMENT_ROOT'] . $imageUrl;
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
                
                $stmt = $pdo->prepare("DELETE FROM Product_Images WHERE product_id = ?");
                $stmt->execute([$data['product_id']]);
                
                // Xóa sản phẩm
                $stmt = $pdo->prepare("DELETE FROM Products WHERE product_id = ?");
                $stmt->execute([$data['product_id']]);
                
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Xóa sản phẩm thành công'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        case 'get-filters':
            try {
                // Get categories with proper ordering
                $stmt = $pdo->prepare("
                    WITH RECURSIVE CategoryPath AS (
                        SELECT category_id, name, parent_id, 0 as level
                        FROM Categories
                        WHERE parent_id IS NULL AND status = 'active'
                        
                        UNION ALL
                        
                        SELECT c.category_id, c.name, c.parent_id, cp.level + 1
                        FROM Categories c
                        INNER JOIN CategoryPath cp ON c.parent_id = cp.category_id
                        WHERE c.status = 'active'
                    )
                    SELECT * FROM CategoryPath
                    ORDER BY level, name
                ");
                $stmt->execute();
                $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Get active brands
                $stmt = $pdo->prepare("
                    SELECT brand_id, name
                    FROM Brands 
                    WHERE status = 'active'
                    ORDER BY name
                ");
                $stmt->execute();
                $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);

                ob_clean(); // Xóa mọi output trước khi gửi JSON
                echo json_encode([
                    'status' => 'success',
                    'data' => [
                        'categories' => $categories,
                        'brands' => $brands
                    ]
                ]);
            } catch (Exception $e) {
                ob_clean(); // Xóa mọi output trước khi gửi JSON error
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Lỗi khi tải bộ lọc: ' . $e->getMessage()
                ]);
            }
            break;

        case 'bulk-delete':
            if ($_SESSION['admin_role'] !== 'admin') {
                throw new Exception('Không có quyền thực hiện thao tác này');
            }

            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['product_ids']) || !is_array($data['product_ids'])) {
                throw new Exception('Danh sách sản phẩm không hợp lệ');
            }
            
            $pdo->beginTransaction();
            try {
                $placeholders = str_repeat('?,', count($data['product_ids']) - 1) . '?';
                
                // Xóa variants
                $stmt = $pdo->prepare("DELETE FROM Product_Variants WHERE product_id IN ($placeholders)");
                $stmt->execute($data['product_ids']);
                
                // Xóa images
                $stmt = $pdo->prepare("
                    SELECT image_url FROM Product_Images WHERE product_id IN ($placeholders)
                ");
                $stmt->execute($data['product_ids']);
                $images = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($images as $imageUrl) {
                    $filePath = $_SERVER['DOCUMENT_ROOT'] . $imageUrl;
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
                
                $stmt = $pdo->prepare("DELETE FROM Product_Images WHERE product_id IN ($placeholders)");
                $stmt->execute($data['product_ids']);
                
                // Xóa sản phẩm
                $stmt = $pdo->prepare("DELETE FROM Products WHERE product_id IN ($placeholders)");
                $stmt->execute($data['product_ids']);
                
                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Xóa ' . count($data['product_ids']) . ' sản phẩm thành công'
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        case 'save':
            if (!isset($_POST['name']) || empty($_POST['name'])) {
                throw new Exception('Tên sản phẩm không được để trống');
            }

            $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
            $isUpdate = !empty($productId);

            try {
                $pdo->beginTransaction();

                // Chuẩn bị dữ liệu
                $data = [
                    'name' => $_POST['name'],
                    'slug' => $_POST['slug'] ?: createSlug($_POST['name']),
                    'sku' => $_POST['sku'] ?: null,
                    'category_id' => $_POST['category_id'] ?: null,
                    'brand_id' => $_POST['brand_id'] ?: null,
                    'description' => $_POST['description'] ?: null,
                    'short_description' => $_POST['short_description'] ?: null,
                    'specifications' => $_POST['specifications'] ?: null,
                    'price' => $_POST['price'] ?: 0,
                    'sale_price' => $_POST['sale_price'] ?: null,
                    'stock' => $_POST['stock'] ?: 0,
                    'status' => $_POST['status'] ?: 'inactive',
                    'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
                    'meta_title' => $_POST['meta_title'] ?: null,
                    'meta_description' => $_POST['meta_description'] ?: null
                ];

                if ($isUpdate) {
                    // Update existing product
                    $sql = "UPDATE Products SET " . 
                           implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data))) .
                           " WHERE product_id = :product_id";
                    $data['product_id'] = $productId;
                } else {
                    // Insert new product
                    $sql = "INSERT INTO Products (" . implode(', ', array_keys($data)) . ") 
                            VALUES (:" . implode(', :', array_keys($data)) . ")";
                }

                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);

                if (!$isUpdate) {
                    $productId = $pdo->lastInsertId();
                }

                // Handle images
                if (!empty($_FILES['images']['name'][0])) {
                    handleProductImages($pdo, $productId, $_FILES['images']);
                }

                // Handle variants
                if (!empty($_POST['variants'])) {
                    handleProductVariants($pdo, $productId, $_POST['variants']);
                }

                $pdo->commit();
                
                echo json_encode([
                    'status' => 'success',
                    'message' => $isUpdate ? 'Cập nhật sản phẩm thành công' : 'Thêm sản phẩm thành công',
                    'product_id' => $productId
                ]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        case 'delete-image':
            echo json_encode(deleteImage($pdo));
            break;

        case 'toggle-status':
            try {
                $data = json_decode(file_get_contents('php://input'), true);
                if (empty($data['product_id'])) {
                    throw new Exception('ID sản phẩm không hợp lệ');
                }
                
                $stmt = $pdo->prepare("
                    UPDATE Products 
                    SET status = CASE 
                        WHEN status = 'active' THEN 'inactive' 
                        ELSE 'active' 
                    END
                    WHERE product_id = ?
                ");
                
                $stmt->execute([$data['product_id']]);
                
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

// Lưu/cập nhật sản phẩm
function saveProduct($pdo) {
    $pdo->beginTransaction();
    
    try {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $data = [
            'name' => $_POST['name'],
            'slug' => $_POST['slug'] ?: createSlug($_POST['name']),
            'sku' => $_POST['sku'],
            'category_id' => $_POST['category_id'],
            'brand_id' => $_POST['brand_id'] ?: null,
            'short_description' => $_POST['short_description'],
            'description' => $_POST['description'],
            'specifications' => $_POST['specifications'],
            'price' => $_POST['price'],
            'sale_price' => $_POST['sale_price'] ?: null,
            'stock' => $_POST['stock'] ?? 0,
            'status' => $_POST['status'],
            'meta_title' => $_POST['meta_title'],
            'meta_description' => $_POST['meta_description']
        ];

        if ($productId) {
            // Cập nhật sản phẩm
            $sql = "UPDATE Products SET ";
            $sql .= implode("=?, ", array_keys($data)) . "=?, ";
            $sql .= "updated_at=NOW() WHERE product_id=?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([...array_values($data), $productId]);
        } else {
            // Thêm sản phẩm mới
            $sql = "INSERT INTO Products (" . implode(", ", array_keys($data)) . ") ";
            $sql .= "VALUES (" . str_repeat("?,", count($data)-1) . "?)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array_values($data));
            $productId = $pdo->lastInsertId();
        }

        // Xử lý hình ảnh
        if (!empty($_FILES['images'])) {
            $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/products/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                $fileName = uniqid() . '_' . $_FILES['images']['name'][$key];
                $filePath = $uploadDir . $fileName;
                
                if (move_uploaded_file($tmp_name, $filePath)) {
                    $stmt = $pdo->prepare("
                        INSERT INTO Product_Images (product_id, image_url, position)
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([
                        $productId,
                        '/uploads/products/' . $fileName,
                        $key
                    ]);
                }
            }
        }

        // Xử lý biến thể
        if (!empty($_POST['variants'])) {
            // Xóa biến thể cũ nếu là cập nhật
            if ($productId) {
                $stmt = $pdo->prepare("DELETE FROM Product_Variants WHERE product_id = ?");
                $stmt->execute([$productId]);
            }

            // Thêm biến thể mới
            $stmt = $pdo->prepare("
                INSERT INTO Product_Variants (
                    product_id, name, sku, attributes, price, stock
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($_POST['variants']['name'] as $key => $name) {
                $stmt->execute([
                    $productId,
                    $name,
                    $_POST['variants']['sku'][$key],
                    $_POST['variants']['attributes'][$key],
                    $_POST['variants']['price'][$key],
                    $_POST['variants']['stock'][$key]
                ]);
            }
        }

        $pdo->commit();
        
        return [
            'status' => 'success',
            'message' => $productId ? 'Cập nhật sản phẩm thành công' : 'Thêm sản phẩm thành công',
            'product_id' => $productId
        ];

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Xóa hình ảnh
function deleteImage($pdo) {
    $imageId = filter_input(INPUT_POST, 'image_id', FILTER_VALIDATE_INT);
    if (!$imageId) {
        throw new Exception('Invalid image ID');
    }

    // Lấy thông tin hình ảnh
    $stmt = $pdo->prepare("SELECT image_url FROM Product_Images WHERE image_id = ?");
    $stmt->execute([$imageId]);
    $image = $stmt->fetch();

    if ($image) {
        // Xóa file
        $filePath = $_SERVER['DOCUMENT_ROOT'] . $image['image_url'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Xóa record trong database
        $stmt = $pdo->prepare("DELETE FROM Product_Images WHERE image_id = ?");
        $stmt->execute([$imageId]);
    }

    return [
        'status' => 'success',
        'message' => 'Xóa hình ảnh thành công'
    ];
}

// Helper function tạo slug
function createSlug($string) {
    $search = array(
        '#(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)#',
        '#(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)#',
        '#(ì|í|ị|ỉ|ĩ)#',
        '#(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)#',
        '#(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)#',
        '#(ỳ|ý|ỵ|ỷ|ỹ)#',
        '#(đ)#',
        '#[^a-z0-9\-\_]#',
    );
    $replace = array(
        'a',
        'e',
        'i',
        'o',
        'u',
        'y',
        'd',
        '-',
    );
    $string = strtolower($string);
    $string = preg_replace($search, $replace, $string);
    $string = preg_replace('/(-)+/', '-', $string);
    return trim($string, '-');
}

function handleProductImages($pdo, $productId, $files) {
    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/products/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    foreach ($files['tmp_name'] as $key => $tmp_name) {
        if ($files['error'][$key] === UPLOAD_ERR_OK) {
            $fileName = uniqid() . '_' . cleanFileName($files['name'][$key]);
            if (move_uploaded_file($tmp_name, $uploadDir . $fileName)) {
                $stmt = $pdo->prepare("
                    INSERT INTO Product_Images (product_id, image_url, position, is_primary)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $productId,
                    '/uploads/products/' . $fileName,
                    $key,
                    $key === 0 ? 1 : 0
                ]);
            }
        }
    }
}

function handleProductVariants($pdo, $productId, $variants) {
    // Xóa variants cũ nếu có
    $stmt = $pdo->prepare("DELETE FROM Product_Variants WHERE product_id = ?");
    $stmt->execute([$productId]);

    // Debug log
    error_log("Variants data type: " . gettype($variants));
    error_log("Variants data received: " . (is_string($variants) ? $variants : json_encode($variants)));

    // Check if variants is a JSON string and decode it if needed
    if (is_string($variants)) {
        try {
            $variants = json_decode($variants, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("JSON decode error: " . json_last_error_msg());
                return; // Skip processing if JSON is invalid
            }
        } catch (Exception $e) {
            error_log("Exception decoding variants: " . $e->getMessage());
            return;
        }
    }

    // Validate variants structure
    if (!is_array($variants) || empty($variants)) {
        error_log("Invalid or empty variants data");
        return; // Skip processing variants if data is invalid
    }

    // Prepare the insert statement
    $stmt = $pdo->prepare("
        INSERT INTO Product_Variants (
            product_id, name, sku, price, sale_price, stock, attributes, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
    ");

    try {
        // Process variants based on format
        if (isset($variants['name']) && is_array($variants['name'])) {
            // Format from form.php: {name: [...], sku: [...], ...}
            foreach ($variants['name'] as $key => $name) {
                if (empty($name)) continue; // Skip empty variants
                
                // Xử lý SKU
                $sku = null;
                if (isset($variants['sku'][$key])) {
                    $sku = trim($variants['sku'][$key]); // Đảm bảo loại bỏ khoảng trắng
                    $sku = !empty($sku) ? $sku : null; // Nếu rỗng thì gán null
                }
                
                // Tạo object thuộc tính
                $attributesObj = [];
                
                // Kiểm tra nếu có dữ liệu attributes (chuỗi hiển thị) 
                if (isset($variants['attributes']) && isset($variants['attributes'][$key]) && !empty($variants['attributes'][$key])) {
                    $attributesText = $variants['attributes'][$key];
                    
                    // Parse thuộc tính từ text (format "color: Red, size: XL")
                    $pairs = explode(',', $attributesText);
                    foreach ($pairs as $pair) {
                        $parts = explode(':', $pair, 2);
                        if (count($parts) == 2) {
                            $attrName = trim($parts[0]);
                            $attrValue = trim($parts[1]);
                            if (!empty($attrName) && !empty($attrValue)) {
                                $attributesObj[$attrName] = $attrValue;
                            }
                        }
                    }
                } 
                // Kiểm tra nếu có dữ liệu attributes_json (từ form.php)
                elseif (isset($variants['attributes_json']) && isset($variants['attributes_json'][$key])) {
                    $jsonData = $variants['attributes_json'][$key];
                    if (!empty($jsonData)) {
                        $attrData = null;
                        
                        if (is_string($jsonData)) {
                            $attrData = json_decode($jsonData, true);
                        } else if (is_array($jsonData)) {
                            $attrData = $jsonData;
                        }
                        
                        if (is_array($attrData)) {
                            foreach ($attrData as $attr) {
                                if (isset($attr['name']) && isset($attr['value']) && 
                                    !empty($attr['name']) && !empty($attr['value'])) {
                                    $attributesObj[$attr['name']] = $attr['value'];
                                }
                            }
                        }
                    }
                } 
                // Kiểm tra nếu có color và size riêng biệt
                else {
                    if (isset($variants['color']) && isset($variants['color'][$key]) && !empty($variants['color'][$key])) {
                        $attributesObj['color'] = trim($variants['color'][$key]);
                    }
                    
                    if (isset($variants['size']) && isset($variants['size'][$key]) && !empty($variants['size'][$key])) {
                        $attributesObj['size'] = trim($variants['size'][$key]);
                    }
                }
                
                // Convert thành JSON chỉ khi có dữ liệu
                $attributesJson = !empty($attributesObj) ? 
                    json_encode($attributesObj, JSON_UNESCAPED_UNICODE) : null;
                
                error_log("Variant $key attributes: " . ($attributesJson ?: "empty"));
                
                $stmt->execute([
                    $productId,
                    $name,
                    $sku, // SKU đã được xử lý
                    isset($variants['price'][$key]) ? floatval($variants['price'][$key]) : 0,
                    isset($variants['sale_price'][$key]) && !empty($variants['sale_price'][$key]) ? 
                        floatval($variants['sale_price'][$key]) : null,
                    isset($variants['stock'][$key]) ? intval($variants['stock'][$key]) : 0,
                    $attributesJson
                ]);
            }
        } else {
            // Format: [{name: '...', sku: '...', ...}, {...}]
            foreach ($variants as $variant) {
                if (!is_array($variant) || empty($variant['name'])) continue;
                
                // Xử lý SKU
                $sku = null;
                if (isset($variant['sku'])) {
                    $sku = trim($variant['sku']); // Đảm bảo loại bỏ khoảng trắng
                    $sku = !empty($sku) ? $sku : null; // Nếu rỗng thì gán null
                }
                
                // Tạo object thuộc tính
                $attributesObj = [];
                
                // Kiểm tra các nguồn dữ liệu thuộc tính khác nhau
                
                // 1. Từ attributes_data (mảng đối tượng)
                if (isset($variant['attributes_data']) && is_array($variant['attributes_data'])) {
                    foreach ($variant['attributes_data'] as $attr) {
                        if (isset($attr['name']) && isset($attr['value']) && 
                            !empty($attr['name']) && !empty($attr['value'])) {
                            $attributesObj[$attr['name']] = $attr['value'];
                        }
                    }
                }
                // 2. Từ thuộc tính (chuỗi đã được định dạng)
                elseif (isset($variant['attributes']) && !empty($variant['attributes'])) {
                    if (is_string($variant['attributes'])) {
                        // Trường hợp đặc biệt: Đã là JSON, thử parse
                        if (substr($variant['attributes'], 0, 1) === '{' && 
                            substr($variant['attributes'], -1) === '}') {
                            try {
                                $parsed = json_decode($variant['attributes'], true);
                                if (is_array($parsed)) {
                                    $attributesObj = $parsed;
                                }
                            } catch (Exception $e) {
                                // Nếu parse thất bại, xử lý như chuỗi thường
                            }
                        }
                        
                        // Nếu không phải JSON hoặc parse thất bại, xử lý như chuỗi "key: value"
                        if (empty($attributesObj)) {
                            $pairs = explode(',', $variant['attributes']);
                            foreach ($pairs as $pair) {
                                $parts = explode(':', $pair, 2);
                                if (count($parts) == 2) {
                                    $attrName = trim($parts[0]);
                                    $attrValue = trim($parts[1]);
                                    if (!empty($attrName) && !empty($attrValue) && $attrValue !== 'null') {
                                        $attributesObj[$attrName] = $attrValue;
                                    }
                                }
                            }
                        }
                    }
                }
                // 3. Từ color, size trực tiếp
                else {
                    if (isset($variant['color']) && !empty($variant['color'])) {
                        $attributesObj['color'] = trim($variant['color']);
                    }
                    
                    if (isset($variant['size']) && !empty($variant['size'])) {
                        $attributesObj['size'] = trim($variant['size']);
                    }
                }
                
                // Convert thành JSON chỉ khi có dữ liệu
                $attributesJson = !empty($attributesObj) ? 
                    json_encode($attributesObj, JSON_UNESCAPED_UNICODE) : null;
                
                error_log("Variant attributes: " . ($attributesJson ?: "empty"));
                
                $stmt->execute([
                    $productId,
                    $variant['name'],
                    $sku, // SKU đã được xử lý
                    isset($variant['price']) ? floatval($variant['price']) : 0,
                    isset($variant['sale_price']) && !empty($variant['sale_price']) ? 
                        floatval($variant['sale_price']) : null,
                    isset($variant['stock']) ? intval($variant['stock']) : 0,
                    $attributesJson
                ]);
            }
        }
        
        // Cập nhật tổng số lượng tồn kho
        $totalStock = calculateTotalStock($pdo, $productId);
        $updateStockStmt = $pdo->prepare("UPDATE Products SET stock = ? WHERE product_id = ?");
        $updateStockStmt->execute([$totalStock, $productId]);
        
    } catch (Exception $e) {
        error_log("Error inserting variants: " . $e->getMessage());
        if ($e instanceof PDOException) {
            error_log("SQL State: " . $e->errorInfo[0] . " - " . $e->errorInfo[2]);
        }
        throw $e; // Rethrow to handle in transaction
    }
}

function cleanFileName($fileName) {
    return preg_replace("/[^a-zA-Z0-9.]/", "_", $fileName);
}

// Cập nhật hàm tính tổng số lượng tồn kho cho sản phẩm
function calculateTotalStock($pdo, $productId) {
    try {
        // Lấy tồn kho từ sản phẩm chính
        $stmt = $pdo->prepare("SELECT stock FROM Products WHERE product_id = ?");
        $stmt->execute([$productId]);
        $mainStock = (int)$stmt->fetchColumn();
        
        // Lấy tổng tồn kho từ các biến thể
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(stock), 0) FROM Product_Variants WHERE product_id = ?");
        $stmt->execute([$productId]);
        $variantStock = (int)$stmt->fetchColumn();
        
        // Tổng số lượng = tồn kho sản phẩm chính + tổng tồn kho từ các biến thể
        $totalStock = $mainStock + $variantStock;
        
        return $totalStock;
    } catch (Exception $e) {
        error_log("Error calculating total stock: " . $e->getMessage());
        return 0;
    }
}
?>