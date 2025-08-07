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

// Debug: Check if there are any residents in the database
try {
    $debug_stmt = $conn->query("SELECT COUNT(*) as count, role FROM users GROUP BY role");
    $role_counts = $debug_stmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("Users by role: " . print_r($role_counts, true));
} catch (PDOException $e) {
    error_log("Debug query error: " . $e->getMessage());
}

// Pagination settings
$residents_per_page = 10;
$page = isset($_GET['page_num']) ? max(1, (int)$_GET['page_num']) : 1;
$offset = ($page - 1) * $residents_per_page;

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build query
$query = "SELECT * FROM users WHERE role = 'user'";
$count_query = "SELECT COUNT(*) FROM users WHERE role = 'user'";
$params = [];

// Debug initial query
error_log("Initial query: " . $query);

if ($search) {
    $query .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR address LIKE ?)";
    $count_query .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR address LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    error_log("After search - Query: " . $query);
    error_log("Search params: " . print_r($params, true));
}

if ($status_filter) {
    $query .= " AND status = ?";
    $count_query .= " AND status = ?";
    $params[] = $status_filter;
    error_log("After status filter - Query: " . $query);
    error_log("Status filter params: " . print_r($params, true));
}

// Get total residents count
try {
    $stmt = $conn->prepare($count_query);
    $stmt->execute($params);
    $total_residents = $stmt->fetchColumn();
    $total_pages = ceil($total_residents / $residents_per_page);
    error_log("Total residents count: " . $total_residents);
    error_log("Total pages: " . $total_pages);
} catch (PDOException $e) {
    $error = "Error getting total count: " . $e->getMessage();
    error_log("Count query error: " . $e->getMessage());
}

// Get residents
try {
    $query .= " ORDER BY created_at DESC LIMIT " . (int)$offset . ", " . (int)$residents_per_page;
    error_log("Final query: " . $query);
    error_log("Final params: " . print_r($params, true));
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $residents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("Number of residents found: " . count($residents));
} catch (PDOException $e) {
    $error = "Error fetching residents: " . $e->getMessage();
    error_log("Fetch error: " . $e->getMessage());
}

// Debug information
error_log("Total residents: " . $total_residents);
error_log("Current page: " . $page);
error_log("Offset: " . $offset);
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
            max-width: 1200px;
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

        .filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 200px;
        }

        .search-box input {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #dee2e6;
            border-radius: 4px;
        }

        .status-filter {
            min-width: 150px;
        }

        .status-filter select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #dee2e6;
            border-radius: 4px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }

        .table th,
        .table td {
            padding: 0.75rem;
            border-bottom: 1px solid #dee2e6;
        }

        .table th {
            background-color: var(--light-color);
            font-weight: 600;
            text-align: left;
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn {
            padding: 0.5rem 1rem;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-secondary {
            background-color: var(--secondary-color);
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .pagination a {
            padding: 0.5rem 1rem;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            color: var(--primary-color);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .pagination a:hover {
            background-color: var(--light-color);
        }

        .pagination .active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .pagination .disabled {
            color: var(--secondary-color);
            pointer-events: none;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .filters {
                flex-direction: column;
            }

            .search-box,
            .status-filter {
                width: 100%;
            }

            .table th,
            .table td {
                padding: 0.5rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h2>All Residents</h2>
            <p>Manage and view all residents in the system</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="filters">
            <form method="GET" class="search-box">
                <input type="hidden" name="page" value="residents">
                <input type="text" name="search" placeholder="Search residents..." value="<?php echo htmlspecialchars($search); ?>">
            </form>
            <form method="GET" class="status-filter">
                <input type="hidden" name="page" value="residents">
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </form>
        </div>

        <?php if (empty($residents)): ?>
            <p class="text-muted">No residents found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Status</th>
                            <th>Registration Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($residents as $resident): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($resident['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($resident['email']); ?></td>
                                <td><?php echo htmlspecialchars($resident['phone']); ?></td>
                                <td><?php echo htmlspecialchars($resident['address']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $resident['status']; ?>">
                                        <?php echo ucfirst($resident['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($resident['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="/web/estate-app/index.php?page=edit_resident&id=<?php echo $resident['id']; ?>" class="btn btn-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="/web/estate-app/index.php?page=view_resident&id=<?php echo $resident['id']; ?>" class="btn btn-secondary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=residents&page_num=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>

                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);

                    if ($start_page > 1) {
                        echo '<a href="?page=residents&page_num=1&search=' . urlencode($search) . '&status=' . urlencode($status_filter) . '">1</a>';
                        if ($start_page > 2) {
                            echo '<span class="disabled">...</span>';
                        }
                    }

                    for ($i = $start_page; $i <= $end_page; $i++) {
                        echo '<a href="?page=residents&page_num=' . $i . '&search=' . urlencode($search) . '&status=' . urlencode($status_filter) . '"' . 
                             ($i === $page ? ' class="active"' : '') . '>' . $i . '</a>';
                    }

                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) {
                            echo '<span class="disabled">...</span>';
                        }
                        echo '<a href="?page=residents&page_num=' . $total_pages . '&search=' . urlencode($search) . '&status=' . urlencode($status_filter) . '">' . $total_pages . '</a>';
                    }
                    ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=residents&page_num=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html> 