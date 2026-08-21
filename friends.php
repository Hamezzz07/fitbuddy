<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id  = (int)$_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// ดึงรูปโปรไฟล์ของฉัน และเช็ก Onboarding
$stmt_me = mysqli_prepare($conn, "SELECT profile_img, favorite_sport, location FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_me, "i", $user_id);
mysqli_stmt_execute($stmt_me);
$me_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_me));
$my_profile_img = $me_row['profile_img'] ?? '';

// เช็กว่าทำ onboarding หรือยัง
if (empty($me_row['favorite_sport']) || empty($me_row['location'])) {
    header("Location: onboarding.php");
    exit();
}

// 1. ดึงรายชื่อเพื่อนที่ยอมรับแล้ว (Status = 'accepted')
$sql_friends = "SELECT u.id, u.fullname, u.profile_img, u.favorite_sport, u.skill_level,
               (SELECT COUNT(*) FROM match_members WHERE user_id = u.id) AS total_activity
                FROM friends f
                JOIN users u ON (CASE WHEN f.user_id = ? THEN f.friend_id ELSE f.user_id END = u.id)
                WHERE (f.user_id = ? OR f.friend_id = ?) AND f.status = 'accepted'
                ORDER BY f.created_at DESC";
$stmt_f = mysqli_prepare($conn, $sql_friends);
mysqli_stmt_bind_param($stmt_f, "iii", $user_id, $user_id, $user_id);
mysqli_stmt_execute($stmt_f);
$res_friends = mysqli_stmt_get_result($stmt_f);

// 2. ดึงคำขอเป็นเพื่อนที่ส่งมาหาฉัน (Status = 'pending' & friend_id = me)
$sql_reqs = "SELECT u.id, u.fullname, u.profile_img, u.favorite_sport, f.created_at AS req_time,
             (SELECT COUNT(*) FROM match_members WHERE user_id = u.id) AS total_activity
             FROM friends f
             JOIN users u ON f.user_id = u.id
             WHERE f.friend_id = ? AND f.status = 'pending'
             ORDER BY f.created_at DESC";
$stmt_r = mysqli_prepare($conn, $sql_reqs);
mysqli_stmt_bind_param($stmt_r, "i", $user_id);
mysqli_stmt_execute($stmt_r);
$res_reqs = mysqli_stmt_get_result($stmt_r);
$req_count = mysqli_num_rows($res_reqs);

// 3. ค้นหาเพื่อนใหม่ (Search Members)
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$res_search = null;

if (!empty($search_query)) {
    $search_param = "%{$search_query}%";
    $sql_s = "SELECT u.id, u.fullname, u.email, u.profile_img, u.favorite_sport,
              (SELECT COUNT(*) FROM match_members WHERE user_id = u.id) AS total_activity,
              (SELECT status FROM friends WHERE (user_id = ? AND friend_id = u.id) OR (user_id = u.id AND friend_id = ?) LIMIT 1) AS friend_status,
              (SELECT user_id FROM friends WHERE (user_id = ? AND friend_id = u.id) OR (user_id = u.id AND friend_id = ?) LIMIT 1) AS req_sender
              FROM users u
              WHERE u.id != ? AND (u.fullname LIKE ? OR u.email LIKE ? OR u.favorite_sport LIKE ?)
              ORDER BY total_activity DESC LIMIT 20";
    $stmt_s = mysqli_prepare($conn, $sql_s);
    mysqli_stmt_bind_param($stmt_s, "iiiiisss", $user_id, $user_id, $user_id, $user_id, $user_id, $search_param, $search_param, $search_param);
    mysqli_stmt_execute($stmt_s);
    $res_search = mysqli_stmt_get_result($stmt_s);
}

// 4. ดึงข้อมูลสมาชิกแนะนำ (กรองคนที่ส่งคำขอแล้ว หรือเป็นเพื่อนกันแล้วออกทั้งหมด)
$sql_rec = "SELECT u.id, u.fullname, u.profile_img, u.favorite_sport,
           (SELECT COUNT(*) FROM match_members WHERE user_id = u.id) AS total_activity
            FROM users u
            WHERE u.id != ? 
            AND u.id NOT IN (
                SELECT friend_id FROM friends WHERE user_id = ?
                UNION
                SELECT user_id FROM friends WHERE friend_id = ?
            )
            ORDER BY (CASE WHEN u.favorite_sport = (SELECT favorite_sport FROM users WHERE id = ?) THEN 1 ELSE 0 END) DESC, total_activity DESC
            LIMIT 6";
$stmt_rec = mysqli_prepare($conn, $sql_rec);
mysqli_stmt_bind_param($stmt_rec, "iiii", $user_id, $user_id, $user_id, $user_id);
mysqli_stmt_execute($stmt_rec);
$res_rec = mysqli_stmt_get_result($stmt_rec);
$rec_list = [];
while ($row = mysqli_fetch_assoc($res_rec)) {
    if (!empty($row['profile_img']) && !file_exists($row['profile_img'])) {
        $row['profile_img'] = '';
    }
    $rec_list[] = $row;
}
$recommendations_json = json_encode($rec_list);

// Helper ยศกีฬา
function getUserRankBadge($count) {
    if ($count >= 8) {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-extrabold bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 px-2.5 py-0.5 rounded-full shadow-sm border border-amber-300">🥇 Legend</span>';
    } elseif ($count >= 3) {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-bold bg-slate-100 text-slate-700 px-2.5 py-0.5 rounded-full border border-slate-200">🥈 Pro Player</span>';
    } else {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-semibold bg-amber-50 text-amber-700 px-2.5 py-0.5 rounded-full border border-amber-200">🥉 Rookie</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - ค้นหาเพื่อนใหม่ & รายชื่อเพื่อน</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (file_exists('theme-script.php')) { require_once 'theme-script.php'; } ?>
    <style>
        body { font-family: 'Kanit', sans-serif; }
        .glass-card {
            background: rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(22px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.55s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .delay-100 { animation-delay: 100ms; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 relative overflow-x-hidden min-h-screen pb-24 md:pb-0">

    <!-- Ambient Background Light Gradients -->
    <div class="fixed -top-24 -left-24 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="fixed top-1/3 -right-24 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="flex flex-col md:flex-row min-h-screen relative z-10">
        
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
                    <a href="dashboard.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-solid fa-chart-simple text-lg w-5 text-center opacity-85"></i> หน้าแรก (Dashboard)
                    </a>
                    <a href="search-matches.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-solid fa-magnifying-glass text-lg w-5 text-center opacity-85"></i> ค้นหาและเข้าร่วม
                    </a>
                    <a href="my-matches.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-regular fa-calendar-days text-lg w-5 text-center opacity-85"></i> ตารางนัดหมาย
                    </a>
                    <a href="chat.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-regular fa-comments text-lg w-5 text-center opacity-85"></i> แชทส่วนตัว
                    </a>
                    <a href="friends.php" class="flex items-center gap-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-4 py-3 rounded-2xl font-bold shadow-md shadow-blue-500/20">
                        <i class="fa-solid fa-user-group text-lg w-5 text-center"></i> เพื่อนของฉัน
                    </a>
                    <a href="history.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-solid fa-clock-rotate-left text-lg w-5 text-center opacity-85"></i> ประวัติการเล่น
                    </a>
                    <a href="profile.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition">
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
                <a href="logout.php" class="text-center bg-red-50 hover:bg-red-100 text-red-600 py-2.5 rounded-xl text-xs font-semibold border border-red-100 transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col overflow-y-auto p-4 md:p-8 pb-28 md:pb-8 space-y-6">
            
            <!-- Page Header -->
            <div class="animate-fade-in-up flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">🤝 ศูนย์รวมก๊วนกีฬา & ค้นหาเพื่อนใหม่</h1>
                    <p class="text-xs text-slate-400 mt-1">ค้นหาสมาชิกสายสปอร์ต แอดเพื่อนร่วมทีม และจัดการคำขอเป็นเพื่อน</p>
                </div>

                <div class="flex items-center gap-3 shrink-0 flex-wrap">
                    <button onclick="showFriendRecommendations()" class="hover-btn p-3 bg-gradient-to-tr from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-2xl shadow-md shadow-blue-500/25 transition flex items-center gap-1.5 text-xs font-semibold select-none transform hover:-translate-y-0.5 duration-200 cursor-pointer">
                        <span>💡</span> แนะนำเพื่อนใหม่
                    </button>
                    <?php if (function_exists('toggleTheme') || file_exists('theme-script.php')): ?>
                    <button onclick="toggleTheme()" class="hover-btn p-3 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-sm transition flex items-center gap-1.5 text-xs font-semibold shrink-0 cursor-pointer">
                        <span class="theme-toggle-icon text-base">🌙</span>
                        <span class="theme-toggle-text hidden sm:inline">โหมดมืด</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card Container -->
            <div class="animate-fade-in-up delay-100 glass-card border border-slate-200/80 rounded-3xl p-6 shadow-sm space-y-6">
                
                <!-- Tab Switcher -->
                <div class="flex border-b border-slate-200 gap-2 overflow-x-auto">
                    <button id="btn-friends" onclick="switchFriendTab('friends')" class="pb-3 px-4 text-blue-600 border-b-2 border-blue-600 font-bold text-sm transition shrink-0">
                        🤝 เพื่อนของฉัน (<?php echo mysqli_num_rows($res_friends); ?>)
                    </button>
                    <button id="btn-search" onclick="switchFriendTab('search')" class="pb-3 px-4 text-slate-400 font-medium text-sm hover:text-slate-600 transition shrink-0 flex items-center gap-1.5">
                        <span>🔍 ค้นหาเพื่อนใหม่</span>
                    </button>
                    <button id="btn-reqs" onclick="switchFriendTab('reqs')" class="pb-3 px-4 text-slate-400 font-medium text-sm hover:text-slate-600 transition shrink-0 flex items-center gap-2">
                        <span>📩 คำขอเป็นเพื่อน</span>
                        <?php if ($req_count > 0): ?>
                            <span class="bg-red-500 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full animate-pulse">
                                <?php echo $req_count; ?>
                            </span>
                        <?php endif; ?>
                    </button>
                </div>

                <!-- Tab 1: รายชื่อเพื่อนของฉัน -->
                <div id="tab-friends">
                    <?php if (mysqli_num_rows($res_friends) > 0): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <?php while($f = mysqli_fetch_assoc($res_friends)): ?>
                                <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm hover:shadow-md transition flex items-center justify-between gap-3" id="friend-card-<?php echo $f['id']; ?>">
                                    <div class="flex items-center gap-3 overflow-hidden">
                                        <a href="view-profile.php?id=<?php echo $f['id']; ?>" class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-sm flex items-center justify-center shrink-0 border-2 border-white shadow-sm overflow-hidden hover:opacity-80 transition">
                                            <?php if (!empty($f['profile_img']) && file_exists($f['profile_img'])): ?>
                                                <img src="<?php echo htmlspecialchars($f['profile_img']); ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <?php echo mb_substr(htmlspecialchars($f['fullname']), 0, 1, 'UTF-8'); ?>
                                            <?php endif; ?>
                                        </a>

                                        <div class="overflow-hidden">
                                            <a href="view-profile.php?id=<?php echo $f['id']; ?>" class="font-bold text-slate-900 text-xs sm:text-sm truncate block hover:text-blue-600 transition">
                                                <?php echo htmlspecialchars($f['fullname']); ?>
                                            </a>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <?php echo getUserRankBadge($f['total_activity']); ?>
                                                <span class="text-[10px] text-slate-400 truncate">⚽ <?php echo htmlspecialchars($f['favorite_sport'] ?? 'กีฬา'); ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex flex-col gap-1.5 shrink-0">
                                        <a href="chat.php?with=<?php echo $f['id']; ?>" class="text-[11px] font-bold bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-xl shadow-sm transition text-center flex items-center justify-center gap-1">
                                            💬 ทักแชท
                                        </a>
                                        <a href="view-profile.php?id=<?php echo $f['id']; ?>" class="text-[10px] text-slate-500 hover:text-blue-600 transition text-center underline">
                                            ดูโปรไฟล์
                                        </a>
                                        <button onclick="confirmUnfriend(<?php echo $f['id']; ?>, '<?php echo htmlspecialchars(addslashes($f['fullname']), ENT_QUOTES); ?>')" class="text-[10px] text-red-400 hover:text-red-600 transition text-center hover:underline cursor-pointer">
                                            🗑️ ลบเพื่อน
                                        </button>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12 space-y-3">
                            <span class="text-4xl block">🤝</span>
                            <h3 class="text-base font-bold text-slate-800">ยังไม่มีรายชื่อเพื่อน</h3>
                            <p class="text-xs text-slate-400 max-w-sm mx-auto">
                                แอดเพื่อนสมาชิกแนะนำ หรือกดค้นหาสมาชิกอื่น ๆ เพื่อพูดคุยและนัดเล่นกีฬาร่วมกัน
                            </p>
                            <div class="flex items-center justify-center gap-3 pt-2">
                                <button onclick="showFriendRecommendations()" class="inline-block bg-gradient-to-tr from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold text-xs px-5 py-2.5 rounded-2xl shadow-md shadow-blue-500/20 transition cursor-pointer">
                                    💡 ดูเพื่อนแนะนำใหม่
                                </button>
                                <button onclick="switchFriendTab('search')" class="inline-block bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs px-5 py-2.5 rounded-2xl border border-slate-200/60 transition cursor-pointer">
                                    🔍 ค้นหาด้วยตัวเอง
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Tab 2: ค้นหาเพื่อนใหม่ (Search Members) -->
                <div id="tab-search" class="hidden space-y-5">
                    
                    <form method="GET" action="friends.php" class="flex gap-2">
                        <input type="hidden" name="tab" value="search">
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 text-base pointer-events-none">
                                🔍
                            </span>
                            <input type="text" name="search" required value="<?php echo htmlspecialchars($search_query); ?>" 
                                   placeholder="พิมพ์ชื่อ นามสกุล อีเมล หรือกีฬาที่ชอบ..." 
                                   class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-slate-800 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                        </div>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-3 rounded-2xl text-xs shadow-md shadow-blue-500/20 transition shrink-0">
                            ค้นหา 🚀
                        </button>
                    </form>

                    <?php if (!empty($search_query)): ?>
                        <div>
                            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">
                                ผลการค้นหาสำหรับ "<?php echo htmlspecialchars($search_query); ?>" (<?php echo $res_search ? mysqli_num_rows($res_search) : 0; ?> รายการ)
                            </h3>

                            <?php if ($res_search && mysqli_num_rows($res_search) > 0): ?>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                    <?php while($s = mysqli_fetch_assoc($res_search)): 
                                        $s_id     = $s['id'];
                                        $f_status = $s['friend_status'];
                                        $sender   = $s['req_sender'];
                                    ?>
                                        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm hover:shadow-md transition flex items-center justify-between gap-3" id="search-card-<?php echo $s_id; ?>">
                                            <div class="flex items-center gap-3 overflow-hidden">
                                                <a href="view-profile.php?id=<?php echo $s_id; ?>" class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-sm flex items-center justify-center shrink-0 border-2 border-white shadow-sm overflow-hidden hover:opacity-80 transition">
                                                    <?php if (!empty($s['profile_img']) && file_exists($s['profile_img'])): ?>
                                                        <img src="<?php echo htmlspecialchars($s['profile_img']); ?>" class="w-full h-full object-cover">
                                                    <?php else: ?>
                                                        <?php echo mb_substr(htmlspecialchars($s['fullname']), 0, 1, 'UTF-8'); ?>
                                                    <?php endif; ?>
                                                </a>

                                                <div class="overflow-hidden">
                                                    <a href="view-profile.php?id=<?php echo $s_id; ?>" class="font-bold text-slate-900 text-xs sm:text-sm truncate block hover:text-blue-600 transition">
                                                        <?php echo htmlspecialchars($s['fullname']); ?>
                                                    </a>
                                                    <div class="flex items-center gap-1.5 mt-0.5">
                                                        <?php echo getUserRankBadge($s['total_activity']); ?>
                                                        <span class="text-[10px] text-slate-400 truncate">⚽ <?php echo htmlspecialchars($s['favorite_sport'] ?? 'กีฬา'); ?></span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="flex flex-col gap-1.5 shrink-0 text-right">
                                                <?php if ($f_status === 'accepted'): ?>
                                                    <span class="text-[11px] font-bold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-xl border border-emerald-100">
                                                        🤝 เป็นเพื่อนกัน
                                                    </span>
                                                <?php elseif ($f_status === 'pending' && $sender == $user_id): ?>
                                                    <span class="text-[11px] font-semibold text-amber-700 bg-amber-50 px-2.5 py-1 rounded-xl border border-amber-100">
                                                        ⏳ ส่งคำขอแล้ว
                                                    </span>
                                                <?php elseif ($f_status === 'pending' && $sender != $user_id): ?>
                                                    <button onclick="handleFriendAction('accept', <?php echo $s_id; ?>, this)" class="text-[11px] font-bold bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded-xl shadow-sm transition cursor-pointer">
                                                        ✔️ ยอมรับ
                                                    </button>
                                                <?php else: ?>
                                                    <button onclick="addFriendAjax(<?php echo $s_id; ?>, this)" class="text-[11px] font-bold bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-xl shadow-sm transition cursor-pointer">
                                                        ➕ แอดเพื่อน
                                                    </button>
                                                <?php endif; ?>
                                                <a href="view-profile.php?id=<?php echo $s_id; ?>" class="text-[10px] text-slate-400 hover:text-blue-600 transition underline">
                                                    ดูโปรไฟล์
                                                </a>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-slate-400 text-xs py-8 bg-slate-50 rounded-2xl border border-slate-100">
                                    ไม่พบสมาชิกที่ตรงกับคำค้นหา "<?php echo htmlspecialchars($search_query); ?>"
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-10 space-y-2 bg-slate-50/80 rounded-2xl border border-slate-100">
                            <span class="text-3xl block">🔍</span>
                            <p class="text-xs text-slate-500 font-medium">พิมพ์ชื่อสมาชิกหรือกีฬาที่สนใจในช่องค้นหาด้านบน เพื่อค้นหาเพื่อนใหม่ได้ทันที!</p>
                        </div>
                    <?php endif; ?>

                </div>

                <!-- Tab 3: คำขอเป็นเพื่อน -->
                <div id="tab-reqs" class="hidden">
                    <?php if ($req_count > 0): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" id="reqs-container">
                            <?php while($r = mysqli_fetch_assoc($res_reqs)): ?>
                                <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm flex items-center justify-between gap-3" id="req-card-<?php echo $r['id']; ?>">
                                    <div class="flex items-center gap-3 overflow-hidden">
                                        <a href="view-profile.php?id=<?php echo $r['id']; ?>" class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-sm flex items-center justify-center shrink-0 border-2 border-white shadow-sm overflow-hidden hover:opacity-80 transition">
                                            <?php if (!empty($r['profile_img']) && file_exists($r['profile_img'])): ?>
                                                <img src="<?php echo htmlspecialchars($r['profile_img']); ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <?php echo mb_substr(htmlspecialchars($r['fullname']), 0, 1, 'UTF-8'); ?>
                                            <?php endif; ?>
                                        </a>

                                        <div class="overflow-hidden">
                                            <a href="view-profile.php?id=<?php echo $r['id']; ?>" class="font-bold text-slate-900 text-xs sm:text-sm truncate block hover:text-blue-600 transition">
                                                <?php echo htmlspecialchars($r['fullname']); ?>
                                            </a>
                                            <span class="text-[10px] text-slate-400 block"><?php echo date('d/m H:i', strtotime($r['req_time'])); ?> น.</span>
                                        </div>
                                    </div>

                                    <div class="flex flex-col gap-1.5 shrink-0">
                                        <button onclick="handleFriendAction('accept', <?php echo $r['id']; ?>, this)" class="text-[11px] font-bold bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded-xl shadow-sm transition text-center cursor-pointer">
                                            ✔️ ยอมรับ
                                        </button>
                                        <button onclick="handleFriendAction('reject', <?php echo $r['id']; ?>, this)" class="text-[11px] text-slate-500 bg-slate-100 hover:bg-slate-200 px-3 py-1 rounded-xl transition text-center cursor-pointer">
                                            ปฏิเสธ
                                        </button>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12 space-y-2">
                            <span class="text-4xl block">📩</span>
                            <h3 class="text-base font-bold text-slate-800">ไม่มีคำขอเป็นเพื่อนใหม่</h3>
                            <p class="text-xs text-slate-400">เมื่อมีสมาชิกคนอื่นส่งคำขอเป็นเพื่อนหาคุณ จะแสดงขึ้นที่นี่</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

        </main>

        <!-- Mobile Floating Navigation Bar -->
        <div class="md:hidden fixed bottom-5 left-4 right-4 z-50">
            <nav class="bg-white/95 backdrop-blur-xl border border-slate-200/80 rounded-[24px] flex justify-around items-center py-2.5 px-3 shadow-[0_10px_30px_rgba(0,0,0,0.08)]">
                <a href="dashboard.php" class="p-3 rounded-2xl text-slate-400 hover:text-blue-600 transition">
                    <i class="fa-solid fa-chart-simple text-lg"></i>
                </a>
                <a href="search-matches.php" class="p-3 rounded-2xl text-slate-400 hover:text-blue-600 transition">
                    <i class="fa-solid fa-magnifying-glass text-lg"></i>
                </a>
                <a href="my-matches.php" class="p-3 rounded-2xl text-slate-400 hover:text-blue-600 transition">
                    <i class="fa-regular fa-calendar-days text-lg"></i>
                </a>
                <a href="chat.php" class="p-3 rounded-2xl text-slate-400 hover:text-blue-600 transition">
                    <i class="fa-regular fa-comments text-lg"></i>
                </a>
                <a href="friends.php" class="p-3 rounded-2xl bg-blue-50 text-blue-600 transition">
                    <i class="fa-solid fa-user-group text-lg"></i>
                </a>
                <a href="profile.php" class="p-3 rounded-2xl text-slate-400 hover:text-blue-600 transition">
                    <i class="fa-solid fa-user-gear text-lg"></i>
                </a>
            </nav>
        </div>

    </div>

    <script>
    // ⚡ จดจำและสลับแท็บอัตโนมัติ
    let currentTab = localStorage.getItem('fitbuddy_friends_tab') || 'friends';
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('tab')) {
        currentTab = urlParams.get('tab');
    } else if (urlParams.get('search')) {
        currentTab = 'search';
    }
    switchFriendTab(currentTab);

    function switchFriendTab(tab) {
        localStorage.setItem('fitbuddy_friends_tab', tab);
        const tabFriends = document.getElementById('tab-friends');
        const tabSearch  = document.getElementById('tab-search');
        const tabReqs    = document.getElementById('tab-reqs');

        const btnFriends = document.getElementById('btn-friends');
        const btnSearch  = document.getElementById('btn-search');
        const btnReqs    = document.getElementById('btn-reqs');

        tabFriends.classList.add('hidden');
        tabSearch.classList.add('hidden');
        tabReqs.classList.add('hidden');

        btnFriends.className = "pb-3 px-4 text-slate-400 font-medium text-sm hover:text-slate-600 transition shrink-0";
        btnSearch.className  = "pb-3 px-4 text-slate-400 font-medium text-sm hover:text-slate-600 transition shrink-0 flex items-center gap-1.5";
        btnReqs.className    = "pb-3 px-4 text-slate-400 font-medium text-sm hover:text-slate-600 transition shrink-0 flex items-center gap-2";

        if (tab === 'friends') {
            tabFriends.classList.remove('hidden');
            btnFriends.className = "pb-3 px-4 text-blue-600 border-b-2 border-blue-600 font-bold text-sm transition shrink-0";
        } else if (tab === 'search') {
            tabSearch.classList.remove('hidden');
            btnSearch.className  = "pb-3 px-4 text-blue-600 border-b-2 border-blue-600 font-bold text-sm transition shrink-0 flex items-center gap-1.5";
        } else {
            tabReqs.classList.remove('hidden');
            btnReqs.className    = "pb-3 px-4 text-blue-600 border-b-2 border-blue-600 font-bold text-sm transition shrink-0 flex items-center gap-2";
        }
    }

    // เก็บรายการสมาชิกแนะนำไว้ในหน่วยความจำ
    let recommendations = <?php echo $recommendations_json; ?> || [];
    
    function showFriendRecommendations() {
        if (!recommendations || recommendations.length === 0) {
            Swal.fire({
                icon: 'info',
                title: 'ขออภัยด้วยครับ',
                text: 'ขณะนี้ไม่มีการแนะนำสมาชิกใหม่เพิ่มเติมในระบบ เนื่องจากคุณได้ส่งคำขอหรือเป็นเพื่อนกับทุกคนแล้ว!',
                confirmButtonText: 'ตกลง',
                confirmButtonColor: '#2563eb',
                customClass: { popup: 'rounded-3xl' }
            });
            return;
        }
        
        let htmlContent = `
            <div class="text-left space-y-4 font-sans">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                        <span>💡</span> สมาชิกใหม่ที่แนะนำสำหรับคุณ
                    </h3>
                </div>
                <p class="text-xs text-slate-500 leading-relaxed">ระบบคัดเลือกจากสมาชิกที่ชื่นชอบกีฬาประเภทเดียวกับคุณ หรือมีความแอคทีฟประจำสนามครับ!</p>
                
                <div class="space-y-3 pt-2 max-h-[320px] overflow-y-auto pr-1">
        `;
        
        recommendations.forEach(r => {
            const avatarHtml = r.profile_img 
                ? `<img src="${r.profile_img}" class="w-full h-full object-cover">` 
                : `<span class="text-sm font-bold">${r.fullname.substring(0, 1)}</span>`;
                
            htmlContent += `
                <div class="flex items-center justify-between gap-3 p-3 bg-slate-50 hover:bg-slate-100/60 rounded-2xl border border-slate-150 transition duration-200" id="rec-user-${r.id}">
                    <div class="flex items-center gap-3 overflow-hidden">
                        <a href="view-profile.php?id=${r.id}" class="w-11 h-11 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold flex items-center justify-center shrink-0 border border-white shadow-sm overflow-hidden hover:opacity-85 transition" title="ดูโปรไฟล์">
                            ${avatarHtml}
                        </a>
                        <div class="overflow-hidden">
                            <a href="view-profile.php?id=${r.id}" class="font-bold text-slate-900 text-xs sm:text-sm truncate block hover:text-blue-600 transition" title="ดูโปรไฟล์">${r.fullname}</a>
                            <span class="text-[10px] text-slate-400 block mt-0.5">⚽ กีฬาที่ชอบ: ${r.favorite_sport || 'ไม่ได้ระบุ'}</span>
                        </div>
                    </div>
                    <button onclick="addFriendAjax(${r.id}, this)" class="text-[11px] font-bold bg-blue-600 hover:bg-blue-700 text-white px-3.5 py-1.5 rounded-xl shadow-sm transition shrink-0 cursor-pointer">
                        ➕ แอดเพื่อน
                    </button>
                </div>
            `;
        });
        
        htmlContent += `
                </div>
                <div class="pt-2 flex justify-end">
                    <button onclick="Swal.close()" class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-500 font-semibold text-xs hover:bg-slate-200 transition cursor-pointer">
                        ปิดหน้าต่าง
                    </button>
                </div>
            </div>
        `;
        
        Swal.fire({
            html: htmlContent,
            showConfirmButton: false,
            showCancelButton: false,
            customClass: {
                popup: 'rounded-3xl p-6 bg-white border border-slate-200 shadow-2xl max-w-md w-full'
            }
        });
    }

    // ⚡ AJAX Add Friend (เปลี่ยนปุ่มเป็น 'ส่งคำขอแล้ว' ทันทีอย่างเงียบๆ ไม่เด้ง popup บัง และค้างอยู่ที่แท็บเดิม)
    function addFriendAjax(friendId, btn) {
        if (!btn) return;
        btn.disabled = true;
        btn.innerHTML = '⏳ ส่งคำขอแล้ว';
        btn.className = 'text-[11px] font-semibold text-amber-700 bg-amber-50 px-3 py-1.5 rounded-xl border border-amber-100 pointer-events-none shrink-0 transition duration-200';

        // ลบออกจาก recommendations array เพื่อไม่ให้โผล่มาให้กดซ้ำอีก
        recommendations = recommendations.filter(item => item.id != friendId);

        fetch('add-friend.php?action=add&id=' + friendId)
            .catch(err => {
                console.error(err);
            });
    }

    // 🤝 AJAX Handle Accept / Reject Friend Request
    function handleFriendAction(action, targetId, btn) {
        btn.disabled = true;
        fetch(`add-friend.php?action=${action}&id=${targetId}`)
            .then(() => {
                const card = document.getElementById(`req-card-${targetId}`) || document.getElementById(`search-card-${targetId}`);
                if (card) {
                    card.style.opacity = '0.5';
                    card.innerHTML = `<p class="text-xs text-center w-full py-2 ${action === 'accept' ? 'text-emerald-600 font-bold' : 'text-slate-400'}">
                        ${action === 'accept' ? '🤝 เป็นเพื่อนกันเรียบร้อยแล้ว' : 'ปฏิเสธคำขอเรียบร้อย'}
                    </p>`;
                }
            })
            .catch(err => console.error(err));
    }

    // 🗑️ Confirm Unfriend with SweetAlert2
    function confirmUnfriend(friendId, friendName) {
        Swal.fire({
            html: `
                <div class="text-center space-y-3 py-2">
                    <div class="text-5xl">😢</div>
                    <h3 class="text-lg font-bold text-slate-900">ลบเพื่อนออกจากรายชื่อ?</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        คุณจะลบ <strong class="text-slate-800">${friendName}</strong> ออกจากรายชื่อเพื่อนของคุณ<br>
                        การแชทและประวัติก่อนหน้ายังคงอยู่
                    </p>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: '🗑️ ลบเพื่อน',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            customClass: {
                popup: 'rounded-3xl shadow-2xl border border-slate-200',
                confirmButton: 'rounded-2xl font-bold text-sm px-6 py-2.5',
                cancelButton: 'rounded-2xl font-semibold text-sm px-6 py-2.5'
            },
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('add-friend.php?action=unfriend&id=' + friendId)
                    .then(() => {
                        const friendCard = document.getElementById(`friend-card-${friendId}`);
                        if (friendCard) {
                            friendCard.remove();
                        }
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 1500,
                            timerProgressBar: true
                        });
                        Toast.fire({
                            icon: 'success',
                            title: 'ลบเพื่อนเรียบร้อยแล้ว'
                        });
                    })
                    .catch(err => console.error(err));
            }
        });
    }

    // เด้งแนะนำเพื่อนใหม่อัตโนมัติเมื่อยังไม่มีเพื่อน
    <?php if (mysqli_num_rows($res_friends) === 0): ?>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(showFriendRecommendations, 800);
    });
    <?php endif; ?>
    </script>
</body>
</html>