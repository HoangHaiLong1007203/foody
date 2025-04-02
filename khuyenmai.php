<?php
// Sử dụng kết nối từ config/database.php
try {
    require_once 'config/database.php';
    // $pdo đã được khởi tạo từ file database.php
    
    // Query được tối ưu dựa trên cấu trúc trong websaler.sql
    $sql = "SELECT 
                p.product_id, 
                p.name, 
                p.price, 
                p.sale_price, 
                p.short_description,
                p.slug,
                IFNULL(pi.image_url, 'assets/img/products/default.jpg') as image_url,
                ROUND(((p.price - p.sale_price) / p.price) * 100) as discount_percent
            FROM 
                Products p
            LEFT JOIN 
                (SELECT product_id, image_url 
                 FROM Product_Images 
                 WHERE is_primary = 1 
                 GROUP BY product_id) pi ON p.product_id = pi.product_id
            WHERE 
                p.sale_price IS NOT NULL 
                AND p.sale_price > 0 
                AND p.sale_price < p.price
                AND p.status = 'active'
                AND (p.sale_end_date IS NULL OR p.sale_end_date > NOW())
                AND (p.sale_start_date IS NULL OR p.sale_start_date <= NOW())
            ORDER BY 
                discount_percent DESC, p.sale_start_date DESC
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
                p.slug,
                IFNULL(pi.image_url, 'assets/img/products/default.jpg') as image_url,
                0 as discount_percent
            FROM 
                Products p
            LEFT JOIN 
                (SELECT product_id, image_url 
                 FROM Product_Images 
                 WHERE is_primary = 1 
                 GROUP BY product_id) pi ON p.product_id = pi.product_id
            WHERE 
                p.status = 'active'
            ORDER BY p.is_featured DESC, p.created_at DESC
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
                                    <a href="/views/user/pages/product.php?slug=<?php echo htmlspecialchars($product['slug']); ?>" class="view-btn">
                                        <i class="fas fa-eye"></i> Xem chi tiết
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Thêm các nút chỉ báo vị trí slide (pagination indicators) -->
            <?php if (!empty($promoProducts) && count($promoProducts) > getSlidesToShow()): ?>
            <div class="khuyenmai-indicators">
                <?php 
                $totalIndicators = ceil(count($promoProducts) / getSlidesToShow());
                for ($i = 0; $i < $totalIndicators; $i++): 
                ?>
                    <button class="indicator-dot <?php echo ($i === 0) ? 'active' : ''; ?>" 
                            data-index="<?php echo $i; ?>" 
                            aria-label="Go to slide <?php echo $i + 1; ?>">
                    </button>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="khuyenmai-footer">
            <a href="/views/user/pages/products.php?filter=sale" class="view-all-link">
                Xem tất cả <i class="fas fa-angle-right"></i> KHUYẾN MÃI SHOCK NHẤT 🔥
            </a>
        </div>
    </div>
</section>

<div class="khuyenmai-navigation slider-navigation">
    <button class="nav-btn prev-btn" aria-label="Previous slide">
        <i class="fas fa-chevron-left"></i>
    </button>
    <button class="nav-btn next-btn" aria-label="Next slide">
        <i class="fas fa-chevron-right"></i>
    </button>
</div>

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
    gap: 12px;
}

.nav-btn {
    background-color: rgba(255, 255, 255, 0.3);
    border: none;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #fff;
    font-size: 16px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    position: relative;
    overflow: hidden;
}

.nav-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    transform: scale(0);
    transition: transform 0.3s ease-out;
}

.nav-btn:hover {
    background-color: rgba(255, 255, 255, 0.5);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
}

.nav-btn:hover::before {
    transform: scale(1);
}

.nav-btn:active {
    transform: translateY(1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.nav-btn i {
    position: relative;
    z-index: 2;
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

/* Thêm vùng điều khiển lớn hơn trên thiết bị di động */
@media (max-width: 768px) {
    .khuyenmai-slider {
        position: relative;
    }
    
    .khuyenmai-navigation {
        position: absolute;
        top: 50%;
        left: 0;
        right: 0;
        transform: translateY(-50%);
        justify-content: space-between;
        padding: 0 10px;
        pointer-events: none;
        z-index: 10;
    }
    
    .nav-btn {
        width: 48px;
        height: 48px;
        opacity: 0.9;
        pointer-events: auto;
    }
    
    .prev-btn {
        margin-left: -5px;
    }
    
    .next-btn {
        margin-right: -5px;
    }
}

/* Thêm nút điều hướng chính giữa hai bên */
@media (min-width: 768px) {
    .khuyenmai-slider {
        position: relative;
    }
    
    .khuyenmai-navigation {
        position: absolute;
        top: 50%;
        left: 0;
        right: 0;
        transform: translateY(-50%);
        justify-content: space-between;
        padding: 0 5px;
        pointer-events: none;
        z-index: 10;
    }
    
    .nav-btn {
        width: 44px;
        height: 44px;
        pointer-events: auto;
        margin: 0 -5px;
    }
    
    .khuyenmai-header .khuyenmai-navigation {
        display: none; /* Ẩn nút điều hướng ở header */
    }
}

/* Thêm hiệu ứng gợn sóng khi click */
.ripple-effect {
    position: absolute;
    background: rgba(255, 255, 255, 0.4);
    border-radius: 50%;
    transform: scale(0);
    animation: ripple 0.6s linear;
    pointer-events: none;
}

@keyframes ripple {
    to {
        transform: scale(4);
        opacity: 0;
    }
}

/* Style cho nút điều hướng slider */
.slider-navigation {
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    transform: translateY(-50%);
    justify-content: space-between;
    padding: 0 10px;
    pointer-events: none;
    z-index: 10;
}

.slider-navigation .nav-btn {
    pointer-events: auto;
}

/* Style cho các nút chỉ báo vị trí slide */
.khuyenmai-indicators {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 20px;
}

.indicator-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background-color: rgba(255, 255, 255, 0.4);
    border: none;
    padding: 0;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}

.indicator-dot:hover {
    background-color: rgba(255, 255, 255, 0.7);
}

.indicator-dot.active {
    background-color: white;
    transform: scale(1.2);
}

/* Hiệu ứng pulse cho nút active */
.indicator-dot.active::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 100%;
    height: 100%;
    background-color: rgba(255, 255, 255, 0.5);
    border-radius: 50%;
    z-index: -1;
    transform: translate(-50%, -50%);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        transform: translate(-50%, -50%) scale(1);
        opacity: 0.8;
    }
    70% {
        transform: translate(-50%, -50%) scale(1.5);
        opacity: 0;
    }
    100% {
        transform: translate(-50%, -50%) scale(1.5);
        opacity: 0;
    }
}

/* Làm cho khuyenmai-indicators responsive */
@media (max-width: 576px) {
    .khuyenmai-indicators {
        gap: 10px;
    }
    
    .indicator-dot {
        width: 12px;
        height: 12px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const track = document.querySelector('.khuyenmai-track');
    const items = document.querySelectorAll('.khuyenmai-item');
    const prevBtns = document.querySelectorAll('.prev-btn');
    const nextBtns = document.querySelectorAll('.next-btn');
    const indicatorDots = document.querySelectorAll('.indicator-dot');
    
    if (!track || items.length === 0) return;
    
    let itemWidth = items[0].offsetWidth + 15; // Item width + gap
    let position = 0;
    let slidesToShow = getSlidesToShow();
    let currentSlideIndex = 0; // Thêm biến theo dõi vị trí slide hiện tại
    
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
    
    function updateIndicators() {
        // Cập nhật trạng thái active cho các nút chỉ báo
        indicatorDots.forEach((dot, index) => {
            if (index === currentSlideIndex) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    }
    
    function moveNext() {
        slidesToShow = getSlidesToShow();
        if (Math.abs(position) < (items.length - slidesToShow) * itemWidth) {
            position -= itemWidth;
            currentSlideIndex = Math.floor(Math.abs(position) / itemWidth);
            updateSliderPosition();
            updateIndicators();
        }
    }
    
    function movePrev() {
        if (position < 0) {
            position += itemWidth;
            currentSlideIndex = Math.floor(Math.abs(position) / itemWidth);
            updateSliderPosition();
            updateIndicators();
        }
    }
    
    function moveToSlide(index) {
        // Di chuyển đến slide cụ thể dựa trên chỉ số
        slidesToShow = getSlidesToShow();
        // Đảm bảo không vượt quá giới hạn
        const maxPosition = (items.length - slidesToShow) * itemWidth;
        const targetPosition = -1 * index * itemWidth;
        
        // Giới hạn vị trí target không vượt quá maxPosition
        position = Math.max(-maxPosition, Math.min(0, targetPosition));
        currentSlideIndex = index;
        
        updateSliderPosition();
        updateIndicators();
    }
    
    // Gắn sự kiện cho tất cả các nút (cả header và bên cạnh slider)
    prevBtns.forEach(btn => btn.addEventListener('click', movePrev));
    nextBtns.forEach(btn => btn.addEventListener('click', moveNext));
    
    // Gắn sự kiện cho các nút chỉ báo
    indicatorDots.forEach((dot, index) => {
        dot.addEventListener('click', () => moveToSlide(index));
    });
    
    // Thêm hiệu ứng ripple khi click
    const allButtons = [...document.querySelectorAll('.nav-btn'), ...document.querySelectorAll('.indicator-dot')];
    allButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!this.classList.contains('indicator-dot')) {
                const ripple = document.createElement('span');
                ripple.classList.add('ripple-effect');
                
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                
                ripple.style.width = ripple.style.height = `${size}px`;
                ripple.style.left = `${e.clientX - rect.left - size/2}px`;
                ripple.style.top = `${e.clientY - rect.top - size/2}px`;
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            }
        });
    });
    
    // Update item width on window resize
    window.addEventListener('resize', function() {
        slidesToShow = getSlidesToShow();
        itemWidth = items[0].offsetWidth + 15;
        // Reset position when resizing to avoid empty spaces
        position = 0;
        currentSlideIndex = 0;
        updateSliderPosition();
        updateIndicators();
    });
    
    // Auto slide every 5 seconds
    let autoSlideInterval = setInterval(function() {
        slidesToShow = getSlidesToShow();
        if (Math.abs(position) >= (items.length - slidesToShow) * itemWidth) {
            position = 0;
            currentSlideIndex = 0;
        } else {
            position -= itemWidth;
            currentSlideIndex = Math.min(
                Math.floor(Math.abs(position) / itemWidth), 
                Math.ceil(items.length / slidesToShow) - 1
            );
        }
        updateSliderPosition();
        updateIndicators();
    }, 5000);
    
    // Dừng tự động trượt khi người dùng tương tác
    const interactiveElements = [...navBtns, ...indicatorDots];
    interactiveElements.forEach(el => {
        el.addEventListener('mouseenter', () => clearInterval(autoSlideInterval));
        el.addEventListener('mouseleave', () => {
            autoSlideInterval = setInterval(function() {
                slidesToShow = getSlidesToShow();
                if (Math.abs(position) >= (items.length - slidesToShow) * itemWidth) {
                    position = 0;
                    currentSlideIndex = 0;
                } else {
                    position -= itemWidth;
                    currentSlideIndex = Math.min(
                        Math.floor(Math.abs(position) / itemWidth), 
                        Math.ceil(items.length / slidesToShow) - 1
                    );
                }
                updateSliderPosition();
                updateIndicators();
            }, 5000);
        });
    });
});
</script>

<!-- Thêm hàm PHP để tính số slide hiển thị dựa trên kích thước màn hình -->
<?php
function getSlidesToShow() {
    // Giá trị mặc định (desktop)
    return 5;
}
?>
