<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once('connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id  = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// ดึงข้อมูลรูปโปรไฟล์ผู้ใช้ปัจจุบัน และเช็ก Onboarding
$stmt_curr = mysqli_prepare($conn, "SELECT profile_img, favorite_sport, location FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_curr, "i", $user_id);
mysqli_stmt_execute($stmt_curr);
$curr_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_curr));
$my_profile_img = $curr_user['profile_img'] ?? '';

// เช็กว่าทำ onboarding หรือยัง
if (empty($curr_user['favorite_sport']) || empty($curr_user['location'])) {
    header("Location: onboarding.php");
    exit();
}

// ดึงตัวแปรค้นหาและพิกัดปัจจุบัน
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sport  = isset($_GET['sport']) ? trim($_GET['sport']) : '';
$my_lat = isset($_GET['my_lat']) && is_numeric($_GET['my_lat']) ? (float)$_GET['my_lat'] : null;
$my_lng = isset($_GET['my_lng']) && is_numeric($_GET['my_lng']) ? (float)$_GET['my_lng'] : null;

$has_location = ($my_lat !== null && $my_lng !== null);

// 1. ค้นหากิจกรรมกีฬา
$search_param = "%" . $search . "%";

if ($has_location) {
    if (!empty($sport)) {
        $sport_param = "%" . $sport . "%";
        $sql_search = "SELECT matches.*, users.fullname, 
                        (SELECT status FROM match_members WHERE match_id = matches.id AND user_id = ? LIMIT 1) AS my_status,
                        ROUND(6371 * acos(LEAST(1, GREATEST(-1, cos(radians(?)) * cos(radians(matches.latitude)) * cos(radians(matches.longitude) - radians(?)) + sin(radians(?)) * sin(radians(matches.latitude))))), 1) AS distance
                        FROM matches 
                        JOIN users ON matches.user_id = users.id 
                        WHERE (matches.title LIKE ? OR matches.location LIKE ? OR matches.sport_type LIKE ?)
                        AND matches.sport_type LIKE ?
                        AND (matches.status != 'completed' OR matches.status IS NULL)
                        ORDER BY (CASE WHEN matches.latitude IS NULL OR matches.longitude IS NULL THEN 1 ELSE 0 END), distance ASC, matches.created_at DESC";
        $stmt = mysqli_prepare($conn, $sql_search);
        mysqli_stmt_bind_param($stmt, "idddssss", $user_id, $my_lat, $my_lng, $my_lat, $search_param, $search_param, $search_param, $sport_param);
    } else {
        $sql_search = "SELECT matches.*, users.fullname, 
                        (SELECT status FROM match_members WHERE match_id = matches.id AND user_id = ? LIMIT 1) AS my_status,
                        ROUND(6371 * acos(LEAST(1, GREATEST(-1, cos(radians(?)) * cos(radians(matches.latitude)) * cos(radians(matches.longitude) - radians(?)) + sin(radians(?)) * sin(radians(matches.latitude))))), 1) AS distance
                        FROM matches 
                        JOIN users ON matches.user_id = users.id 
                        WHERE (matches.title LIKE ? OR matches.location LIKE ? OR matches.sport_type LIKE ?)
                        AND (matches.status != 'completed' OR matches.status IS NULL)
                        ORDER BY (CASE WHEN matches.latitude IS NULL OR matches.longitude IS NULL THEN 1 ELSE 0 END), distance ASC, matches.created_at DESC";
        $stmt = mysqli_prepare($conn, $sql_search);
        mysqli_stmt_bind_param($stmt, "idddsss", $user_id, $my_lat, $my_lng, $my_lat, $search_param, $search_param, $search_param);
    }
} else {
    if (!empty($sport)) {
        $sport_param = "%" . $sport . "%";
        $sql_search = "SELECT matches.*, users.fullname, 
                        (SELECT status FROM match_members WHERE match_id = matches.id AND user_id = ? LIMIT 1) AS my_status
                        FROM matches 
                        JOIN users ON matches.user_id = users.id 
                        WHERE (matches.title LIKE ? OR matches.location LIKE ? OR matches.sport_type LIKE ?)
                        AND matches.sport_type LIKE ?
                        AND (matches.status != 'completed' OR matches.status IS NULL)
                        ORDER BY matches.created_at DESC";
        $stmt = mysqli_prepare($conn, $sql_search);
        mysqli_stmt_bind_param($stmt, "issss", $user_id, $search_param, $search_param, $search_param, $sport_param);
    } else {
        $sql_search = "SELECT matches.*, users.fullname, 
                        (SELECT status FROM match_members WHERE match_id = matches.id AND user_id = ? LIMIT 1) AS my_status
                        FROM matches 
                        JOIN users ON matches.user_id = users.id 
                        WHERE (matches.title LIKE ? OR matches.location LIKE ? OR matches.sport_type LIKE ?)
                        AND (matches.status != 'completed' OR matches.status IS NULL)
                        ORDER BY matches.created_at DESC";
        $stmt = mysqli_prepare($conn, $sql_search);
        mysqli_stmt_bind_param($stmt, "isss", $user_id, $search_param, $search_param, $search_param);
    }
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$total_found = mysqli_num_rows($result);

// 2. ดึงสมาชิกของแต่ละแมตช์พร้อมรูปโปรไฟล์สำหรับ Avatar Stack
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
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - ค้นหาและเข้าร่วมกิจกรรมกีฬา</title>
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
                            <img src="images/logo.png" alt="FitBuddy Logo" class="w-full h-full object-cover">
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

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col overflow-y-auto p-4 md:p-8 pb-24 md:pb-8 space-y-6">
            
            <!-- Page Title Header -->
            <div class="animate-fade-in-up flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">🔍 ค้นหาและเข้าร่วมกิจกรรมกีฬา</h1>
                    <p class="text-xs text-slate-400 mt-1">ค้นหาแมตช์กีฬาที่กำลังเปิดรับสมัครตามชื่อ สถานที่ หรือประเภทกีฬาที่คุณสนใจ</p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button onclick="toggleTheme()" class="hover-btn p-3 bg-white hover:bg-slate-50 text-slate-700 rounded-2xl border border-slate-200/80 shadow-sm transition flex items-center gap-1.5 text-xs font-semibold">
                        <span class="theme-toggle-icon text-base">🌙</span>
                        <span class="theme-toggle-text hidden sm:inline">โหมดมืด</span>
                    </button>

                    <a href="create-match.php" class="inline-flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold px-5 py-3 rounded-2xl shadow-lg shadow-blue-500/20 transition duration-200 text-xs shrink-0">
                        <span class="text-base font-bold">+</span> เปิดแมตช์ใหม่
                    </a>
                </div>
            </div>

            <!-- Search Form Card -->
            <div class="animate-fade-in-up delay-100 glass-card border border-slate-200/80 rounded-3xl p-5 md:p-6 shadow-sm space-y-5">
                
                <form method="GET" action="search-matches.php" class="flex flex-col md:flex-row gap-3">
                    <!-- Hidden Lat/Lng Inputs to persist location search -->
                    <?php if ($has_location): ?>
                        <input type="hidden" name="my_lat" value="<?php echo htmlspecialchars($my_lat); ?>">
                        <input type="hidden" name="my_lng" value="<?php echo htmlspecialchars($my_lng); ?>">
                    <?php endif; ?>
                    
                    <!-- Search Input -->
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 text-base pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="ค้นหาชื่อกิจกรรม สนามแข่งขัน หรือสถานที่..." 
                               class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-slate-800 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                    </div>

                    <!-- Sport Type Select -->
                    <div class="w-full md:w-56 shrink-0">
                        <select name="sport" class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-slate-800 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                            <option value="">🏆 กีฬาทั้งหมด</option>
                            <option value="แบดมินตัน" <?php if($sport=='แบดมินตัน') echo 'selected'; ?>>🏸 แบดมินตัน</option>
                            <option value="ฟุตบอล" <?php if($sport=='ฟุตบอล' || $sport=='ฟุตบอล / ฟุตซอล') echo 'selected'; ?>>⚽ ฟุตบอล / ฟุตซอล</option>
                            <option value="บาสเกตบอล" <?php if($sport=='บาสเกตบอล') echo 'selected'; ?>>🏀 บาสเกตบอล</option>
                            <option value="วิ่ง" <?php if($sport=='วิ่ง' || $sport=='วิ่ง / ปั่นจักรยาน') echo 'selected'; ?>>🏃 วิ่ง / มินิมาราทอน</option>
                            <option value="ว่ายน้ำ" <?php if($sport=='ว่ายน้ำ') echo 'selected'; ?>>🏊 ว่ายน้ำ</option>
                            <option value="เทนนิส" <?php if($sport=='เทนนิส') echo 'selected'; ?>>🎾 เทนนิส</option>
                        </select>
                    </div>

                    <!-- Submit & Reset Buttons -->
                    <div class="flex gap-2 shrink-0 flex-wrap">
                        <button type="submit" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold px-6 py-3 rounded-2xl text-xs shadow-md shadow-blue-500/20 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-magnifying-glass"></i> ค้นหาแมตช์
                        </button>

                        <?php if ($has_location): ?>
                            <button type="button" onclick="clearLocation()" class="bg-amber-50 hover:bg-amber-100 text-amber-700 px-4 py-3 rounded-2xl text-xs font-semibold transition border border-amber-200 flex items-center justify-center gap-1.5 shadow-sm">
                                <i class="fa-solid fa-location-dot"></i> ล้างพิกัดใกล้ฉัน
                            </button>
                        <?php else: ?>
                            <button type="button" onclick="getLocationAndSearch()" class="bg-blue-50 hover:bg-blue-100 text-blue-700 px-4 py-3 rounded-2xl text-xs font-semibold transition border border-blue-200 flex items-center justify-center gap-1.5 shadow-sm">
                                <i class="fa-solid fa-location-crosshairs"></i> ค้นหาใกล้ฉัน
                            </button>
                        <?php endif; ?>

                        <?php if (!empty($search) || !empty($sport) || $has_location): ?>
                            <a href="search-matches.php" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-3 rounded-2xl text-xs font-semibold transition border border-slate-200 flex items-center justify-center">
                                ล้างค่าทั้งหมด
                            </a>
                        <?php endif; ?>
                    </div>

                </form>

                <!-- Quick Filter Sport Chips Bar -->
                <div class="flex items-center gap-2 overflow-x-auto custom-scrollbar pt-2 border-t border-slate-100">
                    <span class="text-[11px] font-semibold text-slate-400 shrink-0">แท็กกีฬาฮิต:</span>
                    <a href="search-matches.php" class="px-3.5 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap transition duration-200 <?php echo empty($sport) ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                        🌟 ทั้งหมด
                    </a>
                    <a href="search-matches.php?sport=แบดมินตัน" class="px-3.5 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap transition duration-200 <?php echo ($sport=='แบดมินตัน') ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                        🏸 แบดมินตัน
                    </a>
                    <a href="search-matches.php?sport=ฟุตบอล" class="px-3.5 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap transition duration-200 <?php echo ($sport=='ฟุตบอล') ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                        ⚽ ฟุตบอล
                    </a>
                    <a href="search-matches.php?sport=บาสเกตบอล" class="px-3.5 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap transition duration-200 <?php echo ($sport=='บาสเกตบอล') ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                        🏀 บาสเกตบอล
                    </a>
                    <a href="search-matches.php?sport=วิ่ง" class="px-3.5 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap transition duration-200 <?php echo ($sport=='วิ่ง') ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                        🏃 วิ่ง
                    </a>
                    <a href="search-matches.php?sport=ว่ายน้ำ" class="px-3.5 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap transition duration-200 <?php echo ($sport=='ว่ายน้ำ') ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                        🏊 ว่ายน้ำ
                    </a>
                </div>

            </div>

            <!-- Search Results Summary Header -->
            <div class="flex items-center justify-between px-1">
                <p class="text-xs font-semibold text-slate-600">
                    พบทั้งหมด <span class="text-blue-600 font-bold text-sm"><?php echo $total_found; ?></span> รายการกิจกรรม
                    <?php if (!empty($search)): ?>
                        สำหรับคำค้น "<span class="text-slate-900 font-bold"><?php echo htmlspecialchars($search); ?></span>"
                    <?php endif; ?>
                </p>
                <span class="text-[11px] text-slate-400">เรียงตามวันที่ล่าสุด</span>
            </div>

            <!-- Match Cards Container -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <?php if ($total_found > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($result)): 
                        $match_id   = $row['id'];
                        $is_owner   = ($row['user_id'] == $user_id);
                        $my_status  = $row['my_status'] ?? null;
                        $is_joined  = ($my_status === 'approved');
                        $is_pending = ($my_status === 'pending');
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

                        // สมาชิกของแมตช์นี้สำหรับ Avatar Stack (เฉพาะ approved)
                        $members = $members_by_match[$match_id] ?? [];
                    ?>
                        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm hover:shadow-md border-slate-200 transition duration-300 flex flex-col justify-between space-y-4">
                            
                            <div>
                                <!-- Card Header: Sport Badge & Status Tag -->
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <span class="text-xs px-3 py-1 rounded-full font-semibold border border-solid <?php echo $chip_badge; ?>">
                                        <?php echo htmlspecialchars($sport_name); ?>
                                    </span>

                                    <!-- Hot / Status Badges & Distance -->
                                    <div class="flex items-center gap-1.5 flex-wrap justify-end">
                                        <?php if ($has_location && isset($row['distance'])): ?>
                                            <?php if ($row['distance'] !== null): ?>
                                                <span class="inline-flex items-center gap-1 text-[11px] bg-blue-50 text-blue-600 font-bold px-2.5 py-0.5 rounded-full border border-blue-200 shadow-sm">
                                                    <i class="fa-solid fa-location-arrow text-[9px]"></i> <?php echo $row['distance']; ?> กม.
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 text-[11px] bg-slate-50 text-slate-400 px-2.5 py-0.5 rounded-full border border-slate-200">
                                                    <i class="fa-solid fa-location-dot text-[9px]"></i> ไม่ระบุพิกัด
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if ($available == 1 && !$is_full && !$is_joined && !$is_owner): ?>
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
                                        <?php elseif ($is_pending): ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] bg-amber-50 text-amber-700 font-semibold px-2.5 py-0.5 rounded-full border border-amber-200">
                                                ⏳ รอการอนุมัติ
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 text-[11px] bg-emerald-50 text-emerald-600 font-semibold px-2.5 py-0.5 rounded-full border border-emerald-200">
                                                🟢 เปิดรับสมัคร
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Title & Icon -->
                                <div class="flex items-start gap-3.5 mb-3">
                                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr <?php echo $icon_bg; ?> text-white flex items-center justify-center font-bold text-2xl shadow-md shrink-0">
                                        <?php echo $icon; ?>
                                    </div>
                                    <div>
                                        <a href="match-detail.php?id=<?php echo $match_id; ?>" class="font-bold text-slate-900 text-base hover:text-blue-600 transition line-clamp-1">
                                            <?php echo htmlspecialchars($row['title']); ?>
                                        </a>
                                        <p class="text-xs text-slate-400 mt-0.5">
                                            สร้างโดย <a href="view-profile.php?id=<?php echo $row['user_id']; ?>" class="font-medium text-slate-600 hover:text-blue-600 hover:underline transition"><?php echo htmlspecialchars($row['fullname']); ?></a>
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
                                    
                                    <!-- Avatar Stack of Members -->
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
                                            <a href="view-profile.php?id=<?php echo $m_data['user_id']; ?>" class="w-8 h-8 rounded-full overflow-hidden <?php echo $bg; ?> text-white font-bold text-xs flex items-center justify-center border-2 border-white shadow-sm -ml-2.5 first:ml-0 hover:opacity-85 transition" title="<?php echo htmlspecialchars($m_name); ?> (คลิกเพื่อดูโปรไฟล์)">
                                                <?php if (!empty($m_img) && file_exists($m_img)): ?>
                                                    <img src="<?php echo htmlspecialchars($m_img); ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <?php echo mb_substr(htmlspecialchars($m_name), 0, 1, 'UTF-8'); ?>
                                                <?php endif; ?>
                                            </a>
                                        <?php endforeach; ?>

                                        <?php if ($extra_count > 0): ?>
                                            <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center border-2 border-white shadow-sm -ml-2.5">
                                                +<?php echo $extra_count; ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (empty($members)): ?>
                                            <span class="text-xs text-slate-400 font-light pl-1">ยังไม่มีคนเข้าร่วม</span>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div class="flex items-center gap-2" id="search-action-<?php echo $match_id; ?>">
                                        <a href="match-detail.php?id=<?php echo $match_id; ?>" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3.5 py-2 rounded-xl text-xs font-semibold transition">
                                            รายละเอียด
                                        </a>

                                        <?php if ($is_owner): ?>
                                            <button onclick="confirmDelete(<?php echo $match_id; ?>)" 
                                                    class="bg-red-50 hover:bg-red-100 text-red-600 px-3 py-2 rounded-xl text-xs font-semibold transition border border-red-100">
                                                🗑️ ลบ
                                            </button>
                                        <?php elseif ($is_joined): ?>
                                            <button onclick="ajaxLeaveMatchCard(<?php echo $match_id; ?>, 'search-action-<?php echo $match_id; ?>')" 
                                                    class="bg-red-50 hover:bg-red-100 text-red-600 px-3.5 py-2 rounded-xl text-xs font-semibold transition border border-red-100 cursor-pointer">
                                                🚪 ออกจากห้อง
                                        <?php elseif ($is_pending): ?>
                                            <a href="leave-match.php?id=<?php echo $match_id; ?>" 
                                               onclick="return confirm('ต้องการยกเลิกคำขอเข้าร่วมใช่หรือไม่?');"
                                               class="bg-amber-50 hover:bg-red-50 text-amber-700 hover:text-red-600 px-3.5 py-2 rounded-xl text-xs font-semibold transition border border-amber-200 hover:border-red-200 flex items-center gap-1">
                                                <i class="fa-solid fa-xmark"></i> ยกเลิกคำขอ
                                            </a>
                                        <?php elseif ($is_full): ?>
                                            <button class="bg-slate-100 text-slate-400 px-4 py-2 rounded-xl text-xs font-semibold cursor-not-allowed border border-slate-200" disabled>
                                                ทีมเต็ม
                                            </button>
                                        <?php else: ?>
                                            <a href="join-match.php?id=<?php echo $match_id; ?>" 
                                               class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2 rounded-xl text-xs font-semibold transition shadow-md shadow-blue-500/20">
                                                🤝 เข้าร่วม
                                            </a>
                                        <?php endif; ?>
                                    </div>

                                </div>

                            </div>

                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-span-full text-center py-16 bg-white rounded-3xl border border-slate-200/80 shadow-sm space-y-3">
                        <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center text-3xl mx-auto shadow-inner border border-blue-100">
                            🔍
                        </div>
                        <h3 class="text-base font-bold text-slate-800">ไม่พบกิจกรรมที่ตรงกับการค้นหา</h3>
                        <p class="text-slate-400 text-xs max-w-sm mx-auto">ลองเปลี่ยนคำค้นหา หรือเลือกหมวดหมู่กีฬาประเภทอื่นเพื่อค้นหากิจกรรมอีกครั้ง</p>
                        <a href="search-matches.php" class="inline-block bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-5 py-2.5 rounded-xl transition mt-2">
                            🔄 แสดงกิจกรรมทั้งหมด
                        </a>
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
                <a href="search-matches.php" class="p-3 rounded-2xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 transition-all duration-200">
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
    function getLocationAndSearch() {
        if (!navigator.geolocation) {
            Swal.fire({
                icon: 'error',
                title: 'ไม่รองรับ GPS',
                text: 'เบราว์เซอร์ของคุณไม่รองรับการดึงข้อมูลตำแหน่งที่ตั้ง',
                confirmButtonColor: '#2563eb',
                customClass: { popup: 'rounded-3xl' }
            });
            return;
        }

        Swal.fire({
            title: 'กำลังดึงตำแหน่งพิกัด...',
            text: 'กรุณาอนุญาตการเข้าถึงสิทธิ์ GPS บนเบราว์เซอร์ของคุณ',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            },
            customClass: { popup: 'rounded-3xl' }
        });

        navigator.geolocation.getCurrentPosition(
            function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                
                const urlParams = new URLSearchParams(window.location.search);
                urlParams.set('my_lat', lat);
                urlParams.set('my_lng', lng);
                
                window.location.href = 'search-matches.php?' + urlParams.toString();
            },
            function(error) {
                let errMsg = 'ไม่สามารถดึงตำแหน่งที่ตั้งของคุณได้';
                if (error.code === error.PERMISSION_DENIED) {
                    errMsg = 'คุณได้ปฏิเสธสิทธิ์การเข้าถึงตำแหน่งที่ตั้ง กรุณาเปิดสิทธิ์ GPS ในการตั้งค่าเบราว์เซอร์';
                }
                Swal.fire({
                    icon: 'warning',
                    title: 'ดึงพิกัดไม่สำเร็จ',
                    text: errMsg,
                    confirmButtonColor: '#2563eb',
                    customClass: { popup: 'rounded-3xl' }
                });
            },
            {
                enableHighAccuracy: true,
                timeout: 8000,
                maximumAge: 0
            }
        );
    }

    function clearLocation() {
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.delete('my_lat');
        urlParams.delete('my_lng');
        window.location.href = 'search-matches.php?' + urlParams.toString();
    }

    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 1800,
        timerProgressBar: true
    });

    // ⚡ AJAX เข้าร่วมกิจกรรมจากการ์ดค้นหา
    function ajaxJoinMatchCard(matchId, containerId) {
        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = `<button class="bg-amber-50 text-amber-700 px-3.5 py-2 rounded-xl text-xs font-semibold cursor-pointer border border-amber-200">⏳ กำลังส่งคำขอ...</button>`;
        }
        fetch(`join-match.php?id=${matchId}&ajax=1`)
            .then(res => res.json())
            .then(data => {
                if (container) {
                    container.innerHTML = `
                        <a href="match-detail.php?id=${matchId}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3.5 py-2 rounded-xl text-xs font-semibold transition">
                            รายละเอียด
                        </a>
                        <button onclick="ajaxLeaveMatchCard(${matchId}, '${containerId}')" class="bg-amber-50 hover:bg-red-50 text-amber-700 hover:text-red-600 px-3.5 py-2 rounded-xl text-xs font-semibold transition border border-amber-200 hover:border-red-200 flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-xmark"></i> ยกเลิกคำขอ
                        </button>
                    `;
                }
                Toast.fire({
                    icon: 'success',
                    title: 'ส่งคำขอเข้าร่วมเรียบร้อยแล้ว'
                });
            })
            .catch(err => {
                console.error(err);
                window.location.reload();
            });
    }

    // ⚡ AJAX ยกเลิกคำขอหรือออกจากกิจกรรมจากการ์ดค้นหา
    function ajaxLeaveMatchCard(matchId, containerId) {
        Swal.fire({
            title: 'ยกเลิกการเข้าร่วม?',
            text: 'ต้องการยกเลิกคำขอหรือออกจากกิจกรรมนี้ใช่หรือไม่?',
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
                        const container = document.getElementById(containerId);
                        if (container) {
                            container.innerHTML = `
                                <a href="match-detail.php?id=${matchId}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3.5 py-2 rounded-xl text-xs font-semibold transition">
                                    รายละเอียด
                                </a>
                                <button onclick="ajaxJoinMatchCard(${matchId}, '${containerId}')" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2 rounded-xl text-xs font-semibold transition shadow-md shadow-blue-500/20 cursor-pointer">
                                    🤝 เข้าร่วม
                                </button>
                            `;
                        }
                        Toast.fire({
                            icon: 'info',
                            title: 'ยกเลิกคำขอเข้าร่วมแล้ว'
                        });
                    })
                    .catch(err => {
                        console.error(err);
                        window.location.reload();
                    });
            }
        });
    }
    </script>

</body>
</html>