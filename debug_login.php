<?php
// debug_login.php - Test login for specific user
require_once 'config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    echo "<h3>Testing login for: $username</h3>";

    // Check if username exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        echo "✅ User found: " . $user['username'] . " (Type: " . $user['user_type'] . ")<br>";
        echo "Password hash in DB: " . substr($user['password'], 0, 20) . "...<br>";

        // Test password_verify
        if (password_verify($password, $user['password'])) {
            echo "✅ Password matches!<br>";
            echo "Login should work.<br>";
        } else {
            echo "❌ Password does NOT match.<br>";
            echo "Try different password or check if password is correct.<br>";
        }
    } else {
        echo "❌ User not found.<br>";
        echo "Check username spelling.<br>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug Login</title>
</head>
<body>
    <h2>Debug Login Test</h2>
    <form method="POST">
        <label>Username:</label>
        <input type="text" name="username" required><br><br>
        <label>Password:</label>
        <input type="password" name="password" required><br><br>
        <button type="submit">Test Login</button>
    </form>

    <p><strong>Try these:</strong></p>
    <ul>
        <li>admin / admin123</li>
        <li>france_robles / teacher123</li>
        <li>alexander_blancaver / teacher123</li>
    </ul>
</body>
</html>