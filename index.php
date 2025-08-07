<?php
if (!isset($_SESSION)) {
    session_start();
}

// Include database connection
require_once __DIR__ . '/config/database.php';
$database = new Database();
$conn = $database->getConnection();

// Define base URL
$base_url = '/web/estate-app';

// Define public pages that don't require login
$publicPages = ['login', 'register', 'create_admin'];

// Get the requested page from the URL
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

// Check if user is logged in
if (!isset($_SESSION['user_id']) && !in_array($page, $publicPages) && $page != 'home') {
    header('Location: ' . $base_url . '/index.php?page=login');
    exit();
}

// Check if admin is trying to access admin pages
if (isset($_SESSION['role']) && $_SESSION['role'] != 'admin' && 
    in_array($page, ['dashboard', 'manage_residents', 'create_resident', 'view_resident', 'approve_resident'])) {
    header('Location: ' . $base_url . '/index.php?page=profile');
    exit();
}

// Include the requested page
$pageFile = 'pages/' . $page . '.php';
if (file_exists($pageFile) && $page != 'home') {
    include $pageFile;
} else {
    // Landing page content
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Estate Management System</title>
        <link rel="shortcut icon" href="assets/images/favicon.jpg" type="image/x-icon">
        <link rel="stylesheet" href="<?php echo $base_url; ?>/assets/css/style.css">
        <link rel="stylesheet" href="assets/css/index-style.css">
    </head>
    <body>
        <!-- Navigation -->
        <nav class="navbar">
            <div class="navbar-brand">
                <a href="<?php echo $base_url; ?>/index.php">Estate Management</a>
            </div>
            <button class="navbar-toggler" onclick="toggleNavbar()">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <div class="navbar-menu" id="navbarMenu">
                <a href="#about">About</a>
                <a href="#projects">Projects</a>
                <a href="<?php echo $base_url; ?>/index.php?page=blog">Blog</a>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <div class="nav-dropdown">
                        <button class="nav-dropdown-btn" onclick="toggleDropdown(this)">Resident</button>
                        <div class="nav-dropdown-content">
                            <a href="<?php echo $base_url; ?>/index.php?page=register">Sign Up</a>
                            <a href="<?php echo $base_url; ?>/index.php?page=login">Sign In</a>
                        </div>
                    </div>
                    <div class="nav-dropdown">
                        <button class="nav-dropdown-btn" onclick="toggleDropdown(this)">Admin</button>
                        <div class="nav-dropdown-content">
                            <a href="<?php echo $base_url; ?>/index.php?page=create_admin">Sign Up</a>
                            <a href="<?php echo $base_url; ?>/index.php?page=login">Sign In</a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php if ($_SESSION['role'] == 'admin'): ?>
                        <a href="<?php echo $base_url; ?>/index.php?page=manage_residents">Manage Residents</a>
                        <a href="<?php echo $base_url; ?>/index.php?page=create_resident">Create Resident</a>
                    <?php endif; ?>
                    <a href="<?php echo $base_url; ?>/index.php?page=profile">My Profile</a>
                    <a href="<?php echo $base_url; ?>/index.php?page=logout" class="btn btn-danger">Logout</a>
                <?php endif; ?>
            </div>
        </nav>

        <!-- Hero Section -->
        <section class="hero">
            <div class="container">
                <div class="hero-content">
                    <div class="hero-text">
                        <h1>Welcome to Our Estate Management System</h1>
                        <p>Experience seamless estate management with our comprehensive platform. From monthly dues to resident management, we've got you covered.</p>
                        <a href="index.php?page=register" class="btn">Get Started</a>
                    </div>
                    <div class="hero-image">    
                        <img src="assets/img/estate.jpg" alt="Estate Management" style="border-radius: 10%;">
                    </div>
                </div>
            </div>
        </section>

        <!-- About Section -->
        <section id="about" class="about">
            <div class="container">
                <div class="about-content">
                    <div class="about-image">
                        <img src="assets/images/about-image.jpg" alt="About Our Estate">
                    </div>
                    <div class="about-text">
                        <h2>About Our Estate</h2>
                        <p>Our estate is a modern, well-planned community designed for comfortable living. With state-of-the-art facilities and a dedicated management team, we ensure a premium living experience for all residents.</p>
                        <ul class="features-list">
                            <li>24/7 Security</li>
                            <li>Modern Infrastructure</li>
                            <li>Green Spaces</li>
                            <li>Community Events</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section class="features">
            <div class="container">
                <h2 class="section-title">Why Choose Us</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <h3>Easy Payment System</h3>
                        <p>Pay your monthly dues online with our secure payment system.</p>
                    </div>
                    <div class="feature-card">
                        <h3>Resident Management</h3>
                        <p>Efficient management of resident accounts and services.</p>
                    </div>
                    <div class="feature-card">
                        <h3>24/7 Support</h3>
                        <p>Round-the-clock support for all your estate-related needs.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonials Section -->
        <section class="testimonials">
            <div class="container">
                <h2 class="section-title">What Our Residents Say</h2>
                <div class="testimonials-carousel">
                    <div class="testimonials-slide">
                        <div class="testimonial-card">
                            <p>"The estate management system has made our lives so much easier. Payments are now hassle-free!"</p>
                            <cite>- Mrs, Chinelo, Phase 20 B Resident</cite>
                        </div>
                        <div class="testimonial-card">
                            <p>"Great platform for managing our estate. The support team is always helpful."</p>
                            <cite>- Micheal Adebisi, Phase 20 E Resident</cite>
                        </div>
                        <div class="testimonial-card">
                            <p>"The security features and community updates keep us well-informed. It's like having a personal estate manager!"</p>
                            <cite>- Faramade Alade, Phase 20 C Resident</cite>
                        </div>
                        <div class="testimonial-card">
                            <p>"The online payment system is a game-changer. No more long queues or paperwork!"</p>
                            <cite>- Lugard Amaziro, Phase 20 C Resident</cite>
                        </div>
                    </div>
                    <div class="carousel-controls">
                        <button class="carousel-btn prev" onclick="moveSlide(-1)">❮</button>
                        <button class="carousel-btn next" onclick="moveSlide(1)">❯</button>
                    </div>
                    <div class="carousel-dots">
                        <span class="dot active" onclick="currentSlide(1)"></span>
                        <span class="dot" onclick="currentSlide(2)"></span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="footer">
            <div class="container">
                <div class="footer-content">
                    <div class="footer-section">
                        <h3>Contact Us</h3>
                        <p>Email: stanleyamaziro@gmail.com</p>
                        <p>Phone: +234 706 708 5121</p>
                    </div>
                    <div class="footer-section">
                        <h3>Quick Links</h3>
                        <a href="#about">About</a>
                        <a href="#projects">Projects</a>
                        <a href="index.php?page=blog">Blog</a>
                        <a href="index.php?page=login">Login</a>
                        
                    </div>
                    <div class="footer-section">
                        <h3>Follow Us</h3>
                        <div class="social-links">
                            <a href="#">Facebook</a>
                            <a href="#">Twitter</a>
                            <a href="#">Instagram</a>
                        </div>
                    </div>
                </div>
                <div class="footer-bottom">
                    <p>&copy; 2024 - <?php echo date('Y'); ?> Developed by Stanley Amaziro Webon Tech Hub
                    
                    </p>
                </div>
            </div>
        </footer>
    </body>
    </html>
    <?php
}
?> 
<script src="assets/js/index-script.js"></script>


<?php
// Fetch news posts
$stmt = $conn->prepare("
    SELECT n.*, u.username as author_name 
    FROM news n 
    JOIN users u ON n.author_id = u.id 
    WHERE n.status IN ('approved', 'published') 
    ORDER BY n.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$news_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?> 