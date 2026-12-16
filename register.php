<?php
session_start();
require_once 'config.php'; // Database connection file

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $hashed_password = password_hash($password, PASSWORD_DEFAULT); // Hash password

    // Check if username or email already exists
    $check_user_query = "SELECT * FROM users WHERE email = ? OR username = ?";
    $stmt = $pdo->prepare($check_user_query);
    $stmt->execute([$email, $username]);

    if ($stmt->rowCount() > 0) {
        $error_message = "Username or email already taken.";
    } else {
        // Insert new user
        $insert_query = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($insert_query);
        $stmt->execute([$username, $email, $hashed_password]);

        $_SESSION['success_message'] = "Registration successful! You can now log in.";
        header('Location: login.php'); // Redirect to login page
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="all.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <title>Register</title>
</head>
<body class="login-page">

<div class="video-background">
    <video autoplay loop muted>
        <source src="register.mp4" type="video/mp4">
        
    </video>
</div>

    <?php if (isset($error_message)): ?>
        <p style="color: red;"><?php echo $error_message; ?></p>
    <?php endif; ?>

    <form method="POST" action="register.php" class="loginform">
    <h2 style="color: white;">Register</h2>
        <!-- Username Input -->
    <div class="input-container">
      <input type="text" placeholder="Username" id="username" name="username">
      <i class="fa fa-user"></i> <!-- Icon for username -->
    </div>
    
    <!-- Email Input -->
    <div class="input-container">
      <input type="email" placeholder="Email" id="email" name="email">
      <i class="fa fa-envelope"></i> <!-- Icon for email -->
    </div>
    
    <!-- Password Input -->
    <div class="input-container">
        <input type="password" name="password" class="password-L" id="id_password" placeholder="Enter your password" required>
        <i class="fa fa-eye-slash" id="togglePassword"></i>
    </div>

    
    <!-- Register Button -->
    <button class="login" type="submit">Register</button>
    
    <!-- Footer -->
    <p class="form-footer">Already have an account? <a href="login.php">Login</a></p>
    </form>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('id_password');

        togglePassword.addEventListener('click', function() {
            const type = passwordInput.type === 'password' ? 'text' : 'password';
            passwordInput.type = type;

            // Toggle eye icon
            if (this.classList.contains("fa-eye-slash")) {
                this.classList.remove("fa-eye-slash");
                this.classList.add("fa-eye");
            } else {
                this.classList.remove("fa-eye");
                this.classList.add("fa-eye-slash");
            }
        });
    });
</script>
</body>
</html>
