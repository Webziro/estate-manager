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

// Check if resident ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: /web/estate-app/index.php?page=manage_residents');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get resident details
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'user'");
    $stmt->execute([$_GET['id']]);
    $resident = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$resident) {
        header('Location: /web/estate-app/index.php?page=manage_residents');
        exit();
    }
} catch (PDOException $e) {
    $error = "An error occurred while fetching resident details.";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $status = $_POST['status'];
    $new_password = $_POST['new_password'];
    
    try {
        if (!empty($new_password)) {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, status = ?, password = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $phone, $address, $status, $password_hash, $_GET['id']]);
        } else {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, status = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $phone, $address, $status, $_GET['id']]);
        }
        $success = "Resident updated successfully";
        
        // Refresh resident data
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $resident = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Debug information
        error_log("Resident updated with ID: " . $_GET['id']);
    } catch (PDOException $e) {
        $error = "Failed to update resident: " . $e->getMessage();
        error_log("Update Error: " . $e->getMessage());
    }
}
?>

<div class="edit-resident">
    <div class="page-header">
        <h2>Edit Resident</h2>
        <a href="/web/estate-app/index.php?page=view_resident&id=<?php echo $resident['id']; ?>" class="btn btn-secondary">Back to Details</a>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="edit-form-container">
        <form method="POST" action="" class="edit-form">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" value="<?php echo htmlspecialchars($resident['username']); ?>" disabled>
                <small>Username cannot be changed</small>
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($resident['full_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($resident['email']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($resident['phone'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($resident['address'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <option value="pending" <?php echo $resident['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="active" <?php echo $resident['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $resident['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password">
                <small>Leave blank to keep current password</small>
            </div>
            
            <div class="form-actions">
                <input type="submit" value="Update Resident" style="background-color: #dc3545; color: white; padding: 0.75rem 1.5rem; border-radius: 8px; font-size: 1rem; font-weight: 500; border: none; cursor: pointer; display: inline-block; text-align: center; margin-top: 1.5rem; width: auto; min-width: 200px; opacity: 1; visibility: visible;">
            </div>
        </form>
    </div>
</div>

<style>
.edit-resident {
    padding: 2rem;
    max-width: 800px;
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

.edit-form-container {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.edit-form {
    display: grid;
    gap: 1.5rem;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.form-group label {
    color: var(--dark-color);
    font-weight: 500;
}

.form-group input,
.form-group select,
.form-group textarea {
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
}

.form-group input:disabled {
    background-color: #f5f5f5;
    cursor: not-allowed;
}

.form-group small {
    color: var(--secondary-color);
    font-size: 0.875rem;
}

.form-actions {
    margin-top: 1.5rem;
    display: flex;
    gap: 1rem;
}

.btn {
    padding: 0.75rem 1.5rem !important;
    border-radius: 8px !important;
    font-size: 1rem !important;
    font-weight: 500 !important;
    text-decoration: none !important;
    cursor: pointer !important;
    transition: all 0.3s !important;
    border: none !important;
    display: inline-block !important;
    text-align: center !important;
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
    opacity: 1 !important;
    visibility: visible !important;
}

.btn-primary:hover {
    background-color: #c82333 !important;
    transform: translateY(-1px) !important;
}

.btn-secondary {
    background-color: var(--light-color) !important;
    color: var(--dark-color) !important;
    opacity: 1 !important;
    visibility: visible !important;
}

.btn-secondary:hover {
    background-color: #e9ecef !important;
    transform: translateY(-1px) !important;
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

@media (max-width: 768px) {
    .edit-resident {
        padding: 1rem;
    }
    
    .page-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .edit-form-container {
        padding: 1.5rem;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        text-align: center;
    }
}

/* New button style specifically for the edit form */
.update-resident-btn {
    background-color: #dc3545 !important;
    color: white !important;
    padding: 0.75rem 1.5rem !important;
    border-radius: 8px !important;
    font-size: 1rem !important;
    font-weight: 500 !important;
    border: none !important;
    cursor: pointer !important;
    display: inline-block !important;
    text-align: center !important;
    margin-top: 1.5rem !important;
    width: auto !important;
    min-width: 200px !important;
    opacity: 1 !important;
    visibility: visible !important;
}

.update-resident-btn:hover {
    background-color: #c82333 !important;
    transform: translateY(-1px) !important;
}
</style> 