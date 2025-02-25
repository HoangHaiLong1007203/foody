<?php
session_start();
require_once('../config/database.php');

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: index.php');
    exit();
}

try {
    // Thống kê đơn hàng hôm nay
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_orders,
            SUM(total) as total_revenue,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders
        FROM Orders 
        WHERE DATE(created_at) = CURDATE()
    ");
    $orderStats = $stmt->fetch();

    // Sản phẩm sắp hết hàng
    $stmt = $pdo->query("
        SELECT COUNT(*) as low_stock
        FROM Products
        WHERE stock <= 5 AND status = 'active'
    ");
    $stockStats = $stmt->fetch();

    // Thống kê doanh thu theo tháng
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%m-%Y') as month,
            SUM(total) as revenue
        FROM Orders
        WHERE status != 'cancelled'
        AND created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY created_at DESC
    ");
    $revenueData = $stmt->fetchAll();

    // Top 5 sản phẩm bán chạy
    $stmt = $pdo->query("
        SELECT 
            p.name,
            p.price,
            COUNT(oi.order_item_id) as total_sold,
            SUM(oi.total) as revenue
        FROM Products p
        JOIN Order_Items oi ON p.product_id = oi.product_id
        JOIN Orders o ON oi.order_id = o.order_id
        WHERE o.status = 'completed'
        GROUP BY p.product_id
        ORDER BY total_sold DESC
        LIMIT 5
    ");
    $topProducts = $stmt->fetchAll();

    // Thống kê đơn hàng theo trạng thái
    $stmt = $pdo->query("
        SELECT 
            status,
            COUNT(*) as count
        FROM Orders
        GROUP BY status
    ");
    $orderStatusData = $stmt->fetchAll();

    // Đơn hàng gần đây
    $stmt = $pdo->query("
        SELECT o.*, u.username
        FROM Orders o
        LEFT JOIN Users u ON o.user_id = u.user_id
        ORDER BY o.created_at DESC
        LIMIT 10
    ");
    $recentOrders = $stmt->fetchAll();

} catch(PDOException $e) {
    error_log("Error: " . $e->getMessage());
}

$pageTitle = 'Dashboard';
require_once 'includes/header.php';
?>

<div class="wrapper">
    <?php require_once 'includes/sidebar.php'; ?>

    <div class="content-wrapper">
        <div class="container-fluid px-4">
            <!-- Page Header -->
            <div class="row py-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <h1 class="h3 mb-0">Dashboard</h1>
                        <button class="btn btn-primary" id="exportReport">
                            <i class="fas fa-download me-2"></i>Xuất báo cáo
                        </button>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row g-4">
                <!-- Doanh thu hôm nay -->
                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    <div class="avatar-sm rounded-circle bg-primary bg-opacity-10 p-3">
                                        <i class="fas fa-dollar-sign text-primary"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="text-muted mb-1">Doanh thu hôm nay</h6>
                                    <h4 class="mb-0"><?php echo number_format($orderStats['total_revenue'] ?? 0, 0, ',', '.'); ?>₫</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Đơn hàng hôm nay -->
                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    <div class="avatar-sm rounded-circle bg-success bg-opacity-10 p-3">
                                        <i class="fas fa-shopping-cart text-success"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="text-muted mb-1">Đơn hàng mới</h6>
                                    <h4 class="mb-0"><?php echo $orderStats['total_orders'] ?? 0; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Đơn chờ xử lý -->
                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    <div class="avatar-sm rounded-circle bg-warning bg-opacity-10 p-3">
                                        <i class="fas fa-clock text-warning"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="text-muted mb-1">Đơn chờ xử lý</h6>
                                    <h4 class="mb-0"><?php echo $orderStats['pending_orders'] ?? 0; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sản phẩm sắp hết hàng -->
                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    <div class="avatar-sm rounded-circle bg-danger bg-opacity-10 p-3">
                                        <i class="fas fa-exclamation-triangle text-danger"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="text-muted mb-1">Sắp hết hàng</h6>
                                    <h4 class="mb-0"><?php echo $stockStats['low_stock'] ?? 0; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="row mt-4">
                <!-- Biểu đồ doanh thu -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Doanh thu 6 tháng gần đây</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="revenueChart" height="300"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Top sản phẩm -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Top sản phẩm bán chạy</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Sản phẩm</th>
                                            <th>Đã bán</th>
                                            <th>Doanh thu</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($topProducts as $product): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td><?php echo $product['total_sold']; ?></td>
                                            <td><?php echo number_format($product['revenue'], 0, ',', '.'); ?>₫</td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Đơn hàng gần đây</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Mã đơn</th>
                                            <th>Khách hàng</th>
                                            <th>Tổng tiền</th>
                                            <th>Trạng thái</th>
                                            <th>Ngày tạo</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentOrders as $order): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($order['order_code']); ?></td>
                                            <td><?php echo htmlspecialchars($order['username'] ?? 'Khách vãng lai'); ?></td>
                                            <td><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo match($order['status']) {
                                                        'pending' => 'warning',
                                                        'processing' => 'info',
                                                        'shipping' => 'primary',
                                                        'completed' => 'success',
                                                        'cancelled' => 'danger',
                                                        default => 'secondary'
                                                    };
                                                ?>">
                                                    <?php echo htmlspecialchars($order['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <a href="order-detail.php?id=<?php echo $order['order_id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Biểu đồ doanh thu
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($revenueData, 'month')); ?>,
        datasets: [{
            label: 'Doanh thu',
            data: <?php echo json_encode(array_column($revenueData, 'revenue')); ?>,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13, 110, 253, 0.1)',
            tension: 0.3,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return new Intl.NumberFormat('vi-VN', {
                            style: 'currency',
                            currency: 'VND',
                            maximumFractionDigits: 0
                        }).format(value);
                    }
                }
            }
        }
    }
});

// Export Report
document.getElementById('exportReport').addEventListener('click', function() {
    // Implement export functionality
    alert('Tính năng đang được phát triển');
});
</script>
</body>
</html>
