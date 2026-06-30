<?php
/**
 * Analytics Module – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();

$pageTitle  = 'Analytics Dashboard';
$activePage = 'analytics';

// 1. Vehicle Category distribution
$categoryDist = $db->query(
    "SELECT vc.category_name, COUNT(v.id) as count 
     FROM vehicle_categories vc
     LEFT JOIN vehicles v ON v.category_id = vc.id
     GROUP BY vc.id"
)->fetchAll();

// 2. Machine Operating Efficiencies
$machines = $db->query(
    "SELECT machine_code, efficiency, health_status FROM machines ORDER BY machine_code ASC"
)->fetchAll();

// 3. Quality Control Inspect trials passed vs failed ratio
$qualityStats = $db->query(
    "SELECT result, COUNT(*) as count FROM vehicle_inspections GROUP BY result"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$passedInspections = $qualityStats['Passed'] ?? 0;
$failedInspections = $qualityStats['Failed'] ?? 0;
$conditionalInspections = $qualityStats['Conditional'] ?? 0;

// 4. Stock items level vs safety minimum levels
$inventoryItems = $db->query(
    "SELECT item_name, quantity, min_stock FROM inventory ORDER BY quantity ASC LIMIT 8"
)->fetchAll();

// 5. Shift attendance status (Today)
$attendanceStats = $db->query(
    "SELECT status, COUNT(*) as count FROM attendance WHERE date = CURDATE() GROUP BY status"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$attPresent = $attendanceStats['Present'] ?? 0;
$attAbsent  = $attendanceStats['Absent'] ?? 0;
$attLeave   = $attendanceStats['Leave'] ?? 0;

// 6. Target vs Actual monthly compilation (simulated database tracking)
$monthlyTrend = [
    ['month' => 'Jan', 'planned' => 15, 'actual' => 14],
    ['month' => 'Feb', 'planned' => 20, 'actual' => 19],
    ['month' => 'Mar', 'planned' => 22, 'actual' => 22],
    ['month' => 'Apr', 'planned' => 18, 'actual' => 17],
    ['month' => 'May', 'planned' => 25, 'actual' => 23],
    ['month' => 'Jun', 'planned' => 30, 'actual' => 28],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> – VFJ DPMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<div id="app-wrapper">
    <?php require_once BASE_PATH . '/includes/sidebar.php'; ?>

    <div id="main-content">
        <?php require_once BASE_PATH . '/includes/header.php'; ?>

        <div class="content-area">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title-block">
                    <h1><i class="bi bi-bar-chart-steps me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Detailed graphical representation of production, machinery, quality, and supply operations.</div>
                </div>
            </div>

            <!-- Analytics Charts Grid -->
            <div class="row">
                <!-- 1. Target Achievement Trend -->
                <div class="col-lg-8 mb-4">
                    <div class="dashboard-card h-100">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-graph-up"></i>Plan vs Actual Production Target Achievement</span>
                        </div>
                        <div class="dashboard-card-body">
                            <canvas id="monthlyTrendChart" height="280"></canvas>
                        </div>
                    </div>
                </div>

                <!-- 2. Vehicle Category Distribution -->
                <div class="col-lg-4 mb-4">
                    <div class="dashboard-card h-100">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-pie-chart-fill"></i>Vehicle Category Share</span>
                        </div>
                        <div class="dashboard-card-body">
                            <canvas id="categoryDistChart" height="280"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- 3. Machine Efficiencies -->
                <div class="col-lg-6 mb-4">
                    <div class="dashboard-card h-100">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-cpu"></i>Shop Floor Machine Operating Efficiency</span>
                        </div>
                        <div class="dashboard-card-body">
                            <canvas id="machineEfficiencyChart" height="250"></canvas>
                        </div>
                    </div>
                </div>

                <!-- 4. Quality Control trials -->
                <div class="col-lg-6 mb-4">
                    <div class="dashboard-card h-100">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-shield-check"></i>DQAE Inspections Success Ratio</span>
                        </div>
                        <div class="dashboard-card-body">
                            <canvas id="qualityRatioChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- 5. Material Safety Thresholds -->
                <div class="col-lg-8 mb-4">
                    <div class="dashboard-card h-100">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-boxes"></i>Material Stock level vs Safety Limit</span>
                        </div>
                        <div class="dashboard-card-body">
                            <canvas id="stockSafetyChart" height="250"></canvas>
                        </div>
                    </div>
                </div>

                <!-- 6. Attendance roll -->
                <div class="col-lg-4 mb-4">
                    <div class="dashboard-card h-100">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-people-fill"></i>Today Attendance Roll Share</span>
                        </div>
                        <div class="dashboard-card-body">
                            <canvas id="attendanceChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php require_once BASE_PATH . '/includes/footer.php'; ?>
    </div>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Theme colors
    const armyGreen = '#4B5320';
    const gold = '#D4AF37';
    const steelGray = '#708090';
    const dangerColor = '#C0392B';
    const successColor = '#1E8449';
    const warningColor = '#E67E22';

    // 1. Monthly Production Target Achievement
    const ctxTrend = document.getElementById('monthlyTrendChart').getContext('2d');
    new Chart(ctxTrend, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($monthlyTrend, 'month')) ?>,
            datasets: [
                {
                    label: 'Target Planned',
                    data: <?= json_encode(array_column($monthlyTrend, 'planned')) ?>,
                    borderColor: steelGray,
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    tension: 0.1
                },
                {
                    label: 'Actual Completed',
                    data: <?= json_encode(array_column($monthlyTrend, 'actual')) ?>,
                    borderColor: armyGreen,
                    backgroundColor: 'rgba(75, 83, 32, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // 2. Category Distribution
    const ctxCat = document.getElementById('categoryDistChart').getContext('2d');
    new Chart(ctxCat, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($categoryDist, 'category_name')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($categoryDist, 'count')) ?>,
                backgroundColor: [armyGreen, '#556B2F', gold, steelGray, '#2C3539'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // 3. Machine Efficiency Bar Chart
    const ctxMach = document.getElementById('machineEfficiencyChart').getContext('2d');
    new Chart(ctxMach, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($machines, 'machine_code')) ?>,
            datasets: [{
                label: 'Operating Efficiency %',
                data: <?= json_encode(array_column($machines, 'efficiency')) ?>,
                backgroundColor: [armyGreen, '#556B2F', '#E67E22', '#C0392B'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { min: 0, max: 100 }
            }
        }
    });

    // 4. Quality Inspections Ratio
    const ctxQual = document.getElementById('qualityRatioChart').getContext('2d');
    new Chart(ctxQual, {
        type: 'pie',
        data: {
            labels: ['Passed', 'Failed', 'Conditional'],
            datasets: [{
                data: [<?= $passedInspections ?>, <?= $failedInspections ?>, <?= $conditionalInspections ?>],
                backgroundColor: [successColor, dangerColor, warningColor],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // 5. Stock Level vs Safety Limit (Multi-Bar)
    const ctxStock = document.getElementById('stockSafetyChart').getContext('2d');
    new Chart(ctxStock, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($inventoryItems, 'item_name')) ?>,
            datasets: [
                {
                    label: 'Current Stock level',
                    data: <?= json_encode(array_column($inventoryItems, 'quantity')) ?>,
                    backgroundColor: armyGreen,
                    borderWidth: 1
                },
                {
                    label: 'Min Safety stock limit',
                    data: <?= json_encode(array_column($inventoryItems, 'min_stock')) ?>,
                    backgroundColor: dangerColor,
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // 6. Today Attendance Roll
    const ctxAtt = document.getElementById('attendanceChart').getContext('2d');
    new Chart(ctxAtt, {
        type: 'pie',
        data: {
            labels: ['Present', 'Absent', 'Leave'],
            datasets: [{
                data: [<?= $attPresent ?>, <?= $attAbsent ?>, <?= $attLeave ?>],
                backgroundColor: [successColor, dangerColor, warningColor],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
});
</script>
</body>
</html>
