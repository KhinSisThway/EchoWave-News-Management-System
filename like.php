<?php
session_start();
require_once 'config.php'; // Database connection

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    die("You must be logged in to like/unlike articles.");
}

$user_id = $_SESSION['user_id'];
$posts_id = $_POST['posts_id']; // Article ID from the form

// Check if the user has already liked the article
$stmt = $pdo->prepare("SELECT * FROM likes WHERE user_id = :user_id AND posts_id = :posts_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':posts_id', $posts_id);
$stmt->execute();

$liked = $stmt->fetch(); // If user has liked, this will contain the row

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if ($liked) {
        // Unlike the article
        $stmt = $pdo->prepare("DELETE FROM likes WHERE user_id = :user_id AND posts_id = :posts_id");
        $stmt->execute(['user_id' => $user_id, 'posts_id' => $posts_id]);
    } else {
        // Like the article
        $stmt = $pdo->prepare("INSERT INTO likes (user_id, posts_id) VALUES (:user_id, :posts_id)");
        $stmt->execute(['user_id' => $user_id, 'posts_id' => $posts_id]);
    }

    // Get the updated total likes count
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_likes FROM likes WHERE posts_id = :posts_id");
    $stmt->execute(['posts_id' => $posts_id]);
    $result = $stmt->fetch();
    $total_likes = $result['total_likes'];

    echo json_encode(['liked' => !$liked, 'total_likes' => $total_likes]);
    exit;
}
?>
