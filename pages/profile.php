<?php
if (!isset($_SESSION)) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /web/estate-app/index.php?page=login');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    try {
        // Get current user data
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verify current password if changing password
        if (!empty($new_password)) {
            if (!password_verify($current_password, $user['password'])) {
                $error = "Current password is incorrect";
            } elseif ($new_password !== $confirm_password) {
                $error = "New passwords do not match";
            } else {
                // Update password
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([password_hash($new_password, PASSWORD_DEFAULT), $_SESSION['user_id']]);
                $success = "Password updated successfully";
            }
        }
        
        // Update profile if no password error
        if (empty($error)) {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $_SESSION['user_id']]);
            $success = empty($success) ? "Profile updated successfully" : $success;
        }
    } catch (PDOException $e) {
        $error = "An error occurred. Please try again later.";
    }
}

// Get current user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    :root {
        --primary-color: #dc3545;
        --secondary-color: #6c757d;
        --dark-color: #343a40;
        --light-color: #f8f9fa;
        --success-color: #28a745;
        --danger-color: #dc3545;
        --border-color: #dee2e6;
        --shadow-color: rgba(0, 0, 0, 0.1);
    }

    body {
        background-color: #f5f5f5;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    .navbar {
        background-color: white;
        padding: 1rem 2rem;
        box-shadow: 0 2px 4px var(--shadow-color);
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .nav-container {
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 2rem;
    }

    .nav-logo {
        font-size: 1.5rem;
        font-weight: bold;
        color: var(--primary-color);
        text-decoration: none;
        margin-right: auto;
    }

    .nav-links {
        display: flex;
        gap: 2rem;
        align-items: center;
        margin-left: auto;
    }

    .nav-links a {
        color: var(--dark-color);
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s;
    }

    .nav-links a:hover {
        color: var(--primary-color);
    }

    .nav-links .btn {
        padding: 0.5rem 1rem;
        border-radius: 4px;
        background-color: var(--primary-color);
        color: white;
        text-decoration: none;
        transition: all 0.3s;
    }

    .nav-links .btn:hover {
        background-color: #c82333;
    }

    .mobile-menu-btn {
        display: none;
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: var(--dark-color);
    }

    .profile-page {
        flex: 1;
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
        width: 100%;
    }

    .profile-container {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px var(--shadow-color);
        overflow: hidden;
    }

    .profile-header {
        background: linear-gradient(135deg, var(--primary-color), #c82333);
        color: white;
        padding: 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .header-content h2 {
        margin: 0;
        font-size: 1.75rem;
        font-weight: 600;
    }

    .header-content p {
        margin: 0.5rem 0 0;
        opacity: 0.9;
    }

    .btn-secondary {
        background-color: rgba(255, 255, 255, 0.2);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.3);
        padding: 0.5rem 1rem;
        border-radius: 4px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.3s;
    }

    .btn-secondary:hover {
        background-color: rgba(255, 255, 255, 0.3);
    }

    .alert {
        padding: 1rem;
        border-radius: 4px;
        margin: 1rem 0;
    }

    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .profile-form {
        padding: 2rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: var(--dark-color);
        font-weight: 500;
    }

    .form-group input {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid var(--border-color);
        border-radius: 4px;
        font-size: 1rem;
        transition: border-color 0.3s;
    }

    .form-group input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
    }

    .form-group input:disabled {
        background-color: var(--light-color);
        cursor: not-allowed;
    }

    .form-actions {
        margin-top: 2rem;
        display: flex;
        justify-content: flex-end;
    }

    .btn-primary {
        background-color: var(--primary-color);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 4px;
        font-size: 1rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s;
    }

    .btn-primary:hover {
        background-color: #c82333;
        transform: translateY(-1px);
    }

    @media (max-width: 768px) {
        .nav-container {
            flex-direction: column;
            align-items: flex-start;
        }

        .nav-links {
            display: none;
            flex-direction: column;
            width: 100%;
            gap: 1rem;
            padding: 1rem 0;
        }

        .nav-links.active {
            display: flex;
        }

        .mobile-menu-btn {
            display: block;
            position: absolute;
            right: 1rem;
            top: 1rem;
        }

        .nav-logo {
            margin-bottom: 1rem;
        }

        .profile-page {
            padding: 1rem;
        }

        .profile-header {
            padding: 1.5rem;
            flex-direction: column;
            align-items: flex-start;
            text-align: center;
        }

        .header-content {
            width: 100%;
            text-align: center;
        }

        .btn-secondary {
            width: 100%;
            justify-content: center;
        }

        .profile-form {
            padding: 1.5rem;
        }

        .form-actions {
            flex-direction: column;
        }

        .btn-primary {
            width: 100%;
        }
    }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="/web/estate-app/index.php" class="nav-logo">Estate App</a>
            <button class="mobile-menu-btn" onclick="toggleMenu()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="nav-links" id="navLinks">
                <a href="/web/estate-app/index.php">Home</a>
                <a href="/web/estate-app/index.php?page=blog">News</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="/web/estate-app/index.php?page=admin_dashboard">Admin Dashboard</a>
                    <?php else: ?>
                        <a href="/web/estate-app/index.php?page=user_dashboard">Dashboard</a>
                    <?php endif; ?>
                    <a href="/web/estate-app/index.php?page=profile">Profile</a>
                    <a href="/web/estate-app/index.php?page=logout" class="btn">Logout</a>
                <?php else: ?>
                    <a href="/web/estate-app/index.php?page=login" class="btn">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="profile-page">
        <div class="profile-container">
            <div class="profile-header">
                <div class="header-content">
                    <h2>My Profile</h2>
                    <p>Manage your account information</p>
                </div>
                <a href="/web/estate-app/index.php" class="btn-secondary">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="profile-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                </div>
                
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" placeholder="Enter current password to change">
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Enter new password">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function toggleMenu() {
        const navLinks = document.getElementById('navLinks');
        navLinks.classList.toggle('active');
    }
    </script>
</body>
</html> 