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

// Get news ID from URL
$news_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($news_id <= 0) {
    header('Location: index.php?page=news');
    exit();
}

// Fetch news details
try {
    $query = "SELECT n.*, u.full_name as author_name 
              FROM news n 
              LEFT JOIN users u ON n.author_id = u.id 
              WHERE n.id = :id";
    $stmt = $conn->prepare($query);
    $stmt->execute([':id' => $news_id]);
    $news = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$news) {
        header('Location: index.php?page=news');
        exit();
    }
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

        .news-meta {
            color: var(--secondary-color);
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }

        .news-content {
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-block;
            margin-bottom: 1rem;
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
            margin-top: 2rem;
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

        .btn:hover {
            opacity: 0.9;
        }

        .news-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 1rem;
        }

        .news-date {
            color: var(--secondary-color);
            font-size: 0.875rem;
        }

        .news-author {
            color: var(--secondary-color);
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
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
            <h2>View News Article</h2>
            <div class="navigation-links">
                <a href="index.php?page=news" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to News List
                </a>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php else: ?>
            <article>
                <h1 class="news-title"><?php echo htmlspecialchars($news['title']); ?></h1>
                
                <div class="news-meta">
                    <span class="news-author">By <?php echo htmlspecialchars($news['author_name']); ?></span>
                    <span class="news-date"><?php echo date('F d, Y', strtotime($news['created_at'])); ?></span>
                </div>

                <span class="status-badge status-<?php echo $news['status']; ?>">
                    <?php echo ucfirst($news['status']); ?>
                </span>

                <div class="news-content">
                    <?php echo nl2br(htmlspecialchars($news['content'])); ?>
                </div>

                <div class="action-buttons">
                    <?php if ($news['status'] === 'pending'): ?>
                        <a href="index.php?page=approve_news&id=<?php echo $news['id']; ?>" class="btn btn-success">
                            <i class="fas fa-check"></i> Approve
                        </a>
                    <?php endif; ?>
                    <a href="index.php?page=news" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>
            </article>
        <?php endif; ?>
    </div>
</body>
</html> 