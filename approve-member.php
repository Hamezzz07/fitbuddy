<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$me_id      = (int)$_SESSION['user_id'];
$action     = isset($_GET['action'])   ? trim($_GET['action'])   : '';
$match_id   = isset($_GET['match_id']) ? (int)$_GET['match_id'] : 0;
$target_uid = isset($_GET['user_id'])  ? (int)$_GET['user_id']  : 0;

if ($match_id <= 0 || $target_uid <= 0 || !in_array($action, ['approve', 'reject'])) {
    header("Location: dashboard.php");
    exit();
}

// 1. ตรวจสอบสิทธิ์ Host พร้อมดึงค่า max_players
$stmt_owner = mysqli_prepare($conn, "SELECT id, max_players FROM matches WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt_owner, "ii", $match_id, $me_id);
mysqli_stmt_execute($stmt_owner);
$match_res = mysqli_stmt_get_result($stmt_owner);
$match = mysqli_fetch_assoc($match_res);

if (!$match) {
    header("Location: match-detail.php?id=" . $match_id);
    exit();
}

if ($action === 'approve') {
    // 2. ตรวจสอบจำนวนสมาชิกที่ approved อยู่ในปัจจุบัน
    $stmt_cur = mysqli_prepare($conn, "SELECT COUNT(*) AS approved_count FROM match_members WHERE match_id = ? AND status = 'approved'");
    mysqli_stmt_bind_param($stmt_cur, "i", $match_id);
    mysqli_stmt_execute($stmt_cur);
    $approved_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cur))['approved_count'] ?? 0;

    // ถ้าคนเต็มแล้ว ห้ามอนุมัติเพิ่ม
    if ($approved_count >= (int)$match['max_players']) {
        header("Location: match-detail.php?id=" . $match_id . "&error=full");
        exit();
    }

    // อนุมัติสมาชิก และทำเครื่องหมายว่าอ่านแจ้งเตือนแล้ว
    $stmt_upd = mysqli_prepare($conn, "UPDATE match_members SET status='approved', is_read=1 WHERE match_id=? AND user_id=? AND status='pending'");
    mysqli_stmt_bind_param($stmt_upd, "ii", $match_id, $target_uid);
    mysqli_stmt_execute($stmt_upd);

    // ซิงค์จำนวน current_players ในตาราง matches ให้ตรงจริง
    $stmt_cnt = mysqli_prepare($conn, "UPDATE matches SET current_players=(SELECT COUNT(*) FROM match_members WHERE match_id=? AND status='approved') WHERE id=?");
    mysqli_stmt_bind_param($stmt_cnt, "ii", $match_id, $match_id);
    mysqli_stmt_execute($stmt_cnt);

} elseif ($action === 'reject') {
    $stmt_del = mysqli_prepare($conn, "DELETE FROM match_members WHERE match_id=? AND user_id=? AND status='pending'");
    mysqli_stmt_bind_param($stmt_del, "ii", $match_id, $target_uid);
    mysqli_stmt_execute($stmt_del);
}

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_REQUEST['ajax']);
if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'success',
        'action' => $action,
        'message' => ($action === 'approve') ? 'อนุมัติสมาชิกเรียบร้อยแล้ว' : 'ปฏิเสธคำขอเรียบร้อยแล้ว'
    ]);
    exit();
}

header("Location: match-detail.php?id=" . $match_id . "&approval=done");
exit();