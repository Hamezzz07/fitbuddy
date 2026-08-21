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
$today    = date('Y-m-d');

// ดึงข้อมูลรูปโปรไฟล์ผู้ใช้ปัจจุบัน
$stmt_curr = mysqli_prepare($conn, "SELECT profile_img FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_curr, "i", $user_id);
mysqli_stmt_execute($stmt_curr);
$curr_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_curr));
$my_profile_img = $curr_user['profile_img'] ?? '';

// ดึงกิจกรรมที่ผ่านวันที่ปัจจุบันไปแล้ว หรือถูกกดสิ้นสุดแมตช์แล้ว (Completed)
$sql = "SELECT DISTINCT matches.*, users.fullname, users.profile_img AS host_img FROM matches 
        JOIN users ON matches.user_id = users.id 
        LEFT JOIN match_members ON matches.id = match_members.match_id 
        WHERE (matches.user_id = ? OR (match_members.user_id = ? AND match_members.status = 'approved'))
        AND (matches.status = 'completed' OR matches.match_date < ?)
        ORDER BY (CASE WHEN matches.status = 'completed' THEN 1 ELSE 2 END), matches.match_date DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iis", $user_id, $user_id, $today);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$total_history = mysqli_num_rows($result);

// ดึงสมาชิกแต่ละแมตช์สำหรับ Avatar Stack
$members_by_match = [];
$res_m_all = mysqli_query($conn, "SELECT mm.match_id, u.fullname, u.profile_img FROM match_members mm JOIN users u ON mm.user_id = u.id ORDER BY mm.joined_at ASC");
if ($res_m_all) {
    while($m_row = mysqli_fetch_assoc($res_m_all)) {
        $members_by_match[$m_row['match_id']][] = [
            'fullname'    => $m_row['fullname'],
            'profile_img' => $m_row['profile_img']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - ประวัติการเล่นกีฬา</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <?php require_once 'theme-script.php'; ?>
    <style>
        body { font-family: 'Kanit', sans-serif; }
        .glass-card {
            background: rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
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
                    <a href="search-matches.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-magnifying-glass text-lg w-5 text-center opacity-85"></i> ค้นหาและเข้าร่วม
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
                    <a href="history.php" class="flex items-center gap-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-4 py-3 rounded-2xl font-medium shadow-md shadow-blue-500/20">
                        <i class="fa-solid fa-clock-rotate-left text-lg w-5 text-center"></i> ประวัติการเล่น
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
            
            <div class="animate-fade-in-up flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">📜 ประวัติการออกกำลังกายที่ผ่านมา</h1>
                    <p class="text-xs text-slate-400 mt-1">สรุปประวัติกิจกรรมกีฬาที่คุณเข้าร่วมและเสร็จสิ้นแล้วทั้งหมด</p>
                </div>

                <button onclick="toggleTheme()" class="hover-btn p-3 bg-white hover:bg-slate-50 text-slate-700 rounded-2xl border border-slate-200/80 shadow-sm transition flex items-center gap-1.5 text-xs font-semibold shrink-0">
                    <span class="theme-toggle-icon text-base">🌙</span>
                    <span class="theme-toggle-text hidden sm:inline">โหมดมืด</span>
                </button>
            </div>

            <div class="animate-fade-in-up delay-100 glass-card border border-slate-200/80 rounded-3xl p-6 shadow-sm space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <span>🏆</span> บันทึกความสำเร็จสายสปอร์ต
                    </h2>
                    <span class="text-xs font-semibold bg-emerald-50 text-emerald-700 px-3 py-1 rounded-full border border-emerald-100">
                        เสร็จสิ้นแล้ว <?php echo $total_history; ?> แมตช์
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php if ($total_history > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($result)): 
                            $match_id   = $row['id'];
                            $sport_name = $row['sport_type'];
                            $members    = $members_by_match[$match_id] ?? [];
                        ?>
                            <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm hover:shadow-md transition duration-300 flex flex-col justify-between space-y-3">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs px-3 py-1 rounded-full font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                            <?php echo htmlspecialchars($sport_name); ?>
                                        </span>
                                        <span class="text-[11px] bg-emerald-50 text-emerald-600 font-semibold px-2.5 py-0.5 rounded-full border border-emerald-200">
                                            ✅ แมตช์จบแล้ว
                                        </span>
                                    </div>

                                    <h3 class="font-bold text-slate-800 text-base mb-1 line-clamp-1">
                                        <a href="match-detail.php?id=<?php echo $match_id; ?>" class="hover:text-blue-600 transition">
                                            <?php echo htmlspecialchars($row['title']); ?>
                                        </a>
                                    </h3>

                                    <div class="space-y-1 text-xs text-slate-500 bg-slate-50 p-3 rounded-2xl border border-slate-100">
                                        <p class="truncate">📍 <strong>สถานที่:</strong> <?php echo htmlspecialchars($row['location']); ?></p>
                                        <p>📅 <strong>วันที่เล่น:</strong> <?php echo date('d/m/Y', strtotime($row['match_date'])); ?></p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                                    <div class="flex items-center pl-2">
                                        <?php foreach(array_slice($members, 0, 3) as $m): ?>
                                            <div class="w-7 h-7 rounded-full overflow-hidden bg-blue-600 text-white font-bold text-[10px] flex items-center justify-center border-2 border-white shadow-sm -ml-2 first:ml-0">
                                                <?php if (!empty($m['profile_img']) && file_exists($m['profile_img'])): ?>
                                                    <img src="<?php echo htmlspecialchars($m['profile_img']); ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <?php echo mb_substr(htmlspecialchars($m['fullname']), 0, 1, 'UTF-8'); ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <a href="match-detail.php?id=<?php echo $match_id; ?>" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3.5 py-1.5 rounded-xl text-xs font-semibold transition">
                                        ดูรายละเอียด
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-span-full text-center py-12 bg-white rounded-3xl border border-slate-200/80 space-y-2">
                            <div class="w-14 h-14 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center text-2xl mx-auto">
                                📜
                            </div>
                            <h3 class="text-sm font-bold text-slate-700">ยังไม่มีประวัติการเล่นกีฬาที่ผ่านมา</h3>
                            <p class="text-slate-400 text-xs">กิจกรรมที่คุณเล่นเสร็จสิ้นแล้วจะมาแสดงอยู่ในหน้านี้</p>
                        </div>
                    <?php endif; ?>
                </div>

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

    <?php if (isset($_GET['completed']) && $_GET['completed'] == '1'): ?>
    <script>
        Swal.fire({
            title: '🏁 สิ้นสุดกิจกรรมสำเร็จ!',
            text: 'กิจกรรมนี้ถูกย้ายออกจากห้องเปิดรับสมัคร และบันทึกลงในประวัติการเล่นของคุณเรียบร้อยแล้ว',
            icon: 'success',
            confirmButtonText: 'ยอดเยี่ยม!',
            confirmButtonColor: '#10b981',
            customClass: { popup: 'rounded-3xl' }
        });
    </script>
    <?php endif; ?>

</body>
</html>