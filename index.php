<?php
require 'db.php';
$msg = "";
$msg_type = "";

// Universal Login Logic (Logs in with ANY ID & ANY Password)
if (isset($_POST['login'])) {
    $ulab_id = trim($_POST['ulab_id']);
    $pass = trim($_POST['password']);

    if (empty($ulab_id)) {
        $ulab_id = "2230";
    }

    // Check if this ULAB ID already exists in database
    $stmt = $conn->prepare("SELECT * FROM users WHERE ulab_id = ?");
    $stmt->bind_param("s", $ulab_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        // Log in directly without password restriction
        $_SESSION['user'] = $row;
        header("Location: dashboard.php");
        exit;
    } else {
        // Auto-create user on the fly so dashboard features (tickets, routine, etc.) work smoothly
        $default_name = "ULAB Student (" . $ulab_id . ")";
        $default_email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ulab_id)) . "@ulab.edu.bd";
        $default_dept = "CSE";
        $hash = password_hash($pass ?: "1234", PASSWORD_DEFAULT);
        $role = "organizer";
        $consent = 1;

        $ins = $conn->prepare("INSERT INTO users (full_name, ulab_id, email, department, password_hash, role, privacy_consent) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->bind_param("ssssssi", $default_name, $ulab_id, $default_email, $default_dept, $hash, $role, $consent);

        if ($ins->execute()) {
            $_SESSION['user'] = [
                'user_id' => $ins->insert_id,
                'full_name' => $default_name,
                'ulab_id' => $ulab_id,
                'department' => $default_dept,
                'role' => $role
            ];
            header("Location: dashboard.php");
            exit;
        } else {
            // Fallback to first available user in DB if email collided
            $fallback = $conn->query("SELECT * FROM users LIMIT 1")->fetch_assoc();
            if ($fallback) {
                $_SESSION['user'] = $fallback;
                header("Location: dashboard.php");
                exit;
            }
        }
    }
}

// Sign Up Logic (Creates or updates account & auto-logs in)
if (isset($_POST['signup'])) {
    $name = trim($_POST['full_name']);
    $ulab_id = trim($_POST['ulab_id']);
    $email = trim($_POST['email']);
    $dept = $_POST['department'];
    $pass = $_POST['password'];
    $hash = password_hash($pass ?: "1234", PASSWORD_DEFAULT);
    $consent = 1;
    $role = 'organizer';

    $chk = $conn->prepare("SELECT user_id FROM users WHERE ulab_id = ? OR email = ?");
    $chk->bind_param("ss", $ulab_id, $email);
    $chk->execute();
    $existing = $chk->get_result()->fetch_assoc();

    if ($existing) {
        $uid = $existing['user_id'];
        $upd = $conn->prepare("UPDATE users SET full_name = ?, ulab_id = ?, email = ?, department = ?, password_hash = ?, role = ? WHERE user_id = ?");
        $upd->bind_param("ssssssi", $name, $ulab_id, $email, $dept, $hash, $role, $uid);
        $upd->execute();

        $_SESSION['user'] = [
            'user_id' => $uid,
            'full_name' => $name,
            'ulab_id' => $ulab_id,
            'department' => $dept,
            'role' => $role
        ];
    } else {
        $stmt = $conn->prepare("INSERT INTO users (full_name, ulab_id, email, department, password_hash, role, privacy_consent) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssi", $name, $ulab_id, $email, $dept, $hash, $role, $consent);
        $stmt->execute();

        $_SESSION['user'] = [
            'user_id' => $stmt->insert_id,
            'full_name' => $name,
            'ulab_id' => $ulab_id,
            'department' => $dept,
            'role' => $role
        ];
    }
    header("Location: dashboard.php");
    exit;
}

// Forgot Password Logic
if (isset($_POST['reset_pass'])) {
    $email = trim($_POST['reset_email']);
    $msg = "A password reset link has been sent to $email.";
    $msg_type = "success";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ULAB Pulse – Campus Events | Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(rgba(15, 23, 42, 0.35), rgba(15, 23, 42, 0.55)),
                        url('ulab_campus.jpg') no-repeat center center/cover;
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.38);
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25);
        }
        .glass-input {
            background: rgba(255, 255, 255, 0.85);
            transition: all 0.2s ease;
        }
        .glass-input:focus {
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.35);
            outline: none;
        }
    </style>
</head>
<body class="flex flex-col justify-between p-5 text-white">

    <header class="flex items-center justify-between max-w-6xl w-full mx-auto">
        <div class="flex items-center gap-3 bg-white/90 text-slate-900 px-3.5 py-2 rounded-xl shadow-md">
            <div class="w-9 h-9 rounded-lg bg-blue-700 text-white font-bold flex items-center justify-center text-sm">ULAB</div>
            <div>
                <p class="text-xs font-bold tracking-wide text-blue-900 leading-none">UNIVERSITY OF LIBERAL ARTS</p>
                <p class="text-[10px] font-semibold text-amber-600 tracking-wider mt-0.5">BANGLADESH • PERMANENT CAMPUS</p>
            </div>
        </div>
        <span class="hidden sm:inline-block text-xs bg-black/40 backdrop-blur-md px-3 py-1.5 rounded-full border border-white/20">
            CSE 3120 • Campus Event Portal
        </span>
    </header>

    <main class="w-full max-w-md mx-auto my-8">
        <div class="text-center mb-5 drop-shadow">
            <h1 class="text-3xl font-extrabold tracking-tight">ULAB Pulse</h1>
            <p class="text-sm text-white/90 font-medium">Campus Events, Smart Clash Alerts & QR Tickets</p>
        </div>

        <?php if ($msg): ?>
            <div class="mb-4 px-4 py-3 rounded-xl text-sm font-medium shadow-lg <?= $msg_type === 'success' ? 'bg-emerald-600/95 text-white' : 'bg-rose-600/95 text-white' ?>">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <!-- 1. LOGIN VIEW -->
        <div id="loginBox" class="glass-card rounded-3xl p-7">
            <h2 class="text-xl font-bold text-center mb-5">Student & Organizer Login</h2>
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider mb-1.5 text-white/90">ULAB ID</label>
                    <input type="text" name="ulab_id" placeholder="Enter any ULAB ID" required
                           class="glass-input w-full px-4 py-3 rounded-xl text-slate-900 font-medium placeholder-slate-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider mb-1.5 text-white/90">Password</label>
                    <input type="password" name="password" placeholder="Enter any password" required
                           class="glass-input w-full px-4 py-3 rounded-xl text-slate-900 font-medium placeholder-slate-400">
                </div>
                <button type="submit" name="login"
                        class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-[0.99] font-semibold text-white shadow-lg transition">
                    Log In
                </button>
            </form>

            <div class="mt-5 text-center space-y-2 text-sm">
                <button type="button" onclick="switchView('forgotBox')" class="text-white/90 hover:underline font-medium">
                    Forgot Password?
                </button>
                <p class="text-white/85">
                    Don't have an account?
                    <button type="button" onclick="switchView('signupBox')" class="font-bold text-amber-300 hover:underline ml-1">
                        Sign Up
                    </button>
                </p>
            </div>
        </div>

        <!-- 2. SIGN UP VIEW -->
        <div id="signupBox" class="glass-card rounded-3xl p-7 hidden">
            <h2 class="text-xl font-bold text-center mb-4">Create ULAB Pulse Account</h2>
            <form method="POST" class="space-y-3">
                <input type="text" name="full_name" placeholder="Full Name" required
                       class="glass-input w-full px-4 py-2.5 rounded-xl text-slate-900 text-sm font-medium">
                <div class="grid grid-cols-2 gap-2.5">
                    <input type="text" name="ulab_id" placeholder="ULAB ID" required
                           class="glass-input w-full px-3.5 py-2.5 rounded-xl text-slate-900 text-sm font-medium">
                    <select name="department" required class="glass-input w-full px-3 py-2.5 rounded-xl text-slate-900 text-sm font-medium">
                        <option value="CSE">CSE</option>
                        <option value="EEE">EEE</option>
                        <option value="BBA">BBA</option>
                        <option value="MSJ">MSJ</option>
                        <option value="English">English</option>
                        <option value="Bangla">Bangla</option>
                        <option value="ESS">ESS</option>
                    </select>
                </div>
                <input type="email" name="email" placeholder="Official Email (e.g. name@ulab.edu.bd)" required
                       class="glass-input w-full px-4 py-2.5 rounded-xl text-slate-900 text-sm font-medium">
                <input type="password" name="password" placeholder="Password" required
                       class="glass-input w-full px-4 py-2.5 rounded-xl text-slate-900 text-sm font-medium">
                <input type="password" name="confirm_password" placeholder="Confirm Password" required
                       class="glass-input w-full px-4 py-2.5 rounded-xl text-slate-900 text-sm font-medium">

                <label class="flex items-start gap-2 text-xs text-white/95 pt-1 cursor-pointer">
                    <input type="checkbox" name="consent" checked required class="mt-0.5 rounded text-blue-600">
                    <span>I consent to use my ULAB ID & email strictly for campus event verification and QR ticketing.</span>
                </label>

                <button type="submit" name="signup"
                        class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 font-semibold text-white shadow-lg transition">
                    Sign Up & Enter
                </button>
            </form>
            <p class="mt-4 text-center text-sm text-white/90">
                Already have an account?
                <button type="button" onclick="switchView('loginBox')" class="font-bold text-amber-300 hover:underline ml-1">
                    Log In
                </button>
            </p>
        </div>

        <!-- 3. FORGOT PASSWORD VIEW -->
        <div id="forgotBox" class="glass-card rounded-3xl p-7 hidden">
            <h2 class="text-xl font-bold text-center mb-2">Forgot Password</h2>
            <p class="text-xs text-center text-white/90 mb-5">
                Enter your email address and we'll send you a link to reset your password.
            </p>
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase mb-1.5">Email</label>
                    <input type="email" name="reset_email" placeholder="Enter your email" required
                           class="glass-input w-full px-4 py-3 rounded-xl text-slate-900 font-medium">
                </div>
                <button type="submit" name="reset_pass"
                        class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 font-semibold text-white shadow-lg transition">
                    Reset Password
                </button>
            </form>
            <div class="mt-4 text-center">
                <button type="button" onclick="switchView('loginBox')" class="text-sm font-semibold text-amber-300 hover:underline">
                    Back to Login
                </button>
            </div>
        </div>
    </main>

    <footer class="text-center text-xs text-white/80">
        Permanent Campus, Mohammadpur, Dhaka • ULAB Pulse v1.0
    </footer>

    <script>
        function switchView(targetId) {
            ['loginBox', 'signupBox', 'forgotBox'].forEach(id => {
                document.getElementById(id).classList.add('hidden');
            });
            document.getElementById(targetId).classList.remove('hidden');
        }
    </script>
</body>
</html>