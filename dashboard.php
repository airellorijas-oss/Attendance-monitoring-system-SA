<?php
/**
 * Student Assistant Self-Service Dashboard
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

require_once '../config/database.php';
require_once '../config/helpers.php';
requireRole('sa');

$page_title = "SA Dashboard";
$sa_id = (int)$_SESSION['user_id'];

$target_hours = (int)getSystemSetting($pdo, 'required_monthly_hours', '100');
$curr_month = (int)date('n');
$curr_year = (int)date('Y');
$first_day_month = date('Y-m-01');

// Fetch user profile
$stmt_u = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt_u->execute([$sa_id]);
$sa_user = $stmt_u->fetch();

// Total minutes this month
$stmt_mins = $pdo->prepare("SELECT SUM(total_minutes) FROM attendance_records WHERE user_id = ? AND MONTH(date) = ? AND YEAR(date) = ?");
$stmt_mins->execute([$sa_id, $curr_month, $curr_year]);
$month_mins = (int)$stmt_mins->fetchColumn();

$month_hours_formatted = minutesToHoursMinutes($month_mins);
$month_hours_num = round($month_mins / 60, 1);
$completion_pct = ($target_hours > 0) ? min(100, round(($month_hours_num / $target_hours) * 100)) : 0;
$remaining_hours = max(0, round($target_hours - $month_hours_num, 1));

// Today's duty record (Student Assistant view only)
$stmt_today = $pdo->prepare("SELECT * FROM attendance_records WHERE user_id = ? AND date = ? ORDER BY record_id DESC LIMIT 1");
$stmt_today->execute([$sa_id, date('Y-m-d')]);
$today_log = $stmt_today->fetch();

// Recent logs
$stmt_rec = $pdo->prepare("SELECT * FROM attendance_records WHERE user_id = ? ORDER BY date DESC, record_id DESC LIMIT 10");
$stmt_rec->execute([$sa_id]);
$my_logs = $stmt_rec->fetchAll();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="flex-grow-1 p-4" style="min-width: 0; overflow-y: auto; max-height: 100vh;">
    <!-- Topbar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 pb-3 border-bottom" style="border-color: var(--border-color) !important;">
        <div>
            <h3 class="fw-bold text-white mb-1">
                👋 Welcome, <span style="color: var(--accent-gold);"><?= htmlspecialchars($sa_user['full_name']) ?></span>
            </h3>
            <p class="text-secondary small mb-0">Student Assistant &bull; <?= htmlspecialchars($sa_user['lab_assigned']) ?> &bull; <?= htmlspecialchars($sa_user['course_year']) ?></p>
        </div>
        <div class="d-flex gap-2">
            <a href="dtr.php" class="btn btn-gold btn-sm px-3 py-2">
                <i class="fas fa-file-invoice me-1"></i> View My DTR
            </a>
            <a href="../kiosk.php" class="btn btn-emerald btn-sm px-3 py-2">
                <i class="fas fa-clock me-1"></i> Open Kiosk
            </a>
        </div>
    </div>

    <!-- Monthly Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card card-custom p-3 h-100">
                <span class="text-secondary small fw-semibold text-uppercase">Rendered This Month</span>
                <h2 class="fw-bold text-success mt-1 mb-0"><?= $month_hours_formatted ?></h2>
                <small class="text-secondary"><?= $month_hours_num ?> hours for <?= date('F Y') ?></small>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card card-custom p-3 h-100">
                <span class="text-secondary small fw-semibold text-uppercase">Monthly Target</span>
                <h2 class="fw-bold text-white mt-1 mb-0"><?= $target_hours ?>:00</h2>
                <small class="text-secondary">Required hours quota</small>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card card-custom p-3 h-100">
                <span class="text-secondary small fw-semibold text-uppercase">Remaining Balance</span>
                <h2 class="fw-bold <?= ($remaining_hours == 0) ? 'text-success' : 'text-warning' ?> mt-1 mb-0">
                    <?= ($remaining_hours > 0) ? $remaining_hours . ' hrs' : 'COMPLETED 🎉' ?>
                </h2>
                <small class="text-secondary">Hours left to complete</small>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card card-custom p-3 h-100">
                <span class="text-secondary small fw-semibold text-uppercase">Completion Rate</span>
                <h2 class="fw-bold text-info mt-1 mb-0"><?= $completion_pct ?>%</h2>
                <small class="text-secondary">Towards monthly quota</small>
            </div>
        </div>
    </div>

    <!-- Progress Bar -->
    <div class="card card-custom p-3 mb-4">
        <div class="d-flex justify-content-between mb-1">
            <span class="small text-white fw-bold">Quota Progress (<?= date('F Y') ?>)</span>
            <span class="small text-muted"><?= $month_hours_num ?> / <?= $target_hours ?> Hours</span>
        </div>
        <div class="progress" style="height: 12px; background-color: #232337;">
            <div class="progress-bar bg-success" role="progressbar" style="width: <?= $completion_pct ?>%;"></div>
        </div>
    </div>

    <!-- My Duty Information (Student Assistant only) -->
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card card-custom p-4 h-100">
                <h5 class="fw-bold text-white mb-3">
                    <i class="fas fa-id-badge text-info me-2"></i> My Duty Information
                </h5>
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="text-secondary text-uppercase fw-semibold" style="font-size: 11px;">Student ID</div>
                        <div class="mono text-white"><?= htmlspecialchars($sa_user['student_id'] ?: '---') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-secondary text-uppercase fw-semibold" style="font-size: 11px;">Course / Year</div>
                        <div class="text-white"><?= htmlspecialchars($sa_user['course_year'] ?: '---') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-secondary text-uppercase fw-semibold" style="font-size: 11px;">Lab Assigned</div>
                        <div class="text-white"><?= htmlspecialchars($sa_user['lab_assigned'] ?: '---') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-secondary text-uppercase fw-semibold" style="font-size: 11px;">Monthly Quota</div>
                        <div class="text-white"><?= $target_hours ?> hours</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-secondary text-uppercase fw-semibold" style="font-size: 11px;">Account Status</div>
                        <div><span class="badge bg-success"><?= strtoupper($sa_user['status']) ?></span></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-secondary text-uppercase fw-semibold" style="font-size: 11px;">Shift Schedule</div>
                        <div class="text-white">AM 08:00 - 12:00 &bull; PM 13:00 - 17:00</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card card-custom p-4 h-100">
                <h5 class="fw-bold text-white mb-3">
                    <i class="fas fa-calendar-day text-success me-2"></i> My Duty Today
                </h5>
                <?php if (!$today_log): ?>
                    <p class="text-secondary small mb-0">
                        You have no attendance record today. Scan your Student ID at the Lab Kiosk to clock in.
                    </p>
                <?php else: ?>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Session</span>
                        <span class="badge <?= ($today_log['session_type'] === 'AM') ? 'bg-warning text-dark' : 'bg-primary' ?>" id="todaySession"><?= $today_log['session_type'] ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Clock In</span>
                        <span class="mono text-success fw-bold"><?= formatTime($today_log['clock_in_time']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Clock Out</span>
                        <span class="mono text-warning fw-bold"><?= (!empty($today_log['clock_out_time']) && $today_log['clock_out_time'] !== '00:00:00') ? formatTime($today_log['clock_out_time']) : 'Not yet' ?></span>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span class="text-secondary">Rendered</span>
                        <span class="mono text-white fw-bold"><?= minutesToHoursMinutes($today_log['total_minutes']) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Logs -->
    <div class="card card-custom p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-white mb-0">
                <i class="fas fa-history text-info me-2"></i> My Recent Attendance Entries
            </h5>
            <a href="dtr.php" class="btn btn-outline-warning btn-sm">Full Monthly DTR <i class="fas fa-arrow-right ms-1"></i></a>
        </div>

        <div class="table-responsive">
            <table class="table table-dark-custom align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Session</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th>Rendered Hours</th>
                        <th>Status</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($my_logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-secondary">
                                No attendance records found yet. Scan your ID at the Computer Lab Kiosk!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($my_logs as $l): ?>
                            <tr>
                                <td class="mono fw-semibold"><?= formatDate($l['date']) ?></td>
                                <td>
                                    <span class="badge <?= ($l['session_type'] === 'AM') ? 'bg-warning text-dark' : 'bg-primary' ?>">
                                        <?= $l['session_type'] ?>
                                    </span>
                                </td>
                                <td class="mono text-success fw-bold"><?= formatTime($l['clock_in_time']) ?></td>
                                <td class="mono text-warning">
                                    <?= (!empty($l['clock_out_time']) && $l['clock_out_time'] !== '00:00:00') ? formatTime($l['clock_out_time']) : '<span class="badge bg-secondary">In Progress</span>' ?>
                                </td>
                                <td class="mono fw-bold text-white"><?= minutesToHoursMinutes($l['total_minutes']) ?></td>
                                <td>
                                    <?php if ($l['status'] === 'present'): ?>
                                        <span class="badge bg-success">Present</span>
                                    <?php elseif ($l['status'] === 'late'): ?>
                                        <span class="badge bg-warning text-dark">Late</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= ucfirst($l['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-secondary"><?= htmlspecialchars($l['notes'] ?: '---') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
