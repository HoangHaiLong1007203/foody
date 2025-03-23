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
                            if (isset($pdo)) {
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

<div class="col-lg-4 mb-4">
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between">
            <h5 class="mb-0">Category Distribution</h5>
            <div class="dropdown">
                <button class="btn p-0" type="button" id="categoryDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="bx bx-dots-vertical-rounded"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="categoryDropdown">
                    <a class="dropdown-item" href="/views/admin/pages/categories/index.php">View Categories</a>
                    <a class="dropdown-item" href="/views/admin/pages/reports/category-analysis.php">Category Report</a>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div id="categoryChart" style="height: 300px;"></div>
            <?php
            // Get category data for chart
            $categoryData = [];
            try {
                if (isset($pdo)) {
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
                }
            } catch (Exception $e) {
                // Silently fail
            }
            
            // Encode for JavaScript
            $categoryChartJson = json_encode($categoryData);
            ?>
        </div>
    </div>
</div> 