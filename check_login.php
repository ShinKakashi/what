<?php
// check_login.php
require_once 'config/db_connect.php';

// Try to login directly
$username = 'admin';
$password = 'admin123';

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if ($user) {
    echo "✅ User found: " . $user['username'] . "<br>";
    echo "Stored password hash: " . $user['password'] . "<br>";
    
    if (password_verify($password, $user['password'])) {
        echo "✅ Password is correct!<br>";
    } else {
        echo "❌ Password is incorrect!<br>";
        // Generate new hash for testing
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        echo "New hash for '" . $password . "': " . $new_hash . "<br>";
    }
} else {
    echo "❌ User not found!<br>";
}

// Show all users
echo "<br>📋 All users in database:<br>";
$users = $pdo->query("SELECT id, username, user_type FROM users")->fetchAll();
foreach ($users as $u) {
    echo "- " . $u['username'] . " (" . $u['user_type'] . ")<br>";
}
?>