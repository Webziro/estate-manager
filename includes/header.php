<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estate Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">EstateMS</a>
            <ul class="nav-links">
                <?php if ($isLoggedIn): ?>
                    <?php if ($userRole == 'admin'): ?>
                        <li><a href="index.php?page=admin_dashboard">Admin Dashboard</a></li>
                        <li><a href="index.php?page=manage_residents">Residents</a></li>
                        <li><a href="index.php?page=manage_dues">Monthly Dues</a></li>
                    <?php else: ?>
                        <li><a href="index.php?page=user_dashboard">Dashboard</a></li>
                        <li><a href="index.php?page=payments">Payments</a></li>
                        <li><a href="index.php?page=profile">Profile</a></li>
                    <?php endif; ?>
                    <li><a href="index.php?page=logout">Logout</a></li>
                <?php else: ?>
                    <li><a href="index.php?page=login">Login</a></li>
                    <li><a href="index.php?page=register">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    <main class="container"> 