<?php
session_start();
include('connect.php');

// 1. เช็กการล็อกอิน
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. เช็กการส่ง ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$match_id = (int)$_GET['id'];
$user_id  = $_SESSION['user_id'];

// 3. ตรวจสอบสิทธิ์เจ้าของกิจกรรม
$sql_check = "SELECT * FROM matches WHERE id = '$match_id' AND user_id = '$user_id'";
$result_check = mysqli_query($conn, $sql_check);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ลบกิจกรรม - FitBuddy</title>
    <!-- เรียก SweetAlert2 & Fonts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #f9fafb; }
    </style>
</head>
<body>

<?php
if (mysqli_num_rows($result_check) > 0) {
    // 4. ลบสมาชิกในแมตช์ออกก่อน
    $sql_delete_members = "DELETE FROM match_members WHERE match_id = '$match_id'";
    mysqli_query($conn, $sql_delete_members);

    // 5. ลบกิจกรรมหลัก
    $sql_delete_match = "DELETE FROM matches WHERE id = '$match_id' AND user_id = '$user_id'";
    
    if (mysqli_query($conn, $sql_delete_match)) {
        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'ลบกิจกรรมเรียบร้อยแล้ว! 🎉',
                text: 'รายการกิจกรรมถูกลบออกจากระบบแล้ว',
                showConfirmButton: false,
                timer: 1500,
                customClass: { popup: 'rounded-2xl' }
            }).then(() => {
                window.location.href = 'dashboard.php';
            });
        </script>";
    } else {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: 'ไม่สามารถลบกิจกรรมได้ กรุณาลองใหม่อีกครั้ง',
                confirmButtonColor: '#2563eb',
                customClass: { popup: 'rounded-2xl' }
            }).then(() => {
                window.location.href = 'dashboard.php';
            });
        </script>";
    }
} else {
    echo "<script>
        Swal.fire({
            icon: 'warning',
            title: 'ไม่มีสิทธิ์เข้าถึง',
            text: 'คุณไม่มีสิทธิ์ลบกิจกรรมนี้!',
            confirmButtonColor: '#2563eb',
            customClass: { popup: 'rounded-2xl' }
        }).then(() => {
            window.location.href = 'dashboard.php';
        });
    </script>";
}
?>

</body>
</html>