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

// Hàm cập nhật level cho các danh mục con
function updateChildCategoriesLevel($conn, $parentId, $parentLevel = null) {
    // Vô hiệu hóa hoàn toàn hàm này vì không có cột level trong cơ sở dữ liệu
    return;
}

// Lấy action từ request
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            // Lấy tham số từ query string
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $search = $_GET['search'] ?? '';
            $category = $_GET['category'] ?? '';
            $status = $_GET['status'] ?? '';
            
            // Tính offset
            $offset = ($page - 1) * $limit;
            
            // Xây dựng query
            $conditions = ["p.deleted_at IS NULL"]; // Chỉ lấy những bài viết chưa bị xóa
            $params = [];
            
            if (!empty($search)) {
                // Đơn giản hóa điều kiện tìm kiếm để tránh lỗi
                $conditions[] = "(p.title LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            if (!empty($category)) {
                $conditions[] = "p.category_id = :category";
                $params[':category'] = $category;
            }
            
            if (!empty($status)) {
                $conditions[] = "p.status = :status";
                $params[':status'] = $status;
            }
            
            $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
            
            // Debug để kiểm tra câu truy vấn và tham số
            error_log("Where clause: $whereClause");
            error_log("Params: " . print_r($params, true));
            
            // Đếm tổng số bài viết - Tách hoàn toàn query đếm
            $countSql = "SELECT COUNT(*) FROM Posts p $whereClause";
            $countStmt = $conn->prepare($countSql);
            
            // Binding parameters cho query đếm
            foreach ($params as $key => $value) {
                $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $countStmt->bindValue($key, $value, $type);
            }
            
            $countStmt->execute();
            $total = $countStmt->fetchColumn();
            
            // Tạo query mới hoàn toàn để lấy danh sách bài viết
            $listSql = "SELECT p.post_id, p.title, p.slug, p.summary, p.featured_image, p.views, 
                        p.status, p.is_featured, p.allow_comments, p.published_at, p.created_at, p.updated_at,
                        u.first_name, u.last_name, u.avatar, CONCAT(u.first_name, ' ', u.last_name) as author_name,
                        c.name as category_name, p.category_id
                        FROM Posts p
                        LEFT JOIN Users u ON p.user_id = u.user_id
                        LEFT JOIN Post_Categories c ON p.category_id = c.category_id
                        $whereClause
                        ORDER BY p.created_at DESC
                        LIMIT :limit OFFSET :offset";
            
            $listStmt = $conn->prepare($listSql);
            
            // Binding tham số cho câu query danh sách
            foreach ($params as $key => $value) {
                $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $listStmt->bindValue($key, $value, $type);
            }
            
            // Binding riêng biệt cho limit và offset
            $listStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            
            // Log để debug
            error_log("List SQL: $listSql");
            error_log("List params: " . print_r(array_merge($params, [':limit' => $limit, ':offset' => $offset]), true));
            
            $listStmt->execute();
            $posts = $listStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Tính số trang
            $totalPages = ceil($total / $limit);
            
            // Lấy thống kê bài viết
            $statisticsSql = "SELECT 
                                (SELECT COUNT(*) FROM Posts WHERE deleted_at IS NULL) as total_posts,
                                (SELECT COUNT(*) FROM Posts WHERE status = 'published' AND deleted_at IS NULL) as published_posts,
                                (SELECT COUNT(*) FROM Posts WHERE status = 'draft' AND deleted_at IS NULL) as draft_posts,
                                (SELECT SUM(views) FROM Posts WHERE deleted_at IS NULL) as total_views,
                                (
                                    SELECT 
                                        CASE 
                                            WHEN prev_month = 0 THEN 0
                                            ELSE ROUND(((curr_month - prev_month) / prev_month) * 100, 1)
                                        END
                                    FROM (
                                        SELECT 
                                            (SELECT COUNT(*) FROM Posts WHERE deleted_at IS NULL AND created_at >= DATE_FORMAT(NOW() ,'%Y-%m-01')) as curr_month,
                                            (SELECT COUNT(*) FROM Posts WHERE deleted_at IS NULL AND created_at >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH) ,'%Y-%m-01') AND created_at < DATE_FORMAT(NOW() ,'%Y-%m-01')) as prev_month
                                    ) as growth
                                ) as growth_rate";
                                
            $stmt = $conn->prepare($statisticsSql);
            $stmt->execute();
            $statistics = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Trả về kết quả
            echo json_encode([
                'status' => 'success',
                'data' => $posts,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'total_pages' => $totalPages
                ],
                'statistics' => $statistics
            ]);
            break;
            
        case 'detail':
            // Lấy thông tin chi tiết bài viết
            $postId = $_GET['post_id'] ?? 0;
            
            $sql = "SELECT p.*, 
                    u.first_name, u.last_name, u.avatar, CONCAT(u.first_name, ' ', u.last_name) as author_name,
                    c.name as category_name
                    FROM Posts p
                    LEFT JOIN Users u ON p.user_id = u.user_id
                    LEFT JOIN Post_Categories c ON p.category_id = c.category_id
                    WHERE p.post_id = :post_id AND p.deleted_at IS NULL";
            
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':post_id', $postId, PDO::PARAM_INT);
            $stmt->execute();
            
            $post = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$post) {
                echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy bài viết']);
                exit();
            }
            
            echo json_encode(['status' => 'success', 'data' => $post]);
            break;
            
        case 'save':
            // Kiểm tra nếu là cập nhật hay thêm mới
            $isUpdate = !empty($_POST['post_id']);
            
            // Thêm debug để kiểm tra dữ liệu đầu vào chi tiết hơn
            error_log("POST data: " . print_r($_POST, true));
            error_log("FILES data: " . print_r($_FILES, true));
            
            // Validate dữ liệu - Kiểm tra từng trường cụ thể với thông báo chi tiết hơn
            $errors = [];
            if (empty($_POST['title'])) $errors[] = 'tiêu đề';
            if (empty($_POST['content'])) {
                $errors[] = 'nội dung';
                error_log("Content is empty in request. POST data: " . print_r($_POST, true));
            }
            if (empty($_POST['category_id'])) $errors[] = 'danh mục';
            
            if (!empty($errors)) {
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Vui lòng nhập đầy đủ thông tin bắt buộc: ' . implode(', ', $errors)
                ]);
                exit();
            }
            
            // Xử lý slug
            $slug = $_POST['slug'] ?? '';
            if (empty($slug)) {
                // Tạo slug từ tiêu đề
                $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', 
                       iconv('UTF-8', 'ASCII//TRANSLIT', $_POST['title'])), '-'));
                
                // Xử lý trường hợp không chuyển đổi được dấu
                if (empty($slug)) {
                    $slug = preg_replace('/[^a-zA-Z0-9-]+/', '-', $_POST['title']);
                    $slug = strtolower(trim($slug, '-'));
                }
                
                // Nếu vẫn trống, dùng timestamp
                if (empty($slug)) {
                    $slug = 'post-' . time();
                }
            }
            
            // Kiểm tra slug đã tồn tại chưa
            try {
                $checkSql = "SELECT COUNT(*) FROM Posts WHERE 
                             slug = :slug
                             AND post_id != :post_id 
                             AND deleted_at IS NULL";
                
                $stmt = $conn->prepare($checkSql);
                $stmt->bindValue(':slug', $slug);
                $stmt->bindValue(':post_id', $_POST['post_id'] ?? 0);
                $stmt->execute();
                
                if ($stmt->fetchColumn() > 0) {
                    // Nếu slug đã tồn tại, thêm timestamp vào
                    $slug = $slug . '-' . time();
                }
                
                // Xử lý upload ảnh đại diện nếu có
                $featuredImagePath = null;
                if (isset($_FILES['featured_image']) && $_FILES['featured_image']['size'] > 0 && $_FILES['featured_image']['error'] == 0) {
                    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/posts/';
                    
                    // Tạo thư mục nếu chưa tồn tại
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    
                    $filename = uniqid() . '_' . basename($_FILES['featured_image']['name']);
                    $uploadFile = $uploadDir . $filename;
                    
                    if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $uploadFile)) {
                        $featuredImagePath = '/uploads/posts/' . $filename;
                    } else {
                        error_log("Failed to move uploaded file: " . $_FILES['featured_image']['error']);
                    }
                }
                
                // Xử lý ngày xuất bản
                $publishedAt = null;
                if (!empty($_POST['published_at'])) {
                    $publishedAt = $_POST['published_at'];
                } else if (isset($_POST['status']) && $_POST['status'] === 'published') {
                    $publishedAt = date('Y-m-d H:i:s');
                }
                
                if ($isUpdate) {
                    // Cập nhật bài viết
                    $sql = "UPDATE Posts SET 
                            title = :title,
                            slug = :slug,
                            summary = :summary,
                            content = :content,
                            category_id = :category_id,
                            status = :status,
                            meta_title = :meta_title,
                            meta_description = :meta_description,
                            is_featured = :is_featured,
                            allow_comments = :allow_comments,
                            updated_at = NOW()";
                    
                    // Thêm ngày xuất bản nếu có
                    if ($publishedAt) {
                        $sql .= ", published_at = :published_at";
                    }
                    
                    // Thêm ảnh đại diện nếu có
                    if ($featuredImagePath) {
                        $sql .= ", featured_image = :featured_image";
                    }
                    
                    $sql .= " WHERE post_id = :post_id";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->bindValue(':title', $_POST['title']);
                    $stmt->bindValue(':slug', $slug);
                    $stmt->bindValue(':summary', $_POST['summary'] ?? null);
                    $stmt->bindValue(':content', $_POST['content']);
                    $stmt->bindValue(':category_id', $_POST['category_id']);
                    $stmt->bindValue(':status', $_POST['status'] ?? 'draft');
                    $stmt->bindValue(':meta_title', $_POST['meta_title'] ?? null);
                    $stmt->bindValue(':meta_description', $_POST['meta_description'] ?? null);
                    $stmt->bindValue(':is_featured', isset($_POST['is_featured']) ? 1 : 0);
                    $stmt->bindValue(':allow_comments', isset($_POST['allow_comments']) ? 1 : 0);
                    $stmt->bindValue(':post_id', $_POST['post_id']);
                    
                    if ($publishedAt) {
                        $stmt->bindValue(':published_at', $publishedAt);
                    }
                    
                    if ($featuredImagePath) {
                        $stmt->bindValue(':featured_image', $featuredImagePath);
                    }
                    
                    $result = $stmt->execute();
                    
                    if (!$result) {
                        $errorInfo = $stmt->errorInfo();
                        throw new PDOException("SQL Error: " . $errorInfo[2]);
                    }
                    
                    echo json_encode(['status' => 'success', 'message' => 'Cập nhật bài viết thành công']);
                } else {
                    // Thêm mới bài viết
                    $sql = "INSERT INTO Posts (
                            title, slug, summary, content, featured_image, category_id, user_id,
                            status, meta_title, meta_description, is_featured, allow_comments,
                            published_at, created_at, updated_at
                            ) VALUES (
                            :title, :slug, :summary, :content, :featured_image, :category_id, :user_id,
                            :status, :meta_title, :meta_description, :is_featured, :allow_comments,
                            :published_at, NOW(), NOW()
                            )";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->bindValue(':title', $_POST['title']);
                    $stmt->bindValue(':slug', $slug);
                    $stmt->bindValue(':summary', $_POST['summary'] ?? null);
                    $stmt->bindValue(':content', $_POST['content']);
                    $stmt->bindValue(':featured_image', $featuredImagePath);
                    $stmt->bindValue(':category_id', $_POST['category_id']);
                    $stmt->bindValue(':user_id', $_SESSION['admin_user_id']);
                    $stmt->bindValue(':status', $_POST['status'] ?? 'draft');
                    $stmt->bindValue(':meta_title', $_POST['meta_title'] ?? null);
                    $stmt->bindValue(':meta_description', $_POST['meta_description'] ?? null);
                    $stmt->bindValue(':is_featured', isset($_POST['is_featured']) ? 1 : 0);
                    $stmt->bindValue(':allow_comments', isset($_POST['allow_comments']) ? 1 : 0);
                    $stmt->bindValue(':published_at', $publishedAt);
                    
                    // Thực thi và kiểm tra lỗi trực tiếp
                    $result = $stmt->execute();
                    
                    if (!$result) {
                        $errorInfo = $stmt->errorInfo();
                        throw new PDOException("SQL Error: " . $errorInfo[2]);
                    }
                    
                    echo json_encode([
                        'status' => 'success', 
                        'message' => 'Thêm bài viết thành công',
                        'post_id' => $conn->lastInsertId()
                    ]);
                }
            } catch (PDOException $e) {
                error_log("SQL Error: " . $e->getMessage());
                echo json_encode(['status' => 'error', 'message' => 'Lỗi khi lưu bài viết: ' . $e->getMessage()]);
                exit();
            }
            break;
            
        case 'delete':
            // Lấy dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['post_id'])) {
                echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ']);
                exit();
            }
            
            // Xóa mềm bài viết (soft delete)
            $sql = "UPDATE Posts SET deleted_at = NOW(), status = 'draft', updated_at = NOW() WHERE post_id = :post_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':post_id', $data['post_id'], PDO::PARAM_INT);
            $stmt->execute();
            
            echo json_encode(['status' => 'success', 'message' => 'Xóa bài viết thành công']);
            break;
            
        case 'categories':
            // Lấy danh sách tất cả danh mục
            $sql = "SELECT c.*, 
                    (SELECT COUNT(*) FROM Posts p WHERE p.category_id = c.category_id AND p.deleted_at IS NULL) as post_count
                    FROM Post_Categories c
                    WHERE c.deleted_at IS NULL
                    ORDER BY c.position, c.name";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Tính toán level cho mỗi danh mục
            $categoryMap = [];
            foreach ($categories as &$category) {
                $category['level'] = 0; // Mặc định level = 0
                $categoryMap[$category['category_id']] = &$category;
            }
            
            // Cập nhật level dựa trên parent_id
            foreach ($categories as &$category) {
                if (!empty($category['parent_id']) && isset($categoryMap[$category['parent_id']])) {
                    $category['level'] = $categoryMap[$category['parent_id']]['level'] + 1;
                }
            }
            
            // Lấy thống kê danh mục
            $statisticsSql = "SELECT 
                                (SELECT COUNT(*) FROM Post_Categories WHERE deleted_at IS NULL) as total_categories,
                                (SELECT COUNT(*) FROM Posts WHERE deleted_at IS NULL) as total_posts
                             ";
            
            $stmt = $conn->prepare($statisticsSql);
            $stmt->execute();
            $statistics = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Lấy top 5 danh mục có nhiều bài viết nhất
            $topCategoriesSql = "SELECT c.category_id, c.name, 
                                  COUNT(p.post_id) as post_count
                                  FROM Post_Categories c
                                  LEFT JOIN Posts p ON c.category_id = p.category_id AND p.deleted_at IS NULL
                                  WHERE c.deleted_at IS NULL
                                  GROUP BY c.category_id
                                  ORDER BY post_count DESC, c.name
                                  LIMIT 5";
            
            $stmt = $conn->prepare($topCategoriesSql);
            $stmt->execute();
            $topCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $statistics['top_categories'] = $topCategories;
            
            echo json_encode([
                'status' => 'success',
                'data' => $categories,
                'statistics' => $statistics
            ]);
            break;
            
        case 'save-category':
            // Kiểm tra nếu là cập nhật hay thêm mới
            $isUpdate = !empty($_POST['category_id']);
            
            // Debug thông tin đầu vào
            error_log("Category POST data: " . print_r($_POST, true));
            
            // Validate dữ liệu
            if (empty($_POST['name'])) {
                echo json_encode(['status' => 'error', 'message' => 'Vui lòng nhập tên danh mục']);
                exit();
            }
            
            // Xử lý slug
            $slug = $_POST['slug'] ?? '';
            if (empty($slug)) {
                // Tạo slug từ tên
                $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', 
                       iconv('UTF-8', 'ASCII//TRANSLIT', $_POST['name'])), '-'));
                
                // Xử lý trường hợp không chuyển đổi được dấu
                if (empty($slug)) {
                    $slug = preg_replace('/[^a-zA-Z0-9-]+/', '-', $_POST['name']);
                    $slug = strtolower(trim($slug, '-'));
                }
                
                // Nếu vẫn trống, dùng timestamp
                if (empty($slug)) {
                    $slug = 'category-' . time();
                }
            }
            
            try {
                // Kiểm tra slug đã tồn tại chưa
                $checkSql = "SELECT COUNT(*) FROM Post_Categories WHERE 
                             slug = :slug
                             AND category_id != :category_id 
                             AND deleted_at IS NULL";
                
                $stmt = $conn->prepare($checkSql);
                $stmt->bindValue(':slug', $slug);
                $stmt->bindValue(':category_id', $_POST['category_id'] ?? 0);
                $stmt->execute();
                
                if ($stmt->fetchColumn() > 0) {
                    // Nếu slug đã tồn tại, thêm timestamp vào
                    $slug = $slug . '-' . time();
                }
                
                // Xử lý upload ảnh đại diện nếu có
                $imageUrl = null;
                if (isset($_FILES['image']) && $_FILES['image']['size'] > 0 && $_FILES['image']['error'] == 0) {
                    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/categories/';
                    
                    // Tạo thư mục nếu chưa tồn tại
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    
                    $filename = uniqid() . '_' . basename($_FILES['image']['name']);
                    $uploadFile = $uploadDir . $filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
                        $imageUrl = '/uploads/categories/' . $filename;
                    } else {
                        error_log("Failed to move uploaded category image: " . $_FILES['image']['error']);
                    }
                }
                
                if ($isUpdate) {
                    // Cập nhật danh mục
                    $sql = "UPDATE Post_Categories SET 
                            name = :name,
                            slug = :slug,
                            description = :description,
                            parent_id = :parent_id,
                            position = :position,
                            meta_title = :meta_title,
                            meta_description = :meta_description,
                            status = :status,
                            updated_at = NOW()";
                    
                    // Thêm ảnh nếu có
                    if ($imageUrl) {
                        $sql .= ", image_url = :image_url";
                    }
                    
                    $sql .= " WHERE category_id = :category_id";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->bindValue(':name', $_POST['name']);
                    $stmt->bindValue(':slug', $slug);
                    $stmt->bindValue(':description', $_POST['description'] ?? null);
                    $stmt->bindValue(':parent_id', $_POST['parent_id'] ? $_POST['parent_id'] : null);
                    $stmt->bindValue(':position', $_POST['position'] ?? 0);
                    $stmt->bindValue(':meta_title', $_POST['meta_title'] ?? null);
                    $stmt->bindValue(':meta_description', $_POST['meta_description'] ?? null);
                    $stmt->bindValue(':status', $_POST['status'] ?? 'active');
                    $stmt->bindValue(':category_id', $_POST['category_id']);
                    
                    if ($imageUrl) {
                        $stmt->bindValue(':image_url', $imageUrl);
                    }
                    
                    $result = $stmt->execute();
                    
                    if (!$result) {
                        $errorInfo = $stmt->errorInfo();
                        throw new PDOException("SQL Error: " . $errorInfo[2]);
                    }
                    
                    echo json_encode(['status' => 'success', 'message' => 'Cập nhật danh mục thành công']);
                } else {
                    // Thêm mới danh mục
                    $sql = "INSERT INTO Post_Categories (
                            name, slug, description, parent_id, position, image_url,
                            meta_title, meta_description, status, created_at, updated_at
                            ) VALUES (
                            :name, :slug, :description, :parent_id, :position, :image_url,
                            :meta_title, :meta_description, :status, NOW(), NOW()
                            )";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->bindValue(':name', $_POST['name']);
                    $stmt->bindValue(':slug', $slug);
                    $stmt->bindValue(':description', $_POST['description'] ?? null);
                    $stmt->bindValue(':parent_id', $_POST['parent_id'] ? $_POST['parent_id'] : null);
                    $stmt->bindValue(':position', $_POST['position'] ?? 0);
                    $stmt->bindValue(':image_url', $imageUrl);
                    $stmt->bindValue(':meta_title', $_POST['meta_title'] ?? null);
                    $stmt->bindValue(':meta_description', $_POST['meta_description'] ?? null);
                    $stmt->bindValue(':status', $_POST['status'] ?? 'active');
                    
                    $result = $stmt->execute();
                    
                    if (!$result) {
                        $errorInfo = $stmt->errorInfo();
                        throw new PDOException("SQL Error: " . $errorInfo[2]);
                    }
                    
                    echo json_encode(['status' => 'success', 'message' => 'Thêm danh mục thành công']);
                }
            } catch (PDOException $e) {
                error_log("SQL Error in category save: " . $e->getMessage());
                echo json_encode(['status' => 'error', 'message' => 'Lỗi khi lưu danh mục: ' . $e->getMessage()]);
                exit();
            }
            break;
            
        case 'update-category-status':
            // Lấy dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['category_id']) || empty($data['status'])) {
                echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ']);
                exit();
            }
            
            // Cập nhật trạng thái
            $sql = "UPDATE Post_Categories SET status = :status, updated_at = NOW() WHERE category_id = :category_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':status', $data['status']);
            $stmt->execute();
            
            $message = '';
            switch ($data['status']) {
                case 'active':
                    $message = 'Danh mục đã được kích hoạt thành công';
                    break;
                case 'inactive':
                    $message = 'Danh mục đã được ẩn thành công';
                    break;
                default:
                    $message = 'Cập nhật trạng thái thành công';
            }
            
            echo json_encode(['status' => 'success', 'message' => $message]);
            break;
            
        case 'delete-category':
            // Lấy dữ liệu từ request body
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['category_id'])) {
                echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ']);
                exit();
            }
            
            // Lấy parent_id của danh mục sắp xóa
            $sql = "SELECT parent_id FROM Post_Categories WHERE category_id = :category_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
            $stmt->execute();
            $parentId = $stmt->fetchColumn();
            
            // Cập nhật parent_id cho các danh mục con
            $sql = "UPDATE Post_Categories SET parent_id = :parent_id, updated_at = NOW() WHERE parent_id = :category_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':parent_id', $parentId);
            $stmt->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
            $stmt->execute();
            
            // Kiểm tra xem danh mục có bài viết không
            $sql = "SELECT COUNT(*) FROM Posts WHERE category_id = :category_id AND deleted_at IS NULL";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
            $stmt->execute();
            
            if ($stmt->fetchColumn() > 0) {
                // Chuyển các bài viết sang danh mục mặc định (Uncategorized)
                // Kiểm tra xem danh mục Uncategorized có tồn tại không
                $sql = "SELECT category_id FROM Post_Categories WHERE slug = 'uncategorized' AND deleted_at IS NULL";
                $stmt = $conn->prepare($sql);
                $stmt->execute();
                $uncategorizedId = $stmt->fetchColumn();
                
                if (!$uncategorizedId) {
                    // Tạo danh mục Uncategorized nếu chưa có (loại bỏ level)
                    $sql = "INSERT INTO Post_Categories (name, slug, description, status, created_at, updated_at)
                            VALUES ('Uncategorized', 'uncategorized', 'Danh mục mặc định', 'active', NOW(), NOW())";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute();
                    $uncategorizedId = $conn->lastInsertId();
                }
                
                // Chuyển bài viết sang danh mục Uncategorized
                $sql = "UPDATE Posts SET category_id = :uncategorized_id, updated_at = NOW() WHERE category_id = :category_id";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':uncategorized_id', $uncategorizedId);
                $stmt->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
                $stmt->execute();
            }
            
            // Xóa danh mục (soft delete)
            $sql = "UPDATE Post_Categories SET deleted_at = NOW(), status = 'inactive', updated_at = NOW() WHERE category_id = :category_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
            $stmt->execute();
            
            echo json_encode(['status' => 'success', 'message' => 'Xóa danh mục thành công']);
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