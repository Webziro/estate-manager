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

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $news_id = $_POST['news_id'];
    
    if ($_POST['action'] == 'approve') {
        try {
            $stmt = $conn->prepare("UPDATE news SET status = 'approved' WHERE id = ?");
            $stmt->execute([$news_id]);
            $success = "News post approved successfully";
        } catch (PDOException $e) {
            $error = "Failed to approve news post";
        }
    } elseif ($_POST['action'] == 'reject') {
        try {
            $stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
            $stmt->execute([$news_id]);
            $success = "News post rejected and deleted";
        } catch (PDOException $e) {
            $error = "Failed to reject news post";
        }
    }
}

// Fetch pending news posts
$stmt = $conn->prepare("
    SELECT n.*, u.username as author_name 
    FROM news n 
    JOIN users u ON n.author_id = u.id 
    WHERE n.status = 'pending' 
    ORDER BY n.created_at DESC
");
$stmt->execute();
$pending_news = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch approved news posts
$stmt = $conn->prepare("
    SELECT n.*, u.username as author_name 
    FROM news n 
    JOIN users u ON n.author_id = u.id 
    WHERE n.status IN ('approved', 'published') 
    ORDER BY n.created_at DESC
");
$stmt->execute();
$approved_news = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="approve-news-page">
    <div class="page-container">
        <div class="page-card">
            <div class="page-header">
                <h2>Approve News Posts</h2>
                <p>Review and approve or reject news posts from residents</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (empty($pending_news)): ?>
                <div class="no-pending">
                    <p>No pending news posts to review.</p>
                    <a href="/web/estate-app/index.php?page=blog" class="btn btn-primary">View Approved News</a>
                </div>
            <?php else: ?>
                <div class="pending-news">
                    <?php foreach ($pending_news as $news): ?>
                        <div class="news-card">
                            <div class="news-header">
                                <h3><?php echo htmlspecialchars($news['title']); ?></h3>
                                <div class="news-meta">
                                    <span class="author">By <?php echo htmlspecialchars($news['author_name']); ?></span>
                                    <span class="date"><?php echo date('M d, Y h:i A', strtotime($news['created_at'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="news-content">
                                <?php echo nl2br(htmlspecialchars($news['content'])); ?>
                            </div>
                            
                            <div class="news-actions">
                                <form method="POST" action="" class="approve-form">
                                    <input type="hidden" name="news_id" value="<?php echo $news['id']; ?>">
                                    <button type="submit" name="action" value="approve" class="btn btn-success">Approve</button>
                                    <button type="submit" name="action" value="reject" class="btn btn-danger">Reject</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.approve-news-page {
    min-height: 100vh;
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    padding: 2rem;
}

.page-container {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: calc(100vh - 4rem);
}

.page-card {
    background-color: white;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    padding: 2.5rem;
    width: 100%;
    max-width: 800px;
}

.page-header {
    text-align: center;
    margin-bottom: 2rem;
}

.page-header h2 {
    color: var(--dark-color);
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.page-header p {
    color: var(--secondary-color);
    margin-bottom: 0;
}

.no-pending {
    text-align: center;
    padding: 2rem;
}

.no-pending p {
    color: var(--secondary-color);
    margin-bottom: 1rem;
}

.pending-news {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.news-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 1.5rem;
}

.news-header {
    margin-bottom: 1rem;
}

.news-header h3 {
    color: var(--dark-color);
    margin: 0 0 0.5rem;
}

.news-meta {
    display: flex;
    gap: 1rem;
    color: var(--secondary-color);
    font-size: 0.9rem;
}

.news-content {
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

.news-actions {
    display: flex;
    gap: 1rem;
}

.approve-form {
    display: flex;
    gap: 1rem;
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
}

.btn-success {
    background-color: #28a745;
    color: white;
}

.btn-success:hover {
    background-color: #218838;
    transform: translateY(-1px);
}

.btn-danger {
    background-color: #dc3545;
    color: white;
}

.btn-danger:hover {
    background-color: #c82333;
    transform: translateY(-1px);
}

.btn-primary {
    background-color: var(--primary-color);
    color: white;
}

.btn-primary:hover {
    background-color: #c82333;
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

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

@media (max-width: 768px) {
    .approve-news-page {
        padding: 1rem;
    }
    
    .page-card {
        padding: 1.5rem;
    }
    
    .news-meta {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .news-actions {
        flex-direction: column;
    }
    
    .approve-form {
        flex-direction: column;
    }
    
    .approve-form .btn {
        width: 100%;
    }
}
</style> 