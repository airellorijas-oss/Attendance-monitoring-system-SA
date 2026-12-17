<?php
/**
 * Official CSC Form No. 48 (Daily Time Record) Printable Template
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

require_once 'config/database.php';
require_once 'config/helpers.php';

$sa_id = (int)($_GET['sa_id'] ?? 0);
$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year'] ?? date('Y'));

if ($sa_id === 0) {
    die("Error: No Student Assistant selected.");
}

// Fetch SA
$stmt_sa = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt_sa->execute([$sa_id]);
$sa = $stmt_sa->fetch();

if (!$sa) {
    die("Error: Student Assistant not found.");
}

// Fetch Settings
$college_name = getSystemSetting($pdo, 'college_name', 'Camiguin Polytechnic State College');
$campus_name  = getSystemSetting($pdo, 'campus_name', 'Main Campus, Balbagon, Mambajao, Camiguin');
$lab_name     = getSystemSetting($pdo, 'lab_name', 'Computer Laboratory (CPSC)');
$lab_supervisor = getSystemSetting($pdo, 'lab_supervisor', 'Engr. Laboratory In-Charge');
$lab_supervisor_title = getSystemSetting($pdo, 'lab_supervisor_title', 'Computer Laboratory Supervisor');

// Month Names
$month_names = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

$month_name = $month_names[$month] ?? date('F');
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);

// Initialize 1 to 31 days
$days_data = [];
for ($d = 1; $d <= 31; $d++) {
    $days_data[$d] = [
        'am_in'      => '',
        'am_out'     => '',
        'pm_in'      => '',
        'pm_out'     => '',
        'hours'      => 0,
        'mins'       => 0,
        'valid_day'  => ($d <= $days_in_month)
    ];
}

$total_monthly_minutes = 0;

// Query attendance records
$stmt_att = $pdo->prepare("
    SELECT * FROM attendance_records 
    WHERE user_id = ? AND MONTH(date) = ? AND YEAR(date) = ?
    ORDER BY date ASC, clock_in_time ASC
");
$stmt_att->execute([$sa_id, $month, $year]);
$records = $stmt_att->fetchAll();

foreach ($records as $r) {
    $day_num = (int)date('j', strtotime($r['date']));
    if (!isset($days_data[$day_num])) continue;

    $total_monthly_minutes += (int)$r['total_minutes'];

    if ($r['session_type'] === 'AM') {
        $days_data[$day_num]['am_in']  = date('h:i', strtotime($r['clock_in_time']));
        if (!empty($r['clock_out_time']) && $r['clock_out_time'] !== '00:00:00') {
            $days_data[$day_num]['am_out'] = date('h:i', strtotime($r['clock_out_time']));
        }
    } elseif ($r['session_type'] === 'PM') {
        $days_data[$day_num]['pm_in']  = date('h:i', strtotime($r['clock_in_time']));
        if (!empty($r['clock_out_time']) && $r['clock_out_time'] !== '00:00:00') {
            $days_data[$day_num]['pm_out'] = date('h:i', strtotime($r['clock_out_time']));
        }
    }

    $day_mins = $days_data[$day_num]['hours'] * 60 + $days_data[$day_num]['mins'] + (int)$r['total_minutes'];
    $days_data[$day_num]['hours'] = floor($day_mins / 60);
    $days_data[$day_num]['mins']  = $day_mins % 60;
}

$grand_hours = floor($total_monthly_minutes / 60);
$grand_mins  = $total_monthly_minutes % 60;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSC Form 48 - <?= htmlspecialchars($sa['full_name']) ?> (<?= $month_name ?> <?= $year ?>)</title>
    <link rel="icon" href="assets/img/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="assets/img/cpsc-logo-32.png" sizes="32x32">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
        }

        body {
            background-color: #555566;
            display: flex;
            justify-content: center;
            padding: 20px 0;
        }

        .screen-toolbar {
            position: fixed;
            top: 15px;
            right: 20px;
            background: #ffffff;
            padding: 10px 18px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            display: flex;
            gap: 10px;
            z-index: 1000;
        }

        .btn {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            border: none;
            display: flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }
        .btn-print { background: #00b894; color: #fff; }
        .btn-print:hover { background: #00a382; }
        .btn-close { background: #636e72; color: #fff; }

        /* The DTR Paper Form Container */
        .dtr-sheet {
            background: #ffffff;
            width: 480px;
            padding: 24px 30px;
            margin: 0 auto;
            color: #000000;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.4);
            border: 1px solid #ccc;
        }

        .header-section {
            text-align: center;
            margin-bottom: 8px;
        }
        .form-num {
            font-size: 11px;
            font-style: italic;
            text-align: left;
            margin-bottom: 2px;
        }
        .form-title {
            font-size: 17px;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 1px;
        }
        .sub-header {
            font-size: 11px;
            margin-bottom: 10px;
        }

        .name-box {
            text-align: center;
            border-bottom: 1px solid #000;
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
            padding-bottom: 2px;
            margin: 8px 20px 2px 20px;
        }
        .name-label {
            font-size: 10px;
            text-align: center;
            margin-bottom: 8px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            margin-bottom: 4px;
        }
        .info-line {
            border-bottom: 1px solid #000;
            font-weight: bold;
            padding: 0 6px;
        }

        .official-hours {
            font-size: 10px;
            margin: 6px 0 10px 0;
            line-height: 1.3;
        }

        /* 31-Day DTR Table */
        .dtr-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            text-align: center;
            border: 1px solid #000;
        }
        .dtr-table th, .dtr-table td {
            border: 1px solid #000;
            padding: 2px 1px;
            height: 15px;
        }
        .dtr-table th {
            font-weight: bold;
            background-color: #f7f7f7;
        }
        .dtr-table .col-day {
            width: 28px;
            font-weight: bold;
        }
        .dtr-table .col-time {
            width: 58px;
        }
        .dtr-table .col-under {
            width: 44px;
        }

        .total-row td {
            font-weight: bold;
            font-size: 10px;
            height: 18px;
        }

        /* Certification */
        .cert-clause {
            font-size: 9.5px;
            text-align: justify;
            margin-top: 10px;
            line-height: 1.25;
            font-style: italic;
            text-indent: 15px;
        }

        .sig-block {
            margin-top: 24px;
            text-align: center;
        }
        .sig-line {
            width: 220px;
            border-bottom: 1px solid #000;
            margin: 0 auto 3px auto;
        }
        .sig-title {
            font-size: 10px;
        }

        .verified-clause {
            font-size: 10px;
            margin-top: 14px;
            font-style: italic;
        }

        /* Print Specific CSS */
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .screen-toolbar {
                display: none !important;
            }
            .dtr-sheet {
                box-shadow: none;
                border: none;
                padding: 10px 15px;
                width: 100%;
                max-width: 480px;
                margin: 0 auto;
            }
            @page {
                size: portrait;
                margin: 10mm 15mm;
            }
        }
    </style>
</head>
<body>

<!-- Onscreen Toolbar (Hidden during print) -->
<div class="screen-toolbar">
    <button class="btn btn-print" onclick="window.print();">
        🖨️ Print Form 48
    </button>
    <button class="btn btn-close" onclick="if(window.history.length > 1){ window.history.back(); } else { window.location.href='index.php'; }">
        ⬅ Back
    </button>
</div>

<!-- CSC Form 48 DTR Form -->
<div class="dtr-sheet">
    <div class="header-section">
        <div class="form-num">Civil Service Form No. 48</div>
        <div class="form-title">DAILY TIME RECORD</div>
        <div class="sub-header">-----o0o-----</div>
    </div>

    <!-- SA Name Block -->
    <div class="name-box"><?= htmlspecialchars($sa['full_name']) ?></div>
    <div class="name-label">(Name of Student Assistant)</div>

    <!-- Month & Hours Info -->
    <div class="info-row">
        <span>For the month of: <span class="info-line"><?= $month_name ?>, <?= $year ?></span></span>
        <span>Student ID: <span class="info-line"><?= htmlspecialchars($sa['student_id'] ?: '---') ?></span></span>
    </div>

    <div class="official-hours">
        <strong>Official hours for arrival and departure:</strong><br>
        Regular Days: <u>8:00 AM – 12:00 PM / 1:00 PM – 5:00 PM</u><br>
        Assigned Station: <u><?= htmlspecialchars($sa['lab_assigned']) ?></u>
    </div>

    <!-- 31-Day Matrix -->
    <table class="dtr-table">
        <thead>
            <tr>
                <th rowspan="2" class="col-day">Day</th>
                <th colspan="2">A.M.</th>
                <th colspan="2">P.M.</th>
                <th colspan="2">UNDERTIME</th>
            </tr>
            <tr>
                <th class="col-time">Arrival</th>
                <th class="col-time">Departure</th>
                <th class="col-time">Arrival</th>
                <th class="col-time">Departure</th>
                <th class="col-under">Hours</th>
                <th class="col-under">Minutes</th>
            </tr>
        </thead>
        <tbody>
            <?php for ($d = 1; $d <= 31; $d++): ?>
                <?php $row = $days_data[$d]; ?>
                <tr>
                    <td class="col-day"><?= $d ?></td>
                    <?php if ($row['valid_day']): ?>
                        <td><?= $row['am_in'] ?></td>
                        <td><?= $row['am_out'] ?></td>
                        <td><?= $row['pm_in'] ?></td>
                        <td><?= $row['pm_out'] ?></td>
                        <td><?= ($row['hours'] > 0) ? $row['hours'] : '' ?></td>
                        <td><?= ($row['mins'] > 0) ? $row['mins'] : '' ?></td>
                    <?php else: ?>
                        <td></td><td></td><td></td><td></td><td></td><td></td>
                    <?php endif; ?>
                </tr>
            <?php endfor; ?>
            <tr class="total-row">
                <td colspan="5" style="text-align: right; padding-right: 8px;">TOTAL:</td>
                <td><?= $grand_hours ?></td>
                <td><?= $grand_mins ?></td>
            </tr>
        </tbody>
    </table>

    <!-- Certification Clause -->
    <div class="cert-clause">
        I certify on my honor that the above is a true and correct report of the hours of work performed, record of which was made daily at the time of arrival and departure from office.
    </div>

    <!-- SA Signature Block -->
    <div class="sig-block">
        <div class="sig-line"></div>
        <div class="sig-title" style="font-weight: bold; text-transform: uppercase;"><?= htmlspecialchars($sa['full_name']) ?></div>
        <div class="sig-title" style="font-size: 9px; color: #333;">Student Assistant Signature</div>
    </div>

    <!-- Supervisor Verification Clause -->
    <div class="verified-clause">
        Verified as to the prescribed office hours:
    </div>

    <!-- Supervisor Signature Block -->
    <div class="sig-block" style="margin-top: 28px;">
        <div class="sig-line" style="width: 250px;"></div>
        <div class="sig-title" style="font-weight: bold; text-transform: uppercase;"><?= htmlspecialchars($lab_supervisor) ?></div>
        <div class="sig-title"><?= htmlspecialchars($lab_supervisor_title) ?></div>
        <div class="sig-title" style="font-size: 9px;"><?= htmlspecialchars($college_name) ?></div>
    </div>
</div>

</body>
</html>
