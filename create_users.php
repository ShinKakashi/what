<?php
// create_users.php
require_once 'config/db_connect.php';

// Check kung may users na
$count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

if ($count == 0) {
    // Walang users, create default
    $users = [
        ['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Admin User', 'admin'],
        ['teacher1', password_hash('teacher123', PASSWORD_DEFAULT), 'Teacher User', 'teacher'],
        ['student1', password_hash('student123', PASSWORD_DEFAULT), 'Student User', 'student']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, user_type) VALUES (?, ?, ?, ?)");
    
    foreach ($users as $user) {
        $stmt->execute($user);
    }
    
    echo "✅ Default users created!";
} else {
    echo "⚠️ Users already exist. Total users: " . $count;
}
?>