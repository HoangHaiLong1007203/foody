<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Xử lý đăng xuất
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    // Hủy tất cả các biến session
    $_SESSION = array();
    
    // Xóa cookie session nếu có
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Hủy phiên
    session_destroy();
    
    // Chuyển hướng về trang chủ
    header("Location: /index.php?logged_out=true");
    exit;
}

try {
    $pdo = require_once __DIR__ . '/config/database.php';
} catch(Exception $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = "WebSaler - Mua sắm trực tuyến";
$pageJS = "/assets/js/pages/home.js";

// Load header
include_once __DIR__ . '/views/user/layouts/header.php';

// Load navbar
include_once __DIR__ . '/views/user/layouts/navbar.php';

// Load menu danh mục
include_once __DIR__ . '/views/user/layouts/menu.php';


?>

<!-- Nội dung trang chủ -->
<main class="home-page">
    <!-- Banner chính -->
    <section class="hero-section">
        <div class="container-fluid p-0">
            <div class="swiper hero-slider">
                <div class="swiper-wrapper">
                    <div class="swiper-slide">
                        <div class="hero-slide" style="background-image: url('/assets/img/banners/hero-1.jpg');">
                            <div class="container">
                                <div class="hero-content" data-aos="fade-right">
                                    <h1 class="hero-title animate__animated animate__fadeInDown">Bộ sưu tập mới 2023</h1>
                                    <p class="hero-subtitle animate__animated animate__fadeInUp animate__delay-1s">Khám phá các sản phẩm mới nhất với giá ưu đãi</p>
                                    <a href="/views/user/pages/products.php?filter=new" class="btn btn-primary btn-lg animate__animated animate__fadeInUp animate__delay-2s">Mua ngay</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="hero-slide" style="background-image: url('/assets/img/banners/hero-2.jpg');">
                            <div class="container">
                                <div class="hero-content" data-aos="fade-right">
                                    <h1 class="hero-title animate__animated animate__fadeInDown">Giảm giá lên đến 50%</h1>
                                    <p class="hero-subtitle animate__animated animate__fadeInUp animate__delay-1s">Ưu đãi đặc biệt cho thành viên mới</p>
                                    <a href="/views/user/pages/products.php?filter=sale" class="btn btn-danger btn-lg animate__animated animate__fadeInUp animate__delay-2s">Xem ngay</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="swiper-pagination"></div>
                <div class="swiper-button-next"></div>
                <div class="swiper-button-prev"></div>
            </div>
        </div>
    </section>

    <!-- Danh mục nổi bật -->
    <section class="featured-categories py-5">
        <div class="container">
            <div class="section-heading text-center mb-4" data-aos="fade-up">
                <h2 class="section-title">Danh Mục Nổi Bật</h2>
                <p class="section-subtitle">Khám phá bộ sưu tập đa dạng sản phẩm của chúng tôi</p>
            </div>
            
            <div class="row g-4">
                <?php
                // Query danh mục nổi bật từ bảng Categories
                try {
                    $stmt = $pdo->prepare("
                        SELECT category_id, name, slug, image_url 
                        FROM Categories 
                        WHERE status = 'active' AND is_featured = 1 AND deleted_at IS NULL
                        ORDER BY position ASC
                        LIMIT 6
                    ");
                    $stmt->execute();
                    $featuredCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($featuredCategories as $index => $category) {
                        echo '<div class="col-6 col-md-4 col-lg-2" data-aos="fade-up" data-aos-delay="' . ($index * 100) . '">';
                        echo '<a href="/category.php?slug=' . htmlspecialchars($category['slug']) . '" class="category-card">';
                        echo '<div class="category-img">';
                        if (!empty($category['image_url'])) {
                            echo '<img src="' . htmlspecialchars($category['image_url']) . '" alt="' . htmlspecialchars($category['name']) . '" class="img-fluid">';
                        } else {
                            echo '<div class="no-image"><i class="bx bx-shopping-bag"></i></div>';
                        }
                        echo '</div>';
                        echo '<h3 class="category-name">' . htmlspecialchars($category['name']) . '</h3>';
                        echo '</a>';
                        echo '</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="col-12 text-center">Không thể tải danh mục</div>';
                }
                ?>
            </div>
        </div>
    </section>

    <!-- Sản phẩm nổi bật -->
    <section class="featured-products py-5 bg-light">
        <div class="container">
            <div class="section-heading text-center mb-4" data-aos="fade-up">
                <h2 class="section-title">Sản Phẩm Nổi Bật</h2>
                <p class="section-subtitle">Những sản phẩm bán chạy nhất của chúng tôi</p>
            </div>
            
            <div class="row g-4">
                <?php
                // Query sản phẩm nổi bật từ bảng Products
                try {
                    $stmt = $pdo->prepare("
                        SELECT p.product_id, p.name, p.slug, p.price, p.sale_price, 
                               p.sale_start_date, p.sale_end_date, p.is_new,
                               b.name as brand_name, b.slug as brand_slug,
                               pi.image_url as primary_image
                        FROM Products p
                        LEFT JOIN Brands b ON p.brand_id = b.brand_id
                        LEFT JOIN Product_Images pi ON p.product_id = pi.product_id AND pi.is_primary = 1
                        WHERE p.status = 'active' AND p.is_featured = 1
                        ORDER BY p.created_at DESC
                        LIMIT 8
                    ");
                    $stmt->execute();
                    $featuredProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($featuredProducts as $index => $product) {
                        // Kiểm tra xem sản phẩm có đang trong thời gian giảm giá không
                        $now = time();
                        $saleActive = false;
                        
                        if (!empty($product['sale_price']) && 
                            (!empty($product['sale_start_date']) && !empty($product['sale_end_date']))) {
                            $saleStartDate = strtotime($product['sale_start_date']);
                            $saleEndDate = strtotime($product['sale_end_date']);
                            
                            if ($now >= $saleStartDate && $now <= $saleEndDate) {
                                $saleActive = true;
                            }
                        }
                        
                        // Tính phần trăm giảm giá nếu có
                        $discountPercent = 0;
                        if ($saleActive && $product['sale_price'] < $product['price']) {
                            $discountPercent = round(($product['price'] - $product['sale_price']) / $product['price'] * 100);
                        }
                        
                        echo '<div class="col-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="' . ($index * 50) . '">';
                        echo '<div class="product-card">';
                        
                        // Ảnh sản phẩm
                        echo '<div class="product-img">';
                        echo '<a href="/product.php?slug=' . htmlspecialchars($product['slug']) . '">';
                        if (!empty($product['primary_image'])) {
                            echo '<img src="' . htmlspecialchars($product['primary_image']) . '" alt="' . htmlspecialchars($product['name']) . '" class="img-fluid">';
                        } else {
                            echo '<div class="no-image"><i class="bx bx-package"></i></div>';
                        }
                        echo '</a>';
                        
                        // Badge sản phẩm mới
                        if ($product['is_new']) {
                            echo '<span class="product-badge bg-success">Mới</span>';
                        }
                        
                        // Badge giảm giá nếu có
                        if ($saleActive && $discountPercent > 0) {
                            echo '<span class="product-badge bg-danger" style="' . ($product['is_new'] ? 'top: 40px;' : '') . '">-' . $discountPercent . '%</span>';
                        }
                        
                        // Buttons: wishlist, quick view, add to cart
                        echo '<div class="product-buttons">';
                        echo '<button class="btn btn-icon btn-sm btn-light add-to-wishlist" data-product-id="' . $product['product_id'] . '"><i class="bx bx-heart"></i></button>';
                        echo '<button class="btn btn-icon btn-sm btn-light quick-view" data-product-id="' . $product['product_id'] . '"><i class="bx bx-search"></i></button>';
                        echo '<button class="btn btn-icon btn-sm btn-primary add-to-cart" data-product-id="' . $product['product_id'] . '"><i class="bx bx-cart"></i></button>';
                        echo '</div>';
                        echo '</div>';
                        
                        // Thông tin sản phẩm
                        echo '<div class="product-info p-3">';
                        if (!empty($product['brand_name'])) {
                            echo '<div class="product-brand"><a href="/brand.php?slug=' . htmlspecialchars($product['brand_slug']) . '">' . htmlspecialchars($product['brand_name']) . '</a></div>';
                        }
                        echo '<h3 class="product-name"><a href="/product.php?slug=' . htmlspecialchars($product['slug']) . '">' . htmlspecialchars($product['name']) . '</a></h3>';
                        
                        // Giá
                        echo '<div class="product-price">';
                        if ($saleActive) {
                            echo '<span class="old-price">' . number_format($product['price'], 0, ',', '.') . '₫</span>';
                            echo '<span class="current-price">' . number_format($product['sale_price'], 0, ',', '.') . '₫</span>';
                        } else {
                            echo '<span class="current-price">' . number_format($product['price'], 0, ',', '.') . '₫</span>';
                        }
                        echo '</div>';
                        echo '</div>';
                        
                        echo '</div>';
                        echo '</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="col-12 text-center">Không thể tải sản phẩm</div>';
                }
                ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up">
                <a href="/views/user/pages/products.php" class="btn btn-outline-primary btn-hover-fill">Xem tất cả sản phẩm</a>
            </div>
        </div>
    </section>

    <!-- Banner quảng cáo -->
    <section class="promo-banner py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-md-6" data-aos="fade-right">
                    <div class="promo-item" style="background-image: url('/assets/img/banners/promo-1.jpg');">
                        <div class="promo-content">
                            <h3 class="promo-title">Điện thoại</h3>
                            <p class="promo-text">Mẫu mới nhất 2023</p>
                            <a href="/category.php?slug=dien-thoai" class="btn btn-outline-light btn-hover-white">Mua sắm ngay</a>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6" data-aos="fade-left">
                    <div class="promo-item" style="background-image: url('/assets/img/banners/promo-2.jpg');">
                        <div class="promo-content">
                            <h3 class="promo-title">Laptop</h3>
                            <p class="promo-text">Sản phẩm mới nhất</p>
                            <a href="/category.php?slug=laptop" class="btn btn-outline-light btn-hover-white">Mua sắm ngay</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Sản phẩm mới -->
    <section class="new-arrivals py-5">
        <div class="container">
            <div class="section-heading text-center mb-4" data-aos="fade-up">
                <h2 class="section-title">Sản Phẩm Mới</h2>
                <p class="section-subtitle">Khám phá những sản phẩm mới nhất của chúng tôi</p>
            </div>
            
            <div class="swiper new-products-slider" data-aos="fade-up">
                <div class="swiper-wrapper">
                    <?php
                    // Query sản phẩm mới nhất
                    try {
                        $stmt = $pdo->prepare("
                            SELECT p.product_id, p.name, p.slug, p.price, p.sale_price, 
                                   p.sale_start_date, p.sale_end_date,
                                   b.name as brand_name, b.slug as brand_slug,
                                   pi.image_url as primary_image
                            FROM Products p
                            LEFT JOIN Brands b ON p.brand_id = b.brand_id
                            LEFT JOIN Product_Images pi ON p.product_id = pi.product_id AND pi.is_primary = 1
                            WHERE p.status = 'active' AND p.is_new = 1
                            ORDER BY p.created_at DESC
                            LIMIT 10
                        ");
                        $stmt->execute();
                        $newProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($newProducts as $product) {
                            // Kiểm tra xem sản phẩm có đang trong thời gian giảm giá không
                            $now = time();
                            $saleActive = false;
                            
                            if (!empty($product['sale_price']) && 
                                (!empty($product['sale_start_date']) && !empty($product['sale_end_date']))) {
                                $saleStartDate = strtotime($product['sale_start_date']);
                                $saleEndDate = strtotime($product['sale_end_date']);
                                
                                if ($now >= $saleStartDate && $now <= $saleEndDate) {
                                    $saleActive = true;
                                }
                            }
                            
                            // Tính phần trăm giảm giá nếu có
                            $discountPercent = 0;
                            if ($saleActive && $product['sale_price'] < $product['price']) {
                                $discountPercent = round(($product['price'] - $product['sale_price']) / $product['price'] * 100);
                            }
                            
                            echo '<div class="swiper-slide">';
                            echo '<div class="product-card h-100">';
                            
                            // Ảnh sản phẩm
                            echo '<div class="product-img">';
                            echo '<a href="/product.php?slug=' . htmlspecialchars($product['slug']) . '">';
                            if (!empty($product['primary_image'])) {
                                echo '<img src="' . htmlspecialchars($product['primary_image']) . '" alt="' . htmlspecialchars($product['name']) . '" class="img-fluid">';
                            } else {
                                echo '<div class="no-image"><i class="bx bx-package"></i></div>';
                            }
                            echo '</a>';
                            
                            // Badge sản phẩm mới
                            echo '<span class="product-badge bg-success">Mới</span>';
                            
                            // Badge giảm giá nếu có
                            if ($saleActive && $discountPercent > 0) {
                                echo '<span class="product-badge bg-danger" style="top: 40px;">-' . $discountPercent . '%</span>';
                            }
                            
                            // Buttons
                            echo '<div class="product-buttons">';
                            echo '<button class="btn btn-icon btn-sm btn-light add-to-wishlist" data-product-id="' . $product['product_id'] . '"><i class="bx bx-heart"></i></button>';
                            echo '<button class="btn btn-icon btn-sm btn-light quick-view" data-product-id="' . $product['product_id'] . '"><i class="bx bx-search"></i></button>';
                            echo '<button class="btn btn-icon btn-sm btn-primary add-to-cart" data-product-id="' . $product['product_id'] . '"><i class="bx bx-cart"></i></button>';
                            echo '</div>';
                            echo '</div>';
                            
                            // Thông tin sản phẩm
                            echo '<div class="product-info p-3">';
                            if (!empty($product['brand_name'])) {
                                echo '<div class="product-brand"><a href="/brand.php?slug=' . htmlspecialchars($product['brand_slug']) . '">' . htmlspecialchars($product['brand_name']) . '</a></div>';
                            }
                            echo '<h3 class="product-name"><a href="/product.php?slug=' . htmlspecialchars($product['slug']) . '">' . htmlspecialchars($product['name']) . '</a></h3>';
                            
                            // Giá
                            echo '<div class="product-price">';
                            if ($saleActive) {
                                echo '<span class="old-price">' . number_format($product['price'], 0, ',', '.') . '₫</span>';
                                echo '<span class="current-price">' . number_format($product['sale_price'], 0, ',', '.') . '₫</span>';
                            } else {
                                echo '<span class="current-price">' . number_format($product['price'], 0, ',', '.') . '₫</span>';
                            }
                            echo '</div>';
                            echo '</div>';
                            
                            echo '</div>';
                            echo '</div>';
                        }
                    } catch (Exception $e) {
                        echo '<div class="swiper-slide text-center">Không thể tải sản phẩm</div>';
                    }
                    ?>
                </div>
                <div class="swiper-pagination"></div>
                <div class="swiper-button-next"></div>
                <div class="swiper-button-prev"></div>
            </div>
        </div>
    </section>

    <!-- Thương hiệu -->
    <section class="brands-section py-5 bg-light">
        <div class="container">
            <div class="section-heading text-center mb-4" data-aos="fade-up">
                <h2 class="section-title">Thương Hiệu Nổi Bật</h2>
                <p class="section-subtitle">Đối tác của chúng tôi</p>
            </div>
            
            <div class="swiper brands-slider" data-aos="fade-up">
                <div class="swiper-wrapper">
                    <?php
                    // Query thương hiệu từ bảng Brands
                    try {
                        $stmt = $pdo->prepare("
                            SELECT brand_id, name, slug, logo_url 
                            FROM Brands 
                            WHERE status = 'active' AND deleted_at IS NULL
                            ORDER BY name ASC
                        ");
                        $stmt->execute();
                        $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($brands as $brand) {
                            echo '<div class="swiper-slide text-center">';
                            echo '<a href="/brand.php?slug=' . htmlspecialchars($brand['slug']) . '" class="brand-item">';
                            if (!empty($brand['logo_url'])) {
                                echo '<img src="' . htmlspecialchars($brand['logo_url']) . '" alt="' . htmlspecialchars($brand['name']) . '" class="img-fluid">';
                            } else {
                                echo '<div class="no-logo">' . htmlspecialchars($brand['name']) . '</div>';
                            }
                            echo '</a>';
                            echo '</div>';
                        }
                    } catch (Exception $e) {
                        echo '<div class="swiper-slide text-center">Không thể tải thương hiệu</div>';
                    }
                    ?>
                </div>
                <div class="swiper-pagination"></div>
            </div>
        </div>
    </section>

    <!-- Bài viết mới nhất -->
    <section class="blog-section py-5">
        <div class="container">
            <div class="section-heading text-center mb-4" data-aos="fade-up">
                <h2 class="section-title">Bài Viết Mới Nhất</h2>
                <p class="section-subtitle">Tin tức, mẹo và hướng dẫn từ chúng tôi</p>
            </div>
            
            <div class="row g-4">
                <?php
                // Query bài viết mới nhất từ bảng Posts
                try {
                    $stmt = $pdo->prepare("
                        SELECT p.post_id, p.title, p.slug, p.summary, p.featured_image, 
                               p.published_at, pc.name AS category_name, pc.slug AS category_slug,
                               u.first_name, u.last_name
                        FROM Posts p
                        LEFT JOIN Post_Categories pc ON p.category_id = pc.category_id
                        LEFT JOIN Users u ON p.user_id = u.user_id
                        WHERE p.status = 'published' AND p.deleted_at IS NULL AND p.published_at <= NOW()
                        ORDER BY p.published_at DESC
                        LIMIT 3
                    ");
                    $stmt->execute();
                    $latestPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($latestPosts as $index => $post) {
                        $publishDate = new DateTime($post['published_at']);
                        $author = $post['first_name'] . ' ' . $post['last_name'];
                        
                        echo '<div class="col-md-4" data-aos="fade-up" data-aos-delay="' . ($index * 100) . '">';
                        echo '<div class="blog-card h-100">';
                        
                        // Ảnh bài viết
                        echo '<div class="blog-img">';
                        echo '<a href="/blog/post.php?slug=' . htmlspecialchars($post['slug']) . '">';
                        if (!empty($post['featured_image'])) {
                            echo '<img src="' . htmlspecialchars($post['featured_image']) . '" alt="' . htmlspecialchars($post['title']) . '" class="img-fluid">';
                        } else {
                            echo '<img src="/assets/img/blog/default.jpg" alt="' . htmlspecialchars($post['title']) . '" class="img-fluid">';
                        }
                        echo '</a>';
                        echo '</div>';
                        
                        // Nội dung bài viết
                        echo '<div class="blog-content">';
                        if (!empty($post['category_name'])) {
                            echo '<div class="blog-category"><a href="/blog/category.php?slug=' . htmlspecialchars($post['category_slug']) . '">' . htmlspecialchars($post['category_name']) . '</a></div>';
                        }
                        echo '<h3 class="blog-title"><a href="/blog/post.php?slug=' . htmlspecialchars($post['slug']) . '">' . htmlspecialchars($post['title']) . '</a></h3>';
                        echo '<p class="blog-summary">' . (strlen($post['summary']) > 100 ? substr(htmlspecialchars($post['summary']), 0, 100) . '...' : htmlspecialchars($post['summary'])) . '</p>';
                        echo '<div class="blog-meta">';
                        echo '<span><i class="bx bx-calendar me-1"></i>' . $publishDate->format('d/m/Y') . '</span>';
                        echo '<span><i class="bx bx-user me-1"></i>' . htmlspecialchars($author) . '</span>';
                        echo '</div>';
                        echo '<a href="/blog/post.php?slug=' . htmlspecialchars($post['slug']) . '" class="blog-link">Đọc tiếp <i class="bx bx-right-arrow-alt"></i></a>';
                        echo '</div>';
                        
                        echo '</div>';
                        echo '</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="col-12 text-center">Không thể tải bài viết</div>';
                }
                ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up">
                <a href="/blog" class="btn btn-outline-primary btn-hover-fill">Xem tất cả bài viết</a>
            </div>
        </div>
    </section>

    <!-- Dịch vụ & Lợi ích -->
    <section class="features-section py-5 bg-light">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="bx bx-package"></i>
                        </div>
                        <h3 class="feature-title">Miễn phí vận chuyển</h3>
                        <p class="feature-desc">Miễn phí vận chuyển cho đơn hàng từ 500.000₫ trên toàn quốc</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="bx bx-refresh"></i>
                        </div>
                        <h3 class="feature-title">Đổi trả dễ dàng</h3>
                        <p class="feature-desc">Chính sách đổi trả linh hoạt trong vòng 30 ngày</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="bx bx-shield-quarter"></i>
                        </div>
                        <h3 class="feature-title">Bảo mật thanh toán</h3>
                        <p class="feature-desc">Thanh toán an toàn với nhiều phương thức khác nhau</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="bx bx-support"></i>
                        </div>
                        <h3 class="feature-title">Hỗ trợ 24/7</h3>
                        <p class="feature-desc">Đội ngũ hỗ trợ khách hàng luôn sẵn sàng giúp đỡ bạn</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Floating buttons cải tiến -->
<div class="floating-buttons">
    <a href="#" id="back-to-top" class="btn-float" title="Lên đầu trang">
        <i class="bx bx-chevron-up"></i>
    </a>
    <a href="https://m.me/websaler" target="_blank" class="btn-float btn-messenger" title="Chat Messenger">
        <i class="bx bxl-messenger"></i>
    </a>
    <a href="https://zalo.me/1234567890" target="_blank" class="btn-float btn-zalo" title="Chat Zalo">
        <!-- Icon Zalo cải tiến -->
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
            <path d="M12.49 10.2722H14.22C14.3867 10.2722 14.52 10.1389 14.52 9.9722V9.7722C14.52 9.6056 14.3867 9.4722 14.22 9.4722H12.79V8.5056C12.79 8.3389 12.6567 8.2056 12.49 8.2056H12.29C12.1233 8.2056 11.99 8.3389 11.99 8.5056V9.4722H10.31C10.1433 9.4722 10.01 9.6056 10.01 9.7722V9.9722C10.01 10.1389 10.1433 10.2722 10.31 10.2722H11.99V11.6056C11.99 11.7722 12.1233 11.9056 12.29 11.9056H12.49C12.6567 11.9056 12.79 11.7722 12.79 11.6056V10.2722ZM9.25 11.4722H9.05C8.88333 11.4722 8.75 11.6056 8.75 11.7722V12.9056C8.75 13.0722 8.88333 13.2056 9.05 13.2056H9.25C9.41667 13.2056 9.55 13.0722 9.55 12.9056V11.7722C9.55 11.6056 9.41667 11.4722 9.25 11.4722ZM16.51 11.4722H16.31C16.1433 11.4722 16.01 11.6056 16.01 11.7722V12.9056C16.01 13.0722 16.1433 13.2056 16.31 13.2056H16.51C16.6767 13.2056 16.81 13.0722 16.81 12.9056V11.7722C16.81 11.6056 16.6767 11.4722 16.51 11.4722ZM13.84 13.4722H12.16C11.9933 13.4722 11.86 13.6056 11.86 13.7722V13.9722C11.86 14.1389 11.9933 14.2722 12.16 14.2722H13.84C14.0067 14.2722 14.14 14.1389 14.14 13.9722V13.7722C14.14 13.6056 14.0067 13.4722 13.84 13.4722ZM12 2C6.48 2 2 6.48 2 12C2 17.52 6.48 22 12 22C17.52 22 22 17.52 22 12C22 6.48 17.52 2 12 2ZM12 16.2722C7.66667 16.2722 4.75 13.9722 4.75 10.9722C4.75 7.9722 7.66667 5.6722 12 5.6722C16.3333 5.6722 19.25 7.9722 19.25 10.9722C19.25 13.9722 16.3333 16.2722 12 16.2722Z"/>
        </svg>
    </a>
    <a href="tel:0987654321" class="btn-float btn-phone" title="Gọi điện">
        <i class="bx bx-phone"></i>
    </a>
</div>

<!-- Modal quick view sản phẩm -->
<div class="modal fade" id="quickViewModal" tabindex="-1" aria-labelledby="quickViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickViewModalLabel">Xem nhanh sản phẩm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="quickViewContent">
                    <div class="d-flex justify-content-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Đang tải...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/views/user/layouts/footer.php'; ?>

<!-- Các script riêng cho trang chủ -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Hero slider
    new Swiper('.hero-slider', {
        loop: true,
        effect: 'fade',
        speed: 1000,
        autoplay: {
            delay: 5000,
            disableOnInteraction: false,
        },
        pagination: {
            el: '.hero-slider .swiper-pagination',
            clickable: true,
        },
        navigation: {
            nextEl: '.hero-slider .swiper-button-next',
            prevEl: '.hero-slider .swiper-button-prev',
        },
    });

    // New Products slider
    new Swiper('.new-products-slider', {
        slidesPerView: 2,
        spaceBetween: 20,
        loop: true,
        autoplay: {
            delay: 3000,
            disableOnInteraction: false,
        },
        pagination: {
            el: '.new-products-slider .swiper-pagination',
            clickable: true,
        },
        navigation: {
            nextEl: '.new-products-slider .swiper-button-next',
            prevEl: '.new-products-slider .swiper-button-prev',
        },
        breakpoints: {
            576: {
                slidesPerView: 2,
            },
            768: {
                slidesPerView: 3,
            },
            992: {
                slidesPerView: 4,
            },
        },
    });

    // Brands slider
    new Swiper('.brands-slider', {
        slidesPerView: 2,
        spaceBetween: 20,
        loop: true,
        autoplay: {
            delay: 2000,
            disableOnInteraction: false,
        },
        pagination: {
            el: '.brands-slider .swiper-pagination',
            clickable: true,
        },
        breakpoints: {
            576: {
                slidesPerView: 3,
                spaceBetween: 30,
            },
            768: {
                slidesPerView: 4,
                spaceBetween: 30,
            },
            992: {
                slidesPerView: 5,
                spaceBetween: 30,
            },
            1200: {
                slidesPerView: 6,
                spaceBetween: 30,
            },
        },
    });

    // Quick view functionality
    const quickViewButtons = document.querySelectorAll('.quick-view');
    const quickViewModal = new bootstrap.Modal(document.getElementById('quickViewModal'));
    const quickViewContent = document.getElementById('quickViewContent');

    quickViewButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            
            // Clear previous content and show loader
            quickViewContent.innerHTML = `
                <div class="d-flex justify-content-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Đang tải...</span>
                    </div>
                </div>
            `;
            
            // Show modal
            quickViewModal.show();
            
            // Fetch product data
            fetch(`/api/user/products.php?action=quick-view&id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        quickViewContent.innerHTML = data.html;
                        
                        // Initialize product gallery if needed
                        if (window.Swiper && document.querySelector('.product-gallery-slider')) {
                            new Swiper('.product-gallery-slider', {
                                slidesPerView: 1,
                                spaceBetween: 0,
                                pagination: {
                                    el: '.product-gallery-slider .swiper-pagination',
                                    clickable: true,
                                },
                            });
                        }
                        
                        // Xử lý sự kiện thêm vào giỏ hàng từ quick view
                        setupQuickViewAddToCart();
                    } else {
                        quickViewContent.innerHTML = `
                            <div class="text-center py-4">
                                <i class="bx bx-error-circle fs-1 text-danger"></i>
                                <p class="mt-2">Không thể tải thông tin sản phẩm</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    quickViewContent.innerHTML = `
                        <div class="text-center py-4">
                            <i class="bx bx-error-circle fs-1 text-danger"></i>
                            <p class="mt-2">Đã xảy ra lỗi, vui lòng thử lại sau</p>
                        </div>
                    `;
                });
        });
    });

    // Thiết lập sự kiện thêm vào giỏ hàng từ modal quick view
    function setupQuickViewAddToCart() {
        const form = document.getElementById('quickViewAddToCartForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                
                fetch('/api/user/cart.php?action=add', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.status === 'success') {
                        // Cập nhật số lượng giỏ hàng
                        updateCartCount(result.cart_count);
                        
                        // Thông báo thành công
                        Swal.fire({
                            title: 'Thành công!',
                            text: 'Sản phẩm đã được thêm vào giỏ hàng',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        
                        // Đóng modal
                        const quickViewModal = bootstrap.Modal.getInstance(document.getElementById('quickViewModal'));
                        if (quickViewModal) quickViewModal.hide();
                    } else {
                        handleApiError(result);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        title: 'Lỗi!',
                        text: 'Đã xảy ra lỗi, vui lòng thử lại sau',
                        icon: 'error',
                    });
                });
            });
        }
        
        // Xử lý nút tăng giảm số lượng
        setupQuantityControls();
    }

    // Thiết lập điều khiển số lượng
    function setupQuantityControls() {
        document.querySelectorAll('.quantity-minus').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentNode.querySelector('.quantity-input');
                const currentValue = parseInt(input.value);
                if (currentValue > 1) {
                    input.value = currentValue - 1;
                }
            });
        });
        
        document.querySelectorAll('.quantity-plus').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentNode.querySelector('.quantity-input');
                const currentValue = parseInt(input.value);
                const max = parseInt(input.getAttribute('max') || 99);
                if (currentValue < max) {
                    input.value = currentValue + 1;
                }
            });
        });
    }

    // Hàm thêm sản phẩm vào giỏ hàng
    function addToCart(productId, quantity = 1) {
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', quantity);
        
        fetch('/api/user/cart.php?action=add', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.status === 'success') {
                // Cập nhật số lượng giỏ hàng
                updateCartCount(result.cart_count);
                
                // Thông báo thành công
                Swal.fire({
                    title: 'Thành công!',
                    text: 'Sản phẩm đã được thêm vào giỏ hàng',
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false,
                    position: 'top-end',
                    toast: true
                });
            } else {
                handleApiError(result);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                title: 'Lỗi!',
                text: 'Đã xảy ra lỗi, vui lòng thử lại sau',
                icon: 'error',
            });
        });
    }

    // Hàm cập nhật số lượng giỏ hàng
    function updateCartCount(count) {
        const cartCountElements = document.querySelectorAll('.cart-count');
        cartCountElements.forEach(element => {
            element.textContent = count;
            // Hiển thị nếu có sản phẩm, ẩn nếu không có
            element.style.display = count > 0 ? 'block' : 'none';
        });
    }

    // Hàm toggle sản phẩm yêu thích
    function toggleWishlist(productId, button) {
        fetch('/api/user/wishlist.php?action=toggle', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}`
        })
        .then(response => response.json())
        .then(result => {
            if (result.status === 'success') {
                // Cập nhật icon
                if (result.added) {
                    button.innerHTML = '<i class="bx bxs-heart text-danger"></i>';
                    Swal.fire({
                        title: 'Đã thêm vào yêu thích!',
                        text: 'Sản phẩm đã được thêm vào danh sách yêu thích',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false,
                        position: 'top-end',
                        toast: true
                    });
                } else {
                    button.innerHTML = '<i class="bx bx-heart"></i>';
                    Swal.fire({
                        title: 'Đã xóa khỏi yêu thích!',
                        text: 'Sản phẩm đã được xóa khỏi danh sách yêu thích',
                        icon: 'info',
                        timer: 2000,
                        showConfirmButton: false,
                        position: 'top-end',
                        toast: true
                    });
                }
            } else {
                handleApiError(result);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                title: 'Lỗi!',
                text: 'Đã xảy ra lỗi, vui lòng thử lại sau',
                icon: 'error',
            });
        });
    }

    // Hàm xử lý lỗi API
    function handleApiError(result) {
        if (result.error === 'login_required') {
            // Cần đăng nhập
            Swal.fire({
                title: 'Đăng nhập',
                text: 'Vui lòng đăng nhập để thực hiện chức năng này',
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Đăng nhập',
                cancelButtonText: 'Hủy'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '/views/user/pages/login.php?redirect=' + encodeURIComponent(window.location.href);
                }
            });
        } else {
            // Lỗi khác
            Swal.fire({
                title: 'Lỗi!',
                text: result.message || 'Đã xảy ra lỗi, vui lòng thử lại sau',
                icon: 'error',
            });
        }
    }

    // Refresh cart count
    function refreshCartCount() {
        fetch('/api/user/cart.php?action=get-count')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    updateCartCount(data.count);
                }
            })
            .catch(error => console.error('Error fetching cart count:', error));
    }

    // Refresh wishlist count
    function refreshWishlistCount() {
        fetch('/api/user/wishlist.php?action=count')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    const wishlistCountElements = document.querySelectorAll('.wishlist-count');
                    wishlistCountElements.forEach(element => {
                        element.textContent = data.count;
                        if (data.count > 0) {
                            element.classList.remove('d-none');
                        } else {
                            element.classList.add('d-none');
                        }
                    });
                }
            })
            .catch(error => console.error('Error fetching wishlist count:', error));
    }

    // Add to cart handler
    const addToCartForms = document.querySelectorAll('.add-to-cart-form, .quick-view-form');
    addToCartForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('/api/user/cart.php?action=add', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Update cart count
                    refreshCartCount();
                    
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        icon: 'success',
                        title: data.message
                    });
                    
                    // Close modal if exists
                    const modal = bootstrap.Modal.getInstance(document.querySelector('#quickViewModal'));
                    if (modal) modal.hide();
                } else if (data.code === 'login_required') {
                    window.location.href = `/views/user/pages/login.php?redirect=${encodeURIComponent(window.location.href)}`;
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: data.message
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: 'Đã có lỗi xảy ra khi thêm sản phẩm vào giỏ hàng.'
                });
            });
        });
    });

    // Add to wishlist handler
    const addToWishlistBtns = document.querySelectorAll('.add-to-wishlist-btn');
    addToWishlistBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            
            fetch('/api/user/wishlist.php?action=toggle', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Update wishlist count
                    refreshWishlistCount();
                    
                    // Update button appearance
                    const icon = this.querySelector('i');
                    if (data.in_wishlist) {
                        icon.className = 'bx bxs-heart';
                        this.classList.add('btn-danger');
                        this.classList.remove('btn-outline-primary');
                    } else {
                        icon.className = 'bx bx-heart';
                        this.classList.remove('btn-danger');
                        this.classList.add('btn-outline-primary');
                    }
                    
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        icon: 'success',
                        title: data.message
                    });
                } else if (data.code === 'login_required') {
                    window.location.href = `/views/user/pages/login.php?redirect=${encodeURIComponent(window.location.href)}`;
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: data.message
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: 'Đã có lỗi xảy ra khi thêm sản phẩm vào danh sách yêu thích.'
                });
            });
        });
    });

    // Initial counts refresh
    refreshCartCount();
    refreshWishlistCount();
});
</script>
</rewritten_file>