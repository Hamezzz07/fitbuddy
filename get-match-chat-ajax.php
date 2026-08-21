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

$user_id  = (int)$_SESSION['user_id'];
$action   = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : 'fetch';
$match_id = isset($_REQUEST['match_id']) ? (int)$_REQUEST['match_id'] : 0;

if ($match_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid match ID']);
    exit();
}

// 1. ตรวจสอบสิทธิ์ว่าผู้ใช้เป็น Host หรือเป็นสมาชิก Approved ของแมตช์นี้หรือไม่
$stmt_match = mysqli_prepare($conn, "SELECT user_id FROM matches WHERE id = ?");
mysqli_stmt_bind_param($stmt_match, "i", $match_id);
mysqli_stmt_execute($stmt_match);
$match_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_match));

if (!$match_data) {
    echo json_encode(['status' => 'error', 'message' => 'Match not found']);
    exit();
}

$is_owner = ($match_data['user_id'] == $user_id);

$stmt_member = mysqli_prepare($conn, "SELECT status FROM match_members WHERE match_id = ? AND user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_member, "ii", $match_id, $user_id);
mysqli_stmt_execute($stmt_member);
$member_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_member));

$is_approved = ($member_row && $member_row['status'] === 'approved');
$can_chat = ($is_owner || $is_approved);

// 2. ดึงข้อความแชท (Fetch Chats) - ต้องเป็น Host หรือสมาชิก Approved เท่านั้น
if ($action === 'fetch') {
    if (!$can_chat) {
        echo json_encode([
            'status'   => 'locked',
            'can_chat' => false,
            'chats'    => [],
            'message'  => 'เฉพาะสมาชิกที่เข้าร่วมกิจกรรมเท่านั้นจึงจะสามารถดูแชทได้'
        ]);
        exit();
    }

    $sql_chats = "SELECT mc.*, u.id AS chat_user_id, u.fullname, u.profile_img 
                  FROM match_chats mc 
                  JOIN users u ON mc.user_id = u.id 
                  WHERE mc.match_id = ? 
                  ORDER BY mc.created_at ASC";
    $stmt_chats = mysqli_prepare($conn, $sql_chats);
    mysqli_stmt_bind_param($stmt_chats, "i", $match_id);
    mysqli_stmt_execute($stmt_chats);
    $res_chats = mysqli_stmt_get_result($stmt_chats);

    $chats = [];
    while ($c = mysqli_fetch_assoc($res_chats)) {
        $img = (!empty($c['profile_img']) && file_exists($c['profile_img'])) ? $c['profile_img'] : '';
        $chats[] = [
            'id'           => (int)$c['id'],
            'user_id'      => (int)$c['user_id'],
            'chat_user_id' => (int)$c['chat_user_id'],
            'fullname'     => htmlspecialchars($c['fullname']),
            'profile_img'  => $img,
            'initial'      => mb_substr(htmlspecialchars($c['fullname']), 0, 1, 'UTF-8'),
            'message'      => htmlspecialchars($c['message']),
            'time'         => date('H:i', strtotime($c['created_at'])),
            'is_me'        => ((int)$c['user_id'] === $user_id)
        ];
    }

    echo json_encode([
        'status'   => 'success',
        'can_chat' => $can_chat,
        'chats'    => $chats
    ]);
    exit();
}

// 3. ส่งข้อความแชทใหม่ (Send Chat Message)
if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$can_chat) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์ส่งข้อความในห้องนี้']);
        exit();
    }

    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    if (empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'ข้อความว่างเปล่า']);
        exit();
    }

    $stmt_send = mysqli_prepare($conn, "INSERT INTO match_chats (match_id, user_id, message) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt_send, "iis", $match_id, $user_id, $message);

    if (mysqli_stmt_execute($stmt_send)) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการบันทึก']);
    }
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
exit();