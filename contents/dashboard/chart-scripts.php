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
                    data: weeklySalesData.map(item => item.y)
                },
                {
                    name: 'Orders',
                    type: 'column',
                    data: weeklyOrdersData.map(item => item.y)
                }
            ],
            chart: {
                height: 350,
                type: 'line',
                stacked: false,
                toolbar: {
                    show: false
                },
                fontFamily: 'Public Sans, sans-serif'
            },
            stroke: {
                width: [3, 0],
                curve: 'smooth'
            },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: '40%'
                }
            },
            colors: ['#696cff', '#03c3ec'],
            fill: {
                opacity: [1, 0.7],
                gradient: {
                    inverseColors: false,
                    shade: 'light',
                    type: 'vertical',
                    opacityFrom: 0.85,
                    opacityTo: 0.55,
                    stops: [0, 100, 100, 100]
                }
            },
            labels: weeklySalesData.map(item => item.x),
            markers: {
                size: 4
            },
            xaxis: {
                type: 'category',
                tickPlacement: 'on',
                labels: {
                    style: {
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
                    min: 0,
                    labels: {
                        formatter: function(val) {
                            return val.toLocaleString('vi-VN') + '₫';
                        },
                        style: {
                            fontSize: '12px'
                        }
                    }
                },
                {
                    opposite: true,
                    title: {
                        text: 'Orders',
                        style: {
                            fontSize: '12px'
                        }
                    },
                    min: 0,
                    labels: {
                        style: {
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
                            return y.toLocaleString('vi-VN') + '₫';
                        }
                        return y;
                    }
                }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right'
            }
        };
        
        const salesChart = new ApexCharts(document.getElementById('salesChart'), salesChartOptions);
        salesChart.render();
        
        // Handle period change
        document.querySelectorAll('input[name="salesPeriod"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // In a real app, you would fetch new data here
                // For simplicity, we'll just show a notification
                if (this.id === 'salesPeriodWeek') {
                    // Already showing weekly data
                } else if (this.id === 'salesPeriodMonth') {
                    showToast('Would load monthly data in a real implementation');
                } else if (this.id === 'salesPeriodYear') {
                    showToast('Would load yearly data in a real implementation');
                }
            });
        });
    }
    
    // Category Chart
    const categoryData = <?php echo $categoryChartJson ?: '[]'; ?>;
    
    if (document.getElementById('categoryChart') && categoryData.length > 0) {
        const categoryChartOptions = {
            series: categoryData.map(item => item.value),
            chart: {
                height: 300,
                type: 'donut',
                fontFamily: 'Public Sans, sans-serif'
            },
            labels: categoryData.map(item => item.label),
            colors: ['#696cff', '#03c3ec', '#71dd37', '#ff3e1d', '#fd7e14', '#ffab00', '#007bff', '#6f42c1', '#e83e8c', '#20c997'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%',
                        labels: {
                            show: true,
                            name: {
                                show: true,
                                fontSize: '0.9rem',
                                fontWeight: 600
                            },
                            value: {
                                show: true,
                                fontSize: '1.2rem',
                                fontWeight: 400,
                                formatter: function(val) {
                                    return val;
                                }
                            },
                            total: {
                                show: true,
                                label: 'Total',
                                formatter: function(w) {
                                    return w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                }
                            }
                        }
                    }
                }
            },
            dataLabels: {
                enabled: false
            },
            responsive: [
                {
                    breakpoint: 576,
                    options: {
                        chart: {
                            height: 260
                        },
                        legend: {
                            position: 'bottom',
                            itemMargin: {
                                horizontal: 5,
                                vertical: 6
                            }
                        }
                    }
                }
            ],
            legend: {
                position: 'bottom',
                itemMargin: {
                    horizontal: 5,
                    vertical: 5
                }
            }
        };
        
        const categoryChart = new ApexCharts(document.getElementById('categoryChart'), categoryChartOptions);
        categoryChart.render();
    }
    
    // Helper function for showing toast notifications
    function showToast(message) {
        Swal.fire({
            text: message,
            icon: 'info',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    }
    
    // Order printing function
    window.printOrder = function(orderId) {
        window.open('/views/admin/pages/orders/print.php?id=' + orderId, '_blank');
    };
});
</script> 