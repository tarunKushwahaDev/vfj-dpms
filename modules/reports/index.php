<?php
/**
 * Reports Module – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();

$reportType = sanitize($_GET['report_type'] ?? '');
$startDate  = sanitize($_GET['start_date'] ?? date('Y-m-01'));
$endDate    = sanitize($_GET['end_date'] ?? date('Y-m-d'));

$reportData = [];
$reportHeaders = [];

if ($reportType) {
    requirePermission('view_reports');
    
    // Log report generation in audit logs
    logAudit('GENERATE_REPORT', 'Reports', null, "Generated report: $reportType from $startDate to $endDate");

    if ($reportType === 'production') {
        $reportHeaders = ['Order No.', 'Vehicle Code', 'Vehicle Name', 'Shop Floor', 'Quantity', 'Priority', 'Start Date', 'Target Completion', 'Status'];
        $stmt = $db->prepare(
            "SELECT po.order_number, v.vehicle_code, v.vehicle_name, d.dept_name, po.quantity, po.priority, po.start_date, po.expected_completion, po.status
             FROM production_orders po
             JOIN vehicles v ON po.vehicle_id = v.id
             LEFT JOIN departments d ON po.department_id = d.id
             WHERE po.start_date BETWEEN ? AND ?
             ORDER BY po.start_date DESC"
        );
        $stmt->execute([$startDate, $endDate]);
        $reportData = $stmt->fetchAll(PDO::FETCH_NUM);

    } elseif ($reportType === 'inventory') {
        $reportHeaders = ['Item Code', 'Item Name', 'Category', 'Stock Balance', 'Min Threshold', 'Max Threshold', 'Bin Location', 'Status'];
        $stmt = $db->prepare(
            "SELECT item_code, item_name, category, quantity, min_stock, max_stock, bin_location, status
             FROM inventory
             ORDER BY status DESC, quantity ASC"
        );
        $stmt->execute();
        $reportData = $stmt->fetchAll(PDO::FETCH_NUM);

    } elseif ($reportType === 'quality') {
        $reportHeaders = ['Inspection Date', 'Vehicle Code', 'Vehicle Name', 'Inspector Officer', 'Defects Found', 'Action Taken', 'QC Status', 'Approval'];
        $stmt = $db->prepare(
            "SELECT vi.inspection_date, v.vehicle_code, v.vehicle_name, e.name AS inspector, vi.defects, vi.corrective_action, vi.result, vi.approval_status
             FROM vehicle_inspections vi
             JOIN vehicles v ON vi.vehicle_id = v.id
             LEFT JOIN employees e ON vi.inspector_id = e.id
             WHERE vi.inspection_date BETWEEN ? AND ?
             ORDER BY vi.inspection_date DESC"
        );
        $stmt->execute([$startDate, $endDate]);
        $reportData = $stmt->fetchAll(PDO::FETCH_NUM);

    } elseif ($reportType === 'delayed') {
        $reportHeaders = ['Order No.', 'Vehicle Code', 'Vehicle Name', 'Assigned Shop', 'Quantity', 'Expected Date', 'Status'];
        $stmt = $db->prepare(
            "SELECT po.order_number, v.vehicle_code, v.vehicle_name, d.dept_name, po.quantity, po.expected_completion, po.status
             FROM production_orders po
             JOIN vehicles v ON po.vehicle_id = v.id
             LEFT JOIN departments d ON po.department_id = d.id
             WHERE po.status != 'Completed' AND po.expected_completion < CURDATE()
             ORDER BY po.expected_completion ASC"
        );
        $stmt->execute();
        $reportData = $stmt->fetchAll(PDO::FETCH_NUM);

    } elseif ($reportType === 'rejected') {
        $reportHeaders = ['Vehicle Code', 'Vehicle Name', 'Chassis Number', 'Engine Number', 'Assigned Supervisor', 'Current Stage', 'Status'];
        $stmt = $db->prepare(
            "SELECT v.vehicle_code, v.vehicle_name, v.chassis_number, v.engine_number, e.name AS supervisor, v.current_stage, v.status
             FROM vehicles v
             LEFT JOIN employees e ON v.assigned_supervisor_id = e.id
             WHERE v.status = 'Rejected'
             ORDER BY v.updated_at DESC"
        );
        $stmt->execute();
        $reportData = $stmt->fetchAll(PDO::FETCH_NUM);
    }
}

// Handle dynamic CSV export request
if (isset($_GET['download']) && $_GET['download'] === 'csv' && !empty($reportData)) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=VFJ_Report_' . $reportType . '_' . date('Ymd_His') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, $reportHeaders);
    foreach ($reportData as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

$pageTitle  = 'MIS Reports';
$activePage = 'reports';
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
            <div class="page-header d-print-none">
                <div class="page-title-block">
                    <h1><i class="bi bi-file-earmark-bar-graph-fill me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Compile daily, monthly, inventory, and quality trials reports.</div>
                </div>
            </div>

            <!-- Parameters Card -->
            <div class="dashboard-card d-print-none mb-4">
                <div class="dashboard-card-header">
                    <span class="dashboard-card-title"><i class="bi bi-sliders"></i>Report Parameters</span>
                </div>
                <div class="dashboard-card-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Report Template *</label>
                            <select name="report_type" class="form-select form-select-sm" required>
                                <option value="">-- Choose Report Type --</option>
                                <option value="production" <?= ($reportType === 'production') ? 'selected' : '' ?>>Production Order Report</option>
                                <option value="inventory" <?= ($reportType === 'inventory') ? 'selected' : '' ?>>Inventory Stock Status</option>
                                <option value="quality" <?= ($reportType === 'quality') ? 'selected' : '' ?>>Quality Control Trials</option>
                                <option value="delayed" <?= ($reportType === 'delayed') ? 'selected' : '' ?>>Delayed Production Orders</option>
                                <option value="rejected" <?= ($reportType === 'rejected') ? 'selected' : '' ?>>Rejected Vehicles Log</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Start Date</label>
                            <input type="date" name="start_date" class="form-control form-control-sm" value="<?= $startDate ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">End Date</label>
                            <input type="date" name="end_date" class="form-control form-control-sm" value="<?= $endDate ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn-govt btn-sm w-100 py-2"><i class="bi bi-gear-fill me-1"></i>Compile</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Report Output Sheet -->
            <?php if ($reportType): ?>
                <div class="dashboard-card">
                    <div class="dashboard-card-header d-flex justify-content-between align-items-center">
                        <span class="dashboard-card-title"><i class="bi bi-file-earmark-text"></i>Compiled Report Sheet</span>
                        <div class="d-print-none d-flex gap-2">
                            <?php if (!empty($reportData)): ?>
                                <a href="?report_type=<?= $reportType ?>&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>&download=csv" class="btn btn-outline-success btn-sm"><i class="bi bi-file-spreadsheet me-1"></i>Download CSV</a>
                            <?php endif; ?>
                            <button onclick="window.print();" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print Preview</button>
                        </div>
                    </div>
                    <div class="dashboard-card-body">
                        <!-- Govt Report Header (visible during print) -->
                        <div class="text-center mb-4 d-none d-print-block">
                            <h2 style="color:var(--army-green); font-weight:700; margin-bottom:2px;">VEHICLE FACTORY JABALPUR</h2>
                            <h5 style="color:var(--text-secondary); margin-bottom:5px;">ARMOURED VEHICLES NIGAM LIMITED | MINISTRY OF DEFENCE</h5>
                            <h4 style="border-bottom: 2px double var(--gold); padding-bottom:8px; display:inline-block; text-transform:uppercase;">
                                <?= htmlspecialchars($reportType) ?> Report Compilation
                            </h4>
                            <div class="text-muted" style="font-size:0.72rem; margin-top:5px;">
                                Period: <?= formatDate($startDate) ?> to <?= formatDate($endDate) ?> &nbsp;·&nbsp; Generated Date: <?= date('d M Y') ?>
                            </div>
                        </div>

                        <?php if (empty($reportData)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-clipboard-x" style="font-size:3rem; color:var(--text-muted);"></i>
                                <p class="mt-3">No matching records found for the chosen criteria parameters.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" style="font-size:0.8rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <?php foreach ($reportHeaders as $header): ?>
                                                <th><?= htmlspecialchars($header) ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reportData as $row): ?>
                                            <tr>
                                                <?php foreach ($row as $val): ?>
                                                    <td><?= htmlspecialchars($val ?? '—') ?></td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="dashboard-card d-print-none">
                    <div class="dashboard-card-body text-center py-5 text-muted">
                        <i class="bi bi-file-earmark-bar-graph" style="font-size:3rem;"></i>
                        <p class="mt-3">Select a report template type above and click "Compile" to generate official reports.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php require_once BASE_PATH . '/includes/footer.php'; ?>
    </div>
</div>

</body>
</html>
