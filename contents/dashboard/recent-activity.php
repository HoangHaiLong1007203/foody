<div class="col-lg-8 mb-4">
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Recent Orders</h5>
            <a href="/views/admin/pages/orders/index.php" class="btn btn-sm btn-primary">View All</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Get recent orders
                        $recentOrders = [];
                        try {
                            if (isset($pdo)) {
                                $recentOrdersQuery = $pdo->query("
                                    SELECT 
                                        o.order_id,
                                        o.order_code,
                                        o.total,
                                        o.created_at,
                                        o.status,
                                        o.payment_status,
                                        CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                                        u.email as customer_email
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
                            }
                        } catch (Exception $e) {
                            // Silently fail
                        }
                        
                        // Display orders
                        foreach ($recentOrders as $order) {
                            $statusClass = 'primary';
                            if ($order['status'] == 'pending') {
                                $statusClass = 'warning';
                            } elseif ($order['status'] == 'completed') {
                                $statusClass = 'success';
                            } elseif ($order['status'] == 'cancelled') {
                                $statusClass = 'danger';
                            } elseif ($order['status'] == 'processing') {
                                $statusClass = 'info';
                            } elseif ($order['status'] == 'shipping') {
                                $statusClass = 'primary';
                            }
                            
                            $paymentClass = 'secondary';
                            if ($order['payment_status'] == 'paid') {
                                $paymentClass = 'success';
                            } elseif ($order['payment_status'] == 'pending') {
                                $paymentClass = 'warning';
                            } elseif ($order['payment_status'] == 'failed') {
                                $paymentClass = 'danger';
                            }
                            
                            $date = date('d M Y', strtotime($order['created_at']));
                            $customer = $order['customer_name'] ?: 'Guest';
                        ?>
                        <tr>
                            <td><a href="/views/admin/pages/orders/view.php?id=<?php echo $order['order_id']; ?>" class="fw-semibold">#<?php echo $order['order_code']; ?></a></td>
                            <td><?php echo htmlspecialchars($customer); ?></td>
                            <td><?php echo $date; ?></td>
                            <td><?php echo number_format($order['total'], 0, '.', ','); ?>₫</td>
                            <td>
                                <span class="badge bg-<?php echo $statusClass; ?>"><?php echo ucfirst($order['status']); ?></span>
                                <?php if ($order['payment_status'] != 'paid'): ?>
                                <span class="badge bg-<?php echo $paymentClass; ?> badge-sm ms-1"><?php echo ucfirst($order['payment_status']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                        <i class="bx bx-dots-vertical-rounded"></i>
                                    </button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="/views/admin/pages/orders/view.php?id=<?php echo $order['order_id']; ?>">
                                            <i class="bx bx-show-alt me-1"></i> View Details
                                        </a>
                                        <a class="dropdown-item" href="/views/admin/pages/orders/edit.php?id=<?php echo $order['order_id']; ?>">
                                            <i class="bx bx-edit-alt me-1"></i> Update Status
                                        </a>
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="printOrder(<?php echo $order['order_id']; ?>)">
                                            <i class="bx bx-printer me-1"></i> Print Invoice
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php } ?>
                        
                        <?php if (empty($recentOrders)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-3">No orders available</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="col-lg-4 mb-4">
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Recent Activity</h5>
            <a href="/views/admin/pages/logs/index.php" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="card-body p-0">
            <div class="timeline-container">
                <?php
                // Get recent activities (combine order history, user logins, etc)
                $recentActivities = [];
                try {
                    if (isset($pdo)) {
                        // Get order status changes
                        $orderStatusQuery = $pdo->query("
                            SELECT 
                                oh.history_id as id,
                                oh.created_at,
                                CONCAT('Order #', o.order_code, ' status changed to ', oh.status) as activity,
                                CONCAT(u.first_name, ' ', u.last_name) as user_name,
                                'order' as type,
                                o.order_id as related_id
                            FROM 
                                Order_History oh
                            JOIN 
                                Orders o ON oh.order_id = o.order_id
                            LEFT JOIN 
                                Users u ON oh.user_id = u.user_id
                            ORDER BY 
                                oh.created_at DESC
                            LIMIT 5
                        ");
                        
                        if ($orderStatusQuery) {
                            while ($row = $orderStatusQuery->fetch(PDO::FETCH_ASSOC)) {
                                $recentActivities[] = $row;
                            }
                        }
                        
                        // Get recent logins
                        $loginQuery = $pdo->query("
                            SELECT 
                                attempt_id as id,
                                attempted_at as created_at,
                                CONCAT('Login attempt by ', username) as activity,
                                username as user_name,
                                'login' as type,
                                NULL as related_id
                            FROM 
                                Login_Attempts
                            ORDER BY 
                                attempted_at DESC
                            LIMIT 3
                        ");
                        
                        if ($loginQuery) {
                            while ($row = $loginQuery->fetch(PDO::FETCH_ASSOC)) {
                                $recentActivities[] = $row;
                            }
                        }
                        
                        // Sort by date
                        usort($recentActivities, function($a, $b) {
                            return strtotime($b['created_at']) - strtotime($a['created_at']);
                        });
                        
                        // Limit to 5 most recent
                        $recentActivities = array_slice($recentActivities, 0, 5);
                    }
                } catch (Exception $e) {
                    // Silently fail
                }
                
                // Display activities
                foreach ($recentActivities as $index => $activity) {
                    $iconClass = 'bx-package text-primary';
                    if ($activity['type'] == 'login') {
                        $iconClass = 'bx-log-in-circle text-success';
                    }
                    
                    $timeAgo = time_elapsed_string($activity['created_at']);
                    $userName = $activity['user_name'] ?: 'System';
                ?>
                <div class="timeline-item pb-3">
                    <div class="timeline-icon">
                        <i class="bx <?php echo $iconClass; ?>"></i>
                    </div>
                    <div class="timeline-content">
                        <h6 class="mb-0"><?php echo htmlspecialchars($activity['activity']); ?></h6>
                        <p class="text-muted mb-0 small">
                            <?php echo htmlspecialchars($userName); ?> • <?php echo $timeAgo; ?>
                        </p>
                    </div>
                </div>
                <?php } ?>
                
                <?php if (empty($recentActivities)): ?>
                <div class="p-3 text-center">
                    <p class="text-muted mb-0">No recent activities</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Helper function to convert timestamp to "time ago" format
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>