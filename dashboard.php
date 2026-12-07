<?php
require 'db.php';
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user']['user_id'];
$u_stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$u_stmt->bind_param("i", $user_id);
$u_stmt->execute();
$current_user = $u_stmt->get_result()->fetch_assoc();

$alert_msg = "";
$alert_type = "";
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'events';

// 1. Add Class Routine (Smart Class Clash Detector)
if (isset($_POST['add_routine'])) {
    $course = strtoupper(trim($_POST['course_code']));
    $day = $_POST['day_of_week'];
    $start = $_POST['start_time'];
    $end = $_POST['end_time'];

    $stmt = $conn->prepare("INSERT INTO student_routines (user_id, course_code, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $course, $day, $start, $end);
    if ($stmt->execute()) {
        $alert_msg = "$course has been added to your weekly class routine!";
        $alert_type = "success";
        $active_tab = 'routine';
    }
}

// Delete Class Routine
if (isset($_GET['del_routine'])) {
    $rid = intval($_GET['del_routine']);
    $stmt = $conn->prepare("DELETE FROM student_routines WHERE routine_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $rid, $user_id);
    $stmt->execute();
    header("Location: dashboard.php?tab=routine");
    exit;
}

// 2. Event Registration & Smart Waitlist Logic
if (isset($_POST['register_event'])) {
    $event_id = intval($_POST['event_id']);
    $team_name = !empty($_POST['team_name']) ? trim($_POST['team_name']) : null;

    $chk = $conn->prepare("SELECT reg_id FROM registrations WHERE event_id = ? AND user_id = ? AND status != 'cancelled'");
    $chk->bind_param("ii", $event_id, $user_id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        $alert_msg = "You have already registered for this event!";
        $alert_type = "error";
    } else {
        $ev_q = $conn->query("SELECT total_seats, title FROM events WHERE event_id = $event_id")->fetch_assoc();
        $cnt_q = $conn->query("SELECT COUNT(*) as c FROM registrations WHERE event_id = $event_id AND status = 'confirmed'")->fetch_assoc();

        $status = ($cnt_q['c'] < $ev_q['total_seats']) ? 'confirmed' : 'waitlisted';
        $qr_token = strtoupper(bin2hex(random_bytes(6)));

        $ins = $conn->prepare("INSERT INTO registrations (event_id, user_id, team_name, status, qr_token) VALUES (?, ?, ?, ?, ?)");
        $ins->bind_param("iisss", $event_id, $user_id, $team_name, $status, $qr_token);
        if ($ins->execute()) {
            if ($status === 'confirmed') {
                $conn->query("UPDATE users SET pulse_points = pulse_points + 10 WHERE user_id = $user_id");
                $alert_msg = "Confirmed! Your ticket for '{$ev_q['title']}' is ready (+10 Pulse Points).";
                $alert_type = "success";
            } else {
                $alert_msg = "Seats are full. You have been placed on the Smart Waitlist for '{$ev_q['title']}'.";
                $alert_type = "warning";
            }
        }
    }
}

// 3. Cancel Registration & Auto-Promote Waitlist
if (isset($_POST['cancel_reg'])) {
    $reg_id = intval($_POST['reg_id']);
    $reg_info = $conn->query("SELECT event_id, status FROM registrations WHERE reg_id = $reg_id AND user_id = $user_id")->fetch_assoc();

    if ($reg_info) {
        $conn->query("UPDATE registrations SET status = 'cancelled' WHERE reg_id = $reg_id");
        if ($reg_info['status'] === 'confirmed') {
            $eid = $reg_info['event_id'];
            $next_w = $conn->query("SELECT reg_id, user_id FROM registrations WHERE event_id = $eid AND status = 'waitlisted' ORDER BY registered_at ASC LIMIT 1")->fetch_assoc();
            if ($next_w) {
                $conn->query("UPDATE registrations SET status = 'confirmed' WHERE reg_id = {$next_w['reg_id']}");
                $conn->query("UPDATE users SET pulse_points = pulse_points + 10 WHERE user_id = {$next_w['user_id']}");
            }
        }
        $alert_msg = "Your registration has been cancelled and available seats have been updated.";
        $alert_type = "success";
        $active_tab = 'tickets';
    }
}

// 4. Post Teammate Finder Request
if (isset($_POST['post_teammate'])) {
    $ev_id = intval($_POST['tm_event_id']);
    $offered = trim($_POST['skills_offered']);
    $needed = trim($_POST['skills_needed']);
    $note = trim($_POST['note']);

    $stmt = $conn->prepare("INSERT INTO teammate_posts (event_id, user_id, skills_offered, skills_needed, note) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $ev_id, $user_id, $offered, $needed, $note);
    if ($stmt->execute()) {
        $alert_msg = "Your teammate request has been published on the board!";
        $alert_type = "success";
        $active_tab = 'teammates';
    }
}

// 5. Organizer: Create Event (CREATE)
if (isset($_POST['create_event'])) {
    $club_id = intval($_POST['club_id']);
    $title = trim($_POST['title']);
    $cat = $_POST['category'];
    $desc = trim($_POST['description']);
    $edate = $_POST['event_date'];
    $stime = $_POST['start_time'];
    $etime = $_POST['end_time'];
    $venue = trim($_POST['venue']);
    $seats = intval($_POST['total_seats']);
    $etype = $_POST['event_type'];
    $min_t = ($etype === 'Team') ? intval($_POST['min_team_size']) : 1;
    $max_t = ($etype === 'Team') ? intval($_POST['max_team_size']) : 1;

    $stmt = $conn->prepare("INSERT INTO events (club_id, title, category, description, event_date, start_time, end_time, venue, total_seats, event_type, min_team_size, max_team_size, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssssisiii", $club_id, $title, $cat, $desc, $edate, $stime, $etime, $venue, $seats, $etype, $min_t, $max_t, $user_id);
    if ($stmt->execute()) {
        $alert_msg = "New event '$title' has been published successfully!";
        $alert_type = "success";
        $active_tab = 'organizer';
    }
}

// Organizer: Delete Event (DELETE)
if (isset($_GET['delete_event'])) {
    $del_id = intval($_GET['delete_event']);
    $conn->query("DELETE FROM events WHERE event_id = $del_id");
    header("Location: dashboard.php?tab=organizer");
    exit;
}

// Organizer: QR Check-in & E-Certificate Unlock
if (isset($_POST['checkin_qr'])) {
    $token = strtoupper(trim($_POST['qr_token']));
    $chk_reg = $conn->query("SELECT reg_id, user_id FROM registrations WHERE qr_token = '$token' AND status = 'confirmed'")->fetch_assoc();
    if ($chk_reg) {
        $conn->query("UPDATE registrations SET checked_in = 1 WHERE reg_id = {$chk_reg['reg_id']}");
        $conn->query("UPDATE users SET pulse_points = pulse_points + 25 WHERE user_id = {$chk_reg['user_id']}");
        $alert_msg = "QR Verified! Attendance marked and E-Certificate unlocked (+25 Points).";
        $alert_type = "success";
    } else {
        $alert_msg = "Invalid QR token or registration is not confirmed.";
        $alert_type = "error";
    }
    $active_tab = 'organizer';
}

// Refresh user points
$u_stmt->execute();
$current_user = $u_stmt->get_result()->fetch_assoc();

// Load User Class Routines
$user_routines = [];
$r_res = $conn->query("SELECT * FROM student_routines WHERE user_id = $user_id");
if ($r_res) {
    while ($r = $r_res->fetch_assoc()) {
        $user_routines[] = $r;
    }
}

// Search & Category Filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$cat_filter = isset($_GET['cat']) ? $_GET['cat'] : 'All';

$sql = "SELECT e.*, c.club_name,
        (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.event_id AND r.status = 'confirmed') as confirmed_count
        FROM events e JOIN clubs c ON e.club_id = c.club_id WHERE 1=1";

if ($cat_filter !== 'All') {
    $safe_cat = $conn->real_escape_string($cat_filter);
    $sql .= " AND e.category = '$safe_cat'";
}
if ($search !== '') {
    $safe_s = $conn->real_escape_string($search);
    $sql .= " AND (e.title LIKE '%$safe_s%' OR e.venue LIKE '%$safe_s%' OR c.club_name LIKE '%$safe_s%')";
}
$sql .= " ORDER BY e.event_date ASC, e.start_time ASC";
$events_res = $conn->query($sql);

// Fetch User Tickets
$my_tickets = $conn->query("SELECT r.*, e.title, e.event_date, e.start_time, e.venue, c.club_name
                            FROM registrations r
                            JOIN events e ON r.event_id = e.event_id
                            JOIN clubs c ON e.club_id = c.club_id
                            WHERE r.user_id = $user_id AND r.status != 'cancelled'
                            ORDER BY e.event_date ASC");
$ticket_count = $my_tickets ? $my_tickets->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="en" class="">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ULAB Pulse – Campus Events</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 transition-colors duration-200">

    <!-- Top Navbar (Direct Reliable Links) -->
    <nav class="sticky top-0 z-40 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="dashboard.php?tab=events" class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-700 text-amber-300 font-extrabold flex items-center justify-center shadow-sm">U</div>
                <div>
                    <span class="font-extrabold text-lg tracking-tight text-slate-900 dark:text-white">ULAB Pulse</span>
                    <span class="hidden md:inline-block text-xs text-slate-500 dark:text-slate-400 ml-2">Campus Events</span>
                </div>
            </a>

            <!-- Desktop Navigation Links -->
            <div class="hidden md:flex items-center gap-1 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl text-sm font-semibold">
                <a href="dashboard.php?tab=events"
                   class="px-3.5 py-1.5 rounded-lg transition <?= $active_tab === 'events' ? 'bg-white dark:bg-slate-900 shadow-sm text-emerald-700' : 'hover:text-emerald-700' ?>">
                    Events
                </a>
                <a href="dashboard.php?tab=tickets"
                   class="px-3.5 py-1.5 rounded-lg transition flex items-center gap-1.5 <?= $active_tab === 'tickets' ? 'bg-white dark:bg-slate-900 shadow-sm text-emerald-700' : 'hover:text-emerald-700' ?>">
                    My Tickets
                    <span class="px-1.5 py-0.5 text-xs rounded-full bg-emerald-700 text-white"><?= $ticket_count ?></span>
                </a>
                <a href="dashboard.php?tab=routine"
                   class="px-3.5 py-1.5 rounded-lg transition <?= $active_tab === 'routine' ? 'bg-white dark:bg-slate-900 shadow-sm text-emerald-700' : 'hover:text-emerald-700' ?>">
                    My Routine
                </a>
                <a href="dashboard.php?tab=teammates"
                   class="px-3.5 py-1.5 rounded-lg transition <?= $active_tab === 'teammates' ? 'bg-white dark:bg-slate-900 shadow-sm text-emerald-700' : 'hover:text-emerald-700' ?>">
                    Team Finder
                </a>
                <a href="dashboard.php?tab=organizer"
                   class="px-3.5 py-1.5 rounded-lg transition <?= $active_tab === 'organizer' ? 'bg-white dark:bg-slate-900 shadow-sm text-emerald-700' : 'hover:text-emerald-700' ?>">
                    Organizer
                </a>
            </div>

            <!-- Right User Info & Dark Mode -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-1.5 bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 px-3 py-1 rounded-full text-xs font-bold">
                    <span>⚡ <?= $current_user['pulse_points'] ?> pts</span>
                </div>
                <button type="button" onclick="document.documentElement.classList.toggle('dark')" title="Toggle Theme"
                        class="p-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-sm">
                    🌓
                </button>
                <div class="text-right hidden sm:block">
                    <p class="text-xs font-bold leading-none"><?= htmlspecialchars($current_user['full_name']) ?></p>
                    <p class="text-[11px] text-slate-500"><?= htmlspecialchars($current_user['ulab_id']) ?> • <?= $current_user['department'] ?></p>
                </div>
                <a href="logout.php" class="text-xs font-semibold px-3 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-950 dark:text-rose-300">
                    Logout
                </a>
            </div>
        </div>

        <!-- Mobile Sub-Nav -->
        <div class="flex md:hidden overflow-x-auto gap-2 px-4 py-2 border-t border-slate-100 dark:border-slate-800 text-xs font-semibold">
            <a href="dashboard.php?tab=events" class="px-3 py-1.5 rounded-lg <?= $active_tab === 'events' ? 'bg-emerald-700 text-white' : 'bg-slate-100 dark:bg-slate-800' ?>">Events</a>
            <a href="dashboard.php?tab=tickets" class="px-3 py-1.5 rounded-lg <?= $active_tab === 'tickets' ? 'bg-emerald-700 text-white' : 'bg-slate-100 dark:bg-slate-800' ?>">My Tickets (<?= $ticket_count ?>)</a>
            <a href="dashboard.php?tab=routine" class="px-3 py-1.5 rounded-lg <?= $active_tab === 'routine' ? 'bg-emerald-700 text-white' : 'bg-slate-100 dark:bg-slate-800' ?>">My Routine</a>
            <a href="dashboard.php?tab=teammates" class="px-3 py-1.5 rounded-lg <?= $active_tab === 'teammates' ? 'bg-emerald-700 text-white' : 'bg-slate-100 dark:bg-slate-800' ?>">Team Finder</a>
            <a href="dashboard.php?tab=organizer" class="px-3 py-1.5 rounded-lg <?= $active_tab === 'organizer' ? 'bg-emerald-700 text-white' : 'bg-slate-100 dark:bg-slate-800' ?>">Organizer</a>
        </div>
    </nav>

    <!-- Main Content Container -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8 no-print">

        <?php if ($alert_msg): ?>
            <div class="mb-6 px-4 py-3.5 rounded-2xl text-sm font-semibold flex items-center justify-between shadow-sm
                <?= $alert_type === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800' :
                   ($alert_type === 'warning' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-rose-50 text-rose-800 border border-rose-200') ?>">
                <span><?= htmlspecialchars($alert_msg) ?></span>
                <button type="button" onclick="this.parentElement.remove()" class="text-xs opacity-70 hover:opacity-100">✕</button>
            </div>
        <?php endif; ?>

        <?php if ($active_tab === 'events'): ?>
        <!-- ==================== TAB 1: EVENTS ==================== -->
        <section>
            <!-- Hero Banner (Campus Photo + Emerald-Gold Overlay + Live Stats Glass Card) -->
            <div class="rounded-3xl text-white p-7 sm:p-10 mb-8 shadow-xl relative overflow-hidden border border-slate-200/20"
                 style="background: linear-gradient(120deg, rgba(15, 23, 42, 0.88) 0%, rgba(6, 78, 59, 0.84) 55%, rgba(180, 83, 9, 0.78) 100%), url('ulab_campus.jpg') center/cover no-repeat;">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-center relative z-10">
                    <div class="lg:col-span-2">
                        <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider bg-white/15 backdrop-blur-md border border-white/20 px-3.5 py-1 rounded-full mb-3 text-amber-300">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            Permanent Campus • Fall 2026
                        </span>
                        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-3 leading-tight">
                            Never miss what's happening at <span class="text-amber-300">ULAB</span>.
                        </h1>
                        <p class="text-slate-200 text-sm sm:text-base mb-6 max-w-xl">
                            QR tickets, smart waitlists and timetable-clash alerts, built for how ULAB students actually plan their week.
                        </p>

                        <form method="GET" class="flex flex-col sm:flex-row gap-2.5 max-w-xl">
                            <input type="hidden" name="tab" value="events">
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                   placeholder="Search events, venues, club (e.g. UCPC, Auditorium)..."
                                   class="flex-1 px-4 py-3 rounded-xl bg-white/95 text-slate-900 text-sm font-medium focus:outline-none shadow-md">
                            <input type="hidden" name="cat" value="<?= htmlspecialchars($cat_filter) ?>">
                            <button type="submit" class="px-6 py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold text-sm transition shadow-md">
                                Search
                            </button>
                        </form>
                    </div>

                    <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-5 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-300">Campus Pulse Live</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-black/25 rounded-xl p-3">
                                <p class="text-2xl font-extrabold text-white"><?= $events_res ? $events_res->num_rows : 0 ?></p>
                                <p class="text-[11px] text-slate-300">Active Events</p>
                            </div>
                            <div class="bg-black/25 rounded-xl p-3">
                                <p class="text-2xl font-extrabold text-emerald-300">19</p>
                                <p class="text-[11px] text-slate-300">ULAB Clubs</p>
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-200 leading-relaxed">
                            💡 Tip: Add your class schedule in <strong>My Routine</strong> to spot timetable clashes automatically.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Category Filter Pills -->
            <div class="flex flex-wrap items-center gap-2 mb-6">
                <?php
                $categories = ['All', 'Tech', 'Culture', 'Career', 'Sports', 'Workshop'];
                foreach ($categories as $c):
                    $isActive = ($cat_filter === $c);
                ?>
                    <a href="dashboard.php?tab=events&cat=<?= $c ?>&search=<?= urlencode($search) ?>"
                       class="px-4 py-2 rounded-full text-xs font-bold transition <?= $isActive ? 'bg-emerald-700 text-white shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-emerald-500' ?>">
                        <?= $c ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Events Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if ($events_res): while ($ev = $events_res->fetch_assoc()):
                    $seats_left = max(0, $ev['total_seats'] - $ev['confirmed_count']);
                    $percent = ($ev['total_seats'] > 0) ? min(100, round(($ev['confirmed_count'] / $ev['total_seats']) * 100)) : 100;
                    $day_name = date('l', strtotime($ev['event_date']));
                    $date_day = date('d', strtotime($ev['event_date']));
                    $date_mon = strtoupper(date('M', strtotime($ev['event_date'])));

                    $clash_course = null;
                    foreach ($user_routines as $rt) {
                        if ($rt['day_of_week'] === $day_name) {
                            if ($ev['start_time'] < $rt['end_time'] && $ev['end_time'] > $rt['start_time']) {
                                $clash_course = $rt['course_code'];
                                break;
                            }
                        }
                    }
                ?>
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                    <div>
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div>
                                <span class="inline-block px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                    <?= $ev['category'] ?> • <?= $ev['event_type'] ?>
                                </span>
                                <h3 class="text-lg font-extrabold mt-2 leading-snug"><?= htmlspecialchars($ev['title']) ?></h3>
                                <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 mt-0.5"><?= htmlspecialchars($ev['club_name']) ?></p>
                            </div>
                            <div class="text-center bg-slate-100 dark:bg-slate-800 px-3 py-2 rounded-xl min-w-[56px]">
                                <span class="block text-lg font-extrabold leading-none"><?= $date_day ?></span>
                                <span class="block text-[10px] font-bold text-slate-500 mt-1"><?= $date_mon ?></span>
                            </div>
                        </div>

                        <?php if ($clash_course): ?>
                            <div class="mb-3 px-3 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/70 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-bold flex items-center gap-1.5">
                                <span>⚠️ Timetable Clash: <?= htmlspecialchars($clash_course) ?> (<?= $day_name ?>)</span>
                            </div>
                        <?php endif; ?>

                        <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed mb-4">
                            <?= htmlspecialchars($ev['description']) ?>
                        </p>

                        <div class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 mb-4">
                            <p>🕒 <strong><?= date('D, d M', strtotime($ev['event_date'])) ?></strong> • <?= date('h:i A', strtotime($ev['start_time'])) ?> - <?= date('h:i A', strtotime($ev['end_time'])) ?></p>
                            <p>📍 <?= htmlspecialchars($ev['venue']) ?></p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                        <div class="flex justify-between text-xs font-semibold mb-1.5">
                            <span class="text-slate-500"><?= $ev['confirmed_count'] ?> registered</span>
                            <span class="<?= $seats_left <= 10 ? 'text-rose-600' : 'text-emerald-600' ?>">
                                <?= $seats_left > 0 ? "$seats_left seats left" : "Full (Waitlist Open)" ?>
                            </span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mb-4">
                            <div class="h-full rounded-full <?= $percent >= 85 ? 'bg-rose-500' : 'bg-emerald-600' ?>" style="width: <?= $percent ?>%"></div>
                        </div>

                        <form method="POST" action="dashboard.php?tab=events" class="space-y-2">
                            <input type="hidden" name="event_id" value="<?= $ev['event_id'] ?>">
                            <?php if ($ev['event_type'] === 'Team'): ?>
                                <input type="text" name="team_name" placeholder="Team Name (<?= $ev['min_team_size'] ?>-<?= $ev['max_team_size'] ?> members)" required
                                       class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <?php endif; ?>
                            <button type="submit" name="register_event"
                                    class="w-full py-2.5 rounded-xl font-bold text-xs transition shadow-sm
                                    <?= $seats_left > 0 ? 'bg-emerald-700 hover:bg-emerald-800 text-white' : 'bg-amber-400 hover:bg-amber-500 text-slate-950' ?>">
                                <?= $seats_left > 0 ? 'Register Now' : 'Join Smart Waitlist' ?>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endwhile; endif; ?>
            </div>
        </section>

        <?php elseif ($active_tab === 'tickets'): ?>
        <!-- ==================== TAB 2: MY TICKETS & QR ==================== -->
        <section>
            <h2 class="text-2xl font-extrabold mb-2">My Digital QR Tickets & Certificates</h2>
            <p class="text-sm text-slate-500 mb-6">Show your QR code at the Permanent Campus venue gate for instant check-in.</p>

            <?php if ($ticket_count === 0): ?>
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-10 text-center border border-slate-200 dark:border-slate-800">
                    <p class="text-slate-500 text-sm mb-3">You haven't registered for any events yet.</p>
                    <a href="dashboard.php?tab=events" class="inline-block px-4 py-2 rounded-xl bg-emerald-700 text-white text-xs font-bold">Browse Events</a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php while ($tk = $my_tickets->fetch_assoc()):
                        $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=" . urlencode("ULAB-PULSE:" . $tk['qr_token']);
                    ?>
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex flex-col sm:flex-row items-center gap-5 shadow-sm">
                        <img src="<?= $qr_url ?>" alt="QR Ticket" class="w-28 h-28 rounded-xl border p-1 bg-white">
                        <div class="flex-1 text-center sm:text-left">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase
                                <?= $tk['status'] === 'confirmed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>">
                                <?= $tk['status'] ?>
                            </span>
                            <h3 class="text-lg font-extrabold mt-1"><?= htmlspecialchars($tk['title']) ?></h3>
                            <p class="text-xs text-slate-500"><?= htmlspecialchars($tk['club_name']) ?></p>
                            <p class="text-xs mt-2">📅 <?= date('d M Y', strtotime($tk['event_date'])) ?> • <?= date('h:i A', strtotime($tk['start_time'])) ?></p>
                            <p class="text-xs">📍 <?= htmlspecialchars($tk['venue']) ?></p>
                            <p class="text-[11px] font-mono text-emerald-700 mt-1">Token: <?= $tk['qr_token'] ?></p>

                            <div class="mt-3 flex flex-wrap justify-center sm:justify-start gap-2">
                                <?php if ($tk['checked_in']): ?>
                                    <button type="button" onclick="openCertificate('<?= htmlspecialchars(addslashes($tk['title'])) ?>', '<?= htmlspecialchars(addslashes($tk['club_name'])) ?>', '<?= date('d M Y', strtotime($tk['event_date'])) ?>')"
                                            class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold">
                                        🎓 Download E-Certificate
                                    </button>
                                <?php endif; ?>
                                <form method="POST" action="dashboard.php?tab=tickets" onsubmit="return confirm('Cancel this registration?');">
                                    <input type="hidden" name="reg_id" value="<?= $tk['reg_id'] ?>">
                                    <button type="submit" name="cancel_reg" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-bold">
                                        Cancel Registration
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php elseif ($active_tab === 'routine'): ?>
        <!-- ==================== TAB 3: MY ROUTINE (CLASH DETECTOR) ==================== -->
        <section>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800">
                    <h3 class="text-lg font-extrabold mb-1">Add Class Routine</h3>
                    <p class="text-xs text-slate-500 mb-4">Save your Fall 2026 class timings to get automatic event clash warnings.</p>
                    <form method="POST" action="dashboard.php?tab=routine" class="space-y-3">
                        <input type="text" name="course_code" placeholder="Course Code (e.g. CSE 3120)" required
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <select name="day_of_week" class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <option value="Saturday">Saturday</option>
                            <option value="Sunday">Sunday</option>
                            <option value="Monday">Monday</option>
                            <option value="Tuesday">Tuesday</option>
                            <option value="Wednesday">Wednesday</option>
                            <option value="Thursday">Thursday</option>
                        </select>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-[11px] font-semibold text-slate-500">Start Time</label>
                                <input type="time" name="start_time" required class="w-full px-3 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-slate-500">End Time</label>
                                <input type="time" name="end_time" required class="w-full px-3 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            </div>
                        </div>
                        <button type="submit" name="add_routine" class="w-full py-2.5 rounded-xl bg-emerald-700 text-white font-bold text-sm">
                            Save Class Slot
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800">
                    <h3 class="text-lg font-extrabold mb-4">Your Saved Weekly Classes</h3>
                    <?php if (empty($user_routines)): ?>
                        <p class="text-sm text-slate-500">No class slots added yet. Add your classes to enable Smart Clash Alerts.</p>
                    <?php else: ?>
                        <div class="space-y-2.5">
                            <?php foreach ($user_routines as $rt): ?>
                                <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800">
                                    <div>
                                        <span class="font-bold text-sm text-emerald-700"><?= htmlspecialchars($rt['course_code']) ?></span>
                                        <span class="text-xs text-slate-500 ml-2">• <?= $rt['day_of_week'] ?> (<?= date('h:i A', strtotime($rt['start_time'])) ?> - <?= date('h:i A', strtotime($rt['end_time'])) ?>)</span>
                                    </div>
                                    <a href="dashboard.php?del_routine=<?= $rt['routine_id'] ?>" class="text-xs font-bold text-rose-600 hover:underline">Remove</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <?php elseif ($active_tab === 'teammates'): ?>
        <!-- ==================== TAB 4: TEAMMATE FINDER ==================== -->
        <section>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800">
                    <h3 class="text-lg font-extrabold mb-1">Looking for Teammates?</h3>
                    <p class="text-xs text-slate-500 mb-4">Post your skills for Hackathons or Team Competitions.</p>
                    <form method="POST" action="dashboard.php?tab=teammates" class="space-y-3">
                        <select name="tm_event_id" required class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <?php
                            $t_ev = $conn->query("SELECT event_id, title FROM events");
                            while ($te = $t_ev->fetch_assoc()):
                            ?>
                                <option value="<?= $te['event_id'] ?>"><?= htmlspecialchars($te['title']) ?></option>
                            <?php endwhile; ?>
                        </select>
                        <input type="text" name="skills_offered" placeholder="Your Skills (e.g. PHP, UI/UX)" required
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <input type="text" name="skills_needed" placeholder="Looking For (e.g. Pitching, Backend)" required
                               class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <textarea name="note" rows="2" placeholder="Short message or contact info..."
                                  class="w-full px-3.5 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></textarea>
                        <button type="submit" name="post_teammate" class="w-full py-2.5 rounded-xl bg-emerald-700 text-white font-bold text-sm">
                            Post Request
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-2 space-y-4">
                    <h3 class="text-lg font-extrabold">Active Teammate Requests</h3>
                    <?php
                    $posts = $conn->query("SELECT p.*, u.full_name, u.department, u.email, e.title
                                           FROM teammate_posts p
                                           JOIN users u ON p.user_id = u.user_id
                                           JOIN events e ON p.event_id = e.event_id
                                           ORDER BY p.created_at DESC");
                    if (!$posts || $posts->num_rows === 0):
                    ?>
                        <div class="bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200 dark:border-slate-800 text-sm text-slate-500">
                            No teammate requests yet. Be the first to post!
                        </div>
                    <?php else: while ($p = $posts->fetch_assoc()): ?>
                        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800">
                            <div class="flex justify-between items-start">
                                <div>
                                    <span class="text-xs font-bold text-emerald-700"><?= htmlspecialchars($p['title']) ?></span>
                                    <h4 class="font-bold text-base"><?= htmlspecialchars($p['full_name']) ?> (<?= $p['department'] ?>)</h4>
                                </div>
                                <a href="mailto:<?= htmlspecialchars($p['email']) ?>" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-800 text-xs font-bold">
                                    Connect via Email
                                </a>
                            </div>
                            <p class="text-xs mt-2"><strong>My Skills:</strong> <?= htmlspecialchars($p['skills_offered']) ?> | <strong>Looking For:</strong> <?= htmlspecialchars($p['skills_needed']) ?></p>
                            <?php if ($p['note']): ?>
                                <p class="text-xs text-slate-500 mt-1.5">"<?= htmlspecialchars($p['note']) ?>"</p>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; endif; ?>
                </div>
            </div>
        </section>

        <?php elseif ($active_tab === 'organizer'): ?>
        <!-- ==================== TAB 5: ORGANIZER DASHBOARD ==================== -->
        <section>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Create Event Form (CREATE) -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800">
                    <h3 class="text-lg font-extrabold mb-4">Create Campus Event</h3>
                    <form method="POST" action="dashboard.php?tab=organizer" class="space-y-3">
                        <select name="club_id" required class="w-full px-3 py-2.5 rounded-xl text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <?php
                            $clubs_q = $conn->query("SELECT * FROM clubs ORDER BY club_name ASC");
                            while ($cl = $clubs_q->fetch_assoc()):
                            ?>
                                <option value="<?= $cl['club_id'] ?>"><?= htmlspecialchars($cl['club_name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                        <input type="text" name="title" placeholder="Event Title" required class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <div class="grid grid-cols-2 gap-2">
                            <select name="category" class="px-3 py-2.5 rounded-xl text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                <option value="Tech">Tech</option>
                                <option value="Culture">Culture</option>
                                <option value="Career">Career</option>
                                <option value="Sports">Sports</option>
                                <option value="Workshop">Workshop</option>
                            </select>
                            <select name="event_type" class="px-3 py-2.5 rounded-xl text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                <option value="Individual">Individual</option>
                                <option value="Team">Team (3-4)</option>
                            </select>
                        </div>
                        <input type="hidden" name="min_team_size" value="3">
                        <input type="hidden" name="max_team_size" value="4">
                        <textarea name="description" rows="2" placeholder="Event Details..." required class="w-full px-3.5 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></textarea>
                        <input type="date" name="event_date" required class="w-full px-3.5 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="time" name="start_time" required class="px-3 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <input type="time" name="end_time" required class="px-3 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="venue" placeholder="Permanent Campus..." required class="px-3 py-2 rounded-xl text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <input type="number" name="total_seats" placeholder="Seats (e.g. 80)" required class="px-3 py-2 rounded-xl text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                        <button type="submit" name="create_event" class="w-full py-2.5 rounded-xl bg-emerald-700 text-white font-bold text-sm">
                            Publish Event
                        </button>
                    </form>
                </div>

                <!-- QR Check-in & Manage Events (READ / DELETE) -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800">
                        <h3 class="text-lg font-extrabold mb-1">Gate QR Check-In & Certificate Issuer</h3>
                        <p class="text-xs text-slate-500 mb-3">Enter student's Ticket Token to mark attendance and unlock their E-Certificate.</p>
                        <form method="POST" action="dashboard.php?tab=organizer" class="flex gap-2">
                            <input type="text" name="qr_token" placeholder="Enter Ticket Token (e.g. A1B2C3D4E5F6)" required
                                   class="flex-1 px-4 py-2.5 rounded-xl text-sm font-mono uppercase bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <button type="submit" name="checkin_qr" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-bold text-sm">
                                Verify & Check-In
                            </button>
                        </form>
                    </div>

                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800">
                        <h3 class="text-lg font-extrabold mb-4">Manage All Campus Events</h3>
                        <div class="space-y-3">
                            <?php
                            $all_ev = $conn->query("SELECT e.*, c.club_name FROM events e JOIN clubs c ON e.club_id = c.club_id ORDER BY e.event_date DESC");
                            while ($ae = $all_ev->fetch_assoc()):
                            ?>
                            <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800">
                                <div>
                                    <h4 class="font-bold text-sm"><?= htmlspecialchars($ae['title']) ?></h4>
                                    <p class="text-xs text-slate-500"><?= htmlspecialchars($ae['club_name']) ?> • <?= $ae['event_date'] ?></p>
                                </div>
                                <a href="dashboard.php?delete_event=<?= $ae['event_id'] ?>" onclick="return confirm('Delete this event?')"
                                   class="px-3 py-1.5 rounded-lg bg-rose-100 text-rose-700 text-xs font-bold">
                                    Delete
                                </a>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

    </main>

    <!-- Auto E-Certificate Modal (Printable) -->
    <div id="certModal" class="fixed inset-0 bg-black/60 hidden items-center justify-center p-4 z-50">
        <div class="bg-white text-slate-900 max-w-xl w-full rounded-3xl p-8 border-8 border-double border-emerald-800 text-center relative shadow-2xl">
            <p class="text-xs font-bold tracking-widest text-emerald-700 uppercase">University of Liberal Arts Bangladesh (ULAB)</p>
            <h2 class="text-2xl font-extrabold mt-2 text-slate-900">Certificate of Participation</h2>
            <p class="text-xs text-slate-500 mt-4">This is to certify that</p>
            <p class="text-2xl font-extrabold text-emerald-800 my-2"><?= htmlspecialchars($current_user['full_name']) ?></p>
            <p class="text-xs text-slate-600">Student ID: <strong><?= htmlspecialchars($current_user['ulab_id']) ?></strong> • Department of <?= $current_user['department'] ?></p>
            <p class="text-xs text-slate-600 mt-3">has actively participated in</p>
            <p id="certEventTitle" class="text-lg font-bold text-slate-900 mt-1"></p>
            <p id="certClubInfo" class="text-xs text-slate-500 mt-1"></p>
            <div class="mt-6 pt-4 border-t border-slate-200 flex justify-between text-[11px] text-slate-500">
                <span>Verified via ULAB Pulse QR</span>
                <span>Permanent Campus, Dhaka</span>
            </div>
            <div class="mt-6 flex justify-center gap-3 no-print">
                <button type="button" onclick="window.print()" class="px-5 py-2 rounded-xl bg-emerald-700 text-white text-xs font-bold">Print / Save PDF</button>
                <button type="button" onclick="document.getElementById('certModal').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-200 text-xs font-bold">Close</button>
            </div>
        </div>
    </div>

    <script>
        function openCertificate(title, club, date) {
            document.getElementById('certEventTitle').innerText = title;
            document.getElementById('certClubInfo').innerText = "Organized by " + club + " • Held on " + date;
            const modal = document.getElementById('certModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    </script>
</body>
</html>
     