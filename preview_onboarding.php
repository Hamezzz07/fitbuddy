<?php
session_start();
require_once 'connect.php';

// สร้างผู้ใช้ทดสอบสำหรับ Onboarding โดยเฉพาะ (favorite_sport = NULL, location = NULL)
$username = 'onboarding_preview_' . time();
$password = password_hash('123456', PASSWORD_DEFAULT);
$fullname = 'สมาชิกใหม่ สายกีฬา';
$email = $username . '@fitbuddy.test';

$stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, fullname, email, favorite_sport, location) VALUES (?, ?, ?, ?, NULL, NULL)");
mysqli_stmt_bind_param($stmt, "ssss", $username, $password, $fullname, $email);
mysqli_stmt_execute($stmt);
$new_id = mysqli_insert_id($conn);

$_SESSION['user_id'] = $new_id;
$_SESSION['username'] = $username;
$_SESSION['fullname'] = $fullname;
$_SESSION['role'] = 'user';

header("Location: onboarding.php");
exit();
