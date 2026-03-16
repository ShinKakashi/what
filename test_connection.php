<?php
// test_connection.php
require_once 'config/db_connect.php';

echo "<h2>Database Connection Test</h2>";

// Check connection
if ($pdo) {
    echo "✅ Database connected successfully!<br><br>";
}

// Check if users table exists
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_NUM);
echo "📋 Tables in database:<br>";
foreach ($tables as $table) {
    echo "• " . $table[0] . "<br>";
}

echo "<br>👥 Users in database:<br>";
$users = $pdo->query("SELECT id, username, user_type FROM users")->fetchAll();
if (count($users) > 0) {
    foreach ($users as $user) {
        echo "• ID: " . $user['id'] . " | Username: " . $user['username'] . " | Type: " . $user['user_type'] . "<br>";
    }
} else {
    echo "❌ No users found!";
}
?>