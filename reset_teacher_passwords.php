<?php
// reset_teacher_passwords.php
// This script will reset the password for all teacher accounts to "teacher123"
// so you can login using the demo credentials.

require_once 'config/db_connect.php';

echo "<h2>Resetting Teacher Passwords</h2>\n";

// Fetch all teacher accounts
$teachers = $pdo->query("SELECT id, username, user_type FROM users WHERE user_type = 'teacher'")->fetchAll();

if (!$teachers) {
    echo "No teacher accounts found.<br>";
    exit;
}

$resetPassword = 'teacher123';
$hashed = password_hash($resetPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");

foreach ($teachers as $teacher) {
    $stmt->execute([$hashed, $teacher['id']]);
    echo "✅ Reset password for: " . htmlspecialchars($teacher['username']) . "<br>";
}

echo "<br>🎉 Done! You can now login using the teacher password: <strong>teacher123</strong>";
?>