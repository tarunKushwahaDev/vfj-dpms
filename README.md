# Vehicle Factory Jabalpur (VFJ) – Defence Production Management & Monitoring System

A modern, enterprise-grade Government MIS / Production Monitoring System designed for Vehicle Factory Jabalpur (Ministry of Defence, Government of India), manufactured by Armoured Vehicles Nigam Limited (AVNL). 

This portal provides live tracking of vehicle assembly stages, inventory transactions, machine health status, employees directory, digital QC inspections sign-offs, security audit trails, and data export reporting.

---

## 🛠️ Technology Stack
* **Backend:** PHP 8+ (using PDO Prepared Statements)
* **Database:** MySQL 8.0+ / MariaDB (Normalized Schema with foreign key constraints and indexes)
* **Frontend:** HTML5, Vanilla CSS3 (Military Aesthetics Palette), Bootstrap 5, Javascript (ES6), jQuery, AJAX
* **Libraries:** Chart.js (Interactive widgets), DataTables, Font Awesome Icons, SweetAlert2
* **Server:** Apache (XAMPP / LAMP / WAMP environment)

---

## 📂 MVC & Modular Directory Structure
```
vehicle_factory/
├── assets/
│   ├── css/
│   │   ├── style.css             # Primary application stylesheet (Army theme variables)
│   │   └── login.css             # Indian Army themed login panels styles
│   └── js/
│       └── app.js                # Dynamic clocks, session activity timer, AJAX dialogs
├── config/
│   └── database.php              # Central DB connector class with environment guards
├── includes/
│   ├── header.php                # System topbar, notifications logs loader
│   ├── footer.php                # Classified information copyright indicators
│   ├── sidebar.php               # Secure role-based navigation sidebar
│   ├── navbar.php                # Collapsible mobile header elements
│   ├── auth.php                  # Inactivity gates & user deactivation checker
│   └── functions.php             # Badge render helpers, CSRF validators, audit log writers
├── modules/
│   ├── dashboard/
│   │   └── index.php             # Charts container, active KPI metrics, notification rolls
│   ├── vehicles/
│   │   ├── index.php             # DataTable fleet directory, dynamic barcode, delete actions
│   │   ├── add.php               # Vehicle specification addition
│   │   ├── edit.php              # Stage transitions manager, supervisor assignments
│   │   └── view.php              # Horizontal timeline trackers and stage histories
│   ├── production/
│   │   ├── index.php             # Manufacturing workload list, work order mod sliders
│   │   └── machines.php          # Outage monitor, health parameters adjust, logs
│   ├── inventory/
│   │   └── index.php             # Quantity balance bars, Stock In/Out adjustment triggers
│   ├── employees/
│   │   └── index.php             # Officer directories, shift roles, live attendance mark
│   ├── quality/
│   │   ├── index.php             # DQAE trials and QC batch clearance rolls
│   │   └── inspect.php           # Defect register, corrective actions, sign-off signature
│   ├── reports/
│   │   └── index.php             # Print compile panels, dynamic CSV table downloads
│   ├── analytics/
│   │   └── index.php             # Performance widgets (Plan vs Actual trend line, Pie ratio)
│   └── authentication/
│       ├── login.php             # Mathematical CAPTCHA protected login portal
│       ├── logout.php            # Active session terminator
│       └── change_password.php   # Account credential modifier
├── admin/
│   ├── users.php                 # Accounts toggling and role reassignment controls
│   ├── audit-logs.php            # Security activity log listing
│   └── settings.php              # Configuration updater & dynamic backup downloader
├── index.php                     # Entrypoint router
├── database.sql                  # 24 tables normalized schema & rich seed data
└── README.md                     # Technical documentation
```

---

## 🔑 Login & Role Authorization Matrix
All seeded test accounts use the default password: **`password`**

| Username | Rank & Officer Name | Primary Role | Assigned Shop / Department | Access Permissions |
| :--- | :--- | :--- | :--- | :--- |
| **`admin`** | Mr. System Administrator | Administrator | Information Technology | Full administrative overrides & database tools |
| **`prod_mgr`** | Col. Rajesh Kumar Sharma | Production Manager | Assembly Shop | Manage vehicles, orders, inventory, quality, employees |
| **`prod_off`** | Lt. Col. Anil Singh Thakur | Production Officer | Body Shop & Welding | Track schedules, edit orders, quality reviews, reports |
| **`qual_off`** | Maj. Suresh Verma | Quality Officer | Quality Control & DQAE | Log vehicle inspections, sign clearances, view reports |
| **`store_off`** | Sh. Ramesh Chandra Gupta | Store Officer | Store & Inventory Control | Log raw material inventory Adjustments (Stock In/Out) |
| **`super_01`** | Sh. Amarjit Singh | Floor Supervisor | Assembly Shop | Supervisor oversight of vehicle assembly and schedules |
| **`oper_01`** | Sh. Amit Mishra | CNC Operator | Machine Shop | Equipment run metrics logging, log machine startups |
| **`viewer_01`** | Sh. Rakesh Pandey | General Viewer | Administration | Read-only executive dashboards and compiled reports |

---

## 🚀 Installation & Local Hosting Guide (XAMPP)

1. **Clone/Copy Project:**
   Extract or move the `vehicle_factory/` folder directory inside your local XAMPP web root directory, typically:
   ```bash
   C:\xampp\htdocs\vehicle_factory\
   ```

2. **Initialize Database:**
   * Start **Apache** and **MySQL** services via the XAMPP Control Panel.
   * Open your browser and navigate to the database manager (phpMyAdmin): [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
   * Click **New** to create a database named `vfj_dpms`.
   * Select the `vfj_dpms` database, click **Import** tab at the top menu.
   * Choose the `database.sql` file located inside the `vehicle_factory/` directory and click **Import / Go**.
   * (Alternatively, run the SQL script via terminal shell: `mysql -u root -p vfj_dpms < database.sql`).

3. **Configure Database Connection:**
   Open [config/database.php](file:///c:/Users/Acer/Desktop/vocational%20training%20round%202%20term2/vehicle_factory/config/database.php) in your editor. Ensure the connection settings align with your MySQL host parameters:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_PORT', '3306');
   define('DB_NAME', 'vfj_dpms');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Add password if configured on localhost
   ```

4. **Launch Application:**
   Open your browser and navigate to the local server hosting URL path:
   [http://localhost/vehicle_factory/](http://localhost/vehicle_factory/)

---

## 🔒 Security Measures Implemented
* **SQL Injection Prevention:** Enforced PDO driver prepared statements globally with typed values.
* **CSRF Token Guards:** Embedded hidden cryptographically random validation hashes in all forms.
* **Password Hashing:** Stored credentials utilizing strong `PASSWORD_BCRYPT` algorithms.
* **Authentication Security Checks:** Added a dynamic mathematical CAPTCHA question to shield sign-in pages from automated brute-forcing.
* **Session Inactivity Lifespans:** Revokes active sessions after 30 minutes of idle state. Warns users 2 minutes before termination.
* **Classified Auditing Logs:** Records all core database alterations with timestamp records, officer IDs, and client IP addresses in the `audit_logs` table.
