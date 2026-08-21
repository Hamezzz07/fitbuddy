<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once('connect.php');

// เช็กการเข้าสู่ระบบ
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id  = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];
$match_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ดึงข้อมูลรูปโปรไฟล์ผู้ใช้ปัจจุบัน (สำหรับ Sidebar)
$stmt_curr = mysqli_prepare($conn, "SELECT profile_img FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_curr, "i", $user_id);
mysqli_stmt_execute($stmt_curr);
$curr_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_curr));
$my_profile_img = $curr_user['profile_img'] ?? '';

// 1. ดึงรายละเอียดกิจกรรม + ข้อมูล Host
$sql_match = "SELECT matches.*, users.fullname AS host_name, users.phone AS host_phone, users.profile_img AS host_img 
              FROM matches 
              JOIN users ON matches.user_id = users.id 
              WHERE matches.id = ?";
$stmt_match = mysqli_prepare($conn, $sql_match);
mysqli_stmt_bind_param($stmt_match, "i", $match_id);
mysqli_stmt_execute($stmt_match);
$match = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_match));

if (!$match) {
    header("Location: dashboard.php");
    exit();
}

// 2. ระบบบันทึกข้อความแชท
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_chat'])) {
    $chat_msg = trim($_POST['chat_message']);
    
    // เช็คสิทธิ์ก่อนส่งแชท
    $check_perm = mysqli_query($conn, "SELECT status FROM match_members WHERE match_id = '$match_id' AND user_id = '$user_id' LIMIT 1");
    $perm_row = mysqli_fetch_assoc($check_perm);
    $can_chat = ($match['user_id'] == $user_id) || ($perm_row && $perm_row['status'] === 'approved');

    if (!empty($chat_msg) && $can_chat) {
        $stmt_send = mysqli_prepare($conn, "INSERT INTO match_chats (match_id, user_id, message) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt_send, "iis", $match_id, $user_id, $chat_msg);
        mysqli_stmt_execute($stmt_send);
        header("Location: match-detail.php?id=" . $match_id);
        exit();
    }
}

// 3. ดึงรายชื่อผู้ร่วมทีมทั้งหมด (เฉพาะ approved เท่านั้น)
$sql_members = "SELECT users.id AS member_user_id, users.fullname, users.phone, users.profile_img, match_members.joined_at 
                FROM match_members 
                JOIN users ON match_members.user_id = users.id 
                WHERE match_members.match_id = ? AND match_members.status = 'approved'
                ORDER BY match_members.joined_at ASC";
$stmt_members = mysqli_prepare($conn, $sql_members);
mysqli_stmt_bind_param($stmt_members, "i", $match_id);
mysqli_stmt_execute($stmt_members);
$res_members = mysqli_stmt_get_result($stmt_members);
$approved_count = mysqli_num_rows($res_members);

// เช็กสถานะการเป็นสมาชิกของตนเอง
$is_owner   = ($match['user_id'] == $user_id);
$check_join = mysqli_query($conn, "SELECT status FROM match_members WHERE match_id = '$match_id' AND user_id = '$user_id' LIMIT 1");
$join_row   = mysqli_fetch_assoc($check_join);
$is_joined  = ($join_row && $join_row['status'] === 'approved');
$is_pending = ($join_row && $join_row['status'] === 'pending');
$available  = max(0, (int)$match['max_players'] - $approved_count);
$is_room_full = ($approved_count >= (int)$match['max_players']);

// 3b. ดึงคำขอรอการอนุมัติ (เฉพาะ Host เห็น)
$res_pending = null;
$pending_count = 0;
if ($is_owner) {
    $sql_pending = "SELECT users.id AS req_user_id, users.fullname, users.profile_img, match_members.joined_at
                    FROM match_members
                    JOIN users ON match_members.user_id = users.id
                    WHERE match_members.match_id = ? AND match_members.status = 'pending'
                    ORDER BY match_members.joined_at ASC";
    $stmt_pending = mysqli_prepare($conn, $sql_pending);
    mysqli_stmt_bind_param($stmt_pending, "i", $match_id);
    mysqli_stmt_execute($stmt_pending);
    $res_pending   = mysqli_stmt_get_result($stmt_pending);
    $pending_count = mysqli_num_rows($res_pending);
}

// 4. ดึงข้อความแชทประจำแมตช์นี้ (เฉพาะ Host หรือสมาชิก Approved เท่านั้น)
$can_view_chat = ($is_owner || $is_joined);
$res_chats = null;
if ($can_view_chat) {
    $sql_chats = "SELECT mc.*, u.id AS chat_user_id, u.fullname, u.profile_img 
                  FROM match_chats mc 
                  JOIN users u ON mc.user_id = u.id 
                  WHERE mc.match_id = ? 
                  ORDER BY mc.created_at ASC";
    $stmt_chats = mysqli_prepare($conn, $sql_chats);
    mysqli_stmt_bind_param($stmt_chats, "i", $match_id);
    mysqli_stmt_execute($stmt_chats);
    $res_chats = mysqli_stmt_get_result($stmt_chats);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - รายละเอียดกิจกรรม & ห้องพูดคุย</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (file_exists('theme-script.php')) { require_once 'theme-script.php'; } ?>
    
    <!-- Leaflet.js Interactive Map CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        body { font-family: 'Kanit', sans-serif; }
        .glass-card {
            background: rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        .chat-box::-webkit-scrollbar {
            width: 5px;
        }
        .chat-box::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 relative overflow-x-hidden min-h-screen">

    <!-- Ambient Background Light Gradients -->
    <div class="fixed -top-24 -left-24 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="fixed top-1/3 -right-24 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="flex flex-col md:flex-row h-screen overflow-hidden relative z-10">
        
        <!-- Sidebar -->
        <aside class="w-64 bg-white/90 backdrop-blur-xl border-r border-slate-200/80 flex-col justify-between p-6 hidden md:flex shrink-0 shadow-sm">
            <div>
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-cyan-500 p-0.5 shadow-lg shadow-blue-500/25 flex items-center justify-center shrink-0">
                        <div class="w-full h-full bg-slate-900 rounded-[14px] overflow-hidden flex items-center justify-center">
                            <img src="images/logo.png" alt="FitBuddy Logo" class="w-full h-full object-cover" onerror="this.outerHTML='<span class=\'text-xl font-bold text-white\'>⚡</span>'">
                        </div>
                    </div>
                    <div>
                        <span class="text-xl font-extrabold text-slate-900 tracking-tight block">FitBuddy</span>
                        <span class="text-[10px] text-blue-600 font-bold uppercase tracking-wider bg-blue-50 px-2.5 py-0.5 rounded-full border border-blue-100">Community</span>
                    </div>
                </div>
                
                <nav class="space-y-1.5">
                    <a href="dashboard.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-chart-simple text-lg w-5 text-center opacity-85"></i> หน้าแรก (Dashboard)
                    </a>
                    <a href="search-matches.php" class="flex items-center gap-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-4 py-3 rounded-2xl font-medium shadow-md shadow-blue-500/20">
                        <i class="fa-solid fa-magnifying-glass text-lg w-5 text-center"></i> ค้นหาและเข้าร่วม
                    </a>
                    <a href="my-matches.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-regular fa-calendar-days text-lg w-5 text-center opacity-85"></i> ตารางนัดหมาย
                    </a>
                    <a href="chat.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-regular fa-comments text-lg w-5 text-center opacity-85"></i> แชทส่วนตัว
                    </a>
                    <a href="friends.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-user-group text-lg w-5 text-center opacity-85"></i> เพื่อนของฉัน
                    </a>
                    <a href="history.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-clock-rotate-left text-lg w-5 text-center opacity-85"></i> ประวัติการเล่น
                    </a>
                    <a href="profile.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-user-gear text-lg w-5 text-center opacity-85"></i> จัดการโปรไฟล์
                    </a>
                </nav>
            </div>

            <div class="border-t border-slate-200/80 pt-4 flex flex-col gap-3">
                <div class="flex items-center gap-3 bg-slate-50 p-3 rounded-2xl border border-slate-200/60">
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
                <a href="logout.php" class="text-center bg-red-50 hover:bg-red-100 text-red-600 py-2.5 rounded-xl text-xs font-semibold transition duration-200 border border-red-100 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 flex flex-col overflow-y-auto p-4 md:p-8 pb-24 md:pb-8 space-y-6">
            
            <div class="flex items-center justify-between">
                <a href="javascript:history.back()" class="inline-flex items-center gap-2 text-slate-600 hover:text-slate-900 font-semibold text-xs bg-white px-4 py-2.5 rounded-xl border border-slate-200/80 shadow-sm transition">
                    ← ย้อนกลับ
                </a>
                <span class="text-xs text-slate-400">รายละเอียดแมตช์กีฬา & ห้องพูดคุย</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- ฝั่งซ้าย: รายละเอียด + ห้องแชททีม -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- การ์ดรายละเอียดกิจกรรม -->
                    <div class="glass-card border border-slate-200/80 rounded-3xl p-6 shadow-sm space-y-5">
                        <div class="flex justify-between items-start gap-2 flex-wrap">
                            <span class="text-xs px-3.5 py-1.5 rounded-full font-semibold bg-blue-50 text-blue-700 border border-blue-100">
                                <?php echo htmlspecialchars($match['sport_type']); ?>
                            </span>
                            <?php if ($match['status'] === 'completed'): ?>
                                <span class="text-xs font-bold text-emerald-700 bg-emerald-100 px-3 py-1 rounded-full border border-emerald-200 flex items-center gap-1">
                                    🏆 สิ้นสุดกิจกรรมแล้ว
                                </span>
                            <?php else: ?>
                                <span class="text-xs font-bold text-slate-500 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">
                                    ว่างอีก <?php echo $available; ?>/<?php echo $match['max_players']; ?> คน
                                </span>
                            <?php endif; ?>
                        </div>

                        <h1 class="text-2xl font-bold text-slate-900 tracking-tight"><?php echo htmlspecialchars($match['title']); ?></h1>
                        
                        <div class="space-y-2 text-xs text-slate-600 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                            <p class="flex items-center gap-2">📍 <strong class="text-slate-800">สถานที่:</strong> <?php echo htmlspecialchars($match['location']); ?></p>
                            <p class="flex items-center gap-2">📅 <strong class="text-slate-800">วัน/เวลา:</strong> <?php echo htmlspecialchars($match['match_date']); ?> เวลา <?php echo substr($match['match_time'], 0, 5); ?> น.</p>
                            <p class="flex items-center gap-2">
                                👑 <strong class="text-slate-800">ผู้สร้างกิจกรรม:</strong> 
                                <a href="view-profile.php?id=<?php echo $match['user_id']; ?>" class="font-bold text-blue-600 hover:underline inline-flex items-center gap-1">
                                    <?php echo htmlspecialchars($match['host_name']); ?> 🔍
                                </a>
                            </p>
                        </div>

                        <!-- 🗺️ Map Pin Preview & GPS Navigation -->
                        <?php if (!empty($match['latitude']) && !empty($match['longitude'])): 
                            $lat = $match['latitude'];
                            $lng = $match['longitude'];
                            $gmaps_url = "https://www.google.com/maps/search/?api=1&query=" . $lat . "," . $lng;
                        ?>
                        <div class="space-y-3 p-4 bg-blue-50/60 rounded-2xl border border-blue-100">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                    <span>🗺️</span> หมุดพิกัดสนามแข่งขัน (Pinned Location)
                                </span>
                                <a href="<?php echo $gmaps_url; ?>" target="_blank" 
                                   class="inline-flex items-center gap-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold px-3 py-1.5 rounded-xl text-[11px] shadow-sm transition">
                                    🚀 นำทางด้วย Google Maps
                                </a>
                            </div>

                            <div id="detailMap" class="h-44 w-full rounded-xl border border-blue-200/80 shadow-sm z-10"></div>
                        </div>
                        <script>
                        document.addEventListener("DOMContentLoaded", function() {
                            const lat = <?php echo $lat; ?>;
                            const lng = <?php echo $lng; ?>;
                            const map = L.map('detailMap').setView([lat, lng], 15);
                            
                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                maxZoom: 19,
                                attribution: '© OpenStreetMap'
                            }).addTo(map);

                            L.marker([lat, lng]).addTo(map)
                                .bindPopup("<b><?php echo addslashes(htmlspecialchars($match['title'])); ?></b><br>📍 <?php echo addslashes(htmlspecialchars($match['location'])); ?>")
                                .openPopup();
                        });
                        </script>
                        <?php else: 
                            $gmaps_url = "https://www.google.com/maps/search/?api=1&query=" . urlencode($match['location']);
                        ?>
                        <div class="pt-1">
                            <a href="<?php echo $gmaps_url; ?>" target="_blank" 
                               class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-3 py-1.5 rounded-xl text-xs border border-slate-200 transition">
                                📍 ค้นหาสถานที่นี้บน Google Maps →
                            </a>
                        </div>
                        <?php endif; ?>

                        <!-- ปุ่มกดเข้าร่วม / ยกเลิกคำขอ / ออกจากห้อง / สิ้นสุดแมตช์ / ลบ -->
                        <div>
                            <?php 
                                $match_status = $match['status'] ?? 'open';
                                $is_completed = ($match_status === 'completed');
                            ?>

                            <?php if ($is_completed): ?>
                                <!-- 🏆 สถานะแมตช์สิ้นสุดแล้ว -->
                                <div class="space-y-3">
                                    <div class="w-full bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-2xl p-4 text-center space-y-1">
                                        <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-600 dark:text-emerald-400 text-lg mb-1 shadow-sm">
                                            🏆
                                        </div>
                                        <h4 class="font-bold text-emerald-800 dark:text-emerald-300 text-sm">กิจกรรมนี้สิ้นสุดลงแล้ว (Completed)</h4>
                                        <p class="text-xs text-emerald-600/80 dark:text-emerald-400/80">บันทึกเป็นประวัติการเล่นเรียบร้อย สมาชิกยังคงสามารถพูดคุยในห้องแชทได้</p>
                                    </div>

                                    <?php if ($is_owner): ?>
                                        <div class="flex gap-2">
                                            <a href="complete-match.php?id=<?php echo $match_id; ?>&action=reopen" onclick="return confirm('ต้องการเปิดรับสมัครกิจกรรมนี้ใหม่อีกครั้งใช่หรือไม่?');" class="flex-1 text-center bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold py-2.5 rounded-xl transition text-xs border border-slate-200">
                                                🔄 เปิดรับสมัครใหม่
                                            </a>
                                            <button onclick="confirmDelete(<?php echo $match_id; ?>)" class="bg-red-50 hover:bg-red-100 text-red-600 font-semibold px-4 py-2.5 rounded-xl transition text-xs border border-red-200 cursor-pointer">
                                                <i class="fa-solid fa-trash-can"></i> ลบ
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>

                            <?php elseif ($is_owner): ?>
                                <!-- 👑 Host Controls: สิ้นสุดแมตช์ & ลบกิจกรรม -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <button type="button" onclick="confirmEndMatch(<?php echo $match_id; ?>)" class="w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold py-3 px-4 rounded-2xl transition text-xs shadow-md shadow-emerald-500/20 cursor-pointer flex items-center justify-center gap-1.5">
                                        <span>🏁</span> สิ้นสุดกิจกรรม (จบแมตช์)
                                    </button>
                                    <button type="button" onclick="confirmDelete(<?php echo $match_id; ?>)" class="w-full bg-red-50 hover:bg-red-100 dark:bg-red-950/30 text-red-600 dark:text-red-400 font-semibold py-3 px-4 rounded-2xl transition text-xs border border-red-200 dark:border-red-900/50 cursor-pointer flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-trash-can"></i> ลบกิจกรรม
                                    </button>
                                </div>

                            <?php elseif ($is_joined): ?>
                                <button onclick="confirmLeaveMatch(<?php echo $match_id; ?>)" class="w-full bg-red-50 hover:bg-red-100 dark:bg-red-950/30 dark:hover:bg-red-900/40 text-red-600 dark:text-red-400 font-semibold py-3 rounded-2xl transition border border-red-200 dark:border-red-900/50 text-xs flex items-center justify-center gap-1.5 cursor-pointer">
                                    <i class="fa-solid fa-right-from-bracket"></i> ยกเลิกการเข้าร่วม / ออกจากห้อง
                                </button>
                            <?php elseif ($is_pending): ?>
                                <div class="space-y-2.5" id="pendingBoxArea">
                                    <div class="w-full bg-amber-50/90 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row items-center justify-between gap-3">
                                        <div class="flex items-center gap-2 text-amber-700 dark:text-amber-300 text-xs font-semibold">
                                            <svg class="animate-spin w-4 h-4 text-amber-600 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                            <span>⏳ คุณได้ส่งคำขอแล้ว (รอ Host อนุมัติ)</span>
                                        </div>
                                        <button onclick="confirmCancelRequest(<?php echo $match_id; ?>)" class="w-full sm:w-auto bg-red-500 hover:bg-red-600 text-white font-bold px-4 py-2 rounded-xl text-xs shadow-sm hover:scale-[1.02] transition flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                                            <i class="fa-solid fa-xmark"></i> กดยกเลิกคำขอ
                                        </button>
                                    </div>
                                    <p class="text-center text-[11px] text-slate-400 dark:text-slate-500">คุณสามารถกดยกเลิกคำขอได้ตลอดเวลา ก่อนที่เจ้าของห้องจะอนุมัติ</p>
                                </div>
                            <?php elseif ($is_room_full): ?>
                                <button class="w-full bg-slate-100 dark:bg-slate-800 text-slate-400 font-semibold py-3 rounded-2xl cursor-not-allowed border border-slate-200 dark:border-slate-700 text-xs flex items-center justify-center gap-1.5" disabled>
                                    <i class="fa-solid fa-lock"></i> ทีมเต็มแล้ว
                                </button>
                            <?php else: ?>
                                <div id="joinButtonArea">
                                    <button onclick="handleJoinMatchAjax(<?php echo $match_id; ?>, this)" class="w-full text-center bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold py-3.5 rounded-2xl transition shadow-md shadow-blue-500/20 text-xs cursor-pointer flex items-center justify-center gap-2">
                                        <span>📩</span> ส่งคำขอเข้าร่วมกิจกรรม
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 💬 โซนห้องพูดคุยประจำทีม -->
                    <div class="glass-card border border-slate-200/80 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                            <h3 class="font-bold text-slate-900 dark:text-slate-100 text-base flex items-center gap-2">
                                <span>💬</span> ห้องพูดคุยประจำแมตช์
                            </h3>
                            <?php if ($can_view_chat): ?>
                                <span class="text-[11px] text-slate-400">คลิกที่รูปหรือชื่อเพื่อดูโปรไฟล์เพื่อนได้</span>
                            <?php else: ?>
                                <span class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold flex items-center gap-1">
                                    <i class="fa-solid fa-lock"></i> ห้องแชทส่วนตัวเฉพาะทีม
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if ($can_view_chat): ?>
                            <!-- กล่องแสดงข้อความแชท (สำหรับ Host และ สมาชิก Approved) -->
                            <div class="chat-box max-h-80 overflow-y-auto space-y-3 pr-2 py-2" id="chatContainer">
                                <?php if ($res_chats && mysqli_num_rows($res_chats) > 0): ?>
                                    <?php while($chat = mysqli_fetch_assoc($res_chats)): 
                                        $is_me = ($chat['user_id'] == $user_id);
                                    ?>
                                        <div class="flex gap-3 items-start <?php echo $is_me ? 'flex-row-reverse' : ''; ?>">
                                            <a href="view-profile.php?id=<?php echo $chat['chat_user_id']; ?>" class="w-8 h-8 rounded-full overflow-hidden bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-xs flex items-center justify-center shrink-0 border border-white shadow-sm hover:opacity-80 transition" title="ดูโปรไฟล์">
                                                <?php if (!empty($chat['profile_img']) && file_exists($chat['profile_img'])): ?>
                                                    <img src="<?php echo htmlspecialchars($chat['profile_img']); ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <?php echo mb_substr(htmlspecialchars($chat['fullname']), 0, 1, 'UTF-8'); ?>
                                                <?php endif; ?>
                                            </a>

                                            <div class="max-w-[75%] space-y-1">
                                                <div class="flex items-center gap-2 <?php echo $is_me ? 'justify-end' : ''; ?>">
                                                    <a href="view-profile.php?id=<?php echo $chat['chat_user_id']; ?>" class="text-[10px] font-semibold text-slate-600 dark:text-slate-400 hover:text-blue-600 hover:underline">
                                                        <?php echo htmlspecialchars($chat['fullname']); ?>
                                                    </a>
                                                    <span class="text-[9px] text-slate-400 dark:text-slate-500"><?php echo date('H:i', strtotime($chat['created_at'])); ?></span>
                                                </div>
                                                <div class="p-3 rounded-2xl text-xs leading-relaxed <?php echo $is_me ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-tr-none shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100 rounded-tl-none border border-slate-200/60 dark:border-slate-700 shadow-sm'; ?>">
                                                    <?php echo nl2br(htmlspecialchars($chat['message'])); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <p class="text-center text-slate-400 text-xs py-8">ยังไม่มีบทสนทนา พิมพ์ทักทายสมาชิกคนอื่นได้เลย!</p>
                                <?php endif; ?>
                            </div>

                            <!-- ชิปข้อความด่วน & ฟอร์มส่งข้อความ -->
                            <div class="flex flex-wrap gap-1.5 pt-2">
                                <button type="button" onclick="insertQuickChat('👋 สวัสดีครับก๊วนนี้!')" class="bg-slate-100 dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-blue-900/30 hover:text-blue-600 text-slate-600 dark:text-slate-300 text-[11px] font-medium px-2.5 py-1 rounded-xl border border-slate-200/80 dark:border-slate-700 transition cursor-pointer">
                                    👋 สวัสดีครับ
                                </button>
                                <button type="button" onclick="insertQuickChat('⚽ วันนี้เจอกันสนามกี่โมงครับ?')" class="bg-slate-100 dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-blue-900/30 hover:text-blue-600 text-slate-600 dark:text-slate-300 text-[11px] font-medium px-2.5 py-1 rounded-xl border border-slate-200/80 dark:border-slate-700 transition cursor-pointer">
                                    ⏰ เจอกันกี่โมง?
                                </button>
                                <button type="button" onclick="insertQuickChat('🏸 พร้อมลุยแล้วครับ!')" class="bg-slate-100 dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-blue-900/30 hover:text-blue-600 text-slate-600 dark:text-slate-300 text-[11px] font-medium px-2.5 py-1 rounded-xl border border-slate-200/80 dark:border-slate-700 transition cursor-pointer">
                                    🔥 พร้อมลุย!
                                </button>
                                <button type="button" onclick="insertQuickChat('👍 โอเคครับผม')" class="bg-slate-100 dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-blue-900/30 hover:text-blue-600 text-slate-600 dark:text-slate-300 text-[11px] font-medium px-2.5 py-1 rounded-xl border border-slate-200/80 dark:border-slate-700 transition cursor-pointer">
                                    👍 รับทราบครับ
                                </button>
                            </div>

                            <form id="matchChatForm" onsubmit="sendMatchChat(event)" class="flex gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <input type="text" name="chat_message" id="chat_message_input" required autocomplete="off" placeholder="พิมพ์ข้อความทักทายสมาชิกในทีม..." class="flex-1 bg-slate-50 dark:bg-slate-900/80 border border-slate-200 dark:border-slate-800 rounded-2xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <button type="submit" id="btnSendMatchChat" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold px-5 py-2.5 rounded-2xl text-xs transition shadow-md shadow-blue-500/20 shrink-0 cursor-pointer flex items-center gap-1.5">
                                    <span>ส่ง</span> <i class="fa-solid fa-paper-plane text-[11px]"></i>
                                </button>
                            </form>
                        <?php else: ?>
                            <!-- 🔒 กล่องล็อกห้องแชทสำหรับผู้ที่ยังไม่ได้รับอนุมัติ -->
                            <div class="text-center py-10 px-4 bg-slate-50/70 dark:bg-slate-900/60 rounded-3xl border border-dashed border-slate-200 dark:border-slate-800 space-y-3">
                                <div class="w-14 h-14 bg-amber-100 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 rounded-2xl mx-auto flex items-center justify-center text-2xl shadow-inner border border-amber-200/60 dark:border-amber-900/50">
                                    🔒
                                </div>
                                <div class="space-y-1">
                                    <h4 class="font-bold text-slate-800 dark:text-slate-200 text-sm">ห้องแชทถูกจำกัดสิทธิ์</h4>
                                    <?php if ($is_pending): ?>
                                        <p class="text-xs text-amber-700 dark:text-amber-400 max-w-sm mx-auto leading-relaxed">
                                            ⏳ คำขอของคุณอยู่ระหว่างรอ <strong>Host อนุมัติ</strong><br>
                                            เมื่อได้รับการอนุมัติแล้ว จะสามารถอ่านและส่งข้อความในห้องแชทนี้ได้ทันทีครับ
                                        </p>
                                    <?php else: ?>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto leading-relaxed">
                                            ห้องแชทนี้สำหรับสมาชิกที่เข้าร่วมกิจกรรมแล้วเท่านั้น กรุณากดส่งคำขอเข้าร่วมเพื่อเข้าใช้งานห้องพูดคุย
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                    </div>


                </div>

                <!-- ฝั่งขวา: รายชื่อเพื่อนร่วมทีม -->
                <div class="lg:col-span-1 space-y-4">
                    
                    <div class="glass-card border border-slate-200/80 rounded-3xl p-6 shadow-sm space-y-4">
                        <h2 class="text-base font-bold text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                            <span>👥</span> สมาชิกในทีม (<?php echo $approved_count; ?>/<?php echo $match['max_players']; ?>)
                        </h2>

                        <div class="space-y-3" id="approvedMembersList">
                            <?php if ($approved_count > 0): ?>
                                <?php while($m = mysqli_fetch_assoc($res_members)): ?>
                                    <div class="flex items-center justify-between p-2.5 bg-slate-50/80 rounded-2xl border border-slate-100 hover:bg-slate-100/50 transition" id="member-row-<?php echo $m['member_user_id']; ?>">
                                        <div class="flex items-center gap-3">
                                            <a href="view-profile.php?id=<?php echo $m['member_user_id']; ?>" class="w-10 h-10 rounded-full overflow-hidden bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-xs flex items-center justify-center shrink-0 border-2 border-white shadow-sm hover:opacity-80 transition" title="คลิกเพื่อดูโปรไฟล์">
                                                <?php if (!empty($m['profile_img']) && file_exists($m['profile_img'])): ?>
                                                    <img src="<?php echo htmlspecialchars($m['profile_img']); ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <?php echo mb_substr(htmlspecialchars($m['fullname']), 0, 1, 'UTF-8'); ?>
                                                <?php endif; ?>
                                            </a>

                                            <div>
                                                <h4 class="font-bold text-slate-800 text-xs sm:text-sm">
                                                    <a href="view-profile.php?id=<?php echo $m['member_user_id']; ?>" class="hover:text-blue-600 transition flex items-center gap-1">
                                                        <?php echo htmlspecialchars($m['fullname']); ?>
                                                    </a>
                                                </h4>
                                                <p class="text-[11px] text-slate-400">
                                                    เข้าร่วมเมื่อ <?php echo date('d/m H:i', strtotime($m['joined_at'])); ?>
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 shrink-0">
                                            <?php if(!empty($m['phone']) && ($is_joined || $is_owner)): ?>
                                                <a href="tel:<?php echo htmlspecialchars($m['phone']); ?>" class="text-[11px] bg-emerald-50 text-emerald-600 px-2.5 py-1 rounded-xl font-semibold hover:bg-emerald-100 transition border border-emerald-100">
                                                    📞 โทร
                                                </a>
                                            <?php endif; ?>

                                            <?php if ($is_owner && $m['member_user_id'] != $user_id): ?>
                                                <button onclick="confirmKick(<?php echo $match_id; ?>, <?php echo $m['member_user_id']; ?>,'<?php echo addslashes(htmlspecialchars($m['fullname'])); ?>')" class="text-[11px] bg-red-50 text-red-600 px-2.5 py-1 rounded-xl font-semibold hover:bg-red-100 transition border border-red-100 cursor-pointer">
                                                    🗑️ เตะออก
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($is_owner && $pending_count > 0): ?>
                    <!-- 🔔 Host: คำขอรอการอนุมัติ -->
                    <div class="border border-amber-200 bg-amber-50/60 rounded-3xl p-5 shadow-sm space-y-3" id="pendingPanel">
                        <h3 class="text-sm font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-200 pb-2.5">
                            <span class="relative flex h-3 w-3">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-500"></span>
                            </span>
                            คำขอเข้าร่วม รอการอนุมัติ
                            <span class="ml-auto bg-amber-500 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full" id="pendingCountBadge">
                                <?php echo $pending_count; ?> รายการ
                            </span>
                        </h3>
                        <div class="space-y-2.5" id="pendingListContainer">
                            <?php while($p = mysqli_fetch_assoc($res_pending)): ?>
                                <div class="flex items-center justify-between gap-2 p-3 bg-white rounded-2xl border border-amber-100 shadow-sm" id="pending-card-<?php echo $p['req_user_id']; ?>">
                                    <div class="flex items-center gap-2.5 overflow-hidden">
                                        <a href="view-profile.php?id=<?php echo $p['req_user_id']; ?>" class="w-9 h-9 rounded-full overflow-hidden bg-gradient-to-tr from-amber-400 to-orange-500 text-white font-bold text-xs flex items-center justify-center shrink-0 border-2 border-white shadow-sm hover:opacity-80 transition">
                                            <?php if (!empty($p['profile_img']) && file_exists($p['profile_img'])): ?>
                                                <img src="<?php echo htmlspecialchars($p['profile_img']); ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <?php echo mb_substr(htmlspecialchars($p['fullname']), 0, 1, 'UTF-8'); ?>
                                            <?php endif; ?>
                                        </a>
                                        <div class="overflow-hidden">
                                            <p class="font-bold text-slate-800 text-xs truncate"><?php echo htmlspecialchars($p['fullname']); ?></p>
                                            <p class="text-[10px] text-slate-400">ส่งคำขอ <?php echo date('d/m H:i', strtotime($p['joined_at'])); ?> น.</p>
                                        </div>
                                    </div>
                                    <div class="flex gap-1.5 shrink-0">
                                        <?php if ($is_room_full): ?>
                                            <!-- ถ้าห้องเต็มแล้ว แสดงปุ่มสีเทาและแจ้งเตือน -->
                                            <button type="button" 
                                                    onclick="Swal.fire({icon: 'warning', title: 'ห้องเต็มแล้ว!', text: 'สมาชิกในทีมครบตามจำนวนที่กำหนดแล้ว ไม่สามารถอนุมัติเพิ่มได้', confirmButtonColor: '#ef4444', customClass: { popup: 'rounded-3xl' }})" 
                                                    class="bg-slate-200 text-slate-500 text-[11px] font-bold px-2.5 py-1.5 rounded-xl border border-slate-300 cursor-not-allowed">
                                                🔒 ทีมเต็ม
                                            </button>
                                        <?php else: ?>
                                            <button type="button" 
                                                    onclick="confirmApprove(<?php echo $match_id; ?>, <?php echo $p['req_user_id']; ?>, '<?php echo addslashes(htmlspecialchars($p['fullname'])); ?>')" 
                                                    class="flex items-center gap-1 bg-emerald-500 hover:bg-emerald-600 text-white text-[11px] font-bold px-3 py-1.5 rounded-xl shadow-sm hover:scale-[1.03] transition cursor-pointer">
                                                ✅ อนุมัติ
                                            </button>
                                        <?php endif; ?>

                                        <button type="button" 
                                                onclick="confirmReject(<?php echo $match_id; ?>, <?php echo $p['req_user_id']; ?>, '<?php echo addslashes(htmlspecialchars($p['fullname'])); ?>')" 
                                                class="flex items-center gap-1 bg-red-50 hover:bg-red-100 text-red-600 text-[11px] font-semibold px-2.5 py-1.5 rounded-xl border border-red-200 hover:scale-[1.03] transition cursor-pointer">
                                            ❌ ปฏิเสธ
                                        </button>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>

            </div>
        </main>

        <!-- Mobile Nav -->
        <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white/95 backdrop-blur-md border-t border-slate-200 flex justify-around py-3 px-2 z-50 shadow-lg">
            <a href="dashboard.php" class="flex flex-col items-center text-slate-500 hover:text-blue-600 text-xs">
                <i class="fa-solid fa-chart-simple text-lg mb-1"></i> หน้าแรก
            </a>
            <a href="search-matches.php" class="flex flex-col items-center text-blue-600 font-semibold text-xs">
                <i class="fa-solid fa-magnifying-glass text-lg mb-1"></i> ค้นหา
            </a>
            <a href="my-matches.php" class="flex flex-col items-center text-slate-500 hover:text-blue-600 text-xs">
                <i class="fa-regular fa-calendar-days text-lg mb-1"></i> ตารางนัด
            </a>
            <a href="chat.php" class="flex flex-col items-center text-slate-500 hover:text-blue-600 text-xs">
                <i class="fa-regular fa-comments text-lg mb-1"></i> แชท
            </a>
            <a href="profile.php" class="flex flex-col items-center text-slate-500 hover:text-blue-600 text-xs">
                <i class="fa-solid fa-user-gear text-lg mb-1"></i> โปรไฟล์
            </a>
        </nav>
    </div>

    <script>
    // ==========================================
    // 💬 Real-time Smooth Match Chat (AJAX)
    // ==========================================
    const matchId = <?php echo (int)$match_id; ?>;
    const currentUserId = <?php echo (int)$user_id; ?>;
    let isFirstLoad = true;
    let lastChatCount = <?php echo (int)mysqli_num_rows($res_chats); ?>;

    const chatBox = document.getElementById('chatContainer');
    if (chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    function insertQuickChat(msg) {
        const input = document.getElementById('chat_message_input');
        if (input) {
            input.value = msg;
            input.focus();
        }
    }

    function fetchMatchChats() {
        if (!matchId) return;

        fetch(`get-match-chat-ajax.php?action=fetch&match_id=${matchId}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success' && data.chats) {
                    renderMatchChats(data.chats);
                }
            })
            .catch(err => console.error("Error fetching match chats:", err));
    }

    function renderMatchChats(chats) {
        const container = document.getElementById('chatContainer');
        if (!container) return;

        if (chats.length === 0) {
            container.innerHTML = `<p class="text-center text-slate-400 text-xs py-8">ยังไม่มีบทสนทนา พิมพ์ทักทายสมาชิกคนอื่นได้เลย!</p>`;
            return;
        }

        let html = '';
        chats.forEach(chat => {
            const isMe = chat.is_me;
            const avatarHtml = chat.profile_img 
                ? `<img src="${chat.profile_img}" class="w-full h-full object-cover">`
                : `${chat.initial}`;

            const bubbleBg = isMe 
                ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-tr-none shadow-sm'
                : 'bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 rounded-tl-none border border-slate-200/80 dark:border-slate-700 shadow-sm';

            html += `
                <div class="flex gap-3 items-start ${isMe ? 'flex-row-reverse' : ''}">
                    <a href="view-profile.php?id=${chat.chat_user_id}" class="w-8 h-8 rounded-full overflow-hidden bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-xs flex items-center justify-center shrink-0 border border-white shadow-sm hover:opacity-80 transition" title="ดูโปรไฟล์">
                        ${avatarHtml}
                    </a>
                    <div class="max-w-[75%] space-y-1">
                        <div class="flex items-center gap-2 ${isMe ? 'justify-end' : ''}">
                            <a href="view-profile.php?id=${chat.chat_user_id}" class="text-[10px] font-semibold text-slate-600 dark:text-slate-400 hover:text-blue-600 hover:underline">
                                ${chat.fullname}
                            </a>
                            <span class="text-[9px] text-slate-400 dark:text-slate-500">${chat.time}</span>
                        </div>
                        <div class="p-3 rounded-2xl text-xs leading-relaxed ${bubbleBg}">
                            ${chat.message.replace(/\n/g, '<br>')}
                        </div>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;

        // Auto-scroll when new messages arrive
        if (chats.length > lastChatCount || isFirstLoad) {
            container.scrollTo({ top: container.scrollHeight, behavior: isFirstLoad ? 'auto' : 'smooth' });
            lastChatCount = chats.length;
            isFirstLoad = false;
        }
    }

    function sendMatchChat(e) {
        e.preventDefault();
        const input = document.getElementById('chat_message_input');
        const btn = document.getElementById('btnSendMatchChat');
        if (!input) return;

        const message = input.value.trim();
        if (!message) return;

        const formData = new FormData();
        formData.append('message', message);

        input.value = '';
        input.focus();

        fetch(`get-match-chat-ajax.php?action=send&match_id=${matchId}`, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                fetchMatchChats();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถส่งข้อความได้',
                    text: data.message || 'เกิดข้อผิดพลาด',
                    customClass: { popup: 'rounded-3xl' }
                });
            }
        })
        .catch(err => {
            console.error("Error sending match chat:", err);
        });
    }

    const canViewChat = <?php echo $can_view_chat ? 'true' : 'false'; ?>;
    if (canViewChat) {
        // Auto-poll messages every 2 seconds smoothly
        setInterval(fetchMatchChats, 2000);
    }

    // Modal ยืนยันสิ้นสุดกิจกรรม (End Match / Complete Match)
    function confirmEndMatch(matchId) {
        Swal.fire({
            title: 'สิ้นสุดกิจกรรม (จบแมตช์)?',
            text: 'ต้องการสิ้นสุดกิจกรรมนี้ใช่หรือไม่? กิจกรรมจะถูกบันทึกเป็นประวัติการเล่นเรียบร้อยแล้ว และปิดรับสมัครสมาชิกเพิ่ม',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: '🏁 ยืนยันจบแมตช์',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-3xl' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `complete-match.php?id=${matchId}&action=complete`;
            }
        });
    }

    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 1800,
        timerProgressBar: true
    });

    // 📩 AJAX กดขอเข้าร่วมกิจกรรม
    function handleJoinMatchAjax(matchId, btn) {
        btn.disabled = true;
        btn.innerHTML = `<span>⏳</span> กำลังส่งคำขอ...`;

        fetch(`join-match.php?id=${matchId}&ajax=1`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const joinArea = document.getElementById('joinButtonArea');
                    if (joinArea) {
                        joinArea.innerHTML = `
                            <div class="w-full bg-amber-50/90 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row items-center justify-between gap-3 animate-fade-in-up">
                                <div class="flex items-center gap-2 text-amber-700 dark:text-amber-300 text-xs font-semibold">
                                    <svg class="animate-spin w-4 h-4 text-amber-600 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                    <span>⏳ คุณได้ส่งคำขอแล้ว (รอ Host อนุมัติ)</span>
                                </div>
                                <button onclick="confirmCancelRequest(${matchId})" class="w-full sm:w-auto bg-red-500 hover:bg-red-600 text-white font-bold px-4 py-2 rounded-xl text-xs shadow-sm hover:scale-[1.02] transition flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                                    <i class="fa-solid fa-xmark"></i> กดยกเลิกคำขอ
                                </button>
                            </div>
                            <p class="text-center text-[11px] text-slate-400 dark:text-slate-500 mt-2">คุณสามารถกดยกเลิกคำขอได้ตลอดเวลา ก่อนที่เจ้าของห้องจะอนุมัติ</p>
                        `;
                    }
                    Toast.fire({
                        icon: 'success',
                        title: 'ส่งคำขอเข้าร่วมเรียบร้อยแล้ว'
                    });
                }
            })
            .catch(err => {
                console.error(err);
                btn.disabled = false;
                btn.innerHTML = `<span>📩</span> ส่งคำขอเข้าร่วมกิจกรรม`;
            });
    }

    // Modal ยืนยันสิ้นสุดกิจกรรม (End Match / Complete Match)
    function confirmEndMatch(matchId) {
        Swal.fire({
            title: 'สิ้นสุดกิจกรรม (จบแมตช์)?',
            text: 'ต้องการสิ้นสุดกิจกรรมนี้ใช่หรือไม่? กิจกรรมจะถูกบันทึกเป็นประวัติการเล่นเรียบร้อยแล้ว และปิดรับสมัครสมาชิกเพิ่ม',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: '🏁 ยืนยันจบแมตช์',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-3xl' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `complete-match.php?id=${matchId}&action=complete`;
            }
        });
    }

    // Modal ยืนยันยกเลิกคำขอเข้าร่วม (Pending Request) - AJAX Flow
    function confirmCancelRequest(matchId) {
        Swal.fire({
            title: 'ยกเลิกคำขอเข้าร่วม?',
            text: 'คุณต้องการยกเลิกคำขอเข้าร่วมห้องกิจกรรมนี้ใช่หรือไม่?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'ใช่, ขอยกเลิก',
            cancelButtonText: 'ปิดหน้าต่าง',
            customClass: { popup: 'rounded-3xl' }
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`leave-match.php?id=${matchId}&ajax=1`)
                    .then(res => res.json())
                    .then(data => {
                        const pendingArea = document.getElementById('pendingBoxArea') || document.getElementById('joinButtonArea');
                        if (pendingArea) {
                            pendingArea.innerHTML = `
                                <div id="joinButtonArea">
                                    <button onclick="handleJoinMatchAjax(${matchId}, this)" class="w-full text-center bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold py-3.5 rounded-2xl transition shadow-md shadow-blue-500/20 text-xs cursor-pointer flex items-center justify-center gap-2">
                                        <span>📩</span> ส่งคำขอเข้าร่วมกิจกรรม
                                    </button>
                                </div>
                            `;
                        }
                        Toast.fire({
                            icon: 'info',
                            title: 'ยกเลิกคำขอเข้าร่วมแล้ว'
                        });
                    })
                    .catch(() => {
                        window.location.reload();
                    });
            }
        });
    }

    // Modal ยืนยันออกจากห้องกิจกรรม (Approved Member Leave)
    function confirmLeaveMatch(matchId) {
        Swal.fire({
            title: 'ออกจากกิจกรรมนี้?',
            text: 'คุณต้องการยกเลิกการเข้าร่วมและออกจากห้องกิจกรรมนี้ใช่หรือไม่?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'ใช่, ออกจากห้อง',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-3xl' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `leave-match.php?id=${matchId}`;
            }
        });
    }

    // Modal ยืนยันอนุมัติ - AJAX Smooth Flow
    function confirmApprove(matchId, userId, userName) {
        Swal.fire({
            title: 'ยืนยันการอนุมัติ?',
            text: `ต้องการอนุมัติให้ ${userName} เข้าร่วมกิจกรรมนี้ใช่หรือไม่?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'ใช่, อนุมัติเลย',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-3xl' }
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`approve-member.php?action=approve&match_id=${matchId}&user_id=${userId}&ajax=1`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            const card = document.getElementById(`pending-card-${userId}`);
                            if (card) {
                                card.remove();
                            }
                            // ลด badge count
                            const badge = document.getElementById('pendingCountBadge');
                            if (badge) {
                                const container = document.getElementById('pendingListContainer');
                                const remaining = container ? container.children.length : 0;
                                if (remaining === 0) {
                                    const panel = document.getElementById('pendingPanel');
                                    if (panel) panel.remove();
                                } else {
                                    badge.innerText = `${remaining} รายการ`;
                                }
                            }
                            Toast.fire({
                                icon: 'success',
                                title: `อนุมัติ ${userName} เรียบร้อยแล้ว!`
                            });
                            setTimeout(() => { window.location.reload(); }, 900);
                        } else {
                            Swal.fire({
                                icon: 'warning',
                                title: 'ไม่สามารถอนุมัติได้',
                                text: data.message || 'ทีมเต็มแล้ว',
                                customClass: { popup: 'rounded-3xl' }
                            });
                        }
                    })
                    .catch(() => {
                        window.location.reload();
                    });
            }
        });
    }

    // Modal ยืนยันปฏิเสธ - AJAX Smooth Flow
    function confirmReject(matchId, userId, userName) {
        Swal.fire({
            title: 'ปฏิเสธคำขอ?',
            text: `ต้องการปฏิเสธคำขอของ ${userName} ใช่หรือไม่?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'ใช่, ปฏิเสธ',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-3xl' }
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`approve-member.php?action=reject&match_id=${matchId}&user_id=${userId}&ajax=1`)
                    .then(res => res.json())
                    .then(data => {
                        const card = document.getElementById(`pending-card-${userId}`);
                        if (card) {
                            card.remove();
                        }
                        const badge = document.getElementById('pendingCountBadge');
                        if (badge) {
                            const container = document.getElementById('pendingListContainer');
                            const remaining = container ? container.children.length : 0;
                            if (remaining === 0) {
                                const panel = document.getElementById('pendingPanel');
                                if (panel) panel.remove();
                            } else {
                                badge.innerText = `${remaining} รายการ`;
                            }
                        }
                        Toast.fire({
                            icon: 'info',
                            title: `ปฏิเสธคำขอของ ${userName} แล้ว`
                        });
                    })
                    .catch(() => {
                        window.location.reload();
                    });
            }
        });
    }

    // Modal ยืนยันเตะออก - AJAX Smooth Flow
    function confirmKick(matchId, memberId, memberName) {
        Swal.fire({
            title: 'เตะผู้เล่นออกจากกิจกรรม?',
            text: `คุณแน่ใจหรือไม่ที่จะเตะ ${memberName} ออกจากทีม?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'ยืนยันเตะออก',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-3xl' }
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`kick-member.php?match_id=${matchId}&user_id=${memberId}&ajax=1`)
                    .then(res => res.json())
                    .then(data => {
                        const row = document.getElementById(`member-row-${memberId}`);
                        if (row) {
                            row.remove();
                        }
                        Toast.fire({
                            icon: 'success',
                            title: `เตะ ${memberName} ออกจากทีมเรียบร้อย`
                        });
                    })
                    .catch(() => {
                        window.location.reload();
                    });
            }
        });
    }

    // Modal ยืนยันลบกิจกรรม
    function confirmDelete(matchId) {
        Swal.fire({
            title: 'ยืนยันการลบกิจกรรม?',
            text: "กิจกรรมนี้จะถูกลบออกจากระบบและไม่สามารถกู้คืนได้!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'ใช่, ลบเลย!',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-3xl' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'delete-match.php?id=' + matchId;
            }
        });
    }
    </script>

    <!-- Toast / Alerts ดักจับสถานะจาก URL -->
    <?php if (isset($_GET['error']) && $_GET['error'] === 'full'): ?>
    <script>
        Swal.fire({
            icon: 'warning',
            title: 'ไม่สามารถอนุมัติได้!',
            text: 'สมาชิกในทีมครบตามจำนวนที่กำหนดแล้ว (ห้องเต็ม)',
            confirmButtonText: 'รับทราบ',
            confirmButtonColor: '#ef4444',
            customClass: { popup: 'rounded-3xl' }
        });
    </script>
    <?php elseif (isset($_GET['approval']) && $_GET['approval'] === 'done'): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'สำเร็จ!',
            text: 'ดำเนินการกับคำขอเรียบร้อยแล้ว',
            timer: 1800,
            showConfirmButton: false,
            customClass: { popup: 'rounded-3xl' }
        });
    </script>
    <?php endif; ?>

</body>
</html>