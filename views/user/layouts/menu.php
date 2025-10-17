<!-- Mega Menu -->
<div class="mega-menu-wrapper">
    <div class="container">
        <!-- Desktop Menu -->
        <div class="d-none d-lg-block">
            <nav class="mega-nav">
                <ul class="mega-menu">
                    <li class="mega-item mega-item-home">
                        <a href="/" class="mega-link">
                            <i class="bx bx-home-alt"></i>
                            <span>Trang chủ</span>
                        </a>
                    </li>
                    
                    <!-- Tất cả danh mục linh kiện -->
                    <li class="mega-item has-dropdown">
                        <a href="/views/user/pages/products.php" class="mega-link">
                            <i class="bx bx-category"></i>
                            <span>Danh mục</span>
                            <i class="bx bx-chevron-down dropdown-icon"></i>
                        </a>
                        
                        <div class="mega-dropdown mega-dropdown-large">
                            <div class="mega-dropdown-inner">
                                <?php
                                // Kết nối đến cơ sở dữ liệu - giả sử $pdo đã được khởi tạo
                                if (isset($pdo) && $pdo) {
                                    try {
                                        // Lấy các danh mục chính (parent_id IS NULL)
                                        $stmt = $pdo->prepare("
                                            SELECT category_id, name, slug, image_url 
                                            FROM Categories 
                                            WHERE status = 'active' AND parent_id IS NULL AND deleted_at IS NULL 
                                            ORDER BY position ASC, name ASC
                                            LIMIT 16
                                        ");
                                        $stmt->execute();
                                        $mainCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        
                                        echo '<div class="compact-category-grid">';
                                        
                                        // Hiển thị từng danh mục với thiết kế tối giản
                                        foreach ($mainCategories as $category) {
                                            echo '<a href="/views/user/pages/products.php?category=' . htmlspecialchars($category['slug']) . '" class="compact-category-item">';
                                            
                                            // Hiển thị icon hoặc hình ảnh
                                            if (!empty($category['image_url'])) {
                                                echo '<div class="compact-category-icon has-image">';
                                                echo '<img src="' . htmlspecialchars($category['image_url']) . '" alt="' . htmlspecialchars($category['name']) . '" loading="lazy">';
                                                echo '</div>';
                                            } else {
                                                echo '<div class="compact-category-icon">';
                                                echo '<i class="bx bx-category-alt"></i>';
                                                echo '</div>';
                                            }
                                            
                                            echo '<span>' . htmlspecialchars($category['name']) . '</span>';
                                            echo '</a>';
                                        }
                                        
                                        echo '</div>';
                                        
                                        // Nút xem tất cả ở dưới cùng
                                        // echo '<div class="view-all-categories">';
                                        // echo '<a href="/views/user/pages/products.php" class="btn-view-all">Xem tất cả danh mục <i class="bx bx-right-arrow-alt"></i></a>';
                                        // echo '</div>';
                                        
                                    } catch (Exception $e) {
                                        echo '<div class="text-center py-4">Không thể tải danh mục. Vui lòng thử lại sau.</div>';
                                    }
                                } else {
                                    echo '<div class="text-center py-4">Không thể kết nối đến cơ sở dữ liệu.</div>';
                                }
                                ?>
                            </div>
                        </div>
                    </li>
                    
                   
                    
                    
                   
                            
                    <!-- Special links -->
                    <li class="mega-item mega-item-sale">
                        <a href="/views/user/pages/products.php?filter=sale" class="mega-link">
                            <i class="bx bx-purchase-tag"></i>
                            <span>Khuyến mãi</span>
                        </a>
                    </li>
                    
                    <li class="mega-item mega-item-new">
                        <a href="/views/user/pages/products.php?filter=new" class="mega-link">
                            <i class="bx bx-gift"></i>
                            <span>Mới nhất</span>
                        </a>
                    </li>
                    
                    <li class="mega-item mega-item-blog" style="display: none;">
                        <a href="/views/user/pages/articles.php" class="mega-link">
                            <i class="bx bx-news"></i>
                            <span>Tin tức</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>

       

<!-- Mobile Menu Offcanvas -->
<div class="offcanvas offcanvas-start mobile-menu-offcanvas" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="mobileMenuLabel">
            <img src="/assets/img/logo.png" alt="Wistron" height="30">
            <span class="ms-2 fw-bold">Wistron</span>
        </h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0">
        <!-- Mobile Search -->
        <div class="mobile-search p-3">
            <form action="/search.php" method="get">
                <div class="input-group">
                    <input type="text" class="form-control" placeholder="Tìm kiếm..." name="q">
                    <button class="btn btn-primary" type="submit">
                        <i class="bx bx-search"></i>
                    </button>
                </div>
            </form>
        </div>
        
        <!-- User Quick Access -->
        <div class="mobile-user-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="/views/user/pages/profile.php" class="mobile-user-btn">
                    <i class="bx bx-user"></i>
                    <span>Tài khoản</span>
                </a>
                <a href="/views/user/pages/orders.php" class="mobile-user-btn">
                    <i class="bx bx-package"></i>
                    <span>Đơn hàng</span>
                </a>
                <a href="/views/user/pages/wishlist.php" class="mobile-user-btn">
                    <i class="bx bx-heart"></i>
                    <span>Yêu thích</span>
                </a>
                <a href="/views/user/pages/cart.php" class="mobile-user-btn">
                    <i class="bx bx-cart"></i>
                    <span>Giỏ hàng</span>
                </a>
            <?php else: ?>
                <a href="/views/user/pages/login.php" class="mobile-user-btn mobile-user-btn-auth">
                    <i class="bx bx-log-in"></i>
                    <span>Đăng nhập</span>
                </a>
                <a href="/views/user/pages/register.php" class="mobile-user-btn mobile-user-btn-auth">
                    <i class="bx bx-user-plus"></i>
                    <span>Đăng ký</span>
                </a>
            <?php endif; ?>
        </div>
        
        <!-- Mobile Categories -->
        <div class="accordion mobile-categories" id="mobileCategoriesAccordion">
            <!-- Home link -->
            <div class="mobile-category-item">
                <a href="/" class="mobile-category-link">
                    <i class="bx bx-home-alt"></i>
                    <span>Trang chủ</span>
                </a>
            </div>
            
            <!-- All Categories -->
            <div class="mobile-category-item">
                <div class="mobile-category-header" id="headingAllCategories">
                    <button class="mobile-category-btn collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAllCategories" aria-expanded="false" aria-controls="collapseAllCategories">
                        <i class="bx bx-grid-alt me-2"></i>
                        <span>Tất cả danh mục</span>
                        <i class="bx bx-chevron-down"></i>
                    </button>
                </div>
                
                <div id="collapseAllCategories" class="collapse" aria-labelledby="headingAllCategories" data-bs-parent="#mobileCategoriesAccordion">
                    <div class="mobile-subcategories">
                        <?php
                        if (isset($pdo) && $pdo) {
                            try {
                                $stmt = $pdo->prepare("
                                    SELECT c.category_id, c.name, c.slug, c.image_url
                                    FROM Categories c
                                    WHERE c.status = 'active' AND c.parent_id IS NULL AND c.deleted_at IS NULL
                                    ORDER BY c.position ASC, c.name ASC
                                    LIMIT 16
                                ");
                                $stmt->execute();
                                $mobileCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                echo '<div class="mobile-categories-grid">';
                                foreach($mobileCategories as $category) {
                                    echo '<a href="/views/user/pages/products.php?category=' . htmlspecialchars($category['slug']) . '" 
                                            class="mobile-category-card">';
                                    
                                    echo '<div class="mobile-category-icon">';
                                    if (!empty($category['image_url'])) {
                                        echo '<img src="' . htmlspecialchars($category['image_url']) . '" 
                                                  alt="' . htmlspecialchars($category['name']) . '" 
                                                  loading="lazy">';
                                    } else {
                                        echo '<i class="bx bx-category-alt"></i>';
                                    }
                                    echo '</div>';
                                    
                                    echo '<span class="mobile-category-name">' . htmlspecialchars($category['name']) . '</span>';
                                    echo '</a>';
                                }
                                echo '</div>';
                                
                                // Nút xem tất cả ở dưới
                                echo '<div class="text-center mt-2 mb-3">';
                                echo '<a href="/views/user/pages/products.php" class="btn btn-sm btn-light w-75">Xem tất cả <i class="bx bx-right-arrow-alt"></i></a>';
                                echo '</div>';
                                
                            } catch(Exception $e) {
                                echo '<div class="p-3 text-danger">Lỗi kết nối danh mục</div>';
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <!-- Featured Categories -->
            <?php
            if (isset($pdo) && $pdo) {
                try {
                    $stmt = $pdo->prepare("
                        SELECT c.category_id, c.name, c.slug 
                        FROM Categories c
                        WHERE c.status = 'active' AND c.parent_id IS NULL AND c.is_featured = 1 AND c.deleted_at IS NULL
                        ORDER BY c.position ASC, c.name ASC
                        LIMIT 5
                    ");
                    $stmt->execute();
                    $featuredCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach($featuredCategories as $index => $category) {
                        // Check for subcategories
                        $stmt = $pdo->prepare("
                            SELECT category_id, name, slug 
                            FROM Categories 
                            WHERE parent_id = ? AND status = 'active' AND deleted_at IS NULL
                            ORDER BY position ASC, name ASC
                            LIMIT
                            10
                        ");
                        $stmt->execute([$category['category_id']]);
                        $subCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        echo '<div class="mobile-category-item">';
                        
                        if (count($subCategories) > 0) {
                            echo '<div class="mobile-category-header" id="heading' . $index . '">';
                            echo '<button class="mobile-category-btn collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse' . $index . '" aria-expanded="false" aria-controls="collapse' . $index . '">';
                            echo '<span>' . htmlspecialchars($category['name']) . '</span>';
                            echo '<i class="bx bx-chevron-down"></i>';
                            echo '</button>';
                            echo '</div>';
                            
                            echo '<div id="collapse' . $index . '" class="collapse" aria-labelledby="heading' . $index . '" data-bs-parent="#mobileCategoriesAccordion">';
                            echo '<div class="mobile-subcategories-grid">';
                            foreach($subCategories as $subCategory) {
                                echo '<a href="/views/user/pages/products.php?category=' . htmlspecialchars($subCategory['slug']) . '">';
                                echo htmlspecialchars($subCategory['name']);
                                echo '</a>';
                            }
                            echo '</div>';
                            echo '</div>';
                        } else {
                            echo '<a href="/views/user/pages/products.php?category=' . htmlspecialchars($category['slug']) . '" class="mobile-category-link">';
                            echo '<span>' . htmlspecialchars($category['name']) . '</span>';
                            echo '<i class="bx bx-right-arrow-alt"></i>';
                            echo '</a>';
                        }
                        
                        echo '</div>';
                    }
                    
                    // Special links
                    echo '<div class="mobile-special-links">';
                    echo '<a href="/views/user/pages/products.php?filter=sale" class="mobile-special-link mobile-special-link-sale">';
                    echo '<i class="bx bx-purchase-tag"></i>';
                    echo '<span>Giảm giá</span>';
                    echo '</a>';
                    
                    echo '<a href="/views/user/pages/products.php?filter=new" class="mobile-special-link mobile-special-link-new">';
                    echo '<i class="bx bx-gift"></i>';
                    echo '<span>Mới ra mắt</span>';
                    echo '</a>';
                    
                    echo '<a href="/views/user/pages/articles.php" class="mobile-special-link">';
                    echo '<i class="bx bx-news"></i>';
                    echo '<span>Blog</span>';
                    echo '</a>';
                    echo '</div>';
                    
                } catch(Exception $e) {
                    echo '<div class="p-3 text-danger">Lỗi kết nối cơ sở dữ liệu</div>';
                }
            }
            ?>
        </div>
        
        <!-- Footer links -->
        <div class="mobile-menu-footer">
            <div class="mobile-menu-social">
                <a href="#" class="mobile-social-link"><i class="bx bxl-facebook"></i></a>
                <a href="#" class="mobile-social-link"><i class="bx bxl-instagram"></i></a>
                <a href="#" class="mobile-social-link"><i class="bx bxl-tiktok"></i></a>
                <a href="#" class="mobile-social-link"><i class="bx bxl-youtube"></i></a>
            </div>
            <div class="mobile-menu-contact">
                <p class="mb-1"><i class="bx bx-phone"></i> 0878836354</p>
                <p class="mb-0"><i class="bx bx-envelope"></i> convitcon12345678@gmail.com</p>
            </div>
            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="mobile-menu-logout mt-3">
                <a href="/views/user/pages/logout.php" class="btn btn-outline-danger btn-sm w-100"><i class="bx bx-log-out me-1"></i> Đăng xuất</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div> 

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tạo hiệu ứng hover cho các danh mục
    const categoryCards = document.querySelectorAll('.category-card');
    categoryCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.borderColor = 'rgba(var(--primary-rgb), 0.3)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.borderColor = 'rgba(0,0,0,0.03)';
        });
    });
    
    // Xử lý lỗi tải hình ảnh
    const categoryImages = document.querySelectorAll('.category-img img, .mobile-category-icon img');
    categoryImages.forEach(img => {
        img.addEventListener('error', function() {
            // Nếu hình ảnh không tải được, thay thế bằng icon
            const categoryIcon = document.createElement('div');
            categoryIcon.className = this.parentElement.classList.contains('mobile-category-icon') ? 
                                    'category-icon mobile-fallback' : 'category-icon';
            categoryIcon.innerHTML = '<i class="bx bx-category-alt"></i>';
            
            this.parentElement.replaceChild(categoryIcon, this);
        });
        
        // Thêm hiệu ứng fade-in khi hình ảnh đã tải xong
        img.style.opacity = '0';
        img.addEventListener('load', function() {
            // Hiệu ứng fade-in
            let opacity = 0;
            const fadeIn = setInterval(() => {
                if (opacity >= 1) {
                    clearInterval(fadeIn);
                }
                img.style.opacity = opacity;
                opacity += 0.1;
            }, 20);
        });
    });
    
    // Tính toán màu RGB từ CSS var
    function getRgbFromVar(varName) {
        const color = getComputedStyle(document.documentElement).getPropertyValue(varName);
        if (!color) return '0, 0, 0';
        
        // Remove whitespace and # if present
        const cleanColor = color.trim().replace('#', '');
        
        // Check if it's a 3 or 6 digit hex
        let r, g, b;
        if (cleanColor.length === 3) {
            r = parseInt(cleanColor[0] + cleanColor[0], 16);
            g = parseInt(cleanColor[1] + cleanColor[1], 16);
            b = parseInt(cleanColor[2] + cleanColor[2], 16);
        } else {
            r = parseInt(cleanColor.substr(0, 2), 16);
            g = parseInt(cleanColor.substr(2, 2), 16);
            b = parseInt(cleanColor.substr(4, 2), 16);
        }
        
        return `${r}, ${g}, ${b}`;
    }
    
    // Set the RGB variables
    const primaryRgb = getRgbFromVar('--primary-color');
    document.documentElement.style.setProperty('--primary-rgb', primaryRgb);
});
</script> 

<style>
    /* Cải thiện Mega Menu */
    .mega-menu-wrapper {
        background-color: #f8f9fa;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        box-shadow: 0 2px 10px rgba(0,0,0,0.03);
    }
    
    .mega-menu {
        display: flex;
        list-style: none;
        margin: 0;
        padding: 0;
        position: relative;
    }
    
    .mega-item {
        position: relative;
    }
    
    .mega-link {
        padding: 0.75rem 1rem;
        display: flex;
        align-items: center;
        color: #444;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
        white-space: nowrap;
        position: relative;
    }
    
    .mega-link:hover {
        color: var(--primary-color);
    }
    
    .mega-link i {
        margin-right: 6px;
        font-size: 1.1rem;
    }
    
    .dropdown-icon {
        margin-left: 5px;
        font-size: 0.9rem;
        transition: transform 0.3s;
    }
    
    .mega-item:hover .dropdown-icon {
        transform: rotate(-180deg);
    }
    
    /* Cải thiện dropdown */
    .mega-dropdown, .mega-dropdown-large {
        position: absolute;
        top: 100%;
        left: 0;
        background: #fff;
        border-radius: 0 0 10px 10px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.08);
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        transform: translateY(10px);
        z-index: 1000;
        min-width: 240px;
        border-top: 3px solid var(--primary-color);
    }
    
    .mega-dropdown-large {
        width: 740px;
        left: 50%;
        transform: translateX(-50%) translateY(10px);
        padding: 5px;
    }
    
    .mega-item:hover .mega-dropdown,
    .mega-item:hover .mega-dropdown-large {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }
    
    .mega-dropdown-inner {
        padding: 20px 10px;
    }
    
    /* Cải thiện danh mục tổng */
    .mega-featured {
        width: 180px;
        padding-right: 20px;
        border-right: 1px solid rgba(0,0,0,0.05);
    }
    
    .mega-featured h4 {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #333;
    }
    
    .mega-featured p {
        font-size: 0.85rem;
        color: #666;
        margin-bottom: 1rem;
    }
    
    .mega-categories-grid {
        width: 650px;
        padding-left: 20px;
    }
    
    /* Card danh mục cải tiến */
    .category-card {
        background-color: #fff;
        border-radius: 10px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.04);
        height: 100%;
        position: relative;
        transition: all 0.3s ease;
        overflow: hidden;
        padding: 16px;
        border: 1px solid rgba(0,0,0,0.03);
    }
    
    .category-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        border-color: rgba(var(--primary-rgb), 0.2);
    }
    
    /* Cải thiện kích thước và hiển thị hình ảnh danh mục */
    .category-img {
        width: 56px;
        height: 56px;
        border-radius: 10px;
        background-color: #f8f9fa;
        margin-bottom: 12px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(0,0,0,0.05);
        position: relative;
    }
    
    .category-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 8px;
        transition: transform 0.3s ease;
    }
    
    .category-card:hover .category-img img {
        transform: scale(1.08);
    }
    
    /* Overlay cho hình ảnh khi hover */
    .category-img::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(var(--primary-rgb), 0.05);
        opacity: 0;
        transition: opacity 0.3s;
        border-radius: 8px;
    }
    
    .category-card:hover .category-img::after {
        opacity: 1;
    }
    
    .category-icon {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: var(--primary-color);
    }
    
    .category-info h5 {
        font-size: 0.95rem;
        margin-bottom: 10px;
        font-weight: 600;
        color: #333;
        position: relative;
        padding-bottom: 8px;
    }
    
    .category-info h5:after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 30px;
        height: 2px;
        background-color: var(--primary-color);
        opacity: 0.7;
    }
    
    .category-subs {
        list-style: none;
        padding: 0;
        margin: 0;
        font-size: 0.82rem;
    }
    
    .category-subs li {
        margin-bottom: 5px;
    }
    
    .category-subs li a {
        color: #555;
        text-decoration: none;
        transition: all 0.2s;
        position: relative;
        padding-left: 12px;
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .category-subs li a:before {
        content: "";
        width: 4px;
        height: 4px;
        background-color: var(--primary-color);
        border-radius: 50%;
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        opacity: 0.5;
    }
    
    .category-subs li a:hover {
        color: var(--primary-color);
        padding-left: 15px;
    }
    
    .category-subs li a:hover:before {
        opacity: 1;
    }
    
    .category-subs li.more-link {
        margin-top: 8px;
    }
    
    .category-subs li.more-link a {
        color: var(--primary-color);
        font-weight: 500;
        font-size: 0.8rem;
        padding-left: 0;
    }
    
    .category-subs li.more-link a:before {
        display: none;
    }
    
    .category-subs li.more-link a i {
        font-size: 0.7rem;
        transition: transform 0.2s;
    }
    
    .category-subs li.more-link a:hover i {
        transform: translateX(3px);
    }
    
    .category-count {
        font-size: 0.8rem;
        color: #888;
        display: block;
        margin-top: 5px;
    }
    
    .category-link {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1;
    }
    
    .category-subs li a {
        position: relative;
        z-index: 2;
    }
    
    /* Danh mục đặc biệt */
    .mega-item-sale .mega-link {
        /* color:rgb(13, 13, 13); */
    }
    
    .mega-item-new .mega-link {
        /* color: #4caf50; */
    }
    
    .mega-item-blog .mega-link {
        /* color: #ff9800; */
    }
    
    /* Danh mục con trong dropdown */
    .mega-subcategories {
        flex: 1;
    }
    
    .mega-subcat-item {
        display: flex;
        padding: 10px;
        margin-bottom: 10px;
        background-color: #f9f9f9;
        border-radius: 8px;
        text-decoration: none;
        color: #333;
        transition: all 0.2s;
    }
    
    .mega-subcat-item:hover {
        background-color: #f0f0f0;
        transform: translateY(-2px);
    }
    
    .mega-subcat-img, .mega-subcat-icon {
        width: 40px;
        height: 40px;
        border-radius: 6px;
        overflow: hidden;
        margin-right: 12px;
        flex-shrink: 0;
    }
    
    .mega-subcat-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .mega-subcat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: rgba(0,0,0,0.03);
        color: var(--primary-color);
        font-size: 18px;
    }
    
    .mega-subcat-info {
        flex: 1;
    }
    
    .mega-subcat-info h5 {
        font-size: 0.9rem;
        margin: 0 0 3px 0;
        font-weight: 500;
    }
    
    .mega-subcat-info span {
        font-size: 0.75rem;
        color: #666;
    }
    
    /* Nút gradient */
    .btn-gradient {
        background: linear-gradient(45deg, var(--primary-color), var(--primary-light));
        border: none;
        color: white;
        transition: all 0.3s;
    }
    
    .btn-gradient:hover {
        background: linear-gradient(45deg, var(--primary-dark), var(--primary-color));
        transform: translateY(-1px);
        color: white;
    }
    
    /* Mobile */
    .mobile-categories-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        padding: 12px;
    }
    
    .mobile-category-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 10px 5px;
        background-color: #f9f9f9;
        border-radius: 8px;
        text-decoration: none;
        color: #333;
        box-shadow: none;
    }
    
    .mobile-category-card:hover {
        background-color: #f0f0f0;
    }
    
    /* Mobile category icon improvements */
    .mobile-category-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        margin-bottom: 6px;
        margin-right: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: rgba(var(--primary-rgb), 0.1);
        overflow: hidden;
    }
    
    .mobile-category-icon i {
        font-size: 18px;
        color: var(--primary-color);
    }
    
    .mobile-category-icon img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .mobile-category-name {
        font-size: 0.7rem;
        text-align: center;
        font-weight: 500;
        margin-top: 2px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 100%;
    }
    
    @media (max-width: 374.98px) {
        .mobile-categories-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    
    /* Thiết kế danh mục gọn gàng */
    .compact-category-grid {
        display: grid;
        grid-template-columns: repeat(8, 1fr);
        gap: 5px;
        width: 100%;
    }
    
    .compact-category-item {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 12px 5px;
        border-radius: 8px;
        background-color: #fff;
        text-decoration: none;
        color: #333;
        transition: all 0.2s ease;
        text-align: center;
    }
    
    .compact-category-item:hover {
        background-color: rgba(var(--primary-rgb), 0.05);
        transform: translateY(-3px);
        color: var(--primary-color);
    }
    
    .compact-category-icon {
        width: 40px;
        height: 40px;
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 8px;
        border-radius: 50%;
        background-color: rgba(var(--primary-rgb), 0.08);
        color: var(--primary-color);
        transition: all 0.3s;
    }
    
    .compact-category-icon.has-image {
        overflow: hidden;
        background-color: #f5f5f5;
        border: 1px solid rgba(0,0,0,0.05);
    }
    
    .compact-category-icon i {
        font-size: 20px;
    }
    
    .compact-category-icon img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s;
    }
    
    .compact-category-item:hover .compact-category-icon {
        box-shadow: 0 4px 10px rgba(var(--primary-rgb), 0.15);
        transform: scale(1.05);
    }
    
    .compact-category-item:hover .compact-category-icon img {
        transform: scale(1.15);
    }
    
    .compact-category-item span {
        font-size: 0.7rem;
        font-weight: 500;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        line-height: 1.2;
        margin-top: 2px;
    }
    
    .view-all-categories {
        text-align: center;
        margin-top: 15px;
        padding-top: 10px;
        border-top: 1px solid rgba(0,0,0,0.05);
    }
    
    .btn-view-all {
        display: inline-flex;
        align-items: center;
        font-size: 0.85rem;
        color: var(--primary-color);
        font-weight: 500;
        text-decoration: none;
        padding: 5px 12px;
        border-radius: 20px;
        background-color: rgba(var(--primary-rgb), 0.08);
        transition: all 0.2s;
    }
    
    .btn-view-all i {
        font-size: 0.75rem;
        margin-left: 5px;
        transition: transform 0.2s;
    }
    
    .btn-view-all:hover {
        background-color: rgba(var(--primary-rgb), 0.12);
    }
    
    .btn-view-all:hover i {
        transform: translateX(3px);
    }
    
    /* Responsive adjustment */
    @media (max-width: 1199.98px) {
        .compact-category-grid {
            grid-template-columns: repeat(6, 1fr);
        }
    }
    
    @media (max-width: 991.98px) {
        .mega-dropdown-large {
            width: 600px;
        }
        
        .compact-category-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    
    /* Thiết kế mobile menu gọn hơn */
    .mobile-categories-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        padding: 12px;
    }
    
    .mobile-category-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 10px 5px;
        background-color: #f9f9f9;
        border-radius: 8px;
        text-decoration: none;
        color: #333;
        box-shadow: none;
    }
    
    .mobile-category-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        margin-bottom: 6px;
        margin-right: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: rgba(var(--primary-rgb), 0.1);
        overflow: hidden;
    }
    
    .mobile-category-icon i {
        font-size: 18px;
        color: var(--primary-color);
    }
    
    .mobile-category-icon img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .mobile-category-name {
        font-size: 0.7rem;
        text-align: center;
        font-weight: 500;
        margin-top: 2px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 100%;
    }
    
    @media (max-width: 374.98px) {
        .mobile-categories-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
</style> 