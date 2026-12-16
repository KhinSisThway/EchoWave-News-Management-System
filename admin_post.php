<?php

session_start();
require_once 'config.php'; // Include the database connection file

// Set the timezone to Yangon, Myanmar
date_default_timezone_set('Asia/Yangon');

class Post
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAllPosts()
    {
        $query = $this->pdo->query("SELECT posts.*, users.username 
                        FROM posts 
                        JOIN users ON posts.user_id = users.id ORDER BY published_at DESC");
        return $query ? $query->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function getCategories()
    {
        $query = $this->pdo->query("SELECT * FROM categories");
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function store($request)
    {
        try {
            if (empty($request['categories_id']) || empty($request['title']) || empty($request['summary'])) {
                echo "All fields are required!";
                return;
            }

            if (strtotime($request['published_at']) <= time()) {
                echo "You can only set a future publish date!";
                return;
            }
            $request['published_at'] = date("Y-m-d H:i:s", strtotime($request['published_at']));

            $admin = $_SESSION['user_id'] ?? 1; // Fallback if no session

            // Get current timestamp for created_at
            $createdAt = date("Y-m-d H:i:s");

            // Process main image upload
            $mainImagePath = $this->saveMainImage();
            if (!$mainImagePath) {
                echo "Main image upload failed or not provided!";
                return;
            }

            $sql = "INSERT INTO posts (title, summary, body, user_id, published_at, created_at, selected, breaking_news, image) 
                VALUES (:title, :summary, :body, :user_id, :published_at, :created_at, :selected, :breaking_news, :image)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':title'         => $request['title'],
                ':summary'       => $request['summary'],
                ':body'          => $request['body'],
                ':user_id'       => $admin,
                ':published_at'  => $request['published_at'],
                ':created_at'    => $createdAt, // Store the current time
                ':selected'      => $request['selected'] ?? 1,
                ':breaking_news' => $request['breaking_news'] ?? 1,
                ':image'         => $mainImagePath
            ]);
            $postId = $this->pdo->lastInsertId();

            // Insert categories
            foreach ($request['categories_id'] as $categoryId) {
                $stmt = $this->pdo->prepare("INSERT INTO post_categories (posts_id, categories_id) VALUES (:posts_id, :categories_id)");
                $stmt->execute([':posts_id' => $postId, ':categories_id' => $categoryId]);
            }

            // Process additional images (from file input named "images")
            $imageBodies = $_POST['image_body'] ?? [];
            $this->saveAdditionalImages($postId, $imageBodies);

            $this->redirect('admin_post.php');
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage();
        }
    }


    public function update($request, $id)
    {
        try {
            if (empty($request['title']) || empty($request['summary'])) {
                echo "All fields are required!";
                return;
            }

            // Get the current publish date from the database
            $stmt = $this->pdo->prepare("SELECT published_at FROM posts WHERE id = ?");
            $stmt->execute([$id]);
            $currentPublishDate = $stmt->fetchColumn();

            // If the post is already published, do not allow changing the publish date
            if (!empty($currentPublishDate) && strtotime($currentPublishDate) < time()) {
                // Keep the existing published date
                $published_at = $currentPublishDate;
            } else {
                // Ensure new publish date is in the future
                if (strtotime($request['published_at']) <= time()) {
                    echo "Publish date must be in the future!";
                    return;
                }
                $published_at = date("Y-m-d H:i:s", strtotime($request['published_at']));
            }

            // If a new main image is uploaded, process it and update the image column.
            if (!empty($_FILES['main_image']['name'])) {
                $mainImagePath = $this->saveMainImage();
                $sql = "UPDATE posts SET title = :title, summary = :summary, body = :body, published_at = :published_at, image = :image WHERE id = :id";
                $params = [
                    ':title'         => $request['title'],
                    ':summary'       => $request['summary'],
                    ':body'          => $request['body'],
                    ':published_at'  => $published_at,
                    ':image'         => $mainImagePath,
                    ':id'            => $id
                ];
            } else {
                $sql = "UPDATE posts SET title = :title, summary = :summary, body = :body, published_at = :published_at WHERE id = :id";
                $params = [
                    ':title'         => $request['title'],
                    ':summary'       => $request['summary'],
                    ':body'          => $request['body'],
                    ':published_at'  => $published_at,
                    ':id'            => $id
                ];
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            // Update categories: Remove old ones and insert new ones.
            $stmt = $this->pdo->prepare("DELETE FROM post_categories WHERE posts_id = ?");
            $stmt->execute([$id]);
            foreach ($request['categories_id'] as $categoryId) {
                $stmt = $this->pdo->prepare("INSERT INTO post_categories (posts_id, categories_id) VALUES (?, ?)");
                $stmt->execute([$id, $categoryId]);
            }

            // Process additional images (if any new files are provided)
            $imageBodies = $_POST['image_body'] ?? [];
            $this->saveAdditionalImages($id, $imageBodies);

            $this->redirect('admin_post.php');
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage();
        }
    }


    public function delete($id)
    {
        try {
            // Remove additional images from the server
            $stmt = $this->pdo->prepare("SELECT image FROM post_images WHERE posts_id = ?");
            $stmt->execute([$id]);
            $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($images as $img) {
                if (file_exists($img['image'])) {
                    unlink($img['image']);
                }
            }
            // Optionally, remove the main image if needed (assuming the posts table column is 'image')
            $stmt = $this->pdo->prepare("SELECT image FROM posts WHERE id = ?");
            $stmt->execute([$id]);
            $postImage = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($postImage && file_exists($postImage['image'])) {
                unlink($postImage['image']);
            }

            // Delete records from related tables
            $this->pdo->prepare("DELETE FROM post_categories WHERE posts_id = ?")->execute([$id]);
            $this->pdo->prepare("DELETE FROM post_images WHERE posts_id = ?")->execute([$id]);
            $this->pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$id]);

            $this->redirectBack();
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage();
        }
    }

    private function saveMainImage()
    {
        if (!empty($_FILES['main_image']['name'])) {
            // Extract only the file name without storing it
            return basename($_FILES['main_image']['name']);
        }
        return null;
    }


    // Save additional images from the "images" file input into the post_images table.
    private function saveAdditionalImages($postId, $imageBodies)
    {
        if (!empty($_FILES['images']['name'][0])) {
            foreach ($_FILES['images']['name'] as $key => $imageName) {
                if (empty($imageName)) {
                    continue;
                }

                // Extract only the file name without storing it
                $imageNameOnly = basename($imageName);

                // Use the corresponding description from the imageBodies array.
                $desc = isset($imageBodies[$key]) ? $imageBodies[$key] : "";

                // Save only the image name in the database
                $stmt = $this->pdo->prepare("INSERT INTO post_images (posts_id, image, body) VALUES (?, ?, ?)");
                $stmt->execute([$postId, $imageNameOnly, $desc]);
            }
        }
    }


    private function toggleStatus($id, $column)
    {
        $stmt = $this->pdo->prepare("UPDATE posts SET $column = CASE WHEN $column = 1 THEN 2 ELSE 1 END WHERE id = ?");
        $stmt->execute([$id]);
        $this->redirectBack();
    }

    public function toggleBreakingNews($id)
    {
        $this->toggleStatus($id, 'breaking_news');
    }

    public function toggleSelected($id)
    {
        $this->toggleStatus($id, 'selected');
    }

    private function redirect($path)
    {
        header("Location: $path");
        exit;
    }

    private function redirectBack()
    {
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit;
    }
}

// Instantiate and handle requests
$post = new Post($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_button'])) {
        $post->store($_POST);
    } elseif (isset($_POST['update_button'])) {
        $post->update($_POST, $_POST['id']);
    }
}

// Handle GET requests
if (isset($_GET['action'], $_GET['id'])) {
    switch ($_GET['action']) {
        case 'delete':
            $post->delete($_GET['id']);
            break;
        case 'breakingNews':
            $post->toggleBreakingNews($_GET['id']);
            break;
        case 'selected':
            $post->toggleSelected($_GET['id']);
            break;
    }
}

$posts = $post->getAllPosts();
$categories = $post->getCategories();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Admin Post Management</title>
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
                <h1 class="h5"><i class="fas fa-newspaper"></i> Posts </h1>
                <button type="button" class="btn btn-sm btn-success" onclick="openPopup('createPostPopup')">Create</button>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <caption>List of posts</caption>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Published Date</th>
                            <th>Title</th>
                            <th>Summary</th>
                            <th>View</th>
                            <th>Likes</th>
                            <th>Status</th>
                            <th>Admin ID</th>
                            <th>Categories</th>
                            <th>Image</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php foreach ($posts as $key => $post) { ?>

                            <tr>
                                <td><?= $key + 1 ?></td>
                                <td><?= $post['published_at'] ?></td>
                                <td><?= $post['title'] ?></td>
                                <td><?= $post['summary'] ?></td>
                                <td><?= $post['view'] ?></td>
                                <td>
                                    <?php
                                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE posts_id = ?");
                                    $stmt->execute([$post['id']]);
                                    echo $stmt->fetchColumn();
                                    ?>
                                </td>
                                <td>
                                    <?php if ($post['breaking_news'] == 2) { ?>
                                        <span class="badge badge-success">#breaking_news</span>
                                    <?php }
                                    if ($post['selected'] == 2) { ?>
                                        <span class="badge badge-dark">#editor_selected</span>
                                    <?php } ?>
                                </td>
                                <td>
                                    <?= $post['username'] ?>
                                </td>
                                <td>
                                    <!-- Categories for each post -->
                                    <?php
                                    $stmt_post_categories = $pdo->prepare("SELECT c.name, c.id FROM categories c
                                    JOIN post_categories pc ON c.id = pc.categories_id
                                    WHERE pc.posts_id = ?");
                                    $stmt_post_categories->execute([$post['id']]);
                                    $post_categories = $stmt_post_categories->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($post_categories as $category): ?>
                                        <a href="categories.php?categories_id=<?= $category['id'] ?>" class="category-badge">
                                            <?= htmlspecialchars($category['name']) ?></br>
                                        </a>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <img style="width: 80px;" src="image/<?= $post['image'] ?>" alt="">
                                </td>
                                <td style="width: 25rem;">
                                    <a role="button" class="btn btn-sm btn-warning btn-info text-dark action-btn" href="admin_post.php?action=breakingNews&id=<?= $post['id'] ?>">
                                        <?php if ($post['breaking_news'] == 2) { ?>
                                            remove breaking news
                                        <?php } else { ?>
                                            add breaking news
                                        <?php } ?>
                                    </a>
                                    <a role="button" class="btn btn-sm btn-warning btn-warning text-dark action-btn" href="admin_post.php?action=selected&id=<?= $post['id'] ?>">
                                        <?php if ($post['selected'] == 2) { ?>
                                            remove selcted
                                        <?php } else { ?>
                                            add selected
                                        <?php } ?>
                                    </a>
                                    <hr class="my-1" />
                                    <?php
                                    // Get the categories for this post (as an array of IDs)
                                    $stmt_post_categories = $pdo->prepare("SELECT categories_id zCX FROM post_categories WHERE posts_id = ?");
                                    $stmt_post_categories->execute([$post['id']]);
                                    $postCategoryIds = $stmt_post_categories->fetchAll(PDO::FETCH_COLUMN);

                                    // Get additional images (each with image path and description)
                                    $stmt_post_additional = $pdo->prepare("SELECT image, body FROM post_images WHERE posts_id = ?");
                                    $stmt_post_additional->execute([$post['id']]);
                                    $postAdditionalImages = $stmt_post_additional->fetchAll(PDO::FETCH_ASSOC);
                                    ?>
                                    <button class="btn btn-sm btn-info edit-btn action-btn"
                                        data-id="<?= $post['id'] ?>"
                                        data-title="<?= htmlspecialchars($post['title']) ?>"
                                        data-summary="<?= htmlspecialchars($post['summary']) ?>"
                                        data-body="<?= htmlspecialchars($post['body']) ?>"
                                        data-username="<?= $post['username'] ?>"
                                        data-selected="<?= $post['selected'] ?>"
                                        data-breaking_news="<?= $post['breaking_news'] ?>"
                                        data-published_at="<?= date('Y-m-d\TH:i', strtotime($post['published_at'])) ?>"
                                        data-categories='<?= htmlspecialchars(json_encode($postCategoryIds)) ?>'
                                        data-main_image="<?= htmlspecialchars($post['image']) ?>"
                                        data-additional='<?= htmlspecialchars(json_encode($postAdditionalImages)) ?>'>Update</button>
                                    <a role="button" class="btn btn-sm btn-danger text-white action-btn" href="admin_post.php?action=delete&id=<?= $post['id'] ?>" onclick="return confirm('Are you sure?')">delete</a>
                                </td>
                            </tr>

                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <!-- Create Post Modal -->
            <div class="modal-overlay" id="createPostPopup">
                <div class="modal-box">
                    <button class="close-btn" onclick="closePopup('createPostPopup')">&times;</button>
                    <h5>Create Post</h5>
                    <form action="?action=store" method="POST" enctype="multipart/form-data">
                        <label>Title:</label>
                        <input type="text" name="title" class="form-control" required>

                        <label>Summary:</label>
                        <textarea name="summary" class="form-control" required></textarea>

                        <label>Body:</label>
                        <textarea name="body" class="form-control" required></textarea>

                        <label>Main Image:</label>
                        <input type="file" name="main_image" class="form-control" required>

                        <label>Selected:</label>
                        <select name="selected" class="form-control">
                            <option value="1">Not Selected</option>
                            <option value="2">Selected</option>
                        </select>

                        <label>Breaking News:</label>
                        <select name="breaking_news" class="form-control">
                            <option value="1">Not Breaking</option>
                            <option value="2">Breaking News</option>
                        </select>

                        <label>Published Date:</label>
                        <input type="datetime-local" name="published_at" class="form-control" required id="createPublishedAt">
                        <script>
                            // Set the minimum date and time for the create post datetime field to be current date and time
                            document.getElementById('createPublishedAt').setAttribute('min', new Date().toISOString().slice(0, 16));
                        </script>

                        <label>Categories:</label>
                        <select name="categories_id[]" class="form-control" multiple required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>"><?= $category['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-muted"><small>Hold Ctrl (Windows) or Cmd (Mac) to select multiple categories.</small></p>

                        <!-- Additional Images Section -->
                        <div id="additionalImagesContainer">
                            <h6>Additional Images</h6>
                            <div class="additional-image">
                                <label>Additional Image:</label>
                                <input type="file" name="images[]" class="form-control">
                                <label>Image Description:</label>
                                <textarea name="image_body[]" class="form-control"></textarea>
                            </div>
                        </div>
                        <button type="button" onclick="addAdditionalImage()" class="btn btn-secondary btn-sm mt-2">
                            Add More Images
                        </button>

                        <button type="submit" name="create_button" class="btn btn-primary mt-2">Create Post</button>
                    </form>
                </div>
            </div>


            <!-- Edit Post Modal -->
            <div class="modal-overlay" id="editPostPopup">
                <div class="modal-box">
                    <button class="close-btn" onclick="closePopup('editPostPopup')">&times;</button>
                    <h5>Edit Post</h5>
                    <form action="?action=update" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="id" id="editPostId">

                        <label>Title:</label>
                        <input type="text" name="title" id="editPostTitle" class="form-control" required>

                        <label>Summary:</label>
                        <textarea name="summary" id="editPostSummary" class="form-control" required></textarea>

                        <label>Body:</label>
                        <textarea name="body" id="editPostBody" class="form-control" required></textarea>

                        <label>Admin:</label>
                        <input type="text" name="username" id="editPostAdmin" class="form-control" readonly>

                        <label>Main Image:</label>
                        <input type="file" name="main_image" class="form-control">
                        <!-- Optionally display current main image -->
                        <div id="currentMainImage"></div>

                        <label>Selected:</label>
                        <select name="selected" id="editPostSelected" class="form-control">
                            <option value="1">Not Selected</option>
                            <option value="2">Selected</option>
                        </select>

                        <label>Breaking News:</label>
                        <select name="breaking_news" id="editPostBreakingNews" class="form-control">
                            <option value="1">Not Breaking</option>
                            <option value="2">Breaking News</option>
                        </select>

                        <label>Published Date:</label>
                        <input type="datetime-local" name="published_at" id="editPostPublishedAt" class="form-control" required>
                        <script>
                            // Set the minimum date and time for the edit post datetime field
                            document.addEventListener('DOMContentLoaded', function() {
                                const postPublishedAt = document.getElementById('editPostPublishedAt');
                                const postPublishedTime = '<?php echo $today['published_at']; ?>'; // Get the published date from PHP

                                // Get the current date and time in the format required for datetime-local
                                const currentDateTime = new Date().toISOString().slice(0, 16);

                                if (postPublishedTime) {
                                    // If the post has already been published, set it as readonly (cannot edit)
                                    postPublishedAt.setAttribute('readonly', true);
                                } else {
                                    // If not published, allow editing but restrict past dates
                                    postPublishedAt.setAttribute('min', currentDateTime);
                                }
                            });
                        </script>




                        <label>Categories:</label>
                        <select name="categories_id[]" id="editPostCategories" class="form-control" multiple required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>"><?= $category['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-muted"><small>Hold Ctrl (Windows) or Cmd (Mac) to select multiple categories.</small></p>

                        <!-- Additional Images Section -->
                        <div id="editAdditionalImagesContainer">
                            <h6>Additional Images</h6>
                            <!-- This container will be filled dynamically via JS with existing additional images -->
                        </div>
                        <button type="button" onclick="addEditAdditionalImage()" class="btn btn-secondary btn-sm mt-2">
                            Add More Images
                        </button>

                        <button type="submit" name="update_button" class="btn btn-success mt-2">Update Post</button>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <script>
        // Function to open a popup by id
        function openPopup(popupId) {
            document.getElementById(popupId).style.display = "block";
        }

        // Function to close a popup by id
        function closePopup(popupId) {
            document.getElementById(popupId).style.display = "none";
        }

        // Add an additional image field to the create form
        function addAdditionalImage() {
            var container = document.getElementById("additionalImagesContainer");
            var div = document.createElement("div");
            div.className = "additional-image";
            div.innerHTML = '<label>Additional Image:</label>' +
                '<input type="file" name="images[]" class="form-control">' +
                '<label>Image Description:</label>' +
                '<textarea name="image_body[]" class="form-control"></textarea>';
            container.appendChild(div);
        }

        // Add an additional image field to the edit form
        function addEditAdditionalImage() {
            var container = document.getElementById("editAdditionalImagesContainer");
            var div = document.createElement("div");
            div.className = "additional-image";
            div.innerHTML = '<label>Additional Image:</label>' +
                '<input type="file" name="images[]" class="form-control">' +
                '<label>Image Description:</label>' +
                '<textarea name="image_body[]" class="form-control"></textarea>';
            container.appendChild(div);
        }

        // When clicking an edit button, populate the edit modal with the post data.
        document.querySelectorAll(".edit-btn").forEach(button => {
            button.addEventListener("click", function() {
                document.getElementById("editPostId").value = this.getAttribute("data-id");
                document.getElementById("editPostTitle").value = this.getAttribute("data-title");
                document.getElementById("editPostSummary").value = this.getAttribute("data-summary");
                document.getElementById("editPostBody").value = this.getAttribute("data-body");
                document.getElementById("editPostAdmin").value = this.getAttribute("data-username");
                document.getElementById("editPostSelected").value = this.getAttribute("data-selected");
                document.getElementById("editPostBreakingNews").value = this.getAttribute("data-breaking_news");
                document.getElementById("editPostPublishedAt").value = this.getAttribute("data-published_at");

                // Set current main image preview
                var mainImagePath = this.getAttribute("data-main_image");
                document.getElementById("currentMainImage").innerHTML = mainImagePath ?
                    '<img src="' + mainImagePath + '" style="width: 100px;">' :
                    '';

                // Get selected categories from the button's data attribute
                var selectedCategories = JSON.parse(this.getAttribute("data-categories"));

                // Find the categories select box
                var categoriesSelect = document.getElementById("editPostCategories");

                // Loop through options and select matching ones
                for (var i = 0; i < categoriesSelect.options.length; i++) {
                    var optionValue = parseInt(categoriesSelect.options[i].value); // Convert value to int
                    categoriesSelect.options[i].selected = selectedCategories.includes(optionValue);
                }

                // Populate additional images container
                var additionalContainer = document.getElementById("editAdditionalImagesContainer");
                additionalContainer.innerHTML = '<h6>Additional Images</h6>';
                var additionalData = JSON.parse(this.getAttribute("data-additional"));
                additionalData.forEach(function(item) {
                    additionalContainer.innerHTML += '<div class="additional-image">' +
                        (item.image ? '<img src="' + item.image + '" style="width:100px;"><br>' : '') +
                        '<label>Replace Image:</label>' +
                        '<input type="file" name="images[]" class="form-control">' +
                        '<label>Image Description:</label>' +
                        '<textarea name="image_body[]" class="form-control">' + item.body + '</textarea>' +
                        '</div>';
                });
                // Optionally add one empty additional image field for new additions:
                additionalContainer.innerHTML += '<div class="additional-image">' +
                    '<label>Additional Image:</label>' +
                    '<input type="file" name="images[]" class="form-control">' +
                    '<label>Image Description:</label>' +
                    '<textarea name="image_body[]" class="form-control"></textarea>' +
                    '</div>';

                openPopup("editPostPopup");
            });
        });
    </script>


</body>

</html>