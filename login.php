<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once('connect.php');

// ถ้าเข้าสู่ระบบอยู่แล้ว ให้เช็กว่าทำ onboarding หรือยัง
if (isset($_SESSION['user_id'])) {
    $stmt_check = mysqli_prepare($conn, "SELECT favorite_sport, location FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt_check, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt_check);
    $user_check = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));
    if (empty($user_check['favorite_sport']) || empty($user_check['location'])) {
        header("Location: onboarding.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

$error = "";

// Standard Login Handler
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        if (password_verify($password, $user['password']) || $password == $user['password']) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'] ?? 'user';
            
            // เช็กว่าทำ onboarding หรือยัง
            $stmt_check = mysqli_prepare($conn, "SELECT favorite_sport, location FROM users WHERE id = ?");
            mysqli_stmt_bind_param($stmt_check, "i", $user['id']);
            mysqli_stmt_execute($stmt_check);
            $user_check = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));
            if (empty($user_check['favorite_sport']) || empty($user_check['location'])) {
                header("Location: onboarding.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            $error = "รหัสผ่านไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง";
        }
    } else {
        $error = "ไม่พบบัญชีผู้ใช้นี้ในระบบ";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - FitBuddy</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Google Fonts: Prompt -->
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Prompt', sans-serif; }
        
        /* SweetAlert2 Premium Customizations */
        .swal2-popup {
            border-radius: 28px !important;
            background: #ffffff !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 10px 10px -5px rgba(0, 0, 0, 0.03) !important;
            border: 1px solid rgba(226, 232, 240, 0.8) !important;
            padding: 2.2rem 1.8rem !important;
            font-family: 'Prompt', sans-serif !important;
        }
        .swal2-title {
            font-size: 1.45rem !important;
            font-weight: 700 !important;
            color: #0f172a !important;
            margin-top: 1.25rem !important;
        }
        .swal2-html-container {
            font-size: 0.875rem !important;
            color: #64748b !important;
            line-height: 1.625 !important;
            margin-top: 0.75rem !important;
        }
        .swal2-confirm.swal2-styled {
            background: linear-gradient(135deg, #2563eb, #4f46e5) !important;
            border: none !important;
            border-radius: 16px !important;
            padding: 0.75rem 2rem !important;
            font-weight: 600 !important;
            font-size: 0.875rem !important;
            box-shadow: 0 4px 14px 0 rgba(37, 99, 235, 0.25) !important;
            transition: all 0.25s ease !important;
        }
        .swal2-confirm.swal2-styled:hover {
            box-shadow: 0 6px 20px 0 rgba(37, 99, 235, 0.38) !important;
            transform: translateY(-1.5px) !important;
        }
        .swal2-icon.swal2-success {
            border-color: #10b981 !important;
            box-shadow: 0 0 16px 0 rgba(16, 185, 129, 0.15) !important;
        }
        .swal2-icon.swal2-success .swal2-success-ring {
            border: .25em solid rgba(16, 185, 129, 0.18) !important;
        }
        .swal2-icon.swal2-success [class^=swal2-success-line] {
            background-color: #10b981 !important;
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4 md:p-8">

    <!-- Card Container หลัก -->
    <div class="bg-white rounded-3xl shadow-2xl overflow-hidden max-w-4xl w-full grid grid-cols-1 md:grid-cols-2 min-h-[550px]">
        
        <!-- ฝั่งซ้าย: Visual Banner & Branding -->
        <div class="bg-gradient-to-br from-blue-600 via-indigo-600 to-blue-800 p-8 md:p-12 text-white flex flex-col justify-between relative overflow-hidden hidden md:flex">
            <!-- วงกลม BG Light Effect -->
            <div class="absolute -top-10 -left-10 w-40 h-40 bg-white/10 rounded-full blur-2xl"></div>
            <div class="absolute -bottom-10 -right-10 w-60 h-60 bg-blue-400/20 rounded-full blur-3xl"></div>

            <!-- Logo -->
            <div class="flex items-center gap-3 relative z-10">
                <div class="w-12 h-12 rounded-2xl bg-white p-0.5 shadow-lg flex items-center justify-center shrink-0">
                    <div class="w-full h-full bg-slate-900 rounded-[14px] overflow-hidden flex items-center justify-center">
                        <img src="images/logo.png" alt="FitBuddy Logo" class="w-full h-full object-cover">
                    </div>
                </div>
                <span class="text-2xl font-black tracking-wide">FitBuddy</span>
            </div>

            <!-- Hero Text -->
            <div class="my-auto relative z-10 space-y-4">
                <span class="bg-white/20 text-white text-xs px-3.5 py-1.5 rounded-full font-medium inline-block backdrop-blur-md">
                    ⚽ หาเพื่อนเล่นกีฬา สังคมสุขภาพดี
                </span>
                <h2 class="text-3xl font-bold leading-tight">
                    แมตช์ความสนุก <br>กับเพื่อนสายออกกำลังกาย
                </h2>
                <p class="text-blue-100 text-sm leading-relaxed font-light">
                    สร้างกิจกรรม นัดหมาย หรือหาเพื่อนเข้าร่วมทีมง่ายๆ ในไม่กี่คลิก ไม่ต้องเล่นคนเดียวอีกต่อไป!
                </p>
            </div>

            <!-- Footer Badge -->
            <div class="relative z-10 text-xs text-blue-200 border-t border-white/10 pt-4 flex items-center justify-between">
                <span>© 2026 FitBuddy Platform</span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 bg-emerald-400 rounded-full animate-pulse"></span>
                    ระบบพร้อมใช้งาน
                </span>
            </div>
        </div>

        <!-- ฝั่งขวา: Form Login -->
        <div class="p-8 md:p-12 flex flex-col justify-center bg-white">
            <div class="w-full max-w-[350px] mx-auto">
            
                <!-- Mobile Header Logo -->
                <div class="flex items-center gap-3 mb-6 md:hidden justify-center">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 p-0.5 shadow-md flex items-center justify-center shrink-0">
                        <div class="w-full h-full bg-slate-900 rounded-xl overflow-hidden flex items-center justify-center">
                            <img src="images/logo.png" alt="FitBuddy Logo" class="w-full h-full object-cover">
                        </div>
                    </div>
                    <span class="text-xl font-bold text-gray-900">FitBuddy</span>
                </div>

                <div class="mb-8">
                    <h3 class="text-2xl font-bold text-gray-900 mb-1">เข้าสู่ระบบ 👋</h3>
                    <p class="text-gray-500 text-sm">ยินดีต้อนรับกลับมา! กรอกข้อมูลเพื่อเริ่มต้นใช้งาน</p>
                </div>

                <!-- Form -->
                <form method="POST" action="login.php" class="space-y-5">
                    
                    <!-- Input Username -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">ชื่อผู้ใช้งาน (Username)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 text-base">
                                👤
                            </span>
                            <input type="text" name="username" required placeholder="กรอกชื่อผู้ใช้งานของคุณ"
                                   class="w-full pl-10 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm">
                        </div>
                    </div>

                    <!-- Input Password -->
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="block text-sm font-medium text-gray-700">รหัสผ่าน</label>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 text-base">
                                🔒
                            </span>
                            <input type="password" name="password" required placeholder="••••••••"
                                   class="w-full pl-10 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm">
                        </div>
                    </div>

                    <!-- Remember -->
                    <div class="flex items-center justify-between text-xs">
                        <label class="flex items-center text-gray-600 cursor-pointer">
                            <input type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 mr-2">
                            จำบัญชีนี้ไว้
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" 
                            class="w-full bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-medium py-3 px-4 rounded-xl shadow-lg shadow-blue-500/30 transition duration-200 ease-in-out transform hover:-translate-y-0.5">
                        เข้าสู่ระบบ
                    </button>
                </form>



                <!-- Register Link & Admin Link -->
                <div class="mt-8 text-center text-sm text-gray-600 space-y-2">
                    <div>
                        ยังไม่มีบัญชีสมาชิก? 
                        <a href="register.php" class="text-blue-600 font-semibold hover:underline ml-1">
                            สมัครสมาชิกที่นี่
                        </a>
                    </div>
                </div>
            
            </div>
        </div>

        </div>

    </div>

    <!-- Handling Alerts via SweetAlert2 -->
    <?php if (isset($_GET['registered'])): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'สมัครสมาชิกสำเร็จ! 🎉',
            text: 'บัญชีของคุณพร้อมใช้งานแล้ว สามารถเข้าสู่ระบบได้ทันที',
            confirmButtonColor: '#2563eb',
            customClass: { popup: 'rounded-2xl' }
        });
    </script>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'เข้าสู่ระบบไม่สำเร็จ',
            text: '<?php echo $error; ?>',
            confirmButtonColor: '#2563eb',
            customClass: { popup: 'rounded-2xl' }
        });
    </script>
    <?php endif; ?>



</body>
</html>