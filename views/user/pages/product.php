<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Lấy slug từ URL
    $slug = isset($_GET['slug']) ? $_GET['slug'] : '';
    
    if (empty($slug)) {
        header('Location: /views/user/pages/products.php');
        exit;
    }
    
    // Lấy thông tin sản phẩm
    $product = getProductBySlug($slug);
    
    if (!$product) {
        include_once __DIR__ . '/../layouts/header.php';
        include_once __DIR__ . '/../layouts/navbar.php';
        echo '<div class="container my-5 text-center">
                <h1 class="mb-4">Sản phẩm không tồn tại</h1>
                <p>Sản phẩm bạn đang tìm kiếm không tồn tại hoặc đã bị xóa.</p>
                <a href="/views/user/pages/products.php" class="btn btn-primary mt-3">Quay lại trang sản phẩm</a>
              </div>';
        include_once __DIR__ . '/../layouts/footer.php';
        exit;
    }
    
    // Lấy danh sách hình ảnh sản phẩm
    $productImages = getProductImages($product['product_id']);
    
    // Lấy danh sách biến thể sản phẩm
    $productVariants = getProductVariants($product['product_id']);
    
    // Lấy đánh giá sản phẩm
    $productReviews = getProductReviews($product['product_id']);
    
    // Lấy thống kê đánh giá
    $ratingStats = getRatingStats($product['product_id']);
    
    // Lấy sản phẩm liên quan
    $relatedProducts = getRelatedProducts($product['product_id'], $product['category_id']);
    
    // Kiểm tra trạng thái giảm giá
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
    
    // Kiểm tra xem sản phẩm có trong wishlist không
    $inWishlist = false;
    if (isset($_SESSION['user_id'])) {
        $inWishlist = isProductInWishlist($_SESSION['user_id'], $product['product_id']);
    }
    
    // Tăng lượt xem
    $stmt = $pdo->prepare("UPDATE Products SET views = views + 1 WHERE product_id = ?");
    $stmt->execute([$product['product_id']]);
    
    // Xử lý form thêm vào giỏ hàng
    $successMessage = '';
    $errorMessage = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Xử lý yêu cầu thêm vào danh sách yêu thích (Ajax)
        if (isset($_POST['action']) && $_POST['action'] === 'toggle_wishlist') {
            // Kiểm tra đăng nhập
            if (!isset($_SESSION['user_id'])) {
                // Trả về kết quả dạng JSON cho Ajax
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'error' => 'login_required',
                    'message' => 'Vui lòng đăng nhập để sử dụng tính năng này'
                ]);
                exit;
            }
            
            $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
            
            if ($productId <= 0) {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'message' => 'ID sản phẩm không hợp lệ'
                ]);
                exit;
            }
            
            try {
                // Kiểm tra xem sản phẩm đã có trong wishlist chưa
                $stmt = $pdo->prepare("SELECT wishlist_id FROM Wishlist WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$_SESSION['user_id'], $productId]);
                $existingWishlist = $stmt->fetch();
                
                if ($existingWishlist) {
                    // Nếu đã có trong wishlist thì xóa
                    $stmt = $pdo->prepare("DELETE FROM Wishlist WHERE wishlist_id = ?");
                    $stmt->execute([$existingWishlist['wishlist_id']]);
                    
                    header('Content-Type: application/json');
                    echo json_encode([
                        'status' => 'success',
                        'added' => false,
                        'message' => 'Đã xóa khỏi danh sách yêu thích'
                    ]);
                    exit;
                } else {
                    // Nếu chưa có thì thêm vào wishlist
                    $stmt = $pdo->prepare("INSERT INTO Wishlist (user_id, product_id, created_at) VALUES (?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], $productId]);
                    
                    header('Content-Type: application/json');
                    echo json_encode([
                        'status' => 'success',
                        'added' => true,
                        'message' => 'Đã thêm vào danh sách yêu thích'
                    ]);
                    exit;
                }
            } catch (PDOException $e) {
                error_log("Wishlist error: " . $e->getMessage());
                
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Đã xảy ra lỗi khi cập nhật danh sách yêu thích'
                ]);
                exit;
            }
        }
        
        // Xử lý form thêm vào giỏ hàng
        if (isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
            if (!isset($_SESSION['user_id'])) {
                $errorMessage = 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng';
            } else {
                $productId = $_POST['product_id'];
                $variantId = isset($_POST['variant_id']) && !empty($_POST['variant_id']) ? $_POST['variant_id'] : null;
                $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
                
                if ($quantity <= 0) {
                    $errorMessage = 'Số lượng không hợp lệ';
                } else {
                    // Kiểm tra tồn kho
                    $stock = 0;
                    
                    if ($variantId) {
                        // Lấy tồn kho của biến thể
                        $stmt = $pdo->prepare("SELECT stock FROM Product_Variants WHERE variant_id = ?");
                        $stmt->execute([$variantId]);
                        $stock = $stmt->fetchColumn();
                    } else {
                        // Lấy tồn kho của sản phẩm chính
                        $stock = $product['stock'];
                    }
                    
                    if ($quantity > $stock) {
                        $errorMessage = 'Số lượng vượt quá tồn kho';
                    } else {
                        // Kiểm tra xem sản phẩm đã có trong giỏ hàng chưa
                        $stmt = $pdo->prepare("
                            SELECT cart_id, quantity FROM Cart 
                            WHERE user_id = ? AND product_id = ? AND variant_id " . ($variantId ? "= ?" : "IS NULL")
                        );
                        
                        if ($variantId) {
                            $stmt->execute([$_SESSION['user_id'], $productId, $variantId]);
                        } else {
                            $stmt->execute([$_SESSION['user_id'], $productId]);
                        }
                        
                        $existingItem = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($existingItem) {
                            // Cập nhật số lượng
                            $newQuantity = $existingItem['quantity'] + $quantity;
                            
                            if ($newQuantity > $stock) {
                                $errorMessage = 'Tổng số lượng vượt quá tồn kho';
                            } else {
                                $stmt = $pdo->prepare("
                                    UPDATE Cart 
                                    SET quantity = ?, updated_at = NOW() 
                                    WHERE cart_id = ?
                                ");
                                $stmt->execute([$newQuantity, $existingItem['cart_id']]);
                                
                                $successMessage = 'Đã cập nhật số lượng sản phẩm trong giỏ hàng';
                            }
                        } else {
                            // Thêm mới vào giỏ hàng
                            $stmt = $pdo->prepare("
                                INSERT INTO Cart (user_id, product_id, variant_id, quantity, created_at) 
                                VALUES (?, ?, ?, ?, NOW())
                            ");
                            
                            if ($variantId) {
                                $stmt->execute([$_SESSION['user_id'], $productId, $variantId, $quantity]);
                            } else {
                                $stmt->execute([$_SESSION['user_id'], $productId, null, $quantity]);
                            }
                            
                            $successMessage = 'Đã thêm sản phẩm vào giỏ hàng';
                        }
                    }
                }
            }
        }
    }
    
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = $product['name'] . " - WebSaler";

// Thêm thông tin metadata cho SEO
$pageMetaDescription = !empty($product['meta_description']) ? $product['meta_description'] : $product['short_description'];
$pageMetaKeywords = $product['name'] . ", " . $product['category_name'] . ", " . $product['brand_name'];

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<!-- CSS nâng cao cho trang chi tiết sản phẩm -->
<style>
    .product-page {
        background-color: #f8f9fa;
    }

    .product-gallery {
        background-color: #fff;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        padding: 15px;
    }

    .product-main-image {
        display: none;
        height: 400px;
        text-align: center;
        position: relative;
        overflow: hidden;
        border-radius: 4px;
        margin-bottom: 15px;
    }

    .product-main-image.active {
        display: block;
    }

    .product-main-image img {
        max-height: 400px;
        width: auto;
        max-width: 100%;
        margin: 0 auto;
        object-fit: contain;
    }

    .product-gallery-thumbs .product-thumb {
        cursor: pointer;
        border: 2px solid #eee;
        border-radius: 4px;
        overflow: hidden;
        height: 80px;
        transition: all 0.3s;
    }

    .product-gallery-thumbs .product-thumb.active,
    .product-gallery-thumbs .product-thumb:hover {
        border-color: #007bff;
    }

    .product-gallery-thumbs .product-thumb img {
        height: 100%;
        width: 100%;
        object-fit: cover;
    }

    .product-info {
        background-color: #fff;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 15px rgba(0,0,0,0.05);
    }

    .product-title {
        font-size: 24px;
        font-weight: 600;
        margin-bottom: 10px;
    }

    .product-brand a {
        color: #6c757d;
        font-size: 14px;
        text-decoration: none;
    }

    .product-brand a:hover {
        color: #007bff;
    }

    .product-rating {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .product-price-wrapper {
        margin: 15px 0;
    }

    .product-discount {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 5px;
    }

    .old-price {
        text-decoration: line-through;
        color: #6c757d;
        font-size: 16px;
    }

    .discount-percent {
        background-color: #dc3545;
        color: white;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
    }

    .product-price {
        font-size: 26px;
        font-weight: 600;
        color: #dc3545;
    }

    .product-short-desc {
        color: #6c757d;
        margin-bottom: 20px;
        line-height: 1.6;
    }

    .product-quantity-wrapper {
        margin-bottom: 20px;
    }

    .quantity-control {
        display: flex;
        align-items: center;
        max-width: 120px;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        border: 1px solid #dee2e6;
    }
    
    .quantity-control .btn {
        width: 38px;
        height: 38px;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #f8f9fa;
        border: none;
        transition: all 0.2s ease;
        z-index: 1;
    }
    
    .quantity-control .btn:hover {
        background-color: #e9ecef;
        color: #007bff;
    }
    
    .quantity-control .btn:active {
        background-color: #007bff;
        color: white;
        transform: scale(0.95);
    }
    
    .quantity-control .btn:focus {
        box-shadow: none;
    }
    
    .quantity-input {
        width: 44px;
        text-align: center;
        border: none;
        font-weight: 600;
        background-color: white;
    }
    
    .quantity-input:focus {
        outline: none;
        box-shadow: none;
    }
    
    .quantity-input::-webkit-inner-spin-button, 
    .quantity-input::-webkit-outer-spin-button { 
        -webkit-appearance: none;
        margin: 0;
    }
    
    .quantity-input[type=number] {
        -moz-appearance: textfield;
    }
    
    .stock-info {
        margin-left: 15px;
        font-size: 14px;
        display: flex;
        align-items: center;
    }
    
    .stock-info i {
        margin-right: 4px;
    }
    
    .stock-info .text-success {
        color: #28a745 !important;
    }
    
    .stock-info .text-danger {
        color: #dc3545 !important;
    }

    .product-actions {
        margin-bottom: 20px;
    }

    .product-meta {
        font-size: 14px;
        color: #6c757d;
        padding-top: 15px;
        border-top: 1px solid #eee;
    }

    .product-meta a {
        color: #007bff;
        text-decoration: none;
    }

    .product-tabs {
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        overflow: hidden;
    }

    .product-tabs .nav-link {
        padding: 15px 20px;
        font-weight: 500;
        color: #495057;
    }

    .product-tabs .nav-link.active {
        font-weight: 600;
        color: #007bff;
    }

    .product-description {
        line-height: 1.7;
    }

    .review-summary {
        background-color: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
    }

    .rating-average h2 {
        font-size: 36px;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .rating-bar {
        margin-bottom: 10px;
    }

    .review-item {
        padding: 15px;
        border-radius: 8px;
        background-color: #f8f9fa;
        margin-bottom: 15px;
    }

    .reviewer-name {
        font-weight: 600;
    }

    .review-title {
        margin-top: 10px;
        font-weight: 600;
    }

    .review-content {
        margin-top: 10px;
        color: #6c757d;
    }

    .review-images img {
        border-radius: 4px;
        cursor: pointer;
    }

    .related-products {
        margin-top: 40px;
    }

    .section-title {
        position: relative;
        font-size: 24px;
        font-weight: 600;
        margin-bottom: 30px;
        padding-bottom: 10px;
    }

    .section-title:after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 50px;
        height: 3px;
        background-color: #007bff;
    }

    @media (max-width: 991.98px) {
        .product-main-image {
            height: 350px;
        }
    }

    @media (max-width: 767.98px) {
        .product-main-image {
            height: 300px;
        }
        
        .product-title {
            font-size: 20px;
        }
        
        .product-price {
            font-size: 22px;
        }
    }

    /* Nâng cấp CSS biến thể sản phẩm */
    .product-variants {
        margin-bottom: 25px;
    }
    
    .variant-group {
        margin-bottom: 20px;
    }
    
    .variant-label {
        display: block;
        font-weight: 600;
        margin-bottom: 10px;
        font-size: 15px;
    }
    
    .variant-options {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    /* Biến thể màu sắc */
    .color-option {
        position: relative;
        width: 42px;
        height: 42px;
        border-radius: 50%;
        cursor: pointer;
        overflow: hidden;
        border: 1px solid #ddd;
        transition: all 0.3s;
    }
    
    .color-option.selected {
        border: 2px solid #007bff;
    }
    
    .color-option img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .color-option .color-name {
        position: absolute;
        bottom: -30px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(0,0,0,0.7);
        color: white;
        font-size: 11px;
        padding: 3px 8px;
        border-radius: 10px;
        white-space: nowrap;
        opacity: 0;
        transition: all 0.3s;
        pointer-events: none;
    }
    
    .color-option:hover .color-name {
        bottom: -25px;
        opacity: 1;
    }
    
    /* Biến thể dạng nút */
    .variant-btn {
        padding: 8px 14px;
        border: 1px solid #ddd;
        border-radius: 6px;
        background: #fff;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .variant-btn:hover {
        border-color: #aaa;
    }
    
    .variant-btn.selected {
        border-color: #007bff;
        background-color: #007bff;
        color: white;
    }
    
    .variant-btn.disabled {
        opacity: 0.6;
        cursor: not-allowed;
        text-decoration: line-through;
    }
    
    /* Tooltip cho biến thể */
    .variant-tooltip {
        position: relative;
    }
    
    .variant-tooltip .tooltip-content {
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(0,0,0,0.8);
        color: white;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 12px;
        white-space: nowrap;
        visibility: hidden;
        opacity: 0;
        transition: all 0.3s;
        z-index: 1000;
        margin-bottom: 5px;
    }
    
    .variant-tooltip .tooltip-content:after {
        content: '';
        position: absolute;
        top: 100%;
        left: 50%;
        transform: translateX(-50%);
        border-width: 5px;
        border-style: solid;
        border-color: rgba(0,0,0,0.8) transparent transparent transparent;
    }
    
    .variant-tooltip:hover .tooltip-content {
        visibility: visible;
        opacity: 1;
    }
    
    /* Đổi variant dạng select cho trường hợp có nhiều biến thể */
    .variant-select-wrapper {
        position: relative;
    }
    
    .variant-select {
        appearance: none;
        padding: 10px 15px;
        width: 100%;
        border: 1px solid #ddd;
        border-radius: 6px;
        background: #fff;
        cursor: pointer;
        font-size: 14px;
        transition: border-color 0.3s;
    }
    
    .variant-select:focus {
        outline: none;
        border-color: #007bff;
    }
    
    .variant-select-wrapper:after {
        content: '\e9ac';
        font-family: 'boxicons';
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        pointer-events: none;
        font-size: 16px;
    }
    
    /* Variant Grid cho kích thước, dung lượng, etc. */
    .variant-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
        gap: 10px;
    }
    
    /* Hiệu ứng loading */
    .variant-loading {
        position: relative;
        pointer-events: none;
    }
    
    .variant-loading:after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255,255,255,0.7);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2;
    }
    
    .variant-loading:before {
        content: '\eb29';
        font-family: 'boxicons';
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 24px;
        color: #007bff;
        z-index: 3;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: translate(-50%, -50%) rotate(0deg); }
        100% { transform: translate(-50%, -50%) rotate(360deg); }
    }
    
    /* Hiệu ứng ripple khi click nút */
    .btn {
        position: relative;
        overflow: hidden;
    }
    
    .btn-ripple {
        position: absolute;
        background: rgba(255, 255, 255, 0.3);
        border-radius: 50%;
        pointer-events: none;
        transform: scale(0);
        animation: ripple 0.6s linear;
        transform-origin: center;
    }
    
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    /* Nâng cấp hiển thị biến thể */
    .variant-option {
        position: relative;
        overflow: hidden;
        transition: all 0.2s ease;
    }
    
    .variant-option:active,
    .variant-option.clicking {
        transform: scale(0.95);
    }
    
    .color-option {
        position: relative;
        width: 42px;
        height: 42px;
        border-radius: 50%;
        cursor: pointer;
        overflow: hidden;
        border: 1px solid #ddd;
        transition: all 0.3s;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .color-option.selected {
        border: 2px solid #007bff;
        transform: scale(1.1);
        box-shadow: 0 3px 8px rgba(0,123,255,0.3);
    }
    
    .color-option:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }
    
    .color-option:active,
    .color-option.clicking {
        transform: scale(0.95);
    }
    
    .color-option.disabled {
        opacity: 0.4;
        cursor: not-allowed;
        position: relative;
    }
    
    .color-option.disabled:after {
        content: '';
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        bottom: 0;
        background: rgba(255,255,255,0.5);
        z-index: 1;
    }
    
    .variant-btn {
        padding: 8px 14px;
        border: 1px solid #ddd;
        border-radius: 6px;
        background: #fff;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    
    .variant-btn:hover {
        border-color: #aaa;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .variant-btn.selected {
        border-color: #007bff;
        background-color: #007bff;
        color: white;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(0,123,255,0.3);
    }
    
    .variant-btn:active,
    .variant-btn.clicking {
        transform: scale(0.98);
    }
    
    .variant-btn.disabled {
        opacity: 0.5;
        cursor: not-allowed;
        text-decoration: line-through;
        background-color: #f5f5f5;
    }
    
    /* Cải thiện thông báo biến thể */
    .selected-variant-info {
        transition: all 0.3s ease;
    }
    
    .alert {
        transition: all 0.3s ease;
    }
    
    /* Cải thiện hiệu ứng đang tải */
    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.5; }
        100% { opacity: 1; }
    }
    
    .loading-element {
        animation: pulse 1.5s infinite;
    }
    
    @keyframes heartBeat {
        0% { transform: scale(1); }
        14% { transform: scale(1.3); }
        28% { transform: scale(1); }
        42% { transform: scale(1.3); }
        70% { transform: scale(1); }
    }
    
    .heart-beat {
        animation: heartBeat 0.8s;
        color: #fff;
    }
    
    .clicking {
        transform: scale(0.95);
        transition: transform 0.2s;
    }
    
    .product-card .add-to-wishlist.active {
        background-color: #dc3545;
        color: #fff;
    }
</style>

<main class="product-page py-5">
    <div class="container">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/">Trang chủ</a></li>
                <?php if (!empty($product['category_name'])): ?>
                    <li class="breadcrumb-item">
                        <a href="/category.php?slug=<?php echo $product['category_slug']; ?>">
                            <?php echo htmlspecialchars($product['category_name']); ?>
                        </a>
                    </li>
                <?php endif; ?>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>

        <!-- Thông báo -->
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $successMessage; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $errorMessage; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Chi tiết sản phẩm -->
        <div class="row">
            <!-- Hình ảnh sản phẩm -->
            <div class="col-md-6 mb-4">
                <div class="product-gallery">
                    <?php if (!empty($productImages)): ?>
                        <div class="product-gallery-main mb-3">
                            <?php foreach ($productImages as $index => $image): ?>
                                <div class="product-main-image <?php echo $index === 0 ? 'active' : ''; ?>" id="main-image-<?php echo $index; ?>">
                                    <img src="<?php echo htmlspecialchars($image['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                         class="img-fluid" id="zoom-image-<?php echo $index; ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="product-gallery-thumbs">
                            <div class="row g-2">
                                <?php foreach ($productImages as $index => $image): ?>
                                    <div class="col-3">
                                        <div class="product-thumb <?php echo $index === 0 ? 'active' : ''; ?>" 
                                             data-target="#main-image-<?php echo $index; ?>"
                                             data-zoom-id="<?php echo $index; ?>">
                                            <img src="<?php echo htmlspecialchars($image['image_url']); ?>" 
                                                 alt="Thumbnail" class="img-fluid">
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="product-no-image">
                            <i class="bx bx-image"></i>
                            <p>Không có hình ảnh</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Thông tin sản phẩm -->
            <div class="col-md-6">
                <div class="product-info">
                    <!-- Tên sản phẩm và thương hiệu -->
                    <h1 class="product-title mb-2"><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <?php if (!empty($product['brand_name'])): ?>
                        <div class="product-brand mb-3">
                            <span>Thương hiệu: </span>
                            <a href="/brand.php?slug=<?php echo $product['brand_slug']; ?>">
                                <?php echo htmlspecialchars($product['brand_name']); ?>
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Đánh giá -->
                    <div class="product-rating mb-3">
                        <?php 
                        $avgRating = $ratingStats['avg_rating'] ?? 0;
                        for ($i = 1; $i <= 5; $i++): 
                        ?>
                            <i class="bx <?php echo ($i <= $avgRating) ? 'bxs-star' : 'bx-star'; ?> text-warning"></i>
                        <?php endfor; ?>
                        <span class="rating-count">(<?php echo $ratingStats['total_reviews'] ?? 0; ?> đánh giá)</span>
                        
                        <?php if ($ratingStats['total_reviews'] > 0): ?>
                            <a href="#reviews" class="ms-2">Xem đánh giá</a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Giá -->
                    <div class="product-price-wrapper mb-3">
                        <?php if ($saleActive): ?>
                            <div class="product-discount">
                                <span class="old-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>₫</span>
                                <span class="discount-percent">-<?php echo $discountPercent; ?>%</span>
                            </div>
                            <div class="product-price"><?php echo number_format($product['sale_price'], 0, ',', '.'); ?>₫</div>
                        <?php else: ?>
                            <div class="product-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>₫</div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Mô tả ngắn -->
                    <?php if (!empty($product['short_description'])): ?>
                        <div class="product-short-desc mb-4">
                            <?php echo $product['short_description']; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Form thêm vào giỏ hàng -->
                    <form action="<?php echo $_SERVER['REQUEST_URI']; ?>" method="POST" class="product-form mb-4">
                        <input type="hidden" name="action" value="add_to_cart">
                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                        
                        <!-- Biến thể sản phẩm nếu có -->
                        <?php if (!empty($productVariants)): 
                            // Phân tích attributes để tìm các loại thuộc tính duy nhất
                            $attributeTypes = [];
                            $variantImages = [];
                            
                            foreach ($productVariants as $variant) {
                                $attrs = json_decode($variant['attributes'], true);
                                if (is_array($attrs)) {
                                    foreach ($attrs as $key => $value) {
                                        if (!isset($attributeTypes[$key])) {
                                            $attributeTypes[$key] = [];
                                        }
                                        if (!in_array($value, $attributeTypes[$key])) {
                                            $attributeTypes[$key][] = $value;
                                        }
                                    }
                                }
                                
                                // Lấy hình ảnh biến thể nếu có
                                $stmtImg = $pdo->prepare("
                                    SELECT image_url FROM Product_Images 
                                    WHERE variant_id = ? 
                                    ORDER BY is_primary DESC, position ASC
                                    LIMIT 1
                                ");
                                $stmtImg->execute([$variant['variant_id']]);
                                $variantImg = $stmtImg->fetchColumn();
                                
                                if ($variantImg) {
                                    $variantImages[$variant['variant_id']] = $variantImg;
                                }
                            }
                        ?>
                            <div class="product-variants">
                                <input type="hidden" name="variant_id" id="selected_variant_id" value="">
                                
                                <?php foreach ($attributeTypes as $attrName => $attrValues): ?>
                                    <div class="variant-group" data-attribute="<?php echo htmlspecialchars($attrName); ?>">
                                        <label class="variant-label">
                                            <?php echo htmlspecialchars(ucfirst($attrName)); ?>:
                                        </label>
                                        
                                        <div class="variant-options">
                                            <?php if (strtolower($attrName) == 'color' || strtolower($attrName) == 'màu sắc'): ?>
                                                <!-- Hiển thị màu sắc dạng ô màu hoặc hình -->
                                                <?php foreach ($attrValues as $value): 
                                                    // Tìm biến thể đầu tiên có màu này để lấy hình ảnh
                                                    $variantWithColor = null;
                                                    $imageUrl = null;
                                                    
                                                    foreach ($productVariants as $variant) {
                                                        $attrs = json_decode($variant['attributes'], true);
                                                        if (isset($attrs[$attrName]) && $attrs[$attrName] == $value) {
                                                            $variantWithColor = $variant;
                                                            if (isset($variantImages[$variant['variant_id']])) {
                                                                $imageUrl = $variantImages[$variant['variant_id']];
                                                            }
                                                            break;
                                                        }
                                                    }
                                                    
                                                    // Tách chuỗi hex màu nếu có (ví dụ: "Deep Purple #5A3A75")
                                                    $colorParts = explode('#', $value);
                                                    $colorName = trim($colorParts[0]);
                                                    $hexColor = isset($colorParts[1]) ? '#' . trim($colorParts[1]) : '';
                                                    
                                                    if (empty($hexColor)) {
                                                        // Màu cơ bản nếu không có mã hex
                                                        switch (strtolower($colorName)) {
                                                            case 'black': case 'đen': $hexColor = '#000000'; break;
                                                            case 'white': case 'trắng': $hexColor = '#ffffff'; break;
                                                            case 'red': case 'đỏ': $hexColor = '#ff0000'; break;
                                                            case 'green': case 'xanh lá': $hexColor = '#00ff00'; break;
                                                            case 'blue': case 'xanh dương': $hexColor = '#0000ff'; break;
                                                            case 'yellow': case 'vàng': $hexColor = '#ffff00'; break;
                                                            case 'purple': case 'tím': $hexColor = '#800080'; break;
                                                            case 'pink': case 'hồng': $hexColor = '#ffc0cb'; break;
                                                            case 'orange': case 'cam': $hexColor = '#ffa500'; break;
                                                            case 'grey': case 'gray': case 'xám': $hexColor = '#808080'; break;
                                                            default: $hexColor = '#eeeeee';
                                                        }
                                                    }
                                                ?>
                                                    <div class="color-option variant-option" 
                                                         data-attribute="<?php echo htmlspecialchars($attrName); ?>" 
                                                         data-value="<?php echo htmlspecialchars($value); ?>"
                                                         title="<?php echo htmlspecialchars($colorName); ?>"
                                                         <?php if (isset($variantWithColor) && $variantWithColor['stock'] <= 0): ?>
                                                         data-disabled="true"
                                                         <?php endif; ?>>
                                                        
                                                        <?php if ($imageUrl): ?>
                                                            <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="<?php echo htmlspecialchars($colorName); ?>">
                                                        <?php else: ?>
                                                            <div style="background-color: <?php echo $hexColor; ?>; width: 100%; height: 100%;"></div>
                                                        <?php endif; ?>
                                                        
                                                        <span class="color-name"><?php echo htmlspecialchars($colorName); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                                
                                            <?php elseif (strtolower($attrName) == 'storage' || strtolower($attrName) == 'capacity' || 
                                                     strtolower($attrName) == 'dung lượng' || strtolower($attrName) == 'kích thước'): ?>
                                                <!-- Hiển thị dung lượng/kích thước dạng nút -->
                                                <div class="variant-grid">
                                                    <?php foreach ($attrValues as $value): 
                                                        // Kiểm tra xem biến thể với giá trị này có còn hàng không
                                                        $outOfStock = true;
                                                        foreach ($productVariants as $variant) {
                                                            $attrs = json_decode($variant['attributes'], true);
                                                            if (isset($attrs[$attrName]) && $attrs[$attrName] == $value && $variant['stock'] > 0) {
                                                                $outOfStock = false;
                                                                break;
                                                            }
                                                        }
                                                    ?>
                                                        <div class="variant-btn variant-option <?php echo $outOfStock ? 'disabled' : ''; ?>" 
                                                             data-attribute="<?php echo htmlspecialchars($attrName); ?>" 
                                                             data-value="<?php echo htmlspecialchars($value); ?>"
                                                             <?php if ($outOfStock): ?>
                                                             data-disabled="true"
                                                             <?php endif; ?>>
                                                        <?php echo htmlspecialchars($value); ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <!-- Hiển thị các thuộc tính khác dạng nút -->
                                                <?php foreach ($attrValues as $value): 
                                                    // Kiểm tra xem biến thể với giá trị này có còn hàng không
                                                    $outOfStock = true;
                                                    foreach ($productVariants as $variant) {
                                                        $attrs = json_decode($variant['attributes'], true);
                                                        if (isset($attrs[$attrName]) && $attrs[$attrName] == $value && $variant['stock'] > 0) {
                                                            $outOfStock = false;
                                                            break;
                                                        }
                                                    }
                                                ?>
                                                    <div class="variant-btn variant-option <?php echo $outOfStock ? 'disabled' : ''; ?>" 
                                                         data-attribute="<?php echo htmlspecialchars($attrName); ?>" 
                                                         data-value="<?php echo htmlspecialchars($value); ?>"
                                                         <?php if ($outOfStock): ?>
                                                         data-disabled="true"
                                                         <?php endif; ?>>
                                                        <?php echo htmlspecialchars($value); ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <!-- Lưu trữ dữ liệu biến thể dưới dạng JSON để xử lý bằng JavaScript -->
                                <script type="text/javascript">
                                    var productVariants = <?php echo json_encode($productVariants); ?>;
                                    var variantImages = <?php echo json_encode($variantImages); ?>;
                                </script>
                                
                                <div class="selected-variant-info mt-3">
                                    <div class="alert alert-info" role="alert" id="variant-message">
                                        Vui lòng chọn các tùy chọn sản phẩm
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Số lượng và tồn kho -->
                        <div class="product-quantity-wrapper mb-3">
                            <div class="d-flex align-items-center">
                                <div class="quantity-control me-3">
                                    <button type="button" class="btn btn-outline-secondary quantity-minus">
                                        <i class="bx bx-minus"></i>
                                    </button>
                                    <input type="number" name="quantity" class="form-control quantity-input" value="1" 
                                           min="1" max="<?php echo $product['stock']; ?>">
                                    <button type="button" class="btn btn-outline-secondary quantity-plus">
                                        <i class="bx bx-plus"></i>
                                    </button>
                                </div>
                                
                                <div class="stock-info">
                                    <?php if ($product['stock'] > 0): ?>
                                        <span class="text-success">
                                            <i class="bx bx-check-circle me-1"></i> Còn hàng
                                        </span>
                                    <?php else: ?>
                                        <span class="text-danger">
                                            <i class="bx bx-x-circle me-1"></i> Hết hàng
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Buttons -->
                        <div class="product-actions d-flex">
                            <button type="submit" class="btn btn-primary me-2 d-flex align-items-center" 
                                    <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>>
                                <i class="bx bx-cart-add me-1"></i> Thêm vào giỏ hàng
                            </button>
                            
                            <button type="button" class="btn <?php echo $inWishlist ? 'btn-danger' : 'btn-outline-primary'; ?> 
                                                           me-2 toggle-wishlist d-flex align-items-center" 
                                    data-product-id="<?php echo $product['product_id']; ?>">
                                <i class="bx <?php echo $inWishlist ? 'bxs-heart' : 'bx-heart'; ?> me-1"></i>
                                <span class="d-none d-md-inline">Yêu thích</span>
                            </button>
                        </div>
                    </form>
                    
                    <!-- Thông tin thêm -->
                    <div class="product-meta">
                        <?php if (!empty($product['sku'])): ?>
                            <div class="product-sku mb-2">
                                <span>Mã sản phẩm:</span> <?php echo htmlspecialchars($product['sku']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($product['category_name'])): ?>
                            <div class="product-category mb-2">
                                <span>Danh mục:</span> 
                                <a href="/category.php?slug=<?php echo $product['category_slug']; ?>">
                                    <?php echo htmlspecialchars($product['category_name']); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs thông tin sản phẩm -->
        <div class="product-tabs mt-5">
            <ul class="nav nav-tabs" id="productTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="description-tab" data-bs-toggle="tab" 
                            data-bs-target="#description" type="button" role="tab" aria-selected="true">
                        Mô tả sản phẩm
                    </button>
                </li>
                <?php if (!empty($product['specifications'])): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="specifications-tab" data-bs-toggle="tab" 
                                data-bs-target="#specifications" type="button" role="tab" aria-selected="false">
                            Thông số kỹ thuật
                        </button>
                    </li>
                <?php endif; ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" 
                            data-bs-target="#reviews" type="button" role="tab" aria-selected="false">
                        Đánh giá (<?php echo $ratingStats['total_reviews'] ?? 0; ?>)
                    </button>
                </li>
            </ul>
            
            <div class="tab-content p-4 border border-top-0 rounded-bottom" id="productTabsContent">
                <!-- Mô tả sản phẩm -->
                <div class="tab-pane fade show active" id="description" role="tabpanel" aria-labelledby="description-tab">
                    <?php if (!empty($product['description'])): ?>
                        <div class="product-description">
                            <?php echo $product['description']; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Không có mô tả cho sản phẩm này.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Thông số kỹ thuật -->
                <?php if (!empty($product['specifications'])): ?>
                    <div class="tab-pane fade" id="specifications" role="tabpanel" aria-labelledby="specifications-tab">
                        <div class="product-specifications">
                            <?php echo $product['specifications']; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Đánh giá -->
                <div class="tab-pane fade" id="reviews" role="tabpanel" aria-labelledby="reviews-tab">
                    <div class="product-reviews">
                        <!-- Tổng quan đánh giá -->
                        <div class="review-summary mb-4">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="rating-average text-center">
                                        <h2><?php echo number_format($ratingStats['avg_rating'] ?? 0, 1); ?></h2>
                                        <div class="stars">
                                            <?php 
                                            $avgRating = $ratingStats['avg_rating'] ?? 0;
                                            for ($i = 1; $i <= 5; $i++): 
                                            ?>
                                                <i class="bx <?php echo ($i <= $avgRating) ? 'bxs-star' : 'bx-star'; ?> text-warning"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <p class="text-muted"><?php echo $ratingStats['total_reviews'] ?? 0; ?> đánh giá</p>
                                    </div>
                                </div>
                                
                                <div class="col-md-8">
                                    <div class="rating-breakdown">
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                            <div class="rating-bar d-flex align-items-center mb-2">
                                                <div class="rating-label me-2">
                                                    <?php echo $i; ?> <i class="bx bxs-star text-warning"></i>
                                                </div>
                                                <div class="progress flex-grow-1">
                                                    <?php 
                                                    $percent = 0;
                                                    if (isset($ratingStats['counts'][$i]) && $ratingStats['total_reviews'] > 0) {
                                                        $percent = ($ratingStats['counts'][$i] / $ratingStats['total_reviews']) * 100;
                                                    }
                                                    ?>
                                                    <div class="progress-bar bg-warning" role="progressbar" 
                                                         style="width: <?php echo $percent; ?>%" 
                                                         aria-valuenow="<?php echo $percent; ?>" 
                                                         aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                                <div class="rating-count ms-2">
                                                    <?php echo $ratingStats['counts'][$i] ?? 0; ?>
                                                </div>
                                            </div>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Danh sách đánh giá -->
                        <div class="review-list">
                            <h4 class="mb-3">Nhận xét từ khách hàng</h4>
                            
                            <?php if (empty($productReviews)): ?>
                                <div class="text-muted">Chưa có đánh giá nào cho sản phẩm này.</div>
                            <?php else: ?>
                                <?php foreach ($productReviews as $review): ?>
                                    <div class="review-item mb-4 pb-4 border-bottom">
                                        <div class="d-flex justify-content-between mb-2">
                                            <div class="reviewer-info">
                                                <h5 class="reviewer-name mb-0"><?php echo htmlspecialchars($review['user_name']); ?></h5>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y', strtotime($review['created_at'])); ?>
                                                </small>
                                            </div>
                                            <div class="review-rating">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="bx <?php echo ($i <= $review['rating']) ? 'bxs-star' : 'bx-star'; ?> text-warning"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        
                                        <?php if (!empty($review['title'])): ?>
                                            <h6 class="review-title"><?php echo htmlspecialchars($review['title']); ?></h6>
                                        <?php endif; ?>
                                        
                                        <div class="review-content">
                                            <?php echo nl2br(htmlspecialchars($review['content'])); ?>
                                        </div>
                                        
                                        <?php if (!empty($review['images'])): ?>
                                            <div class="review-images mt-2">
                                                <div class="row g-2">
                                                    <?php 
                                                    $images = explode(',', $review['images']); 
                                                    foreach ($images as $image): 
                                                    ?>
                                                        <div class="col-auto">
                                                            <a href="<?php echo htmlspecialchars($image); ?>" data-lightbox="review-<?php echo $review['review_id']; ?>">
                                                                <img src="<?php echo htmlspecialchars($image); ?>" alt="Đánh giá" class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                                                            </a>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sản phẩm liên quan -->
        <?php if (!empty($relatedProducts)): ?>
            <section class="related-products mt-5">
                <h3 class="section-title mb-4">Sản phẩm liên quan</h3>
                
                <div class="row g-4">
                    <?php foreach ($relatedProducts as $relProduct): 
                        // Kiểm tra trạng thái giảm giá
                        $relSaleActive = false;
                        
                        if (!empty($relProduct['sale_price']) && 
                            (!empty($relProduct['sale_start_date']) && !empty($relProduct['sale_end_date']))) {
                            $relSaleStartDate = strtotime($relProduct['sale_start_date']);
                            $relSaleEndDate = strtotime($relProduct['sale_end_date']);
                            
                            if ($now >= $relSaleStartDate && $now <= $relSaleEndDate) {
                                $relSaleActive = true;
                            }
                        }
                        
                        // Tính phần trăm giảm giá
                        $relDiscountPercent = 0;
                        if ($relSaleActive && $relProduct['sale_price'] < $relProduct['price']) {
                            $relDiscountPercent = round(($relProduct['price'] - $relProduct['sale_price']) / $relProduct['price'] * 100);
                        }
                    ?>
                        <div class="col-6 col-md-3">
                            <div class="product-card h-100">
                                <!-- Ảnh sản phẩm -->
                                <div class="product-img">
                                    <a href="/views/user/pages/product.php?slug=<?php echo htmlspecialchars($relProduct['slug']); ?>">
                                        <?php if (!empty($relProduct['image_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($relProduct['image_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($relProduct['name']); ?>" 
                                                 class="img-fluid">
                                        <?php else: ?>
                                            <div class="no-image">
                                                <i class="bx bx-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    <?php if ($relProduct['is_new']): ?>
                                        <span class="product-badge bg-success">Mới</span>
                                    <?php endif; ?>
                                    
                                    <?php if ($relSaleActive && $relDiscountPercent > 0): ?>
                                        <div class="discount-tag">Giảm <?php echo $relDiscountPercent; ?>%</div>
                                    <?php endif; ?>
                                    
                                    <!-- Buttons -->
                                    <div class="product-buttons">
                                        <button type="button" class="btn btn-icon btn-light add-to-wishlist" 
                                                data-product-id="<?php echo $relProduct['product_id']; ?>">
                                            <i class="bx bx-heart"></i>
                                        </button>
                                        <button type="button" class="btn btn-icon btn-light quick-view" 
                                                data-product-id="<?php echo $relProduct['product_id']; ?>">
                                            <i class="bx bx-search"></i>
                                        </button>
                                        <button type="button" class="btn btn-icon btn-primary add-to-cart" 
                                                data-product-id="<?php echo $relProduct['product_id']; ?>">
                                            <i class="bx bx-cart"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Thông tin sản phẩm -->
                                <div class="product-info p-3">
                                    <?php if (!empty($relProduct['brand_name'])): ?>
                                        <div class="product-brand">
                                            <a href="/views/user/pages/brand.php?slug=<?php echo htmlspecialchars($relProduct['brand_slug']); ?>">
                                                <?php echo htmlspecialchars($relProduct['brand_name']); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <h3 class="product-name">
                                        <a href="/views/user/pages/product.php?slug=<?php echo htmlspecialchars($relProduct['slug']); ?>">
                                            <?php echo htmlspecialchars($relProduct['name']); ?>
                                        </a>
                                    </h3>

                                    <div class="product-price">
                                        <?php if ($relSaleActive): ?>
                                            <span class="old-price"><?php echo number_format($relProduct['price'], 0, ',', '.'); ?>₫</span>
                                            <span class="current-price"><?php echo number_format($relProduct['sale_price'], 0, ',', '.'); ?>₫</span>
                                        <?php else: ?>
                                            <span class="current-price"><?php echo number_format($relProduct['price'], 0, ',', '.'); ?>₫</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>

<!-- Modal quick view -->
<div class="modal fade" id="quickViewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Xem nhanh sản phẩm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="quickViewContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Xử lý chuyển đổi ảnh thumbnail
    const productThumbs = document.querySelectorAll('.product-thumb');
    const mainImages = document.querySelectorAll('.product-main-image');
    
    productThumbs.forEach(thumb => {
        thumb.addEventListener('click', function(e) {
            // Ngăn chặn lan truyền sự kiện và hành vi mặc định
            e.preventDefault();
            e.stopPropagation();
            
            // Xóa active class từ tất cả thumbnails
            productThumbs.forEach(t => t.classList.remove('active'));
            // Thêm active class cho thumbnail được chọn
            this.classList.add('active');
            
            // Ẩn tất cả main images
            mainImages.forEach(img => img.classList.remove('active'));
            // Hiển thị main image tương ứng
            const targetImage = document.querySelector(this.getAttribute('data-target'));
            if (targetImage) {
                targetImage.classList.add('active');
            }
        });
    });
    
    // Xử lý số lượng - cải thiện trải nghiệm người dùng
    const minusBtn = document.querySelector('.quantity-minus');
    const plusBtn = document.querySelector('.quantity-plus');
    const quantityInput = document.querySelector('.quantity-input');
    
    if (minusBtn && plusBtn && quantityInput) {
        // Giới hạn cập nhật số lượng để ngăn chặn nút bị block
        const updateQuantity = (newValue) => {
            let max = parseInt(quantityInput.getAttribute('max') || 99);
            let min = 1;
            
            // Giới hạn giá trị trong khoảng hợp lệ
            newValue = Math.max(min, Math.min(max, newValue));
            quantityInput.value = newValue;
            
            // Bật/tắt nút nếu đạt giới hạn
            minusBtn.disabled = newValue <= min;
            plusBtn.disabled = newValue >= max;
        };
        
        // Sự kiện giảm số lượng
        minusBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            updateQuantity(parseInt(quantityInput.value) - 1);
        });
        
        // Sự kiện tăng số lượng
        plusBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            updateQuantity(parseInt(quantityInput.value) + 1);
        });
        
        // Xử lý khi người dùng nhập số lượng trực tiếp
        quantityInput.addEventListener('change', function() {
            let value = parseInt(this.value);
            if (isNaN(value)) value = 1;
            updateQuantity(value);
        });
        
        // Ngăn chặn lỗi khi người dùng nhập không phải là số
        quantityInput.addEventListener('keypress', function(e) {
            if (!/[0-9]/.test(e.key)) {
                e.preventDefault();
            }
        });
        
        // Khởi tạo trạng thái ban đầu
        updateQuantity(parseInt(quantityInput.value));
    }
    
    // Xử lý chọn biến thể sản phẩm - cải thiện trải nghiệm người dùng
    if (typeof productVariants !== 'undefined' && productVariants.length > 0) {
        // Lưu trữ lựa chọn hiện tại của người dùng
        const selectedAttributes = {};
        const attributeGroups = document.querySelectorAll('.variant-group');
        let isUpdatingVariant = false; // Cờ để tránh xử lý đồng thời
        
        // Xử lý khi người dùng chọn một tùy chọn
        document.querySelectorAll('.variant-option').forEach(option => {
            option.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Tránh xử lý nếu đang cập nhật hoặc phần tử bị vô hiệu hóa
                if (isUpdatingVariant || this.getAttribute('data-disabled') === 'true') {
                    if (this.getAttribute('data-disabled') === 'true') {
                        alert('Phiên bản này hiện không còn hàng');
                    }
                    return;
                }
                
                const attribute = this.getAttribute('data-attribute');
                const value = this.getAttribute('data-value');
                
                // Hiệu ứng nhấn nút
                this.classList.add('clicking');
                setTimeout(() => this.classList.remove('clicking'), 200);
                
                // Xóa trạng thái đã chọn trên các tùy chọn cùng loại
                document.querySelectorAll(`.variant-option[data-attribute="${attribute}"]`).forEach(opt => {
                    opt.classList.remove('selected');
                });
                
                // Thêm trạng thái đã chọn cho tùy chọn hiện tại
                this.classList.add('selected');
                
                // Lưu lựa chọn của người dùng
                selectedAttributes[attribute] = value;
                
                // Cập nhật biến thể được chọn
                updateSelectedVariant();
            });
        });
        
        // Hàm cập nhật biến thể được chọn và thông tin sản phẩm
        function updateSelectedVariant() {
            // Tránh cập nhật đồng thời
            if (isUpdatingVariant) return;
            isUpdatingVariant = true;
            
            try {
                // Kiểm tra xem đã chọn đủ các thuộc tính chưa
                const allAttributesSelected = Array.from(attributeGroups).every(group => {
                    const attribute = group.getAttribute('data-attribute');
                    return selectedAttributes[attribute] !== undefined;
                });
                
                if (!allAttributesSelected) {
                    document.getElementById('variant-message').textContent = 'Vui lòng chọn tất cả các tùy chọn';
                    document.getElementById('variant-message').classList.remove('alert-success', 'alert-danger');
                    document.getElementById('variant-message').classList.add('alert-info');
                    
                    // Đặt lại trạng thái nút thêm vào giỏ hàng
                    document.querySelector('button[type="submit"]').disabled = true;
                    document.getElementById('selected_variant_id').value = '';
                    return;
                }
                
                // Tìm biến thể phù hợp
                const matchedVariant = productVariants.find(variant => {
                    const attributes = JSON.parse(variant.attributes);
                    return Object.keys(selectedAttributes).every(attr => 
                        attributes[attr] === selectedAttributes[attr]
                    );
                });
                
                if (matchedVariant) {
                    // Cập nhật ID biến thể được chọn
                    document.getElementById('selected_variant_id').value = matchedVariant.variant_id;
                    
                    // Cập nhật thông báo
                    if (matchedVariant.stock > 0) {
                        document.getElementById('variant-message').innerHTML = `
                            <strong>${matchedVariant.name}</strong> - Còn hàng (${matchedVariant.stock} sản phẩm)
                        `;
                        document.getElementById('variant-message').classList.remove('alert-info', 'alert-danger');
                        document.getElementById('variant-message').classList.add('alert-success');
                        
                        // Kích hoạt nút thêm vào giỏ hàng
                        document.querySelector('button[type="submit"]').disabled = false;
                    } else {
                        document.getElementById('variant-message').innerHTML = `
                            <strong>${matchedVariant.name}</strong> - Hết hàng
                        `;
                        document.getElementById('variant-message').classList.remove('alert-info', 'alert-success');
                        document.getElementById('variant-message').classList.add('alert-danger');
                        
                        // Vô hiệu hóa nút thêm vào giỏ hàng
                        document.querySelector('button[type="submit"]').disabled = true;
                    }
                    
                    // Cập nhật số lượng tối đa
                    const quantityInput = document.querySelector('.quantity-input');
                    if (quantityInput) {
                        quantityInput.setAttribute('max', matchedVariant.stock);
                        if (parseInt(quantityInput.value) > matchedVariant.stock) {
                            quantityInput.value = matchedVariant.stock;
                        }
                        
                        // Cập nhật nút tăng/giảm
                        const plusBtn = document.querySelector('.quantity-plus');
                        const minusBtn = document.querySelector('.quantity-minus');
                        if (plusBtn && minusBtn) {
                            const currentValue = parseInt(quantityInput.value);
                            minusBtn.disabled = currentValue <= 1;
                            plusBtn.disabled = currentValue >= matchedVariant.stock;
                        }
                    }
                    
                    // Cập nhật giá hiển thị
                    const priceWrapper = document.querySelector('.product-price-wrapper');
                    if (priceWrapper) {
                        const price = parseFloat(matchedVariant.price);
                        const salePrice = parseFloat(matchedVariant.sale_price);
                        
                        if (salePrice > 0 && salePrice < price) {
                            const discountPercent = Math.round((price - salePrice) / price * 100);
                            priceWrapper.innerHTML = `
                                <div class="product-discount">
                                    <span class="old-price">${price.toLocaleString('vi-VN')}₫</span>
                                    <span class="discount-percent">-${discountPercent}%</span>
                                </div>
                                <div class="product-price">${salePrice.toLocaleString('vi-VN')}₫</div>
                            `;
                        } else {
                            priceWrapper.innerHTML = `<div class="product-price">${price.toLocaleString('vi-VN')}₫</div>`;
                        }
                    }
                    
                    // Cập nhật hình ảnh sản phẩm nếu biến thể có hình ảnh riêng
                    if (variantImages && variantImages[matchedVariant.variant_id]) {
                        const mainImages = document.querySelectorAll('.product-main-image');
                        if (mainImages.length > 0) {
                            const variantImgUrl = variantImages[matchedVariant.variant_id];
                            
                            // Kiểm tra xem đã có hình ảnh này chưa
                            let imageFound = false;
                            mainImages.forEach((img, index) => {
                                img.classList.remove('active');
                                const imgSrc = img.querySelector('img').getAttribute('src');
                                if (imgSrc === variantImgUrl) {
                                    img.classList.add('active');
                                    imageFound = true;
                                    
                                    // Cập nhật thumbnail đang active
                                    document.querySelectorAll('.product-thumb').forEach((thumb, idx) => {
                                        thumb.classList.remove('active');
                                        if (idx === index) {
                                            thumb.classList.add('active');
                                        }
                                    });
                                }
                            });
                            
                            // Nếu không tìm thấy hình ảnh trùng khớp, hiển thị hình ảnh đầu tiên
                            if (!imageFound) {
                                mainImages[0].classList.add('active');
                                document.querySelectorAll('.product-thumb')[0].classList.add('active');
                            }
                        }
                    }
                } else {
                    // Không tìm thấy biến thể phù hợp
                    document.getElementById('variant-message').textContent = 'Không có sẵn cho tùy chọn này';
                    document.getElementById('variant-message').classList.remove('alert-success', 'alert-info');
                    document.getElementById('variant-message').classList.add('alert-danger');
                    
                    // Vô hiệu hóa nút thêm vào giỏ hàng
                    document.querySelector('button[type="submit"]').disabled = true;
                    document.getElementById('selected_variant_id').value = '';
                }
                
                // Cập nhật các tùy chọn có sẵn
                updateAvailableOptions();
            } finally {
                isUpdatingVariant = false;
            }
        }
        
        // Cập nhật giao diện dựa trên các tùy chọn đã chọn
        function updateAvailableOptions() {
            attributeGroups.forEach(group => {
                const attribute = group.getAttribute('data-attribute');
                // Bỏ qua nhóm thuộc tính đã chọn
                if (selectedAttributes[attribute]) return;
                
                const options = group.querySelectorAll('.variant-option');
                options.forEach(option => {
                    const value = option.getAttribute('data-value');
                    
                    // Tạo bản sao của lựa chọn hiện tại và thêm tùy chọn mới
                    const tempSelection = {...selectedAttributes, [attribute]: value};
                    
                    // Kiểm tra xem có biến thể nào phù hợp với lựa chọn này không
                    const hasMatchingVariant = productVariants.some(variant => {
                        const attributes = JSON.parse(variant.attributes);
                        return Object.keys(tempSelection).every(attr => 
                            attributes[attr] === tempSelection[attr]
                        ) && variant.stock > 0;
                    });
                    
                    // Cập nhật trạng thái của tùy chọn
                    option.setAttribute('data-disabled', !hasMatchingVariant);
                    if (!hasMatchingVariant) {
                        option.classList.add('disabled');
                    } else {
                        option.classList.remove('disabled');
                    }
                });
            });
        }
        
        // Khởi tạo lựa chọn mặc định nếu có biến thể có sẵn
        try {
            const availableVariant = productVariants.find(variant => variant.stock > 0);
            if (availableVariant) {
                const attributes = JSON.parse(availableVariant.attributes);
                
                // Đặt trạng thái ban đầu dựa trên biến thể có sẵn đầu tiên
                for (const attr in attributes) {
                    const value = attributes[attr];
                    const option = document.querySelector(`.variant-option[data-attribute="${attr}"][data-value="${value}"]`);
                    if (option && option.getAttribute('data-disabled') !== 'true') {
                        // Sử dụng setTimeout để tránh xung đột
                        setTimeout(() => {
                            option.click();
                        }, 0);
                    }
                }
            } else {
                // Cập nhật các tùy chọn có sẵn ban đầu
                updateAvailableOptions();
            }
        } catch (error) {
            console.error('Lỗi khi khởi tạo biến thể mặc định:', error);
        }
    }

    // Cải thiện hiệu ứng hover màu sắc
    document.querySelectorAll('.color-option').forEach(colorOption => {
        const attribute = colorOption.getAttribute('data-attribute');
        const value = colorOption.getAttribute('data-value');
        
        // Lưu ảnh ban đầu để khôi phục
        let originalActiveImage = null;
        let originalActiveThumb = null;
        
        colorOption.addEventListener('mouseenter', function(e) {
            e.stopPropagation();
            
            if (this.getAttribute('data-disabled') === 'true') return;
            
            try {
                // Tìm biến thể có màu này
                const matchedVariant = productVariants.find(variant => {
                    const attrs = JSON.parse(variant.attributes);
                    return attrs[attribute] === value;
                });
                
                if (matchedVariant && variantImages && variantImages[matchedVariant.variant_id]) {
                    // Lưu ảnh đang active hiện tại
                    originalActiveImage = document.querySelector('.product-main-image.active');
                    originalActiveThumb = document.querySelector('.product-thumb.active');
                    
                    const variantImgUrl = variantImages[matchedVariant.variant_id];
                    
                    // Xử lý an toàn khi hiển thị hình ảnh
                    document.querySelectorAll('.product-main-image').forEach((img, index) => {
                        const imgSrc = img.querySelector('img').getAttribute('src');
                        if (imgSrc === variantImgUrl) {
                            // Tạm thời ẩn tất cả các hình ảnh
                            document.querySelectorAll('.product-main-image').forEach(i => {
                                i.classList.remove('active');
                            });
                            
                            // Hiển thị hình ảnh phù hợp
                            img.classList.add('active');
                            
                            // Cập nhật thumbnail đang active
                            document.querySelectorAll('.product-thumb').forEach((thumb, idx) => {
                                thumb.classList.remove('active');
                                if (idx === index) {
                                    thumb.classList.add('active');
                                }
                            });
                            return false; // Break forEach
                        }
                    });
                }
            } catch (error) {
                console.error('Lỗi khi hiển thị hình ảnh màu:', error);
            }
        });
        
        colorOption.addEventListener('mouseleave', function(e) {
            e.stopPropagation();
            
            try {
                // Khôi phục ảnh ban đầu nếu có
                if (originalActiveImage) {
                    document.querySelectorAll('.product-main-image').forEach(img => {
                        img.classList.remove('active');
                    });
                    originalActiveImage.classList.add('active');
                    
                    if (originalActiveThumb) {
                        document.querySelectorAll('.product-thumb').forEach(thumb => {
                            thumb.classList.remove('active');
                        });
                        originalActiveThumb.classList.add('active');
                    }
                    
                    originalActiveImage = null;
                    originalActiveThumb = null;
                }
            } catch (error) {
                console.error('Lỗi khi khôi phục hình ảnh:', error);
            }
        });
    });

    // Xử lý khi người dùng submit form khi có biến thể
    const addToCartForm = document.querySelector('.product-form');
    if (addToCartForm && document.getElementById('selected_variant_id')) {
        addToCartForm.addEventListener('submit', function(e) {
            const variantId = document.getElementById('selected_variant_id').value;
            
            if (productVariants && productVariants.length > 0 && !variantId) {
                e.preventDefault();
                alert('Vui lòng chọn phiên bản sản phẩm trước khi thêm vào giỏ hàng');
            }
        });
    }
    
    // Cải thiện chức năng nút thêm vào wishlist
    const wishlistBtn = document.querySelector('.toggle-wishlist');
    if (wishlistBtn) {
        wishlistBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const productId = this.getAttribute('data-product-id');
            
            // Lưu trạng thái ban đầu để khôi phục nếu có lỗi
            const originalState = {
                classes: Array.from(this.classList),
                content: this.innerHTML,
                disabled: this.disabled
            };
            
            // Hiệu ứng phản hồi ngay lập tức
            this.classList.add('clicking');
            setTimeout(() => this.classList.remove('clicking'), 200);
            
            // Hiển thị trạng thái loading
            this.disabled = true;
            const originalIcon = this.querySelector('i').className;
            this.querySelector('i').className = 'bx bx-loader-alt bx-spin me-1';
            
            // Gửi request đến chính trang hiện tại thay vì API riêng biệt
            const formData = new FormData();
            formData.append('action', 'toggle_wishlist');
            formData.append('product_id', productId);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Network response was not ok: ${response.status}`);
                }
                return response.json();
            })
            .then(result => {
                if (result.status === 'success') {
                    // Cập nhật trạng thái nút dựa trên phản hồi
                    if (result.added) {
                        this.classList.remove('btn-outline-primary');
                        this.classList.add('btn-danger');
                        this.innerHTML = '<i class="bx bxs-heart me-1"></i> <span class="d-none d-md-inline">Đã yêu thích</span>';
                        
                        // Hiệu ứng heart beat
                        const heartIcon = this.querySelector('i');
                        heartIcon.classList.add('heart-beat');
                        setTimeout(() => heartIcon.classList.remove('heart-beat'), 800);
                        
                        // Hiển thị thông báo
                        showToast('success', 'Đã thêm vào danh sách yêu thích');
                    } else {
                        this.classList.remove('btn-danger');
                        this.classList.add('btn-outline-primary');
                        this.innerHTML = '<i class="bx bx-heart me-1"></i> <span class="d-none d-md-inline">Yêu thích</span>';
                        
                        // Hiển thị thông báo
                        showToast('info', 'Đã xóa khỏi danh sách yêu thích');
                    }
                } else if (result.error === 'login_required') {
                    // Khôi phục trạng thái ban đầu
                    restoreButtonState(this, originalState);
                    
                    // Hiển thị yêu cầu đăng nhập
                    Swal.fire({
                        title: 'Cần đăng nhập',
                        text: 'Vui lòng đăng nhập để sử dụng tính năng này',
                        icon: 'info',
                        showCancelButton: true,
                        confirmButtonText: 'Đăng nhập ngay',
                        cancelButtonText: 'Để sau'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = '/views/user/pages/login.php?redirect=' + encodeURIComponent(window.location.href);
                        }
                    });
                } else {
                    // Xử lý lỗi khác
                    throw new Error(result.message || 'Đã xảy ra lỗi không xác định');
                }
            })
            .catch(error => {
                console.error('Lỗi khi cập nhật wishlist:', error);
                
                // Khôi phục trạng thái ban đầu
                restoreButtonState(this, originalState);
                
                // Hiển thị thông báo lỗi
                showToast('error', 'Không thể cập nhật yêu thích. Vui lòng thử lại sau.');
            })
            .finally(() => {
                // Mở khóa nút
                this.disabled = false;
            });
        });
    }
    
    // Thêm hàm khôi phục trạng thái nút
    function restoreButtonState(button, originalState) {
        // Xóa tất cả các class
        button.className = '';
        
        // Thêm lại các class ban đầu
        originalState.classes.forEach(cls => button.classList.add(cls));
        
        // Khôi phục nội dung
        button.innerHTML = originalState.content;
        
        // Khôi phục trạng thái disabled
        button.disabled = originalState.disabled;
    }
    
    // Thêm hàm hiển thị toast
    function showToast(icon, message) {
        if (typeof Swal !== 'undefined') {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            });
            
            Toast.fire({
                icon: icon,
                title: message
            });
        } else {
            // Fallback nếu không có SweetAlert
            alert(message);
        }
    }
    
    // Hiệu ứng cho nút yêu thích trong sản phẩm liên quan cũng cần được cập nhật
    document.querySelectorAll('.related-products .add-to-wishlist').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const productId = this.getAttribute('data-product-id');
            const originalContent = this.innerHTML;
            
            // Hiển thị loading
            this.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i>';
            this.disabled = true;
            
            // Tạo form data
            const formData = new FormData();
            formData.append('action', 'toggle_wishlist');
            formData.append('product_id', productId);
            
            // Gửi request
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.status === 'success') {
                    if (result.added) {
                        this.innerHTML = '<i class="bx bxs-heart"></i>';
                        this.classList.add('active');
                        showToast('success', 'Đã thêm vào danh sách yêu thích');
                    } else {
                        this.innerHTML = '<i class="bx bx-heart"></i>';
                        this.classList.remove('active');
                        showToast('info', 'Đã xóa khỏi danh sách yêu thích');
                    }
                } else if (result.error === 'login_required') {
                    this.innerHTML = originalContent;
                    
                    Swal.fire({
                        title: 'Cần đăng nhập',
                        text: 'Vui lòng đăng nhập để sử dụng tính năng này',
                        icon: 'info',
                        showCancelButton: true,
                        confirmButtonText: 'Đăng nhập ngay',
                        cancelButtonText: 'Để sau'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = '/views/user/pages/login.php?redirect=' + encodeURIComponent(window.location.href);
                        }
                    });
                } else {
                    throw new Error(result.message || 'Đã xảy ra lỗi');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.innerHTML = originalContent;
                showToast('error', 'Không thể cập nhật yêu thích');
            })
            .finally(() => {
                this.disabled = false;
            });
        });
    });
    
    // Thêm CSS cho hiệu ứng heart beat
    const style = document.createElement('style');
    style.innerHTML = `
        @keyframes heartBeat {
            0% { transform: scale(1); }
            14% { transform: scale(1.3); }
            28% { transform: scale(1); }
            42% { transform: scale(1.3); }
            70% { transform: scale(1); }
        }
        
        .heart-beat {
            animation: heartBeat 0.8s;
            color: #fff;
        }
        
        .clicking {
            transform: scale(0.95);
            transition: transform 0.2s;
        }
        
        .product-card .add-to-wishlist.active {
            background-color: #dc3545;
            color: #fff;
        }
    `;
    document.head.appendChild(style);
    
    // Khởi tạo và sửa lỗi sự kiện click trên tất cả các nút
    document.querySelectorAll('button, .btn').forEach(button => {
        // Thêm hiệu ứng ripple cho tất cả các nút
        button.addEventListener('click', function(e) {
            const rect = this.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            const ripple = document.createElement('span');
            ripple.className = 'btn-ripple';
            ripple.style.left = `${x}px`;
            ripple.style.top = `${y}px`;
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });
});
</script>

<?php
// Các hàm truy vấn dữ liệu cho trang product.php

function getProductBySlug($slug) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            p.*, 
            b.name as brand_name, b.slug as brand_slug,
            c.name as category_name, c.slug as category_slug
        FROM Products p
        LEFT JOIN Brands b ON p.brand_id = b.brand_id
        LEFT JOIN Categories c ON p.category_id = c.category_id
        WHERE p.slug = ? AND p.status = 'active'
    ");
    $stmt->execute([$slug]);
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getProductImages($productId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT * FROM Product_Images 
        WHERE product_id = ? 
        ORDER BY is_primary DESC, position ASC
    ");
    $stmt->execute([$productId]);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getProductVariants($productId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT pv.*,
               (SELECT pi.image_url FROM Product_Images pi 
                WHERE pi.variant_id = pv.variant_id AND pi.is_primary = 1 
                LIMIT 1) as primary_image 
        FROM Product_Variants pv
        WHERE pv.product_id = ? AND pv.status = 'active'
        ORDER BY pv.price ASC
    ");
    $stmt->execute([$productId]);
    
    $variants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy hình ảnh chính cho mỗi biến thể nếu chưa có
    foreach ($variants as &$variant) {
        if (empty($variant['primary_image'])) {
            $stmtImg = $pdo->prepare("
                SELECT image_url FROM Product_Images 
                WHERE variant_id = ? 
                ORDER BY position ASC
                LIMIT 1
            ");
            $stmtImg->execute([$variant['variant_id']]);
            $img = $stmtImg->fetchColumn();
            
            if ($img) {
                $variant['primary_image'] = $img;
            }
        }
    }
    
    return $variants;
}

function getProductReviews($productId, $limit = 10) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT r.*, CONCAT(u.first_name, ' ', u.last_name) as user_name
        FROM Reviews r
        LEFT JOIN Users u ON r.user_id = u.user_id
        WHERE r.product_id = ? AND r.status = 'approved'
        ORDER BY r.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$productId, $limit]);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRatingStats($productId) {
    global $pdo;
    
    // Lấy tổng số đánh giá và rating trung bình
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_reviews,
            AVG(rating) as avg_rating
        FROM Reviews
        WHERE product_id = ? AND status = 'approved'
    ");
    $stmt->execute([$productId]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Lấy số lượng theo từng mức rating
    $stmt = $pdo->prepare("
        SELECT 
            rating,
            COUNT(*) as count
        FROM Reviews
        WHERE product_id = ? AND status = 'approved'
        GROUP BY rating
        ORDER BY rating DESC
    ");
    $stmt->execute([$productId]);
    $ratingCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Khởi tạo các mức rating từ 1-5
    $counts = [];
    for ($i = 1; $i <= 5; $i++) {
        $counts[$i] = $ratingCounts[$i] ?? 0;
    }
    
    return [
        'total_reviews' => $stats['total_reviews'] ?? 0,
        'avg_rating' => $stats['avg_rating'] ?? 0,
        'counts' => $counts
    ];
}

function getRelatedProducts($productId, $categoryId, $limit = 4) {
    global $pdo;
    
    // Truy vấn sản phẩm trong cùng danh mục
    $stmt = $pdo->prepare("
        SELECT 
            p.product_id, p.name, p.slug, p.price, p.sale_price,
            p.sale_start_date, p.sale_end_date, p.is_new,
            b.name as brand_name, b.slug as brand_slug,
            (SELECT pi.image_url FROM Product_Images pi 
             WHERE pi.product_id = p.product_id AND pi.is_primary = 1 
             LIMIT 1) as image_url
        FROM Products p
        LEFT JOIN Brands b ON p.brand_id = b.brand_id
        WHERE p.category_id = ? AND p.product_id != ? AND p.status = 'active'
        ORDER BY RAND()
        LIMIT ?
    ");
    $stmt->execute([$categoryId, $productId, $limit]);
    
    $relatedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Nếu không có sản phẩm liên quan trong cùng danh mục, lấy các sản phẩm nổi bật
    if (count($relatedProducts) == 0) {
        $stmt = $pdo->prepare("
            SELECT 
                p.product_id, p.name, p.slug, p.price, p.sale_price,
                p.sale_start_date, p.sale_end_date, p.is_new,
                b.name as brand_name, b.slug as brand_slug,
                (SELECT pi.image_url FROM Product_Images pi 
                WHERE pi.product_id = p.product_id AND pi.is_primary = 1 
                LIMIT 1) as image_url
            FROM Products p
            LEFT JOIN Brands b ON p.brand_id = b.brand_id
            WHERE p.product_id != ? AND p.status = 'active'
            ORDER BY p.is_featured DESC, RAND()
            LIMIT ?
        ");
        $stmt->execute([$productId, $limit]);
        $relatedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    return $relatedProducts;
}

function isProductInWishlist($userId, $productId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM Wishlist 
        WHERE user_id = ? AND product_id = ?
    ");
    $stmt->execute([$userId, $productId]);
    
    return $stmt->fetchColumn() > 0;
}
?>
</rewritten_file>