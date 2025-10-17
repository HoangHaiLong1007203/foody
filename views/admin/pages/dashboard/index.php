<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
} catch(Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Check authentication
if (!isset($_SESSION['admin_user_id']) || !isset($_SESSION['admin_role'])) {
    header('Location: /views/admin/pages/auth/login.php');
    exit();
}

// Kiểm tra role
if ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'staff') {
    header('Location: /views/admin/pages/auth/login.php?error=unauthorized');
    exit();
}

// Kiểm tra người dùng còn hoạt động và hợp lệ
$stmt = $pdo->prepare("
    SELECT * FROM Users 
    WHERE user_id = ? 
    AND status = 'active' 
    AND deleted_at IS NULL 
    AND remember_token = ?
    AND (role = 'admin' OR role = 'staff')
");

$stmt->execute([
    $_SESSION['admin_user_id'], 
    $_SESSION['admin_remember_token'] ?? ''
]);

if (!$stmt->fetch()) {
    session_destroy();
    header('Location: /views/admin/pages/auth/login.php?error=session_expired');
    exit();
}

// Cập nhật last_login
$stmt = $pdo->prepare("UPDATE Users SET last_login = CURRENT_TIMESTAMP WHERE user_id = ?");
$stmt->execute([$_SESSION['admin_user_id']]);

// Get sales data for the chart
$weeklySalesData = [];
$weeklyOrdersData = [];
try {
    // Get previous 7 days data
    $salesQuery = $pdo->query("
        SELECT 
            DATE(created_at) as date,
            SUM(total) as total_sales,
            COUNT(*) as order_count
        FROM 
            Orders
        WHERE 
            created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY 
            DATE(created_at)
        ORDER BY 
            date ASC
    ");
    
    // Create array with all dates (even those with no orders)
    $dateRange = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dateRange[$date] = ['sales' => 0, 'orders' => 0];
    }
    
    // Populate with actual data
    if ($salesQuery) {
        while ($row = $salesQuery->fetch(PDO::FETCH_ASSOC)) {
            $dateRange[$row['date']] = [
                'sales' => (float)$row['total_sales'],
                'orders' => (int)$row['order_count']
            ];
        }
    }
    
    // Format for ApexCharts
    foreach ($dateRange as $date => $data) {
        $formattedDate = date('d/m', strtotime($date));
        $weeklySalesData[] = [
            'x' => $formattedDate,
            'y' => $data['sales']
        ];
        $weeklyOrdersData[] = [
            'x' => $formattedDate,
            'y' => $data['orders']
        ];
    }
} catch (Exception $e) {
    // Silently fail
}

// Encode for JavaScript use
$weeklySalesJson = json_encode($weeklySalesData);
$weeklyOrdersJson = json_encode($weeklyOrdersData);

// Get category data for chart
$categoryData = [];
try {
    $categoryQuery = $pdo->query("
        SELECT 
            c.name,
            COUNT(p.product_id) as product_count
        FROM 
            Categories c
        LEFT JOIN 
            Products p ON c.category_id = p.category_id
        GROUP BY 
            c.category_id
        ORDER BY 
            product_count DESC
        LIMIT 10
    ");
    
    if ($categoryQuery) {
        while ($row = $categoryQuery->fetch(PDO::FETCH_ASSOC)) {
            $categoryData[] = [
                'label' => $row['name'],
                'value' => (int)$row['product_count']
            ];
        }
    }
} catch (Exception $e) {
    // Silently fail
}

// Encode for JavaScript
$categoryChartJson = json_encode($categoryData);

$pageTitle = "Dashboard";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="row">
                <?php 
                // Welcome Stats Panel
                $statsFile = $_SERVER['DOCUMENT_ROOT'] . '/contents/dashboard/stats.php';
                if (file_exists($statsFile)) {
                    include_once $statsFile;
                } else {
                    // Inline fallback for stats if file doesn't exist
                    ?>
                    <div class="col-lg-8 mb-4 order-0">
                        <div class="card h-100">
                            <div class="d-flex align-items-end row">
                                <div class="col-sm-7">
                                    <div class="card-body">
                                        <?php
                                        // Get admin name
                                        $adminName = isset($_SESSION['admin_user_first_name']) ? $_SESSION['admin_user_first_name'] : 'Admin';
                                        ?>
                                        <h5 class="card-title text-primary">Welcome back, <?php echo htmlspecialchars($adminName); ?>! 🎉</h5>
                                        <p class="mb-4">Đây là những gì đang diễn ra với cửa hàng của bạn hôm nay.</p>
                                        
                                        <a href="/views/admin/pages/orders/index.php" class="btn btn-sm btn-primary">View Orders</a>
                                    </div>
                                </div>
                                <div class="col-sm-5 text-center text-sm-left">
                                    <div class="card-body pb-0 px-0 px-md-4">
                                        <img src="/assets/img/logo.png" 
                                             height="140" 
                                             alt="Admin Dashboard"
                                              >
                                              <!-- data-app-dark-img="illustrations/man-with-laptop-dark.png"  -->
                                             <!-- data-app-light-img="illustrations/man-with-laptop-light.png" -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php
                }
                ?>

                <!-- KPI Cards Row -->
                <div class="row">
                    <!-- Orders KPI -->
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="d-flex align-items-center">
                                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-label-primary">
                                            <i class="bx bx-cart fs-4"></i>
                                        </div>
                                        <h5 class="card-title mb-0 ms-2">Orders</h5>
                                    </div>
                                </div>
                                <?php
                                // Get order statistics
                                $totalOrders = 0;
                                $todayOrders = 0;
                                $pendingOrders = 0;
                                try {
                                    // Total orders
                                    $totalOrdersQuery = $pdo->query("SELECT COUNT(*) FROM Orders");
                                    $totalOrders = $totalOrdersQuery->fetchColumn();
                                    
                                    // Today's orders
                                    $todayOrdersQuery = $pdo->query("SELECT COUNT(*) FROM Orders WHERE DATE(created_at) = CURDATE()");
                                    $todayOrders = $todayOrdersQuery->fetchColumn();
                                    
                                    // Pending orders
                                    $pendingOrdersQuery = $pdo->query("SELECT COUNT(*) FROM Orders WHERE status = 'pending'");
                                    $pendingOrders = $pendingOrdersQuery->fetchColumn();
                                } catch (Exception $e) {
                                    // Silently fail
                                }
                                ?>
                                <h2 class="mb-1"><?php echo number_format($totalOrders); ?></h2>
                                <div class="d-flex justify-content-between mt-3">
                                    <div>
                                        <span class="d-block text-muted">Today</span>
                                        <h6 class="mb-0"><?php echo number_format($todayOrders); ?></h6>
                                    </div>
                                    <div>
                                        <span class="d-block text-muted">Pending</span>
                                        <h6 class="mb-0"><?php echo number_format($pendingOrders); ?></h6>
                                    </div>
                                    <div>
                                        <span class="d-block text-muted">Completed</span>
                                        <h6 class="mb-0"><?php echo number_format($totalOrders - $pendingOrders); ?></h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Revenue KPI -->
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="d-flex align-items-center">
                                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-label-success">
                                            <i class="bx bx-dollar-circle fs-4"></i>
                                        </div>
                                        <h5 class="card-title mb-0 ms-2">Revenue</h5>
                                    </div>
                                </div>
                                <?php
                                // Get revenue statistics
                                $totalRevenue = 0;
                                $todayRevenue = 0;
                                $weeklyRevenue = 0;
                                try {
                                    // Total revenue
                                    $totalRevenueQuery = $pdo->query("SELECT SUM(total) FROM Orders WHERE payment_status = 'paid'");
                                    $totalRevenue = $totalRevenueQuery->fetchColumn() ?: 0;
                                    
                                    // Today's revenue
                                    $todayRevenueQuery = $pdo->query("SELECT SUM(total) FROM Orders WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'");
                                    $todayRevenue = $todayRevenueQuery->fetchColumn() ?: 0;
                                    
                                    // Weekly revenue
                                    $weeklyRevenueQuery = $pdo->query("SELECT SUM(total) FROM Orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND payment_status = 'paid'");
                                    $weeklyRevenue = $weeklyRevenueQuery->fetchColumn() ?: 0;
                                } catch (Exception $e) {
                                    // Silently fail
                                }
                                ?>
                                <h2 class="mb-1"><?php echo number_format($totalRevenue, 0, '.', ','); ?>₫</h2>
                                <div class="d-flex justify-content-between mt-3">
                                    <div>
                                        <span class="d-block text-muted">Today</span>
                                        <h6 class="mb-0"><?php echo number_format($todayRevenue, 0, '.', ','); ?>₫</h6>
                                    </div>
                                    <div>
                                        <span class="d-block text-muted">This Week</span>
                                        <h6 class="mb-0"><?php echo number_format($weeklyRevenue, 0, '.', ','); ?>₫</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Customers KPI -->
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="d-flex align-items-center">
                                        <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-label-info">
                                            <i class="bx bx-user fs-4"></i>
                                        </div>
                                        <h5 class="card-title mb-0 ms-2">Customers</h5>
                                    </div>
                                </div>
                                <?php
                                // Get customer statistics
                                $totalCustomers = 0;
                                $newCustomers = 0;
                                $activeCustomers = 0;
                                try {
                                    // Total customers
                                    $totalCustomersQuery = $pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'customer'");
                                    $totalCustomers = $totalCustomersQuery->fetchColumn();
                                    
                                    // New customers this month
                                    $newCustomersQuery = $pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'customer' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
                                    $newCustomers = $newCustomersQuery->fetchColumn();
                                    
                                    // Active customers (with orders in last 30 days)
                                    $activeCustomersQuery = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM Orders WHERE created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY) AND user_id IS NOT NULL");
                                    $activeCustomers = $activeCustomersQuery->fetchColumn();
                                } catch (Exception $e) {
                                    // Silently fail
                                }
                                ?>
                                <h2 class="mb-1"><?php echo number_format($totalCustomers); ?></h2>
                                <div class="d-flex justify-content-between mt-3">
                                    <div>
                                        <span class="d-block text-muted">New this month</span>
                                        <h6 class="mb-0"><?php echo number_format($newCustomers); ?></h6>
                                    </div>
                                    <div>
                                        <span class="d-block text-muted">Active</span>
                                        <h6 class="mb-0"><?php echo number_format($activeCustomers); ?></h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sales Chart -->
                <div class="col-md-12 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Sales Overview</h5>
                            <div class="btn-group" role="group">
                                <input type="radio" class="btn-check" name="salesPeriod" id="salesPeriodWeek" autocomplete="off" checked>
                                <label class="btn btn-outline-primary btn-sm" for="salesPeriodWeek">Week</label>
                                
                                <input type="radio" class="btn-check" name="salesPeriod" id="salesPeriodMonth" autocomplete="off">
                                <label class="btn btn-outline-primary btn-sm" for="salesPeriodMonth">Month</label>
                                
                                <input type="radio" class="btn-check" name="salesPeriod" id="salesPeriodYear" autocomplete="off">
                                <label class="btn btn-outline-primary btn-sm" for="salesPeriodYear">Year</label>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="salesChart" style="height: 350px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Top Products and Category Distribution -->
                <div class="row">
                    <!-- Top Products -->
                    <div class="col-lg-8 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Top Products</h5>
                                <a href="/views/admin/pages/products/index.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-borderless">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th class="text-center">Stock</th>
                                                <th class="text-center">Price</th>
                                                <th class="text-center">Orders</th>
                                                <th class="text-center">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            // Get top products
                                            $topProducts = [];
                                            try {
                                                $topProductsQuery = $pdo->query("
                                                    SELECT 
                                                        p.product_id,
                                                        p.name,
                                                        p.price,
                                                        p.sale_price,
                                                        p.stock,
                                                        p.status,
                                                        COUNT(oi.order_item_id) as order_count,
                                                        (SELECT image_url FROM Product_Images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as image_url
                                                    FROM 
                                                        Products p
                                                    LEFT JOIN 
                                                        Order_Items oi ON p.product_id = oi.product_id
                                                    GROUP BY 
                                                        p.product_id
                                                    ORDER BY 
                                                        order_count DESC, p.created_at DESC
                                                    LIMIT 5
                                                ");
                                                
                                                if ($topProductsQuery) {
                                                    $topProducts = $topProductsQuery->fetchAll(PDO::FETCH_ASSOC);
                                                }
                                            } catch (Exception $e) {
                                                // Silently fail
                                            }
                                            
                                            // Display products
                                            foreach ($topProducts as $product) {
                                                $price = $product['sale_price'] && $product['sale_price'] < $product['price'] 
                                                    ? $product['sale_price'] 
                                                    : $product['price'];
                                                
                                                $statusClass = 'primary';
                                                if ($product['status'] == 'inactive') {
                                                    $statusClass = 'warning';
                                                } elseif ($product['status'] == 'out_of_stock') {
                                                    $statusClass = 'danger';
                                                }
                                                
                                                $stockClass = 'success';
                                                if ($product['stock'] < 10) {
                                                    $stockClass = 'danger';
                                                } elseif ($product['stock'] < 20) {
                                                    $stockClass = 'warning';
                                                }
                                                
                                                $imgUrl = $product['image_url'] ?: '/assets/img/no-image.jpg';
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars($imgUrl); ?>" alt="Product" class="me-2 rounded" width="40" height="40" style="object-fit: cover;">
                                                        <div>
                                                            <h6 class="mb-0"><?php echo htmlspecialchars($product['name']); ?></h6>
                                                            <small class="text-muted">ID: #<?php echo $product['product_id']; ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-label-<?php echo $stockClass; ?>"><?php echo $product['stock']; ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <?php echo number_format($price, 0, '.', ','); ?>₫
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-label-info"><?php echo $product['order_count'] ?: 0; ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-<?php echo $statusClass; ?>"><?php echo ucfirst($product['status']); ?></span>
                                                </td>
                                            </tr>
                                            <?php } ?>
                                            
                                            <?php if (empty($topProducts)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-3">No product data available</td>
                                            </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Category Distribution -->
                    <div class="col-lg-4 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between">
                                <h5 class="mb-0">Category Distribution</h5>
                            </div>
                            <div class="card-body">
                                <div id="categoryChart" style="height: 300px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Overview Stats -->
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">System Overview</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-3 col-6">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm flex-shrink-0 me-3">
                                            <span class="avatar-title bg-label-primary rounded">
                                                <i class="bx bx-package fs-4"></i>
                                            </span>
                                        </div>
                                        <div>
                                            <?php
                                            // Get total products count
                                            $totalProducts = 0;
                                            try {
                                                $totalProductsQuery = $pdo->query("SELECT COUNT(*) FROM Products");
                                                $totalProducts = $totalProductsQuery->fetchColumn();
                                            } catch (Exception $e) {
                                                // Silently fail
                                            }
                                            ?>
                                            <h6 class="mb-0"><?php echo number_format($totalProducts); ?></h6>
                                            <small class="text-muted">Total Products</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 col-6">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm flex-shrink-0 me-3">
                                            <span class="avatar-title bg-label-success rounded">
                                                <i class="bx bx-category fs-4"></i>
                                            </span>
                                        </div>
                                        <div>
                                            <?php
                                            // Get categories count
                                            $totalCategories = 0;
                                            try {
                                                $totalCategoriesQuery = $pdo->query("SELECT COUNT(*) FROM Categories");
                                                $totalCategories = $totalCategoriesQuery->fetchColumn();
                                            } catch (Exception $e) {
                                                // Silently fail
                                            }
                                            ?>
                                            <h6 class="mb-0"><?php echo number_format($totalCategories); ?></h6>
                                            <small class="text-muted">Categories</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 col-6">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm flex-shrink-0 me-3">
                                            <span class="avatar-title bg-label-warning rounded">
                                                <i class="bx bx-package fs-4"></i>
                                            </span>
                                        </div>
                                        <div>
                                            <?php
                                            // Get low stock products count
                                            $lowStockProducts = 0;
                                            try {
                                                $lowStockQuery = $pdo->query("SELECT COUNT(*) FROM Products WHERE stock < 10 AND stock > 0");
                                                $lowStockProducts = $lowStockQuery->fetchColumn();
                                            } catch (Exception $e) {
                                                // Silently fail
                                            }
                                            ?>
                                            <h6 class="mb-0"><?php echo number_format($lowStockProducts); ?></h6>
                                            <small class="text-muted">Low Stock Items</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 col-6">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm flex-shrink-0 me-3">
                                            <span class="avatar-title bg-label-info rounded">
                                                <i class="bx bx-dollar-circle fs-4"></i>
                                            </span>
                                        </div>
                                        <div>
                                            <?php
                                            // Get average order value
                                            $averageOrderValue = 0;
                                            try {
                                                $avgQuery = $pdo->query("SELECT AVG(total) FROM Orders WHERE status != 'cancelled'");
                                                $averageOrderValue = $avgQuery->fetchColumn() ?: 0;
                                            } catch (Exception $e) {
                                                // Silently fail
                                            }
                                            ?>
                                            <h6 class="mb-0"><?php echo number_format($averageOrderValue, 0, '.', ','); ?>₫</h6>
                                            <small class="text-muted">Avg. Order Value</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- / Content -->

        <!-- Dashboard Styles -->
        <style>
        /* Card icon styles */
        .card-icon {
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bg-label-primary {
            background-color: rgba(105, 108, 255, 0.16) !important;
            color: #696cff !important;
        }

        .bg-label-success {
            background-color: rgba(113, 221, 55, 0.16) !important;
            color: #71dd37 !important;
        }

        .bg-label-info {
            background-color: rgba(3, 195, 236, 0.16) !important;
            color: #03c3ec !important;
        }

        .bg-label-warning {
            background-color: rgba(255, 171, 0, 0.16) !important;
            color: #ffab00 !important;
        }

        .bg-label-danger {
            background-color: rgba(255, 62, 29, 0.16) !important;
            color: #ff3e1d !important;
        }

        /* System stats card */
        .avatar-sm {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.375rem;
        }

        /* Card hover effects */
        .card {
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.1);
        }
        </style>

        <!-- Charts JavaScript -->
        <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Sales Chart
            const weeklySalesData = <?php echo $weeklySalesJson ?: '[]'; ?>;
            const weeklyOrdersData = <?php echo $weeklyOrdersJson ?: '[]'; ?>;
            
            if (document.getElementById('salesChart')) {
                const salesChartOptions = {
                    series: [
                        {
                            name: 'Revenue',
                            type: 'line',
                            data: weeklySalesData.map(item => item.y),
                            color: '#696cff'
                        },
                        {
                            name: 'Orders',
                            type: 'column',
                            data: weeklyOrdersData.map(item => item.y),
                            color: '#03c3ec'
                        }
                    ],
                    chart: {
                        height: 350,
                        type: 'line',
                        stacked: false,
                        toolbar: {
                            show: false
                        },
                        zoom: {
                            enabled: false
                        }
                    },
                    stroke: {
                        width: [3, 0],
                        curve: 'smooth'
                    },
                    plotOptions: {
                        bar: {
                            columnWidth: '40%',
                            borderRadius: 4
                        }
                    },
                    fill: {
                        opacity: [1, 0.7],
                        gradient: {
                            inverseColors: false,
                            shade: 'light',
                            type: "vertical",
                            opacityFrom: 0.85,
                            opacityTo: 0.55,
                            stops: [0, 100, 100, 100]
                        }
                    },
                    labels: weeklySalesData.map(item => item.x),
                    markers: {
                        size: 4,
                        colors: ['#696cff'],
                        strokeColors: '#fff',
                        strokeWidth: 2,
                        hover: {
                            size: 6
                        }
                    },
                    xaxis: {
                        type: 'category',
                        title: {
                            text: 'Date'
                        },
                        labels: {
                            style: {
                                colors: '#777',
                                fontSize: '12px'
                            }
                        }
                    },
                    yaxis: [
                        {
                            title: {
                                text: 'Revenue (₫)',
                                style: {
                                    fontSize: '12px'
                                }
                            },
                            labels: {
                                formatter: function(val) {
                                    return val.toLocaleString('vi-VN');
                                },
                                style: {
                                    colors: '#777',
                                    fontSize: '12px'
                                }
                            }
                        },
                        {
                            opposite: true,
                            title: {
                                text: 'Order Count',
                                style: {
                                    fontSize: '12px'
                                }
                            },
                            labels: {
                                formatter: function(val) {
                                    return val.toFixed(0);
                                },
                                style: {
                                    colors: '#777',
                                    fontSize: '12px'
                                }
                            }
                        }
                    ],
                    tooltip: {
                        shared: true,
                        intersect: false,
                        y: {
                            formatter: function(y, { seriesIndex }) {
                                if (seriesIndex === 0) {
                                    return y === undefined ? 'N/A' : y.toLocaleString('vi-VN') + '₫';
                                } else {
                                    return y === undefined ? 'N/A' : y.toFixed(0) + ' orders';
                                }
                            }
                        }
                    },
                    legend: {
                        position: 'top',
                        horizontalAlign: 'right',
                        floating: true,
                        offsetY: -25,
                        offsetX: -5
                    }
                };
                
                const salesChart = new ApexCharts(document.getElementById('salesChart'), salesChartOptions);
                salesChart.render();
                
                // Period change handling
                document.querySelectorAll('input[name="salesPeriod"]').forEach(input => {
                    input.addEventListener('change', function() {
                        // Here you would typically fetch new data via AJAX
                        // For demo purposes, we'll just show a toast notification
                        const period = this.id.replace('salesPeriod', '');
                        
                        // Show toast notification
                        showToast(`Loading ${period.toLowerCase()} data...`, 'info');
                        
                        // In a real implementation, you would fetch new data and update the chart:
                        // fetchSalesData(period).then(data => {
                        //     salesChart.updateSeries([
                        //         { name: 'Revenue', data: data.sales },
                        //         { name: 'Orders', data: data.orders }
                        //     ]);
                        // });
                    });
                });
            }
            
            // Category Chart
            const categoryData = <?php echo $categoryChartJson ?: '[]'; ?>;
            
            if (document.getElementById('categoryChart') && categoryData.length > 0) {
                const categoryChartOptions = {
                    series: categoryData.map(item => item.value),
                    chart: {
                        type: 'donut',
                        height: 300,
                        toolbar: {
                            show: false
                        }
                    },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '75%',
                                labels: {
                                    show: true,
                                    total: {
                                        show: true,
                                        showAlways: false,
                                        label: 'Total Products',
                                        fontSize: '14px',
                                        fontWeight: 600,
                                        color: '#888ea8',
                                        formatter: function(w) {
                                            return w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                        }
                                    },
                                    value: {
                                        show: true,
                                        fontSize: '22px',
                                        fontWeight: 600,
                                        formatter: function(val) {
                                            return val;
                                        }
                                    }
                                }
                            }
                        }
                    },
                    labels: categoryData.map(item => item.label),
                    colors: [
                        '#696cff', '#71dd37', '#03c3ec', '#ffab00', '#ff3e1d',
                        '#8592a3', '#03dac5', '#6610f2', '#fd7e14', '#dc3545'
                    ],
                    legend: {
                        position: 'bottom',
                        fontSize: '13px',
                        fontFamily: 'Public Sans, sans-serif',
                        itemMargin: {
                            horizontal: 10,
                            vertical: 5
                        }
                    },
                    tooltip: {
                        y: {
                            formatter: function(val) {
                                return val + ' products';
                            }
                        }
                    },
                    dataLabels: {
                        enabled: false
                    },
                    responsive: [
                        {
                            breakpoint: 480,
                            options: {
                                chart: {
                                    height: 250
                                },
                                legend: {
                                    position: 'bottom'
                                }
                            }
                        }
                    ]
                };
                
                const categoryChart = new ApexCharts(document.getElementById('categoryChart'), categoryChartOptions);
                categoryChart.render();
            }
            
            // Add Recent Orders Section (for future implementation)
            // Add Recent Activity Section (for future implementation)
        });
        
        // Helper function for showing toast notifications
        function showToast(message, type = 'info') {
            const toastTypes = {
                'success': { icon: 'bx bx-check-circle', color: '#71dd37' },
                'info': { icon: 'bx bx-info-circle', color: '#03c3ec' },
                'warning': { icon: 'bx bx-error', color: '#ffab00' },
                'error': { icon: 'bx bx-x-circle', color: '#ff3e1d' }
            };
            
            const toastInfo = toastTypes[type] || toastTypes.info;
            
            // Check if we have the toast container, if not create it
            let toastContainer = document.querySelector('.toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                document.body.appendChild(toastContainer);
            }
            
            // Create the toast element
            const toastEl = document.createElement('div');
            toastEl.className = 'toast show';
            toastEl.setAttribute('role', 'alert');
            toastEl.setAttribute('aria-live', 'assertive');
            toastEl.setAttribute('aria-atomic', 'true');
            
            // Set the toast content
            toastEl.innerHTML = `
                <div class="toast-header">
                    <i class="${toastInfo.icon} me-2" style="color: ${toastInfo.color};"></i>
                    <strong class="me-auto">WebSaler Notification</strong>
                    <small>Just now</small>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">
                    ${message}
                </div>
            `;
            
            // Add the toast to the container
            toastContainer.appendChild(toastEl);
            
            // Auto-remove the toast after 5 seconds
            setTimeout(() => {
                toastEl.remove();
            }, 5000);
            
            // Add click event to close button
            const closeBtn = toastEl.querySelector('.btn-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', () => {
                    toastEl.remove();
                });
            }
        }
        </script>

        <!-- Recent Orders Section -->
        <div class="row">
            <div class="col-md-12 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recent Orders</h5>
                        <a href="/views/admin/pages/orders/index.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Get recent orders
                                    $recentOrders = [];
                                    try {
                                        $recentOrdersQuery = $pdo->query("
                                            SELECT 
                                                o.order_id,
                                                o.total,
                                                o.status,
                                                o.payment_status,
                                                o.created_at,
                                                CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                                                u.email
                                            FROM 
                                                Orders o
                                            LEFT JOIN 
                                                Users u ON o.user_id = u.user_id
                                            ORDER BY 
                                                o.created_at DESC
                                            LIMIT 5
                                        ");
                                        
                                        if ($recentOrdersQuery) {
                                            $recentOrders = $recentOrdersQuery->fetchAll(PDO::FETCH_ASSOC);
                                        }
                                    } catch (Exception $e) {
                                        // Silently fail
                                    }
                                    
                                    // Map order statuses to badge classes
                                    $statusClasses = [
                                        'pending' => 'warning',
                                        'processing' => 'info',
                                        'shipped' => 'primary',
                                        'delivered' => 'success',
                                        'cancelled' => 'danger',
                                        'refunded' => 'secondary'
                                    ];
                                    
                                    // Map payment statuses to badge classes
                                    $paymentClasses = [
                                        'pending' => 'warning',
                                        'paid' => 'success',
                                        'failed' => 'danger',
                                        'refunded' => 'info'
                                    ];
                                    
                                    // Display orders
                                    foreach ($recentOrders as $order) {
                                        $statusClass = $statusClasses[$order['status']] ?? 'secondary';
                                        $paymentClass = $paymentClasses[$order['payment_status']] ?? 'secondary';
                                        $date = date('d M Y, H:i', strtotime($order['created_at']));
                                        $customerName = $order['customer_name'] ?: 'Guest';
                                        $customerEmail = $order['email'] ?: 'N/A';
                                    ?>
                                    <tr>
                                        <td><strong>#<?php echo $order['order_id']; ?></strong></td>
                                        <td>
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($customerName); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($customerEmail); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo $date; ?></td>
                                        <td><?php echo number_format($order['total'], 0, '.', ','); ?>₫</td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="badge bg-<?php echo $statusClass; ?> mb-1"><?php echo ucfirst($order['status']); ?></span>
                                                <span class="badge bg-label-<?php echo $paymentClass; ?> small"><?php echo ucfirst($order['payment_status']); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button type="button" class="btn btn-sm dropdown-toggle hide-arrow p-0" data-bs-toggle="dropdown">
                                                    <i class="bx bx-dots-vertical-rounded"></i>
                                                </button>
                                                <div class="dropdown-menu">
                                                    <a class="dropdown-item" href="/views/admin/pages/orders/view.php?id=<?php echo $order['order_id']; ?>">
                                                        <i class="bx bx-show me-1"></i> View Details
                                                    </a>
                                                    <a class="dropdown-item" href="/views/admin/pages/orders/update-status.php?id=<?php echo $order['order_id']; ?>">
                                                        <i class="bx bx-edit me-1"></i> Update Status
                                                    </a>
                                                    <a class="dropdown-item" href="/views/admin/pages/orders/invoice.php?id=<?php echo $order['order_id']; ?>" target="_blank">
                                                        <i class="bx bx-printer me-1"></i> Print Invoice
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                    
                                    <?php if (empty($recentOrders)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-3">No recent orders found</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/footer.php'; ?>
    </div>
    <!-- / Content wrapper -->
</div>
<!-- / Layout page -->

<!-- Script để hiển thị thời gian thực -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Hàm cập nhật thời gian thực
    function updateRealTimeClock() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        };
        
        const timeStr = now.toLocaleDateString('vi-VN', options);
        const clockElement = document.getElementById('realTimeClock');
        
        if (clockElement) {
            clockElement.textContent = timeStr;
        }
    }
    
    // Thêm đồng hồ thời gian thực vào header nếu nó tồn tại
    const headerRight = document.querySelector('.content-header .float-end');
    
    if (headerRight) {
        const clockContainer = document.createElement('div');
        clockContainer.className = 'me-3 d-none d-md-block';
        clockContainer.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="bx bx-calendar-event me-1 text-primary"></i>
                <span id="realTimeClock" class="text-muted small">Đang cập nhật...</span>
            </div>
        `;
        
        headerRight.prepend(clockContainer);
        updateRealTimeClock();
        
        // Cập nhật mỗi giây
        setInterval(updateRealTimeClock, 1000);
    }
});
</script>

<!-- Dịch các nhãn và tiêu đề sang tiếng Việt -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Cập nhật các tiêu đề trong các biểu đồ
    if (window.ApexCharts) {
        // Cập nhật biểu đồ bán hàng
        const salesChart = document.querySelector('#salesChart');
        if (salesChart && salesChart.chart) {
            salesChart.chart.updateOptions({
                xaxis: {
                    title: {
                        text: 'Ngày'
                    }
                },
                yaxis: [
                    {
                        title: {
                            text: 'Doanh thu (₫)'
                        }
                    },
                    {
                        title: {
                            text: 'Số đơn hàng'
                        }
                    }
                ],
                tooltip: {
                    y: {
                        formatter: function(y, { seriesIndex }) {
                            if (seriesIndex === 0) {
                                return y === undefined ? 'N/A' : y.toLocaleString('vi-VN') + '₫';
                            } else {
                                return y === undefined ? 'N/A' : y.toFixed(0) + ' đơn';
                            }
                        }
                    }
                }
            });
        }
        
        // Cập nhật biểu đồ danh mục
        const categoryChart = document.querySelector('#categoryChart');
        if (categoryChart && categoryChart.chart) {
            categoryChart.chart.updateOptions({
                plotOptions: {
                    pie: {
                        donut: {
                            labels: {
                                total: {
                                    label: 'Tổng sản phẩm'
                                }
                            }
                        }
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return val + ' sản phẩm';
                        }
                    }
                }
            });
        }
    }
    
    // Cập nhật các nhãn giao diện
    const translations = {
        'Welcome back': 'Chào mừng trở lại',
        'Here\'s what\'s happening with your store today': 'Đây là những gì đang diễn ra với cửa hàng của bạn hôm nay',
        'View Orders': 'Xem đơn hàng',
        'Orders': 'Đơn hàng',
        'Today': 'Hôm nay',
        'Pending': 'Chờ xử lý',
        'Completed': 'Hoàn thành',
        'Revenue': 'Doanh thu',
        'This Week': 'Tuần này',
        'Customers': 'Khách hàng',
        'New this month': 'Mới tháng này',
        'Active': 'Hoạt động',
        'Sales Overview': 'Tổng quan bán hàng',
        'Week': 'Tuần',
        'Month': 'Tháng',
        'Year': 'Năm',
        'Top Products': 'Sản phẩm hàng đầu',
        'View All': 'Xem tất cả',
        'Product': 'Sản phẩm',
        'Stock': 'Tồn kho',
        'Price': 'Giá',
        'Status': 'Trạng thái',
        'No product data available': 'Không có dữ liệu sản phẩm',
        'Category Distribution': 'Phân bố danh mục',
        'System Overview': 'Tổng quan hệ thống',
        'Total Products': 'Tổng sản phẩm',
        'Categories': 'Danh mục',
        'Low Stock Items': 'Sản phẩm sắp hết',
        'Avg. Order Value': 'Giá trị đơn hàng TB',
        'Recent Orders': 'Đơn hàng gần đây',
        'Order ID': 'Mã đơn hàng',
        'Customer': 'Khách hàng',
        'Date': 'Ngày',
        'Amount': 'Số tiền',
        'Action': 'Thao tác',
        'No recent orders found': 'Không tìm thấy đơn hàng gần đây',
        'View Details': 'Xem chi tiết',
        'Update Status': 'Cập nhật trạng thái',
        'Print Invoice': 'In hóa đơn',
        'processing': 'đang xử lý',
        'shipped': 'đã gửi',
        'delivered': 'đã giao',
        'cancelled': 'đã hủy',
        'refunded': 'đã hoàn tiền',
        'paid': 'đã thanh toán',
        'failed': 'thất bại',
        'inactive': 'không hoạt động',
        'out_of_stock': 'hết hàng',
        'Guest': 'Khách vãng lai'
    };
    
    // Hàm thay thế text trong một element
    function translateElement(element) {
        if (element.childNodes.length === 1 && element.childNodes[0].nodeType === 3) {
            const text = element.textContent.trim();
            
            // Kiểm tra xem text có trong danh sách dịch không
            for (const [english, vietnamese] of Object.entries(translations)) {
                if (text.toLowerCase() === english.toLowerCase()) {
                    element.textContent = vietnamese;
                    break;
                }
            }
        }
        
        // Đệ quy cho tất cả các phần tử con
        Array.from(element.children).forEach(child => {
            translateElement(child);
        });
    }
    
    // Bắt đầu dịch từ phần tử gốc
    translateElement(document.body);
    
    // Dịch riêng các trạng thái
    document.querySelectorAll('.badge').forEach(badge => {
        const text = badge.textContent.trim().toLowerCase();
        if (translations[text]) {
            badge.textContent = translations[text].charAt(0).toUpperCase() + translations[text].slice(1);
        }
    });
    
    // Cập nhật tiêu đề trang
    document.title = 'WebSaler - Bảng điều khiển';
});
</script>

<!-- Script thông báo số liệu thay đổi -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mô phỏng thông báo số liệu thay đổi sau 5 giây
    setTimeout(() => {
        showToast('Dữ liệu bảng điều khiển được cập nhật theo thời gian thực', 'info');
    }, 5000);
    
    // Bổ sung thêm hàm thông báo nếu có đơn hàng mới
    // (Đây là mô phỏng - trong thực tế sẽ kết nối với API hoặc WebSocket)
    setTimeout(() => {
        showToast('Có đơn hàng mới vừa được tạo!', 'success');
    }, 15000);
    
    // Mô phỏng thông báo sản phẩm sắp hết hàng
    setTimeout(() => {
        showToast('5 sản phẩm sắp hết hàng cần nhập thêm', 'warning');
    }, 25000);
});

// Ghi đè hàm showToast với phiên bản tiếng Việt
function showToast(message, type = 'info') {
    const toastTypes = {
        'success': { icon: 'bx bx-check-circle', color: '#71dd37', title: 'Thành công' },
        'info': { icon: 'bx bx-info-circle', color: '#03c3ec', title: 'Thông tin' },
        'warning': { icon: 'bx bx-error', color: '#ffab00', title: 'Cảnh báo' },
        'error': { icon: 'bx bx-x-circle', color: '#ff3e1d', title: 'Lỗi' }
    };
    
    const toastInfo = toastTypes[type] || toastTypes.info;
    
    // Kiểm tra container toast, nếu không tồn tại thì tạo mới
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
        document.body.appendChild(toastContainer);
    }
    
    // Tạo element toast
    const toastEl = document.createElement('div');
    toastEl.className = 'toast show';
    toastEl.setAttribute('role', 'alert');
    toastEl.setAttribute('aria-live', 'assertive');
    toastEl.setAttribute('aria-atomic', 'true');
    
    // Thiết lập nội dung toast
    toastEl.innerHTML = `
        <div class="toast-header">
            <i class="${toastInfo.icon} me-2" style="color: ${toastInfo.color};"></i>
            <strong class="me-auto">WebSaler - ${toastInfo.title}</strong>
            <small>Vừa xong</small>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Đóng"></button>
        </div>
        <div class="toast-body">
            ${message}
        </div>
    `;
    
    // Thêm toast vào container
    toastContainer.appendChild(toastEl);
    
    // Tự động xóa toast sau 5 giây
    setTimeout(() => {
        toastEl.remove();
    }, 5000);
    
    // Thêm sự kiện click cho nút đóng
    const closeBtn = toastEl.querySelector('.btn-close');
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            toastEl.remove();
        });
    }
}
</script>