<?php
// admin/teachers.php
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle Add Teacher
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_teacher'])) {
    $full_name = trim($_POST['full_name']);
    $expertise = trim($_POST['expertise']);
    
    // Generate username: tanggalin ang mga special characters at spaces
    $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', str_replace(' ', '', $full_name)));
    
    // Check kung existing na ang username
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    
    if ($check->rowCount() > 0) {
        // Kung existing, mag-add ng random number
        $username = $username . rand(100, 999);
    }
    
    $password = password_hash('teacher123', PASSWORD_DEFAULT);
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Insert sa users table
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, user_type) VALUES (?, ?, ?, 'teacher')");
        $stmt->execute([$username, $password, $full_name]);
        
        $user_id = $pdo->lastInsertId();
        
        // Insert sa teachers table
        $stmt = $pdo->prepare("INSERT INTO teachers (user_id, expertise) VALUES (?, ?)");
        $stmt->execute([$user_id, $expertise]);
        
        $pdo->commit();
        
        $success = "Teacher added successfully! Username: " . $username . " / Password: teacher123";
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Error adding teacher: " . $e->getMessage();
    }
}

// Handle Delete Teacher
if (isset($_GET['delete'])) {
    $teacher_id = $_GET['delete'];
    
    // Kunin ang user_id bago i-delete
    $get_user = $pdo->prepare("SELECT user_id FROM teachers WHERE id = ?");
    $get_user->execute([$teacher_id]);
    $teacher = $get_user->fetch();
    
    if ($teacher) {
        // Delete muna sa teachers table
        $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
        $stmt->execute([$teacher_id]);
        
        // Delete sa users table
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$teacher['user_id']]);
    }
    
    header("Location: teachers.php");
    exit();
}

// Handle Update Teacher Details
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_teacher'])) {
    $teacher_id = $_POST['teacher_id'];
    $expertise = trim($_POST['expertise']);
    
    $stmt = $pdo->prepare("UPDATE teachers SET expertise = ? WHERE id = ?");
    $stmt->execute([$expertise, $teacher_id]);
    
    $update_success = "Teacher details updated!";
}

// Handle Assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_teacher'])) {
    $teacher_id = $_POST['teacher_id'];
    $lab_id = $_POST['lab_id'] ?: null;
    $section_id = $_POST['section_id'] ?: null;
    
    $stmt = $pdo->prepare("UPDATE teachers SET preferred_lab_id = ?, assigned_section_id = ? WHERE id = ?");
    $stmt->execute([$lab_id, $section_id, $teacher_id]);
    
    $assign_success = "Teacher assigned successfully!";
}

// Load teacher to edit for form
$teacher_to_edit = null;
if (isset($_POST['teacher_id'])) {
    $teacher_id = $_POST['teacher_id'];
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
    $stmt->execute([$teacher_id]);
    $teacher_to_edit = $stmt->fetch();
}

// Get all teachers
$teachers = $pdo->query("
    SELECT t.*, u.full_name, u.username, l.lab_name, s.section_code 
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN labs l ON t.preferred_lab_id = l.id
    LEFT JOIN sections s ON t.assigned_section_id = s.id
    ORDER BY u.full_name
")->fetchAll();

// Get labs and sections for assignment
$labs = $pdo->query("SELECT * FROM labs ORDER BY lab_number")->fetchAll();
$sections = $pdo->query("SELECT * FROM sections ORDER BY section_code")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Teachers</title>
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
            transition: background 0.3s;
        }
        
        .nav-links a:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .container {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            transition: opacity 0.3s;
        }
        
        .btn:hover {
            opacity: 0.9;
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #667eea;
            color: white;
            padding: 0.75rem;
            text-align: left;
            font-weight: 500;
        }
        
        td {
            padding: 0.75rem;
            border-bottom: 1px solid #ddd;
        }
        
        tr:hover {
            background: #f5f5f5;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }
        
        .badge {
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            font-size: 0.85rem;
            display: inline-block;
        }
        
        .badge-success {
            background: #28a745;
            color: white;
        }
        
        .badge-warning {
            background: #ffc107;
            color: #333;
        }
        
        .badge-info {
            background: #17a2b8;
            color: white;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h2>👥 Manage Teachers</h2>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="teachers.php">Teachers</a>
            <a href="sections.php">Sections</a>
            <a href="subjects.php">Subjects</a>
            <a href="schedules.php">Schedules</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <?php if(isset($success)): ?>
            <div class="alert-success">✅ <?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert-error">❌ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if(isset($assign_success)): ?>
            <div class="alert-success">✅ <?php echo $assign_success; ?></div>
        <?php endif; ?>
        
    <div class="card">
                <h3>📋 Quick Stats</h3>
                <div style="text-align: center; padding: 1rem;">
                    <div style="font-size: 3rem; color: #667eea;"><?php echo count($teachers); ?></div>
                    <div style="color: #666;">Total Signup Teachers</div>
                </div>
                <div style="margin-top: 1rem;">
                    <h4>Assignment Status:</h4>
                    <?php 
                    $assigned = array_filter($teachers, function($t) {
                        return $t['lab_name'] && $t['section_code'];
                    });
                    ?>
                    <p>📍 Assigned (Lab+Section): <?php echo count($assigned); ?></p>
                    <p>⏳ Pending: <?php echo count($teachers) - count($assigned); ?></p>
                </div>
            </div>
            <div class="card">
                <h3>✏️ Edit Selected Teacher</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Select Teacher:</label>
                        <select name="teacher_id" required>
                            <option value="">Choose teacher to edit...</option>
                            <?php foreach($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>"><?php echo $teacher['full_name']; ?> (@<?php echo $teacher['username']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Expertise:</label>
                        <textarea name="expertise" rows="3" placeholder="Programming, Database..."><?php echo isset($teacher_to_edit) ? $teacher_to_edit['expertise'] : ''; ?></textarea>
                    </div>
                    <button type="submit" name="update_teacher" class="btn btn-success">Update Teacher</button>
                </form>
            </div>
        
        <div class="card">
            <h3>📋 Teacher List</h3>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Expertise</th>
                        <th>Assigned Lab</th>
                        <th>Assigned Section</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($teachers as $teacher): ?>
                    <tr>
                        <td><strong><?php echo $teacher['full_name']; ?></strong></td>
                        <td><span class="badge badge-info"><?php echo $teacher['username']; ?></span></td>
                        <td><?php echo $teacher['expertise'] ?: '—'; ?></td>
                        <td>
                            <?php if($teacher['lab_name']): ?>
                                <span class="badge badge-success"><?php echo $teacher['lab_name']; ?></span>
                            <?php else: ?>
                                <span class="badge badge-warning">Not assigned</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($teacher['section_code']): ?>
                                <span class="badge badge-success">Section <?php echo $teacher['section_code']; ?></span>
                            <?php else: ?>
                                <span class="badge badge-warning">Not assigned</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?delete=<?php echo $teacher['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this teacher?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if(empty($teachers)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 2rem; color: #666;">
                            No teachers yet. Add your first teacher above.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="card">
            <h3>📍 Assign Teacher to Lab & Section</h3>
            <form method="POST">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Select Teacher:</label>
                        <select name="teacher_id" required>
                            <option value="">Choose teacher...</option>
                            <?php foreach($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>"><?php echo $teacher['full_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Assign Lab:</label>
                        <select name="lab_id">
                            <option value="">-- No Lab --</option>
                            <?php foreach($labs as $lab): ?>
                                <option value="<?php echo $lab['id']; ?>"><?php echo $lab['lab_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Assign Section:</label>
                        <select name="section_id">
                            <option value="">-- No Section --</option>
                            <?php foreach($sections as $section): ?>
                                <option value="<?php echo $section['id']; ?>">Section <?php echo $section['section_code']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="display: flex; align-items: flex-end;">
                        <button type="submit" name="assign_teacher" class="btn btn-success" style="width: 100%;">Assign Teacher</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</body>
</html>