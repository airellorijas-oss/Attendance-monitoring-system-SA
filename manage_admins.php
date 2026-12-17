<?php
/**
 * Manage Administrators
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

require_once '../config/database.php';
require_once '../config/helpers.php';
requireRole('admin');

$page_title = "Manage Administrators";
$current_user_id = (int)$_SESSION['user_id'];

// Handle Actions (Add, Edit, Reset PW, Terminate)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. ADD ADMIN
    if ($action === 'add_admin') {
        $username  = clean($_POST['username'] ?? '');
        $full_name = clean($_POST['full_name'] ?? '');
        $email     = clean($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? 'admin123';

        if (empty($username) || empty($full_name) || empty($email)) {
            setFlash('danger', 'Please provide username, full name, and email.');
        } else {
            try {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
                $chk->execute([$username, $email]);
                if ($chk->fetchColumn() > 0) {
                    setFlash('danger', 'Username or email already exists.');
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $ins = $pdo->prepare("
                        INSERT INTO users (username, password, full_name, email, role, status, lab_assigned, approved_at, approved_by, created_at)
                        VALUES (?, ?, ?, ?, 'admin', 'approved', 'Computer Laboratory', NOW(), ?, NOW())
                    ");
                    $ins->execute([$username, $hash, $full_name, $email, $current_user_id]);
                    logAudit($pdo, 'ADD_ADMIN', "Added new admin: {$full_name} ({$username})");
                    setFlash('success', "Administrator '{$full_name}' added successfully.");
                }
            } catch (Exception $e) {
                setFlash('danger', 'Error adding administrator: ' . $e->getMessage());
            }
        }
        header("Location: manage_admins.php");
        exit;
    }

    // 2. EDIT ADMIN
    if ($action === 'edit_admin') {
        $user_id   = (int)($_POST['user_id'] ?? 0);
        $full_name = clean($_POST['full_name'] ?? '');
        $email     = clean($_POST['email'] ?? '');

        if ($user_id > 0 && !empty($full_name) && !empty($email)) {
            try {
                $upd = $pdo->prepare("UPDATE users SET full_name = ?, email = ? WHERE user_id = ? AND role = 'admin'");
                $upd->execute([$full_name, $email, $user_id]);
                if ($user_id === $current_user_id) {
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['email'] = $email;
                }
                logAudit($pdo, 'EDIT_ADMIN', "Updated admin ID #{$user_id}");
                setFlash('success', "Administrator profile updated.");
            } catch (Exception $e) {
                setFlash('danger', 'Error updating admin: ' . $e->getMessage());
            }
        }
        header("Location: manage_admins.php");
        exit;
    }

    // 3. RESET ADMIN PASSWORD
    if ($action === 'reset_admin_pw') {
        $user_id  = (int)($_POST['user_id'] ?? 0);
        $new_pass = $_POST['new_password'] ?? '';

        if ($user_id > 0 && strlen($new_pass) >= 4) {
            try {
                $hash = password_hash($new_pass, PASSWORD_BCRYPT);
                $upd = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ? AND role = 'admin'");
                $upd->execute([$hash, $user_id]);
                logAudit($pdo, 'RESET_PW_ADMIN', "Reset password for admin ID #{$user_id}");
                setFlash('success', "Administrator password updated successfully.");
            } catch (Exception $e) {
                setFlash('danger', 'Error resetting password: ' . $e->getMessage());
            }
        }
        header("Location: manage_admins.php");
        exit;
    }

    // 4. TERMINATE ADMIN (Safeguarded against self)
    if ($action === 'terminate_admin') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        if ($user_id === $current_user_id) {
            setFlash('danger', 'Security safeguard: You cannot terminate your own administrator account!');
        } elseif ($user_id > 0) {
            try {
                $upd = $pdo->prepare("UPDATE users SET status = 'terminated' WHERE user_id = ? AND role = 'admin'");
                $upd->execute([$user_id]);
                logAudit($pdo, 'TERMINATE_ADMIN', "Terminated admin ID #{$user_id}");
                setFlash('warning', "Administrator account has been deactivated.");
            } catch (Exception $e) {
                setFlash('danger', 'Error: ' . $e->getMessage());
            }
        }
        header("Location: manage_admins.php");
        exit;
    }

    // 5. REACTIVATE ADMIN
    if ($action === 'reactivate_admin') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        if ($user_id > 0) {
            try {
                $upd = $pdo->prepare("UPDATE users SET status = 'approved' WHERE user_id = ? AND role = 'admin'");
                $upd->execute([$user_id]);
                logAudit($pdo, 'REACTIVATE_ADMIN', "Reactivated admin ID #{$user_id}");
                setFlash('success', "Administrator account reactivated.");
            } catch (Exception $e) {
                setFlash('danger', 'Error: ' . $e->getMessage());
            }
        }
        header("Location: manage_admins.php");
        exit;
    }
}

// Fetch all administrators
$stmt = $pdo->query("SELECT * FROM users WHERE role = 'admin' ORDER BY created_at DESC");
$admin_list = $stmt->fetchAll();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="flex-grow-1 p-4" style="min-width: 0; overflow-y: auto; max-height: 100vh;">
    <!-- Topbar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 pb-3 border-bottom" style="border-color: var(--border-color) !important;">
        <div>
            <h3 class="fw-bold text-white mb-1">
                🛡️ <span style="color: var(--accent-gold);">Manage</span> Administrators
            </h3>
            <p class="text-secondary small mb-0">Manage Computer Laboratory admin credentials, accounts, and access</p>
        </div>
        <button class="btn btn-gold btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#addAdminModal">
            <i class="fas fa-user-shield me-1"></i> Add Administrator
        </button>
    </div>

    <?= renderFlash() ?>

    <div class="card card-custom p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-white mb-0">System Administrators (<?= count($admin_list) ?>)</h5>
        </div>

        <div class="table-responsive">
            <table class="table table-dark-custom align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admin_list as $adm): ?>
                        <?php $is_me = ((int)$adm['user_id'] === $current_user_id); ?>
                        <tr style="<?= $is_me ? 'background: rgba(241, 196, 15, 0.05);' : '' ?>">
                            <td class="mono text-muted">#<?= $adm['user_id'] ?></td>
                            <td class="mono fw-bold">
                                <?= htmlspecialchars($adm['username']) ?>
                                <?php if ($is_me): ?>
                                    <span class="badge bg-warning text-dark ms-1">You</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold text-white"><?= htmlspecialchars($adm['full_name']) ?></td>
                            <td><?= htmlspecialchars($adm['email']) ?></td>
                            <td>
                                <?php if ($adm['status'] === 'approved'): ?>
                                    <span class="badge badge-approved"><i class="fas fa-check-circle me-1"></i> Active</span>
                                <?php else: ?>
                                    <span class="badge badge-terminated"><i class="fas fa-ban me-1"></i> Terminated</span>
                                <?php endif; ?>
                            </td>
                            <td class="mono small text-secondary"><?= formatDate($adm['created_at']) ?></td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <button class="btn btn-outline-info btn-sm" title="Edit Admin" onclick='openEditAdminModal(<?= json_encode($adm) ?>)'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-outline-warning btn-sm" title="Reset Password" onclick="openResetAdminPwModal(<?= $adm['user_id'] ?>, '<?= htmlspecialchars(addslashes($adm['full_name'])) ?>')">
                                        <i class="fas fa-key"></i>
                                    </button>

                                    <?php if (!$is_me): ?>
                                        <?php if ($adm['status'] === 'terminated'): ?>
                                            <form method="POST" action="" class="d-inline" data-confirm="Reactivate administrator account for <?= htmlspecialchars(addslashes($adm['full_name'])) ?>?" data-confirm-title="Reactivate Administrator" data-confirm-btn="Yes, Reactivate" data-confirm-color="#00b894" data-confirm-icon="question">
                                                <input type="hidden" name="action" value="reactivate_admin">
                                                <input type="hidden" name="user_id" value="<?= $adm['user_id'] ?>">
                                                <button type="submit" class="btn btn-outline-success btn-sm" title="Reactivate Account">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" action="" class="d-inline" data-confirm="Are you sure you want to terminate administrator account for <?= htmlspecialchars(addslashes($adm['full_name'])) ?>?" data-confirm-title="Terminate Administrator" data-confirm-btn="Yes, Terminate" data-confirm-color="#e74c3c" data-confirm-icon="warning">
                                                <input type="hidden" name="action" value="terminate_admin">
                                                <input type="hidden" name="user_id" value="<?= $adm['user_id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Terminate Admin">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- MODAL: ADD ADMIN -->
<div class="modal fade" id="addAdminModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold text-white"><i class="fas fa-shield-alt text-warning me-2"></i>Add Administrator</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_admin">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Username</label>
                        <input type="text" name="username" class="form-control form-control-dark" placeholder="Username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Full Name</label>
                        <input type="text" name="full_name" class="form-control form-control-dark" placeholder="e.g. John Doe" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Email Address</label>
                        <input type="email" name="email" class="form-control form-control-dark" placeholder="admin@cpsc.edu.ph" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Initial Password</label>
                        <input type="text" name="password" class="form-control form-control-dark mono" value="admin123" required>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold">Create Administrator</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: EDIT ADMIN -->
<div class="modal fade" id="editAdminModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold text-white"><i class="fas fa-edit text-info me-2"></i>Edit Administrator</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit_admin">
                <input type="hidden" name="user_id" id="edit_admin_user_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Full Name</label>
                        <input type="text" name="full_name" id="edit_admin_full_name" class="form-control form-control-dark" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Email Address</label>
                        <input type="email" name="email" id="edit_admin_email" class="form-control form-control-dark" required>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-emerald">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: RESET ADMIN PASSWORD -->
<div class="modal fade" id="resetAdminPwModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold text-white"><i class="fas fa-key text-warning me-2"></i>Reset Admin Password</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="reset_admin_pw">
                <input type="hidden" name="user_id" id="reset_admin_user_id">
                <div class="modal-body">
                    <p class="text-secondary small">Set a new password for <strong id="reset_admin_user_name" class="text-white"></strong>:</p>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">New Password (Min 4 chars)</label>
                        <input type="text" name="new_password" class="form-control form-control-dark mono" value="admin123" required>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditAdminModal(adm) {
    document.getElementById('edit_admin_user_id').value = adm.user_id;
    document.getElementById('edit_admin_full_name').value = adm.full_name || '';
    document.getElementById('edit_admin_email').value = adm.email || '';
    new bootstrap.Modal(document.getElementById('editAdminModal')).show();
}

function openResetAdminPwModal(userId, fullName) {
    document.getElementById('reset_admin_user_id').value = userId;
    document.getElementById('reset_admin_user_name').textContent = fullName;
    new bootstrap.Modal(document.getElementById('resetAdminPwModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
