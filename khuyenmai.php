<?php
// Kết nối đến CSDL và truy vấn dữ liệu
try {
    // Thiết lập kết nối PDO
    $host = 'localhost';
    $db = 'websaler';
    $user = 'root';
    $pass = '';
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Query được tối ưu để phù hợp với cấu trúc bảng trong websaler.sql
    $sql = "SELECT 
                p.product_id, 
                p.name, 
                p.price, 
                p.sale_price, 
                p.short_description,
                IFNULL(pi.image_url, 'assets/img/products/default.jpg') as image_url,
                ROUND(((p.price - p.sale_price) / p.price) * 100) as discount_percent
            FROM 
                Products p
            LEFT JOIN 
                (SELECT product_id, image_url 
                 FROM Product_Images 
                 WHERE is_primary = 1 
                 GROUP BY product_id 
                 LIMIT 1) pi ON p.product_id = pi.product_id
            WHERE 
                p.sale_price IS NOT NULL 
                AND p.sale_price > 0 
                AND p.sale_price < p.price
                AND p.status = 'active'
            ORDER BY 
                discount_percent DESC
            LIMIT 10";

    $stmt = $pdo->query($sql);
    $promoProducts = $stmt->fetchAll();
    
    // Debug: Kiểm tra số sản phẩm tìm được
    // echo "Số sản phẩm khuyến mãi: " . count($promoProducts);
    
    // Nếu không tìm thấy sản phẩm khuyến mãi, thử tìm tất cả sản phẩm
    if (empty($promoProducts)) {
        $fallbackSql = "SELECT 
                p.product_id, 
                p.name, 
                p.price, 
                p.price as sale_price,
                p.short_description,
                IFNULL(pi.image_url, 'assets/img/products/default.jpg') as image_url,
                0 as discount_percent
            FROM 
                Products p
            LEFT JOIN 
                (SELECT product_id, image_url 
                 FROM Product_Images 
                 WHERE is_primary = 1 
                 GROUP BY product_id 
                 LIMIT 1) pi ON p.product_id = pi.product_id
            WHERE 
                p.status = 'active'
            LIMIT 10";
        
        $fallbackStmt = $pdo->query($fallbackSql);
        $promoProducts = $fallbackStmt->fetchAll();
    }
    
} catch (PDOException $e) {
    // Ghi log lỗi thay vì hiển thị
    error_log("Database error in khuyenmai.php: " . $e->getMessage());
    
    // Khởi tạo mảng trống nếu có lỗi
    $promoProducts = [];
    
    // Debug: Hiển thị thông báo lỗi (chỉ dùng khi phát triển)
    // echo "Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage();
}

// Kiểm tra nếu vẫn không có sản phẩm nào, thêm thông báo
if (empty($promoProducts)) {
    // Không sử dụng dữ liệu mẫu cứng
    $noProductsMessage = "Hiện không có sản phẩm khuyến mãi";
}
?>

<section class="khuyenmai-shock-section">
    <div class="container">
        <div class="khuyenmai-header">
            <div class="khuyenmai-title">
                🔥 KHUYẾN MÃI SHOCK NHẤT 🔥
            </div>
            <div class="khuyenmai-navigation">
                <button class="nav-btn prev-btn" aria-label="Previous slide">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button class="nav-btn next-btn" aria-label="Next slide">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>

        <div class="khuyenmai-slider">
            <div class="khuyenmai-track">
                <?php if (empty($promoProducts)): ?>
                    <div class="empty-message"><?php echo $noProductsMessage; ?></div>
                <?php else: ?>
                    <?php foreach ($promoProducts as $product): ?>
                    <div class="khuyenmai-item">
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            </div>
                            <div class="product-info">
                                <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <div class="product-specs">
                                    <?php 
                                    // Lấy thông số từ short_description hoặc tạo mẫu
                                    $specs = explode("\n", $product['short_description'] ?? '');
                                    $displaySpecs = array_slice($specs, 0, 3); // Lấy tối đa 3 dòng thông số
                                    
                                    if (empty($displaySpecs)) {
                                        echo '<span>+ CPU</span>';
                                        echo '<span>+ GPU</span>';
                                        echo '<span>+ RAM</span>';
                                    } else {
                                        foreach ($displaySpecs as $spec) {
                                            echo '<span>' . htmlspecialchars(trim($spec)) . '</span>';
                                        }
                                    }
                                    ?>
                                </div>
                                <div class="product-pricing">
                                    <div class="sale-price"><?php echo number_format($product['sale_price'], 0, ',', '.'); ?>₫</div>
                                    <div class="original-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>₫</div>
                                    <?php if ($product['discount_percent'] > 0): ?>
                                    <div class="discount-badge">-<?php echo $product['discount_percent']; ?>%</div>
                                    <?php endif; ?>
                                </div>
                                <div class="product-actions">
                                    <a href="product-detail.php?id=<?php echo $product['product_id']; ?>" class="view-btn">
                                        <i class="fas fa-eye"></i> THÊM VÀO GIỎ
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="khuyenmai-footer">
            <a href="promotion.php" class="view-all-link">
                Xem tất cả <i class="fas fa-angle-right"></i> KHUYẾN MÃI SHOCK NHẤT 🔥
            </a>
        </div>
    </div>
</section>

<style>
.khuyenmai-shock-section {
    background-color: #d70018;
    padding: 20px 0;
    margin: 30px 0;
    color: #fff;
}

.khuyenmai-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding: 0 15px;
}

.khuyenmai-title {
    font-size: 24px;
    font-weight: bold;
    color: #fff;
}

.khuyenmai-navigation {
    display: flex;
    gap: 10px;
}

.nav-btn {
    background-color: rgba(255, 255, 255, 0.3);
    border: none;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #fff;
}

.nav-btn:hover {
    background-color: rgba(255, 255, 255, 0.5);
}

.khuyenmai-slider {
    position: relative;
    overflow: hidden;
    margin: 0 -10px;
    padding: 0 15px;
}

.khuyenmai-track {
    display: flex;
    gap: 15px;
    transition: transform 0.5s ease;
}

.khuyenmai-item {
    min-width: 220px;
    flex: 0 0 calc(20% - 15px); /* 5 items per row */
    padding: 0;
}

.product-card {
    background-color: #fff;
    border-radius: 10px;
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.product-image {
    height: 180px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 15px;
    background-color: #f5f5f5;
}

.product-image img {
    max-height: 100%;
    max-width: 100%;
    object-fit: contain;
}

.product-info {
    padding: 15px;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
    color: #333;
}

.product-title {
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #333;
    height: 40px;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    text-overflow: ellipsis;
}

.product-specs {
    display: flex;
    flex-direction: column;
    margin-bottom: 10px;
    font-size: 13px;
    color: #666;
}

.product-specs span {
    margin-bottom: 3px;
}

.product-pricing {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    margin-bottom: 10px;
    gap: 8px;
}

.sale-price {
    font-size: 18px;
    font-weight: 700;
    color: #d70018;
}

.original-price {
    font-size: 14px;
    color: #666;
    text-decoration: line-through;
}

.discount-badge {
    background-color: #d70018;
    color: white;
    font-size: 12px;
    padding: 2px 6px;
    border-radius: 3px;
    font-weight: 600;
}

.product-actions {
    margin-top: auto;
}

.view-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #2f80ed;
    color: white;
    border: none;
    border-radius: 5px;
    padding: 8px 12px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    width: 100%;
    text-align: center;
}

.view-btn:hover {
    background-color: #1a6cd1;
    color: white;
}

.khuyenmai-footer {
    margin-top: 15px;
    text-align: center;
}

.view-all-link {
    display: inline-block;
    background-color: #fff;
    color: #d70018;
    padding: 8px 16px;
    border-radius: 5px;
    font-weight: 600;
    text-decoration: none;
    font-size: 14px;
}

.view-all-link:hover {
    background-color: #f8f9fa;
}

.empty-message {
    width: 100%;
    text-align: center;
    padding: 30px;
    background: #fff;
    color: #666;
    border-radius: 10px;
    font-size: 16px;
}

@media (max-width: 1200px) {
    .khuyenmai-item {
        flex: 0 0 calc(25% - 15px); /* 4 items per row */
    }
}

@media (max-width: 992px) {
    .khuyenmai-item {
        flex: 0 0 calc(33.333% - 15px); /* 3 items per row */
    }
}

@media (max-width: 768px) {
    .khuyenmai-item {
        flex: 0 0 calc(50% - 15px); /* 2 items per row */
    }
}

@media (max-width: 576px) {
    .khuyenmai-item {
        flex: 0 0 calc(100% - 15px); /* 1 item per row */
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const track = document.querySelector('.khuyenmai-track');
    const items = document.querySelectorAll('.khuyenmai-item');
    const prevBtn = document.querySelector('.prev-btn');
    const nextBtn = document.querySelector('.next-btn');
    
    if (!track || items.length === 0) return;
    
    let itemWidth = items[0].offsetWidth + 15; // Item width + gap
    let position = 0;
    let slidesToShow = getSlidesToShow();
    
    function getSlidesToShow() {
        if (window.innerWidth > 1200) return 5;
        if (window.innerWidth > 992) return 4;
        if (window.innerWidth > 768) return 3;
        if (window.innerWidth > 576) return 2;
        return 1;
    }
    
    function updateSliderPosition() {
        track.style.transform = `translateX(${position}px)`;
    }
    
    function moveNext() {
        slidesToShow = getSlidesToShow();
        if (Math.abs(position) < (items.length - slidesToShow) * itemWidth) {
            position -= itemWidth;
            updateSliderPosition();
        }
    }
    
    function movePrev() {
        if (position < 0) {
            position += itemWidth;
            updateSliderPosition();
        }
    }
    
    nextBtn.addEventListener('click', moveNext);
    prevBtn.addEventListener('click', movePrev);
    
    // Update item width on window resize
    window.addEventListener('resize', function() {
        slidesToShow = getSlidesToShow();
        itemWidth = items[0].offsetWidth + 15;
        // Reset position when resizing to avoid empty spaces
        position = 0;
        updateSliderPosition();
    });
    
    // Auto slide every 5 seconds
    setInterval(function() {
        if (Math.abs(position) >= (items.length - slidesToShow) * itemWidth) {
            position = 0; // Reset to beginning
        } else {
            moveNext();
        }
    }, 5000);
});
</script>
