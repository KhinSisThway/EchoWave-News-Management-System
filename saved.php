<?php
session_start();
require_once 'config.php';

// Check if the user is logged in
$is_logged_in = isset($_SESSION['user_id']);

if (!isset($_SESSION['user_id'])) {
    echo "You must be logged in to view saved posts.";
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT p.id, p.title, p.image, p.published_at 
                       FROM posts p
                       JOIN saved_posts sp ON p.id = sp.posts_id
                       WHERE sp.user_id = ?");
$stmt->execute([$user_id]);
$saved_posts = $stmt->fetchAll();

if (isset($_GET['unsave'])) {
    $post_id = $_GET['unsave'];
    $stmt = $pdo->prepare("DELETE FROM saved_posts WHERE user_id = ? AND posts_id = ?");
    $stmt->execute([$user_id, $post_id]);
    header("Location: saved.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saved Posts</title>
    <link rel="stylesheet" href="all.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body style="margin-top: 70px">
<!-- Header (Top Bar) -->
<div class="header">
        <div class="logo">
            <a href="index.php">EchoWave</a>
        </div>
    <div class="hamburger" onclick="toggleMenu()">&#9776;</div> <!-- Hamburger icon -->
        <div class="topnav">
            <a href="index.php">Home</a>
            <a href="categories.php">Categories</a>
            <?php if ($is_logged_in): ?>
                <?php
                // Fetch only the profile image separately
                if ($is_logged_in) {
                    $user_id = $_SESSION['user_id'];
                    $stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = :user_id");
                    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                    $stmt->execute();
                    $profile_image_data = $stmt->fetch(PDO::FETCH_ASSOC);

                    // Use profile_image_data instead of overwriting $user
                    $user_image = !empty($profile_image_data['profile_image']) ? 'photos/' . $profile_image_data['profile_image'] : 'photos/default-profile.png';
                }
                ?>

                <div class="dropdown" style="float:right">
                    <button class="dropbtn">
                        <img src="<?php echo htmlspecialchars($user_image) . '?' . time(); ?>" alt="Profile Picture" class="nav-profile-image">
                        <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </button>
                    <div class="dropdown-content">
                        <a href="profile.php">My profile</a>
                        <a href="saved.php">Saved Posts</a>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            <!-- Admin options -->
            <?php if (isset($_SESSION['permission']) && $_SESSION['permission'] == 'admin'): ?>
            <a href="admin_dashboard.php" style="float:right">Admin Dashboard</a>
            <?php endif; ?>
        <?php else: ?>
            <a href="login.php" style="float:right">Login</a>
            <a href="register.php" style="float:right">Register</a>
        <?php endif; ?>
        </div>
    </div>

    <div class="saved-container">
        <h1>Saved Posts</h1>
        <?php if (empty($saved_posts)): ?>
            <p>You have no saved posts.</p>
        <?php else: ?>
            <div class="saved-posts">
                <?php foreach ($saved_posts as $saved_post): ?>
                    <div class="saved-post">
                        <img src="image/<?php echo $saved_post['image']; ?>" class="post-image">
                        <div class="post-info">
                        <h3><a href="posts.php?id=<?php echo $saved_post['id']; ?>"><?php echo htmlspecialchars($saved_post['title']); ?></a></h3>
                        <p><small>Published on <?php echo date('F j, Y', strtotime($saved_post['published_at'])); ?></small></p>
                        </div>
                        <a href="saved.php?unsave=<?php echo $saved_post['id']; ?>" class="unsave-btn" onclick="return confirm('Are you sure you want to unsave this post?')">
                            <i class="fas fa-bookmark save-btn saved"></i> <!-- Filled bookmark for saved post -->
                        </a>
                    </div>
                <?php endforeach; ?>
                </div>
        <?php endif; ?>
    </div>
        <!-- Footer -->
        <footer>
        <div class="footer-container">
            <div class="footer-logo">
                <h3>EchoWave</h3> <!-- Simple logo using text -->
            </div>
            <div class="footer-links">
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="index.php #latest-news">Latest News</a></li>
                    <li><a href="categories.php">Categories</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Disclaimer</a></li>
                </ul>
            </div>
            <div class="footer-social">
                <ul>
                    <li><a href="https://facebook.com" target="_blank">Facebook</a></li>
                    <li><a href="https://twitter.com" target="_blank">Twitter</a></li>
                    <li><a href="https://instagram.com" target="_blank">Instagram</a></li>
                </ul>
            </div>
            <div class="footer-subscription">
                <form action="subscribe.php" method="post">
                    <input class="footer-input" type="email" name="email" placeholder="Subscribe to our newsletter">
                    <button type="submit" class="footer-button">Subscribe</button>
                </form>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 EchoWave - All Rights Reserved</p>
        </div>
    </footer>
    <script src="all.js"></script>
</body>
</html>
