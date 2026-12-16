<?php

session_start();
require_once 'config.php'; // Include the database connection file

class Comment {
    public function index() {
        global $pdo;
        $stmt = $pdo->prepare("SELECT comments.*, posts.title AS post_title, users.email AS email
                               FROM comments
                               LEFT JOIN posts ON comments.posts_id = posts.id
                               LEFT JOIN users ON comments.user_id = users.id
                               ORDER BY comments.id DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteComment($id) {
        global $pdo;
    
        // Fetch the comment owner before deleting
        $stmt = $pdo->prepare("SELECT user_id, posts_id FROM comments WHERE id = ?");
        $stmt->execute([$id]);
        $comment = $stmt->fetch();
    
        if ($comment) {
            $commentOwner = $comment['user_id'];
            $postId = $comment['posts_id'];
    
            // Delete the comment
            $deleteStmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
            $deleteStmt->execute([$id]);
    
            // Set session notification for the comment owner
            $_SESSION['comment_deleted_post_id'] = $postId;
            $_SESSION['comment_deleted_user_id'] = $commentOwner;
        }
    
        header("Location: admin_comment.php");
        exit;
    }    
}

$commentObj = new Comment();
$comments = $commentObj->index();

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $commentObj->deleteComment($_GET['id']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Comments Management</title>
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
            <div class="header">
                <h1 class="h5"><i class="fas fa-comments"></i> Comments</h1>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <caption>List of comments</caption>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>User Email</th>
                            <th>Post Title</th>
                            <th>Comment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comments as $key => $comment) { ?>
                        <tr>
                            <td><?= $key + 1 ?></td>
                            <td><?= htmlspecialchars($comment['email']) ?></td>
                            <td><?= htmlspecialchars($comment['post_title']) ?></td>
                            <td><?= htmlspecialchars($comment['comment']) ?></td>
                            <td>
                                <a role="button" class="btn btn-sm btn-danger text-white action-btn" 
                                    href="admin_comment.php?action=delete&id=<?= $comment['id'] ?>"  onclick="return confirm('Are you sure?')">
                                    Delete
                                </a>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
