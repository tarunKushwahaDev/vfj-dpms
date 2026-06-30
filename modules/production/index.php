<?php
/**
 * Production Orders – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();

$error = '';
$success = '';

// Handle AJAX CRUD Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requirePermission('manage_orders');

    $action = sanitize($_POST['action']);

    if ($action === 'create' || $action === 'update') {
        $orderNo = sanitize($_POST['order_number'] ?? '');
        $vehId = sanitizeInt($_POST['vehicle_id'] ?? 0);
        $deptId = sanitizeInt($_POST['department_id'] ?? 0);
        $qty = sanitizeInt($_POST['quantity'] ?? 1);
        $priority = sanitize($_POST['priority'] ?? 'Medium');
        $startDate = sanitize($_POST['start_date'] ?? '');
        $expDate = sanitize($_POST['expected_completion'] ?? '');
        $status = sanitize($_POST['status'] ?? 'Pending');
        $supervisorId = sanitizeInt($_POST['supervisor_id'] ?? 0);
        $remarks = sanitize($_POST['remarks'] ?? '');

        if (empty($orderNo) || !$vehId || !$deptId || empty($startDate) || empty($expDate)) {
            echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields.']);
            exit;
        }

        if ($action === 'create') {
            // Check duplicate
            $chk = $db->prepare("SELECT COUNT(*) FROM production_orders WHERE order_number = ?");
            $chk->execute([$orderNo]);
            if ($chk->fetchColumn() > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Duplicate Entry: Order Number already exists.']);
                exit;
            }

            try {
                $stmt = $db->prepare(
                    "INSERT INTO production_orders (order_number, vehicle_id, department_id, quantity, priority, start_date, expected_completion, status, supervisor_id, remarks)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$orderNo, $vehId, $deptId, $qty, $priority, $startDate, $expDate, $status, $supervisorId ? $supervisorId : null, $remarks]);
                $newId = $db->lastInsertId();

                logAudit('CREATE_ORDER', 'Production', $newId, "Created production order: $orderNo (Qty: $qty)");
                echo json_encode(['status' => 'success', 'message' => 'Production Order successfully created.']);
                exit;
            } catch (Exception $e) {
                echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
                exit;
            }
        } else {
            $id = sanitizeInt($_POST['id'] ?? 0);
            try {
                $stmt = $db->prepare(
                    "UPDATE production_orders 
                     SET order_number = ?, vehicle_id = ?, department_id = ?, quantity = ?, priority = ?, start_date = ?, expected_completion = ?, status = ?, supervisor_id = ?, remarks = ?
                     WHERE id = ?"
                );
                $stmt->execute([$orderNo, $vehId, $deptId, $qty, $priority, $startDate, $expDate, $status, $supervisorId ? $supervisorId : null, $remarks, $id]);

                logAudit('UPDATE_ORDER', 'Production', $id, "Updated production order: $orderNo");
                echo json_encode(['status' => 'success', 'message' => 'Production Order successfully updated.']);
                exit;
            } catch (Exception $e) {
                echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
                exit;
            }
        }
    }

    if ($action === 'delete') {
        $id = sanitizeInt($_POST['id'] ?? 0);
        try {
            $stmt = $db->prepare("DELETE FROM production_orders WHERE id = ?");
            $stmt->execute([$id]);

            logAudit('DELETE_ORDER', 'Production', $id, "Deleted production order record ID: $id");
            echo json_encode(['status' => 'success', 'message' => 'Production Order record deleted.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Cannot delete order. It has active items.']);
            exit;
        }
    }
    
    if ($action === 'get') {
        $id = sanitizeInt($_POST['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM production_orders WHERE id = ?");
        $stmt->execute([$id]);
        $ord = $stmt->fetch();
        echo json_encode($ord ? $ord : []);
        exit;
    }
}

// Handle Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    requirePermission('view_reports');
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=VFJ_Production_Orders_' . date('Ymd_His') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Order Number', 'Vehicle Code', 'Vehicle Name', 'Department Name', 'Quantity', 'Priority', 'Start Date', 'Expected Completion', 'Status']);
    
    $query = "SELECT po.*, v.vehicle_name, v.vehicle_code, d.dept_name 
              FROM production_orders po
              JOIN vehicles v ON po.vehicle_id = v.id
              LEFT JOIN departments d ON po.department_id = d.id
              ORDER BY po.id DESC";
    $stmt = $db->query($query);
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['order_number'],
            $row['vehicle_code'],
            $row['vehicle_name'],
            $row['dept_name'],
            $row['quantity'],
            $row['priority'],
            $row['start_date'],
            $row['expected_completion'],
            $row['status']
        ]);
    }
    fclose($output);
    exit;
}

$pageTitle  = 'Production Orders';
$activePage = 'production';

// Fetch selectors
$vehicles = $db->query("SELECT id, vehicle_name, vehicle_code FROM vehicles ORDER BY vehicle_name ASC")->fetchAll();
$departments = $db->query("SELECT id, dept_name, dept_code FROM departments WHERE status='Active' ORDER BY dept_name ASC")->fetchAll();
$supervisors = $db->query("SELECT id, name, designation FROM employees WHERE status='Active' ORDER BY name ASC")->fetchAll();

// Fetch orders list
$ordersList = $db->query(
    "SELECT po.*, v.vehicle_name, v.vehicle_code, v.variant, v.current_stage,
            d.dept_name, d.dept_code,
            e.name AS supervisor_name
     FROM production_orders po
     JOIN vehicles v ON po.vehicle_id = v.id
     LEFT JOIN departments d ON po.department_id = d.id
     LEFT JOIN employees e ON po.supervisor_id = e.id
     ORDER BY po.id DESC"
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
                    <h1><i class="bi bi-gear-wide-connected me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Oversee manufacturing workloads, priorities, and stages progression.</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="?export=csv" class="btn-govt-outline">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                    </a>
                    <?php if (hasPermission('manage_orders')): ?>
                        <button type="button" class="btn-govt" id="new-order-btn">
                            <i class="bi bi-plus-circle"></i> Create Order
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Orders Table Card -->
            <div class="dashboard-card">
                <div class="dashboard-card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle" style="font-size:0.8rem;">
                            <thead>
                                <tr>
                                    <th>Order No.</th>
                                    <th>Vehicle Name</th>
                                    <th>Quantity</th>
                                    <th>Priority</th>
                                    <th>Assigned Shop</th>
                                    <th>Supervisor</th>
                                    <th>Completion Target</th>
                                    <th>Manufacturing Progress</th>
                                    <th>Status</th>
                                    <th class="text-center d-print-none" style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ordersList as $ord): 
                                    // Progress calculations based on stages
                                    $stagesMap = [
                                        'Planning'            => 10,
                                        'Material Allocation' => 20,
                                        'Welding'             => 35,
                                        'Assembly'            => 50,
                                        'Painting'            => 65,
                                        'Testing'             => 80,
                                        'Inspection'          => 90,
                                        'Approval'            => 95,
                                        'Dispatch'            => 100
                                    ];
                                    $progressPct = $stagesMap[$ord['current_stage']] ?? 10;
                                    if ($ord['status'] === 'Completed') {
                                        $progressPct = 100;
                                    }
                                ?>
                                    <tr id="ord-row-<?= $ord['id'] ?>">
                                        <td><strong><?= htmlspecialchars($ord['order_number']) ?></strong></td>
                                        <td>
                                            <?= htmlspecialchars($ord['vehicle_name']) ?>
                                            <span class="d-block text-muted" style="font-size:0.7rem;"><?= htmlspecialchars($ord['vehicle_code']) ?> (<?= htmlspecialchars($ord['variant']) ?>)</span>
                                        </td>
                                        <td><strong><?= htmlspecialchars($ord['quantity']) ?></strong> units</td>
                                        <td><?= priorityBadge($ord['priority']) ?></td>
                                        <td><?= htmlspecialchars($ord['dept_name']) ?></td>
                                        <td><?= htmlspecialchars($ord['supervisor_name'] ?? 'Unassigned') ?></td>
                                        <td><?= formatDate($ord['expected_completion']) ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="flex-1 w-100"><?= progressBar($progressPct) ?></div>
                                                <span class="text-muted" style="font-size:0.7rem; font-weight:700; min-width:28px;"><?= $progressPct ?>%</span>
                                            </div>
                                            <span class="text-muted" style="font-size:0.68rem;"><i class="bi bi-geo-alt me-1"></i><?= $ord['current_stage'] ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            $stMap = [
                                                'Completed'   => 'badge-completed',
                                                'In Progress' => 'badge-active',
                                                'Planning'    => 'badge-onhold',
                                                'Pending'     => 'badge-secondary',
                                                'Suspended'   => 'badge-cancelled',
                                            ];
                                            $cls = $stMap[$ord['status']] ?? 'badge-secondary';
                                            ?>
                                            <span class="status-badge <?= $cls ?>"><?= $ord['status'] ?></span>
                                        </td>
                                        <td class="text-center d-print-none">
                                            <div class="btn-group">
                                                <a href="../vehicles/view.php?id=<?= $ord['vehicle_id'] ?>" class="btn btn-outline-secondary btn-sm" title="View Timeline"><i class="bi bi-clock-history"></i></a>
                                                <?php if (hasPermission('manage_orders')): ?>
                                                    <button class="btn btn-outline-primary btn-sm edit-ord-btn" data-id="<?= $ord['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></button>
                                                    <button class="btn btn-outline-danger btn-sm delete-ord-btn" data-id="<?= $ord['id'] ?>" title="Delete"><i class="bi bi-trash"></i></button>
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

<!-- Add/Edit Production Order Modal -->
<div class="modal fade" id="orderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="background:var(--bg-card); border:1px solid var(--border-color);">
            <form id="orderForm">
                <input type="hidden" name="action" id="modal-action" value="create">
                <input type="hidden" name="id" id="modal-id" value="">
                
                <div class="modal-header" style="background:var(--gunmetal); color:var(--gold-light); border-bottom:1px solid var(--border-color);">
                    <h5 class="modal-title" id="orderModalLabel"><i class="bi bi-plus-circle me-2"></i>New Production Order</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="color:var(--text-primary);">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Production Order Number *</label>
                            <input type="text" name="order_number" id="ord_no" class="form-control form-control-sm" required placeholder="e.g. ORD-2026-T90-05">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Vehicle Model *</label>
                            <select name="vehicle_id" id="ord_veh" class="form-select form-select-sm" required>
                                <option value="">-- Select Vehicle --</option>
                                <?php foreach ($vehicles as $v): ?>
                                    <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['vehicle_name']) ?> (<?= htmlspecialchars($v['vehicle_code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Assigned Shop Department *</label>
                            <select name="department_id" id="ord_dept" class="form-select form-select-sm" required>
                                <option value="">-- Select Shop --</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['dept_name']) ?> (<?= htmlspecialchars($d['dept_code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Workload Quantity *</label>
                            <input type="number" name="quantity" id="ord_qty" class="form-control form-control-sm" required min="1" value="1">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Priority *</label>
                            <select name="priority" id="ord_pri" class="form-select form-select-sm" required>
                                <option value="Critical">Critical</option>
                                <option value="High">High</option>
                                <option value="Medium" selected>Medium</option>
                                <option value="Low">Low</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Status *</label>
                            <select name="status" id="ord_stat" class="form-select form-select-sm" required>
                                <option value="Pending">Pending</option>
                                <option value="Planning">Planning</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Suspended">Suspended</option>
                                <option value="Completed">Completed</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Work Commencement Date *</label>
                            <input type="date" name="start_date" id="ord_start" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Target Completion Date *</label>
                            <input type="date" name="expected_completion" id="ord_exp" class="form-control form-control-sm" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-12">
                            <label class="form-label" style="font-size:0.75rem;font-weight:600;">Assigned Supervisor</label>
                            <select name="supervisor_id" id="ord_super" class="form-select form-select-sm">
                                <option value="0">-- Unassigned --</option>
                                <?php foreach ($supervisors as $s): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['designation']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Remarks / Orders Directives</label>
                        <textarea name="remarks" id="ord_rem" class="form-control form-control-sm" rows="3" placeholder="Enter special requirements or notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid var(--border-color);">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-govt btn-sm"><i class="bi bi-check-circle"></i> Save Order</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function() {
    const modalObj = new bootstrap.Modal(document.getElementById('orderModal'));

    // Open Modal for Create
    $('#new-order-btn').click(function() {
        $('#orderForm')[0].reset();
        $('#modal-action').val('create');
        $('#orderModalLabel').html('<i class="bi bi-plus-circle me-2"></i>Create Production Order');
        modalObj.show();
    });

    // Open Modal for Edit
    $('.edit-ord-btn').click(function() {
        const id = $(this).data('id');
        $.ajax({
            url: 'index.php',
            type: 'POST',
            data: { action: 'get', id: id },
            dataType: 'json',
            success: function(data) {
                if (data.id) {
                    $('#modal-action').val('update');
                    $('#modal-id').val(data.id);
                    $('#ord_no').val(data.order_number);
                    $('#ord_veh').val(data.vehicle_id);
                    $('#ord_dept').val(data.department_id);
                    $('#ord_qty').val(data.quantity);
                    $('#ord_pri').val(data.priority);
                    $('#ord_stat').val(data.status);
                    $('#ord_start').val(data.start_date);
                    $('#ord_exp').val(data.expected_completion);
                    $('#ord_super').val(data.supervisor_id ? data.supervisor_id : 0);
                    $('#ord_rem').val(data.remarks);

                    $('#orderModalLabel').html('<i class="bi bi-pencil-square me-2"></i>Modify Production Order');
                    modalObj.show();
                }
            }
        });
    });

    // Form Submission
    $('#orderForm').submit(function(e) {
        e.preventDefault();
        $.ajax({
            url: 'index.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    modalObj.hide();
                    showToast(response.message, 'success');
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    alert(response.message);
                }
            },
            error: function() {
                showToast('An error occurred while saving the record.', 'danger');
            }
        });
    });

    // Delete Order
    $('.delete-ord-btn').click(function() {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to delete this production order record?', function() {
            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: { action: 'delete', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        showToast(response.message, 'success');
                        $(`#ord-row-${id}`).fadeOut(400, function() { $(this).remove(); });
                    } else {
                        showToast(response.message, 'danger');
                    }
                },
                error: function() {
                    showToast('Failed to delete the order.', 'danger');
                }
            });
        });
    });
});
</script>
</body>
</html>
