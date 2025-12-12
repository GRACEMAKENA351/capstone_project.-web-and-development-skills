<?php
session_start(); // Start the session

// Include database config
require_once "config/config.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Not logged in, redirect to login page
    header("Location: login.php");
    exit();
}

// User is logged in, redirect based on role
if ($_SESSION['role'] === 'lecturer') {
    header("Location: views/dashboard_lecture.php");
    exit();
} elseif ($_SESSION['role'] === 'student') {
    header("Location: views/dashboard_student.php");
    exit();
} else {
    // Optional: unknown role, log out
    session_destroy();
    header("Location: login.php");
    exit();
}
?>
