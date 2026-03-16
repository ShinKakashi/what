<?php
// admin/add_schedule.php
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get all teachers
$teachers = $pdo->query("
    SELECT t.id, u.full_name 
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    ORDER BY u.full_name
")->fetchAll();

// Get all labs
$labs = $pdo->query("SELECT * FROM labs ORDER BY lab_number")->fetchAll();

// Get all sections
$sections = $pdo->query("SELECT * FROM sections ORDER BY section_code")->fetchAll();

// Get all subjects
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY subject_code")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_schedule'])) {
    $teacher_id = $_POST['teacher_id'];
    $lab_id = $_POST['lab_id'];
    $section_id = $_POST['section_id'];
    $subject_id = $_POST['subject_id'];
    $day_of_week = $_POST['day_of_week'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    
    // Check for conflicts
    $check = $pdo->prepare("
        SELECT * FROM schedules 
        WHERE lab_id = ? AND day_of_week = ? 
        AND (
            (start_time <= ? AND end_time > ?) OR
            (start_time < ? AND end_time >= ?)
        )
    ");
    $check->execute([$lab_id, $day_of_week, $start_time, $start_time, $end_time, $end_time]);
    
    if ($check->rowCount() > 0) {
        $error = "⚠️ Conflict: Lab is already booked at this time!";
    } else {
        // Insert schedule
        $stmt = $pdo->prepare("
            INSERT INTO schedules (teacher_id, lab_id, section_id, subject_id, day_of_week, start_time, end_time, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'scheduled')
        ");
        
        if ($stmt->execute([$teacher_id, $lab_id, $section_id, $subject_id, $day_of_week, $start_time, $end_time])) {
            $success = "✅ Schedule added successfully!";
        } else {
            $error = "❌ Error adding schedule";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Schedule</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            margin-left: 1.5rem;
            padding: 0.5rem 1rem;
            border-radius: 5px;
        }
        
        .container {
            padding: 2rem;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        h2 {
            color: #333;
            margin-bottom: 1.5rem;
            border-bottom: 3px solid #667eea;
            padding-bottom: 0.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .form-group select, .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-group select:focus, .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        
        .time-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }
        
        .day-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: #f0f0f0;
            border-radius: 5px;
            margin-right: 0.5rem;
            cursor: pointer;
        }
        
        .day-badge.selected {
            background: #667eea;
            color: white;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h2>➕ Add Schedule</h2>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="teachers.php">Teachers</a>
            <a href="sections.php">Sections</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="card">
            <h2>Assign Teaching Schedule</h2>
            
            <?php if(isset($success)): ?>
                <div class="alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>👨‍🏫 Select Teacher</label>
                    <select name="teacher_id" required>
                        <option value="">-- Choose Teacher --</option>
                        <?php foreach($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>"><?php echo $teacher['full_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>🏢 Select Lab</label>
                    <select name="lab_id" required>
                        <option value="">-- Choose Lab --</option>
                        <?php foreach($labs as $lab): ?>
                            <option value="<?php echo $lab['id']; ?>"><?php echo $lab['lab_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>📚 Select Section</label>
                    <select name="section_id" required>
                        <option value="">-- Choose Section --</option>
                        <?php foreach($sections as $section): ?>
                            <option value="<?php echo $section['id']; ?>">Section <?php echo $section['section_code']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>📖 Select Subject</label>
                    <select name="subject_id" required>
                        <option value="">-- Choose Subject --</option>
                        <?php foreach($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>">
                                <?php echo $subject['subject_code']; ?> - <?php echo $subject['subject_name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>📅 Day of Week</label>
                    <select name="day_of_week" required>
                        <option value="">-- Choose Day --</option>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>
                        <option value="Saturday">Saturday</option>
                    </select>
                </div>
                
                <div class="time-row">
                    <div class="form-group">
                        <label>⏰ Start Time</label>
                        <input type="time" name="start_time" required>
                    </div>
                    
                    <div class="form-group">
                        <label>⏰ End Time</label>
                        <input type="time" name="end_time" required>
                    </div>
                </div>
                
                <button type="submit" name="add_schedule" class="btn">➕ Add Schedule</button>
            </form>
            
            <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #eee;">
                <h3>📋 Sample Schedule Format:</h3>
                <ul style="margin-top: 0.5rem; color: #666;">
                    <li>AMC: 7:30 AM - 10:30 AM (Lab 1)</li>
                    <li>BMV: 10:30 AM - 1:30 PM (Lab 2)</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>