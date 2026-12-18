<?php
/**
 * Real-Time Computer Lab Attendance Kiosk Terminal
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */

require_once 'config/database.php';
require_once 'config/helpers.php';

// Handle AJAX Clock-In / Clock-Out Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'kiosk_scan') {
    header('Content-Type: application/json');
    $scan_input = clean($_POST['scan_input'] ?? '');

    if (empty($scan_input)) {
        echo json_encode(['success' => false, 'message' => 'Please enter or scan a Student ID or Username.']);
        exit;
    }

    try {
        // Find user by student_id or username
        $stmt = $pdo->prepare("SELECT user_id, student_id, username, full_name, role, status, lab_assigned FROM users WHERE (student_id = ? OR username = ?) LIMIT 1");
        $stmt->execute([$scan_input, $scan_input]);
        $user = $stmt->fetch();

        if (!$user) {
            echo json_encode(['success' => false, 'message' => "Student ID or Username '{$scan_input}' not found."]);
            exit;
        }

        if ($user['status'] === 'pending') {
            echo json_encode(['success' => false, 'message' => "Account for {$user['full_name']} is still PENDING approval."]);
            exit;
        }

        if ($user['status'] === 'terminated' || $user['status'] === 'rejected') {
            echo json_encode(['success' => false, 'message' => "Account is {$user['status']}. Please see Lab Supervisor."]);
            exit;
        }

        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $currentTime = date('H:i:s');
        $currentSession = determineSessionType($currentTime); // 'AM' or 'PM'

        // Check if there is an active (unclosed) clock-in record for today
        $stmt_active = $pdo->prepare("
            SELECT * FROM attendance_records 
            WHERE user_id = ? AND date = ? AND (clock_out_time IS NULL OR clock_out_time = '00:00:00')
            ORDER BY record_id DESC LIMIT 1
        ");
        $stmt_active->execute([$user['user_id'], $today]);
        $active_record = $stmt_active->fetch();

        if ($active_record) {
            // CLOCK OUT ACTION
            $record_id = $active_record['record_id'];
            $clock_in = $active_record['clock_in_time'];
            $total_minutes = calculateMinutes($clock_in, $currentTime);
            $hours_rendered = minutesToHoursMinutes($total_minutes);

            $stmt_out = $pdo->prepare("
                UPDATE attendance_records 
                SET clock_out_time = ?, total_minutes = ?
                WHERE record_id = ?
            ");
            $stmt_out->execute([$currentTime, $total_minutes, $record_id]);

            logAudit($pdo, 'CLOCK_OUT', "SA {$user['full_name']} clocked OUT at {$currentTime} ({$hours_rendered} rendered)");

            echo json_encode([
                'success'        => true,
                'action_type'    => 'CLOCK_OUT',
                'full_name'      => $user['full_name'],
                'student_id'     => $user['student_id'] ?: $user['username'],
                'time_formatted' => formatTime($currentTime),
                'session'        => $active_record['session_type'],
                'duration'       => $hours_rendered,
                'message'        => "Goodbye, {$user['full_name']}! Successfully clocked OUT."
            ]);
            exit;
        } else {
            // CLOCK IN ACTION
            // Check if user already clocked in for this specific session today
            $stmt_session_check = $pdo->prepare("
                SELECT COUNT(*) FROM attendance_records 
                WHERE user_id = ? AND date = ? AND session_type = ?
            ");
            $stmt_session_check->execute([$user['user_id'], $today, $currentSession]);
            $already_has_session = $stmt_session_check->fetchColumn() > 0;

            if ($already_has_session) {
                // If they already completed this session, allow clocking in again as an extra shift
                $notes = "Additional shift for {$currentSession}";
            } else {
                $notes = "Standard {$currentSession} lab duty";
            }

            // Determine if late (e.g. after 08:30 for AM or after 13:30 for PM)
            $status = 'present';
            $hour = (int)date('H');
            $minute = (int)date('i');
            if (($currentSession === 'AM' && ($hour > 8 || ($hour === 8 && $minute > 30))) ||
                ($currentSession === 'PM' && ($hour > 13 || ($hour === 13 && $minute > 30)))) {
                $status = 'late';
            }

            $stmt_in = $pdo->prepare("
                INSERT INTO attendance_records (user_id, date, clock_in_time, session_type, status, notes)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt_in->execute([$user['user_id'], $today, $currentTime, $currentSession, $status, $notes]);

            logAudit($pdo, 'CLOCK_IN', "SA {$user['full_name']} clocked IN at {$currentTime} ({$currentSession})");

            echo json_encode([
                'success'        => true,
                'action_type'    => 'CLOCK_IN',
                'full_name'      => $user['full_name'],
                'student_id'     => $user['student_id'] ?: $user['username'],
                'time_formatted' => formatTime($currentTime),
                'session'        => $currentSession,
                'status'         => ucfirst($status),
                'message'        => "Welcome, {$user['full_name']}! Successfully clocked IN for {$currentSession} session."
            ]);
            exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => "Database error: " . $e->getMessage()]);
        exit;
    }
}

// Fetch Today's Attendance Feed for initial display
$today_records = [];
try {
    $today = date('Y-m-d');
    $stmt_feed = $pdo->prepare("
        SELECT a.*, u.full_name, u.student_id, u.username, u.course_year 
        FROM attendance_records a
        JOIN users u ON a.user_id = u.user_id
        WHERE a.date = ?
        ORDER BY a.record_id DESC
        LIMIT 20
    ");
    $stmt_feed->execute([$today]);
    $today_records = $stmt_feed->fetchAll();
} catch (Exception $e) {
    $today_records = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Attendance Kiosk - CPSC Computer Laboratory</title>
    <link rel="icon" href="assets/img/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="assets/img/cpsc-logo-32.png" sizes="32x32">
    <link rel="apple-touch-icon" href="assets/img/cpsc-logo-180.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-body: #0a0a14;
            --bg-card: #151528;
            --border-color: #272744;
            --accent-gold: #f1c40f;
            --accent-emerald: #00b894;
            --accent-cyan: #0984e3;
            --accent-danger: #e74c3c;
        }
        body {
            background-color: var(--bg-body);
            color: #f1f2f6;
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
        }
        .clock-display {
            font-family: 'JetBrains Mono', monospace;
            font-size: 64px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: 2px;
            text-shadow: 0 0 30px rgba(0, 184, 148, 0.35);
        }
        .clock-date {
            font-size: 20px;
            color: var(--accent-gold);
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .kiosk-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.6);
        }
        .scan-input {
            background-color: #1f1f3a !important;
            border: 2px solid #36365f !important;
            color: #ffffff !important;
            font-size: 22px !important;
            border-radius: 14px !important;
            padding: 16px 24px !important;
            font-family: 'JetBrains Mono', monospace;
            text-align: center;
            letter-spacing: 2px;
            transition: all 0.3s;
        }
        .scan-input:focus {
            border-color: var(--accent-gold) !important;
            box-shadow: 0 0 0 0.3rem rgba(241, 196, 15, 0.25) !important;
        }
        .scan-input::placeholder {
            color: #636388;
            font-size: 16px;
            letter-spacing: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .btn-scan {
            background: linear-gradient(135deg, #00b894, #00cec9);
            color: #ffffff;
            font-weight: 800;
            border: none;
            border-radius: 14px;
            padding: 16px 32px;
            font-size: 18px;
            letter-spacing: 0.5px;
            transition: all 0.2s;
        }
        .btn-scan:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 184, 148, 0.4);
            color: #ffffff;
        }
        .feed-table {
            --bs-table-bg: transparent;
            color: #d1d8e0;
            font-size: 14px;
        }
        .feed-table thead th {
            border-bottom: 2px solid var(--border-color);
            color: var(--accent-gold);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 14px;
        }
        .feed-table tbody td {
            border-bottom: 1px solid rgba(39, 39, 68, 0.7);
            padding: 12px 14px;
            vertical-align: middle;
        }
        .session-badge-am {
            background: rgba(241, 196, 15, 0.15);
            color: #f1c40f;
            border: 1px solid rgba(241, 196, 15, 0.3);
            border-radius: 6px;
            padding: 4px 10px;
            font-weight: bold;
        }
        .session-badge-pm {
            background: rgba(9, 132, 227, 0.15);
            color: #74b9ff;
            border: 1px solid rgba(9, 132, 227, 0.3);
            border-radius: 6px;
            padding: 4px 10px;
            font-weight: bold;
        }
        .badge-clock-in {
            background: rgba(0, 184, 148, 0.2);
            color: #00b894;
            border: 1px solid rgba(0, 184, 148, 0.4);
            font-weight: 700;
        }
        .badge-clock-out {
            background: rgba(225, 112, 85, 0.2);
            color: #fab1a0;
            border: 1px solid rgba(225, 112, 85, 0.4);
            font-weight: 700;
        }
        .badge-open {
            background: rgba(253, 203, 110, 0.2);
            color: #ffeaa7;
            border: 1px dashed rgba(253, 203, 110, 0.5);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 0.6; }
            50% { opacity: 1; }
            100% { opacity: 0.6; }
        }
    </style>
</head>
<body class="p-3 p-md-4">

<div class="container-fluid max-w-7xl">
    <!-- Top Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3 pb-3 border-bottom" style="border-color: var(--border-color) !important;">
        <div class="d-flex align-items-center gap-3">
            <div style="font-size: 32px; background: rgba(241, 196, 15, 0.15); width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(241, 196, 15, 0.4);">
                🖥️
            </div>
            <div>
                <h4 class="fw-bold mb-0 text-white"><span style="color: var(--accent-gold);">CPSC</span> Computer Laboratory</h4>
                <small class="text-secondary">Student Assistant Attendance Monitoring & Automated DTR Kiosk</small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="portal.php" class="btn btn-outline-secondary btn-sm px-3 py-2 text-white">
                <i class="fas fa-user-shield me-1"></i> Admin / SA Portal
            </a>
            <button class="btn btn-outline-info btn-sm px-3 py-2" onclick="toggleFullScreen()">
                <i class="fas fa-expand me-1"></i> Fullscreen
            </button>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Live Clock & Session Card -->
        <div class="col-lg-5">
            <div class="kiosk-card p-4 text-center h-100 d-flex flex-column justify-content-center">
                <div class="clock-date mb-1" id="liveDate">Loading Date...</div>
                <div class="clock-display mb-2" id="liveClock">00:00:00</div>
                <div class="d-flex justify-content-center gap-2 mb-3">
                    <span id="sessionIndicator" class="session-badge-am px-3 py-1">
                        <i class="fas fa-sun me-1"></i> AM Session
                    </span>
                    <span class="badge bg-dark border border-secondary px-3 py-1 text-secondary" style="font-size: 13px;">
                        Philippine Standard Time (GMT+8)
                    </span>
                </div>
                <p class="text-secondary small mb-0">
                    <i class="fas fa-info-circle me-1 text-info"></i> Auto AM/PM shift detection active. Scan or type your Student ID below to Clock In or Clock Out.
                </p>
            </div>
        </div>

        <!-- Clock-In / Clock-Out Input Card -->
        <div class="col-lg-7">
            <div class="kiosk-card p-4 p-md-5">
                <h5 class="fw-bold text-white mb-2 d-flex align-items-center">
                    <i class="fas fa-id-card me-2 text-warning"></i> Tap ID / Scan Barcode / Enter Username
                </h5>
                <p class="text-secondary small mb-4">
                    Place cursor in the box below and scan your Student ID barcode/QR, or enter your registered username.
                </p>

                <form id="kioskForm" autocomplete="off" onsubmit="event.preventDefault(); submitScan();">
                    <div class="mb-3">
                        <input type="text" id="scanInput" class="form-control scan-input" placeholder="SCAN ID OR ENTER USERNAME..." autofocus>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" id="btnSubmit" class="btn btn-scan flex-grow-1">
                            <i class="fas fa-fingerprint me-2"></i> RECORD ATTENDANCE
                        </button>
                        <button type="button" class="btn btn-outline-secondary px-3" onclick="document.getElementById('scanInput').value=''; document.getElementById('scanInput').focus();">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </form>

                <!-- Feedback Alert Container -->
                <div id="feedbackContainer" class="mt-4" style="display: none;"></div>
            </div>
        </div>
    </div>

    <!-- Today's Attendance Log Ticker -->
    <div class="kiosk-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="fw-bold text-white mb-0">
                <i class="fas fa-list-check text-success me-2"></i> Today's Computer Lab Attendance Ticker (<?= date('F d, Y') ?>)
            </h5>
            <span class="badge bg-secondary px-3 py-2" id="logCount">Showing <?= count($today_records) ?> entries</span>
        </div>

        <div class="table-responsive">
            <table class="table feed-table align-middle">
                <thead>
                    <tr>
                        <th>Student Assistant</th>
                        <th>Student ID</th>
                        <th>Session</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th>Rendered Hours</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="attendanceTableBody">
                    <?php if (empty($today_records)): ?>
                        <tr id="emptyRow">
                            <td colspan="7" class="text-center text-secondary py-4">
                                <i class="fas fa-calendar-times me-2"></i> No attendance logs recorded yet today.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($today_records as $rec): ?>
                            <tr>
                                <td class="fw-semibold text-white">
                                    <i class="fas fa-user-graduate me-2 text-warning"></i> <?= htmlspecialchars($rec['full_name']) ?>
                                    <small class="d-block text-secondary"><?= htmlspecialchars($rec['course_year']) ?></small>
                                </td>
                                <td class="mono"><?= htmlspecialchars($rec['student_id'] ?: $rec['username']) ?></td>
                                <td>
                                    <span class="<?= ($rec['session_type'] === 'AM') ? 'session-badge-am' : 'session-badge-pm' ?>">
                                        <?= $rec['session_type'] ?>
                                    </span>
                                </td>
                                <td class="mono text-success fw-bold"><?= formatTime($rec['clock_in_time']) ?></td>
                                <td class="mono">
                                    <?php if (!empty($rec['clock_out_time']) && $rec['clock_out_time'] !== '00:00:00'): ?>
                                        <span class="text-warning fw-bold"><?= formatTime($rec['clock_out_time']) ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-open px-2 py-1"><i class="fas fa-spinner fa-spin me-1"></i> Active</span>
                                    <?php endif; ?>
                                </td>
                                <td class="mono fw-bold">
                                    <?= minutesToHoursMinutes($rec['total_minutes']) ?>
                                </td>
                                <td>
                                    <?php if ($rec['status'] === 'present'): ?>
                                        <span class="badge bg-success">Present</span>
                                    <?php elseif ($rec['status'] === 'late'): ?>
                                        <span class="badge bg-warning text-dark">Late</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= ucfirst($rec['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Synthesized Sound Effects (No external audio file dependencies!)
const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

function playTone(freq, type, duration, delay = 0) {
    setTimeout(() => {
        try {
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(freq, audioCtx.currentTime);
            gain.gain.setValueAtTime(0.2, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + duration);
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + duration);
        } catch (e) {
            console.warn("AudioContext error", e);
        }
    }, delay * 1000);
}

function playSuccessChime() {
    playTone(523.25, 'sine', 0.15, 0);       // C5
    playTone(659.25, 'sine', 0.15, 0.12);    // E5
    playTone(783.99, 'sine', 0.25, 0.24);    // G5
}

function playClockOutChime() {
    playTone(783.99, 'sine', 0.15, 0);       // G5
    playTone(659.25, 'sine', 0.15, 0.12);    // E5
    playTone(523.25, 'sine', 0.25, 0.24);    // C5
}

function playErrorBuzzer() {
    playTone(220, 'sawtooth', 0.2, 0);       // A3
    playTone(196, 'sawtooth', 0.3, 0.2);     // G3
}

// Live Clock
function updateClock() {
    const now = new Date();
    
    // Time
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const seconds = String(now.getSeconds()).padStart(2, '0');
    document.getElementById('liveClock').textContent = `${hours}:${minutes}:${seconds}`;

    // Date
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    document.getElementById('liveDate').textContent = now.toLocaleDateString('en-US', options);

    // Session Indicator
    const sessInd = document.getElementById('sessionIndicator');
    if (now.getHours() < 12) {
        sessInd.className = 'session-badge-am px-3 py-1';
        sessInd.innerHTML = '<i class="fas fa-sun me-1"></i> AM Session (08:00 AM - 12:00 PM)';
    } else {
        sessInd.className = 'session-badge-pm px-3 py-1';
        sessInd.innerHTML = '<i class="fas fa-moon me-1"></i> PM Session (01:00 PM - 05:00 PM)';
    }
}
setInterval(updateClock, 1000);
updateClock();

// Auto focus scan input
const scanInput = document.getElementById('scanInput');
scanInput.focus();
document.addEventListener('click', function(e) {
    if (!e.target.closest('button, a, input, select')) {
        scanInput.focus();
    }
});

// Fullscreen Toggle
function toggleFullScreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(err => alert(err.message));
    } else {
        document.exitFullscreen();
    }
}

// Handle Attendance Scan / Submit
function submitScan() {
    const val = scanInput.value.trim();
    if (!val) return;

    const btn = document.getElementById('btnSubmit');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> PROCESSING...';

    const formData = new FormData();
    formData.append('action', 'kiosk_scan');
    formData.append('scan_input', val);

    fetch('kiosk.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-fingerprint me-2"></i> RECORD ATTENDANCE';
        scanInput.value = '';
        scanInput.focus();

        const container = document.getElementById('feedbackContainer');
        container.style.display = 'block';

        if (data.success) {
            if (data.action_type === 'CLOCK_IN') {
                playSuccessChime();
                container.innerHTML = `
                    <div class="alert alert-success d-flex align-items-center p-3 shadow-lg" style="background: rgba(0, 184, 148, 0.2); border: 2px solid #00b894; border-radius: 12px; color: #55efc4;">
                        <div style="font-size: 40px;" class="me-3">✅</div>
                        <div class="flex-grow-1">
                            <h5 class="alert-heading fw-bold mb-1">CLOCKED IN: ${data.full_name}</h5>
                            <div class="text-white small">
                                <span><i class="fas fa-id-card me-1"></i> ${data.student_id}</span> &bull; 
                                <span><i class="fas fa-clock me-1"></i> ${data.time_formatted}</span> &bull; 
                                <span class="badge bg-warning text-dark">${data.session}</span> &bull; 
                                <span class="badge bg-info text-dark">${data.status}</span>
                            </div>
                            <p class="mb-0 mt-1 text-light small">${data.message}</p>
                        </div>
                    </div>
                `;
            } else {
                playClockOutChime();
                container.innerHTML = `
                    <div class="alert alert-warning d-flex align-items-center p-3 shadow-lg" style="background: rgba(241, 196, 15, 0.2); border: 2px solid #f1c40f; border-radius: 12px; color: #ffeaa7;">
                        <div style="font-size: 40px;" class="me-3">👋</div>
                        <div class="flex-grow-1">
                            <h5 class="alert-heading fw-bold mb-1">CLOCKED OUT: ${data.full_name}</h5>
                            <div class="text-white small">
                                <span><i class="fas fa-id-card me-1"></i> ${data.student_id}</span> &bull; 
                                <span><i class="fas fa-clock me-1"></i> ${data.time_formatted}</span> &bull; 
                                <span class="badge bg-success">Shift Rendered: ${data.duration} hrs</span>
                            </div>
                            <p class="mb-0 mt-1 text-light small">${data.message}</p>
                        </div>
                    </div>
                `;
            }

            // Reload page gently after 2.5 seconds to refresh the ticker table cleanly
            setTimeout(() => {
                location.reload();
            }, 2500);

        } else {
            playErrorBuzzer();
            container.innerHTML = `
                <div class="alert alert-danger d-flex align-items-center p-3 shadow-lg" style="background: rgba(231, 76, 60, 0.2); border: 2px solid #e74c3c; border-radius: 12px; color: #ff7675;">
                    <div style="font-size: 36px;" class="me-3">⚠️</div>
                    <div>
                        <h6 class="alert-heading fw-bold mb-1">Attendance Not Recorded</h6>
                        <p class="mb-0 small">${data.message}</p>
                    </div>
                </div>
            `;
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-fingerprint me-2"></i> RECORD ATTENDANCE';
        playErrorBuzzer();
        alert('Network or server error: ' + err.message);
    });
}
</script>
</body>
</html>
