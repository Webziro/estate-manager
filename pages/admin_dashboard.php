<?php
if (!isset($_SESSION)) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /web/estate-app/index.php?page=login');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get statistics
try {
    // Get total residents (users with role = 'user')
    $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
    $total_residents = $stmt->fetchColumn();
    
    // Get pending approvals (users with status = 'pending' and role = 'user')
    $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE status = 'pending' AND role = 'user'");
    $pending_approvals = $stmt->fetchColumn();
    
    // Get total payments this month
    $current_month = date('Y-m');
    $stmt = $conn->prepare("SELECT COUNT(*) FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?");
    $stmt->execute([$current_month]);
    $total_payments = $stmt->fetchColumn();
    
    // Get total payments
    $stmt = $conn->query("SELECT COUNT(*) FROM payments WHERE status = 'completed'");
    $total_payments = $stmt->fetchColumn();
    
    // Get total amount paid
    $stmt = $conn->query("SELECT SUM(amount) FROM payments WHERE status = 'completed'");
    $total_amount_paid = $stmt->fetchColumn() ?: 0;
    
    // Get total amount owed (monthly due * total residents - total amount paid)
    $monthly_due = 10000; // Standard monthly due per resident
    $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
    $total_residents = $stmt->fetchColumn();
    $total_amount_owed = ($monthly_due * $total_residents) - $total_amount_paid;
    
    // Get recent pending residents
    $stmt = $conn->query("
        SELECT id, username, full_name, email, phone, address, status, created_at 
        FROM users 
        WHERE status = 'pending' 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $pending_residents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get pending news articles
    $stmt = $conn->query("
        SELECT n.*, u.full_name as author_name 
        FROM news n 
        LEFT JOIN users u ON n.author_id = u.id 
        WHERE n.status = 'pending' 
        ORDER BY n.created_at DESC LIMIT 5
    ");
    $pending_news = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get active visitors
    $stmt = $conn->query("
        SELECT v.*, u.full_name as resident_name, u.phone as visitor_phone, u.address as visitor_address
        FROM visitors v
        JOIN users u ON v.resident_id = u.id
        WHERE v.status = 'active' AND v.end_time > NOW()
        ORDER BY v.created_at DESC
    ");
    $active_visitors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all residents with their details
    $stmt = $conn->query("
        SELECT id, username, full_name, email, phone, address, status, created_at 
        FROM users 
        WHERE role = 'user' 
        ORDER BY created_at DESC
    ");
    $all_residents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "An error occurred while fetching dashboard data: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
/* Add CSS variables at the top */
:root {
    --primary-color: #dc3545;
    --secondary-color: #6c757d;
    --dark-color: #343a40;
    --light-color: #f8f9fa;
}

.admin-dashboard {
    padding: 2rem;
    max-width: 1200px;
    margin: 0 auto;
}

.dashboard-header {
    margin-bottom: 2rem;
}

.dashboard-header h2 {
    color: var(--dark-color);
    margin: 0 0 0.5rem;
}

.dashboard-header p {
    color: var(--secondary-color);
    margin: 0;
}

.stats-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    border-radius: 8px;
    padding: 1.5rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.stat-icon {
    font-size: 2rem;
    margin-right: 1rem;
    background: var(--light-color);
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}

.stat-info h3 {
    margin: 0;
    font-size: 1rem;
    color: var(--secondary-color);
}

.stat-value {
    font-size: 1.5rem;
    font-weight: 600;
    margin: 0;
    color: var(--primary-color);
}

.dashboard-section {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    margin-bottom: 2rem;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.section-header h3 {
    color: var(--dark-color);
    margin: 0;
}

.table-responsive {
    overflow-x: auto;
}

.table {
    width: 100%;
    border-collapse: collapse;
}

.table th,
.table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.table th {
    font-weight: 600;
    color: var(--secondary-color);
    background: #f8f9fa;
}

.status-badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 500;
}

.status-pending {
    background-color: #fff3cd;
    color: #856404;
}

.status-active {
    background-color: #d4edda;
    color: #155724;
}

.status-inactive {
    background-color: #f8d7da;
    color: #721c24;
}

.action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.action-buttons .btn {
    margin: 0;
    white-space: nowrap;
}

.btn {
    display: inline-block !important;
    padding: 0.5rem 1rem !important;
    border-radius: 8px !important;
    font-size: 0.875rem !important;
    font-weight: 500 !important;
    text-decoration: none !important;
    cursor: pointer !important;
    transition: all 0.3s !important;
    opacity: 1 !important;
    visibility: visible !important;
    border: none !important;
    color: white !important;
    background-color: var(--primary-color) !important;
    margin: 0 !important;
    line-height: 1.5 !important;
    text-align: center !important;
    vertical-align: middle !important;
    user-select: none !important;
    box-shadow: none !important;
}

.btn-primary {
    background-color: var(--primary-color) !important;
    color: white !important;
}

.btn-secondary {
    background-color: var(--light-color) !important;
    color: var(--dark-color) !important;
}

.btn-danger {
    background-color: #dc3545 !important;
    color: white !important;
}

.btn-sm {
    padding: 0.25rem 0.5rem !important;
    font-size: 0.75rem !important;
}

.alert {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.text-muted {
    color: var(--secondary-color);
    text-align: center;
    padding: 2rem;
}

.quick-actions {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.quick-actions h3 {
    color: var(--dark-color);
    margin: 0 0 1rem;
}

.quick-actions .action-buttons {
    display: flex;
    gap: 1rem;
}

@media (max-width: 768px) {
    .admin-dashboard {
        padding: 1rem;
    }
    
    .stats-container {
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    
    .section-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .action-buttons {
        flex-wrap: wrap;
    }
    
    .btn {
        width: 100%;
        text-align: center;
    }
    
    .quick-actions .action-buttons {
        flex-direction: column;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .action-buttons .btn {
        width: 100%;
        text-align: center;
    }
    
    .table th, 
    .table td {
        padding: 0.75rem 0.5rem;
        font-size: 0.9rem;
    }
    
    .stat-card {
        padding: 1rem;
    }
    
    .stat-icon {
        width: 50px;
        height: 50px;
        font-size: 1.5rem;
    }
    
    .stat-info h3 {
        font-size: 0.9rem;
    }
    
    .stat-value {
        font-size: 1.2rem;
    }
}

@media (max-width: 480px) {
    .stats-container {
        grid-template-columns: 1fr;
    }
}

.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background-color: white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    position: relative;
}

.nav-brand a {
    color: var(--primary-color);
    font-size: 1.5rem;
    font-weight: 600;
    text-decoration: none;
}

.hamburger {
    display: none;
    flex-direction: column;
    cursor: pointer;
    z-index: 100;
}

.hamburger span {
    display: block;
    width: 25px;
    height: 3px;
    background-color: var(--dark-color);
    margin: 5px 0;
    transition: all 0.3s ease;
}

.nav-links {
    display: flex;
    gap: 1.5rem;
    align-items: center;
}

.nav-links a {
    color: var(--dark-color);
    text-decoration: none;
    font-weight: 500;
    padding: 0.5rem 1rem;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.nav-links a:hover {
    background-color: var(--light-color);
    color: var(--primary-color);
}

.nav-links a.active {
    background-color: var(--primary-color);
    color: white;
}

.nav-links .btn-danger {
    background-color: #dc3545;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 4px;
    text-decoration: none;
    transition: all 0.3s ease;
}

.nav-links .btn-danger:hover {
    background-color: #c82333;
}

@media (max-width: 768px) {
    .hamburger {
        display: flex;
    }
    
    .nav-links {
        position: fixed;
        top: 0;
        right: -100%;
        width: 80%;
        height: 100vh;
        background-color: white;
        flex-direction: column;
        padding: 80px 20px 20px;
        transition: right 0.3s ease;
        box-shadow: -2px 0 5px rgba(0,0,0,0.1);
        z-index: 99;
    }
    
    .nav-links.active {
        right: 0;
    }
    
    .hamburger.active span:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
    }
    
    .hamburger.active span:nth-child(2) {
        opacity: 0;
    }
    
    .hamburger.active span:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -6px);
    }
    
    .dropdown-menu {
        position: static;
        box-shadow: none;
        padding-left: 20px;
    }
    
    .nav-links a {
        padding: 10px 0;
        border-bottom: 1px solid #eee;
    }
}

/* Update action buttons container */
.action-buttons {
    display: flex !important;
    gap: 0.5rem !important;
    align-items: center !important;
    justify-content: flex-start !important;
}

.action-buttons .btn {
    flex: 0 0 auto !important;
    min-width: 60px !important;
}

/* Ensure table cells with buttons are properly styled */
.table td {
    vertical-align: middle !important;
}

/* Update hover states */
.btn:hover {
    opacity: 0.9 !important;
    transform: translateY(-1px) !important;
}

.btn-primary:hover {
    background-color: #c82333 !important;
}

.btn-secondary:hover {
    background-color: #e9ecef !important;
}

.btn-danger:hover {
    background-color: #c82333 !important;
}

/* Mobile styles */
@media (max-width: 768px) {
    .action-buttons {
        flex-direction: column !important;
        gap: 0.5rem !important;
    }
    
    .action-buttons .btn {
        width: 100% !important;
    }
}

.visitor-thumbnail {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 4px;
    cursor: pointer;
    transition: transform 0.2s;
}

.visitor-thumbnail:hover {
    transform: scale(1.1);
}

/* Modal for full-size image */
.image-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.9);
    z-index: 1000;
    justify-content: center;
    align-items: center;
}

.modal-content {
    max-width: 90%;
    max-height: 90%;
}

.modal-content img {
    max-width: 100%;
    max-height: 90vh;
    object-fit: contain;
}

.close-modal {
    position: absolute;
    top: 15px;
    right: 35px;
    color: #f1f1f1;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
}

.visit-code {
    font-family: monospace;
    font-size: 1.1rem;
    letter-spacing: 1px;
    color: var(--primary-color);
}

.resident-info {
    display: grid;
    gap: 0.5rem;
}

.resident-info h4 {
    margin: 0;
    color: var(--dark-color);
}

.resident-info p {
    margin: 0;
    color: var(--secondary-color);
}

.resident-info .address {
    color: var(--dark-color);
    font-weight: 500;
    word-break: break-word;
}

.resident-card {
    background: white;
    border-radius: 8px;
    padding: 1rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 1rem;
}

.resident-actions {
    margin-top: 1rem;
    display: flex;
    gap: 0.5rem;
}

.visit-code-container {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.copy-btn {
    background: none;
    border: none;
    color: var(--primary-color);
    cursor: pointer;
    padding: 0.25rem;
    border-radius: 4px;
    transition: all 0.2s;
}

.copy-btn:hover {
    background-color: rgba(220, 53, 69, 0.1);
}

.copy-btn i {
    font-size: 1rem;
}

.copy-success {
    position: fixed;
    top: 20px;
    right: 20px;
    background-color: #28a745;
    color: white;
    padding: 1rem;
    border-radius: 8px;
    animation: fadeInOut 2s ease-in-out;
    z-index: 1000;
}

@keyframes fadeInOut {
    0% { opacity: 0; transform: translateY(-20px); }
    15% { opacity: 1; transform: translateY(0); }
    85% { opacity: 1; transform: translateY(0); }
    100% { opacity: 0; transform: translateY(-20px); }
}

/* Pagination Styles */
.pagination {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    margin: 0;
    padding: 0;
    list-style: none;
}

.pagination .page-item {
    margin: 0;
}

.pagination .page-link {
    padding: 0.5rem 0.75rem;
    min-width: 2.5rem;
    height: 2.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #dee2e6;
    background-color: #fff;
    color: var(--primary-color);
    text-decoration: none;
    border-radius: 4px;
    transition: all 0.2s ease-in-out;
}

.pagination .page-link:hover {
    background-color: #e9ecef;
    border-color: #dee2e6;
    color: var(--primary-color);
    z-index: 2;
}

.pagination .page-item.active .page-link {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
    color: #fff;
    z-index: 3;
}

.pagination .page-item.disabled .page-link {
    color: #6c757d;
    pointer-events: none;
    background-color: #fff;
    border-color: #dee2e6;
}

.pagination .page-item:first-child .page-link,
.pagination .page-item:last-child .page-link {
    padding: 0.5rem 0.75rem;
    font-size: 1.1rem;
    line-height: 1;
}

/* Responsive pagination */
@media (max-width: 576px) {
    .pagination {
        gap: 0.15rem;
    }
    
    .pagination .page-link {
        padding: 0.4rem 0.6rem;
        min-width: 2rem;
        height: 2rem;
        font-size: 0.9rem;
    }
    
    .pagination .page-item:first-child .page-link,
    .pagination .page-item:last-child .page-link {
        padding: 0.4rem 0.6rem;
    }
}

/* Pagination container */
.pagination-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    margin-top: 1rem;
}

.pagination-info {
    color: var(--secondary-color);
    font-size: 0.9rem;
}

@media (max-width: 576px) {
    .pagination-container {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
}

/* Dropdown Styles */
.dropdown {
    position: relative;
    display: inline-block;
}

.dropdown-toggle {
    cursor: pointer;
}

.dropdown-menu {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    background-color: #fff;
    min-width: 200px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    border-radius: 4px;
    padding: 0.5rem 0;
    z-index: 1000;
}

.dropdown:hover .dropdown-menu {
    display: block;
}

.dropdown-menu a {
    display: block;
    padding: 0.5rem 1rem;
    color: var(--dark-color);
    text-decoration: none;
    transition: all 0.3s ease;
}

.dropdown-menu a:hover {
    background-color: var(--light-color);
    color: var(--primary-color);
}

/* Responsive Dropdown */
@media (max-width: 768px) {
    .nav-links {
        flex-direction: column;
        width: 100%;
    }
    
    .dropdown {
        width: 100%;
    }
    
    .dropdown-menu {
        position: static;
        width: 100%;
        box-shadow: none;
        display: none;
    }
    
    .dropdown.active .dropdown-menu {
        display: block;
    }
    
    .dropdown-toggle {
        display: block;
        width: 100%;
        text-align: left;
        padding: 0.5rem 1rem;
    }
    
    .dropdown-menu a {
        padding-left: 2rem;
    }
}
</style>

<script>
function showFullImage(src) {
    const modal = document.createElement('div');
    modal.className = 'image-modal';
    modal.style.display = 'flex';
    
    const img = document.createElement('img');
    img.src = src;
    img.className = 'modal-content';
    
    const closeBtn = document.createElement('span');
    closeBtn.className = 'close-modal';
    closeBtn.innerHTML = '&times;';
    closeBtn.onclick = function() {
        modal.remove();
    };
    
    modal.appendChild(closeBtn);
    modal.appendChild(img);
    document.body.appendChild(modal);
    
    modal.onclick = function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    };
}

function copyVisitCode(code) {
    navigator.clipboard.writeText(code).then(() => {
        const notification = document.createElement('div');
        notification.className = 'copy-success';
        notification.textContent = 'Visit code copied to clipboard!';
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 2000);
    }).catch(err => {
        console.error('Failed to copy visit code:', err);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.querySelector('.hamburger');
    const navLinks = document.querySelector('.nav-links');
    
    hamburger.addEventListener('click', function() {
        hamburger.classList.toggle('active');
        navLinks.classList.toggle('active');
    });
    
    // Close menu when clicking outside
    document.addEventListener('click', function(event) {
        if (!hamburger.contains(event.target) && !navLinks.contains(event.target) && navLinks.classList.contains('active')) {
            hamburger.classList.remove('active');
            navLinks.classList.remove('active');
        }
    });
    
    // Handle dropdown toggles on mobile
    const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
    dropdownToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                e.preventDefault();
                const dropdown = this.nextElementSibling;
                dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
            }
        });
    });
});
</script>
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">
        <a href="/web/estate-app/index.php">Estate Management System</a>
    </div>
    <div class="hamburger">
        <span></span>
        <span></span>
        <span></span>
    </div>
    <div class="nav-links">
        <a href="/web/estate-app/index.php?page=admin_dashboard" class="active">Dashboard</a>
        <div class="dropdown">
            <a href="#" class="dropdown-toggle">Residents</a>
            <div class="dropdown-menu">
                <a href="/web/estate-app/index.php?page=create_resident">Create Resident</a>
                <a href="/web/estate-app/index.php?page=pending_residents">Approve Residents</a>
                <a href="/web/estate-app/index.php?page=residents">All Residents</a>
            </div>
        </div>
        <div class="dropdown">
            <a href="#" class="dropdown-toggle">News</a>
            <div class="dropdown-menu">
                <a href="index.php?page=create_news">Create News</a>
                <a href="index.php?page=pending_news">Approve News</a>
                <a href="index.php?page=news">All News</a>
            </div>
        </div>
        <div class="dropdown">
            <a href="#" class="dropdown-toggle">Visitors</a>
            <div class="dropdown-menu">
                <a href="index.php?page=visitors">All Visitors</a>
                <a href="index.php?page=expired_visitors">Expired Visitors</a>
            </div>
        </div>
        <a href="index.php?page=payments">Payments</a>
        <a href="/web/estate-app/pages/logout.php" class="btn btn-danger">Logout</a>
    </div>
</nav>

<div class="admin-dashboard">
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="dashboard-header">
        <h2>Admin Dashboard</h2>
        <p>Welcome back, Admin</p>
    </div>

    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3>Total Residents</h3>
                <p class="stat-value"><?php echo $total_residents; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="stat-info">
                <h3>Pending Approvals</h3>
                <p class="stat-value"><?php echo $pending_approvals; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-info">
                <h3>Total Payments</h3>
                <p class="stat-value">₦<?php echo number_format($total_amount_paid, 2); ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="stat-info">
                <h3>Amount Owed</h3>
                <p class="stat-value">₦<?php echo number_format($total_amount_owed, 2); ?></p>
            </div>
        </div>
    </div>

    <div class="dashboard-section">
        <div class="section-header">
            <h3>Active Visitors</h3>
        </div>
        <?php if (empty($active_visitors)): ?>
            <p class="text-muted">No active visitors at the moment.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Visitor Name</th>
                            <th>Resident Name</th>
                            <th>Phone Number</th>
                            <th>Address</th>
                            <th>Visit Code</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Image</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($active_visitors as $visitor): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($visitor['visitor_name']); ?></td>
                                <td><?php echo htmlspecialchars($visitor['resident_name']); ?></td>
                                <td><?php echo htmlspecialchars($visitor['visitor_phone']); ?></td>
                                <td><?php echo htmlspecialchars($visitor['visitor_address']); ?></td>
                                <td>
                                    <div class="visit-code-container">
                                        <span class="visit-code"><?php echo htmlspecialchars($visitor['visit_code']); ?></span>
                                        <button class="copy-btn" onclick="copyVisitCode('<?php echo htmlspecialchars($visitor['visit_code']); ?>')">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                </td>
                                <td><?php echo date('M d, Y h:i A', strtotime($visitor['start_time'])); ?></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($visitor['end_time'])); ?></td>
                                <td>
                                    <?php if ($visitor['visitor_image']): ?>
                                        <img src="<?php echo htmlspecialchars($visitor['visitor_image']); ?>"
                                             alt="Visitor"
                                             class="visitor-thumbnail"
                                             onclick="showFullImage(this.src)">
                                    <?php else: ?>
                                        No image
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="dashboard-section">
        <div class="section-header">
            <h3>Pending Residents</h3>
        </div>
        <?php if (empty($pending_residents)): ?>
            <p class="text-muted">No pending residents at the moment.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_residents as $resident): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($resident['username']); ?></td>
                                <td><?php echo htmlspecialchars($resident['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($resident['email']); ?></td>
                                <td><?php echo htmlspecialchars($resident['phone']); ?></td>
                                <td><?php echo htmlspecialchars($resident['address']); ?></td>
                                <td>
                                    <span class="status-badge status-pending">Pending</span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="/web/estate-app/index.php?page=approve_resident&id=<?php echo $resident['id']; ?>" class="btn btn-primary btn-sm">Approve</a>
                                        <a href="/web/estate-app/index.php?page=reject_resident&id=<?php echo $resident['id']; ?>" class="btn btn-danger btn-sm">Reject</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Residents List -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Residents List</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Unit</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Pagination for residents
                        $residents_per_page = 5;
                        $residents_page = isset($_GET['residents_page']) ? (int)$_GET['residents_page'] : 1;
                        $residents_offset = ($residents_page - 1) * $residents_per_page;

                        // Get total residents count
                        $total_residents_query = "SELECT COUNT(*) FROM users WHERE role = 'resident'";
                        $total_residents = $conn->query($total_residents_query)->fetchColumn();
                        $total_residents_pages = ceil($total_residents / $residents_per_page);

                        // Get paginated residents
                        $residents_query = "SELECT * FROM users WHERE role = 'resident' 
                                          ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
                        $residents_stmt = $conn->prepare($residents_query);
                        $residents_stmt->bindValue(':limit', $residents_per_page, PDO::PARAM_INT);
                        $residents_stmt->bindValue(':offset', $residents_offset, PDO::PARAM_INT);
                        $residents_stmt->execute();
                        
                        while($resident = $residents_stmt->fetch(PDO::FETCH_ASSOC)) {
                            $status_class = $resident['status'] === 'active' ? 'success' : 'danger';
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($resident['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($resident['email']); ?></td>
                                <td><?php echo htmlspecialchars($resident['phone']); ?></td>
                                <td><?php echo htmlspecialchars($resident['unit']); ?></td>
                                <td><span class="badge bg-<?php echo $status_class; ?>"><?php echo ucfirst($resident['status']); ?></span></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-info" onclick="viewResidentDetails(<?php echo $resident['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning" onclick="editResident(<?php echo $resident['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteResident(<?php echo $resident['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <!-- Residents Pagination -->
            <div class="pagination-container">
                <div class="pagination-info">
                    Showing <?php echo $residents_offset + 1; ?> to <?php echo min($residents_offset + $residents_per_page, $total_residents); ?> of <?php echo $total_residents; ?> residents
                </div>
                <nav aria-label="Residents pagination">
                    <ul class="pagination">
                        <?php if($residents_page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=admin_dashboard&residents_page=<?php echo $residents_page - 1; ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        $start_page = max(1, $residents_page - 2);
                        $end_page = min($total_residents_pages, $residents_page + 2);
                        
                        if($start_page > 1) {
                            echo '<li class="page-item"><a class="page-link" href="?page=admin_dashboard&residents_page=1">1</a></li>';
                            if($start_page > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }
                        
                        for($i = $start_page; $i <= $end_page; $i++) {
                            echo '<li class="page-item ' . ($i === $residents_page ? 'active' : '') . '">';
                            echo '<a class="page-link" href="?page=admin_dashboard&residents_page=' . $i . '">' . $i . '</a>';
                            echo '</li>';
                        }
                        
                        if($end_page < $total_residents_pages) {
                            if($end_page < $total_residents_pages - 1) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="?page=admin_dashboard&residents_page=' . $total_residents_pages . '">' . $total_residents_pages . '</a></li>';
                        }
                        ?>
                        
                        <?php if($residents_page < $total_residents_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=admin_dashboard&residents_page=<?php echo $residents_page + 1; ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>
    </div>

    <!-- Payment History -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Payment History</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Resident</th>
                            <th>Amount</th>
                            <th>Payment Date</th>
                            <th>Status</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Pagination for payments
                        $payments_per_page = 5;
                        $payments_page = isset($_GET['payments_page']) ? (int)$_GET['payments_page'] : 1;
                        $payments_offset = ($payments_page - 1) * $payments_per_page;

                        // Get total payments count
                        $total_payments_query = "SELECT COUNT(*) FROM payments";
                        $total_payments = $conn->query($total_payments_query)->fetchColumn();
                        $total_payments_pages = ceil($total_payments / $payments_per_page);

                        // Get paginated payments
                        $payments_query = "SELECT p.*, u.full_name as resident_name 
                                         FROM payments p 
                                         JOIN users u ON p.user_id = u.id 
                                         ORDER BY p.payment_date DESC 
                                         LIMIT :limit OFFSET :offset";
                        $payments_stmt = $conn->prepare($payments_query);
                        $payments_stmt->bindValue(':limit', $payments_per_page, PDO::PARAM_INT);
                        $payments_stmt->bindValue(':offset', $payments_offset, PDO::PARAM_INT);
                        $payments_stmt->execute();
                        
                        while($payment = $payments_stmt->fetch(PDO::FETCH_ASSOC)) {
                            $status_class = $payment['status'] === 'completed' ? 'success' : 
                                         ($payment['status'] === 'pending' ? 'warning' : 'danger');
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($payment['resident_name']); ?></td>
                                <td>&#8358;<?php echo number_format($payment['amount'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                <td><span class="badge bg-<?php echo $status_class; ?>"><?php echo ucfirst($payment['status']); ?></span></td>
                                <td><?php echo htmlspecialchars($payment['reference']); ?></td>
                            </tr>
                            <?php
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <!-- Payments Pagination -->
            <div class="pagination-container">
                <div class="pagination-info">
                    Showing <?php echo $payments_offset + 1; ?> to <?php echo min($payments_offset + $payments_per_page, $total_payments); ?> of <?php echo $total_payments; ?> payments
                </div>
                <nav aria-label="Payments pagination">
                    <ul class="pagination">
                        <?php if($payments_page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=admin_dashboard&payments_page=<?php echo $payments_page - 1; ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        $start_page = max(1, $payments_page - 2);
                        $end_page = min($total_payments_pages, $payments_page + 2);
                        
                        if($start_page > 1) {
                            echo '<li class="page-item"><a class="page-link" href="?page=admin_dashboard&payments_page=1">1</a></li>';
                            if($start_page > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }
                        
                        for($i = $start_page; $i <= $end_page; $i++) {
                            echo '<li class="page-item ' . ($i === $payments_page ? 'active' : '') . '">';
                            echo '<a class="page-link" href="?page=admin_dashboard&payments_page=' . $i . '">' . $i . '</a>';
                            echo '</li>';
                        }
                        
                        if($end_page < $total_payments_pages) {
                            if($end_page < $total_payments_pages - 1) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="?page=admin_dashboard&payments_page=' . $total_payments_pages . '">' . $total_payments_pages . '</a></li>';
                        }
                        ?>
                        
                        <?php if($payments_page < $total_payments_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=admin_dashboard&payments_page=<?php echo $payments_page + 1; ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>
</body>
</html> 