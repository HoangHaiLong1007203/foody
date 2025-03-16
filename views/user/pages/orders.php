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

    // Phân trang
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 10; // Số đơn hàng trên mỗi trang
    $offset = ($page - 1) * $limit;

    // Lấy tổng số đơn hàng
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Orders WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $totalOrders = $stmt->fetchColumn();
    $totalPages = ceil($totalOrders / $limit);

    // Kiểm tra trang hiện tại hợp lệ
    if ($page < 1) $page = 1;
    if ($page > $totalPages && $totalPages > 0) $page = $totalPages;

    // Lọc theo trạng thái nếu có
    $statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
    $whereStatus = '';
    $params = [$_SESSION['user_id']];

    if (!empty($statusFilter) && in_array($statusFilter, ['pending', 'processing', 'shipping', 'completed', 'cancelled'])) {
        $whereStatus = 'AND status = ?';
        $params[] = $statusFilter;
    }

    // Lấy danh sách đơn hàng của người dùng
    $stmt = $pdo->prepare("
        SELECT * FROM Orders 
        WHERE user_id = ? $whereStatus
        ORDER BY created_at DESC 
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = 'Lỗi hệ thống: ' . $e->getMessage();
}

// Thiết lập tiêu đề trang
$pageTitle = "Đơn hàng của tôi - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';

// Hàm hỗ trợ định dạng trạng thái đơn hàng
function getOrderStatusLabel($status) {
    $statusClasses = [
        'pending' => ['class' => 'bg-warning text-dark', 'text' => 'Chờ xác nhận', 'icon' => 'bx-time'],
        'confirmed' => ['class' => 'bg-info text-white', 'text' => 'Đã xác nhận', 'icon' => 'bx-check-circle'],
        'processing' => ['class' => 'bg-primary text-white', 'text' => 'Đang xử lý', 'icon' => 'bx-package'],
        'shipping' => ['class' => 'bg-info text-white', 'text' => 'Đang giao hàng', 'icon' => 'bx-car'],
        'delivered' => ['class' => 'bg-success text-white', 'text' => 'Đã giao hàng', 'icon' => 'bx-check-double'],
        'completed' => ['class' => 'bg-success text-white', 'text' => 'Hoàn thành', 'icon' => 'bx-trophy'],
        'cancelled' => ['class' => 'bg-danger text-white', 'text' => 'Đã hủy', 'icon' => 'bx-x-circle'],
        'refunded' => ['class' => 'bg-secondary text-white', 'text' => 'Đã hoàn tiền', 'icon' => 'bx-revision']
    ];
    
    return $statusClasses[$status] ?? ['class' => 'bg-secondary text-white', 'text' => ucfirst($status), 'icon' => 'bx-help-circle'];
}

// Hàm hỗ trợ định dạng trạng thái thanh toán
function getPaymentStatusLabel($status) {
    $statusClasses = [
        'pending' => ['class' => 'bg-warning text-dark', 'text' => 'Chờ thanh toán', 'icon' => 'bx-time'],
        'paid' => ['class' => 'bg-success text-white', 'text' => 'Đã thanh toán', 'icon' => 'bx-check-circle'],
        'refunded' => ['class' => 'bg-secondary text-white', 'text' => 'Đã hoàn tiền', 'icon' => 'bx-revision'],
        'failed' => ['class' => 'bg-danger text-white', 'text' => 'Thanh toán thất bại', 'icon' => 'bx-x-circle']
    ];
    
    return $statusClasses[$status] ?? ['class' => 'bg-secondary text-white', 'text' => ucfirst($status), 'icon' => 'bx-help-circle'];
}
?>

<style>
    /* Giữ nguyên CSS từ trang profile để đảm bảo tính nhất quán */
    /* Đảm bảo bootstrap container luôn căn giữa */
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
    
    /* CSS mới cho trang Orders */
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
    
    /* Kiểu dáng cho các đơn hàng */
    .order-card {
        transition: all 0.3s ease;
        margin-bottom: 1.5rem;
        border: 1px solid #eee;
        border-radius: 10px;
    }
    
    .order-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
    }
    
    .order-badge {
        font-size: 0.8rem;
        padding: 0.35em 0.65em;
        border-radius: 30px;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }
    
    .order-date {
        font-size: 0.85rem;
        color: #6c757d;
    }
    
    .order-product-img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 8px;
    }
    
    .no-orders {
        text-align: center;
        padding: 3rem 1rem;
    }
    
    .no-orders i {
        font-size: 5rem;
        color: #dee2e6;
        margin-bottom: 1rem;
    }
    
    .filter-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .filter-btn {
        border-radius: 30px;
        padding: 0.375rem 1rem;
        font-size: 0.85rem;
        border: 1px solid #dee2e6;
        background: #fff;
        color: #6c757d;
        transition: all 0.3s ease;
    }
    
    .filter-btn:hover, .filter-btn.active {
        background: #f8f9fa;
        border-color: #adb5bd;
        color: #212529;
    }
    
    .filter-btn.active {
        background: #0d6efd;
        border-color: #0d6efd;
        color: #fff;
        font-weight: 500;
    }
    
    /* Animation cho các items */
    .order-card {
        animation: fadeInUp 0.5s ease-out;
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* Responsive */
    @media (max-width: 992px) {
        .account-page .card-body {
            padding: 20px;
        }
    }
    
    @media (max-width: 576px) {
        .filter-section {
            flex-direction: column;
            align-items: stretch;
        }
        
        .filter-buttons {
            display: flex;
            overflow-x: auto;
            padding-bottom: 0.5rem;
            gap: 0.5rem;
        }
        
        .filter-buttons::-webkit-scrollbar {
            height: 4px;
        }
        
        .filter-buttons::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        .filter-buttons::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
    }
    
    /* Add to the existing styles section */
    .account-avatar {
        width: 80px;
        height: 80px;
        overflow: hidden;
        margin: 0 auto;
    }
    
    .account-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid #fff;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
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
                                <li class="list-group-item active">
                                    <a href="/views/user/pages/orders.php"><i class="bx bx-package me-2"></i> Đơn hàng của tôi</a>
                                </li>
                                <li class="list-group-item">
                                    <a href="/views/user/pages/wishlist.php"><i class="bx bx-heart me-2"></i> Sản phẩm yêu thích</a>
                                </li>
                                <li class="list-group-item">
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
                <!-- Nội dung trang đơn hàng -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h4 class="mb-0 d-flex align-items-center">
                            <i class="bx bx-package me-2 text-primary"></i>
                            Đơn hàng của tôi
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['success_message'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bx bx-check-circle me-1"></i> <?php echo $_SESSION['success_message']; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                            <?php unset($_SESSION['success_message']); ?>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['error_message'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bx bx-error-circle me-1"></i> <?php echo $_SESSION['error_message']; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                            <?php unset($_SESSION['error_message']); ?>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bx bx-error-circle me-1"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <div class="filter-section">
                            <div class="filter-label">
                                <strong>Tổng số đơn hàng:</strong> 
                                <span class="badge bg-primary"><?php echo $totalOrders; ?></span>
                            </div>
                            
                            <div class="filter-buttons">
                                <a href="?status=" class="btn filter-btn <?php echo $statusFilter === '' ? 'active' : ''; ?>">Tất cả</a>
                                <a href="?status=pending" class="btn filter-btn <?php echo $statusFilter === 'pending' ? 'active' : ''; ?>">Chờ xác nhận</a>
                                <a href="?status=processing" class="btn filter-btn <?php echo $statusFilter === 'processing' ? 'active' : ''; ?>">Đang xử lý</a>
                                <a href="?status=shipping" class="btn filter-btn <?php echo $statusFilter === 'shipping' ? 'active' : ''; ?>">Đang giao</a>
                                <a href="?status=completed" class="btn filter-btn <?php echo $statusFilter === 'completed' ? 'active' : ''; ?>">Hoàn thành</a>
                                <a href="?status=cancelled" class="btn filter-btn <?php echo $statusFilter === 'cancelled' ? 'active' : ''; ?>">Đã hủy</a>
                            </div>
                        </div>
                        
                        <?php if (empty($orders)): ?>
                            <div class="no-orders">
                                <i class="bx bx-package"></i>
                                <h4>Bạn chưa có đơn hàng nào</h4>
                                <p class="text-muted mb-4">Hãy tiếp tục mua sắm để tạo đơn hàng mới</p>
                                <a href="/views/user/pages/shop.php" class="btn btn-primary px-4">
                                    <i class="bx bx-shopping-bag me-1"></i> Tiếp tục mua sắm
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($orders as $index => $order): 
                                $orderStatus = getOrderStatusLabel($order['status']);
                                $paymentStatus = getPaymentStatusLabel($order['payment_status']);
                                
                                // Lấy thông tin sản phẩm trong đơn hàng
                                try {
                                    $stmt = $pdo->prepare("
                                        SELECT oi.*, (SELECT pi.image_url FROM Product_Images pi 
                                                      WHERE pi.product_id = oi.product_id AND pi.is_primary = 1 
                                                      LIMIT 1) as image_url 
                                        FROM Order_Items oi 
                                        WHERE oi.order_id = ? 
                                        LIMIT 3
                                    ");
                                    $stmt->execute([$order['order_id']]);
                                    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    // Lấy tổng số sản phẩm
                                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Order_Items WHERE order_id = ?");
                                    $stmt->execute([$order['order_id']]);
                                    $totalItems = $stmt->fetchColumn();
                                } catch (PDOException $e) {
                                    $orderItems = [];
                                    $totalItems = 0;
                                }
                            ?>
                            <div class="order-card" style="animation-delay: <?php echo $index * 0.1; ?>s">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-7">
                                            <div class="d-flex flex-wrap align-items-center mb-3">
                                                <h5 class="me-3 mb-0">
                                                    <a href="/views/user/pages/order-detail.php?id=<?php echo $order['order_id']; ?>" class="text-dark text-decoration-none">
                                                        Đơn hàng #<?php echo $order['order_code']; ?>
                                                    </a>
                                                </h5>
                                                <span class="order-badge <?php echo $orderStatus['class']; ?> me-2">
                                                    <i class="bx <?php echo $orderStatus['icon']; ?>"></i>
                                                    <?php echo $orderStatus['text']; ?>
                                                </span>
                                                <span class="order-badge <?php echo $paymentStatus['class']; ?>">
                                                    <i class="bx <?php echo $paymentStatus['icon']; ?>"></i>
                                                    <?php echo $paymentStatus['text']; ?>
                                                </span>
                                            </div>
                                            
                                            <div class="order-date mb-3">
                                                <i class="bx bx-calendar me-1"></i>
                                                Ngày đặt hàng: <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>
                                            </div>
                                            
                                            <div class="order-info mb-2">
                                                <div><strong>Người nhận:</strong> <?php echo htmlspecialchars($order['shipping_name']); ?></div>
                                                <div><strong>Tổng tiền:</strong> <span class="text-danger fw-bold"><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</span></div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-5">
                                            <div class="d-flex align-items-center justify-content-md-end mt-md-0 mt-3">
                                                <?php if (!empty($orderItems)): ?>
                                                <div class="order-products me-3">
                                                    <?php foreach ($orderItems as $item): ?>
                                                    <div class="order-product-img-container d-inline-block me-1 position-relative">
                                                        <img src="<?php echo !empty($item['image_url']) ? htmlspecialchars($item['image_url']) : '/assets/img/product-placeholder.jpg'; ?>" 
                                                             alt="Sản phẩm" class="order-product-img border">
                                                    </div>
                                                    <?php endforeach; ?>
                                                    
                                                    <?php if ($totalItems > 3): ?>
                                                    <div class="order-product-img-container d-inline-block position-relative">
                                                        <div class="order-product-img bg-light d-flex align-items-center justify-content-center" 
                                                             style="color: #6c757d; font-weight: 600; font-size: 0.8rem;">
                                                            +<?php echo $totalItems - 3; ?>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <div class="order-actions">
                                                    <a href="/views/user/pages/order-detail.php?id=<?php echo $order['order_id']; ?>" class="btn btn-outline-primary btn-sm">
                                                        <i class="bx bx-show me-1"></i> Xem chi tiết
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <!-- Phân trang -->
                            <?php if ($totalPages > 1): ?>
                            <nav aria-label="Phân trang đơn hàng" class="mt-4">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=1<?php echo !empty($statusFilter) ? '&status='.$statusFilter : ''; ?>" aria-label="Trang đầu">
                                            <span aria-hidden="true">&laquo;&laquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($statusFilter) ? '&status='.$statusFilter : ''; ?>" aria-label="Trang trước">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $startPage = max(1, $page - 2);
                                    $endPage = min($totalPages, $page + 2);
                                    
                                    for ($i = $startPage; $i <= $endPage; $i++):
                                    ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($statusFilter) ? '&status='.$statusFilter : ''; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $totalPages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($statusFilter) ? '&status='.$statusFilter : ''; ?>" aria-label="Trang sau">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $totalPages; ?><?php echo !empty($statusFilter) ? '&status='.$statusFilter : ''; ?>" aria-label="Trang cuối">
                                            <span aria-hidden="true">&raquo;&raquo;</span>
                                        </a>
                                    </li>
                                    <?php endif; ?>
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
    
    // Chạy lại sau khi trang đã load hoàn toàn
    window.addEventListener('load', fixAlignment);
    
    // Hiệu ứng hover cho các đơn hàng
    document.querySelectorAll('.order-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.backgroundColor = '#f8f9fa';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
        });
    });
    
    // Đánh dấu các thông báo để tự động ẩn sau 5 giây
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});
</script> 