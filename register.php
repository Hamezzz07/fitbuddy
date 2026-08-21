<?php
session_start();
include('connect.php');

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username  = mysqli_real_escape_string($conn, $_POST['username']);
    $password  = $_POST['password'];
    $fullname  = mysqli_real_escape_string($conn, $_POST['fullname']);
    $phone     = mysqli_real_escape_string($conn, $_POST['phone']);

    // เช็กว่า Username ซ้ำไหม
    $check_user = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
    if (mysqli_num_rows($check_user) > 0) {
        $error = "ชื่อผู้ใช้นี้ถูกใช้งานแล้ว กรุณาลองชื่ออื่น";
    } else {
        // เข้ารหัสรหัสผ่าน
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // บันทึกลง DB (นำ department และ skill_level ออกแล้ว)
        $sql = "INSERT INTO users (username, password, fullname, phone) 
                VALUES ('$username', '$hashed_password', '$fullname', '$phone')";
        
        if (mysqli_query($conn, $sql)) {
            header("Location: login.php?registered=1");
            exit();
        } else {
            $error = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - FitBuddy</title>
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
    <div class="bg-white rounded-3xl shadow-2xl overflow-hidden max-w-5xl w-full grid grid-cols-1 md:grid-cols-12 min-h-[600px]">
        
        <!-- ฝั่งซ้าย: Visual Banner & Branding (5/12 สัดส่วน) -->
        <div class="md:col-span-5 bg-gradient-to-br from-blue-600 via-indigo-600 to-blue-800 p-8 md:p-12 text-white flex flex-col justify-between relative overflow-hidden hidden md:flex">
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
                    🤝 เข้าร่วมคอมมูนิตี้
                </span>
                <h2 class="text-3xl font-bold leading-tight">
                    เริ่มต้นมิตรภาพ <br>บนสนามออกกำลังกาย
                </h2>
                <p class="text-blue-100 text-sm leading-relaxed font-light">
                    สมัครสมาชิกเพียงครั้งเดียว เพื่อเข้าถึงการจัดแมตช์ ค้นหาเพื่อนร่วมทีม และบันทึกประวัติกิจกรรมของคุณ
                </p>
            </div>

            <!-- Footer Badge -->
            <div class="relative z-10 text-xs text-blue-200 border-t border-white/10 pt-4 flex items-center justify-between">
                <span>© 2026 FitBuddy Platform</span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 bg-emerald-400 rounded-full animate-pulse"></span>
                    พร้อมต้อนรับสมาชิกใหม่
                </span>
            </div>
        </div>

        <!-- ฝั่งขวา: Form Register (7/12 สัดส่วน) -->
        <div class="md:col-span-7 p-8 sm:p-10 flex flex-col justify-center bg-white overflow-y-auto max-h-[90vh] md:max-h-none">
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

                <div class="mb-6">
                    <h3 class="text-2xl font-bold text-gray-900 mb-1">สมัครสมาชิกเข้าร่วมทีม 📝</h3>
                    <p class="text-gray-500 text-sm">กรอกข้อมูลส่วนตัวเพื่อสร้างบัญชีผู้ใช้งานใหม่</p>
                </div>

                <!-- Form -->
                <form method="POST" action="register.php" class="space-y-4">
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Username -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">ชื่อผู้ใช้งาน (Username)</label>
                            <input type="text" name="username" required placeholder="เช่น user_fit"
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-sm">
                        </div>

                        <!-- Password -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">รหัสผ่าน (Password)</label>
                            <input type="password" name="password" required placeholder="••••••••"
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-sm">
                        </div>
                    </div>

                    <!-- Fullname -->
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1.5">ชื่อ-นามสกุลจริง</label>
                        <input type="text" name="fullname" required placeholder="เช่น สมชาย สายลุย"
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-sm">
                    </div>

                    <!-- Phone -->
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1.5">เบอร์โทรศัพท์ (สำหรับติดต่อร่วมทีม)</label>
                        <input type="tel" name="phone" placeholder="เช่น 0812345678"
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-sm">
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" 
                            class="w-full bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-medium py-3 px-4 rounded-xl shadow-lg shadow-blue-500/30 transition duration-200 ease-in-out transform hover:-translate-y-0.5 mt-2">
                        สมัครสมาชิก
                    </button>
                </form>



                <!-- Login Link -->
                <div class="mt-6 text-center text-sm text-gray-600">
                    มีบัญชีอยู่แล้ว? 
                    <a href="login.php" class="text-blue-600 font-semibold hover:underline ml-1">
                        เข้าสู่ระบบ
                    </a>
                </div>

            </div>
        </div>

        </div>

    </div>

    <!-- Handling Alerts via SweetAlert2 -->
    <?php if (isset($register_success) && $register_success): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'สมัครสมาชิกสำเร็จ! 🎉',
            text: 'ยินดีต้อนรับสู่ FitBuddy สามารถเข้าสู่ระบบได้ทันที',
            showConfirmButton: false,
            timer: 1800,
            customClass: { popup: 'rounded-2xl' }
        }).then(() => {
            window.location.href = 'login.php';
        });
    </script>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด',
            text: '<?php echo $error; ?>',
            confirmButtonColor: '#2563eb',
            customClass: { popup: 'rounded-2xl' }
        });
    </script>
    <?php endif; ?>



</body>
</html>