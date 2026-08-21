<?php
session_start();
if (isset($_GET['admin'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['fullname'] = 'ผู้ดูแลระบบสูงสุด (Administrator)';
    $_SESSION['role'] = 'admin';
} else {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'somchai';
    $_SESSION['fullname'] = 'สมชาย สายลุย';
    $_SESSION['role'] = 'user';
    $_SESSION['favorite_sport'] = 'ฟุตบอล';
    $_SESSION['location'] = 'พระนครศรีอยุธยา';
    $_SESSION['skill_level'] = 'Intermediate';
}
echo "SESSION_INITIALIZED_SUCCESSFULLY";
