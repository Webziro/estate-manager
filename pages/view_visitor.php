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

// Get visitor ID from URL
$visitor_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$visitor_id) {
    header('Location: /web/estate-app/index.php?page=expired_visitors');
    exit();
}

// Get visitor details
try {
    $query = "SELECT v.*, u.full_name as resident_name, u.phone as resident_phone, u.address as resident_address 
              FROM visitors v 
              JOIN users u ON v.resident_id = u.id 
              WHERE v.id = :visitor_id";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([':visitor_id' => $visitor_id]);
    $visitor = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$visitor) {
        header('Location: /web/estate-app/index.php?page=expired_visitors');
        exit();
    }
} catch (PDOException $e) {
    $error = "Error fetching visitor details: " . $e->getMessage();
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

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h2 {
            color: var(--dark-color);
            margin: 0 0 0.5rem;
        }

        .visitor-details {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .detail-group {
            margin-bottom: 1.5rem;
        }

        .detail-group h3 {
            color: var(--secondary-color);
            font-size: 0.9rem;
            margin: 0 0 0.5rem;
        }

        .detail-group p {
            color: var(--dark-color);
            font-size: 1.1rem;
            margin: 0;
        }

        .visitor-image {
            max-width: 200px;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .status-expired {
            background-color: #f8d7da;
            color: #721c24;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }

        .btn-secondary {
            background-color: var(--secondary-color);
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h2>Visitor Details</h2>
            <div class="navigation-links">
                <a href="/web/estate-app/index.php?page=user_dashboard" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Expired Visitors
                </a>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php else: ?>
            <div class="visitor-details">
                <?php if ($visitor['visitor_image']): ?>
                    <img src="<?php echo htmlspecialchars($visitor['visitor_image']); ?>" alt="Visitor" class="visitor-image">
                <?php endif; ?>

                <div class="detail-group">
                    <h3>Visitor Name</h3>
                    <p><?php echo htmlspecialchars($visitor['visitor_name'] ?? 'N/A'); ?></p>
                </div>

                <div class="detail-group">
                    <h3>Phone Number</h3>
                    <p><?php echo htmlspecialchars($visitor['visitor_phone'] ?? 'N/A'); ?></p>
                </div>

                <div class="detail-group">
                    <h3>Resident Name</h3>
                    <p><?php echo htmlspecialchars($visitor['resident_name'] ?? 'N/A'); ?></p>
                </div>

                <div class="detail-group">
                    <h3>Resident Phone</h3>
                    <p><?php echo htmlspecialchars($visitor['resident_phone'] ?? 'N/A'); ?></p>
                </div>

                <div class="detail-group">
                    <h3>Resident Address</h3>
                    <p><?php echo htmlspecialchars($visitor['resident_address'] ?? 'N/A'); ?></p>
                </div>

                <div class="detail-group">
                    <h3>Visit Date</h3>
                    <p><?php echo date('M d, Y', strtotime($visitor['created_at'])); ?></p>
                </div>

                <div class="detail-group">
                    <h3>End Time</h3>
                    <p><?php echo date('M d, Y h:i A', strtotime($visitor['end_time'])); ?></p>
                </div>

                <div class="detail-group">
                    <h3>Status</h3>
                    <span class="status-badge status-expired">Expired</span>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html> 