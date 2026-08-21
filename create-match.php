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

$error   = "";
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sport_type  = trim($_POST['sport_type']);
    $title       = trim($_POST['title']);
    $location    = trim($_POST['location']);
    $latitude    = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
    $longitude   = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;
    $match_date  = $_POST['event_date'];
    $match_time  = $_POST['event_time'];
    $max_players = (int)$_POST['max_players'];
    $details     = trim($_POST['details']);
    $user_id     = $_SESSION['user_id'];

    // เริ่ม Transaction
    mysqli_begin_transaction($conn);

    try {
        // 1. เพิ่มข้อมูลกิจกรรมเข้าตาราง matches
        $sql = "INSERT INTO matches (user_id, sport_type, title, location, latitude, longitude, match_date, match_time, max_players, current_players, details) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "isssddssis", $user_id, $sport_type, $title, $location, $latitude, $longitude, $match_date, $match_time, $max_players, $details);
        mysqli_stmt_execute($stmt);
        $match_id = mysqli_insert_id($conn);

        // 2. บันทึกให้ Host เป็นผู้เข้าร่วมคนแรกในตาราง match_members
        $sql_member = "INSERT INTO match_members (match_id, user_id) VALUES (?, ?)";
        $stmt_mem = mysqli_prepare($conn, $sql_member);
        mysqli_stmt_bind_param($stmt_mem, "ii", $match_id, $user_id);
        mysqli_stmt_execute($stmt_mem);

        mysqli_commit($conn);
        $success = true;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = "เกิดข้อผิดพลาด: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สร้างกิจกรรมนัดเล่นกีฬา - FitBuddy</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Leaflet.js Interactive Map CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        body { font-family: 'Kanit', sans-serif; }
        #map { height: 280px; width: 100%; border-radius: 1rem; z-index: 1; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen py-8 px-4 sm:px-6 lg:px-8 flex items-center justify-center relative overflow-x-hidden">

    <!-- Background Decorative Elements -->
    <div class="fixed -top-24 -left-24 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="fixed -bottom-24 -right-24 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <!-- Main Container Card -->
    <div class="max-w-3xl w-full bg-white/95 backdrop-blur-xl rounded-3xl shadow-xl border border-slate-200/80 overflow-hidden relative z-10 my-6">
        
        <!-- Header Banner -->
        <div class="bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 px-8 py-8 text-white relative">
            <div class="relative z-10 flex items-center justify-between">
                <div>
                    <span class="bg-white/20 text-white text-xs px-3 py-1 rounded-full font-medium inline-block mb-2 backdrop-blur-md border border-white/20">
                        ⚽ New Sports Match
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">สร้างกิจกรรมนัดเล่นกีฬา</h1>
                    <p class="text-blue-100 text-xs sm:text-sm mt-1 font-light">กรอกรายละเอียดและปักหมุดแผนที่เพื่อระบุพิกัดสนามแข่งขัน</p>
                </div>
                <div class="hidden sm:flex bg-white/10 p-4 rounded-2xl backdrop-blur-md text-3xl">
                    🏆
                </div>
            </div>
            <div class="absolute -top-12 -right-12 w-40 h-40 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
        </div>

        <!-- Form Section -->
        <form method="POST" action="create-match.php" class="p-6 sm:p-10 space-y-6">
            
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-5">
                
                <!-- ประเภทกีฬา -->
                <div class="sm:col-span-4">
                    <label class="block text-xs font-semibold text-slate-700 mb-2">ประเภทกีฬา <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <select name="sport_type" required
                                class="w-full pl-3.5 pr-8 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-xs text-slate-800 appearance-none font-semibold cursor-pointer">
                            <option value="" disabled selected>-- เลือกประเภทกีฬา --</option>
                            <option value="แบดมินตัน">🏸 แบดมินตัน</option>
                            <option value="ฟุตบอล">⚽ ฟุตบอล / ฟุตซอล</option>
                            <option value="บาสเกตบอล">🏀 บาสเกตบอล</option>
                            <option value="วอลเลย์บอล">🏐 วอลเลย์บอล</option>
                            <option value="เทนนิส">🎾 เทนนิส</option>
                            <option value="วิ่ง">🏃 วิ่ง / มินิมาราทอน</option>
                            <option value="ว่ายน้ำ">🏊 ว่ายน้ำ</option>
                            <option value="อื่นๆ">🎯 อื่นๆ</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 text-xs">
                            ▼
                        </div>
                    </div>
                </div>

                <!-- หัวข้อนัดหมาย -->
                <div class="sm:col-span-8">
                    <label class="block text-xs font-semibold text-slate-700 mb-2">หัวข้อนัดหมาย <span class="text-red-500">*</span></label>
                    <input type="text" name="title" required placeholder="เช่น หาเพื่อนตีแบดก๊วนมือใหม่ คอร์ทละมุน เย็นนี้"
                           class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-xs text-slate-800">
                </div>
            </div>

            <!-- สถานที่ / สนาม -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-2">ชื่อสถานที่ / สนามแข่งขัน <span class="text-red-500">*</span></label>
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 text-sm">
                            📍
                        </span>
                        <input type="text" name="location" id="location_input" required placeholder="เช่น สนามแบดมินตัน ซอย 5 หรือ สนามกีฬาแห่งชาติ"
                               class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-xs text-slate-800">
                    </div>
                    <button type="button" onclick="searchFromLocationInput()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-4 py-3 rounded-2xl text-xs border border-slate-200 transition shrink-0 flex items-center gap-1.5">
                        🔍 ค้นหาหมุดจากชื่อนี้
                    </button>
                </div>
            </div>

            <!-- 🗺️ Interactive Map Picker Container -->
            <div class="space-y-3.5 p-4.5 bg-slate-50/90 rounded-2xl border border-slate-200/80">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-800 flex items-center gap-1.5">
                            <span>🗺️</span> ปักหมุดแผนที่สนามแข่งขัน (Map Location Pin)
                        </label>
                        <p class="text-[11px] text-slate-400 mt-0.5">ค้นหาชื่อสถานที่ หรือ เลือกจากปุ่มทางลัดเพื่อปักหมุดอัตโนมัติได้ง่ายๆ</p>
                    </div>

                    <button type="button" onclick="getCurrentLocation()" 
                            class="inline-flex items-center gap-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold px-3 py-1.5 rounded-xl border border-blue-200 text-[11px] transition shrink-0 self-start sm:self-auto">
                        🎯 ตำแหน่งปัจจุบันของฉัน
                    </button>
                </div>

                <!-- 🔍 Live Map Search Bar -->
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs">
                            🔍
                        </span>
                        <input type="text" id="map_search_query" onkeypress="if(event.key === 'Enter'){ event.preventDefault(); searchLocationOnMap(); }"
                               placeholder="พิมพ์ค้นหาชื่อสถานที่ เช่น สนามกีฬาแห่งชาติ, สวนลุมพินี..." 
                               class="w-full pl-9 pr-3 py-2.5 bg-white border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <button type="button" onclick="searchLocationOnMap()" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-xl text-xs transition shadow-sm flex items-center gap-1 shrink-0">
                        ค้นหาหมุด
                    </button>
                </div>

                <!-- ⚡ Quick Preset Location Chips (ปุ่มทางลัดปักหมุดด่วน) -->
                <div>
                    <span class="text-[11px] font-semibold text-slate-500 block mb-1.5">⚡ สถานที่ยอดฮิตในมุกดาหาร (กดเพื่อปักหมุดทันที):</span>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="applyPresetLocation('สนามกีฬาจังหวัดมุกดาหาร', 16.5424, 104.7180)" class="bg-white hover:bg-blue-50 hover:text-blue-700 text-slate-600 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-slate-200 transition">
                            📍 สนามกีฬาจังหวัด
                        </button>
                        <button type="button" onclick="applyPresetLocation('สนามฟุตบอล อบจ.มุกดาหาร', 16.5482, 104.7148)" class="bg-white hover:bg-blue-50 hover:text-blue-700 text-slate-600 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-slate-200 transition">
                            📍 สนาม อบจ.มุกดาหาร
                        </button>
                        <button type="button" onclick="applyPresetLocation('ริมโขงมุกดาหาร (แม่น้ำโขง)', 16.5438, 104.7273)" class="bg-white hover:bg-blue-50 hover:text-blue-700 text-slate-600 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-slate-200 transition">
                            📍 ริมโขงมุกดาหาร
                        </button>
                        <button type="button" onclick="applyPresetLocation('สวนสาธารณะมุกดาหาร', 16.5401, 104.7235)" class="bg-white hover:bg-blue-50 hover:text-blue-700 text-slate-600 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-slate-200 transition">
                            📍 สวนสาธารณะเมือง
                        </button>
                        <button type="button" onclick="applyPresetLocation('อำเภอคำชะอี มุกดาหาร', 16.5091, 104.6283)" class="bg-white hover:bg-blue-50 hover:text-blue-700 text-slate-600 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-slate-200 transition">
                            📍 อ.คำชะอี
                        </button>
                        <button type="button" onclick="applyPresetLocation('อำเภอดอนตาล มุกดาหาร', 16.3898, 104.7238)" class="bg-white hover:bg-blue-50 hover:text-blue-700 text-slate-600 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-slate-200 transition">
                            📍 อ.ดอนตาล
                        </button>
                        <button type="button" onclick="applyPresetLocation('อำเภอนิคมคำสร้อย มุกดาหาร', 16.6782, 104.6295)" class="bg-white hover:bg-blue-50 hover:text-blue-700 text-slate-600 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-slate-200 transition">
                            📍 อ.นิคมคำสร้อย
                        </button>
                        <button type="button" onclick="applyPresetLocation('วัดภูมโนรมย์ (พระธาตุ)', 16.5322, 104.7165)" class="bg-white hover:bg-blue-50 hover:text-blue-700 text-slate-600 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-slate-200 transition">
                            📍 วัดภูมโนรมย์
                        </button>
                    </div>
                </div>

                <!-- Hidden Input fields for Coordinates -->
                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">

                <!-- Leaflet Map Canvas Container -->
                <div id="map" class="shadow-inner border border-slate-200"></div>

                <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1">
                    <span id="pin-status-badge" class="font-medium text-blue-600 bg-blue-50 px-2.5 py-0.5 rounded-md border border-blue-100">
                        📍 ยังไม่ได้ปักหมุด (ค้นหาชื่อ หรือ คลิกบนแผนที่ได้เลย)
                    </span>
                    <span class="text-slate-400 italic">OpenStreetMap GPS</span>
                </div>
            </div>

            <!-- วันที่, เวลา, จำนวนคนที่ต้องการ -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">วันที่นัดหมาย <span class="text-red-500">*</span></label>
                    <input type="date" name="event_date" required value="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3.5 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-xs text-slate-800">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">เวลาเริ่มแข่งขัน <span class="text-red-500">*</span></label>
                    <input type="time" name="event_time" required value="17:00"
                           class="w-full px-3.5 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-xs text-slate-800">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">จำนวนคนรับเพิ่ม (รวมตนเอง)</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 text-sm">
                            👥
                        </span>
                        <input type="number" name="max_players" min="2" max="100" value="4" required
                               class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-xs text-slate-800 font-semibold">
                    </div>
                </div>

            </div>

            <!-- รายละเอียดเพิ่มเติม -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-2">รายละเอียดเพิ่มเติม / ช่องทางติดต่อ</label>
                <textarea name="details" rows="3" placeholder="เช่น ค่าสนามหารเท่ากัน, มีลูกแบดให้, ติดต่อเพิ่มเติม Line ID: xxx หรือ Tel: 08x-xxx-xxxx"
                          class="w-full p-4 bg-slate-50 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-xs text-slate-800 resize-none"></textarea>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="dashboard.php" 
                   class="px-6 py-3 rounded-2xl border border-slate-200 text-slate-600 hover:bg-slate-100 font-medium text-xs transition duration-150">
                    ยกเลิก
                </a>
                <button type="submit" 
                        class="px-8 py-3.5 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold text-xs shadow-lg shadow-blue-500/25 transition duration-200 transform hover:-translate-y-0.5">
                    🚀 สร้างกิจกรรมนัดหมาย
                </button>
            </div>

        </form>

    </div>

    <!-- Leaflet.js Interactive Map Script -->
    <script>
    let map, marker;
    const defaultLat = 16.5425; // มุกดาหาร จังหวัด Default
    const defaultLng = 104.7236;

    document.addEventListener("DOMContentLoaded", function() {
        // สร้างแผนที่ Leaflet เริ่มที่จังหวัดมุกดาหาร
        map = L.map('map').setView([defaultLat, defaultLng], 13);

        // โหลดภาพ OpenStreetMap Tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // เพิ่มการคลิกปักหมุดบนแผนที่
        map.on('click', function(e) {
            updateMarker(e.latlng.lat, e.latlng.lng);
        });
    });

    function updateMarker(lat, lng) {
        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            
            // เมื่อลากหมุดไปวางจุดอื่น
            marker.on('dragend', function(event) {
                const position = marker.getLatLng();
                setInputs(position.lat, position.lng);
            });
        }

        setInputs(lat, lng);
    }

    function setInputs(lat, lng) {
        document.getElementById('latitude').value = lat.toFixed(6);
        document.getElementById('longitude').value = lng.toFixed(6);
        
        const badge = document.getElementById('pin-status-badge');
        badge.innerHTML = `✅ ปักหมุดพิกัดสำเร็จ (${lat.toFixed(4)}, ${lng.toFixed(4)})`;
        badge.className = "font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-md border border-emerald-200";
    }

    function getCurrentLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                map.flyTo([lat, lng], 15);
                updateMarker(lat, lng);
            }, function(error) {
                alert("ไม่สามารถดึงตำแหน่งปัจจุบันได้ กรุณาคลิกเลือกจุดบนแผนที่โดยตรง");
            });
        } else {
            alert("เบราว์เซอร์ของคุณไม่รองรับการดึงตำแหน่งปัจจุบัน");
        }
    }

    // 🔍 ค้นหาพิกัดสถานที่จาก OpenStreetMap Nominatim API
    function searchLocationOnMap(queryOverride) {
        const query = queryOverride || document.getElementById('map_search_query').value.trim();
        if (!query) {
            alert("กรุณากรอกชื่อสถานที่ที่ต้องการค้นหา");
            return;
        }

        const badge = document.getElementById('pin-status-badge');
        badge.innerHTML = "⏳ กำลังค้นหาพิกัด...";
        badge.className = "font-medium text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-md border border-amber-200";

        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                if (data && data.length > 0) {
                    const first = data[0];
                    const lat = parseFloat(first.lat);
                    const lng = parseFloat(first.lon);

                    map.flyTo([lat, lng], 16);
                    updateMarker(lat, lng);

                    const locInput = document.getElementById('location_input');
                    if (!locInput.value) {
                        locInput.value = query;
                    }
                } else {
                    alert(`ไม่พบพิกัดของ "${query}" กรุณาลองค้นหาด้วยชื่ออื่น หรือคลิกเลือกบนแผนที่โดยตรง`);
                    badge.innerHTML = "❌ ไม่พบพิกัดสถานที่";
                    badge.className = "font-medium text-red-700 bg-red-50 px-2.5 py-0.5 rounded-md border border-red-200";
                }
            })
            .catch(err => {
                alert("เกิดข้อผิดพลาดในการเชื่อมต่อระบบค้นหาพิกัด");
            });
    }

    function searchFromLocationInput() {
        const locName = document.getElementById('location_input').value.trim();
        if (locName) {
            searchLocationOnMap(locName);
        } else {
            alert("กรุณากรอกชื่อสถานที่ในช่องด้านบนก่อนกดค้นหา");
        }
    }

    // ⚡ ฟังก์ชันทางลัดสำหรับปุ่ม Preset สถานที่ยอดฮิต
    function applyPresetLocation(name, lat, lng) {
        document.getElementById('location_input').value = name;
        map.flyTo([lat, lng], 16);
        updateMarker(lat, lng);
    }
    </script>

    <!-- SweetAlert2 Handling -->
    <?php if ($success): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'สร้างกิจกรรมสำเร็จ! 🎉',
            text: 'เปิดแมตช์เรียบร้อย พร้อมระบบปักหมุดพิกัดนำทาง',
            showConfirmButton: false,
            timer: 1800,
            customClass: { popup: 'rounded-3xl' }
        }).then(() => {
            window.location.href = 'dashboard.php';
        });
    </script>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด',
            text: '<?php echo addslashes($error); ?>',
            confirmButtonColor: '#2563eb',
            customClass: { popup: 'rounded-3xl' }
        });
    </script>
    <?php endif; ?>

</body>
</html>