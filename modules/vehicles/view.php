<?php
/**
 * View Vehicle – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();
$id = isset($_GET['id']) ? sanitizeInt($_GET['id']) : 0;

// Fetch vehicle detail with category and supervisor names
$stmt = $db->prepare(
    "SELECT v.*, vc.category_name, vc.code AS category_code, e.name AS supervisor_name, e.designation AS supervisor_desg
     FROM vehicles v
     JOIN vehicle_categories vc ON v.category_id = vc.id
     LEFT JOIN employees e ON v.assigned_supervisor_id = e.id
     WHERE v.id = ?
     LIMIT 1"
);
$stmt->execute([$id]);
$veh = $stmt->fetch();

if (!$veh) {
    header('Location: index.php?err=not_found');
    exit;
}

// Fetch production logs for timeline auditing
$logStmt = $db->prepare(
    "SELECT pl.*, ps.stage_name, e.name AS operator_name
     FROM production_logs pl
     JOIN production_stages ps ON pl.stage_id = ps.id
     LEFT JOIN employees e ON pl.operator_id = e.id
     WHERE pl.vehicle_id = ?
     ORDER BY pl.created_at DESC"
);
$logStmt->execute([$id]);
$historyLogs = $logStmt->fetchAll();

// Stages definition
$stages = [
    'Planning'            => 1,
    'Material Allocation' => 2,
    'Welding'             => 3,
    'Assembly'            => 4,
    'Painting'            => 5,
    'Testing'             => 6,
    'Inspection'          => 7,
    'Approval'            => 8,
    'Dispatch'            => 9
];

$currentStageIndex = $stages[$veh['current_stage']] ?? 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Details – <?= htmlspecialchars($veh['vehicle_code']) ?></title>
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
                    <h1><i class="bi bi-truck me-2 text-olive"></i>Vehicle Tracker: <?= htmlspecialchars($veh['vehicle_code']) ?></h1>
                    <div class="page-subtitle">Detailed manufacturing parameters, timelines, and DQAE inspect trials.</div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn-govt-outline" onclick="window.print();"><i class="bi bi-printer"></i> Print Sheet</button>
                    <?php if (hasPermission('manage_vehicles')): ?>
                        <a href="edit.php?id=<?= $veh['id'] ?>" class="btn-govt"><i class="bi bi-pencil"></i> Edit Details</a>
                    <?php endif; ?>
                    <a href="index.php" class="btn btn-secondary btn-sm">Back to Fleet</a>
                </div>
            </div>

            <!-- Stage Progress Timeline -->
            <div class="dashboard-card mb-4">
                <div class="dashboard-card-header">
                    <span class="dashboard-card-title"><i class="bi bi-arrow-left-right"></i>Production Progress Tracking Timeline</span>
                </div>
                <div class="dashboard-card-body px-4 py-5">
                    <div class="timeline-horizontal">
                        <?php foreach ($stages as $stageName => $stageIdx): 
                            $statusClass = '';
                            if ($stageIdx < $currentStageIndex) {
                                $statusClass = 'completed';
                            } elseif ($stageIdx === $currentStageIndex) {
                                $statusClass = 'active';
                            }
                        ?>
                            <div class="timeline-step <?= $statusClass ?>">
                                <div class="timeline-icon">
                                    <?php if ($stageIdx < $currentStageIndex): ?>
                                        <i class="bi bi-check-lg"></i>
                                    <?php else: ?>
                                        <?= $stageIdx ?>
                                    <?php endif; ?>
                                </div>
                                <div class="timeline-step-label"><?= htmlspecialchars($stageName) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Vehicle Parameters -->
                <div class="col-md-6 mb-4">
                    <div class="dashboard-card h-100">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-card-text"></i>Metadata Specifications</span>
                        </div>
                        <div class="dashboard-card-body">
                            <table class="table table-striped" style="font-size:0.85rem;">
                                <tbody>
                                    <tr>
                                        <th style="width: 35%;">Vehicle ID / Code</th>
                                        <td><strong><?= htmlspecialchars($veh['vehicle_code']) ?></strong></td>
                                    </tr>
                                    <tr>
                                        <th>Vehicle Name</th>
                                        <td><?= htmlspecialchars($veh['vehicle_name']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Category</th>
                                        <td><?= htmlspecialchars($veh['category_name']) ?> (<?= htmlspecialchars($veh['category_code']) ?>)</td>
                                    </tr>
                                    <tr>
                                        <th>Variant / Version</th>
                                        <td><?= htmlspecialchars($veh['variant'] ?? 'N/A') ?></td>
                                    </tr>
                                    <tr>
                                        <th>Chassis Serial Number</th>
                                        <td><code><?= htmlspecialchars($veh['chassis_number']) ?></code></td>
                                    </tr>
                                    <tr>
                                        <th>Engine Serial Number</th>
                                        <td><code><?= htmlspecialchars($veh['engine_number']) ?></code></td>
                                    </tr>
                                    <tr>
                                        <th>Military Sign No</th>
                                        <td><?= htmlspecialchars($veh['registration_number'] ?? 'Pending Allocation') ?></td>
                                    </tr>
                                    <tr>
                                        <th>Mfg. Batch</th>
                                        <td><?= htmlspecialchars($veh['manufacturing_batch'] ?? 'N/A') ?></td>
                                    </tr>
                                    <tr>
                                        <th>Assigned Supervisor</th>
                                        <td><?= htmlspecialchars($veh['supervisor_name'] ?? 'None Assigned') ?> <?= $veh['supervisor_desg'] ? '('.$veh['supervisor_desg'].')' : '' ?></td>
                                    </tr>
                                    <tr>
                                        <th>Production Completion</th>
                                        <td><?= formatDate($veh['production_date']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Transit Dispatch Date</th>
                                        <td><?= formatDate($veh['delivery_date']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Status Badge</th>
                                        <td><?= statusBadge($veh['status']) ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Barcode & Logs -->
                <div class="col-md-6 mb-4">
                    <div class="dashboard-card mb-4">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-qr-code"></i>DQAE Digital Identification</span>
                        </div>
                        <div class="dashboard-card-body text-center py-4">
                            <div class="barcode-container mb-3" title="Chassis: <?= $veh['chassis_number'] ?>">
                                <div style="height:35px; width:220px; background:repeating-linear-gradient(90deg, #000, #000 2px, transparent 2px, transparent 5px);"></div>
                            </div>
                            <div style="font-size:0.75rem;font-family:monospace;letter-spacing:1px;font-weight:700;color:var(--text-primary);">
                                *<?= htmlspecialchars($veh['chassis_number']) ?>*
                            </div>
                            <p class="text-muted mt-2 mb-0" style="font-size:0.7rem;">Automated barcode dynamically simulated based on chassis specifications.</p>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-clock-history"></i>Production Stage Logs</span>
                        </div>
                        <div class="dashboard-card-body p-0">
                            <div style="max-height: 280px; overflow-y: auto;">
                                <ul class="list-group list-group-flush" style="font-size:0.78rem;">
                                    <?php if (empty($historyLogs)): ?>
                                        <li class="list-group-item text-center text-muted py-3">No stage logs available for this vehicle.</li>
                                    <?php else: ?>
                                        <?php foreach ($historyLogs as $lg): ?>
                                            <li class="list-group-item">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="badge bg-olive" style="background:var(--army-green);"><?= htmlspecialchars($lg['stage_name']) ?></span>
                                                    <span class="text-muted" style="font-size:0.65rem;"><?= formatDateTime($lg['created_at']) ?></span>
                                                </div>
                                                <div style="color:var(--text-primary); font-weight: 500;"><?= htmlspecialchars($lg['details']) ?></div>
                                                <?php if ($lg['operator_name']): ?>
                                                    <div class="text-muted" style="font-size: 0.68rem; margin-top:2px;">
                                                        <i class="bi bi-person-fill me-1"></i>Logged By: <?= htmlspecialchars($lg['operator_name']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ul>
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
