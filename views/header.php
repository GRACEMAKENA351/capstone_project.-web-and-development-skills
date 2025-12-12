<?php
// header.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Optional: redirect if user not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - DCMA' : 'DCMA'; ?></title>
    <link rel="stylesheet" href="../public/styles.css">
</head>
<body>
    <header class="main-header">
        <div class="header-content">
            <h1>Dynamic Class Management</h1>
            <nav>
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
                | <a href="../logout.php">Logout</a>
            </nav>
        </div>
    </header>
    <div class="container">
