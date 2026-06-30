<?php
/**
 * Home Page – VFJ Defence Production Management & Monitoring System
 * Vehicle Factory Jabalpur | AVNL | Ministry of Defence | Government of India
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$isLoggedIn = !empty($_SESSION['user']['id']);
$db = getDB();

// Fetch live statistics for the public dashboard widgets
$stats = getDashboardStats();

// Fetch recent public production updates
$recentUpdates = $db->query(
    "SELECT po.order_number, v.vehicle_name, v.vehicle_code, po.quantity, po.status, po.updated_at
     FROM production_orders po
     JOIN vehicles v ON po.vehicle_id = v.id
     ORDER BY po.updated_at DESC LIMIT 3"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Factory Jabalpur (VFJ) – Production Information System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --olive-green:      #556B2F;
            --army-green:       #4B5320;
            --dark-green:       #2D3B1A;
            --gold:             #B8952A;
            --gold-light:       #D4AF37;
            --steel-gray:       #708090;
            --gunmetal:         #2C3539;
            --dark-gunmetal:    #1E2628;
            --bg-body:          #F0F2F0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            background-image: 
                linear-gradient(rgba(75, 83, 32, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(75, 83, 32, 0.03) 1px, transparent 1px);
            background-size: 20px 20px;
            color: #1A2228;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Top Orange/White/Green Stripe representing national flag colors */
        .national-stripe {
            height: 6px;
            background: linear-gradient(90deg, #FF9933 0%, #FFFFFF 50%, #128807 100%);
        }

        /* Premium Top Government Header */
        .gov-banner {
            background-color: var(--dark-gunmetal);
            border-bottom: 2px solid var(--gold);
            padding: 12px 24px;
            color: #ECEFF1;
        }

        .gov-logo {
            width: 50px;
            height: 50px;
            background: var(--army-green);
            border: 2px solid var(--gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .gov-logo svg {
            width: 28px;
            height: 28px;
            fill: var(--gold-light);
        }

        .brand-text-main {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--gold-light);
            letter-spacing: 0.5px;
            margin: 0;
        }

        .brand-text-sub {
            font-size: 0.72rem;
            color: #B0BEC5;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Navigation Menu bar */
        .navbar-custom {
            background-color: var(--gunmetal);
            border-bottom: 3px solid var(--army-green);
            padding: 8px 16px;
        }

        .navbar-custom .nav-link {
            color: #CFD8DC;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 8px 16px !important;
            transition: all 0.2s;
            text-transform: uppercase;
        }

        .navbar-custom .nav-link:hover,
        .navbar-custom .nav-link.active {
            color: var(--gold-light);
            background-color: rgba(255, 255, 255, 0.05);
            border-radius: 4px;
        }

        .navbar-custom .btn-login {
            background: linear-gradient(135deg, var(--army-green), var(--olive-green));
            color: #fff;
            border: 1px solid var(--gold);
            font-size: 0.8rem;
            font-weight: 700;
            padding: 6px 20px;
            border-radius: 4px;
            text-transform: uppercase;
        }

        .navbar-custom .btn-login:hover {
            background: var(--gold);
            color: #000;
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, rgba(45, 59, 26, 0.95) 0%, rgba(75, 83, 32, 0.9) 100%),
                        url('https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&q=80&w=1200') center/cover no-repeat;
            color: #fff;
            padding: 60px 0;
            border-bottom: 4px solid var(--gold);
            position: relative;
            overflow: hidden;
        }

        /* Low opacity vehicle watermark background */
        .hero-section::after {
            content: '';
            position: absolute;
            bottom: -20px;
            right: 20px;
            width: 300px;
            height: 200px;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" fill="none" stroke="rgba(255,255,255,0.04)" stroke-width="2"><path d="M10 60 H90 V75 H10 Z M25 75 A8 8 0 1 0 25 91 A8 8 0 1 0 25 75 Z M75 75 A8 8 0 1 0 75 91 A8 8 0 1 0 75 75 Z M30 60 L40 40 H70 L80 60 Z"/></svg>') no-repeat;
            background-size: contain;
            pointer-events: none;
        }

        .hero-title {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--gold-light);
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
            margin-bottom: 12px;
        }

        .hero-subtitle {
            font-size: 1.1rem;
            color: #ECEFF1;
            margin-bottom: 24px;
            max-width: 700px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .stat-card-custom {
            background: rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(212, 175, 55, 0.2);
            border-radius: 8px;
            padding: 16px;
            backdrop-filter: blur(5px);
            transition: all 0.3s;
        }

        .stat-card-custom:hover {
            transform: translateY(-3px);
            border-color: var(--gold);
            background: rgba(0, 0, 0, 0.35);
        }

        .stat-num {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--gold-light);
            line-height: 1.2;
        }

        .stat-name {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #CFD8DC;
            margin-top: 4px;
        }

        /* Section Cards styling */
        .main-card {
            background-color: #fff;
            border: 1px solid #D8DDE3;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .main-card-header {
            background-color: var(--gunmetal);
            color: var(--gold-light);
            font-weight: 700;
            padding: 14px 20px;
            border-bottom: 2px solid var(--army-green);
        }

        .main-card-body {
            padding: 20px;
        }

        /* Footer */
        .gov-footer {
            background-color: var(--dark-gunmetal);
            border-top: 3px solid var(--gold);
            color: #CFD8DC;
            padding: 40px 24px;
            font-size: 0.8rem;
            margin-top: auto;
        }

        .footer-logo svg {
            width: 36px;
            height: 36px;
            fill: var(--gold-light);
        }

        .footer-links a {
            color: #B0BEC5;
            text-decoration: none;
            display: inline-block;
            margin-right: 20px;
            transition: color 0.2s;
        }

        .footer-links a:hover {
            color: var(--gold-light);
        }
    </style>
</head>
<body>

    <!-- National Flag Color Stripe -->
    <div class="national-stripe"></div>

    <!-- Official Government Emblem Banner -->
    <div class="gov-banner d-flex align-items-center gap-3">
        <div class="gov-logo">
            <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                <circle cx="50" cy="30" r="12"/>
                <rect x="35" y="44" width="30" height="4" rx="2"/>
                <path d="M20 48 Q50 90 80 48" stroke="#D4AF37" stroke-width="3" fill="none"/>
                <circle cx="30" cy="60" r="4"/>
                <circle cx="50" cy="68" r="4"/>
                <circle cx="70" cy="60" r="4"/>
            </svg>
        </div>
        <div>
            <h1 class="brand-text-main">VEHICLE FACTORY JABALPUR (VFJ)</h1>
            <p class="brand-text-sub">Armoured Vehicles Nigam Limited (AVNL) · Ministry of Defence · Govt. of India</p>
        </div>
    </div>

    <!-- Top Navigation Menu Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#vfjNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="vfjNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link active" href="#"><i class="bi bi-house-door-fill me-1"></i>Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#" onclick="alert('Login required to access secure operational databases.')">Vehicles</a></li>
                    <li class="nav-item"><a class="nav-link" href="#" onclick="alert('Login required to access production schedules.')">Production</a></li>
                    <li class="nav-item"><a class="nav-link" href="#" onclick="alert('Login required to access stores inventory logs.')">Inventory</a></li>
                    <li class="nav-item"><a class="nav-link" href="#" onclick="alert('Access is restricted to authorized officers.')">MIS Reports</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">About VFJ</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                </ul>
                <div class="d-flex">
                    <?php if ($isLoggedIn): ?>
                        <a href="<?= BASE_URL ?>/modules/dashboard/index.php" class="btn btn-login"><i class="bi bi-speedometer2 me-1"></i>Command Panel</a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/modules/authentication/login.php" class="btn btn-login"><i class="bi bi-shield-lock-fill me-1"></i>Secure Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section with animated statistics grids -->
    <section class="hero-section">
        <div class="container text-center text-lg-start">
            <div class="row align-items-center">
                <div class="col-lg-7 mb-4 mb-lg-0">
                    <h2 class="hero-title">Defence Production Management System</h2>
                    <p class="hero-subtitle">Official manufacturing command & monitoring portal. This secure system coordinates live chassis assembly stages, material stores allocations, and DQAE trial checklists.</p>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <?php if ($isLoggedIn): ?>
                            <a href="<?= BASE_URL ?>/modules/dashboard/index.php" class="btn btn-govt py-2 px-4"><i class="bi bi-speedometer2 me-2"></i>Go to Command Dashboard</a>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/modules/authentication/login.php" class="btn btn-govt py-2 px-4"><i class="bi bi-shield-lock-fill me-2"></i>Access Secure Console</a>
                        <?php endif; ?>
                        <a href="#about" class="btn-govt-outline py-2 px-4 text-white border-white">Learn More</a>
                    </div>
                </div>
                <!-- Public statistics values grids -->
                <div class="col-lg-5">
                    <h5 class="text-white border-bottom border-secondary pb-2 mb-3" style="font-weight:700;"><i class="bi bi-activity me-1 text-gold"></i>LIVE BATCH SUMMARY</h5>
                    <div class="stats-grid">
                        <div class="stat-card-custom">
                            <div class="stat-num"><?= $stats['total_vehicles'] ?></div>
                            <div class="stat-name">Total Vehicles Built</div>
                        </div>
                        <div class="stat-card-custom">
                            <div class="stat-num"><?= $stats['vehicles_assembly'] ?></div>
                            <div class="stat-name">Under Assembly</div>
                        </div>
                        <div class="stat-card-custom">
                            <div class="stat-num"><?= $stats['completed_orders'] ?></div>
                            <div class="stat-name">Completed Batches</div>
                        </div>
                        <div class="stat-card-custom">
                            <div class="stat-num"><?= $stats['pending_orders'] ?></div>
                            <div class="stat-name">Pending Workloads</div>
                        </div>
                        <div class="stat-card-custom">
                            <div class="stat-num"><?= $stats['employees_present'] ?></div>
                            <div class="stat-name">Floor Workforce</div>
                        </div>
                        <div class="stat-card-custom">
                            <div class="stat-num"><?= $stats['production_efficiency'] ?>%</div>
                            <div class="stat-name">Factory Efficiency</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content Container -->
    <div class="container my-5">
        <div class="row">
            <!-- Left Side: Factory Info and updates -->
            <div class="col-lg-8">
                <!-- Recent Updates -->
                <div class="main-card">
                    <div class="main-card-header">
                        <i class="bi bi-info-circle me-1"></i>RECENT PRODUCTION UPDATES
                    </div>
                    <div class="main-card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($recentUpdates as $upd): ?>
                                <div class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h6 class="mb-0" style="font-weight:700; color:var(--army-green);">Order: <?= htmlspecialchars($upd['order_number']) ?></h6>
                                        <span class="badge bg-success"><?= htmlspecialchars($upd['status']) ?></span>
                                    </div>
                                    <p class="mb-1" style="font-size:0.85rem; color:#4A5568;">Vehicle Model: <strong><?= htmlspecialchars($upd['vehicle_name']) ?> (<?= htmlspecialchars($upd['vehicle_code']) ?>)</strong> - Target Quantity: <?= htmlspecialchars($upd['quantity']) ?> units.</p>
                                    <small class="text-muted" style="font-size:0.75rem;"><i class="bi bi-clock me-1"></i>Last Updated: <?= formatDateTime($upd['updated_at']) ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Factory Profile -->
                <div class="main-card" id="about">
                    <div class="main-card-header">
                        <i class="bi bi-building me-1"></i>ABOUT VEHICLE FACTORY JABALPUR
                    </div>
                    <div class="main-card-body">
                        <p>Vehicle Factory Jabalpur (VFJ), established in 1969, is a premier dedicated automotive manufacturing unit under **Armoured Vehicles Nigam Limited (AVNL)**, a Government of India Public Sector Undertaking under the **Ministry of Defence**.</p>
                        <p>VFJ plays a key role in the self-reliance of Indian Armed forces by manufacturing military utility trucks, Mine Protected Vehicles (MPV), bulletproof platforms, and providing overhaul assemblies of T-90S and BMP-II combat platforms. Our facility is equipped with automated CNC machine shops, advanced assembly halls, and certified DQAE QA ranges.</p>
                    </div>
                </div>
            </div>

            <!-- Right Side: Contact info & Quick Links -->
            <div class="col-lg-4">
                <div class="main-card" id="contact">
                    <div class="main-card-header">
                        <i class="bi bi-telephone-inbound me-1"></i>OFFICIAL DIRECTORY
                    </div>
                    <div class="main-card-body" style="font-size:0.85rem;">
                        <p><strong>General Office:</strong><br><i class="bi bi-geo-alt me-2 text-olive"></i>VFJ Estate, Jabalpur, M.P. - 482009</p>
                        <p><strong>IT Division Helpdesk:</strong><br><i class="bi bi-envelope me-2 text-olive"></i>helpdesk@vfj.gov.in<br><i class="bi bi-telephone me-2 text-olive"></i>0761-2702200 (Ext. 102)</p>
                        <p><strong>Security Operations Room:</strong><br><i class="bi bi-shield-exclamation me-2 text-danger"></i>0761-2702100 (Emergency Line)</p>
                    </div>
                </div>

                <div class="main-card">
                    <div class="main-card-header">
                        <i class="bi bi-shield-fill-exclamation me-1"></i>SECURITY ADVISORY
                    </div>
                    <div class="main-card-body" style="font-size:0.8rem; background:#FFF9C4; color:#5D4037; border-radius: 4px;">
                        <p class="mb-0">This portal coordinates classified defence industrial schedules. All navigation transactions are monitored by network firewalls. Unauthorized login attempts are tracked and will be reported to security command teams.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Official Government Footer -->
    <footer class="gov-footer">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 mb-3 mb-md-0 text-center text-md-start">
                    <div class="d-flex align-items-center justify-content-center justify-content-md-start gap-2 mb-2">
                        <div class="footer-logo">
                            <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="50" cy="30" r="12"/>
                                <rect x="35" y="44" width="30" height="4" rx="2"/>
                                <path d="M20 48 Q50 90 80 48" stroke="#D4AF37" stroke-width="3" fill="none"/>
                            </svg>
                        </div>
                        <span style="font-weight:700; color:var(--gold-light);">Vehicle Factory Jabalpur</span>
                    </div>
                    <p class="mb-0 text-muted" style="font-size:0.75rem;">© <?= date('Y') ?> VFJ – Armoured Vehicles Nigam Limited. All Rights Reserved.<br>Ministry of Defence, Government of India.</p>
                </div>
                <div class="col-md-6 text-center text-md-end footer-links">
                    <a href="#">Privacy Policy</a>
                    <a href="#">Terms & Conditions</a>
                    <a href="#">Security Policy</a>
                    <a href="#contact">Emergency Contact</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
