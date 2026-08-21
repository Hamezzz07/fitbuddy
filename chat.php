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

// ID ของคู่สนทนาที่เลือก (ถ้ามี)
$active_partner_id = isset($_GET['with']) ? (int)$_GET['with'] : (isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0);

// ดึงรายชื่อเพื่อนทั้งหมด + ข้อความล่าสุด + จำนวนข้อความยังไม่อ่าน
$sql_partners = "SELECT u.id, u.fullname, u.profile_img, u.favorite_sport,
                (SELECT COUNT(*) FROM match_members WHERE user_id = u.id) AS total_activity,
                (SELECT message FROM direct_messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) AS last_msg,
                (SELECT created_at FROM direct_messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) AS last_time,
                (SELECT COUNT(*) FROM direct_messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) AS unread_count
                 FROM friends f
                 JOIN users u ON (CASE WHEN f.user_id = ? THEN f.friend_id ELSE f.user_id END = u.id)
                 WHERE (f.user_id = ? OR f.friend_id = ?) AND f.status = 'accepted'
                 ORDER BY (last_time IS NULL), last_time DESC, u.fullname ASC";
$stmt_p = mysqli_prepare($conn, $sql_partners);
mysqli_stmt_bind_param($stmt_p, "iiiiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
mysqli_stmt_execute($stmt_p);
$res_partners = mysqli_stmt_get_result($stmt_p);

$partners = [];
while ($row = mysqli_fetch_assoc($res_partners)) {
    $partners[] = $row;
}

// หากยังไม่ได้เลือกคู่สนทนา ให้เลือกเพื่อนคนแรกอัตโนมัติ (ถ้ามี)
if ($active_partner_id <= 0 && count($partners) > 0) {
    $active_partner_id = $partners[0]['id'];
}

// ดึงข้อมูลคู่สนทนาปัจจุบัน
$active_partner = null;
if ($active_partner_id > 0) {
    $stmt_ap = mysqli_prepare($conn, "SELECT id, fullname, profile_img, favorite_sport, skill_level, bio FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt_ap, "i", $active_partner_id);
    mysqli_stmt_execute($stmt_ap);
    $active_partner = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_ap));
}

// Helper ยศกีฬา
function getUserRankBadge($count) {
    if ($count >= 8) {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-extrabold bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 px-2 py-0.5 rounded-full shadow-sm border border-amber-300">🥇 Legend</span>';
    } elseif ($count >= 3) {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-bold bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full border border-slate-200">🥈 Pro Player</span>';
    } else {
        return '<span class="inline-flex items-center gap-1 text-[10px] font-semibold bg-amber-50 text-amber-700 px-2 py-0.5 rounded-full border border-amber-200">🥉 Rookie</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - แชทส่วนตัวกับเพื่อน</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <?php require_once 'theme-script.php'; ?>
    <style>
        body { font-family: 'Kanit', sans-serif; }
        .glass-card {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 dark:bg-slate-950 dark:text-slate-100 relative overflow-x-hidden min-h-screen">

    <!-- Ambient Background Light Gradients -->
    <div class="fixed -top-24 -left-24 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="fixed top-1/3 -right-24 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="flex flex-col md:flex-row h-screen overflow-hidden relative z-10">
        
        <!-- Sidebar Navigation -->
        <aside class="w-64 bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl border-r border-slate-200/80 dark:border-slate-800/80 flex-col justify-between p-6 hidden md:flex shrink-0 shadow-sm">
            <div>
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-cyan-500 p-0.5 shadow-lg shadow-blue-500/25 flex items-center justify-center shrink-0">
                        <div class="w-full h-full bg-slate-900 rounded-[14px] overflow-hidden flex items-center justify-center">
                            <img src="images/logo.png" alt="FitBuddy Logo" class="w-full h-full object-cover">
                        </div>
                    </div>
                    <div>
                        <span class="text-xl font-extrabold text-slate-900 dark:text-white tracking-tight block">FitBuddy</span>
                        <span class="text-[10px] text-blue-600 font-bold uppercase tracking-wider bg-blue-50 dark:bg-blue-950/20 px-2.5 py-0.5 rounded-full border border-blue-100 dark:border-blue-900/40">Community</span>
                    </div>
                </div>
                
                <nav class="space-y-1.5">
                    <a href="dashboard.php" class="flex items-center gap-3 text-slate-600 dark:text-slate-300 hover:bg-slate-100/80 dark:hover:bg-slate-800/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-solid fa-chart-simple text-lg w-5 text-center opacity-85"></i> หน้าแรก (Dashboard)
                    </a>
                    <a href="search-matches.php" class="flex items-center gap-3 text-slate-600 dark:text-slate-300 hover:bg-slate-100/80 dark:hover:bg-slate-800/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-solid fa-magnifying-glass text-lg w-5 text-center opacity-85"></i> ค้นหาและเข้าร่วม
                    </a>
                    <a href="my-matches.php" class="flex items-center gap-3 text-slate-600 dark:text-slate-300 hover:bg-slate-100/80 dark:hover:bg-slate-800/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-regular fa-calendar-days text-lg w-5 text-center opacity-85"></i> ตารางนัดหมาย
                    </a>
                    <a href="chat.php" class="flex items-center gap-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-4 py-3 rounded-2xl font-bold shadow-md shadow-blue-500/20">
                        <i class="fa-regular fa-comments text-lg w-5 text-center"></i> แชทส่วนตัว
                    </a>
                    <a href="friends.php" class="flex items-center gap-3 text-slate-600 dark:text-slate-300 hover:bg-slate-100/80 dark:hover:bg-slate-800/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-solid fa-user-group text-lg w-5 text-center opacity-85"></i> เพื่อนของฉัน
                    </a>
                    <a href="history.php" class="flex items-center gap-3 text-slate-600 dark:text-slate-300 hover:bg-slate-100/80 dark:hover:bg-slate-800/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-solid fa-clock-rotate-left text-lg w-5 text-center opacity-85"></i> ประวัติการเล่น
                    </a>
                    <a href="profile.php" class="flex items-center gap-3 text-slate-600 dark:text-slate-300 hover:bg-slate-100/80 dark:hover:bg-slate-800/80 px-4 py-3 rounded-2xl font-medium transition">
                        <i class="fa-solid fa-user-gear text-lg w-5 text-center opacity-85"></i> จัดการโปรไฟล์
                    </a>
                </nav>
            </div>

            <div class="border-t border-slate-200/80 dark:border-slate-800/80 pt-4 flex flex-col gap-3">
                <div class="flex items-center gap-3 bg-slate-50 dark:bg-slate-800/50 p-3 rounded-2xl border border-slate-200/60 dark:border-slate-800/60">
                    <div class="w-10 h-10 bg-gradient-to-tr from-blue-600 to-indigo-600 text-white rounded-xl flex items-center justify-center font-bold shadow-sm shrink-0 overflow-hidden">
                        <?php if (!empty($my_profile_img) && file_exists($my_profile_img)): ?>
                            <img src="<?php echo htmlspecialchars($my_profile_img); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <?php echo mb_substr(htmlspecialchars($fullname), 0, 1, 'UTF-8'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="overflow-hidden">
                        <h4 class="font-semibold text-sm text-slate-900 dark:text-white truncate"><?php echo htmlspecialchars($fullname); ?></h4>
                        <p class="text-xs text-slate-400 font-light">สมาชิก FitBuddy</p>
                    </div>
                </div>
                <a href="logout.php" class="text-center bg-red-50 hover:bg-red-100 dark:bg-red-950/20 dark:hover:bg-red-900/30 text-red-600 dark:text-red-400 py-2.5 rounded-xl text-xs font-semibold border border-red-100 dark:border-red-900/50 transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ
                </a>
            </div>
        </aside>

        <!-- Main Chat App Area -->
        <main class="flex-1 flex flex-col md:flex-row overflow-hidden pb-16 md:pb-0">
            
            <!-- Left Contacts List -->
            <div class="w-full md:w-80 bg-white/80 dark:bg-slate-900/80 border-r border-slate-200/80 dark:border-slate-800/80 flex flex-col shrink-0 overflow-hidden h-1/3 md:h-full">
                <div class="p-4 border-b border-slate-100 dark:border-slate-800/60 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <span>💬</span> แชทเพื่อนร่วมก๊วน
                        </h2>
                        <span class="text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 px-2.5 py-0.5 rounded-full border border-blue-100 dark:border-blue-900/50">
                            <?php echo count($partners); ?> ก๊วน
                        </span>
                    </div>

                    <!-- Search Input -->
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs pointer-events-none">🔍</span>
                        <input type="text" id="contactSearch" onkeyup="filterContacts()" placeholder="ค้นหาเพื่อนในแชท..." 
                               class="w-full pl-9 pr-3 py-2 bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-xs text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                    </div>
                </div>

                <div id="contactsList" class="flex-1 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/40 p-2 space-y-1">
                    <?php if (count($partners) > 0): ?>
                        <?php foreach ($partners as $p): 
                            $is_active = ($p['id'] == $active_partner_id);
                            $bg_cls = $is_active ? 'bg-blue-50/90 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800/60 shadow-sm' : 'hover:bg-slate-50 dark:hover:bg-slate-800/40 border-transparent';
                        ?>
                            <a href="chat.php?with=<?php echo $p['id']; ?>" class="contact-item flex items-center gap-3 p-3 rounded-2xl border transition duration-200 <?php echo $bg_cls; ?>" data-name="<?php echo htmlspecialchars(mb_strtolower($p['fullname'], 'UTF-8')); ?>">
                                <div class="relative w-11 h-11 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-sm flex items-center justify-center shrink-0 border border-white dark:border-slate-800 shadow-sm overflow-hidden">
                                    <?php if (!empty($p['profile_img']) && file_exists($p['profile_img'])): ?>
                                        <img src="<?php echo htmlspecialchars($p['profile_img']); ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <?php echo mb_substr(htmlspecialchars($p['fullname']), 0, 1, 'UTF-8'); ?>
                                    <?php endif; ?>
                                </div>

                                <div class="overflow-hidden flex-1">
                                    <div class="flex items-center justify-between gap-1">
                                        <h4 class="font-bold text-xs text-slate-900 dark:text-white truncate"><?php echo htmlspecialchars($p['fullname']); ?></h4>
                                        <?php if (!empty($p['last_time'])): ?>
                                            <span class="text-[9px] text-slate-400 dark:text-slate-500 shrink-0"><?php echo date('H:i', strtotime($p['last_time'])); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-400 truncate mt-0.5">
                                        <?php echo !empty($p['last_msg']) ? htmlspecialchars($p['last_msg']) : 'เริ่มทักทายกับเพื่อนใหม่...'; ?>
                                    </p>
                                </div>

                                <?php if ($p['unread_count'] > 0): ?>
                                    <span class="w-5 h-5 bg-red-500 text-white text-[10px] font-extrabold rounded-full flex items-center justify-center shrink-0 animate-pulse">
                                        <?php echo $p['unread_count']; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-10 px-4 space-y-2">
                            <span class="text-3xl block">🤝</span>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">ยังไม่มีเพื่อนในก๊วน</p>
                            <a href="friends.php?tab=search" class="inline-block text-[11px] text-blue-600 dark:text-blue-400 hover:underline">🔍 ค้นหาและแอดเพื่อนใหม่</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Active Chat Window -->
            <div class="flex-1 flex flex-col bg-slate-50/50 dark:bg-slate-950/20 overflow-hidden h-2/3 md:h-full">
                <?php if ($active_partner): ?>
                    <!-- Active Partner Header -->
                    <div class="p-4 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800/80 flex items-center justify-between gap-3 shadow-sm shrink-0">
                        <div class="flex items-center gap-3 overflow-hidden">
                            <a href="view-profile.php?id=<?php echo $active_partner['id']; ?>" class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-sm flex items-center justify-center shrink-0 border border-white dark:border-slate-850 shadow-sm overflow-hidden hover:opacity-80 transition">
                                <?php if (!empty($active_partner['profile_img']) && file_exists($active_partner['profile_img'])): ?>
                                    <img src="<?php echo htmlspecialchars($active_partner['profile_img']); ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <?php echo mb_substr(htmlspecialchars($active_partner['fullname']), 0, 1, 'UTF-8'); ?>
                                <?php endif; ?>
                            </a>

                            <div class="overflow-hidden">
                                <a href="view-profile.php?id=<?php echo $active_partner['id']; ?>" class="font-bold text-slate-900 dark:text-white text-sm truncate block hover:text-blue-600 transition animate-pulse-slow">
                                    <?php echo htmlspecialchars($active_partner['fullname']); ?>
                                </a>
                                <span class="text-[10px] text-blue-600 dark:text-blue-450 font-semibold bg-blue-50 dark:bg-blue-950/40 px-2 py-0.5 rounded-full border border-blue-100 dark:border-blue-900/50">
                                    ⚽ <?php echo htmlspecialchars($active_partner['favorite_sport'] ?? 'สายสปอร์ต'); ?>
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button onclick="toggleTheme()" class="hover-btn p-2 bg-slate-100 dark:bg-slate-855 hover:bg-slate-200 dark:hover:bg-slate-750 text-slate-700 dark:text-slate-200 rounded-xl border border-slate-200 dark:border-slate-800 transition flex items-center gap-1 text-xs font-semibold">
                                <span class="theme-toggle-icon text-base">🌙</span>
                                <span class="theme-toggle-text hidden sm:inline">โหมดมืด</span>
                            </button>

                            <a href="view-profile.php?id=<?php echo $active_partner['id']; ?>" class="text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-blue-600 bg-slate-100 dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-blue-950/30 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-750 transition shrink-0">
                                👤 ดูโปรไฟล์
                            </a>
                        </div>
                    </div>

                    <!-- Messages Scroll Area -->
                    <div id="messagesBox" class="flex-1 overflow-y-auto p-4 space-y-3">
                        <div class="text-center py-6 text-slate-400 text-xs">
                            กำลังโหลดข้อความ...
                        </div>
                    </div>

                    <!-- Send Message Input Bar -->
                    <form id="chatForm" onsubmit="sendMessage(event)" class="p-3 sm:p-4 bg-white dark:bg-slate-900 border-t border-slate-200/80 dark:border-slate-800/80 flex items-center gap-2 shrink-0">
                        <input type="hidden" id="receiver_id" value="<?php echo $active_partner['id']; ?>">
                        <input type="text" id="messageInput" required autocomplete="off" placeholder="พิมพ์ข้อความคุยกับเพื่อน..." 
                               class="flex-1 bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-850 rounded-2xl px-4 py-3 text-xs text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-2 focus:ring-blue-500 transition font-medium">
                        <button type="submit" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold px-5 py-3 rounded-2xl text-xs shadow-md shadow-blue-500/20 transition flex items-center gap-1.5 shrink-0">
                            <span>💬</span> <span class="hidden sm:inline">ส่งข้อความ</span>
                        </button>
                    </form>

                <?php else: ?>
                    <div class="flex-1 flex flex-col items-center justify-center p-8 text-center space-y-3">
                        <span class="text-5xl block">💬</span>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-200">เลือกก๊วนเพื่อนเพื่อเริ่มแชท</h3>
                        <p class="text-xs text-slate-400 max-w-xs">คลิกเลือกเพื่อนในแถบด้านซ้าย หรือกดค้นหาเพื่อนใหม่เพื่อเริ่มส่งข้อความ</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>

        <!-- Mobile Floating Navigation Bar (Premium Glassmorphic Dock) -->
        <div class="md:hidden fixed bottom-5 left-4 right-4 z-50">
            <nav class="bg-white/95 dark:bg-slate-900/90 backdrop-blur-xl border border-slate-200/80 dark:border-slate-800/80 rounded-[24px] flex justify-around items-center py-2.5 px-3 shadow-[0_10px_30px_rgba(0,0,0,0.08)]">
                <a href="dashboard.php" class="p-3 rounded-2xl text-slate-400 dark:text-slate-500 hover:text-blue-600 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-all duration-200">
                    <i class="fa-solid fa-chart-simple text-lg"></i>
                </a>
                <a href="search-matches.php" class="p-3 rounded-2xl text-slate-400 dark:text-slate-500 hover:text-blue-600 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-all duration-200">
                    <i class="fa-solid fa-magnifying-glass text-lg"></i>
                </a>
                <a href="my-matches.php" class="p-3 rounded-2xl text-slate-400 dark:text-slate-500 hover:text-blue-600 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-all duration-200">
                    <i class="fa-regular fa-calendar-days text-lg"></i>
                </a>
                <a href="chat.php" class="p-3 rounded-2xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 transition-all duration-200">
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
    const partnerId = <?php echo (int)$active_partner_id; ?>;
    let isInitialLoad = true;
    let previousMsgCount = 0;

    function filterContacts() {
        const query = document.getElementById('contactSearch').value.toLowerCase();
        const contacts = document.querySelectorAll('.contact-item');
        contacts.forEach(item => {
            const name = item.getAttribute('data-name');
            if (name) {
                item.style.display = name.includes(query) ? 'flex' : 'none';
            }
        });
    }

    function fetchMessages() {
        if (partnerId <= 0) return;

        fetch(`send-direct-message.php?action=fetch&receiver_id=${partnerId}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success' && data.messages) {
                    renderMessages(data.messages);
                }
            })
            .catch(err => console.error("Fetch messages error:", err));
    }

    function renderMessages(messages) {
        const box = document.getElementById('messagesBox');
        if (!box) return;

        if (messages.length === 0) {
            box.innerHTML = `
                <div class="text-center py-12 space-y-2">
                    <span class="text-4xl block">👋</span>
                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">ทักทายเพื่อนร่วมก๊วนสปอร์ตคนนี้!</p>
                    <p class="text-[11px] text-slate-400">พิมพ์ข้อความชวนไปเล่นกีฬาหรือนัดหมายเวลากันได้เลย</p>
                </div>
            `;
            return;
        }

        let html = '';
        messages.forEach(msg => {
            if (msg.is_me) {
                html += `
                    <div class="flex justify-end mb-2">
                        <div class="max-w-[78%] sm:max-w-[65%] bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-2xl rounded-tr-none px-4 py-2.5 shadow-sm space-y-0.5">
                            <p class="text-xs leading-relaxed break-words">${msg.message}</p>
                            <span class="text-[9px] text-blue-200 block text-right">${msg.time}</span>
                        </div>
                    </div>
                `;
            } else {
                html += `
                    <div class="flex justify-start mb-2">
                        <div class="max-w-[78%] sm:max-w-[65%] bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800/80 text-slate-800 dark:text-slate-100 rounded-2xl rounded-tl-none px-4 py-2.5 shadow-sm space-y-0.5">
                            <p class="text-xs leading-relaxed break-words">${msg.message}</p>
                            <span class="text-[9px] text-slate-400 dark:text-slate-500 block">${msg.time}</span>
                        </div>
                    </div>
                `;
            }
        });

        box.innerHTML = html;

        // เลื่อนลงล่างสุดอัตโนมัติเมื่อเปิดหน้าแรก หรือมีข้อความใหม่เข้ามา
        if (isInitialLoad || messages.length > previousMsgCount) {
            box.scrollTo({ top: box.scrollHeight, behavior: isInitialLoad ? 'auto' : 'smooth' });
            isInitialLoad = false;
        }
        previousMsgCount = messages.length;
    }

    function sendMessage(e) {
        e.preventDefault();
        const input = document.getElementById('messageInput');
        if (!input) return;

        const msg = input.value.trim();
        if (!msg || partnerId <= 0) return;

        const formData = new FormData();
        formData.append('receiver_id', partnerId);
        formData.append('message', msg);

        input.value = '';
        input.focus();

        fetch('send-direct-message.php?action=send', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                fetchMessages();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'ส่งข้อความไม่สำเร็จ',
                    text: data.message || 'เกิดข้อผิดพลาด',
                    customClass: { popup: 'rounded-3xl' }
                });
            }
        })
        .catch(err => {
            console.error("Send message error:", err);
        });
    }

    if (partnerId > 0) {
        fetchMessages();
        // ดึงข้อความใหม่อัตโนมัติทุก 1.5 วินาที
        setInterval(fetchMessages, 1500);
    }
    </script>
</body>
</html>
