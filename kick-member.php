<?php
session_start();
require_once('connect.php');

// 1. เช็กการล็อกอิน
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$match_id = isset($_GET['match_id']) ? (int)$_GET['match_id'] : 0;
$target_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if ($match_id > 0 && $target_user_id > 0) {
    // 2. เช็กว่าผู้ใช้ปัจจุบันเป็นเจ้าของกิจกรรม (Host) หรือไม่
    $stmt_check_host = mysqli_prepare($conn, "SELECT user_id FROM matches WHERE id = ?");
    mysqli_stmt_bind_param($stmt_check_host, "i", $match_id);
    mysqli_stmt_execute($stmt_check_host);
    $match = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check_host));

    if ($match && $match['user_id'] == $current_user_id) {
        // เจ้าของแมตช์ต้องไม่เตะตัวเอง
        if ($current_user_id != $target_user_id) {
            // เริ่ม Transaction ป้องกันข้อมูลขัดแย้ง
            mysqli_begin_transaction($conn);

            try {
                // ลบสมาชิกเป้าหมายออกจากแมตช์
                $stmt_kick = mysqli_prepare($conn, "DELETE FROM match_members WHERE match_id = ? AND user_id = ?");
                mysqli_stmt_bind_param($stmt_kick, "ii", $match_id, $target_user_id);
                mysqli_stmt_execute($stmt_kick);

                // อัปเดตจำนวนคนใหม่ (นับเฉพาะ approved เท่านั้น)
                $stmt_update_count = mysqli_prepare($conn, "UPDATE matches SET current_players = (SELECT COUNT(*) FROM match_members WHERE match_id = ? AND status = 'approved') WHERE id = ?");
                mysqli_stmt_bind_param($stmt_update_count, "ii", $match_id, $match_id);
                mysqli_stmt_execute($stmt_update_count);

                mysqli_commit($conn);
            } catch (Exception $e) {
                mysqli_rollback($conn);
            }
        }
    }
}

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_REQUEST['ajax']);
if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'success', 'message' => 'เตะผู้เล่นออกจากกิจกรรมเรียบร้อยแล้ว']);
    exit();
}

// Redirect กลับไปยังหน้ารายละเอียดแมตช์
header("Location: match-detail.php?id=" . $match_id);
exit();
?>
