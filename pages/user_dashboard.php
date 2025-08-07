<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Debug information
error_log("Session data: " . print_r($_SESSION, true));
error_log("POST data: " . print_r($_POST, true));
error_log("REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);

// Redirect admins to admin dashboard
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header('Location: /web/estate-app/index.php?page=admin_dashboard');
    exit();
}

require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /web/estate-app/index.php?page=login');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Debug database connection
if (!$conn) {
    error_log("Database connection failed");
} else {
    error_log("Database connection successful");
}

// Initialize variables
$user = null;
$recent_payments = [];
$total_paid = 0;
$amount_owed = 0;
$error = '';
$success = '';

// Get user details
try {
    // First verify the database connection
    if (!$conn) {
        throw new Exception("Database connection failed");
    }
    
    // Check if the users table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        throw new Exception("Users table does not exist in the database");
    }
    
    // Get user details with proper error handling
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // If user not found, clear the session and redirect to login
        session_destroy();
        header('Location: /web/estate-app/index.php?page=login');
        exit();
    }
    
    // Get user's active visitors
    $stmt = $conn->prepare("
        SELECT * FROM visitors
        WHERE resident_id = ? AND status = 'active' AND end_time > NOW()
        ORDER BY created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $active_visitors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user's expired visitors
    $stmt = $conn->prepare("
        SELECT * FROM visitors
        WHERE resident_id = ? AND (status = 'expired' OR end_time <= NOW())
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $expired_visitors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Handle visitor form submission
    if (isset($_POST['add_visitor'])) {
        error_log("=== START VISITOR FORM SUBMISSION ===");
        error_log("POST data: " . print_r($_POST, true));
        error_log("FILES data: " . print_r($_FILES, true));
        error_log("Session data: " . print_r($_SESSION, true));
        
        try {
            // Validate required fields
            if (empty($_POST['visitor_name'])) {
                throw new Exception("Visitor name is required");
            }
            if (empty($_POST['visitor_phone'])) {
                throw new Exception("Visitor phone is required");
            }
            if (empty($_POST['duration']) || !is_numeric($_POST['duration'])) {
                throw new Exception("Valid duration is required");
            }
            
            $visitor_name = trim($_POST['visitor_name']);
            $visitor_phone = trim($_POST['visitor_phone']);
            $visitor_address = trim($user['address']); // Use resident's address
            $duration = (int)$_POST['duration'];
            
            error_log("Processing visitor data: Name={$visitor_name}, Phone={$visitor_phone}, Address={$visitor_address}, Duration={$duration}");
            
            // Validate duration
            if ($duration < 1 || $duration > 24) {
                throw new Exception("Duration must be between 1 and 24 hours");
            }
            
            // Generate visit code
            $visit_code = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6));
            $start_time = date('Y-m-d H:i:s');
            $end_time = date('Y-m-d H:i:s', strtotime("+{$duration} hours"));
            
            error_log("Generated visit code: {$visit_code}");
            error_log("Start time: {$start_time}");
            error_log("End time: {$end_time}");
            
            // Handle image upload
            $visitor_image = null;
            if (isset($_FILES['visitor_image']) && $_FILES['visitor_image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/../uploads/visitors/';
                
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['visitor_image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (!in_array($file_extension, $allowed_extensions)) {
                    throw new Exception("Invalid file type. Only JPG, JPEG, PNG, and GIF files are allowed");
                }
                
                $new_filename = uniqid('visitor_') . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (!move_uploaded_file($_FILES['visitor_image']['tmp_name'], $upload_path)) {
                    throw new Exception("Failed to upload image");
                }
                
                $visitor_image = 'uploads/visitors/' . $new_filename;
                error_log("Image uploaded successfully: {$visitor_image}");
            }
            
            // Insert visitor into database
            $stmt = $conn->prepare("
                INSERT INTO visitors (resident_id, visitor_name, visitor_phone, visitor_address, visit_code, start_time, end_time, visitor_image, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
            ");
            
            if (!$stmt) {
                throw new Exception("Failed to prepare statement: " . print_r($conn->errorInfo(), true));
            }
            
            $result = $stmt->execute([
                $_SESSION['user_id'],
                $visitor_name,
                $visitor_phone,
                $visitor_address,
                $visit_code,
                $start_time,
                $end_time,
                $visitor_image
            ]);
            
            if (!$result) {
                throw new Exception("Failed to execute statement: " . print_r($stmt->errorInfo(), true));
            }
            
            $visitor_id = $conn->lastInsertId();
            error_log("Visitor added successfully with ID: {$visitor_id}");
            
            $success = "Visitor added successfully. Visit code: {$visit_code}";
            
            // Redirect with success message
            header("Location: index.php?page=user_dashboard&success=" . urlencode($success));
            exit();
        } catch (Exception $e) {
            $error = $e->getMessage();
            error_log("Error adding visitor: " . $e->getMessage());
            error_log("=== END VISITOR FORM SUBMISSION WITH ERROR ===");
        }
    }
    
    // Get payment history with pagination
    $page = isset($_GET['payment_page']) ? (int)$_GET['payment_page'] : 1;
    $per_page = 3; // Show only 3 payments per page
    $offset = ($page - 1) * $per_page;
    
    // Get total number of payments for pagination
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total
        FROM payments
        WHERE user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $total_payments = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_payments / $per_page);
    
    // Get paginated payment history
    $stmt = $conn->prepare("
        SELECT * FROM payments
        WHERE user_id = ?
        ORDER BY payment_date DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bindValue(1, $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->bindValue(2, $per_page, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $recent_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate total amount paid
    $stmt = $conn->prepare("
        SELECT SUM(amount) as total_paid
        FROM payments
        WHERE user_id = ? AND status = 'completed'
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $total_paid_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_paid = $total_paid_result['total_paid'] ?? 0;
    
    // Calculate amount owed (using monthly due of 10000)
    $monthly_due = 10000;
    $amount_owed = $monthly_due - $total_paid;
    
    // Debug information
    error_log("Total payments: " . $total_payments);
    error_log("Total pages: " . $total_pages);
    error_log("Current page: " . $page);
    error_log("Payments fetched: " . count($recent_payments));
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'update_profile') {
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        
        try {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $phone, $address, $_SESSION['user_id']]);
            $success = "Profile updated successfully";
            
            // Refresh user data
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = "Failed to update profile";
        }
    }
    
    if ($_POST['action'] == 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($new_password !== $confirm_password) {
            $error = "New passwords do not match";
        } else {
            try {
                $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $current_hash = $stmt->fetch(PDO::FETCH_ASSOC)['password'];
                
                if (password_verify($current_password, $current_hash)) {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$new_hash, $_SESSION['user_id']]);
                    $success = "Password changed successfully";
                } else {
                    $error = "Current password is incorrect";
                }
            } catch (PDOException $e) {
                $error = "Failed to change password";
            }
        }
    }
    
    if ($_POST['action'] == 'make_payment') {
        $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
        
        // Validate amount
        if ($amount <= 0) {
            $error = "Please enter a valid amount";
        } else {
            try {
                // Start transaction
                $conn->beginTransaction();
                
                // Insert payment record
                $stmt = $conn->prepare("
                    INSERT INTO payments (user_id, amount, status, reference)
                    VALUES (?, ?, 'pending', ?)
                ");
                $stmt->execute([$_SESSION['user_id'], $amount, 'pending', 'PAY-' . time()]);
                
                // Get the inserted payment ID
                $payment_id = $conn->lastInsertId();
                
                // Commit transaction
                $conn->commit();
                
                $success = "Payment initiated successfully. Payment ID: " . $payment_id;
                
                // Redirect to payment history page
                header("Location: /web/estate-app/index.php?page=payment_history");
                exit();
            } catch (PDOException $e) {
                // Rollback transaction on error
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $error = "Failed to initiate payment: " . $e->getMessage();
                error_log("Payment Error: " . $e->getMessage());
            }
        }
    }
}

// Handle payment callback
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'make_payment') {
    $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
    $reference = isset($_POST['reference']) ? $_POST['reference'] : 'PAY-' . time();
    
    // Validate amount
    if ($amount <= 0) {
        $error = "Please enter a valid amount";
    } else {
        try {
            // Start transaction
            $conn->beginTransaction();
            
            // Insert payment record with reference
            $stmt = $conn->prepare("
                INSERT INTO payments (user_id, amount, status, reference)
                VALUES (?, ?, 'pending', ?)
            ");
            $stmt->bindValue(1, $_SESSION['user_id'], PDO::PARAM_INT);
            $stmt->bindValue(2, $amount, PDO::PARAM_STR);
            $stmt->bindValue(3, $reference, PDO::PARAM_STR);
            $stmt->execute();
            
            // Get the inserted payment ID
            $payment_id = $conn->lastInsertId();
            
            // Commit transaction
            $conn->commit();
            
            // Debug information
            error_log("Payment created with ID: " . $payment_id . " and reference: " . $reference);
            
            // Verify payment with Paystack
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => "https://api.paystack.co/transaction/verify/" . $reference,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    "Authorization: sk_test_7d3fc6c96940bf9f539ed75d0a8ac2082e739b9a",
                ],
            ));
            
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);
            
            if ($err) {
                // Update payment status to failed
                $stmt = $conn->prepare("UPDATE payments SET status = 'failed' WHERE id = ?");
                $stmt->execute([$payment_id]);
                $error = "Payment verification failed: " . $err;
            } else {
                $result = json_decode($response);
                if ($result->status && $result->data->status === 'success') {
                    // Update payment status to completed
                    $stmt = $conn->prepare("UPDATE payments SET status = 'completed' WHERE id = ?");
                    $stmt->execute([$payment_id]);
                    
                    // Redirect to payment history page with success message
                    header("Location: index.php?page=payment_history&success=Payment completed successfully");
                    exit();
                } else {
                    // Update payment status to failed
                    $stmt = $conn->prepare("UPDATE payments SET status = 'failed' WHERE id = ?");
                    $stmt->execute([$payment_id]);
                    $error = "Payment verification failed. Please try again.";
                }
            }
        } catch (PDOException $e) {
            // Rollback transaction on error
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error = "Failed to process payment: " . $e->getMessage();
            error_log("Payment Error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
    --primary-color: #dc3545;
    --secondary-color: #6c757d;
    --dark-color: #343a40;
    --light-color: #f8f9fa;
}

.user-dashboard {
    padding: 2rem;
    max-width: 1200px;
    margin: 0 auto;
}

.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.welcome-section h2 {
    color: var(--dark-color);
    margin: 0;
}

.welcome-section p {
    color: var(--secondary-color);
    margin: 0.5rem 0 0;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
}

.dashboard-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.dashboard-card h3 {
    color: var(--dark-color);
    margin-bottom: 1.5rem;
}

.balance-info {
    display: grid;
    gap: 1rem;
}

.balance-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.balance-item .label {
    color: var(--secondary-color);
}

.balance-item .value {
    font-weight: 600;
    color: var(--dark-color);
}

.form-group {
    margin-bottom: 1rem;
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
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group input:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
}

.form-group input:disabled {
    background-color: #f5f5f5;
    cursor: not-allowed;
}

.btn {
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
    display: inline-block;
    opacity: 1;
    visibility: visible;
}

.btn-primary {
    background-color: #dc3545;
    color: white;
    width: 100%;
    opacity: 1;
    visibility: visible;
}

.btn-primary:hover {
    background-color: #c82333;
    transform: translateY(-1px);
    opacity: 1;
    visibility: visible;
}

.btn-danger {
    background-color: #dc3545;
    color: white;
}

.btn-danger:hover {
    background-color: #c82333;
    transform: translateY(-1px);
}

.table-responsive {
    overflow-x: auto;
}

.table {
    width: 100%;
    border-collapse: collapse;
}

.table th,.table td {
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
    padding: 0.25rem 0.5rem;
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

.alert {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    animation: fadeIn 0.5s ease-in-out;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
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

.header-actions {
    display: flex;
    align-items: center;
}

.sign-out-btn {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    background-color: #dc3545;
    color: white;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
}

.sign-out-btn i {
    font-size: 1rem;
}

@media (max-width: 768px) {
    .user-dashboard {
        padding: 1rem;
    }
    
    .dashboard-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .header-actions {
        width: 100%;
    }
    
    .sign-out-btn {
        width: 100%;
        justify-content: center;
    }
}

.navbar {
    background-color: #fff;
    padding: 1rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    position: relative;
    width: 100%;
}

.nav-container {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
}

.nav-brand {
    margin-right: auto;
}

.nav-brand a {
    color: var(--primary-color);
    font-size: 1.25rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
}

.mobile-menu-toggle {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    padding: 0.5rem;
    z-index: 1001;
}

.mobile-menu-toggle span {
    display: block;
    width: 25px;
    height: 3px;
    background-color: var(--dark-color);
    margin: 5px 0;
    transition: all 0.3s ease;
}

.nav-links {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.nav-links a {
    color: var(--dark-color);
    text-decoration: none;
    font-weight: 500;
    padding: 0.5rem 1rem;
    border-radius: 4px;
    transition: all 0.3s ease;
    white-space: nowrap;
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
    .nav-container {
        padding: 0 1rem;
    }
    
    .mobile-menu-toggle {
        display: block;
    }
    
    .nav-links {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: white;
        flex-direction: column;
        gap: 1rem;
        padding: 2rem;
        z-index: 1000;
        overflow-y: auto;
    }
    
    .nav-links.active {
        display: flex;
    }
    
    .nav-links a {
        width: 100%;
        text-align: center;
        padding: 1rem;
        font-size: 1.1rem;
    }
    
    .nav-brand {
        margin-right: 0;
    }
    
    .mobile-menu-toggle.active span:nth-child(1) {
        transform: rotate(45deg);
    }
    
    .mobile-menu-toggle.active span:nth-child(2) {
        opacity: 0;
    }
    
    .mobile-menu-toggle.active span:nth-child(3) {
        transform: rotate(-45deg);
    }
}

.form-actions {
    margin-top: 1.5rem;
    width: 100%;
}

.form-actions .btn {
    width: 100%;
}

.profile-actions {
    display: flex;
    gap: 1rem;
    margin-top: 1.5rem;
}

.profile-actions .btn {
    flex: 1;
    text-align: center;
}

/* Reference display styles */
.reference-display {
    margin-top: 1rem;
    padding: 1rem;
    background-color: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid var(--primary-color);
}

.reference-display p {
    margin: 0.5rem 0;
}

.reference-note {
    font-size: 0.9rem;
    color: var(--secondary-color);
    font-style: italic;
}

/* Pagination styles */
.pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 1.5rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.pagination-btn {
    padding: 0.5rem 1rem;
    background-color: var(--primary-color);
    color: white;
    border-radius: 4px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
}

.pagination-btn:hover {
    background-color: #c82333;
    transform: translateY(-2px);
}

.pagination-info {
    color: var(--secondary-color);
    font-weight: 500;
}

/* Responsive table styles */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    margin-bottom: 1rem;
}

.table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px; /* Ensure table doesn't get too narrow */
}

@media (max-width: 768px) {
    .table th,
    .table td {
        padding: 0.75rem 0.5rem;
        font-size: 0.9rem;
    }
    
    .pagination {
        flex-direction: column;
        align-items: stretch;
    }
    
    .pagination-btn {
        text-align: center;
    }
    
    .pagination-info {
        text-align: center;
    }
    
    .reference-code {
        font-size: 0.8rem;
        padding: 0.2rem 0.4rem;
    }
}

/* Reference code styling */
.reference-code {
    font-family: monospace;
    background-color: #f8f9fa;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.9rem;
    color: var(--dark-color);
    border: 1px solid #dee2e6;
    display: inline-block;
}

.visitor-management {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 2rem;
}

.add-visitor-form {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.visitor-lists {
    display: flex;
    flex-direction: column;
    gap: 2rem;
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

@media (max-width: 768px) {
    .visitor-management {
        grid-template-columns: 1fr;
    }
}

.address-display {
    background: #f8f9fa;
    padding: 0.75rem;
    border-radius: 4px;
    margin-bottom: 1rem;
    border: 1px solid #dee2e6;
}

.address-display p {
    margin: 0;
    color: #495057;
}

.resident-info {
    display: grid;
    gap: 1rem;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.info-item .label {
    color: var(--secondary-color);
    font-size: 0.9rem;
}

.info-item .value {
    color: var(--dark-color);
    font-weight: 500;
    word-break: break-word;
}

.alert {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    animation: fadeIn 0.5s ease-in-out;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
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

.header-actions {
    display: flex;
    align-items: center;
}

.sign-out-btn {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    background-color: #dc3545;
    color: white;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
}

.sign-out-btn i {
    font-size: 1rem;
}

@media (max-width: 768px) {
    .user-dashboard {
        padding: 1rem;
    }
    
    .dashboard-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .header-actions {
        width: 100%;
    }
    
    .sign-out-btn {
        width: 100%;
        justify-content: center;
    }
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
</style>
    </style>
  
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-brand">
            <a href="/web/estate-app/index.php">Estate Management System</a>
        </div>
        <button class="mobile-menu-toggle" onclick="toggleMenu()">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <div class="nav-links" id="navLinks">
            <a href="/web/estate-app/index.php?page=user_dashboard" class="active">Dashboard</a>
            <a href="/web/estate-app/index.php?page=profile">Profile</a>
            <a href="/web/estate-app/index.php?page=payment_history">Payment History</a>
            <a href="/web/estate-app/pages/logout.php" class="btn btn-danger">Logout</a>
        </div>
    </div>
</nav>
<script>function toggleMenu() {
    const navLinks = document.getElementById('navLinks');
    const menuToggle = document.querySelector('.mobile-menu-toggle');
    navLinks.classList.toggle('active');
    menuToggle.classList.toggle('active');
}</script>
<div class="user-dashboard">
    <div class="dashboard-header">
        <div class="welcome-section">
            <h2>Welcome, <?php echo isset($user['full_name']) ? htmlspecialchars($user['full_name']) : 'User'; ?></h2>
            <p>Manage your profile and payments here</p>
        </div>
        <!-- <div class="header-actions">
            <a href="/web/estate-app/pages/logout.php" class="btn btn-danger sign-out-btn">
                <i class="fas fa-sign-out-alt"></i> Sign Out
            </a>
        </div> -->
    </div>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if ($user): ?>
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h3>Account Balance</h3>
                <div class="balance-info">
                    <div class="balance-item">
                        <span class="label">Amount Owed:</span>
                        <span class="value">₦<?php echo number_format($amount_owed, 2); ?></span>
                    </div>
                    <div class="balance-item">
                        <span class="label">Total Paid:</span>
                        <span class="value">₦<?php echo number_format($total_paid, 2); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-card">
                <h3>Resident Information</h3>
                <div class="resident-info">
                    <div class="info-item">
                        <span class="label">Full Name:</span>
                        <span class="value"><?php echo htmlspecialchars($user['full_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Phone:</span>
                        <span class="value"><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Address:</span>
                        <span class="value"><?php echo htmlspecialchars($user['address'] ?? 'Not provided'); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-card">
                <h3>Make Payment</h3>
                <form method="POST" action="" class="payment-form" id="paymentForm">
                    <input type="hidden" name="action" value="make_payment">
                    <input type="hidden" id="user_email" value="<?php echo htmlspecialchars($user['email']); ?>">
                    <div class="form-group">
                        <label for="amount">Amount (₦)</label>
                        <input type="number" id="amount" name="amount" min="1000" step="1000" required>
                    </div>
                    <button type="button" onclick="payWithPaystack()" class="btn btn-primary">Pay Now</button>
                    
                    <!-- Reference display element -->
                    <div id="reference-display" class="reference-display" style="display: none;">
                        <p>Payment Reference: <span id="reference-text"></span></p>
                        <p class="reference-note">Please keep this reference for your records.</p>
                    </div>
                </form>
            </div>
            
            <div class="dashboard-card">
                <h3>Recent Payments</h3>
                <?php if (empty($recent_payments)): ?>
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
                                <?php foreach ($recent_payments as $payment): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                        <td>₦<?php echo number_format($payment['amount'], 2); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $payment['status']; ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (isset($payment['reference']) && !empty($payment['reference'])): ?>
                                                <span class="reference-code"><?php echo htmlspecialchars($payment['reference']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=user_dashboard&payment_page=<?php echo $page - 1; ?>" class="pagination-btn">&laquo; Previous</a>
                            <?php endif; ?>
                            
                            <div class="pagination-info">
                                Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                            </div>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=user_dashboard&payment_page=<?php echo $page + 1; ?>" class="pagination-btn">Next &raquo;</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <div class="dashboard-card">
                <h3>Profile Settings</h3>
                <form method="POST" action="" class="profile-form">
                    <input type="hidden" name="action" value="update_profile">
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
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="e.g., 08012345678">
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="3" placeholder="Enter your complete address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </div>
                </form>
            </div>
            
            <div class="dashboard-card">
                <h3>Change Password</h3>
                <form method="POST" action="" class="password-form">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Change Password</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="dashboard-section">
            <div class="section-header">
                <h3>Visitor Management</h3>
            </div>
            
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($_GET['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="visitor-management">
                <div class="add-visitor-form">
                    <h4>Add New Visitor</h4>
                    <form method="POST" action="index.php?page=user_dashboard" enctype="multipart/form-data">
                        <input type="hidden" name="add_visitor" value="1">
                        <div class="form-group">
                            <label for="visitor_name">Visitor's Name</label>
                            <input type="text" id="visitor_name" name="visitor_name" required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="visitor_phone">Visitor's Phone</label>
                            <input type="tel" id="visitor_phone" name="visitor_phone" required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="duration">Duration (hours)</label>
                            <input type="number" id="duration" name="duration" min="1" max="24" required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="visitor_image">Visitor Image (optional)</label>
                            <input type="file" id="visitor_image" name="visitor_image" accept="image/*" class="form-control">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Add Visitor</button>
                    </form>
                </div>
                
                <div class="visitor-lists">
                    <div class="active-visitors">
                        <h4>Active Visitors</h4>
                        <?php if (empty($active_visitors)): ?>
                            <p class="text-muted">No active visitors at the moment.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Visitor Name</th>
                                            <th>Your Phone Number</th>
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
                                                <td><?php echo isset($visitor['visitor_phone']) ? htmlspecialchars($visitor['visitor_phone']) : 'N/A'; ?></td>
                                                <td>
                                                    <div class="visit-code-container">
                                                        <strong><?php echo htmlspecialchars($visitor['visit_code']); ?></strong>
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
                    
                    <div class="expired-visitors">
                        <h4>Recent Expired Visitors</h4>
                        <?php if (empty($expired_visitors)): ?>
                            <p class="text-muted">No expired visitors.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Visitor Name</th>
                                            <th>Phone Number</th>
                                            <th>Visit Code</th>
                                            <th>Visit Date</th>
                                            <th>Image</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($expired_visitors as $visitor): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($visitor['visitor_name']); ?></td>
                                                <td><?php echo isset($visitor['visitor_phone']) ? htmlspecialchars($visitor['visitor_phone']) : 'N/A'; ?></td>
                                                <td><?php echo htmlspecialchars($visitor['visit_code']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($visitor['created_at'])); ?></td>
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
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-danger">Unable to load user data. Please try again later.</div>
    <?php endif; ?>
</div>

<!-- Add Paystack script -->
<script src="https://js.paystack.co/v1/inline.js"></script>
<script src="/web/estate-app/js/paystack.js"></script>

<script>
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
</script>
</body>
</html>