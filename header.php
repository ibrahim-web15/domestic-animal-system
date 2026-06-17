<?php
// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in as pet owner
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'owner') {
    header('Location: ../../../index.php');
    exit();
}

// Get current page for active menu
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Pet Owner Panel'; ?> - Domestic Animal System</title>
    
    <!-- Assets CSS -->
    <link rel="stylesheet" href="../../assets/css/style.css">
    
    <!-- Favicon (optional) -->
    <link rel="shortcut icon" href="../../assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="navbar-brand">
            🐾 Pet Owner Panel
        </div>
        
        <div class="nav-links">
            <a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
            <a href="animals.php" class="<?php echo $current_page == 'animals.php' ? 'active' : ''; ?>">Animals</a>
            <a href="health.php" class="<?php echo $current_page == 'health.php' ? 'active' : ''; ?>">Health</a>
            <a href="feeding.php" class="<?php echo $current_page == 'feeding.php' ? 'active' : ''; ?>">Feeding</a>
            <a href="reports.php" class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">Reports</a>
            <a href="setting.php" class="<?php echo $current_page == 'setting.php' ? 'active' : ''; ?>">Settings</a>
        </div>
        
        <div class="user-menu">
            <span class="user-name">👤 <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></span>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>
    
    <div class="container">