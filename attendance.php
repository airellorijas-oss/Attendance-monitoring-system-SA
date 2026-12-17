<?php
/**
 * Master Attendance Records Management
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

require_once '../config/database.php';
require_once '../config/helpers.php';
requireRole('admin');

$page_title = "Master Attendance Records";

// Handle Actions (Edit Record, Add Manual Record, Delete Record)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. EDIT ATTENDANCE RECORD
    if ($action === 'edit_record') {
        $record_id  = (int)($_POST['record_id'] ?? 0);
        $date       = clean($_POST['date'] ?? '');
        $clock_in   = clean($_POST['clock_in_time'] ?? '');
        $clock_out  = clean($_POST['clock_out_time'] ?? '');
        $session    = clean($_POST['session_type'] ?? 'AM');
        $status     = clean($_POST['status'] ?? 'present');
        $notes      = clean($_POST['notes'] ?? '');

        if ($record_id > 0 && !empty($date) && !empty($clock_in)) {
            try {
                // Ensure proper time format
                if (strlen($clock_in) === 5) $clock_in .= ':00';
                if (!empty($clock_out) && strlen($clock_out) === 5) $clock_out .= ':00';

                $total_mins = calculateMinutes($clock_in, $clock_out);

                $upd = $pdo->prepare("
                    UPDATE attendance_records 
                    SET date = ?, clock_in_time = ?, clock_out_time = ?, session_type = ?, 
                        status = ?, total_minutes = ?, notes = ?, admin_edited = 1, edited_by = ?
                    WHERE record_id = ?
                ");
                $upd->execute([$date, $clock_in, $clock_out ?: null, $session, $status, $total_mins, $notes, $_SESSION['user_id'], $record_id]);

                logAudit($pdo, 'EDIT_ATTENDANCE', "Admin edited attendance record #{$record_id}");
                setFlash('success', 'Attendance record updated successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error updating record: ' . $e->getMessage());
            }
        }
        header("Location: attendance.php?" . http_build_query($_GET));
        exit;
    }

    // 2. ADD MANUAL RECORD
    if ($action === 'add_manual') {
        $user_id    = (int)($_POST['user_id'] ?? 0);
        $date       = clean($_POST['date'] ?? date('Y-m-d'));
        $clock_in   = clean($_POST['clock_in_time'] ?? '08:00');
        $clock_out  = clean($_POST['clock_out_time'] ?? '12:00');
        $session    = clean($_POST['session_type'] ?? 'AM');
        $status     = clean($_POST['status'] ?? 'present');
        $notes      = clean($_POST['notes'] ?? 'Manual administrative entry');

        if ($user_id > 0 && !empty($date) && !empty($clock_in)) {
            try {
                if (strlen($clock_in) === 5) $clock_in .= ':00';
                if (!empty($clock_out) && strlen($clock_out) === 5) $clock_out .= ':00';

                $total_mins = calculateMinutes($clock_in, $clock_out);

                $ins = $pdo->prepare("
                    INSERT INTO attendance_records (user_id, date, clock_in_time, clock_out_time, session_type, status, total_minutes, admin_edited, edited_by, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
                ");
                $ins->execute([$user_id, $date, $clock_in, $clock_out ?: null, $session, $status, $total_mins, $_SESSION['user_id'], $notes]);

                logAudit($pdo, 'ADD_MANUAL_ATTENDANCE', "Manual attendance added for user ID #{$user_id} on {$date}");
                setFlash('success', 'Manual attendance record added successfully.');
            } catch (Exception $e) {
                setFlash('danger', 'Error adding record: ' . $e->getMessage());
            }
        }
        header("Location: attendance.php?" . http_build_query($_GET));
        exit;
    }

    // 3. DELETE RECORD
    if ($action === 'delete_record') {
        $record_id = (int)($_POST['record_id'] ?? 0);
        if ($record_id > 0) {
            try {
                $del = $pdo->prepare("DELETE FROM attendance_records WHERE record_id = ?");
                $del->execute([$record_id]);
                logAudit($pdo, 'DELETE_ATTENDANCE', "Deleted record #{$record_id}");
                setFlash('warning', 'Attendance record deleted.');
            } catch (Exception $e) {
                setFlash('danger', 'Error deleting record: ' . $e->getMessage());
            }
        }
        header("Location: attendance.php?" . http_build_query($_GET));
        exit;
    }
}

// Filter parameters
$start_date = clean($_GET['start_date'] ?? date('Y-m-01'));
$end_date   = clean($_GET['end_date'] ?? date('Y-m-d'));
$sa_filter  = (int)($_GET['sa_id'] ?? 0);
$sess_filter= clean($_GET['session'] ?? '');
$stat_filter= clean($_GET['status'] ?? '');

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=CPSC_Lab_Attendance_' . date('Ymd_His') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Record ID', 'Date', 'Student ID', 'Student Assistant Name', 'Session', 'Clock In', 'Clock Out', 'Total Minutes', 'Total Hours', 'Status', 'Auto-Closed', 'Admin Edited', 'Notes']);

    $sql_csv = "
        SELECT a.*, u.full_name, u.student_id 
        FROM attendance_records a
        JOIN users u ON a.user_id = u.user_id
        WHERE a.date BETWEEN ? AND ?
    ";
    $p_csv = [$start_date, $end_date];
    if ($sa_filter > 0) { $sql_csv .= " AND a.user_id = ?"; $p_csv[] = $sa_filter; }
    if (!empty($sess_filter)) { $sql_csv .= " AND a.session_type = ?"; $p_csv[] = $sess_filter; }
    if (!empty($stat_filter)) { $sql_csv .= " AND a.status = ?"; $p_csv[] = $stat_filter; }
    $sql_csv .= " ORDER BY a.date DESC, a.clock_in_time ASC";

    $stmt_c = $pdo->prepare($sql_csv);
    $stmt_c->execute($p_csv);
    while ($row = $stmt_c->fetch()) {
        fputcsv($output, [
            $row['record_id'],
            $row['date'],
            $row['student_id'] ?: '---',
            $row['full_name'],
            $row['session_type'],
            $row['clock_in_time'],
            $row['clock_out_time'] ?: '--:--',
            $row['total_minutes'],
            minutesToHoursMinutes($row['total_minutes']),
            $row['status'],
            $row['auto_closed'] ? 'Yes' : 'No',
            $row['admin_edited'] ? 'Yes' : 'No',
            $row['notes']
        ]);
    }
    fclose($output);
    exit;
}

// Fetch SAs for dropdown
$all_sas = $pdo->query("SELECT user_id, full_name, student_id FROM users WHERE role = 'sa' ORDER BY full_name ASC")->fetchAll();

// Main Query
$sql = "
    SELECT a.*, u.full_name, u.student_id, u.username, u.course_year
    FROM attendance_records a
    JOIN users u ON a.user_id = u.user_id
    WHERE a.date BETWEEN ? AND ?
";
$params = [$start_date, $end_date];

if ($sa_filter > 0) {
    $sql .= " AND a.user_id = ?";
    $params[] = $sa_filter;
}
if (!empty($sess_filter)) {
    $sql .= " AND a.session_type = ?";
    $params[] = $sess_filter;
}
if (!empty($stat_filter)) {
    $sql .= " AND a.status = ?";
    $params[] = $stat_filter;
}

$sql .= " ORDER BY a.date DESC, a.clock_in_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Summary stats of filtered data
$total_shifts = count($records);
$total_minutes = array_sum(array_column($records, 'total_minutes'));
$total_hours_formatted = minutesToHoursMinutes($total_minutes);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="flex-grow-1 p-4" style="min-width: 0; overflow-y: auto; max-height: 100vh;">
    <!-- Topbar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 pb-3 border-bottom" style="border-color: var(--border-color) !important;">
        <div>
            <h3 class="fw-bold text-white mb-1">
                📊 <span style="color: var(--accent-gold);">Attendance</span> Master Records
            </h3>
            <p class="text-secondary small mb-0">Search, filter, audit, and correct Computer Laboratory attendance logs</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-gold btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#addManualModal">
                <i class="fas fa-plus-circle me-1"></i> Add Manual Entry
            </button>
            <a href="attendance.php?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn btn-outline-success btn-sm px-3 py-2">
                <i class="fas fa-file-excel me-1"></i> Export to CSV
            </a>
        </div>
    </div>

    <?= renderFlash() ?>

    <!-- Filter Card -->
    <div class="card card-custom p-3 mb-4">
        <form method="GET" action="" class="row g-2 align-items-end">
            <div class="col-md-2 col-sm-6">
                <label class="form-label text-muted small fw-semibold">FROM DATE</label>
                <input type="date" name="start_date" class="form-control form-control-dark" value="<?= htmlspecialchars($start_date) ?>">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label text-muted small fw-semibold">TO DATE</label>
                <input type="date" name="end_date" class="form-control form-control-dark" value="<?= htmlspecialchars($end_date) ?>">
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label text-muted small fw-semibold">STUDENT ASSISTANT</label>
                <select name="sa_id" class="form-select form-select-dark">
                    <option value="0">All Student Assistants</option>
                    <?php foreach ($all_sas as $s): ?>
                        <option value="<?= $s['user_id'] ?>" <?= ($sa_filter == $s['user_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['student_id'] ?: 'No ID') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-3">
                <label class="form-label text-muted small fw-semibold">SESSION</label>
                <select name="session" class="form-select form-select-dark">
                    <option value="">All Sessions</option>
                    <option value="AM" <?= ($sess_filter === 'AM') ? 'selected' : '' ?>>AM Session</option>
                    <option value="PM" <?= ($sess_filter === 'PM') ? 'selected' : '' ?>>PM Session</option>
                </select>
            </div>
            <div class="col-md-3 col-sm-9 d-flex gap-2">
                <button type="submit" class="btn btn-emerald flex-grow-1">
                    <i class="fas fa-search me-1"></i> Apply Filters
                </button>
                <a href="attendance.php" class="btn btn-outline-secondary">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Metrics Strip -->
    <div class="d-flex gap-3 mb-3 flex-wrap">
        <div class="badge bg-dark border border-secondary px-3 py-2" style="font-size: 13px;">
            <i class="fas fa-list me-1 text-warning"></i> Total Logged Shifts: <strong><?= $total_shifts ?></strong>
        </div>
        <div class="badge bg-dark border border-secondary px-3 py-2" style="font-size: 13px;">
            <i class="fas fa-stopwatch me-1 text-success"></i> Total Rendered Time: <strong><?= $total_hours_formatted ?> hrs</strong>
        </div>
    </div>

    <!-- Attendance Table -->
    <div class="card card-custom p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-dark-custom align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Student Assistant</th>
                        <th>Session</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th>Total Hours</th>
                        <th>Status</th>
                        <th>Audit Badges</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-4 text-secondary">
                                <i class="fas fa-calendar-times me-2"></i> No attendance records found for this period.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($records as $r): ?>
                            <tr>
                                <td class="mono text-muted">#<?= $r['record_id'] ?></td>
                                <td class="mono fw-semibold"><?= formatDate($r['date']) ?></td>
                                <td>
                                    <div class="fw-bold text-white"><?= htmlspecialchars($r['full_name']) ?></div>
                                    <small class="text-secondary mono"><?= htmlspecialchars($r['student_id'] ?: $r['username']) ?></small>
                                </td>
                                <td>
                                    <span class="badge <?= ($r['session_type'] === 'AM') ? 'bg-warning text-dark' : 'bg-primary' ?>">
                                        <?= $r['session_type'] ?>
                                    </span>
                                </td>
                                <td class="mono text-success fw-bold"><?= formatTime($r['clock_in_time']) ?></td>
                                <td class="mono text-warning">
                                    <?= (!empty($r['clock_out_time']) && $r['clock_out_time'] !== '00:00:00') ? formatTime($r['clock_out_time']) : '<span class="badge bg-secondary">Unclosed</span>' ?>
                                </td>
                                <td class="mono fw-bold text-white">
                                    <?= minutesToHoursMinutes($r['total_minutes']) ?>
                                </td>
                                <td>
                                    <?php if ($r['status'] === 'present'): ?>
                                        <span class="badge bg-success">Present</span>
                                    <?php elseif ($r['status'] === 'late'): ?>
                                        <span class="badge bg-warning text-dark">Late</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><?= ucfirst($r['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($r['auto_closed']): ?>
                                        <span class="badge bg-warning text-dark" title="Auto-closed by system"><i class="fas fa-exclamation-triangle"></i> Auto</span>
                                    <?php endif; ?>
                                    <?php if ($r['admin_edited']): ?>
                                        <span class="badge bg-info text-dark" title="Edited by Administrator"><i class="fas fa-pen"></i> Edited</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group">
                                        <button class="btn btn-outline-info btn-sm" title="Edit Record" onclick='openEditRecordModal(<?= json_encode($r) ?>)'>
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" action="" class="d-inline" data-confirm="Are you sure you want to permanently delete this attendance record?" data-confirm-title="Delete Attendance Record" data-confirm-btn="Yes, Delete Record" data-confirm-color="#e74c3c" data-confirm-icon="warning">
                                            <input type="hidden" name="action" value="delete_record">
                                            <input type="hidden" name="record_id" value="<?= $r['record_id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete Entry">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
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

<!-- MODAL: EDIT ATTENDANCE RECORD -->
<div class="modal fade" id="editRecordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold text-white"><i class="fas fa-edit text-warning me-2"></i>Edit Attendance Record</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit_record">
                <input type="hidden" name="record_id" id="edit_rec_id">
                <div class="modal-body">
                    <p class="text-secondary small mb-3">Editing attendance for <strong id="edit_rec_sa_name" class="text-white"></strong></p>

                    <div class="mb-3">
                        <label class="form-label small text-secondary">Date</label>
                        <input type="date" name="date" id="edit_rec_date" class="form-control form-control-dark" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Clock In (HH:mm)</label>
                            <input type="time" step="1" name="clock_in_time" id="edit_rec_in" class="form-control form-control-dark" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Clock Out (HH:mm)</label>
                            <input type="time" step="1" name="clock_out_time" id="edit_rec_out" class="form-control form-control-dark">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Session Type</label>
                            <select name="session_type" id="edit_rec_session" class="form-select form-select-dark">
                                <option value="AM">AM</option>
                                <option value="PM">PM</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Status</label>
                            <select name="status" id="edit_rec_status" class="form-select form-select-dark">
                                <option value="present">Present</option>
                                <option value="late">Late</option>
                                <option value="absent">Absent</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-secondary">Admin Audit Notes</label>
                        <textarea name="notes" id="edit_rec_notes" class="form-control form-control-dark" rows="2" placeholder="Reason for editing or lab duty notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: ADD MANUAL RECORD -->
<div class="modal fade" id="addManualModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold text-white"><i class="fas fa-plus-circle text-success me-2"></i>Add Manual Attendance</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_manual">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Student Assistant</label>
                        <select name="user_id" class="form-select form-select-dark" required>
                            <option value="">Select Student Assistant...</option>
                            <?php foreach ($all_sas as $s): ?>
                                <option value="<?= $s['user_id'] ?>"><?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['student_id'] ?: $s['user_id']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-secondary">Date</label>
                        <input type="date" name="date" class="form-control form-control-dark" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Clock In Time</label>
                            <input type="time" name="clock_in_time" class="form-control form-control-dark" value="08:00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Clock Out Time</label>
                            <input type="time" name="clock_out_time" class="form-control form-control-dark" value="12:00">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Session Type</label>
                            <select name="session_type" class="form-select form-select-dark">
                                <option value="AM">AM</option>
                                <option value="PM">PM</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-secondary">Status</label>
                            <select name="status" class="form-select form-select-dark">
                                <option value="present">Present</option>
                                <option value="late">Late</option>
                                <option value="absent">Absent</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-secondary">Remarks / Duty Notes</label>
                        <textarea name="notes" class="form-control form-control-dark" rows="2" placeholder="Manual administrative entry..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-emerald">Add Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditRecordModal(r) {
    document.getElementById('edit_rec_id').value = r.record_id;
    document.getElementById('edit_rec_sa_name').textContent = r.full_name;
    document.getElementById('edit_rec_date').value = r.date;
    document.getElementById('edit_rec_in').value = r.clock_in_time || '';
    document.getElementById('edit_rec_out').value = r.clock_out_time || '';
    document.getElementById('edit_rec_session').value = r.session_type || 'AM';
    document.getElementById('edit_rec_status').value = r.status || 'present';
    document.getElementById('edit_rec_notes').value = r.notes || '';
    new bootstrap.Modal(document.getElementById('editRecordModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
