<?php
// admin/generate_schedule.php
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

function checkConflicts($pdo, $lab_id, $day, $start_time, $end_time, $exclude_id = null) {
    $sql = "SELECT id FROM schedules WHERE lab_id = ? AND day_of_week = ? 
            AND status = 'scheduled' AND (
                (start_time <= ? AND end_time > ?) OR
                (start_time < ? AND end_time >= ?) OR
                (? BETWEEN start_time AND end_time) OR
                (? BETWEEN start_time AND end_time)
            )";
    
    $params = [$lab_id, $day, $start_time, $start_time, $end_time, $end_time, $start_time, $end_time];
    
    if ($exclude_id) {
        $sql .= " AND id != ?";
        $params[] = $exclude_id;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() ? true : false;
}

function autoGenerateSchedule($pdo) {
    $start_time = microtime(true);
    
    // Clear existing schedules (optional - be careful!)
    // $pdo->exec("DELETE FROM schedules WHERE status = 'scheduled'");
    
    // Get all teachers with their assignments and subjects
    $teachers = $pdo->query("
        SELECT t.*, u.full_name, l.lab_name, l.equipment,
               s.section_code, s.id as section_id
        FROM teachers t
        JOIN users u ON t.user_id = u.id
        LEFT JOIN labs l ON t.preferred_lab_id = l.id
        LEFT JOIN sections s ON t.assigned_section_id = s.id
        WHERE t.preferred_lab_id IS NOT NULL 
          AND t.assigned_section_id IS NOT NULL
    ")->fetchAll();
    
    // Get all subjects
    $subjects = $pdo->query("SELECT * FROM subjects")->fetchAll();
    
    // Time slots (8 AM to 5 PM, 1-hour slots)
    $time_slots = [];
    for ($hour = 8; $hour <= 16; $hour++) {
        $time_slots[] = sprintf("%02d:00:00", $hour);
    }
    
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    $generated = 0;
    $conflicts = 0;
    
    foreach ($teachers as $teacher) {
        // Get subjects taught by this teacher
        $teacher_subjects = $pdo->prepare("
            SELECT s.* FROM subjects s
            JOIN teacher_subjects ts ON s.id = ts.subject_id
            WHERE ts.teacher_id = ?
        ");
        $teacher_subjects->execute([$teacher['id']]);
        $subjects = $teacher_subjects->fetchAll();
        
        if (empty($subjects)) continue;
        
        // Assign 2-3 subjects per teacher
        $num_subjects = min(count($subjects), rand(2, 3));
        $selected_subjects = array_rand(array_flip(array_column($subjects, 'id')), $num_subjects);
        
        foreach ((array)$selected_subjects as $subject_id) {
            $subject = array_filter($subjects, function($s) use ($subject_id) {
                return $s['id'] == $subject_id;
            });
            $subject = reset($subject);
            
            // Try to find available time slot
            $assigned = false;
            $attempts = 0;
            
            while (!$assigned && $attempts < 50) {
                $day = $days[array_rand($days)];
                $start_idx = array_rand($time_slots);
                $start_time = $time_slots[$start_idx];
                
                // Calculate end time (1.5 hours for lab subjects, 1 hour for lecture)
                $duration = ($subject['requires_lab'] || $teacher['preferred_lab_id']) ? 90 : 60;
                $end_time = date('H:i:s', strtotime($start_time) + $duration * 60);
                
                // Check if within operating hours
                if (strtotime($end_time) > strtotime('17:00:00')) {
                    $attempts++;
                    continue;
                }
                
                // Check for conflicts
                if (!checkConflicts($pdo, $teacher['preferred_lab_id'], $day, $start_time, $end_time)) {
                    // Check if teacher is available (not teaching at same time)
                    $teacher_conflict = $pdo->prepare("
                        SELECT id FROM schedules 
                        WHERE teacher_id = ? AND day_of_week = ? AND status = 'scheduled'
                        AND (
                            (start_time <= ? AND end_time > ?) OR
                            (start_time < ? AND end_time >= ?)
                        )
                    ");
                    $teacher_conflict->execute([
                        $teacher['id'], $day, $start_time, $start_time, $end_time, $end_time
                    ]);
                    
                    if (!$teacher_conflict->fetch()) {
                        // Create schedule
                        $stmt = $pdo->prepare("
                            INSERT INTO schedules 
                            (teacher_id, subject_id, section_id, lab_id, day_of_week, 
                             start_time, end_time, semester, school_year, created_by, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled')
                        ");
                        
                        $stmt->execute([
                            $teacher['id'],
                            $subject['id'],
                            $teacher['section_id'],
                            $teacher['preferred_lab_id'],
                            $day,
                            $start_time,
                            $end_time,
                            '1st Semester',
                            '2024-2025',
                            $_SESSION['user_id']
                        ]);
                        
                        $generated++;
                        $assigned = true;
                    }
                } else {
                    $conflicts++;
                }
                
                $attempts++;
            }
        }
    }
    
    $end_time = microtime(true);
    $execution_time = round($end_time - $start_time, 2);
    
    return [
        'success' => true,
        'generated' => $generated,
        'conflicts_avoided' => $conflicts,
        'time_taken' => $execution_time
    ];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate'])) {
    $result = autoGenerateSchedule($pdo);
}

// Get current schedules
$schedules = $pdo->query("
    SELECT s.*, l.lab_name, u.full_name as teacher_name,
           sec.section_code, sub.subject_name
    FROM schedules s
    JOIN labs l ON s.lab_id = l.id
    JOIN teachers t ON s.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN sections sec ON s.section_id = sec.id
    JOIN subjects sub ON s.subject_id = sub.id
    WHERE s.status = 'scheduled'
    ORDER BY s.day_of_week, s.start_time
    LIMIT 50
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Schedule - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* Add to existing admin styles */
        .generate-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .generate-btn {
            background: white;
            color: #667eea;
            border: none;
            padding: 1rem 3rem;
            font-size: 1.2rem;
            border-radius: 50px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 1rem;
            transition: transform 0.3s;
        }
        
        .generate-btn:hover {
            transform: scale(1.05);
        }
        
        .result-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            border-left: 4px solid #28a745;
        }
        
        .metric {
            display: inline-block;
            margin: 0 1rem;
            text-align: center;
        }
        
        .metric-value {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .metric-label {
            color: #666;
        }
        
        .time-badge {
            background: #28a745;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h2>Schedule Generator</h2>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="generate_schedule.php">Generate Schedule</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="generate-card">
            <h2>Auto-Generate Semester Schedule</h2>
            <p>Click the button below to automatically generate a conflict-free schedule</p>
            <form method="POST">
                <button type="submit" name="generate" class="generate-btn">
                    🚀 Generate Schedule
                </button>
            </form>
        </div>
        
        <?php if(isset($result)): ?>
            <div class="result-card">
                <h3>✅ Schedule Generated Successfully!</h3>
                <div style="display: flex; justify-content: space-around; margin-top: 1rem;">
                    <div class="metric">
                        <div class="metric-value"><?php echo $result['generated']; ?></div>
                        <div class="metric-label">Classes Generated</div>
                    </div>
                    <div class="metric">
                        <div class="metric-value"><?php echo $result['conflicts_avoided']; ?></div>
                        <div class="metric-label">Conflicts Avoided</div>
                    </div>
                    <div class="metric">
                        <div class="time-badge">⚡ <?php echo $result['time_taken']; ?> seconds</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <h2>Recent Generated Schedules</h2>
            <table>
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Teacher</th>
                        <th>Section</th>
                        <th>Lab</th>
                        <th>Day</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($schedules as $schedule): ?>
                        <tr>
                            <td><?php echo $schedule['subject_name']; ?></td>
                            <td><?php echo $schedule['teacher_name']; ?></td>
                            <td>Section <?php echo $schedule['section_code']; ?></td>
                            <td><?php echo $schedule['lab_name']; ?></td>
                            <td><?php echo $schedule['day_of_week']; ?></td>
                            <td>
                                <?php echo date('h:i A', strtotime($schedule['start_time'])); ?> - 
                                <?php echo date('h:i A', strtotime($schedule['end_time'])); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>