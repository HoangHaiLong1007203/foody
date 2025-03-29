<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <?php 
    // Get site settings from database
    $siteName = " Wistron "; // Default name
    $siteLogoPath = "/assets/img/favicon.ico"; // Default favicon path
    $pageTitle = isset($pageTitle) ? $pageTitle : 'Mua sắm trực tuyến';
    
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
    
    <title><?php echo htmlspecialchars($pageTitle); ?> | <?php echo htmlspecialchars($siteName); ?></title>
    
    <!-- Favicon - Sử dụng cùng logo từ SQL -->
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($siteLogoPath); ?>">
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($siteLogoPath); ?>">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($siteLogoPath); ?>">
    
    <!-- Meta Tags -->
    <meta name="description" content="<?php echo htmlspecialchars($siteName); ?> - Mua sắm trực tuyến sản phẩm chất lượng cao">
    <meta name="author" content="<?php echo htmlspecialchars($siteName); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?> | <?php echo htmlspecialchars($siteName); ?>">
    <meta property="og:site_name" content="<?php echo htmlspecialchars($siteName); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($siteLogoPath); ?>">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@300;400;500;600;700&family=Nunito:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Boxicons -->
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css">
    
    <!-- AOS - Animate On Scroll -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/assets/user/css/style.css">
    
    <!-- Theme Color -->
    <meta name="theme-color" content="#1e88e5">
    
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <?php if(isset($pageCSS)): ?>
    <link rel="stylesheet" href="<?php echo $pageCSS; ?>">
    <?php endif; ?>
    
    <style>
        :root {
            --primary-color: #1e88e5;
            --primary-dark: #0d47a1;
            --primary-light: #64b5f6;
            --secondary-color: #6c757d;
            --success-color: #4caf50;
            --info-color: #00bcd4;
            --warning-color: #ff9800;
            --danger-color: #f44336;
            --dark-color: #212121;
            --light-color: #f5f5f5;
            --body-bg: #f8f9fa;
            --body-color: #212121;
            --gradient-primary: linear-gradient(45deg, #1e88e5, #42a5f5);
            --gradient-success: linear-gradient(45deg, #4caf50, #81c784);
            --gradient-info: linear-gradient(45deg, #00bcd4, #4dd0e1);
            --gradient-warning: linear-gradient(45deg, #ff9800, #ffb74d);
            --gradient-danger: linear-gradient(45deg, #f44336, #e57373);
        }
        
        body {
            font-family: 'Quicksand', sans-serif;
            background-color: var(--body-bg);
            color: var(--body-color);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            letter-spacing: -0.1px;
        }
        
        h1, h2, h3, h4, h5, h6, .section-title, .hero-title, .promo-title, .banner-title {
            font-family: 'Nunito', sans-serif;
            font-weight: 600;
            letter-spacing: -0.3px;
            line-height: 1.4;
        }
        
        /* Font mượt mà cho tất cả các tiêu đề và văn bản */
        .promo-title, .promo-text, .promo-badge,
        .section-title, .section-subtitle,
        .hero-title, .hero-subtitle, .banner-title, .banner-subtitle {
            font-family: 'Quicksand', 'Nunito', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        .btn {
            font-weight: 500;
            padding: 0.5rem 1.25rem;
            border-radius: 0.375rem;
            transition: all 0.3s ease;
            font-family: 'Quicksand', sans-serif;
            letter-spacing: 0;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #0b5ed7;
            border-color: #0a58ca;
        }
        
        .navbar-brand {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1.6rem;
        }
        
        .dropdown-menu {
            border-radius: 0.375rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            border: none;
        }
        
        .card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        /* Preloader */
        .preloader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: opacity 0.5s ease, visibility 0.5s ease;
        }
        
        .preloader.fade-out {
            opacity: 0;
            visibility: hidden;
        }
        
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid rgba(13, 110, 253, 0.1);
            border-radius: 50%;
            border-left-color: var(--primary-color);
            animation: spin 1s ease infinite;
        }
        
        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }
        
        /* Cải thiện hiển thị avatar */
        .avatar-image {
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .nav-icon {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Cải thiện hiển thị badge số lượng */
        .badge-counter {
            position: absolute;
            top: -8px;
            right: -8px;
            min-width: 18px;
            height: 18px;
            font-size: 10px;
            font-weight: 600;
            border-radius: 50%;
            background-color: var(--danger-color);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            z-index: 2;
        }
        
        /* CSS cho Font mượt mà */
        .section-title, .promo-title, .hero-title, .banner-title {
            font-weight: 600;
            line-height: 1.3;
            margin-bottom: 0.5rem;
            position: relative;
        }
        
        .section-subtitle, .promo-text, .hero-subtitle, .banner-subtitle {
            font-weight: 400;
            line-height: 1.7;
            opacity: 0.9;
            font-size: 1.05rem;
        }
        
        /* Hiệu ứng smooth cho các element */
        .btn, .card, .nav-link, .dropdown-item {
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }
        
        /* Cải thiện navbar brand */
        .navbar-brand {
            font-family: 'Nunito', sans-serif;
            font-weight: 700;
            font-size: 1.6rem;
            letter-spacing: -0.5px;
        }
        
        /* Kích thước logo được tối ưu */
        .preloader-logo {
            height: 60px;
            width: auto;
            max-width: 180px;
            object-fit: contain;
            margin: 0 auto;
            border-radius: 8px;
            background-color: rgba(255,255,255,0.9);
            padding: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        /* Logo trong preloader */
        .logo-preloader {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        /* Ảnh logo trong navbar */
        .logo-image img {
            width: auto;
            height: 36px;
            object-fit: contain;
            vertical-align: middle;
        }
        
        /* Responsive logo size */
        @media (max-width: 576px) {
            .preloader-logo {
                height: 50px;
                max-width: 150px;
            }
            
            .logo-image img {
                height: 30px;
            }
        }
        
        @media (min-width: 992px) {
            .logo-image img {
                height: 40px;
            }
        }
        
        /* Hiệu ứng nổi cho logo */
        .logo-image img, .preloader-logo {
            transition: all 0.3s ease;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }
        
        .logo-image:hover img {
            transform: translateY(-2px);
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.15));
        }
    </style>
</head>

<body>
    <!-- Enhanced Preloader -->

    <!-- <div class="preloader">
        <div class="preloader-content">
            <div class="spinner-wave">
                <div></div>
                <div></div>
                <div></div>
                <div></div>
                <div></div>
            </div>
            <div class="logo-preloader mt-4">
                <img src="<?php echo htmlspecialchars($siteLogoPath); ?>" alt="<?php echo htmlspecialchars($siteName); ?> Logo" class="preloader-logo">
                <div class="loading-text mt-2">
                    <span>Đ</span>
                    <span>a</span>
                    <span>n</span>
                    <span>g</span>
                    <span>&nbsp;</span>
                    <span>t</span>
                    <span>ả</span>
                    <span>i</span>
                    <span>.</span>
                    <span>.</span>
                    <span>.</span>
                </div>
            </div>
        </div>
    </div> -->

    <!-- Main content wrapper -->
    <div class="main-wrapper">
        <!-- Layout wrapper -->
        <div class="layout-wrapper">
            <div class="layout-container">
                <!-- Background elements -->
                <div class="bg-elements">
                    <div class="bg-shape shape-1"></div>
                    <div class="bg-shape shape-2"></div>
                    <div class="bg-shape shape-3"></div>
                </div> 