<?php
session_start();
require_once '../db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit();
}

// Handle CRUD operations
$message = '';
$message_type = '';

$hasOriginalPrice = false;
$columnCheck = $conn->query("SHOW COLUMNS FROM products LIKE 'original_price'");
if ($columnCheck && $columnCheck->num_rows > 0) {
    $hasOriginalPrice = true;
}

// CREATE: Add new product (handled by addproduct.php, but we'll include it here for completeness)
if (isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $price = trim($_POST['price']);
    $original_price = $hasOriginalPrice ? trim($_POST['original_price'] ?? '') : '';
    $description = trim($_POST['description']);

    if (empty($name) || empty($price) || empty($description)) {
        $message = "All fields are required.";
        $message_type = "error";
    } elseif (!is_numeric($price) || floatval($price) <= 0) {
        $message = "Price must be a positive number.";
        $message_type = "error";
    } elseif ($hasOriginalPrice && $original_price !== '' && (!is_numeric($original_price) || floatval($original_price) <= 0 || floatval($original_price) <= floatval($price))) {
        $message = "Original price must be a positive number greater than the sale price.";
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
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($imageExtension, $allowedExtensions)) {
                $imageNewName = uniqid('', true) . "." . $imageExtension;
                $imageDestination = '../upload/' . $imageNewName;

                if (move_uploaded_file($imageTmpName, $imageDestination)) {
                    if ($hasOriginalPrice) {
                        $stmt = $conn->prepare("INSERT INTO products (name, price, original_price, image, description) VALUES (?, ?, ?, ?, ?)");
                        $stmt->bind_param("sssss", $name, $price, $original_price, $imageDestination, $description);
                    } else {
                        $stmt = $conn->prepare("INSERT INTO products (name, price, image, description) VALUES (?, ?, ?, ?)");
                        $stmt->bind_param("ssss", $name, $price, $imageDestination, $description);
                    }
                    if ($stmt->execute()) {
                        $message = "Product added successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error adding product.";
                        $message_type = "error";
                    }
                } else {
                    $message = "Failed to upload image.";
                    $message_type = "error";
                }
            } else {
                $message = "Only image files (JPG, JPEG, PNG, GIF) are allowed.";
                $message_type = "error";
            }
        } else {
            $message = "Error uploading the image.";
            $message_type = "error";
        }
    }
}

// UPDATE: Edit product
if (isset($_POST['edit_product'])) {
    $id = $_POST['product_id'];
    $name = trim($_POST['name']);
    $price = trim($_POST['price']);
    $original_price = $hasOriginalPrice ? trim($_POST['original_price'] ?? '') : '';
    $description = trim($_POST['description']);

    if (empty($name) || empty($price) || empty($description)) {
        $message = "All fields are required.";
        $message_type = "error";
    } elseif (!is_numeric($price) || floatval($price) <= 0) {
        $message = "Price must be a positive number.";
        $message_type = "error";
    } elseif ($hasOriginalPrice && $original_price !== '' && (!is_numeric($original_price) || floatval($original_price) <= 0 || floatval($original_price) <= floatval($price))) {
        $message = "Original price must be a positive number greater than the sale price.";
        $message_type = "error";
    } else {
        // Check if new image is uploaded
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            // Handle new image upload
            $image = $_FILES['image'];
            $imageName = $image['name'];
            $imageTmpName = $image['tmp_name'];
            $imageExtension = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($imageExtension, $allowedExtensions)) {
                $imageNewName = uniqid('', true) . "." . $imageExtension;
                $imageDestination = '../upload/' . $imageNewName;

                if (move_uploaded_file($imageTmpName, $imageDestination)) {
                    // Delete old image
                    $old_image_query = "SELECT image FROM products WHERE id = ?";
                    $old_stmt = $conn->prepare($old_image_query);
                    $old_stmt->bind_param("i", $id);
                    $old_stmt->execute();
                    $old_result = $old_stmt->get_result();
                    if ($old_row = $old_result->fetch_assoc()) {
                        if (file_exists($old_row['image'])) {
                            unlink($old_row['image']);
                        }
                    }

                    // Update with new image
                    if ($hasOriginalPrice) {
                        $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, original_price = ?, image = ?, description = ? WHERE id = ?");
                        $stmt->bind_param("sssssi", $name, $price, $original_price, $imageDestination, $description, $id);
                    } else {
                        $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, image = ?, description = ? WHERE id = ?");
                        $stmt->bind_param("ssssi", $name, $price, $imageDestination, $description, $id);
                    }
                } else {
                    $message = "Failed to upload new image.";
                    $message_type = "error";
                    goto end_update;
                }
            } else {
                $message = "Only image files (JPG, JPEG, PNG, GIF) are allowed.";
                $message_type = "error";
                goto end_update;
            }
        } else {
            if ($hasOriginalPrice) {
                $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, original_price = ?, description = ? WHERE id = ?");
                $stmt->bind_param("ssssi", $name, $price, $original_price, $description, $id);
            } else {
                $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, description = ? WHERE id = ?");
                $stmt->bind_param("sssi", $name, $price, $description, $id);
            }
        }

        if ($stmt->execute()) {
            $message = "Product updated successfully!";
            $message_type = "success";
        } else {
            $message = "Error updating product.";
            $message_type = "error";
        }
    }
    end_update:
}

// DELETE: Remove product
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];

    $query = "SELECT image FROM products WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();

    if ($product) {
        $imagePath = $product['image'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }

        $delete_query = "DELETE FROM products WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param("i", $delete_id);
        if ($delete_stmt->execute()) {
            $message = "Product deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Error deleting product.";
            $message_type = "error";
        }
    }
    header("Location: manage_product.php");
    exit();
}

// READ: Fetch all products
$query = "SELECT * FROM products ORDER BY id DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Admin Panel</title>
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

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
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

        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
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

            .product-image {
                width: 60px;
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
        <a href="manage_product.php" class="active">Manage Products</a>
        <a href="manage_offers.php">🎉 Offers</a>
        <a href="admin_orders.php">Orders</a>
        <a href="manage_customers.php">Manage Customers</a>
        <a href="manage_sliders.php">Manage Sliders</a>
        <hr style="width: 80%; margin: 15px 0; border: none; border-top: 1px solid rgba(255,255,255,0.3);">
        <a href="manage_pages.php">Manage Pages</a>
        <a href="view_contact_messages.php">Contact Messages</a>
        <a href="manage_settings.php">Site Settings</a>
        <hr style="width: 80%; margin: 15px 0; border: none; border-top: 1px solid rgba(255,255,255,0.3);">
        <a href="logout.php">Logout</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Manage Products</h1>
            <p>Complete CRUD operations for product management</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Add Product Form -->
        <div class="form-container">
            <h3>Add New Product</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Product Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="price">Price (₹)</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="original_price">Original Price (Optional)</label>
                    <input type="number" id="original_price" name="original_price" step="0.01" min="0">
                    <small>Use this to show special offer pricing on the website.</small>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" required></textarea>
                </div>
                <div class="form-group">
                    <label for="image">Product Image</label>
                    <input type="file" id="image" name="image" accept="image/*" required>
                </div>
                <button type="submit" name="add_product" class="btn btn-primary">Add Product</button>
            </form>
        </div>

        <!-- Products Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Original Price</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><img src="<?php echo htmlspecialchars($row['image']); ?>" alt="Product Image" class="product-image"></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td>₹<?php echo number_format($row['price'], 2); ?></td>
                            <td><?php echo isset($row['original_price']) && $row['original_price'] > $row['price'] ? '₹' . number_format($row['original_price'], 2) : '-'; ?></td>
                            <td><?php echo htmlspecialchars(substr($row['description'], 0, 50)) . (strlen($row['description']) > 50 ? '...' : ''); ?></td>
                            <td class="actions">
                                <button onclick="openEditModal(<?php echo $row['id']; ?>, '<?php echo addslashes(htmlspecialchars($row['name'])); ?>', '<?php echo htmlspecialchars($row['price']); ?>', '<?php echo htmlspecialchars($row['original_price'] ?? ''); ?>', '<?php echo addslashes(htmlspecialchars($row['description'])); ?>', '<?php echo htmlspecialchars($row['image']); ?>')" class="btn btn-secondary">Edit</button>
                                <a href="?delete_id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this product?')" class="btn btn-danger">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h3>Edit Product</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" id="edit_product_id" name="product_id">
                <div class="form-group">
                    <label for="edit_name">Product Name</label>
                    <input type="text" id="edit_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="edit_price">Price (₹)</label>
                    <input type="number" id="edit_price" name="price" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="edit_original_price">Original Price (Optional)</label>
                    <input type="number" id="edit_original_price" name="original_price" step="0.01" min="0">
                    <small>Use this to show special offer pricing on the website.</small>
                </div>
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" required></textarea>
                </div>
                <div class="form-group">
                    <label for="edit_image">New Image (optional)</label>
                    <input type="file" id="edit_image" name="image" accept="image/*">
                    <small>Leave empty to keep current image</small>
                </div>
                <div class="form-group">
                    <label>Current Image:</label>
                    <img id="current_image" src="" alt="Current Image" class="product-image">
                </div>
                <button type="submit" name="edit_product" class="btn btn-primary">Update Product</button>
            </form>
        </div>
    </div>

    <script>
function openEditModal(id, name, price, originalPrice, description, image) {
            document.getElementById('edit_product_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_original_price').value = originalPrice && originalPrice !== 'null' ? originalPrice : '';
            document.getElementById('edit_description').value = description;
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
