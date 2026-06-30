<?php
/**
 * Dashboard – VFJ Defence Production Management & Monitoring System
 * Vehicle Factory Jabalpur | AVNL | Ministry of Defence
 */

require_once __DIR__ . '/../../includes/auth.php';

$pageTitle  = 'Command Dashboard';
$activePage = 'dashboard';

// Fetch stats
$stats = getDashboardStats();

$db = getDB();

// Fetch recent production updates
$recentOrders = $db->query(
    "SELECT po.order_number, po.quantity, po.status, po.priority, po.expected_completion,
            v.vehicle_name, v.vehicle_code, v.variant,
            d.dept_name,
            e.name AS supervisor_name
     FROM production_orders po
     JOIN vehicles v ON po.vehicle_id = v.id
     LEFT JOIN departments d ON po.department_id = d.id
     LEFT JOIN employees e ON po.supervisor_id = e.id
     ORDER BY po.updated_at DESC LIMIT 5"
)->fetchAll();

// Fetch recent activity
$recentActivity = $db->query(
    "SELECT al.*, u.full_name, r.role_name
     FROM audit_logs al
     LEFT JOIN users u ON al.user_id = u.id
     LEFT JOIN roles r ON u.role_id = r.id
     ORDER BY al.created_at DESC LIMIT 8"
)->fetchAll();

// Fetch low stock alerts
$lowStockAlerts = $db->query(
    "SELECT item_name, item_code, quantity, unit, min_stock, status
     FROM inventory 
     WHERE status = 'Low Stock' OR status = 'Out of Stock' 
     ORDER BY quantity ASC LIMIT 5"
)->fetchAll();

// Fetch machine status overview
$machines = $db->query(
    "SELECT machine_name, machine_code, running_status, efficiency, health_status
     FROM machines 
     ORDER BY efficiency DESC LIMIT 5"
)->fetchAll();

// Simulated historical chart data
$monthlyTrend = [
    ['month' => 'Jan', 'planned' => 15, 'actual' => 14],
    ['month' => 'Feb', 'planned' => 20, 'actual' => 19],
    ['month' => 'Mar', 'planned' => 22, 'actual' => 22],
    ['month' => 'Apr', 'planned' => 18, 'actual' => 17],
    ['month' => 'May', 'planned' => 25, 'actual' => 23],
    ['month' => 'Jun', 'planned' => 30, 'actual' => 28],
];

// Vehicle Category distribution counts
$categoryDist = $db->query(
    "SELECT vc.category_name, COUNT(v.id) as count 
     FROM vehicle_categories vc
     LEFT JOIN vehicles v ON v.category_id = vc.id
     GROUP BY vc.id"
)->fetchAll();

// Quality check counts
$qualityStats = $db->query(
    "SELECT result, COUNT(*) as count FROM vehicle_inspections GROUP BY result"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$passedInspections = $qualityStats['Passed'] ?? 0;
$failedInspections = $qualityStats['Failed'] ?? 0;
$conditionalInspections = $qualityStats['Conditional'] ?? 0;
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
    <style>
        .ticker-item {
            display: inline-block;
            margin-right: 50px;
        }
    </style>
</head>
<body>

<div id="app-wrapper">
    <?php require_once BASE_PATH . '/includes/sidebar.php'; ?>

    <div id="main-content">
        <?php require_once BASE_PATH . '/includes/header.php'; ?>

        <!-- Announcements Banner Ticker -->
        <div class="notice-banner">
            <span style="background:var(--gold);color:#000;font-weight:700;font-size:0.65rem;
                         padding:2px 8px;border-radius:3px;letter-spacing:0.5px;white-space:nowrap;">
                <i class="bi bi-megaphone-fill me-1"></i>NOTICE
            </span>
            <marquee behavior="scroll" direction="left" scrollamount="4" style="font-size:0.8rem;color:#FFF;">
                <span class="ticker-item"><strong>AVNL Review Meeting:</strong> Department heads are to submit production updates by end of week.</span>
                <span class="ticker-item"><strong>New DQAE Inspection Directives:</strong> Effective from 01 Jul 2026 for armored testing limits.</span>
                <span class="ticker-item"><strong>Security Auditing Reminder:</strong> System logs are subject to random MoD audits. Maintain credential secrecy.</span>
            </marquee>
        </div>

        <div class="content-area">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title-block">
                    <h1><i class="bi bi-speedometer2 me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Real-time production, supply chain inventory, and testing status dashboard.</div>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <span class="tag" style="font-size:0.75rem;padding:4px 10px;background:rgba(30,132,73,0.1);border:1px solid var(--success-color);color:var(--success-color);border-radius:12px;">
                        <i class="bi bi-circle-fill me-1" style="font-size:0.55rem;"></i>System Online
                    </span>
                    <button class="btn-govt-outline" onclick="window.location.reload();">
                        <i class="bi bi-arrow-clockwise"></i> Refresh Stats
                    </button>
                    <button class="btn-govt" onclick="window.print()">
                        <i class="bi bi-printer"></i> Print Report
                    </button>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card military-primary">
                    <div>
                        <div class="stat-label">Manufactured Vehicles</div>
                        <div class="stat-val"><?= $stats['total_vehicles'] ?></div>
                    </div>
                    <i class="bi bi-truck-flatbed stat-icon"></i>
                </div>

                <div class="stat-card info">
                    <div>
                        <div class="stat-label">Under Assembly</div>
                        <div class="stat-val"><?= $stats['vehicles_assembly'] ?></div>
                    </div>
                    <i class="bi bi-tools stat-icon"></i>
                </div>

                <div class="stat-card success">
                    <div>
                        <div class="stat-label">Completed Orders</div>
                        <div class="stat-val"><?= $stats['completed_orders'] ?></div>
                    </div>
                    <i class="bi bi-check-circle stat-icon"></i>
                </div>

                <div class="stat-card warning">
                    <div>
                        <div class="stat-label">Pending Orders</div>
                        <div class="stat-val"><?= $stats['pending_orders'] ?></div>
                    </div>
                    <i class="bi bi-hourglass-split stat-icon"></i>
                </div>

                <div class="stat-card danger">
                    <div>
                        <div class="stat-label">Low Stock Alerts</div>
                        <div class="stat-val"><?= $stats['low_stock'] ?></div>
                    </div>
                    <i class="bi bi-exclamation-triangle stat-icon"></i>
                </div>

                <div class="stat-card military-gold">
                    <div>
                        <div class="stat-label">Employees Active</div>
                        <div class="stat-val"><?= $stats['employees_present'] ?></div>
                    </div>
                    <i class="bi bi-people-fill stat-icon"></i>
                </div>

                <div class="stat-card success">
                    <div>
                        <div class="stat-label">Production Efficiency</div>
                        <div class="stat-val"><?= $stats['production_efficiency'] ?>%</div>
                    </div>
                    <i class="bi bi-lightning-charge stat-icon"></i>
                </div>

                <div class="stat-card info">
                    <div>
                        <div class="stat-label">Machine Utilization</div>
                        <div class="stat-val"><?= $stats['machine_utilization'] ?>%</div>
                    </div>
                    <i class="bi bi-cpu stat-icon"></i>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-graph-up text-olive"></i>Monthly Production (Target vs Actual)</span>
                        </div>
                        <div class="dashboard-card-body">
                            <canvas id="monthlyTrendChart" height="220"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-pie-chart text-olive"></i>Vehicle Category Distribution</span>
                        </div>
                        <div class="dashboard-card-body">
                            <canvas id="categoryDistChart" height="220"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-bar-chart text-olive"></i>Machine Efficiency</span>
                        </div>
                        <div class="dashboard-card-body">
                            <canvas id="machineEfficiencyChart" height="220"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-shield-check text-olive"></i>Quality Pass/Fail Ratio</span>
                        </div>
                        <div class="dashboard-card-body">
                            <canvas id="qualityRatioChart" height="220"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tables Row -->
            <div class="row">
                <!-- Recent Orders -->
                <div class="col-xl-8 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-card-list"></i>Recent Production Orders</span>
                            <a href="<?= BASE_URL ?>/modules/production/index.php" class="btn btn-outline-secondary btn-sm" style="font-size:0.72rem;">View All</a>
                        </div>
                        <div class="dashboard-card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size:0.8rem;">
                                    <thead class="table-light text-secondary">
                                        <tr>
                                            <th>Order No.</th>
                                            <th>Vehicle</th>
                                            <th>Department</th>
                                            <th>Quantity</th>
                                            <th>Priority</th>
                                            <th>Target Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recentOrders)): ?>
                                            <tr><td colspan="7" class="text-center py-4">No active production orders found.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($recentOrders as $ord): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($ord['order_number']) ?></strong></td>
                                                    <td><?= htmlspecialchars($ord['vehicle_name']) ?> <span class="text-muted" style="font-size:0.7rem;">(<?= htmlspecialchars($ord['vehicle_code']) ?>)</span></td>
                                                    <td><?= htmlspecialchars($ord['dept_name'] ?? 'Unassigned') ?></td>
                                                    <td><?= htmlspecialchars($ord['quantity']) ?></td>
                                                    <td><?= priorityBadge($ord['priority']) ?></td>
                                                    <td><?= formatDate($ord['expected_completion']) ?></td>
                                                    <td>
                                                        <?php
                                                        $statusMap = [
                                                            'Completed'   => 'badge-completed',
                                                            'In Progress' => 'badge-active',
                                                            'Planning'    => 'badge-onhold',
                                                            'Pending'     => 'badge-secondary',
                                                        ];
                                                        $cls = $statusMap[$ord['status']] ?? 'badge-secondary';
                                                        ?>
                                                        <span class="status-badge <?= $cls ?>"><?= $ord['status'] ?></span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Low Stock & Machine Alerts -->
                <div class="col-xl-4 mb-4">
                    <!-- Low Stock Alerts -->
                    <div class="dashboard-card mb-4">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title text-danger"><i class="bi bi-exclamation-triangle"></i>Low Stock items</span>
                            <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-outline-danger btn-sm" style="font-size:0.72rem;">Replenish</a>
                        </div>
                        <div class="dashboard-card-body p-0">
                            <ul class="list-group list-group-flush" style="font-size:0.78rem;">
                                <?php if (empty($lowStockAlerts)): ?>
                                    <li class="list-group-item text-center py-3">All raw materials stock levels are optimal.</li>
                                <?php else: ?>
                                    <?php foreach ($lowStockAlerts as $item): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?= htmlspecialchars($item['item_name']) ?></strong>
                                                <div class="text-muted" style="font-size:0.68rem;"><?= htmlspecialchars($item['item_code']) ?></div>
                                            </div>
                                            <span class="badge bg-danger rounded-pill"><?= htmlspecialchars($item['quantity']) ?> <?= htmlspecialchars($item['unit']) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Audit Activity Logs -->
                <div class="col-md-12 mb-4">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-shield-check"></i>Security Audit Activity Trail</span>
                            <a href="<?= BASE_URL ?>/admin/audit-logs.php" class="btn btn-outline-secondary btn-sm" style="font-size:0.72rem;">Full Logs</a>
                        </div>
                        <div class="dashboard-card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size:0.8rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Timestamp</th>
                                            <th>Officer</th>
                                            <th>Action</th>
                                            <th>Module</th>
                                            <th>Details</th>
                                            <th>IP Address</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recentActivity)): ?>
                                            <tr><td colspan="6" class="text-center py-3">No activity logs recorded.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($recentActivity as $act): ?>
                                                <tr>
                                                    <td><?= formatDateTime($act['created_at']) ?></td>
                                                    <td><strong><?= htmlspecialchars($act['full_name'] ?? 'System') ?></strong> <span class="text-muted" style="font-size:0.72rem;">(<?= htmlspecialchars($act['role_name'] ?? 'Automated') ?>)</span></td>
                                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($act['action']) ?></span></td>
                                                    <td><?= htmlspecialchars($act['module']) ?></td>
                                                    <td><?= htmlspecialchars($act['description']) ?></td>
                                                    <td><span class="text-muted"><?= htmlspecialchars($act['ip_address']) ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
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
    // Theme Colors
    const armyGreen = '#4B5320';
    const gold = '#D4AF37';
    const steelGray = '#708090';
    const lightGray = '#E8ECF0';

    // 1. Monthly Production Trend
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
                backgroundColor: ['#1E8449', '#C0392B', '#E67E22'],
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
