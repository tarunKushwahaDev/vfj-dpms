<?php
/**
 * Add Vehicle – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';
requirePermission('manage_vehicles');

$db = getDB();

$error   = '';
$success = '';

// Fetch categories & supervisors for select options
$categories = $db->query("SELECT * FROM vehicle_categories ORDER BY category_name ASC")->fetchAll();
$supervisors = $db->query("SELECT id, name, designation FROM employees WHERE status='Active' ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token. Re-submit form.';
    } else {
        $code = sanitize($_POST['vehicle_code'] ?? '');
        $name = sanitize($_POST['vehicle_name'] ?? '');
        $catId = sanitizeInt($_POST['category_id'] ?? 0);
        $variant = sanitize($_POST['variant'] ?? '');
        $chassis = sanitize($_POST['chassis_number'] ?? '');
        $engine = sanitize($_POST['engine_number'] ?? '');
        $reg = sanitize($_POST['registration_number'] ?? '');
        $batch = sanitize($_POST['manufacturing_batch'] ?? '');
        $supervisorId = sanitizeInt($_POST['assigned_supervisor_id'] ?? 0);
        $supervisorIdVal = $supervisorId > 0 ? $supervisorId : null;

        // Validations
        if (empty($code) || empty($name) || empty($catId) || empty($chassis) || empty($engine)) {
            $error = 'Please fill in all required fields marked with *';
        } else {
            // Check for duplicates
            $chk = $db->prepare("SELECT COUNT(*) FROM vehicles WHERE vehicle_code = ? OR chassis_number = ? OR engine_number = ?");
            $chk->execute([$code, $chassis, $engine]);
            if ($chk->fetchColumn() > 0) {
                $error = 'Duplicate Entry: A vehicle with this Code, Chassis Number, or Engine Number already exists.';
            } else {
                try {
                    $stmt = $db->prepare(
                        "INSERT INTO vehicles (vehicle_code, vehicle_name, category_id, variant, chassis_number, engine_number, registration_number, manufacturing_batch, current_stage, status, assigned_supervisor_id)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Planning', 'In Production', ?)"
                    );
                    $stmt->execute([
                        $code, $name, $catId, $variant, $chassis, $engine, 
                        $reg ? $reg : null, 
                        $batch ? $batch : null, 
                        $supervisorIdVal
                    ]);
                    $newId = $db->lastInsertId();

                    // Log Audit
                    logAudit('CREATE_VEHICLE', 'Vehicles', $newId, "Added new vehicle: $name ($code), Chassis: $chassis");
                    
                    $success = 'Vehicle record added successfully. redirecting...';
                    header('Refresh: 2; URL=index.php');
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
    <title>Add Vehicle – VFJ DPMS</title>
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
                    <h1><i class="bi bi-plus-circle me-2 text-olive"></i>Add Vehicle Record</h1>
                    <div class="page-subtitle">Register new vehicle to the VFJ defense production tracking register.</div>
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
                                        <label class="form-label font-bold" style="font-size:0.75rem;font-weight:600;">Vehicle Code *</label>
                                        <input type="text" name="vehicle_code" class="form-control form-control-sm" required placeholder="e.g. VFJ-T90-002" value="<?= htmlspecialchars($_POST['vehicle_code'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Vehicle Name *</label>
                                        <input type="text" name="vehicle_name" class="form-control form-control-sm" required placeholder="e.g. T-90S Bhishma" value="<?= htmlspecialchars($_POST['vehicle_name'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Vehicle Category *</label>
                                        <select name="category_id" class="form-select form-select-sm" required>
                                            <option value="">-- Choose Category --</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($cat['category_name']) ?> (<?= htmlspecialchars($cat['code']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Variant / Version</label>
                                        <input type="text" name="variant" class="form-control form-control-sm" placeholder="e.g. Mark IV" value="<?= htmlspecialchars($_POST['variant'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Chassis Number *</label>
                                        <input type="text" name="chassis_number" class="form-control form-control-sm" required placeholder="e.g. MBT-CH-90012" value="<?= htmlspecialchars($_POST['chassis_number'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Engine Number *</label>
                                        <input type="text" name="engine_number" class="form-control form-control-sm" required placeholder="e.g. ENG-T90-99012" value="<?= htmlspecialchars($_POST['engine_number'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Registration Number (Military Sign)</label>
                                        <input type="text" name="registration_number" class="form-control form-control-sm" placeholder="e.g. BA-2024-T90-02" value="<?= htmlspecialchars($_POST['registration_number'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Manufacturing Batch</label>
                                        <input type="text" name="manufacturing_batch" class="form-control form-control-sm" placeholder="e.g. Batch-IV/2024" value="<?= htmlspecialchars($_POST['manufacturing_batch'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label" style="font-size:0.75rem;font-weight:600;">Assigned Supervisor</label>
                                    <select name="assigned_supervisor_id" class="form-select form-select-sm">
                                        <option value="0">-- Unassigned --</option>
                                        <?php foreach ($supervisors as $sup): ?>
                                            <option value="<?= $sup['id'] ?>" <?= (isset($_POST['assigned_supervisor_id']) && $_POST['assigned_supervisor_id'] == $sup['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($sup['name']) ?> (<?= htmlspecialchars($sup['designation']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn-govt btn-sm"><i class="bi bi-check-circle"></i> Save Record</button>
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
