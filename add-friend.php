<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$me_id = (int)$_SESSION['user_id'];
$target_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? trim($_GET['action']) : '';

if ($target_id <= 0 || $target_id === $me_id) {
    header("Location: dashboard.php");
    exit();
}

if ($action === 'add') {
    // ส่งคำขอเป็นเพื่อน
    $chk = mysqli_prepare($conn, "SELECT id FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
    mysqli_stmt_bind_param($chk, "iiii", $me_id, $target_id, $target_id, $me_id);
    mysqli_stmt_execute($chk);
    $res = mysqli_stmt_get_result($chk);
    
    if (mysqli_num_rows($res) === 0) {
        $ins = mysqli_prepare($conn, "INSERT INTO friends (user_id, friend_id, status) VALUES (?, ?, 'pending')");
        mysqli_stmt_bind_param($ins, "ii", $me_id, $target_id);
        mysqli_stmt_execute($ins);
    }
} elseif ($action === 'accept') {
    // ยอมรับคำขอเป็นเพื่อน
    $upd = mysqli_prepare($conn, "UPDATE friends SET status = 'accepted' WHERE user_id = ? AND friend_id = ? AND status = 'pending'");
    mysqli_stmt_bind_param($upd, "ii", $target_id, $me_id);
    mysqli_stmt_execute($upd);
} elseif ($action === 'cancel' || $action === 'unfriend' || $action === 'reject') {
    // ยกเลิกคำขอ หรือ ลบเพื่อน
    $del = mysqli_prepare($conn, "DELETE FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
    mysqli_stmt_bind_param($del, "iiii", $me_id, $target_id, $target_id, $me_id);
    mysqli_stmt_execute($del);
}

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_REQUEST['ajax']);
if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'success',
        'action' => $action,
        'message' => 'ดำเนินการเรียบร้อยแล้ว'
    ]);
    exit();
}

// Redirect back to view-profile or friends page
$redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : "view-profile.php?id=" . $target_id;
header("Location: " . $redirect);
exit();
