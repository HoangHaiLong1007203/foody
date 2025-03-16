<!-- Main Header -->
<header class="main-header sticky-top">
    <div class="container">
        <nav class="navbar navbar-expand-lg py-2">
            <div class="container-fluid px-0">
                <!-- Logo -->
                <a class="navbar-brand" href="/">
                    <!-- <img src="/assets/img/logo.png" alt="WebSaler Logo" height="40" class="d-inline-block align-text-top me-2"> -->
                    <span class="fw-bold text-primary">Wis<span class="text-dark">Tron</span></span>
                </a>
                
                <!-- Mobile Toggle -->
                <div class="d-flex align-items-center d-lg-none ms-auto me-2">
                    <a href="/views/user/pages/wishlist.php" class="nav-icon me-3 position-relative">
                        <i class="bx bx-heart fs-5"></i>
                        <?php
                        $wishlistCount = 0;
                        if (isset($_SESSION['user_id']) && isset($pdo)) {
                            try {
                                $stmt = $pdo->prepare("SELECT COUNT(*) FROM Wishlist WHERE user_id = ?");
                                $stmt->execute([$_SESSION['user_id']]);
                                $wishlistCount = $stmt->fetchColumn();
                            } catch (Exception $e) {
                                // Silent fail
                            }
                        }
                        
                        if ($wishlistCount > 0):
                        ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $wishlistCount; ?>
                        </span>
                        <?php endif; ?>
                    </a>
                    
                    <a href="/views/user/pages/cart.php" class="nav-icon position-relative">
                        <i class="bx bx-cart fs-5"></i>
                        <?php
                        $cartCount = 0;
                        if (isset($_SESSION['user_id']) && isset($pdo)) {
                            try {
                                $stmt = $pdo->prepare("SELECT SUM(quantity) FROM Cart WHERE user_id = ?");
                                $stmt->execute([$_SESSION['user_id']]);
                                $cartCount = $stmt->fetchColumn() ?: 0;
                            } catch (Exception $e) {
                                // Silent fail
                            }
                        }
                        
                        if ($cartCount > 0):
                        ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-count">
                            <?php echo $cartCount; ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </div>
                
                <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
                    <i class="bx bx-menu fs-3"></i>
                </button>
                
                <!-- Navigation Content -->
                <div class="collapse navbar-collapse" id="navbarMain">
                    <!-- Search Form -->
                    <form class="d-flex mx-auto mt-3 mt-lg-0 search-form" action="/search.php" method="get">
                        <div class="input-group">
                            <input type="text" class="form-control" placeholder="Tìm kiếm sản phẩm..." name="q" value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                            <button class="btn btn-gradient" type="submit">
                                <i class="bx bx-search"></i>
                            </button>
                        </div>
                    </form>
                    
                    <!-- Navigation Icons -->
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0 nav-icons">
                        <li class="nav-item d-none d-lg-block">
                            <a class="nav-link nav-icon" href="/views/user/pages/wishlist.php" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Sản phẩm yêu thích">
                                <div class="position-relative">
                                    <i class="bx bx-heart fs-5"></i>
                                    <?php if ($wishlistCount > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?php echo $wishlistCount; ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </li>
                        <li class="nav-item d-none d-lg-block ms-2">
                            <a class="nav-link nav-icon" href="/views/user/pages/cart.php" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Giỏ hàng">
                                <div class="position-relative">
                                    <i class="bx bx-cart fs-5"></i>
                                    <?php if ($cartCount > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-count">
                                        <?php echo $cartCount; ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </li>
                        <li class="nav-item d-none d-lg-block dropdown ms-2">
                            <a class="nav-link nav-icon" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Tài khoản">
                                <i class="bx bx-user-circle fs-5"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end animate slideIn user-dropdown" aria-labelledby="userDropdown">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <li>
                                        <div class="dropdown-item-text d-flex align-items-center p-3 border-bottom">
                                            <div class="flex-shrink-0">
                                                <img src="<?php echo isset($_SESSION['user_avatar']) && !empty($_SESSION['user_avatar']) ? $_SESSION['user_avatar'] : '/assets/img/avatar-default.png'; ?>" 
                                                    class="rounded-circle" width="45" height="45" alt="Avatar">
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <p class="mb-0 fw-semibold"><?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Người dùng'; ?></p>
                                                <small class="text-muted"><?php echo isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : ''; ?></small>
                                            </div>
                                        </div>
                                    </li>
                                    <li><a class="dropdown-item py-2" href="/views/user/pages/profile.php"><i class="bx bx-user me-2 text-primary"></i>Thông tin tài khoản</a></li>
                                    <li><a class="dropdown-item py-2" href="/views/user/pages/orders.php"><i class="bx bx-package me-2 text-primary"></i>Đơn hàng của tôi</a></li>
                                    <li><a class="dropdown-item py-2" href="/views/user/pages/addresses.php"><i class="bx bx-map me-2 text-primary"></i>Địa chỉ giao hàng</a></li>
                                    <li><a class="dropdown-item py-2" href="/views/user/pages/wishlist.php"><i class="bx bx-heart me-2 text-primary"></i>Sản phẩm yêu thích</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item py-2" href="/views/user/pages/logout.php"><i class="bx bx-log-out me-2 text-danger"></i>Đăng xuất</a></li>
                                <?php else: ?>
                                    <div class="px-4 py-3">
                                        <h6 class="mb-1">Chào mừng đến với WebSaler</h6>
                                        <p class="mb-3 small text-muted">Đăng nhập để theo dõi đơn hàng, lưu danh sách yêu thích và nhận ưu đãi</p>
                                        <div class="d-grid gap-2">
                                            <a href="/views/user/pages/login.php" class="btn btn-gradient py-2"><i class="bx bx-log-in me-1"></i> Đăng nhập</a>
                                            <a href="/views/user/pages/register.php" class="btn btn-outline-primary py-2"><i class="bx bx-user-plus me-1"></i> Đăng ký</a>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </div>
</header>

<script>
// Cập nhật số lượng sản phẩm trong giỏ hàng
function updateCartCount() {
    <?php if (isset($_SESSION['user_id'])): ?>
    fetch('/api/cart.php?count=true')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const cartCountElement = document.querySelector('.cart-count');
                if (cartCountElement) {
                    cartCountElement.textContent = data.total_quantity || 0;
                    
                    // Hiển thị hoặc ẩn badge dựa trên số lượng
                    if (data.total_quantity > 0) {
                        cartCountElement.style.display = 'flex';
                    } else {
                        cartCountElement.style.display = 'none';
                    }
                }
            }
        })
        .catch(error => console.error('Lỗi khi cập nhật số lượng giỏ hàng:', error));
    <?php endif; ?>
}

// Cập nhật khi tải trang
document.addEventListener('DOMContentLoaded', updateCartCount);

// Cập nhật sau khi thêm sản phẩm vào giỏ hàng
document.addEventListener('cart:updated', updateCartCount);
</script> 