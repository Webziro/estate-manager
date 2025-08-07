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

// Handle resident approval
if (isset($_GET['approve']) && is_numeric($_GET['approve'])) {
    try {
        $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role = 'user'");
        $stmt->execute([$_GET['approve']]);
        $success = "Resident approved successfully";
    } catch (PDOException $e) {
        $error = "Failed to approve resident: " . $e->getMessage();
    }
}

// Handle resident deletion
if (isset($_GET['delete'])) {
    $resident_id = $_GET['delete'];
    
    try {
        // Start transaction
        $conn->beginTransaction();
        
        // Delete resident's payments
        $stmt = $conn->prepare("DELETE FROM payments WHERE user_id = ?");
        $stmt->execute([$resident_id]);
        
        // Check if complaints table exists before trying to delete from it
        $tableExists = $conn->query("SHOW TABLES LIKE 'complaints'")->rowCount() > 0;
        if ($tableExists) {
            // Delete resident's complaints
            $stmt = $conn->prepare("DELETE FROM complaints WHERE user_id = ?");
            $stmt->execute([$resident_id]);
        }
        
        // Delete resident
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
        $stmt->execute([$resident_id]);
        
        // Commit transaction
        $conn->commit();
        
        $success = "Resident deleted successfully";
        
        // Debug information
        error_log("Resident deleted with ID: " . $resident_id);
    } catch (PDOException $e) {
        // Rollback transaction on error
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $error = "Failed to delete resident: " . $e->getMessage();
        error_log("Delete Error: " . $e->getMessage());
    }
}

// Get all residents
try {
    $stmt = $conn->query("SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC");
    $residents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Failed to fetch residents: " . $e->getMessage();
}
?>

<div class="manage-residents">
    <div class="page-header">
        <h2>Manage Residents</h2>
        <a href="/web/estate-app/index.php?page=create_resident" class="btn btn-primary" style="background-color: #dc3545; color: white; display: inline-block; opacity: 1; visibility: visible; position: relative; z-index: 10;">Add New Resident</a>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Date Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($residents)): ?>
                    <tr>
                        <td colspan="6" class="text-center">No residents found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($residents as $resident): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($resident['username']); ?></td>
                            <td><?php echo htmlspecialchars($resident['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($resident['email']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $resident['status']; ?>">
                                    <?php echo ucfirst($resident['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($resident['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="/web/estate-app/index.php?page=view_resident&id=<?php echo $resident['id']; ?>" 
                                       class="btn btn-sm btn-primary" style="background-color: #dc3545; color: white; display: inline-block; opacity: 1; visibility: visible; position: relative; z-index: 10;">View</a>
                                    <?php if ($resident['status'] === 'pending'): ?>
                                        <a href="/web/estate-app/index.php?page=manage_residents&approve=<?php echo $resident['id']; ?>" 
                                           class="btn btn-sm btn-success"
                                           onclick="return confirm('Are you sure you want to approve this resident?')">Approve</a>
                                    <?php endif; ?>
                                    <a href="/web/estate-app/index.php?page=manage_residents&delete=<?php echo $resident['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete this resident?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.manage-residents {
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

.table-responsive {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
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
}

.btn {
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-size: 0.875rem;
    font-weight: 500;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s;
    display: inline-block;
    opacity: 1;
    visibility: visible;
}

.btn-primary {
    background-color: var(--primary-color);
    color: white;
    border: none;
    opacity: 1 !important;
    visibility: visible !important;
    display: inline-block !important;
    position: relative !important;
    z-index: 10 !important;
}

.page-header .btn-primary {
    opacity: 1 !important;
    visibility: visible !important;
    display: inline-block !important;
    position: relative !important;
    z-index: 10 !important;
}

.btn-primary:hover {
    background-color: #c82333;
    transform: translateY(-1px);
}

.btn-success {
    background-color: #28a745;
    color: white;
    border: none;
    opacity: 1;
    visibility: visible;
}

.btn-success:hover {
    background-color: #218838;
    transform: translateY(-1px);
}

.btn-danger {
    background-color: #dc3545;
    color: white;
    border: none;
    opacity: 1;
    visibility: visible;
}

.btn-danger:hover {
    background-color: #c82333;
    transform: translateY(-1px);
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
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

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.text-center {
    text-align: center;
}

@media (max-width: 768px) {
    .manage-residents {
        padding: 1rem;
    }
    
    .page-header {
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
}
</style> 