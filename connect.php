<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host     = "localhost";
$username = "root";
$password = "";
$dbname   = "fitbuddy_db";

$conn = mysqli_connect($host, $username, $password, $dbname);

if (!$conn) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

// ตั้งค่าเขตเวลาประเทศไทย (GMT+7)
date_default_timezone_set('Asia/Bangkok');
mysqli_query($conn, "SET time_zone = '+07:00'");
?>