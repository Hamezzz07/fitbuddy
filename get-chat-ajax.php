<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) exit();

$me_id   = (int)$_SESSION['user_id'];
$with_id = isset($_GET['with']) ? (int)$_GET['with'] : 0;

if ($with_id <= 0) exit();

$sql = "SELECT * FROM private_chats 
        WHERE (sender_id = ? AND receiver_id = ?) 
           OR (sender_id = ? AND receiver_id = ?) 
        ORDER BY created_at ASC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iiii", $me_id, $with_id, $with_id, $me_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

while ($c = mysqli_fetch_assoc($res)) {
    $is_me = ($c['sender_id'] == $me_id);
    $align = $is_me ? 'justify-end' : 'justify-start';
    $bg    = $is_me ? 'bg-blue-600 text-white rounded-br-none' : 'bg-slate-800 text-slate-200 rounded-bl-none';
    $time  = date('H:i', strtotime($c['created_at']));

    echo "<div class='flex {$align} mb-3'>
            <div class='max-w-[70%] {$bg} p-3 rounded-2xl text-xs space-y-1 shadow-sm'>
                <p>" . nl2br(htmlspecialchars($c['message'])) . "</p>
                <span class='text-[9px] opacity-60 block text-right'>{$time}</span>
            </div>
          </div>";
}