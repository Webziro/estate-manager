<?php
if (!isset($_SESSION)) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php?page=login');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get statistics for admin
$stats = [];
if ($_SESSION['role'] == 'admin') {
    // Total residents
    $stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
    $stats['total_residents'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Pending approvals
    $stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user' AND status = 'pending'");
    $stats['pending_approvals'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total payments this month
    $stmt = $conn->query("SELECT SUM(amount) as total FROM payments WHERE MONTH(payment_date) = MONTH(CURRENT_DATE())");
    $stats['monthly_payments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

// Get recent payments for resident
$recent_payments = [];
if ($_SESSION['role'] == 'resident') {
    $stmt = $conn->prepare("SELECT * FROM payments WHERE user_id = ? ORDER BY payment_date DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="dashboard">
    <div class="dashboard-header">
        <h1>Welcome, <?php echo htmlspecialchars($user['full_name']); ?></h1>
        <p class="user-role"><?php echo ucfirst($user['role']); ?> Dashboard</p>
    </div>

    <?php if ($_SESSION['role'] == 'admin'): ?>
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <h3>Total Residents</h3>
                    <p class="stat-number"><?php echo $stats['total_residents']; ?></p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-info">
                    <h3>Pending Approvals</h3>
                    <p class="stat-number"><?php echo $stats['pending_approvals']; ?></p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3>Monthly Payments</h3>
                    <p class="stat-number">₱<?php echo number_format($stats['monthly_payments'], 2); ?></p>
                </div>
            </div>
        </div>

        <div class="dashboard-actions">
            <a href="../index.php?page=manage_residents" class="action-card">
                <div class="action-icon">👥</div>
                <h3>Manage Residents</h3>
                <p>View and manage resident accounts</p>
            </a>
            
            <a href="../index.php?page=create_resident" class="action-card">
                <div class="action-icon">➕</div>
                <h3>Create Resident</h3>
                <p>Add new resident accounts</p>
            </a>
            
            <a href="../index.php?page=view_payments" class="action-card">
                <div class="action-icon">💰</div>
                <h3>View Payments</h3>
                <p>Monitor payment records</p>
            </a>
        </div>
    <?php else: ?>
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3>Account Status</h3>
                    <p class="stat-text"><?php echo ucfirst($user['status']); ?></p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📧</div>
                <div class="stat-info">
                    <h3>Email</h3>
                    <p class="stat-text"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
            </div>
        </div>

        <div class="dashboard-actions">
            <a href="../index.php?page=profile" class="action-card">
                <div class="action-icon">👤</div>
                <h3>My Profile</h3>
                <p>View and edit your profile</p>
            </a>
            
            <a href="../index.php?page=make_payment" class="action-card">
                <div class="action-icon">💳</div>
                <h3>Make Payment</h3>
                <p>Pay your monthly dues</p>
            </a>
            
            <a href="../index.php?page=payment_history" class="action-card">
                <div class="action-icon">📊</div>
                <h3>Payment History</h3>
                <p>View your payment records</p>
            </a>
        </div>

        <?php if (!empty($recent_payments)): ?>
            <div class="recent-payments">
                <h2>Recent Payments</h2>
                <div class="payment-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_payments as $payment): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                    <td>₱<?php echo number_format($payment['amount'], 2); ?></td>
                                    <td><span class="status-badge <?php echo $payment['status']; ?>"><?php echo ucfirst($payment['status']); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.dashboard {
    padding: 2rem;
    max-width: 1200px;
    margin: 0 auto;
}

.dashboard-header {
    margin-bottom: 2rem;
}

.dashboard-header h1 {
    color: var(--dark-color);
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.user-role {
    color: var(--secondary-color);
    font-size: 1.1rem;
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 1rem;
}

.stat-icon {
    font-size: 2rem;
    background: var(--light-color);
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stat-info h3 {
    color: var(--secondary-color);
    font-size: 1rem;
    margin-bottom: 0.5rem;
}

.stat-number {
    color: var(--dark-color);
    font-size: 1.5rem;
    font-weight: 600;
    margin: 0;
}

.stat-text {
    color: var(--dark-color);
    font-size: 1.1rem;
    margin: 0;
}

.dashboard-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.action-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    text-decoration: none;
    color: var(--dark-color);
    transition: transform 0.3s;
}

.action-card:hover {
    transform: translateY(-5px);
}

.action-icon {
    font-size: 2rem;
    margin-bottom: 1rem;
}

.action-card h3 {
    margin-bottom: 0.5rem;
}

.action-card p {
    color: var(--secondary-color);
    margin: 0;
}

.recent-payments {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.recent-payments h2 {
    color: var(--dark-color);
    margin-bottom: 1rem;
}

.payment-table {
    overflow-x: auto;
}

.payment-table table {
    width: 100%;
    border-collapse: collapse;
}

.payment-table th,
.payment-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.payment-table th {
    color: var(--secondary-color);
    font-weight: 500;
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.875rem;
    font-weight: 500;
}

.status-badge.pending {
    background-color: #fff3cd;
    color: #856404;
}

.status-badge.completed {
    background-color: #d4edda;
    color: #155724;
}

.status-badge.failed {
    background-color: #f8d7da;
    color: #721c24;
}

@media (max-width: 768px) {
    .dashboard {
        padding: 1rem;
    }
    
    .dashboard-stats,
    .dashboard-actions {
        grid-template-columns: 1fr;
    }
}
</style> 