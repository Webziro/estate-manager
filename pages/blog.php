<?php
if (!isset($_SESSION)) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Handle reactions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'react' && isset($_SESSION['user_id'])) {
        $news_id = $_POST['news_id'];
        $reaction_type = $_POST['reaction_type'];
        
        // Debug log
        error_log("Reaction attempt - Type: " . $reaction_type . ", News ID: " . $news_id . ", User ID: " . $_SESSION['user_id']);
        
        try {
            // First check if user already reacted to this news
            $stmt = $conn->prepare("SELECT * FROM news_reactions WHERE news_id = ? AND user_id = ?");
            $stmt->execute([$news_id, $_SESSION['user_id']]);
            $existing_reaction = $stmt->fetch();
            
            // Debug log
            error_log("Existing reaction check - Found: " . ($existing_reaction ? "yes" : "no"));
            
            if ($existing_reaction) {
                // If user already reacted with the same type, remove the reaction
                if ($existing_reaction['reaction_type'] == $reaction_type) {
                    $stmt = $conn->prepare("DELETE FROM news_reactions WHERE news_id = ? AND user_id = ?");
                    $stmt->execute([$news_id, $_SESSION['user_id']]);
                    error_log("Removed existing reaction");
                } else {
                    // If user reacted with different type, update the reaction
                    $stmt = $conn->prepare("UPDATE news_reactions SET reaction_type = ? WHERE news_id = ? AND user_id = ?");
                    $stmt->execute([$reaction_type, $news_id, $_SESSION['user_id']]);
                    error_log("Updated reaction type to: " . $reaction_type);
                }
            } else {
                // Add new reaction
                $stmt = $conn->prepare("INSERT INTO news_reactions (news_id, user_id, reaction_type) VALUES (?, ?, ?)");
                $stmt->execute([$news_id, $_SESSION['user_id'], $reaction_type]);
                error_log("Added new reaction of type: " . $reaction_type);
            }
            
            // Redirect to refresh the page
            header("Location: /web/estate-app/index.php?page=blog");
            exit();
        } catch (PDOException $e) {
            error_log("Database error in reaction: " . $e->getMessage());
            $error = "Failed to add reaction";
        }
    }
    
    if ($_POST['action'] == 'comment' && isset($_SESSION['user_id'])) {
        $news_id = $_POST['news_id'];
        $comment = $_POST['comment'];
        
        try {
            $stmt = $conn->prepare("INSERT INTO news_comments (news_id, user_id, comment) VALUES (?, ?, ?)");
            $stmt->execute([$news_id, $_SESSION['user_id'], $comment]);
        } catch (PDOException $e) {
            $error = "Failed to add comment";
        }
    }
    
    if ($_POST['action'] == 'delete_comment' && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        $comment_id = $_POST['comment_id'];
        
        try {
            $stmt = $conn->prepare("DELETE FROM news_comments WHERE id = ?");
            $stmt->execute([$comment_id]);
        } catch (PDOException $e) {
            $error = "Failed to delete comment";
        }
    }

    if ($_POST['action'] == 'delete_news' && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        $news_id = $_POST['news_id'];
        
        try {
            // First delete all related reactions and comments
            $stmt = $conn->prepare("DELETE FROM news_reactions WHERE news_id = ?");
            $stmt->execute([$news_id]);
            
            $stmt = $conn->prepare("DELETE FROM news_comments WHERE news_id = ?");
            $stmt->execute([$news_id]);
            
            // Then delete the news article
            $stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
            $stmt->execute([$news_id]);
            
            // Redirect to refresh the page
            header("Location: /web/estate-app/index.php?page=blog");
            exit();
        } catch (PDOException $e) {
            $error = "Failed to delete news article";
        }
    }
}

// Get all approved news with reactions and comments
try {
    $stmt = $conn->prepare("
        SELECT n.*, u.full_name as author_name,
        (SELECT COUNT(*) FROM news_reactions WHERE news_id = n.id AND reaction_type = 'like') as like_count,
        (SELECT COUNT(*) FROM news_reactions WHERE news_id = n.id AND reaction_type = 'dislike') as dislike_count,
        (SELECT COUNT(*) FROM news_reactions WHERE news_id = n.id AND reaction_type = 'share') as share_count
        FROM news n
        LEFT JOIN users u ON n.author_id = u.id
        WHERE n.status IN ('approved', 'published')
        ORDER BY n.created_at DESC
    ");
    $stmt->execute();
    $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug output
    echo "<!-- Debug: Number of news items found: " . count($news) . " -->\n";
    echo "<!-- Debug: Database connected successfully -->\n";
    foreach ($news as $item) {
        echo "<!-- Debug: News ID: " . $item['id'] . ", Title: " . htmlspecialchars($item['title']) . ", Status: " . $item['status'] . ", Author: " . htmlspecialchars($item['author_name']) . " -->\n";
    }
    
    // Get comments for each news
    foreach ($news as &$item) {
        $stmt = $conn->prepare("
            SELECT c.*, u.full_name as commenter_name
            FROM news_comments c
            LEFT JOIN users u ON c.user_id = u.id
            WHERE c.news_id = ?
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$item['id']]);
        $item['comments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get users who reacted to this news
        $stmt = $conn->prepare("
            SELECT r.reaction_type, u.full_name
            FROM news_reactions r
            JOIN users u ON r.user_id = u.id
            WHERE r.news_id = ?
        ");
        $stmt->execute([$item['id']]);
        $reactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Organize reactions by type
        $item['reaction_users'] = [
            'like' => [],
            'dislike' => [],
            'share' => []
        ];
        
        foreach ($reactions as $reaction) {
            $item['reaction_users'][$reaction['reaction_type']][] = $reaction['full_name'];
        }
    }
} catch (PDOException $e) {
    echo "<!-- Debug: Database error: " . htmlspecialchars($e->getMessage()) . " -->\n";
    $error = "Failed to fetch news";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estate News</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    :root {
        --primary-color: #dc3545;
        --secondary-color: #6c757d;
        --dark-color: #343a40;
    }

    .navbar {
        background-color: white;
        padding: 1rem 2rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .nav-container {
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 2rem;
    }

    .nav-logo {
        font-size: 1.5rem;
        font-weight: bold;
        color: var(--primary-color);
        text-decoration: none;
        margin-right: auto;
    }

    .nav-links {
        display: flex;
        gap: 2rem;
        align-items: center;
        margin-left: auto;
    }

    .nav-links a {
        color: var(--dark-color);
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s;
    }

    .nav-links a:hover {
        color: var(--primary-color);
    }

    .nav-links .btn {
        padding: 0.5rem 1rem;
        border-radius: 4px;
        background-color: var(--primary-color);
        color: white;
        text-decoration: none;
        transition: all 0.3s;
    }

    .nav-links .btn:hover {
        background-color: #c82333;
    }

    .mobile-menu-btn {
        display: none;
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: var(--dark-color);
    }

    .back-to-home {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--primary-color);
        text-decoration: none;
        margin-bottom: 1rem;
        font-weight: 500;
    }

    .back-to-home i {
        transition: transform 0.3s;
    }

    .back-to-home:hover i {
        transform: translateX(-3px);
    }

    @media (max-width: 768px) {
        .nav-container {
            flex-direction: column;
            align-items: flex-start;
        }

        .nav-links {
            display: none;
            flex-direction: column;
            width: 100%;
            gap: 1rem;
            padding: 1rem 0;
        }

        .nav-links.active {
            display: flex;
        }

        .mobile-menu-btn {
            display: block;
            position: absolute;
            right: 1rem;
            top: 1rem;
        }

        .nav-logo {
            margin-bottom: 1rem;
        }
    }

.blog-page {
    padding: 2rem;
    max-width: 1200px;
    margin: 0 auto;
}

.blog-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.blog-header h1 {
    color: var(--dark-color);
    margin: 0;
}

.news-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
}

.news-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.news-header {
    margin-bottom: 1.5rem;
}

.news-header h2 {
    color: var(--dark-color);
    margin: 0 0 0.5rem;
}

.news-meta {
    display: flex;
    gap: 1rem;
    color: var(--secondary-color);
    font-size: 0.9rem;
    align-items: center;
}

.news-content {
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

.news-reactions {
    margin-bottom: 1.5rem;
    padding-bottom: 1.5rem;
    border-bottom: 1px solid #eee;
}

.reaction-form {
    display: flex;
    gap: 1rem;
}

.reaction-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border: none;
    border-radius: 50px;
    background: #f8f9fa;
    color: var(--secondary-color);
    cursor: pointer;
    transition: all 0.3s;
}

.reaction-btn:hover:not(.disabled) {
    background: #e9ecef;
    transform: translateY(-2px);
}

.reaction-btn.disabled {
    cursor: not-allowed;
    opacity: 0.7;
}

.reaction-btn i {
    font-size: 1.2rem;
}

.reaction-btn[value="like"] i {
    color: #e74c3c;
}

.reaction-btn[value="dislike"] i {
    color: #3498db;
}

.reaction-btn[value="share"] i {
    color: #2ecc71;
}

.reaction-btn .count {
    font-size: 0.9rem;
    font-weight: 500;
}

.reaction-tooltip {
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 4px;
    font-size: 0.875rem;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s;
    z-index: 1000;
    pointer-events: none;
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
}

.reaction-btn:hover .reaction-tooltip {
    opacity: 1;
    visibility: visible;
    bottom: calc(100% + 5px);
}

.reaction-tooltip::after {
    content: '';
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    border-width: 5px;
    border-style: solid;
    border-color: rgba(0, 0, 0, 0.8) transparent transparent transparent;
}

.news-comments {
    margin-top: 1.5rem;
}

.news-comments h3 {
    color: var(--dark-color);
    margin-bottom: 1rem;
}

.comment-form {
    margin-bottom: 1.5rem;
}

.comment-form textarea {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-bottom: 1rem;
    resize: vertical;
    min-height: 100px;
}

.comments-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.comment {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 8px;
}

.comment-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.commenter {
    font-weight: 500;
    color: var(--dark-color);
}

.comment-date {
    color: var(--secondary-color);
}

.comment-content {
    line-height: 1.5;
}

.delete-comment-form {
    margin-top: 0.5rem;
}

.login-prompt {
    text-align: center;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.login-prompt a {
    color: var(--primary-color);
    text-decoration: none;
}

.login-prompt a:hover {
    text-decoration: underline;
}

.delete-news-form {
    margin-left: auto;
    display: block;
}

.delete-news-form .btn-danger {
    padding: 0.25rem 0.5rem;
    font-size: 0.8rem;
    background-color: #dc3545;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    opacity: 1;
    visibility: visible;
}

.delete-news-form .btn-danger:hover {
    background-color: #c82333;
}

@media (max-width: 768px) {
    .blog-page {
        padding: 1rem;
    }
    
    .blog-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .news-meta {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .reaction-form {
        flex-wrap: wrap;
    }
    
    .comment-header {
        flex-direction: column;
        gap: 0.5rem;
    }
}
</style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="/web/estate-app/index.php" class="nav-logo">Estate App</a>
            <button class="mobile-menu-btn" onclick="toggleMenu()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="nav-links" id="navLinks">
                <a href="/web/estate-app/index.php">Home</a>
                <a href="/web/estate-app/index.php?page=blog">News</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="/web/estate-app/index.php?page=admin_dashboard">Admin Dashboard</a>
                    <?php else: ?>
                        <a href="/web/estate-app/index.php?page=user_dashboard">Dashboard</a>
                    <?php endif; ?>
                    <a href="/web/estate-app/index.php?page=profile">Profile</a>
                    <a href="/web/estate-app/index.php?page=logout" class="btn">Logout</a>
                <?php else: ?>
                    <a href="/web/estate-app/index.php?page=login" class="btn">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="blog-page">
        <div class="blog-header">
            <a href="/web/estate-app/index.php" class="back-to-home">
                <i class="fas fa-arrow-left"></i>
                Back to Home
            </a>
            <h1>Estate News & Updates</h1>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="/web/estate-app/index.php?page=create_news" class="btn btn-primary">Create News</a>
            <?php endif; ?>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="news-grid">
            <?php foreach ($news as $item): ?>
                <div class="news-card">
                    <div class="news-header">
                        <h2><?php echo htmlspecialchars($item['title']); ?></h2>
                        <div class="news-meta">
                            <span class="author">By <?php echo htmlspecialchars($item['author_name']); ?></span>
                            <span class="date"><?php echo date('M d, Y', strtotime($item['created_at'])); ?></span>
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                <form method="POST" action="" class="delete-news-form" onsubmit="return confirm('Are you sure you want to delete this news article?');">
                                    <input type="hidden" name="action" value="delete_news">
                                    <input type="hidden" name="news_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete Article</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="news-content">
                        <?php echo nl2br(htmlspecialchars($item['content'])); ?>
                    </div>
                    
                    <div class="news-reactions">
                        <form method="POST" action="" class="reaction-form">
                            <input type="hidden" name="action" value="react">
                            <input type="hidden" name="news_id" value="<?php echo $item['id']; ?>">
                            
                            <button type="submit" name="reaction_type" value="like" class="reaction-btn <?php echo isset($_SESSION['user_id']) ? '' : 'disabled'; ?>">
                                <i class="fas fa-heart"></i>
                                <span class="count"><?php echo $item['like_count']; ?></span>
                                <?php if (!empty($item['reaction_users']['like'])): ?>
                                    <div class="reaction-tooltip">
                                        <?php echo htmlspecialchars(implode(', ', $item['reaction_users']['like'])); ?>
                                    </div>
                                <?php endif; ?>
                            </button>
                            
                            <button type="submit" name="reaction_type" value="dislike" class="reaction-btn <?php echo isset($_SESSION['user_id']) ? '' : 'disabled'; ?>">
                                <i class="fas fa-thumbs-down"></i>
                                <span class="count"><?php echo $item['dislike_count']; ?></span>
                                <?php if (!empty($item['reaction_users']['dislike'])): ?>
                                    <div class="reaction-tooltip">
                                        <?php echo htmlspecialchars(implode(', ', $item['reaction_users']['dislike'])); ?>
                                    </div>
                                <?php endif; ?>
                            </button>
                            
                            <button type="submit" name="reaction_type" value="share" class="reaction-btn <?php echo isset($_SESSION['user_id']) ? '' : 'disabled'; ?>">
                                <i class="fas fa-retweet"></i>
                                <span class="count"><?php echo $item['share_count']; ?></span>
                                <?php if (!empty($item['reaction_users']['share'])): ?>
                                    <div class="reaction-tooltip">
                                        <?php echo htmlspecialchars(implode(', ', $item['reaction_users']['share'])); ?>
                                    </div>
                                <?php endif; ?>
                            </button>
                        </form>
                    </div>
                    
                    <div class="news-comments">
                        <h3>Comments</h3>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <form method="POST" action="" class="comment-form">
                                <input type="hidden" name="action" value="comment">
                                <input type="hidden" name="news_id" value="<?php echo $item['id']; ?>">
                                <div class="form-group">
                                    <textarea name="comment" placeholder="Write a comment..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Post Comment</button>
                            </form>
                        <?php else: ?>
                            <p class="login-prompt">Please <a href="/web/estate-app/index.php?page=login">login</a> to comment</p>
                        <?php endif; ?>
                        
                        <div class="comments-list">
                            <?php foreach ($item['comments'] as $comment): ?>
                                <div class="comment">
                                    <div class="comment-header">
                                        <span class="commenter"><?php echo htmlspecialchars($comment['commenter_name']); ?></span>
                                        <span class="comment-date"><?php echo date('M d, Y H:i', strtotime($comment['created_at'])); ?></span>
                                    </div>
                                    <div class="comment-content">
                                        <?php echo htmlspecialchars($comment['comment']); ?>
                                    </div>
                                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                        <form method="POST" action="" class="delete-comment-form">
                                            <input type="hidden" name="action" value="delete_comment">
                                            <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

<script>
function toggleMenu() {
    const navLinks = document.getElementById('navLinks');
    navLinks.classList.toggle('active');
}
</script>
</body>
</html> 