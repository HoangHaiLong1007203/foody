<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: /views/user/pages/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Kiểm tra tham số order_id
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    header('Location: /views/user/pages/orders.php');
    exit;
}

$orderId = (int)$_GET['order_id'];
$userId = $_SESSION['user_id'];

// Khởi tạo biến $products trước khối try
$products = [];
$orderExists = 0;
$successMessage = '';
$errorMessage = '';

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Kiểm tra đơn hàng thuộc về người dùng và đã hoàn thành hoặc đã giao
    $stmt = $pdo->prepare("
        SELECT o.order_id, o.order_code
        FROM Orders o
        WHERE o.order_id = ? AND o.user_id = ? AND o.status IN ('delivered', 'completed')
    ");
    $stmt->execute([$orderId, $userId]);
    $orderData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$orderData) {
        $_SESSION['error_message'] = 'Đơn hàng không tồn tại hoặc không thể đánh giá.';
        header('Location: /views/user/pages/orders.php');
        exit;
    }
    
    $orderExists = $orderData['order_id'];
    $orderCode = $orderData['order_code'] ?? $orderExists;
    
    // Lấy danh sách sản phẩm trong đơn hàng để đánh giá
    $stmt = $pdo->prepare("
        SELECT oi.order_item_id, oi.product_id, oi.product_name, oi.variant_id, oi.variant_name,
               p.slug as product_slug,
               (SELECT pi.image_url FROM Product_Images pi 
                WHERE pi.product_id = oi.product_id AND
                      (oi.variant_id IS NULL OR pi.variant_id = oi.variant_id OR pi.variant_id IS NULL) AND
                      pi.is_primary = 1
                LIMIT 1) as image_url,
               (SELECT 1 FROM Reviews r 
                WHERE r.product_id = oi.product_id AND r.user_id = ? AND 
                      r.order_item_id = oi.order_item_id LIMIT 1) as already_reviewed
        FROM Order_Items oi
        LEFT JOIN Products p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
        ORDER BY oi.product_name
    ");
    $stmt->execute([$userId, $orderId]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Kiểm tra nếu danh sách sản phẩm trống
    if (empty($products)) {
        $_SESSION['error_message'] = 'Không tìm thấy sản phẩm nào trong đơn hàng này.';
        header('Location: /views/user/pages/orders.php');
        exit;
    }
    
    // Nếu tất cả sản phẩm đã được đánh giá
    $allReviewed = true;
    foreach ($products as $product) {
        if (!$product['already_reviewed']) {
            $allReviewed = false;
            break;
        }
    }
    
    // Nếu tất cả sản phẩm đã được đánh giá, chuyển hướng đến trang reviews
    if ($allReviewed) {
        $_SESSION['info_message'] = 'Bạn đã đánh giá tất cả sản phẩm trong đơn hàng này.';
        header('Location: /views/user/pages/reviews.php');
        exit;
    }
    
    // Xử lý đánh giá nếu form được gửi
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $orderItemId = isset($_POST['order_item_id']) ? (int)$_POST['order_item_id'] : 0;
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        
        // Validate
        if ($productId <= 0) {
            $errorMessage = 'Sản phẩm không hợp lệ.';
        } elseif ($orderItemId <= 0) {
            $errorMessage = 'Thông tin đơn hàng không hợp lệ.';
        } elseif ($rating < 1 || $rating > 5) {
            $errorMessage = 'Vui lòng chọn đánh giá từ 1 đến 5 sao.';
        } elseif (empty($content)) {
            $errorMessage = 'Vui lòng nhập nội dung đánh giá.';
        } else {
            // Kiểm tra sản phẩm có trong đơn hàng không và lấy order_item_id
            $validProduct = false;
            foreach ($products as $product) {
                if ($product['product_id'] == $productId && !$product['already_reviewed'] && $product['order_item_id'] == $orderItemId) {
                    $validProduct = true;
                    break;
                }
            }
            
            if (!$validProduct) {
                $errorMessage = 'Sản phẩm này không thuộc đơn hàng hoặc đã được đánh giá.';
            } else {
                // Xử lý upload ảnh nếu có
                $images = [];
                if (!empty($_FILES['images']['name'][0])) {
                    $uploadDir = __DIR__ . '/../../../uploads/reviews/';
                    // Đảm bảo thư mục tồn tại và có quyền ghi
                    if (!is_dir($uploadDir)) {
                        if (!mkdir($uploadDir, 0755, true)) {
                            $errorMessage = 'Không thể tạo thư mục upload. Vui lòng kiểm tra quyền truy cập.';
                            // Không dừng quá trình đánh giá, chỉ bỏ qua việc upload ảnh
                        }
                    }
                    
                    // Thêm kiểm tra quyền ghi
                    if (is_dir($uploadDir) && is_writable($uploadDir)) {
                        foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                            if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                                // Tạo tên file an toàn với timestamp và hash để tránh trùng lặp
                                $filename = time() . '_' . md5(basename($_FILES['images']['name'][$key])) . '_' . basename($_FILES['images']['name'][$key]);
                                $filepath = $uploadDir . $filename;
                                
                                if (move_uploaded_file($tmp_name, $filepath)) {
                                    $images[] = '/uploads/reviews/' . $filename;
                                }
                            }
                        }
                    }
                }
                
                try {
                    // Bắt đầu ghi log để debug
                    error_log("Bắt đầu lưu đánh giá: User ID=$userId, Product ID=$productId, Order Item ID=$orderItemId");
                    
                    // Bắt đầu transaction
                    $pdo->beginTransaction();
                    
                    // Đơn giản hóa câu SQL để loại trừ lỗi cú pháp
                    $stmt = $pdo->prepare("
                        INSERT INTO Reviews 
                        (user_id, product_id, order_item_id, rating, title, content, images, status, created_at) 
                        VALUES 
                        (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
                    ");
                    
                    $imagesString = !empty($images) ? implode(',', $images) : '';
                    
                    // Log các giá trị để kiểm tra
                    error_log("Giá trị INSERT: user_id=$userId, product_id=$productId, order_item_id=$orderItemId, rating=$rating, title=$title, images=$imagesString");
                    
                    // Xử lý lỗi cú pháp SQL
                    $result = $stmt->execute([
                        $userId, 
                        $productId, 
                        $orderItemId, 
                        $rating, 
                        $title, 
                        $content, 
                        $imagesString
                    ]);
                    
                    if (!$result) {
                        throw new PDOException("Không thể thực hiện lệnh INSERT: " . implode(", ", $stmt->errorInfo()));
                    }
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    $successMessage = 'Cảm ơn bạn đã đánh giá sản phẩm. Đánh giá của bạn đang được kiểm duyệt.';
                    error_log("Đánh giá đã được lưu thành công với ID: " . $pdo->lastInsertId());
                    
                    // Cập nhật số lượng đánh giá và điểm trung bình cho sản phẩm sau khi đã lưu thành công
                    try {
                        $updateStmt = $pdo->prepare("
                            UPDATE Products SET 
                                review_count = (SELECT COUNT(*) FROM Reviews WHERE product_id = ? AND status != 'rejected'),
                                avg_rating = (SELECT AVG(rating) FROM Reviews WHERE product_id = ? AND status != 'rejected')
                            WHERE product_id = ?
                        ");
                        $updateStmt->execute([$productId, $productId, $productId]);
                    } catch (Exception $e) {
                        // Ghi log nhưng không dừng tiến trình vì đánh giá đã được lưu thành công
                        error_log("Lỗi khi cập nhật thống kê sản phẩm: " . $e->getMessage());
                    }
                    
                    // Xóa dữ liệu form đã lưu trong localStorage
                    echo '<script>localStorage.removeItem("reviewFormData");</script>';
                    
                    // Refresh danh sách sản phẩm sau khi đánh giá
                    $stmt = $pdo->prepare("
                        SELECT oi.order_item_id, oi.product_id, oi.product_name, oi.variant_id, oi.variant_name,
                               p.slug as product_slug,
                               (SELECT pi.image_url FROM Product_Images pi 
                                WHERE pi.product_id = oi.product_id AND
                                      (oi.variant_id IS NULL OR pi.variant_id = oi.variant_id OR pi.variant_id IS NULL) AND
                                      pi.is_primary = 1
                                LIMIT 1) as image_url,
                               (SELECT 1 FROM Reviews r 
                                WHERE r.product_id = oi.product_id AND r.user_id = ? AND 
                                      r.order_item_id = oi.order_item_id LIMIT 1) as already_reviewed
                        FROM Order_Items oi
                        LEFT JOIN Products p ON oi.product_id = p.product_id
                        WHERE oi.order_id = ?
                        ORDER BY oi.product_name
                    ");
                    $stmt->execute([$userId, $orderId]);
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Kiểm tra lại nếu tất cả sản phẩm đã được đánh giá
                    $allReviewed = true;
                    foreach ($products as $product) {
                        if (!$product['already_reviewed']) {
                            $allReviewed = false;
                            break;
                        }
                    }
                    
                    if ($allReviewed) {
                        $_SESSION['success_message'] = 'Bạn đã đánh giá tất cả sản phẩm trong đơn hàng này.';
                        header('Location: /views/user/pages/reviews.php');
                        exit;
                    }
                } catch (PDOException $e) {
                    // Rollback nếu có lỗi
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    
                    // Ghi log chi tiết lỗi
                    $errorCode = $e->getCode();
                    $errorMessage = 'Lỗi khi lưu đánh giá [' . $errorCode . ']: ' . $e->getMessage();
                    error_log("ERROR SAVING REVIEW: " . $errorMessage);
                    
                    // Hiển thị thông báo lỗi cụ thể hơn cho người dùng
                    if ($errorCode == '23000') {
                        $errorMessage = 'Bạn đã đánh giá sản phẩm này hoặc có lỗi ràng buộc dữ liệu. Vui lòng thử lại.';
                    } elseif ($errorCode == '42S02') {
                        $errorMessage = 'Lỗi cấu trúc cơ sở dữ liệu. Vui lòng liên hệ quản trị viên.';
                    }
                }
            }
        }
    }
    
} catch (PDOException $e) {
    $errorMessage = 'Lỗi kết nối cơ sở dữ liệu: ' . $e->getMessage();
}

// Thiết lập tiêu đề trang
$pageTitle = "Đánh giá sản phẩm - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<style>
    /* CSS cho trang đánh giá */
    .write-review-page {
        padding: 40px 0;
    }
    
    .write-review-container {
        max-width: 900px;
        margin: 0 auto;
    }
    
    .review-products-list {
        margin-bottom: 30px;
    }
    
    .product-to-review {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 15px;
        margin-bottom: 15px;
        border-radius: 10px;
        background-color: #fff;
        transition: all 0.3s ease;
        border: 1px solid #eee;
        cursor: pointer;
    }
    
    .product-to-review:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }
    
    .product-to-review.selected {
        border-color: #4865e0;
        background-color: #f5f8ff;
    }
    
    .product-to-review.reviewed {
        opacity: 0.7;
        pointer-events: none;
        position: relative;
    }
    
    .product-to-review.reviewed::after {
        content: 'Đã đánh giá';
        position: absolute;
        top: 50%;
        right: 20px;
        transform: translateY(-50%);
        background-color: #4caf50;
        color: white;
        padding: 5px 10px;
        border-radius: 30px;
        font-size: 12px;
    }
    
    .product-image {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 8px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }
    
    .product-info {
        flex: 1;
    }
    
    .product-name {
        font-weight: 600;
        font-size: 16px;
        margin-bottom: 5px;
    }
    
    .product-variant {
        font-size: 14px;
        color: #666;
    }
    
    .review-form-card {
        display: none;
    }
    
    .review-form-card.show {
        display: block;
        animation: fadeIn 0.3s ease-out;
    }
    
    .rating-input {
        display: flex;
        flex-direction: row-reverse;
        justify-content: flex-end;
        gap: 5px;
    }
    
    .rating-input input {
        display: none;
    }
    
    .rating-input label {
        cursor: pointer;
        font-size: 30px;
        color: #ddd;
        transition: color 0.3s ease;
    }
    
    .rating-input label:hover,
    .rating-input label:hover ~ label,
    .rating-input input:checked ~ label {
        color: #ffc107;
    }
    
    .image-preview-container {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 10px;
    }
    
    .image-preview {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 5px;
        border: 1px solid #ddd;
    }
    
    .review-submit-btn {
        background-color: #4865e0;
        border-color: #4865e0;
    }
    
    .review-submit-btn:hover {
        background-color: #3f51b5;
        border-color: #3f51b5;
    }
    
    .review-completion-note {
        text-align: center;
        margin-top: 30px;
        padding: 20px;
        background-color: #f5f8ff;
        border-radius: 10px;
    }
    
    .review-completion-note i {
        font-size: 40px;
        color: #4865e0;
        margin-bottom: 15px;
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* CSS tối ưu cho thiết bị di động */
    @media (max-width: 767px) {
        .write-review-container {
            padding: 0 10px;
        }
        
        .product-to-review {
            padding: 10px;
            gap: 12px;
        }
        
        .product-image {
            width: 60px;
            height: 60px;
        }
        
        .product-name {
            font-size: 14px;
        }
        
        .product-variant {
            font-size: 12px;
        }
        
        .review-form-card, .card-body {
            padding: 15px 10px;
        }
        
        .rating-input label {
            font-size: 25px;
        }
        
        .image-preview {
            width: 80px;
            height: 80px;
        }
        
        .product-to-review.reviewed::after {
            font-size: 10px;
            padding: 3px 8px;
            right: 10px;
        }
        
        /* Cải thiện UX khi chọn sản phẩm trên mobile */
        .col-lg-4 {
            margin-bottom: 20px;
        }
        
        /* Tạo hiệu ứng active rõ ràng hơn cho mobile */
        .product-to-review:active {
            background-color: #f0f7ff;
            transform: scale(0.98);
        }
        
        /* Giảm padding để tận dụng không gian */
        .card-header {
            padding: 12px 15px;
        }
        
        /* Điều chỉnh kích thước nút */
        .btn {
            padding: 8px 12px;
            font-size: 14px;
        }
        
        /* Điều chỉnh textarea */
        textarea.form-control {
            min-height: 100px;
        }
        
        /* Cải thiện hiển thị menu responsive */
        .write-review-page {
            padding: 20px 0;
        }
        
        /* Hiệu ứng hiển thị form trên mobile */
        @keyframes slideInFromBottom {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .review-form-card.show {
            animation: slideInFromBottom 0.3s ease-out;
        }
        
        /* Cải thiện hiển thị preview ảnh trên mobile */
        .image-preview-container {
            gap: 5px;
        }
    }
    
    /* Cải thiện UX cho các thiết bị cực nhỏ */
    @media (max-width: 400px) {
        .product-image {
            width: 50px;
            height: 50px;
        }
        
        .product-to-review.reviewed::after {
            display: none;
        }
        
        .product-to-review.reviewed {
            position: relative;
        }
        
        .product-to-review.reviewed .product-info::after {
            content: '(Đã đánh giá)';
            font-size: 11px;
            color: #4caf50;
            font-style: italic;
            display: inline-block;
        }
        
        .btn {
            width: 100%;
            margin-bottom: 10px;
        }
        
        .d-flex.justify-content-end {
            flex-direction: column;
        }
        
        .btn-outline-secondary {
            margin-right: 0 !important;
        }
    }

    /* CSS cho nút back-to-top và các hiệu ứng khác */
    .back-to-top-btn {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: rgba(72, 101, 224, 0.8);
        color: white;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        z-index: 1000;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .back-to-top-btn.show {
        opacity: 1;
        visibility: visible;
    }

    .back-to-top-btn:active {
        transform: scale(0.95);
    }

    /* Cải thiện loading state */
    .bx-spin {
        animation: bx-spin 1s linear infinite;
    }

    @keyframes bx-spin {
        from {
            transform: rotate(0deg);
        }
        to {
            transform: rotate(360deg);
        }
    }

    /* Hiệu ứng ripple cho các phần tử có thể nhấp trên mobile */
    .product-to-review {
        position: relative;
        overflow: hidden;
    }

    .product-to-review::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 5px;
        height: 5px;
        background: rgba(72, 101, 224, 0.3);
        opacity: 0;
        border-radius: 100%;
        transform: scale(1, 1) translate(-50%, -50%);
        transform-origin: 50% 50%;
    }

    @media (max-width: 767px) {
        .product-to-review:active::after {
            animation: ripple 0.6s ease-out;
        }
    }

    @keyframes ripple {
        0% {
            transform: scale(0, 0);
            opacity: 0.5;
        }
        100% {
            transform: scale(20, 20);
            opacity: 0;
        }
    }
</style>

<main class="write-review-page bg-light">
    <div class="container write-review-container">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="h3 mb-3">Đánh giá sản phẩm</h1>
                <p class="text-muted">Hãy chia sẻ trải nghiệm của bạn về các sản phẩm trong đơn hàng #<?php echo htmlspecialchars($orderCode ?? $orderExists); ?></p>
                
                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="bx bx-check-circle me-2 fs-4"></i>
                            <div>
                                <strong>Thành công!</strong>
                                <p class="mb-0"><?php echo $successMessage; ?></p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="bx bx-error-circle me-2 fs-4"></i>
                            <div>
                                <strong>Lỗi!</strong>
                                <p class="mb-0"><?php echo $errorMessage; ?></p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h2 class="h5 mb-0">Chọn sản phẩm để đánh giá</h2>
                    </div>
                    <div class="card-body p-3">
                        <div class="review-products-list">
                            <?php if (is_array($products) && !empty($products)): ?>
                                <?php foreach ($products as $index => $product): ?>
                                    <div class="product-to-review <?php echo $product['already_reviewed'] ? 'reviewed' : ''; ?>" 
                                         data-product-id="<?php echo $product['product_id']; ?>"
                                         data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                         data-order-item-id="<?php echo $product['order_item_id']; ?>"
                                         data-index="<?php echo $index; ?>">
                                        <img src="<?php echo !empty($product['image_url']) ? htmlspecialchars($product['image_url']) : '/assets/img/product-placeholder.jpg'; ?>" 
                                             alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                                             class="product-image">
                                        <div class="product-info">
                                            <div class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></div>
                                            <?php if (!empty($product['variant_name'])): ?>
                                                <div class="product-variant"><?php echo htmlspecialchars($product['variant_name']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    Không có sản phẩm nào cần đánh giá hoặc đã xảy ra lỗi khi tải danh sách sản phẩm.
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-grid gap-2 mt-3">
                            <a href="/views/user/pages/orders.php" class="btn btn-outline-primary">
                                <i class="bx bx-arrow-back me-1"></i> Quay lại đơn hàng
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-8">
                <div class="card review-form-card" id="reviewFormCard">
                    <div class="card-header bg-white">
                        <h2 class="h5 mb-0">Đánh giá: <span id="reviewProductName"></span></h2>
                    </div>
                    <div class="card-body">
                        <form id="reviewForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" enctype="multipart/form-data">
                            <input type="hidden" name="product_id" id="reviewProductId">
                            <input type="hidden" name="order_item_id" id="reviewOrderItemId">
                            <input type="hidden" name="submit_review" value="1">
                            
                            <div class="mb-4">
                                <label class="form-label">Đánh giá của bạn</label>
                                <div class="rating-input">
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" name="rating" id="rating-<?php echo $i; ?>" value="<?php echo $i; ?>" <?php echo $i === 5 ? 'checked' : ''; ?>>
                                        <label for="rating-<?php echo $i; ?>"><i class="bx bxs-star"></i></label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="title" class="form-label">Tiêu đề đánh giá (không bắt buộc)</label>
                                <input type="text" class="form-control" id="title" name="title" placeholder="Nhập tiêu đề ngắn gọn về trải nghiệm của bạn">
                            </div>
                            
                            <div class="mb-3">
                                <label for="content" class="form-label">Nội dung đánh giá <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="content" name="content" rows="5" placeholder="Hãy chia sẻ trải nghiệm, cảm nhận về sản phẩm..." required></textarea>
                                <div class="form-text">Hãy chia sẻ những điểm bạn thích và không thích về sản phẩm để giúp người mua khác có quyết định đúng đắn.</div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Thêm hình ảnh (không bắt buộc)</label>
                                <input type="file" class="form-control" name="images[]" id="reviewImages" multiple accept="image/*">
                                <div class="form-text">Bạn có thể tải lên tối đa 5 hình ảnh (jpg, jpeg, png, tối đa 2MB mỗi ảnh)</div>
                                <div class="image-preview-container mt-2" id="imagePreviewContainer"></div>
                            </div>
                            
                            <div class="d-flex justify-content-end">
                                <button type="button" class="btn btn-outline-secondary me-2" id="cancelReviewBtn">Hủy</button>
                                <button type="submit" id="submitReviewBtn" class="btn btn-primary review-submit-btn">
                                    <i class="bx bx-check me-1"></i> Gửi đánh giá
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div id="selectProductPrompt" class="review-completion-note">
                    <i class="bx bx-left-arrow-circle"></i>
                    <h3 class="h5">Hãy chọn một sản phẩm bên trái để đánh giá</h3>
                    <p class="text-muted">Đánh giá của bạn sẽ giúp ích cho những người mua khác cũng như cải thiện chất lượng sản phẩm.</p>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const productItems = document.querySelectorAll('.product-to-review:not(.reviewed)');
    const reviewFormCard = document.getElementById('reviewFormCard');
    const selectProductPrompt = document.getElementById('selectProductPrompt');
    const reviewProductName = document.getElementById('reviewProductName');
    const reviewProductId = document.getElementById('reviewProductId');
    const cancelReviewBtn = document.getElementById('cancelReviewBtn');
    const reviewImages = document.getElementById('reviewImages');
    const imagePreviewContainer = document.getElementById('imagePreviewContainer');
    
    // Xử lý chọn sản phẩm để đánh giá
    productItems.forEach(item => {
        item.addEventListener('click', function() {
            // Xóa các selected trước đó
            productItems.forEach(p => p.classList.remove('selected'));
            
            // Thêm selected cho item hiện tại
            this.classList.add('selected');
            
            // Cập nhật tên sản phẩm, ID và order_item_id
            const productName = this.getAttribute('data-product-name');
            const productId = this.getAttribute('data-product-id');
            const orderItemId = this.getAttribute('data-order-item-id');
            
            reviewProductName.textContent = productName;
            reviewProductId.value = productId;
            document.getElementById('reviewOrderItemId').value = orderItemId;
            
            // Hiển thị form đánh giá
            reviewFormCard.classList.add('show');
            selectProductPrompt.style.display = 'none';
        });
    });
    
    // Nút hủy đánh giá
    if (cancelReviewBtn) {
        cancelReviewBtn.addEventListener('click', function() {
            // Ẩn form đánh giá
            reviewFormCard.classList.remove('show');
            selectProductPrompt.style.display = 'block';
            
            // Xóa selected cho tất cả sản phẩm
            productItems.forEach(p => p.classList.remove('selected'));
            
            // Reset form
            document.getElementById('reviewForm').reset();
            imagePreviewContainer.innerHTML = '';
        });
    }
    
    // Xử lý xem trước ảnh
    if (reviewImages) {
        reviewImages.addEventListener('change', function() {
            imagePreviewContainer.innerHTML = '';
            
            if (this.files) {
                const maxFiles = 5;
                const fileCount = this.files.length;
                
                if (fileCount > maxFiles) {
                    alert(`Bạn chỉ có thể tải lên tối đa ${maxFiles} ảnh`);
                    this.value = '';
                    return;
                }
                
                for (let i = 0; i < fileCount; i++) {
                    const file = this.files[i];
                    
                    // Kiểm tra kích thước tệp (tối đa 2MB)
                    if (file.size > 2 * 1024 * 1024) {
                        alert(`Ảnh "${file.name}" vượt quá 2MB. Vui lòng chọn ảnh nhỏ hơn.`);
                        continue;
                    }
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'image-preview';
                        imagePreviewContainer.appendChild(img);
                    }
                    reader.readAsDataURL(file);
                }
            }
        });
    }
    
    // Tự động hiển thị thông báo thành công/lỗi
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Tính năng "back-to-top" cho thiết bị di động
    let isMobile = window.innerWidth < 768;
    if (isMobile) {
        // Tạo nút back-to-top cho mobile
        const backToTopBtn = document.createElement('button');
        backToTopBtn.innerHTML = '<i class="bx bx-chevron-up"></i>';
        backToTopBtn.className = 'back-to-top-btn';
        document.body.appendChild(backToTopBtn);
        
        // Xử lý sự kiện click cho nút back-to-top
        backToTopBtn.addEventListener('click', function() {
            window.scrollTo({top: 0, behavior: 'smooth'});
        });
        
        // Hiển thị nút khi cuộn xuống
        window.addEventListener('scroll', function() {
            if (window.scrollY > 300) {
                backToTopBtn.classList.add('show');
            } else {
                backToTopBtn.classList.remove('show');
            }
        });
        
        // Xử lý khi form hiển thị trên mobile
        if (reviewFormCard) {
            reviewFormCard.addEventListener('animationstart', function() {
                // Tự động cuộn đến form khi hiển thị trên mobile
                setTimeout(() => {
                    reviewFormCard.scrollIntoView({behavior: 'smooth', block: 'start'});
                }, 100);
            });
        }
    }

    // Xử lý submit form
    const reviewForm = document.getElementById('reviewForm');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function(e) {
            // Kiểm tra dữ liệu đầu vào
            const productId = document.getElementById('reviewProductId').value;
            const orderItemId = document.getElementById('reviewOrderItemId').value;
            const rating = document.querySelector('input[name="rating"]:checked');
            const content = document.getElementById('content');
            
            // Ghi log để debug
            console.log('Submitting form with:', {
                productId: productId,
                orderItemId: orderItemId,
                rating: rating ? rating.value : 'not selected',
                content: content.value
            });
            
            let hasError = false;
            
            if (!productId || productId <= 0) {
                e.preventDefault();
                alert('Vui lòng chọn sản phẩm để đánh giá');
                hasError = true;
            }
            
            if (!orderItemId || orderItemId <= 0) {
                e.preventDefault();
                alert('Thông tin đơn hàng không hợp lệ');
                hasError = true;
            }
            
            if (!rating) {
                e.preventDefault();
                alert('Vui lòng chọn số sao đánh giá');
                hasError = true;
            }
            
            if (!content.value.trim()) {
                e.preventDefault();
                alert('Vui lòng nhập nội dung đánh giá');
                content.focus();
                hasError = true;
            }
            
            if (hasError) return;
            
            // Lưu dữ liệu form vào localStorage
            localStorage.setItem('reviewFormData', JSON.stringify({
                productId: productId,
                orderItemId: orderItemId,
                rating: rating.value,
                title: document.getElementById('title').value,
                content: content.value
            }));
            
            // Hiển thị trạng thái đang xử lý
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin me-1"></i> Đang xử lý...';
            }
            
            // Đảm bảo form được submit
            return true;
        });
    }
    
    // Thêm nút debug để kiểm tra submit form
    if (reviewForm) {
        const debugBtn = document.createElement('button');
        debugBtn.type = 'button';
        debugBtn.className = 'btn btn-sm btn-info mt-2';
        debugBtn.style.display = 'none'; // Ẩn trong production
        debugBtn.textContent = 'Debug Form';
        debugBtn.onclick = function() {
            const formData = new FormData(reviewForm);
            let formContent = '';
            for (let [key, value] of formData.entries()) {
                formContent += `${key}: ${value}\n`;
            }
            alert('Form data:\n' + formContent);
        };
        reviewForm.appendChild(debugBtn);
    }
});
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?> 