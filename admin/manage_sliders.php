<?php
session_start();
require_once '../db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Handle CRUD operations
$message = '';
$message_type = '';

// CREATE: Add new slider
if (isset($_POST['add_slider'])) {
    $title = trim($_POST['image_title']);
    $order = intval($_POST['order_position']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($title)) {
        $message = "Image title is required.";
        $message_type = "error";
    } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $message = "Please upload a valid image file.";
        $message_type = "error";
    } else {
        // Handle image upload
        $image = $_FILES['image'];
        $imageName = $image['name'];
        $imageTmpName = $image['tmp_name'];
        $imageSize = $image['size'];
        $imageError = $image['error'];

        if ($imageError === 0) {
            $imageExtension = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            if (in_array($imageExtension, $allowedExtensions)) {
                $imageNewName = uniqid('slider_', true) . "." . $imageExtension;
                $imageDestination = '../upload/sliders/' . $imageNewName;

                // Create directory if it doesn't exist
                if (!is_dir('../upload/sliders')) {
                    mkdir('../upload/sliders', 0777, true);
                }

                if (move_uploaded_file($imageTmpName, $imageDestination)) {
                    $stmt = $conn->prepare("INSERT INTO sliders (image_path, image_title, is_active, order_position) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssii", $imageDestination, $title, $is_active, $order);
                    if ($stmt->execute()) {
                        $message = "Slider added successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error adding slider.";
                        $message_type = "error";
                    }
                } else {
                    $message = "Failed to upload image.";
                    $message_type = "error";
                }
            } else {
                $message = "Only image files (JPG, JPEG, PNG, GIF, WebP) are allowed.";
                $message_type = "error";
            }
        } else {
            $message = "Error uploading the image.";
            $message_type = "error";
        }
    }
}

// UPDATE: Edit slider
if (isset($_POST['edit_slider'])) {
    $id = $_POST['slider_id'];
    $title = trim($_POST['image_title']);
    $order = intval($_POST['order_position']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($title)) {
        $message = "Image title is required.";
        $message_type = "error";
    } else {
        // Check if new image is uploaded
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            // Handle new image upload
            $image = $_FILES['image'];
            $imageName = $image['name'];
            $imageTmpName = $image['tmp_name'];
            $imageExtension = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            if (in_array($imageExtension, $allowedExtensions)) {
                $imageNewName = uniqid('slider_', true) . "." . $imageExtension;
                $imageDestination = '../upload/sliders/' . $imageNewName;

                if (!is_dir('../upload/sliders')) {
                    mkdir('../upload/sliders', 0777, true);
                }

                if (move_uploaded_file($imageTmpName, $imageDestination)) {
                    // Delete old image
                    $old_image_query = "SELECT image_path FROM sliders WHERE id = ?";
                    $old_stmt = $conn->prepare($old_image_query);
                    $old_stmt->bind_param("i", $id);
                    $old_stmt->execute();
                    $old_result = $old_stmt->get_result();
                    if ($old_row = $old_result->fetch_assoc()) {
                        if (file_exists($old_row['image_path'])) {
                            unlink($old_row['image_path']);
                        }
                    }

                    // Update with new image
                    $stmt = $conn->prepare("UPDATE sliders SET image_path = ?, image_title = ?, is_active = ?, order_position = ? WHERE id = ?");
                    $stmt->bind_param("ssiii", $imageDestination, $title, $is_active, $order, $id);
                } else {
                    $message = "Failed to upload new image.";
                    $message_type = "error";
                    goto end_update;
                }
            } else {
                $message = "Only image files (JPG, JPEG, PNG, GIF, WebP) are allowed.";
                $message_type = "error";
                goto end_update;
            }
        } else {
            // Update without changing image
            $stmt = $conn->prepare("UPDATE sliders SET image_title = ?, is_active = ?, order_position = ? WHERE id = ?");
            $stmt->bind_param("siii", $title, $is_active, $order, $id);
        }

        if ($stmt->execute()) {
            $message = "Slider updated successfully!";
            $message_type = "success";
        } else {
            $message = "Error updating slider.";
            $message_type = "error";
        }
    }
    end_update:
}

// DELETE: Remove slider
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];

    $query = "SELECT image_path FROM sliders WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $slider = $result->fetch_assoc();

    if ($slider) {
        $imagePath = $slider['image_path'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }

        $delete_query = "DELETE FROM sliders WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param("i", $delete_id);
        if ($delete_stmt->execute()) {
            $message = "Slider deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Error deleting slider.";
            $message_type = "error";
        }
    }
    header("Location: manage_sliders.php");
    exit();
}

// READ: Fetch all sliders
$query = "SELECT * FROM sliders ORDER BY order_position ASC, created_at DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Sliders - Admin Panel</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f8f9fa;
        }

        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 1.2em;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .sidebar a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: #fff;
        }

        .sidebar a.active {
            background-color: rgba(255, 255, 255, 0.2);
            border-left-color: #fff;
        }

        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .header h1 {
            color: #333;
            margin-bottom: 10px;
        }

        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .form-container h3 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }

        .form-group input, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin: 0;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        .slider-image {
            width: 120px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
        }

        .actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #aaa;
        }

        .close:hover {
            color: #000;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
            }

            .actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                margin-bottom: 5px;
            }

            .slider-image {
                width: 100px;
                height: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_profile.php">Profile</a>
        <a href="manage_users.php">Manage Users</a>
        <a href="manage_admin_users.php">Manage Admins</a>
        <a href="manage_product.php">Manage Products</a>
        <a href="manage_offers.php">🎉 Offers</a>
        <a href="admin_orders.php">Orders</a>
        <a href="manage_customers.php">Manage Customers</a>
        <a href="manage_sliders.php" class="active">Manage Sliders</a>
        <hr style="width: 80%; margin: 15px 0; border: none; border-top: 1px solid rgba(255,255,255,0.3);">
        <a href="manage_pages.php">Manage Pages</a>
        <a href="view_contact_messages.php">Contact Messages</a>
        <a href="manage_settings.php">Site Settings</a>
        <hr style="width: 80%; margin: 15px 0; border: none; border-top: 1px solid rgba(255,255,255,0.3);">
        <a href="logout.php">Logout</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Manage Sliders</h1>
            <p>Complete CRUD operations for homepage slider images</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Add Slider Form -->
        <div class="form-container">
            <h3>Add New Slider</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="image_title">Image Title</label>
                    <input type="text" id="image_title" name="image_title" required>
                </div>
                <div class="form-group">
                    <label for="order_position">Display Order</label>
                    <input type="number" id="order_position" name="order_position" min="1" value="1" required>
                </div>
                <div class="form-group">
                    <label for="image">Slider Image</label>
                    <input type="file" id="image" name="image" accept="image/*" required>
                </div>
                <div class="checkbox-group">
                    <input type="checkbox" id="is_active" name="is_active" checked>
                    <label for="is_active">Active (visible on homepage)</label>
                </div>
                <button type="submit" name="add_slider" class="btn btn-primary">Add Slider</button>
            </form>
        </div>

        <!-- Sliders Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><img src="<?php echo htmlspecialchars($row['image_path']); ?>" alt="Slider Image" class="slider-image"></td>
                            <td><?php echo htmlspecialchars($row['image_title']); ?></td>
                            <td><?php echo $row['order_position']; ?></td>
                            <td>
                                <span class="status-badge <?php echo $row['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $row['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                            <td class="actions">
                                <button onclick="openEditModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['image_title']); ?>', '<?php echo $row['order_position']; ?>', '<?php echo $row['is_active']; ?>', '<?php echo htmlspecialchars($row['image_path']); ?>')" class="btn btn-secondary">Edit</button>
                                <a href="?delete_id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this slider?')" class="btn btn-danger">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Slider Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h3>Edit Slider</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" id="edit_slider_id" name="slider_id">
                <div class="form-group">
                    <label for="edit_image_title">Image Title</label>
                    <input type="text" id="edit_image_title" name="image_title" required>
                </div>
                <div class="form-group">
                    <label for="edit_order_position">Display Order</label>
                    <input type="number" id="edit_order_position" name="order_position" min="1" required>
                </div>
                <div class="form-group">
                    <label for="edit_image">New Image (optional)</label>
                    <input type="file" id="edit_image" name="image" accept="image/*">
                    <small>Leave empty to keep current image</small>
                </div>
                <div class="form-group">
                    <label>Current Image:</label>
                    <img id="current_image" src="" alt="Current Image" class="slider-image">
                </div>
                <div class="checkbox-group">
                    <input type="checkbox" id="edit_is_active" name="is_active">
                    <label for="edit_is_active">Active (visible on homepage)</label>
                </div>
                <button type="submit" name="edit_slider" class="btn btn-primary">Update Slider</button>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, title, order, isActive, image) {
            document.getElementById('edit_slider_id').value = id;
            document.getElementById('edit_image_title').value = title;
            document.getElementById('edit_order_position').value = order;
            document.getElementById('edit_is_active').checked = (isActive == 1);
            document.getElementById('current_image').src = image;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>