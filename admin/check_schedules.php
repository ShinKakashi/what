<?php
// admin/check_schedules.php
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get all schedules with details
$schedules = $pdo->query("
    SELECT 
        s.id,
        u.full_name as teacher_name,
        l.lab_name,
        sec.section_code,
        sub.subject_name,
        s.day_of_week,
        s.start_time,
        s.end_time,
        s.status
    FROM schedules s
    JOIN teachers t ON s.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN labs l ON s.lab_id = l.id
    JOIN sections sec ON s.section_id = sec.id
    JOIN subjects sub ON s.subject_id = sub.id
    ORDER BY s.id DESC
")->fetchAll();

// Get teacher IDs mapping
$teachers = $pdo->query("
    SELECT t.id, u.full_name, u.id as user_id
    FROM teachers t
    JOIN users u ON t.user_id = u.id
")->fetchAll();

// Get Ms. Blancaver's teacher ID
$blancaver = $pdo->query("
    SELECT t.id 
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    WHERE u.username = 'alexander_blancaver'
")->fetch();

echo "<h2>📋 All Schedules in Database</h2>";

if (count($schedules) > 0) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr>
            <th>ID</th>
            <th>Teacher</th>
            <th>Lab</th>
            <th>Section</th>
            <th>Subject</th>
            <th>Day</th>
            <th>Time</th>
            <th>Status</th>
          </tr>";
    
    foreach ($schedules as $s) {
        echo "<tr>";
        echo "<td>" . $s['id'] . "</td>";
        echo "<td>" . $s['teacher_name'] . "</td>";
        echo "<td>" . $s['lab_name'] . "</td>";
        echo "<td>" . $s['section_code'] . "</td>";
        echo "<td>" . $s['subject_name'] . "</td>";
        echo "<td>" . $s['day_of_week'] . "</td>";
        echo "<td>" . $s['start_time'] . " - " . $s['end_time'] . "</td>";
        echo "<td>" . $s['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>❌ No schedules found in database!</p>";
}

echo "<h2>👥 Teachers Mapping</h2>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><th>Teacher ID</th><th>Name</th><th>User ID</th></tr>";
foreach ($teachers as $t) {
    echo "<tr>";
    echo "<td>" . $t['id'] . "</td>";
    echo "<td>" . $t['full_name'] . "</td>";
    echo "<td>" . $t['user_id'] . "</td>";
    echo "</tr>";
}
echo "</table>";

if ($blancaver) {
    echo "<h2>🔍 Ms. Blancaver's Teacher ID: " . $blancaver['id'] . "</h2>";
    
    // Check schedules specifically for Blancaver
    $check = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM schedules 
        WHERE teacher_id = ?
    ");
    $check->execute([$blancaver['id']]);
    $count = $check->fetchColumn();
    
    echo "<p>Schedules found for Ms. Blancaver: <strong>" . $count . "</strong></p>";
    
    if ($count == 0) {
        echo "<p style='color: red;'>❌ Walang schedule si Ms. Blancaver sa database!</p>";
        echo "<p>Ibig sabihin, hindi na-save ang in-add mo.</p>";
    }
} else {
    echo "<h2 style='color: red;'>❌ Ms. Blancaver not found in teachers table!</h2>";
}

echo "<br><br>";
echo "<a href='add_schedule.php'>➕ Add Another Schedule</a><br>";
echo "<a href='../teacher/dashboard.php'>👨‍🏫 Go to Teacher Dashboard</a>";
?>