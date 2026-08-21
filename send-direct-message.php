<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$me_id  = (int)$_SESSION['user_id'];
$action = isset($_GET['action']) ? trim($_GET['action']) : '';

// 1. ดึงข้อความสนทนา (Fetch Messages)
if ($action === 'fetch') {
    $receiver_id = isset($_GET['receiver_id']) ? (int)$_GET['receiver_id'] : 0;
    if ($receiver_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Receiver']);
        exit();
    }

    // อัปเดตสถานะว่าอ่านข้อความแล้ว
    $stmt_read = mysqli_prepare($conn, "UPDATE direct_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($stmt_read, "ii", $receiver_id, $me_id);
    mysqli_stmt_execute($stmt_read);

    // ดึงประวัติการแชท
    $sql = "SELECT id, sender_id, receiver_id, message, created_at 
            FROM direct_messages 
            WHERE (sender_id = ? AND receiver_id = ?) 
               OR (sender_id = ? AND receiver_id = ?) 
            ORDER BY created_at ASC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iiii", $me_id, $receiver_id, $receiver_id, $me_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $messages = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $messages[] = [
            'id'      => (int)$row['id'],
            'is_me'   => ($row['sender_id'] == $me_id),
            'message' => htmlspecialchars($row['message']),
            'time'    => date('H:i', strtotime($row['created_at']))
        ];
    }

    echo json_encode(['status' => 'success', 'messages' => $messages]);
    exit();
}

// 2. ส่งข้อความใหม่ (Send Message)
if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    $message     = isset($_POST['message']) ? trim($_POST['message']) : '';

    if ($receiver_id <= 0 || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Data']);
        exit();
    }

    $stmt_send = mysqli_prepare($conn, "INSERT INTO direct_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt_send, "iis", $me_id, $receiver_id, $message);

    if (mysqli_stmt_execute($stmt_send)) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to send']);
    }
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Invalid Action']);
exit();