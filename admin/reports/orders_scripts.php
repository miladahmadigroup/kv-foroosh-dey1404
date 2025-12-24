<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// نمودار وضعیت سفارش‌ها
<?php if (!empty($stats['by_status'])): ?>
const statusCtx = document.getElementById('statusChart').getContext('2d');
const statusChart = new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: [
            <?php foreach ($stats['by_status'] as $stat): ?>
                '<?php echo Order::translateStatus($stat['status']); ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            data: [
                <?php foreach ($stats['by_status'] as $stat): ?>
                    <?php echo $stat['order_count']; ?>,
                <?php endforeach; ?>
            ],
            backgroundColor: [
                '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6c757d'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
<?php endif; ?>

// نمودار نوع مشتری
<?php if (!empty($stats['by_customer_type'])): ?>
const customerTypeCtx = document.getElementById('customerTypeChart').getContext('2d');
const customerTypeChart = new Chart(customerTypeCtx, {
    type: 'pie',
    data: {
        labels: [
            <?php foreach ($stats['by_customer_type'] as $stat): ?>
                '<?php echo translate_customer_type($stat['customer_type']); ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            data: [
                <?php foreach ($stats['by_customer_type'] as $stat): ?>
                    <?php echo $stat['total_amount']; ?>,
                <?php endforeach; ?>
            ],
            backgroundColor: [
                '#007bff', '#28a745', '#ffc107', '#dc3545'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
<?php endif; ?>

// نمودار روند روزانه
<?php if (!empty($stats['daily'])): ?>
const dailyCtx = document.getElementById('dailyTrendChart').getContext('2d');
const dailyChart = new Chart(dailyCtx, {
    type: 'line',
    data: {
        labels: [
            <?php foreach ($stats['daily'] as $stat): ?>
                '<?php echo date('m/d', strtotime($stat['order_date'])); ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            label: 'تعداد سفارش‌ها',
            data: [
                <?php foreach ($stats['daily'] as $stat): ?>
                    <?php echo $stat['order_count']; ?>,
                <?php endforeach; ?>
            ],
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            tension: 0.4
        }, {
            label: 'مبلغ (میلیون ریال)',
            data: [
                <?php foreach ($stats['daily'] as $stat): ?>
                    <?php echo round($stat['total_amount'] / 1000000, 2); ?>,
                <?php endforeach; ?>
            ],
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            yAxisID: 'y1',
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                type: 'linear',
                display: true,
                position: 'left',
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                grid: {
                    drawOnChartArea: false,
                },
            }
        },
        plugins: {
            legend: {
                position: 'top'
            }
        }
    }
});
<?php endif; ?>

// تنظیمات چاپ
window.addEventListener('beforeprint', function() {
    document.querySelectorAll('.btn-toolbar, .card-header').forEach(el => {
        el.style.display = 'none';
    });
});

window.addEventListener('afterprint', function() {
    document.querySelectorAll('.btn-toolbar, .card-header').forEach(el => {
        el.style.display = '';
    });
});
</script>