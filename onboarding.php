<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ดึงข้อมูลรูปและรายละเอียดผู้ใช้ปัจจุบัน (ในกรณีที่ล็อกอินจากโซเชียล อาจมีข้อมูลบางส่วนแล้ว)
$stmt_get = mysqli_prepare($conn, "SELECT fullname, email, favorite_sport, skill_level, location, bio, profile_img FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt_get, "i", $user_id);
mysqli_stmt_execute($stmt_get);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_get));

// เช็กว่ามีข้อมูลชอบกีฬาและตำแหน่งหรือยัง ถ้ามีแล้วให้ข้ามไปหน้าแดชบอร์ด
if (!empty($user['favorite_sport']) && !empty($user['location'])) {
    header("Location: dashboard.php");
    exit();
}

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $favorite_sport = trim($_POST['favorite_sport'] ?? '');
    $skill_level    = trim($_POST['skill_level'] ?? 'Beginner');
    $location       = trim($_POST['location'] ?? '');
    $bio            = trim($_POST['bio'] ?? '');

    // จัดการอัปโหลดรูปภาพ
    $profile_img = $user['profile_img']; // ใช้รูปเดิมหากไม่ได้อัปโหลดใหม่ (เช่น รูปจาก Google Login)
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
        }
    }

    if (empty($favorite_sport) || empty($location)) {
        $error_msg = "กรุณาระบุข้อมูลกีฬาที่ชอบและย่านที่คุณอยู่";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE users SET favorite_sport = ?, skill_level = ?, location = ?, bio = ?, profile_img = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssssi", $favorite_sport, $skill_level, $location, $bio, $profile_img, $user_id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: dashboard.php?onboard_success=1");
            exit();
        } else {
            $error_msg = "เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าเริ่มต้นโปรไฟล์ - FitBuddy</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <?php require_once 'theme-script.php'; ?>
    <style>
        body { 
            font-family: 'Kanit', sans-serif; 
            transition: background-color 0.3s ease;
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(30px);
            -webkit-backdrop-filter: blur(30px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.08);
        }
        .dark .glass-panel {
            background: rgba(15, 23, 42, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.06);
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.4);
        }
        @keyframes float-slow {
            0% { transform: translateY(0px) rotate(0deg) scale(1); }
            50% { transform: translateY(-30px) rotate(180deg) scale(1.1); }
            100% { transform: translateY(0px) rotate(360deg) scale(1); }
        }
        .blob {
            animation: float-slow 18s ease infinite;
        }
        .blob-2 {
            animation: float-slow 24s ease infinite reverse;
        }
        .blob-3 {
            animation: float-slow 30s ease infinite;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-950 dark:text-slate-100 min-h-screen relative overflow-x-hidden flex items-center justify-center py-10 px-4 md:px-8">

    <!-- Glowing Ambient Background Blobs (Premium Design Aesthetic) -->
    <div class="fixed top-[-10%] left-[-15%] w-[60vw] h-[60vw] bg-blue-400/20 dark:bg-blue-600/10 rounded-full blur-[140px] pointer-events-none blob"></div>
    <div class="fixed bottom-[-10%] right-[-15%] w-[60vw] h-[60vw] bg-rose-400/15 dark:bg-rose-600/10 rounded-full blur-[140px] pointer-events-none blob-2"></div>
    <div class="fixed top-[30%] left-[50%] w-[35vw] h-[35vw] bg-indigo-400/15 dark:bg-indigo-600/10 rounded-full blur-[120px] pointer-events-none blob-3"></div>

    <div class="max-w-xl w-full relative z-10">
        
        <!-- Premium UI Switcher -->
        <div class="flex justify-between items-center mb-6">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-cyan-500 p-0.5 shadow-md flex items-center justify-center shrink-0">
                    <div class="w-full h-full bg-slate-900 rounded-[10px] overflow-hidden flex items-center justify-center">
                        <img src="images/logo.png" alt="FitBuddy Logo" class="w-full h-full object-cover">
                    </div>
                </div>
                <span class="text-base font-extrabold tracking-tight text-slate-900 dark:text-white">FitBuddy</span>
            </div>
            
            <button onclick="toggleTheme()" class="hover-btn p-2.5 bg-white/80 dark:bg-slate-900/80 text-slate-700 dark:text-slate-200 rounded-2xl border border-slate-200/60 dark:border-slate-800 shadow-sm transition flex items-center gap-1.5 text-xs font-semibold backdrop-blur-md">
                <span class="theme-toggle-icon text-base">🌙</span>
                <span class="theme-toggle-text">โหมดมืด</span>
            </button>
        </div>

        <!-- Glassmorphic Card Container -->
        <div class="glass-panel rounded-[36px] p-6 sm:p-8 md:p-10 transition duration-300">
            
            <!-- Step Indicators -->
            <div class="flex items-center justify-between border-b border-slate-200/50 dark:border-slate-800/40 pb-6 mb-8">
                <div>
                    <h2 class="text-xs font-bold text-blue-600 dark:text-blue-400 uppercase tracking-widest">การตั้งค่าโปรไฟล์ใหม่</h2>
                    <h1 class="text-lg font-extrabold text-slate-900 dark:text-white mt-1" id="step-title">ค้นหากีฬาโปรดของคุณ</h1>
                </div>
                <div class="flex items-center gap-2">
                    <div id="dot-1" class="h-2.5 w-10 bg-gradient-to-r from-blue-600 to-indigo-600 rounded-full transition-all duration-300"></div>
                    <div id="dot-2" class="h-2.5 w-2.5 bg-slate-300 dark:bg-slate-800 rounded-full transition-all duration-300"></div>
                    <div id="dot-3" class="h-2.5 w-2.5 bg-slate-300 dark:bg-slate-800 rounded-full transition-all duration-300"></div>
                </div>
            </div>

            <?php if (!empty($error_msg)): ?>
                <div class="bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900 text-red-600 dark:text-red-400 p-4 rounded-2xl text-xs mb-6 font-semibold animate-shake">
                    ⚠️ <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form id="onboard-form" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="favorite_sport" id="input-favorite-sport" value="<?php echo htmlspecialchars($user['favorite_sport'] ?? ''); ?>">
                <input type="hidden" name="skill_level" id="input-skill-level" value="<?php echo htmlspecialchars($user['skill_level'] ?? 'Beginner'); ?>">

                <!-- STEP 1: Favorite Sport Selection (Highly Aesthetic Cards) -->
                <div id="step-1" class="step-container space-y-5 transition-all duration-300" style="opacity: 1; transform: translateY(0);">
                    <div class="space-y-1">
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-200">เลือกกีฬาโปรด 1 อย่างที่คุณคลั่งไคล้ที่สุด ⚽</p>
                        <p class="text-xs text-slate-400">เราจะพาคุณไปเชื่อมต่อกับเพื่อนสายสปอร์ตประเภทเดียวกับคุณครับ</p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                        <?php
                        $sports_list = [
                            ['name' => 'ฟุตบอล', 'icon' => '⚽', 'bg' => 'from-emerald-400 to-emerald-600'],
                            ['name' => 'แบดมินตัน', 'icon' => '🏸', 'bg' => 'from-teal-400 to-teal-600'],
                            ['name' => 'บาสเกตบอล', 'icon' => '🏀', 'bg' => 'from-orange-400 to-orange-600'],
                            ['name' => 'วิ่ง', 'icon' => '🏃', 'bg' => 'from-purple-400 to-purple-600'],
                            ['name' => 'ว่ายน้ำ', 'icon' => '🏊', 'bg' => 'from-cyan-400 to-cyan-600'],
                            ['name' => 'เทนนิส', 'icon' => '🎾', 'bg' => 'from-lime-400 to-lime-600'],
                            ['name' => 'วอลเลย์บอล', 'icon' => '🏐', 'bg' => 'from-sky-400 to-sky-600'],
                            ['name' => 'ฟิตเนส / ยิม', 'icon' => '🏋️', 'bg' => 'from-rose-400 to-rose-600']
                        ];

                        foreach ($sports_list as $sport):
                            $is_active = ($user['favorite_sport'] === $sport['name']);
                            $active_class = $is_active 
                                ? 'border-blue-600 ring-2 ring-blue-600/20 bg-blue-50/50 dark:bg-blue-950/20 shadow-md scale-[1.04]' 
                                : 'border-slate-200/70 dark:border-slate-800 bg-white/40 dark:bg-slate-900/40 hover:bg-white dark:hover:bg-slate-900 hover:shadow-lg dark:hover:shadow-indigo-500/5 hover:-translate-y-0.5';
                        ?>
                            <div class="relative group sport-card cursor-pointer border rounded-[22px] p-4 flex flex-col items-center justify-center text-center gap-2.5 transition-all duration-300 transform active:scale-95 <?php echo $active_class; ?>" 
                                 onclick="selectSport('<?php echo $sport['name']; ?>', this)">
                                <!-- Premium Check Badge -->
                                <div class="check-badge absolute top-2 right-2 w-4 h-4 bg-blue-600 text-white rounded-full flex items-center justify-center text-[9px] font-black transition-all duration-200 <?php echo $is_active ? 'opacity-100' : 'opacity-0'; ?>">✓</div>
                                
                                <div class="w-12 h-12 rounded-[18px] bg-gradient-to-tr <?php echo $sport['bg']; ?> text-white flex items-center justify-center text-2xl shadow-md shadow-slate-200 dark:shadow-none group-hover:scale-110 transition duration-300">
                                    <?php echo $sport['icon']; ?>
                                </div>
                                <span class="font-bold text-[11px] tracking-tight text-slate-800 dark:text-slate-200"><?php echo $sport['name']; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="flex justify-end pt-6 border-t border-slate-200/50 dark:border-slate-800/40">
                        <button type="button" onclick="nextStep(2)" class="w-full sm:w-auto bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold px-10 py-3.5 rounded-2xl text-xs hover:from-blue-700 hover:to-indigo-700 hover:scale-[1.03] transition-all duration-200 shadow-lg shadow-blue-500/25 cursor-pointer">
                            ถัดไป ➔
                        </button>
                    </div>
                </div>

                <!-- STEP 2: Location & Skill Level -->
                <div id="step-2" class="step-container hidden space-y-6 transition-all duration-300" style="opacity: 0; transform: translateY(10px);">
                    
                    <!-- Skill Level Selector -->
                    <div class="space-y-3">
                        <div class="space-y-1">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200">🏆 ระดับฝีมือปัจจุบันของคุณ?</p>
                            <p class="text-xs text-slate-400">ระบบจะนำไปแมตช์หาเพื่อนที่มีระดับฝีมือเหมาะสมกันครับ</p>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-1">
                            <?php
                            $skills = [
                                ['value' => 'Beginner', 'label' => '🟢 มือใหม่', 'desc' => 'เพิ่งเริ่มหัดเล่น เน้นสนุกสนานสุขภาพ'],
                                ['value' => 'Intermediate', 'label' => '🟡 ปานกลาง', 'desc' => 'เล่นมาสักระยะ มีทักษะพื้นฐานเบื้องต้น'],
                                ['value' => 'Advanced', 'label' => '🔴 มือโปร', 'desc' => 'ทักษะดีเยี่ยม เน้นแข่งจริงจังตึงมือ']
                            ];

                            foreach ($skills as $skill):
                                $is_active = ($user['skill_level'] === $skill['value'] || (!$user['skill_level'] && $skill['value'] === 'Beginner'));
                                $active_class = $is_active
                                    ? 'border-blue-600 ring-2 ring-blue-600/20 bg-blue-50/50 dark:bg-blue-950/20 shadow-md'
                                    : 'border-slate-200/70 dark:border-slate-800 bg-white/40 dark:bg-slate-900/40 hover:bg-white dark:hover:bg-slate-900 hover:shadow-lg dark:hover:shadow-indigo-500/5 hover:-translate-y-0.5';
                            ?>
                                <div class="skill-card cursor-pointer border rounded-[22px] p-4.5 flex flex-col gap-1.5 transition-all duration-300 transform active:scale-95 <?php echo $active_class; ?>"
                                     onclick="selectSkill('<?php echo $skill['value']; ?>', this)">
                                    <span class="font-bold text-xs tracking-tight text-slate-900 dark:text-white"><?php echo $skill['label']; ?></span>
                                    <span class="text-[10px] text-slate-400 leading-snug"><?php echo $skill['desc']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Location Selector with Quick Suggestions (Matchmaking Vibe) -->
                    <div class="space-y-3">
                        <div class="space-y-1">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200">📍 ย่าน/พิกัดหลักที่คุณเล่นกีฬาบ่อยๆ?</p>
                            <p class="text-xs text-slate-400">ระบุตำแหน่ง เช่น ย่านชุมชน หรือเขต เพื่อหาเพื่อนเล่นกีฬาใกล้คุณ</p>
                        </div>
                        
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 text-sm">📍</span>
                            <input type="text" name="location" id="input-location" required 
                                   value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>"
                                   placeholder="พิมพ์ย่าน เช่น อ.เมืองมุกดาหาร, อ.คำชะอี, ริมโขง..." 
                                   class="w-full pl-10 pr-4 py-4 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-850 text-slate-800 dark:text-slate-100 rounded-2xl text-xs focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 transition-all duration-200 shadow-sm font-semibold">
                        </div>

                        <!-- Quick suggestions (Aesthetic Tags) -->
                        <div class="space-y-1.5 pt-1">
                            <span class="text-[10px] text-slate-400 font-bold block">✨ ย่านยอดฮิต:</span>
                            <div class="flex flex-wrap gap-1.5">
                                <?php
                                $suggestions = ['อ.เมืองมุกดาหาร', 'อ.คำชะอี', 'อ.นิคมคำสร้อย', 'อ.ดอนตาล', 'อ.หนองสูง', 'ริมโขงมุกดาหาร'];
                                foreach ($suggestions as $sug):
                                ?>
                                    <span class="text-[10px] font-bold bg-slate-100 hover:bg-blue-50 dark:bg-slate-900/60 dark:hover:bg-blue-950/20 border border-slate-200/80 dark:border-slate-800/80 text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-blue-400 px-3 py-1.5 rounded-full cursor-pointer transition select-none hover:scale-[1.03]" 
                                          onclick="setQuickLocation('<?php echo $sug; ?>')">
                                        📍 <?php echo $sug; ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-6 border-t border-slate-200/50 dark:border-slate-800/40">
                        <button type="button" onclick="nextStep(1)" class="bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold px-6 py-3.5 rounded-2xl text-xs transition duration-200 cursor-pointer">
                            ➔ ย้อนกลับ
                        </button>
                        <button type="button" onclick="nextStep(3)" class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold px-10 py-3.5 rounded-2xl text-xs hover:from-blue-700 hover:to-indigo-700 hover:scale-[1.03] transition duration-200 shadow-lg shadow-blue-500/25 cursor-pointer">
                            ถัดไป ➔
                        </button>
                    </div>
                </div>

                <!-- STEP 3: Bio & Profile Picture (Dating Profile Layout) -->
                <div id="step-3" class="step-container hidden space-y-6 transition-all duration-300" style="opacity: 0; transform: translateY(10px);">
                    
                    <!-- Avatar Upload -->
                    <div class="flex flex-col items-center gap-3">
                        <div class="space-y-1 self-start">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200">📸 รูปโปรไฟล์หลักของเพื่อนร่วมทีม</p>
                            <p class="text-xs text-slate-400">อัปโหลดรูปจริงที่จะแสดงบนการ์ด เพื่อเรียกเรตติ้งสายสปอร์ตครับ</p>
                        </div>
                        
                        <div class="relative group pt-4">
                            <div class="w-32 h-32 rounded-full overflow-hidden bg-gradient-to-tr from-blue-600 to-indigo-600 p-0.5 shadow-xl relative animate-pulse-slow">
                                <div class="w-full h-full bg-slate-200 dark:bg-slate-900 rounded-full overflow-hidden flex items-center justify-center">
                                    <?php 
                                    $has_photo = !empty($user['profile_img']);
                                    $photo_src = $has_photo ? $user['profile_img'] : 'https://api.dicebear.com/7.x/adventurer/svg?seed=' . urlencode($user['fullname']);
                                    ?>
                                    <img id="avatar-preview" src="<?php echo htmlspecialchars($photo_src); ?>" class="w-full h-full object-cover">
                                </div>
                            </div>
                            <!-- Styled Camera Button Overlay -->
                            <label for="file-avatar" class="absolute bottom-0 right-0 w-9 h-9 bg-blue-600 hover:bg-blue-700 text-white rounded-full flex items-center justify-center shadow-lg cursor-pointer border border-white hover:scale-105 transition-all duration-200 active:scale-95">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </label>
                            <input type="file" name="profile_img" id="file-avatar" class="hidden" accept="image/*" onchange="previewFile(this)">
                        </div>
                    </div>

                    <!-- Intro / Bio -->
                    <div class="space-y-3">
                        <div class="space-y-1">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200">💬 แนะนำตัวเองสั้นๆ (Bio)</p>
                            <p class="text-xs text-slate-400">ระบุรายละเอียด เช่น วันที่ว่าง, สนามประจำ หรือจังหวะที่ชวนเล่นได้บ่อยๆ</p>
                        </div>
                        
                        <textarea name="bio" rows="3" 
                                  placeholder="สะดวกตีแบดย่านลาดพร้าวช่วงค่ำๆ วันพุธครับ ชวนมาได้เลย..."
                                  class="w-full px-4 py-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-850 text-slate-800 dark:text-slate-100 rounded-2xl text-xs focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 transition-all duration-200 resize-none shadow-sm font-medium"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-6 border-t border-slate-200/50 dark:border-slate-800/40">
                        <button type="button" onclick="nextStep(2)" class="bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold px-6 py-3.5 rounded-2xl text-xs transition duration-200 cursor-pointer">
                            ➔ ย้อนกลับ
                        </button>
                        <button type="submit" class="bg-gradient-to-r from-emerald-500 to-teal-550 text-white font-bold px-10 py-3.5 rounded-2xl text-xs hover:from-emerald-600 hover:to-teal-650 hover:scale-[1.03] transition duration-200 shadow-lg shadow-emerald-500/25 cursor-pointer">
                            เสร็จสิ้น! ลุยแดชบอร์ด 🚀
                        </button>
                    </div>
                </div>

            </form>

        </div>

    </div>

    <!-- Script for Multi-step Form & Visual State Handling -->
    <script>
        let currentStep = 1;

        const stepTitles = {
            1: "ค้นหากีฬาโปรดของคุณ",
            2: "ระดับทักษะ & ย่านที่อยู่",
            3: "รูปโปรไฟล์ & การแนะนำตัว"
        };

        function nextStep(step) {
            // Validate Step 1
            if (step === 2 && currentStep === 1) {
                const sport = document.getElementById('input-favorite-sport').value;
                if (!sport) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'กรุณาเลือกกีฬาโปรด',
                        text: 'เลือกประเภทกีฬาที่คุณชื่นชอบและต้องการแมตช์เพื่อนมากที่สุด 1 อย่างครับ',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#2563eb',
                        customClass: { popup: 'rounded-3xl' }
                    });
                    return;
                }
            }

            // Validate Step 2
            if (step === 3 && currentStep === 2) {
                const location = document.getElementById('input-location').value.trim();
                if (!location) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'กรุณาระบุตำแหน่งย่าน',
                        text: 'พิมพ์หรือเลือกย่านเล่นกีฬาของคุณ เพื่อระบบค้นหาตำแหน่งเพื่อนที่ใกล้เคียงครับ',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#2563eb',
                        customClass: { popup: 'rounded-3xl' }
                    });
                    return;
                }
            }

            // Perform elegant fade/slide animation
            const currentEl = document.getElementById(`step-${currentStep}`);
            const nextEl = document.getElementById(`step-${step}`);
            
            currentEl.style.opacity = '0';
            currentEl.style.transform = 'translateY(-12px)';
            
            setTimeout(() => {
                currentEl.classList.add('hidden');
                nextEl.classList.remove('hidden');
                
                // Trigger reflow for CSS animations to register
                nextEl.offsetHeight;
                
                nextEl.style.opacity = '1';
                nextEl.style.transform = 'translateY(0)';
                
                // Update Step Title
                document.getElementById('step-title').textContent = stepTitles[step];

                // Update Progress Dots
                const dots = [1, 2, 3];
                dots.forEach(d => {
                    const dotEl = document.getElementById(`dot-${d}`);
                    if (d === step) {
                        dotEl.className = "h-2 w-8 bg-gradient-to-r from-blue-600 to-indigo-600 rounded-full transition-all duration-300";
                    } else if (d < step) {
                        dotEl.className = "h-2 w-2 bg-blue-600/60 rounded-full transition-all duration-300";
                    } else {
                        dotEl.className = "h-2 w-2 bg-slate-300 dark:bg-slate-800 rounded-full transition-all duration-300";
                    }
                });

                currentStep = step;
            }, 200);
        }

        function selectSport(name, card) {
            // Remove active state classes on all sport cards
            document.querySelectorAll('.sport-card').forEach(c => {
                c.className = 'relative group sport-card cursor-pointer border rounded-[22px] p-4 flex flex-col items-center justify-center text-center gap-2.5 transition-all duration-300 transform active:scale-95 border-slate-200/70 dark:border-slate-800 bg-white/40 dark:bg-slate-900/40 hover:bg-white dark:hover:bg-slate-900 hover:shadow-lg dark:hover:shadow-indigo-500/5 hover:-translate-y-0.5';
                c.querySelector('.check-badge').className = 'check-badge absolute top-2 right-2 w-4 h-4 bg-blue-600 text-white rounded-full flex items-center justify-center text-[9px] font-black opacity-0 transition-all duration-200';
            });

            // Set active state classes on current card
            card.className = 'relative group sport-card cursor-pointer border rounded-[22px] p-4 flex flex-col items-center justify-center text-center gap-2.5 transition-all duration-300 transform active:scale-95 border-blue-600 ring-2 ring-blue-600/20 bg-blue-50/50 dark:bg-blue-950/20 shadow-md scale-[1.04]';
            card.querySelector('.check-badge').className = 'check-badge absolute top-2 right-2 w-4 h-4 bg-blue-600 text-white rounded-full flex items-center justify-center text-[9px] font-black opacity-100 transition-all duration-200';
            
            document.getElementById('input-favorite-sport').value = name;
        }

        function selectSkill(val, card) {
            // Remove active states on all skill cards
            document.querySelectorAll('.skill-card').forEach(c => {
                c.className = 'skill-card cursor-pointer border rounded-[22px] p-4 flex flex-col gap-1.5 transition-all duration-300 transform active:scale-95 border-slate-200/70 dark:border-slate-800 bg-white/40 dark:bg-slate-900/40 hover:bg-white dark:hover:bg-slate-900 hover:shadow-lg dark:hover:shadow-indigo-500/5 hover:-translate-y-0.5';
            });

            // Set active class on current card
            card.className = 'skill-card cursor-pointer border rounded-[22px] p-4 flex flex-col gap-1.5 transition-all duration-300 transform active:scale-95 border-blue-600 ring-2 ring-blue-600/20 bg-blue-50/50 dark:bg-blue-950/20 shadow-md';
            
            document.getElementById('input-skill-level').value = val;
        }

        function setQuickLocation(name) {
            const locInput = document.getElementById('input-location');
            locInput.value = name;
            locInput.focus();
            
            // Subtle pop animation to input box on quick suggestion click
            locInput.classList.add('ring-4', 'ring-blue-500/25', 'border-blue-600');
            setTimeout(() => {
                locInput.classList.remove('ring-4', 'ring-blue-500/25', 'border-blue-600');
            }, 800);
        }

        function previewFile(input) {
            const preview = document.getElementById('avatar-preview');
            const file = input.files[0];
            const reader = new FileReader();

            reader.addEventListener("load", function () {
                preview.src = reader.result;
            }, false);

            if (file) {
                reader.readAsDataURL(file);
            }
        }
    </script>
</body>
</html>
