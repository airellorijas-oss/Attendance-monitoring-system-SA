<?php
/**
 * User Login
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

require_once '../config/database.php';
require_once '../config/helpers.php';

// Repair any old session that has no role saved
ensureSessionUser();

// Which portal did the user come from? '' (any), 'admin' or 'sa'
$portal = isset($_GET['portal']) ? $_GET['portal'] : (isset($_POST['portal']) ? $_POST['portal'] : '');
if ($portal !== 'admin' && $portal !== 'sa') {
    $portal = '';
}
$portal_label = ($portal === 'admin') ? 'Administrator Portal' : (($portal === 'sa') ? 'Student Assistant Portal' : 'CPSC Lab Attendance');
$portal_color = ($portal === 'sa') ? '#3498db' : '#f1c40f';

// If already signed in with the SAME account type, go to that dashboard.
// A different account type must sign in, so the portal form is shown instead.
$switch_notice = '';
if (isLoggedIn()) {
    $session_role = $_SESSION['role'] ?? '';
    if ($portal === '' || $portal === $session_role) {
        if ($session_role === 'admin') {
            header("Location: ../admin/dashboard.php");
        } else {
            header("Location: ../sa/dashboard.php");
        }
        exit;
    }
    $signed_in_as = ($session_role === 'admin') ? 'Administrator' : 'Student Assistant';
    $switch_notice = "You are signed in as " . $signed_in_as . ". Sign in to this portal to continue.";
}

$error = '';
$username_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input'] ?? '');
    $password = $_POST['password'] ?? '';
    $username_val = clean($login_input);

    if (empty($login_input) || empty($password)) {
        $error = "Please enter your username/student ID and password.";
    } else {
        try {
            // Find by username OR student_id OR email
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR student_id = ? OR email = ? LIMIT 1");
            $stmt->execute([$login_input, $login_input, $login_input]);
            $user = $stmt->fetch();

            if ($user) {
                // Verify password (supports bcrypt or fallback to legacy md5)
                $password_valid = password_verify($password, $user['password']) || (md5($password) === $user['password']);

                if ($password_valid) {
                    // Check user status
                    if ($user['status'] === 'pending') {
                        $error = "Your registration is currently PENDING approval by the Lab Administrator. Please wait for confirmation.";
                    } elseif ($user['status'] === 'rejected') {
                        $error = "Your account application was not approved. Please see the Computer Lab In-Charge.";
                    } elseif ($user['status'] === 'terminated') {
                        $error = "This account has been terminated. Please contact the Computer Lab Supervisor.";
                    } elseif ($portal !== '' && $user['role'] !== $portal) {
                        $error = ($portal === 'admin')
                            ? "This account is not an Administrator account. Please use the Student Assistant Portal."
                            : "This account is not a Student Assistant account. Please use the Administrator Portal.";
                    } else {
                        // Success: Initialize Session
                        $_SESSION['user_id']      = (int)$user['user_id'];
                        $_SESSION['username']     = $user['username'];
                        $_SESSION['full_name']    = $user['full_name'];
                        $_SESSION['role']         = $user['role'];
                        $_SESSION['email']        = $user['email'];
                        $_SESSION['student_id']   = $user['student_id'] ?? '';
                        $_SESSION['lab_assigned'] = $user['lab_assigned'] ?? 'Computer Laboratory';

                        // If password was legacy md5, silently upgrade to bcrypt
                        if (md5($password) === $user['password']) {
                            $new_hash = password_hash($password, PASSWORD_BCRYPT);
                            $upd = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                            $upd->execute([$new_hash, $user['user_id']]);
                        }

                        logAudit($pdo, 'LOGIN', "User {$user['username']} logged in successfully");

                        if ($user['role'] === 'admin') {
                            header("Location: ../admin/dashboard.php");
                        } else {
                            header("Location: ../sa/dashboard.php");
                        }
                        exit;
                    }
                } else {
                    $error = "Invalid username or password. Please try again.";
                }
            } else {
                $error = "No account found with that username or student ID.";
            }
        } catch (Exception $e) {
            $error = "System error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - <?= htmlspecialchars($portal_label) ?> - CPSC Computer Lab Attendance</title>
    <link rel="icon" href="../assets/img/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="../assets/img/cpsc-logo-32.png" sizes="32x32">
    <link rel="apple-touch-icon" href="../assets/img/cpsc-logo-180.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #0f0f1a;
            color: #f1f2f6;
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background-color: #1a1a2e;
            border: 1px solid #2d2d48;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.45);
            width: 100%;
            max-width: 440px;
            padding: 36px 32px;
        }
        .form-control-dark {
            background-color: #232337;
            border: 1px solid #2d2d48;
            color: #ffffff;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 15px;
        }
        .form-control-dark:focus {
            background-color: #2a2a42;
            border-color: #f1c40f;
            color: #ffffff;
            box-shadow: 0 0 0 0.25rem rgba(241, 196, 15, 0.2);
        }
        .btn-gold {
            background-color: #f1c40f;
            color: #0f0f1a;
            font-weight: 700;
            border-radius: 10px;
            padding: 12px;
            font-size: 15px;
            transition: all 0.2s;
        }
        .btn-gold:hover {
            background-color: #e5b90b;
            color: #000;
            transform: translateY(-1px);
        }
        .accent-gold { color: #f1c40f; }
        .accent-emerald { color: #00b894; }
    </style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <div style="width: 60px; height: 60px; background: rgba(241, 196, 15, 0.15); border: 1px solid rgba(241, 196, 15, 0.4); border-radius: 14px; display: inline-flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 12px;">
            💻
        </div>
        <h4 class="fw-bold text-white mb-1"><span class="accent-gold">CPSC</span> Lab Attendance</h4>
        <p class="text-secondary small mb-2">Camiguin Polytechnic State College &bull; Computer Lab</p>
        <?php if ($portal !== ''): ?>
            <span class="badge px-3 py-2 fw-semibold" style="background: rgba(255,255,255,0.06); border: 1px solid <?= $portal_color ?>; color: <?= $portal_color ?>;">
                <i class="fas <?= ($portal === 'admin') ? 'fa-user-shield' : 'fa-user-graduate' ?> me-1"></i>
                <?= htmlspecialchars($portal_label) ?> Sign In
            </span>
        <?php endif; ?>
    </div>

    <?= renderFlash() ?>

    <?php if ($switch_notice !== ''): ?>
        <div class="alert alert-warning d-flex align-items-center mb-3" role="alert" style="background: rgba(241, 196, 15, 0.12); border-color: rgba(241, 196, 15, 0.35); color: #ffeaa7;">
            <i class="fas fa-circle-info me-2 flex-shrink-0"></i>
            <div style="font-size: 13.5px;"><?= htmlspecialchars($switch_notice) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger d-flex align-items-center mb-3" role="alert" style="background: rgba(231, 76, 60, 0.15); border-color: rgba(231, 76, 60, 0.3); color: #ff7675;">
            <i class="fas fa-exclamation-circle me-2 flex-shrink-0"></i>
            <div style="font-size: 13.5px;"><?= $error ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= ($portal !== '') ? '?portal=' . $portal : '' ?>" autocomplete="off" id="loginForm">
        <input type="hidden" name="portal" value="<?= htmlspecialchars($portal) ?>">
        <!-- Hidden decoy inputs to prevent aggressive browser autofill -->
        <input type="text" style="display:none" autocomplete="false" tabindex="-1">
        <input type="password" style="display:none" autocomplete="false" tabindex="-1">

        <div class="mb-3">
            <label class="form-label text-muted small fw-semibold">USERNAME / STUDENT ID</label>
            <div class="input-group">
                <span class="input-group-text border-end-0" style="background: #232337; border-color: #2d2d48; color: #a0a0b8;"><i class="fas fa-user"></i></span>
                <input type="text" name="login_input" id="txtLoginInput" class="form-control form-control-dark border-start-0" placeholder="e.g. admin or 2023-CPSC-1001" autocomplete="off" readonly onfocus="this.removeAttribute('readonly');" required>
            </div>
        </div>

        <div class="mb-4">
            <div class="d-flex justify-content-between">
                <label class="form-label text-muted small fw-semibold">PASSWORD</label>
            </div>
            <div class="input-group">
                <span class="input-group-text border-end-0" style="background: #232337; border-color: #2d2d48; color: #a0a0b8;"><i class="fas fa-lock"></i></span>
                <input type="password" name="password" id="txtPassword" class="form-control form-control-dark border-start-0" placeholder="Enter your password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" required>
                <button type="button" class="btn btn-outline-secondary border-start-0" style="background: #232337; border-color: #2d2d48; color: #a0a0b8;" onclick="togglePasswordVisibility()">
                    <i class="fas fa-eye" id="toggleIcon"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-gold w-100 mb-3">
            <i class="fas fa-sign-in-alt me-2"></i> Sign In
        </button>

        <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: #2d2d48 !important; font-size: 13px;">
            <a href="register.php" class="text-decoration-none accent-gold">
                <i class="fas fa-user-plus me-1"></i> Register as SA
            </a>
            <a href="../portal.php" class="text-decoration-none text-secondary">
                <i class="fas fa-layer-group me-1"></i> All Portals
            </a>
        </div>
    </form>
</div>

<script>
// Clear any pre-filled fields by browser password manager
window.addEventListener('pageshow', function() {
    const loginInput = document.getElementById('txtLoginInput');
    const passInput = document.getElementById('txtPassword');
    if (loginInput) loginInput.value = '';
    if (passInput) passInput.value = '';
});

function togglePasswordVisibility() {
    const input = document.getElementById('txtPassword');
    const icon = document.getElementById('toggleIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>
</body>
</html>
