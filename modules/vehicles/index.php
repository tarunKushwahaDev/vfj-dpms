<?php
/**
 * Vehicle Management – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();

// Handle AJAX Delete
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    requirePermission('manage_vehicles');
    $id = sanitizeInt($_POST['id']);
    
    // Check if vehicle has active orders
    $stmt = $db->prepare("SELECT COUNT(*) FROM production_orders WHERE vehicle_id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot delete. Vehicle is assigned to production orders.']);
        exit;
    }

    $stmt = $db->prepare("DELETE FROM vehicles WHERE id = ?");
    $stmt->execute([$id]);
    
    logAudit('DELETE_VEHICLE', 'Vehicles', $id, "Deleted vehicle record ID: $id");
    echo json_encode(['status' => 'success', 'message' => 'Vehicle record successfully deleted.']);
    exit;
}

// Handle Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    requirePermission('view_reports');
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=VFJ_Vehicles_Export_' . date('Ymd_His') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Vehicle ID', 'Vehicle Name', 'Category', 'Variant', 'Chassis Number', 'Engine Number', 'Registration No', 'Batch', 'Stage', 'Status']);
    
    $query = "SELECT v.*, vc.category_name 
              FROM vehicles v
              JOIN vehicle_categories vc ON v.category_id = vc.id
              ORDER BY v.id DESC";
    $stmt = $db->query($query);
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['vehicle_code'],
            $row['vehicle_name'],
            $row['category_name'],
            $row['variant'],
            $row['chassis_number'],
            $row['engine_number'],
            $row['registration_number'],
            $row['manufacturing_batch'],
            $row['current_stage'],
            $row['status']
        ]);
    }
    fclose($output);
    exit;
}

$pageTitle  = 'Vehicles Fleet';
$activePage = 'vehicles';

// Fetch Filters Options
$categories = $db->query("SELECT * FROM vehicle_categories ORDER BY category_name ASC")->fetchAll();

// Build Query
$where = [];
$params = [];

if (!empty($_GET['category'])) {
    $where[] = "v.category_id = ?";
    $params[] = sanitizeInt($_GET['category']);
}

if (!empty($_GET['stage'])) {
    $where[] = "v.current_stage = ?";
    $params[] = sanitize($_GET['stage']);
}

if (!empty($_GET['status'])) {
    $where[] = "v.status = ?";
    $params[] = sanitize($_GET['status']);
}

if (!empty($_GET['search'])) {
    $searchTerm = '%' . sanitize($_GET['search']) . '%';
    $where[] = "(v.vehicle_name LIKE ? OR v.vehicle_code LIKE ? OR v.chassis_number LIKE ? OR v.engine_number LIKE ?)";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$query = "SELECT v.*, vc.category_name, e.name AS supervisor_name
          FROM vehicles v
          JOIN vehicle_categories vc ON v.category_id = vc.id
          LEFT JOIN employees e ON v.assigned_supervisor_id = e.id
          $whereClause
          ORDER BY v.id DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$vehiclesList = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> – VFJ DPMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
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
                    <h1><i class="bi bi-truck-flatbed me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Manage, track stages, and generate production logs for defense vehicles.</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="?export=csv" class="btn-govt-outline">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                    </a>
                    <?php if (hasPermission('manage_vehicles')): ?>
                        <a href="add.php" class="btn-govt">
                            <i class="bi bi-plus-circle"></i> Add Vehicle
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Filters Card -->
            <div class="dashboard-card mb-4">
                <div class="dashboard-card-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Category</label>
                            <select name="category" class="form-select form-select-sm">
                                <option value="">-- All Categories --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Current Stage</label>
                            <select name="stage" class="form-select form-select-sm">
                                <option value="">-- All Stages --</option>
                                <?php
                                $stages = ['Planning', 'Material Allocation', 'Assembly', 'Welding', 'Painting', 'Testing', 'Inspection', 'Approval', 'Dispatch'];
                                foreach ($stages as $st):
                                ?>
                                    <option value="<?= $st ?>" <?= (isset($_GET['stage']) && $_GET['stage'] === $st) ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="">-- All Status --</option>
                                <option value="In Production" <?= (isset($_GET['status']) && $_GET['status'] === 'In Production') ? 'selected' : '' ?>>In Production</option>
                                <option value="Ready" <?= (isset($_GET['status']) && $_GET['status'] === 'Ready') ? 'selected' : '' ?>>Ready</option>
                                <option value="Delivered" <?= (isset($_GET['status']) && $_GET['status'] === 'Delivered') ? 'selected' : '' ?>>Delivered</option>
                                <option value="Rejected" <?= (isset($_GET['status']) && $_GET['status'] === 'Rejected') ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Global Search</label>
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Chassis, Code, Name..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn-govt btn-sm w-100 py-2">Filter</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Vehicles Table Card -->
            <div class="dashboard-card">
                <div class="dashboard-card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle" id="vehicles-table" style="font-size: 0.8rem;">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Variant</th>
                                    <th>Chassis / Engine</th>
                                    <th>Supervisor</th>
                                    <th>Stage</th>
                                    <th>Status</th>
                                    <th>Barcode</th>
                                    <th class="text-center" style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehiclesList as $veh): ?>
                                    <tr id="veh-row-<?= $veh['id'] ?>">
                                        <td><strong><?= htmlspecialchars($veh['vehicle_code']) ?></strong></td>
                                        <td><?= htmlspecialchars($veh['vehicle_name']) ?></td>
                                        <td><?= htmlspecialchars($veh['category_name']) ?></td>
                                        <td><?= htmlspecialchars($veh['variant'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="d-block" style="font-size: 0.72rem;">C: <code><?= htmlspecialchars($veh['chassis_number']) ?></code></span>
                                            <span class="d-block text-muted" style="font-size: 0.7rem;">E: <code><?= htmlspecialchars($veh['engine_number']) ?></code></span>
                                        </td>
                                        <td><?= htmlspecialchars($veh['supervisor_name'] ?? 'Unassigned') ?></td>
                                        <td><?= stageBadge($veh['current_stage']) ?></td>
                                        <td><?= statusBadge($veh['status']) ?></td>
                                        <td>
                                            <!-- Simple simulated QR/Barcode box -->
                                            <div style="background:#fff; border:1px solid #ddd; padding:2px; text-align:center; width:65px; border-radius:3px;" title="<?= $veh['chassis_number'] ?>">
                                                <div style="height:12px; background:repeating-linear-gradient(90deg, #000, #000 2px, transparent 2px, transparent 4px);"></div>
                                                <span style="font-size:0.5rem; font-family:monospace; display:block;"><?= substr($veh['chassis_number'], -6) ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <a href="view.php?id=<?= $veh['id'] ?>" class="btn btn-outline-secondary btn-sm" title="View Details"><i class="bi bi-eye"></i></a>
                                                <?php if (hasPermission('manage_vehicles')): ?>
                                                    <a href="edit.php?id=<?= $veh['id'] ?>" class="btn btn-outline-primary btn-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                                                    <button type="button" class="btn btn-outline-danger btn-sm delete-veh-btn" data-id="<?= $veh['id'] ?>" title="Delete"><i class="bi bi-trash"></i></button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <?php require_once BASE_PATH . '/includes/footer.php'; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function() {
    // Delete action handler
    $('.delete-veh-btn').click(function() {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to permanently delete this vehicle record? This cannot be undone.', function() {
            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: { action: 'delete', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        showToast(response.message, 'success');
                        $(`#veh-row-${id}`).fadeOut(400, function() { $(this).remove(); });
                    } else {
                        showToast(response.message, 'danger');
                    }
                },
                error: function() {
                    showToast('An error occurred while deleting the record.', 'danger');
                }
            });
        });
    });
});
</script>
</body>
</html>
