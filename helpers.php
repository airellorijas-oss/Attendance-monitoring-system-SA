<?php
/**
 * Global Helper Functions
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

// Set Philippine Standard Time (PST GMT+8) as system-wide default timezone
date_default_timezone_set('Asia/Manila');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize user input
 */
function clean($data) {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Check if a user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Repair a stale session that has a user_id but no role.
 * This happens when a session was created before the role was saved.
 * It reloads the user data from the database, or ends the session.
 */
function ensureSessionUser() {
    global $pdo;
    if (empty($_SESSION['user_id']) || !empty($_SESSION['role'])) {
        return;
    }
    if (!isset($pdo)) {
        return;
    }
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $u = $stmt->fetch();

        if ($u && $u['status'] === 'approved') {
            $_SESSION['role']         = $u['role'];
            $_SESSION['username']     = $u['username'];
            $_SESSION['full_name']    = $u['full_name'];
            $_SESSION['email']        = $u['email'];
            $_SESSION['student_id']   = $u['student_id'] ?? '';
            $_SESSION['lab_assigned'] = $u['lab_assigned'] ?? 'Computer Laboratory';
        } else {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
        }
    } catch (Exception $e) {
        // Leave the session as is if the database cannot be read
    }
}

/**
 * Require specific role or redirect
 */
function requireRole($allowed_roles) {
    ensureSessionUser();
    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    if (!isLoggedIn()) {
        header("Location: ../auth/login.php?msg=login_required");
        exit;
    }
    if (!in_array($_SESSION['role'] ?? '', $allowed_roles)) {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        header("Location: ../auth/login.php?msg=login_required");
        exit;
    }
}

/**
 * Get currently logged-in user data
 */
function currentUser() {
    return [
        'id'       => $_SESSION['user_id'] ?? 0,
        'username' => $_SESSION['username'] ?? '',
        'name'     => $_SESSION['full_name'] ?? 'Guest',
        'role'     => $_SESSION['role'] ?? '',
        'email'    => $_SESSION['email'] ?? '',
        'lab'      => $_SESSION['lab_assigned'] ?? 'Computer Laboratory'
    ];
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash_message'] = [
        'type'    => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlash() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

/**
 * Render flash message as Bootstrap HTML alert
 */
function renderFlash() {
    $flash = getFlash();
    if ($flash) {
        $type = $flash['type'] === 'error' ? 'danger' : $flash['type'];
        $icon = $type === 'success' ? 'fa-check-circle' : ($type === 'danger' ? 'fa-exclamation-triangle' : 'fa-info-circle');
        return "<div class='alert alert-{$type} alert-dismissible fade show shadow-sm' role='alert'>
                    <i class='fas {$icon} me-2'></i> " . htmlspecialchars($flash['message']) . "
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                </div>";
    }
    return '';
}

/**
 * Calculate duration between two times in minutes
 */
function calculateMinutes($clockIn, $clockOut) {
    if (empty($clockIn) || empty($clockOut) || $clockIn == '00:00:00' || $clockOut == '00:00:00') {
        return 0;
    }
    $t1 = strtotime($clockIn);
    $t2 = strtotime($clockOut);
    if ($t1 === false || $t2 === false) return 0;
    if ($t2 < $t1) {
        $t2 += 86400; // Account for overnight session
    }
    return max(0, round(($t2 - $t1) / 60));
}

/**
 * Convert minutes to HH:mm format
 */
function minutesToHoursMinutes($minutes) {
    if ($minutes <= 0) return "--:--";
    $hrs = floor($minutes / 60);
    $mins = $minutes % 60;
    return sprintf("%02d:%02d", $hrs, $mins);
}

/**
 * Format total hours string from clock in and clock out
 */
function calculateHoursFormatted($clockIn, $clockOut) {
    $mins = calculateMinutes($clockIn, $clockOut);
    return minutesToHoursMinutes($mins);
}

/**
 * Format standard time e.g., 08:30:00 -> 08:30 AM
 */
function formatTime($timeStr) {
    if (empty($timeStr) || $timeStr == '00:00:00') return '--:--';
    $t = strtotime($timeStr);
    return $t ? date('h:i A', $t) : '--:--';
}

/**
 * Format standard date e.g., 2026-09-30 -> Sep 30, 2026
 */
function formatDate($dateStr, $format = 'M d, Y') {
    if (empty($dateStr) || $dateStr == '0000-00-00') return '---';
    $d = strtotime($dateStr);
    return $d ? date($format, $d) : '---';
}

/**
 * Determine session type based on time (AM or PM)
 */
function determineSessionType($timeStr = null) {
    $time = $timeStr ? strtotime($timeStr) : time();
    $hour = (int)date('G', $time);
    return ($hour < 12) ? 'AM' : 'PM';
}

/**
 * Get system settings key-value pair
 */
function getSystemSetting($pdo, $key, $default = '') {
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Log action into audit_logs
 */
function logAudit($pdo, $action, $details = '') {
    try {
        $user_id = $_SESSION['user_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$user_id, $action, $details, $ip]);
    } catch (Exception $e) {
        // Suppress audit log failures silently
    }
}
