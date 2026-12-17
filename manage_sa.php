<?php
/**
 * Manage Student Assistants
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

require_once '../config/database.php';
require_once '../config/helpers.php';
requireRole('admin');

$page_title = "Manage Student Assistants";

// Handle Actions (Add, Edit, Reset Password, Terminate, Reactivate)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. ADD NEW SA
    if ($action === 'add_sa') {
        $student_id  = clean($_POST['student_id'] ?? '');
        $full_name   = clean($_POST['full_name'] ?? '');
        $username    = clean($_POST['username'] ?? '');
        $email       = clean($_POST['email'] ?? '');
        $course_year = clean($_POST['course_year'] ?? 'BSIT');
        $lab         = clean($_POST['lab_assigned'] ?? 'Computer Laboratory (Main)');
        $password    = $_POST['password'] ?? 'pass123';

        if (empty($full_name) || empty($username) || empty($email)) {
            setFlash('danger', 'Please fill in all required fields.');
        } else {
            try {
                // Check if username/student_id exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR (student_id = ? AND student_id != '')");
                $stmt->execute([$username, $student_id]);
                if ($stmt->fetchColumn() > 0) {
                    setFlash('danger', 'Username or Student ID already exists.');
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $ins = $pdo->prepare("
                        INSERT INTO users (student_id, username, password, full_name, email, course_year, role, status, lab_assigned, approved_at, approved_by, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, 'sa', 'approved', ?, NOW(), ?, NOW())
                    ");
                    $ins->execute([$student_id, $username, $hash, $full_name, $email, $course_year, $lab, $_SESSION['user_id']]);
                    logAudit($pdo, 'ADD_SA', "Added new SA: {$full_name} ({$username})");
                    setFlash('success', "Student Assistant '{$full_name}' added successfully.");
                }
            } catch (Exception $e) {
                setFlash('danger', 'Error adding SA: ' . $e->getMessage());
            }
        }
        header("Location: manage_sa.php");
        exit;
    }

    // 2. EDIT SA
    if ($action === 'edit_sa') {
        $user_id     = (int)($_POST['user_id'] ?? 0);
        $student_id  = clean($_POST['student_id'] ?? '');
        $full_name   = clean($_POST['full_name'] ?? '');
        $email       = clean($_POST['email'] ?? '');
        $course_year = clean($_POST['course_year'] ?? 'BSIT');
        $lab         = clean($_POST['lab_assigned'] ?? 'Computer Laboratory (Main)');

        if ($user_id > 0 && !empty($full_name) && !empty($email)) {
            try {
                $upd = $pdo->prepare("
                    UPDATE users 
                    SET student_id = ?, full_name = ?, email = ?, course_year = ?, lab_assigned = ? 
                    WHERE user_id = ? AND role = 'sa'
                ");
                $upd->execute([$student_id, $full_name, $email, $course_year, $lab, $user_id]);
                logAudit($pdo, 'EDIT_SA', "Updated details for SA ID #{$user_id} ({$full_name})");
                setFlash('success', "Student Assistant details updated successfully.");
            } catch (Exception $e) {
                setFlash('danger', 'Error updating SA: ' . $e->getMessage());
            }
        }
        header("Location: manage_sa.php");
        exit;
    }

    // 3. RESET PASSWORD
    if ($action === 'reset_pw') {
        $user_id  = (int)($_POST['user_id'] ?? 0);
        $new_pass = $_POST['new_password'] ?? '';

        if ($user_id > 0 && strlen($new_pass) >= 4) {
            try {
                $hash = password_hash($new_pass, PASSWORD_BCRYPT);
                $upd = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ? AND role = 'sa'");
                $upd->execute([$hash, $user_id]);
                logAudit($pdo, 'RESET_PW_SA', "Reset password for SA ID #{$user_id}");
                setFlash('success', "Password successfully reset for selected Student Assistant.");
            } catch (Exception $e) {
                setFlash('danger', 'Error resetting password: ' . $e->getMessage());
            }
        } else {
            setFlash('danger', 'Password must be at least 4 characters.');
        }
        header("Location: manage_sa.php");
        exit;
    }

    // 4. TERMINATE SA
    if ($action === 'terminate_sa') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        if ($user_id > 0) {
            try {
                $upd = $pdo->prepare("UPDATE users SET status = 'terminated' WHERE user_id = ? AND role = 'sa'");
                $upd->execute([$user_id]);
                logAudit($pdo, 'TERMINATE_SA', "Terminated SA ID #{$user_id}");
                setFlash('warning', "Student Assistant status set to TERMINATED.");
            } catch (Exception $e) {
                setFlash('danger', 'Error terminating SA: ' . $e->getMessage());
            }
        }
        header("Location: manage_sa.php");
        exit;
    }

    // 5. REACTIVATE SA
    if ($action === 'reactivate_sa') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        if ($user_id > 0) {
            try {
                $upd = $pdo->prepare("UPDATE users SET status = 'approved' WHERE user_id = ? AND role = 'sa'");
                $upd->execute([$user_id]);
                logAudit($pdo, 'REACTIVATE_SA', "Reactivated SA ID #{$user_id}");
                setFlash('success', "Student Assistant account REACTIVATED.");
            } catch (Exception $e) {
                setFlash('danger', 'Error reactivating SA: ' . $e->getMessage());
            }
        }
        header("Location: manage_sa.php");
        exit;
    }
}

// Search and Filter parameters
$search = clean($_GET['search'] ?? '');
$status_filter = clean($_GET['status'] ?? '');

$sql = "SELECT * FROM users WHERE role = 'sa'";
$params = [];

if (!empty($search)) {
    $sql .= " AND (username LIKE ? OR full_name LIKE ? OR email LIKE ? OR student_id LIKE ?)";
    $term = "%{$search}%";
    $params = array_merge($params, [$term, $term, $term, $term]);
}

if (!empty($status_filter)) {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sa_list = $stmt->fetchAll();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="flex-grow-1 p-4" style="min-width: 0; overflow-y: auto; max-height: 100vh;">
    <!-- Topbar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 pb-3 border-bottom" style="border-color: var(--border-color) !important;">
        <div>
            <h3 class="fw-bold text-white mb-1">
                👥 <span style="color: var(--accent-gold);">Manage</span> Student Assistants
            </h3>
            <p class="text-secondary small mb-0">Directory of Student Assistants assigned to CPSC Computer Laboratories</p>
        </div>
        <button class="btn btn-gold btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#addSAModal">
            <i class="fas fa-user-plus me-1"></i> Add Student Assistant
        </button>
    </div>

    <?= renderFlash() ?>

    <!-- Filter Card -->
    <div class="card card-custom p-3 mb-4">
        <form method="GET" action="" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text border-end-0" style="background: #232337; border-color: #2d2d48; color: #a0a0b8;"><i class="fas fa-search"></i></span>
                    <input type="text" name="search" class="form-control form-control-dark border-start-0" placeholder="Search by Name, Student ID, or Username..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-dark">
                    <option value="">All Statuses</option>
                    <option value="approved" <?= ($status_filter === 'approved') ? 'selected' : '' ?>>Approved</option>
                    <option value="pending" <?= ($status_filter === 'pending') ? 'selected' : '' ?>>Pending</option>
                    <option value="terminated" <?= ($status_filter === 'terminated') ? 'selected' : '' ?>>Terminated</option>
                    <option value="rejected" <?= ($status_filter === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-emerald px-3 flex-grow-1">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($status_filter)): ?>
                    <a href="manage_sa.php" class="btn btn-outline-secondary px-3">
                        <i class="fas fa-undo me-1"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- SAs Table Card -->
    <div class="card card-custom p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-white mb-0">Student Assistants List (<?= count($sa_list) ?>)</h5>
        </div>

        <div class="table-responsive">
            <table class="table table-dark-custom align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email & Course</th>
                        <th>Assigned Lab</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sa_list)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-secondary">
                                <i class="fas fa-user-slash me-2"></i> No Student Assistants found matching criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sa_list as $sa): ?>
                            <tr>
                                <td class="mono text-muted">#<?= $sa['user_id'] ?></td>
                                <td class="mono fw-bold text-warning"><?= htmlspecialchars($sa['student_id'] ?: '---') ?></td>
                                <td>
                                    <div class="fw-bold text-white"><?= htmlspecialchars($sa['full_name']) ?></div>
                                    <small class="text-muted">Registered <?= formatDate($sa['created_at']) ?></small>
                                </td>
                                <td class="mono"><?= htmlspecialchars($sa['username']) ?></td>
                                <td>
                                    <div><i class="fas fa-envelope text-secondary me-1"></i> <?= htmlspecialchars($sa['email']) ?></div>
                                    <small class="text-info"><?= htmlspecialchars($sa['course_year']) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-dark border border-secondary"><?= htmlspecialchars($sa['lab_assigned']) ?></span>
                                </td>
                                <td>
                                    <?php if ($sa['status'] === 'approved'): ?>
                                        <span class="badge badge-approved"><i class="fas fa-check-circle me-1"></i> Approved</span>
                                    <?php elseif ($sa['status'] === 'pending'): ?>
                                        <span class="badge badge-pending"><i class="fas fa-hourglass-half me-1"></i> Pending</span>
                                    <?php elseif ($sa['status'] === 'terminated'): ?>
                                        <span class="badge badge-terminated"><i class="fas fa-ban me-1"></i> Terminated</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= ucfirst($sa['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group">
                                        <!-- Edit Button -->
                                        <button class="btn btn-outline-info btn-sm" title="Edit SA" 
                                            onclick='openEditModal(<?= json_encode($sa) ?>)'>
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        <!-- Reset PW Button -->
                                        <button class="btn btn-outline-warning btn-sm" title="Reset Password" 
                                            onclick="openResetPwModal(<?= $sa['user_id'] ?>, '<?= htmlspecialchars(addslashes($sa['full_name'])) ?>')">
                                            <i class="fas fa-key"></i>
                                        </button>

                                        <!-- Status Action -->
                                        <?php if ($sa['status'] === 'terminated'): ?>
                                            <form method="POST" action="" class="d-inline" data-confirm="Reactivate account for <?= htmlspecialchars(addslashes($sa['full_name'])) ?>?" data-confirm-title="Reactivate Student Assistant" data-confirm-btn="Yes, Reactivate" data-confirm-color="#00b894" data-confirm-icon="question">
                                                <input type="hidden" name="action" value="reactivate_sa">
                                                <input type="hidden" name="user_id" value="<?= $sa['user_id'] ?>">
                                                <button type="submit" class="btn btn-outline-success btn-sm" title="Reactivate Account">
                                                    <i class="fas fa-user-check"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" action="" class="d-inline" data-confirm="Are you sure you want to TERMINATE SA <?= htmlspecialchars(addslashes($sa['full_name'])) ?>? They will no longer be able to log in or clock in." data-confirm-title="Terminate Student Assistant" data-confirm-btn="Yes, Terminate" data-confirm-color="#e74c3c" data-confirm-icon="warning">
                                                <input type="hidden" name="action" value="terminate_sa">
                                                <input type="hidden" name="user_id" value="<?= $sa['user_id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Terminate SA">
                                                    <i class="fas fa-user-slash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- MODAL: ADD STUDENT ASSISTANT -->
<div class="modal fade" id="addSAModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold text-white"><i class="fas fa-user-plus text-warning me-2"></i>Add Student Assistant</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_sa">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Student ID Number</label>
                        <input type="text" name="student_id" class="form-control form-control-dark" placeholder="e.g. 2024-CPSC-0099" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Full Name</label>
                        <input type="text" name="full_name" class="form-control form-control-dark" placeholder="Full Name" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Username</label>
                            <input type="text" name="username" class="form-control form-control-dark" placeholder="Username" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Initial Password</label>
                            <input type="text" name="password" class="form-control form-control-dark" value="pass123" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Email Address</label>
                        <input type="email" name="email" class="form-control form-control-dark" placeholder="email@cpsc.edu.ph" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Course & Year</label>
                            <input type="text" name="course_year" class="form-control form-control-dark" value="BSIT 3rd Year">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Assigned Lab</label>
                            <select name="lab_assigned" class="form-select form-select-dark">
                                <option value="Computer Laboratory (Main)">Computer Laboratory (Main)</option>
                                <option value="Computer Laboratory 2">Computer Laboratory 2</option>
                                <option value="Networking & Hardware Lab">Networking & Hardware Lab</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold">Save Student Assistant</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: EDIT STUDENT ASSISTANT -->
<div class="modal fade" id="editSAModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold text-white"><i class="fas fa-edit text-info me-2"></i>Edit Student Assistant</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit_sa">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Student ID Number</label>
                        <input type="text" name="student_id" id="edit_student_id" class="form-control form-control-dark" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Full Name</label>
                        <input type="text" name="full_name" id="edit_full_name" class="form-control form-control-dark" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Email Address</label>
                        <input type="email" name="email" id="edit_email" class="form-control form-control-dark" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Course & Year</label>
                            <input type="text" name="course_year" id="edit_course_year" class="form-control form-control-dark">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Assigned Lab</label>
                            <select name="lab_assigned" id="edit_lab_assigned" class="form-select form-select-dark">
                                <option value="Computer Laboratory (Main)">Computer Laboratory (Main)</option>
                                <option value="Computer Laboratory 2">Computer Laboratory 2</option>
                                <option value="Networking & Hardware Lab">Networking & Hardware Lab</option>
                            </select>
                        </div>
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

<!-- MODAL: RESET PASSWORD -->
<div class="modal fade" id="resetPwModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold text-white"><i class="fas fa-key text-warning me-2"></i>Reset SA Password</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="reset_pw">
                <input type="hidden" name="user_id" id="reset_user_id">
                <div class="modal-body">
                    <p class="text-secondary small">Set a new password for <strong id="reset_user_name" class="text-white"></strong>:</p>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">New Password (Min 4 chars)</label>
                        <input type="text" name="new_password" id="reset_password_field" class="form-control form-control-dark mono" value="pass123" required>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('reset_password_field').value = 'CPSC' + Math.floor(1000 + Math.random() * 9000);">
                        <i class="fas fa-random me-1"></i> Generate Random Password
                    </button>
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
function openEditModal(sa) {
    document.getElementById('edit_user_id').value = sa.user_id;
    document.getElementById('edit_student_id').value = sa.student_id || '';
    document.getElementById('edit_full_name').value = sa.full_name || '';
    document.getElementById('edit_email').value = sa.email || '';
    document.getElementById('edit_course_year').value = sa.course_year || '';
    document.getElementById('edit_lab_assigned').value = sa.lab_assigned || 'Computer Laboratory (Main)';
    new bootstrap.Modal(document.getElementById('editSAModal')).show();
}

function openResetPwModal(userId, fullName) {
    document.getElementById('reset_user_id').value = userId;
    document.getElementById('reset_user_name').textContent = fullName;
    new bootstrap.Modal(document.getElementById('resetPwModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
