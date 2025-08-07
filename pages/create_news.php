<?php
if (!isset($_SESSION)) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /web/estate-app/index.php?page=login');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $content = $_POST['content'];
    
    try {
        // Set status to 'published' if user is admin, otherwise 'pending'
        $status = ($_SESSION['role'] === 'admin') ? 'published' : 'pending';
        
        $stmt = $conn->prepare("
            INSERT INTO news (title, content, author_id, status) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$title, $content, $_SESSION['user_id'], $status]);
        
        if ($status === 'published') {
            $success = "News post published successfully.";
        } else {
            $success = "News post submitted successfully. Waiting for admin approval.";
        }
    } catch (PDOException $e) {
        $error = "Failed to create news post";
    }
}
?>

<div class="create-news-page">
    <div class="page-container">
        <div class="page-card">
            <div class="page-header">
                <h2>Create News Post</h2>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <p>Create and publish news articles for the estate community</p>
                <?php else: ?>
                    <p>Share important updates with the estate community</p>
                <?php endif; ?>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" class="news-form">
                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" placeholder="Enter news title" required>
                </div>
                
                <div class="form-group">
                    <label for="content">Content</label>
                    <textarea id="content" name="content" placeholder="Write your news content here..." required></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Submit for Approval</button>
                    <a href="/web/estate-app/index.php?page=blog" class="btn btn-secondary">Back to News</a>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
:root {
    --primary-color: #dc3545;
    --secondary-color: #6c757d;
    --dark-color: #343a40;
}

.create-news-page {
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

.news-form {
    margin-bottom: 1.5rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    color: var(--dark-color);
    font-weight: 500;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group textarea {
    min-height: 200px;
    resize: vertical;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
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
}

.btn-primary {
    background-color: #dc3545;
    color: white;
}

.btn-primary:hover {
    background-color: #c82333;
    transform: translateY(-1px);
}

.btn-secondary {
    background-color: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background-color: #5a6268;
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
    .create-news-page {
        padding: 1rem;
    }
    
    .page-card {
        padding: 1.5rem;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions .btn {
        width: 100%;
    }
}
</style> 