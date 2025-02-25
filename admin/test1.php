<?php
session_start();
require_once('../config/database.php');

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: index.php');
    exit();
}

// Lấy thông tin thống kê
try {
    // Doanh thu hôm nay
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(total), 0) as today_revenue 
        FROM Orders 
        WHERE DATE(created_at) = CURDATE() 
        AND status != 'cancelled'
    ");
    $todayRevenue = $stmt->fetch()['today_revenue'];

    // Đơn hàng hôm nay
    $stmt = $pdo->query("
        SELECT COUNT(*) as today_orders 
        FROM Orders 
        WHERE DATE(created_at) = CURDATE()
    ");
    $todayOrders = $stmt->fetch()['today_orders'];

    // Đơn hàng chờ xử lý
    $stmt = $pdo->query("
        SELECT COUNT(*) as pending_orders 
        FROM Orders 
        WHERE status = 'pending'
    ");
    $pendingOrders = $stmt->fetch()['pending_orders'];

    // Sản phẩm sắp hết hàng
    $stmt = $pdo->query("
        SELECT COUNT(*) as low_stock 
        FROM Products 
        WHERE stock <= 5 
        AND status = 'active'
    ");
    $lowStock = $stmt->fetch()['low_stock'];

    // Top 5 sản phẩm bán chạy
    $stmt = $pdo->query("
        SELECT p.product_id, p.name, p.price,
               COUNT(oi.order_item_id) as total_sold,
               SUM(oi.total) as revenue
        FROM Products p
        JOIN Order_Items oi ON p.product_id = oi.product_id
        JOIN Orders o ON oi.order_id = o.order_id
        WHERE o.status != 'cancelled'
        GROUP BY p.product_id
        ORDER BY total_sold DESC
        LIMIT 5
    ");
    $topProducts = $stmt->fetchAll();

    // Đơn hàng gần đây
    $stmt = $pdo->query("
        SELECT o.*, u.username
        FROM Orders o
        LEFT JOIN Users u ON o.user_id = u.user_id
        ORDER BY o.created_at DESC
        LIMIT 5
    ");
    $recentOrders = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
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
                        <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
                        <button class="btn btn-primary" id="generateReportBtn">
                            <i class="fas fa-download fa-sm text-white-50"></i> Tạo báo cáo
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
                                    <h4 class="mb-0"><?php echo number_format($todayRevenue, 0, ',', '.'); ?>₫</h4>
                                    <small class="text-success">
                                        <i class="fas fa-arrow-up"></i> 8.5% so với hôm qua
                                    </small>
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
                                    <h6 class="text-muted mb-1">Đơn hàng hôm nay</h6>
                                    <h4 class="mb-0"><?php echo $todayOrders; ?></h4>
                                    <small class="text-success">
                                        <i class="fas fa-arrow-up"></i> 12.5% so với hôm qua
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Đơn hàng chờ xử lý -->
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
                                    <h4 class="mb-0"><?php echo $pendingOrders; ?></h4>
                                    <small class="text-warning">
                                        Cần xử lý ngay
                                    </small>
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
                                    <h4 class="mb-0"><?php echo $lowStock; ?></h4>
                                    <small class="text-danger">
                                        Cần nhập thêm hàng
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="row mt-4">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header py-3 bg-transparent">
                            <h5 class="mb-0">Biểu đồ doanh thu</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="revenueChart" height="300"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header py-3 bg-transparent">
                            <h5 class="mb-0">Top sản phẩm bán chạy</h5>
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
                        <div class="card-header py-3 bg-transparent">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Đơn hàng gần đây</h5>
                                <a href="orders.php" class="btn btn-sm btn-primary">Xem tất cả</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Mã đơn</th>
                                            <th>Khách hàng</th>
                                            <th>Tổng tiền</th>
                                            <th>Trạng thái</th>
                                            <th>Ngày tạo</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentOrders as $order): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($order['order_code']); ?></td>
                                            <td><?php echo htmlspecialchars($order['username'] ?? 'Khách vãng lai'); ?></td>
                                            <td><?php echo number_format($order['total'], 0, ',', '.'); ?>₫</td>
                                            <td>
                                                <?php
                                                $statusClass = [
                                                    'pending' => 'warning',
                                                    'processing' => 'info',
                                                    'shipping' => 'primary',
                                                    'completed' => 'success',
                                                    'cancelled' => 'danger'
                                                ];
                                                $statusText = [
                                                    'pending' => 'Chờ xử lý',
                                                    'processing' => 'Đang xử lý',
                                                    'shipping' => 'Đang giao',
                                                    'completed' => 'Hoàn thành',
                                                    'cancelled' => 'Đã hủy'
                                                ];
                                                ?>
                                                <span class="badge bg-<?php echo $statusClass[$order['status']]; ?>">
                                                    <?php echo $statusText[$order['status']]; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <a href="orders.php?id=<?php echo $order['order_id']; ?>" 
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

<script>
// Revenue Chart
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['T1', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'],
        datasets: [{
            label: 'Doanh thu',
            data: [12500000, 19200000, 15700000, 25600000, 22300000, 18900000, 27800000],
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

// Generate Report Button
document.getElementById('generateReportBtn').addEventListener('click', function() {
    // Implement report generation logic here
    alert('Tính năng đang được phát triển');
});
</script>

<?php require_once 'includes/footer.php'; ?>