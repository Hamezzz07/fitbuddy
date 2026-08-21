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

// ดึงข้อมูลรูปโปรไฟล์ผู้ใช้ปัจจุบัน และเช็ก Onboarding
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

// 1. ดึงกิจกรรมที่ผู้ใช้คนนี้ "กดเข้าร่วม" (Joined Matches) ที่ยังไม่จบกิจกรรม
$sql_joined = "SELECT matches.*, users.fullname, users.profile_img AS host_img, match_members.status AS join_status 
                FROM match_members 
                JOIN matches ON match_members.match_id = matches.id 
                JOIN users ON matches.user_id = users.id 
                WHERE match_members.user_id = ? 
                AND (matches.status != 'completed' OR matches.status IS NULL)
                ORDER BY matches.match_date ASC";
$stmt_joined = mysqli_prepare($conn, $sql_joined);
mysqli_stmt_bind_param($stmt_joined, "i", $user_id);
mysqli_stmt_execute($stmt_joined);
$res_joined = mysqli_stmt_get_result($stmt_joined);

// 2. ดึงกิจกรรมที่ผู้ใช้คนนี้ "เป็นคนสร้าง" (Host Matches) ที่ยังไม่จบกิจกรรม
$sql_created = "SELECT matches.*, users.fullname, users.profile_img AS host_img 
                FROM matches 
                JOIN users ON matches.user_id = users.id 
                WHERE matches.user_id = ? 
                AND (matches.status != 'completed' OR matches.status IS NULL)
                ORDER BY matches.match_date ASC";
$stmt_created = mysqli_prepare($conn, $sql_created);
mysqli_stmt_bind_param($stmt_created, "i", $user_id);
mysqli_stmt_execute($stmt_created);
$res_created = mysqli_stmt_get_result($stmt_created);

// เช็กว่าตาราง match_members มีคอลัมน์ status หรือไม่ เพื่อความปลอดภัย
$check_status_col = mysqli_query($conn, "SHOW COLUMNS FROM match_members LIKE 'status'");
$has_status_col = (mysqli_num_rows($check_status_col) > 0);

// 3. ดึงสมาชิกแต่ละแมตช์ไว้ทำ Avatar Stack
$members_by_match = [];
if ($has_status_col) {
    $sql_m_all = "SELECT mm.match_id, u.id AS user_id, u.fullname, u.profile_img FROM match_members mm JOIN users u ON mm.user_id = u.id WHERE mm.status = 'approved' ORDER BY mm.joined_at ASC";
} else {
    $sql_m_all = "SELECT mm.match_id, u.id AS user_id, u.fullname, u.profile_img FROM match_members mm JOIN users u ON mm.user_id = u.id ORDER BY mm.joined_at ASC";
}

$res_m_all = mysqli_query($conn, $sql_m_all);
if ($res_m_all) {
    while($m_row = mysqli_fetch_assoc($res_m_all)) {
        $members_by_match[$m_row['match_id']][] = [
            'fullname'    => $m_row['fullname'],
            'profile_img' => $m_row['profile_img'],
            'user_id'     => $m_row['user_id']
        ];
    }
}

// 4. ดึงจำนวน pending requests สำหรับแต่ละแมตช์ที่ตัวเองสร้าง
$pending_by_match = [];
if ($has_status_col) {
    $res_p_all = mysqli_query($conn, "SELECT match_id, COUNT(*) AS cnt FROM match_members mm JOIN matches m ON mm.match_id = m.id WHERE m.user_id = $user_id AND mm.status = 'pending' GROUP BY match_id");
    if ($res_p_all) {
        while($p_row = mysqli_fetch_assoc($res_p_all)) {
            $pending_by_match[$p_row['match_id']] = (int)$p_row['cnt'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - ตารางนัดหมายของฉัน</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (file_exists('theme-script.php')) { require_once 'theme-script.php'; } ?>
    <style>
        body { font-family: 'Kanit', sans-serif; }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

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
        .glass-card {
            background: rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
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
                    <a href="search-matches.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-magnifying-glass text-lg w-5 text-center opacity-85"></i> ค้นหาและเข้าร่วม
                    </a>
                    <a href="my-matches.php" class="flex items-center gap-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-4 py-3 rounded-2xl font-medium shadow-md shadow-blue-500/20">
                        <i class="fa-regular fa-calendar-days text-lg w-5 text-center"></i> ตารางนัดหมาย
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

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col overflow-y-auto p-4 md:p-8 pb-24 md:pb-8 space-y-6">
            
            <!-- Page Header & Tab Switcher -->
            <div class="animate-fade-in-up flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">📅 ตารางนัดหมายกิจกรรมของฉัน</h1>
                    <p class="text-xs text-slate-400 mt-1">ติดตามรายการแมตช์กีฬาที่คุณลงชื่อเข้าร่วมและสร้างขึ้นเอง</p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <?php if (function_exists('toggleTheme') || file_exists('theme-script.php')): ?>
                    <button onclick="toggleTheme()" class="hover-btn p-3 bg-white hover:bg-slate-50 text-slate-700 rounded-2xl border border-slate-200/80 shadow-sm transition flex items-center gap-1.5 text-xs font-semibold">
                        <span class="theme-toggle-icon text-base">🌙</span>
                        <span class="theme-toggle-text hidden sm:inline">โหมดมืด</span>
                    </button>
                    <?php endif; ?>

                    <a href="create-match.php" class="inline-flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold px-5 py-3 rounded-2xl shadow-lg shadow-blue-500/20 transition duration-200 text-xs shrink-0">
                        <span class="text-base">+</span> สร้างกิจกรรมนัดหมาย
                    </a>
                </div>
            </div>

            <!-- Card Container -->
            <div class="animate-fade-in-up delay-100 glass-card border border-slate-200/80 rounded-3xl p-6 shadow-sm space-y-6">
                
                <!-- สลับแท็บ -->
                <div class="flex border-b border-slate-200 gap-2">
                    <button id="btn-joined" onclick="switchMatchTab('joined')" class="pb-3 px-4 text-blue-600 border-b-2 border-blue-600 font-bold text-sm transition">
                        🤝 กิจกรรมที่ฉันเข้าร่วม (<?php echo mysqli_num_rows($res_joined); ?>)
                    </button>
                    <button id="btn-created" onclick="switchMatchTab('created')" class="pb-3 px-4 text-slate-400 font-medium text-sm hover:text-slate-600 transition">
                        👑 กิจกรรมที่ฉันสร้าง (<?php echo mysqli_num_rows($res_created); ?>)
                    </button>
                </div>

                <!-- แท็บ 1: กิจกรรมที่ฉันเข้าร่วม -->
                <div id="tab-joined">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <?php if (mysqli_num_rows($res_joined) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($res_joined)): 
                                $match_id  = $row['id'];
                                $join_status = $row['join_status'] ?? 'approved';
                                $is_pending = ($join_status === 'pending');
                                $current_p = (int)$row['current_players'];
                                $max_p     = (int)$row['max_players'];
                                $percent   = ($max_p > 0) ? min(100, round(($current_p / $max_p) * 100)) : 0;
                                $sport_name = $row['sport_type'];
                                $members   = $members_by_match[$match_id] ?? [];
                                $match_datetime = strtotime($row['match_date'] . ' ' . $row['match_time']);
                                $is_past = $match_datetime < time();
                            ?>
                                <div class="bg-white rounded-3xl p-5 border <?php echo $is_past ? 'border-orange-200 bg-orange-50/30' : ($is_pending ? 'border-amber-200 bg-amber-50/30' : 'border-slate-200/80'); ?> shadow-sm hover:shadow-md transition duration-300 flex flex-col justify-between space-y-4 relative">
                                    <?php if ($is_past): ?>
                                    <div class="absolute top-3 right-3 flex items-center gap-1 bg-orange-100 text-orange-700 text-[10px] font-bold px-2 py-0.5 rounded-full border border-orange-200">
                                        <i class="fa-solid fa-clock-rotate-left text-[9px]"></i> ผ่านกำหนดแล้ว
                                    </div>
                                    <?php elseif ($is_pending): ?>
                                    <div class="absolute top-3 right-3 flex items-center gap-1 bg-amber-100 text-amber-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full border border-amber-200">
                                        ⏳ รอ Host อนุมัติ
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="flex items-center justify-between mb-3">
                                            <span class="text-xs px-3 py-1 rounded-full font-semibold <?php echo $is_past ? 'bg-slate-100 text-slate-500 border border-slate-200' : 'bg-blue-50 text-blue-700 border border-blue-100'; ?>">
                                                <?php echo htmlspecialchars($sport_name); ?>
                                            </span>
                                            <?php if (!$is_past && !$is_pending): ?>
                                            <span class="text-[11px] bg-emerald-50 text-emerald-600 font-semibold px-2.5 py-0.5 rounded-full border border-emerald-200">
                                                ✅ เข้าร่วมแล้ว
                                            </span>
                                            <?php endif; ?>
                                        </div>

                                        <h3 class="font-bold <?php echo $is_past ? 'text-slate-500' : 'text-slate-900'; ?> text-base mb-1 line-clamp-1">
                                            <a href="match-detail.php?id=<?php echo $match_id; ?>" class="hover:text-blue-600 transition">
                                                <?php echo htmlspecialchars($row['title']); ?>
                                            </a>
                                        </h3>
                                        <p class="text-xs text-slate-400 mb-3">
                                            สร้างโดย <a href="view-profile.php?id=<?php echo $row['user_id']; ?>" class="font-medium text-slate-600 hover:text-blue-600 hover:underline transition"><?php echo htmlspecialchars($row['fullname']); ?></a>
                                        </p>

                                        <div class="space-y-1.5 text-xs text-slate-600 <?php echo $is_past ? 'bg-orange-50 border-orange-100' : 'bg-slate-50 border-slate-100'; ?> p-3 rounded-2xl border mb-3">
                                            <p class="flex items-center gap-2 truncate">📍 <strong>สถานที่:</strong> <?php echo htmlspecialchars($row['location']); ?></p>
                                            <p class="flex items-center gap-2 <?php echo $is_past ? 'text-orange-600 font-semibold' : ''; ?>">
                                                <?php echo $is_past ? '⏰' : '📅'; ?> <strong>เวลา:</strong> <?php echo htmlspecialchars($row['match_date']); ?> @ <?php echo substr($row['match_time'], 0, 5); ?> น.
                                                <?php if ($is_past): ?>
                                                    <span class="text-orange-500 text-[10px] font-bold">(ผ่านมาแล้ว)</span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="space-y-3 pt-2 border-t border-slate-100">
                                        <div>
                                            <div class="flex justify-between text-xs mb-1">
                                                <span class="font-semibold text-slate-700">สมาชิกในทีม (<?php echo $current_p; ?>/<?php echo $max_p; ?>)</span>
                                                <span class="text-blue-600 font-bold"><?php echo $percent; ?>%</span>
                                            </div>
                                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                                <div class="h-full bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full" style="width: <?php echo $percent; ?>%;"></div>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between pt-1">
                                            <!-- Avatar Stack -->
                                            <div class="flex items-center pl-2">
                                                <?php foreach(array_slice($members, 0, 3) as $m): ?>
                                                    <a href="view-profile.php?id=<?php echo $m['user_id']; ?>" class="w-7 h-7 rounded-full overflow-hidden bg-blue-600 text-white font-bold text-[10px] flex items-center justify-center border-2 border-white shadow-sm -ml-2 first:ml-0 hover:opacity-85 transition" title="<?php echo htmlspecialchars($m['fullname']); ?> (คลิกเพื่อดูโปรไฟล์)">
                                                        <?php if (!empty($m['profile_img']) && file_exists($m['profile_img'])): ?>
                                                            <img src="<?php echo htmlspecialchars($m['profile_img']); ?>" class="w-full h-full object-cover">
                                                        <?php else: ?>
                                                            <?php echo mb_substr(htmlspecialchars($m['fullname']), 0, 1, 'UTF-8'); ?>
                                                        <?php endif; ?>
                                                    </a>
                                                <?php endforeach; ?>
                                            </div>

                                            <div class="flex items-center gap-2">
                                                <a href="match-detail.php?id=<?php echo $match_id; ?>" class="flex items-center gap-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-sm shadow-blue-500/20">
                                                    <i class="fa-regular fa-comments text-xs"></i> เข้าแชทกลุ่ม
                                                </a>
                                                <a href="leave-match.php?id=<?php echo $match_id; ?>" 
                                                   onclick="return confirm('<?php echo $is_pending ? 'ต้องการยกเลิกคำขอเข้าร่วมใช่หรือไม่?' : 'ต้องการยกเลิกการเข้าร่วมกิจกรรมนี้ใช่หรือไม่?'; ?>');"
                                                   class="bg-red-50 hover:bg-red-100 text-red-600 px-3 py-2 rounded-xl text-xs font-semibold transition border border-red-100" title="<?php echo $is_pending ? 'ยกเลิกคำขอ' : 'ออกจากห้อง'; ?>">
                                                    <?php echo $is_pending ? 'ยกเลิกคำขอ' : 'ออก'; ?>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-span-full text-center py-12 bg-white rounded-3xl border border-slate-200/80">
                                <p class="text-slate-400 text-xs">คุณยังไม่ได้กดเข้าร่วมกิจกรรมใดๆ ในขณะนี้</p>
                                <a href="dashboard.php" class="inline-block mt-3 bg-blue-50 text-blue-600 px-4 py-2 rounded-xl text-xs font-semibold hover:bg-blue-100 transition">
                                    🔍 ไปค้นหากิจกรรม
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- แท็บ 2: กิจกรรมที่ฉันสร้าง (Host) -->
                <div id="tab-created" class="hidden">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <?php if (mysqli_num_rows($res_created) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($res_created)):
                                $match_id  = $row['id'];
                                $current_p = (int)$row['current_players'];
                                $max_p     = (int)$row['max_players'];
                                $percent   = ($max_p > 0) ? min(100, round(($current_p / $max_p) * 100)) : 0;
                                $sport_name = $row['sport_type'];
                                $members   = $members_by_match[$match_id] ?? [];
                                $pending_cnt = $pending_by_match[$match_id] ?? 0;
                                $match_datetime = strtotime($row['match_date'] . ' ' . $row['match_time']);
                                $is_past = $match_datetime < time();
                            ?>
                                <div class="rounded-3xl p-5 border <?php echo $is_past ? 'bg-orange-50/40 border-orange-200' : 'bg-white border-slate-200/80'; ?> shadow-sm hover:shadow-md transition duration-300 flex flex-col justify-between space-y-4 relative">
                                    <?php if ($is_past): ?>
                                    <div class="absolute top-3 right-3 flex items-center gap-1 bg-orange-100 text-orange-700 text-[10px] font-bold px-2 py-0.5 rounded-full border border-orange-200">
                                        <i class="fa-solid fa-clock-rotate-left text-[9px]"></i> ผ่านกำหนดแล้ว
                                    </div>
                                    <?php elseif ($pending_cnt > 0): ?>
                                    <div class="absolute top-3 right-3 flex items-center gap-1 bg-amber-100 text-amber-700 text-[10px] font-bold px-2 py-0.5 rounded-full border border-amber-200 animate-pulse">
                                        <i class="fa-solid fa-bell text-[9px]"></i> รออนุมัติ <?php echo $pending_cnt; ?> คน
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="flex items-center justify-between mb-3">
                                            <span class="text-xs px-3 py-1 rounded-full font-semibold <?php echo $is_past ? 'bg-slate-100 text-slate-500 border border-slate-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-100'; ?>">
                                                <?php echo htmlspecialchars($sport_name); ?>
                                            </span>
                                            <span class="text-[11px] <?php echo $is_past ? 'bg-slate-100 text-slate-500 border border-slate-200' : 'bg-indigo-50 text-indigo-600 border border-indigo-200'; ?> font-semibold px-2.5 py-0.5 rounded-full">
                                                👑 คุณเป็น Host
                                            </span>
                                        </div>

                                        <h3 class="font-bold <?php echo $is_past ? 'text-slate-500' : 'text-slate-900'; ?> text-base mb-1 line-clamp-1">
                                            <?php echo htmlspecialchars($row['title']); ?>
                                        </h3>

                                        <div class="space-y-1.5 text-xs text-slate-600 <?php echo $is_past ? 'bg-orange-50 border-orange-100' : 'bg-slate-50 border-slate-100'; ?> p-3 rounded-2xl border my-3">
                                            <p class="flex items-center gap-2 truncate">📍 <strong>สถานที่:</strong> <?php echo htmlspecialchars($row['location']); ?></p>
                                            <p class="flex items-center gap-2 <?php echo $is_past ? 'text-orange-600 font-semibold' : ''; ?>">
                                                <?php echo $is_past ? '⏰' : '📅'; ?> <strong>เวลา:</strong> <?php echo htmlspecialchars($row['match_date']); ?> @ <?php echo substr($row['match_time'], 0, 5); ?> น.
                                                <?php if ($is_past): ?>
                                                    <span class="text-orange-500 text-[10px] font-bold">(ผ่านมาแล้ว)</span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="space-y-3 pt-2 border-t border-slate-100">
                                        <div>
                                            <div class="flex justify-between text-xs mb-1">
                                                <span class="font-semibold text-slate-700">สมาชิกในทีม (<?php echo $current_p; ?>/<?php echo $max_p; ?>)</span>
                                                <span class="text-indigo-600 font-bold"><?php echo $percent; ?>%</span>
                                            </div>
                                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                                <div class="h-full bg-gradient-to-r from-indigo-500 to-purple-600 rounded-full" style="width: <?php echo $percent; ?>%;"></div>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between pt-1">
                                            <!-- Avatar Stack -->
                                            <div class="flex items-center pl-2">
                                                <?php foreach(array_slice($members, 0, 3) as $m): ?>
                                                    <a href="view-profile.php?id=<?php echo $m['user_id']; ?>" class="w-7 h-7 rounded-full overflow-hidden bg-indigo-600 text-white font-bold text-[10px] flex items-center justify-center border-2 border-white shadow-sm -ml-2 first:ml-0 hover:opacity-85 transition" title="<?php echo htmlspecialchars($m['fullname']); ?> (คลิกเพื่อดูโปรไฟล์)">
                                                        <?php if (!empty($m['profile_img']) && file_exists($m['profile_img'])): ?>
                                                            <img src="<?php echo htmlspecialchars($m['profile_img']); ?>" class="w-full h-full object-cover">
                                                        <?php else: ?>
                                                            <?php echo mb_substr(htmlspecialchars($m['fullname']), 0, 1, 'UTF-8'); ?>
                                                        <?php endif; ?>
                                                    </a>
                                                <?php endforeach; ?>
                                            </div>

                                            <div class="flex gap-2">
                                                <a href="match-detail.php?id=<?php echo $match_id; ?>" class="flex items-center gap-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-sm shadow-blue-500/20">
                                                    <i class="fa-solid fa-gear text-[10px]"></i> จัดการ
                                                </a>
                                                <a href="delete-match.php?id=<?php echo $match_id; ?>" 
                                                   onclick="return confirm('ยืนยันการลบกิจกรรมนี้? ข้อมูลจะไม่สามารถกู้คืนได้');"
                                                   class="flex items-center gap-1.5 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white px-3 py-2 rounded-xl text-xs font-semibold transition border border-red-200 hover:border-red-600 group">
                                                    <i class="fa-solid fa-trash-can text-[10px] group-hover:animate-bounce"></i> ลบ
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-span-full text-center py-12 bg-white rounded-3xl border border-slate-200/80">
                                <p class="text-slate-400 text-xs">คุณยังไม่ได้สร้างกิจกรรมใดๆ</p>
                                <a href="create-match.php" class="inline-block mt-3 bg-blue-600 text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-blue-700 transition">
                                    + สร้างกิจกรรมใหม่
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        </main>

        <!-- Mobile Floating Navigation Bar -->
        <div class="md:hidden fixed bottom-5 left-4 right-4 z-50">
            <nav class="bg-white/95 dark:bg-slate-900/90 backdrop-blur-xl border border-slate-200/80 dark:border-slate-800/80 rounded-[24px] flex justify-around items-center py-2.5 px-3 shadow-[0_10px_30px_rgba(0,0,0,0.08)]">
                <a href="dashboard.php" class="p-3 rounded-2xl text-slate-400 dark:text-slate-500 hover:text-blue-600 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-all duration-200">
                    <i class="fa-solid fa-chart-simple text-lg"></i>
                </a>
                <a href="search-matches.php" class="p-3 rounded-2xl text-slate-400 dark:text-slate-500 hover:text-blue-600 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-all duration-200">
                    <i class="fa-solid fa-magnifying-glass text-lg"></i>
                </a>
                <a href="my-matches.php" class="p-3 rounded-2xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 transition-all duration-200">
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
    function switchMatchTab(tab) {
        const tabJoined  = document.getElementById('tab-joined');
        const tabCreated = document.getElementById('tab-created');
        const btnJoined  = document.getElementById('btn-joined');
        const btnCreated = document.getElementById('btn-created');

        if (tab === 'joined') {
            tabJoined.classList.remove('hidden');
            tabCreated.classList.add('hidden');
            btnJoined.className  = "pb-3 px-4 text-blue-600 border-b-2 border-blue-600 font-bold text-sm transition";
            btnCreated.className = "pb-3 px-4 text-slate-400 font-medium text-sm hover:text-slate-600 transition";
        } else {
            tabJoined.classList.add('hidden');
            tabCreated.classList.remove('hidden');
            btnCreated.className = "pb-3 px-4 text-blue-600 border-b-2 border-blue-600 font-bold text-sm transition";
            btnJoined.className  = "pb-3 px-4 text-slate-400 font-medium text-sm hover:text-slate-600 transition";
        }
    }
    </script>

</body>
</html>