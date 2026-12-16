<?php

session_start();
require_once 'config.php'; // Include the database connection file

class User{
    private $pdo;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
    }
        
    public function index()
    {
        $stmt = $this->pdo->prepare(query: "SELECT * FROM users ORDER By 'id' DESC");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $users;
    }

    public function permission($id)
{
    // Fetch user details
    $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (empty($user)) {
        $this->redirectBack();
    }

    // If promoting a user to admin, allow it directly
    if ($user['permission'] == 'user') {
        $stmt = $this->pdo->prepare("UPDATE users SET permission = 'admin' WHERE id = ?");
        $stmt->execute([$id]);
        $this->redirectBack();
    }

    // If trying to remove an admin, ask for a passcode
    if ($user['permission'] == 'admin') {
        if (isset($_POST['passcode'])) {
            $enteredPasscode = $_POST['passcode'];
            $correctPasscode = "1111"; // 🔒 Change this to your actual passcode

            if ($enteredPasscode === $correctPasscode) {
                $stmt = $this->pdo->prepare("UPDATE users SET permission = 'user' WHERE id = ?");
                $stmt->execute([$id]);
                $this->redirectBack();
            } else {
                echo "<script>alert('Incorrect passcode! Admin role not removed.'); window.location.href='admin_user.php';</script>";
                exit;
            }
        }
    }
}

    private function redirectBack () {
         header("Location: " . $_SERVER['HTTP_REFERER']);
         exit;
    }
}

$user = new User();
$users = $user->index();

// Handle role change
if (isset($_GET['permission'])) {
    $user->permission($_GET['permission']);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin User Management</title>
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
                <h1 class="h5"><i class="fas fa-users"></i> Users </h1>
        </div>

    <div class="table-responsive">
        <table class="table">
            <caption>List of users</caption>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Permission</th>
                    <th>Created at</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $key => $user) { ?>
                <tr>
                    <td><?= $key += 1 ?></td>
                    <td><?= $user['username'] ?></td>
                    <td><?= $user['email'] ?></td>
                    <td><?= ucfirst($user['permission']) ?></td>
                    <td><?= $user['created_at'] ?></td>
                    <td>
                        <?php if ($user['permission'] == 'user') { ?>   
                            <a role="button" class="btn btn-sm btn-success text-white action-btn" href="admin_user.php?permission=<?= $user['id'] ?>">Click to be Admin</a>
                        <?php } else { ?>
                            <!-- Remove Admin Role (with passcode) -->
                            <button class="btn btn-sm btn-warning text-white action-btn" onclick="showPasscodePrompt(<?= $user['id'] ?>)">Click not to be Admin</button>
                        <?php } ?>
                    </td>
                </tr>

                <?php } ?>
                </tbody>
            </table>
        </div>
                
    </div>
    </div>

    <script>
function showPasscodePrompt(userId) {
    var passcode = prompt("Enter passcode to remove admin role:");

    if (passcode !== null) {
        var form = document.createElement("form");
        form.method = "POST";
        form.action = "admin_user.php?permission=" + userId;

        var input = document.createElement("input");
        input.type = "hidden";
        input.name = "passcode";
        input.value = passcode;

        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

</body>
</html>