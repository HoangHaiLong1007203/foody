<!-- Main Header -->
<header class="main-header sticky-top">
    <div class="container">
        <nav class="navbar navbar-expand-lg py-2">
            <div class="container-fluid px-0">
                <!-- Logo -->
                <a class="navbar-brand brand-logo" href="/">
                    <?php 
                    // Get site settings from database
                    $siteName = "FOODY"; // Default site name
                    $siteLogoPath = "/assets/img/logo.png"; // Default logo path
                    
                    // Fetch from database if available
                    try {
                        if (isset($pdo)) {
                            $settingsQuery = $pdo->query("SELECT setting_key, setting_value FROM Site_Settings WHERE setting_key IN ('site_name', 'site_logo')");
                            if ($settingsQuery) {
                                while ($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) {
                                    if ($row['setting_key'] == 'site_name' && !empty($row['setting_value'])) {
                                        $siteName = $row['setting_value'];
                                    } else if ($row['setting_key'] == 'site_logo' && !empty($row['setting_value'])) {
                                        $siteLogoPath = $row['setting_value'];
                                    }
                                }
                            }
                        }
                    } catch (Exception $e) {
                        // Silently fail - use defaults
                    }
                    ?>
                    <div class="logo-container">
                        <div class="logo-image">
                            <img src="<?php echo htmlspecialchars($siteLogoPath); ?>" alt="<?php echo htmlspecialchars($siteName); ?> Logo" class="img-fluid">
                        </div>
                        <div class="logo-text">
                            <span class="logo-title"><?php echo htmlspecialchars($siteName); ?></span>
                            <span class="logo-tagline">Thiên đường ẩm thực</span>
                        </div>
                    </div>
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
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger wishlist-count-mobile">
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
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-count-mobile">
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
                    <form class="d-flex mx-auto mt-3 mt-lg-0 search-form" action="/views/user/pages/products.php" method="get" id="searchForm">
                        <div class="input-group search-input-group">
                            <div class="search-category-dropdown d-none d-md-block">
                                <select name="category" class="form-select search-category-select">
                                    <option value="">Tất cả</option>
                                    <?php
                                    if (isset($pdo)) {
                                        try {
                                            $catStmt = $pdo->query("SELECT category_id, name, slug FROM Categories WHERE status = 'active' AND parent_id IS NULL ORDER BY name LIMIT 10");
                                            while ($category = $catStmt->fetch(PDO::FETCH_ASSOC)) {
                                                echo '<option value="' . htmlspecialchars($category['slug']) . '"' . 
                                                     (isset($_GET['category']) && $_GET['category'] == $category['slug'] ? ' selected' : '') . '>' . 
                                                     htmlspecialchars($category['name']) . '</option>';
                                            }
                                        } catch (Exception $e) {
                                            // Silent fail
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <input type="text" class="form-control search-input" 
                                   placeholder="Tìm kiếm sản phẩm..." 
                                   name="q" 
                                   value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>"
                                   autocomplete="off"
                                   id="searchInput">
                            <button class="btn search-btn" type="submit">
                                <i class="bx bx-search"></i>
                            </button>
                        </div>
                        <div class="search-suggestions" id="searchSuggestions"></div>
                    </form>
                    
                    <!-- Navigation Icons -->
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0 nav-icons">
                        <li class="nav-item d-none d-lg-block">
                            <a class="nav-link nav-icon" href="/views/user/pages/wishlist.php" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Sản phẩm yêu thích">
                                <div class="position-relative">
                                    <i class="bx bx-heart fs-5"></i>
                                    <?php if ($wishlistCount > 0): ?>
                                    <span class="position-absolute badge rounded-pill bg-danger wishlist-count">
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
                                    <span class="position-absolute badge rounded-pill bg-danger cart-count">
                                        <?php echo $cartCount; ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </li>
                        <li class="nav-item d-none d-lg-block dropdown ms-2">
                            <a class="nav-link nav-icon" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Tài khoản">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <?php
                                    // Lấy avatar từ database nếu chưa có trong session
                                    if ((!isset($_SESSION['user_avatar']) || empty($_SESSION['user_avatar'])) && isset($pdo)) {
                                        try {
                                            $avatarStmt = $pdo->prepare("SELECT avatar FROM Users WHERE user_id = ?");
                                            $avatarStmt->execute([$_SESSION['user_id']]);
                                            $avatarResult = $avatarStmt->fetch(PDO::FETCH_ASSOC);
                                            if ($avatarResult && !empty($avatarResult['avatar'])) {
                                                $_SESSION['user_avatar'] = $avatarResult['avatar'];
                                            }
                                        } catch (Exception $e) {
                                            // Silent fail
                                        }
                                    }
                                    
                                    $avatarUrl = isset($_SESSION['user_avatar']) && !empty($_SESSION['user_avatar']) 
                                        ? $_SESSION['user_avatar'] 
                                        : '/assets/img/logo.png';
                                    ?>
                                    <div class="user-icon">
                                        <img src="<?php echo $avatarUrl; ?>" alt="Avatar" class="w-100 h-100 user-avatar">
                                    </div>
                                <?php else: ?>
                                <i class="bx bx-user-circle fs-5"></i>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end animate slideIn user-dropdown" aria-labelledby="userDropdown">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <li>
                                        <div class="dropdown-item-text d-flex align-items-center p-3 border-bottom">
                                            <div class="flex-shrink-0">
                                                <img src="<?php echo $avatarUrl; ?>" 
                                                    class="user-avatar" width="45" height="45" alt="Avatar">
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
                                    
                                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item py-2 admin-link" href="/views/admin/pages/dashboard/index.php"><i class="bx bx-cube-alt me-2 text-warning"></i>Truy cập Admin</a></li>
                                    <?php endif; ?>
                                    
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item py-2" href="/views/user/pages/logout.php"><i class="bx bx-log-out me-2 text-danger"></i>Đăng xuất</a></li>
                                <?php else: ?>
                                    <div class="px-4 py-3">
                                        <h6 class="mb-1">Chào mừng đến với Foody</h6>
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

<style>
    /* Thanh tìm kiếm cải tiến */
    .search-form {
        position: relative;
        width: 100%;
        max-width: 600px;
    }
    
    .search-input-group {
        border-radius: 50px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        background-color: #fff;
        transition: all 0.3s ease;
    }
    
    .search-input-group:focus-within {
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .search-category-dropdown {
        width: auto;
        min-width: 120px;
        max-width: 150px;
        position: relative;
    }
    
    .search-category-dropdown::after {
        content: '';
        position: absolute;
        right: 0;
        top: 25%;
        height: 50%;
        width: 1px;
        background-color: #ddd;
    }
    
    .search-category-select {
        border: none;
        height: 100%;
        border-radius: 0;
        font-size: 0.85rem;
        box-shadow: none !important;
        background-color: #f8f9fa;
        color: #555;
        padding-left: 15px;
        cursor: pointer;
    }
    
    .search-category-select:focus {
        background-color: #f1f3f5;
    }
    
    .search-input {
        border: none;
        padding-left: 20px;
        font-size: 0.95rem;
        box-shadow: none !important;
        padding-top: 12px;
        padding-bottom: 12px;
        transition: background 0.3s;
    }
    
    .search-input:focus {
        background-color: #fff;
    }
    
    .search-btn {
        background: linear-gradient(45deg,rgb(255, 117, 158),rgb(255, 170, 195));
        color: white;
        border: none;
        border-radius: 0 50px 50px 0;
        padding: 0 25px;
        font-size: 1.1rem;
        transition: all 0.3s ease;
        
    }
    
    .search-btn:hover {
        background: linear-gradient(45deg,rgb(247, 32, 32),rgb(162, 4, 20));
        transform: translateX(2px);
    }
    
    .search-btn:active {
        transform: scale(0.98);
    }
    
    /* Gợi ý tìm kiếm */
    .search-suggestions {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background-color: #fff;
        border-radius: 0 0 15px 15px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        z-index: 1000;
        max-height: 0;
        overflow-y: hidden;
        transition: max-height 0.3s ease;
    }
    
    .search-suggestions.show {
        max-height: 350px;
        overflow-y: auto;
        padding: 10px 0;
        margin-top: 5px;
    }
    
    .suggestion-item {
        padding: 8px 20px;
        display: flex;
        align-items: center;
        cursor: pointer;
        transition: background 0.2s;
    }
    
    .suggestion-item:hover {
        background-color: #f8f9fa;
    }
    
    .suggestion-img {
        width: 40px;
        height: 40px;
        border-radius: 5px;
        object-fit: cover;
        margin-right: 15px;
        border: 1px solid #eee;
    }
    
    .suggestion-text {
        flex: 1;
    }
    
    .suggestion-name {
        font-size: 0.9rem;
        color: #333;
        margin-bottom: 2px;
    }
    
    .suggestion-category {
        font-size: 0.75rem;
        color: #6c757d;
    }
    
    .suggestion-price {
        font-weight: 600;
        color: #f44336;
        font-size: 0.9rem;
        white-space: nowrap;
        margin-left: 10px;
    }
    
    .search-empty, .search-loading {
        padding: 15px 20px;
        text-align: center;
        color: #6c757d;
    }
    
    .search-see-all {
        padding: 10px;
        text-align: center;
        border-top: 1px solid #eee;
    }
    
    .search-see-all a {
        color: #3f51b5;
        font-weight: 500;
        text-decoration: none;
        font-size: 0.9rem;
    }
    
    /* Responsive */
    @media (max-width: 767.98px) {
        .search-form {
            margin-bottom: 10px;
        }
        
        .search-input {
            padding-top: 10px;
            padding-bottom: 10px;
        }
        
        .search-btn {
            padding: 0 15px;
        }
    }
    
    /* Cải thiện hiển thị icon và badge số lượng */
    .nav-icons .nav-icon {
        position: relative;
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background-color: rgba(0, 0, 0, 0.03);
        transition: all 0.3s ease;
    }
    
    .nav-icons .nav-icon:hover {
        background-color: rgba(0, 0, 0, 0.05);
        transform: translateY(-2px);
    }
    
    .nav-icons .nav-icon i {
        font-size: 1.4rem;
        color: #444;
    }
    
    .nav-icons .nav-icon:hover i {
        color: var(--primary-color);
    }
    
    /* Phần badge hiển thị số lượng - Cải thiện */
    .badge.rounded-pill.bg-danger {
        position: absolute;
        top: -8px !important;
        right: -8px !important;
        min-width: 22px;
        height: 22px;
        font-size: 11px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #fff;
        box-shadow: 0 3px 6px rgba(0,0,0,0.2);
        z-index: 5;
        padding: 0.25rem 0.4rem;
        transform: none !important;
        transition: all 0.3s ease;
        animation: badgePulse 2s infinite;
    }
    
    @keyframes badgePulse {
        0% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.08);
        }
        100% {
            transform: scale(1);
        }
    }
    
    /* Cải thiện hiển thị avatar - Tăng kích thước */
    .user-icon {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        transition: all 0.3s ease;
        border: 2px solid rgba(0, 0, 0, 0.05);
        background-color: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .user-icon:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        border-color: var(--primary-color);
    }
    
    .user-avatar {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s;
    }
    
    /* Cải thiện avatar trong dropdown */
    .dropdown-item-text .user-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        border: 2px solid #fff;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .dropdown-menu.user-dropdown {
        padding: 0.75rem 0;
        border: none;
        border-radius: 12px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        margin-top: 12px;
    }
    
    /* Thêm mũi tên lên trên dropdown */
    .dropdown-menu.user-dropdown:before {
        content: '';
        position: absolute;
        top: -8px;
        right: 17px;
        width: 16px;
        height: 16px;
        background-color: #fff;
        transform: rotate(45deg);
        border-left: 1px solid rgba(0,0,0,0.05);
        border-top: 1px solid rgba(0,0,0,0.05);
    }
    
    /* Sửa lỗi overlay tooltip */
    .tooltip {
        z-index: 1060 !important;
    }
    
    /* Hiệu ứng khi hover vào icon */
    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(var(--primary-rgb), 0.4);
        }
        70% {
            box-shadow: 0 0 0 8px rgba(var(--primary-rgb), 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(var(--primary-rgb), 0);
        }
    }
    
    .nav-icons .nav-item:hover .nav-icon {
        animation: pulse 1.5s infinite;
    }
    
    /* Badge cho desktop */
    .wishlist-count, .cart-count {
        top: -8px !important;
        right: -8px !important;
        min-width: 22px;
        height: 22px;
    }
    
    /* Badge cho mobile */
    .wishlist-count-mobile, .cart-count-mobile {
        top: -8px !important;
        right: -8px !important;
        min-width: 20px;
        height: 20px;
        font-size: 10px;
    }
    
    /* Sửa mobile icons */
    .d-lg-none .nav-icon {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }
    
    /* Tạo hiệu ứng nổi bật cho dropdown item admin */
    .dropdown-item.admin-link {
        background-color: rgba(255, 193, 7, 0.05);
    }
    
    .dropdown-item.admin-link:hover {
        background-color: rgba(255, 193, 7, 0.1);
    }
    
    /* Logo hiện đại hơn */
    .brand-logo {
        display: flex;
        align-items: center;
        padding: 0;
        transition: all 0.3s ease;
    }
    
    .brand-logo:hover {
        transform: translateY(-2px);
    }
    
    .logo-container {
        display: flex;
        align-items: center;
    }
    
    .logo-image {
        position: relative;
        width: 42px;
        height: 42px;
        overflow: hidden;
        margin-right: 12px;
        border-radius: 12px;
        background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.2), rgba(var(--primary-rgb), 0.05));
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 3px 10px rgba(var(--primary-rgb), 0.15);
    }
    
    .logo-image img {
        max-width: 85%;
        max-height: 85%;
        object-fit: contain;
        transition: transform 0.4s;
    }
    
    .brand-logo:hover .logo-image img {
        transform: scale(1.1);
    }
    
    /* Hiệu ứng đổ bóng cho logo */
    .logo-image::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0));
        z-index: 2;
    }
    
    .logo-text {
        display: flex;
        flex-direction: column;
    }
    
    .logo-title {
        font-size: 1.3rem;
        font-weight: 700;
        color: #1a237e;
        background: linear-gradient(45deg, #1a237e, #3949ab);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        letter-spacing: -0.5px;
        line-height: 1.1;
    }
    
    .logo-tagline {
        font-size: 0.7rem;
        color: #666;
        letter-spacing: 1px;
        text-transform: uppercase;
        font-weight: 400;
        opacity: 0.8;
    }
    
    /* Responsive */
    @media (max-width: 767.98px) {
        .logo-image {
            width: 36px;
            height: 36px;
        }
        
        .logo-title {
            font-size: 1.1rem;
        }
        
        .logo-tagline {
            font-size: 0.6rem;
        }
    }
    
    @media (max-width: 374.98px) {
        .logo-tagline {
            display: none;
        }
    }
    
    /* Animation nền logo */
    @keyframes gradientShift {
        0% {
            background-position: 0% 50%;
        }
        50% {
            background-position: 100% 50%;
        }
        100% {
            background-position: 0% 50%;
        }
    }
    
    .logo-image {
        background-size: 200% 200%;
        animation: gradientShift 3s ease infinite;
    }
</style>

<script>
// Cập nhật số lượng sản phẩm trong giỏ hàng
function updateCartCount() {
    <?php if (isset($_SESSION['user_id'])): ?>
    fetch('/api/cart.php?count=true')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const cartCountElements = document.querySelectorAll('.cart-count, .cart-count-mobile');
                cartCountElements.forEach(element => {
                    if (element) {
                        element.textContent = data.total_quantity || 0;
                    
                        // Hiển thị hoặc ẩn badge dựa trên số lượng
                        if (data.total_quantity > 0) {
                            element.style.display = 'flex';
                        } else {
                            element.style.display = 'none';
                        }
                    }
                });
            }
        })
        .catch(error => console.error('Lỗi khi cập nhật số lượng giỏ hàng:', error));
    <?php endif; ?>
}

// Cập nhật số lượng wishlist
function updateWishlistCount() {
    <?php if (isset($_SESSION['user_id'])): ?>
    fetch('/api/wishlist.php?count=true')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const wishlistCountElements = document.querySelectorAll('.wishlist-count, .wishlist-count-mobile');
                wishlistCountElements.forEach(element => {
                    if (element) {
                        element.textContent = data.count || 0;
                    
                        // Hiển thị hoặc ẩn badge dựa trên số lượng
                        if (data.count > 0) {
                            element.style.display = 'flex';
                        } else {
                            element.style.display = 'none';
                        }
                    }
                });
            }
        })
        .catch(error => console.error('Lỗi khi cập nhật số lượng wishlist:', error));
    <?php endif; ?>
}

// Tìm kiếm gợi ý
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const searchSuggestions = document.getElementById('searchSuggestions');
    const searchForm = document.getElementById('searchForm');
    const categorySelect = document.querySelector('.search-category-select');
    
    let searchTimeout;
    
    if (searchInput) {
        // Hiện gợi ý khi focus vào ô tìm kiếm
        searchInput.addEventListener('focus', function() {
            if (this.value.length >= 2) {
                fetchSuggestions(this.value);
            }
        });
        
        // Tìm kiếm khi gõ
        searchInput.addEventListener('input', function() {
            if (this.value.length >= 2) {
                clearTimeout(searchTimeout);
                
                // Hiển thị đang tải
                searchSuggestions.classList.add('show');
                searchSuggestions.innerHTML = '<div class="search-loading"><i class="bx bx-loader-alt bx-spin mr-2"></i> Đang tìm kiếm...</div>';
                
                // Đợi người dùng ngừng gõ 300ms rồi mới tìm
                searchTimeout = setTimeout(() => {
                    fetchSuggestions(this.value);
                }, 300);
            } else {
                searchSuggestions.classList.remove('show');
            }
        });
        
        // Ẩn gợi ý khi click ra ngoài
        document.addEventListener('click', function(e) {
            if (!searchForm.contains(e.target)) {
                searchSuggestions.classList.remove('show');
            }
        });
    }
    
    // Hàm gọi API lấy gợi ý
    function fetchSuggestions(query) {
        const category = categorySelect ? categorySelect.value : '';
        
        fetch(`/api/search.php?q=${encodeURIComponent(query)}&category=${encodeURIComponent(category)}&limit=5`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.results) {
                    renderSuggestions(data.results, query);
                } else {
                    searchSuggestions.innerHTML = '<div class="search-empty">Không tìm thấy sản phẩm phù hợp</div>';
                }
            })
            .catch(error => {
                console.error('Error fetching suggestions:', error);
                searchSuggestions.innerHTML = '<div class="search-empty">Đã xảy ra lỗi khi tìm kiếm</div>';
            });
    }
    
    // Hàm hiển thị kết quả gợi ý
    function renderSuggestions(results, query) {
        if (results.length === 0) {
            searchSuggestions.innerHTML = '<div class="search-empty">Không tìm thấy sản phẩm phù hợp</div>';
            return;
        }
        
        let html = '';
        
        // Hiển thị kết quả
        results.forEach(item => {
            const price = item.sale_price && item.sale_price < item.price 
                ? `<span class="text-decoration-line-through me-1">${numberFormat(item.price)}₫</span> ${numberFormat(item.sale_price)}₫` 
                : `${numberFormat(item.price)}₫`;
                
            html += `
                <div class="suggestion-item" data-url="/views/user/pages/products.php?slug=${item.slug}">
                    <img src="${item.image || '/assets/img/no-image.jpg'}" alt="${item.name}" class="suggestion-img">
                    <div class="suggestion-text">
                        <div class="suggestion-name">${highlightText(item.name, query)}</div>
                        <div class="suggestion-category">${item.category_name || 'Sản phẩm'}</div>
                    </div>
                    <div class="suggestion-price">${price}</div>
                </div>
            `;
        });
        
        // Thêm nút "xem tất cả kết quả"
        html += `
            <div class="search-see-all">
                <a href="/views/user/pages/products.php?q=${encodeURIComponent(query)}${categorySelect && categorySelect.value ? '&category=' + encodeURIComponent(categorySelect.value) : ''}">
                    Xem tất cả kết quả <i class="bx bx-right-arrow-alt"></i>
                </a>
            </div>
        `;
        
        searchSuggestions.innerHTML = html;
        searchSuggestions.classList.add('show');
        
        // Thêm event click cho các gợi ý
        document.querySelectorAll('.suggestion-item').forEach(item => {
            item.addEventListener('click', function() {
                window.location.href = this.dataset.url;
            });
        });
    }
    
    // Định dạng số tiền
    function numberFormat(number) {
        return new Intl.NumberFormat('vi-VN').format(number);
    }
    
    // Tạo highlight cho từ khóa tìm kiếm
    function highlightText(text, query) {
        if (!query) return text;
        
        // Chuyển query thành mảng các từ, loại bỏ khoảng trắng thừa
        const words = query.split(' ').filter(word => word.trim() !== '');
        
        // Tạo regex từ mỗi từ trong query, escaping các ký tự đặc biệt
        const escapedWords = words.map(word => 
            word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
        );
        
        // Tạo pattern dạng: (word1|word2|...)
        const pattern = `(${escapedWords.join('|')})`;
        const regex = new RegExp(pattern, 'gi');
        
        // Thay thế mỗi match với span có class highlight
        return text.replace(regex, '<span class="text-primary fw-bold">$1</span>');
    }
    
    // Cập nhật giỏ hàng
    updateCartCount();
    updateWishlistCount();
    
    // Lắng nghe sự kiện cập nhật giỏ hàng và wishlist
    document.addEventListener('cart:updated', updateCartCount);
    document.addEventListener('wishlist:updated', updateWishlistCount);
});

document.addEventListener('DOMContentLoaded', function() {
    // Tính toán giá trị RGB từ màu primary để dùng cho animation
    const style = getComputedStyle(document.documentElement);
    const primaryColor = style.getPropertyValue('--primary-color') || '#1e88e5';
    
    // Chuyển đổi HEX sang RGB
    const getRgb = (hex) => {
        // Remove # if present
        hex = hex.replace('#', '').trim();
        
        // Convert 3-digit hex to 6-digits
        if (hex.length === 3) {
            hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
        }
        
        // Parse the hex values
        const r = parseInt(hex.substring(0, 2), 16);
        const g = parseInt(hex.substring(2, 4), 16);
        const b = parseInt(hex.substring(4, 6), 16);
        
        return `${r}, ${g}, ${b}`;
    };
    
    // Thêm biến --primary-rgb vào :root
    document.documentElement.style.setProperty('--primary-rgb', getRgb(primaryColor));
    
    // Khởi tạo tooltips
    const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    if (tooltips.length > 0) {
        [...tooltips].map(tooltip => new bootstrap.Tooltip(tooltip));
    }
});
</script> 