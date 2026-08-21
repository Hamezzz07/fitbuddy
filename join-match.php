<?php
session_start();
require_once('connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id  = $_SESSION['user_id'];
$match_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($match_id > 0) {
    
    // 1. เช็กว่าแมตช์นี้มีอยู่จริงหรือไม่ และจำนวนคนเต็มหรือยัง
    $stmt_check_match = mysqli_prepare($conn, "SELECT current_players, max_players FROM matches WHERE id = ?");
    mysqli_stmt_bind_param($stmt_check_match, "i", $match_id);
    mysqli_stmt_execute($stmt_check_match);
    $match = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check_match));

    if ($match) {
        
        // 2. เช็กว่าผู้ใช้คนนี้เคยกดเข้าร่วมหรือส่งคำขอไปแล้วหรือยัง (ป้องกันคนซ้ำ)
        $stmt_check_member = mysqli_prepare($conn, "SELECT id FROM match_members WHERE match_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt_check_member, "ii", $match_id, $user_id);
        mysqli_stmt_execute($stmt_check_member);
        $already_in = mysqli_num_rows(mysqli_stmt_get_result($stmt_check_member)) > 0;

        if (!$already_in) {
            
            // เช็กว่าทีมยังไม่เต็ม (นับเฉพาะ approved)
            if ($match['current_players'] < $match['max_players']) {
                
                // ส่งคำขอเข้าร่วม (status = 'pending' รอ Host อนุมัติ)
                $stmt_join = mysqli_prepare($conn, "INSERT INTO match_members (match_id, user_id, status) VALUES (?, ?, 'pending')");
                mysqli_stmt_bind_param($stmt_join, "ii", $match_id, $user_id);
                mysqli_stmt_execute($stmt_join);
                // หมายเหตุ: current_players จะถูกอัปเดตเมื่อ Host approve เท่านั้น
            }
        }
    }
}

// ตรวจสอบว่าเป็นการเรียกผ่าน AJAX หรือไม่
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_REQUEST['ajax']);

if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'success', 'message' => 'ส่งคำขอเข้าร่วมเรียบร้อยแล้ว']);
    exit();
}

// Redirect ปกติ (Fallback)
header("Location: match-detail.php?id=" . $match_id);
exit();
?>