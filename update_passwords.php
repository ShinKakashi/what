<?php
// update_passwords.php
require_once 'config/db_connect.php';

echo "<h2>Updating User Passwords</h2>";

// Get all users from database
$users = $pdo->query("SELECT id, username, password FROM users")->fetchAll();

foreach ($users as $user) {
    $current_password = $user['password'];
    
    // Check if already hashed (starts with $2y$)
    if (strpos($current_password, '$2y$') === 0) {
        echo "✅ " . $user['username'] . " - Already hashed<br>";
        continue;
    }
    
    // Assume current password is plain text, hash it
    $hashed_password = password_hash($current_password, PASSWORD_DEFAULT);
    
    // Update the password
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hashed_password, $user['id']]);
    
    echo "🔄 " . $user['username'] . " - Password hashed<br>";
}

echo "<br>🎉 Done! <a href='login.php'>Go to Login</a>";
?>