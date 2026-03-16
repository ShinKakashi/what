<?php
// index.php - Role Selector Landing Page
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Schedule System - Select Role</title>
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
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            color: white;
            margin-bottom: 3rem;
        }
        
        .header h1 {
            font-size: 3rem;
            margin-bottom: 0.5rem;
            text-shadow: 0 4px 8px rgba(0,0,0,0.3);
        }
        
        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .role-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            max-width: 1000px;
            width: 100%;
        }
        
        .role-btn {
            background: rgba(255,255,255,0.95);
            border: none;
            border-radius: 20px;
            padding: 3rem 2rem;
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            position: relative;
            overflow: hidden;
        }
        
        .role-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: left 0.5s;
        }
        
        .role-btn:hover::before {
            left: 100%;
        }
        
        .role-btn:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
        }
        
        .role-btn:active {
            transform: translateY(-5px);
        }
        
        .admin-btn {
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
            color: white;
        }
        
        .admin-btn:hover {
            background: linear-gradient(135deg, #ff5252, #d32f2f);
        }
        
        .teacher-btn {
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
            color: white;
        }
        
        .teacher-btn:hover {
            background: linear-gradient(135deg, #26a69a, #00796b);
        }
        
        .student-btn {
            background: linear-gradient(135deg, #ffd93d, #f57c00);
            color: #333;
        }
        
        .student-btn:hover {
            background: linear-gradient(135deg, #ffca28, #ff8f00);
        }
        
        .role-icon {
            font-size: 4rem;
            display: block;
            margin-bottom: 1rem;
        }
        
        .role-label {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
        }
        
        .role-desc {
            opacity: 0.8;
            font-size: 1rem;
        }
        
        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }
            
            .role-buttons {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .role-btn {
                padding: 2.5rem 1.5rem;
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🎓 Room Schedule System</h1>
        <p>Select your role to continue</p>
    </div>
    
    <div class="role-buttons">
        <a href="admin_login.php" class="role-btn admin-btn">
            <span class="role-icon">👑</span>
            <div class="role-label">Admin</div>
            <div class="role-desc">Manage schedules & teachers</div>
        </a>
        
        <a href="teacher_auth.php" class="role-btn teacher-btn">
            <span class="role-icon">👨‍🏫</span>
            <div class="role-label">Teacher</div>
            <div class="role-desc">View class schedule</div>
        </a>
        
        <a href="student_auth.php" class="role-btn student-btn">
            <span class="role-icon">👨‍🎓</span>
            <div class="role-label">Student</div>
            <div class="role-desc">View enrolled classes</div>
        </a>
    </div>
</body>
</html>

