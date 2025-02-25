<?php
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: index.php');
    exit();
}

// Get user info from database
try {
    $stmt = $pdo->prepare("SELECT * FROM Users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    // Get user permissions
    $stmt = $pdo->prepare("SELECT permission FROM User_Permissions WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $permissions = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    error_log("Error: " . $e->getMessage());
}
?>

<nav id="sidebar" class="sidebar <?php echo isset($_COOKIE['sidebar_collapsed']) ? 'collapsed' : ''; ?>">
    <div class="sidebar-header">
        <div class="d-flex align-items-center justify-content-between p-3">
            <div class="d-flex align-items-center">
                <img src="assets/img/logo.png" alt="Logo" class="sidebar-logo" width="32">
                <span class="sidebar-brand ms-2">WebSaler</span>
            </div>
            <button class="btn btn-link text-secondary d-none d-lg-block" id="sidebarCollapse">
                <i class="bx bx-menu fs-4"></i>
            </button>
        </div>
    </div>

    <div class="sidebar-content">
        <!-- User Profile -->
        <div class="user-profile p-3 border-bottom">
            <div class="d-flex align-items-center">
                <img src="<?php echo $user['avatar'] ?? 'assets/img/default-avatar.png'; ?>" 
                     alt="Avatar" class="rounded-circle" width="42">
                <div class="ms-3">
                    <h6 class="mb-1"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                    <small class="text-muted"><?php echo ucfirst($user['role']); ?></small>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <ul class="nav flex-column pt-3">
            <!-- Dashboard -->
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="bx bxs-dashboard me-2"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <?php if (in_array('manage_products', $permissions)): ?>
            <!-- Products Management -->
            <li class="nav-header mt-3 px-3 text-uppercase fs-7 fw-semibold text-muted">
                Quản lý sản phẩm
            </li>

            <li class="nav-item">
                <a href="#productMenu" class="nav-link d-flex align-items-center justify-content-between" 
                   data-bs-toggle="collapse" aria-expanded="false">
                    <div>
                        <i class="bx bxs-box me-2"></i>
                        <span>Sản phẩm</span>
                    </div>
                    <i class="bx bx-chevron-right"></i>
                </a>
                <div class="collapse <?php echo in_array($page, ['products', 'add_product', 'edit_product']) ? 'show' : ''; ?>" 
                     id="productMenu">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item">
                            <a href="products.php" class="nav-link">
                                <i class="bx bx-list-ul me-2"></i>Danh sách
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="categories.php" class="nav-link">
                                <i class="bx bx-category me-2"></i>Danh mục
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="brands.php" class="nav-link">
                                <i class="bx bx-purchase-tag me-2"></i>Thương hiệu
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>

            <?php if (in_array('manage_orders', $permissions)): ?>
            <!-- Orders Management -->
            <li class="nav-item">
                <a href="orders.php" class="nav-link <?php echo $page == 'orders' ? 'active' : ''; ?>">
                    <i class="bx bxs-cart me-2"></i>
                    <span>Đơn hàng</span>
                    <?php 
                    try {
                        $stmt = $pdo->query("SELECT COUNT(*) FROM Orders WHERE status = 'pending'");
                        $pendingOrders = $stmt->fetchColumn();
                        if ($pendingOrders > 0):
                    ?>
                    <span class="badge bg-danger rounded-pill ms-auto"><?php echo $pendingOrders; ?></span>
                    <?php 
                        endif;
                    } catch(PDOException $e) {
                        error_log($e->getMessage());
                    }
                    ?>
                </a>
            </li>
            <?php endif; ?>

            <?php if (in_array('manage_posts', $permissions)): ?>
            <!-- Content Management -->
            <li class="nav-header mt-3 px-3 text-uppercase fs-7 fw-semibold text-muted">
                Quản lý nội dung
            </li>

            <li class="nav-item">
                <a href="#contentMenu" class="nav-link d-flex align-items-center justify-content-between" 
                   data-bs-toggle="collapse" aria-expanded="false">
                    <div>
                        <i class="bx bxs-news me-2"></i>
                        <span>Bài viết</span>
                    </div>
                    <i class="bx bx-chevron-right"></i>
                </a>
                <div class="collapse <?php echo in_array($page, ['posts', 'add_post', 'edit_post']) ? 'show' : ''; ?>" 
                     id="contentMenu">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item">
                            <a href="posts.php" class="nav-link">
                                <i class="bx bx-list-ul me-2"></i>Danh sách
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="post-categories.php" class="nav-link">
                                <i class="bx bx-category me-2"></i>Danh mục
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>

            <?php if (in_array('manage_users', $permissions)): ?>
            <!-- User Management -->
            <li class="nav-header mt-3 px-3 text-uppercase fs-7 fw-semibold text-muted">
                Quản lý người dùng
            </li>

            <li class="nav-item">
                <a href="users.php" class="nav-link <?php echo $page == 'users' ? 'active' : ''; ?>">
                    <i class="bx bxs-user-account me-2"></i>
                    <span>Khách hàng</span>
                </a>
            </li>
            <?php endif; ?>

            <!-- Reports -->
            <li class="nav-header mt-3 px-3 text-uppercase fs-7 fw-semibold text-muted">
                Báo cáo
            </li>

            <li class="nav-item">
                <a href="reports.php" class="nav-link <?php echo $page == 'reports' ? 'active' : ''; ?>">
                    <i class="bx bxs-report me-2"></i>
                    <span>Thống kê</span>
                </a>
            </li>

            <!-- Settings -->
            <li class="nav-header mt-3 px-3 text-uppercase fs-7 fw-semibold text-muted">
                Cài đặt
            </li>

            <li class="nav-item">
                <a href="settings.php" class="nav-link <?php echo $page == 'settings' ? 'active' : ''; ?>">
                    <i class="bx bxs-cog me-2"></i>
                    <span>Thiết lập</span>
                </a>
            </li>
        </ul>
    </div>
</nav>