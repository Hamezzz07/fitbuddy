<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once('connect.php');

// เช็กว่าล็อกอินหรือยัง และต้องมีสิทธิ์เป็น admin เท่านั้น
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin-login.php");
    exit();
}

$fullname = $_SESSION['fullname'];
$user_id  = $_SESSION['user_id'];

// ดึงรูปโปรไฟล์ Admin
$stmt_admin = mysqli_prepare($conn, "SELECT profile_img FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_admin, "i", $user_id);
mysqli_stmt_execute($stmt_admin);
$admin_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_admin));
$my_profile_img = $admin_data['profile_img'] ?? '';

// 1. ดึงจำนวนผู้ใช้งานทั้งหมด (ผู้ใช้งานทั่วไป)
$res_users = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role != 'admin'");
$total_users = mysqli_fetch_assoc($res_users)['total'];

// 2. ดึงจำนวนผู้ดูแลระบบทั้งหมด
$res_admins = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");
$total_admins = mysqli_fetch_assoc($res_admins)['total'];

// 3. ดึงจำนวนกิจกรรมทั้งหมด
$res_matches = mysqli_query($conn, "SELECT COUNT(*) AS total FROM matches");
$total_matches = mysqli_fetch_assoc($res_matches)['total'];

// 4. ดึงรายการสมาชิก 5 คนล่าสุด
$users_list = mysqli_query($conn, "SELECT id, fullname, email, phone, role, profile_img, created_at FROM users ORDER BY id DESC LIMIT 5");

// 5. ดึงกิจกรรมล่าสุด 5 รายการ
$matches_list = mysqli_query($conn, "SELECT matches.*, users.fullname FROM matches JOIN users ON matches.user_id = users.id ORDER BY matches.id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - แดชบอร์ดผู้ดูแลระบบ (Admin)</title>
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
        .hover-card {
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .hover-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 30px -5px rgba(225, 29, 72, 0.15);
            border-color: rgba(244, 63, 94, 0.4);
        }
        .hover-nav {
            transition: all 0.2s ease;
        }
        .hover-nav:hover {
            transform: translateX(5px);
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen relative overflow-x-hidden">

    <!-- Ambient Lighting Glows -->
    <div class="fixed -top-32 -left-32 w-96 h-96 bg-red-600/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="fixed top-1/3 -right-32 w-96 h-96 bg-indigo-600/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="flex flex-col md:flex-row h-screen overflow-hidden relative z-10">

        <!-- Admin Sidebar -->
        <aside class="w-64 glass-dark border-r border-slate-800 flex-col justify-between p-6 hidden md:flex shrink-0 shadow-2xl">
            <div>
                <!-- Brand Logo Badge -->
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-red-600 via-rose-600 to-indigo-600 p-0.5 shadow-lg shadow-red-600/25 flex items-center justify-center shrink-0">
                        <div class="w-full h-full bg-slate-950 rounded-[14px] overflow-hidden flex items-center justify-center">
                            <img src="images/logo.png" alt="FitBuddy Logo" class="w-full h-full object-cover">
                        </div>
                    </div>
                    <div>
                        <span class="text-xl font-extrabold text-white tracking-tight block">FitBuddy</span>
                        <span class="text-[10px] text-red-400 font-bold uppercase tracking-wider bg-red-950/60 px-2.5 py-0.5 rounded-full border border-red-800/40">
                            🛡️ Control Panel
                        </span>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="space-y-2">
                    <a href="admin-dashboard.php" class="hover-nav flex items-center gap-3 bg-gradient-to-r from-red-600 to-rose-600 text-white px-4 py-3 rounded-2xl font-semibold text-xs shadow-lg shadow-red-600/25">
                        <span class="text-base">📊</span> แดชบอร์ดภาพรวม
                    </a>
                    <a href="admin-users.php" class="hover-nav flex items-center gap-3 text-slate-400 hover:bg-slate-900/80 hover:text-white px-4 py-3 rounded-2xl font-medium text-xs transition">
                        <span class="text-base">👥</span> จัดการผู้ใช้งาน
                    </a>
                    <a href="admin-matches.php" class="hover-nav flex items-center gap-3 text-slate-400 hover:bg-slate-900/80 hover:text-white px-4 py-3 rounded-2xl font-medium text-xs transition">
                        <span class="text-base">⚽</span> จัดการกิจกรรม/แมตช์
                    </a>
                    <a href="dashboard.php" class="hover-nav flex items-center gap-3 text-slate-400 hover:bg-slate-900/80 hover:text-blue-400 px-4 py-3 rounded-2xl font-medium text-xs transition border border-dashed border-slate-800 mt-4">
                        <span class="text-base">🌐</span> กลับสู่ระบบปกติ
                    </a>
                </nav>
            </div>

            <!-- Admin Profile Footer -->
            <div class="border-t border-slate-800/80 pt-4 flex flex-col gap-3">
                <div class="flex items-center gap-3 bg-slate-900/90 p-3 rounded-2xl border border-slate-800">
                    <div class="w-10 h-10 bg-gradient-to-tr from-red-600 to-rose-600 text-white rounded-xl flex items-center justify-center font-bold shadow-sm shrink-0 overflow-hidden text-sm">
                        <?php if (!empty($my_profile_img) && file_exists($my_profile_img)): ?>
                            <img src="<?php echo htmlspecialchars($my_profile_img); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <?php echo mb_substr(htmlspecialchars($fullname), 0, 1, 'UTF-8'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="overflow-hidden">
                        <h4 class="font-semibold text-xs text-white truncate"><?php echo htmlspecialchars($fullname); ?></h4>
                        <p class="text-[10px] text-red-400 font-medium">Administrator</p>
                    </div>
                </div>

                <a href="logout.php" class="text-center bg-red-950/60 hover:bg-red-900/80 text-red-400 border border-red-800/40 py-2.5 rounded-xl text-xs font-semibold transition duration-200">
                    🚪 ออกจากระบบ
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col overflow-y-auto p-4 md:p-8 pb-24 md:pb-8 space-y-6">
            
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-white flex items-center gap-2">
                        <span>🛡️</span> แดชบอร์ดผู้ดูแลระบบ (Admin)
                    </h1>
                    <p class="text-xs text-slate-400 mt-1">ภาพรวมการใช้งาน สถิติสมาชิก และการจัดการแมตช์กีฬาหลังบ้าน</p>
                </div>

                <div class="flex gap-2">
                    <a href="admin-users.php" class="bg-slate-900 hover:bg-slate-800 text-slate-300 hover:text-white px-4 py-2.5 rounded-xl text-xs font-semibold border border-slate-800 transition">
                        👥 สมาชิก (<?php echo $total_users; ?>)
                    </a>
                    <a href="admin-matches.php" class="bg-slate-900 hover:bg-slate-800 text-slate-300 hover:text-white px-4 py-2.5 rounded-xl text-xs font-semibold border border-slate-800 transition">
                        ⚽ กิจกรรม (<?php echo $total_matches; ?>)
                    </a>
                </div>
            </div>

            <!-- Stat Summary Cards Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                
                <div class="hover-card glass-dark border border-slate-800 p-6 rounded-3xl shadow-xl flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-xs font-medium">สมาชิกทั่วไปทั้งหมด</p>
                        <h3 class="text-3xl font-extrabold text-white mt-1.5"><?php echo $total_users; ?> <span class="text-xs font-normal text-slate-400">คน</span></h3>
                        <p class="text-[11px] text-blue-400 mt-1">และผู้ดูแลระบบ <?php echo $total_admins; ?> คน</p>
                    </div>
                    <div class="w-14 h-14 bg-blue-500/10 text-blue-400 border border-blue-500/20 rounded-2xl flex items-center justify-center text-3xl shadow-inner">
                        👥
                    </div>
                </div>

                <div class="hover-card glass-dark border border-slate-800 p-6 rounded-3xl shadow-xl flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-xs font-medium">แมตช์กีฬาทั้งหมดในระบบ</p>
                        <h3 class="text-3xl font-extrabold text-white mt-1.5"><?php echo $total_matches; ?> <span class="text-xs font-normal text-slate-400">แมตช์</span></h3>
                        <p class="text-[11px] text-emerald-400 mt-1">พร้อมระบบ Realtime Chat</p>
                    </div>
                    <div class="w-14 h-14 bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 rounded-2xl flex items-center justify-center text-3xl shadow-inner">
                        ⚽
                    </div>
                </div>

                <div class="hover-card glass-dark border border-slate-800 p-6 rounded-3xl shadow-xl flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-xs font-medium">สถานะการทำงานระบบ</p>
                        <h3 class="text-2xl font-extrabold text-emerald-400 mt-1.5">🟢 ออนไลน์ปกติ</h3>
                        <p class="text-[11px] text-slate-400 mt-1">PHP & MySQL Connected</p>
                    </div>
                    <div class="w-14 h-14 bg-rose-500/10 text-rose-400 border border-rose-500/20 rounded-2xl flex items-center justify-center text-3xl shadow-inner">
                        ⚡
                    </div>
                </div>

            </div>

            <!-- Recent Data Tables Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                <!-- สมาชิกใหม่ล่าสุด -->
                <div class="glass-dark border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                    <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                        <h2 class="font-bold text-white text-base flex items-center gap-2">
                            <span>👥</span> สมาชิกใหม่ล่าสุด
                        </h2>
                        <a href="admin-users.php" class="text-xs text-red-400 hover:text-red-300 font-semibold transition">
                            จัดการทั้งหมด →
                        </a>
                    </div>

                    <div class="divide-y divide-slate-800/80">
                        <?php while($u = mysqli_fetch_assoc($users_list)): ?>
                            <div class="py-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-slate-800 text-white font-bold text-xs flex items-center justify-center overflow-hidden border border-slate-700">
                                        <?php if (!empty($u['profile_img']) && file_exists($u['profile_img'])): ?>
                                            <img src="<?php echo htmlspecialchars($u['profile_img']); ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <?php echo mb_substr(htmlspecialchars($u['fullname']), 0, 1, 'UTF-8'); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="overflow-hidden">
                                        <p class="font-medium text-xs text-white truncate"><?php echo htmlspecialchars($u['fullname']); ?></p>
                                        <p class="text-[11px] text-slate-400 truncate"><?php echo htmlspecialchars($u['email'] ?? 'ไม่มีอีเมล'); ?></p>
                                    </div>
                                </div>

                                <span class="text-[10px] font-semibold px-2.5 py-1 rounded-full border shrink-0 <?php echo $u['role'] === 'admin' ? 'bg-red-950/60 border-red-800/40 text-red-400' : 'bg-slate-900 border-slate-800 text-slate-400'; ?>">
                                    <?php echo strtoupper($u['role']); ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>

                <!-- กิจกรรมล่าสุด -->
                <div class="glass-dark border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                    <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                        <h2 class="font-bold text-white text-base flex items-center gap-2">
                            <span>⚽</span> กิจกรรมล่าสุดในระบบ
                        </h2>
                        <a href="admin-matches.php" class="text-xs text-red-400 hover:text-red-300 font-semibold transition">
                            จัดการทั้งหมด →
                        </a>
                    </div>

                    <div class="divide-y divide-slate-800/80">
                        <?php while($m = mysqli_fetch_assoc($matches_list)): ?>
                            <div class="py-3 flex items-center justify-between gap-3">
                                <div class="overflow-hidden">
                                    <div class="flex items-center gap-2 mb-0.5">
                                        <span class="text-[10px] bg-slate-900 text-slate-300 px-2 py-0.5 rounded border border-slate-800 font-medium">
                                            <?php echo htmlspecialchars($m['sport_type']); ?>
                                        </span>
                                        <h4 class="font-semibold text-xs text-white truncate">
                                            <a href="match-detail.php?id=<?php echo $m['id']; ?>" class="hover:text-red-400 transition">
                                                <?php echo htmlspecialchars($m['title']); ?>
                                            </a>
                                        </h4>
                                    </div>
                                    <p class="text-[11px] text-slate-400 truncate">
                                        โดย: <span class="text-slate-300 font-medium"><?php echo htmlspecialchars($m['fullname']); ?></span> • 📍 <?php echo htmlspecialchars($m['location']); ?>
                                    </p>
                                </div>

                                <span class="text-[10px] font-semibold bg-slate-900 border border-slate-800 text-slate-300 px-2.5 py-1 rounded-full shrink-0">
                                    <?php echo $m['current_players']; ?>/<?php echo $m['max_players']; ?> คน
                                </span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>

            </div>

        </main>

        <!-- Mobile Admin Navigation Bar -->
        <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-slate-950/95 backdrop-blur-md border-t border-slate-800 flex justify-around py-3 px-2 z-50 shadow-lg">
            <a href="admin-dashboard.php" class="flex flex-col items-center text-red-400 font-semibold text-xs">
                <span class="text-lg">📊</span> ภาพรวม
            </a>
            <a href="admin-users.php" class="flex flex-col items-center text-slate-400 hover:text-white text-xs">
                <span class="text-lg">👥</span> สมาชิก
            </a>
            <a href="admin-matches.php" class="flex flex-col items-center text-slate-400 hover:text-white text-xs">
                <span class="text-lg">⚽</span> กิจกรรม
            </a>
            <a href="dashboard.php" class="flex flex-col items-center text-slate-400 hover:text-white text-xs">
                <span class="text-lg">🌐</span> ระบบผู้ใช้
            </a>
        </nav>

    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Helper to get Thai Date string
        function getThaiDate(now) {
            const thaiDays = ['วันอาทิตย์ที่', 'วันจันทร์ที่', 'วันอังคารที่', 'วันพุธที่', 'วันพฤหัสบดีที่', 'วันศุกร์ที่', 'วันเสาร์ที่'];
            const thaiMonths = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            
            const dayName = thaiDays[now.getDay()];
            const day = now.getDate();
            const month = thaiMonths[now.getMonth()];
            const year = now.getFullYear() + 543; // Buddhist Era
            return `${dayName} ${day} ${month} ${year}`;
        }

        const sidebar = document.querySelector('aside');
        if (sidebar) {
            const firstDiv = sidebar.querySelector('div');
            if (firstDiv) {
                const clockCard = document.createElement('div');
                clockCard.className = 'mt-6 p-4 rounded-3xl bg-slate-900/90 border border-slate-800 shadow-sm flex flex-col gap-1.5 select-none transition-all duration-300';
                clockCard.innerHTML = `
                    <div class="flex items-center justify-between text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                        <span class="flex items-center gap-1">⏱️ เวลาปัจจุบัน</span>
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                    </div>
                    <div class="text-2xl font-bold font-mono text-white tracking-wider admin-live-time">
                        --:--:--
                    </div>
                    <div class="text-[10px] font-semibold text-slate-400 admin-live-date truncate">
                        -- -- ----
                    </div>
                `;
                firstDiv.appendChild(clockCard);
            }
        }

        function updateClocks() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            
            document.querySelectorAll('.admin-live-time').forEach(el => el.textContent = `${hours}:${minutes}:${seconds}`);
            document.querySelectorAll('.admin-live-date').forEach(el => el.textContent = getThaiDate(now));
        }

        updateClocks();
        setInterval(updateClocks, 1000);
    });
    </script>

</body>
</html>