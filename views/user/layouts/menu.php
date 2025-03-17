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
                    
                    <?php
                    // Use the existing $pdo connection from the parent file
                    if (isset($pdo) && $pdo) {
                        try {
                            $stmt = $pdo->prepare("
                                SELECT c.category_id, c.name, c.slug, c.parent_id, COUNT(p.product_id) as product_count 
                                FROM Categories c
                                LEFT JOIN Products p ON p.category_id = c.category_id AND p.status = 'active'
                                WHERE c.status = 'active' AND c.parent_id IS NULL AND c.deleted_at IS NULL
                                GROUP BY c.category_id
                                ORDER BY c.position ASC, c.name ASC
                            ");
                            $stmt->execute();
                            $mainCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            foreach($mainCategories as $category) {
                                // Check for subcategories
                                $stmt = $pdo->prepare("
                                    SELECT c.category_id, c.name, c.slug, c.image_url,
                                           (SELECT COUNT(*) FROM Products WHERE category_id = c.category_id AND status = 'active') as product_count
                                    FROM Categories c
                                    WHERE c.parent_id = ? AND c.status = 'active' AND c.deleted_at IS NULL
                                    ORDER BY c.position ASC, c.name ASC
                                ");
                                $stmt->execute([$category['category_id']]);
                                $subCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                echo '<li class="mega-item ' . (count($subCategories) > 0 ? 'has-dropdown' : '') . '">';
                                echo '<a href="/views/user/pages/products.php?slug=' . htmlspecialchars($category['slug']) . '" class="mega-link">';
                                echo '<span>' . htmlspecialchars($category['name']) . '</span>';
                                
                                if(count($subCategories) > 0) {
                                    echo '<i class="bx bx-chevron-down dropdown-icon"></i>';
                                }
                                
                                echo '</a>';
                                
                                if(count($subCategories) > 0) {
                                    echo '<div class="mega-dropdown">';
                                    echo '<div class="mega-dropdown-inner">';
                                    
                                    // Featured items on the left
                                    echo '<div class="mega-featured">';
                                    echo '<h4>Danh mục ' . htmlspecialchars($category['name']) . '</h4>';
                                    echo '<p>' . count($subCategories) . ' danh mục con với ' . $category['product_count'] . ' sản phẩm</p>';
                                    echo '<a href="/views/user/pages/products.php?slug=' . htmlspecialchars($category['slug']) . '" class="btn btn-sm btn-gradient mt-2">Xem tất cả</a>';
                                    echo '</div>';
                                    
                                    // Subcategories on the right
                                    echo '<div class="mega-subcategories">';
                                    echo '<div class="row g-3">';
                                    
                                    foreach($subCategories as $subCategory) {
                                        echo '<div class="col-md-4">';
                                        echo '<a href="/views/user/pages/products.php?slug=' . htmlspecialchars($subCategory['slug']) . '" class="mega-subcat-item">';
                                        
                                        // Display image if available
                                        if(!empty($subCategory['image_url'])) {
                                            echo '<div class="mega-subcat-img">';
                                            echo '<img src="' . htmlspecialchars($subCategory['image_url']) . '" alt="' . htmlspecialchars($subCategory['name']) . '">';
                                            echo '</div>';
                                        } else {
                                            echo '<div class="mega-subcat-icon">';
                                            echo '<i class="bx bx-category"></i>';
                                            echo '</div>';
                                        }
                                        
                                        echo '<div class="mega-subcat-info">';
                                        echo '<h5>' . htmlspecialchars($subCategory['name']) . '</h5>';
                                        echo '<span>' . $subCategory['product_count'] . ' sản phẩm</span>';
                                        echo '</div>';
                                        
                                        echo '</a>';
                                        echo '</div>';
                                    }
                                    
                                    echo '</div>'; // End row
                                    echo '</div>'; // End mega-subcategories
                                    
                                    echo '</div>'; // End mega-dropdown-inner
                                    echo '</div>'; // End mega-dropdown
                                }
                                
                                echo '</li>';
                            }
                            
                            // Special categories with custom styles
                           
                            
                            echo '<li class="mega-item mega-item-sale">';
                            echo '<a href="/views/user/pages/products.php?filter=sale" class="mega-link"><i class="bx bx-purchase-tag"></i><span>Giảm giá</span></a>';
                            echo '</li>';
                            
                            echo '<li class="mega-item mega-item-new">';
                            echo '<a href="/views/user/pages/products.php?filter=new" class="mega-link"><i class="bx bx-gift"></i><span>Mới ra mắt</span></a>';
                            echo '</li>';
                            
                            echo '<li class="mega-item mega-item-blog">';
                            echo '<a href="/views/user/pages/articles.php" class="mega-link"><i class="bx bx-news"></i><span>Blog</span></a>';
                            echo '</li>';
                            
                        } catch(Exception $e) {
                            echo '<li class="mega-item"><a href="#" class="mega-link">Lỗi kết nối</a></li>';
                        }
                    } else {
                        echo '<li class="mega-item"><a href="#" class="mega-link">Kết nối cơ sở dữ liệu không khả dụng</a></li>';
                    }
                    ?>
                </ul>
            </nav>
        </div>

        <!-- Mobile Menu Toggle -->
        <div class="d-lg-none mobile-menu-bar">
            <button class="btn mobile-menu-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-controls="mobileMenu">
                <i class="bx bx-menu"></i> <span>Danh mục</span>
            </button>
            
            <div class="mobile-menu-actions">
                <a href="/search.php" class="mobile-action-btn">
                    <i class="bx bx-search"></i>
                </a>
                <a href="/views/user/pages/wishlist.php" class="mobile-action-btn">
                    <i class="bx bx-heart"></i>
                    <?php
                    $wishlistCount = 0;
                    if (isset($_SESSION['user_id']) && isset($pdo)) {
                        try {
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Wishlist WHERE user_id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                            $wishlistCount = $stmt->fetchColumn() ?: 0;
                        } catch (Exception $e) {
                            // Silent fail
                        }
                    }
                    
                    if ($wishlistCount > 0):
                    ?>
                    <span class="badge rounded-pill bg-danger"><?php echo $wishlistCount; ?></span>
                    <?php endif; ?>
                </a>
                <a href="/views/user/pages/cart.php" class="mobile-action-btn">
                    <i class="bx bx-cart"></i>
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
                    <span class="badge rounded-pill bg-danger cart-count"><?php echo $cartCount; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Mobile Menu Offcanvas -->
<div class="offcanvas offcanvas-start mobile-menu-offcanvas" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="mobileMenuLabel">
            <img src="/assets/img/logo.png" alt="WebSaler" height="30">
            <span class="ms-2 fw-bold">WebSaler</span>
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
            
            <?php
            if (isset($pdo) && $pdo) {
                try {
                    $stmt = $pdo->prepare("
                        SELECT c.category_id, c.name, c.slug, c.parent_id 
                        FROM Categories c
                        WHERE c.status = 'active' AND c.parent_id IS NULL AND c.deleted_at IS NULL
                        ORDER BY c.position ASC, c.name ASC
                    ");
                    $stmt->execute();
                    $mainCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach($mainCategories as $index => $category) {
                        // Check for subcategories
                        $stmt = $pdo->prepare("
                            SELECT category_id, name, slug 
                            FROM Categories 
                            WHERE parent_id = ? AND status = 'active' AND deleted_at IS NULL
                            ORDER BY position ASC, name ASC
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
                            echo '<div class="mobile-subcategories">';
                            foreach($subCategories as $subCategory) {
                                echo '<a href="/views/user/pages/products.php?slug=' . htmlspecialchars($subCategory['slug']) . '" class="mobile-subcategory-link">';
                                echo '<i class="bx bx-right-arrow-alt"></i>';
                                echo '<span>' . htmlspecialchars($subCategory['name']) . '</span>';
                                echo '</a>';
                            }
                            echo '</div>';
                            echo '</div>';
                        } else {
                            echo '<a href="/views/user/pages/products.php?slug=' . htmlspecialchars($category['slug']) . '" class="mobile-category-link">';
                            echo '<span>' . htmlspecialchars($category['name']) . '</span>';
                            echo '<i class="bx bx-right-arrow-alt"></i>';
                            echo '</a>';
                        }
                        
                        echo '</div>';
                    }
                    
                    // Special links
                    echo '<div class="mobile-special-links">';
                    echo '<a href="/views/user/pages/products.php" class="mobile-special-link">';
                    echo '<i class="bx bx-diamond"></i>';
                    echo '<span>Thương hiệu</span>';
                    echo '</a>';
                    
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
            } else {
                echo '<div class="p-3 text-danger">Kết nối cơ sở dữ liệu không khả dụng</div>';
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
                <p class="mb-1"><i class="bx bx-phone"></i> 0987 654 321</p>
                <p class="mb-0"><i class="bx bx-envelope"></i> contact@websaler.com</p>
            </div>
            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="mobile-menu-logout mt-3">
                <a href="/views/user/pages/logout.php" class="btn btn-outline-danger btn-sm w-100"><i class="bx bx-log-out me-1"></i> Đăng xuất</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div> 