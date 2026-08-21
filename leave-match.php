<?php
session_start();
include('connect.php');

// 1. เช็กการล็อกอิน
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. เช็กการส่ง ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$match_id = (int)$_GET['id'];
$user_id  = $_SESSION['user_id'];

// 3. ตรวจสอบว่าเคยเข้าร่วมหรือส่งคำขอกิจกรรมนี้จริงไหม
$stmt_chk = mysqli_prepare($conn, "SELECT id FROM match_members WHERE match_id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt_chk, "ii", $match_id, $user_id);
mysqli_stmt_execute($stmt_chk);

if (mysqli_num_rows(mysqli_stmt_get_result($stmt_chk)) > 0) {
    // 4. ลบออกจากตาราง match_members
    $stmt_del = mysqli_prepare($conn, "DELETE FROM match_members WHERE match_id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt_del, "ii", $match_id, $user_id);
    mysqli_stmt_execute($stmt_del);

    // 5. อัปเดตจำนวนสมาชิก (นับเฉพาะ approved เท่านั้น)
    $stmt_cnt = mysqli_prepare($conn, "UPDATE matches SET current_players = (SELECT COUNT(*) FROM match_members WHERE match_id = ? AND status = 'approved') WHERE id = ?");
    mysqli_stmt_bind_param($stmt_cnt, "ii", $match_id, $match_id);
    mysqli_stmt_execute($stmt_cnt);

    $is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_REQUEST['ajax']);
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'message' => 'ยกเลิกหรือออกจากกิจกรรมเรียบร้อยแล้ว']);
        exit();
    }

    $redirect_url = isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : "match-detail.php?id=" . $match_id;
    header("Location: " . $redirect_url);
    exit();
} else {
    $is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_REQUEST['ajax']);
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูลการเข้าร่วม']);
        exit();
    }
    header("Location: dashboard.php");
    exit();
}
?>