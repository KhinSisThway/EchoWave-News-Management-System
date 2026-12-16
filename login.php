<?php
session_start();
require_once 'config.php'; // Database connection file

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE email = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['permission'] = $user['permission']; // Store permission for admin check

        header('Location: index.php');
        exit();
    } else {
        $error_message = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="all.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="login-page">

    <!-- Video Background -->
    <div class="video-background">
  <video autoplay loop muted>
    <source src="login.mp4" type="video/mp4">
  </video>
</div>

        <form method="POST" action="login.php" class="loginform">
            <h2 style="color: white;">Login</h2>

            <?php if (isset($error_message)): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>

            <div class="input-container">
                <i class="fa fa-envelope"></i>
                <input type="email" name="email" required placeholder="Enter your email">
            </div>

            <div class="input-container">
                <input type="password" name="password" id="id_password" class="password-L" placeholder="Enter your password" required>
                <i class="fa fa-eye-slash" id="togglePassword"></i>
            </div>

            <button class="login" type="submit">Login</button> 
            <p class="form-footer">Don't have an account? <a href="register.php">Register here</a></p>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('id_password');

        togglePassword.addEventListener('click', function() {
            passwordInput.type = passwordInput.type === 'password' ? 'text' : 'password';
            this.classList.toggle("fa-eye");
            this.classList.toggle("fa-eye-slash");
        });
    });
    </script>

</body>
</html>
