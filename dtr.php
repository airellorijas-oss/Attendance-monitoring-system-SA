<?php
/**
 * Student Assistant Self-Service DTR Generator
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

require_once '../config/database.php';
require_once '../config/helpers.php';
requireRole('sa');

$page_title = "My Monthly DTR";
$sa_id = (int)$_SESSION['user_id'];

$selected_month = (int)($_GET['month'] ?? date('n'));
$selected_year  = (int)($_GET['year'] ?? date('Y'));

$target_hours = (int)getSystemSetting($pdo, 'required_monthly_hours', '100');

// Calculate Day-by-Day DTR Breakdown
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $selected_month, $selected_year);
$dtr_days = [];
for ($d = 1; $d <= $days_in_month; $d++) {
    $dtr_days[$d] = [
        'day'        => $d,
        'date'       => sprintf('%04d-%02d-%02d', $selected_year, $selected_month, $d),
        'day_name'   => date('D', strtotime(sprintf('%04d-%02d-%02d', $selected_year, $selected_month, $d))),
        'am_in'      => '',
        'am_out'     => '',
        'pm_in'      => '',
        'pm_out'     => '',
        'total_mins' => 0,
        'has_record' => false
    ];
}

$total_month_mins = 0;
$days_present = 0;

try {
    $stmt_att = $pdo->prepare("
        SELECT * FROM attendance_records 
        WHERE user_id = ? AND MONTH(date) = ? AND YEAR(date) = ?
        ORDER BY date ASC, clock_in_time ASC
    ");
    $stmt_att->execute([$sa_id, $selected_month, $selected_year]);
    $records = $stmt_att->fetchAll();

    foreach ($records as $r) {
        $day_num = (int)date('j', strtotime($r['date']));
        if (!isset($dtr_days[$day_num])) continue;

        $dtr_days[$day_num]['has_record'] = true;
        $dtr_days[$day_num]['total_mins'] += (int)$r['total_minutes'];

        if ($r['session_type'] === 'AM') {
            $dtr_days[$day_num]['am_in']  = formatTime($r['clock_in_time']);
            $dtr_days[$day_num]['am_out'] = (!empty($r['clock_out_time']) && $r['clock_out_time'] !== '00:00:00') ? formatTime($r['clock_out_time']) : '--:--';
        } elseif ($r['session_type'] === 'PM') {
            $dtr_days[$day_num]['pm_in']  = formatTime($r['clock_in_time']);
            $dtr_days[$day_num]['pm_out'] = (!empty($r['clock_out_time']) && $r['clock_out_time'] !== '00:00:00') ? formatTime($r['clock_out_time']) : '--:--';
        }
    }

    foreach ($dtr_days as $d) {
        if ($d['has_record']) {
            $days_present++;
            $total_month_mins += $d['total_mins'];
        }
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}

$total_hours_formatted = minutesToHoursMinutes($total_month_mins);
$total_hours_num = round($total_month_mins / 60, 2);
$completion_pct = ($target_hours > 0) ? min(100, round(($total_hours_num / $target_hours) * 100)) : 0;

$month_names = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="flex-grow-1 p-4" style="min-width: 0; overflow-y: auto; max-height: 100vh;">
    <!-- Topbar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 pb-3 border-bottom" style="border-color: var(--border-color) !important;">
        <div>
            <h3 class="fw-bold text-white mb-1">
                📋 <span style="color: var(--accent-gold);">My</span> Daily Time Record (DTR)
            </h3>
            <p class="text-secondary small mb-0">View monthly breakdown and print official CSC Form 48 for submission</p>
        </div>
        <a href="../dtr_print.php?sa_id=<?= $sa_id ?>&month=<?= $selected_month ?>&year=<?= $selected_year ?>" class="btn btn-gold btn-sm px-3 py-2">
            <i class="fas fa-print me-1"></i> Print My Official CSC Form 48
        </a>
    </div>

    <!-- Parameter Filter Card -->
    <div class="card card-custom p-3 mb-4">
        <form method="GET" action="" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label text-muted small fw-semibold">SELECT MONTH</label>
                <select name="month" class="form-select form-select-dark">
                    <?php foreach ($month_names as $num => $name): ?>
                        <option value="<?= $num ?>" <?= ($selected_month == $num) ? 'selected' : '' ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label text-muted small fw-semibold">SELECT YEAR</label>
                <select name="year" class="form-select form-select-dark">
                    <?php for ($y = 2023; $y <= (int)date('Y'); $y++): ?>
                        <option value="<?= $y ?>" <?= ($selected_year == $y) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-emerald w-100 py-2">
                    <i class="fas fa-filter me-1"></i> View DTR
                </button>
            </div>
        </form>
    </div>

    <!-- Summary Badges -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card card-custom p-3 text-center">
                <small class="text-secondary text-uppercase fw-semibold">Total Rendered</small>
                <h2 class="fw-bold text-success mt-1 mb-0"><?= $total_hours_formatted ?></h2>
                <small class="text-secondary"><?= $total_hours_num ?> hours</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-custom p-3 text-center">
                <small class="text-secondary text-uppercase fw-semibold">Required Monthly Quota</small>
                <h2 class="fw-bold text-white mt-1 mb-0"><?= $target_hours ?>:00</h2>
                <small class="text-secondary">Hours</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-custom p-3 text-center">
                <small class="text-secondary text-uppercase fw-semibold">Days Present</small>
                <h2 class="fw-bold text-info mt-1 mb-0"><?= $days_present ?> / <?= $days_in_month ?></h2>
                <small class="text-secondary"><?= $completion_pct ?>% Completed</small>
            </div>
        </div>
    </div>

    <!-- 31-Day Ledger -->
    <div class="card card-custom p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-white mb-0">
                <i class="fas fa-calendar-alt text-warning me-2"></i> <?= $month_names[$selected_month] ?> <?= $selected_year ?> Ledger
            </h5>
            <span class="badge bg-secondary">CSC Form 48 Breakdown</span>
        </div>

        <div class="table-responsive">
            <table class="table table-dark-custom align-middle text-center">
                <thead>
                    <tr>
                        <th rowspan="2" class="text-start" style="width: 140px;">Day & Date</th>
                        <th colspan="2" class="border-bottom text-warning">A.M. Session</th>
                        <th colspan="2" class="border-bottom text-info">P.M. Session</th>
                        <th rowspan="2">Hours Rendered</th>
                    </tr>
                    <tr>
                        <th>Arrival</th>
                        <th>Departure</th>
                        <th>Arrival</th>
                        <th>Departure</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dtr_days as $day): ?>
                        <?php 
                            $is_weekend = in_array($day['day_name'], ['Sat', 'Sun']);
                            $row_bg = $day['has_record'] ? 'background: rgba(0, 184, 148, 0.04);' : '';
                        ?>
                        <tr style="<?= $row_bg ?>">
                            <td class="text-start mono">
                                <span class="fw-bold <?= $is_weekend ? 'text-secondary' : 'text-white' ?>">
                                    <?= sprintf('%02d', $day['day']) ?>
                                </span>
                                <span class="badge bg-dark border border-secondary text-secondary ms-2" style="font-size: 11px;">
                                    <?= $day['day_name'] ?>
                                </span>
                            </td>
                            <td class="mono <?= !empty($day['am_in']) ? 'text-success fw-bold' : 'text-muted' ?>">
                                <?= !empty($day['am_in']) ? $day['am_in'] : '---' ?>
                            </td>
                            <td class="mono <?= !empty($day['am_out']) ? 'text-warning' : 'text-muted' ?>">
                                <?= !empty($day['am_out']) ? $day['am_out'] : '---' ?>
                            </td>
                            <td class="mono <?= !empty($day['pm_in']) ? 'text-success fw-bold' : 'text-muted' ?>">
                                <?= !empty($day['pm_in']) ? $day['pm_in'] : '---' ?>
                            </td>
                            <td class="mono <?= !empty($day['pm_out']) ? 'text-warning' : 'text-muted' ?>">
                                <?= !empty($day['pm_out']) ? $day['pm_out'] : '---' ?>
                            </td>
                            <td class="mono fw-bold <?= ($day['total_mins'] > 0) ? 'text-white' : 'text-muted' ?>">
                                <?= ($day['total_mins'] > 0) ? minutesToHoursMinutes($day['total_mins']) : '--:--' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #141426; border-top: 2px solid var(--accent-gold);">
                        <td colspan="5" class="text-end fw-bold text-warning text-uppercase py-3">TOTAL HOURS FOR THE MONTH:</td>
                        <td class="mono fw-bold text-success fs-5 py-3"><?= $total_hours_formatted ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
