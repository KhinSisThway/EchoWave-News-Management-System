<?php
session_start();
require_once 'config.php'; // Include the database connection file

function redirect($url) {
    header("Location: $url");
    exit;
}

// Fetch all categories
function allCategories($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM categories ORDER BY id ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Insert a new category
function insertCategory($pdo, $name, $image) {
    $stmt = $pdo->prepare("INSERT INTO categories (name, image) VALUES (:name, :image)");
    $stmt->execute([':name' => $name, ':image' => $image]);
    redirect("admin_category.php");
}

// Get a single category by ID
function getCategory($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Update a category
function updateCategory($pdo, $id, $name, $image) {
    $sql = "UPDATE categories SET name = :name";
    $params = [':name' => $name, ':id' => $id];

    if ($image) {
        $sql .= ", image = :image";
        $params[':image'] = $image;
    }

    $sql .= " WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    redirect("admin_category.php");
}

// Delete a category
function deleteCategory($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = :id");
    $stmt->execute([':id' => $id]);
    redirect("admin_category.php");
}

// Handle form submissions
$action = $_GET['action'] ?? null;
$id = $_GET['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';

    // Process image upload (only store the file name)
    $imageName = null;
    if (!empty($_FILES['image']['name'])) {
        $imageName = basename($_FILES['image']['name']); // Extract only file name
    }

    if ($action === 'store') {
        insertCategory($pdo, $name, $imageName);
    } elseif ($action === 'update' && $id) {
        updateCategory($pdo, $id, $name, $imageName);
    }
} elseif ($action === 'delete' && $id) {
    deleteCategory($pdo, $id);
}

// Fetch categories for display
$categories = allCategories($pdo);
$editCategory = ($action === 'edit' && $id) ? getCategory($pdo, $id) : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Categories Management</title>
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
                <h1 class="h5"><i class="fas fa-clipboard-list"></i> Categories</h1>
                <button type="button" class="btn btn-sm btn-success" onclick="openPopup('createCategoryPopup')">Create</button>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <caption>List of categories</caption>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Settings</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $key => $category) { ?>
                        <tr>
                            <td><?= $key + 1 ?></td>
                            <td><?= $category['name'] ?></td>
                            <td>
                                <button class="btn btn-sm btn-info edit-btn action-btn" data-id="<?= $category['id'] ?>" data-name="<?= $category['name'] ?>">Update</button>
                                <a role="button" href="?action=delete&id=<?= $category['id'] ?>" class="btn btn-sm btn-danger action-btn" onclick="return confirm('Are you sure?')">Delete</a>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

           <!-- Create Category Pop-up -->
           <div class="modal-overlay" id="createCategoryPopup">
                <div class="category-modal-box">
                    <button class="close-btn" onclick="closePopup('createCategoryPopup')">&times;</button>
                    <h5>Create Category</h5>
                    <form method="POST" action="?action=store" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="category-name" class="form-label">Title</label>
                            <input type="text" class="form-control" id="category-name" name="name" placeholder="Enter name...">
                        </div>
                        <div class="mb-3">
                            <label for="category-image" class="form-label">Image</label>
                            <input type="file" class="form-control" id="category-image" name="image">
                        </div>
                        <button type="submit" class="btn btn-primary">Store</button>
                    </form>
                </div>
            </div>

            <!-- Edit Category Modal -->
            <div class="modal-overlay" id="editCategoryPopup">
                <div class="category-modal-box">
                    <button class="close-btn" onclick="closePopup('editCategoryPopup')">&times;</button>
                    <h5>Edit Category</h5>
                    <form method="POST" id="editCategoryForm" enctype="multipart/form-data">
                        <input type="hidden" name="id" id="edit-category-id">
                        <div class="mb-3">
                            <label for="edit-category-name" class="form-label">Title</label>
                            <input type="text" class="form-control" id="edit-category-name" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit-category-image" class="form-label">Image</label>
                            <input type="file" class="form-control" id="edit-category-image" name="image">
                        </div>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </form>
                </div>
            </div>


        </div> <!-- End of Main Content -->
    </div> <!-- End of Container -->

    <script>
    function openPopup(popupId) {
        document.getElementById(popupId).style.display = "flex";
    }

    function closePopup(popupId) {
        document.getElementById(popupId).style.display = "none";
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.edit-btn').forEach(button => {
            button.addEventListener('click', function () {
                document.getElementById('edit-category-id').value = this.dataset.id;
                document.getElementById('edit-category-name').value = this.dataset.name;
                document.getElementById('editCategoryForm').action = "?action=update&id=" + this.dataset.id;
                openPopup('editCategoryPopup');
            });
        });
    });
</script>


</body>
</html>