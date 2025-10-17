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
    
    // Xử lý tham số tìm kiếm
    $search = isset($_GET['q']) ? trim($_GET['q']) : '';
    $isSearchMode = !empty($search);
    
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
    
    // Nếu là tìm kiếm
    if ($isSearchMode) {
        $conditions[] = "(p.name LIKE :search OR p.short_description LIKE :search_desc OR p.description LIKE :search_content OR p.sku LIKE :search_sku)";
        $params[':search'] = "%$search%";
        $params[':search_desc'] = "%$search%";
        $params[':search_content'] = "%$search%";
        $params[':search_sku'] = "%$search%";
    }
    
    // Lọc theo danh mục
    if (!empty($_GET['category'])) {
        $conditions[] = "c.slug = :category";
        $params[':category'] = $_GET['category'];
    }
    
    // Lọc theo thương hiệu
    if (!empty($_GET['brand'])) {
        $conditions[] = "b.slug = :brand";
        $params[':brand'] = $_GET['brand'];
    }
    
    // Lọc theo giá
    if (!empty($_GET['price_min'])) {
        $conditions[] = "p.price >= :price_min";
        $params[':price_min'] = floatval($_GET['price_min']);
    }
    if (!empty($_GET['price_max'])) {
        $conditions[] = "p.price <= :price_max";
        $params[':price_max'] = floatval($_GET['price_max']);
    }
    
    // Lọc theo đánh giá
    if (!empty($_GET['rating'])) {
        $conditions[] = "(SELECT AVG(rating) FROM Reviews r WHERE r.product_id = p.product_id AND r.status = 'approved') >= :rating";
        $params[':rating'] = floatval($_GET['rating']);
    }
    
    // Các bộ lọc đặc biệt
    if (isset($_GET['filter'])) {
        switch ($_GET['filter']) {
            case 'sale':
                $now = date('Y-m-d H:i:s');
                $conditions[] = "(p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price AND 
                                  ((p.sale_start_date IS NULL OR p.sale_start_date <= :now1) AND 
                                   (p.sale_end_date IS NULL OR p.sale_end_date >= :now2)))";
                $params[':now1'] = $now;
                $params[':now2'] = $now;
                break;
            case 'new':
                $conditions[] = "p.is_new = 1";
                break;
            case 'featured':
                $conditions[] = "p.is_featured = 1";
                break;
        }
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
    
    if ($isSearchMode && !isset($_GET['sort'])) {
        // Nếu đang tìm kiếm và không chỉ định sắp xếp, ưu tiên theo độ liên quan
        $sql .= " ORDER BY p.is_featured DESC, p.views DESC";
    } else {
    if (!in_array($sortField, $allowedSortFields)) {
        $sortField = 'created_at';
    }
    if (!in_array($sortOrder, $allowedSortOrders)) {
        $sortOrder = 'DESC';
    }
    $sql .= " ORDER BY p.$sortField $sortOrder";
    }
    
    // Query đếm tổng số sản phẩm
    $countQuery = "SELECT COUNT(*) FROM ($sql) as count_table";
    $stmt = $pdo->prepare($countQuery);
    
    // Bind các tham số cho câu lệnh đếm
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $totalProducts = $stmt->fetchColumn();
    $totalPages = ceil($totalProducts / $limit);
    
    // Query lấy sản phẩm theo trang
    $sql .= " LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    
    // Bind các tham số
    $index = 1;
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    // Bind limit và offset dưới dạng named parameters
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy danh sách danh mục và thương hiệu cho bộ lọc
    // Để đơn giản hóa truy vấn khi tìm kiếm, chúng ta vẫn hiển thị tất cả danh mục
    $categories = $pdo->query("
        SELECT c.name, c.slug, COUNT(p.product_id) as product_count 
        FROM Categories c 
        LEFT JOIN Products p ON c.category_id = p.category_id AND p.status = 'active'
        WHERE c.status = 'active' AND c.deleted_at IS NULL 
        GROUP BY c.category_id 
        ORDER BY c.name
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $brands = $pdo->query("
        SELECT b.name, b.slug, COUNT(p.product_id) as product_count 
        FROM Brands b 
        LEFT JOIN Products p ON b.brand_id = p.brand_id AND p.status = 'active'
        WHERE b.status = 'active' AND b.deleted_at IS NULL 
        GROUP BY b.brand_id 
        ORDER BY b.name
    ")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = $isSearchMode ? "Kết quả tìm kiếm: " . htmlspecialchars($search) . " - Foody" : "Sản phẩm - Foody";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<!-- Thêm CSS cho tìm kiếm nếu cần -->
<style>
    .search-highlight {
        background-color: rgba(63, 81, 181, 0.1);
        padding: 0 3px;
        border-radius: 3px;
        font-weight: bold;
        color: #3f51b5;
    }
    
    .search-header {
        background-color: #f5f5f5;
        padding: 20px 0;
        margin-bottom: 30px;
        border-bottom: 1px solid #eee;
    }
    
    .search-term {
        color: #3f51b5;
        font-weight: bold;
    }
    
    .search-count {
        color: #555;
        font-size: 0.9rem;
        margin-top: 5px;
    }
    
    .filter-sidebar {
        background-color: #fff;
        border-radius: 10px;
        box-shadow: 0 0 20px rgba(0,0,0,0.05);
        overflow: hidden;
        position: sticky;
        top: 90px;
    }
    
    .filter-header {
        background: linear-gradient(to right, #4865e0, #6384f8);
        color: white;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0;
    }
    
    .filter-title {
        font-size: 1rem;
        font-weight: 600;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .filter-reset {
        color: white;
        font-size: 0.85rem;
        text-decoration: none;
        display: flex;
        align-items: center;
        transition: all 0.2s;
        background: rgba(255, 255, 255, 0.2);
        padding: 5px 10px;
        border-radius: 50px;
    }
    
    .filter-reset:hover {
        background: rgba(255, 255, 255, 0.3);
        color: white;
    }
    
    .filter-reset i {
        margin-right: 5px;
        font-size: 1rem;
    }
    
    .filter-group {
        border-bottom: 1px solid #eee;
        margin-bottom: 0;
    }
    
    .filter-group-header {
        padding: 15px 20px;
        position: relative;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .filter-group-header:hover {
        background-color: #f8f9fa;
    }
    
    .filter-group-header h3 {
        font-size: 0.95rem;
        font-weight: 600;
        margin: 0;
        color: #333;
    }
    
    .filter-group-header .toggle-icon {
        transition: transform 0.3s;
    }
    
    .filter-group.collapsed .toggle-icon {
        transform: rotate(-90deg);
    }
    
    .filter-content {
        padding: 0 20px 15px;
        max-height: 300px;
        overflow-y: auto;
        transition: all 0.3s;
    }
    
    .filter-group.collapsed .filter-content {
        max-height: 0;
        padding-top: 0;
        padding-bottom: 0;
        overflow: hidden;
    }
    
    .filter-check {
        position: relative;
        padding-left: 28px;
        margin-bottom: 10px;
        cursor: pointer;
        user-select: none;
        color: #444;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .filter-check input {
        position: absolute;
        opacity: 0;
        cursor: pointer;
        height: 0;
        width: 0;
    }
    
    .filter-check .checkmark {
        position: absolute;
        top: 2px;
        left: 0;
        height: 18px;
        width: 18px;
        background-color: #f0f0f0;
        border-radius: 3px;
        transition: all 0.2s;
        border: 1px solid #ddd;
    }
    
    .filter-check:hover .checkmark {
        background-color: #e0e0e0;
    }
    
    .filter-check input:checked ~ .checkmark {
        background-color: #4865e0;
        border-color: #4865e0;
    }
    
    .filter-check .checkmark:after {
        content: "";
        position: absolute;
        display: none;
    }
    
    .filter-check input:checked ~ .checkmark:after {
        display: block;
    }
    
    .filter-check .checkmark:after {
        left: 6px;
        top: 3px;
        width: 5px;
        height: 10px;
        border: solid white;
        border-width: 0 2px 2px 0;
        transform: rotate(45deg);
    }
    
    .filter-badge {
        background-color: #f0f0f0;
        color: #555;
        font-size: 0.75rem;
        padding: 2px 8px;
        border-radius: 30px;
        font-weight: normal;
        margin-left: auto;
    }
    
    .price-slider {
        padding: 10px 0;
    }
    
    .price-inputs {
        display: flex;
        align-items: center;
        margin-top: 15px;
    }
    
    .price-inputs input {
        width: 100%;
        padding: 8px 10px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 0.9rem;
        text-align: center;
    }
    
    .price-separator {
        margin: 0 10px;
        color: #999;
    }
    
    .noUi-connect {
        background: #4865e0;
    }
    
    .noUi-handle {
        border-radius: 50%;
        background: #fff;
        box-shadow: 0 1px 5px rgba(0,0,0,0.15);
    }
    
    .noUi-handle:before, .noUi-handle:after {
        display: none;
    }
    
    .rating-stars {
        display: flex;
        align-items: center;
    }
    
    .star-icon {
        color: #ffc107;
        font-size: 1rem;
        margin-right: 2px;
    }
    
    .rating-text {
        margin-left: 5px;
        color: #777;
        font-size: 0.8rem;
    }
    
    .active-filters {
        display: flex;
        flex-wrap: wrap;
        margin: 15px 0;
        padding: 0 15px;
    }
    
    .filter-chip {
        display: inline-flex;
        align-items: center;
        background: #f0f4ff;
        border: 1px solid #d8e1ff;
        color: #4865e0;
        font-size: 0.8rem;
        padding: 5px 12px;
        border-radius: 50px;
        margin-right: 8px;
        margin-bottom: 8px;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .filter-chip:hover {
        background: #e0e9ff;
    }
    
    .filter-chip i {
        font-size: 0.9rem;
        margin-left: 5px;
    }
    
    .apply-filter-btn {
        background: linear-gradient(to right, #4865e0, #6384f8);
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 5px;
        font-weight: 600;
        margin: 20px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        transition: all 0.3s;
        box-shadow: 0 4px 10px rgba(72, 101, 224, 0.2);
    }
    
    .apply-filter-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(72, 101, 224, 0.3);
    }
    
    .mobile-filter-toggle {
        display: none;
        margin-bottom: 15px;
    }
    
    @media (max-width: 991.98px) {
        .filter-sidebar {
            display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
            z-index: 1050;
            border-radius: 0;
            overflow-y: auto;
        }
        
        .filter-sidebar.show {
            display: block;
        }
        
        .mobile-filter-toggle {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            padding: 10px 15px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .filter-header {
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .apply-filter-btn {
            position: sticky;
            bottom: 0;
            z-index: 10;
            margin: 0;
            width: 100%;
            border-radius: 0;
        }
    }
</style>

<main class="products-page py-5">
    <?php if ($isSearchMode): ?>
    <!-- Search Header -->
    <div class="search-header">
        <div class="container">
            <h1 class="h4">Kết quả tìm kiếm: <span class="search-term">"<?php echo htmlspecialchars($search); ?>"</span></h1>
            <div class="search-count"><?php echo $totalProducts; ?> sản phẩm được tìm thấy</div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="container">
        <div class="row">
            <!-- Mobile filter toggle -->
            <div class="col-12 d-lg-none">
                <button type="button" class="mobile-filter-toggle" id="mobileFilterToggle">
                    <span><i class="bx bx-filter-alt"></i> Lọc sản phẩm</span>
                    <span class="filter-count badge bg-primary">0</span>
                </button>
            </div>
            
            <!-- Active filters -->
            <div class="col-12 active-filters" id="activeFilters"></div>
            
            <!-- Sidebar lọc -->
            <div class="col-lg-3">
                <div class="filter-sidebar" id="filterSidebar">
                    <div class="filter-header">
                        <h3 class="filter-title"><?php echo $isSearchMode ? 'Lọc kết quả tìm kiếm' : 'Bộ lọc sản phẩm'; ?></h3>
                        <a href="<?php echo $isSearchMode ? '/views/user/pages/products.php?q=' . urlencode($search) : '/views/user/pages/products.php'; ?>" class="filter-reset">
                            <i class="bx bx-reset"></i> Đặt lại
                        </a>
                    </div>

                    <!-- Lọc nhanh -->
                    <div class="filter-group">
                        <div class="filter-group-header">
                            <h3>Lọc nhanh</h3>
                            <i class="bx bx-chevron-down toggle-icon"></i>
                        </div>
                        <div class="filter-content">
                            <label class="filter-check">
                                Khuyến mãi
                                <input type="checkbox" name="filter" value="sale" <?php echo (isset($_GET['filter']) && $_GET['filter'] == 'sale') ? 'checked' : ''; ?>>
                                <span class="checkmark"></span>
                            </label>
                            <label class="filter-check">
                                Sản phẩm mới
                                <input type="checkbox" name="filter" value="new" <?php echo (isset($_GET['filter']) && $_GET['filter'] == 'new') ? 'checked' : ''; ?>>
                                <span class="checkmark"></span>
                            </label>
                            <label class="filter-check">
                                Nổi bật
                                <input type="checkbox" name="filter" value="featured" <?php echo (isset($_GET['filter']) && $_GET['filter'] == 'featured') ? 'checked' : ''; ?>>
                                <span class="checkmark"></span>
                            </label>
                        </div>
                    </div>

                    <!-- Lọc theo danh mục -->
                    <div class="filter-group">
                        <div class="filter-group-header">
                            <h3>Danh mục</h3>
                            <i class="bx bx-chevron-down toggle-icon"></i>
                        </div>
                        <div class="filter-content">
                            <?php foreach ($categories as $category): ?>
                                <label class="filter-check">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    <input type="checkbox" name="category[]" value="<?php echo $category['slug']; ?>"
                                           <?php echo (!empty($_GET['category']) && $_GET['category'] == $category['slug']) ? 'checked' : ''; ?>>
                                    <span class="checkmark"></span>
                                    <span class="filter-badge"><?php echo $category['product_count']; ?></span>
                                    </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Lọc theo thương hiệu -->
                    <div class="filter-group" style="display: none;">
                        <div class="filter-group-header">
                            <h3>Thương hiệu</h3>
                            <i class="bx bx-chevron-down toggle-icon"></i>
                        </div>
                        <div class="filter-content">
                            <?php foreach ($brands as $brand): ?>
                                <label class="filter-check">
                                        <?php echo htmlspecialchars($brand['name']); ?>
                                    <input type="checkbox" name="brand[]" value="<?php echo $brand['slug']; ?>"
                                           <?php echo (!empty($_GET['brand']) && $_GET['brand'] == $brand['slug']) ? 'checked' : ''; ?>>
                                    <span class="checkmark"></span>
                                    <span class="filter-badge"><?php echo $brand['product_count']; ?></span>
                                    </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Lọc theo giá -->
                    <div class="filter-group">
                        <div class="filter-group-header">
                            <h3>Khoảng giá</h3>
                            <i class="bx bx-chevron-down toggle-icon"></i>
                        </div>
                        <div class="filter-content">
                            <div class="price-slider">
                                <div id="priceRange" class="mt-2"></div>
                                <div class="price-inputs">
                                    <input type="text" id="price_min" name="price_min" placeholder="Từ" value="<?php echo $_GET['price_min'] ?? ''; ?>" readonly>
                                <span class="price-separator">-</span>
                                    <input type="text" id="price_max" name="price_max" placeholder="Đến" value="<?php echo $_GET['price_max'] ?? ''; ?>" readonly>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Lọc theo đánh giá -->
                    <div class="filter-group">
                        <div class="filter-group-header">
                            <h3>Đánh giá</h3>
                            <i class="bx bx-chevron-down toggle-icon"></i>
                        </div>
                        <div class="filter-content">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <label class="filter-check">
                                    <div class="rating-stars">
                                        <?php for ($j = 1; $j <= 5; $j++): ?>
                                            <i class="bx <?php echo ($j <= $i) ? 'bxs-star' : 'bx-star'; ?> star-icon"></i>
                                        <?php endfor; ?>
                                        <span class="rating-text">(từ <?php echo $i; ?> sao)</span>
                                </div>
                                    <input type="radio" name="rating" value="<?php echo $i; ?>"
                                           <?php echo (!empty($_GET['rating']) && $_GET['rating'] == $i) ? 'checked' : ''; ?>>
                                    <span class="checkmark"></span>
                                </label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <!-- Nút áp dụng lọc -->
                    <button type="button" class="btn apply-filter-btn" id="apply-filter">
                        <i class="bx bx-filter me-1"></i> Áp dụng bộ lọc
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
                                    <?php if ($isSearchMode): ?>
                                    <option value="relevance" <?php echo (!isset($_GET['sort'])) ? 'selected' : ''; ?>>Độ liên quan</option>
                                    <?php endif; ?>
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
                            // Kiểm tra sale và tính discount - code hiện tại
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
                            
                            $discountPercent = 0;
                            if ($saleActive && $product['sale_price'] < $product['price']) {
                                $discountPercent = round(($product['price'] - $product['sale_price']) / $product['price'] * 100);
                            }
                            
                            // Highlight từ khóa tìm kiếm trong tên sản phẩm nếu đang ở chế độ tìm kiếm
                            $productName = htmlspecialchars($product['name']);
                            if ($isSearchMode && !empty($search)) {
                                $productName = preg_replace('/(' . preg_quote($search, '/') . ')/i', '<span class="search-highlight">$1</span>', $productName);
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
                                </div>
                                
                                <div class="product-info p-3">
                                    <?php if (!empty($product['brand_name'])): ?>
                                        <div class="product-brand">
                                            <a href="/views/user/pages/products.php?brand=<?php echo htmlspecialchars($product['brand_slug']); ?>">
                                                <?php echo htmlspecialchars($product['brand_name']); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <h3 class="product-name">
                                        <a href="/views/user/pages/product.php?slug=<?php echo htmlspecialchars($product['slug']); ?>">
                                            <?php echo $productName; ?>
                                        </a>
                                    </h3>
                                    
                                    <div class="product-price">
                                        <?php if ($saleActive): ?>
                                            <div class="price-row">
                                                <span class="current-price"><?php echo number_format($product['sale_price'], 0, ',', '.'); ?>₫</span>
                                                <span class="old-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>₫</span>
                                            </div>
                                        <?php else: ?>
                                            <div class="price-row">
                                                <span class="current-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>₫</span>
                                            </div>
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
                                <?php if ($isSearchMode): ?>
                                <p class="text-muted">Thử tìm kiếm với từ khóa khác hoặc xem tất cả sản phẩm của chúng tôi</p>
                                <a href="/views/user/pages/products.php" class="btn btn-primary mt-3">Xem tất cả sản phẩm</a>
                                <?php else: ?>
                                <p class="text-muted">Thử thay đổi bộ lọc để xem thêm sản phẩm</p>
                                <a href="/views/user/pages/products.php" class="btn btn-primary mt-3">Đặt lại bộ lọc</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo ($page > 1) ? buildPaginationUrl($page - 1) : '#'; ?>" aria-label="Previous">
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
                            <a class="page-link" href="<?php echo buildPaginationUrl($i); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo ($page < $totalPages) ? buildPaginationUrl($page + 1) : '#'; ?>" aria-label="Next">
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

<?php
// Hàm xây dựng URL phân trang với các tham số hiện tại
function buildPaginationUrl($pageNum) {
    $params = $_GET;
    $params['page'] = $pageNum;
    return '/views/user/pages/products.php?' . http_build_query($params);
}
?>

<script src="https://cdn.jsdelivr.net/npm/nouislider@14.6.3/distribute/nouislider.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/nouislider@14.6.3/distribute/nouislider.min.css">

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle filter groups
    const filterHeaders = document.querySelectorAll('.filter-group-header');
    filterHeaders.forEach(header => {
        header.addEventListener('click', function() {
            const filterGroup = this.parentElement;
            filterGroup.classList.toggle('collapsed');
        });
    });
    
    // Mobile filter toggle
    const mobileFilterToggle = document.getElementById('mobileFilterToggle');
    const filterSidebar = document.getElementById('filterSidebar');
    const body = document.body;
    
    if (mobileFilterToggle) {
        mobileFilterToggle.addEventListener('click', function() {
            filterSidebar.classList.toggle('show');
            body.style.overflow = filterSidebar.classList.contains('show') ? 'hidden' : '';
        });
    }
    
    // Price range slider
    const priceSlider = document.getElementById('priceRange');
    if (priceSlider) {
        noUiSlider.create(priceSlider, {
            start: [
                <?php echo !empty($_GET['price_min']) ? intval($_GET['price_min']) : 0 ?>,
                <?php echo !empty($_GET['price_max']) ? intval($_GET['price_max']) : 10000000 ?>
            ],
            connect: true,
            step: 50000,
            range: {
                'min': 0,
                'max': 10000000
            },
            format: {
                to: function (value) {
                    return Math.round(value);
                },
                from: function (value) {
                    return Math.round(value);
                }
            }
        });
        
        const minInput = document.getElementById('price_min');
        const maxInput = document.getElementById('price_max');
        
        priceSlider.noUiSlider.on('update', function (values, handle) {
            const value = values[handle];
            if (handle === 0) {
                minInput.value = numberFormat(value) + '₫';
            } else {
                maxInput.value = numberFormat(value) + '₫';
            }
        });
    }
    
    // Update active filters display
    updateActiveFilters();
    
    // Bộ lọc sản phẩm
    const applyFilterBtn = document.getElementById('apply-filter');
    if (applyFilterBtn) {
        applyFilterBtn.addEventListener('click', function() {
            // Lấy tất cả các checkbox danh mục được chọn
            const selectedCategories = Array.from(document.querySelectorAll('input[name="category[]"]:checked'))
                .map(checkbox => checkbox.value);
                
            // Lấy tất cả các checkbox thương hiệu được chọn
            const selectedBrands = Array.from(document.querySelectorAll('input[name="brand[]"]:checked'))
                .map(checkbox => checkbox.value);
            
            // Lấy giá trị lọc nhanh
            const quickFilter = document.querySelector('input[name="filter"]:checked')?.value || '';
            
            // Lấy giá trị đánh giá
            const rating = document.querySelector('input[name="rating"]:checked')?.value || '';
            
            // Lấy giá trị khoảng giá từ slider
            let priceMin = '';
            let priceMax = '';
            
            if (priceSlider && priceSlider.noUiSlider) {
                const values = priceSlider.noUiSlider.get();
                priceMin = values[0];
                priceMax = values[1];
                
                // Chỉ áp dụng nếu khác giá trị mặc định
                if (parseInt(priceMin) <= 0) priceMin = '';
                if (parseInt(priceMax) >= 10000000) priceMax = '';
            }
            
            // Xây dựng URL
            let url = '/views/user/pages/products.php?';
            const params = new URLSearchParams();
            
            // Giữ lại tham số tìm kiếm nếu có
            <?php if ($isSearchMode): ?>
            params.append('q', '<?php echo addslashes($search); ?>');
            <?php endif; ?>
            
            // Thêm các tham số khác
            if (selectedCategories.length === 1) {
                params.append('category', selectedCategories[0]);
            }
            
            if (selectedBrands.length === 1) {
                params.append('brand', selectedBrands[0]);
            }
            
            if (priceMin) params.append('price_min', priceMin);
            if (priceMax) params.append('price_max', priceMax);
            if (rating) params.append('rating', rating);
            if (quickFilter) params.append('filter', quickFilter);
            
            // Chuyển hướng đến URL với các tham số lọc
            window.location.href = url + params.toString();
        });
    }
    
    // Định dạng số
    function numberFormat(number) {
        return new Intl.NumberFormat('vi-VN').format(number);
    }
    
    // Hiển thị lọc đang hoạt động
    function updateActiveFilters() {
        const activeFiltersContainer = document.getElementById('activeFilters');
        if (!activeFiltersContainer) return;
        
        let activeFilters = [];
        let filterCount = 0;
        
        // Kiểm tra tham số tìm kiếm
        <?php if ($isSearchMode): ?>
        activeFilters.push({
            label: 'Tìm kiếm: <?php echo htmlspecialchars($search); ?>',
            param: 'q',
            value: '<?php echo htmlspecialchars($search); ?>'
        });
        <?php endif; ?>
        
        // Kiểm tra danh mục
        <?php if (!empty($_GET['category'])): ?>
        filterCount++;
        activeFilters.push({
            label: 'Danh mục: <?php 
                foreach ($categories as $cat) {
                    if ($cat['slug'] === $_GET['category']) {
                        echo htmlspecialchars($cat['name']);
                        break;
                    }
                }
            ?>',
            param: 'category',
            value: '<?php echo htmlspecialchars($_GET['category']); ?>'
        });
        <?php endif; ?>
        
        // Kiểm tra thương hiệu
        <?php if (!empty($_GET['brand'])): ?>
        filterCount++;
        activeFilters.push({
            label: 'Thương hiệu: <?php 
                foreach ($brands as $brand) {
                    if ($brand['slug'] === $_GET['brand']) {
                        echo htmlspecialchars($brand['name']);
                        break;
                    }
                }
            ?>',
            param: 'brand',
            value: '<?php echo htmlspecialchars($_GET['brand']); ?>'
        });
        <?php endif; ?>
        
        // Kiểm tra khoảng giá
        <?php if (!empty($_GET['price_min']) || !empty($_GET['price_max'])): ?>
        filterCount++;
        activeFilters.push({
            label: 'Giá: <?php 
                if (!empty($_GET['price_min']) && !empty($_GET['price_max'])) {
                    echo number_format($_GET['price_min'], 0, ',', '.') . '₫ - ' . number_format($_GET['price_max'], 0, ',', '.') . '₫';
                } elseif (!empty($_GET['price_min'])) {
                    echo 'Từ ' . number_format($_GET['price_min'], 0, ',', '.') . '₫';
            } else {
                    echo 'Đến ' . number_format($_GET['price_max'], 0, ',', '.') . '₫';
                }
            ?>',
            param: 'price',
            value: 'range'
        });
        <?php endif; ?>
        
        // Kiểm tra đánh giá
        <?php if (!empty($_GET['rating'])): ?>
        filterCount++;
        activeFilters.push({
            label: 'Đánh giá: <?php echo htmlspecialchars($_GET['rating']); ?> sao trở lên',
            param: 'rating',
            value: '<?php echo htmlspecialchars($_GET['rating']); ?>'
        });
        <?php endif; ?>
        
        // Kiểm tra lọc nhanh
        <?php if (!empty($_GET['filter'])): ?>
        filterCount++;
        <?php
            $filterLabel = '';
            switch($_GET['filter']) {
                case 'sale': $filterLabel = 'Khuyến mãi'; break;
                case 'new': $filterLabel = 'Sản phẩm mới'; break;
                case 'featured': $filterLabel = 'Nổi bật'; break;
            }
        ?>
        activeFilters.push({
            label: '<?php echo $filterLabel; ?>',
            param: 'filter',
            value: '<?php echo htmlspecialchars($_GET['filter']); ?>'
        });
        <?php endif; ?>
        
        // Hiển thị số lượng bộ lọc trên nút mobile
        const filterCountBadge = document.querySelector('.filter-count');
        if (filterCountBadge) {
            filterCountBadge.textContent = filterCount;
            filterCountBadge.style.display = filterCount > 0 ? 'inline-block' : 'none';
        }
        
        // Nếu không có bộ lọc nào đang hoạt động, ẩn container
        if (activeFilters.length === 0) {
            activeFiltersContainer.style.display = 'none';
            return;
        }
        
        // Hiển thị các bộ lọc đang hoạt động
        activeFiltersContainer.style.display = 'flex';
        activeFiltersContainer.innerHTML = '';
        
        // Thêm từng filter chip
        activeFilters.forEach(filter => {
            if (filter.param === 'q') return; // Không hiển thị tham số tìm kiếm dưới dạng chip
            
            const chip = document.createElement('div');
            chip.className = 'filter-chip';
            chip.innerHTML = filter.label + '<i class="bx bx-x"></i>';
            
            chip.addEventListener('click', function() {
                removeFilter(filter.param, filter.value);
            });
            
            activeFiltersContainer.appendChild(chip);
        });
    }
    
    // Hàm xóa bộ lọc
    function removeFilter(param, value) {
        const url = new URL(window.location.href);
        const params = url.searchParams;
        
        if (param === 'price') {
            params.delete('price_min');
            params.delete('price_max');
            } else {
            params.delete(param);
        }
        
        window.location.href = url.toString();
    }
    
    // Sắp xếp sản phẩm
    const sortSelect = document.getElementById('sort-products');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            const params = new URLSearchParams(window.location.search);
            
            if (this.value === 'relevance') {
                // Loại bỏ các tham số sắp xếp để dùng độ liên quan mặc định
                params.delete('sort');
                params.delete('order');
            } else {
                const [sortField, sortOrder] = this.value.split('-');
                params.set('sort', sortField);
                params.set('order', sortOrder);
            }
            
            window.location.href = '/views/user/pages/products.php?' + params.toString();
        });
    }
});
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>