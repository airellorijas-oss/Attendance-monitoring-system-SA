<?php
/**
 * Portal Landing Page
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * for Student Assistants (Computer Lab, CPSC)
 *
 * Reached from the kiosk "Admin / SA Portal" button.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CPSC Computer Laboratory - Attendance & Automated DTR System</title>
    <link rel="icon" href="assets/img/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="assets/img/cpsc-logo-32.png" sizes="32x32">
    <link rel="apple-touch-icon" href="assets/img/cpsc-logo-180.png">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-body: #0a0a14;
            --bg-card: #141426;
            --border-color: #272744;
            --accent-gold: #f1c40f;
            --accent-emerald: #00b894;
            --accent-blue: #3498db;
        }

        body {
            background-color: var(--bg-body);
            color: #f1f2f6;
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .portal-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 35px 28px;
            transition: all 0.3s ease-in-out;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            height: 100%;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .portal-card:hover {
            transform: translateY(-6px);
            border-color: var(--accent-gold);
            box-shadow: 0 15px 40px rgba(241, 196, 15, 0.15);
            color: inherit;
        }

        .card-icon {
            width: 65px;
            height: 65px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin-bottom: 22px;
        }

        .icon-kiosk {
            background: rgba(0, 184, 148, 0.15);
            border: 1px solid rgba(0, 184, 148, 0.4);
            color: #00b894;
        }

        .icon-sa {
            background: rgba(52, 152, 219, 0.15);
            border: 1px solid rgba(52, 152, 219, 0.4);
            color: #3498db;
        }

        .icon-admin {
            background: rgba(241, 196, 15, 0.15);
            border: 1px solid rgba(241, 196, 15, 0.4);
            color: #f1c40f;
        }

        .accent-gold { color: var(--accent-gold); }
    </style>
</head>
<body>

<!-- Header -->
<header class="py-4 border-bottom" style="border-color: var(--border-color) !important;">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <div style="font-size: 30px; background: rgba(241, 196, 15, 0.15); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(241, 196, 15, 0.3);">
                💻
            </div>
            <div>
                <h5 class="fw-bold mb-0 text-white"><span class="accent-gold">CPSC</span> Computer Laboratory</h5>
                <small class="text-secondary">Attendance Monitoring & Automated DTR Generation</small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="kiosk.php" class="btn btn-outline-success btn-sm px-3">
                <i class="fas fa-clock me-1"></i> Kiosk
            </a>
            <a href="config/setup_db.php" class="btn btn-outline-secondary btn-sm px-3">
                <i class="fas fa-database me-1 text-warning"></i> Database Wizard
            </a>
        </div>
    </div>
</header>

<!-- Main Hero & Portals -->
<main class="container my-auto py-5">
    <div class="text-center mb-5">
        <span class="badge bg-dark border border-secondary px-3 py-2 text-warning mb-3 fw-semibold">
            <i class="fas fa-university me-1"></i> Camiguin Polytechnic State College
        </span>
        <h1 class="fw-extrabold display-5 text-white mb-2">
            Computer Lab <span class="accent-gold">Attendance Monitoring</span>
        </h1>
        <p class="text-secondary lead mx-auto" style="max-width: 680px; font-size: 17px;">
            Automated Daily Time Record (CSC Form 48) Generation, Real-Time Kiosk Terminal, and Administration for Student Assistants
        </p>
    </div>

    <div class="row g-4 justify-content-center">
        <!-- Portal 1: Live Kiosk -->
        <div class="col-lg-4 col-md-6">
            <a href="kiosk.php" class="portal-card">
                <div class="card-icon icon-kiosk">
                    <i class="fas fa-clock"></i>
                </div>
                <h4 class="fw-bold text-white mb-2">Lab Attendance Kiosk</h4>
                <p class="text-secondary small flex-grow-1 mb-4">
                    Entrance terminal for Student Assistants. Fast Clock-In and Clock-Out via Student ID scan, barcode, or username with live audio-visual confirmation.
                </p>
                <div class="d-flex align-items-center text-success fw-bold small">
                    Launch Kiosk Terminal <i class="fas fa-arrow-right ms-2"></i>
                </div>
            </a>
        </div>

        <!-- Portal 2: Student Assistant Portal -->
        <div class="col-lg-4 col-md-6">
            <a href="auth/login.php?portal=sa" class="portal-card">
                <div class="card-icon icon-sa">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <h4 class="fw-bold text-white mb-2">Student Assistant Portal</h4>
                <p class="text-secondary small flex-grow-1 mb-4">
                    Log in to check your rendered monthly hours, monitor required quotas, review your attendance history, and print your verified CSC Form 48 DTR.
                </p>
                <div class="d-flex align-items-center text-info fw-bold small">
                    Sign In / Register as SA <i class="fas fa-arrow-right ms-2"></i>
                </div>
            </a>
        </div>

        <!-- Portal 3: Administrator Management -->
        <div class="col-lg-4 col-md-6">
            <a href="auth/login.php?portal=admin" class="portal-card">
                <div class="card-icon icon-admin">
                    <i class="fas fa-user-shield"></i>
                </div>
                <h4 class="fw-bold text-white mb-2">Administrator Portal</h4>
                <p class="text-secondary small flex-grow-1 mb-4">
                    Review pending registrations, manage Student Assistants and lab staff, audit master attendance records, and generate institutional DTR reports.
                </p>
                <div class="d-flex align-items-center text-warning fw-bold small">
                    Admin Access <i class="fas fa-arrow-right ms-2"></i>
                </div>
            </a>
        </div>
    </div>
</main>

<!-- Footer -->
<footer class="py-4 border-top text-center text-secondary small" style="border-color: var(--border-color) !important;">
    <div class="container">
        &copy; <?= date('Y') ?> Camiguin Polytechnic State College (CPSC) &bull; Computer Laboratory Attendance & Automated DTR System
    </div>
</footer>

</body>
</html>
