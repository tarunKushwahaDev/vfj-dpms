<?php
/**
 * Edit Vehicle – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';
requirePermission('manage_vehicles');

$db = getDB();

$id = isset($_GET['id']) ? sanitizeInt($_GET['id']) : 0;

// Fetch active record details
$stmt = $db->prepare("SELECT * FROM vehicles WHERE id = ?");
$stmt->execute([$id]);
$veh = $stmt->fetch();

if (!$veh) {
    header('Location: index.php?err=not_found');
    exit;
}

$error   = '';
$success = '';

// Fetch categories & supervisors
$categories = $db->query("SELECT * FROM vehicle_categories ORDER BY category_name ASC")->fetchAll();
$supervisors = $db->query("SELECT id, name, designation FROM employees WHERE status='Active' ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token. Re-submit form.';
    } else {
        $name = sanitize($_POST['vehicle_name'] ?? '');
        $catId = sanitizeInt($_POST['category_id'] ?? 0);
        $variant = sanitize($_POST['variant'] ?? '');
        $chassis = sanitize($_POST['chassis_number'] ?? '');
        $engine = sanitize($_POST['engine_number'] ?? '');
        $reg = sanitize($_POST['registration_number'] ?? '');
        $batch = sanitize($_POST['manufacturing_batch'] ?? '');
        $stage = sanitize($_POST['current_stage'] ?? '');
        $status = sanitize($_POST['status'] ?? '');
        $supervisorId = sanitizeInt($_POST['assigned_supervisor_id'] ?? 0);
        $supervisorIdVal = $supervisorId > 0 ? $supervisorId : null;
        
        $prodDate = $_POST['production_date'] ?? '';
        $delDate = $_POST['delivery_date'] ?? '';
        $prodDateVal = $prodDate ? $prodDate : null;
        $delDateVal = $delDate ? $delDate : null;

        // Validations
        if (empty($name) || empty($catId) || empty($chassis) || empty($engine) || empty($stage) || empty($status)) {
            $error = 'Please fill in all required fields marked with *';
        } else {
            // Check duplicates excluding this record
            $chk = $db->prepare("SELECT COUNT(*) FROM vehicles WHERE (chassis_number = ? OR engine_number = ?) AND id != ?");
            $chk->execute([$chassis, $engine, $id]);
            if ($chk->fetchColumn() > 0) {
                $error = 'Duplicate Entry: Chassis or Engine Number already assigned to another vehicle.';
            } else {
                try {
                    $update = $db->prepare(
                        "UPDATE vehicles 
                         SET vehicle_name = ?, category_id = ?, variant = ?, chassis_number = ?, engine_number = ?, 
                             registration_number = ?, manufacturing_batch = ?, current_stage = ?, status = ?, 
                             assigned_supervisor_id = ?, production_date = ?, delivery_date = ?
                         WHERE id = ?"
                    );
                    $update->execute([
                        $name, $catId, $variant, $chassis, $engine,
                        $reg ? $reg : null,
                        $batch ? $batch : null,
                        $stage, $status, $supervisorIdVal,
                        $prodDateVal, $delDateVal, $id
                    ]);

                    // Add production stage log if stage changed
                    if ($stage !== $veh['current_stage']) {
                        $stageStmt = $db->prepare("SELECT id FROM production_stages WHERE stage_name = ?");
                        $stageStmt->execute([$stage]);
                        $stageId = $stageStmt->fetchColumn();
                        if ($stageId) {
                            $logStmt = $db->prepare(
                                "INSERT INTO production_logs (order_id, vehicle_id, stage_id, status, details, operator_id) 
                                 VALUES (1, ?, ?, 'Transition', ?, ?)"
                            );
                            $logStmt->execute([$id, $stageId, "Vehicle moved to stage: $stage", $supervisorIdVal]);
                        }
                    }

                    // Log Audit
                    logAudit('UPDATE_VEHICLE', 'Vehicles', $id, "Updated vehicle record ID: $id ($name)");

                    $success = 'Vehicle details updated successfully. Redirecting...';
                    header('Refresh: 1.5; URL=index.php');
                } catch (Exception $e) {
                    $error = 'A database error occurred: ' . $e->getMessage();
                }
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
    <title>Edit Vehicle – VFJ DPMS</title>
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
                    <h1><i class="bi bi-pencil-square me-2 text-olive"></i>Edit Vehicle Record</h1>
                    <div class="page-subtitle">Update parameters, stages, and supervisor assignments for vehicle code <?= htmlspecialchars($veh['vehicle_code']) ?></div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-truck"></i>Vehicle Parameters Form</span>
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
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Vehicle Code</label>
                                        <input type="text" class="form-control form-control-sm" readonly value="<?= htmlspecialchars($veh['vehicle_code']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Vehicle Name *</label>
                                        <input type="text" name="vehicle_name" class="form-control form-control-sm" required value="<?= htmlspecialchars($veh['vehicle_name']) ?>">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Vehicle Category *</label>
                                        <select name="category_id" class="form-select form-select-sm" required>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?= $cat['id'] ?>" <?= $veh['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($cat['category_name']) ?> (<?= htmlspecialchars($cat['code']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Variant / Version</label>
                                        <input type="text" name="variant" class="form-control form-control-sm" value="<?= htmlspecialchars($veh['variant'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Chassis Number *</label>
                                        <input type="text" name="chassis_number" class="form-control form-control-sm" required value="<?= htmlspecialchars($veh['chassis_number']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Engine Number *</label>
                                        <input type="text" name="engine_number" class="form-control form-control-sm" required value="<?= htmlspecialchars($veh['engine_number']) ?>">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Registration Number</label>
                                        <input type="text" name="registration_number" class="form-control form-control-sm" value="<?= htmlspecialchars($veh['registration_number'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Manufacturing Batch</label>
                                        <input type="text" name="manufacturing_batch" class="form-control form-control-sm" value="<?= htmlspecialchars($veh['manufacturing_batch'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Current Manufacturing Stage *</label>
                                        <select name="current_stage" class="form-select form-select-sm" required>
                                            <?php
                                            $stages = ['Planning', 'Material Allocation', 'Assembly', 'Welding', 'Painting', 'Testing', 'Inspection', 'Approval', 'Dispatch'];
                                            foreach ($stages as $st):
                                            ?>
                                                <option value="<?= $st ?>" <?= $veh['current_stage'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Status *</label>
                                        <select name="status" class="form-select form-select-sm" required>
                                            <option value="In Production" <?= $veh['status'] === 'In Production' ? 'selected' : '' ?>>In Production</option>
                                            <option value="Ready" <?= $veh['status'] === 'Ready' ? 'selected' : '' ?>>Ready</option>
                                            <option value="Delivered" <?= $veh['status'] === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                                            <option value="Rejected" <?= $veh['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Production Completion Date</label>
                                        <input type="date" name="production_date" class="form-control form-control-sm" value="<?= $veh['production_date'] ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Delivery Date</label>
                                        <input type="date" name="delivery_date" class="form-control form-control-sm" value="<?= $veh['delivery_date'] ?>">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label" style="font-size:0.75rem;font-weight:600;">Assigned Supervisor</label>
                                    <select name="assigned_supervisor_id" class="form-select form-select-sm">
                                        <option value="0">-- Unassigned --</option>
                                        <?php foreach ($supervisors as $sup): ?>
                                            <option value="<?= $sup['id'] ?>" <?= $veh['assigned_supervisor_id'] == $sup['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($sup['name']) ?> (<?= htmlspecialchars($sup['designation']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn-govt btn-sm"><i class="bi bi-check-circle"></i> Save Changes</button>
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
