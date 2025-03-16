<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: /views/user/pages/login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Kiểm tra ID đơn hàng
if (!isset($_GET['order']) || !is_numeric($_GET['order'])) {
    header("Location: /views/user/pages/orders.php");
    exit;
}

$orderId = (int)$_GET['order'];
$userId = $_SESSION['user_id'];
$productId = isset($_GET['product']) ? (int)$_GET['product'] : null;
$successMessage = '';
$errorMessage = '';

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Kiểm tra đơn hàng thuộc về người dùng và đã giao hàng/hoàn thành
    $stmt = $pdo->prepare("
        SELECT o.*, CONCAT(u.first_name, ' ', u.last_name) as user_name
        FROM Orders o
        JOIN Users u ON o.user_id = u.user_id
        WHERE o.order_id = ? AND o.user_id = ? AND o.status IN ('delivered', 'completed')
    ");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        // Đơn hàng không tồn tại, không thuộc về người dùng này, hoặc chưa giao hàng
        header("Location: /views/user/pages/orders.php");
        exit;
    }
    
    // Lấy danh sách sản phẩm trong đơn hàng
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name, p.slug as product_slug,
               (SELECT pi.image_url FROM Product_Images pi 
                WHERE pi.product_id = oi.product_id AND
                      (oi.variant_id IS NULL OR pi.variant_id = oi.variant_id) AND
                      pi.is_primary = 1
                LIMIT 1) as image_url,
                (SELECT COUNT(*) FROM Reviews r 
                 WHERE r.product_id = oi.product_id AND r.user_id = ? AND r.order_id = ?) as is_reviewed
        FROM Order_Items oi
        JOIN Products p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$userId, $orderId, $orderId]);
    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Xử lý submit đánh giá
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        $anonymous = isset($_POST['anonymous']) ? 1 : 0;
        
        // Validate dữ liệu
        $errors = [];
        
        if ($productId <= 0) {
            $errors[] = 'Sản phẩm không hợp lệ';
        }
        
        if ($rating < 1 || $rating > 5) {
            $errors[] = 'Vui lòng chọn số sao đánh giá';
        }
        
        if (empty($content)) {
            $errors[] = 'Vui lòng nhập nội dung đánh giá';
        }
        
        // Kiểm tra xem sản phẩm có trong đơn hàng không
        $validProduct = false;
        foreach ($orderItems as $item) {
            if ($item['product_id'] == $productId) {
                $validProduct = true;
                if ($item['is_reviewed'] > 0) {
                    $errors[] = 'Bạn đã đánh giá sản phẩm này rồi';
                }
                break;
            }
        }
        
        if (!$validProduct) {
            $errors[] = 'Sản phẩm không thuộc đơn hàng này';
        }
        
        // Xử lý upload hình ảnh nếu có
        $uploadedImages = [];
        if (!empty($_FILES['images']['name'][0])) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $uploadDir = __DIR__ . '/../../../assets/img/reviews/';
            
            // Tạo thư mục nếu chưa tồn tại
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
                if ($_FILES['images']['error'][$i] === 0) {
                    $fileType = $_FILES['images']['type'][$i];
                    
                    if (in_array($fileType, $allowedTypes)) {
                        $fileName = 'review_' . time() . '_' . $i . '_' . uniqid() . '.' . pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION);
                        $filePath = $uploadDir . $fileName;
                        
                        if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $filePath)) {
                            $uploadedImages[] = '/assets/img/reviews/' . $fileName;
                        } else {
                            $errors[] = 'Không thể tải lên hình ảnh: ' . $_FILES['images']['name'][$i];
                        }
                    } else {
                        $errors[] = 'Loại file không được hỗ trợ: ' . $_FILES['images']['name'][$i];
                    }
                }
            }
        }
        
        // Nếu không có lỗi, thực hiện lưu đánh giá
        if (empty($errors)) {
            $images = !empty($uploadedImages) ? implode(',', $uploadedImages) : null;
            
            $stmt = $pdo->prepare("
                INSERT INTO Reviews (product_id, user_id, order_id, rating, title, content, images, is_anonymous, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            
            $result = $stmt->execute([
                $productId,
                $userId,
                $orderId,
                $rating,
                $title,
                $content,
                $images,
                $anonymous
            ]);
            
            if ($result) {
                $successMessage = 'Cảm ơn bạn đã đánh giá sản phẩm! Đánh giá của bạn đang được xét duyệt.';
                
                // Reset form và chuyển về trang đánh giá chính
                if (isset($_GET['product'])) {
                    header("Location: /views/user/pages/review.php?order=" . $orderId . "&success=1");
                    exit;
                }
            } else {
                $errorMessage = 'Đã xảy ra lỗi khi lưu đánh giá. Vui lòng thử lại sau.';
            }
        } else {
            $errorMessage = implode('<br>', $errors);
        }
    }
    
    // Hiển thị thông báo thành công từ redirect
    if (isset($_GET['success']) && $_GET['success'] == 1) {
        $successMessage = 'Cảm ơn bạn đã đánh giá sản phẩm! Đánh giá của bạn đang được xét duyệt.';
    }
    
    // Nếu chỉ định sản phẩm cụ thể, lấy thông tin sản phẩm đó
    $currentProduct = null;
    if ($productId) {
        foreach ($orderItems as $item) {
            if ($item['product_id'] == $productId) {
                $currentProduct = $item;
                break;
            }
        }
        
        if (!$currentProduct) {
            header("Location: /views/user/pages/review.php?order=" . $orderId);
            exit;
        }
    }
    
} catch (PDOException $e) {
    $errorMessage = 'Lỗi cơ sở dữ liệu: ' . $e->getMessage();
}

// Thiết lập tiêu đề trang
$pageTitle = "Đánh giá sản phẩm - Đơn hàng #" . $order['order_code'] . " - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';

// Hàm nén hình ảnh
function compressImage($sourceFile, $destinationFile, $quality = 75) {
    $info = getimagesize($sourceFile);
    
    if ($info['mime'] == 'image/jpeg') {
        $image = imagecreatefromjpeg($sourceFile);
    } elseif ($info['mime'] == 'image/png') {
        $image = imagecreatefrompng($sourceFile);
    } elseif ($info['mime'] == 'image/gif') {
        $image = imagecreatefromgif($sourceFile);
    } else {
        return false;
    }
    
    // Nén và lưu
    return imagejpeg($image, $destinationFile, $quality);
}
?>

<style>
    /* CSS Variables */
    :root {
        --primary-color: #3f51b5;
        --primary-hover: #303f9f;
        --secondary-color: #f44336;
        --accent-color: #ff4081;
        --success-color: #4CAF50;
        --warning-color: #ff9800;
        --info-color: #2196F3;
        --light-color: #f5f5f5;
        --border-color: #e0e0e0;
        --text-color: #333333;
        --text-muted: #757575;
    }

    /* Main styles */
    .review-page {
        background-color: #f8f9fa;
        padding: 3rem 0;
    }
    
    .review-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 15px;
    }
    
    .page-header {
        margin-bottom: 2rem;
    }
    
    .page-title {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    
    .breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }
    
    .breadcrumb a {
        color: var(--text-color);
        text-decoration: none;
        transition: color 0.3s ease;
    }
    
    .breadcrumb a:hover {
        color: var(--primary-color);
    }
    
    .breadcrumb-separator {
        color: var(--text-muted);
    }
    
    .review-card {
        background-color: white;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        padding: 2rem;
        margin-bottom: 2rem;
    }
    
    .review-single-product {
        display: flex;
        align-items: flex-start;
        margin-bottom: 2rem;
    }
    
    .product-image {
        width: 120px;
        height: 120px;
        border-radius: 8px;
        overflow: hidden;
        margin-right: 1.5rem;
        border: 1px solid var(--border-color);
    }
    
    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .product-info h3 {
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    
    .product-info p {
        color: var(--text-muted);
        margin-bottom: 0.5rem;
    }
    
    /* Products list */
    .products-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1.5rem;
    }
    
    .product-item {
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .product-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .product-item-img {
        height: 200px;
        overflow: hidden;
        border-bottom: 1px solid var(--border-color);
    }
    
    .product-item-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    
    .product-item:hover .product-item-img img {
        transform: scale(1.05);
    }
    
    .product-item-info {
        padding: 1.25rem;
    }
    
    .product-item-title {
        font-weight: 600;
        margin-bottom: 0.5rem;
        font-size: 1rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        height: 2.5rem;
    }
    
    .product-item-price {
        color: var(--primary-color);
        font-weight: 700;
        margin-bottom: 1rem;
    }
    
    .product-item-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .reviewed-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.75rem;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 600;
        background-color: rgba(76, 175, 80, 0.1);
        color: var(--success-color);
    }
    
    .reviewed-badge i {
        margin-right: 0.25rem;
    }
    
    /* Rating stars */
    .rating-stars {
        display: flex;
        gap: 0.25rem;
    }
    
    .rating-stars .star {
        font-size: 1.2rem;
        color: #e0e0e0;
        cursor: pointer;
        transition: color 0.2s ease;
    }
    
    .rating-stars .star.selected,
    .rating-stars .star:hover,
    .rating-stars .star:hover ~ .star {
        color: #ffc107;
    }
    
    /* Form styles */
    .review-form {
        margin-top: 2rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
    }
    
    .form-control {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        font-size: 1rem;
        transition: border-color 0.3s ease, box-shadow 0.3s ease;
    }
    
    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(63, 81, 181, 0.25);
        outline: none;
    }
    
    textarea.form-control {
        resize: vertical;
        min-height: 120px;
    }
    
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
        cursor: pointer;
        border: none;
        font-size: 1rem;
    }
    
    .btn-primary {
        background-color: var(--primary-color);
        color: white;
    }
    
    .btn-primary:hover {
        background-color: var(--primary-hover);
        transform: translateY(-2px);
    }
    
    .btn-outline {
        background-color: transparent;
        border: 1px solid var(--primary-color);
        color: var(--primary-color);
    }
    
    .btn-outline:hover {
        background-color: var(--primary-color);
        color: white;
        transform: translateY(-2px);
    }
    
    .btn-link {
        background: none;
        color: var(--primary-color);
        padding: 0.5rem;
        text-decoration: none;
    }
    
    .btn-link:hover {
        text-decoration: underline;
    }
    
    .btn i {
        margin-right: 0.5rem;
    }
    
    /* Image upload */
    .image-upload {
        margin-bottom: 1.5rem;
    }
    
    .upload-preview {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .preview-item {
        position: relative;
        width: 100px;
        height: 100px;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid var(--border-color);
    }
    
    .preview-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .preview-remove {
        position: absolute;
        top: 5px;
        right: 5px;
        width: 20px;
        height: 20px;
        background-color: rgba(244, 67, 54, 0.8);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 0.75rem;
    }
    
    .upload-info {
        margin-top: 0.5rem;
        color: var(--text-muted);
        font-size: 0.85rem;
    }
    
    /* Alerts */
    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }
    
    .alert-success {
        background-color: rgba(76, 175, 80, 0.1);
        border: 1px solid rgba(76, 175, 80, 0.2);
        color: var(--success-color);
    }
    
    .alert-danger {
        background-color: rgba(244, 67, 54, 0.1);
        border: 1px solid rgba(244, 67, 54, 0.2);
        color: var(--secondary-color);
    }
    
    /* Responsive styles */
    @media (max-width: 768px) {
        .review-single-product {
            flex-direction: column;
        }
        
        .product-image {
            margin-right: 0;
            margin-bottom: 1rem;
        }
        
        .products-list {
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        }
    }
    
    @media (max-width: 576px) {
        .review-card {
            padding: 1.5rem;
        }
        
        .products-list {
            grid-template-columns: 1fr;
        }
    }
    
    /* Animation */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .review-card, .product-item {
        animation: fadeIn 0.5s ease-out forwards;
    }
    
    /* Custom checkbox */
    .form-check {
        display: flex;
        align-items: center;
        margin-bottom: 1rem;
    }
    
    .form-check-input {
        margin-right: 0.5rem;
        width: 18px;
        height: 18px;
    }
    
    .form-check-label {
        font-size: 0.95rem;
    }
</style>

<main class="review-page">
    <div class="review-container">
        <div class="page-header">
            <div class="breadcrumb">
                <a href="/views/user/pages/orders.php">Đơn hàng của tôi</a>
                <span class="breadcrumb-separator"><i class='bx bx-chevron-right'></i></span>
                <a href="/views/user/pages/order-detail.php?id=<?php echo $orderId; ?>">Đơn hàng #<?php echo htmlspecialchars($order['order_code']); ?></a>
                <span class="breadcrumb-separator"><i class='bx bx-chevron-right'></i></span>
                <span>Đánh giá sản phẩm</span>
            </div>
            
            <h1 class="page-title">
                <?php if ($currentProduct): ?>
                    Đánh giá sản phẩm "<?php echo htmlspecialchars($currentProduct['product_name']); ?>"
                <?php else: ?>
                    Đánh giá sản phẩm - Đơn hàng #<?php echo htmlspecialchars($order['order_code']); ?>
                <?php endif; ?>
            </h1>
        </div>
        
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success" role="alert">
                <i class='bx bx-check-circle' style="margin-right: 8px;"></i>
                <?php echo $successMessage; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger" role="alert">
                <i class='bx bx-error-circle' style="margin-right: 8px;"></i>
                <?php echo $errorMessage; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($currentProduct): ?>
            <!-- Đánh giá một sản phẩm cụ thể -->
            <div class="review-card">
                <div class="review-single-product">
                    <div class="product-image">
                        <?php if (!empty($currentProduct['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($currentProduct['image_url']); ?>" alt="<?php echo htmlspecialchars($currentProduct['product_name']); ?>">
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center h-100 bg-light">
                                <i class='bx bx-image text-muted' style="font-size: 2rem;"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-info">
                        <h3><?php echo htmlspecialchars($currentProduct['product_name']); ?></h3>
                        <p>Giá: <?php echo number_format($currentProduct['price'], 0, ',', '.'); ?>₫</p>
                        <?php if (!empty($currentProduct['variant_name'])): ?>
                            <p>Phiên bản: <?php echo htmlspecialchars($currentProduct['variant_name']); ?></p>
                        <?php endif; ?>
                        <p>Số lượng: <?php echo $currentProduct['quantity']; ?></p>
                    </div>
                </div>
                
                <?php if ($currentProduct['is_reviewed'] > 0): ?>
                    <div style="text-align: center; padding: 2rem 0;">
                        <i class='bx bx-check-circle' style="font-size: 3rem; color: var(--success-color); margin-bottom: 1rem;"></i>
                        <h3>Bạn đã đánh giá sản phẩm này!</h3>
                        <p>Cảm ơn bạn đã chia sẻ ý kiến về sản phẩm.</p>
                        <a href="/views/user/pages/review.php?order=<?php echo $orderId; ?>" class="btn btn-outline" style="margin-top: 1rem;">
                            <i class='bx bx-arrow-back'></i> Quay lại danh sách sản phẩm
                        </a>
                    </div>
                <?php else: ?>
                    <form class="review-form" method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="submit_review">
                        <input type="hidden" name="product_id" value="<?php echo $currentProduct['product_id']; ?>">
                        
                        <div class="form-group">
                            <label class="form-label">Đánh giá của bạn*</label>
                            <div class="rating-stars" id="rating-stars">
                                <span class="star" data-value="1"><i class='bx bxs-star'></i></span>
                                <span class="star" data-value="2"><i class='bx bxs-star'></i></span>
                                <span class="star" data-value="3"><i class='bx bxs-star'></i></span>
                                <span class="star" data-value="4"><i class='bx bxs-star'></i></span>
                                <span class="star" data-value="5"><i class='bx bxs-star'></i></span>
                            </div>
                            <input type="hidden" name="rating" id="rating-value" value="0">
                            <div id="rating-message" style="margin-top: 0.5rem; font-size: 0.9rem;"></div>
                        </div>
                        
                        <div class="form-group">
                            <label for="title" class="form-label">Tiêu đề đánh giá</label>
                            <input type="text" id="title" name="title" class="form-control" placeholder="Nhập tiêu đề ngắn gọn cho đánh giá của bạn">
                        </div>
                        
                        <div class="form-group">
                            <label for="content" class="form-label">Nội dung đánh giá*</label>
                            <textarea id="content" name="content" class="form-control" placeholder="Chia sẻ trải nghiệm của bạn về sản phẩm này..." required></textarea>
                            <div class="upload-info">Tối thiểu 10 ký tự</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Hình ảnh sản phẩm (tùy chọn)</label>
                            <input type="file" id="review-images" name="images[]" class="form-control" accept="image/*" multiple>
                            <div class="upload-info">Tối đa 5 ảnh, kích thước tối đa 5MB mỗi ảnh</div>
                            <div class="upload-preview" id="image-preview"></div>
                        </div>
                        
                        <div class="form-check">
                            <input type="checkbox" id="anonymous" name="anonymous" class="form-check-input">
                            <label for="anonymous" class="form-check-label">Đánh giá ẩn danh</label>
                        </div>
                        
                        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                            <a href="/views/user/pages/review.php?order=<?php echo $orderId; ?>" class="btn btn-outline">
                                <i class='bx bx-arrow-back'></i> Quay lại
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class='bx bx-send'></i> Gửi đánh giá
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Danh sách sản phẩm để đánh giá -->
            <div class="review-card">
                <h2 style="margin-bottom: 1.5rem;">Chọn sản phẩm để đánh giá</h2>
                
                <?php if (count($orderItems) === 0): ?>
                    <div style="text-align: center; padding: 2rem 0;">
                        <i class='bx bx-package' style="font-size: 3rem; color: var(--text-muted); margin-bottom: 1rem;"></i>
                        <h3>Không tìm thấy sản phẩm nào để đánh giá</h3>
                        <p>Đơn hàng này không có sản phẩm hoặc tất cả sản phẩm đã được đánh giá.</p>
                        <a href="/views/user/pages/order-detail.php?id=<?php echo $orderId; ?>" class="btn btn-outline" style="margin-top: 1rem;">
                            <i class='bx bx-arrow-back'></i> Quay lại chi tiết đơn hàng
                        </a>
                    </div>
                <?php else: ?>
                    <div class="products-list">
                        <?php foreach ($orderItems as $item): ?>
                            <div class="product-item" style="opacity: <?php echo $item['is_reviewed'] > 0 ? '0.7' : '1'; ?>">
                                <div class="product-item-img">
                                    <?php if (!empty($item['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                    <?php else: ?>
                                        <div class="d-flex align-items-center justify-content-center h-100 bg-light">
                                            <i class='bx bx-image text-muted' style="font-size: 3rem;"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="product-item-info">
                                    <h3 class="product-item-title"><?php echo htmlspecialchars($item['product_name']); ?></h3>
                                    <div class="product-item-price"><?php echo number_format($item['price'], 0, ',', '.'); ?>₫</div>
                                    
                                    <div class="product-item-footer">
                                        <?php if ($item['is_reviewed'] > 0): ?>
                                            <span class="reviewed-badge">
                                                <i class='bx bx-check'></i> Đã đánh giá
                                            </span>
                                        <?php else: ?>
                                            <a href="/views/user/pages/review.php?order=<?php echo $orderId; ?>&product=<?php echo $item['product_id']; ?>" class="btn btn-primary" style="padding: 0.5rem 0.75rem; font-size: 0.85rem;">
                                                <i class='bx bx-star'></i> Đánh giá
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div style="text-align: center; margin-top: 2rem;">
                        <a href="/views/user/pages/order-detail.php?id=<?php echo $orderId; ?>" class="btn btn-outline">
                            <i class='bx bx-arrow-back'></i> Quay lại chi tiết đơn hàng
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Xử lý chọn số sao đánh giá
    const stars = document.querySelectorAll('.star');
    const ratingInput = document.getElementById('rating-value');
    const ratingMessage = document.getElementById('rating-message');
    
    if (stars.length > 0 && ratingInput) {
        const ratingMessages = [
            '',
            'Rất không hài lòng',
            'Không hài lòng',
            'Bình thường',
            'Hài lòng',
            'Rất hài lòng'
        ];
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const value = this.getAttribute('data-value');
                ratingInput.value = value;
                
                // Cập nhật trạng thái sao
                stars.forEach(s => {
                    if (s.getAttribute('data-value') <= value) {
                        s.classList.add('selected');
                    } else {
                        s.classList.remove('selected');
                    }
                });
                
                // Hiển thị thông báo
                if (ratingMessage) {
                    ratingMessage.textContent = ratingMessages[value];
                }
            });
        });
    }
    
    // Xử lý preview hình ảnh
    const imageInput = document.getElementById('review-images');
    const imagePreview = document.getElementById('image-preview');
    
    if (imageInput && imagePreview) {
        imageInput.addEventListener('change', function() {
            imagePreview.innerHTML = '';
            
            if (this.files.length > 5) {
                alert('Bạn chỉ có thể tải lên tối đa 5 hình ảnh');
                this.value = '';
                return;
            }
            
            for (let i = 0; i < this.files.length; i++) {
                const file = this.files[i];
                
                if (file.size > 5 * 1024 * 1024) {
                    alert('Kích thước ảnh không được vượt quá 5MB');
                    this.value = '';
                    imagePreview.innerHTML = '';
                    return;
                }
                
                if (!file.type.match('image.*')) {
                    continue;
                }
                
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    
                    const item = document.createElement('div');
                    item.className = 'preview-item';
                    item.appendChild(img);
                    
                    imagePreview.appendChild(item);
                }
                
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Validate form trước khi submit
    const reviewForm = document.querySelector('.review-form');
    
    if (reviewForm) {
        reviewForm.addEventListener('submit', function(e) {
            const rating = document.getElementById('rating-value').value;
            const content = document.getElementById('content').value;
            
            if (rating == 0) {
                e.preventDefault();
                alert('Vui lòng chọn số sao đánh giá');
                return false;
            }
            
            if (content.length < 10) {
                e.preventDefault();
                alert('Nội dung đánh giá phải có ít nhất 10 ký tự');
                return false;
            }
            
            // Form hợp lệ
            return true;
        });
    }
    
    // Xử lý xóa ảnh preview
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('preview-remove')) {
            const parent = e.target.parentElement;
            const index = Array.from(imagePreview.children).indexOf(parent);
            
            // Tạo một FileList mới không có file vừa xóa
            const dt = new DataTransfer();
            const files = imageInput.files;
            
            for (let i = 0; i < files.length; i++) {
                if (i !== index) {
                    dt.items.add(files[i]);
                }
            }
            
            imageInput.files = dt.files;
            parent.remove();
        }
    });
    
    // Auto resize textarea
    const textarea = document.getElementById('content');
    if (textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    }
    
    // Tự động ẩn thông báo sau một khoảng thời gian
    const alerts = document.querySelectorAll('.alert');
    if (alerts.length > 0) {
        setTimeout(() => {
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);
    }
    
    // Thêm hoạt ảnh cho các sao khi hover
    const ratingStars = document.getElementById('rating-stars');
    if (ratingStars) {
        ratingStars.addEventListener('mouseleave', function() {
            const selectedValue = ratingInput.value;
            stars.forEach(star => {
                const value = star.getAttribute('data-value');
                if (value <= selectedValue) {
                    star.classList.add('selected');
                } else {
                    star.classList.remove('selected');
                }
            });
        });
    }
    
    // Cải thiện trải nghiệm mobile
    function adjustForMobile() {
        if (window.innerWidth < 768) {
            const productsList = document.querySelector('.products-list');
            if (productsList) {
                productsList.style.gridTemplateColumns = '1fr';
            }
            
            const reviewSingleProduct = document.querySelector('.review-single-product');
            if (reviewSingleProduct) {
                reviewSingleProduct.style.flexDirection = 'column';
                reviewSingleProduct.style.alignItems = 'center';
                
                const productImage = reviewSingleProduct.querySelector('.product-image');
                if (productImage) {
                    productImage.style.marginRight = '0';
                    productImage.style.marginBottom = '1rem';
                }
            }
        }
    }
    
    // Chạy lần đầu và mỗi khi resize
    adjustForMobile();
    window.addEventListener('resize', adjustForMobile);
});
</script> 