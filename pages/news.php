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

// Pagination settings
$news_per_page = 10;
$page = isset($_GET['page_num']) ? max(1, (int)$_GET['page_num']) : 1;
$offset = ($page - 1) * $news_per_page;

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build query
$query = "SELECT n.*, u.full_name as author_name 
          FROM news n 
          LEFT JOIN users u ON n.author_id = u.id";
$count_query = "SELECT COUNT(*) FROM news n 
                LEFT JOIN users u ON n.author_id = u.id";
$params = [];
$where_conditions = [];

if (!empty($search)) {
    $where_conditions[] = "(n.title LIKE :search 
                          OR n.content LIKE :search 
                          OR u.full_name LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($date_filter)) {
    $where_conditions[] = "DATE(n.created_at) = :date_filter";
    $params[':date_filter'] = $date_filter;
}

if (!empty($status_filter)) {
    $where_conditions[] = "n.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
    $count_query .= " WHERE " . implode(" AND ", $where_conditions);
}

$query .= " ORDER BY n.created_at DESC LIMIT " . (int)$offset . ", " . (int)$news_per_page;

// Get total news count
try {
    $stmt = $conn->prepare($count_query);
    $stmt->execute($params);
    $total_news = $stmt->fetchColumn();
    $total_pages = ceil($total_news / $news_per_page);
} catch (PDOException $e) {
    $error = "Error getting total count: " . $e->getMessage();
}

// Get news
try {
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $news_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching news: " . $e->getMessage();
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

        .date-filter,
        .status-filter {
            min-width: 150px;
        }

        .date-filter input,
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

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background-color: #d4edda;
            color: #155724;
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

        .btn-success {
            background-color: #28a745;
            color: white;
        }

        .btn-danger {
            background-color: #dc3545;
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

        .news-preview {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .filters {
                flex-direction: column;
            }

            .search-box,
            .date-filter,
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
            <h2>All News</h2>
            <p>View and manage all news articles</p>
            <div class="navigation-links">
                <a href="index.php?page=admin_dashboard" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="filters">
            <form method="GET" class="search-box">
                <input type="hidden" name="page" value="news">
                <input type="text" name="search" placeholder="Search news..." value="<?php echo htmlspecialchars($search); ?>">
            </form>
            <form method="GET" class="date-filter">
                <input type="hidden" name="page" value="news">
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                <input type="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>" onchange="this.form.submit()">
            </form>
            <form method="GET" class="status-filter">
                <input type="hidden" name="page" value="news">
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                <input type="hidden" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </form>
        </div>

        <?php if (empty($news_list)): ?>
            <p class="text-muted">No news articles found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Content Preview</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($news_list as $news): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($news['title'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($news['author_name'] ?? 'N/A'); ?></td>
                                <td class="news-preview"><?php echo htmlspecialchars($news['content'] ?? 'N/A'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($news['created_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $news['status']; ?>">
                                        <?php echo ucfirst($news['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($news['status'] === 'pending'): ?>
                                            <a href="index.php?page=approve_news&id=<?php echo $news['id']; ?>" class="btn btn-success">
                                                <i class="fas fa-check"></i> Approve
                                            </a>
                                        <?php endif; ?>
                                        <a href="index.php?page=view_news&id=<?php echo $news['id']; ?>" class="btn btn-primary">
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
                        <a href="?page=news&page_num=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date_filter); ?>&status=<?php echo urlencode($status_filter); ?>">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>

                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);

                    if ($start_page > 1) {
                        echo '<a href="?page=news&page_num=1&search=' . urlencode($search) . '&date=' . urlencode($date_filter) . '&status=' . urlencode($status_filter) . '">1</a>';
                        if ($start_page > 2) {
                            echo '<span class="disabled">...</span>';
                        }
                    }

                    for ($i = $start_page; $i <= $end_page; $i++) {
                        echo '<a href="?page=news&page_num=' . $i . '&search=' . urlencode($search) . '&date=' . urlencode($date_filter) . '&status=' . urlencode($status_filter) . '"' . 
                             ($i === $page ? ' class="active"' : '') . '>' . $i . '</a>';
                    }

                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) {
                            echo '<span class="disabled">...</span>';
                        }
                        echo '<a href="?page=news&page_num=' . $total_pages . '&search=' . urlencode($search) . '&date=' . urlencode($date_filter) . '&status=' . urlencode($status_filter) . '">' . $total_pages . '</a>';
                    }
                    ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=news&page_num=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date_filter); ?>&status=<?php echo urlencode($status_filter); ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html> 