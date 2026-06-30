<?php
/**
 * User Accounts Management – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../includes/auth.php';
requirePermission('manage_users');

$db = getDB();

$error = '';
$success = '';

// Handle AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = sanitize($_POST['action']);

    if ($action === 'toggle_status') {
        $userId = sanitizeInt($_POST['user_id'] ?? 0);
        $status = sanitizeInt($_POST['status'] ?? 1);

        if ($userId === (int)$_SESSION['user']['id']) {
            echo json_encode(['status' => 'error', 'message' => 'Security restriction. Cannot deactivate your own session account.']);
            exit;
        }

        try {
            $stmt = $db->prepare("UPDATE users SET is_active = ? WHERE id = ?");
            $stmt->execute([$status, $userId]);
            
            $statusLabel = $status ? 'Activated' : 'Deactivated';
            logAudit('USER_STATUS', 'Admin Panel', $userId, "$statusLabel user login account ID: $userId");
            
            echo json_encode(['status' => 'success', 'message' => "User account successfully $statusLabel."]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    if ($action === 'change_role') {
        $userId = sanitizeInt($_POST['user_id'] ?? 0);
        $roleId = sanitizeInt($_POST['role_id'] ?? 0);

        if (!$userId || !$roleId) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
            exit;
        }

        try {
            $stmt = $db->prepare("UPDATE users SET role_id = ? WHERE id = ?");
            $stmt->execute([$roleId, $userId]);

            logAudit('USER_ROLE', 'Admin Panel', $userId, "Updated role mapping for user ID $userId to Role $roleId");
            echo json_encode(['status' => 'success', 'message' => 'User role successfully updated.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
}

$pageTitle  = 'User Accounts Management';
$activePage = 'users';

// Fetch users with roles and departments
$usersList = $db->query(
    "SELECT u.*, r.role_name, d.dept_name 
     FROM users u
     JOIN roles r ON u.role_id = r.id
     LEFT JOIN departments d ON u.department_id = d.id
     ORDER BY u.id ASC"
)->fetchAll();

// Fetch roles for select dropdown
$rolesList = $db->query("SELECT id, role_name FROM roles ORDER BY id ASC")->fetchAll();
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
            <div class="page-header">
                <div class="page-title-block">
                    <h1><i class="bi bi-people me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Configure portal accounts, assign system roles, and revoke access keys.</div>
                </div>
            </div>

            <!-- Users Directory -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <span class="dashboard-card-title"><i class="bi bi-people-fill"></i>Login Accounts Directory</span>
                </div>
                <div class="dashboard-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0" style="font-size:0.8rem;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Full Name</th>
                                    <th>Username</th>
                                    <th>Designation / Department</th>
                                    <th>Email / Phone</th>
                                    <th>Last Login</th>
                                    <th>Security Role</th>
                                    <th>Account Status</th>
                                    <th class="text-center" style="width: 150px;">Account Operations</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usersList as $u): 
                                    $initials = strtoupper(substr($u['full_name'], 0, 1));
                                ?>
                                    <tr>
                                        <td><?= $u['id'] ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="user-avatar" style="width:28px; height:28px; font-size:0.75rem;"><?= $initials ?></div>
                                                <div>
                                                    <strong><?= htmlspecialchars($u['rank_title'] . ' ' . $u['full_name']) ?></strong>
                                                    <span class="d-block text-muted" style="font-size:0.68rem;">ID: <?= htmlspecialchars($u['employee_id'] ?? 'N/A') ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                                        <td>
                                            <?= htmlspecialchars($u['designation']) ?>
                                            <span class="d-block text-muted" style="font-size:0.68rem;"><?= htmlspecialchars($u['dept_name'] ?? 'N/A') ?></span>
                                        </td>
                                        <td>
                                            <span class="d-block"><?= htmlspecialchars($u['email']) ?></span>
                                            <span class="d-block text-muted" style="font-size:0.68rem;"><?= htmlspecialchars($u['phone']) ?></span>
                                        </td>
                                        <td><?= $u['last_login'] ? formatDateTime($u['last_login']) : '<span class="text-muted">Never Logged In</span>' ?></td>
                                        <td>
                                            <!-- Role Changer Select -->
                                            <select class="form-select form-select-sm role-changer-select" data-id="<?= $u['id'] ?>" style="font-size:0.72rem; width:140px; padding:2px 8px;">
                                                <?php foreach ($rolesList as $role): ?>
                                                    <option value="<?= $role['id'] ?>" <?= ($u['role_id'] == $role['id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($role['role_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <?php if ($u['is_active']): ?>
                                                <span class="status-badge badge-active">Active</span>
                                            <?php else: ?>
                                                <span class="status-badge badge-cancelled">Suspended</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($u['id'] === (int)$_SESSION['user']['id']): ?>
                                                <button class="btn btn-secondary btn-sm" disabled style="font-size:0.7rem;">Your Session</button>
                                            <?php else: ?>
                                                <?php if ($u['is_active']): ?>
                                                    <button class="btn btn-outline-danger btn-sm toggle-status-btn" data-id="<?= $u['id'] ?>" data-status="0" style="font-size:0.7rem;"><i class="bi bi-slash-circle me-1"></i>Suspend</button>
                                                <?php else: ?>
                                                    <button class="btn btn-outline-success btn-sm toggle-status-btn" data-id="<?= $u['id'] ?>" data-status="1" style="font-size:0.7rem;"><i class="bi bi-check-circle me-1"></i>Activate</button>
                                                <?php endif; ?>
                                            <?php endif; ?>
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
    // Toggle Status
    $('.toggle-status-btn').click(function() {
        const id = $(this).data('id');
        const status = $(this).data('status');
        const promptText = (status === 1) ? 'activate this user account?' : 'suspend this user account access?';
        
        confirmAction('Are you sure you want to ' + promptText, function() {
            $.ajax({
                url: 'users.php',
                type: 'POST',
                data: { action: 'toggle_status', user_id: id, status: status },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        showToast(response.message, 'success');
                        setTimeout(() => window.location.reload(), 800);
                    } else {
                        showToast(response.message, 'danger');
                    }
                },
                error: function() {
                    showToast('Status operation failed.', 'danger');
                }
            });
        });
    });

    // Change Role
    $('.role-changer-select').change(function() {
        const id = $(this).data('id');
        const roleId = $(this).val();
        
        $.ajax({
            url: 'users.php',
            type: 'POST',
            data: { action: 'change_role', user_id: id, role_id: roleId },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    showToast(response.message, 'success');
                } else {
                    showToast(response.message, 'danger');
                }
            },
            error: function() {
                showToast('Role change error.', 'danger');
            }
        });
    });
});
</script>
</body>
</html>
