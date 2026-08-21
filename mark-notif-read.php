<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$action  = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';
$member_id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$match_id  = isset($_REQUEST['match_id']) ? (int)$_REQUEST['match_id'] : 0;

// เคลียร์แจ้งเตือนทั้งหมดที่เป็นของ Host คนนี้
if ($action === 'clear_all') {
    $stmt_clear = mysqli_prepare($conn, "UPDATE match_members mm 
                                         JOIN matches m ON mm.match_id = m.id 
                                         SET mm.is_read = 1 
                                         WHERE m.user_id = ?");
    mysqli_stmt_bind_param($stmt_clear, "i", $user_id);
    mysqli_stmt_execute($stmt_clear);

    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        echo json_encode(['status' => 'success']);
        exit();
    }
    header("Location: dashboard.php");
    exit();
}

// คลิกแจ้งเตือนรายอัน: มาร์กเป็นอ่านแล้ว และเปิดไปหน้าห้องแมตช์นั้น
if ($member_id > 0) {
    $stmt_read = mysqli_prepare($conn, "UPDATE match_members mm 
                                        JOIN matches m ON mm.match_id = m.id 
                                        SET mm.is_read = 1 
                                        WHERE mm.id = ? AND m.user_id = ?");
    mysqli_stmt_bind_param($stmt_read, "ii", $member_id, $user_id);
    mysqli_stmt_execute($stmt_read);

    if ($match_id > 0) {
        header("Location: match-detail.php?id=" . $match_id);
        exit();
    }
}

header("Location: dashboard.php");
exit();