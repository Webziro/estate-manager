<?php
if ($_SESSION['role'] != 'admin') {
    header('Location: index.php?page=dashboard');
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php?page=manage_residents');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get resident data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'user' AND status = 'pending'");
$stmt->execute([$_GET['id']]);
$resident = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$resident) {
    header('Location: index.php?page=manage_residents');
    exit();
}

// Handle approval
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $success = "Resident approved successfully!";
    } catch (PDOException $e) {
        $error = "Failed to approve resident: " . $e->getMessage();
    }
}
?>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h2>Approve Resident</h2>
        <a href="index.php?page=manage_residents" class="btn btn-secondary">Back to Residents</a>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="resident-info">
        <h3>Resident Information</h3>
        <table>
            <tr>
                <th>Name:</th>
                <td><?php echo htmlspecialchars($resident['full_name']); ?></td>
            </tr>
            <tr>
                <th>Username:</th>
                <td><?php echo htmlspecialchars($resident['username']); ?></td>
            </tr>
            <tr>
                <th>Email:</th>
                <td><?php echo htmlspecialchars($resident['email']); ?></td>
            </tr>
            <tr>
                <th>Registration Date:</th>
                <td><?php echo date('M d, Y', strtotime($resident['created_at'])); ?></td>
            </tr>
        </table>

        <form method="POST" action="" style="margin-top: 2rem;">
            <div class="form-group">
                <label>
                    <input type="checkbox" required>
                    I confirm that I have verified this resident's information and wish to approve their account.
                </label>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn">Approve Resident</button>
            </div>
        </form>
    </div>
</div>

<style>
.resident-info {
    margin-top: 1rem;
}

.resident-info table {
    width: 100%;
    margin: 1rem 0;
}

.resident-info th {
    width: 150px;
    text-align: left;
    padding: 0.5rem 0;
}

.resident-info td {
    padding: 0.5rem 0;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.form-group input[type="checkbox"] {
    width: auto;
    margin: 0;
}
</style> 