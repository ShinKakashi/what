<?php
// student/dashboard.php
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'student') {
    header("Location: ../login.php");
    exit();
}

// Get student's schedules
$stmt = $pdo->prepare("
    SELECT s.*, l.lab_name, sub.subject_name, sec.section_code,
           u.full_name as teacher_name
    FROM student_schedules ss
    JOIN schedules s ON ss.schedule_id = s.id
    JOIN labs l ON s.lab_id = l.id
    JOIN subjects sub ON s.subject_id = sub.id
    JOIN sections sec ON s.section_id = sec.id
    JOIN teachers t ON s.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    WHERE ss.student_id = ? AND ss.status = 'enrolled'
    ORDER BY s.day_of_week, s.start_time
");
$stmt->execute([$_SESSION['user_id']]);
$schedules = $stmt->fetchAll();

// Group schedules by day
$schedules_by_day = [];
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
foreach($days as $day) {
    $schedules_by_day[$day] = [];
}

foreach($schedules as $schedule) {
    // Avoid warnings if day_of_week is missing or not one of the expected days
    $day = $schedule['day_of_week'] ?? null;
    if (!$day || !isset($schedules_by_day[$day])) {
        continue;
    }
    $schedules_by_day[$day][] = $schedule;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        
        .navbar {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            margin-left: 2rem;
            padding: 0.5rem 1rem;
            border-radius: 5px;
        }
        
        .container {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        
        .schedule-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .day-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .day-header {
            background: #007bff;
            color: white;
            padding: 1rem;
            font-weight: bold;
            text-align: center;
        }
        
        .day-header.today {
            background: #28a745;
        }
        
        .class-item {
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .class-item:last-child {
            border-bottom: none;
        }
        
        .class-subject {
            font-weight: bold;
            color: #333;
            margin-bottom: 0.25rem;
        }
        
        .class-time {
            font-size: 0.9rem;
            color: #007bff;
            margin-bottom: 0.25rem;
        }
        
        .class-room {
            font-size: 0.9rem;
            color: #666;
        }
        
        .class-teacher {
            font-size: 0.85rem;
            color: #28a745;
            margin-top: 0.25rem;
        }
        
        .no-class {
            padding: 2rem;
            text-align: center;
            color: #666;
        }
        
        .summary-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #007bff;
        }
        
        .stat-label {
            color: #666;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h2>Student Portal</h2>
        <div class="nav-links">
            <a href="dashboard.php">My Schedule</a>
            <a href="view_labs.php">Lab Information</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="welcome-card">
            <h3>Welcome, <?php echo $_SESSION['full_name']; ?>!</h3>
            <p>Here's your class schedule for this semester.</p>
        </div>
        
        <div class="schedule-grid">
            <?php 
            $today = date('l');
            foreach($days as $day): 
                $classes = $schedules_by_day[$day];
                $is_today = ($day == $today);
            ?>
                <div class="day-card">
                    <div class="day-header <?php echo $is_today ? 'today' : ''; ?>">
                        <?php echo $day; ?>
                        <?php if($is_today): ?>
                            <span style="font-size: 0.8rem; display: block;">Today</span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if(!empty($classes)): ?>
                        <?php foreach($classes as $class): ?>
                            <div class="class-item">
                                <div class="class-subject"><?php echo $class['subject_name']; ?></div>
                                <div class="class-time">
                                    <?php echo date('h:i A', strtotime($class['start_time'])); ?> - 
                                    <?php echo date('h:i A', strtotime($class['end_time'])); ?>
                                </div>
                                <div class="class-room">Room: <?php echo $class['lab_name']; ?></div>
                                <div class="class-teacher">Teacher: <?php echo $class['teacher_name']; ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-class">
                            <p>No classes scheduled</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="summary-card">
            <h3>Schedule Summary</h3>
            <div class="summary-stats">
                <div class="stat-item">
                    <div class="stat-value"><?php echo count($schedules); ?></div>
                    <div class="stat-label">Total Classes</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">
                        <?php
                        $unique_days = count(array_filter($schedules_by_day, function($day) {
                            return !empty($day);
                        }));
                        echo $unique_days;
                        ?>
                    </div>
                    <div class="stat-label">Active Days</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">
                        <?php
                        $total_hours = 0;
                        foreach($schedules as $class) {
                            $start = strtotime($class['start_time']);
                            $end = strtotime($class['end_time']);
                            $total_hours += ($end - $start) / 3600;
                        }
                        echo number_format($total_hours, 1);
                        ?>
                    </div>
                    <div class="stat-label">Weekly Hours</div>
                </div>
            </div>
        </div>
        
        <?php if(empty($schedules)): ?>
            <div style="text-align: center; padding: 3rem; background: white; border-radius: 10px; margin-top: 2rem;">
                <p style="color: #666;">You don't have any classes assigned yet. Please check with your teacher.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>