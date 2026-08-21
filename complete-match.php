<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id  = (int)$_SESSION['user_id'];
$match_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action   = isset($_GET['action']) ? trim($_GET['action']) : 'complete';

if ($match_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

// ตรวจสอบว่าผู้ใช้งานเป็น Host ของแมตช์นี้จริงหรือไม่
$stmt_check = mysqli_prepare($conn, "SELECT id, user_id FROM matches WHERE id = ?");
mysqli_stmt_bind_param($stmt_check, "i", $match_id);
mysqli_stmt_execute($stmt_check);
$match = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));

if ($match && (int)$match['user_id'] === $user_id) {
    $new_status = ($action === 'reopen') ? 'open' : 'completed';
    $stmt_upd = mysqli_prepare($conn, "UPDATE matches SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt_upd, "si", $new_status, $match_id);
    mysqli_stmt_execute($stmt_upd);
    
    if ($new_status === 'completed') {
        // จบแมตช์แล้ว ย้ายไปหน้าประวัติการเล่นทันที
        header("Location: history.php?completed=1");
    } else {
        header("Location: match-detail.php?id=" . $match_id . "&status_updated=" . $new_status);
    }
    exit();
} else {
    header("Location: dashboard.php");
    exit();
}