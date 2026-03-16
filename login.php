<?php
// login.php - Legacy redirect to new role selector
session_start();

if (isset($_SESSION['user_id'])) {
    switch($_SESSION['user_type']) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'teacher':
            header("Location: teacher/dashboard.php");
            break;
        case 'student':
            header("Location: student/dashboard.php");
            break;
        default:
            header("Location: index.php");
    }
    exit();
} else {
    header("Location: index.php");
}
exit();
?>

