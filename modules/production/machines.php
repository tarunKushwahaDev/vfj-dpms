<?php
/**
 * Machine Monitoring – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();

$error = '';
$success = '';

// Handle AJAX Machine updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = sanitize($_POST['action']);

    if ($action === 'update_status') {
        requirePermission('manage_machines');

        $machId = sanitizeInt($_POST['machine_id'] ?? 0);
        $status = sanitize($_POST['running_status'] ?? '');
        $efficiency = sanitizeInt($_POST['efficiency'] ?? 95);
        $health = sanitize($_POST['health_status'] ?? 'Good');

        if (!$machId || empty($status)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid machine parameters.']);
            exit;
        }

        try {
            $db->beginTransaction();

            // Fetch current details
            $stmt = $db->prepare("SELECT machine_name, running_status FROM machines WHERE id = ?");
            $stmt->execute([$machId]);
            $mach = $stmt->fetch();

            if (!$mach) {
                echo json_encode(['status' => 'error', 'message' => 'Machine not found.']);
                exit;
            }

            // Update
            $update = $db->prepare(
                "UPDATE machines 
                 SET running_status = ?, efficiency = ?, health_status = ? 
                 WHERE id = ?"
            );
            $update->execute([$status, $efficiency, $health, $machId]);

            // Add Machine Log if status changed
            if ($status !== $mach['running_status']) {
                $logType = 'Startup';
                if ($status === 'Offline') $logType = 'Shutdown';
                elseif ($status === 'Maintenance') $logType = 'Maintenance';
                elseif ($status === 'Failure') $logType = 'Failure';

                $downtime = ($status === 'Failure' || $status === 'Maintenance') ? 60 : 0; // simulated

                $log = $db->prepare(
                    "INSERT INTO machine_logs (machine_id, event_type, details, downtime_minutes) 
                     VALUES (?, ?, ?, ?)"
                );
                $log->execute([$machId, $logType, "Machine status adjusted to: $status. Health rating: $health", $downtime]);

                // Trigger Notification if failure
                if ($status === 'Failure') {
                    $notif = $db->prepare(
                        "INSERT INTO notifications (type, title, message, recipient_role, priority) 
                         VALUES ('Machine Failure', ?, ?, 'ADMIN', 'High')"
                    );
                    $notif->execute([
                        "CRITICAL: Machine Failure – {$mach['machine_name']}",
                        "Machine {$mach['machine_name']} has flagged an operational FAILURE. Floor supervisor attention is required immediately."
                    ]);
                }
            }

            $db->commit();
            logAudit('MACHINE_STATUS', 'Production', $machId, "Updated status of machine: {$mach['machine_name']} to $status");
            echo json_encode(['status' => 'success', 'message' => 'Machine parameters updated successfully.']);
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    if ($action === 'get') {
        $id = sanitizeInt($_POST['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM machines WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch() ?: []);
        exit;
    }
}

$pageTitle  = 'Machine Monitoring';
$activePage = 'production'; // highlights production in sidebar

// Fetch machines list
$machinesList = $db->query(
    "SELECT m.*, d.dept_name, d.dept_code, e.name AS operator_name
     FROM machines m
     LEFT JOIN departments d ON m.department_id = d.id
     LEFT JOIN employees e ON m.operator_id = e.id
     ORDER BY m.machine_code ASC"
)->fetchAll();

// Fetch machines log history
$logsList = $db->query(
    "SELECT ml.*, m.machine_name, m.machine_code 
     FROM machine_logs ml
     JOIN machines m ON ml.machine_id = m.id
     ORDER BY ml.created_at DESC LIMIT 15"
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
                    <h1><i class="bi bi-cpu me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Monitor industrial equipment health, log outages, and track shop floor efficiencies.</div>
                </div>
                <a href="index.php" class="btn btn-secondary btn-sm">Back to Production Orders</a>
            </div>

            <!-- Tabbed Layout -->
            <ul class="nav nav-tabs mb-4 d-print-none" id="machineTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="machines-tab" data-bs-toggle="tab" data-bs-target="#machines-pane" type="button" role="tab"><i class="bi bi-activity me-1"></i>Machines Overview</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="logs-tab" data-bs-toggle="tab" data-bs-target="#logs-pane" type="button" role="tab"><i class="bi bi-journal-list me-1"></i>Operational Logs</button>
                </li>
            </ul>

            <div class="tab-content" id="machineTabsContent">
                <!-- Overview Pane -->
                <div class="tab-pane fade show active" id="machines-pane" role="tabpanel">
                    <div class="dashboard-card">
                        <div class="dashboard-card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle" style="font-size:0.8rem;">
                                    <thead>
                                        <tr>
                                            <th>Code</th>
                                            <th>Machine Name</th>
                                            <th>Department Shop</th>
                                            <th>Total Running Hours</th>
                                            <th>Log Downtime</th>
                                            <th>Operating Efficiency</th>
                                            <th>Floor Operator</th>
                                            <th>Equipment Health</th>
                                            <th>Current Status</th>
                                            <?php if (hasPermission('manage_machines')): ?>
                                                <th class="text-center d-print-none" style="width: 120px;">Adjust Params</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($machinesList as $mac): ?>
                                            <tr id="mach-row-<?= $mac['id'] ?>">
                                                <td><strong><?= htmlspecialchars($mac['machine_code']) ?></strong></td>
                                                <td><?= htmlspecialchars($mac['machine_name']) ?></td>
                                                <td><?= htmlspecialchars($mac['dept_name']) ?></td>
                                                <td><strong><?= htmlspecialchars($mac['working_hours']) ?></strong> hrs</td>
                                                <td><?= htmlspecialchars($mac['downtime']) ?> hrs</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="flex-1 w-100" style="min-width:60px;"><?= progressBar($mac['efficiency']) ?></div>
                                                        <span style="font-weight:700;"><?= $mac['efficiency'] ?>%</span>
                                                    </div>
                                                </td>
                                                <td><?= htmlspecialchars($mac['operator_name'] ?? 'Unassigned') ?></td>
                                                <td>
                                                    <?php
                                                    $hlCls = 'bg-success';
                                                    if ($mac['health_status'] === 'Fair') $hlCls = 'bg-warning text-dark';
                                                    elseif ($mac['health_status'] === 'Critical') $hlCls = 'bg-danger';
                                                    ?>
                                                    <span class="badge <?= $hlCls ?>"><?= $mac['health_status'] ?></span>
                                                </td>
                                                <td>
                                                    <?php
                                                    $stCls = 'bg-success';
                                                    if ($mac['running_status'] === 'Offline') $stCls = 'bg-secondary';
                                                    elseif ($mac['running_status'] === 'Maintenance') $stCls = 'bg-warning text-dark';
                                                    elseif ($mac['running_status'] === 'Failure') $stCls = 'bg-danger';
                                                    ?>
                                                    <span class="badge <?= $stCls ?>"><?= $mac['running_status'] ?></span>
                                                </td>
                                                <?php if (hasPermission('manage_machines')): ?>
                                                    <td class="text-center d-print-none">
                                                        <button class="btn btn-outline-primary btn-sm edit-mach-btn" data-id="<?= $mac['id'] ?>"><i class="bi bi-sliders me-1"></i>Adjust</button>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Logs Pane -->
                <div class="tab-pane fade" id="logs-pane" role="tabpanel">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-journal-list"></i>Dynamic Operational Logs</span>
                        </div>
                        <div class="dashboard-card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size:0.8rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Timestamp</th>
                                            <th>Machine Code</th>
                                            <th>Machine Name</th>
                                            <th>Event Type</th>
                                            <th>Details / Description</th>
                                            <th>Outage Time Log</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($logsList as $lg): ?>
                                            <tr>
                                                <td><?= formatDateTime($lg['created_at']) ?></td>
                                                <td><code><?= htmlspecialchars($lg['machine_code']) ?></code></td>
                                                <td><?= htmlspecialchars($lg['machine_name']) ?></td>
                                                <td>
                                                    <?php
                                                    $evCls = 'bg-info';
                                                    if ($lg['event_type'] === 'Failure') $evCls = 'bg-danger';
                                                    elseif ($lg['event_type'] === 'Maintenance') $evCls = 'bg-warning text-dark';
                                                    ?>
                                                    <span class="badge <?= $evCls ?>"><?= $lg['event_type'] ?></span>
                                                </td>
                                                <td><?= htmlspecialchars($lg['details']) ?></td>
                                                <td><?= $lg['downtime_minutes'] > 0 ? $lg['downtime_minutes'] . ' mins' : '—' ?></td>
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

<!-- Edit Machine Modal -->
<div class="modal fade" id="machModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--bg-card); border:1px solid var(--border-color);">
            <form id="machForm">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="machine_id" id="modal-mach-id">

                <div class="modal-header" style="background:var(--gunmetal); color:var(--gold-light); border-bottom:1px solid var(--border-color);">
                    <h5 class="modal-title"><i class="bi bi-sliders"></i>Adjust Machine Parameters</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="color:var(--text-primary);">
                    <div class="mb-3 text-center">
                        <span class="d-block" style="font-size:0.75rem; color:var(--text-muted);">Adjusting Machine:</span>
                        <strong id="modal-mach-name" style="font-size:1.1rem; color:var(--army-green);"></strong>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Running Status *</label>
                        <select name="running_status" id="modal-mach-status" class="form-select form-select-sm" required>
                            <option value="Online">Online</option>
                            <option value="Offline">Offline</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Failure">Failure</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Efficiency Percentage (0-100) *</label>
                        <input type="number" name="efficiency" id="modal-mach-eff" class="form-control form-control-sm" required min="0" max="100">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Equipment Health Status *</label>
                        <select name="health_status" id="modal-mach-health" class="form-select form-select-sm" required>
                            <option value="Good">Good</option>
                            <option value="Fair">Fair</option>
                            <option value="Critical">Critical</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--border-color);">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-govt btn-sm"><i class="bi bi-check-circle"></i> Save Parameters</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function() {
    const modalObj = new bootstrap.Modal(document.getElementById('machModal'));

    $('.edit-mach-btn').click(function() {
        const id = $(this).data('id');
        $.ajax({
            url: 'machines.php',
            type: 'POST',
            data: { action: 'get', id: id },
            dataType: 'json',
            success: function(data) {
                if (data.id) {
                    $('#modal-mach-id').val(data.id);
                    $('#modal-mach-name').text(data.machine_name + ' (' + data.machine_code + ')');
                    $('#modal-mach-status').val(data.running_status);
                    $('#modal-mach-eff').val(data.efficiency);
                    $('#modal-mach-health').val(data.health_status);
                    modalObj.show();
                }
            }
        });
    });

    $('#machForm').submit(function(e) {
        e.preventDefault();
        $.ajax({
            url: 'machines.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    modalObj.hide();
                    showToast(response.message, 'success');
                    setTimeout(() => window.location.reload(), 1200);
                } else {
                    alert(response.message);
                }
            },
            error: function() {
                showToast('Machine update failed.', 'danger');
            }
        });
    });
});
</script>
</body>
</html>
