<?php
/**
 * Employee Management & Attendance – VFJ Defence Production Management & Monitoring System
 */

require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();

$error = '';
$success = '';

// Handle AJAX Attendance update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = sanitize($_POST['action']);

    if ($action === 'toggle_attendance') {
        requirePermission('manage_employees');

        $empId = sanitizeInt($_POST['employee_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'Present');
        $date = date('Y-m-d');

        if (!$empId || !in_array($status, ['Present', 'Absent', 'Leave'])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
            exit;
        }

        try {
            // Check if record exists
            $stmt = $db->prepare("SELECT id FROM attendance WHERE employee_id = ? AND date = ?");
            $stmt->execute([$empId, $date]);
            $attId = $stmt->fetchColumn();

            if ($attId) {
                // Update
                $update = $db->prepare("UPDATE attendance SET status = ?, clock_in = ?, clock_out = ? WHERE id = ?");
                $clockIn = ($status === 'Present') ? '09:00:00' : null;
                $clockOut = ($status === 'Present') ? '17:30:00' : null;
                $update->execute([$status, $clockIn, $clockOut, $attId]);
            } else {
                // Insert
                $insert = $db->prepare("INSERT INTO attendance (employee_id, date, status, clock_in, clock_out) VALUES (?, ?, ?, ?, ?)");
                $clockIn = ($status === 'Present') ? '09:00:00' : null;
                $clockOut = ($status === 'Present') ? '17:30:00' : null;
                $insert->execute([$empId, $date, $status, $clockIn, $clockOut]);
            }

            // Sync employees table status column
            $sync = $db->prepare("UPDATE employees SET attendance_status = ? WHERE id = ?");
            $sync->execute([$status, $empId]);

            logAudit('ATTENDANCE_SYNC', 'Employees', $empId, "Updated daily attendance status for Employee ID $empId to $status");
            echo json_encode(['status' => 'success', 'message' => 'Attendance status successfully updated.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
}

$pageTitle  = 'Employee Registry';
$activePage = 'employees';

// Fetch employees with departments
$employeesList = $db->query(
    "SELECT e.*, d.dept_name, d.dept_code,
            a.status AS today_status, a.clock_in, a.clock_out
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = CURDATE()
     ORDER BY e.employee_code ASC"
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
                    <h1><i class="bi bi-people-fill me-2 text-olive"></i><?= $pageTitle ?></h1>
                    <div class="page-subtitle">Track industrial supervisors, operators, daily shifts, and attendance rolls.</div>
                </div>
            </div>

            <!-- Employee Grid -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <span class="dashboard-card-title"><i class="bi bi-person-badge"></i>Registered Factory Employees</span>
                </div>
                <div class="dashboard-card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle" style="font-size:0.8rem;">
                            <thead>
                                <tr>
                                    <th>Employee ID</th>
                                    <th>Officer Name</th>
                                    <th>Department Shop</th>
                                    <th>Designation</th>
                                    <th>Contact Details</th>
                                    <th>Joining Date</th>
                                    <th>Shift Assignment</th>
                                    <th>Grade</th>
                                    <th>Leave Balance</th>
                                    <th>Today Attendance</th>
                                    <?php if (hasPermission('manage_employees')): ?>
                                        <th class="text-center d-print-none" style="width: 180px;">Mark Attendance</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($employeesList as $emp): 
                                    $initials = strtoupper(substr($emp['name'], 0, 1));
                                    $todayStatus = $emp['today_status'] ?? 'Present'; // default seed
                                ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($emp['employee_code']) ?></strong></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="user-avatar" style="width:30px; height:30px; font-size:0.8rem;"><?= $initials ?></div>
                                                <div>
                                                    <span style="font-weight:600;"><?= htmlspecialchars($emp['name']) ?></span>
                                                    <span class="d-block text-muted" style="font-size:0.68rem;">Status: <?= htmlspecialchars($emp['status']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($emp['dept_name']) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($emp['designation']) ?></span></td>
                                        <td>
                                            <span class="d-block"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($emp['phone']) ?></span>
                                            <span class="d-block text-muted" style="font-size:0.7rem;"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($emp['email']) ?></span>
                                        </td>
                                        <td><?= formatDate($emp['joining_date']) ?></td>
                                        <td><code><?= htmlspecialchars($emp['current_assignment']) ?></code></td>
                                        <td><code><?= htmlspecialchars($emp['salary_grade']) ?></code></td>
                                        <td><strong><?= htmlspecialchars($emp['leave_balance']) ?></strong> days</td>
                                        <td>
                                            <?php
                                            $attCls = 'bg-success';
                                            if ($todayStatus === 'Absent') $attCls = 'bg-danger';
                                            elseif ($todayStatus === 'Leave') $attCls = 'bg-warning text-dark';
                                            ?>
                                            <span class="badge <?= $attCls ?>"><?= $todayStatus ?></span>
                                            <?php if ($todayStatus === 'Present' && $emp['clock_in']): ?>
                                                <span class="d-block text-muted" style="font-size:0.65rem;">In: <?= $emp['clock_in'] ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <?php if (hasPermission('manage_employees')): ?>
                                            <td class="text-center d-print-none">
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-success attendance-btn" data-id="<?= $emp['id'] ?>" data-status="Present">P</button>
                                                    <button class="btn btn-outline-danger attendance-btn" data-id="<?= $emp['id'] ?>" data-status="Absent">A</button>
                                                    <button class="btn btn-outline-warning attendance-btn text-dark" data-id="<?= $emp['id'] ?>" data-status="Leave">L</button>
                                                </div>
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

        <?php require_once BASE_PATH . '/includes/footer.php'; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function() {
    $('.attendance-btn').click(function() {
        const empId = $(this).data('id');
        const status = $(this).data('status');
        
        $.ajax({
            url: 'index.php',
            type: 'POST',
            data: { action: 'toggle_attendance', employee_id: empId, status: status },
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
                showToast('Attendance logging failed.', 'danger');
            }
        });
    });
});
</script>
</body>
</html>
