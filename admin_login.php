<?php
// admin_login.php - Simple Admin Access
require_once 'config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Redirect if already logged in as admin
if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'admin') {
    header("Location: admin/dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    
    // Simple hardcoded check for admin (as requested: "hindi na kailangan mag login kapag admin")
    // Can also check DB but keeping simple
    if ($password === 'admin123') {
        // Create/find admin user or just set session
        // For simplicity, just set admin session (no DB lookup needed)
        $_SESSION['user_id'] = 1; // Default admin ID
        $_SESSION['username'] = 'admin';
        $_SESSION['user_type'] = 'admin';
        $_SESSION['full_name'] = 'Admin User';
        
        header("Location: admin/dashboard.php");
        exit();
    } else {
        $error = '❌ Invalid admin password';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Access</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .admin-container {
            background: rgba(255,255,255,0.95);
            border-radius: 25px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
            padding: 50px;
            width: 100%;
            max-width: 450px;
            text-align: center;
        }
        
        .admin-icon {
            font-size: 6rem;
            margin-bottom: 1.5rem;
        }
        
        h2 {
            color: #333;
            font-size: 2.2rem;
            margin-bottom: 1rem;
        }
        
        p {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 2rem;
        }
        
        .password-group {
            margin-bottom: 2rem;
        }
        
        .password-group label {
            display: block;
            margin-bottom: 1rem;
            color: #555;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .password-group input {
            width: 100%;
            padding: 16px 20px;
            border: 3px solid #e0e0e0;
            border-radius: 15px;
            font-size: 1.2rem;
            text-align: center;
            letter-spacing: 2px;
            transition: all 0.3s;
            font-family: monospace;
        }
        
        .password-group input:focus {
            outline: none;
            border-color: #ff6b6b;
            box-shadow: 0 0 0 4px rgba(255,107,107,0.2);
        }
        
        .admin-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 1.3rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .admin-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(102,126,234,0.4);
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border: 1px solid #fcc;
            font-weight: 500;
        }
        
        .hint {
            background: #f0f8ff;
            padding: 12px;
            border-radius: 10px;
            margin-top: 1.5rem;
            font-size: 0.95rem;
            color: #0066cc;
            border-left: 4px solid #667eea;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-icon">👑</div>
        <h2>Admin Access</h2>
        <p>Enter admin password to access control panel</p>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="password-group">
                <label for="password">🔑 Admin Password</label>
                <input type="password" id="password" name="password" 
                       placeholder="Enter password" required autofocus>
            </div>
            <button type="submit" class="admin-btn">Access Admin Panel</button>
        </form>
        
        <div class="hint">
            💡 Tip: Use default admin password for quick access
        </div>
    </div>
</body>
</html>
