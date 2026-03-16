<?php
// admin/sections.php
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle Add Section
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_section'])) {
    $section_code = $_POST['section_code'];
    $year_level = $_POST['year_level'];
    
    $stmt = $pdo->prepare("INSERT INTO sections (section_code, year_level) VALUES (?, ?)");
    $stmt->execute([$section_code, $year_level]);
    
    $success = "Section added successfully!";
}

// Handle Delete Section
if (isset($_GET['delete'])) {
    $section_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM sections WHERE id = ?");
    $stmt->execute([$section_id]);
    header("Location: sections.php");
    exit();
}

// Get all sections
$sections = $pdo->query("SELECT * FROM sections ORDER BY section_code")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Sections</title>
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
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .btn-danger {
            background: #dc3545;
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
        }
        
        td {
            padding: 0.75rem;
            border-bottom: 1px solid #ddd;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h2>Manage Sections</h2>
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
            <div class="alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h3>Add New Section</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Section Code (301-308):</label>
                    <input type="text" name="section_code" required placeholder="e.g., 301">
                </div>
                <div class="form-group">
                    <label>Year Level:</label>
                    <select name="year_level" required>
                        <option value="1">1st Year</option>
                        <option value="2">2nd Year</option>
                        <option value="3">3rd Year</option>
                        <option value="4">4th Year</option>
                    </select>
                </div>
                <button type="submit" name="add_section" class="btn">Add Section</button>
            </form>
        </div>
        
        <div class="card">
            <h3>Sections List</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Section Code</th>
                        <th>Year Level</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($sections as $section): ?>
                    <tr>
                        <td><?php echo $section['id']; ?></td>
                        <td>Section <?php echo $section['section_code']; ?></td>
                        <td><?php echo $section['year_level']; ?>rd Year</td>
                        <td>
                            <?php if($section['is_active']): ?>
                                <span style="color: #28a745;">Active</span>
                            <?php else: ?>
                                <span style="color: #dc3545;">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?delete=<?php echo $section['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>