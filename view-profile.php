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

$current_user_id = $_SESSION['user_id'];
$fullname         = $_SESSION['fullname'];

// รับ ID ของผู้ใช้ที่ต้องการดูโปรไฟล์
$target_user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ถ้ากดดูโปรไฟล์ตัวเอง ให้เด้งไปหน้าจัดการโปรไฟล์ส่วนตัว
if ($target_user_id === $current_user_id) {
    header("Location: profile.php");
    exit();
}

// ดึงข้อมูลรูปโปรไฟล์ผู้ใช้ปัจจุบัน (สำหรับ Sidebar)
$stmt_curr_user = mysqli_prepare($conn, "SELECT profile_img FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_curr_user, "i", $current_user_id);
mysqli_stmt_execute($stmt_curr_user);
$curr_user_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_curr_user));
$my_profile_img = $curr_user_data['profile_img'] ?? '';

// ดึงข้อมูลสมาชิกที่เราต้องการดู (Target User)
$stmt_target = mysqli_prepare($conn, "SELECT fullname, email, phone, favorite_sport, skill_level, location, bio, profile_img, created_at FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_target, "i", $target_user_id);
mysqli_stmt_execute($stmt_target);
$target_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_target));

// ถ้าไม่พบผู้ใช้ในระบบ
if (!$target_user) {
    header("Location: dashboard.php");
    exit();
}

// นับจำนวนแมตช์ที่สมาชิกคนนี้เคยสร้าง (Host)
$stmt_created_count = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM matches WHERE user_id = ?");
mysqli_stmt_bind_param($stmt_created_count, "i", $target_user_id);
mysqli_stmt_execute($stmt_created_count);
$created_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_created_count))['total'];

// นับจำนวนแมตช์ที่สมาชิกคนนี้เคยเข้าร่วม (Joined)
$stmt_joined_count = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM match_members WHERE user_id = ?");
mysqli_stmt_bind_param($stmt_joined_count, "i", $target_user_id);
mysqli_stmt_execute($stmt_joined_count);
$joined_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_joined_count))['total'];

// 🤝 ดึงสถานะความเป็นเพื่อนกับสมาชิกคนนี้
$friend_status = 'none'; // none, pending_sent, pending_received, accepted
$stmt_friend = mysqli_prepare($conn, "SELECT user_id, friend_id, status FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
mysqli_stmt_bind_param($stmt_friend, "iiii", $current_user_id, $target_user_id, $target_user_id, $current_user_id);
mysqli_stmt_execute($stmt_friend);
$friend_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_friend));

if ($friend_row) {
    if ($friend_row['status'] === 'accepted') {
        $friend_status = 'accepted';
    } elseif ($friend_row['user_id'] == $current_user_id) {
        $friend_status = 'pending_sent';
    } else {
        $friend_status = 'pending_received';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - โปรไฟล์ของ <?php echo htmlspecialchars($target_user['fullname']); ?></title>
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
                    <a href="dashboard.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-chart-simple text-lg w-5 text-center opacity-85"></i> หน้าแรก (Dashboard)
                    </a>
                    <a href="search-matches.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-magnifying-glass text-lg w-5 text-center opacity-85"></i> ค้นหาและเข้าร่วม
                    </a>
                    <a href="my-matches.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-regular fa-calendar-days text-lg w-5 text-center opacity-85"></i> ตารางนัดหมาย
                    </a>
                    <a href="chat.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-regular fa-comments text-lg w-5 text-center opacity-85"></i> แชทส่วนตัว
                    </a>
                    <a href="friends.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-user-group text-lg w-5 text-center opacity-85"></i> เพื่อนของฉัน
                    </a>
                    <a href="history.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
                        <i class="fa-solid fa-clock-rotate-left text-lg w-5 text-center opacity-85"></i> ประวัติการเล่น
                    </a>
                    <a href="profile.php" class="flex items-center gap-3 text-slate-600 hover:bg-slate-100/80 px-4 py-3 rounded-2xl font-medium transition duration-200">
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

        <main class="flex-1 flex flex-col overflow-y-auto p-4 md:p-8 pb-24 md:pb-8">
            
            <div class="max-w-5xl mx-auto w-full space-y-6 animate-fade-in-up">
                
                <!-- Back Button Header -->
                <div class="flex items-center justify-between">
                    <button onclick="history.back()" class="inline-flex items-center gap-2 text-slate-600 dark:text-slate-300 hover:text-slate-900 font-semibold text-xs bg-white dark:bg-slate-900 px-4 py-2.5 rounded-xl border border-slate-200/80 dark:border-slate-800 shadow-sm transition">
                        ← ย้อนกลับ
                    </button>

                    <button onclick="toggleTheme()" class="hover-btn p-2 bg-white dark:bg-slate-900 hover:bg-slate-50 text-slate-700 dark:text-slate-200 rounded-xl border border-slate-200/80 dark:border-slate-800 shadow-sm transition flex items-center gap-1.5 text-xs font-semibold">
                        <span class="theme-toggle-icon text-base">🌙</span>
                        <span class="theme-toggle-text hidden sm:inline">โหมดมืด</span>
                    </button>
                </div>

                <!-- 2-Column Grid Layout (Tinder Card Left, Details Right) -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                    
                    <!-- 📸 Column 1: Tinder Card & Controls (5 Cols) -->
                    <div class="md:col-span-5 flex flex-col items-center gap-5 w-full max-w-sm mx-auto">
                        
                        <!-- Tinder Card -->
                        <div class="aspect-[3/4.2] w-full rounded-3xl overflow-hidden relative shadow-2xl border border-slate-200 dark:border-slate-800 bg-slate-900 group select-none transition-all duration-300 hover:shadow-3xl">
                            
                            <!-- Stories / Photo indicators at the top -->
                            <?php
                            $photos = [];
                            if (!empty($target_user['profile_img']) && file_exists($target_user['profile_img'])) {
                                $photos[] = $target_user['profile_img'];
                            } else {
                                $photos[] = 'placeholder';
                            }
                            
                            $res_gallery = mysqli_query($conn, "SELECT photo_path FROM user_photos WHERE user_id = '$target_user_id' ORDER BY created_at DESC");
                            if ($res_gallery) {
                                while($p_row = mysqli_fetch_assoc($res_gallery)) {
                                    if (file_exists($p_row['photo_path'])) {
                                        $photos[] = $p_row['photo_path'];
                                    }
                                }
                            }
                            ?>
                            <div class="absolute top-3 left-3 right-3 flex gap-1.5 z-30">
                                <?php for($i = 0; $i < count($photos); $i++): ?>
                                    <div class="h-1 flex-1 bg-black/20 dark:bg-white/20 rounded-full overflow-hidden backdrop-blur-sm">
                                        <div class="h-full bg-white transition-all duration-300 story-indicator" style="width: <?php echo $i === 0 ? '100%' : '0%'; ?>"></div>
                                    </div>
                                <?php endfor; ?>
                            </div>

                            <!-- Tap Zones overlay for navigation -->
                            <div class="absolute inset-0 flex z-20">
                                <div class="w-1/3 h-full cursor-w-resize" onclick="prevTinderPhoto(event)"></div>
                                <div class="w-2/3 h-full cursor-e-resize" onclick="nextTinderPhoto(event)"></div>
                            </div>

                            <!-- Photo Display -->
                            <div class="w-full h-full relative">
                                <img id="tinder-card-photo" src="" class="w-full h-full object-cover select-none pointer-events-none transition-all duration-300 transform scale-100">
                                
                                <!-- Text overlay at the bottom with dark gradient -->
                                <div class="absolute bottom-0 left-0 right-0 p-6 pt-24 bg-gradient-to-t from-slate-950 via-slate-950/60 to-transparent text-white z-10 space-y-2 pointer-events-none">
                                    <h2 class="text-2xl font-black tracking-tight drop-shadow-lg flex items-center gap-1.5">
                                        <?php echo htmlspecialchars($target_user['fullname']); ?>
                                        <span class="text-xs bg-blue-500 text-white font-bold px-2 py-0.5 rounded-full border border-blue-400/30">Active</span>
                                    </h2>
                                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                                        <span class="text-[10px] font-bold bg-white/20 border border-white/10 backdrop-blur-md px-2.5 py-0.5 rounded-full tracking-wider">
                                            ⚽ <?php echo htmlspecialchars($target_user['favorite_sport'] ?? 'ไม่ได้ระบุ'); ?>
                                        </span>
                                        <?php 
                                            $skill = $target_user['skill_level'] ?? 'Beginner';
                                            $skill_text = "🟢 มือใหม่";
                                            if ($skill === 'Intermediate') {
                                                $skill_text = "🟡 ปานกลาง";
                                            } elseif ($skill === 'Advanced') {
                                                $skill_text = "🔴 มือโปร";
                                            }
                                        ?>
                                        <span class="text-[10px] font-bold bg-white/20 border border-white/10 backdrop-blur-md px-2.5 py-0.5 rounded-full tracking-wider">
                                            🏆 <?php echo $skill_text; ?>
                                        </span>
                                        <span class="text-[10px] font-bold bg-white/20 border border-white/10 backdrop-blur-md px-2.5 py-0.5 rounded-full tracking-wider">
                                            📍 <?php echo htmlspecialchars($target_user['location'] ?? 'ไม่ได้ระบุ'); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Button: Chat Only -->
                        <div class="w-full pt-1">
                            <a href="chat.php?with=<?php echo $target_user_id; ?>" class="w-full py-3.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-2xl shadow-lg shadow-blue-500/25 flex items-center justify-center gap-2 text-xs sm:text-sm font-bold hover:scale-[1.02] active:scale-[0.98] transition-all text-white">
                                <i class="fa-regular fa-comments text-base"></i> ส่งข้อความแชท
                            </a>
                        </div>

                    </div>

                    <!-- 📝 Column 2: User Details (7 Cols) -->
                    <div class="md:col-span-7 space-y-5">
                        
                        <!-- Bio Card -->
                        <div class="glass-card border border-slate-200/80 rounded-3xl p-5 md:p-6 shadow-sm space-y-3">
                            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">💡 เกี่ยวกับผู้ใช้งาน (Bio)</h3>
                            <div class="text-sm text-slate-700 dark:text-slate-200 leading-relaxed min-h-[80px]">
                                <?php if (!empty($target_user['bio'])): ?>
                                    <?php echo nl2br(htmlspecialchars($target_user['bio'])); ?>
                                <?php else: ?>
                                    <span class="text-slate-400 italic">สมาชิกท่านนี้ยังไม่ได้เขียนคำแนะนำตัว</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Statistics Card -->
                        <div class="grid grid-cols-2 gap-4">
                            <div class="glass-card border border-slate-200/80 p-5 rounded-3xl shadow-sm text-center">
                                <span class="text-2xl font-black text-blue-600 block"><?php echo $created_count; ?></span>
                                <span class="text-xs font-semibold text-slate-400">กิจกรรมที่สร้าง (Host)</span>
                            </div>
                            <div class="glass-card border border-slate-200/80 p-5 rounded-3xl shadow-sm text-center">
                                <span class="text-2xl font-black text-indigo-600 block"><?php echo $joined_count; ?></span>
                                <span class="text-xs font-semibold text-slate-400">กิจกรรมที่เข้าร่วม</span>
                            </div>
                        </div>

                        <!-- Contact Channel Details -->
                        <div class="glass-card border border-slate-200/80 rounded-3xl p-5 md:p-6 shadow-sm space-y-4">
                            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">📞 ช่องทางการติดต่อ</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                
                                <div class="flex items-center gap-3 bg-slate-50 dark:bg-slate-900/50 p-3 rounded-2xl border border-slate-100 dark:border-slate-800">
                                    <span class="text-lg">📧</span>
                                    <div class="overflow-hidden">
                                        <span class="text-slate-400 block text-[9px] font-bold uppercase">อีเมล</span>
                                        <span class="font-semibold text-slate-800 dark:text-slate-200 truncate block text-xs"><?php echo htmlspecialchars($target_user['email']); ?></span>
                                    </div>
                                </div>
                                
                                <div class="flex items-center gap-3 bg-slate-50 dark:bg-slate-900/50 p-3 rounded-2xl border border-slate-100 dark:border-slate-800">
                                    <span class="text-lg">📞</span>
                                    <div>
                                        <span class="text-slate-400 block text-[9px] font-bold uppercase">เบอร์โทรศัพท์</span>
                                        <span class="font-semibold text-slate-800 dark:text-slate-200 block text-xs"><?php echo htmlspecialchars($target_user['phone'] ?? 'ไม่ได้ระบุ'); ?></span>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>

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

    <!-- JavaScript block for Tinder photo carousel navigation -->
    <script>
    const userPhotos = <?php echo json_encode($photos); ?>;
    const targetName = "<?php echo htmlspecialchars($target_user['fullname']); ?>";
    let currentPhotoIdx = 0;

    function renderTinderPhoto() {
        const imgEl = document.getElementById('tinder-card-photo');
        const photo = userPhotos[currentPhotoIdx];
        
        if (imgEl) {
            imgEl.style.opacity = '0.3';
            setTimeout(() => {
                if (photo === 'placeholder') {
                    imgEl.src = `https://api.dicebear.com/7.x/initials/svg?seed=${encodeURIComponent(targetName)}&radius=0`;
                } else {
                    imgEl.src = photo;
                }
                imgEl.style.opacity = '1';
            }, 100);
        }
        
        // Update story progress indicators
        const indicators = document.querySelectorAll('.story-indicator');
        indicators.forEach((ind, idx) => {
            if (idx === currentPhotoIdx) {
                ind.style.backgroundColor = '#ffffff';
                ind.style.opacity = '1';
            } else if (idx < currentPhotoIdx) {
                ind.style.backgroundColor = '#ffffff';
                ind.style.opacity = '0.5';
            } else {
                ind.style.backgroundColor = 'rgba(255, 255, 255, 0.2)';
                ind.style.opacity = '1';
            }
        });
    }

    function nextTinderPhoto(e) {
        if (e) e.stopPropagation();
        if (currentPhotoIdx < userPhotos.length - 1) {
            currentPhotoIdx++;
        } else {
            currentPhotoIdx = 0;
        }
        renderTinderPhoto();
    }

    function prevTinderPhoto(e) {
        if (e) e.stopPropagation();
        if (currentPhotoIdx > 0) {
            currentPhotoIdx--;
        } else {
            currentPhotoIdx = userPhotos.length - 1;
        }
        renderTinderPhoto();
    }

    // Initial render
    document.addEventListener('DOMContentLoaded', renderTinderPhoto);
    </script>
</body>
</html>