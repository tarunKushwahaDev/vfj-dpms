<?php
/**
 * Log Vehicle Inspection – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';
requirePermission('manage_quality');

$db = getDB();

$error = '';
$success = '';

// Fetch vehicles & inspectors for select list
$vehicles = $db->query("SELECT id, vehicle_name, vehicle_code FROM vehicles ORDER BY vehicle_code ASC")->fetchAll();
$inspectors = $db->query("SELECT id, name, designation FROM employees WHERE department_id = 7 AND status='Active' ORDER BY name ASC")->fetchAll();
if (empty($inspectors)) {
    // Fallback: all active employees if Quality Dept is empty
    $inspectors = $db->query("SELECT id, name, designation FROM employees WHERE status='Active' ORDER BY name ASC")->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token. Re-submit form.';
    } else {
        $vehicleId = sanitizeInt($_POST['vehicle_id'] ?? 0);
        $inspectorId = sanitizeInt($_POST['inspector_id'] ?? 0);
        $date = sanitize($_POST['inspection_date'] ?? date('Y-m-d'));
        $defects = sanitize($_POST['defects'] ?? '');
        $result = sanitize($_POST['result'] ?? 'Passed');
        $actionRequired = sanitize($_POST['corrective_action'] ?? '');
        $approval = sanitize($_POST['approval_status'] ?? 'Pending');
        $signature = sanitize($_POST['digital_signature'] ?? '');

        if (!$vehicleId || !$inspectorId || empty($date) || empty($result)) {
            $error = 'Please fill in all required fields marked with *';
        } else {
            try {
                $db->beginTransaction();

                // Insert inspection record
                $stmt = $db->prepare(
                    "INSERT INTO vehicle_inspections (vehicle_id, inspector_id, inspection_date, defects, result, corrective_action, approval_status, digital_signature)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $vehicleId, $inspectorId, $date, 
                    $defects ? $defects : null, 
                    $result, 
                    $actionRequired ? $actionRequired : null, 
                    $approval, 
                    $signature ? $signature : null
                ]);
                $insId = $db->lastInsertId();

                // Dynamic Business Logic: Update vehicle stage/status based on QC Result
                $vehStatus = 'In Production';
                $vehStage = 'Inspection';

                if ($result === 'Passed' && $approval === 'Approved') {
                    $vehStatus = 'Ready';
                    $vehStage = 'Approval';
                } elseif ($result === 'Failed') {
                    $vehStatus = 'Rejected';
                }

                $updateVeh = $db->prepare("UPDATE vehicles SET status = ?, current_stage = ? WHERE id = ?");
                $updateVeh->execute([$vehStatus, $vehStage, $vehicleId]);

                // Create alert notification if vehicle is rejected or inspection passed
                if ($result === 'Failed') {
                    $notifTitle = "Quality Reject: Vehicle ID " . $vehicleId;
                    $notifMsg = "A vehicle inspection trials has failed. Defects: $defects. Status marked as REJECTED.";
                    
                    $notif = $db->prepare("INSERT INTO notifications (type, title, message, recipient_role, priority) VALUES ('Rejected Vehicles', ?, ?, 'PROD_MGR', 'High')");
                    $notif->execute([$notifTitle, $notifMsg]);
                } elseif ($result === 'Passed' && $approval === 'Approved') {
                    $notifTitle = "QC Pass Approved: Vehicle ID " . $vehicleId;
                    $notifMsg = "Inspection passed. Digital signature logged: $signature. Ready for command release.";
                    
                    $notif = $db->prepare("INSERT INTO notifications (type, title, message, recipient_role, priority) VALUES ('Info', ?, ?, 'ALL', 'Medium')");
                    $notif->execute([$notifTitle, $notifMsg]);
                }

                $db->commit();
                
                logAudit('LOG_INSPECTION', 'Quality', $insId, "Logged QC inspection for Vehicle ID: $vehicleId. Result: $result");
                $success = 'Quality inspection log successfully saved. Redirecting...';
                header('Refresh: 1.5; URL=index.php');
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'A database error occurred: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log QC Trials – VFJ DPMS</title>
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
                    <h1><i class="bi bi-patch-check-fill me-2 text-olive"></i>Log Quality Inspection</h1>
                    <div class="page-subtitle">Submit physical inspection trials, check tolerances, and sign clearance logs.</div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-file-earmark-check"></i>DQAE / Quality Log Sheet</span>
                        </div>
                        <div class="dashboard-card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger fs-sm">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= $error ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success fs-sm">
                                    <i class="bi bi-check-circle-fill me-1"></i> <?= $success ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Vehicle / Chassis Code *</label>
                                        <select name="vehicle_id" class="form-select form-select-sm" required>
                                            <option value="">-- Choose Vehicle --</option>
                                            <?php foreach ($vehicles as $v): ?>
                                                <option value="<?= $v['id'] ?>" <?= (isset($_POST['vehicle_id']) && $_POST['vehicle_id'] == $v['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($v['vehicle_code']) ?> – <?= htmlspecialchars($v['vehicle_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Quality Inspector *</label>
                                        <select name="inspector_id" class="form-select form-select-sm" required>
                                            <option value="">-- Choose Inspector --</option>
                                            <?php foreach ($inspectors as $ins): ?>
                                                <option value="<?= $ins['id'] ?>" <?= (isset($_POST['inspector_id']) && $_POST['inspector_id'] == $ins['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($ins['name']) ?> (<?= htmlspecialchars($ins['designation']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Inspection Date *</label>
                                        <input type="date" name="inspection_date" class="form-control form-control-sm" required value="<?= htmlspecialchars($_POST['inspection_date'] ?? date('Y-m-d')) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Trials Result *</label>
                                        <select name="result" class="form-select form-select-sm" required>
                                            <option value="Passed">Passed (No Defects / Minor touchup)</option>
                                            <option value="Failed">Failed (Critical issues logged)</option>
                                            <option value="Conditional">Conditional (Awaiting rework check)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" style="font-size:0.75rem;font-weight:600;">Defects Identified</label>
                                    <textarea name="defects" class="form-control form-control-sm" rows="3" placeholder="Enter list of defects found (leave blank if none)..."><?= htmlspecialchars($_POST['defects'] ?? '') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" style="font-size:0.75rem;font-weight:600;">Corrective Action Required</label>
                                    <textarea name="corrective_action" class="form-control form-control-sm" rows="3" placeholder="Enter corrective engineering tasks required..."><?= htmlspecialchars($_POST['corrective_action'] ?? '') ?></textarea>
                                </div>

                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Sanction Release Approval *</label>
                                        <select name="approval_status" class="form-select form-select-sm" required>
                                            <option value="Pending">Pending Review</option>
                                            <option value="Approved">Approved (Sign off)</option>
                                            <option value="Rejected">Rejected (Return to floor)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Digital Signature Verification *</label>
                                        <input type="text" name="digital_signature" class="form-control form-control-sm" required placeholder="e.g. Maj. Suresh Verma [IP-30312]" value="<?= htmlspecialchars($_POST['digital_signature'] ?? '') ?>">
                                        <div class="form-text" style="font-size:0.65rem;">Include Inspector Code to sign release documents.</div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn-govt btn-sm"><i class="bi bi-shield-check"></i> Submit Trials Log</button>
                                    <a href="index.php" class="btn btn-secondary btn-sm">Cancel</a>
                                </div>
                            </form>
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
