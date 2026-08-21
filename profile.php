<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once('connect.php');

// เช็กการล็อกอิน
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// บันทึกการแก้ไขข้อมูล
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname       = trim($_POST['fullname']);
    $email          = trim($_POST['email']);
    $favorite_sport = trim($_POST['favorite_sport']);
    $skill_level    = trim($_POST['skill_level']);
    $location       = trim($_POST['location']);
    $bio            = trim($_POST['bio']);

    // จัดการอัปโหลดรูปภาพ
    $profile_img = null;
    if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] === UPLOAD_ERR_OK) {
        $file_tmp   = $_FILES['profile_img']['tmp_name'];
        $file_name  = $_FILES['profile_img']['name'];
        $ext        = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed    = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($ext, $allowed)) {
            $new_file_name = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
            $upload_dir = 'uploads/';
            
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
                $profile_img = $upload_dir . $new_file_name;
            }
        } else {
            $error_msg = "รองรับเฉพาะไฟล์รูปภาพ (JPG, PNG, WEBP) เท่านั้น";
        }
    }

    // 📸 อัปโหลดรูปภาพแกลเลอรีเพิ่มเติม (Gallery Photos)
    if (isset($_FILES['gallery_photos']) && !empty($_FILES['gallery_photos']['name'][0])) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $upload_dir = 'uploads/gallery/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        foreach ($_FILES['gallery_photos']['name'] as $key => $g_name) {
            if ($_FILES['gallery_photos']['error'][$key] === UPLOAD_ERR_OK) {
                $tmp_name = $_FILES['gallery_photos']['tmp_name'][$key];
                $g_ext = strtolower(pathinfo($g_name, PATHINFO_EXTENSION));
                if (in_array($g_ext, $allowed)) {
                    $new_g_name = 'gallery_' . $user_id . '_' . time() . '_' . rand(1000,9999) . '.' . $g_ext;
                    if (move_uploaded_file($tmp_name, $upload_dir . $new_g_name)) {
                        $photo_path = $upload_dir . $new_g_name;
                        $ins_photo = mysqli_prepare($conn, "INSERT INTO user_photos (user_id, photo_path) VALUES (?, ?)");
                        mysqli_stmt_bind_param($ins_photo, "is", $user_id, $photo_path);
                        mysqli_stmt_execute($ins_photo);
                    }
                }
            }
        }
    }

    if (empty($error_msg)) {
        if ($profile_img) {
            $stmt = mysqli_prepare($conn, "UPDATE users SET fullname = ?, email = ?, favorite_sport = ?, skill_level = ?, location = ?, bio = ?, profile_img = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sssssssi", $fullname, $email, $favorite_sport, $skill_level, $location, $bio, $profile_img, $user_id);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE users SET fullname = ?, email = ?, favorite_sport = ?, skill_level = ?, location = ?, bio = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssssssi", $fullname, $email, $favorite_sport, $skill_level, $location, $bio, $user_id);
        }

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['fullname'] = $fullname; // อัปเดต Session ชื่อ
            $success_msg = "อัปเดตข้อมูลโปรไฟล์และแกลเลอรีเรียบร้อยแล้ว!";
        } else {
            $error_msg = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
        }
    }
}

// 🗑️ ลบรูปภาพแกลเลอรี
if (isset($_GET['delete_photo'])) {
    $photo_id = (int)$_GET['delete_photo'];
    $stmt_del_p = mysqli_prepare($conn, "SELECT photo_path FROM user_photos WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt_del_p, "ii", $photo_id, $user_id);
    mysqli_stmt_execute($stmt_del_p);
    $p_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_del_p));
    if ($p_row) {
        if (file_exists($p_row['photo_path'])) {
            unlink($p_row['photo_path']);
        }
        $del_p = mysqli_prepare($conn, "DELETE FROM user_photos WHERE id = ?");
        mysqli_stmt_bind_param($del_p, "i", $photo_id);
        mysqli_stmt_execute($del_p);
        header("Location: profile.php");
        exit();
    }
}

// ดึงข้อมูลผู้ใช้ปัจจุบัน
$stmt_get = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_get, "i", $user_id);
mysqli_stmt_execute($stmt_get);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_get));

// 🏆 คำนวณยศและเหรียญความเก๋าสายสปอร์ต (Sports Skill Rank)
$stmt_activity = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM match_members WHERE user_id = ?");
mysqli_stmt_bind_param($stmt_activity, "i", $user_id);
mysqli_stmt_execute($stmt_activity);
$user_activity_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_activity))['total'];

if ($user_activity_count >= 8) {
    $rank_title = "🥇 Legend";
    $rank_desc  = "ก๊วนสายโหดระดับตำนาน! ร่วมลงเล่นกีฬาไปแล้วกว่า $user_activity_count แมตช์";
    $rank_style = "bg-gradient-to-r from-amber-400 via-yellow-400 to-amber-500 text-slate-950 font-black border-amber-300 shadow-md shadow-amber-500/20";
} elseif ($user_activity_count >= 3) {
    $rank_title = "🥈 Pro Player";
    $rank_desc  = "สายลุยขาประจำ! เข้าร่วมและจัดแมตช์กีฬาไปแล้ว $user_activity_count ครั้ง";
    $rank_style = "bg-slate-800 text-white font-bold border-slate-700 shadow-sm";
} else {
    $rank_title = "🥉 Rookie Starter";
    $rank_desc  = "สายสุขภาพมือใหม่! ลงสนามออกกำลังกายสะสมสถิติแล้ว $user_activity_count ครั้ง";
    $rank_style = "bg-amber-100 text-amber-900 font-bold border-amber-200 shadow-sm";
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitBuddy - จัดการโปรไฟล์ส่วนตัว</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <?php require_once 'theme-script.php'; ?>
    <style>
        body { font-family: 'Kanit', sans-serif; }
        /* Smooth Entrance Animations */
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
<body class="bg-slate-100 text-slate-800 min-h-screen relative overflow-x-hidden">

    <div class="flex flex-col md:flex-row min-h-screen">
        
        <!-- Sidebar -->
        <aside class="w-64 bg-white border-r border-slate-200/80 p-6 hidden md:flex flex-col justify-between shrink-0">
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
                    <a href="profile.php" class="flex items-center gap-3 bg-blue-50 text-blue-600 px-4 py-3 rounded-2xl font-bold border border-blue-100 transition duration-200">
                        <i class="fa-solid fa-user-gear text-lg w-5 text-center"></i> จัดการโปรไฟล์
                    </a>
                </nav>
            </div>

            <a href="logout.php" class="text-center bg-red-50 hover:bg-red-100 text-red-600 py-2.5 rounded-xl text-xs font-semibold transition border border-red-100 flex items-center justify-center gap-2">
                <i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ
            </a>
        </aside>

        <!-- Main Form (Tinder Card Preview split layout) -->
        <main class="flex-1 p-4 md:p-8 max-w-6xl mx-auto w-full">
            
            <div class="animate-fade-in-up bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl p-6 md:p-8 shadow-sm space-y-8">
                
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-5">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">⚙️ จัดการโปรไฟล์ส่วนตัว</h1>
                        <p class="text-xs text-slate-400 mt-1">อัปเดตข้อมูล สถิติมิตรภาพกีฬา และรูปภาพโปรไฟล์ของคุณ</p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0 flex-wrap">
                        <button onclick="toggleTheme()" class="hover-btn p-3 bg-white dark:bg-slate-950 hover:bg-slate-50 text-slate-700 dark:text-slate-200 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-sm transition flex items-center gap-1.5 text-xs font-semibold">
                            <span class="theme-toggle-icon text-base">🌙</span>
                            <span class="theme-toggle-text hidden sm:inline">โหมดมืด</span>
                        </button>

                        <!-- 🏆 Skill Rank Badge Display Card -->
                        <div class="p-3 bg-slate-50 dark:bg-slate-950/60 rounded-2xl border border-slate-200/80 dark:border-slate-800 flex items-center gap-3">
                            <div class="px-3 py-1.5 rounded-full text-xs border <?php echo $rank_style; ?>">
                                <?php echo $rank_title; ?>
                            </div>
                            <div class="text-right">
                                <span class="text-xs font-bold text-slate-900 dark:text-white block"><?php echo $user_activity_count; ?> แมตช์</span>
                                <span class="text-[9px] text-slate-400">สถิติความเก๋า</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Split Grid Layout -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    
                    <!-- Left: Tinder Preview Card (5 cols) -->
                    <div class="lg:col-span-5 flex flex-col items-center gap-4 w-full max-w-sm mx-auto">
                        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider self-start flex items-center gap-1.5">
                            <span>👀</span> พรีวิวการ์ดของคุณ (Tinder Preview)
                        </h3>
                        
                        <!-- Tinder Card -->
                        <div class="aspect-[3/4.2] w-full rounded-3xl overflow-hidden relative shadow-2xl border border-slate-200 dark:border-slate-800 bg-slate-900 group select-none transition-all duration-300">
                            
                            <!-- Indicators container -->
                            <div class="absolute top-3 left-3 right-3 flex gap-1.5 z-30" id="tinder-preview-indicators">
                                <!-- Generated by JS -->
                            </div>

                            <!-- Tap zones -->
                            <div class="absolute inset-0 flex z-20">
                                <div class="w-1/3 h-full cursor-w-resize" onclick="prevTinderPhoto(event)"></div>
                                <div class="w-2/3 h-full cursor-e-resize" onclick="nextTinderPhoto(event)"></div>
                            </div>

                            <!-- Photo container -->
                            <div class="w-full h-full relative">
                                <img id="tinder-preview-photo" src="" class="w-full h-full object-cover select-none pointer-events-none transition-all duration-300">
                                
                                <!-- Bottom gradient text overlay -->
                                <div class="absolute bottom-0 left-0 right-0 p-6 pt-24 bg-gradient-to-t from-slate-950 via-slate-950/60 to-transparent text-white z-10 space-y-2 pointer-events-none">
                                    <h2 class="text-2xl font-black tracking-tight drop-shadow-lg flex items-center gap-1.5">
                                        <span id="tinder-preview-name"><?php echo htmlspecialchars($user['fullname']); ?></span>
                                    </h2>
                                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                                        <span class="text-[10px] font-bold bg-white/20 border border-white/10 backdrop-blur-md px-2.5 py-0.5 rounded-full tracking-wider" id="tinder-preview-sport">
                                            ⚽ <?php echo htmlspecialchars($user['favorite_sport'] ?? 'ไม่ได้ระบุ'); ?>
                                        </span>
                                        <?php 
                                            $skill = $user['skill_level'] ?? 'Beginner';
                                            $skill_text = "🟢 มือใหม่";
                                            if ($skill === 'Intermediate') {
                                                $skill_text = "🟡 ปานกลาง";
                                            } elseif ($skill === 'Advanced') {
                                                $skill_text = "🔴 มือโปร";
                                            }
                                        ?>
                                        <span class="text-[10px] font-bold bg-white/20 border border-white/10 backdrop-blur-md px-2.5 py-0.5 rounded-full tracking-wider" id="tinder-preview-skill">
                                            🏆 <?php echo $skill_text; ?>
                                        </span>
                                        <span class="text-[10px] font-bold bg-white/20 border border-white/10 backdrop-blur-md px-2.5 py-0.5 rounded-full tracking-wider" id="tinder-preview-location">
                                            📍 <?php echo htmlspecialchars($user['location'] ?? 'ไม่ได้ระบุ'); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <span class="text-[10px] text-slate-400 italic text-center">💡 แตะแถบฝั่งซ้าย/ขวาของการ์ดพรีวิว เพื่อตรวจเช็กรูปของคุณ</span>
                    </div>

                    <!-- Right: Edit Form (7 cols) -->
                    <div class="lg:col-span-7">
                        <form method="POST" enctype="multipart/form-data" class="space-y-6">
                            
                            <!-- ส่วนรูปโปรไฟล์ -->
                            <div class="flex flex-col sm:flex-row items-center gap-6 p-5 bg-gradient-to-tr from-slate-50 to-slate-100/50 dark:from-slate-900/40 dark:to-slate-900/10 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm">
                                <div class="relative w-24 h-24 rounded-full overflow-hidden border-4 border-white dark:border-slate-800 shadow-md bg-gradient-to-tr from-blue-500 to-indigo-600 text-white flex items-center justify-center font-bold text-3xl shrink-0 group">
                                    <?php if (!empty($user['profile_img']) && file_exists($user['profile_img'])): ?>
                                        <img id="preview-img" src="<?php echo htmlspecialchars($user['profile_img']); ?>" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                                    <?php else: ?>
                                        <span id="preview-initial" class="group-hover:scale-110 transition duration-500"><?php echo mb_substr(htmlspecialchars($user['fullname']), 0, 1, 'UTF-8'); ?></span>
                                        <img id="preview-img" class="w-full h-full object-cover hidden group-hover:scale-110 transition duration-500">
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1 space-y-2">
                                    <label class="block text-xs font-bold text-slate-800 dark:text-slate-200">รูปโปรไฟล์หลักของคุณ</label>
                                    <input type="file" name="profile_img" accept="image/*" onchange="previewAvatar(event)" class="text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 dark:file:bg-slate-800 file:text-blue-700 dark:file:text-blue-400 hover:file:bg-blue-100 cursor-pointer">
                                    <p class="text-[10px] text-slate-400">รองรับ JPG, PNG, WEBP (ขนาดไม่เกิน 2MB)</p>
                                </div>
                            </div>

                            <!-- Input Fields Grid -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">ชื่อ - นามสกุล</label>
                                    <input type="text" name="fullname" required value="<?php echo htmlspecialchars($user['fullname']); ?>" class="w-full bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 rounded-2xl px-4 py-3.5 focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 transition-all duration-200 text-sm">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">อีเมล</label>
                                    <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>" class="w-full bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 rounded-2xl px-4 py-3.5 focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 transition-all duration-200 text-sm">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">กีฬาที่ชอบเล่นที่สุด</label>
                                    <div class="relative">
                                        <select name="favorite_sport" class="w-full bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 rounded-2xl px-4 py-3.5 focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 transition-all duration-200 text-sm appearance-none cursor-pointer">
                                            <option value="ฟุตบอล" <?php echo ($user['favorite_sport'] == 'ฟุตบอล') ? 'selected' : ''; ?>>⚽ ฟุตบอล / ฟุตซอล</option>
                                            <option value="แบดมินตัน" <?php echo ($user['favorite_sport'] == 'แบดมินตัน') ? 'selected' : ''; ?>>🏸 แบดมินตัน</option>
                                            <option value="บาสเกตบอล" <?php echo ($user['favorite_sport'] == 'บาสเกตบอล') ? 'selected' : ''; ?>>🏀 บาสเกตบอล</option>
                                            <option value="วอลเลย์บอล" <?php echo ($user['favorite_sport'] == 'วอลเลย์บอล') ? 'selected' : ''; ?>>🏐 วอลเลย์บอล</option>
                                            <option value="เทนนิส" <?php echo ($user['favorite_sport'] == 'เทนนิส') ? 'selected' : ''; ?>>🎾 เทนนิส</option>
                                            <option value="วิ่ง" <?php echo ($user['favorite_sport'] == 'วิ่ง') ? 'selected' : ''; ?>>🏃 วิ่ง / มินิมาราทอน</option>
                                            <option value="ว่ายน้ำ" <?php echo ($user['favorite_sport'] == 'ว่ายน้ำ') ? 'selected' : ''; ?>>🏊 ว่ายน้ำ</option>
                                            <option value="อื่นๆ" <?php echo ($user['favorite_sport'] == 'อื่นๆ') ? 'selected' : ''; ?>>🎯 อื่นๆ</option>
                                        </select>
                                        <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none text-slate-400">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">ระดับฝีมือ</label>
                                    <div class="relative">
                                        <select name="skill_level" class="w-full bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 rounded-2xl px-4 py-3.5 focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 transition-all duration-200 text-sm appearance-none cursor-pointer">
                                            <option value="Beginner" <?php echo ($user['skill_level'] == 'Beginner') ? 'selected' : ''; ?>>🟢 มือใหม่ (Beginner)</option>
                                            <option value="Intermediate" <?php echo ($user['skill_level'] == 'Intermediate') ? 'selected' : ''; ?>>🟡 ปานกลาง (Intermediate)</option>
                                            <option value="Advanced" <?php echo ($user['skill_level'] == 'Advanced') ? 'selected' : ''; ?>>🔴 มือโปร (Advanced)</option>
                                        </select>
                                        <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none text-slate-400">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">📍 ย่าน / พิกัดเล่นกีฬาของคุณ (เช่น อ.เมืองมุกดาหาร, อ.คำชะอี)</label>
                                <input type="text" name="location" required value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>" placeholder="เช่น อ.เมืองมุกดาหาร, อ.คำชะอี, ริมโขง..." class="w-full bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 rounded-2xl px-4 py-3.5 focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 transition-all duration-200 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">แนะนำตัวเองสั้นๆ (Bio)</label>
                                <textarea name="bio" rows="3" placeholder="เช่น ชอบเล่นแบดมินตันช่วงเย็นหลังเลิกงาน หาเพื่อนตีคู่ครับ!" class="w-full bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 rounded-2xl p-4 focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 transition-all duration-200 text-sm"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>

                            <!-- 📸 ส่วนแกลเลอรีรูปภาพเพิ่มเติม (Lifestyle & Sports Gallery) -->
                            <div class="space-y-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                                <div>
                                    <label class="block text-xs font-bold text-slate-800 dark:text-slate-200">📸 แกลเลอรีรูปภาพไลฟ์สไตล์ & กีฬาของคุณ</label>
                                    <p class="text-[11px] text-slate-400 mt-0.5">เพิ่มรูปถ่ายสนามแข่งขัน กิจกรรมกีฬา หรือรูปไลฟ์สไตล์ (พรีวิวจะอัปเดตแบบเรียลไทม์)</p>
                                </div>

                                <!-- Upload Input (Drag & Drop Lookalike) -->
                                <div class="relative group p-6 bg-slate-50 dark:bg-slate-900/30 rounded-2xl border-2 border-dashed border-slate-200 dark:border-slate-800 hover:border-blue-500 dark:hover:border-blue-500/80 transition duration-300 cursor-pointer flex flex-col items-center justify-center gap-2">
                                    <svg class="w-8 h-8 text-slate-400 group-hover:text-blue-500 transition duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-400">คลิกเพื่อเพิ่ม หรือลากไฟล์ภาพแกลเลอรีมาวางที่นี่</span>
                                    <input type="file" name="gallery_photos[]" multiple accept="image/*" onchange="previewGalleryPhotos(event)" class="absolute inset-0 opacity-0 cursor-pointer">
                                </div>

                                <!-- Display Existing Gallery Photos Grid -->
                                <?php
                                    $res_photos = mysqli_query($conn, "SELECT id, photo_path FROM user_photos WHERE user_id = '$user_id' ORDER BY created_at DESC");
                                    if ($res_photos && mysqli_num_rows($res_photos) > 0):
                                ?>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                                        <?php while($photo = mysqli_fetch_assoc($res_photos)): ?>
                                            <div class="relative group aspect-square rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 shadow-sm bg-slate-100 dark:bg-slate-900">
                                                <img src="<?php echo htmlspecialchars($photo['photo_path']); ?>" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                                                <a href="javascript:void(0);" onclick="confirmDelete(<?php echo $photo['id']; ?>)" class="absolute top-2 right-2 bg-red-600/90 hover:bg-red-600 text-white w-7 h-7 rounded-full flex items-center justify-center text-xs shadow-md opacity-0 group-hover:opacity-100 transition duration-300 backdrop-blur-sm shadow-red-500/25" title="ลบรูปนี้">
                                                    🗑️
                                                </a>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="pt-4 flex justify-end">
                                <button type="submit" class="w-full sm:w-auto bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 hover:from-blue-700 hover:to-indigo-700 active:from-blue-800 active:to-indigo-800 text-white font-bold px-8 py-3.5 rounded-2xl shadow-lg shadow-blue-500/20 hover:shadow-blue-500/35 transition duration-300 transform hover:-translate-y-0.5 text-sm cursor-pointer">
                                    💾 บันทึกการเปลี่ยนแปลง
                                </button>
                            </div>

                        </form>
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
                <a href="profile.php" class="p-3 rounded-2xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 transition-all duration-200">
                    <i class="fa-solid fa-user-gear text-lg"></i>
                </a>
            </nav>
        </div>

    </div>

    <!-- JavaScript block for real-time Tinder Preview Card -->
    <?php
    $photos = [];
    if (!empty($user['profile_img']) && file_exists($user['profile_img'])) {
        $photos[] = $user['profile_img'];
    } else {
        $photos[] = 'placeholder';
    }

    $res_gallery = mysqli_query($conn, "SELECT photo_path FROM user_photos WHERE user_id = '$user_id' ORDER BY created_at DESC");
    if ($res_gallery) {
        while($p_row = mysqli_fetch_assoc($res_gallery)) {
            if (file_exists($p_row['photo_path'])) {
                $photos[] = $p_row['photo_path'];
            }
        }
    }
    ?>
    <script>
    let tinderPhotos = <?php echo json_encode($photos); ?>;
    let currentPhotoIdx = 0;

    function renderTinderPreview() {
        const imgEl = document.getElementById('tinder-preview-photo');
        const photo = tinderPhotos[currentPhotoIdx];
        const targetName = document.querySelector('input[name="fullname"]').value || 'FitBuddy';
        
        if (imgEl && photo) {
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
        
        // Update story indicators dynamically
        const container = document.getElementById('tinder-preview-indicators');
        if (container) {
            container.innerHTML = '';
            tinderPhotos.forEach((_, idx) => {
                const ind = document.createElement('div');
                ind.className = 'h-1 flex-1 rounded-full transition-all duration-300';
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
                container.appendChild(ind);
            });
        }
    }

    function nextTinderPhoto(e) {
        if (e) e.stopPropagation();
        if (currentPhotoIdx < tinderPhotos.length - 1) {
            currentPhotoIdx++;
        } else {
            currentPhotoIdx = 0;
        }
        renderTinderPreview();
    }

    function prevTinderPhoto(e) {
        if (e) e.stopPropagation();
        if (currentPhotoIdx > 0) {
            currentPhotoIdx--;
        } else {
            currentPhotoIdx = tinderPhotos.length - 1;
        }
        renderTinderPreview();
    }

    function previewAvatar(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function() {
                tinderPhotos[0] = reader.result;
                currentPhotoIdx = 0;
                renderTinderPreview();
                
                // Update avatar form field preview
                const output = document.getElementById('preview-img');
                const initial = document.getElementById('preview-initial');
                if (output) {
                    output.src = reader.result;
                    output.classList.remove('hidden');
                }
                if (initial) initial.classList.add('hidden');
            }
            reader.readAsDataURL(file);
        }
    }

    function previewGalleryPhotos(event) {
        const files = event.target.files;
        if (files && files.length > 0) {
            // Keep original photos from backend (filter out any old fileReader previews)
            tinderPhotos = tinderPhotos.filter(p => typeof p === 'string' && (p.startsWith('uploads/') || p === 'placeholder'));
            
            let loadedCount = 0;
            for (let i = 0; i < files.length; i++) {
                const reader = new FileReader();
                reader.onload = function() {
                    tinderPhotos.push(reader.result);
                    loadedCount++;
                    if (loadedCount === files.length) {
                        currentPhotoIdx = 0;
                        renderTinderPreview();
                    }
                }
                reader.readAsDataURL(files[i]);
            }
        }
    }

    function confirmDelete(photoId) {
        Swal.fire({
            title: 'ลบรูปภาพนี้?',
            text: "คุณแน่ใจหรือไม่ที่จะลบรูปภาพนี้ออกจากแกลเลอรีโปรไฟล์ของคุณ?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#3b82f6',
            confirmButtonText: 'ใช่, ลบเลย!',
            cancelButtonText: 'ยกเลิก',
            customClass: {
                popup: 'rounded-3xl',
                confirmButton: 'rounded-xl px-5 py-2.5 font-semibold text-sm',
                cancelButton: 'rounded-xl px-5 py-2.5 font-semibold text-sm'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'profile.php?delete_photo=' + photoId;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const fullnameInput = document.querySelector('input[name="fullname"]');
        const sportSelect = document.querySelector('select[name="favorite_sport"]');
        const skillSelect = document.querySelector('select[name="skill_level"]');
        
        const locationInput = document.querySelector('input[name="location"]');
        
        fullnameInput.addEventListener('input', function() {
            document.getElementById('tinder-preview-name').textContent = this.value || 'FitBuddy';
            if (tinderPhotos[currentPhotoIdx] === 'placeholder') {
                renderTinderPreview();
            }
        });
        
        sportSelect.addEventListener('change', function() {
            document.getElementById('tinder-preview-sport').textContent = '⚽ ' + this.value;
        });
        
        skillSelect.addEventListener('change', function() {
            const val = this.value;
            let text = '🟢 มือใหม่';
            if (val === 'Intermediate') {
                text = '🟡 ปานกลาง';
            } else if (val === 'Advanced') {
                text = '🔴 มือโปร';
            }
            document.getElementById('tinder-preview-skill').textContent = '🏆 ' + text;
        });

        locationInput.addEventListener('input', function() {
            document.getElementById('tinder-preview-location').textContent = '📍 ' + (this.value || 'ไม่ได้ระบุ');
        });
        
        // Initialize
        renderTinderPreview();
    });
    </script>

    <?php if (!empty($success_msg)): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'สำเร็จ!',
            text: '<?php echo addslashes($success_msg); ?>',
            confirmButtonColor: '#2563eb',
            customClass: { popup: 'rounded-3xl' }
        });
    </script>
    <?php endif; ?>

</body>
</html>