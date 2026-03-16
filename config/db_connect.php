<?php
// config/db_connect.php

$host = 'localhost';
$dbname = 'hackathon'; // <?php eto ang pangalan ng database mo
$username = 'root';
$password = ''; // <?php walang password ang default XAMPP

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Optional: Set charset to utf8
    $pdo->exec("SET NAMES utf8mb4");
    
} catch(PDOException $e) {
    // For development - show error
    die("Connection failed: " . $e->getMessage());
    
    // For production - log error instead
    // error_log("Database connection failed: " . $e->getMessage());
    // die("Database connection error. Please try again later.");
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Optional: Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Optional: Function to check user type
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function isTeacher() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'teacher';
}

function isStudent() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'student';
}

// Optional: Function to redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

// Optional: Function to check specific user type
function requireUserType($type) {
    requireLogin();
    if ($_SESSION['user_type'] !== $type) {
        header("Location: ../login.php");
        exit();
    }
}
?>