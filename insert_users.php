<?php
// insert_users.php
require_once 'config/db_connect.php';

echo "<h2>Inserting Default Users</h2>";

// I-clear muna ang existing users (optional)
// $pdo->exec("DELETE FROM users");

// Default users with hashed passwords
$users = [
    [
        'username' => 'admin',
        'password' => password_hash('admin123', PASSWORD_DEFAULT),
        'full_name' => 'Admin User',
        'user_type' => 'admin'
    ],
    [
        'username' => 'teacher1',
        'password' => password_hash('teacher123', PASSWORD_DEFAULT),
        'full_name' => 'Teacher User',
        'user_type' => 'teacher'
    ],
    [
        'username' => 'student1',
        'password' => password_hash('student123', PASSWORD_DEFAULT),
        'full_name' => 'Student User',
        'user_type' => 'student'
    ]
];

$stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, user_type) VALUES (?, ?, ?, ?)");

foreach ($users as $user) {
    try {
        $stmt->execute([$user['username'], $user['password'], $user['full_name'], $user['user_type']]);
        echo "✅ Created: " . $user['username'] . " (" . $user['user_type'] . ")<br>";
    } catch (PDOException $e) {
        echo "❌ Error creating " . $user['username'] . ": " . $e->getMessage() . "<br>";
    }
}

echo "<br>🎉 Done! You can now try logging in.";
?>