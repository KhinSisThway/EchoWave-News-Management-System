<?php

session_start();
require_once 'config.php'; // Include the database connection file

// Check if the user is logged in
$is_logged_in = isset($_SESSION['user_id']);

//Fetch counts for dashboard stats
try {
    $categoryCount = $pdo->query("SELECT COUNT(*) AS count FROM categories")->fetch(PDO::FETCH_ASSOC)['count'];
    $postCount = $pdo->query("SELECT COUNT(*) AS count FROM posts")->fetch(PDO::FETCH_ASSOC)['count'];
    $commentsCount = $pdo->query("SELECT COUNT(*) AS count FROM comments")->fetch(PDO::FETCH_ASSOC)['count'];
    $viewCount = $pdo->query("SELECT SUM(view) AS totalViews FROM posts")->fetch(PDO::FETCH_ASSOC)['totalViews'];
    $adminCount = $pdo->query("SELECT COUNT(*) AS count FROM users WHERE permission = 'admin'")->fetch(PDO::FETCH_ASSOC)['count'];
    $userCount = $pdo->query("SELECT COUNT(*) AS count FROM users WHERE permission = 'user'")->fetch(PDO::FETCH_ASSOC)['count'];

    // Fetch most liked posts 
    $mostLiked = $pdo->query("SELECT p.title, COUNT(l.id) AS like_count FROM posts p
                            LEFT JOIN likes l 
                            ON p.id = l.posts_id
                            GROUP BY p.id
                            ORDER BY like_count DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

    // Fetch most commented posts
    $mostCommented = $pdo->query("SELECT posts.title, COUNT(comments.id) AS comment_count FROM comments
                    JOIN posts ON comments.posts_id = posts.id
                    GROUP BY posts.id ORDER BY comment_count DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

    //Fetch lastest comments
    $latestComments = $pdo->query("SELECT users.username, comments.comment FROM comments
                    JOIN users ON comments.user_id = users.id
                    ORDER BY comments.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    exit("Error fetching data: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css">
    <link rel="stylesheet" href="admin.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdbootstrap/4.7.6/css/mdb.min.css" rel="stylesheet">     
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> 
</head>
<body>
    <!-- Top Bar -->
    <nav class="top-bar">
        <a href="index.php" class="redirect">Back</a>
        <a href="logout.php" class="user-profile">Logout</a>
    </nav>

    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <ul>
                <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="admin_category.php"><i class="fas fa-clipboard-list"></i> Categories</a></li>
                <li><a href="admin_post.php"><i class="fas fa-newspaper"></i> Posts</a></li>
                <li><a href="admin_comment.php"><i class="fas fa-comments"></i> Comments</a></li>
                <li><a href="admin_user.php"><i class="fas fa-users"></i> Users</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <section class="stats">
                <div class="card"><a href="admin_category.php">
                    <div class="card-header">Categories</div>
                    <div class="card-body"><?php echo $categoryCount; ?></div></a>
                </div>
                <div class="card"><a href="admin_user.php">
                    <div class="card-header">Users</div>
                    <div class="card-body"><?php echo $userCount + $adminCount; ?></div></a>
                </div>
                <div class="card"><a href="admin_post.php">
                    <div class="card-header">Posts</div>
                    <div class="card-body"><?php echo $postCount; ?></div></a>
                </div>
                <div class="card"><a href="admin_comment.php">
                    <div class="card-header">Comments</div>
                    <div class="card-body"><?php echo $commentsCount; ?></div></a>
                </div>
            </section>

            <div class="tables">
                <!-- Most Liked Posts -->
                <div class="table-container">
                    <h2>Most Liked Posts</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Likes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($mostLiked as $key => $post): ?>
                                <tr>
                                    <td><?php echo $key + 1; ?></td>
                                    <td><?php echo $post['title']; ?></td>
                                    <td><?php echo $post['like_count']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Most Commented Posts -->
                <div class="table-container">
                    <h2>Most Commented Posts</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($mostCommented as $key => $post): ?>
                                <tr>
                                    <td><?php echo $key + 1; ?></td>
                                    <td><?php echo $post['title']; ?></td>
                                    <td><?php echo $post['comment_count']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Last Comments -->
                <div class="table-container">
                    <h2>Latest Comments</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>User</th>
                                <th>Comment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($latestComments as $key => $comment): ?>
                                <tr>
                                    <td><?php echo $key + 1; ?></td>
                                    <td><?php echo $comment['username']; ?></td>
                                    <td><?php echo $comment['comment']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div> <!-- End of Main Content -->
    </div> <!-- End of Container -->

</body>
</html>