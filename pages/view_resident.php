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

// Get resident ID from URL
$resident_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$resident_id) {
    header('Location: /web/estate-app/index.php?page=manage_residents');
    exit();
}

// Get resident details
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'user'");
    $stmt->execute([$resident_id]);
    $resident = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$resident) {
        header('Location: /web/estate-app/index.php?page=manage_residents');
        exit();
    }
    
    // Get payment history
    $stmt = $conn->prepare("
        SELECT * FROM payments 
        WHERE user_id = ? 
        ORDER BY payment_date DESC
    ");
    $stmt->execute([$resident_id]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate total amount paid
    $stmt = $conn->prepare("
        SELECT SUM(amount) as total_paid 
        FROM payments 
        WHERE user_id = ? AND status = 'completed'
    ");
    $stmt->execute([$resident_id]);
    $total_paid_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_paid = $total_paid_result['total_paid'] ?? 0;
    
    // Calculate amount owed (assuming monthly due is 50000)
    $monthly_due = 50000;
    $amount_owed = $monthly_due - $total_paid;
    
} catch (PDOException $e) {
    $error = "Failed to fetch resident details: " . $e->getMessage();
}
?>

<div class="view-resident">
    <div class="page-header">
        <h2>Resident Details</h2>
        <a href="/web/estate-app/index.php?page=manage_residents" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Residents
        </a>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php else: ?>
        <div class="resident-details">
            <div class="details-card">
                <h3>Personal Information</h3>
                <div class="details-grid">
                    <div class="detail-item">
                        <span class="label">Username:</span>
                        <span class="value"><?php echo htmlspecialchars($resident['username']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Full Name:</span>
                        <span class="value"><?php echo htmlspecialchars($resident['full_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo htmlspecialchars($resident['email']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Phone:</span>
                        <span class="value"><?php echo htmlspecialchars($resident['phone'] ?? 'Not provided'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Address:</span>
                        <span class="value"><?php echo htmlspecialchars($resident['address'] ?? 'Not provided'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Status:</span>
                        <span class="status-badge status-<?php echo $resident['status']; ?>">
                            <?php echo ucfirst($resident['status']); ?>
                        </span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Date Registered:</span>
                        <span class="value"><?php echo date('M d, Y', strtotime($resident['created_at'])); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="details-card">
                <h3>Financial Information</h3>
                <div class="details-grid">
                    <div class="detail-item">
                        <span class="label">Monthly Due:</span>
                        <span class="value">₦<?php echo number_format($monthly_due, 2); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Total Paid:</span>
                        <span class="value">₦<?php echo number_format($total_paid, 2); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Amount Owed:</span>
                        <span class="value <?php echo $amount_owed > 0 ? 'text-danger' : 'text-success'; ?>">
                            ₦<?php echo number_format($amount_owed, 2); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="details-card">
                <h3>Payment History</h3>
                <?php if (empty($payments)): ?>
                    <p class="text-muted">No payment history found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Reference</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                        <td>₦<?php echo number_format($payment['amount'], 2); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $payment['status']; ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo isset($payment['reference']) ? htmlspecialchars($payment['reference']) : 'N/A'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.view-resident {
    padding: 2rem;
    max-width: 1200px;
    margin: 0 auto;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.page-header h2 {
    color: var(--dark-color);
    margin: 0;
}

.resident-details {
    display: grid;
    gap: 2rem;
}

.details-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.details-card h3 {
    color: var(--dark-color);
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #eee;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.detail-item .label {
    color: var(--secondary-color);
    font-size: 0.875rem;
}

.detail-item .value {
    color: var(--dark-color);
    font-weight: 500;
}

.text-danger {
    color: #dc3545;
}

.text-success {
    color: #28a745;
}

.text-muted {
    color: var(--secondary-color);
    text-align: center;
    padding: 2rem;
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

.status-completed {
    background-color: #d4edda;
    color: #155724;
}

.status-failed {
    background-color: #f8d7da;
    color: #721c24;
}

.btn {
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-secondary {
    background-color: var(--light-color);
    color: var(--dark-color);
    border: none;
    opacity: 1;
    visibility: visible;
    display: inline-flex;
}

.btn-secondary:hover {
    background-color: #e9ecef;
    transform: translateY(-1px);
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

@media (max-width: 768px) {
    .view-resident {
        padding: 1rem;
    }
    
    .page-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .details-grid {
        grid-template-columns: 1fr;
    }
}
</style> 