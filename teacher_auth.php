<?php
// teacher_auth.php - Teacher Sign In & Sign Up
require_once 'config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Redirect if already logged in as teacher
if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'teacher') {
    header("Location: teacher/dashboard.php");
    exit();
}

$tab = $_GET['tab'] ?? 'signin';
$error = '';
$success = '';

// Handle Sign In
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signin'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND user_type = 'teacher'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['full_name'] = $user['full_name'];
        
        // Ensure teacher record exists
        $stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?", [$user['id']]);
        $stmt->execute([$user['id']]);
        if (!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO teachers (user_id) VALUES (?)")->execute([$user['id']]);
        }
        
        header("Location: teacher/dashboard.php");
        exit();
    } else {
        $error = 'Invalid Gmail or password';
    }
}

// Handle Sign Up
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $full_name = trim($_POST['full_name']);
    $gmail = trim($_POST['gmail']); // Use as username
    $password = $_POST['password'];
    
    // Validate
    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif (!filter_var($gmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid Gmail address';
    } else {
        // Check if Gmail exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$gmail]);
        if ($stmt->fetch()) {
            $error = 'Gmail already registered';
        } else {
            // Insert new teacher
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, user_type) VALUES (?, ?, ?, 'teacher')");
            if ($stmt->execute([$gmail, $hashed_password, $full_name])) {
                $user_id = $pdo->lastInsertId();
                
                // Create teacher record
                $pdo->prepare("INSERT INTO teachers (user_id) VALUES (?)")->execute([$user_id]);
                
                $success = 'Account created! You can now sign in.';
                $tab = 'signin';
            } else {
                $error = 'Signup failed. Try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Portal - Sign In / Up</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .auth-container {
            background: white;
            border-radius: 25px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.25);
            padding: 40px;
            width: 100%;
            max-width: 450px;
            overflow: hidden;
        }
        .tabs {
            display: flex;
            margin-bottom: 30px;
            background: #f8f9fa;
            border-radius: 15px;
            overflow: hidden;
        }
        .tab-btn {
            flex: 1;
            padding: 15px;
            border: none;
            background: none;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .tab-btn.active {
            background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);
            color: white;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        .form-group input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #4ecdc4;
        }
        .auth-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .auth-btn:hover {
            transform: translateY(-2px);
        }
        .error { background: #fee; color: #c33; padding: 15px; border-radius: 12px; margin-bottom: 20px; border: 1px solid #fcc; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 12px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
        .teacher-header {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        .teacher-header h2 { font-size: 2rem; margin-bottom: 10px; }
        .teacher-header .icon { font-size: 3.5rem; margin-bottom: 10px; display: block; }
        .switch-link {
            text-align: center;
            margin-top: 20px;
            color: #4ecdc4;
            text-decoration: none;
            font-weight: 500;
        }
        .switch-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="teacher-header">
            <span class="icon">👨‍🏫</span>
            <h2>Teacher Portal</h2>
        </div>
        
        <div class="tabs">
            <button class="tab-btn <?php echo $tab === 'signin' ? 'active' : ''; ?>" 
                    onclick="switchTab('signin')">Sign In</button>
            <button class="tab-btn <?php echo $tab === 'signup' ? 'active' : ''; ?>" 
                    onclick="switchTab('signup')">Sign Up</button>
        </div>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <!-- Sign In Form -->
        <form method="POST" id="signin-form" <?php echo $tab !== 'signin' ? 'style="display:none;"' : ''; ?>>
            <div class="form-group">
                <label>Gmail</label>
                <input type="email" name="username" placeholder="yourname@gmail.com" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit" name="signin" class="auth-btn">Sign In</button>
        </form>
        
        <!-- Sign Up Form -->
        <form method="POST" id="signup-form" <?php echo $tab !== 'signup' ? 'style="display:none;"' : ''; ?>>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" placeholder="e.g., John Doe" required>
            </div>
            <div class="form-group">
                <label>Gmail (Username)</label>
                <input type="email" name="gmail" placeholder="yourname@gmail.com" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="At least 6 characters" required minlength="6">
            </div>
            <button type="submit" name="signup" class="auth-btn">Create Account</button>
        </form>
        
        <a href="index.php" class="switch-link">← Back to Role Selection</a>
    </div>
    
    <script>
        function switchTab(tab) {
            document.getElementById('signin-form').style.display = tab === 'signin' ? 'block' : 'none';
            document.getElementById('signup-form').style.display = tab === 'signup' ? 'block' : 'none';
            
            // Update URL
            window.history.replaceState({}, '', '?tab=' + tab);
        }
    </script>
</body>
</html>
