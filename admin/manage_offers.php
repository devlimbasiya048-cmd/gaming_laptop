<?php
session_start();
require_once '../db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit();
}

$message = '';
$message_type = '';

// Handle add product discount
if (isset($_POST['add_discount'])) {
    $product_id = intval($_POST['product_id']);
    $discount_type = $_POST['discount_type'];
    $discount_value = floatval($_POST['discount_value']);
    $offer_title = trim($_POST['offer_title']);
    $offer_description = trim($_POST['offer_description']);
    $end_date = $_POST['end_date'] ?: NULL;

    // Check if product already has an active discount
    $check_stmt = $conn->prepare("SELECT id FROM product_discounts WHERE product_id = ? AND is_active = 1 AND (end_date IS NULL OR end_date > NOW())");
    $check_stmt->bind_param("i", $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        $message = "This product already has an active discount. Please deactivate the existing discount first.";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO product_discounts (product_id, discount_type, discount_value, offer_title, offer_description, end_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isdsss", $product_id, $discount_type, $discount_value, $offer_title, $offer_description, $end_date);

        if ($stmt->execute()) {
            $message = "Product discount added successfully!";
            $message_type = "success";
        } else {
            $message = "Error adding discount: " . $stmt->error;
            $message_type = "error";
        }
        $stmt->close();
    }
    $check_stmt->close();
}

// Handle update discount
if (isset($_POST['update_discount'])) {
    $id = intval($_POST['discount_id']);
    $discount_type = $_POST['discount_type'];
    $discount_value = floatval($_POST['discount_value']);
    $offer_title = trim($_POST['offer_title']);
    $offer_description = trim($_POST['offer_description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $end_date = $_POST['end_date'] ?: NULL;

    $stmt = $conn->prepare("UPDATE product_discounts SET discount_type = ?, discount_value = ?, offer_title = ?, offer_description = ?, is_active = ?, end_date = ? WHERE id = ?");
    $stmt->bind_param("sdssisi", $discount_type, $discount_value, $offer_title, $offer_description, $is_active, $end_date, $id);

    if ($stmt->execute()) {
        $message = "Discount updated successfully!";
        $message_type = "success";
    } else {
        $message = "Error updating discount: " . $stmt->error;
        $message_type = "error";
    }
    $stmt->close();
}

// Handle delete discount
if (isset($_GET['delete_discount'])) {
    $id = intval($_GET['delete_discount']);
    $stmt = $conn->prepare("DELETE FROM product_discounts WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = "Discount deleted successfully!";
        $message_type = "success";
    } else {
        $message = "Error deleting discount: " . $stmt->error;
        $message_type = "error";
    }
    $stmt->close();
}

// Fetch all product discounts with product info
$discounts_query = "SELECT pd.*, p.name as product_name, p.price as original_price, p.image as product_image, c.name as category_name
                   FROM product_discounts pd
                   JOIN products p ON pd.product_id = p.id
                   LEFT JOIN categories c ON p.category_id = c.id
                   ORDER BY pd.created_at DESC";
$discounts_result = $conn->query($discounts_query);

// Fetch products for dropdown (only those without active discounts)
$products_query = "SELECT p.id, p.name, p.price, c.name as category_name
                  FROM products p
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE p.id NOT IN (
                      SELECT product_id FROM product_discounts
                      WHERE is_active = 1 AND (end_date IS NULL OR end_date > NOW())
                  )
                  ORDER BY p.name ASC";
$products_result = $conn->query($products_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Product Discounts</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #f9f9f9;
            display: flex;
        }

        .sidebar {
            width: 250px;
            background-color: #2a2a2a;
            color: white;
            display: flex;
            flex-direction: column;
            padding: 20px 0;
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 20px;
            padding: 0 20px;
            font-size: 1.2em;
        }

        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            margin: 5px 10px;
            text-align: left;
            border-radius: 5px;
            transition: background 0.3s;
            display: block;
        }

        .sidebar a:hover, .sidebar a.active {
            background-color: #667eea;
            font-weight: bold;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
            flex-grow: 1;
            width: calc(100% - 250px);
        }

        h1 {
            margin-bottom: 20px;
            color: #2c3e50;
        }

        h2 {
            margin-top: 30px;
            margin-bottom: 15px;
            color: #2c3e50;
            font-size: 1.3rem;
        }

        .message {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .form-container {
            background-color: #fff;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        button {
            background-color: #667eea;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: background 0.3s;
        }

        button:hover {
            background-color: #5a67d8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
            border-radius: 8px;
            overflow: hidden;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #2a2a2a;
            color: white;
        }

        tr:hover {
            background-color: #f9f9f9;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge.sale {
            background: #667eea;
            color: white;
        }

        .badge.seasonal {
            background: #f39c12;
            color: white;
        }

        .badge.flash {
            background: #e74c3c;
            color: white;
        }

        .badge.bundle {
            background: #27ae60;
            color: white;
        }

        .badge.active {
            background: #d4edda;
            color: #155724;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-sm {
            padding: 8px 15px;
            font-size: 0.9rem;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
            border: none;
        }

        .btn-edit {
            background-color: #3498db;
            color: white;
        }

        .btn-delete {
            background-color: #e74c3c;
            color: white;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .sidebar { width: 200px; }
            .main-content { margin-left: 200px; width: calc(100% - 200px); }
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_profile.php">Profile</a>
        <a href="manage_users.php">Manage Users</a>
        <a href="manage_admin_users.php">Manage Admins</a>
        <a href="manage_product.php">Manage Products</a>
        <a href="manage_offers.php" class="active">🎉 Offers</a>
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

    <!-- Main Content -->
    <div class="main-content">
        <h1>🎉 Manage Product Discounts</h1>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Create Product Discount Form -->
        <div class="form-container">
            <h2>Create New Product Discount</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Select Product *</label>
                        <select name="product_id" required>
                            <option value="">-- Choose Product --</option>
                            <?php
                            if ($products_result && $products_result->num_rows > 0) {
                                while ($product = $products_result->fetch_assoc()) {
                                    echo '<option value="' . $product['id'] . '">';
                                    echo htmlspecialchars($product['name']) . ' - ₹' . number_format($product['price'], 2);
                                    if ($product['category_name']) {
                                        echo ' (' . htmlspecialchars($product['category_name']) . ')';
                                    }
                                    echo '</option>';
                                }
                            } else {
                                echo '<option value="" disabled>No products available</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Discount Type *</label>
                        <select name="discount_type" required>
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed_amount">Fixed Amount (₹)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Discount Value *</label>
                        <input type="number" name="discount_value" step="0.01" min="0" required placeholder="e.g., 20 or 2000">
                    </div>

                    <div class="form-group">
                        <label>Offer Title *</label>
                        <input type="text" name="offer_title" required placeholder="e.g., Flash Sale">
                    </div>
                </div>

                <div class="form-group">
                    <label>Description (Optional)</label>
                    <textarea name="offer_description" placeholder="Describe the discount offer..."></textarea>
                </div>

                <div class="form-group">
                    <label>Valid Until (Optional)</label>
                    <input type="datetime-local" name="end_date">
                    <small style="color: #666; font-size: 0.9em;">Leave blank for ongoing discount</small>
                </div>

                <button type="submit" name="add_discount" value="1">Add Product Discount</button>
            </form>
        </div>

        <!-- Product Discounts List -->
        <h2>Product Discounts</h2>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Discount</th>
                    <th>Offer Title</th>
                    <th>Valid Until</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($discounts_result && $discounts_result->num_rows > 0): ?>
                    <?php while ($discount = $discounts_result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img src="../upload/<?php echo htmlspecialchars($discount['product_image']); ?>" alt="Product" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                    <div>
                                        <strong><?php echo htmlspecialchars($discount['product_name']); ?></strong><br>
                                        <small style="color: #666;">ID: <?php echo $discount['product_id']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($discount['category_name'] ?: 'Uncategorized'); ?></td>
                            <td>
                                <strong>
                                    <?php 
                                    echo $discount['discount_type'] === 'percentage' 
                                        ? $discount['discount_value'] . '% OFF' 
                                        : '₹' . number_format($discount['discount_value'], 2) . ' OFF';
                                    ?>
                                </strong>
                            </td>
                            <td><?php echo htmlspecialchars($discount['offer_title']); ?></td>
                            <td>
                                <?php 
                                if ($discount['end_date']) {
                                    echo date('M d, Y H:i', strtotime($discount['end_date']));
                                } else {
                                    echo '<span style="color: #999;">Ongoing</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $discount['is_active'] ? 'active' : ''; ?>">
                                    <?php echo $discount['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="#edit" class="btn-sm btn-edit">Edit</a>
                                    <a href="?delete_discount=<?php echo $discount['id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Delete this discount?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align: center; color: #999;">No offers created yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        function generateCode() {
            const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            let code = '';
            for (let i = 0; i < 8; i++) {
                code += characters.charAt(Math.floor(Math.random() * characters.length));
            }
            document.querySelector('input[name="coupon_code"]').value = code;
        }

        // Auto-generate code if field is left empty on form submission
        document.querySelector('form').addEventListener('submit', function(e) {
            const couponInput = document.querySelector('input[name="coupon_code"]');
            if (!couponInput.value.trim()) {
                generateCode();
            }
        });
    </script>
</body>
</html>
