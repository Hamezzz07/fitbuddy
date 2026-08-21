<?php
session_start();
include('connect.php');

// เช็กว่าล็อกอินหรือยัง
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id  = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// 0. ดึงข้อมูลผู้ใช้ปัจจุบัน (เพื่อนำรูปโปรไฟล์ไปโชว์ที่ Sidebar และเช็ก Onboarding)
$stmt_curr_user = mysqli_prepare($conn, "SELECT profile_img, favorite_sport, location FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_curr_user, "i", $user_id);
mysqli_stmt_execute($stmt_curr_user);
$curr_user_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_curr_user));
$my_profile_img = $curr_user_data['profile_img'] ?? '';

// เช็กว่าทำ onboarding หรือยัง
if (empty($curr_user_data['favorite_sport']) || empty($curr_user_data['location'])) {
    header("Location: onboarding.php");
    exit();
}

// 1. ดึงข้อมูลกิจกรรมทั้งหมด พร้อมเช็กว่าผู้ใช้คนนี้เข้าร่วมหรือยังใน Query เดียว
$sql_matches = "SELECT matches.*, users.fullname, 
                (SELECT COUNT(*) FROM match_members WHERE match_id = matches.id AND user_id = ?) AS is_joined
                FROM matches 
                JOIN users ON matches.user_id = users.id 
                WHERE matches.status != 'completed'
                ORDER BY matches.created_at DESC";

$stmt_matches = mysqli_prepare($conn, $sql_matches);
mysqli_stmt_bind_param($stmt_matches, "i", $user_id);
mysqli_stmt_execute($stmt_matches);
$res_matches = mysqli_stmt_get_result($stmt_matches);

// 2. ดึงสมาชิกของแต่ละแมตช์พร้อมรูปโปรไฟล์ (u.profile_img) เพื่อทำ Avatar Stack
$members_by_match = [];
$res_m_all = mysqli_query($conn, "SELECT mm.match_id, u.id AS user_id, u.fullname, u.profile_img FROM match_members mm JOIN users u ON mm.user_id = u.id ORDER BY mm.joined_at ASC");
if ($res_m_all) {
    while($m_row = mysqli_fetch_assoc($res_m_all)) {
        $members_by_match[$m_row['match_id']][] = [
            'fullname'    => $m_row['fullname'],
            'profile_img' => $m_row['profile_img'],
            'user_id'     => $m_row['user_id']
        ];
    }
}

// 3. นับจำนวนกิจกรรมทั้งหมด
$total_rooms = mysqli_num_rows($res_matches);

// 4. นับจำนวนกิจกรรมที่ผู้ใช้คนนี้เป็นเจ้าของ (Host)
$stmt_created = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM matches WHERE user_id = ?");
mysqli_stmt_bind_param($stmt_created, "i", $user_id);
mysqli_stmt_execute($stmt_created);
$my_created_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_created))['total'];

// 5. นับจำนวนกิจกรรมที่ผู้ใช้คนนี้กดเข้าร่วมแล้ว
$stmt_joined = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM match_members WHERE user_id = ?");
mysqli_stmt_bind_param($stmt_joined, "i", $user_id);
mysqli_stmt_execute($stmt_joined);
$my_joined_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_joined))['total'];

// 6. คำนวณช่วงเวลาแบบไดนามิก (Time-of-Day Dynamic Theme)
$current_hour = (int)date('H');
if ($current_hour >= 5 && $current_hour < 12) {
    // 🌅 ยามเช้า (05:00 - 11:59)
    $greeting_title = "อรุณสวัสดิ์ยามเช้า! ☀️";
    $greeting_sub   = "เริ่มต้นวันใหม่อย่างสดชื่น! ออกกำลังกายยามเช้าเติมพลังกายและใจกับเพื่อนๆ FitBuddy";
    $greeting_tag   = "🌅 MORNING BOOST • เริ่มต้นวันใหม่อย่างสดชื่น";
    $hero_gradient  = "from-amber-500 via-orange-600 to-rose-600";
    $hero_shadow    = "shadow-orange-500/20";
    $hero_btn_color = "text-orange-600 hover:bg-orange-50";
    $badge_dot      = "bg-amber-300";
} elseif ($current_hour >= 12 && $current_hour < 17) {
    // 🌤️ ยามบ่าย (12:00 - 16:59)
    $greeting_title = "สวัสดีตอนบ่าย! 🌤️";
    $greeting_sub   = "มองหาคอร์ทแบด สนามบอล หรือก๊วนวิ่งเย็นนี้ จองที่ก่อนเต็มได้เลย!";
    $greeting_tag   = "🌤️ AFTERNOON POWER • นัดหมายกิจกรรมยามเย็น";
    $hero_gradient  = "from-blue-600 via-indigo-600 to-cyan-600";
    $hero_shadow    = "shadow-blue-500/20";
    $hero_btn_color = "text-blue-600 hover:bg-blue-50";
    $badge_dot      = "bg-emerald-400";
} elseif ($current_hour >= 17 && $current_hour < 21) {
    // 🌅 ยามค่ำ (17:00 - 20:59)
    $greeting_title = "สวัสดีตอนค่ำ! 🌅";
    $greeting_sub   = "ช่วงเวลาไพร์มไทม์หลังเลิกงาน/เลิกเรียน! ได้เวลาปลดปล่อยพลังกับเพื่อนสายสปอร์ต";
    $greeting_tag   = "🌅 EVENING PRIME TIME • ช่วงเวลาสปอร์ตสุดฮิต";
    $hero_gradient  = "from-rose-600 via-purple-600 to-indigo-700";
    $hero_shadow    = "shadow-purple-500/20";
    $hero_btn_color = "text-purple-600 hover:bg-purple-50";
    $badge_dot      = "bg-rose-400";
} else {
    // 🌌 ยามดึก (21:00 - 04:59)
    $greeting_title = "ราตรีสวัสดิ์สายสปอร์ต! 🌌";
    $greeting_sub   = "วางแผนการเล่นกีฬาของวันพรุ่งนี้ล่วงหน้า หรือค้นหาแมตช์รอบดึก Night Game";
    $greeting_tag   = "🌌 NIGHT GAME & PLANNING • นัดหมายวันพรุ่งนี้";
    $hero_gradient  = "from-slate-900 via-indigo-950 to-purple-950";
    $hero_shadow    = "shadow-indigo-500/20";
    $hero_btn_color = "text-indigo-400 hover:bg-slate-900";
    $badge_dot      = "bg-indigo-400";
}

// 🏆 Helper: คำนวณยศกีฬา (Skill Rank Badge)
function getUserRankBadge($match_count) {
    if ($match_count >= 8) {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-extrabold bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 px-2.5 py-0.5 rounded-full shadow-sm border border-amber-300">🥇 Legend</span>';
    } elseif ($match_count >= 3) {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-bold bg-slate-100 text-slate-700 px-2.5 py-0.5 rounded-full border border-slate-200">🥈 Pro Player</span>';
    } else {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-semibold bg-amber-50 text-amber-700 px-2.5 py-0.5 rounded-full border border-amber-200">🥉 Rookie</span>';
    }
}

// 7. ดึงการแจ้งเตือนสมาชิกเข้าร่วมแมตช์ของฉัน (เฉพาะที่ยังไม่ได้อ่าน/ยังไม่เคลียร์)
$sql_notifs = "SELECT mm.*, u.fullname AS joiner_name, u.profile_img AS joiner_img, m.title AS match_title, m.id AS match_id 
               FROM match_members mm 
               JOIN matches m ON mm.match_id = m.id 
               JOIN users u ON mm.user_id = u.id 
               WHERE m.user_id = ? AND mm.user_id != ? 
               AND (mm.is_read = 0 OR mm.is_read IS NULL)
               AND (m.status != 'completed' OR m.status IS NULL)
               ORDER BY mm.joined_at DESC LIMIT 10";
$stmt_notif = mysqli_prepare($conn, $sql_notifs);
mysqli_stmt_bind_param($stmt_notif, "ii", $user_id, $user_id);
mysqli_stmt_execute($stmt_notif);
$res_notifs = mysqli_stmt_get_result($stmt_notif);
$notif_count = mysqli_num_rows($res_notifs);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - หน้าแรกผู้ใช้งาน</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <?php require_once 'theme-script.php'; ?>
    <style>
        body { font-family: 'Kanit', sans-serif; }
        .glass-card {
            background: rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        .custom-scrollbar::-webkit-scrollbar {
            height: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
        
        /* Dynamic Hover Animations */
        .hover-card-effect {
            transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .hover-card-effect:hover {
            transform: translateY(-6px) scale(1.01);
            box-shadow: 0 20px 25px -5px rgba(59, 130, 246, 0.12), 0 8px 10px -6px rgba(59, 130, 246, 0.08);
            border-color: rgba(147, 197, 253, 0.8);
        }
        .hover-card-effect:hover .sport-icon-badge {
            transform: scale(1.12) rotate(-4deg);
        }
        .sport-icon-badge {
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .hover-nav-item {
            transition: all 0.25s ease-out;
        }
        .hover-nav-item:hover {
            transform: translateX(6px);
        }
        .hover-avatar-item {
            transition: all 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .hover-avatar-item:hover {
            transform: scale(1.28) translateY(-2px);
            z-index: 30 !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.15);
        }
        .hover-btn {
            transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .hover-btn:hover {
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 10px 20px -5px rgba(37, 99, 235, 0.3);
        }
        .hover-btn:active {
            transform: translateY(0) scale(0.98);
        }
        .hover-stat-card {
            transition: all 0.3s ease;
        }
        .hover-stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 20px -5px rgba(59, 130, 246, 0.1);
            border-color: rgba(191, 219, 254, 0.8);
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        /* Smooth Page Entrance Keyframe Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(22px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.96);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.55s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .animate-fade-in-scale {
            animation: fadeInScale 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .delay-100 { animation-delay: 100ms; }
        .delay-200 { animation-delay: 200ms; }
        .delay-300 { animation-delay: 300ms; }
        .delay-400 { animation-delay: 400ms; }
        .hover-stat-card:hover .stat-icon-wrapper {
            transform: scale(1.15) rotate(6deg);
        }
        .stat-icon-wrapper {
            transition: transform 0.3s ease;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 relative overflow-x-hidden min-h-screen pb-20 md:pb-0">

    <!-- Ambient Background Light Gradients -->
    <div class="fixed -top-24 -left-24 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="fixed top-1/3 -right-24 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="fixed -bottom-24 left-1/3 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="flex flex-col md:flex-row min-h-screen relative z-10">
        
        <!-- 1. เมนูด้านซ้าย (Desktop Sidebar) -->
        <aside class="w-64 bg-white/90 backdrop-blur-xl border-r border-slate-200/80 flex-col justify-between p-6 hidden md:flex shrink-0 shadow-sm">
            <div>
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-cyan-500 p-0.5 shadow-lg shadow-blue-500/25 flex items-center justify-center shrink-0">
                        <div class="w-full h-full bg-slate-900 rounded-[14px] overflow-hidden flex items-center justify-center">
                            <img src="images/logo.png" alt="FitBuddy Logo" class="w-full h-full object-cover">
                        </div>
                    </div>
                    <div>
                        <span class="text-xl font-extrabold text-slate-900 tracking-tight block">FitBuddy</span>
                        <span class="text-[10px] text-blue-600 font-bold uppercase tracking-wider bg-blue-50 px-2.5 py-0.5 rounded-full border border-blue-100">Community</span>
                    </div>
                </div>
                
                <nav class="space-y-1.5">
                    <a href="dashboard.php" class="hover-nav-item flex items-center gap-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-4 py-3 rounded-2xl font-semibold shadow-md shadow-blue-500/20">
                        <i class="fa-solid fa-chart-simple text-lg w-5 text-center"></i> หน้าแรก (Dashboard)
                    </a>
                    <a href="search-matches.php" class="hover-nav-item flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-magnifying-glass text-lg w-5 text-center opacity-85"></i> ค้นหาและเข้าร่วม
                    </a>
                    <a href="my-matches.php" class="hover-nav-item flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-regular fa-calendar-days text-lg w-5 text-center opacity-85"></i> ตารางนัดหมาย
                    </a>
                    <a href="chat.php" class="hover-nav-item flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-regular fa-comments text-lg w-5 text-center opacity-85"></i> แชทส่วนตัว
                    </a>
                    <a href="friends.php" class="hover-nav-item flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-user-group text-lg w-5 text-center opacity-85"></i> เพื่อนของฉัน
                    </a>
                    <a href="history.php" class="hover-nav-item flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-clock-rotate-left text-lg w-5 text-center opacity-85"></i> ประวัติการเล่น
                    </a>
                    <a href="profile.php" class="hover-nav-item flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-user-gear text-lg w-5 text-center opacity-85"></i> จัดการโปรไฟล์
                    </a>
                </nav>
            </div>

            <div class="border-t border-slate-200/80 pt-4 flex flex-col gap-3">
                <div class="flex items-center gap-3 bg-slate-50 p-3 rounded-2xl border border-slate-200/60 hover-nav-item">
                    <!-- รูปโปรไฟล์ผู้ใช้มุมซ้ายล่าง -->
                    <div class="w-10 h-10 bg-gradient-to-tr from-blue-600 to-indigo-600 text-white rounded-xl flex items-center justify-center font-bold shadow-sm shrink-0 overflow-hidden">
                        <?php if (!empty($my_profile_img) && file_exists($my_profile_img)): ?>
                            <img src="<?php echo htmlspecialchars($my_profile_img); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <?php echo mb_substr(htmlspecialchars($fullname), 0, 1, 'UTF-8'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="overflow-hidden">
                        <h4 class="font-semibold text-sm text-slate-900 truncate"><?php echo htmlspecialchars($fullname); ?></h4>
                        <p class="text-xs text-slate-400 font-light">สมาชิก FitBuddy</p>
                    </div>
                </div>
                <a href="logout.php" class="hover-btn text-center bg-red-50 hover:bg-red-100 text-red-600 py-2.5 rounded-xl text-xs font-semibold border border-red-100 transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col p-3 sm:p-6 md:p-8 pb-28 md:pb-8 space-y-5 sm:space-y-6">
            
            <!-- Top Utility Bar with Notification Bell & Mobile QR Code -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-[11px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">FitBuddy Hub</span>
                    <?php echo getUserRankBadge($my_created_count + $my_joined_count); ?>
                </div>

                <div class="flex items-center gap-2 relative">
                    <!-- Dark/Light Theme Switcher Button -->
                    <button onclick="toggleTheme()" class="hover-btn p-2 sm:p-2.5 bg-white hover:bg-slate-50 text-slate-700 rounded-2xl border border-slate-200/80 shadow-sm transition flex items-center gap-1.5 text-xs font-semibold">
                        <span class="theme-toggle-icon text-base">🌙</span>
                        <span class="theme-toggle-text hidden sm:inline">โหมดมืด</span>
                    </button>

                    <!-- Mobile Access QR Code Button -->
                    <button onclick="showMobileQRModal()" class="hover-btn p-2 sm:p-2.5 bg-white hover:bg-slate-50 text-slate-700 rounded-2xl border border-slate-200/80 shadow-sm transition flex items-center gap-1.5 text-xs font-semibold">
                        <span>📱</span> <span class="hidden sm:inline">เข้าใช้งานผ่านมือถือ</span>
                    </button>

                    <!-- Notification Bell Button -->
                    <button onclick="toggleNotifDropdown(event)" class="notif-btn hover-btn relative p-2.5 bg-white hover:bg-slate-50 text-slate-700 rounded-2xl border border-slate-200/80 shadow-sm transition flex items-center justify-center">
                        <span class="text-lg">🔔</span>
                        <?php if ($notif_count > 0): ?>
                            <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-[10px] font-extrabold rounded-full flex items-center justify-center border-2 border-white animate-pulse shadow-sm">
                                <?php echo $notif_count; ?>
                            </span>
                        <?php endif; ?>
                    </button>

                    <!-- Notification Dropdown Panel -->
                    <div id="notifDropdown" class="hidden absolute right-0 top-12 w-72 sm:w-84 bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 rounded-3xl shadow-2xl p-4 z-50 space-y-3 animate-fade-in-scale">
                        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
                            <div class="flex items-center gap-1.5">
                                <h4 class="font-bold text-xs text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                                    <span>🔔</span> แจ้งเตือนคนเข้าร่วมแมตช์
                                </h4>
                                <?php if ($notif_count > 0): ?>
                                    <span class="text-[10px] text-blue-600 dark:text-blue-400 font-semibold bg-blue-50 dark:bg-blue-950/50 px-2 py-0.5 rounded-full border border-blue-100 dark:border-blue-900/50">
                                        <?php echo $notif_count; ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if ($notif_count > 0): ?>
                                <a href="mark-notif-read.php?action=clear_all" class="text-[10px] font-semibold text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400 hover:underline">
                                    ล้างทั้งหมด
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="divide-y divide-slate-100 dark:divide-slate-800 max-h-64 overflow-y-auto">
                            <?php if ($notif_count > 0): ?>
                                <?php while($notif = mysqli_fetch_assoc($res_notifs)): ?>
                                    <a href="mark-notif-read.php?id=<?php echo $notif['id']; ?>&match_id=<?php echo $notif['match_id']; ?>" class="py-2.5 px-2 flex items-start gap-3 hover:bg-slate-50 dark:hover:bg-slate-800/60 rounded-2xl transition group">
                                        <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-xs flex items-center justify-center overflow-hidden shrink-0 border border-slate-200 dark:border-slate-700 shadow-sm">
                                            <?php if (!empty($notif['joiner_img']) && file_exists($notif['joiner_img'])): ?>
                                                <img src="<?php echo htmlspecialchars($notif['joiner_img']); ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <?php echo mb_substr(htmlspecialchars($notif['joiner_name']), 0, 1, 'UTF-8'); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="overflow-hidden text-xs flex-1">
                                            <p class="font-semibold text-slate-800 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition truncate">
                                                <span><?php echo htmlspecialchars($notif['joiner_name']); ?></span>
                                                <span class="font-normal text-slate-500 dark:text-slate-400">ส่งคำขอเข้าร่วม</span>
                                            </p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">"<?php echo htmlspecialchars($notif['match_title']); ?>"</p>
                                            <span class="text-[9px] text-slate-400 dark:text-slate-500"><?php echo date('d/m H:i', strtotime($notif['joined_at'])); ?> น.</span>
                                        </div>
                                        <span class="text-[10px] text-slate-300 dark:text-slate-600 group-hover:text-blue-500 transition shrink-0 mt-1">
                                            →
                                        </span>
                                    </a>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="py-8 text-center space-y-1">
                                    <div class="text-xl">✨</div>
                                    <p class="text-slate-400 dark:text-slate-500 text-xs">ไม่มีการแจ้งเตือนใหม่</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Hero Banner (Dynamic Time-of-Day Theme) -->
            <div class="animate-fade-in-up bg-gradient-to-r <?php echo $hero_gradient; ?> rounded-3xl p-5 sm:p-8 md:p-10 text-white shadow-xl <?php echo $hero_shadow; ?> relative overflow-hidden flex flex-col sm:flex-row justify-between items-start sm:items-center gap-5 min-h-[140px] transition-all duration-500">
                
                <div class="relative z-10 space-y-2 max-w-2xl">
                    <span class="bg-white/20 text-white text-[11px] sm:text-xs px-3.5 py-1.5 rounded-full font-semibold inline-flex items-center gap-2 backdrop-blur-md border border-white/20 shadow-sm">
                        <span class="w-2.5 h-2.5 rounded-full <?php echo $badge_dot; ?> animate-pulse"></span>
                        <?php echo $greeting_tag; ?>
                    </span>
                    <h1 class="text-xl sm:text-2xl md:text-3xl font-extrabold tracking-tight leading-snug">
                        <?php echo $greeting_title; ?> คุณ<?php echo htmlspecialchars($fullname); ?>
                    </h1>
                    <p class="text-white/90 text-xs sm:text-sm font-normal leading-relaxed">
                        <?php echo $greeting_sub; ?>
                    </p>
                </div>
                
                <a href="create-match.php" class="hover-btn relative z-10 w-full sm:w-auto text-center inline-flex items-center justify-center gap-2 bg-white <?php echo $hero_btn_color; ?> font-bold px-6 py-3.5 rounded-2xl shadow-lg shrink-0 text-xs transition duration-200">
                    <span class="text-lg font-extrabold">+</span> สร้างกิจกรรมนัดหมาย
                </a>

                <!-- Background Circles Decor -->
                <div class="absolute -top-12 -right-12 w-48 h-48 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
                <div class="absolute -bottom-12 -left-12 w-48 h-48 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            </div>

            <!-- Stats Cards Grid (2 cols on mobile, 4 cols on desktop) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <!-- Card 1 -->
                <div class="animate-fade-in-up delay-100 glass-card hover-stat-card border border-slate-200/80 p-4 sm:p-5 rounded-3xl shadow-sm">
                    <div class="flex justify-between items-center mb-2 sm:mb-3">
                        <div class="stat-icon-wrapper w-10 h-10 sm:w-11 sm:h-11 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center text-lg sm:text-xl shadow-inner border border-blue-100">
                            📅
                        </div>
                        <span class="text-[10px] sm:text-xs bg-blue-50 text-blue-600 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full font-semibold border border-blue-100">ทั้งหมด</span>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold text-slate-900"><?php echo $total_rooms; ?> <span class="text-xs font-normal text-slate-500">ห้อง</span></h3>
                    <p class="text-slate-400 text-[10px] sm:text-xs mt-0.5 sm:mt-1 truncate">กิจกรรมเปิดรับตอนนี้</p>
                </div>

                <!-- Card 2 -->
                <div class="animate-fade-in-up delay-200 glass-card hover-stat-card border border-slate-200/80 p-4 sm:p-5 rounded-3xl shadow-sm">
                    <div class="flex justify-between items-center mb-2 sm:mb-3">
                        <div class="stat-icon-wrapper w-10 h-10 sm:w-11 sm:h-11 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center text-lg sm:text-xl shadow-inner border border-indigo-100">
                            👑
                        </div>
                        <span class="text-[10px] sm:text-xs bg-indigo-50 text-indigo-600 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full font-semibold border border-indigo-100">Host</span>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold text-slate-900"><?php echo $my_created_count; ?> <span class="text-xs font-normal text-slate-500">ห้อง</span></h3>
                    <p class="text-slate-400 text-[10px] sm:text-xs mt-0.5 sm:mt-1 truncate">กิจกรรมที่ฉันสร้าง</p>
                </div>

                <!-- Card 3 -->
                <div class="animate-fade-in-up delay-300 glass-card hover-stat-card border border-slate-200/80 p-4 sm:p-5 rounded-3xl shadow-sm">
                    <div class="flex justify-between items-center mb-2 sm:mb-3">
                        <div class="stat-icon-wrapper w-10 h-10 sm:w-11 sm:h-11 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center text-lg sm:text-xl shadow-inner border border-emerald-100">
                            🤝
                        </div>
                        <span class="text-[10px] sm:text-xs bg-emerald-50 text-emerald-600 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full font-semibold border border-emerald-100">Joined</span>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold text-slate-900"><?php echo $my_joined_count; ?> <span class="text-xs font-normal text-slate-500">แมตช์</span></h3>
                    <p class="text-slate-400 text-[10px] sm:text-xs mt-0.5 sm:mt-1 truncate">กิจกรรมที่ฉันเข้าร่วม</p>
                </div>

                <!-- Card 4 -->
                <div class="animate-fade-in-up delay-400 glass-card border border-slate-200/80 p-4 sm:p-5 rounded-3xl shadow-sm hover:shadow-md transition duration-200">
                    <div class="flex justify-between items-center mb-2 sm:mb-3">
                        <div class="w-10 h-10 sm:w-11 sm:h-11 bg-amber-50 text-amber-600 rounded-2xl flex items-center justify-center text-lg sm:text-xl shadow-inner border border-amber-100">
                            ⚡
                        </div>
                        <span class="text-[10px] sm:text-xs bg-amber-50 text-amber-600 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full font-semibold border border-amber-100">Active</span>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-bold text-slate-900">พร้อมลุย</h3>
                    <p class="text-slate-400 text-[10px] sm:text-xs mt-0.5 sm:mt-1 truncate">มิตรภาพสายสปอร์ต</p>
                </div>
            </div>

            <!-- Main Activity Section -->
            <div class="animate-fade-in-up delay-300 glass-card border border-slate-200/80 rounded-3xl p-6 shadow-sm space-y-6">
                
                <!-- Section Header & Filter Pills -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 pb-5">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                            <span>🎯</span> กิจกรรมนัดเล่นกีฬาแนะนำ
                        </h2>
                        <p class="text-xs text-slate-400 mt-0.5">เลือกแมตช์ที่สนใจแล้วกดเข้าร่วมได้ทันที</p>
                    </div>

                    <!-- Sport Type Filter Chips -->
                    <div class="flex items-center gap-2 overflow-x-auto custom-scrollbar pb-2 md:pb-0">
                        <button onclick="filterSport('all')" class="sport-chip active-chip px-4 py-2 rounded-2xl text-xs font-semibold whitespace-nowrap transition duration-200 bg-blue-600 text-white shadow-md shadow-blue-500/20" data-sport="all">
                            🌟 ทั้งหมด
                        </button>
                        <button onclick="filterSport('แบดมินตัน')" class="sport-chip px-4 py-2 rounded-2xl text-xs font-medium whitespace-nowrap transition duration-200 bg-white text-slate-600 border border-slate-200 hover:bg-slate-50" data-sport="แบดมินตัน">
                            🏸 แบดมินตัน
                        </button>
                        <button onclick="filterSport('ฟุตบอล')" class="sport-chip px-4 py-2 rounded-2xl text-xs font-medium whitespace-nowrap transition duration-200 bg-white text-slate-600 border border-slate-200 hover:bg-slate-50" data-sport="ฟุตบอล">
                            ⚽ ฟุตบอล
                        </button>
                        <button onclick="filterSport('บาสเกตบอล')" class="sport-chip px-4 py-2 rounded-2xl text-xs font-medium whitespace-nowrap transition duration-200 bg-white text-slate-600 border border-slate-200 hover:bg-slate-50" data-sport="บาสเกตบอล">
                            🏀 บาสเกตบอล
                        </button>
                        <button onclick="filterSport('วิ่ง')" class="sport-chip px-4 py-2 rounded-2xl text-xs font-medium whitespace-nowrap transition duration-200 bg-white text-slate-600 border border-slate-200 hover:bg-slate-50" data-sport="วิ่ง">
                            🏃 วิ่ง
                        </button>
                        <button onclick="filterSport('ว่ายน้ำ')" class="sport-chip px-4 py-2 rounded-2xl text-xs font-medium whitespace-nowrap transition duration-200 bg-white text-slate-600 border border-slate-200 hover:bg-slate-50" data-sport="ว่ายน้ำ">
                            🏊 ว่ายน้ำ
                        </button>
                    </div>
                </div>

                <!-- Match List Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5" id="match-cards-container">
                    <?php if (mysqli_num_rows($res_matches) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($res_matches)): 
                            $match_id   = $row['id'];
                            $is_owner   = ($row['user_id'] == $user_id);
                            $is_joined  = ($row['is_joined'] > 0);
                            $current_p  = (int)$row['current_players'];
                            $max_p      = (int)$row['max_players'];
                            $is_full    = ($current_p >= $max_p);
                            $available  = max(0, $max_p - $current_p);

                            // คำนวณเปอร์เซ็นต์ progress
                            $percent = ($max_p > 0) ? min(100, round(($current_p / $max_p) * 100)) : 0;

                            // ธีมไอคอน & สีประจำกีฬา
                            $sport_name = $row['sport_type'];
                            $icon = "🏋️";
                            $icon_bg = "from-blue-500 to-indigo-600";
                            $chip_badge = "bg-blue-50 text-blue-700 border-blue-100";

                            if (mb_strpos($sport_name, 'แบด') !== false) {
                                $icon = "🏸";
                                $icon_bg = "from-teal-500 to-emerald-600";
                                $chip_badge = "bg-teal-50 text-teal-700 border-teal-100";
                            } elseif (mb_strpos($sport_name, 'บอล') !== false || mb_strpos($sport_name, 'ฟุต') !== false) {
                                $icon = "⚽";
                                $icon_bg = "from-emerald-500 to-green-600";
                                $chip_badge = "bg-emerald-50 text-emerald-700 border-emerald-100";
                            } elseif (mb_strpos($sport_name, 'บาส') !== false) {
                                $icon = "🏀";
                                $icon_bg = "from-orange-500 to-amber-600";
                                $chip_badge = "bg-orange-50 text-orange-700 border-orange-100";
                            } elseif (mb_strpos($sport_name, 'วิ่ง') !== false) {
                                $icon = "🏃";
                                $icon_bg = "from-purple-500 to-indigo-600";
                                $chip_badge = "bg-purple-50 text-purple-700 border-purple-100";
                            } elseif (mb_strpos($sport_name, 'ว่าย') !== false) {
                                $icon = "🏊";
                                $icon_bg = "from-cyan-500 to-blue-600";
                                $chip_badge = "bg-cyan-50 text-cyan-700 border-cyan-100";
                            } elseif (mb_strpos($sport_name, 'เทนนิส') !== false) {
                                $icon = "🎾";
                                $icon_bg = "from-lime-500 to-green-600";
                                $chip_badge = "bg-lime-50 text-lime-700 border-lime-100";
                            }

                            // สมาชิกของแมตช์นี้สำหรับ Avatar Stack
                            $members = $members_by_match[$match_id] ?? [];
                        ?>
                            <div class="match-item hover-card-effect bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between space-y-4" data-sport-type="<?php echo htmlspecialchars($sport_name); ?>">
                                
                                <div>
                                    <!-- Card Header: Sport Badge & Status Tag -->
                                    <div class="flex items-center justify-between gap-2 mb-3">
                                        <span class="text-xs px-3 py-1 rounded-full font-semibold border border-solid <?php echo $chip_badge; ?>">
                                            <?php echo htmlspecialchars($sport_name); ?>
                                        </span>

                                        <!-- Hot / Status Badges -->
                                        <?php if ($available == 1 && !$is_full): ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] bg-rose-50 text-rose-600 font-semibold px-2.5 py-0.5 rounded-full border border-rose-200 animate-pulse">
                                                🔥 ขาดอีก 1 คนเท่านั้น!
                                            </span>
                                        <?php elseif ($is_full): ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] bg-slate-100 text-slate-500 font-semibold px-2.5 py-0.5 rounded-full border border-slate-200">
                                                🔴 ทีมเต็มแล้ว
                                            </span>
                                        <?php elseif ($is_owner): ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] bg-indigo-50 text-indigo-600 font-semibold px-2.5 py-0.5 rounded-full border border-indigo-200">
                                                👑 คุณเป็น Host
                                            </span>
                                        <?php elseif ($is_joined): ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] bg-emerald-50 text-emerald-600 font-semibold px-2.5 py-0.5 rounded-full border border-emerald-200">
                                                ✅ เข้าร่วมแล้ว
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] bg-emerald-50 text-emerald-600 font-semibold px-2.5 py-0.5 rounded-full border border-emerald-200">
                                                🟢 เปิดรับสมัคร
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Title & Icon -->
                                    <div class="flex items-start gap-3.5 mb-3">
                                        <div class="sport-icon-badge w-12 h-12 rounded-2xl bg-gradient-to-tr <?php echo $icon_bg; ?> text-white flex items-center justify-center font-bold text-2xl shadow-md shrink-0">
                                            <?php echo $icon; ?>
                                        </div>
                                        <div>
                                            <a href="match-detail.php?id=<?php echo $match_id; ?>" class="font-bold text-slate-900 text-base hover:text-blue-600 transition line-clamp-1">
                                                <?php echo htmlspecialchars($row['title']); ?>
                                            </a>
                                            <p class="text-xs text-slate-400 mt-0.5">
                                                โดย <a href="view-profile.php?id=<?php echo $row['user_id']; ?>" class="font-medium text-slate-600 hover:text-blue-600 hover:underline transition"><?php echo htmlspecialchars($row['fullname']); ?></a>
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Info Meta -->
                                    <div class="space-y-1.5 text-xs text-slate-600 bg-slate-50 p-3 rounded-2xl border border-slate-100">
                                        <p class="flex items-center gap-2 truncate">
                                            <span>📍</span> <strong class="text-slate-700">สถานที่:</strong> <?php echo htmlspecialchars($row['location']); ?>
                                        </p>
                                        <p class="flex items-center gap-2">
                                            <span>📅</span> <strong class="text-slate-700">เวลา:</strong> <?php echo htmlspecialchars($row['match_date']); ?> @ <?php echo substr($row['match_time'], 0, 5); ?> น.
                                        </p>
                                    </div>
                                </div>

                                <!-- Bottom Section: Progress Bar, Avatar Stack & Action -->
                                <div class="space-y-3 pt-2 border-t border-slate-100">
                                    
                                    <!-- Player Count Progress Bar -->
                                    <div>
                                        <div class="flex justify-between items-center text-xs mb-1.5">
                                            <span class="font-semibold text-slate-700">
                                                สมาชิกในทีม (<?php echo $current_p; ?>/<?php echo $max_p; ?> คน)
                                            </span>
                                            <span class="text-[11px] font-bold text-blue-600">
                                                <?php echo $percent; ?>%
                                            </span>
                                        </div>
                                        
                                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                            <?php 
                                                $bar_color = "bg-gradient-to-r from-blue-500 to-indigo-600";
                                                if ($is_full) {
                                                    $bar_color = "bg-slate-300";
                                                } elseif ($available == 1) {
                                                    $bar_color = "bg-gradient-to-r from-amber-500 to-rose-500";
                                                }
                                            ?>
                                            <div class="h-full <?php echo $bar_color; ?> transition-all duration-500 rounded-full" style="width: <?php echo $percent; ?>%;"></div>
                                        </div>
                                    </div>

                                    <!-- Avatar Stack & Action Buttons -->
                                    <div class="flex items-center justify-between gap-3 pt-1">
                                        
                                        <!-- Avatar Stack of Members (แสดงรูปโปรไฟล์ของแต่ละคน) -->
                                        <div class="flex items-center pl-2">
                                            <?php 
                                                $max_display = 3;
                                                $displayed_members = array_slice($members, 0, $max_display);
                                                $extra_count = count($members) - $max_display;
                                                $bg_colors = ['bg-blue-600', 'bg-indigo-600', 'bg-emerald-600', 'bg-purple-600', 'bg-rose-600'];

                                                foreach($displayed_members as $idx => $m_data):
                                                    $m_name = $m_data['fullname'];
                                                    $m_img  = $m_data['profile_img'];
                                                    $bg     = $bg_colors[$idx % count($bg_colors)];
                                            ?>
                                                <a href="view-profile.php?id=<?php echo $m_data['user_id']; ?>" class="hover-avatar-item w-8 h-8 rounded-full overflow-hidden <?php echo $bg; ?> text-white font-bold text-xs flex items-center justify-center border-2 border-white shadow-sm -ml-2.5 first:ml-0 hover:opacity-85 transition" title="<?php echo htmlspecialchars($m_name); ?> (คลิกเพื่อดูโปรไฟล์)">
                                                    <?php if (!empty($m_img) && file_exists($m_img)): ?>
                                                        <img src="<?php echo htmlspecialchars($m_img); ?>" class="w-full h-full object-cover">
                                                    <?php else: ?>
                                                        <?php echo mb_substr(htmlspecialchars($m_name), 0, 1, 'UTF-8'); ?>
                                                    <?php endif; ?>
                                                </a>
                                            <?php endforeach; ?>

                                            <?php if ($extra_count > 0): ?>
                                                <div class="hover-avatar-item w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center border-2 border-white shadow-sm -ml-2.5">
                                                    +<?php echo $extra_count; ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (empty($members)): ?>
                                                <span class="text-xs text-slate-400 font-light pl-1">ยังไม่มีคนเข้าร่วม</span>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Action Buttons -->
                                        <div class="flex items-center gap-2">
                                            <?php if ($is_owner): ?>
                                                <a href="match-detail.php?id=<?php echo $match_id; ?>" class="hover-btn bg-slate-100 hover:bg-slate-200 text-slate-700 px-3.5 py-2 rounded-xl text-xs font-semibold">
                                                    จัดการ
                                                </a>
                                                <button onclick="confirmDelete(<?php echo $match_id; ?>)" 
                                                        class="hover-btn bg-red-50 hover:bg-red-100 text-red-600 px-3 py-2 rounded-xl text-xs font-semibold border border-red-100">
                                                    🗑️ ลบ
                                                </button>
                                            <?php elseif ($is_joined): ?>
                                                <a href="match-detail.php?id=<?php echo $match_id; ?>" class="hover-btn bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-3.5 py-2 rounded-xl text-xs font-semibold shadow-md shadow-blue-500/20 flex items-center gap-1">
                                                    <i class="fa-regular fa-comments text-xs"></i> แชท
                                                </a>
                                                <a href="leave-match.php?id=<?php echo $match_id; ?>" 
                                                   onclick="return confirm('ต้องการยกเลิกการเข้าร่วมกิจกรรมนี้ใช่หรือไม่?');"
                                                   class="hover-btn bg-red-50 hover:bg-red-100 text-red-600 px-3 py-2 rounded-xl text-xs font-semibold border border-red-100">
                                                    ออก
                                                </a>
                                            <?php elseif ($is_full): ?>
                                                <button class="bg-slate-100 text-slate-400 px-4 py-2 rounded-xl text-xs font-semibold cursor-not-allowed border border-slate-200" disabled>
                                                    ทีมเต็ม
                                                </button>
                                            <?php else: ?>
                                                <a href="join-match.php?id=<?php echo $match_id; ?>" 
                                                   class="hover-btn bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2 rounded-xl text-xs font-semibold shadow-md shadow-blue-500/20">
                                                    🤝 เข้าร่วม
                                                </a>
                                            <?php endif; ?>
                                        </div>

                                    </div>

                                </div>

                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-span-full text-center py-12 bg-white rounded-3xl border border-slate-200/80 shadow-sm">
                            <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-3 shadow-inner border border-blue-100">
                                🏃‍♂️
                            </div>
                            <h3 class="text-base font-bold text-slate-800">ยังไม่มีการสร้างกิจกรรมในขณะนี้</h3>
                            <p class="text-slate-400 text-xs mt-1 mb-4">มาเปิดแมตช์แรกต้อนรับเพื่อนๆ กันเลย!</p>
                            <a href="create-match.php" class="inline-flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white text-xs font-semibold px-5 py-2.5 rounded-xl shadow-md">
                                + สร้างกิจกรรมนัดหมาย
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

        </main>

        <!-- Mobile Floating Navigation Bar (Premium Glassmorphic Dock) -->
        <div class="md:hidden fixed bottom-5 left-4 right-4 z-50">
            <nav class="bg-white/95 dark:bg-slate-900/90 backdrop-blur-xl border border-slate-200/80 dark:border-slate-800/80 rounded-[24px] flex justify-around items-center py-2.5 px-3 shadow-[0_10px_30px_rgba(0,0,0,0.08)]">
                <a href="dashboard.php" class="p-3 rounded-2xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 transition-all duration-200">
                    <i class="fa-solid fa-chart-simple text-lg"></i>
                </a>
                <a href="search-matches.php" class="p-3 rounded-2xl text-slate-400 dark:text-slate-500 hover:text-blue-600 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-all duration-200">
                    <i class="fa-solid fa-magnifying-glass text-lg"></i>
                </a>
                <a href="my-matches.php" class="p-3 rounded-2xl text-slate-400 dark:text-slate-500 hover:text-blue-600 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-all duration-200">
                    <i class="fa-regular fa-calendar-days text-lg"></i>
                </a>
                <a href="chat.php" class="p-3 rounded-2xl text-slate-400 dark:text-slate-500 hover:text-blue-600 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-all duration-200">
                    <i class="fa-regular fa-comments text-lg"></i>
                </a>
                <a href="friends.php" class="p-3 rounded-2xl text-slate-400 dark:text-slate-500 hover:text-blue-600 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-all duration-200">
                    <i class="fa-solid fa-user-group text-lg"></i>
                </a>
                <a href="profile.php" class="p-3 rounded-2xl text-slate-400 dark:text-slate-500 hover:text-blue-600 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-all duration-200">
                    <i class="fa-solid fa-user-gear text-lg"></i>
                </a>
            </nav>
        </div>

    </div>

    <script>
    function toggleNotifDropdown(e) {
        if (e) e.stopPropagation();
        const dropdown = document.getElementById('notifDropdown');
        if (dropdown) {
            dropdown.classList.toggle('hidden');
        }
    }

    document.addEventListener('click', function(e) {
        const dropdown = document.getElementById('notifDropdown');
        if (dropdown && !dropdown.classList.contains('hidden')) {
            if (!dropdown.contains(e.target) && !e.target.closest('.notif-btn')) {
                dropdown.classList.add('hidden');
            }
        }
    });

    // Filter Sports Category Client-side
    function filterSport(sportName) {
        const chips = document.querySelectorAll('.sport-chip');
        chips.forEach(chip => {
            if (chip.getAttribute('data-sport') === sportName) {
                chip.classList.add('bg-blue-600', 'text-white', 'shadow-md', 'shadow-blue-500/20');
                chip.classList.remove('bg-white', 'text-slate-600', 'border', 'border-slate-200');
            } else {
                chip.classList.remove('bg-blue-600', 'text-white', 'shadow-md', 'shadow-blue-500/20');
                chip.classList.add('bg-white', 'text-slate-600', 'border', 'border-slate-200');
            }
        });

        const cards = document.querySelectorAll('.match-item');
        cards.forEach(card => {
            const cardSport = card.getAttribute('data-sport-type') || '';
            if (sportName === 'all' || cardSport.includes(sportName)) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function showMobileQRModal() {
        const ipUrl = "http://172.17.4.241/fitbuddy/";
        const qrApi = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=${encodeURIComponent(ipUrl)}`;
        
        Swal.fire({
            title: '📱 สแกนเปิดบนโทรศัพท์มือถือ',
            html: `
                <div class="space-y-4 text-slate-700">
                    <p class="text-xs text-slate-500">1. ต่อโทรศัพท์มือถือเข้ากับ **Wi-Fi เดียวกับคอมพิวเตอร์**<br>2. เปิดกล้องมือถือแล้วสแกน QR Code ด้านล่างนี้ได้เลย</p>
                    <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 inline-block shadow-inner">
                        <img src="${qrApi}" alt="FitBuddy Mobile QR Code" class="w-48 h-48 mx-auto rounded-xl shadow-sm">
                    </div>
                    <div class="p-3 bg-blue-50 text-blue-800 rounded-xl text-xs font-mono border border-blue-100 select-all">
                        ${ipUrl}
                    </div>
                </div>
            `,
            showConfirmButton: true,
            confirmButtonText: 'ตกลง',
            confirmButtonColor: '#2563eb',
            customClass: { popup: 'rounded-3xl' }
        });
    }
    </script>
</body>
</html>