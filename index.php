<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_fullname = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'ผู้ใช้งาน';

// 1. ดึงรายการกิจกรรมทั้งหมด พร้อมข้อมูลชื่อผู้สร้าง
$matches_sql = "SELECT m.*, u.fullname 
                FROM matches m 
                LEFT JOIN users u ON m.user_id = u.id 
                ORDER BY m.id DESC";
$matches_result = mysqli_query($conn, $matches_sql);

// 2. นับจำนวนกิจกรรมจริงที่ดึงได้จาก Query
$total_matches = ($matches_result) ? mysqli_num_rows($matches_result) : 0;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - หน้าแรกผู้ใช้งาน</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts: Prompt -->
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Prompt', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex text-gray-800 relative overflow-x-hidden">

    <!-- Background Decorative Light Effects -->
    <div class="fixed -top-20 -left-20 w-96 h-96 bg-blue-400/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="fixed top-1/2 -right-20 w-96 h-96 bg-indigo-400/15 rounded-full blur-3xl pointer-events-none"></div>

    <!-- 1. Sidebar ฝั่งซ้าย -->
    <aside class="w-64 bg-white/80 backdrop-blur-xl border-r border-slate-200/80 flex flex-col justify-between h-screen sticky top-0 shrink-0 z-20">
        <div>
            <!-- Logo -->
            <div class="p-6 flex items-center gap-3 border-b border-slate-100">
                <div class="bg-gradient-to-tr from-blue-600 to-indigo-600 text-white p-2.5 rounded-2xl font-bold text-xl shadow-md shadow-blue-500/20">FB</div>
                <span class="text-xl font-bold text-gray-900 tracking-wide">FitBuddy</span>
            </div>

            <!-- Menu Links -->
            <nav class="p-4 space-y-1.5">
                <a href="index.php" class="flex items-center gap-3 px-4 py-3 bg-blue-600 text-white font-medium rounded-2xl shadow-lg shadow-blue-500/25 transition">
                    <span>🏠</span> หน้าแรก (Dashboard)
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-100/80 font-medium rounded-2xl transition">
                    <span>🔍</span> ค้นหาและเข้าร่วม
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-100/80 font-medium rounded-2xl transition">
                    <span>📅</span> ตารางนัดหมาย
                </a>
            </nav>
        </div>

        <!-- User Info & Logout -->
        <div class="p-4 border-t border-slate-100 bg-slate-50/60 m-3 rounded-2xl backdrop-blur-md">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-bold text-sm shadow-md shrink-0">
                    <?= mb_substr($user_fullname, 0, 1, "UTF-8"); ?>
                </div>
                <div class="overflow-hidden">
                    <p class="text-[10px] text-slate-400 font-light uppercase tracking-wider">เข้าสู่ระบบโดย</p>
                    <p class="text-sm font-semibold text-slate-800 truncate"><?= htmlspecialchars($user_fullname); ?></p>
                </div>
            </div>
            <a href="logout.php" class="flex items-center justify-center gap-2 w-full py-2.5 px-3 bg-red-50 hover:bg-red-100 text-red-600 font-medium rounded-xl text-xs transition duration-200">
                <span>🚪</span> ออกจากระบบ
            </a>
        </div>
    </aside>

    <!-- 2. Main Content ฝั่งขวา -->
    <main class="flex-1 p-6 sm:p-10 overflow-y-auto relative z-10 space-y-8">
        
        <!-- Top Banner Gradient -->
        <div class="bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 rounded-3xl p-8 text-white shadow-xl shadow-blue-500/10 relative overflow-hidden flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6">
            <div class="relative z-10 space-y-2">
                <span class="bg-white/20 text-white text-xs px-3.5 py-1.5 rounded-full font-medium inline-block backdrop-blur-md">
                    ⚽ หาเพื่อนเล่นกีฬา สังคมสุขภาพดี
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">ยินดีต้อนรับสู่ FitBuddy 👋</h1>
                <p class="text-blue-100 text-xs sm:text-sm font-light">วันนี้นัดเล่นกีฬาหรือหาเพื่อนออกกำลังกายประเภทไหนดี?</p>
            </div>
            
            <a href="create-match.php" class="relative z-10 inline-flex items-center gap-2 bg-white text-blue-600 hover:bg-blue-50 font-semibold px-6 py-3.5 rounded-2xl shadow-lg transition duration-200 transform hover:-translate-y-0.5 shrink-0 text-sm">
                <span>✨</span> + สร้างกิจกรรมนัดหมาย
            </a>

            <!-- BG Circle Decor -->
            <div class="absolute -top-12 -right-12 w-48 h-48 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute -bottom-12 -left-12 w-48 h-48 bg-blue-400/20 rounded-full blur-2xl pointer-events-none"></div>
        </div>

        <!-- Stat Cards Section -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <!-- Card 1 -->
            <div class="bg-white/80 backdrop-blur-xl p-5 rounded-3xl shadow-sm border border-slate-200/70 flex items-center gap-4">
                <div class="bg-blue-50 text-blue-600 p-3.5 rounded-2xl text-2xl">
                    🏆
                </div>
                <div>
                    <p class="text-xs text-slate-400 font-medium">กิจกรรมทั้งหมด</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-0.5"><?= $total_matches ?> <span class="text-xs font-normal text-slate-500">ห้อง</span></h3>
                </div>
            </div>

            <!-- Card 2 -->
            <div class="bg-white/80 backdrop-blur-xl p-5 rounded-3xl shadow-sm border border-slate-200/70 flex items-center gap-4">
                <div class="bg-emerald-50 text-emerald-600 p-3.5 rounded-2xl text-2xl">
                    ⚽
                </div>
                <div>
                    <p class="text-xs text-slate-400 font-medium">แมตช์กำลังเปิดรับ</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-0.5"><?= $total_matches ?> <span class="text-xs font-normal text-slate-500">รายการ</span></h3>
                </div>
            </div>

            <!-- Card 3 -->
            <div class="bg-white/80 backdrop-blur-xl p-5 rounded-3xl shadow-sm border border-slate-200/70 flex items-center gap-4">
                <div class="bg-indigo-50 text-indigo-600 p-3.5 rounded-2xl text-2xl">
                    🤝
                </div>
                <div>
                    <p class="text-xs text-slate-400 font-medium">คอมมูนิตี้ FitBuddy</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-0.5">พร้อมลุย</h3>
                </div>
            </div>
        </div>

        <!-- Section List กิจกรรม -->
        <div class="space-y-5">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                    🎯 กิจกรรมนัดเล่นกีฬา
                </h2>
            </div>

            <!-- ตรวจสอบหากไม่มีข้อมูล ให้แสดง Empty State -->
            <?php if ($total_matches == 0): ?>
                <div class="bg-white/80 backdrop-blur-xl rounded-3xl p-10 text-center border border-slate-200/70 shadow-sm max-w-lg mx-auto my-4">
                    <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4 shadow-inner">
                        🏃‍♂️
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 mb-1">ยังไม่มีการสร้างกิจกรรมในขณะนี้</h3>
                    <p class="text-slate-400 text-xs sm:text-sm mb-6 font-light">มาเป็นคนแรกที่เปิดแมตช์สร้างมิตรภาพ บนสนามออกกำลังกายกันเลย!</p>
                    <a href="create-match.php" class="inline-flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-medium px-6 py-3 rounded-xl shadow-lg shadow-blue-500/25 transition">
                        🚀 เริ่มสร้างกิจกรรมแรกกันเลย!
                    </a>
                </div>

            <!-- แสดงรายการการ์ดกิจกรรมเมื่อมีข้อมูล -->
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <?php while($row = mysqli_fetch_assoc($matches_result)): ?>
                        <?php 
                            // เช็กดึงค่า วันที่ และ เวลา รองรับหลายชื่อคอลัมน์
                            $match_date = $row['event_date'] ?? $row['date'] ?? $row['match_date'] ?? '-';
                            $match_time = $row['event_time'] ?? $row['time'] ?? $row['match_time'] ?? '-';
                        ?>
                        <div class="bg-white/90 backdrop-blur-xl rounded-3xl p-6 border border-slate-200/70 shadow-sm hover:shadow-md transition duration-200 flex flex-col justify-between space-y-4">
                            <div>
                                <div class="flex justify-between items-start mb-3">
                                    <span class="bg-blue-50 text-blue-600 text-xs px-3 py-1 rounded-full font-semibold border border-blue-100">
                                        <?= htmlspecialchars($row['sport_type'] ?? 'กีฬา'); ?>
                                    </span>
                                    <span class="text-xs text-slate-400">
                                        โดย <?= htmlspecialchars($row['fullname'] ?? 'ผู้ใช้งาน'); ?>
                                    </span>
                                </div>
                                <h3 class="font-bold text-slate-800 text-base mb-2 line-clamp-1"><?= htmlspecialchars($row['title'] ?? ''); ?></h3>
                                <div class="space-y-1.5 text-xs text-slate-500">
                                    <p class="flex items-center gap-2">📍 <?= htmlspecialchars($row['location'] ?? '-'); ?></p>
                                    <p class="flex items-center gap-2">📅 <?= htmlspecialchars($match_date); ?> เวลา <?= htmlspecialchars($match_time); ?> น.</p>
                                    <p class="flex items-center gap-2">👥 รับ <?= htmlspecialchars($row['max_players'] ?? '0'); ?> คน</p>
                                </div>
                            </div>
                            
                            <!-- เปลี่ยนเป็นลิงก์ส่งไปหน้า match-detail.php -->
                            <a href="match-detail.php?id=<?= $row['id']; ?>" 
                               class="block text-center w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-xl text-xs transition duration-200 shadow-md shadow-blue-500/20">
                                ดูรายละเอียด / เข้าร่วม
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>

        </div>

    </main>

</body>
</html>