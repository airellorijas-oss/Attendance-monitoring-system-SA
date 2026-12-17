<?php
/**
 * Pending Registrations Approval Management
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

require_once '../config/database.php';
require_once '../config/helpers.php';
requireRole('admin');

$page_title = "Pending Approvals";

// Handle Actions (Approve / Reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);
    $admin_id = (int)$_SESSION['user_id'];

    if ($user_id > 0) {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE users SET status = 'approved', approved_at = NOW(), approved_by = ? WHERE user_id = ? AND status = 'pending'");
            $stmt->execute([$admin_id, $user_id]);
            logAudit($pdo, 'APPROVE_USER', "Approved user ID #{$user_id}");
            setFlash('success', 'Student Assistant registration approved successfully!');
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE users SET status = 'rejected', approved_at = NOW(), approved_by = ? WHERE user_id = ? AND status = 'pending'");
            $stmt->execute([$admin_id, $user_id]);
            logAudit($pdo, 'REJECT_USER', "Rejected user ID #{$user_id}");
            setFlash('warning', 'Student Assistant registration was rejected.');
        }
    } elseif ($action === 'approve_all') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'approved', approved_at = NOW(), approved_by = ? WHERE status = 'pending'");
        $stmt->execute([$admin_id]);
        logAudit($pdo, 'APPROVE_ALL', "Approved all pending users");
        setFlash('success', 'All pending registrations have been approved!');
    }

    header("Location: pending.php");
    exit;
}

// Fetch all pending users
$stmt = $pdo->prepare("
    SELECT user_id, student_id, username, full_name, email, course_year, role, lab_assigned, created_at 
    FROM users 
    WHERE status = 'pending' 
    ORDER BY created_at DESC
");
$stmt->execute();
$pending_users = $stmt->fetchAll();
$total_pending = count($pending_users);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="flex-grow-1 p-4" style="min-width: 0; overflow-y: auto; max-height: 100vh;">
    <!-- Topbar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 pb-3 border-bottom" style="border-color: var(--border-color) !important;">
        <div>
            <h3 class="fw-bold text-white mb-1">
                ⏳ <span style="color: var(--accent-gold);">Pending</span> Registrations
            </h3>
            <p class="text-secondary small mb-0">Review, approve, or reject student assistant registration requests</p>
        </div>
        <div>
            <?php if ($total_pending > 1): ?>
                <form method="POST" action="" class="d-inline" data-confirm="Approve all <?= $total_pending ?> pending student assistant registrations at once?" data-confirm-title="Bulk Approve SAs" data-confirm-btn="Yes, Approve All" data-confirm-color="#00b894" data-confirm-icon="question">
                    <input type="hidden" name="action" value="approve_all">
                    <button type="submit" class="btn btn-emerald btn-sm px-3 py-2">
                        <i class="fas fa-check-double me-1"></i> Approve All (<?= $total_pending ?>)
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?= renderFlash() ?>

    <div class="mb-3 d-flex align-items-center justify-content-between">
        <span class="badge bg-warning text-dark px-3 py-2 fw-bold" style="font-size: 13px;">
            Pending Approvals: <?= $total_pending ?>
        </span>
    </div>

    <?php if ($total_pending === 0): ?>
        <div class="card card-custom p-5 text-center my-4">
            <div style="font-size: 50px;" class="mb-3 text-success">✅</div>
            <h4 class="fw-bold text-white">No Pending Approvals</h4>
            <p class="text-secondary mb-3">All Student Assistant accounts are up to date! New registration requests will appear here.</p>
            <div>
                <a href="manage_sa.php" class="btn btn-outline-secondary px-4">
                    <i class="fas fa-users me-2"></i> Manage Approved SAs
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($pending_users as $pu): ?>
                <div class="col-12">
                    <div class="card card-custom p-3 p-md-4 shadow-sm" style="border-left: 4px solid var(--accent-gold);">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div style="width: 56px; height: 56px; background: rgba(241, 196, 15, 0.15); border: 1px solid rgba(241, 196, 15, 0.3); border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 26px;">
                                    👤
                                </div>
                                <div>
                                    <h5 class="fw-bold text-white mb-1"><?= htmlspecialchars($pu['full_name']) ?></h5>
                                    <div class="text-secondary small d-flex flex-wrap gap-2">
                                        <span><i class="fas fa-id-card me-1 text-warning"></i> <?= htmlspecialchars($pu['student_id'] ?: 'No ID') ?></span> &bull;
                                        <span><i class="fas fa-user me-1 text-info"></i> <?= htmlspecialchars($pu['username']) ?></span> &bull;
                                        <span><i class="fas fa-envelope me-1"></i> <?= htmlspecialchars($pu['email']) ?></span> &bull;
                                        <span><i class="fas fa-graduation-cap me-1"></i> <?= htmlspecialchars($pu['course_year'] ?: 'BSIT') ?></span>
                                    </div>
                                    <div class="text-muted small mt-1">
                                        <i class="fas fa-desktop me-1 text-secondary"></i> <?= htmlspecialchars($pu['lab_assigned']) ?> &bull;
                                        <i class="fas fa-calendar-alt me-1"></i> Registered: <?= formatDate($pu['created_at'], 'M d, Y h:i A') ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2 w-100 w-md-auto justify-content-end">
                                <!-- Approve Form -->
                                <form method="POST" action="" data-confirm="Approve student assistant registration for <?= htmlspecialchars(addslashes($pu['full_name'])) ?>?" data-confirm-title="Approve Student Assistant" data-confirm-btn="Yes, Approve" data-confirm-color="#00b894" data-confirm-icon="question">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="user_id" value="<?= $pu['user_id'] ?>">
                                    <button type="submit" class="btn btn-emerald px-3 py-2">
                                        <i class="fas fa-check-circle me-1"></i> Approve
                                    </button>
                                </form>

                                <!-- Reject Form -->
                                <form method="POST" action="" data-confirm="Are you sure you want to reject the application for <?= htmlspecialchars(addslashes($pu['full_name'])) ?>?" data-confirm-title="Reject Student Assistant" data-confirm-btn="Yes, Reject" data-confirm-color="#e74c3c" data-confirm-icon="warning">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="user_id" value="<?= $pu['user_id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger px-3 py-2">
                                        <i class="fas fa-times-circle me-1"></i> Reject
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include '../includes/footer.php'; ?>
