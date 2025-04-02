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
$pageTitle = "Mua sắm trực tuyến";
$pageJS = "/assets/js/pages/home.js";

// Load header
include_once __DIR__ . '/views/user/layouts/header.php';

// Load navbar
include_once __DIR__ . '/views/user/layouts/navbar.php';

// Load menu danh mục
include_once __DIR__ . '/views/user/layouts/menu.php';

?>

<style>
    /* Biến CSS mở rộng và hiện đại hóa */
    :root {
        --primary-color: #0056b3;
        --primary-dark: #004494;
        --primary-light: #4d8ac8;
        --primary-rgb: 0, 86, 179;
        --secondary-color: #ff5722;
        --secondary-rgb: 255, 87, 34;
        --success-color: #4CAF50;
        --danger-color: #f44336;
        --warning-color: #ff9800;
        --info-color: #2196F3;
        --dark-color: #212121;
        --light-color: #f8f9fa;
        --grey-color: #9e9e9e;
        --grey-light: #f5f5f5;
        --body-bg: #f8f9fa;
        
        /* Shadow và chuyển động */
        --card-shadow: 0 1px 20px rgba(0, 0, 0, 0.05);
        --hover-shadow: 0 8px 28px rgba(0, 0, 0, 0.12);
        --transition-fast: 0.2s;
        --transition-normal: 0.3s;
        
        /* Typography */
        --font-heading: 'Inter', 'SF Pro Display', -apple-system, sans-serif;
        --font-body: 'SF Pro Text', 'Inter', -apple-system, sans-serif;
        --font-alt: 'Plus Jakarta Sans', 'Inter', sans-serif;
        
        /* Border radius */
        --radius-sm: 6px;
        --radius-md: 10px;
        --radius-lg: 16px;
        
        /* Khoảng cách */
        --section-spacing: 5rem;
    }

    /* Thiết lập phông chữ hiện đại */
    body {
        font-family: var(--font-body);
        color: #333;
        line-height: 1.6;
        background-color: var(--body-bg);
    }
    
    h1, h2, h3, h4, h5, h6 {
        font-family: var(--font-heading);
        font-weight: 600;
        letter-spacing: -0.02em;
    }
    
    /* Cải thiện section headers - hiện đại và sáng tạo hơn */
    .section-heading {
        margin-bottom: 2.5rem;
        position: relative;
    }
    
    .section-title {
        font-size: 2.2rem;
        margin-bottom: 0.5rem;
        position: relative;
        display: inline-block;
        font-weight: 700;
        background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        text-fill-color: transparent;
    }
    
    .section-subtitle {
        font-size: 1.1rem;
        color: #666;
        max-width: 600px;
        margin: 0 auto;
    }
    
    /* Hero section hiện đại */
    .hero-section {
        position: relative;
        overflow: hidden;
        margin-bottom: var(--section-spacing);
    }
    
    .hero-slide {
        height: 600px;
        background-size: cover;
        background-position: center;
        position: relative;
        display: flex;
        align-items: center;
    }
    
    .hero-slide::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, rgba(0,0,0,0.6) 0%, rgba(0,0,0,0.3) 50%, rgba(0,0,0,0.1) 100%);
    }
    
    .hero-content {
        color: white;
        max-width: 600px;
        position: relative;
        z-index: 2;
        padding: 2rem;
    }
    
    .hero-title {
        font-size: 3.5rem;
        font-weight: 800;
        margin-bottom: 1.5rem;
        line-height: 1.2;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
    }
    
    .hero-subtitle {
        font-size: 1.3rem;
        margin-bottom: 2rem;
        opacity: 0.9;
        text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
    }
    
    /* Product Card Redesign - Sang trọng và hiện đại */
    .product-card {
        background-color: #fff;
        border-radius: var(--radius-md);
        box-shadow: var(--card-shadow);
        overflow: hidden;
        transition: transform var(--transition-normal), box-shadow var(--transition-normal);
        height: 100%;
        display: flex;
        flex-direction: column;
        position: relative;
        border: none;
    }
    
    .product-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--hover-shadow);
    }
    
    .product-img {
        position: relative;
        overflow: hidden;
        padding-top: 100%; /* 1:1 Aspect Ratio */
        background-color: #f9f9f9;
    }
    
    .product-img img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 1s cubic-bezier(0.165, 0.84, 0.44, 1);
    }
    
    .product-card:hover .product-img img {
        transform: scale(1.08);
    }
    
    /* Badge redesign */
    .new-badge, .featured-badge {
        position: absolute;
        top: 15px;
        font-size: 10px;
        font-weight: 600;
        padding: 4px 12px;
        border-radius: 30px;
        z-index: 2;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    
    .new-badge {
        right: 15px;
        background-color: var(--success-color);
        color: white;
    }
    
    .featured-badge {
        top: 50px;
        right: 15px;
        background-color: var(--warning-color);
        color: white;
    }
    
    .discount-tag {
        position: absolute;
        top: 15px;
        left: 15px;
        z-index: 3;
        background-color: var(--danger-color);
        color: white;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 700;
        border-radius: 30px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }
    
    /* Buttons redesign */
    .product-buttons {
        position: absolute;
        bottom: -50px;
        left: 0;
        right: 0;
        display: flex;
        justify-content: center;
        gap: 10px;
        padding: 15px;
        background-color: rgba(255, 255, 255, 0.95);
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        z-index: 2;
        opacity: 0;
    }
    
    .product-card:hover .product-buttons {
        bottom: 0;
        opacity: 1;
    }
    
    .btn-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        outline: none;
        background-color: #f5f5f5;
        color: #555;
        font-size: 18px;
        cursor: pointer;
        transition: all var(--transition-normal);
        box-shadow: 0 3px 5px rgba(0,0,0,0.08);
    }
    
    .btn-icon:hover {
        background-color: var(--primary-color);
        color: #fff;
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(var(--primary-rgb), 0.3);
    }
    
    .btn-icon.add-to-wishlist.active {
        background-color: var(--danger-color);
        color: #fff;
    }
    
    .btn-icon.add-to-cart {
        background-color: var(--primary-color);
        color: #fff;
        width: auto;
        padding: 0 20px;
        border-radius: 25px;
    }
    
    .btn-icon.add-to-cart i {
        margin-right: 8px;
    }
    
    .btn-icon.add-to-cart:hover {
        background-color: var(--primary-dark);
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(var(--primary-rgb), 0.4);
    }
    
    /* Product info redesign */
    .product-info {
        padding: 20px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        position: relative;
    }
    
    .product-brand {
        font-size: 12px;
        color: #888;
        margin-bottom: 5px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    
    .product-brand a {
        color: #888;
        text-decoration: none;
        transition: color var(--transition-fast);
    }
    
    .product-brand a:hover {
        color: var(--primary-color);
    }
    
    .product-name {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 10px;
        line-height: 1.4;
        height: 45px;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }
    
    .product-name a {
        color: var(--dark-color);
        text-decoration: none;
        transition: color var(--transition-fast);
    }
    
    .product-name a:hover {
        color: var(--primary-color);
    }
    
    /* Price redesign */
    .product-price {
        display: flex;
        flex-direction: column;
        margin-top: auto;
        padding-top: 15px;
        border-top: 1px solid rgba(0,0,0,0.05);
    }
    
    .price-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .current-price {
        color: var(--danger-color);
        font-weight: 700;
        font-size: 18px;
    }
    
    .old-price {
        color: var(--grey-color);
        text-decoration: line-through;
        font-size: 14px;
    }
    
    .discount-percent {
        background-color: var(--success-color);
        color: white;
        font-size: 11px;
        padding: 2px 6px;
        border-radius: 3px;
        margin-left: 5px;
        font-weight: 600;
    }
    
    /* Redesign các section */
    .featured-products, 
    .new-arrivals, 
    .blog-section,
    .brands-section,
    .features-section {
        padding: var(--section-spacing) 0;
        position: relative;
    }
    
    .featured-products {
        background-color: #fff;
    }
    
    .new-arrivals {
        background-image: linear-gradient(135deg, rgba(var(--primary-rgb), 0.03) 0%, rgba(var(--secondary-rgb), 0.03) 100%);
        position: relative;
    }
    
    .new-arrivals::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,186.7C384,213,480,235,576,224C672,213,768,171,864,149.3C960,128,1056,128,1152,149.3C1248,171,1344,213,1392,234.7L1440,256L1440,0L1392,0C1344,0,1248,0,1152,0C1056,0,960,0,864,0C768,0,672,0,576,0C480,0,384,0,288,0C192,0,96,0,48,0L0,0Z"></path></svg>');
        background-size: cover;
        background-position: bottom;
        z-index: 0;
        opacity: 0.8;
    }
    
    /* Promo banners */
    .promo-banner {
        padding: 3rem 0;
    }
    
    .promo-item {
        height: 350px;
        border-radius: var(--radius-md);
        background-size: cover;
        background-position: center;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: var(--card-shadow);
        transition: transform var(--transition-normal);
    }
    
    .promo-item:hover {
        transform: translateY(-5px);
        box-shadow: var(--hover-shadow);
    }
    
    .promo-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(45deg, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.4) 100%);
        transition: background var(--transition-normal);
    }
    
    .promo-item:hover .promo-overlay {
        background: linear-gradient(45deg, rgba(var(--primary-rgb),0.7) 0%, rgba(0,0,0,0.4) 100%);
    }
    
    .promo-badge {
        display: inline-block;
        background-color: var(--primary-color);
        color: white;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 6px 12px;
        border-radius: 30px;
        margin-bottom: 10px;
        font-weight: 600;
    }
    
    .promo-content {
        text-align: center;
        color: #fff;
        max-width: 80%;
        position: relative;
        z-index: 2;
        transform: translateY(0);
        transition: transform var(--transition-normal);
    }
    
    .promo-item:hover .promo-content {
        transform: translateY(-10px);
    }
    
    .promo-title {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
    }
    
    .promo-text {
        font-size: 1.1rem;
        margin-bottom: 1.5rem;
        opacity: 0.9;
    }
    
    /* Button styles */
    .btn-hover-fill {
        position: relative;
        z-index: 1;
        overflow: hidden;
        border: 2px solid var(--primary-color);
        color: var(--primary-color);
        background: transparent;
        transition: all var(--transition-normal);
    }
    
    .btn-hover-fill::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 0;
        background-color: var(--primary-color);
        transition: all var(--transition-normal);
        z-index: -1;
    }
    
    .btn-hover-fill:hover {
        color: white;
    }
    
    .btn-hover-fill:hover::after {
        height: 100%;
    }
    
    .btn-outline-light.btn-hover-white {
        border: 2px solid white;
        color: white;
        background: transparent;
        position: relative;
        z-index: 1;
        overflow: hidden;
        transition: all var(--transition-normal);
    }
    
    .btn-outline-light.btn-hover-white::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 0;
        background-color: white;
        transition: all var(--transition-normal);
        z-index: -1;
    }
    
    .btn-outline-light.btn-hover-white:hover {
        color: var(--primary-color);
    }
    
    .btn-outline-light.btn-hover-white:hover::after {
        height: 100%;
    }
    
    /* Blog card */
    .blog-card {
        background-color: #fff;
        border-radius: var(--radius-md);
        overflow: hidden;
        box-shadow: var(--card-shadow);
        transition: transform var(--transition-normal), box-shadow var(--transition-normal);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    
    .blog-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--hover-shadow);
    }
    
    .blog-img {
        position: relative;
        overflow: hidden;
        padding-top: 60%;
    }
    
    .blog-img img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 1s cubic-bezier(0.165, 0.84, 0.44, 1);
    }
    
    .blog-card:hover .blog-img img {
        transform: scale(1.08);
    }
    
    .blog-content {
        padding: 25px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }
    
    .blog-category {
        font-size: 12px;
        margin-bottom: 15px;
    }
    
    .blog-category a {
        background-color: var(--grey-light);
        color: var(--primary-color);
        text-decoration: none;
        padding: 4px 10px;
        border-radius: 20px;
        transition: all var(--transition-fast);
        font-weight: 500;
    }
    
    .blog-category a:hover {
        background-color: var(--primary-color);
        color: white;
    }
    
    .blog-title {
        font-size: 1.25rem;
        margin-bottom: 15px;
        line-height: 1.4;
        font-weight: 600;
    }
    
    .blog-title a {
        color: var(--dark-color);
        text-decoration: none;
        transition: color var(--transition-fast);
    }
    
    .blog-title a:hover {
        color: var(--primary-color);
    }
    
    .blog-summary {
        color: #666;
        margin-bottom: 20px;
        font-size: 0.95rem;
        flex-grow: 1;
    }
    
    .blog-meta {
        display: flex;
        justify-content: space-between;
        color: #888;
        font-size: 0.85rem;
        margin-bottom: 15px;
    }
    
    .blog-link {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        transition: all var(--transition-fast);
    }
    
    .blog-link i {
        margin-left: 5px;
        transition: transform var(--transition-fast);
    }
    
    .blog-link:hover {
        color: var(--primary-dark);
    }
    
    .blog-link:hover i {
        transform: translateX(5px);
    }
    
    /* Feature boxes */
    .feature-box {
        padding: 30px;
        background-color: #fff;
        border-radius: var(--radius-md);
        box-shadow: var(--card-shadow);
        text-align: center;
        transition: all var(--transition-normal);
        height: 100%;
        position: relative;
        z-index: 1;
        overflow: hidden;
    }
    
    .feature-box::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 0;
        background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.05) 0%, rgba(var(--secondary-rgb), 0.05) 100%);
        transition: height 0.5s ease;
        z-index: -1;
    }
    
    .feature-box:hover {
        transform: translateY(-8px);
        box-shadow: var(--hover-shadow);
    }
    
    .feature-box:hover::before {
        height: 100%;
    }
    
    .feature-icon {
        width: 80px;
        height: 80px;
        margin: 0 auto 20px;
        background-color: rgba(var(--primary-rgb), 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all var(--transition-normal);
    }
    
    .feature-box:hover .feature-icon {
        background-color: var(--primary-color);
    }
    
    .feature-icon i {
        font-size: 36px;
        color: var(--primary-color);
        transition: all var(--transition-normal);
    }
    
    .feature-box:hover .feature-icon i {
        color: white;
    }
    
    .feature-title {
        font-size: 1.25rem;
        margin-bottom: 15px;
        font-weight: 600;
    }
    
    .feature-desc {
        color: #666;
        font-size: 0.95rem;
        line-height: 1.6;
        margin-bottom: 20px;
    }
    
    .feature-link {
        display: inline-flex;
        align-items: center;
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 500;
        font-size: 14px;
        transition: all var(--transition-fast);
    }
    
    .feature-link i {
        margin-left: 5px;
        transition: transform var(--transition-fast);
    }
    
    .feature-link:hover {
        color: var(--primary-dark);
    }
    
    .feature-link:hover i {
        transform: translateX(5px);
    }
    
    /* Brands slider */
    .brand-item {
        padding: 20px;
        display: block;
        background-color: #fff;
        border-radius: var(--radius-md);
        box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        transition: all var(--transition-fast);
        height: 100px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 15px;
    }
    
    .brand-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .brand-item img {
        max-height: 60px;
        max-width: 80%;
        filter: grayscale(100%);
        opacity: 0.7;
        transition: all var(--transition-normal);
    }
    
    .brand-item:hover img {
        filter: grayscale(0%);
        opacity: 1;
    }
    
    /* Floating buttons */
    .floating-buttons {
        position: fixed;
        right: 20px;
        bottom: 20px;
        z-index: 1000;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    
    .btn-float {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background-color: white;
        color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 3px 15px rgba(0,0,0,0.2);
        transition: all var(--transition-fast);
        text-decoration: none;
        font-size: 1.5rem;
    }
    
    .btn-float:hover {
        transform: translateY(-5px);
        background-color: var(--primary-color);
        color: white;
    }
    
    .btn-messenger {
        background-color: #0084ff;
        color: white;
    }
    
    .btn-zalo {
        background-color: #0068ff;
        color: white;
    }
    
    .btn-phone {
        background-color: #4CAF50;
        color: white;
    }
    
    /* Styling cho swiper */
    .swiper-button-next, .swiper-button-prev {
        color: white;
        background-color: rgba(var(--primary-rgb), 0.8);
        width: 40px;
        height: 40px;
        border-radius: 50%;
        transition: all var(--transition-fast);
    }
    
    .swiper-button-next:hover, .swiper-button-prev:hover {
        background-color: var(--primary-color);
        transform: scale(1.1);
    }
    
    .swiper-button-next:after, .swiper-button-prev:after {
        font-size: 1rem;
    }
    
    .swiper-pagination-bullet-active {
        background-color: var(--primary-color);
    }
    
    /* Responsive */
    @media (max-width: 991.98px) {
        .hero-title {
            font-size: 2.75rem;
        }
        
        .hero-slide {
            height: 450px;
        }
        
        .section-title {
            font-size: 1.8rem;
        }
        
        .promo-title {
            font-size: 2rem;
        }
        
        :root {
            --section-spacing: 4rem;
        }
    }
    
    @media (max-width: 767.98px) {
        .hero-title {
            font-size: 2.25rem;
        }
        
        .hero-subtitle {
            font-size: 1rem;
        }
        
        .hero-slide {
            height: 400px;
        }
        
        .section-title {
            font-size: 1.6rem;
        }
        
        .promo-item {
            height: 250px;
            margin-bottom: 2rem;
        }
        
        .promo-title {
            font-size: 1.75rem;
        }
        
        .product-buttons {
            opacity: 1;
            bottom: 0;
        }
        
        :root {
            --section-spacing: 3rem;
        }
    }
    
    @media (max-width: 575.98px) {
        .hero-title {
            font-size: 1.8rem;
        }
        
        .hero-subtitle {
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }
        
        .hero-slide {
            height: 350px;
        }
        
        .promo-item {
            height: 200px;
        }
        
        .promo-title {
            font-size: 1.5rem;
        }
        
        :root {
            --section-spacing: 2.5rem;
        }
    }

    /* Thêm badge cho hero section */
    .hero-badge {
        display: inline-block;
        background-color: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(10px);
        padding: 8px 16px;
        border-radius: 50px;
        font-size: 14px;
        font-weight: 600;
        color: white;
        letter-spacing: 1px;
        text-transform: uppercase;
        margin-bottom: 15px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    /* Nút CTA cải tiến */
    .btn-primary, .btn-danger {
        border-radius: 50px;
        padding: 12px 28px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-size: 14px;
        box-shadow: 0 5px 15px rgba(var(--primary-rgb), 0.3);
        transition: all 0.3s ease;
        border: none;
    }

    .btn-primary:hover, .btn-danger:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(var(--primary-rgb), 0.4);
    }

    .btn-lg {
        padding: 14px 32px;
        font-size: 15px;
    }

    /* Category cards */
    .category-card {
        display: block;
        background-color: #fff;
        border-radius: var(--radius-md);
        overflow: hidden;
        box-shadow: var(--card-shadow);
        transition: all var(--transition-normal);
        text-decoration: none;
        height: 100%;
        position: relative;
        text-align: center;
        padding-bottom: 20px;
    }

    .category-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--hover-shadow);
    }

    .category-img {
        position: relative;
        overflow: hidden;
        padding-top: 100%;
        background-color: rgba(var(--primary-rgb), 0.05);
    }

    .category-img img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform var(--transition-normal);
    }

    .category-card:hover .category-img img {
        transform: scale(1.08);
    }

    .category-icon {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: var(--primary-color);
    }

    .category-name {
        font-size: 16px;
        font-weight: 600;
        color: var(--dark-color);
        margin: 15px 10px 5px;
        transition: color var(--transition-fast);
    }

    .category-card:hover .category-name {
        color: var(--primary-color);
    }

    .category-description {
        font-size: 13px;
        color: #777;
        margin: 0 15px;
        line-height: 1.4;
    }

    /* Newsletter Section */
    .newsletter-section {
        background-color: #f8f9fa;
        position: relative;
    }

    .newsletter-container {
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--card-shadow);
        background-color: #fff;
        position: relative;
    }

    .newsletter-content {
        padding: 60px 40px;
    }

    .newsletter-title {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 15px;
        color: var(--dark-color);
    }

    .newsletter-text {
        font-size: 1rem;
        color: #666;
        margin-bottom: 30px;
    }

    .newsletter-form .input-group {
        box-shadow: 0 3px 15px rgba(0, 0, 0, 0.05);
        border-radius: 50px;
        overflow: hidden;
    }

    .newsletter-form .form-control {
        border: none;
        padding: 15px 25px;
        font-size: 1rem;
        background-color: #fff;
    }

    .newsletter-form .btn {
        padding-left: 30px;
        padding-right: 30px;
        border-radius: 0 50px 50px 0;
    }

    .newsletter-image {
        height: 100%;
        overflow: hidden;
    }

    .newsletter-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .form-check-label {
        font-size: 0.9rem;
        color: #666;
    }

    .form-check-label a {
        color: var(--primary-color);
        text-decoration: none;
    }

    .form-check-label a:hover {
        text-decoration: underline;
    }

    @media (max-width: 991.98px) {
        .newsletter-content {
            padding: 40px 20px;
        }
    }

    /* Hiệu ứng hover cho sản phẩm nổi bật */
    .featured-products .product-card::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border-radius: var(--radius-md);
        background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.15) 0%, rgba(var(--secondary-rgb), 0.15) 100%);
        opacity: 0;
        z-index: -1;
        transition: opacity var(--transition-normal);
    }

    .featured-products .product-card:hover::after {
        opacity: 1;
    }

    /* Hiệu ứng sóng cho nút hover */
    .btn-wave {
        position: relative;
        overflow: hidden;
    }

    .btn-wave:after {
        content: "";
        display: block;
        position: absolute;
        width: 100%;
        height: 100%;
        top: 0;
        left: 0;
        pointer-events: none;
        background-image: radial-gradient(circle, #fff 10%, transparent 10.01%);
        background-repeat: no-repeat;
        background-position: 50%;
        transform: scale(10, 10);
        opacity: 0;
        transition: transform .5s, opacity 1s;
    }

    .btn-wave:active:after {
        transform: scale(0, 0);
        opacity: .3;
        transition: 0s;
    }

    /* Animation for back to top button */
    .btn-float#back-to-top {
        opacity: 0;
        visibility: hidden;
        transform: translateY(20px);
        transition: all 0.3s ease;
    }

    .btn-float#back-to-top.show {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    /* Thêm vào dark mode nếu muốn chuẩn bị cho tương lai */
    .dark-theme {
        --body-bg: #121212;
        --dark-color: #ffffff;
        --light-color: #1e1e1e;
        --grey-color: #8d8d8d;
        --grey-light: #2d2d2d;
        --card-shadow: 0 1px 20px rgba(0, 0, 0, 0.2);
    }

    .dark-theme body {
        background-color: var(--body-bg);
        color: #f0f0f0;
    }

    .dark-theme .bg-light {
        background-color: #1a1a1a !important;
    }

    .dark-theme .product-card, 
    .dark-theme .blog-card, 
    .dark-theme .feature-box,
    .dark-theme .brand-item {
        background-color: #1e1e1e;
    }

    .dark-theme .product-name a,
    .dark-theme .blog-title a,
    .dark-theme .feature-title {
        color: #f0f0f0;
    }

    .dark-theme .product-brand a,
    .dark-theme .blog-meta,
    .dark-theme .feature-desc {
        color: #aaa;
    }

    /* Cải thiện font chữ cho các phần banner, promo, hero và section-title */
    .promo-title, .promo-text, .promo-badge,
    .section-title, .section-subtitle,
    .hero-title, .hero-subtitle, .banner-title, .banner-subtitle {
        font-family: 'Quicksand', 'Nunito', sans-serif;
        letter-spacing: -0.2px;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    
    .promo-title, .section-title, .hero-title, .banner-title {
        font-weight: 600; /* Giảm từ 700 xuống 600 để mềm mại hơn */
        line-height: 1.4;
    }
    
    .promo-text, .section-subtitle, .hero-subtitle, .banner-subtitle {
        font-weight: 400;
        line-height: 1.7; /* Tăng line-height để thoáng hơn */
        opacity: 0.92; /* Tạo hiệu ứng mờ nhẹ cho text phụ */
    }
    
    .promo-badge {
        font-weight: 500; /* Giảm từ 600 xuống 500 */
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* Style cho block-slider */
    .block-slider {
        margin-bottom: 30px;
        margin-top: 20px;
    }

    /* Style cho slider bên trái */
    .left-slider {
        padding-right: 0;
    }

    .home-slider {
        position: relative;
        overflow: hidden;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .slider-item {
        position: relative;
    }

    .slide--image img {
        width: 100%;
        height: auto;
        display: block;
        border-radius: 8px;
        transition: transform 0.3s ease;
    }

    .slide--image:hover img {
        transform: scale(1.02);
    }

    /* Style cho banner bên phải */
    .right-banner {
        padding-left: 15px;
    }

    #group-banner-right {
        display: flex;
        flex-direction: column;
        gap: 13px;
        height: 100%;
    }

    .box-banner {
        flex: 1;
        overflow: hidden;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        position: relative;
    }

    .box-banner img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 8px;
        transition: transform 0.5s ease;
    }

    /* Hiệu ứng shine khi hover */
    .effect-shine {
        position: relative;
        overflow: hidden;
    }

    .effect-shine::before {
        position: absolute;
        top: 0;
        left: -75%;
        z-index: 2;
        display: block;
        content: '';
        width: 50%;
        height: 100%;
        background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.3) 100%);
        transform: skewX(-25deg);
        transition: all 0.75s;
    }

    .effect-shine:hover::before {
        animation: shine 0.75s;
    }

    .effect-shine:hover img {
        transform: scale(1.05);
    }

    @keyframes shine {
        100% {
            left: 125%;
        }
    }

    /* Responsive adjustments */
    @media (max-width: 991px) {
        .right-banner {
            padding-left: 0;
            margin-top: 15px;
        }
        
        #group-banner-right {
            flex-direction: row;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .box-banner {
            flex: 1 1 calc(33.333% - 10px);
            min-width: calc(33.333% - 10px);
        }
    }

    @media (max-width: 767px) {
        .box-banner {
            flex: 1 1 100%;
            margin-bottom: 10px;
        }
        
        #group-banner-right {
            flex-direction: column;
        }
    }

    /* Owl Carousel custom styles */
    .owl-nav {
        position: absolute;
        top: 50%;
        width: 100%;
        transform: translateY(-50%);
        display: flex;
        justify-content: space-between;
        padding: 0 10px;
        pointer-events: none;
    }

    .owl-prev, .owl-next {
        width: 40px;
        height: 40px;
        border-radius: 50% !important;
        background-color: rgba(255, 255, 255, 0.7) !important;
        display: flex !important;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        cursor: pointer;
        pointer-events: auto;
        transition: all 0.3s ease;
    }

    .owl-prev:hover, .owl-next:hover {
        background-color: #fff !important;
        transform: scale(1.1);
    }

    .owl-prev::before {
        content: '\f104';
        font-family: 'FontAwesome';
        font-size: 20px;
        color: #333;
    }

    .owl-next::before {
        content: '\f105';
        font-family: 'FontAwesome';
        font-size: 20px;
        color: #333;
    }

    .owl-dots {
        position: absolute;
        bottom: 10px;
        left: 0;
        right: 0;
        display: flex;
        justify-content: center;
        gap: 5px;
    }

    .owl-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background-color: rgba(255, 255, 255, 0.5) !important;
        transition: all 0.3s ease;
    }

    .owl-dot.active {
        background-color: #fff !important;
        transform: scale(1.2);
    }

    .owl-dot span {
        display: none;
    }

    /* Style cho phần danh mục sản phẩm */
    .home-category {
        padding: 30px 0;
        background-color: #f8f9fa;
    }

    .home-category .list-item {
        display: flex;
        flex-wrap: wrap;
        margin: 0 -10px;
    }

    .category-item {
        padding: 0 10px;
        margin-bottom: 20px;
    }

    .category-item--inner {
        background-color: #fff;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
    }

    .category-item--inner:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }

    .category-item--image {
        position: relative;
        overflow: hidden;
    }

    .category-item--image img {
        width: 100%;
        height: auto;
        display: block;
        transition: transform 0.5s ease;
    }

    .category-item--image:hover img {
        transform: scale(1.05);
    }

    .category-item--title {
        padding: 10px 15px;
        text-align: center;
        font-weight: 600;
        font-size: 14px;
        color: #333;
    }

    /* Responsive */
    @media (max-width: 991px) {
        .home-category .list-item {
            margin: 0 -5px;
        }
        
        .category-item {
            padding: 0 5px;
            margin-bottom: 15px;
        }
    }

    @media (max-width: 767px) {
        .home-category {
            padding: 20px 0;
        }
    }

    /* Style cho multi-slide */
    .multi-slide-wrapper {
        display: flex;
        gap: 15px;
        width: 100%;
    }

    .multi-slide-wrapper .slider-item {
        flex: 1;
        max-width: calc(50% - 7.5px);
        position: relative;
    }

    .slider-item .slide--image {
        position: relative;
        overflow: hidden;
        border-radius: 8px;
    }

    .slider-item .slide--image img {
        width: 100%;
        height: auto;
        display: block;
        transition: transform 0.3s ease;
    }

    .slider-item .slide--image:hover img {
        transform: scale(1.05);
    }

    /* Đảm bảo hình ảnh đúng tỷ lệ */
    .slide--image::before {
        content: "";
        display: block;
        padding-top: 56.25%; /* Tỷ lệ 16:9 */
    }

    .slide--image a {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
    }

    .slide--image picture, 
    .slide--image img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Điều chỉnh responsive */
    @media (max-width: 767px) {
        .multi-slide-wrapper {
            flex-direction: column;
            gap: 10px;
        }
        
        .multi-slide-wrapper .slider-item {
            max-width: 100%;
        }
    }

    /* Style cho slider đơn lẻ */
    .slider-item {
        width: 100%;
        position: relative;
    }

    .slide--image {
        position: relative;
        overflow: hidden;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .slide--image img {
        width: 100%;
        height: auto;
        display: block;
        transition: transform 0.4s ease;
    }

    .slide--image:hover img {
        transform: scale(1.05);
    }

    /* Đảm bảo hình ảnh đúng tỷ lệ */
    .slide--image::before {
        content: "";
        display: block;
        padding-top: 40%; /* Tỷ lệ cho banner (5:2) */
    }

    .slide--image a {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        display: block;
    }

    .slide--image picture, 
    .slide--image img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Style cho nút điều hướng */
    .owl-nav {
        position: absolute;
        top: 50%;
        left: 0;
        right: 0;
        transform: translateY(-50%);
        display: flex;
        justify-content: space-between;
        pointer-events: none;
        padding: 0 15px;
    }

    .owl-prev, 
    .owl-next {
        width: 44px;
        height: 44px;
        border-radius: 50% !important;
        background-color: rgba(255, 255, 255, 0.7) !important;
        display: flex !important;
        align-items: center;
        justify-content: center;
        font-size: 24px !important;
        color: #333 !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        transition: all 0.3s ease;
        pointer-events: auto;
    }

    .owl-prev:hover, 
    .owl-next:hover {
        background-color: #fff !important;
        transform: scale(1.1);
    }

    /* Style cho dots */
    .owl-dots {
        position: absolute;
        bottom: 15px;
        left: 0;
        right: 0;
        display: flex;
        justify-content: center;
        gap: 8px;
    }

    .owl-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background-color: rgba(255, 255, 255, 0.5) !important;
        transition: all 0.3s ease;
    }

    .owl-dot.active {
        background-color: #fff !important;
        transform: scale(1.2);
    }

    /* Hiệu ứng fade cho slider */
    .owl-carousel .owl-item {
        opacity: 0;
        transition: opacity 0.5s ease;
    }

    .owl-carousel .owl-item.active {
        opacity: 1;
    }

    /* Responsive */
    @media (max-width: 767px) {
        .slide--image::before {
            padding-top: 60%; /* Tỷ lệ cho mobile (5:3) */
        }
        
        .owl-prev, 
        .owl-next {
            width: 36px;
            height: 36px;
            font-size: 18px !important;
        }
        
        .owl-dots {
            bottom: 10px;
        }
    }
</style>

<!-- Nội dung trang chủ -->
<main class="home-page">

<div class="col-lg block-slider">
        <div class="row">
            <div class="col-lg-8 col-md-12 col-12 p-0 left-slider" id="left-slider">
                <div class="home-slider" id="home-slider">
                    <div class="slider-owl owl-carousel">
                        <!-- Banner 1 -->
                        <div class="slider-item">
                            <div class="slide--image">
                                <a href="/views/user/pages/products.php?category=gaming-pc" title="PC Gaming Sale">
                                    <picture>
                                        <source media="(max-width: 767px)" srcset="uploads/categories/slide_1_mb.jpg">
                                        <source media="(min-width: 768px)" srcset="uploads/categories/slide_1_img.jpg">
                                        <img src="uploads/categories/slide_1_img.jpg" alt="PC Gaming Sale">
                                    </picture>
                                </a>
                            </div>
                        </div>
                        
                        <!-- Banner 2 -->
                        <div class="slider-item">
                            <div class="slide--image">
                                <a href="/views/user/pages/products.php?category=top-game" title="Top Game">
                                    <picture>
                                        <source media="(max-width: 767px)" srcset="uploads/categories/slide_2_mb.jpg">
                                        <source media="(min-width: 768px)" srcset="uploads/categories/slide_2_img.jpg">
                                        <img src="uploads/categories/slide_2_img.jpg" alt="Top Game">
                                    </picture>
                                </a>
                            </div>
                        </div>
                        
                        <!-- Banner 3 -->
                        <div class="slider-item">
                            <div class="slide--image">
                                <a href="/views/user/pages/products.php?category=laptop-gaming" title="Laptop Gaming">
                                    <picture>
                                        <source media="(max-width: 767px)" srcset="uploads/categories/slide_3_mb.jpg">
                                        <source media="(min-width: 768px)" srcset="uploads/categories/slide_3_img.jpg">
                                        <img src="uploads/categories/slide_3_img.jpg" alt="Laptop Gaming">
                                    </picture>
                                </a>
                            </div>
                        </div>
                        
                        <!-- Banner 4 -->
                        <div class="slider-item">
                            <div class="slide--image">
                                <a href="/views/user/pages/products.php?category=gear" title="Gaming Gear">
                                    <picture>
                                        <source media="(max-width: 767px)" srcset="uploads/categories/slide_4_mb.jpg">
                                        <source media="(min-width: 768px)" srcset="uploads/categories/slide_4_img.jpg">
                                        <img src="uploads/categories/slide_4_img.jpg" alt="Gaming Gear">
                                    </picture>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-12 col-12 right-banner">
                <div id="group-banner-right">
                    <!-- Banner nhỏ 1 -->
                    <div class="box-banner effect-shine">
                        <a href="/views/user/pages/products.php?category=pc-gaming" aria-label="PC GAMING">
                            <picture>
                                <source media="(max-width: 991px)" srcset="uploads/categories/banner_top_1_img.jpg">
                                <source media="(min-width: 992px)" srcset="uploads/categories/banner_top_1_img_large.jpg">
                                <img src="uploads/categories/banner_top_1_img_large.jpg" alt="PC GAMING">
                            </picture>
                        </a>
                    </div>
                    
                    <!-- Banner nhỏ 2 -->
                    <div class="box-banner effect-shine">
                        <a href="/views/user/pages/products.php?category=pc-amd" aria-label="PC AMD GAMING">
                            <picture>
                                <source media="(max-width: 991px)" srcset="uploads/categories/banner_top_2_img.jpg">
                                <source media="(min-width: 992px)" srcset="uploads/categories/banner_top_2_img_large.jpg">
                                <img src="uploads/categories/banner_top_2_img_large.jpg" alt="PC AMD GAMING">
                            </picture>
                        </a>
                    </div>
                    
                    <!-- Banner nhỏ 3 -->
                    <div class="box-banner effect-shine">
                        <a href="/views/user/pages/products.php?category=pc-workstation" aria-label="PC WORKSTATION">
                            <picture>
                                <source media="(max-width: 991px)" srcset="uploads/categories/banner_top_3_img.jpg">
                                <source media="(min-width: 992px)" srcset="uploads/categories/banner_top_3_img_large.jpg">
                                <img src="uploads/categories/banner_top_3_img_large.jpg" alt="PC WORKSTATION">
                            </picture>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- 4 ảnh bên dưới -->
    <section class="home-category">
        <div class="container">
            <div class="list-item">
                <div class="category-item col-lg col-md-6 col-6">
                    <div class="category-item--inner">
                        <div class="category-item--image">
                            <a href="/views/user/pages/build-pc.php" aria-label="Tư vấn build PC">
                                <img class="lazyload" data-src="uploads/categories/categorybanner_1_img.jpg" src="uploads/categories/categorybanner_1_img.jpg" alt="Tư vấn build PC">
                            </a>
                        </div>
                        
                    </div>
                </div>
                <div class="category-item col-lg col-md-6 col-6">
                    <div class="category-item--inner">
                        <div class="category-item--image">
                            <a href="/views/user/pages/products.php?category=pc-graphics" aria-label="PC đồ họa">
                                <img class="lazyload" data-src="uploads/categories/categorybanner_2_img.jpg" src="uploads/categories/categorybanner_2_img.jpg" alt="PC đồ họa">
                            </a>
                        </div>
                        
                    </div>
                </div>
                <div class="category-item col-lg col-md-6 col-6">
                    <div class="category-item--inner">
                        <div class="category-item--image">
                            <a href="/views/user/pages/products.php?category=pc-office" aria-label="PC văn phòng">
                                <img class="lazyload" data-src="uploads/categories/categorybanner_3_img.jpg" src="uploads/categories/categorybanner_3_img.jpg" alt="PC văn phòng">
                            </a>
                        </div>
                       
                    </div>
                </div>
                <div class="category-item col-lg col-md-6 col-6">
                    <div class="category-item--inner">
                        <div class="category-item--image">
                            <a href="/views/user/pages/products.php?category=monitors" aria-label="Màn hình máy tính">
                                <img class="lazyload" data-src="uploads/categories/categorybanner_4_img.jpg" src="uploads/categories/categorybanner_4_img.jpg" alt="Màn hình máy tính">
                            </a>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Banner chính cải tiến -->
    <section class="hero-section">
        <div class="container-fluid p-0">
            <?php
            // Get banner settings from database
            $bannerSettings = [];
            $bannerCount = 2; // Default count

            try {
                if (isset($pdo)) {
                    // First get banner count
                    $countQuery = $pdo->query("SELECT setting_value FROM Site_Settings WHERE setting_key = 'hero_banner_count'");
                    if ($countQuery && $row = $countQuery->fetch(PDO::FETCH_ASSOC)) {
                        $bannerCount = (int)$row['setting_value'];
                        if ($bannerCount < 1) $bannerCount = 1;
                        if ($bannerCount > 5) $bannerCount = 5;
                    }
                    
                    // Now get all banner settings
                    $settingsQuery = $pdo->query("SELECT setting_key, setting_value FROM Site_Settings WHERE setting_group = 'banners'");
                    if ($settingsQuery) {
                        while ($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) {
                            $bannerSettings[$row['setting_key']] = $row['setting_value'];
                        }
                    }
                }
            } catch (Exception $e) {
                // Silent fail - use defaults
            }

            // Default banner values if not found in database
            $defaultBanners = [
                'hero_banner_1_image' => '/assets/img/banners/hero-1.jpg',
                'hero_banner_1_title' => 'Linh kiện máy tính <br>chất lượng cao',
                'hero_banner_1_subtitle' => 'Khám phá các linh kiện máy tính cao cấp với hiệu suất vượt trội và độ bền cao',
                'hero_banner_1_badge' => 'Wistron 2025',
                'hero_banner_2_image' => '/assets/img/banners/hero-2.jpg',
                'hero_banner_2_title' => 'Nâng cấp Gaming <br>tối ưu hiệu suất',
                'hero_banner_2_subtitle' => 'Linh kiện cao cấp dành cho game thủ với hiệu năng xử lý mạnh mẽ và làm mát hiệu quả',
                'hero_banner_2_badge' => 'Ưu đãi đặc biệt',
                'hero_banner_3_image' => '/assets/img/banners/hero-3.jpg',
                'hero_banner_3_title' => 'Linh kiện mới nhất <br>công nghệ hàng đầu',
                'hero_banner_3_subtitle' => 'Trải nghiệm hiệu suất vượt trội với các linh kiện thế hệ mới nhất',
                'hero_banner_3_badge' => 'Mới ra mắt',
                'hero_banner_4_image' => '/assets/img/banners/hero-default.jpg',
                'hero_banner_4_title' => 'Phụ kiện gaming <br>chuyên nghiệp',
                'hero_banner_4_subtitle' => 'Nâng cao trải nghiệm game với phụ kiện được thiết kế cho game thủ',
                'hero_banner_4_badge' => 'Gaming Gear',
                'hero_banner_5_image' => '/assets/img/banners/hero-default.jpg',
                'hero_banner_5_title' => 'Khuyến mãi <br>Giá sốc',
                'hero_banner_5_subtitle' => 'Chương trình giảm giá đặc biệt cho các sản phẩm công nghệ hàng đầu',
                'hero_banner_5_badge' => 'Sale Off 50%'
            ];

            // Merge defaults with actual settings
            foreach ($defaultBanners as $key => $value) {
                if (!isset($bannerSettings[$key])) {
                    $bannerSettings[$key] = $value;
                }
            }
            ?>
            <div class="swiper hero-slider">
                <div class="swiper-wrapper">
                    <?php for ($i = 1; $i <= $bannerCount; $i++): ?>
                    <div class="swiper-slide">
                        <div class="hero-slide" style="background-image: url('<?php echo htmlspecialchars($bannerSettings["hero_banner_{$i}_image"]); ?>');">
                            <div class="container">
                                <div class="hero-content" data-aos="fade-right">
                                    <span class="hero-badge" data-aos="fade-up" data-aos-delay="200"><?php echo htmlspecialchars($bannerSettings["hero_banner_{$i}_badge"]); ?></span>
                                    <h1 class="hero-title" data-aos="fade-up" data-aos-delay="300"><?php echo $bannerSettings["hero_banner_{$i}_title"]; ?></h1>
                                    <p class="hero-subtitle" data-aos="fade-up" data-aos-delay="400"><?php echo htmlspecialchars($bannerSettings["hero_banner_{$i}_subtitle"]); ?></p>
                                    <div data-aos="fade-up" data-aos-delay="500">
                                        <?php if ($i % 2 == 1): ?>
                                        <a href="/views/user/pages/products.php?filter=new" class="btn btn-primary btn-lg me-2">Mua ngay</a>
                                        <a href="/views/user/pages/products.php" class="btn btn-outline-light btn-lg btn-hover-white">Xem thêm</a>
                                        <?php else: ?>
                                        <a href="/views/user/pages/products.php?filter=sale" class="btn btn-danger btn-lg animate__animated animate__fadeInUp animate__delay-2s">Xem ngay</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
                <!-- Add pagination and navigation -->
                <div class="swiper-pagination"></div>
                <div class="swiper-button-prev"></div>
                <div class="swiper-button-next"></div>
            </div>
        </div>
    </section>

    <!-- Thêm vùng khuyến mãi "SHOCK NHẤT" -->
    <?php include 'khuyenmai.php'; ?>

    <!-- Sản phẩm nổi bật -->
    <section class="featured-products py-5 bg-light">
        <div class="container">
            <div class="section-heading text-center mb-4" data-aos="fade-up">
                <h2 class="section-title">Sản Phẩm Nổi Bật</h2>
                <p class="section-subtitle">Linh kiện chất lượng cao từ Wistron</p>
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
                        
                        if (!empty($product['sale_price']) && $product['sale_price'] > 0 && $product['sale_price'] < $product['price']) {
                            if (!empty($product['sale_start_date']) && !empty($product['sale_end_date'])) {
                                $saleStartDate = strtotime($product['sale_start_date']);
                                $saleEndDate = strtotime($product['sale_end_date']);
                                
                                if ($now >= $saleStartDate && $now <= $saleEndDate) {
                                    $saleActive = true;
                                }
                            } else {
                                $saleActive = true;
                            }
                        }
                        
                        // Tính phần trăm giảm giá nếu có
                        $discountPercent = 0;
                        $saveAmount = 0;
                        if ($saleActive && $product['sale_price'] < $product['price']) {
                            $discountPercent = round(($product['price'] - $product['sale_price']) / $product['price'] * 100);
                            $saveAmount = $product['price'] - $product['sale_price'];
                        }
                        
                        echo '<div class="col-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="' . ($index * 50) . '">';
                        echo '<div class="product-card h-100 ' . ($saleActive ? 'on-sale' : '') . '">';
                        
                        // Ảnh sản phẩm
                        echo '<div class="product-img">';
                        echo '<a href="/views/user/pages/product.php?slug=' . htmlspecialchars($product['slug']) . '">';
                        if (!empty($product['primary_image'])) {
                            echo '<img src="' . htmlspecialchars($product['primary_image']) . '" alt="' . htmlspecialchars($product['name']) . '" class="img-fluid">';
                        } else {
                            echo '<div class="no-image"><i class="bx bx-package"></i></div>';
                        }
                        echo '</a>';
                        
                        // Nhãn sản phẩm mới
                        if ($product['is_new']) {
                            echo '<span class="new-badge">Mới</span>';
                        }
                        
                        // Nhãn sản phẩm nổi bật - nếu có
                        if (isset($product['is_featured']) && $product['is_featured']) {
                            echo '<span class="featured-badge">Nổi bật</span>';
                        }
                        
                        // Nhãn giảm giá
                        if ($saleActive && $discountPercent > 0) {
                            echo '<div class="discount-tag">Giảm ' . $discountPercent . '%</div>';
                        }
                        
                        // Nút hành động
                        // echo '<div class="product-buttons">';
                        // echo '<button class="btn btn-icon add-to-wishlist" data-product-id="' . $product['product_id'] . '"><i class="bx bx-heart"></i></button>';
                        // echo '<button class="btn btn-icon quick-view" data-product-id="' . $product['product_id'] . '"><i class="bx bx-search"></i></button>';
                        // echo '<button class="btn btn-icon add-to-cart" data-product-id="' . $product['product_id'] . '"><i class="bx bx-cart"></i></button>';
                        // echo '</div>';
                        echo '</div>';
                        
                        // Thông tin sản phẩm
                        echo '<div class="product-info">';
                        if (!empty($product['brand_name'])) {
                            echo '<div class="product-brand"><a href="/views/user/pages/brand.php?slug=' . htmlspecialchars($product['brand_slug']) . '">' . htmlspecialchars($product['brand_name']) . '</a></div>';
                        }
                        echo '<h3 class="product-name"><a href="/views/user/pages/product.php?slug=' . htmlspecialchars($product['slug']) . '">' . htmlspecialchars($product['name']) . '</a></h3>';
                        
                        // Giá sản phẩm
                        echo '<div class="product-price">';
                        if ($saleActive) {
                            echo '<div class="price-row">';
                            echo '<span class="current-price">' . number_format($product['sale_price'], 0, ',', '.') . '₫</span>';
                            echo '<span class="old-price">' . number_format($product['price'], 0, ',', '.') . '₫</span>';
                            echo '<span class="discount-percent">-' . $discountPercent . '%</span>';
                            echo '</div>';
                            // echo '<span class="save-amount">Tiết kiệm: ' . number_format($saveAmount, 0, ',', '.') . '₫</span>';
                        } else {
                            echo '<div class="price-row">';
                            echo '<span class="current-price">' . number_format($product['price'], 0, ',', '.') . '₫</span>';
                            echo '</div>';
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

    <!-- Banner quảng cáo với thiết kế hiện đại -->
    <section class="promo-banner py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-md-6" data-aos="fade-right">
                    <div class="promo-item" style="background-image: url('/assets/img/banners/promo-1.jpg');">
                        <div class="promo-overlay"></div>
                        <div class="promo-content">
                            <span class="promo-badge">Enterprise Solutions</span>
                            <h3 class="promo-title">Giải pháp Server</h3>
                            <p class="promo-text">Linh kiện chuyên dụng cho máy chủ và trung tâm dữ liệu</p>
                            <a href="/views/user/pages/products.php?category=server-parts" class="btn btn-outline-light btn-hover-white">
                                <span>Khám phá ngay</span>
                                <i class="bx bx-right-arrow-alt ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6" data-aos="fade-left">
                    <div class="promo-item" style="background-image: url('/assets/img/banners/promo-2.jpg');">
                        <div class="promo-overlay"></div>
                        <div class="promo-content">
                            <span class="promo-badge">Gaming</span>
                            <h3 class="promo-title">Hiệu năng Gaming</h3>
                            <p class="promo-text">Card đồ họa và CPU cao cấp cho trải nghiệm chơi game tuyệt vời</p>
                            <a href="/views/user/pages/products.php?category=gpu" class="btn btn-outline-light btn-hover-white">
                                <span>Nâng cấp ngay</span>
                                <i class="bx bx-right-arrow-alt ms-2"></i>
                            </a>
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
                <p class="section-subtitle">Linh kiện mới nhất từ Wistron và các thương hiệu hàng đầu</p>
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
                            
                            if (!empty($product['sale_price']) && $product['sale_price'] > 0 && $product['sale_price'] < $product['price']) {
                                if (!empty($product['sale_start_date']) && !empty($product['sale_end_date'])) {
                                    $saleStartDate = strtotime($product['sale_start_date']);
                                    $saleEndDate = strtotime($product['sale_end_date']);
                                    
                                    if ($now >= $saleStartDate && $now <= $saleEndDate) {
                                        $saleActive = true;
                                    }
                                } else {
                                    $saleActive = true;
                                }
                            }
                            
                            // Tính phần trăm giảm giá nếu có
                            $discountPercent = 0;
                            $saveAmount = 0;
                            if ($saleActive && $product['sale_price'] < $product['price']) {
                                $discountPercent = round(($product['price'] - $product['sale_price']) / $product['price'] * 100);
                                $saveAmount = $product['price'] - $product['sale_price'];
                            }
                            
                            echo '<div class="swiper-slide">';
                            echo '<div class="product-card h-100 ' . ($saleActive ? 'on-sale' : '') . '">';
                            
                            // Ảnh sản phẩm
                            echo '<div class="product-img">';
                            echo '<a href="/views/user/pages/product.php?slug=' . htmlspecialchars($product['slug']) . '">';
                            if (!empty($product['primary_image'])) {
                                echo '<img src="' . htmlspecialchars($product['primary_image']) . '" alt="' . htmlspecialchars($product['name']) . '" class="img-fluid">';
                            } else {
                                echo '<div class="no-image"><i class="bx bx-package"></i></div>';
                            }
                            echo '</a>';
                            
                            // Nhãn sản phẩm mới
                            if ($product['is_new']) {
                                echo '<span class="new-badge">Mới</span>';
                            }
                            
                            // Nhãn sản phẩm nổi bật - nếu có
                            if (isset($product['is_featured']) && $product['is_featured']) {
                                echo '<span class="featured-badge">Nổi bật</span>';
                            }
                            
                            // Nhãn giảm giá
                            if ($saleActive && $discountPercent > 0) {
                                echo '<div class="discount-tag">Giảm ' . $discountPercent . '%</div>';
                            }
                            
                            // Nút hành động
                            // echo '<div class="product-buttons">';
                            // echo '<button class="btn btn-icon add-to-wishlist" data-product-id="' . $product['product_id'] . '"><i class="bx bx-heart"></i></button>';
                            // echo '<button class="btn btn-icon quick-view" data-product-id="' . $product['product_id'] . '"><i class="bx bx-search"></i></button>';
                            // echo '<button class="btn btn-icon add-to-cart" data-product-id="' . $product['product_id'] . '"><i class="bx bx-cart"></i></button>';
                            // echo '</div>';
                            echo '</div>';
                            
                            // Thông tin sản phẩm
                            echo '<div class="product-info">';
                            if (!empty($product['brand_name'])) {
                                echo '<div class="product-brand"><a href="/views/user/pages/products.php?brand=' . htmlspecialchars($product['brand_slug']) . '">' . htmlspecialchars($product['brand_name']) . '</a></div>';
                            }
                            echo '<h3 class="product-name"><a href="/views/user/pages/product.php?slug=' . htmlspecialchars($product['slug']) . '">' . htmlspecialchars($product['name']) . '</a></h3>';
                            
                            // Giá sản phẩm
                            echo '<div class="product-price">';
                            if ($saleActive) {
                                echo '<div class="price-row">';
                                echo '<span class="current-price">' . number_format($product['sale_price'], 0, ',', '.') . '₫</span>';
                                echo '<span class="old-price">' . number_format($product['price'], 0, ',', '.') . '₫</span>';
                                echo '<span class="discount-percent">-' . $discountPercent . '%</span>';
                                echo '</div>';
                                
                            } else {
                                echo '<div class="price-row">';
                                echo '<span class="current-price">' . number_format($product['price'], 0, ',', '.') . '₫</span>';
                                echo '</div>';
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
                <h2 class="section-title">Đối Tác Của Chúng Tôi</h2>
                <p class="section-subtitle">Wistron hợp tác với các thương hiệu hàng đầu</p>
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
                            echo '<a href="/views/user/pages/products.php?brand=' . htmlspecialchars($brand['slug']) . '" class="brand-item">';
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
                <h2 class="section-title">Bài Viết Công Nghệ</h2>
                <p class="section-subtitle">Tin tức, đánh giá và mẹo về công nghệ và linh kiện máy tính</p>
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
                            echo '<div class="blog-category"><a href="/views/user/pages/articles.php?category=' . htmlspecialchars($post['category_slug']) . '">' . htmlspecialchars($post['category_name']) . '</a></div>';
                        }
                        echo '<h3 class="blog-title"><a href="/views/user/pages/article-detail.php?slug=' . htmlspecialchars($post['slug']) . '">' . htmlspecialchars($post['title']) . '</a></h3>';
                        echo '<p class="blog-summary">' . (strlen($post['summary']) > 100 ? substr(htmlspecialchars($post['summary']), 0, 100) . '...' : htmlspecialchars($post['summary'])) . '</p>';
                        echo '<div class="blog-meta">';
                        echo '<span><i class="bx bx-calendar me-1"></i>' . $publishDate->format('d/m/Y') . '</span>';
                        echo '<span><i class="bx bx-user me-1"></i>' . htmlspecialchars($author) . '</span>';
                        echo '</div>';
                        echo '<a href="/views/user/pages/article-detail.php?slug=' . htmlspecialchars($post['slug']) . '" class="blog-link">Đọc tiếp <i class="bx bx-right-arrow-alt"></i></a>';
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
                <a href="/views/user/pages/articles.php" class="btn btn-outline-primary btn-hover-fill">Xem tất cả bài viết</a>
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
                        <h3 class="feature-title">Bảo hành chính hãng</h3>
                        <p class="feature-desc">Tất cả sản phẩm được bảo hành chính hãng từ 12 đến 36 tháng</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="bx bx-check-shield"></i>
                        </div>
                        <h3 class="feature-title">Kiểm tra kỹ thuật</h3>
                        <p class="feature-desc">Linh kiện được kiểm tra chất lượng kỹ lưỡng trước khi giao</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="bx bx-support"></i>
                        </div>
                        <h3 class="feature-title">Hỗ trợ kỹ thuật</h3>
                        <p class="feature-desc">Đội ngũ kỹ thuật viên giàu kinh nghiệm hỗ trợ 24/7</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="bx bx-refresh"></i>
                        </div>
                        <h3 class="feature-title">Đổi trả 30 ngày</h3>
                        <p class="feature-desc">Chính sách đổi trả linh hoạt nếu sản phẩm có lỗi từ nhà sản xuất</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter Section -->
    <section class="newsletter-section py-5 bg-light">
        <div class="container">
            <div class="newsletter-container" data-aos="fade-up">
                <div class="row g-0">
                    <div class="col-lg-6">
                        <div class="newsletter-content">
                            <h2 class="newsletter-title">Cập nhật công nghệ mới</h2>
                            <p class="newsletter-text">Đăng ký nhận thông tin về linh kiện mới nhất và khuyến mãi đặc biệt từ Wistron</p>
                            <form class="newsletter-form">
                                <div class="input-group">
                                    <input type="email" class="form-control" placeholder="Email của bạn" required>
                                    <button class="btn btn-primary" type="submit">Đăng ký ngay</button>
                                </div>
                                <div class="form-check mt-3">
                                    <input class="form-check-input" type="checkbox" id="newsletterAgree" required>
                                    <label class="form-check-label" for="newsletterAgree">
                                        Tôi đồng ý với <a href="/chinh-sach-bao-mat">chính sách bảo mật</a>
                                    </label>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="col-lg-6 d-none d-lg-block">
                        <div class="newsletter-image">
                            <img src="/assets/img/newsletter-bg.jpg" alt="Newsletter" class="img-fluid">
                        </div>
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

<!-- Modal quick view sản phẩm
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
</div> -->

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
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const productId = this.getAttribute('data-product-id');
            
            // Clear previous content and show loader
            quickViewContent.innerHTML = `
                <div class="d-flex justify-content-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Đang tải...</span>
                    </div>
                    <p class="ms-3 mb-0">Đang tải thông tin sản phẩm...</p>
                </div>
            `;
            
            // Show modal
            quickViewModal.show();
            
            // Fetch product data
            fetch(`/api/user/products.php?action=quick-view&id=${productId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.status === 'success') {
                        quickViewContent.innerHTML = data.html;
                        
                        // Add a small delay to ensure DOM is updated
                        setTimeout(() => {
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
                        }, 100);
                    } else {
                        quickViewContent.innerHTML = `
                            <div class="text-center py-4">
                                <i class="bx bx-error-circle fs-1 text-danger"></i>
                                <p class="mt-2">Không thể tải thông tin sản phẩm</p>
                                <p class="text-muted">${data.message || 'Đã xảy ra lỗi'}</p>
                                <button class="btn btn-primary mt-2" data-bs-dismiss="modal">Đóng</button>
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
                            <button class="btn btn-primary mt-2" data-bs-dismiss="modal">Đóng</button>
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

    // Hàm thêm sản phẩm vào giỏ hàng - cải thiện phản hồi người dùng
    function addToCart(productId, quantity = 1, button = null) {
        // Lưu trạng thái ban đầu của nút nếu có
        let originalContent = '';
        if (button) {
            originalContent = button.innerHTML;
            button.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i>';
            button.disabled = true;
        }
        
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
                
                // Hiệu ứng thành công nếu có nút
                if (button) {
                    button.innerHTML = '<i class="bx bx-check"></i>';
                    setTimeout(() => {
                        button.innerHTML = originalContent;
                        button.disabled = false;
                    }, 1000);
                }
                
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
                // Khôi phục nút nếu có
                if (button) {
                    button.innerHTML = originalContent;
                    button.disabled = false;
                }
                
                handleApiError(result);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            
            // Khôi phục nút nếu có
            if (button) {
                button.innerHTML = originalContent;
                button.disabled = false;
            }
            
            Swal.fire({
                title: 'Lỗi!',
                text: 'Đã xảy ra lỗi, vui lòng thử lại sau',
                icon: 'error',
            });
        });
    }

    // Cập nhật sự kiện cho nút add-to-cart
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const productId = this.getAttribute('data-product-id');
            addToCart(productId, 1, this);
        });
    });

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

    // Initial counts refresh
    refreshCartCount();
    refreshWishlistCount();
});
</script>

<!-- JavaScript cập nhật để điều chỉnh Owl Carousel -->
<script>
$(document).ready(function(){
    $('.slider-owl').owlCarousel({
        items: 1,
        loop: true,
        margin: 0,
        nav: true,
        dots: true,
        autoplay: true,
        autoplayTimeout: 5000,
        autoplayHoverPause: true,
        navText: ['<i class="fas fa-chevron-left"></i>', '<i class="fas fa-chevron-right"></i>'],
        responsive: {
            0: {
                items: 1
            }
        },
        lazyLoad: true,
        smartSpeed: 800,
        animateOut: 'fadeOut',
        animateIn: 'fadeIn'
    });
    
    // Tạo hiệu ứng fade in cho slide đầu tiên
    setTimeout(function() {
        $('.slider-owl .owl-item.active').addClass('animated');
    }, 100);
    
    // Xử lý khi thay đổi slide
    $('.slider-owl').on('changed.owl.carousel', function(event) {
        setTimeout(function() {
            $('.slider-owl .owl-item.active').addClass('animated');
        }, 100);
    });
    
    // Đảm bảo tính responsive khi thay đổi kích thước màn hình
    $(window).resize(function() {
        $('.slider-owl').trigger('refresh.owl.carousel');
    });
});
</script>
</rewritten_file>