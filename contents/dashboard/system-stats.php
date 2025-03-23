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
                                if (isset($pdo)) {
                                    $totalProductsQuery = $pdo->query("SELECT COUNT(*) FROM Products");
                                    $totalProducts = $totalProductsQuery->fetchColumn();
                                }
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
                                if (isset($pdo)) {
                                    $totalCategoriesQuery = $pdo->query("SELECT COUNT(*) FROM Categories");
                                    $totalCategories = $totalCategoriesQuery->fetchColumn();
                                }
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
                                if (isset($pdo)) {
                                    $lowStockQuery = $pdo->query("SELECT COUNT(*) FROM Products WHERE stock < 10 AND stock > 0");
                                    $lowStockProducts = $lowStockQuery->fetchColumn();
                                }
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
                                if (isset($pdo)) {
                                    $avgQuery = $pdo->query("SELECT AVG(total) FROM Orders WHERE status != 'cancelled'");
                                    $averageOrderValue = $avgQuery->fetchColumn() ?: 0;
                                }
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