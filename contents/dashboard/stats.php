<div class="col-lg-8 mb-4 order-0">
    <div class="card h-100">
        <div class="d-flex align-items-end row">
            <div class="col-sm-7">
                <div class="card-body">
                    <?php
                    // Get site name from database
                    $siteName = "WebSaler";
                    try {
                        if (isset($pdo)) {
                            $siteNameQuery = $pdo->query("SELECT setting_value FROM Site_Settings WHERE setting_key = 'site_name'");
                            if ($siteNameQuery && $row = $siteNameQuery->fetch(PDO::FETCH_ASSOC)) {
                                $siteName = $row['setting_value'];
                            }
                        }
                    } catch (Exception $e) {
                        // Silently fail
                    }
                    
                    // Get admin name
                    $adminName = "Admin";
                    if (isset($_SESSION['admin_user_first_name'])) {
                        $adminName = $_SESSION['admin_user_first_name'];
                    }
                    ?>
                    <h5 class="card-title text-primary">Welcome back, <?php echo htmlspecialchars($adminName); ?>! 🎉</h5>
                    <p class="mb-4">Your <?php echo htmlspecialchars($siteName); ?> performance summary. You have <span class="fw-bold text-success">68% growth</span> this month.</p>
                    
                    <a href="/views/admin/pages/orders/index.php" class="btn btn-sm btn-primary">View Orders</a>
                    <a href="/views/admin/pages/reports/index.php" class="btn btn-sm btn-outline-primary ms-1">View Reports</a>
                </div>
            </div>
            <div class="col-sm-5 text-center text-sm-left">
                <div class="card-body pb-0 px-0 px-md-4">
                    <img src="/assets/admin/img/illustrations/man-with-laptop-light.png" 
                         height="140" 
                         alt="Admin Dashboard" 
                         data-app-dark-img="illustrations/man-with-laptop-dark.png" 
                         data-app-light-img="illustrations/man-with-laptop-light.png">
                </div>
            </div>
        </div>
    </div>
</div>