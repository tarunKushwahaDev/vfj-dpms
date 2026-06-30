<?php
/**
 * Quality Control – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();

$pageTitle  = 'Quality Control & DQAE';
$activePage = 'quality';

// Fetch batch inspections (from quality_control table)
$batchInspections = $db->query(
    "SELECT qc.*, po.order_number, e.name AS inspector_name
     FROM quality_control qc
     JOIN production_orders po ON qc.order_id = po.id
     LEFT JOIN employees e ON qc.inspector_id = e.id
     ORDER BY qc.inspection_date DESC"
)->fetchAll();

// Fetch individual vehicle inspections
$vehicleInspections = $db->query(
    "SELECT vi.*, v.vehicle_name, v.vehicle_code, e.name AS inspector_name
     FROM vehicle_inspections vi
     JOIN vehicles v ON vi.vehicle_id = v.id
     LEFT JOIN employees e ON vi.inspector_id = e.id
     ORDER BY vi.inspection_date DESC"
)->fetchAll();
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
                    <h1><i class="bi bi-patch-check-fill me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Oversee military-grade vehicle inspections, record defects, and sign approvals.</div>
                </div>
                <?php if (hasPermission('manage_quality')): ?>
                    <a href="inspect.php" class="btn-govt">
                        <i class="bi bi-plus-circle"></i> Log Vehicle Inspection
                    </a>
                <?php endif; ?>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-tabs mb-4 d-print-none" id="qcTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="vehicle-qc-tab" data-bs-toggle="tab" data-bs-target="#vehicle-qc-pane" type="button" role="tab"><i class="bi bi-truck me-1"></i>Vehicle Inspections</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="batch-qc-tab" data-bs-toggle="tab" data-bs-target="#batch-qc-pane" type="button" role="tab"><i class="bi bi-list-stars me-1"></i>Batch QA Audits</button>
                </li>
            </ul>

            <div class="tab-content" id="qcTabsContent">
                <!-- Vehicle Inspections Pane -->
                <div class="tab-pane fade show active" id="vehicle-qc-pane" role="tabpanel">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-shield-check"></i>Chassis Inspection trials</span>
                        </div>
                        <div class="dashboard-card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle mb-0" style="font-size:0.8rem;">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Vehicle</th>
                                            <th>Inspector Officer</th>
                                            <th>Defects Identified</th>
                                            <th>Corrective Action Required</th>
                                            <th>Approval Status</th>
                                            <th>Digital Signature</th>
                                            <th>Inspection Result</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($vehicleInspections as $vi): ?>
                                            <tr>
                                                <td><?= formatDate($vi['inspection_date']) ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($vi['vehicle_name']) ?></strong>
                                                    <span class="d-block text-muted" style="font-size:0.7rem;"><?= htmlspecialchars($vi['vehicle_code']) ?></span>
                                                </td>
                                                <td><?= htmlspecialchars($vi['inspector_name']) ?></td>
                                                <td><?= $vi['defects'] ? htmlspecialchars($vi['defects']) : '<span class="text-success">No Defects</span>' ?></td>
                                                <td><?= $vi['corrective_action'] ? htmlspecialchars($vi['corrective_action']) : '—' ?></td>
                                                <td>
                                                    <?php
                                                    $apCls = 'badge-secondary';
                                                    if ($vi['approval_status'] === 'Approved') $apCls = 'badge-completed';
                                                    elseif ($vi['approval_status'] === 'Rejected') $apCls = 'badge-cancelled';
                                                    ?>
                                                    <span class="status-badge <?= $apCls ?>"><?= $vi['approval_status'] ?></span>
                                                </td>
                                                <td>
                                                    <?php if ($vi['digital_signature']): ?>
                                                        <code class="text-success"><i class="bi bi-file-earmark-check-fill me-1"></i><?= htmlspecialchars($vi['digital_signature']) ?></code>
                                                    <?php else: ?>
                                                        <span class="text-muted">Awaiting Signature</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $resCls = 'bg-success';
                                                    if ($vi['result'] === 'Failed') $resCls = 'bg-danger';
                                                    elseif ($vi['result'] === 'Conditional') $resCls = 'bg-warning text-dark';
                                                    ?>
                                                    <span class="badge <?= $resCls ?>"><?= $vi['result'] ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Batch QA Audits Pane -->
                <div class="tab-pane fade" id="batch-qc-pane" role="tabpanel">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-list-check"></i>Production Order Quality Inspections</span>
                        </div>
                        <div class="dashboard-card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size:0.8rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Inspection Number</th>
                                            <th>Production Order</th>
                                            <th>Inspector Officer</th>
                                            <th>Inspection Date</th>
                                            <th>Remarks / Directives</th>
                                            <th>Result</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($batchInspections as $bi): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($bi['inspection_number']) ?></strong></td>
                                                <td><code><?= htmlspecialchars($bi['order_number']) ?></code></td>
                                                <td><?= htmlspecialchars($bi['inspector_name']) ?></td>
                                                <td><?= formatDate($bi['inspection_date']) ?></td>
                                                <td><?= htmlspecialchars($bi['remarks']) ?></td>
                                                <td>
                                                    <?php
                                                    $resCls = 'bg-success';
                                                    if ($bi['result'] === 'Failed') $resCls = 'bg-danger';
                                                    elseif ($bi['result'] === 'Pending') $resCls = 'bg-secondary';
                                                    ?>
                                                    <span class="badge <?= $resCls ?>"><?= $bi['result'] ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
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

</body>
</html>
