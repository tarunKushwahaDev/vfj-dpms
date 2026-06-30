<?php
/**
 * Inventory Management – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();

$error = '';
$success = '';

// Handle AJAX Stock In / Out Adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requirePermission('manage_inventory');
    
    $action = sanitize($_POST['action']);

    if ($action === 'adjust') {
        $itemId = sanitizeInt($_POST['inventory_id'] ?? 0);
        $type = sanitize($_POST['transaction_type'] ?? '');
        $qty = floatval($_POST['quantity'] ?? 0);
        $ref = sanitize($_POST['reference_no'] ?? '');
        $remarks = sanitize($_POST['remarks'] ?? '');

        if (!$itemId || empty($type) || $qty <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please provide valid Item, Type, and Adjusting Quantity.']);
            exit;
        }

        try {
            // Fetch current stock
            $stmt = $db->prepare("SELECT item_name, quantity, min_stock, max_stock FROM inventory WHERE id = ?");
            $stmt->execute([$itemId]);
            $item = $stmt->fetch();

            if (!$item) {
                echo json_encode(['status' => 'error', 'message' => 'Inventory item not found.']);
                exit;
            }

            $oldQty = floatval($item['quantity']);
            $newQty = ($type === 'Stock In') ? ($oldQty + $qty) : ($oldQty - $qty);

            if ($newQty < 0) {
                echo json_encode(['status' => 'error', 'message' => 'Transaction aborted. Insufficient stock remaining.']);
                exit;
            }

            if ($newQty > floatval($item['max_stock'])) {
                echo json_encode(['status' => 'error', 'message' => 'Warning: Transaction exceeds maximum allowed stock threshold.']);
                exit;
            }

            // Determine status
            $status = 'In Stock';
            if ($newQty <= 0) {
                $status = 'Out of Stock';
            } elseif ($newQty <= floatval($item['min_stock'])) {
                $status = 'Low Stock';
            }

            // Update database
            $db->beginTransaction();

            $update = $db->prepare("UPDATE inventory SET quantity = ?, status = ? WHERE id = ?");
            $update->execute([$newQty, $status, $itemId]);

            $trans = $db->prepare(
                "INSERT INTO inventory_transactions (inventory_id, type, quantity, reference_no, remarks, transaction_date, user_id)
                 VALUES (?, ?, ?, ?, ?, NOW(), ?)"
            );
            $trans->execute([$itemId, $type, $qty, $ref, $remarks, $_SESSION['user']['id']]);

            // Add notification if low stock
            if ($status === 'Low Stock' || $status === 'Out of Stock') {
                $notifTitle = ($status === 'Low Stock') ? 'Low Stock Warning: ' . $item['item_name'] : 'Out of Stock: ' . $item['item_name'];
                $notifMsg = "Item {$item['item_name']} stock level has reached $newQty, which is below the minimum threshold of {$item['min_stock']}.";
                
                $notifStmt = $db->prepare("INSERT INTO notifications (type, title, message, recipient_role, priority) VALUES ('Low Stock', ?, ?, 'STORE_OFF', 'High')");
                $notifStmt->execute([$notifTitle, $notifMsg]);
            }

            $db->commit();

            logAudit('STOCK_ADJUST', 'Inventory', $itemId, "Logged $type for: {$item['item_name']} (Qty: $qty). New Balance: $newQty");
            echo json_encode(['status' => 'success', 'message' => "Stock successfully adjusted. New Balance: $newQty"]);
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    if ($action === 'get') {
        $id = sanitizeInt($_POST['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM inventory WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch() ?: []);
        exit;
    }
}

$pageTitle  = 'Inventory Management';
$activePage = 'inventory';

// Fetch inventory list
$inventoryList = $db->query("SELECT * FROM inventory ORDER BY item_name ASC")->fetchAll();

// Fetch transactions history
$historyList = $db->query(
    "SELECT it.*, inv.item_name, inv.item_code, u.full_name AS officer_name
     FROM inventory_transactions it
     JOIN inventory inv ON it.inventory_id = inv.id
     LEFT JOIN users u ON it.user_id = u.id
     ORDER BY it.transaction_date DESC LIMIT 15"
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
                    <h1><i class="bi bi-boxes me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Track raw materials stock, manage purchase thresholds, and log transitions.</div>
                </div>
            </div>

            <!-- Tabbed Interface -->
            <ul class="nav nav-tabs mb-4 d-print-none" id="inventoryTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="stock-tab" data-bs-toggle="tab" data-bs-target="#stock-pane" type="button" role="tab"><i class="bi bi-box-seam me-1"></i>Material Stock Levels</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history-pane" type="button" role="tab"><i class="bi bi-clock-history me-1"></i>Stock Adjustment Logs</button>
                </li>
            </ul>

            <div class="tab-content" id="inventoryTabsContent">
                <!-- Stock Levels Pane -->
                <div class="tab-pane fade show active" id="stock-pane" role="tabpanel">
                    <div class="dashboard-card">
                        <div class="dashboard-card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle" style="font-size:0.8rem;">
                                    <thead>
                                        <tr>
                                            <th>Item Code</th>
                                            <th>Item Name</th>
                                            <th>Category</th>
                                            <th>Stock Balance</th>
                                            <th>Safety Limits (Min / Max)</th>
                                            <th>Warehouse Bin</th>
                                            <th>Status</th>
                                            <th>Barcode</th>
                                            <?php if (hasPermission('manage_inventory')): ?>
                                                <th class="text-center d-print-none" style="width: 150px;">Operations</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($inventoryList as $inv): 
                                            $pct = ($inv['max_stock'] > 0) ? ($inv['quantity'] / $inv['max_stock']) * 100 : 0;
                                            $pct = min($pct, 100);
                                        ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($inv['item_code']) ?></strong></td>
                                                <td><?= htmlspecialchars($inv['item_name']) ?></td>
                                                <td><span class="badge bg-secondary"><?= htmlspecialchars($inv['category']) ?></span></td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="flex-1 w-100" style="min-width: 60px;"><?= progressBar((int)$pct) ?></div>
                                                        <span style="font-weight:700;"><?= htmlspecialchars($inv['quantity']) ?></span>
                                                        <span class="text-muted"><?= htmlspecialchars($inv['unit']) ?></span>
                                                    </div>
                                                </td>
                                                <td><?= htmlspecialchars($inv['min_stock']) ?> / <?= htmlspecialchars($inv['max_stock']) ?> <?= htmlspecialchars($inv['unit']) ?></td>
                                                <td><code><?= htmlspecialchars($inv['bin_location'] ?? 'Yard-00') ?></code></td>
                                                <td>
                                                    <?php
                                                    $stCls = 'badge-active';
                                                    if ($inv['status'] === 'Low Stock') $stCls = 'badge-delayed';
                                                    elseif ($inv['status'] === 'Out of Stock') $stCls = 'badge-cancelled';
                                                    ?>
                                                    <span class="status-badge <?= $stCls ?>"><?= $inv['status'] ?></span>
                                                </td>
                                                <td>
                                                    <div style="background:#fff; border:1px solid #ddd; padding:2px; text-align:center; width:55px;" title="<?= $inv['item_code'] ?>">
                                                        <div style="height:10px; background:repeating-linear-gradient(90deg, #000, #000 1.5px, transparent 1.5px, transparent 3px);"></div>
                                                    </div>
                                                </td>
                                                <?php if (hasPermission('manage_inventory')): ?>
                                                    <td class="text-center d-print-none">
                                                        <button class="btn btn-outline-success btn-sm adjust-stock-btn" data-id="<?= $inv['id'] ?>" data-type="Stock In"><i class="bi bi-plus-circle me-1"></i>In</button>
                                                        <button class="btn btn-outline-danger btn-sm adjust-stock-btn" data-id="<?= $inv['id'] ?>" data-type="Stock Out"><i class="bi bi-dash-circle me-1"></i>Out</button>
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

                <!-- History Pane -->
                <div class="tab-pane fade" id="history-pane" role="tabpanel">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <span class="dashboard-card-title"><i class="bi bi-clock-history"></i>Historical Transactions Audit</span>
                        </div>
                        <div class="dashboard-card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size:0.8rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Timestamp</th>
                                            <th>Item Code</th>
                                            <th>Item Name</th>
                                            <th>Type</th>
                                            <th>Quantity</th>
                                            <th>Reference / Slip No.</th>
                                            <th>Log Officer</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($historyList as $his): ?>
                                            <tr>
                                                <td><?= formatDateTime($his['transaction_date']) ?></td>
                                                <td><code><?= htmlspecialchars($his['item_code']) ?></code></td>
                                                <td><?= htmlspecialchars($his['item_name']) ?></td>
                                                <td>
                                                    <span class="badge <?= ($his['type'] === 'Stock In') ? 'bg-success' : 'bg-danger' ?>">
                                                        <?= $his['type'] ?>
                                                    </span>
                                                </td>
                                                <td><strong><?= htmlspecialchars($his['quantity']) ?></strong></td>
                                                <td><code><?= htmlspecialchars($his['reference_no'] ?? 'N/A') ?></code></td>
                                                <td><?= htmlspecialchars($his['officer_name'] ?? 'System') ?></td>
                                                <td><?= htmlspecialchars($his['remarks']) ?></td>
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

<!-- Stock Adjustment Modal -->
<div class="modal fade" id="adjustModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--bg-card); border:1px solid var(--border-color);">
            <form id="adjustForm">
                <input type="hidden" name="action" value="adjust">
                <input type="hidden" name="inventory_id" id="modal-item-id">
                <input type="hidden" name="transaction_type" id="modal-trans-type">
                
                <div class="modal-header" style="background:var(--gunmetal); color:var(--gold-light); border-bottom:1px solid var(--border-color);">
                    <h5 class="modal-title" id="adjustModalLabel">Stock Adjustment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="color:var(--text-primary);">
                    <div class="mb-3 text-center">
                        <span class="d-block" style="font-size:0.75rem; color:var(--text-muted);">Adjusting Material:</span>
                        <strong id="modal-item-name" style="font-size:1.1rem; color:var(--army-green);"></strong>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Transaction Quantity *</label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.01" name="quantity" class="form-control" required min="0.01" placeholder="Enter quantity">
                            <span class="input-group-text" id="modal-item-unit">units</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Reference Slip / PO Number *</label>
                        <input type="text" name="reference_no" class="form-control form-control-sm" required placeholder="e.g. PO-SAIL-905 or MR-T90-008">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Remarks / Purpose</label>
                        <textarea name="remarks" class="form-control form-control-sm" rows="3" placeholder="Identify vehicle order or supplier parameters..."></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--border-color);">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-govt btn-sm" id="adjustSubmitBtn">Submit Adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function() {
    const adjustModal = new bootstrap.Modal(document.getElementById('adjustModal'));

    $('.adjust-stock-btn').click(function() {
        const id = $(this).data('id');
        const type = $(this).data('type');

        $.ajax({
            url: 'index.php',
            type: 'POST',
            data: { action: 'get', id: id },
            dataType: 'json',
            success: function(data) {
                if (data.id) {
                    $('#modal-item-id').val(data.id);
                    $('#modal-trans-type').val(type);
                    $('#modal-item-name').text(data.item_name + ' (' + data.item_code + ')');
                    $('#modal-item-unit').text(data.unit);
                    $('#adjustModalLabel').text(type + ' Adjustment');
                    
                    if (type === 'Stock In') {
                        $('#adjustSubmitBtn').removeClass('btn-danger').addClass('btn-govt').html('<i class="bi bi-plus-circle me-1"></i>Log Stock In');
                    } else {
                        $('#adjustSubmitBtn').removeClass('btn-govt').addClass('btn-govt').css('background', 'var(--danger-color)').html('<i class="bi bi-dash-circle me-1"></i>Log Stock Out');
                    }

                    adjustModal.show();
                }
            }
        });
    });

    $('#adjustForm').submit(function(e) {
        e.preventDefault();
        $.ajax({
            url: 'index.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    adjustModal.hide();
                    showToast(response.message, 'success');
                    setTimeout(() => window.location.reload(), 1200);
                } else {
                    alert(response.message);
                }
            },
            error: function() {
                showToast('Adjustment execution error.', 'danger');
            }
        });
    });
});
</script>
</body>
</html>
