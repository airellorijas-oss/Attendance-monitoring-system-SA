<?php
/**
 * Shared Sidebar Navigation
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

$pending_count = 0;
if (isset($pdo) && $is_admin) {
    try {
        $stmt_p = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'");
        $pending_count = (int)$stmt_p->fetchColumn();
    } catch (Exception $e) {
        $pending_count = 0;
    }
}

$page = basename($_SERVER['PHP_SELF']);
$brand_href = $is_admin ? '../admin/dashboard.php' : '../sa/dashboard.php';
?>
<!-- Sidebar -->
<aside class="sidebar d-flex flex-column flex-shrink-0">
    <div class="sidebar-brand">
        <a href="<?= $brand_href ?>" class="text-decoration-none d-flex align-items-center gap-3">
            <div style="font-size: 28px; background: rgba(241, 196, 15, 0.15); width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(241, 196, 15, 0.4);">
                💻
            </div>
            <div>
                <h6 class="fw-bold mb-0 text-white" style="letter-spacing: 0.5px;">CPSC LAB DTR</h6>
                <small class="text-muted" style="font-size: 11px;">Computer Laboratory</small>
            </div>
        </a>
    </div>

    <!-- User Snippet -->
    <div class="px-4 py-3 mx-3 my-2" style="background: rgba(255, 255, 255, 0.03); border-radius: 8px; border: 1px solid var(--border-color);">
        <small class="text-muted d-block" style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px;">Logged in as</small>
        <span class="fw-bold text-white text-truncate d-block" style="font-size: 14px;"><?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?></span>
        <span class="badge bg-secondary mt-1" style="font-size: 10px;"><?= strtoupper($_SESSION['role'] ?? 'GUEST') ?></span>
    </div>

    <div class="nav flex-column mb-auto py-2">
        <?php if ($is_admin): ?>
            <a href="../admin/dashboard.php" class="nav-link-custom <?= ($page === 'dashboard.php') ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>
            
            <a href="../admin/pending.php" class="nav-link-custom <?= ($page === 'pending.php') ? 'active' : '' ?>">
                <i class="fas fa-hourglass-half"></i> Pending Approvals
                <?php if ($pending_count > 0): ?>
                    <span class="badge bg-warning text-dark ms-auto fw-bold"><?= $pending_count ?></span>
                <?php endif; ?>
            </a>

            <a href="../admin/manage_sa.php" class="nav-link-custom <?= ($page === 'manage_sa.php') ? 'active' : '' ?>">
                <i class="fas fa-users-cog"></i> Manage SAs
            </a>

            <a href="../admin/manage_admins.php" class="nav-link-custom <?= ($page === 'manage_admins.php') ? 'active' : '' ?>">
                <i class="fas fa-shield-alt"></i> Manage Admins
            </a>

            <a href="../admin/attendance.php" class="nav-link-custom <?= ($page === 'attendance.php') ? 'active' : '' ?>">
                <i class="fas fa-calendar-check"></i> Attendance Records
            </a>

            <a href="../admin/dtr.php" class="nav-link-custom <?= ($page === 'dtr.php') ? 'active' : '' ?>">
                <i class="fas fa-file-invoice"></i> Generate DTR
            </a>

        <?php elseif ($is_sa): ?>
            <a href="../sa/dashboard.php" class="nav-link-custom <?= ($page === 'dashboard.php') ? 'active' : '' ?>">
                <i class="fas fa-home"></i> My Dashboard
            </a>
            <a href="../sa/dtr.php" class="nav-link-custom <?= ($page === 'dtr.php') ? 'active' : '' ?>">
                <i class="fas fa-file-invoice"></i> My Monthly DTR
            </a>
        <?php endif; ?>

        <!-- Kiosk Terminal Quick Access -->
        <a href="../kiosk.php" class="nav-link-custom nav-link-kiosk">
            <i class="fas fa-clock"></i> Lab Clock Kiosk <i class="fas fa-chevron-right ms-auto" style="font-size: 11px;"></i>
        </a>
    </div>

    <!-- Bottom Actions -->
    <div class="p-3 border-top" style="border-color: var(--border-color) !important;">
        <a href="#" data-confirm-href="../auth/logout.php" data-confirm="Are you sure you want to log out of your session?" data-confirm-title="Log Out Confirmation" data-confirm-btn="Yes, Log Out" data-confirm-color="#e74c3c" data-confirm-icon="question" class="btn btn-outline-danger w-100 d-flex align-items-center justify-content-center gap-2 py-2">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </a>
    </div>
</aside>
