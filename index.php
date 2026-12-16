<?php
session_start();
require_once 'config.php'; // Include the database connection file

// Check if the user is logged in
$is_logged_in = isset($_SESSION['user_id']);

// Set the timezone to Yangon, Myanmar
date_default_timezone_set('Asia/Yangon');

// Get the current page from the URL, default to 1 if not set
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}

// Limit of posts per page
$limit = 5;

// get total number of today's news 
$total_today_news = count_todays_news();

// Calculate total pages
$total_pages = ceil($total_today_news / $limit);

// Calculate the offset based on the current page and number of posts per page
$offset = ($current_page - 1) * $limit;

// Calculate the start and end of page numbers for pagination
$start = max(2, $current_page - 2);  // Start 2 pages before the current page (or 2 if on the first few pages)
$end = min($total_pages - 1, $current_page + 2);  // End 2 pages after the current page (or last page)

// Count total number of today's news posts
function count_todays_news()
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE DATE(published_at) = CURDATE() AND published_at <= NOW()");
    $stmt->execute();
    return $stmt->fetchColumn();
}

// Function to fetch the todays news
function get_todays_news($limit, $offset)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE DATE(published_at) = CURDATE() AND published_at <= NOW() ORDER BY published_at DESC LIMIT :limit OFFSET :offset");
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT); // Bind the limit as an integer
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

//Function to fetch popular news
function get_popular_news($limit = 5)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT p.*, COUNT(l.id) AS like_count FROM posts p
    LEFT JOIN likes l ON p.id = l.posts_id
    WHERE DATE(p.published_at) <= CURDATE() 
    AND p.published_at <= NOW()
    GROUP BY p.id
    ORDER BY like_count DESC
    LIMIT :limit
"); 
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT); // Bind the limit as an integer
    $stmt->execute();
    return $stmt->fetchAll();
}

//Function to fetch editor selected news excluding todays news
function get_editor_selected($limit = 4)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE selected = 2 AND DATE(published_at) < CURDATE() AND published_at <= NOW() ORDER BY published_at DESC LIMIT :limit");
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT); // Bind the limit as an integer
    $stmt->execute();
    return $stmt->fetchAll();
}

//Function to fetch breaking news excluding todays news
function get_breaking_news($limit = 4)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE breaking_news = 2 AND DATE(published_at) < CURDATE() AND published_at <= NOW() ORDER BY published_at DESC LIMIT :limit");
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT); // Bind the limit as an integer
    $stmt->execute();
    return $stmt->fetchAll();
}

// Function to fetch categories from the database
function get_categories()
{
    global $pdo;
    $query = "SELECT * FROM categories ORDER BY name ASC";
    $stmt = $pdo->prepare($query);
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

//Fetch all categories
$categories = get_categories();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="all.css"> <!-- Link to your CSS file -->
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

        <!-- Left Column (categories) -->
        <div class="column left-column">
            <h3>Categories</h3>
            <ul class="categories">
                <?php foreach ($categories as $category): ?>
                    <li><a href="categories.php?categories_id=<?= $category['id'] ?>"><?php echo $category['name']; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>


        <!-- Middle Column -->
        <div class="column middle-column">
            <!-- Latest News Feed -->
            <section class="today-news" id="latest-news">
                <div class="news-grid">
                    <!-- Loop through news articles from database -->
                    <?php
                    $posts = get_todays_news($limit, $offset);
                    $index = ($current_page == 1) ? 1 : 2; // Highlight first item only on first page
                    foreach ($posts as $today):
                    ?>
                        <div class="news-item news-item-<?php echo $index; ?> <?php echo ($index % 2 == 0) ? 'even' : 'odd'; ?>" id="news-<?php echo $index; ?>">
                            <!-- Image container with conditional tags -->
                            <div class="image-container">
                                <img src="image/<?php echo $today['image']; ?>" width='150' height='150' />
                                <?php if ($today['breaking_news'] == 2 && $today['selected'] == 2): ?>
                                    <span class="tag breaking-news">Breaking News</span>
                                    <span class="tag editor-selected">Editor Selected</span>
                                <?php elseif ($today['breaking_news'] == 2): ?>
                                    <span class="tag breaking-news">Breaking News</span>
                                <?php elseif ($today['selected'] == 2): ?>
                                    <span class="tag editor-selected">Editor Selected</span>
                                <?php endif; ?>
                            </div>
                            <?php
                            // Check if the post is published today
                            if (date('Y-m-d') === date('Y-m-d', strtotime($today['published_at']))) {
                                $relative_time = getRelativeTime($today['published_at']);
                            } else {
                                // If the post is not published today, use the regular published date
                                $relative_time = date('F j, Y', strtotime($today['published_at']));
                            }
                            ?>

                            <h3><a href="posts.php?id=<?php echo $today['id']; ?>"><?php echo $today['title']; ?></a></h3>
                            <p><?php echo substr($today['summary'], 0, 200); ?>...</p>
                            <p><small>Published <?php echo $relative_time; ?></small></p>


                            <!-- Like Button -->
                            <?php if ($is_logged_in): ?>
                                <?php
                                // Check if the user has already liked this article
                                $user_id = $_SESSION['user_id']; // Assuming user_id is stored in session
                                $posts_id = $today['id'];

                                // Query to check if the user has liked the article
                                $stmt = $pdo->prepare("SELECT * FROM likes WHERE user_id = :user_id AND posts_id = :posts_id");
                                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                                $stmt->bindParam(':posts_id', $posts_id, PDO::PARAM_INT);
                                $stmt->execute();

                                $liked = $stmt->fetch(); // If user has liked, $liked will contain the row, otherwise false
                                ?>

                                <form action="like.php" method="POST" class="like-form" data-post-id="<?php echo $today['id']; ?>">
                                    <input type="hidden" name="posts_id" value="<?php echo $today['id']; ?>">
                                    <?php if ($liked): ?>
                                        <!-- Show filled heart if liked -->
                                        <button type="button" class="like-btn liked" data-post-id="<?php echo $today['id']; ?>">
                                            <span class="heart filled">&#10084;</span></button>
                                    <?php else: ?>
                                        <!-- Show empty heart if not liked -->
                                        <button type="button" class="like-btn" data-post-id="<?php echo $today['id']; ?>">
                                            <span class="heart">&#9825;</span></button>
                                    <?php endif; ?>
                                </form>
                            <?php else: ?>
                                <p>You must be <a href="login.php">logged in</a> to like/unlike articles.</p>
                            <?php endif; ?>
                        </div>
                    <?php
                        $index++; //Increment index for different styles
                    endforeach; ?>
                </div>
            </section>

            <!-- Pagination -->
            <div class="pagination">
                <?php
                // Create a base URL for pagination with the existing filters
                $base_url = 'index.php?';

                // Show 'Previous' button if not on the first page
                if ($current_page > 1) {
                    echo '<a href="' . $base_url . '&page=' . ($current_page - 1) . '" rel="prev">&lt;</a>';
                }

                // Show the first page
                if ($total_pages > 1) {
                    echo '<a href="' . $base_url . '&page=1" class="' . ($current_page == 1 ? 'active' : '') . '">1</a>';
                }

                // Show ellipsis if the current page is far from the first page
                if ($current_page > 4) {
                    echo '<span>...</span>';
                }

                // Show pages near the current page (2 pages before and after)
                for ($i = $start; $i <= $end; $i++) {
                    // Highlight the current page
                    if ($i > 1 && $i < $total_pages) { // Only show pages that are within valid range
                        echo '<a href="' . $base_url . '&page=' . $i . '" class="' . ($i == $current_page ? 'active' : '') . '">' . $i . '</a>';
                    }
                }

                // Show ellipsis if the current page is far from the last page
                if ($current_page < $total_pages - 3) {
                    echo '<span>...</span>';
                }

                // Show the last page
                if ($total_pages > 1) {
                    echo '<a href="' . $base_url . '&page=' . $total_pages . '" class="' . ($current_page == $total_pages ? 'active' : '') . '">' . $total_pages . '</a>';
                }

                // Show 'Next' button if not on the last page
                if ($current_page < $total_pages) {
                    echo '<a href="' . $base_url . '&page=' . ($current_page + 1) . '" rel="next">&gt;</a>';
                }
                ?>
            </div>
        </div>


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
            </aside>
        </div>
    </div>

    <div class="BandE">
        <!-- Breaking News -->
        <?php
        $breaking_news = get_breaking_news();
        ?>
        <section class="breakingnews">
            <h2>Breaking News</h2>
            <div class="breaking-container">
                <?php foreach ($breaking_news as $breaking): ?>
                    <div class="breaking-news-item">
                        <img src="image/<?php echo $breaking['image']; ?>" width="120" height="120">
                        <p><small>Published on <?php echo date('F j, Y', strtotime($breaking['published_at'])); ?></small></p>
                        <h3><a href="posts.php?id=<?php echo $breaking['id']; ?>"><?php echo $breaking['title']; ?></a></h3>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Editor selected news -->
        <?php
        $editor_selected = get_editor_selected();
        ?>
        <section class="editors-choice">
            <h2>Editor's Selected</h2>
            <div class="editor-container">
                <?php foreach ($editor_selected as $editor): ?>
                    <div class="editor-news-item">
                        <img src="image/<?php echo $editor['image']; ?>" width="120" height="120">
                        <p><small>Published on <?php echo date('F j, Y', strtotime($editor['published_at'])); ?></small></p>
                        <h3><a href="posts.php?id=<?php echo $editor['id']; ?>"><?php echo $editor['title']; ?></a></h3>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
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
                    <li><a href="#latest-news">Latest News</a></li>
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