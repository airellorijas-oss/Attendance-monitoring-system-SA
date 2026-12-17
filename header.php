<?php
/**
 * Shared Header Layout
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
$user = $_SESSION ?? [];
$is_admin = isset($user['role']) && $user['role'] === 'admin';
$is_sa = isset($user['role']) && $user['role'] === 'sa';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'CPSC Lab Attendance' ?> - Computer Laboratory</title>
    <link rel="icon" href="../assets/img/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="../assets/img/cpsc-logo-32.png" sizes="32x32">
    <link rel="apple-touch-icon" href="../assets/img/cpsc-logo-180.png">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-body: #0f0f1a;
            --bg-card: #1a1a2e;
            --bg-sidebar: #141426;
            --border-color: #2d2d48;
            --accent-gold: #f1c40f;
            --accent-emerald: #00b894;
            --accent-blue: #3498db;
            --accent-danger: #e74c3c;
            --text-main: #f8f9fa;
            --text-muted: #a0a0b8;
        }

        body {
            background-color: var(--bg-body);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', 'Segoe UI', sans-serif;
            min-height: 100vh;
        }

        .mono { font-family: 'JetBrains Mono', monospace; }

        /* Card custom */
        .card-custom {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
        }

        /* Sidebar */
        .sidebar {
            background-color: var(--bg-sidebar);
            border-right: 1px solid var(--border-color);
            min-height: 100vh;
            width: 270px;
            transition: all 0.3s;
        }

        .sidebar-brand {
            padding: 24px 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            padding: 12px 18px;
            color: var(--text-muted);
            border-radius: 8px;
            margin: 4px 14px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease-in-out;
        }

        .nav-link-custom i {
            width: 24px;
            font-size: 16px;
            margin-right: 12px;
        }

        .nav-link-custom:hover {
            color: #ffffff;
            background-color: #232337;
        }

        .nav-link-custom.active {
            background-color: var(--accent-gold);
            color: #0f0f1a !important;
            font-weight: 700;
        }

        .nav-link-custom.active i {
            color: #0f0f1a;
        }

        .nav-link-kiosk {
            color: var(--accent-emerald) !important;
            border: 1px dashed rgba(0, 184, 148, 0.4);
            margin-top: 15px;
        }
        .nav-link-kiosk:hover {
            background-color: var(--accent-emerald) !important;
            color: #ffffff !important;
        }

        /* Topbar */
        .topbar {
            background-color: var(--bg-sidebar);
            border-bottom: 1px solid var(--border-color);
            padding: 14px 28px;
        }

        /* Badges */
        .badge-pending {
            background-color: rgba(241, 196, 15, 0.15);
            color: #f1c40f;
            border: 1px solid rgba(241, 196, 15, 0.3);
        }
        .badge-approved {
            background-color: rgba(0, 184, 148, 0.15);
            color: #00b894;
            border: 1px solid rgba(0, 184, 148, 0.3);
        }
        .badge-terminated {
            background-color: rgba(231, 76, 60, 0.15);
            color: #ff7675;
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        /* Buttons */
        .btn-gold {
            background-color: var(--accent-gold);
            color: #0f0f1a;
            font-weight: 600;
            border: none;
        }
        .btn-gold:hover {
            background-color: #e5b90b;
            color: #000;
        }

        .btn-emerald {
            background-color: var(--accent-emerald);
            color: #fff;
            font-weight: 600;
            border: none;
        }
        .btn-emerald:hover {
            background-color: #00a382;
            color: #fff;
        }

        /* Tables */
        .table-dark-custom {
            --bs-table-bg: transparent;
            --bs-table-striped-bg: rgba(255, 255, 255, 0.02);
            --bs-table-hover-bg: rgba(241, 196, 15, 0.05);
            color: var(--text-main);
            border-color: var(--border-color);
        }
        .table-dark-custom thead th {
            background-color: #121220;
            color: var(--accent-gold);
            font-weight: 600;
            border-bottom: 2px solid var(--border-color);
            padding: 14px 12px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .table-dark-custom tbody td {
            padding: 13px 12px;
            vertical-align: middle;
            border-bottom: 1px solid rgba(45, 45, 72, 0.6);
            font-size: 14px;
        }

        /* Inputs */
        .form-control-dark, .form-select-dark {
            background-color: #232337;
            border: 1px solid var(--border-color);
            color: #ffffff;
            border-radius: 8px;
            padding: 10px 14px;
        }
        .form-control-dark:focus, .form-select-dark:focus {
            background-color: #2a2a42;
            border-color: var(--accent-gold);
            color: #ffffff;
            box-shadow: 0 0 0 0.25rem rgba(241, 196, 15, 0.2);
        }
        .form-control-dark::placeholder {
            color: #71718f;
        }
    </style>
</head>
<body>
<div class="d-flex">
