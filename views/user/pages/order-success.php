<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra xem có thông tin đơn hàng thành công trong session hay không
if (!isset($_SESSION['order_success'])) {
    // Nếu không có thông tin đơn hàng thành công, chuyển hướng về trang giỏ hàng
    header("Location: /views/user/pages/cart.php");
    exit;
}

// Lấy thông tin đơn hàng từ session
$orderSuccess = $_SESSION['order_success'];
$orderId = $orderSuccess['order_id'];
$orderCode = $orderSuccess['order_code'];
$orderTotal = $orderSuccess['total'];

// Thiết lập tiêu đề trang
$pageTitle = "Đặt hàng thành công - WebSaler";
$pageMetaDescription = "Cảm ơn bạn đã đặt hàng tại WebSaler";

// Kết nối database để lấy thêm thông tin đơn hàng nếu cần
try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Lấy thông tin chi tiết đơn hàng
    $stmt = $pdo->prepare("
        SELECT * FROM Orders 
        WHERE order_id = ? AND user_id = ?
    ");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Lấy các sản phẩm trong đơn hàng
    $stmt = $pdo->prepare("
        SELECT * FROM Order_Items 
        WHERE order_id = ?
    ");
    $stmt->execute([$orderId]);
    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // Xử lý lỗi nếu cần
    // Đã có thông tin cơ bản trong session nên vẫn có thể hiển thị trang thành công
}

// Xóa thông tin đơn hàng thành công khỏi session sau khi đã hiển thị
// (Để ngăn việc hiển thị lại trang này khi người dùng làm mới trang)
unset($_SESSION['order_success']);

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<style>
    /* Màu sắc và biến chung */
    :root {
        --primary-color: #3f51b5;
        --primary-hover: #303f9f;
        --secondary-color: #f44336;
        --accent-color: #ff4081;
        --success-color: #4CAF50;
        --warning-color: #ff9800;
        --light-color: #f5f5f5;
        --border-color: #e0e0e0;
        --text-color: #333333;
        --text-muted: #757575;
        --shadow-sm: 0 2px 5px rgba(0,0,0,0.05);
        --shadow-md: 0 4px 10px rgba(0,0,0,0.1);
        --border-radius: 10px;
        --transition: all 0.3s ease;
    }

    /* Container và layout */
    .success-container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 2rem;
    }
    
    .success-card {
        background-color: #fff;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-md);
        padding: 2rem;
        margin-bottom: 2rem;
        position: relative;
        overflow: hidden;
    }
    
    /* Thanh tiến trình hoàn thành */
    .checkout-steps {
        display: flex;
        margin-bottom: 2rem;
    }
    
    .checkout-step {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
    }
    
    .checkout-step:not(:last-child):after {
        content: '';
        position: absolute;
        top: 16px;
        right: calc(-50% + 20px);
        width: calc(100% - 40px);
        height: 2px;
        background-color: var(--border-color);
        z-index: 1;
    }
    
    .checkout-step.completed:not(:last-child):after {
        background-color: var(--success-color);
    }
    
    .step-icon {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background-color: #f5f5f5;
        border: 2px solid var(--border-color);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.5rem;
        position: relative;
        z-index: 2;
    }
    
    .step-icon i {
        color: var(--text-muted);
        font-size: 1rem;
    }
    
    .checkout-step.completed .step-icon {
        background-color: var(--success-color);
        border-color: var(--success-color);
    }
    
    .checkout-step.completed .step-icon i {
        color: white;
    }
    
    .step-label {
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--text-muted);
        text-align: center;
    }
    
    .checkout-step.completed .step-label {
        color: var(--success-color);
        font-weight: 600;
    }
    
    /* Success header */
    .success-header {
        text-align: center;
        margin-bottom: 2rem;
        animation: fadeIn 0.8s ease-out;
    }
    
    .success-icon {
        width: 100px;
        height: 100px;
        background-color: var(--success-color);
        border-radius: 50%;
        margin: 0 auto 1.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        animation: scaleIn 0.6s ease-out;
    }
    
    .success-icon i {
        font-size: 50px;
        color: white;
    }
    
    .success-title {
        font-size: 2rem;
        font-weight: 700;
        color: var(--success-color);
        margin-bottom: 1rem;
    }
    
    .success-message {
        font-size: 1.1rem;
        color: var(--text-muted);
        max-width: 600px;
        margin: 0 auto;
    }
    
    /* Order info */
    .order-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin: 2rem 0;
        border-top: 1px solid var(--border-color);
        border-bottom: 1px solid var(--border-color);
        padding: 1.5rem 0;
    }
    
    .order-info-item {
        text-align: center;
    }
    
    .order-info-label {
        font-size: 0.9rem;
        color: var(--text-muted);
        margin-bottom: 0.5rem;
    }
    
    .order-info-value {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--text-color);
    }
    
    .order-info-value.highlight {
        color: var(--primary-color);
    }
    
    /* Order summary */
    .order-summary {
        margin-top: 2rem;
    }
    
    .order-summary-title {
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
    }
    
    .order-summary-title i {
        margin-right: 0.5rem;
        color: var(--primary-color);
    }
    
    .order-items {
        margin-bottom: 1.5rem;
    }
    
    .order-item {
        display: flex;
        align-items: center;
        padding: 1rem 0;
        border-bottom: 1px solid var(--border-color);
    }
    
    .order-item:last-child {
        border-bottom: none;
    }
    
    .order-item-img {
        width: 60px;
        height: 60px;
        border-radius: 8px;
        overflow: hidden;
        margin-right: 1rem;
        border: 1px solid var(--border-color);
    }
    
    .order-item-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .order-item-details {
        flex: 1;
    }
    
    .order-item-name {
        font-weight: 600;
        margin-bottom: 0.25rem;
    }
    
    .order-item-variant {
        font-size: 0.85rem;
        color: var(--text-muted);
    }
    
    .order-item-price {
        text-align: right;
        margin-left: 1rem;
    }
    
    .order-item-quantity {
        font-size: 0.9rem;
        color: var(--text-muted);
    }
    
    .order-item-total {
        font-weight: 700;
        color: var(--primary-color);
    }
    
    /* Action buttons */
    .action-buttons {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 1rem;
        margin-top: 2rem;
    }
    
    .btn-action {
        padding: 0.75rem 1.5rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        border-radius: 8px;
        transition: var(--transition);
        text-transform: none;
        letter-spacing: normal;
        min-width: 200px;
    }
    
    .btn-primary {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
        color: white;
    }
    
    .btn-primary:hover {
        background-color: var(--primary-hover);
        border-color: var(--primary-hover);
        transform: translateY(-2px);
    }
    
    .btn-outline-primary {
        color: var(--primary-color);
        border-color: var(--primary-color);
        background-color: transparent;
    }
    
    .btn-outline-primary:hover {
        background-color: rgba(63, 81, 181, 0.05);
        transform: translateY(-2px);
    }
    
    /* Additional info section */
    .info-section {
        margin-top: 3rem;
    }
    
    .info-heading {
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 1rem;
        color: var(--text-color);
    }
    
    .info-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .info-list li {
        padding: 0.5rem 0;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
    }
    
    .info-list li i {
        color: var(--success-color);
        margin-right: 0.75rem;
        font-size: 1.1rem;
    }
    
    /* Corner decoration */
    .corner-decoration {
        position: absolute;
        top: 0;
        right: 0;
        width: 150px;
        height: 150px;
        overflow: hidden;
        pointer-events: none;
    }
    
    .corner-decoration::before {
        content: 'Thành công';
        position: absolute;
        width: 200px;
        background-color: var(--success-color);
        color: white;
        text-align: center;
        line-height: 30px;
        letter-spacing: 1px;
        font-weight: 600;
        box-shadow: 0 5px 10px rgba(0,0,0,0.1);
        top: 35px;
        right: -50px;
        transform: rotate(45deg);
        font-size: 0.8rem;
        text-transform: uppercase;
    }
    
    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes scaleIn {
        from { transform: scale(0.8); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    
    .animate-delay-1 {
        animation-delay: 0.2s;
    }
    
    .animate-delay-2 {
        animation-delay: 0.4s;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .order-info {
            grid-template-columns: 1fr 1fr;
        }
        
        .action-buttons {
            flex-direction: column;
            align-items: center;
        }
        
        .btn-action {
            width: 100%;
        }
    }
    
    @media (max-width: 576px) {
        .success-container {
            padding: 1rem;
        }
        
        .success-card {
            padding: 1.5rem;
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
        }
        
        .success-icon i {
            font-size: 40px;
        }
        
        .success-title {
            font-size: 1.5rem;
        }
        
        .order-info {
            grid-template-columns: 1fr;
            gap: 1rem;
        }
    }
</style>

<main class="py-5">
    <div class="container success-container">
        <!-- Tiến trình thanh toán -->
        <div class="checkout-steps mb-4">
            <div class="checkout-step completed">
                <div class="step-icon">
                    <i class="bx bx-cart"></i>
                </div>
                <div class="step-label">Giỏ hàng</div>
            </div>
            <div class="checkout-step completed">
                <div class="step-icon">
                    <i class="bx bx-credit-card"></i>
                </div>
                <div class="step-label">Thanh toán</div>
            </div>
            <div class="checkout-step completed">
                <div class="step-icon">
                    <i class="bx bx-check-circle"></i>
                </div>
                <div class="step-label">Hoàn tất</div>
            </div>
        </div>
        
        <div class="success-card">
            <div class="corner-decoration"></div>
            
            <div class="success-header">
                <div class="success-icon">
                    <i class="bx bx-check"></i>
                </div>
                <h1 class="success-title">Đặt hàng thành công!</h1>
                <p class="success-message">
                    Cảm ơn bạn đã đặt hàng tại WebSaler. Chúng tôi đã nhận được đơn hàng của bạn và đang xử lý. 
                    Bạn sẽ nhận được email xác nhận đơn hàng trong thời gian sớm nhất.
                </p>
            </div>
            
            <div class="order-info">
                <div class="order-info-item animate-delay-1" style="animation: fadeIn 0.6s ease-out forwards;">
                    <div class="order-info-label">Mã đơn hàng</div>
                    <div class="order-info-value highlight">#<?php echo htmlspecialchars($orderCode); ?></div>
                </div>
                
                <div class="order-info-item animate-delay-1" style="animation: fadeIn 0.6s ease-out forwards;">
                    <div class="order-info-label">Ngày đặt hàng</div>
                    <div class="order-info-value">
                        <?php echo isset($order['created_at']) ? date('d/m/Y', strtotime($order['created_at'])) : date('d/m/Y'); ?>
                    </div>
                </div>
                
                <div class="order-info-item animate-delay-1" style="animation: fadeIn 0.6s ease-out forwards;">
                    <div class="order-info-label">Phương thức thanh toán</div>
                    <div class="order-info-value">
                        <?php 
                        if (isset($order['payment_method'])) {
                            $paymentMethodLabels = [
                                'cod' => 'Thanh toán khi nhận hàng',
                                'bank_transfer' => 'Chuyển khoản ngân hàng',
                                'momo' => 'Ví MoMo',
                                'vnpay' => 'VNPAY'
                            ];
                            echo htmlspecialchars($paymentMethodLabels[$order['payment_method']] ?? $order['payment_method']);
                        } else {
                            echo 'Đang xử lý';
                        }
                        ?>
                    </div>
                </div>
                
                <div class="order-info-item animate-delay-1" style="animation: fadeIn 0.6s ease-out forwards;">
                    <div class="order-info-label">Tổng thanh toán</div>
                    <div class="order-info-value highlight">
                        <?php echo number_format($orderTotal, 0, ',', '.'); ?>₫
                    </div>
                </div>
            </div>
            
            <?php if (!empty($orderItems)): ?>
            <div class="order-summary animate-delay-2" style="animation: fadeIn 0.6s ease-out forwards;">
                <h3 class="order-summary-title">
                    <i class="bx bx-package"></i> Tóm tắt đơn hàng
                </h3>
                
                <div class="order-items">
                    <?php foreach ($orderItems as $item): ?>
                    <div class="order-item">
                        <div class="order-item-img">
                            <div class="no-image">
                                <i class="bx bx-box"></i>
                            </div>
                        </div>
                        <div class="order-item-details">
                            <div class="order-item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                            <?php if (!empty($item['variant_name'])): ?>
                                <div class="order-item-variant"><?php echo htmlspecialchars($item['variant_name']); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="order-item-price">
                            <div class="order-item-quantity">x<?php echo $item['quantity']; ?></div>
                            <div class="order-item-total"><?php echo number_format($item['total'], 0, ',', '.'); ?>₫</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="action-buttons">
                <a href="/views/user/pages/order-detail.php?id=<?php echo $orderId; ?>" class="btn btn-primary btn-action">
                    <i class="bx bx-receipt"></i> Xem chi tiết đơn hàng
                </a>
                <a href="/views/user/pages/products.php" class="btn btn-outline-primary btn-action">
                    <i class="bx bx-shopping-bag"></i> Tiếp tục mua sắm
                </a>
            </div>
        </div>
        
        <div class="success-card info-section animate-delay-2" style="animation: fadeIn 0.8s ease-out forwards;">
            <h3 class="info-heading">
                <i class="bx bx-info-circle"></i> Thông tin thêm
            </h3>
            <ul class="info-list">
                <li><i class="bx bx-check-circle"></i> Bạn sẽ nhận được email xác nhận đơn hàng với đầy đủ thông tin.</li>
                <li><i class="bx bx-check-circle"></i> Bạn có thể theo dõi trạng thái đơn hàng trong mục "Đơn hàng của tôi" trong tài khoản.</li>
                <li><i class="bx bx-check-circle"></i> Nếu có bất kỳ thắc mắc nào, vui lòng liên hệ với chúng tôi qua email hoặc hotline.</li>
                <li><i class="bx bx-check-circle"></i> Thời gian giao hàng dự kiến: 2-5 ngày làm việc (tùy vào khu vực).</li>
            </ul>
        </div>
    </div>
</main>

<script>
    // Hiệu ứng cho các nút
    document.querySelectorAll('.btn-action').forEach(button => {
        button.addEventListener('mouseenter', function() {
            const icon = this.querySelector('i');
            if (icon) {
                icon.style.transform = 'scale(1.2)';
                icon.style.transition = 'transform 0.3s ease';
            }
        });
        
        button.addEventListener('mouseleave', function() {
            const icon = this.querySelector('i');
            if (icon) {
                icon.style.transform = 'scale(1)';
            }
        });
    });
    
    // Confetti effect (tùy chọn - có thể thêm nếu muốn hiệu ứng ăn mừng)
    function launchConfetti() {
        const canvas = document.createElement('canvas');
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        canvas.style.position = 'fixed';
        canvas.style.top = '0';
        canvas.style.left = '0';
        canvas.style.pointerEvents = 'none';
        canvas.style.zIndex = '9999';
        document.body.appendChild(canvas);
        
        const ctx = canvas.getContext('2d');
        const pieces = [];
        const colors = ['#3f51b5', '#4CAF50', '#FFC107', '#9C27B0', '#03A9F4', '#E91E63'];
        
        for (let i = 0; i < 200; i++) {
            pieces.push({
                x: Math.random() * canvas.width,
                y: -20 - Math.random() * 100,
                width: Math.random() * 10 + 5,
                height: Math.random() * 10 + 5,
                speed: Math.random() * 5 + 2,
                color: colors[Math.floor(Math.random() * colors.length)],
                rotation: Math.random() * 360,
                rotationSpeed: (Math.random() - 0.5) * 5
            });
        }
        
        function animate() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            
            let stillActive = false;
            
            pieces.forEach(piece => {
                piece.y += piece.speed;
                piece.rotation += piece.rotationSpeed;
                
                ctx.save();
                ctx.translate(piece.x, piece.y);
                ctx.rotate(piece.rotation * Math.PI / 180);
                ctx.fillStyle = piece.color;
                ctx.fillRect(-piece.width / 2, -piece.height / 2, piece.width, piece.height);
                ctx.restore();
                
                if (piece.y < canvas.height) {
                    stillActive = true;
                }
            });
            
            if (stillActive) {
                requestAnimationFrame(animate);
            } else {
                canvas.remove();
            }
        }
        
        animate();
    }
    
    // Launch confetti when the page loads
    window.addEventListener('load', launchConfetti);
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?> 