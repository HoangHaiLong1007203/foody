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
                <div class="dropdown">
                    <button class="btn p-0" type="button" id="orderStatsDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="bx bx-dots-vertical-rounded"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end" aria-labelledby="orderStatsDropdown">
                        <a class="dropdown-item" href="/views/admin/pages/orders/index.php">View All</a>
                        <a class="dropdown-item" href="/views/admin/pages/reports/orders.php">Detailed Report</a>
                    </div>
                </div>
            </div>
            <?php
            // Get order statistics
            $totalOrders = 0;
            $todayOrders = 0;
            $pendingOrders = 0;
            try {
                if (isset($pdo)) {
                    // Total orders
                    $totalOrdersQuery = $pdo->query("SELECT COUNT(*) FROM Orders");
                    $totalOrders = $totalOrdersQuery->fetchColumn();
                    
                    // Today's orders
                    $todayOrdersQuery = $pdo->query("SELECT COUNT(*) FROM Orders WHERE DATE(created_at) = CURDATE()");
                    $todayOrders = $todayOrdersQuery->fetchColumn();
                    
                    // Pending orders
                    $pendingOrdersQuery = $pdo->query("SELECT COUNT(*) FROM Orders WHERE status = 'pending'");
                    $pendingOrders = $pendingOrdersQuery->fetchColumn();
                }
            } catch (Exception $e) {
                // Silently fail
            }
            
            // Calculate growth rate (dummy data, replace with actual calculation)
            $growthRate = 24;
            $growthClass = $growthRate >= 0 ? 'text-success' : 'text-danger';
            $growthIcon = $growthRate >= 0 ? 'bx-trending-up' : 'bx-trending-down';
            ?>
            <h2 class="mb-1"><?php echo number_format($totalOrders); ?></h2>
            <div class="d-flex align-items-center gap-1">
                <div class="<?php echo $growthClass; ?>">
                    <i class="bx <?php echo $growthIcon; ?> me-1"></i>
                    <span><?php echo abs($growthRate); ?>%</span>
                </div>
                <span class="text-muted">vs last month</span>
            </div>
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
                <div class="dropdown">
                    <button class="btn p-0" type="button" id="revenueStatsDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="bx bx-dots-vertical-rounded"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end" aria-labelledby="revenueStatsDropdown">
                        <a class="dropdown-item" href="/views/admin/pages/reports/sales.php">View Details</a>
                        <a class="dropdown-item" href="/views/admin/pages/reports/revenue.php">Revenue Report</a>
                    </div>
                </div>
            </div>
            <?php
            // Get revenue statistics
            $totalRevenue = 0;
            $todayRevenue = 0;
            $weeklyRevenue = 0;
            try {
                if (isset($pdo)) {
                    // Total revenue
                    $totalRevenueQuery = $pdo->query("SELECT SUM(total) FROM Orders WHERE payment_status = 'paid'");
                    $totalRevenue = $totalRevenueQuery->fetchColumn() ?: 0;
                    
                    // Today's revenue
                    $todayRevenueQuery = $pdo->query("SELECT SUM(total) FROM Orders WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'");
                    $todayRevenue = $todayRevenueQuery->fetchColumn() ?: 0;
                    
                    // Weekly revenue
                    $weeklyRevenueQuery = $pdo->query("SELECT SUM(total) FROM Orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND payment_status = 'paid'");
                    $weeklyRevenue = $weeklyRevenueQuery->fetchColumn() ?: 0;
                }
            } catch (Exception $e) {
                // Silently fail
            }
            
            // Calculate growth rate (dummy data, replace with actual calculation)
            $revenueGrowth = 18;
            $revenueGrowthClass = $revenueGrowth >= 0 ? 'text-success' : 'text-danger';
            $revenueGrowthIcon = $revenueGrowth >= 0 ? 'bx-trending-up' : 'bx-trending-down';
            ?>
            <h2 class="mb-1"><?php echo number_format($totalRevenue, 0, '.', ','); ?>₫</h2>
            <div class="d-flex align-items-center gap-1">
                <div class="<?php echo $revenueGrowthClass; ?>">
                    <i class="bx <?php echo $revenueGrowthIcon; ?> me-1"></i>
                    <span><?php echo abs($revenueGrowth); ?>%</span>
                </div>
                <span class="text-muted">vs last month</span>
            </div>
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
                <div class="dropdown">
                    <button class="btn p-0" type="button" id="customerStatsDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="bx bx-dots-vertical-rounded"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end" aria-labelledby="customerStatsDropdown">
                        <a class="dropdown-item" href="/views/admin/pages/customers/index.php">View All</a>
                        <a class="dropdown-item" href="/views/admin/pages/reports/customers.php">Customer Report</a>
                    </div>
                </div>
            </div>
            <?php
            // Get customer statistics
            $totalCustomers = 0;
            $newCustomers = 0;
            $activeCustomers = 0;
            try {
                if (isset($pdo)) {
                    // Total customers
                    $totalCustomersQuery = $pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'customer'");
                    $totalCustomers = $totalCustomersQuery->fetchColumn();
                    
                    // New customers this month
                    $newCustomersQuery = $pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'customer' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
                    $newCustomers = $newCustomersQuery->fetchColumn();
                    
                    // Active customers (with orders in last 30 days)
                    $activeCustomersQuery = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM Orders WHERE created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY) AND user_id IS NOT NULL");
                    $activeCustomers = $activeCustomersQuery->fetchColumn();
                }
            } catch (Exception $e) {
                // Silently fail
            }
            
            // Calculate growth rate (dummy data, replace with actual calculation)
            $customerGrowth = 12;
            $customerGrowthClass = $customerGrowth >= 0 ? 'text-success' : 'text-danger';
            $customerGrowthIcon = $customerGrowth >= 0 ? 'bx-trending-up' : 'bx-trending-down';
            ?>
            <h2 class="mb-1"><?php echo number_format($totalCustomers); ?></h2>
            <div class="d-flex align-items-center gap-1">
                <div class="<?php echo $customerGrowthClass; ?>">
                    <i class="bx <?php echo $customerGrowthIcon; ?> me-1"></i>
                    <span><?php echo abs($customerGrowth); ?>%</span>
                </div>
                <span class="text-muted">vs last month</span>
            </div>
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