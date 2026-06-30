<?php
/**
 * Header Include – VFJ Defence Production Management & Monitoring System
 * Vehicle Factory Jabalpur | AVNL | Ministry of Defence
 * 
 * Usage: require_once BASE_PATH . '/includes/header.php';
 * Expects: $pageTitle, $activePage variables set by including page.
 */

$unreadNotif = getUnreadNotificationCount();
$user        = $_SESSION['user'] ?? [];
$userInitial = strtoupper(substr($user['full_name'] ?? 'U', 0, 1));
$userName    = $user['rank_title'] ? trim($user['rank_title'] . ' ' . $user['full_name']) : ($user['full_name'] ?? 'User');
$userRole    = $user['role_name'] ?? '';
?>
<!-- ============================================================
     SITE HEADER
     ============================================================ -->
<header id="site-header">

    <!-- Sidebar Toggle Button -->
    <button class="btn-sidebar-toggle" id="sidebar-toggle" 
            title="Toggle Sidebar" aria-label="Toggle Sidebar">
        <i class="bi bi-list"></i>
    </button>

    <!-- Brand -->
    <div class="header-brand d-none d-lg-flex">
        <div style="width:38px;height:38px;background:var(--army-green);border-radius:50%;
                    display:flex;align-items:center;justify-content:center;
                    border:2px solid var(--gold);flex-shrink:0;">
            <svg width="22" height="22" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="50" cy="30" r="12" fill="#D4AF37"/>
                <rect x="35" y="44" width="30" height="4" rx="2" fill="#D4AF37"/>
                <path d="M20 48 Q50 90 80 48" stroke="#D4AF37" stroke-width="3" fill="none"/>
                <circle cx="30" cy="60" r="4" fill="#D4AF37"/>
                <circle cx="50" cy="68" r="4" fill="#D4AF37"/>
                <circle cx="70" cy="60" r="4" fill="#D4AF37"/>
            </svg>
        </div>
        <div class="header-title-block">
            <span class="app-title">VFJ – Defence Production System</span>
            <span class="org-name">Armoured Vehicles Nigam Limited | Ministry of Defence</span>
        </div>
    </div>

    <div class="header-divider d-none d-lg-block"></div>

    <!-- Spacer -->
    <div class="header-spacer"></div>

    <!-- Global Search -->
    <div class="header-search d-none d-sm-block">
        <form method="GET" action="<?= BASE_URL ?>/modules/vehicles/index.php">
            <i class="bi bi-search search-icon"></i>
            <input type="text" name="search" id="global-search" placeholder="Search vehicles, orders..." autocomplete="off">
        </form>
    </div>

    <!-- Date & Time -->
    <div class="header-datetime d-none d-md-flex">
        <span class="hdr-time live-time">--:--:--</span>
        <span class="hdr-date live-date">Loading...</span>
    </div>

    <!-- Notification Button -->
    <div class="header-actions" style="position:relative;">
        <button class="hdr-btn" id="notif-btn" title="Notifications" aria-label="Notifications">
            <i class="bi bi-bell"></i>
            <?php if ($unreadNotif > 0): ?>
                <span class="notif-count"><?= min($unreadNotif, 99) ?></span>
            <?php endif; ?>
        </button>

        <!-- Notification Dropdown -->
        <div id="notif-dropdown" style="display:none;position:absolute;top:46px;right:-10px;
             width:360px;background:var(--bg-card);border-radius:10px;border:1px solid var(--border-color);
             box-shadow:var(--shadow-lg);z-index:1050;overflow:hidden;">
            <div style="padding:12px 16px;background:var(--gunmetal);color:var(--gold-light);
                        font-size:0.82rem;font-weight:700;display:flex;align-items:center;
                        justify-content:space-between;border-bottom:1px solid var(--border-color);">
                <span><i class="bi bi-bell me-2"></i>Notifications</span>
                <span style="font-size:0.7rem;color:var(--gold-light);opacity:0.8;">Recent Alerts</span>
            </div>
            <div style="max-height: 320px; overflow-y: auto;">
            <?php
            try {
                $db   = getDB();
                $stmt = $db->prepare(
                    "SELECT * FROM notifications 
                     WHERE recipient_role='ALL' OR recipient_role=? OR recipient_user_id=?
                     ORDER BY created_at DESC LIMIT 6"
                );
                $stmt->execute([$user['role_code'] ?? '', $user['id'] ?? 0]);
                $notifList = $stmt->fetchAll();
            } catch (Exception $e) {
                $notifList = [];
            }

            $notifIcons = [
                'Low Stock'          => ['bi-exclamation-triangle-fill', '#E67E22'],
                'Production Delay'   => ['bi-clock-fill', '#C0392B'],
                'Machine Failure'    => ['bi-gear-wide-connected', '#8B0000'],
                'Rejected Vehicles'  => ['bi-x-circle-fill', '#C0392B'],
                'Pending Inspection' => ['bi-patch-check-fill', '#2471A3'],
                'Info'               => ['bi-info-circle-fill', '#1E8449'],
            ];

            if (empty($notifList)):
            ?>
                <div style="padding:24px;text-align:center;color:var(--text-muted);font-size:0.8rem;">
                    <i class="bi bi-check-all" style="font-size:2rem;color:var(--success-color);display:block;margin-bottom:8px;"></i>
                    No new alerts
                </div>
            <?php else:
                foreach ($notifList as $n):
                    [$icon, $color] = $notifIcons[$n['type']] ?? ['bi-bell-fill', '#708090'];
            ?>
                <div style="display:flex;padding:12px 16px;border-bottom:1px solid var(--border-subtle);gap:12px;
                            background:<?= $n['is_read'] ? 'transparent' : 'rgba(75,83,32,0.05)' ?>;">
                    <div style="background:<?= $color ?>22;width:32px;height:32px;border-radius:50%;
                                display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi <?= $icon ?>" style="color:<?= $color ?>;font-size:0.9rem;"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:0.8rem;font-weight:700;color:var(--text-primary);margin-bottom:2px;
                                    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($n['title']) ?></div>
                        <div style="font-size:0.72rem;color:var(--text-secondary);line-height:1.3;margin-bottom:4px;"><?= htmlspecialchars($n['message'] ?? '') ?></div>
                        <div style="font-size:0.65rem;color:var(--text-muted);"><i class="bi bi-clock me-1"></i><?= formatDateTime($n['created_at']) ?></div>
                    </div>
                </div>
            <?php endforeach;
            endif; ?>
            </div>
        </div>
    </div>

    <!-- User Profile -->
    <div class="header-divider d-none d-md-block"></div>

    <div class="header-user dropdown" data-bs-toggle="dropdown" aria-expanded="false">
        <div class="user-avatar"><?= $userInitial ?></div>
        <div class="user-info d-none d-md-flex">
            <span class="user-name" title="<?= htmlspecialchars($userName) ?>"><?= htmlspecialchars($userName) ?></span>
            <span class="user-role"><?= htmlspecialchars($userRole) ?></span>
        </div>
        <i class="bi bi-chevron-down ms-1 d-none d-md-block" style="font-size:0.65rem;color:var(--text-muted);"></i>
    </div>

    <!-- User Dropdown Menu -->
    <ul class="dropdown-menu dropdown-menu-end" 
        style="min-width:220px;font-size:0.82rem;background:var(--bg-card);border:1px solid var(--border-color);box-shadow:var(--shadow-lg);">
        <li>
            <div style="padding:12px 16px;border-bottom:1px solid var(--border-subtle);">
                <div style="font-weight:700;color:var(--army-green);"><?= htmlspecialchars($userName) ?></div>
                <div style="font-size:0.72rem;color:var(--text-muted);"><?= htmlspecialchars($user['designation'] ?? '') ?></div>
                <div style="font-size:0.7rem;color:var(--text-muted);margin-top:2px;">
                    <i class="bi bi-building me-1"></i><?= htmlspecialchars($user['dept_name'] ?? 'N/A') ?>
                </div>
                <div style="font-size:0.68rem;color:var(--olive-green);font-weight:600;margin-top:4px;">
                    <?= htmlspecialchars($user['employee_id'] ?? 'VFJ-EMP') ?>
                </div>
            </div>
        </li>
        <li><a class="dropdown-item" href="<?= BASE_URL ?>/modules/authentication/change_password.php"><i class="bi bi-key me-2"></i>Change Password</a></li>
        <li><hr class="dropdown-divider" style="border-color:var(--border-color);"></li>
        <li>
            <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/modules/authentication/logout.php"
               onclick="return confirm('Are you sure you want to logout from the Defence Portal?')">
                <i class="bi bi-box-arrow-right me-2"></i>Logout
            </a>
        </li>
    </ul>

</header>
<!-- END SITE HEADER -->
