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
    <title>Manage Bulk Offers</title>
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
        <h1>🎉 Manage Bulk & Category Offers</h1>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Create Bulk Offer Form -->
        <div class="form-container">
            <h2>Create New Bulk Offer</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Offer Name *</label>
                        <input type="text" name="offer_name" required placeholder="e.g., Spring Sale 2026">
                    </div>

                    <div class="form-group">
                        <label>Offer Type *</label>
                        <select name="offer_type" required>
                            <option value="category_wide">Category-Wide Offer</option>
                            <option value="seasonal">Seasonal Sale</option>
                            <option value="flash_sale">Flash Sale</option>
                            <option value="bundle">Bundle Offer</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Apply to Category (Optional)</label>
                        <select name="category_id">
                            <option value="">-- All Products --</option>
                            <?php 
                            $categories_result->data_seek(0);
                            while ($category = $categories_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endwhile; ?>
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
                        <input type="number" name="discount_value" step="0.01" min="0" required placeholder="e.g., 15 or 2000">
                    </div>

                    <div class="form-group">
                        <label>Offer Valid Until (Optional)</label>
                        <input type="datetime-local" name="end_date">
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="offer_description" placeholder="Describe the offer..."></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Coupon Code (Optional)</label>
                        <input type="text" name="coupon_code" placeholder="e.g., SAVE20 or leave blank for auto-generate" style="text-transform: uppercase;">
                        <small style="color: #666; font-size: 0.9em;">Leave blank to auto-generate a unique coupon code</small>
                    </div>

                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="button" onclick="generateCode()" style="padding: 12px; background: #2196F3; color: white; border: none; border-radius: 6px; cursor: pointer;">🎲 Generate Code</button>
                    </div>
                </div>

                <button type="submit" name="add_offer" value="1">Create Offer</button>
            </form>
        </div>

        <!-- Active Offers List -->
        <h2>Active Offers</h2>
        <table>
            <thead>
                <tr>
                    <th>Offer Name</th>
                    <th>Type</th>
                    <th>Applies To</th>
                    <th>Discount</th>
                    <th>Coupon Code</th>
                    <th>Valid Until</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($offers_result && $offers_result->num_rows > 0): ?>
                    <?php while ($offer = $offers_result->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($offer['offer_name']); ?></strong></td>
                            <td>
                                <span class="badge 
                                    <?php 
                                    if ($offer['offer_type'] === 'seasonal') echo 'seasonal';
                                    elseif ($offer['offer_type'] === 'flash_sale') echo 'flash';
                                    elseif ($offer['offer_type'] === 'bundle') echo 'bundle';
                                    else echo 'sale';
                                    ?>
                                ">
                                    <?php echo ucfirst(str_replace('_', ' ', $offer['offer_type'])); ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                echo $offer['category_name'] 
                                    ? htmlspecialchars($offer['category_name']) . ' (' . $offer['product_count'] . ' products)'
                                    : 'All Products';
                                ?>
                            </td>
                            <td>
                                <strong>
                                    <?php 
                                    echo $offer['discount_type'] === 'percentage' 
                                        ? $offer['discount_value'] . '% OFF' 
                                        : '₹' . number_format($offer['discount_value'], 2) . ' OFF';
                                    ?>
                                </strong>
                            </td>
                            <td>
                                <?php if (!empty($offer['coupon_code'])): ?>
                                    <code style="background: #f0f0f0; padding: 4px 8px; border-radius: 4px; font-family: monospace; font-weight: bold;">
                                        <?php echo htmlspecialchars($offer['coupon_code']); ?>
                                    </code>
                                <?php else: ?>
                                    <span style="color: #999;">No Code</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                if ($offer['end_date']) {
                                    echo date('M d, Y H:i', strtotime($offer['end_date']));
                                } else {
                                    echo '<span style="color: #999;">Ongoing</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $offer['is_active'] ? 'active' : ''; ?>">
                                    <?php echo $offer['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="#edit" class="btn-sm btn-edit">Edit</a>
                                    <a href="?delete_offer=<?php echo $offer['id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Delete this offer?')">Delete</a>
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