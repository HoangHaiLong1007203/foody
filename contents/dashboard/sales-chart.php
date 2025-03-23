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
            <?php
            // Get sales data for the chart
            $weeklySalesData = [];
            $weeklyOrdersData = [];
            try {
                if (isset($pdo)) {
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
                }
            } catch (Exception $e) {
                // Silently fail
            }
            
            // Encode for JavaScript use
            $weeklySalesJson = json_encode($weeklySalesData);
            $weeklyOrdersJson = json_encode($weeklyOrdersData);
            ?>
        </div>
    </div>
</div> 