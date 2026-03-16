<?php
// teacher/dashboard.php
require_once '../config/db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Check if user is teacher
if ($_SESSION['user_type'] != 'teacher') {
    header("Location: ../login.php");
    exit();
}

// Get teacher information (including assigned lab/section)
$stmt = $pdo->prepare("
    SELECT t.*, u.full_name, u.username,
           l.lab_name AS assigned_lab,
           l.lab_number AS assigned_lab_number,
           s.section_code AS assigned_section
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN labs l ON t.preferred_lab_id = l.id
    LEFT JOIN sections s ON t.assigned_section_id = s.id
    WHERE u.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

if (!$teacher) {
    $stmt = $pdo->prepare("INSERT INTO teachers (user_id) VALUES (?)");
    $stmt->execute([$_SESSION['user_id']]);
    header("Location: dashboard.php");
    exit();
}

// Handle teacher removing an assigned subject
if (isset($_GET['remove_subject'])) {
    $subject_id = intval($_GET['remove_subject']);
    $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ? AND subject_id = ?");
    $stmt->execute([$teacher['id'], $subject_id]);
    header("Location: dashboard.php");
    exit();
}

// Get assigned subjects for this teacher
$assigned_subjects = $pdo->prepare("
    SELECT s.id, s.subject_name, s.subject_code
    FROM teacher_subjects ts
    JOIN subjects s ON ts.subject_id = s.id
    WHERE ts.teacher_id = ?
    ORDER BY s.subject_name
");
$assigned_subjects->execute([$teacher['id']]);
$subjects = $assigned_subjects->fetchAll();

// Get all schedules for this teacher with time and lab details
$schedules = $pdo->prepare("
    SELECT 
        s.id as schedule_id,
        sec.section_code,
        sub.subject_name,
        sub.subject_code,
        l.lab_name,
        l.lab_number,
        s.day_of_week,
        TIME_FORMAT(s.start_time, '%h:%i %p') as start_time_formatted,
        TIME_FORMAT(s.end_time, '%h:%i %p') as end_time_formatted,
        TIME_FORMAT(s.start_time, '%H:%i') as start_time_24,
        TIME_FORMAT(s.end_time, '%H:%i') as end_time_24,
        s.start_time,
        s.end_time,
        (SELECT COUNT(*) FROM student_schedules ss WHERE ss.schedule_id = s.id) as student_count
    FROM schedules s
    JOIN sections sec ON s.section_id = sec.id
    JOIN subjects sub ON s.subject_id = sub.id
    JOIN labs l ON s.lab_id = l.id
    WHERE s.teacher_id = ?
    ORDER BY 
        FIELD(s.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'),
        s.start_time
");
$schedules->execute([$teacher['id']]);
$teacher_schedules = $schedules->fetchAll();

// Get unique labs used by this teacher
$teacher_labs = [];
foreach ($teacher_schedules as $schedule) {
    if (!in_array($schedule['lab_name'], $teacher_labs)) {
        $teacher_labs[] = $schedule['lab_name'];
    }
}

// Group by section
$grouped_sections = [];
foreach ($teacher_schedules as $schedule) {
    $section_code = $schedule['section_code'];
    if (!isset($grouped_sections[$section_code])) {
        $grouped_sections[$section_code] = [
            'section_code' => $section_code,
            'schedules' => []
        ];
    }
    $grouped_sections[$section_code]['schedules'][] = $schedule;
}

// Group by time slots para sa morning, afternoon, evening
$time_slots = [
    'morning' => [],
    'afternoon' => [],
    'evening' => []
];

foreach ($teacher_schedules as $schedule) {
    $hour = (int)date('H', strtotime($schedule['start_time']));
    if ($hour < 12) {
        $time_slots['morning'][] = $schedule;
    } elseif ($hour < 17) {
        $time_slots['afternoon'][] = $schedule;
    } else {
        $time_slots['evening'][] = $schedule;
    }
}

// Format teacher name
$full_name = $_SESSION['full_name'];
$name_parts = explode(' ', trim($full_name));
$last_name = end($name_parts);
$title = (strpos($full_name, 'Mr.') !== false) ? 'Mr.' : 'Ms.';
$display_name = $title . ' ' . $last_name;

// Get assigned sections
$assigned_sections = array_keys($grouped_sections);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .navbar {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            margin-left: 1.5rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
            background: rgba(255,255,255,0.15);
        }
        
        .nav-links a:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }
        
        .container {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* Teacher Profile Card */
        .profile-card {
            background: white;
            border-radius: 25px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            font-weight: bold;
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }
        
        .profile-name h1 {
            font-size: 2.2rem;
            color: #333;
            margin-bottom: 0.3rem;
        }
        
        .profile-name p {
            color: #666;
            font-size: 1rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .stat-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.2rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 10px 20px rgba(102,126,234,0.2);
        }
        
        .stat-label {
            font-size: 0.85rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
        }
        
        .stat-value {
            font-size: 1.3rem;
            font-weight: bold;
        }
        
        /* Labs Badges */
        .labs-container {
            margin-top: 1rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
        }
        
        .lab-badge-primary {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 0.5rem 1.2rem;
            border-radius: 30px;
            font-size: 0.95rem;
            font-weight: 600;
            box-shadow: 0 5px 15px rgba(40,167,69,0.3);
        }
        
        /* Time Slots */
        .time-slots-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .time-slot-card {
            background: white;
            border-radius: 15px;
            padding: 1.2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .time-slot-header {
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid;
        }
        
        .morning-header { color: #f39c12; border-bottom-color: #f39c12; }
        .afternoon-header { color: #3498db; border-bottom-color: #3498db; }
        .evening-header { color: #9b59b6; border-bottom-color: #9b59b6; }
        
        .schedule-item-mini {
            padding: 0.8rem;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 0.8rem;
            font-size: 0.9rem;
        }
        
        .schedule-item-mini:last-child {
            margin-bottom: 0;
        }
        
        .mini-time {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .mini-lab {
            color: #27ae60;
            font-size: 0.8rem;
        }
        
        /* Schedule Cards */
        .schedule-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .section-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            transition: all 0.3s;
        }
        
        .section-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(102,126,234,0.3);
        }
        
        .section-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.2rem;
            font-size: 1.3rem;
            font-weight: bold;
        }
        
        .schedule-item {
            padding: 1.2rem;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .schedule-item:last-child {
            border-bottom: none;
        }
        
        .subject-info {
            flex: 1;
        }
        
        .subject-name {
            font-weight: 600;
            color: #333;
            font-size: 1.1rem;
        }
        
        .time-badge {
            background: #e8f4fd;
            color: #0369a1;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .lab-badge {
            background: #f0f0f0;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            color: #555;
            display: inline-block;
            margin-top: 0.3rem;
        }
        
        .day-badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-left: 0.5rem;
        }
        
        .day-Monday { background: #fee2e2; color: #991b1b; }
        .day-Tuesday { background: #fff3cd; color: #856404; }
        .day-Wednesday { background: #d1e7dd; color: #0f5132; }
        .day-Thursday { background: #cfe2ff; color: #084298; }
        .day-Friday { background: #e2d1f9; color: #5a2d8c; }
        .day-Saturday { background: #f8d7da; color: #842029; }
        
        .no-data {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 20px;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .time-slots-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h2>👨‍🏫 Teacher Portal</h2>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="../logout.php">🚪 Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <!-- Teacher Profile -->
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php echo substr($full_name, 0, 1); ?>
                </div>
                <div class="profile-name">
                    <h1>Welcome, <?php echo $display_name; ?>! 👋</h1>
                    <p>@<?php echo $teacher['username']; ?> • Teacher</p>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-label">Assigned Lab</div>
                    <div class="stat-value"><?php echo $teacher['assigned_lab'] ? $teacher['assigned_lab'] . ' (Lab ' . $teacher['assigned_lab_number'] . ')' : 'None'; ?></div>
                </div>

                <div class="stat-box">
                    <div class="stat-label">Assigned Section</div>
                    <div class="stat-value"><?php echo $teacher['assigned_section'] ? 'Section ' . $teacher['assigned_section'] : 'None'; ?></div>
                </div>

                <div class="stat-box">
                    <div class="stat-label">Total Classes</div>
                    <div class="stat-value"><?php echo count($teacher_schedules); ?></div>
                </div>

                <div class="stat-box">
                    <div class="stat-label">Assigned Subjects</div>
                    <div class="stat-value"><?php echo count($subjects); ?></div>
                </div>
            </div>
            
            <!-- Assigned Subjects -->
            <?php if (!empty($subjects)): ?>
            <div class="subjects-section" style="margin-top: 2rem;">
                <h3 style="color: #333; margin-bottom: 1rem; font-size: 1.5rem;">📚 Your Assigned Subjects</h3>
                <div class="subjects-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1rem;">
                    <?php foreach($subjects as $subject): ?>
                    <div class="subject-card" style="background: white; padding: 1.5rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-left: 5px solid #667eea; position: relative;">
                        <h4 style="margin: 0; color: #333; font-size: 1.2rem;"><?php echo $subject['subject_name']; ?></h4>
                        <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.9rem;">Code: <?php echo $subject['subject_code']; ?></p>
                        <a href="?remove_subject=<?php echo $subject['id']; ?>" class="btn btn-danger" style="position: absolute; top: 1rem; right: 1rem; padding: 0.3rem 0.7rem; font-size: 0.8rem;">Remove</a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
                <div class="stat-box">
                    <div class="stat-label">Username</div>
                    <div class="stat-value"><?php echo $teacher['username']; ?></div>
                </div>
            </div>
            
            <!-- Display All Labs Used -->
            <?php if(!empty($teacher_labs)): ?>
                <div style="margin-top: 1.5rem;">
                    <h4 style="color: #333; margin-bottom: 0.8rem;">🏢 Teaching Labs:</h4>
                    <div class="labs-container">
                        <?php foreach($teacher_labs as $lab): ?>
                            <span class="lab-badge-primary">
                                📍 <?php echo $lab; ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Display Assigned Sections -->
            <?php if(!empty($assigned_sections)): ?>
                <div style="margin-top: 1.5rem;">
                    <h4 style="color: #333; margin-bottom: 0.8rem;">📚 Sections Handled:</h4>
                    <div class="labs-container">
                        <?php foreach($assigned_sections as $sec): ?>
                            <span style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; padding: 0.5rem 1.2rem; border-radius: 30px; font-size: 0.95rem; font-weight: 600;">
                                BSIT - <?php echo $sec; ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Time Slots Summary (Morning, Afternoon, Evening) -->
        <?php if(!empty($teacher_schedules)): ?>
            <div class="time-slots-container">
                <!-- Morning Slot (Before 12 PM) -->
                <div class="time-slot-card">
                    <div class="time-slot-header morning-header">🌅 Morning (7:30 AM - 12:00 PM)</div>
                    <?php if(!empty($time_slots['morning'])): ?>
                        <?php foreach($time_slots['morning'] as $schedule): ?>
                            <div class="schedule-item-mini">
                                <div class="mini-time">⏰ <?php echo $schedule['start_time_formatted']; ?> - <?php echo $schedule['end_time_formatted']; ?></div>
                                <div><strong><?php echo $schedule['subject_name']; ?></strong> (BSIT-<?php echo $schedule['section_code']; ?>)</div>
                                <div class="mini-lab">📍 <?php echo $schedule['lab_name']; ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #999; text-align: center;">No morning classes</p>
                    <?php endif; ?>
                </div>
                
                <!-- Afternoon Slot (12 PM - 5 PM) -->
                <div class="time-slot-card">
                    <div class="time-slot-header afternoon-header">☀️ Afternoon (12:00 PM - 5:00 PM)</div>
                    <?php if(!empty($time_slots['afternoon'])): ?>
                        <?php foreach($time_slots['afternoon'] as $schedule): ?>
                            <div class="schedule-item-mini">
                                <div class="mini-time">⏰ <?php echo $schedule['start_time_formatted']; ?> - <?php echo $schedule['end_time_formatted']; ?></div>
                                <div><strong><?php echo $schedule['subject_name']; ?></strong> (BSIT-<?php echo $schedule['section_code']; ?>)</div>
                                <div class="mini-lab">📍 <?php echo $schedule['lab_name']; ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #999; text-align: center;">No afternoon classes</p>
                    <?php endif; ?>
                </div>
                
                <!-- Evening Slot (After 5 PM) -->
                <div class="time-slot-card">
                    <div class="time-slot-header evening-header">🌙 Evening (5:00 PM - 9:00 PM)</div>
                    <?php if(!empty($time_slots['evening'])): ?>
                        <?php foreach($time_slots['evening'] as $schedule): ?>
                            <div class="schedule-item-mini">
                                <div class="mini-time">⏰ <?php echo $schedule['start_time_formatted']; ?> - <?php echo $schedule['end_time_formatted']; ?></div>
                                <div><strong><?php echo $schedule['subject_name']; ?></strong> (BSIT-<?php echo $schedule['section_code']; ?>)</div>
                                <div class="mini-lab">📍 <?php echo $schedule['lab_name']; ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #999; text-align: center;">No evening classes</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Detailed Schedule by Section -->
        <?php if(empty($grouped_sections)): ?>
            <div class="no-data">
                <h2>📭 No Teaching Schedule Yet</h2>
                <p>Your assigned schedule will appear here once the admin adds it.</p>
            </div>
        <?php else: ?>
            <h2 style="color: white; margin: 2rem 0 1rem 0;">📋 Detailed Schedule by Section</h2>
            <div class="schedule-container">
                <?php foreach($grouped_sections as $section_code => $section): ?>
                    <div class="section-card">
                        <div class="section-header">
                            BSIT - <?php echo $section_code; ?>
                        </div>
                        
                        <?php foreach($section['schedules'] as $schedule): ?>
                            <div class="schedule-item">
                                <div class="subject-info">
                                    <div class="subject-name">
                                        <?php echo $schedule['subject_name']; ?>
                                        <span class="day-badge day-<?php echo $schedule['day_of_week']; ?>">
                                            <?php echo substr($schedule['day_of_week'], 0, 3); ?>
                                        </span>
                                    </div>
                                    <div class="lab-badge">🏢 <?php echo $schedule['lab_name']; ?></div>
                                </div>
                                
                                <div class="time-info">
                                    <div class="time-badge">
                                        <?php echo $schedule['start_time_formatted']; ?> - <?php echo $schedule['end_time_formatted']; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>