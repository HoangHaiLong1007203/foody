<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

date_default_timezone_set('Asia/Ho_Chi_Minh'); // Đặt múi giờ Việt Nam

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Xử lý các tham số lọc
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = 12; // Số sản phẩm mỗi trang
    $offset = ($page - 1) * $limit;
    
    // Xây dựng query cơ bản
    $sql = "
        SELECT p.product_id, p.name, p.slug, p.price, p.sale_price, 
               p.sale_start_date, p.sale_end_date, p.is_new, p.is_featured,
               b.name as brand_name, b.slug as brand_slug,
               c.name as category_name, c.slug as category_slug,
               pi.image_url as primary_image
        FROM Products p
        LEFT JOIN Brands b ON p.brand_id = b.brand_id
        LEFT JOIN Categories c ON p.category_id = c.category_id
        LEFT JOIN Product_Images pi ON p.product_id = pi.product_id AND pi.is_primary = 1
        WHERE p.status = 'active'
    ";
    
    // Thêm điều kiện lọc
    $conditions = [];
    $params = [];
    
    // Lọc theo danh mục
    if (!empty($_GET['category'])) {
        $conditions[] = "c.slug = ?";
        $params[] = $_GET['category'];
    }
    
    // Lọc theo thương hiệu
    if (!empty($_GET['brand'])) {
        $conditions[] = "b.slug = ?";
        $params[] = $_GET['brand'];
    }
    
    // Lọc theo giá
    if (!empty($_GET['price_min'])) {
        $conditions[] = "p.price >= ?";
        $params[] = floatval($_GET['price_min']);
    }
    if (!empty($_GET['price_max'])) {
        $conditions[] = "p.price <= ?";
        $params[] = floatval($_GET['price_max']);
    }
    
    // Lọc theo đánh giá
    if (!empty($_GET['rating'])) {
        $conditions[] = "(SELECT AVG(rating) FROM Reviews r WHERE r.product_id = p.product_id AND r.status = 'approved') >= ?";
        $params[] = floatval($_GET['rating']);
    }
    
    // Tìm kiếm theo từ khóa
    if (!empty($_GET['search'])) {
        $searchTerm = '%' . $_GET['search'] . '%';
        $conditions[] = "(p.name LIKE ? OR p.short_description LIKE ?)";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    // Thêm điều kiện vào query
    if (!empty($conditions)) {
        $sql .= " AND " . implode(" AND ", $conditions);
    }
    
    // Thêm sắp xếp
    $sortField = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
    $sortOrder = isset($_GET['order']) ? $_GET['order'] : 'DESC';
    $allowedSortFields = ['created_at', 'price', 'name'];
    $allowedSortOrders = ['ASC', 'DESC'];
    
    if (!in_array($sortField, $allowedSortFields)) {
        $sortField = 'created_at';
    }
    if (!in_array($sortOrder, $allowedSortOrders)) {
        $sortOrder = 'DESC';
    }
    
    $sql .= " ORDER BY p.$sortField $sortOrder";
    
    // Query đếm tổng số sản phẩm
    $countQuery = "SELECT COUNT(*) FROM ($sql) as count_table";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalProducts = $stmt->fetchColumn();
    $totalPages = ceil($totalProducts / $limit);
    
    // Query lấy sản phẩm theo trang
    $sql .= " LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy danh sách danh mục và thương hiệu cho bộ lọc
    $categories = $pdo->query("
        SELECT c.name, c.slug, COUNT(p.product_id) as product_count 
        FROM Categories c 
        LEFT JOIN Products p ON c.category_id = p.category_id 
        WHERE c.status = 'active' AND c.deleted_at IS NULL 
        GROUP BY c.category_id 
        ORDER BY c.name
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $brands = $pdo->query("
        SELECT b.name, b.slug, COUNT(p.product_id) as product_count 
        FROM Brands b 
        LEFT JOIN Products p ON b.brand_id = p.brand_id 
        WHERE b.status = 'active' AND b.deleted_at IS NULL 
        GROUP BY b.brand_id 
        ORDER BY b.name
    ")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = "Sản phẩm - WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<!-- CSS nâng cao cho trang sản phẩm -->
<style>
    /* Main Colors */
    :root {
        --primary-color: #3f51b5;
        --secondary-color: #f50057;
        --success-color: #4caf50;
        --info-color: #00bcd4;
        --warning-color: #ff9800;
        --danger-color: #f44336;
        --light-color: #f5f5f5;
        --dark-color: #212121;
        --body-bg: #f8f9fa;
        --card-shadow: 0 1px 20px 0 rgba(0,0,0,0.05);
        --hover-shadow: 0 5px 25px 0 rgba(0,0,0,0.1);
        --transition-speed: 0.3s;
    }
    
    body {
        background-color: var(--body-bg);
    }

    /* Products Layout */
    .products-page {
        padding: 40px 0;
    }
    
    /* Filter Sidebar */
    .filter-sidebar {
        background-color: #fff;
        border-radius: 10px;
        box-shadow: var(--card-shadow);
        padding: 25px;
        margin-bottom: 25px;
        position: sticky;
        top: 20px;
    }
    
    .filter-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .filter-title {
        font-size: 18px;
        font-weight: 600;
        margin: 0;
        color: var(--dark-color);
    }
    
    .filter-reset {
        font-size: 14px;
        color: var(--danger-color);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
    }
    
    .filter-reset i {
        margin-right: 5px;
    }
    
    .filter-group {
        margin-bottom: 25px;
        border-bottom: 1px solid rgba(0,0,0,0.06);
        padding-bottom: 20px;
    }
    
    .filter-group:last-child {
        margin-bottom: 0;
        border-bottom: none;
        padding-bottom: 0;
    }
    
    .filter-group-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        cursor: pointer;
        margin-bottom: 15px;
    }
    
    .filter-group-title {
        font-size: 16px;
        font-weight: 600;
        margin: 0;
        color: var(--dark-color);
    }
    
    .filter-group-toggle {
        transition: transform var(--transition-speed);
    }
    
    .filter-group-toggle.collapsed {
        transform: rotate(-90deg);
    }
    
    .filter-content {
        max-height: 250px;
        overflow-y: auto;
        padding-right: 5px;
        scrollbar-width: thin;
        scrollbar-color: rgba(0,0,0,0.2) transparent;
    }
    
    .filter-content::-webkit-scrollbar {
        width: 4px;
    }
    
    .filter-content::-webkit-scrollbar-track {
        background: transparent;
    }
    
    .filter-content::-webkit-scrollbar-thumb {
        background-color: rgba(0,0,0,0.2);
        border-radius: 4px;
    }
    
    /* Custom Checkbox */
    .custom-checkbox {
        display: flex;
        align-items: center;
        margin-bottom: 10px;
        cursor: pointer;
    }
    
    .custom-checkbox input {
        position: absolute;
        opacity: 0;
        cursor: pointer;
        height: 0;
        width: 0;
    }
    
    .checkmark {
        position: relative;
        height: 18px;
        width: 18px;
        background-color: #fff;
        border: 1px solid #ddd;
        border-radius: 3px;
        margin-right: 10px;
        transition: all var(--transition-speed);
    }
    
    .custom-checkbox:hover input ~ .checkmark {
        border-color: var(--primary-color);
    }
    
    .custom-checkbox input:checked ~ .checkmark {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
    }
    
    .checkmark:after {
        content: "";
        position: absolute;
        display: none;
        left: 6px;
        top: 2px;
        width: 5px;
        height: 10px;
        border: solid white;
        border-width: 0 2px 2px 0;
        transform: rotate(45deg);
    }
    
    .custom-checkbox input:checked ~ .checkmark:after {
        display: block;
    }
    
    .custom-checkbox .filter-label {
        font-size: 14px;
        flex-grow: 1;
        display: flex;
        justify-content: space-between;
    }
    
    .filter-count {
        background-color: #f1f1f1;
        border-radius: 20px;
        padding: 2px 8px;
        font-size: 12px;
        color: #666;
    }
    
    /* Price Range Slider */
    .price-slider {
        margin-top: 15px;
        padding: 0 10px;
    }
    
    .price-inputs {
        display: flex;
        justify-content: space-between;
        margin-top: 20px;
    }
    
    .price-inputs input {
        width: 45%;
        border: 1px solid #ddd;
        border-radius: 5px;
        padding: 8px 10px;
        font-size: 14px;
        transition: border-color var(--transition-speed);
    }
    
    .price-inputs input:focus {
        border-color: var(--primary-color);
        outline: none;
    }
    
    .noUi-target {
        height: 6px;
        border-radius: 3px;
        border: none;
        box-shadow: none;
        background-color: #f1f1f1;
    }
    
    .noUi-handle {
        width: 20px !important;
        height: 20px !important;
        border-radius: 50%;
        border: 2px solid var(--primary-color) !important;
        box-shadow: none !important;
        cursor: pointer;
        background: #fff;
        top: -8px !important;
        right: -10px !important;
    }
    
    .noUi-handle:before, 
    .noUi-handle:after {
        display: none;
    }
    
    .noUi-connect {
        background: var(--primary-color);
    }
    
    /* Rating Filter */
    .rating-item {
        margin-bottom: 10px;
        cursor: pointer;
    }
    
    .rating-stars {
        display: flex;
        align-items: center;
    }
    
    .rating-stars i {
        color: #ffc107;
        font-size: 18px;
        margin-right: 2px;
    }
    
    .rating-text {
        margin-left: 8px;
        font-size: 13px;
        color: #666;
    }
    
    /* Color Filter */
    .color-options {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 10px;
    }
    
    .color-option {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        cursor: pointer;
        position: relative;
        border: 1px solid #ddd;
    }
    
    .color-option.selected {
        border: 2px solid var(--primary-color);
    }
    
    .color-option.selected:after {
        content: '\f00c';
        font-family: 'boxicons';
        position: absolute;
        color: #fff;
        font-size: 16px;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-shadow: 0 0 2px rgba(0,0,0,0.5);
    }
    
    /* Products Toolbar */
    .products-toolbar {
        background-color: #fff;
        border-radius: 10px;
        box-shadow: var(--card-shadow);
        padding: 20px;
        margin-bottom: 25px;
    }
    
    .total-products {
        font-size: 15px;
        color: #666;
    }
    
    .products-view-options {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .view-btn {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        background-color: #f5f5f5;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border: none;
        transition: all var(--transition-speed);
    }
    
    .view-btn.active {
        background-color: var(--primary-color);
        color: #fff;
    }
    
    .view-btn:hover {
        background-color: #e0e0e0;
    }
    
    .view-btn.active:hover {
        background-color: var(--primary-color);
    }
    
    .products-sorting .form-select {
        border-radius: 8px;
        border: 1px solid #ddd;
        padding: 10px 15px;
        font-size: 14px;
        cursor: pointer;
        background-color: #f5f5f5;
        transition: all var(--transition-speed);
    }
    
    .products-sorting .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: none;
    }
    
    /* Product Card */
    .product-grid {
        transition: all var(--transition-speed);
    }
    
    .product-grid.view-list .product-col {
        width: 100%;
        max-width: 100%;
        flex: 0 0 100%;
    }
    
    .product-grid.view-list .product-card {
        display: flex;
        flex-direction: row;
    }
    
    .product-grid.view-list .product-img {
        width: 200px;
        border-radius: 10px 0 0 10px;
        height: 100%;
    }
    
    .product-grid.view-list .product-info {
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    
    .product-grid.view-list .product-buttons {
        position: static;
        margin-top: auto;
        background: none;
        justify-content: flex-start;
        gap: 10px;
    }
    
    .product-card {
        background-color: #fff;
        border-radius: 10px;
        box-shadow: var(--card-shadow);
        overflow: hidden;
        transition: all var(--transition-speed);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--hover-shadow);
    }
    
    .product-img {
        position: relative;
        overflow: hidden;
        padding-top: 100%; /* 1:1 Aspect Ratio */
    }
    
    .product-img img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform var(--transition-speed);
    }
    
    .product-card:hover .product-img img {
        transform: scale(1.05);
    }
    
    .product-badge {
        position: absolute;
        right: 10px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 600;
        z-index: 2;
        padding: 4px 8px;
        text-transform: uppercase;
    }
    
    .product-badge.new {
        top: 10px;
        background-color: var(--success-color);
        color: #fff;
    }
    
    .product-badge.sale {
        top: 40px;
        background-color: var(--danger-color);
        color: #fff;
        display: none; /* Ẩn nhãn sale cũ */
    }
    
    .product-buttons {
        position: absolute;
        bottom: -50px;
        left: 0;
        right: 0;
        display: flex;
        justify-content: center;
        gap: 8px;
        padding: 12px;
        background-color: rgba(255, 255, 255, 0.9);
        transition: all 0.3s ease;
        z-index: 2;
    }
    
    .product-card:hover .product-buttons {
        bottom: 0;
    }
    
    .product-info {
        padding: 20px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }
    
    .product-brand {
        font-size: 12px;
        color: #888;
        margin-bottom: 5px;
    }
    
    .product-brand a {
        color: #888;
        text-decoration: none;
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
        transition: color var(--transition-speed);
    }
    
    .product-name a:hover {
        color: var(--primary-color);
    }
    
    .product-rating {
        margin-bottom: 15px;
        display: flex;
        align-items: center;
    }
    
    .stars {
        display: flex;
        margin-right: 5px;
    }
    
    .stars i {
        color: #ffc107;
        font-size: 14px;
        margin-right: 2px;
    }
    
    .rating-count {
        font-size: 12px;
        color: #888;
    }
    
    .product-price {
        display: flex;
        flex-direction: column;
        margin-top: 10px;
    }
    
    .price-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .current-price {
        color: #f44336;
        font-weight: 700;
        font-size: 18px;
        display: inline-block !important;
    }
    
    .old-price {
        color: #757575;
        text-decoration: line-through;
        font-size: 14px;
        display: inline-block !important;
        margin-left: 5px;
    }
    
    .save-amount {
        color: var(--success-color);
        font-size: 12px;
        font-weight: 500;
        margin-top: 4px;
        display: block;
    }
    
    .discount-percent {
        background-color: var(--success-color);
        color: white;
        font-size: 11px;
        padding: 2px 6px;
        border-radius: 2px;
        margin-left: 5px;
        font-weight: 600;
    }
    
    /* Action Buttons */
    .btn-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        outline: none;
        background-color: #f5f5f5;
        color: #555;
        font-size: 20px;
        cursor: pointer;
        transition: all var(--transition-speed);
    }
    
    .btn-icon:hover {
        background-color: var(--primary-color);
        color: #fff;
    }
    
    .btn-icon.add-to-wishlist.active {
        background-color: var(--danger-color);
        color: #fff;
    }
    
    .btn-icon.add-to-cart {
        background-color: var(--primary-color);
        color: #fff;
    }
    
    .btn-icon.add-to-cart:hover {
        background-color: #303f9f;
    }
    
    /* Pagination */
    .pagination {
        margin-top: 30px;
    }
    
    .pagination .page-item {
        margin: 0 3px;
    }
    
    .pagination .page-link {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #555;
        border: none;
        background-color: #f5f5f5;
        font-weight: 500;
        transition: all var(--transition-speed);
    }
    
    .pagination .page-link:hover {
        background-color: #e0e0e0;
        color: var(--dark-color);
    }
    
    .pagination .page-item.active .page-link {
        background-color: var(--primary-color);
        color: #fff;
    }
    
    .pagination .page-item.disabled .page-link {
        color: #aaa;
        background-color: #f9f9f9;
    }
    
    /* No image placeholder */
    .no-image {
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #f9f9f9;
        color: #ccc;
    }
    
    .no-image i {
        font-size: 48px;
    }
    
    /* Floating filter button for mobile */
    .filter-toggle-btn {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background-color: var(--primary-color);
        color: #fff;
        display: none;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 1000;
        border: none;
        cursor: pointer;
    }
    
    /* Filter sidebar overlay for mobile */
    .filter-sidebar-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0,0,0,0.5);
        z-index: 1040;
        display: none;
    }
    
    /* Responsive adjustments */
    @media (max-width: 991px) {
        .filter-sidebar {
            position: fixed;
            top: 0;
            left: -320px;
            width: 320px;
            height: 100%;
            z-index: 1050;
            overflow-y: auto;
            transition: left var(--transition-speed);
            border-radius: 0;
            margin-bottom: 0;
        }
        
        .filter-sidebar.show {
            left: 0;
        }
        
        .filter-toggle-btn {
            display: flex;
        }
        
        .filter-sidebar-overlay.show {
            display: block;
        }
        
        .filter-header {
            position: sticky;
            top: 0;
            background-color: #fff;
            z-index: 1;
            padding-top: 10px;
        }
        
        .products-toolbar {
            flex-wrap: wrap;
        }
        
        .products-sorting {
            order: 3;
            width: 100%;
            margin-top: 10px;
        }
        
        .product-grid.view-list .product-img {
            width: 120px;
        }
    }
    
    @media (max-width: 767px) {
        .product-grid.view-list .product-card {
            flex-direction: column;
        }
        
        .product-grid.view-list .product-img {
            width: 100%;
            border-radius: 10px 10px 0 0;
        }
        
        .products-toolbar .row > div {
            margin-bottom: 10px;
        }
    }
    
    /* Animation */
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    .fade-in {
        animation: fadeIn 0.5s ease-in-out;
    }
    
    /* Empty state */
    .empty-products {
        text-align: center;
        padding: 50px 20px;
        background-color: #fff;
        border-radius: 10px;
        box-shadow: var(--card-shadow);
    }
    
    .empty-products i {
        font-size: 60px;
        color: #ddd;
        margin-bottom: 20px;
        display: block;
    }
    
    .empty-products h3 {
        font-size: 20px;
        margin-bottom: 10px;
        color: var(--dark-color);
    }
    
    .empty-products p {
        color: #888;
        margin-bottom: 20px;
    }
    
    /* Skeleton loading */
    .skeleton {
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 100%;
        animation: skeleton-loading 1.5s infinite;
        border-radius: 4px;
    }
    
    @keyframes skeleton-loading {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
    
    .product-skeleton .skeleton-img {
        height: 200px;
        margin-bottom: 15px;
        border-radius: 10px 10px 0 0;
    }
    
    .product-skeleton .skeleton-title {
        height: 16px;
        margin-bottom: 10px;
        width: 80%;
    }
    
    .product-skeleton .skeleton-rating {
        height: 14px;
        margin-bottom: 15px;
        width: 60%;
    }
    
    .product-skeleton .skeleton-price {
        height: 22px;
        width: 40%;
    }
    
    /* Nhãn "Mới" và "Giảm giá" gọn và rõ ràng hơn */
    .new-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        background-color: #4CAF50;
        color: white;
        font-size: 10px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 3px;
        z-index: 2;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .discount-tag {
        position: absolute;
        top: 10px;
        left: -5px;
        z-index: 5;
        background-color: #f44336;
        color: white;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 700;
        border-radius: 0 4px 4px 0;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        display: inline-block !important;
    }
    
    .discount-tag:before {
        content: '';
        position: absolute;
        left: 0;
        bottom: -5px;
        border-top: 5px solid #b71c1c;
        border-left: 5px solid transparent;
        filter: brightness(0.8);
    }
    
    /* Badge cho sản phẩm nổi bật */
    .featured-badge {
        position: absolute;
        top: 40px;
        right: 10px;
        background-color: var(--warning-color);
        color: white;
        font-size: 10px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 3px;
        z-index: 2;
        text-transform: uppercase;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    /* Ẩn nhãn cũ */
    .product-badge.new,
    .product-badge.sale {
        display: none;
    }
    
    /* Highlight cho sản phẩm đang sale */
    .product-card.on-sale {
        border: 1px solid rgba(244, 67, 54, 0.15);
        box-shadow: 0 3px 10px rgba(244, 67, 54, 0.1);
    }
    
    .product-card.on-sale:hover {
        box-shadow: 0 5px 20px rgba(244, 67, 54, 0.15);
    }
</style>

<main class="products-page py-5">
    <div class="container">
        <div class="row">
            <!-- Sidebar lọc -->
            <div class="col-lg-3">
                <div class="filter-sidebar">
                    <!-- Lọc theo danh mục -->
                    <div class="filter-group">
                        <h3 class="filter-title">Danh mục</h3>
                        <div class="filter-content">
                            <?php foreach ($categories as $category): ?>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="cat_<?php echo $category['slug']; ?>"
                                           name="category[]" value="<?php echo $category['slug']; ?>"
                                           <?php echo (!empty($_GET['category']) && $_GET['category'] == $category['slug']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="cat_<?php echo $category['slug']; ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                        <span class="badge bg-light text-dark"><?php echo $category['product_count']; ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Lọc theo thương hiệu -->
                    <div class="filter-group">
                        <h3 class="filter-title">Thương hiệu</h3>
                        <div class="filter-content">
                            <?php foreach ($brands as $brand): ?>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="brand_<?php echo $brand['slug']; ?>"
                                           name="brand[]" value="<?php echo $brand['slug']; ?>"
                                           <?php echo (!empty($_GET['brand']) && $_GET['brand'] == $brand['slug']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="brand_<?php echo $brand['slug']; ?>">
                                        <?php echo htmlspecialchars($brand['name']); ?>
                                        <span class="badge bg-light text-dark"><?php echo $brand['product_count']; ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Lọc theo giá -->
                    <div class="filter-group">
                        <h3 class="filter-title">Giá</h3>
                        <div class="filter-content">
                            <div class="price-range">
                                <input type="number" class="form-control" id="price_min" name="price_min" 
                                       placeholder="Từ" value="<?php echo $_GET['price_min'] ?? ''; ?>">
                                <span class="price-separator">-</span>
                                <input type="number" class="form-control" id="price_max" name="price_max" 
                                       placeholder="Đến" value="<?php echo $_GET['price_max'] ?? ''; ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Lọc theo đánh giá -->
                    <div class="filter-group">
                        <h3 class="filter-title">Đánh giá</h3>
                        <div class="filter-content">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <div class="form-check">
                                    <input type="radio" class="form-check-input" id="rating_<?php echo $i; ?>"
                                           name="rating" value="<?php echo $i; ?>"
                                           <?php echo (!empty($_GET['rating']) && $_GET['rating'] == $i) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="rating_<?php echo $i; ?>">
                                        <?php for ($j = 1; $j <= 5; $j++): ?>
                                            <i class="bx <?php echo ($j <= $i) ? 'bxs-star' : 'bx-star'; ?> text-warning"></i>
                                        <?php endfor; ?>
                                        <span class="text-muted">(<?php echo $i; ?> sao trở lên)</span>
                                    </label>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <!-- Nút áp dụng lọc -->
                    <button type="button" class="btn btn-primary w-100" id="apply-filter">
                        Áp dụng bộ lọc
                    </button>
                </div>
            </div>

            <!-- Danh sách sản phẩm -->
            <div class="col-lg-9">
                <!-- Toolbar -->
                <div class="products-toolbar mb-4">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="total-products">
                                Hiển thị <?php echo count($products); ?> trên <?php echo $totalProducts; ?> sản phẩm
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="products-sorting d-flex justify-content-md-end">
                                <select class="form-select" id="sort-products">
                                    <option value="created_at-DESC" <?php echo ($sortField == 'created_at' && $sortOrder == 'DESC') ? 'selected' : ''; ?>>
                                        Mới nhất
                                    </option>
                                    <option value="price-ASC" <?php echo ($sortField == 'price' && $sortOrder == 'ASC') ? 'selected' : ''; ?>>
                                        Giá tăng dần
                                    </option>
                                    <option value="price-DESC" <?php echo ($sortField == 'price' && $sortOrder == 'DESC') ? 'selected' : ''; ?>>
                                        Giá giảm dần
                                    </option>
                                    <option value="name-ASC" <?php echo ($sortField == 'name' && $sortOrder == 'ASC') ? 'selected' : ''; ?>>
                                        Tên A-Z
                                    </option>
                                    <option value="name-DESC" <?php echo ($sortField == 'name' && $sortOrder == 'DESC') ? 'selected' : ''; ?>>
                                        Tên Z-A
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grid sản phẩm -->
                <div class="row products-grid">
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $product): 
                            // Kiểm tra xem sản phẩm có đang trong thời gian giảm giá không
                            $now = time();
                            $saleActive = false;
                            
                            if (!empty($product['sale_price']) && $product['sale_price'] > 0 && $product['sale_price'] < $product['price']) {
                                // Trường hợp 1: Có ngày bắt đầu và kết thúc sale
                                if (!empty($product['sale_start_date']) && !empty($product['sale_end_date'])) {
                                    $saleStartDate = strtotime($product['sale_start_date']);
                                    $saleEndDate = strtotime($product['sale_end_date']);
                                    
                                    if ($now >= $saleStartDate && $now <= $saleEndDate) {
                                        $saleActive = true;
                                    }
                                } 
                                // Trường hợp 2: Chỉ có sale_price mà không có ngày
                                else {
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
                        ?>
                        
                        <div class="col-6 col-md-4 col-lg-3 mb-4">
                            <div class="product-card h-100 <?php echo $saleActive ? 'on-sale' : ''; ?>">
                                <div class="product-img">
                                    <a href="/views/user/pages/product.php?slug=<?php echo htmlspecialchars($product['slug']); ?>">
                                        <?php if (!empty($product['primary_image'])): ?>
                                            <img src="<?php echo htmlspecialchars($product['primary_image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="img-fluid">
                                        <?php else: ?>
                                            <div class="no-image"><i class="bx bx-package"></i></div>
                                        <?php endif; ?>
                                    </a>
                                    
                                    <?php if ($product['is_new']): ?>
                                        <span class="new-badge">Mới</span>
                                    <?php endif; ?>
                                    
                                    <?php if ($product['is_featured']): ?>
                                        <span class="featured-badge">Nổi bật</span>
                                    <?php endif; ?>
                                    
                                    <?php if ($saleActive && $discountPercent > 0): ?>
                                        <div class="discount-tag">Giảm <?php echo $discountPercent; ?>%</div>
                                    <?php endif; ?>
                                    
                                    <div class="product-buttons">
                                        <button class="btn btn-icon btn-sm btn-light add-to-wishlist" data-product-id="<?php echo $product['product_id']; ?>">
                                            <i class="bx bx-heart"></i>
                                        </button>
                                        <button class="btn btn-icon btn-sm btn-light quick-view" data-product-id="<?php echo $product['product_id']; ?>">
                                            <i class="bx bx-search"></i>
                                        </button>
                                        <button class="btn btn-icon btn-sm btn-primary add-to-cart" data-product-id="<?php echo $product['product_id']; ?>">
                                            <i class="bx bx-cart"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="product-info p-3">
                                    <?php if (!empty($product['brand_name'])): ?>
                                        <div class="product-brand">
                                            <a href="/views/user/pages/brand.php?slug=<?php echo htmlspecialchars($product['brand_slug']); ?>">
                                                <?php echo htmlspecialchars($product['brand_name']); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <h3 class="product-name">
                                        <a href="/views/user/pages/product.php?slug=<?php echo htmlspecialchars($product['slug']); ?>">
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </a>
                                    </h3>
                                    
                                    <div class="product-price">
                                        <?php if ($saleActive && $product['sale_price'] > 0): ?>
                                            <div class="price-row">
                                                <span class="current-price"><?php echo number_format($product['sale_price'], 0, ',', '.'); ?>₫</span>
                                                <span class="old-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>₫</span>
                                                <?php if ($discountPercent > 0): ?>
                                                    <!-- <span class="discount-percent">-<?php echo $discountPercent; ?>%</span> -->
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($saveAmount > 0): ?>
                                                <!-- <span class="save-amount">Tiết kiệm: <?php echo number_format($saveAmount, 0, ',', '.'); ?>₫</span> -->
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <!-- <div class="price-row">
                                                <span class="current-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>₫</span>
                                            </div> -->
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <div class="empty-state">
                                <i class="bx bx-search-alt bx-lg text-muted"></i>
                                <h3 class="mt-3">Không tìm thấy sản phẩm nào</h3>
                                <p class="text-muted">Thử thay đổi bộ lọc hoặc tìm kiếm với từ khóa khác</p>
                                <a href="/views/user/pages/products.php" class="btn btn-primary mt-3">Xem tất cả sản phẩm</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo ($page > 1) ? '?page=' . ($page - 1) . '&' . http_build_query($_GET) : '#'; ?>" aria-label="Previous">
                                <i class="bx bx-chevron-left"></i>
                            </a>
                        </li>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $startPage + 4);
                        if ($endPage - $startPage < 4) {
                            $startPage = max(1, $endPage - 4);
                        }
                        
                        for ($i = $startPage; $i <= $endPage; $i++):
                        ?>
                        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i . '&' . http_build_query($_GET); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo ($page < $totalPages) ? '?page=' . ($page + 1) . '&' . http_build_query($_GET) : '#'; ?>" aria-label="Next">
                                <i class="bx bx-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- Mobile filter toggle button -->
<button class="filter-toggle-btn" id="filterToggleBtn">
    <i class="bx bx-filter-alt"></i>
</button>

<!-- Filter sidebar overlay -->
<div class="filter-sidebar-overlay" id="filterSidebarOverlay"></div>

<!-- Quick view modal -->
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
                        <p class="ms-3 mb-0">Đang tải thông tin sản phẩm...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/nouislider@14.6.3/distribute/nouislider.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/nouislider@14.6.3/distribute/nouislider.min.css">

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize price range slider
    const priceSlider = document.getElementById('priceRangeSlider');
    if (priceSlider) {
        const minPrice = <?php echo $minPrice ?? 0; ?>;
        const maxPrice = <?php echo $maxPrice ?? 10000000; ?>;
        
        // Get initial filter values from URL
        const urlParams = new URLSearchParams(window.location.search);
        const initialMin = parseInt(urlParams.get('min_price')) || minPrice;
        const initialMax = parseInt(urlParams.get('max_price')) || maxPrice;
        
        noUiSlider.create(priceSlider, {
            start: [initialMin, initialMax],
            connect: true,
            step: 50000,
            range: {
                'min': minPrice,
                'max': maxPrice
            },
            format: {
                to: function (value) {
                    return Math.round(value);
                },
                from: function (value) {
                    return Number(value);
                }
            }
        });
        
        const minPriceInput = document.getElementById('minPrice');
        const maxPriceInput = document.getElementById('maxPrice');
        
        priceSlider.noUiSlider.on('update', function (values, handle) {
            const value = values[handle];
            
            if (handle === 0) {
                minPriceInput.value = new Intl.NumberFormat('vi-VN').format(value) + '₫';
            } else {
                maxPriceInput.value = new Intl.NumberFormat('vi-VN').format(value) + '₫';
            }
        });
    }
    
    // Toggle filter sidebar on mobile
    const filterToggleBtn = document.getElementById('filterToggleBtn');
    const filterSidebar = document.getElementById('filterSidebar');
    const filterSidebarOverlay = document.getElementById('filterSidebarOverlay');
    
    if (filterToggleBtn && filterSidebar && filterSidebarOverlay) {
        filterToggleBtn.addEventListener('click', function() {
            filterSidebar.classList.add('show');
            filterSidebarOverlay.classList.add('show');
            document.body.style.overflow = 'hidden';
        });
        
        filterSidebarOverlay.addEventListener('click', function() {
            filterSidebar.classList.remove('show');
            filterSidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }
    
    // Product view toggle (grid/list)
    const viewButtons = document.querySelectorAll('.view-btn');
    const productGrid = document.getElementById('productGrid');
    
    // Load saved view from localStorage
    const savedView = localStorage.getItem('productsView') || 'grid';
    viewButtons.forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.view === savedView) {
            btn.classList.add('active');
        }
    });
    
    viewButtons.forEach(button => {
        button.addEventListener('click', function() {
            const view = this.dataset.view;
            
            // Update active button
            viewButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            // Update grid view
            if (productGrid) {
                if (view === 'list') {
                    productGrid.classList.add('view-list');
                } else {
                    productGrid.classList.remove('view-list');
                }
            }
            
            // Save preference
            localStorage.setItem('productsView', view);
        });
    });
    
    // Update sorting and filter
    const sortSelector = document.getElementById('sort-products');
    if (sortSelector) {
        sortSelector.addEventListener('change', function() {
            const [field, order] = this.value.split('-');
            
            // Update URL with sorting parameters
            const url = new URL(window.location.href);
            url.searchParams.set('sort', field);
            url.searchParams.set('order', order);
            window.location.href = url.toString();
        });
    }
    
    // Filter form submission
    const applyFilterBtn = document.getElementById('apply-filter');
    if (applyFilterBtn) {
        applyFilterBtn.addEventListener('click', function() {
            // Get all filter values
            const url = new URL(window.location.origin + window.location.pathname);
            
            // Categories
            const categoryCheckboxes = document.querySelectorAll('input[name="category[]"]:checked');
            categoryCheckboxes.forEach(checkbox => {
                url.searchParams.append('category', checkbox.value);
            });
            
            // Brands
            const brandCheckboxes = document.querySelectorAll('input[name="brand[]"]:checked');
            brandCheckboxes.forEach(checkbox => {
                url.searchParams.append('brand', checkbox.value);
            });
            
            // Rating
            const ratingRadio = document.querySelector('input[name="rating"]:checked');
            if (ratingRadio) {
                url.searchParams.set('rating', ratingRadio.value);
            }
            
            // Price range
            if (priceSlider) {
                const values = priceSlider.noUiSlider.get();
                url.searchParams.set('min_price', values[0]);
                url.searchParams.set('max_price', values[1]);
            }
            
            // Preserve sorting if exists
            const currentUrl = new URL(window.location.href);
            if (currentUrl.searchParams.has('sort')) {
                url.searchParams.set('sort', currentUrl.searchParams.get('sort'));
            }
            if (currentUrl.searchParams.has('order')) {
                url.searchParams.set('order', currentUrl.searchParams.get('order'));
            }
            
            // Navigate to filtered URL
            window.location.href = url.toString();
        });
    }
    
    // Quick View functionality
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
                            // Setup quantity controls
                            setupQuantityControls();
                            
                            // Setup add to cart form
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
    
    // Setup quantity controls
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
    
    // Setup add to cart from quick view
    function setupQuickViewAddToCart() {
        const form = document.getElementById('quickViewAddToCartForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                
                // Show loading state
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalBtnText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Đang xử lý...';
                submitBtn.disabled = true;
                
                fetch('/api/user/cart.php?action=add', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    // Restore button state
                    submitBtn.disabled = false;
                    
                    if (result.status === 'success') {
                        // Update cart count
                        updateCartCount(result.cart_count);
                        
                        // Show success message
                        submitBtn.innerHTML = '<i class="bx bx-check"></i> Đã thêm vào giỏ';
                        setTimeout(() => {
                            submitBtn.innerHTML = originalBtnText;
                        }, 2000);
                        
                        // Show toast notification
                        Swal.fire({
                            title: 'Thành công!',
                            text: 'Sản phẩm đã được thêm vào giỏ hàng',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false,
                            position: 'top-end',
                            toast: true
                        });
                        
                        // Close modal after a short delay
                        setTimeout(() => {
                            quickViewModal.hide();
                        }, 1000);
                    } else {
                        // Restore button text
                        submitBtn.innerHTML = originalBtnText;
                        
                        // Show error message
                        handleApiError(result);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                    
                    Swal.fire({
                        title: 'Lỗi!',
                        text: 'Đã xảy ra lỗi, vui lòng thử lại sau',
                        icon: 'error',
                    });
                });
            });
        }
    }
    
    // Add to cart functionality
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            addToCart(productId, 1, this);
        });
    });
    
    function addToCart(productId, quantity = 1, button = null) {
        // Save original button state if provided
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
                // Update cart count
                updateCartCount(result.cart_count);
                
                // Show success animation on button
                if (button) {
                    button.innerHTML = '<i class="bx bx-check"></i>';
                    setTimeout(() => {
                        button.innerHTML = originalContent;
                        button.disabled = false;
                    }, 1500);
                }
                
                // Show success notification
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
                // Restore button state
                if (button) {
                    button.innerHTML = originalContent;
                    button.disabled = false;
                }
                
                // Handle error
                handleApiError(result);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            
            // Restore button state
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
    
    // Update cart count
    function updateCartCount(count) {
        const cartCountElements = document.querySelectorAll('.cart-count');
        cartCountElements.forEach(element => {
            element.textContent = count;
            element.style.display = count > 0 ? 'block' : 'none';
        });
    }
    
    // Handle API errors
    function handleApiError(result) {
        if (result.error === 'login_required') {
            // Prompt user to login
            Swal.fire({
                title: 'Cần đăng nhập',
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
            // Show generic error message
            Swal.fire({
                title: 'Lỗi!',
                text: result.message || 'Đã xảy ra lỗi, vui lòng thử lại sau',
                icon: 'error',
            });
        }
    }
    
    // Wishlist functionality
    document.querySelectorAll('.add-to-wishlist').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            toggleWishlist(productId, this);
        });
    });
    
    function toggleWishlist(productId, button) {
        // Get current state
        const isActive = button.classList.contains('active');
        
        // Show loading state
        const originalContent = button.innerHTML;
        button.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i>';
        button.disabled = true;
        
        fetch('/api/user/wishlist.php?action=toggle', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}`
        })
        .then(response => response.json())
        .then(result => {
            button.disabled = false;
            
            if (result.status === 'success') {
                // Update button appearance
                if (result.in_wishlist) {
                    button.classList.add('active');
                    button.innerHTML = '<i class="bx bxs-heart"></i>';
                    
                    // Show success message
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
                    button.classList.remove('active');
                    button.innerHTML = '<i class="bx bx-heart"></i>';
                    
                    // Show info message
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
                
                // Update wishlist count if available
                if (result.wishlist_count !== undefined) {
                    updateWishlistCount(result.wishlist_count);
                }
            } else {
                // Restore original button state
                button.innerHTML = originalContent;
                handleApiError(result);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            button.disabled = false;
            button.innerHTML = originalContent;
            
            Swal.fire({
                title: 'Lỗi!',
                text: 'Đã xảy ra lỗi, vui lòng thử lại sau',
                icon: 'error',
            });
        });
    }
    
    // Update wishlist count
    function updateWishlistCount(count) {
        const wishlistCountElements = document.querySelectorAll('.wishlist-count');
        wishlistCountElements.forEach(element => {
            element.textContent = count;
            if (count > 0) {
                element.classList.remove('d-none');
            } else {
                element.classList.add('d-none');
            }
        });
    }
    
    // Check wishlist status for products
    function checkWishlistStatus() {
        fetch('/api/user/wishlist.php?action=status')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success' && data.items) {
                    const wishlistItems = data.items;
                    
                    document.querySelectorAll('.add-to-wishlist').forEach(button => {
                        const productId = button.getAttribute('data-product-id');
                        if (wishlistItems.includes(parseInt(productId))) {
                            button.classList.add('active');
                            button.innerHTML = '<i class="bx bxs-heart"></i>';
                        }
                    });
                }
            })
            .catch(error => console.error('Error checking wishlist status:', error));
    }
    
    // Call this function when page loads
    checkWishlistStatus();
    
    // Initialize AOS (Animate On Scroll) if available
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true
        });
    }
});
</script>

<!-- Chỉ hiển thị khi đang development, xóa khi release -->
<?php if (isset($_GET['debug']) && $_GET['debug'] == 1): ?>
<div style="background: #f5f5f5; padding: 5px; font-size: 12px; margin-bottom: 5px;">
    <p>Price: <?php echo $product['price']; ?></p>
    <p>Sale Price: <?php echo $product['sale_price']; ?></p>
    <p>Start: <?php echo $product['sale_start_date']; ?></p>
    <p>End: <?php echo $product['sale_end_date']; ?></p>
    <p>Sale Active: <?php echo $saleActive ? 'Yes' : 'No'; ?></p>
    <p>Discount: <?php echo $discountPercent; ?>%</p>
</div>
<?php endif; ?>