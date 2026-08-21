<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once('connect.php');

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'กรุณาเข้าสู่ระบบ']);
    exit();
}

$user_id   = (int)$_SESSION['user_id'];
$friend_id = isset($_POST['friend_id']) ? (int)$_POST['friend_id'] : 0;

if ($friend_id <= 0 || $friend_id === $user_id) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถแอดตัวเองได้']);
    exit();
}

// เช็กว่าเคยแอดหรือเป็นเพื่อนกันแล้วหรือยัง
$stmt_check = mysqli_prepare($conn, "SELECT id, status FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
mysqli_stmt_bind_param($stmt_check, "iiii", $user_id, $friend_id, $friend_id, $user_id);
mysqli_stmt_execute($stmt_check);
$res_check = mysqli_stmt_get_result($stmt_check);

if ($row = mysqli_fetch_assoc($res_check)) {
    echo json_encode(['status' => 'already', 'message' => 'คุณได้ส่งคำขอหรือเป็นเพื่อนกับผู้ใช้นี้แล้ว']);
    exit();
}

// บันทึกคำขอเป็นเพื่อน
$stmt_add = mysqli_prepare($conn, "INSERT INTO friends (user_id, friend_id, status) VALUES (?, ?, 'pending')");
mysqli_stmt_bind_param($stmt_add, "ii", $user_id, $friend_id);

if (mysqli_stmt_execute($stmt_add)) {
    echo json_encode(['status' => 'success', 'message' => 'ส่งคำขอเป็นเพื่อนเรียบร้อยแล้ว']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการส่งคำขอ']);
}
exit();
?>