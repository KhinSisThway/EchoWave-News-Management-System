<?php
session_start();
require_once 'config.php';

// Check if the user is logged in
$is_logged_in = isset($_SESSION['user_id']);

$categories_id = isset($_GET['categories_id']) ? intval($_GET['categories_id']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : "";
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : "";

// Fetch all categories with images
$sql_categories = "SELECT * FROM categories";
$stmt_categories = $pdo->query($sql_categories);
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

// Fetch posts along with their categories
$sql_posts = "SELECT posts.*, 
                     GROUP_CONCAT(DISTINCT categories.name ORDER BY categories.name SEPARATOR ', ') AS category_names
              FROM posts 
              LEFT JOIN post_categories ON posts.id = post_categories.posts_id
              LEFT JOIN categories ON post_categories.categories_id = categories.id
              WHERE posts.published_at <= NOW()";  // Ensure posts are published before or at the current date and time

$params = [];

// Apply category filter dynamically in the SQL query
if ($categories_id > 0) {
    $sql_posts .= " AND post_categories.categories_id = ?";
    $params[] = $categories_id;
}

// Apply search filter
if (!empty($search)) {
    $sql_posts .= " AND (posts.title LIKE ? OR posts.summary LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Apply date range filter
if (!empty($start_date)) {
    $sql_posts .= " AND posts.published_at >= ?";
    $params[] = $start_date;
}
if (!empty($end_date)) {
    $sql_posts .= " AND posts.published_at <= ?";
    $params[] = $end_date;
}

// Get the current page from the URL, default to 1 if not set
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}

$limit = 10;
// Calculate the offset based on the current page and number of posts per page
$offset = ($current_page - 1) * $limit;

// Add pagination (limit and offset) directly in the query string
$sql_posts .= " GROUP BY posts.id ORDER BY posts.published_at DESC LIMIT $limit OFFSET $offset";

// Prepare and execute the query
$stmt_posts = $pdo->prepare($sql_posts);
$stmt_posts->execute($params);
$posts = $stmt_posts->fetchAll(PDO::FETCH_ASSOC);

$total_posts = get_total_posts($categories_id, $search, $start_date, $end_date);
// Calculate total pages
$total_pages = ceil($total_posts / $limit);

// Handle edge cases for when the number of posts is less than the limit
if ($total_pages < 1) {
    $total_pages = 1; // At least 1 page should be shown
}

// Calculate the start and end of page numbers for pagination
$start = max(2, $current_page - 2);  // Start 2 pages before the current page (or 2 if on the first few pages)
$end = min($total_pages - 1, $current_page + 2);  // End 2 pages after the current page (or last page)



// Function to fetch the total number of posts (for pagination)
function get_total_posts($categories_id = 0, $search = "", $start_date = "", $end_date = "")
{
    global $pdo;

    // Base query
    $query = "SELECT COUNT(DISTINCT posts.id) FROM posts ";
    $params = [];

    // Only join `post_categories` if a category filter is applied
    if ($categories_id > 0) {
        $query .= " LEFT JOIN post_categories ON posts.id = post_categories.posts_id";
    }

    $query .= " WHERE posts.published_at <= NOW()"; // Only posts that are published

    // Apply category filter correctly
    if ($categories_id > 0) {
        $query .= " AND post_categories.categories_id = ?";
        $params[] = $categories_id;
    }

    // Apply search filter
    if (!empty($search)) {
        $query .= " AND (posts.title LIKE ? OR posts.summary LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    // Apply date range filter
    if (!empty($start_date)) {
        $query .= " AND posts.published_at >= ?";
        $params[] = $start_date;
    }
    if (!empty($end_date)) {
        $query .= " AND posts.published_at <= ?";
        $params[] = $end_date;
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories</title>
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

    <h1>Categories</h1>

    <!-- Category Navigation with Images -->
    <div class="category-container">
        <a href="categories.php" class="category-item <?= $categories_id === 0 ? 'active' : '' ?>">
            <img src="image/all.jpg" alt="All">
            <div>All</div>
        </a>
        <?php foreach ($categories as $category): ?>
            <a href="categories.php?categories_id=<?= $category['id'] ?>" class="category-item <?= $categories_id == $category['id'] ? 'active' : '' ?>">
                <img src="image/<?php echo $category['image']; ?>" alt="<?= htmlspecialchars($category['name']) ?>">
                <div><?= htmlspecialchars($category['name']) ?></div>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Search & Date Filter Form -->
    <form method="GET" action="categories.php" class="search-form">
        <input type="hidden" name="categories_id" value="<?= $categories_id ?>">
        <input type="text" name="search" placeholder="Search posts..." value="<?= htmlspecialchars($search) ?>">
        <label>From:</label>
        <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
        <label>To:</label>
        <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
        <button type="submit">Search</button>
    </form>

    <!-- Posts -->
    <div id="posts">
        <?php if (count($posts) > 0): ?>
            <?php foreach ($posts as $post): ?>
                <div class="categorypost">
                    <div class="category-image-container">
                        <img src="image/<?php echo $post['image']; ?>" width='150' height='150' />
                        <?php if ($post['breaking_news'] == 2 && $post['selected'] == 2): ?>
                            <span class="tag breaking-news">Breaking News</span>
                            <span class="tag editor-selected">Editor Selected</span>
                        <?php elseif ($post['breaking_news'] == 2): ?>
                            <span class="tag breaking-news">Breaking News</span>
                        <?php elseif ($post['selected'] == 2): ?>
                            <span class="tag editor-selected">Editor Selected</span>
                        <?php endif; ?>
                    </div>
                    <div class="post-details">
                        <h3><a href="posts.php?id=<?php echo $post['id']; ?>"><?php echo $post['title']; ?></a></h3>
                        <p class="summary"><?php echo substr($post['summary'], 0, 200); ?>...</p>
                        <p class="published-date"><small>Published on <?php echo date('F j, Y', strtotime($post['published_at'])); ?></small></p>
                        <!-- Display All Categories for Each Post -->
                        <div class="categories-list">
                            <?php
                            $stmt_post_categories = $pdo->prepare("SELECT c.id, c.name FROM categories c
                                                JOIN post_categories pc ON c.id = pc.categories_id
                                                WHERE pc.posts_id = ?");
                            $stmt_post_categories->execute([$post['id']]);
                            $post_categories = $stmt_post_categories->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            <?php foreach ($post_categories as $category): ?>
                                <a href="categories.php?categories_id=<?= $category['id'] ?>" class="category-badge">
                                    <?= htmlspecialchars($category['name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <hr>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No posts found.</p>
        <?php endif; ?>
    </div>
    <!-- Pagination -->
    <div class="pagination">
        <?php
        // Create a base URL for pagination with the existing filters
        $base_url = 'categories.php?';
        if (!empty($categories_id)) $base_url .= 'categories_id=' . $categories_id . '&';
        if (!empty($search)) $base_url .= 'search=' . urlencode($search) . '&';
        if (!empty($start_date)) $base_url .= 'start_date=' . $start_date . '&';
        if (!empty($end_date)) $base_url .= 'end_date=' . $end_date . '&';

        // Trim trailing '&'
        $base_url = rtrim($base_url, '&');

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