<?php
/**
 * Database Configuration using PDO with Auto-Healing Migration
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

// Set Philippine Standard Time (PST GMT+8) as system-wide default timezone
date_default_timezone_set('Asia/Manila');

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
$db_pass = ''; // Default XAMPP MySQL password is empty
$charset = 'utf8mb4';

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

$dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
    
    // Synchronize MySQL session time zone to Philippine Standard Time (+08:00)
    $pdo->exec("SET time_zone = '+08:00';");

    // Auto-migrate tables to ensure all needed columns exist (heals any older database schema)
    autoMigrateDatabase($pdo);

} catch (PDOException $e) {
    // If database does not exist yet, guide user to run setup_db.php
    if ($e->getCode() == 1049 || $e->getCode() == 1045) {
        $setup_url = (isset($_SERVER['REQUEST_SCHEME']) ? $_SERVER['REQUEST_SCHEME'] : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['PHP_SELF'] ?? '') . '/config/setup_db.php';
        die("
            <div style='font-family: Segoe UI, sans-serif; max-width: 650px; margin: 60px auto; padding: 25px; border: 1px solid #e74c3c; border-radius: 8px; background: #fff5f5; color: #2c3e50;'>
                <h2 style='color: #c0392b; margin-top: 0;'>⚠️ Database Not Found</h2>
                <p>The database <strong>{$db_name}</strong> has not been created yet.</p>
                <p>Please initialize the database by clicking the button below:</p>
                <p><a href='{$setup_url}' style='display: inline-block; background: #00b894; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Initialize Database Now</a></p>
                <p style='font-size: 13px; color: #7f8c8d;'>Or manually create database <code>{$db_name}</code> in phpMyAdmin.</p>
            </div>
        ");
    }
    die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
}

/**
 * Automatically checks and ensures all required columns exist in the database.
 * This prevents 'Unknown column' errors if the database was migrated from an older version.
 */
function autoMigrateDatabase($pdo) {
    static $migrated = false;
    if ($migrated) return;
    $migrated = true;

    try {
        // 1. Check and heal attendance_records table
        $stmt = $pdo->query("SHOW TABLES LIKE 'attendance_records'");
        if ($stmt->rowCount() > 0) {
            $cols = $pdo->query("SHOW COLUMNS FROM `attendance_records`")->fetchAll(PDO::FETCH_COLUMN);

            if (!in_array('created_at', $cols)) {
                $pdo->exec("ALTER TABLE `attendance_records` ADD COLUMN `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP");
            }
            if (!in_array('total_minutes', $cols)) {
                $pdo->exec("ALTER TABLE `attendance_records` ADD COLUMN `total_minutes` INT DEFAULT 0");
            }
            if (!in_array('session_type', $cols)) {
                $pdo->exec("ALTER TABLE `attendance_records` ADD COLUMN `session_type` ENUM('AM', 'PM') NOT NULL DEFAULT 'AM'");
            }
            if (!in_array('status', $cols)) {
                $pdo->exec("ALTER TABLE `attendance_records` ADD COLUMN `status` ENUM('present', 'late', 'absent') DEFAULT 'present'");
            }
            if (!in_array('auto_closed', $cols)) {
                $pdo->exec("ALTER TABLE `attendance_records` ADD COLUMN `auto_closed` TINYINT(1) DEFAULT 0");
            }
            if (!in_array('admin_edited', $cols)) {
                $pdo->exec("ALTER TABLE `attendance_records` ADD COLUMN `admin_edited` TINYINT(1) DEFAULT 0");
            }
            if (!in_array('edited_by', $cols)) {
                $pdo->exec("ALTER TABLE `attendance_records` ADD COLUMN `edited_by` INT NULL");
            }
            if (!in_array('notes', $cols)) {
                $pdo->exec("ALTER TABLE `attendance_records` ADD COLUMN `notes` TEXT NULL");
            }
        }

        // 2. Check and heal users table
        $stmt_u = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($stmt_u->rowCount() > 0) {
            $u_cols = $pdo->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_COLUMN);

            if (!in_array('student_id', $u_cols)) {
                $pdo->exec("ALTER TABLE `users` ADD COLUMN `student_id` VARCHAR(50) NULL UNIQUE");
            }
            if (!in_array('course_year', $u_cols)) {
                $pdo->exec("ALTER TABLE `users` ADD COLUMN `course_year` VARCHAR(100) DEFAULT 'BSIT'");
            }
            if (!in_array('lab_assigned', $u_cols)) {
                $pdo->exec("ALTER TABLE `users` ADD COLUMN `lab_assigned` VARCHAR(100) DEFAULT 'Computer Laboratory (Main)'");
            }
            if (!in_array('approved_at', $u_cols)) {
                $pdo->exec("ALTER TABLE `users` ADD COLUMN `approved_at` DATETIME NULL");
            }
            if (!in_array('approved_by', $u_cols)) {
                $pdo->exec("ALTER TABLE `users` ADD COLUMN `approved_by` INT NULL");
            }

            // Ensure password field is long enough for bcrypt hashes
            $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `password` VARCHAR(255) NOT NULL");
        }

        // 3. Ensure audit_logs table exists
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

        // 4. Ensure system_settings table exists
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `system_settings` (
                `setting_id` INT AUTO_INCREMENT PRIMARY KEY,
                `setting_key` VARCHAR(50) NOT NULL UNIQUE,
                `setting_value` TEXT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

    } catch (Exception $e) {
        // Silently skip if table doesn't exist yet (setup_db will create them)
    }
}
