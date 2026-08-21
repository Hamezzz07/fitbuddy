<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once('connect.php');

// ถ้าเข้าสู่ระบบเป็น Admin อยู่แล้ว ให้เข้าหน้า Dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: admin-dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['username_or_email']);
    $password    = trim($_POST['password']);

    if (!empty($login_input) && !empty($password)) {
        $stmt = mysqli_prepare($conn, "SELECT id, fullname, password, role FROM users WHERE (username = ? OR fullname = ? OR email = ?) AND role = 'admin'");
        mysqli_stmt_bind_param($stmt, "sss", $login_input, $login_input, $login_input);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $user['password']) || $password === $user['password']) {
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['role']     = $user['role'];

                header("Location: admin-dashboard.php");
                exit();
            } else {
                $error = "รหัสผ่านไม่ถูกต้อง";
            }
        } else {
            $error = "ไม่พบบัญชีผู้ดูแลระบบนี้ หรือคุณไม่มีสิทธิ์เข้าถึง";
        }
    } else {
        $error = "กรุณากรอกข้อมูลให้ครบถ้วน";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - เข้าสู่ระบบผู้ดูแลระบบ (Admin)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; }
        .glass-dark {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

    <!-- Ambient Lighting Glows -->
    <div class="fixed -top-32 -left-32 w-96 h-96 bg-red-600/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="fixed -bottom-32 -right-32 w-96 h-96 bg-indigo-600/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-md w-full glass-dark border border-slate-800 rounded-3xl p-8 shadow-2xl relative z-10 space-y-6">
        
        <!-- Logo & Header -->
        <div class="text-center space-y-3">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-red-600 via-rose-600 to-indigo-600 p-0.5 shadow-xl shadow-red-600/30 flex items-center justify-center mx-auto">
                <div class="w-full h-full bg-slate-950 rounded-[14px] overflow-hidden flex items-center justify-center">
                    <img src="images/logo.png" alt="FitBuddy Admin Logo" class="w-full h-full object-cover">
                </div>
            </div>
            <div>
                <h1 class="text-2xl font-black text-white tracking-tight">Admin System</h1>
                <span class="inline-block mt-1 text-[11px] font-bold text-red-400 uppercase tracking-widest bg-red-950/60 px-3 py-1 rounded-full border border-red-800/40">
                    🛡️ FitBuddy Control Center
                </span>
            </div>
        </div>

        <form method="POST" action="admin-login.php" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-2">ชื่อผู้ใช้ หรือ อีเมลผู้ดูแลระบบ</label>
                <input type="text" name="username_or_email" required placeholder="admin หรือ admin@fitbuddy.com" 
                       class="w-full bg-slate-900/90 border border-slate-800 text-white placeholder-slate-500 rounded-2xl px-4 py-3.5 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent text-xs transition">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-2">รหัสผ่าน</label>
                <input type="password" name="password" required placeholder="••••••••" 
                       class="w-full bg-slate-900/90 border border-slate-800 text-white placeholder-slate-500 rounded-2xl px-4 py-3.5 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent text-xs transition">
            </div>

            <button type="submit" class="w-full bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-500 hover:to-rose-500 text-white font-semibold py-3.5 rounded-2xl transition duration-200 shadow-lg shadow-red-600/30 text-xs mt-2">
                เข้าสู่ระบบผู้ดูแลระบบ
            </button>
        </form>

        <div class="pt-2 text-center border-t border-slate-800">
            <a href="login.php" class="text-xs text-slate-400 hover:text-white transition">
                ← กลับสู่หน้าเข้าสู่ระบบทั่วไป
            </a>
        </div>

    </div>

    <?php if (!empty($error)): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'เข้าสู่ระบบไม่สำเร็จ',
            text: '<?php echo addslashes($error); ?>',
            confirmButtonColor: '#dc2626',
            customClass: { popup: 'rounded-3xl bg-slate-900 text-white border border-slate-800' }
        });
    </script>
    <?php endif; ?>

</body>
</html>