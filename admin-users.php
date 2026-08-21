<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once('connect.php');

// เช็กการล็อกอินสิทธิ์ Admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin-login.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];
$success_msg = '';
$error_msg   = '';

// 1. จัดการการลบผู้ใช้งาน (Delete User)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $target_id = (int)$_GET['id'];
    
    if ($target_id === $admin_id) {
        $error_msg = "คุณไม่สามารถลบบัญชีตนเองได้";
    } else {
        mysqli_begin_transaction($conn);
        try {
            // ลบสมาชิกจาก match_members
            $stmt1 = mysqli_prepare($conn, "DELETE FROM match_members WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt1, "i", $target_id);
            mysqli_stmt_execute($stmt1);

            // ลบแมตช์ที่ผู้ใช้คนนี้สร้างไว้
            $stmt2 = mysqli_prepare($conn, "DELETE FROM matches WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt2, "i", $target_id);
            mysqli_stmt_execute($stmt2);

            // ลบผู้ใช้งานจากตาราง users
            $stmt3 = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
            mysqli_stmt_bind_param($stmt3, "i", $target_id);
            mysqli_stmt_execute($stmt3);

            mysqli_commit($conn);
            $success_msg = "ลบบัญชีผู้ใช้งานออกจากระบบเรียบร้อยแล้ว!";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_msg = "เกิดข้อผิดพลาด: " . $e->getMessage();
        }
    }
}

// 3. ดึงตัวแปรค้นหา & ฟิลเตอร์
$search    = isset($_GET['search']) ? trim($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? trim($_GET['role']) : '';

$search_param = "%" . $search . "%";

if (!empty($role_filter)) {
    $sql_users = "SELECT * FROM users WHERE (fullname LIKE ? OR username LIKE ? OR email LIKE ?) AND role = ? ORDER BY id DESC";
    $stmt_u = mysqli_prepare($conn, $sql_users);
    mysqli_stmt_bind_param($stmt_u, "ssss", $search_param, $search_param, $search_param, $role_filter);
} else {
    $sql_users = "SELECT * FROM users WHERE (fullname LIKE ? OR username LIKE ? OR email LIKE ?) ORDER BY id DESC";
    $stmt_u = mysqli_prepare($conn, $sql_users);
    mysqli_stmt_bind_param($stmt_u, "sss", $search_param, $search_param, $search_param);
}

mysqli_stmt_execute($stmt_u);
$users_result = mysqli_stmt_get_result($stmt_u);
$total_found  = mysqli_num_rows($users_result);

// ดึงรูป Admin
$stmt_admin = mysqli_prepare($conn, "SELECT profile_img FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_admin, "i", $admin_id);
mysqli_stmt_execute($stmt_admin);
$my_profile_img = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_admin))['profile_img'] ?? '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - จัดการผู้ใช้งาน (Admin)</title>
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
                    <a href="admin-dashboard.php" class="hover-nav flex items-center gap-3 text-slate-400 hover:bg-slate-900/80 hover:text-white px-4 py-3 rounded-2xl font-medium text-xs transition">
                        <span class="text-base">📊</span> แดชบอร์ดภาพรวม
                    </a>
                    <a href="admin-users.php" class="hover-nav flex items-center gap-3 bg-gradient-to-r from-red-600 to-rose-600 text-white px-4 py-3 rounded-2xl font-semibold text-xs shadow-lg shadow-red-600/25">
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
            
            <!-- Page Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-white flex items-center gap-2">
                        <span>👥</span> จัดการสมาชิกผู้ใช้งานระบบ
                    </h1>
                    <p class="text-xs text-slate-400 mt-1">ค้นหา ตรวจสอบสิทธิ์ และลบบัญชีผู้ใช้งานที่ไม่เหมาะสมในระบบ</p>
                </div>
            </div>

            <!-- Search & Filter Card -->
            <div class="glass-dark border border-slate-800 rounded-3xl p-5 shadow-xl space-y-4">
                <form method="GET" action="admin-users.php" class="flex flex-col md:flex-row gap-3">
                    
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">
                            🔍
                        </span>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="ค้นหาชื่อผู้ใช้, ชื่อจริง หรือ อีเมลสมาชิก..." 
                               class="w-full pl-10 pr-4 py-3 bg-slate-900/90 border border-slate-800 rounded-2xl text-white placeholder-slate-500 text-xs focus:outline-none focus:ring-2 focus:ring-red-500 transition">
                    </div>

                    <div class="w-full md:w-48 shrink-0">
                        <select name="role" class="w-full bg-slate-900/90 border border-slate-800 rounded-2xl px-4 py-3 text-white text-xs focus:outline-none focus:ring-2 focus:ring-red-500 transition">
                            <option value="">👤 สิทธิ์ทั้งหมด</option>
                            <option value="user" <?php echo ($role_filter === 'user') ? 'selected' : ''; ?>>👤 ผู้ใช้งานทั่วไป (User)</option>
                            <option value="admin" <?php echo ($role_filter === 'admin') ? 'selected' : ''; ?>>🛡️ ผู้ดูแลระบบ (Admin)</option>
                        </select>
                    </div>

                    <div class="flex gap-2 shrink-0">
                        <button type="submit" class="bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-500 hover:to-rose-500 text-white font-semibold px-6 py-3 rounded-2xl text-xs shadow-lg shadow-red-600/25 transition">
                            ค้นหา
                        </button>
                        <?php if (!empty($search) || !empty($role_filter)): ?>
                            <a href="admin-users.php" class="bg-slate-900 hover:bg-slate-800 text-slate-400 px-4 py-3 rounded-2xl text-xs font-semibold border border-slate-800 transition flex items-center justify-center">
                                ล้างค่า
                            </a>
                        <?php endif; ?>
                    </div>

                </form>
            </div>

            <!-- Users Table Container -->
            <div class="glass-dark border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                
                <div class="flex justify-between items-center px-1">
                    <h2 class="text-sm font-bold text-white flex items-center gap-2">
                        <span>📋</span> รายชื่อสมาชิกในระบบ (<span class="text-red-400"><?php echo $total_found; ?></span>)
                    </h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-300">
                        <thead class="bg-slate-900/80 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-800">
                            <tr>
                                <th class="py-3.5 px-4 font-semibold">ผู้ใช้งาน</th>
                                <th class="py-3.5 px-4 font-semibold">อีเมล & เบอร์โทร</th>
                                <th class="py-3.5 px-4 font-semibold">สิทธิ์ (Role)</th>
                                <th class="py-3.5 px-4 font-semibold text-center">การจัดการ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            <?php if ($total_found > 0): ?>
                                <?php while($u = mysqli_fetch_assoc($users_result)): 
                                    $u_id     = $u['id'];
                                    $u_name   = $u['fullname'];
                                    $u_uname  = $u['username'] ?? '';
                                    $u_email  = $u['email'] ?? 'ไม่ได้ระบุ';
                                    $u_phone  = $u['phone'] ?? 'ไม่ได้ระบุ';
                                    $u_role   = $u['role'];
                                    $u_img    = $u['profile_img'];
                                    $is_self  = ($u_id === $admin_id);
                                ?>
                                    <tr class="hover:bg-slate-900/50 transition">
                                        
                                        <!-- Member Profile Info -->
                                        <td class="py-3.5 px-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-xs flex items-center justify-center overflow-hidden border border-slate-700 shrink-0">
                                                    <?php if (!empty($u_img) && file_exists($u_img)): ?>
                                                        <img src="<?php echo htmlspecialchars($u_img); ?>" class="w-full h-full object-cover">
                                                    <?php else: ?>
                                                        <?php echo mb_substr(htmlspecialchars($u_name), 0, 1, 'UTF-8'); ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <a href="view-profile.php?id=<?php echo $u_id; ?>" class="font-bold text-white hover:text-red-400 transition text-xs block">
                                                        <?php echo htmlspecialchars($u_name); ?>
                                                        <?php if ($is_self): ?>
                                                            <span class="text-[10px] text-blue-400 bg-blue-950/60 px-2 py-0.5 rounded-full border border-blue-800/40 ml-1">(คุณ)</span>
                                                        <?php endif; ?>
                                                    </a>
                                                    <span class="text-[11px] text-slate-400">@<?php echo htmlspecialchars($u_uname); ?></span>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Email & Phone -->
                                        <td class="py-3.5 px-4">
                                            <p class="text-slate-300 font-medium"><?php echo htmlspecialchars($u_email); ?></p>
                                            <p class="text-slate-500 text-[11px]">📞 <?php echo htmlspecialchars($u_phone); ?></p>
                                        </td>

                                        <!-- Role Badge -->
                                        <td class="py-3.5 px-4">
                                            <?php if ($u_role === 'admin'): ?>
                                                <span class="inline-flex items-center gap-1 text-[10px] font-bold bg-red-950/60 text-red-400 px-3 py-1 rounded-full border border-red-800/40">
                                                    🛡️ Admin
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold bg-slate-900 text-slate-400 px-3 py-1 rounded-full border border-slate-800">
                                                    👤 User
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Action Buttons -->
                                        <td class="py-3.5 px-4 text-center">
                                            <?php if (!$is_self): ?>
                                                <div class="flex items-center justify-center gap-2">
                                                    <!-- Delete User Button -->
                                                    <button onclick="confirmDeleteUser(<?php echo $u_id; ?>, '<?php echo addslashes($u_name); ?>')"
                                                            class="bg-red-950/60 hover:bg-red-900/80 text-red-400 px-3.5 py-1.5 rounded-xl text-[11px] font-semibold border border-red-800/40 transition flex items-center gap-1 mx-auto">
                                                        🗑️ ลบบัญชีผู้ใช้งาน
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-slate-500 italic text-[11px]">ไม่สามารถจัดการตนเองได้</span>
                                            <?php endif; ?>
                                        </td>

                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-slate-500">
                                        ไม่พบรายชื่อผู้ใช้งานที่ตรงกับการค้นหา
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>

        </main>

        <!-- Mobile Admin Navigation Bar -->
        <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-slate-950/95 backdrop-blur-md border-t border-slate-800 flex justify-around py-3 px-2 z-50 shadow-lg">
            <a href="admin-dashboard.php" class="flex flex-col items-center text-slate-400 hover:text-white text-xs">
                <span class="text-lg">📊</span> ภาพรวม
            </a>
            <a href="admin-users.php" class="flex flex-col items-center text-red-400 font-semibold text-xs">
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
    function confirmToggleRole(userId, userName, currentRole) {
        const nextRoleText = (currentRole === 'admin') ? 'ปรับเป็นผู้ใช้งานทั่วไป (User)' : 'แต่งตั้งเป็นผู้ดูแลระบบ (Admin)';
        Swal.fire({
            title: 'เปลี่ยนสิทธิ์ผู้ใช้งาน?',
            text: `คุณต้องการ ${nextRoleText} สำหรับ "${userName}" ใช่หรือไม่?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'ยืนยันเปลี่ยนสิทธิ์',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-3xl bg-slate-900 text-white border border-slate-800' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `admin-users.php?action=toggle_role&id=${userId}`;
            }
        });
    }

    function confirmDeleteUser(userId, userName) {
        Swal.fire({
            title: 'ยืนยันลบบัญชีสมาชิก?',
            text: `บัญชีของ "${userName}" และกิจกรรมที่สร้างไว้ทั้งหมดจะถูกลบออกจากระบบ!`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'ใช่, ลบบัญชีเลย!',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-3xl bg-slate-900 text-white border border-slate-800' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `admin-users.php?action=delete&id=${userId}`;
            }
        });
    }
    </script>

    <?php if (!empty($success_msg)): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'สำเร็จ!',
            text: '<?php echo addslashes($success_msg); ?>',
            confirmButtonColor: '#2563eb',
            customClass: { popup: 'rounded-3xl bg-slate-900 text-white border border-slate-800' }
        });
    </script>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด',
            text: '<?php echo addslashes($error_msg); ?>',
            confirmButtonColor: '#ef4444',
            customClass: { popup: 'rounded-3xl bg-slate-900 text-white border border-slate-800' }
        });
    </script>
    <?php endif; ?>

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
