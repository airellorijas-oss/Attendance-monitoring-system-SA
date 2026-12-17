<?php
/**
 * Database Setup & Auto-Migration Script
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

// Set Philippine Standard Time (PST GMT+8) as system-wide default timezone
date_default_timezone_set('Asia/Manila');

$is_cli = (php_sapi_name() === 'cli');

// Read database settings from environment variables when hosted (Railway, etc.).
// If the variables are not set, use the local XAMPP defaults.
function env_value($key) {
    $value = getenv($key);
    if ($value === false || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? '';
    }
    return $value;
}

$db_host = '127.0.0.1';
$db_port = '3306';
$db_name = 'sa_attendance_db';
$db_user = 'root';
$db_pass = '';

// Railway MySQL provides MYSQL_URL (or MYSQLHOST, MYSQLPORT, MYSQLDATABASE, MYSQLUSER, MYSQLPASSWORD)
$db_url = env_value('MYSQL_URL') ?: env_value('DATABASE_URL');
if ($db_url !== '') {
    $u = parse_url($db_url);
    if ($u !== false) {
        $db_host = $u['host'] ?? $db_host;
        $db_port = isset($u['port']) ? (string)$u['port'] : $db_port;
        $db_name = isset($u['path']) ? ltrim($u['path'], '/') : $db_name;
        $db_user = isset($u['user']) ? urldecode($u['user']) : $db_user;
        $db_pass = isset($u['pass']) ? urldecode($u['pass']) : $db_pass;
    }
}
$db_host = env_value('MYSQLHOST') ?: (env_value('DB_HOST') ?: $db_host);
$db_port = env_value('MYSQLPORT') ?: (env_value('DB_PORT') ?: $db_port);
$db_name = env_value('MYSQLDATABASE') ?: (env_value('DB_NAME') ?: $db_name);
$db_user = env_value('MYSQLUSER') ?: (env_value('DB_USER') ?: $db_user);
$db_pass = env_value('MYSQLPASSWORD') ?: (env_value('DB_PASS') ?: $db_pass);

$messages = [];
$success = true;

// Helper to check and add column if missing
function ensureColumn($pdo, $table, $column, $definition, &$messages) {
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
        $stmt->execute([$column]);
        if ($stmt->rowCount() === 0) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            $messages[] = "Added missing column `{$column}` to `{$table}`.";
            return true;
        }
    } catch (Exception $e) {
        $messages[] = "Notice on `{$table}`.`{$column}`: " . $e->getMessage();
    }
    return false;
}

try {
    $pdo = null;

    // 1. Try to connect to the database directly.
    //    This works on hosted databases (like Railway) where the database already exists.
    try {
        $pdo = new PDO("mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4", $db_user, $db_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $messages[] = "Database `{$db_name}` verified/created successfully.";
    } catch (PDOException $e) {
        // 2. Database does not exist yet (local XAMPP). Create it, then connect.
        if ($e->getCode() != 1049) {
            throw $e;
        }
        $pdo_root = new PDO("mysql:host={$db_host};port={$db_port};charset=utf8mb4", $db_user, $db_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $pdo_root->exec("CREATE DATABASE IF NOT EXISTS `{$db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        $messages[] = "Database `{$db_name}` verified/created successfully.";

        $pdo = new PDO("mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4", $db_user, $db_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
    }

    // Optional Clean Reset if requested via GET parameter ?reset=1
    if (isset($_GET['reset']) && $_GET['reset'] == '1') {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
        $pdo->exec("DROP TABLE IF EXISTS `attendance_records`;");
        $pdo->exec("DROP TABLE IF EXISTS `audit_logs`;");
        $pdo->exec("DROP TABLE IF EXISTS `system_settings`;");
        $pdo->exec("DROP TABLE IF EXISTS `users`;");
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
        $messages[] = "⚠️ Existing tables dropped for a clean re-installation.";
    }

    // 3. Create users table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `users` (
            `user_id` INT AUTO_INCREMENT PRIMARY KEY,
            `student_id` VARCHAR(50) NULL UNIQUE,
            `username` VARCHAR(50) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `full_name` VARCHAR(150) NOT NULL,
            `email` VARCHAR(150) NOT NULL,
            `course_year` VARCHAR(100) DEFAULT 'BSIT',
            `role` ENUM('admin', 'sa') DEFAULT 'sa',
            `status` ENUM('pending', 'approved', 'rejected', 'terminated') DEFAULT 'pending',
            `lab_assigned` VARCHAR(100) DEFAULT 'Computer Laboratory (Main)',
            `approved_at` DATETIME NULL,
            `approved_by` INT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // AUTO-MIGRATE: Ensure existing users table has all required columns
    ensureColumn($pdo, 'users', 'student_id', "VARCHAR(50) NULL UNIQUE AFTER `user_id`", $messages);
    ensureColumn($pdo, 'users', 'course_year', "VARCHAR(100) DEFAULT 'BSIT' AFTER `email`", $messages);
    ensureColumn($pdo, 'users', 'lab_assigned', "VARCHAR(100) DEFAULT 'Computer Laboratory (Main)' AFTER `status`", $messages);
    ensureColumn($pdo, 'users', 'approved_at', "DATETIME NULL AFTER `lab_assigned`", $messages);
    ensureColumn($pdo, 'users', 'approved_by', "INT NULL AFTER `approved_at`", $messages);

    // Ensure password length is 255 for modern bcrypt hashes
    try {
        $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `password` VARCHAR(255) NOT NULL");
        $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'sa') DEFAULT 'sa'");
        $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `status` ENUM('pending', 'approved', 'rejected', 'terminated') DEFAULT 'pending'");
    } catch (Exception $e) {
        // Silently continue if already matching
    }
    $messages[] = "Table `users` verified and migrated with all required columns.";

    // 4. Create attendance_records table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `attendance_records` (
            `record_id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `date` DATE NOT NULL,
            `clock_in_time` TIME NOT NULL,
            `clock_out_time` TIME NULL,
            `session_type` ENUM('AM', 'PM') NOT NULL,
            `status` ENUM('present', 'late', 'absent') DEFAULT 'present',
            `total_minutes` INT DEFAULT 0,
            `auto_closed` TINYINT(1) DEFAULT 0,
            `admin_edited` TINYINT(1) DEFAULT 0,
            `edited_by` INT NULL,
            `notes` TEXT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX (`user_id`),
            INDEX (`date`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // AUTO-MIGRATE: Ensure existing attendance_records table has all required columns
    ensureColumn($pdo, 'attendance_records', 'session_type', "ENUM('AM', 'PM') NOT NULL DEFAULT 'AM' AFTER `clock_out_time`", $messages);
    ensureColumn($pdo, 'attendance_records', 'total_minutes', "INT DEFAULT 0 AFTER `status`", $messages);
    ensureColumn($pdo, 'attendance_records', 'auto_closed', "TINYINT(1) DEFAULT 0 AFTER `total_minutes`", $messages);
    ensureColumn($pdo, 'attendance_records', 'admin_edited', "TINYINT(1) DEFAULT 0 AFTER `auto_closed`", $messages);
    ensureColumn($pdo, 'attendance_records', 'edited_by', "INT NULL AFTER `admin_edited`", $messages);
    ensureColumn($pdo, 'attendance_records', 'notes', "TEXT NULL AFTER `edited_by`", $messages);
    ensureColumn($pdo, 'attendance_records', 'created_at', "DATETIME DEFAULT CURRENT_TIMESTAMP AFTER `notes`", $messages);
    $messages[] = "Table `attendance_records` verified and migrated.";

    // 5. Create system_settings table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `system_settings` (
            `setting_id` INT AUTO_INCREMENT PRIMARY KEY,
            `setting_key` VARCHAR(50) NOT NULL UNIQUE,
            `setting_value` TEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $messages[] = "Table `system_settings` verified/created successfully.";

    // 6. Create audit_logs table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `audit_logs` (
            `log_id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NULL,
            `action` VARCHAR(100) NOT NULL,
            `details` TEXT NULL,
            `ip_address` VARCHAR(45) NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $messages[] = "Table `audit_logs` verified/created successfully.";

    // 7. Seed Settings
    $settings = [
        'college_name'           => 'Camiguin Polytechnic State College',
        'campus_name'            => 'Main Campus, Balbagon, Mambajao, Camiguin',
        'lab_name'               => 'Computer Laboratory (CPSC)',
        'lab_supervisor'         => 'Engr. Laboratory In-Charge',
        'lab_supervisor_title'   => 'Computer Laboratory Supervisor',
        'required_monthly_hours' => '100',
        'am_start'               => '08:00',
        'am_end'                 => '12:00',
        'pm_start'               => '13:00',
        'pm_end'                 => '17:00'
    ];
    $stmt_set = $pdo->prepare("INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`) VALUES (?, ?)");
    foreach ($settings as $k => $v) {
        $stmt_set->execute([$k, $v]);
    }
    $messages[] = "Default CPSC Computer Lab settings populated.";

    // 8. Seed Default Admin if not exists
    $stmt_check_admin = $pdo->prepare("SELECT COUNT(*) FROM `users` WHERE `username` = 'admin'");
    $stmt_check_admin->execute();
    if ($stmt_check_admin->fetchColumn() == 0) {
        $admin_pw = password_hash('admin123', PASSWORD_BCRYPT);
        $stmt_add_admin = $pdo->prepare("
            INSERT INTO `users` (`username`, `password`, `full_name`, `email`, `role`, `status`, `lab_assigned`)
            VALUES ('admin', ?, 'Lab Administrator', 'admin@cpsc.edu.ph', 'admin', 'approved', 'Computer Laboratory')
        ");
        $stmt_add_admin->execute([$admin_pw]);
        $messages[] = "Default Admin account created (Username: <strong>admin</strong> / Password: <strong>admin123</strong>).";
    } else {
        $messages[] = "Admin account `admin` verified.";
    }

    // 9. Seed Sample Student Assistants if not exist
    $sample_sas = [
        [
            'student_id'  => '2023-CPSC-1001',
            'username'    => 'sa_jesriel',
            'password'    => password_hash('pass123', PASSWORD_BCRYPT),
            'full_name'   => 'Jesriel Lorijas',
            'email'       => 'jesriel.lorijas@cpsc.edu.ph',
            'course_year' => 'BSIT 3rd Year',
            'status'      => 'approved'
        ],
        [
            'student_id'  => '2023-CPSC-1002',
            'username'    => 'sa_maria',
            'password'    => password_hash('pass123', PASSWORD_BCRYPT),
            'full_name'   => 'Maria Santos',
            'email'       => 'maria.santos@cpsc.edu.ph',
            'course_year' => 'BSCS 2nd Year',
            'status'      => 'approved'
        ],
        [
            'student_id'  => '2024-CPSC-1044',
            'username'    => 'sa_mark',
            'password'    => password_hash('pass123', PASSWORD_BCRYPT),
            'full_name'   => 'Mark Anthony Bautista',
            'email'       => 'mark.bautista@cpsc.edu.ph',
            'course_year' => 'BSIT 1st Year',
            'status'      => 'pending' // For testing pending approvals queue!
        ]
    ];

    $stmt_check_u = $pdo->prepare("SELECT user_id FROM `users` WHERE `username` = ?");
    $stmt_add_sa = $pdo->prepare("
        INSERT INTO `users` (`student_id`, `username`, `password`, `full_name`, `email`, `course_year`, `role`, `status`, `lab_assigned`, `approved_at`, `approved_by`)
        VALUES (?, ?, ?, ?, ?, ?, 'sa', ?, 'Computer Laboratory (Main)', NOW(), 1)
    ");

    $jesriel_id = null;

    foreach ($sample_sas as $sa) {
        $stmt_check_u->execute([$sa['username']]);
        $uid = $stmt_check_u->fetchColumn();
        if (!$uid) {
            $stmt_add_sa->execute([
                $sa['student_id'],
                $sa['username'],
                $sa['password'],
                $sa['full_name'],
                $sa['email'],
                $sa['course_year'],
                $sa['status']
            ]);
            $uid = $pdo->lastInsertId();
            $messages[] = "Sample SA `{$sa['full_name']}` ({$sa['status']}) created.";
        } else {
            // Update student_id if it was null or empty in the existing record
            $upd_id = $pdo->prepare("UPDATE `users` SET `student_id` = ? WHERE `user_id` = ? AND (`student_id` IS NULL OR `student_id` = '')");
            $upd_id->execute([$sa['student_id'], $uid]);
            $messages[] = "Verified SA account: `{$sa['username']}`.";
        }
        if ($sa['username'] === 'sa_jesriel') {
            $jesriel_id = $uid;
        }
    }

    // 10. Seed Sample Attendance Records for Jesriel Lorijas for the current month so DTR Generation has immediate data
    if ($jesriel_id) {
        $stmt_check_att = $pdo->prepare("SELECT COUNT(*) FROM `attendance_records` WHERE `user_id` = ?");
        $stmt_check_att->execute([$jesriel_id]);
        if ($stmt_check_att->fetchColumn() == 0) {
            $stmt_ins_att = $pdo->prepare("
                INSERT INTO `attendance_records` 
                (`user_id`, `date`, `clock_in_time`, `clock_out_time`, `session_type`, `status`, `total_minutes`, `auto_closed`, `admin_edited`, `notes`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $curr_year = date('Y');
            $curr_month = date('m');
            $days_to_seed = min(15, (int)date('d'));
            if ($days_to_seed < 5) $days_to_seed = 10;

            for ($d = 1; $d <= $days_to_seed; $d++) {
                $date_str = sprintf('%04d-%02d-%02d', $curr_year, $curr_month, $d);
                $day_of_week = date('N', strtotime($date_str));
                if ($day_of_week >= 6) continue; // Skip weekends

                // AM Session: 08:00 to 12:00 (4 hours = 240 mins)
                $stmt_ins_att->execute([
                    $jesriel_id,
                    $date_str,
                    '08:00:00',
                    '12:00:00',
                    'AM',
                    'present',
                    240,
                    0,
                    0,
                    'Lab monitoring and PC hardware check'
                ]);

                // PM Session: 13:00 to 17:00 (4 hours = 240 mins)
                $stmt_ins_att->execute([
                    $jesriel_id,
                    $date_str,
                    '13:00:00',
                    '17:00:00',
                    'PM',
                    'present',
                    240,
                    0,
                    0,
                    'Student assistance and network maintenance'
                ]);
            }
            $messages[] = "Sample monthly attendance records seeded for testing Automated DTR Generation.";
        }
    }

} catch (Exception $e) {
    $success = false;
    $messages[] = "Error: " . $e->getMessage();
}

if ($is_cli) {
    echo $success ? "SUCCESS: Database Setup Complete!\n" : "FAILED: Setup encountered errors.\n";
    foreach ($messages as $msg) {
        echo " - " . strip_tags($msg) . "\n";
    }
    exit($success ? 0 : 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - CPSC Computer Lab Attendance</title>
    <link rel="icon" href="../assets/img/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="../assets/img/cpsc-logo-32.png" sizes="32x32">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #0f0f1a; color: #f1f2f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card-custom { background: #1a1a2e; border: 1px solid #2d2d45; border-radius: 12px; }
        .accent-color { color: #f1c40f; }
        .btn-gold { background: #f1c40f; color: #0f0f1a; font-weight: bold; }
        .btn-gold:hover { background: #d4ac0d; color: #000; }
        .log-item { background: #121220; border-left: 4px solid #00b894; padding: 10px 15px; margin-bottom: 8px; border-radius: 4px; font-size: 14px; }
        .log-item-err { border-left-color: #e74c3c; background: #25151b; }
    </style>
</head>
<body class="py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-custom p-4 shadow-lg">
                <div class="text-center mb-4">
                    <div style="font-size: 42px;">🖥️ 📋</div>
                    <h2 class="fw-bold mt-2"><span class="accent-color">CPSC</span> Computer Laboratory</h2>
                    <p class="text-secondary mb-0">Web-Based Attendance Monitoring & Automated DTR Generation System</p>
                    <span class="badge bg-success mt-2 px-3 py-2"><i class="fas fa-database me-1"></i> Database Installation Wizard</span>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-check-circle fa-2x me-3"></i>
                        <div>
                            <h5 class="alert-heading mb-1">Database Initialized & Migrated Successfully!</h5>
                            <p class="mb-0">All tables, settings, columns (including <code>student_id</code>), default administrator, and sample accounts are ready to use.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-times-circle fa-2x me-3"></i>
                        <div>
                            <h5 class="alert-heading mb-1">Database Setup Error</h5>
                            <p class="mb-0">Please ensure MySQL in XAMPP is running on port 3306.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <h6 class="fw-bold text-uppercase text-secondary mb-3"><i class="fas fa-terminal me-2"></i>Execution Logs:</h6>
                <div class="mb-4">
                    <?php foreach ($messages as $msg): ?>
                        <div class="log-item <?= (strpos($msg, 'Error') !== false) ? 'log-item-err' : '' ?>">
                            <i class="fas <?= (strpos($msg, 'Error') !== false) ? 'fa-exclamation-triangle text-danger' : 'fa-chevron-right text-success' ?> me-2"></i> <?= $msg ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card bg-dark border-secondary p-3 mb-4">
                    <h6 class="text-warning fw-bold mb-2"><i class="fas fa-key me-2"></i>Default Accounts Created:</h6>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <strong>Administrator:</strong><br>
                            Username: <code>admin</code><br>
                            Password: <code>admin123</code>
                        </div>
                        <div class="col-md-6 mb-2">
                            <strong>Sample Student Assistant:</strong><br>
                            Username: <code>sa_jesriel</code> (or ID: <code>2023-CPSC-1001</code>)<br>
                            Password: <code>pass123</code>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div class="d-flex gap-2">
                        <a href="../kiosk.php" class="btn btn-outline-info px-4 py-2">
                            <i class="fas fa-clock me-2"></i> Launch Attendance Kiosk
                        </a>
                        <a href="../auth/login.php" class="btn btn-gold px-4 py-2">
                            <i class="fas fa-sign-in-alt me-2"></i> Go to Admin / SA Login
                        </a>
                    </div>
                    <div>
                        <button type="button" class="btn btn-outline-danger px-3 py-2" onclick="confirmCleanReinstall()">
                            <i class="fas fa-trash-restore me-1"></i> Clean Reinstall
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmCleanReinstall() {
    Swal.fire({
        title: 'Clean Reinstall?',
        text: 'This will drop and cleanly recreate all tables and seed fresh sample data. Any custom records will be reset.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#35354f',
        confirmButtonText: 'Yes, Reinstall Cleanly',
        cancelButtonText: 'Cancel',
        background: '#1a1a2e',
        color: '#f8f9fa'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'setup_db.php?reset=1';
        }
    });
}
</script>
</body>
</html>
