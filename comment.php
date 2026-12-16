<?php
session_start();
require_once 'config.php'; // Include the database connection file

// Function to automatically censor bad words
function censorComment($comment): array|string {
    $badWords = ['Fuck', 'bullshit', 'Shit', 'Motherfucker']; // Expand this list
    return str_ireplace($badWords, '***', $comment);
}

// Ensure posts_id is set
$posts_id = isset($_GET['id']) ? $_GET['id'] : (isset($_POST['posts_id']) ? $_POST['posts_id'] : null);
if (!$posts_id) {
    die("Error: Post ID is missing.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];

        // If it's a comment delete request
        if (isset($_POST['delete_comment_id'])) {
            $comment_id = $_POST['delete_comment_id'];

            // Check if the comment belongs to the logged-in user
            $stmt = $pdo->prepare("SELECT user_id FROM comments WHERE id = ?");
            $stmt->execute([$comment_id]);
            $comment = $stmt->fetch();

            if ($comment && $comment['user_id'] == $user_id) {
                // Delete the comment
                $delete_stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
                $delete_stmt->execute([$comment_id]);

                // Redirect back to the post page after deletion
                header('Location: posts.php?id=' . $posts_id);
                exit;
            } else {
                echo "Error: You can only delete your own comments.";
            }
        }

        // If it's a new comment submission
        if (isset($_POST['comment'])) {
            $comment = htmlspecialchars($_POST['comment']);
            $comment = censorComment($comment); // Apply automatic censorship

            // Insert the censored comment directly into the database
            $stmt = $pdo->prepare("INSERT INTO comments (user_id, posts_id, comment, created_at) 
                                   VALUES (:user_id, :posts_id, :comment, NOW())");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':posts_id', $posts_id);
            $stmt->bindParam(':comment', $comment);

            if ($stmt->execute()) {
                header('Location: posts.php?id=' . $posts_id);
                exit;
            } else {
                echo "Error: Comment could not be posted.";
            }
        }
    }
}
?>

<section class="comments">
    <h3>Comments</h3>

    <div class="comment-list">
        <?php
        // Fetch comments for the current post
        $stmt = $pdo->prepare("SELECT comments.id, comments.comment, users.username, comments.user_id 
                               FROM comments 
                               JOIN users ON comments.user_id = users.id 
                               WHERE posts_id = ? 
                               ORDER BY comments.created_at DESC");
        $stmt->execute([$posts_id]);
        $comments = $stmt->fetchAll();

        foreach ($comments as $comment):
        ?>
            <div class="comment">
                <p><strong><?php echo htmlspecialchars($comment['username']); ?>:</strong> <?php echo htmlspecialchars($comment['comment']); ?></p>
                
                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $comment['user_id']): ?>
                    <form action="comment.php" method="POST" style="display:inline;">
                        <input type="hidden" name="delete_comment_id" value="<?php echo $comment['id']; ?>">
                        <input type="hidden" name="posts_id" value="<?php echo $posts_id; ?>">
                        <button type="submit" class="delete-btn">Delete</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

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
            let maxLength = 100; 

            if (commentBox.value.length >= maxLength) {
                commentBox.value = commentBox.value.substring(0, maxLength);
                warningMessage.style.display = "block";

                setTimeout(() => {
                    warningMessage.style.display = "none";
                }, 5000); // Hide after 5 seconds
            }
        }
    </script>

    <?php else: ?>
        <p>Please <a href="login.php">log in</a> to post a comment.</p>
    <?php endif; ?>
</section>
