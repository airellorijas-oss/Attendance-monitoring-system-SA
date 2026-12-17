<?php
/**
 * Student Assistant Self-Registration
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

require_once '../config/database.php';
require_once '../config/helpers.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id  = clean($_POST['student_id'] ?? '');
    $full_name   = clean($_POST['full_name'] ?? '');
    $username    = clean($_POST['username'] ?? '');
    $email       = clean($_POST['email'] ?? '');
    $course_year = clean($_POST['course_year'] ?? 'BSIT');
    $lab         = clean($_POST['lab_assigned'] ?? 'Computer Laboratory (Main)');
    $password    = $_POST['password'] ?? '';
    $confirm_pw  = $_POST['confirm_password'] ?? '';

    if (empty($student_id) || empty($full_name) || empty($username) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif ($password !== $confirm_pw) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        try {
            // Check username or student_id duplicate
            $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR student_id = ? OR email = ?");
            $chk->execute([$username, $student_id, $email]);
            if ($chk->fetchColumn() > 0) {
                $error = "Username, Student ID, or Email is already registered.";
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ins = $pdo->prepare("
                    INSERT INTO users (student_id, username, password, full_name, email, course_year, role, status, lab_assigned, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, 'sa', 'pending', ?, NOW())
                ");
                $ins->execute([$student_id, $username, $hash, $full_name, $email, $course_year, $lab]);

                logAudit($pdo, 'REGISTRATION', "New SA registered: {$full_name} ({$username}) awaiting approval.");

                setFlash('success', 'Registration submitted successfully! Your account is now pending administrator approval.');
                header("Location: login.php");
                exit;
            }
        } catch (Exception $e) {
            $error = "Registration error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Assistant Registration - CPSC Computer Lab</title>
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
            padding: 30px 20px;
        }
        .reg-card {
            background-color: #1a1a2e;
            border: 1px solid #2d2d48;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.45);
            width: 100%;
            max-width: 600px;
            padding: 36px 32px;
        }
        .form-control-dark, .form-select-dark {
            background-color: #232337;
            border: 1px solid #2d2d48;
            color: #ffffff;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 14px;
        }
        .form-control-dark:focus, .form-select-dark:focus {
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
        }
        .btn-gold:hover {
            background-color: #e5b90b;
            color: #000;
        }
        .accent-gold { color: #f1c40f; }
    </style>
</head>
<body>

<div class="reg-card">
    <div class="text-center mb-4">
        <div style="width: 55px; height: 55px; background: rgba(241, 196, 15, 0.15); border: 1px solid rgba(241, 196, 15, 0.4); border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 26px; margin-bottom: 10px;">
            📝
        </div>
        <h4 class="fw-bold text-white mb-1">Student Assistant Registration</h4>
        <p class="text-secondary small mb-0"><span class="accent-gold">CPSC</span> Computer Laboratory Attendance System</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger mb-3" style="background: rgba(231, 76, 60, 0.15); border-color: rgba(231, 76, 60, 0.3); color: #ff7675;">
            <i class="fas fa-exclamation-circle me-2"></i> <?= $error ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label text-muted small fw-semibold">STUDENT ID NUMBER *</label>
                <input type="text" name="student_id" class="form-control form-control-dark" placeholder="e.g. 2024-CPSC-0123" required value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label text-muted small fw-semibold">DESIRED USERNAME *</label>
                <input type="text" name="username" class="form-control form-control-dark" placeholder="e.g. sa_juan" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>

            <div class="col-12">
                <label class="form-label text-muted small fw-semibold">FULL NAME (First, Middle, Last) *</label>
                <input type="text" name="full_name" class="form-control form-control-dark" placeholder="e.g. Juan Perez Dela Cruz" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label text-muted small fw-semibold">EMAIL ADDRESS *</label>
                <input type="email" name="email" class="form-control form-control-dark" placeholder="juan@cpsc.edu.ph" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label text-muted small fw-semibold">COURSE & YEAR LEVEL *</label>
                <input type="text" name="course_year" class="form-control form-control-dark" placeholder="e.g. BSIT 3rd Year" required value="<?= htmlspecialchars($_POST['course_year'] ?? 'BSIT') ?>">
            </div>

            <div class="col-12">
                <label class="form-label text-muted small fw-semibold">ASSIGNED LABORATORY</label>
                <select name="lab_assigned" class="form-select form-select-dark">
                    <option value="Computer Laboratory (Main)">Computer Laboratory (Main)</option>
                    <option value="Computer Laboratory 2 (Programming Lab)">Computer Laboratory 2 (Programming Lab)</option>
                    <option value="Networking & Hardware Lab">Networking & Hardware Lab</option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label text-muted small fw-semibold">PASSWORD (Min 6 chars) *</label>
                <input type="password" name="password" class="form-control form-control-dark" placeholder="••••••••" required>
            </div>
            <div class="col-md-6">
                <label class="form-label text-muted small fw-semibold">CONFIRM PASSWORD *</label>
                <input type="password" name="confirm_password" class="form-control form-control-dark" placeholder="••••••••" required>
            </div>
        </div>

        <div class="alert alert-info mt-3 py-2 px-3 small" style="background: rgba(52, 152, 219, 0.12); border-color: rgba(52, 152, 219, 0.25); color: #74b9ff;">
            <i class="fas fa-info-circle me-1"></i> Note: After registering, your account will be set to <strong>Pending</strong> until approved by the Lab Administrator.
        </div>

        <button type="submit" class="btn btn-gold w-100 my-3">
            <i class="fas fa-user-check me-2"></i> Submit Registration
        </button>

        <div class="text-center pt-2 border-top" style="border-color: #2d2d48 !important; font-size: 13.5px;">
            Already have an approved account? <a href="login.php" class="text-decoration-none accent-gold fw-bold">Sign In here</a>
        </div>
    </form>
</div>

</body>
</html>
