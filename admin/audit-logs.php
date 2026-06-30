<?php
/**
 * System Audit Trail Logs – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../includes/auth.php';
requirePermission('manage_users');

$db = getDB();

$pageTitle  = 'Security Audit Logs';
$activePage = 'audit';

// Fetch audit logs with usernames and roles
$logsList = $db->query(
    "SELECT al.*, u.full_name, u.username, r.role_name
     FROM audit_logs al
     LEFT JOIN users u ON al.user_id = u.id
     LEFT JOIN roles r ON u.role_id = r.id
     ORDER BY al.created_at DESC LIMIT 100"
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
                    <h1><i class="bi bi-journal-text me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Audited record list of system logins, access violations, and database modifications.</div>
                </div>
                <button class="btn-govt" onclick="window.print();"><i class="bi bi-printer"></i> Print Audit Trail</button>
            </div>

            <!-- Audit Trail Table -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <span class="dashboard-card-title"><i class="bi bi-shield-check"></i>Access & Modifications Audit Log</span>
                </div>
                <div class="dashboard-card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0" id="audit-table" style="font-size:0.8rem;">
                            <thead>
                                <tr>
                                    <th>Timestamp</th>
                                    <th>Officer Name</th>
                                    <th>Username</th>
                                    <th>Security Role</th>
                                    <th>Action Type</th>
                                    <th>Module</th>
                                    <th>Description / Details</th>
                                    <th>IP Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logsList as $log): ?>
                                    <tr>
                                        <td><strong><?= formatDateTime($log['created_at']) ?></strong></td>
                                        <td><?= htmlspecialchars($log['full_name'] ?? 'System Process') ?></td>
                                        <td><code><?= htmlspecialchars($log['username'] ?? 'automated') ?></code></td>
                                        <td><?= htmlspecialchars($log['role_name'] ?? 'System Core') ?></td>
                                        <td>
                                            <?php
                                            $actCls = 'bg-secondary';
                                            if ($log['action'] === 'LOGIN') $actCls = 'bg-success';
                                            elseif ($log['action'] === 'LOGIN_FAILED') $actCls = 'bg-danger';
                                            elseif ($log['action'] === 'CREATE_VEHICLE') $actCls = 'bg-info';
                                            elseif ($log['action'] === 'DELETE_VEHICLE' || $log['action'] === 'DELETE_ORDER') $actCls = 'bg-danger';
                                            ?>
                                            <span class="badge <?= $actCls ?>"><?= htmlspecialchars($log['action']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($log['module']) ?></td>
                                        <td><?= htmlspecialchars($log['description']) ?></td>
                                        <td><code class="text-muted"><?= htmlspecialchars($log['ip_address']) ?></code></td>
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

</body>
</html>
