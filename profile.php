<?php
session_start();
require_once 'config.php'; // Ensure this contains database connection

// Check if the user is logged in
$is_logged_in = isset($_SESSION['user_id']);

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch existing user data
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    echo "User not found.";
    exit();
}

// Set default profile image
$profile_image = !empty($user['profile_image']) ? 'photos/' . $user['profile_image'] : 'photos/default-profile.png';


// Handle profile reset (to default image)
if (isset($_POST['reset_profile_image'])) {
    // Set profile image back to the default
    $profile_image = 'default-profile.png';  // Set it to the default image

    // Update the database to reset the profile image
    $update_query = "UPDATE users SET profile_image = ? WHERE id = ?";
    $stmt = $pdo->prepare($update_query);
    $stmt->execute([$profile_image, $user_id]);

    // Update session data
    $_SESSION['profile_image'] = $profile_image;  // Ensure session is updated

    // Set a success message for feedback
    $success_message = "Profile image has been reset to default.";

    // After the reset, set the profile image to default for HTML
    $user['profile_image'] = 'default-profile.png';  // Ensure HTML reflects the change
} else {
    // Only handle form data when the form is submitted
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Get the new form data
        $new_username = $_POST['username'];
        $new_email = $_POST['email'];
        $new_password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : $user['password'];

        // Check if the new email already exists in the database (but not for the current user)
        $email_check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = $pdo->prepare($email_check_query);
        $stmt->execute([$new_email, $user_id]);
        $existing_email = $stmt->fetch();

        if ($existing_email) {
            $error_message = "The email address is already taken by another account.";
        } else {
            // Handle image upload
            // Handle profile image upload
            if (!empty($_FILES["profile_image"]["name"])) {
                $target_dir = __DIR__ . "/photos/"; // Corrected path using __DIR__
                $imageFileType = strtolower(pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION));
                $new_filename = "profile_" . $user_id . "." . $imageFileType;
                $target_file = $target_dir . $new_filename;

                // Ensure the directory exists and is writable
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true); // Create directory if missing
                }

                // Check if folder is writable
                if (!is_writable($target_dir)) {
                    die("Error: The 'photos/' directory is not writable. Please check folder permissions.");
                }

                // Validate image file
                if ($_FILES["profile_image"]["size"] > 2000000) {
                    $error_message = "File is too large.";
                } elseif (!in_array($imageFileType, ["jpg", "jpeg", "png"])) {
                    $error_message = "Only JPG, JPEG, and PNG files are allowed.";
                } else {
                    // Try to move the uploaded file
                    if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                        // Update the profile image path in the database
                        $profile_image = $new_filename; // Store only the filename in the database
                        $update_query = "UPDATE users SET username = ?, email = ?, password = ?, profile_image = ? WHERE id = ?";
                        $stmt = $pdo->prepare($update_query);
                        $stmt->execute([$new_username, $new_email, $new_password, $profile_image, $user_id]);

                        // Update the session with the new profile image path
                        $_SESSION['profile_image'] = $profile_image; // Update session with new image path

                        $_SESSION['username'] = $new_username;
                        $_SESSION['email'] = $new_email;
                        $success_message = "Profile updated successfully!";
                    } else {
                        $error_message = "Error uploading the file. Check folder permissions.";
                    }
                }
            }

            // Update user info without changing image
            $update_query = "UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?";
            $stmt = $pdo->prepare($update_query);
            $stmt->execute([$new_username, $new_email, $new_password, $user_id]);

            $_SESSION['username'] = $new_username;
            $_SESSION['email'] = $new_email;
            $success_message = "Profile updated successfully!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="all.css">
    <!-- Font Awesome for Camera Icon -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>

<body style="margin-top: 70px" class="profile-body">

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

    <div class="profile-container">
        <!-- Profile Image Section -->
        <div class="profile-image-section">
            <div class="profile-image-container">
                <!-- Default Profile Image (Always Visible) -->
                <img id="defaultLogo" class="default-logo" src="photos/default-profile.png" alt="Default Profile">

                <!-- Profile Image Preview with Cache Busting -->
                <img id="profilePreview"
                    src="<?php echo !empty($user['profile_image']) ? 'photos/' . $user['profile_image'] . '?' . time() : 'photos/default-profile.png'; ?>"
                    alt="Profile Picture" class="profile-image">


                <!-- Camera Button for Upload -->
                <div id="cameraButtonBox">
                    <i class="fas fa-camera"></i>
                </div>

                <!-- Button to Reset Profile Image -->
                <?php if (!empty($user['profile_image']) && $user['profile_image'] != 'default-profile.png'): ?>
                    <form method="POST" action="profile.php" id="resetProfileForm" class="reset-profile-form">
                        <button type="submit" name="reset_profile_image" class="reset-profile-btn">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>


        <!-- Success/Error Message Section -->
        <div class="message-section">
            <?php if (isset($success_message)): ?>
                <p class="message success"><?php echo $success_message; ?></p>
            <?php elseif (isset($error_message)): ?>
                <p class="message error"><?php echo $error_message; ?></p>
            <?php endif; ?>
        </div>


        <!-- Profile Update Form -->
        <form method="POST" action="profile.php" enctype="multipart/form-data" class="profile-form">
            <input type="file" name="profile_image" id="profileInput" accept="image/*" hidden>
            <!-- Username Input -->
            <label><i class="fas fa-user"></i> Username</label>
            <input type="text" name="username" value="<?php echo isset($user['username']) ? htmlspecialchars($user['username']) : ''; ?>"
                required>

            <!-- Email Input -->
            <label><i class="fas fa-envelope"></i> Email</label>
            <input type="email" name="email" value="<?php echo isset($user['email']) ? htmlspecialchars($user['email']) : ''; ?>"
                required>

            <!-- Password Input with Toggle Visibility -->
            <label><i class="fa fa-lock pw-icon"></i> Password</label>
            <div style="position: relative;">
                <input type="password" name="password" class="password-L" id="id_password" placeholder="New Password (leave blank to keep current)">
                <i class="fa fa-eye-slash" id="togglePassword"></i>
            </div>

            <div class="button-container">
                <button type="submit" class="update-profile-btn">Update Profile</button>
                <a href="logout.php" class="logout-link">Logout</a>
            </div>
        </form>


        <!-- Go Back to Homepage Link -->
        <a href="index.php" class="back-home">
            <i class="fas fa-arrow-left"></i> Go Back to Homepage
        </a>

    </div>

    <script>
        document.getElementById("cameraButtonBox").addEventListener("click", function() {
            document.getElementById("profileInput").click(); // Trigger file selection
        });

        document.getElementById("profileInput").addEventListener("change", function(event) {
            let reader = new FileReader();
            reader.onload = function() {
                let preview = document.getElementById("profilePreview");
                let defaultLogo = document.getElementById("defaultLogo");

                preview.src = reader.result; // Update the preview image with the new selected image
                preview.style.display = "block"; // Show uploaded profile image
                defaultLogo.style.display = "none"; // Hide default logo
            };

            if (event.target.files.length > 0) {
                reader.readAsDataURL(event.target.files[0]); // Load the new image
            }
        });


        // Ensure the correct image is displayed on page load
        window.onload = function() {
            let profilePreview = document.getElementById("profilePreview");
            let defaultLogo = document.getElementById("defaultLogo");

            // Ensure the correct image is displayed on page load based on the user data
            if (profilePreview.src.includes("default-profile.png")) {
                profilePreview.style.display = "none"; // Hide profile image if default
                defaultLogo.style.display = "block"; // Show default image
            } else {
                profilePreview.style.display = "block"; // Show profile image
                defaultLogo.style.display = "none"; // Hide default image
            }
        };


        // Listen for reset profile image
        document.getElementById("resetProfileForm").addEventListener("submit", function() {
            let profilePreview = document.getElementById("profilePreview");
            let defaultLogo = document.getElementById("defaultLogo");

            profilePreview.src = 'photos/default-profile.png'; // Set to default image
            profilePreview.style.display = "none"; // Hide profile image
            defaultLogo.style.display = "block"; // Show default image
        });


        document.getElementById("togglePassword").addEventListener("click", function() {
            let passwordInput = document.getElementById("id_password");
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                this.classList.remove("fa-eye-slash");
                this.classList.add("fa-eye");
            } else {
                passwordInput.type = "password";
                this.classList.remove("fa-eye");
                this.classList.add("fa-eye-slash");
            }
        });
    </script>
    <script src="all.js"></script>
</body>

</html>