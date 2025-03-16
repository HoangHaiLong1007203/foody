<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: /views/user/pages/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';

    // Lấy thông tin người dùng
    $stmt = $pdo->prepare("SELECT * FROM Users WHERE user_id = ? AND deleted_at IS NULL");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // Nếu không tìm thấy user, đăng xuất và chuyển về trang đăng nhập
        header('Location: /views/user/pages/logout.php');
        exit;
    }

    // Xử lý xóa đánh giá nếu có yêu cầu
    $successMessage = '';
    $errorMessage = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'delete_review' && isset($_POST['review_id'])) {
            $reviewId = (int)$_POST['review_id'];
            
            // Kiểm tra xem đánh giá này có phải của người dùng không
            $stmt = $pdo->prepare("SELECT review_id FROM Reviews WHERE review_id = ? AND user_id = ?");
            $stmt->execute([$reviewId, $_SESSION['user_id']]);
            
            if ($stmt->rowCount() > 0) {
                // Xóa đánh giá
                $stmt = $pdo->prepare("DELETE FROM Reviews WHERE review_id = ?");
                $stmt->execute([$reviewId]);
                
                $successMessage = 'Đã xóa đánh giá thành công!';
            } else {
                $errorMessage = 'Không tìm thấy đánh giá hoặc bạn không có quyền xóa';
            }
        }
    }

    // Phân trang
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = 5; // Số đánh giá trên mỗi trang
    $offset = ($page - 1) * $limit;

    // Lọc theo trạng thái nếu có
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    $statusCondition = '';
    
    if ($status !== 'all') {
        $statusCondition = " AND r.status = :status";
    }

    // Lấy tổng số đánh giá để phân trang
    $countQuery = "
        SELECT COUNT(*) 
        FROM Reviews r
        WHERE r.user_id = :user_id" . $statusCondition;
    
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
    
    if ($status !== 'all') {
        $countStmt->bindParam(':status', $status);
    }
    
    $countStmt->execute();
    $totalReviews = $countStmt->fetchColumn();
    $totalPages = ceil($totalReviews / $limit);

    // Lấy danh sách đánh giá
    $query = "
        SELECT 
            r.review_id, r.product_id, r.rating, r.title, r.content, r.images, r.status, r.created_at,
            p.name as product_name, p.slug as product_slug,
            (SELECT image_url FROM Product_Images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as product_image
        FROM Reviews r
        JOIN Products p ON r.product_id = p.product_id
        WHERE r.user_id = :user_id" . $statusCondition . "
        ORDER BY r.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
    
    if ($status !== 'all') {
        $stmt->bindParam(':status', $status);
    }
    
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $errorMessage = 'Lỗi kết nối cơ sở dữ liệu: ' . $e->getMessage();
}

// Thiết lập tiêu đề trang
$pageTitle = "Đánh giá của tôi - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<style>
    /* Giữ nguyên CSS từ trang profile để đảm bảo tính nhất quán */
    body {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }
    
    .container {
        width: 100%;
        padding-right: var(--bs-gutter-x, 0.75rem);
        padding-left: var(--bs-gutter-x, 0.75rem);
        margin-right: auto;
        margin-left: auto;
    }
    
    /* Đảm bảo các hàng luôn căn giữa */
    .row {
        display: flex;
        flex-wrap: wrap;
        margin-right: calc(var(--bs-gutter-x) * -0.5);
        margin-left: calc(var(--bs-gutter-x) * -0.5);
        justify-content: center; /* Luôn căn giữa các cột */
    }
    
    /* Căn lề cho các cột */
    .row > * {
        padding-right: calc(var(--bs-gutter-x) * 0.5);
        padding-left: calc(var(--bs-gutter-x) * 0.5);
    }
    
    /* Đảm bảo main content luôn chiếm full width */
    main {
        width: 100%;
    }
    
    /* Đảm bảo các card không lệch */
    .card {
        width: 100%;
    }
    
    /* Account sidebar */
    .account-page .card {
        border: none;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        border-radius: 10px;
        overflow: hidden;
    }
    
    .account-page .card-header {
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        padding: 20px;
    }
    
    .account-page .card-body {
        padding: 30px;
    }
    
    .account-user .account-avatar img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border: 3px solid #fff;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    
    .account-menu .list-group-item {
        border: none;
        padding: 10px 15px;
        margin-bottom: 5px;
        border-radius: 8px !important;
        transition: all 0.2s ease;
    }
    
    .account-menu .list-group-item a {
        color: #495057;
        text-decoration: none;
        display: block;
    }
    
    .account-menu .list-group-item.active {
        background-color: rgba(13, 110, 253, 0.1);
    }
    
    .account-menu .list-group-item.active a {
        color: #0d6efd;
        font-weight: 500;
    }
    
    .account-sidebar {
        position: sticky;
        top: 20px;
    }
    
    /* CSS đặc thù cho trang đánh giá */
    .review-item {
        border-radius: 8px;
        transition: all 0.3s ease;
        overflow: hidden;
        background-color: #fff;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        margin-bottom: 20px;
    }
    
    .review-item:hover {
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }
    
    .review-product {
        border-bottom: 1px solid #f0f0f0;
        padding: 15px;
    }
    
    .review-product-img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 5px;
        border: 1px solid #eee;
    }
    
    .review-rating {
        margin: 10px 0;
    }
    
    .review-content {
        padding: 15px;
    }
    
    .review-title {
        font-weight: 600;
        font-size: 16px;
    }
    
    .review-text {
        color: #666;
        margin: 10px 0;
        line-height: 1.6;
    }
    
    .review-images {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 10px;
    }
    
    .review-image {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 4px;
        cursor: pointer;
        transition: transform 0.2s;
    }
    
    .review-image:hover {
        transform: scale(1.05);
    }
    
    .review-footer {
        background-color: #f9f9f9;
        padding: 10px 15px;
        border-top: 1px solid #f0f0f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .review-date {
        color: #888;
        font-size: 13px;
    }
    
    .status-badge {
        padding: 5px 10px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 500;
    }
    
    .status-pending {
        background-color: #fff8e1;
        color: #ff9800;
    }
    
    .status-approved {
        background-color: #e8f5e9;
        color: #4caf50;
    }
    
    .status-rejected {
        background-color: #ffebee;
        color: #f44336;
    }
    
    .review-actions .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.765rem;
    }
    
    .filters {
        margin-bottom: 20px;
    }
    
    .filter-btn {
        border-radius: 20px;
        font-size: 14px;
        padding: 6px 15px;
    }
    
    .no-reviews {
        text-align: center;
        padding: 50px 20px;
        background-color: #f9f9f9;
        border-radius: 10px;
    }
    
    .no-reviews i {
        font-size: 50px;
        color: #ccc;
        margin-bottom: 15px;
    }
    
    /* Pagination */
    .pagination {
        display: flex;
        padding-left: 0;
        list-style: none;
        justify-content: center;
    }
    
    .page-link {
        position: relative;
        display: block;
        color: #007bff;
        text-decoration: none;
        border: 1px solid #dee2e6;
        padding: 0.5rem 0.75rem;
        margin-left: -1px;
        transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out;
    }
    
    .page-link:hover {
        z-index: 2;
        color: #0056b3;
        background-color: #e9ecef;
        border-color: #dee2e6;
    }
    
    .page-item.active .page-link {
        z-index: 3;
        color: #fff;
        background-color: #007bff;
        border-color: #007bff;
    }
    
    .page-item.disabled .page-link {
        color: #6c757d;
        pointer-events: none;
        background-color: #fff;
        border-color: #dee2e6;
    }
    
    /* Animation */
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
    
    .review-item {
        animation: fadeIn 0.3s ease-out forwards;
    }
    
    /* Scrollable review text */
    .review-text.long-text {
        max-height: 100px;
        overflow-y: auto;
        padding-right: 10px;
    }
    
    .review-text.long-text::-webkit-scrollbar {
        width: 4px;
    }
    
    .review-text.long-text::-webkit-scrollbar-track {
        background: #f1f1f1;
    }
    
    .review-text.long-text::-webkit-scrollbar-thumb {
        background: #ccc;
        border-radius: 10px;
    }
    
    /* Responsive styles */
    @media (max-width: 767px) {
        .review-product-img {
            width: 50px;
            height: 50px;
        }
        
        .review-content {
            padding: 10px;
        }
        
        .review-footer {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .review-actions {
            margin-top: 10px;
        }
    }

    /* Lightbox CSS (simplified) */
    .lightbox {
        display: none;
        position: fixed;
        z-index: 1050;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.9);
        align-items: center;
        justify-content: center;
    }
    
    .lightbox img {
        max-width: 90%;
        max-height: 90%;
        margin: auto;
        display: block;
    }
    
    .lightbox.active {
        display: flex;
    }
</style>

<main class="account-page py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-3">
                <!-- Sidebar tài khoản -->
                <div class="card account-sidebar mb-4">
                    <div class="card-body p-4">
                        <div class="account-user text-center mb-4">
                            <div class="account-avatar mb-3">
                                <img src="<?php echo $user['avatar'] ? htmlspecialchars($user['avatar']) : '/assets/img/avatar-default.png'; ?>" alt="Avatar" class="rounded-circle">
                            </div>
                            <h5 class="account-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h5>
                            <p class="account-email text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                        
                        <div class="account-menu">
                            <ul class="list-group">
                                <li class="list-group-item">
                                    <a href="/views/user/pages/profile.php"><i class="bx bx-user me-2"></i> Thông tin tài khoản</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/addresses.php"><i class="bx bx-map me-2"></i> Địa chỉ giao hàng</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/orders.php"><i class="bx bx-package me-2"></i> Đơn hàng của tôi</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/wishlist.php"><i class="bx bx-heart me-2"></i> Sản phẩm yêu thích</a>
                                </li>
                                <li class="list-group-item active">
                                    <a href="/views/user/pages/reviews.php"><i class="bx bx-star me-2"></i> Đánh giá của tôi</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/change-password.php"><i class="bx bx-lock me-2"></i> Đổi mật khẩu</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/logout.php" class="text-danger"><i class="bx bx-log-out me-2"></i> Đăng xuất</a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-9">
                <!-- Nội dung trang đánh giá -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h4 class="mb-0 d-flex align-items-center">
                            <i class="bx bx-star me-2 text-warning"></i>
                            Đánh giá của tôi
                        </h4>
                    </div>
                    
                    <div class="card-body">
                        <?php if (!empty($successMessage)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bx bx-check-circle me-1"></i> <?php echo $successMessage; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($errorMessage)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bx bx-error-circle me-1"></i> <?php echo $errorMessage; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Bộ lọc -->
                        <div class="filters mb-4">
                            <div class="d-flex flex-wrap align-items-center">
                                <div class="me-2 mb-2">
                                    <span class="text-muted">Lọc theo:</span>
                                </div>
                                <div class="d-flex flex-wrap">
                                    <a href="?status=all" class="btn btn-sm <?php echo $status === 'all' ? 'btn-primary' : 'btn-outline-secondary'; ?> filter-btn me-2 mb-2">
                                        Tất cả
                                    </a>
                                    <a href="?status=approved" class="btn btn-sm <?php echo $status === 'approved' ? 'btn-primary' : 'btn-outline-secondary'; ?> filter-btn me-2 mb-2">
                                        Đã duyệt
                                    </a>
                                    <a href="?status=pending" class="btn btn-sm <?php echo $status === 'pending' ? 'btn-primary' : 'btn-outline-secondary'; ?> filter-btn me-2 mb-2">
                                        Đang duyệt
                                    </a>
                                    <a href="?status=rejected" class="btn btn-sm <?php echo $status === 'rejected' ? 'btn-primary' : 'btn-outline-secondary'; ?> filter-btn me-2 mb-2">
                                        Bị từ chối
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (empty($reviews)): ?>
                            <div class="no-reviews">
                                <i class="bx bx-comment-x"></i>
                                <h5>Bạn chưa có đánh giá nào</h5>
                                <p class="text-muted mb-4">Hãy mua sắm và đánh giá sản phẩm để chia sẻ trải nghiệm của bạn</p>
                                <a href="/views/user/pages/shop.php" class="btn btn-primary">
                                    <i class="bx bx-shopping-bag me-1"></i> Mua sắm ngay
                                </a>
                            </div>
                        <?php else: ?>
                            <!-- Danh sách đánh giá -->
                            <?php foreach ($reviews as $index => $review): ?>
                                <div class="review-item" style="animation-delay: <?php echo $index * 0.1; ?>s">
                                    <div class="review-product d-flex align-items-center">
                                        <div class="me-3">
                                            <img src="<?php echo !empty($review['product_image']) ? htmlspecialchars($review['product_image']) : '/assets/img/product-placeholder.jpg'; ?>" alt="<?php echo htmlspecialchars($review['product_name']); ?>" class="review-product-img">
                                        </div>
                                        <div>
                                            <h5 class="mb-1">
                                                <a href="/views/user/pages/product.php?slug=<?php echo htmlspecialchars($review['product_slug']); ?>" class="text-decoration-none text-dark">
                                                    <?php echo htmlspecialchars($review['product_name']); ?>
                                                </a>
                                            </h5>
                                            <div class="review-rating">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="bx <?php echo ($i <= $review['rating']) ? 'bxs-star' : 'bx-star'; ?> text-warning"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="review-content">
                                        <?php if (!empty($review['title'])): ?>
                                            <h6 class="review-title"><?php echo htmlspecialchars($review['title']); ?></h6>
                                        <?php endif; ?>
                                        
                                        <div class="review-text <?php echo strlen($review['content']) > 300 ? 'long-text' : ''; ?>">
                                            <?php echo nl2br(htmlspecialchars($review['content'])); ?>
                                        </div>
                                        
                                        <?php if (!empty($review['images'])): ?>
                                            <div class="review-images">
                                                <?php 
                                                $images = explode(',', $review['images']); 
                                                foreach ($images as $imageIndex => $image): 
                                                ?>
                                                    <img src="<?php echo htmlspecialchars($image); ?>" alt="Review Image <?php echo $imageIndex + 1; ?>" class="review-image" onclick="openLightbox('<?php echo htmlspecialchars($image); ?>')">
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="review-footer">
                                        <div class="d-flex align-items-center">
                                            <span class="review-date me-3">
                                                <i class="bx bx-calendar me-1"></i> 
                                                <?php echo date('d/m/Y', strtotime($review['created_at'])); ?>
                                            </span>
                                            
                                            <span class="status-badge status-<?php echo htmlspecialchars(strtolower($review['status'])); ?>">
                                                <?php 
                                                $statusLabels = [
                                                    'pending' => 'Đang duyệt',
                                                    'approved' => 'Đã duyệt',
                                                    'rejected' => 'Bị từ chối'
                                                ];
                                                echo $statusLabels[$review['status']] ?? $review['status']; 
                                                ?>
                                            </span>
                                        </div>
                                        
                                        <div class="review-actions">
                                            <a href="/views/user/pages/product.php?slug=<?php echo htmlspecialchars($review['product_slug']); ?>#reviews" class="btn btn-sm btn-outline-primary me-2">
                                                <i class="bx bx-show-alt"></i> Xem
                                            </a>
                                            
                                            <?php if ($review['status'] !== 'approved'): ?>
                                                <a href="/views/user/pages/edit-review.php?id=<?php echo $review['review_id']; ?>" class="btn btn-sm btn-outline-secondary me-2">
                                                    <i class="bx bx-edit"></i> Sửa
                                                </a>
                                            <?php endif; ?>
                                            
                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    onclick="confirmDeleteReview(<?php echo $review['review_id']; ?>, '<?php echo htmlspecialchars($review['product_name']); ?>')">
                                                <i class="bx bx-trash"></i> Xóa
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <!-- Phân trang -->
                            <?php if ($totalPages > 1): ?>
                                <nav aria-label="Page navigation" class="mt-4">
                                    <ul class="pagination justify-content-center">
                                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status; ?>" aria-label="Previous">
                                                <i class="bx bx-chevron-left"></i>
                                            </a>
                                        </li>
                                        
                                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                            <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                                <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>">
                                                    <?php echo $i; ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status; ?>" aria-label="Next">
                                                <i class="bx bx-chevron-right"></i>
                                            </a>
                                        </li>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Lightbox for images -->
<div id="imageLightbox" class="lightbox" onclick="closeLightbox()">
    <img id="lightboxImage" src="" alt="Lightbox Image">
</div>

<!-- Form xóa đánh giá (ẩn) -->
<form id="deleteReviewForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete_review">
    <input type="hidden" name="review_id" id="deleteReviewId">
</form>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Đảm bảo container luôn căn giữa
    function fixAlignment() {
        document.querySelectorAll('.container').forEach(container => {
            container.style.marginLeft = 'auto';
            container.style.marginRight = 'auto';
        });
        
        document.querySelectorAll('.row').forEach(row => {
            if (!row.classList.contains('justify-content-center') && 
                row.closest('.account-page')) {
                row.classList.add('justify-content-center');
            }
        });
    }
    
    // Gọi hàm căn chỉnh khi trang tải xong
    fixAlignment();
    
    // Chạy lại khi window resize để đảm bảo layout đúng
    window.addEventListener('resize', fixAlignment);
    
    // Tự động ẩn thông báo sau 5 giây
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});

// Lightbox cho ảnh
function openLightbox(imageUrl) {
    const lightbox = document.getElementById('imageLightbox');
    const lightboxImage = document.getElementById('lightboxImage');
    
    lightboxImage.src = imageUrl;
    lightbox.classList.add('active');
    
    // Ngăn cuộn trang
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    const lightbox = document.getElementById('imageLightbox');
    lightbox.classList.remove('active');
    
    // Cho phép cuộn trang trở lại
    document.body.style.overflow = '';
}

// Xác nhận xóa đánh giá
function confirmDeleteReview(reviewId, productName) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Xác nhận xóa đánh giá?',
            text: `Bạn có chắc chắn muốn xóa đánh giá cho sản phẩm "${productName}"? Hành động này không thể hoàn tác.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Xóa đánh giá',
            cancelButtonText: 'Hủy bỏ'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('deleteReviewId').value = reviewId;
                document.getElementById('deleteReviewForm').submit();
            }
        });
    } else {
        if (confirm(`Bạn có chắc chắn muốn xóa đánh giá cho sản phẩm "${productName}"?`)) {
            document.getElementById('deleteReviewId').value = reviewId;
            document.getElementById('deleteReviewForm').submit();
        }
    }
}
</script> 