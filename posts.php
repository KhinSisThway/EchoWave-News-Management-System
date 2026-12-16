<?php
session_start();
require_once 'config.php'; // Include the database connection file

// Check if the user is logged in
$is_logged_in = isset($_SESSION['user_id']);

// Set the timezone to Yangon, Myanmar
date_default_timezone_set('Asia/Yangon');

if ($is_logged_in) {
    if (isset($_POST['save_post']) && isset($_POST['posts_id'])) {
        $user_id = $_SESSION['user_id'];
        $posts_id = $_POST['posts_id'];

        // Check if the post is already saved by the user
        $stmt = $pdo->prepare("SELECT * FROM saved_posts WHERE user_id = ? AND posts_id = ?");
        $stmt->execute([$user_id, $posts_id]);
        $saved_post = $stmt->fetch();

        if ($saved_post) {
            // Post is already saved, so remove it
            $stmt = $pdo->prepare("DELETE FROM saved_posts WHERE user_id = ? AND posts_id = ?");
            $stmt->execute([$user_id, $posts_id]);
        } else {
            // Post is not saved, so save it
            $stmt = $pdo->prepare("INSERT INTO saved_posts (user_id, posts_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $posts_id]);
        }
    }
}

// Get the posts ID from the URL
if (isset($_GET['id'])) {
    $posts_id = $_GET['id'];

    // Fetch the posts details
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$posts_id]);
    $posts = $stmt->fetch();

    if (!$posts) {
        echo "posts not found.";
        exit();
    }


    // Fetch all images and their associated body text
    $stmt_images = $pdo->prepare("SELECT image, body FROM post_images WHERE posts_id = ? ORDER BY created_at");
    $stmt_images->execute([$posts_id]);
    $images = $stmt_images->fetchAll(PDO::FETCH_ASSOC);

    // Increment the view count for the posts
    $update_query = "UPDATE posts SET view = view + 1 WHERE id = ?";
    $pdo->prepare($update_query)->execute([$posts_id]);

    // Fetch the total number of likes for the posts
    $likes_query = "SELECT COUNT(*) FROM likes WHERE posts_id = ?";
    $likes_stmt = $pdo->prepare($likes_query);
    $likes_stmt->execute([$posts_id]);
    $likes_count = $likes_stmt->fetchColumn();

    // Fetch the total number of comments for the posts
    $comments_query = "SELECT COUNT(*) FROM comments WHERE posts_id = ?";
    $comments_stmt = $pdo->prepare($comments_query);
    $comments_stmt->execute([$posts_id]);
    $comments_count = $comments_stmt->fetchColumn();

    // Fetch the total views for the posts
    $views_count = $posts['view'];

    // Check if the post is already saved by the user
    if ($is_logged_in) {
        $user_id = $_SESSION['user_id'];
        $stmt_saved = $pdo->prepare("SELECT * FROM saved_posts WHERE user_id = ? AND posts_id = ?");
        $stmt_saved->execute([$user_id, $posts_id]);
        $saved_post = $stmt_saved->fetch();
    }
} else {
    echo "No posts specified.";
    exit();
}

//Fetch categories of the current post
$stmt_post_categories = $pdo->prepare("SELECT c.name, c.id FROM categories c
                                                    JOIN post_categories pc ON c.id = pc.categories_id
                                                    WHERE pc.posts_id = ?");
$stmt_post_categories->execute([$posts['id']]);
$post_categories = $stmt_post_categories->fetchAll(PDO::FETCH_ASSOC);

//Function to fetch popular news
function get_popular_news($limit = 5)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM posts ORDER BY view DESC LIMIT :limit");
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT); // Bind the limit as an integer
    $stmt->execute();
    return $stmt->fetchAll();
}

// Function to get the relative time
function getRelativeTime($timestamp)
{
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;

    // Calculate the time difference in different units
    if ($time_difference < 60) {
        // Less than a minute ago
        return $time_difference . "s ago";
    } elseif ($time_difference < 3600) {
        // Less than an hour ago
        $minutes = floor($time_difference / 60);
        return $minutes . "m ago";
    } elseif ($time_difference < 86400) {
        // Less than a day ago
        $hours = floor($time_difference / 3600);
        return $hours . "hr ago";
    } elseif ($time_difference < 2592000) {
        // Less than a month ago
        $days = floor($time_difference / 86400);
        return $days . "d ago";
    } else {
        // More than a month ago
        return date("F j, Y", $time_ago);
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $posts['title']; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="all.css"> <!-- Link to your CSS file -->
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

    <!-- Main Layout -->
    <div class="main-layout">
        <!--- Post Section -->
        <section class="post">
            <section class="post-tags">
                <div class="ptags">
                    <?php if ($posts['breaking_news'] == 2 && $posts['selected'] == 2): ?>
                        <span class="tag1 breaking-news">Breaking News</span>
                        <span class="tag1 editor-selected">Editor Selected</span>
                    <?php elseif ($posts['breaking_news'] == 2): ?>
                        <span class="tag1 breaking-news">Breaking News</span>
                    <?php elseif ($posts['selected'] == 2): ?>
                        <span class="tag1 editor-selected">Editor Selected</span>
                    <?php endif; ?>
                </div>
            </section>
            <?php
            // Check if the post is published today
            if (date('Y-m-d') === date('Y-m-d', strtotime($posts['published_at']))) {
                $relative_time = getRelativeTime($posts['published_at']);
            } else {
                // If the post is not published today, use the regular published date
                $relative_time = date('F j, Y', strtotime($posts['published_at']));
            }
            ?>
            <div class="container">
                <h1><?php echo $posts['title']; ?></h1>
                <p><small>Published <?php echo $relative_time; ?></small></p>
                <!--- Save button --->
                <?php if ($is_logged_in): ?>
                    <form action="posts.php?id=<?php echo $posts['id']; ?>" method="POST">
                        <input type="hidden" name="posts_id" value="<?php echo $posts['id']; ?>">
                        <?php if ($saved_post): ?>
                            <button type="submit" name="save_post" class="save-btn saved">
                                <i class="fas fa-bookmark"></i>
                            </button>
                        <?php else: ?>
                            <button type="submit" name="save_post" class="save-btn">
                                <i class="far fa-bookmark"></i>
                            </button>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <p>You must be <a href="login.php">logged in</a> to save posts.</p>
                <?php endif; ?>

                <!-- Main Image and body  -->
                <img src="image/<?php echo $posts['image']; ?>" />
                <p><?php echo $posts['body']; ?></p>

                <!--- Additional Images and bodies --->
                <!-- Loop through additional images and their body content -->
                <?php foreach ($images as $image): ?>
                    <img src="image/<?php echo $image['image']; ?>" alt="Additional Image" />
                    <p><?php echo nl2br($image['body']); ?></p>
                <?php endforeach; ?>

                <!-- Categories -->
                <!-- Display categories for the current post -->
                <div class="categories-list">
                    <?php foreach ($post_categories as $category): ?>
                        <a href="categories.php?categories_id=<?= $category['id'] ?>" class="category-badge">
                            <?= htmlspecialchars($category['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Like Button Section -->
            <?php if ($is_logged_in): ?>
                <?php
                // Check if the user has already liked this article
                $user_id = $_SESSION['user_id']; // Assuming user_id is stored in session
                $posts_id = $posts['id'];

                // Query to check if the user has liked the article
                $stmt = $pdo->prepare("SELECT * FROM likes WHERE user_id = :user_id AND posts_id = :posts_id");
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':posts_id', $posts_id);
                $stmt->execute();

                $liked = $stmt->fetch(); // If user has liked, this will contain the row
                ?>

                <form action="like.php" method="POST" class="like-form" data-post-id="<?php echo $posts['id']; ?>">
                    <input type="hidden" name="posts_id" value="<?php echo $posts['id']; ?>">
                    <?php if ($liked): ?>
                        <!-- Show filled heart if liked -->
                        <button type="button" class="like-btn liked" data-post-id="<?php echo $posts['id']; ?>">
                            <span class="heart filled">&#10084;</span></button>
                        <h4>(<?php echo $likes_count; ?>)</h4>
                    <?php else: ?>
                        <!-- Show empty heart if not liked -->
                        <button type="button" class="like-btn" data-post-id="<?php echo $posts['id']; ?>">
                            <span class="heart">&#9825;</span></button>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <p>You must be <a href="login.php">logged in</a> to like/unlike articles.</p>
            <?php endif; ?>
        </section>


        <!-- Right Column -->
        <div class="column right-column">
            <!-- Popular Articles -->
            <h4>Most Popular Articles</h4>
            <aside class="sidebar">
                <div class="trending-container">
                    <ul>
                        <!-- Dynamically show popular articles -->
                        <?php
                        $popular_articles = get_popular_news();
                        foreach ($popular_articles as $trending):
                        ?>
                            <li>
                                <img src="image/<?php echo $trending['image']; ?>" width='150' height='150' />
                                <div class="trending-text">
                                    <h3><a href="posts.php?id=<?php echo $trending['id']; ?>"><?php echo $trending['title']; ?></a></h3>
                                    <p><small>Published on <?php echo date('F j, Y', strtotime($trending['published_at'])); ?></small></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
        </div>
        </aside>
    </div>
    </div>

        <div>
            <!-- Add Comment Form -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <form action="comment.php" method="POST">
                    <textarea id="commentBox" name="comment" placeholder="Write a comment..." required oninput="checkLength()"></textarea>
                    <input type="hidden" name="posts_id" value="<?php echo $posts_id; ?>">
                    <button type="submit">Post Comment</button>
                    <p id="warningMessage" style="color: red; display: none;">Message is too long!</p>
                </form>

                <script>
                    function checkLength() {
                        let commentBox = document.getElementById("commentBox");
                        let warningMessage = document.getElementById("warningMessage");
                        let maxLength = 100; // Maximum length

                        if (commentBox.value.length >= maxLength) {
                            commentBox.value = commentBox.value.substring(0, maxLength); // Limit the text
                            warningMessage.style.display = "block"; // Show warning

                            setTimeout(() => {
                                warningMessage.style.display = "none"; // Hide warning after 5 seconds
                            }, 5000);
                        }
                    }
                </script>

            <?php else: ?>
                <p>Please <a href="login.php">log in</a> to post a comment.</p>
            <?php endif; ?>
        </div>

        <!-- Comments -->
    <section class="comments">
        <h4>Comments (<?php echo $comments_count; ?>)</h4>
        <div class="comment-list">
            <?php
            // Fetch comments along with user profile images
            $stmt = $pdo->prepare("SELECT comments.id, comments.comment, users.username, users.profile_image, comments.user_id 
                  FROM comments 
                  JOIN users ON comments.user_id = users.id 
                  WHERE posts_id = ?
                  ORDER BY comments.created_at DESC");
            $stmt->execute([$posts_id]);
            $comments = $stmt->fetchAll();

            
            foreach ($comments as $comment):
                $commenter_image = !empty($comment['profile_image']) ? 'photos/' . $comment['profile_image'] : 'photos/default-profile.png';
                ?>
                <div class="comment">
                    <img src="<?php echo $commenter_image . '?' . time(); ?>" alt="User Image" class="comment-profile-image">

                    <div class="comment-content">
                        <div class="comment-header">
                            <span class="comment-username"><?php echo htmlspecialchars($comment['username']); ?></span>
                        </div>
                        <p class="comment-text"><?php echo htmlspecialchars($comment['comment']); ?></p>

                        <!-- Check if the logged-in user is the author of the comment -->
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $comment['user_id']): ?>
                            <div class="comment-actions">
                                <form action="comment.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="delete_comment_id" value="<?php echo $comment['id']; ?>">
                                    <input type="hidden" name="posts_id" value="<?php echo $posts_id; ?>">
                                    <button type="submit" class="delete-btn" onclick="return confirm('Are you sure?')">Delete</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    </section>


    <!-- Categories Related News Section -->
    <section class="related-categories-news">
        <?php
        // Loop through each category and display related posts
        foreach ($post_categories as $category):
            // Fetch related posts from the same category
            $stmt_related_posts = $pdo->prepare("SELECT p.id, p.title, p.image, p.published_at
                                             FROM posts p
                                             JOIN post_categories pc ON p.id = pc.posts_id
                                             WHERE pc.categories_id = ? AND p.id != ?
                                             ORDER BY p.published_at DESC LIMIT 5"); //If you want random, replace p.published_at DESC with RAND()
            $stmt_related_posts->execute([$category['id'], $posts['id']]);
            $related_posts = $stmt_related_posts->fetchAll();

            if ($related_posts): ?>
                <div class="category-section">
                    <h3>Related News in <?php echo htmlspecialchars($category['name']); ?></h3>
                    <div class="related-news-container">
                        <?php foreach ($related_posts as $related_post): ?>
                            <div class="related-news-item">
                                <img src="image/<?php echo $related_post['image']; ?>" width="120" height="120">
                                <div class="related-news-text">
                                    <h4><a href="posts.php?id=<?php echo $related_post['id']; ?>"><?php echo htmlspecialchars($related_post['title']); ?></a></h4>
                                    <p><small>Published on <?php echo date('F j, Y', strtotime($related_post['published_at'])); ?></small></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </section>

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



    <!-- Add your JavaScript file link here -->
    <script src="all.js"></script>
</body>

</html>