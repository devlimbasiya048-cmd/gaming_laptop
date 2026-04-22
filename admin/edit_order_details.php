<?php
session_start();
require_once '../db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit();
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
if ($order_id === 0) {
    header("Location: admin_orders.php");
    exit();
}

$message = '';
$message_type = '';

// Handle form submission for updating order details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $status = trim($_POST['status']);
    $customer_name = trim($_POST['customer_name']);
    $customer_email = trim($_POST['customer_email']);
    $customer_mobile = trim($_POST['customer_mobile']);
    $customer_address = trim($_POST['customer_address']);
    $customer_pin = trim($_POST['customer_pin']);
    $customer_city = trim($_POST['customer_city']);
    $customer_state = trim($_POST['customer_state']);
    $total_amount = floatval($_POST['total_amount']);
    $discount_amount = floatval($_POST['discount_amount'] ?? 0);
    $final_amount = max(0, $total_amount - $discount_amount);

    // Update order status and amounts (including discount)
    $update_order = "UPDATE orders SET status = ?, total_amount = ?, discount_amount = ?, final_amount = ? WHERE id = ?";
    if ($stmt_order = $conn->prepare($update_order)) {
        $stmt_order->bind_param('sdddi', $status, $total_amount, $discount_amount, $final_amount, $order_id);

        if ($stmt_order->execute()) {
            // Update customer details
            $update_customer = "UPDATE customers SET name = ?, email = ?, mobile = ?, address = ?, pin = ?, city = ?, state = ? WHERE id = (SELECT customer_id FROM orders WHERE id = ?)";
            if ($stmt_cust = $conn->prepare($update_customer)) {
                $stmt_cust->bind_param('sssssssi', $customer_name, $customer_email, $customer_mobile, $customer_address, $customer_pin, $customer_city, $customer_state, $order_id);
                if ($stmt_cust->execute()) {
                    $message = 'Order details updated successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to update customer details.';
                    $message_type = 'error';
                }
                $stmt_cust->close();
            }
        } else {
            $message = 'Failed to update order.';
            $message_type = 'error';
        }
        $stmt_order->close();
    }
}

// Fetch order and customer details
$query = "SELECT o.id, o.order_number, o.total_amount, o.discount_amount, o.final_amount, o.status, o.order_date,
                 c.id as customer_id, c.name, c.email, c.mobile, c.address, c.pin, c.city, c.state
          FROM orders o
          JOIN customers c ON o.customer_id = c.id
          WHERE o.id = ?
          LIMIT 1";

$stmt = $conn->prepare($query);
$stmt->bind_param('i', $order_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    header("Location: admin_orders.php");
    exit();
}

// Fetch order items
$items_query = "SELECT oi.id, oi.quantity, oi.price, p.name, p.id as product_id
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = ?";
$stmt_items = $conn->prepare($items_query);
$stmt_items->bind_param('i', $order_id);
$stmt_items->execute();
$items_result = $stmt_items->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Edit Order Details</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f9f9f9;
            display: flex;
        }

        /* Sidebar */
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

        .sidebar a:hover {
            background-color: #444;
        }

        .sidebar a.active {
            background-color: #667eea;
            font-weight: bold;
        }

        .sidebar hr {
            width: 80%;
            margin: 15px 0;
            border: none;
            border-top: 1px solid #555;
        }

        /* Main Content */
        .main-content {
            margin-left: 250px;
            padding: 30px;
            flex-grow: 1;
            width: calc(100% - 250px);
        }

        h1 {
            margin-bottom: 10px;
            color: #2c3e50;
        }

        .breadcrumb {
            margin-bottom: 20px;
            font-size: 0.9em;
            color: #666;
        }

        .breadcrumb a {
            color: #2980b9;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .message {
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-weight: bold;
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
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .form-section {
            margin-bottom: 25px;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
        }

        .form-section:last-child {
            border-bottom: none;
        }

        .form-section h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            font-size: 1.1em;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-grid.full {
            grid-template-columns: 1fr;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: bold;
            margin-bottom: 5px;
            color: #333;
        }

        .form-group input, .form-group textarea, .form-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: Arial, sans-serif;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: #2980b9;
            box-shadow: 0 0 5px rgba(41, 128, 185, 0.3);
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
            font-size: 14px;
        }

        .btn-submit {
            background-color: #28a745;
            color: white;
        }

        .btn-submit:hover {
            background-color: #218838;
        }

        .btn-back {
            background-color: #6c757d;
            color: white;
        }

        .btn-back:hover {
            background-color: #5a6268;
        }

        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2980b9;
            padding: 12px 15px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 0.95em;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .items-table th, .items-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .items-table th {
            background-color: #f1f1f1;
            font-weight: bold;
        }

        .items-table tr:hover {
            background-color: #f9f9f9;
        }

        .read-only {
            background-color: #f5f5f5;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_profile.php">Profile</a>
        <a href="manage_users.php">Manage Users</a>
        <a href="manage_admin_users.php">Manage Admins</a>
        <a href="manage_product.php">Manage Products</a>
        <a href="manage_offers.php">🎉 Offers</a>
        <a href="admin_orders.php" class="active">Orders</a>
        <a href="manage_customers.php">Manage Customers</a>
        <a href="manage_sliders.php">Manage Sliders</a>
        <hr>
        <a href="manage_pages.php">Manage Pages</a>
        <a href="view_contact_messages.php">Contact Messages</a>
        <a href="manage_settings.php">Site Settings</a>
        <hr>
        <a href="logout.php">Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="breadcrumb">
            <a href="admin_orders.php">Orders</a> > Edit Order #<?php echo htmlspecialchars($order['order_number']); ?>
        </div>

        <h1>Edit Order Details</h1>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="form-container">
            <input type="hidden" name="update_order" value="1">

            <!-- Order Information Section -->
            <div class="form-section">
                <h3>Order Information</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Order Number</label>
                        <input type="text" value="<?php echo htmlspecialchars($order['order_number']); ?>" class="read-only" readonly>
                    </div>
                    <div class="form-group">
                        <label>Order Date</label>
                        <input type="text" value="<?php echo date('d-m-Y H:i:s', strtotime($order['order_date'])); ?>" class="read-only" readonly>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Order Status *</label>
                        <select name="status" required>
                            <option value="Pending" <?php echo $order['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Processing" <?php echo $order['status'] === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="Completed" <?php echo $order['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="Delivered" <?php echo $order['status'] === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="Cancelled" <?php echo $order['status'] === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Subtotal Amount (₹) *</label>
                        <input type="number" id="subtotal_input" name="total_amount" value="<?php echo htmlspecialchars($order['total_amount']); ?>" step="0.01" required>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Discount Amount (₹)</label>
                        <input type="number" id="discount_input" name="discount_amount" value="<?php echo htmlspecialchars($order['discount_amount'] ?? 0); ?>" step="0.01" min="0">
                        <small style="color: #666; margin-top: 3px;">Applied discount on the order</small>
                    </div>
                    <div class="form-group">
                        <label>Final Total (₹)</label>
                        <input type="number" id="final_input" name="final_amount" value="<?php echo htmlspecialchars($order['final_amount'] ?? $order['total_amount']); ?>" step="0.01" readonly class="read-only">
                        <small style="color: #666; margin-top: 3px;">Auto-calculated: Subtotal - Discount</small>
                    </div>
                </div>
                <div class="form-grid full" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 10px;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.95em; color: #333;">
                        <span>💰 Price Breakdown:</span>
                        <span id="price_breakdown">Subtotal: ₹<?php echo number_format($order['total_amount'], 2); ?> | Discount: -₹<?php echo number_format($order['discount_amount'] ?? 0, 2); ?> | Final: ₹<?php echo number_format($order['final_amount'] ?? $order['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>

            <!-- Customer Information Section -->
            <div class="form-section">
                <h3>Customer Information</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Customer Name *</label>
                        <input type="text" name="customer_name" value="<?php echo htmlspecialchars($order['name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="customer_email" value="<?php echo htmlspecialchars($order['email']); ?>" required>
                    </div>
                </div>
            </div>

            <!-- Delivery Information Section -->
            <div class="form-section">
                <h3>Delivery Information</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Mobile Number</label>
                        <input type="tel" name="customer_mobile" value="<?php echo htmlspecialchars($order['mobile'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>PIN Code</label>
                        <input type="text" name="customer_pin" value="<?php echo htmlspecialchars($order['pin'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="customer_city" value="<?php echo htmlspecialchars($order['city'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>State</label>
                        <input type="text" name="customer_state" value="<?php echo htmlspecialchars($order['state'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-grid full">
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="customer_address"><?php echo htmlspecialchars($order['address']); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Order Items Section -->
            <div class="form-section">
                <h3>Order Items</h3>
                <div class="info-box">
                    Items in this order (read-only):
                </div>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Unit Price (₹)</th>
                            <th>Quantity</th>
                            <th>Total (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $items_total = 0;
                        while ($item = $items_result->fetch_assoc()): 
                            $item_total = $item['price'] * $item['quantity'];
                            $items_total += $item_total;
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo number_format($item_total, 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                        <tr style="background-color: #f0f0f0; font-weight: bold;">
                            <td colspan="3" style="text-align: right;">Subtotal:</td>
                            <td>₹<?php echo number_format($items_total, 2); ?></td>
                        </tr>
                        <tr style="background-color: #e8f5e9;">
                            <td colspan="3" style="text-align: right; color: #28a745; font-weight: bold;">Discount Applied:</td>
                            <td style="color: #28a745; font-weight: bold;">-₹<?php echo number_format($order['discount_amount'] ?? 0, 2); ?></td>
                        </tr>
                        <tr style="background-color: #2c3e50; color: white; font-weight: bold; font-size: 1.1em;">
                            <td colspan="3" style="text-align: right;">Final Total:</td>
                            <td>₹<?php echo number_format($order['final_amount'] ?? $items_total, 2); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Action Buttons -->
            <div class="button-group">
                <button type="submit" class="btn-submit">Save Changes</button>
                <button type="button" class="btn-back" onclick="window.location.href='admin_orders.php';">Back to Orders</button>
            </div>
        </form>

        <script>
            const subtotalInput = document.getElementById('subtotal_input');
            const discountInput = document.getElementById('discount_input');
            const finalInput = document.getElementById('final_input');
            const priceBreakdown = document.getElementById('price_breakdown');

            function updatePriceBreakdown() {
                const subtotal = parseFloat(subtotalInput.value) || 0;
                const discount = parseFloat(discountInput.value) || 0;
                const finalTotal = Math.max(0, subtotal - discount).toFixed(2);

                // Update final total field
                finalInput.value = finalTotal;

                // Update price breakdown display
                if (priceBreakdown) {
                    priceBreakdown.innerHTML = 'Subtotal: ₹' + subtotal.toFixed(2) + ' | Discount: -₹' + discount.toFixed(2) + ' | Final: ₹' + finalTotal;
                }
            }

            if (subtotalInput && discountInput && finalInput) {
                subtotalInput.addEventListener('input', updatePriceBreakdown);
                discountInput.addEventListener('input', updatePriceBreakdown);
            }
        </script>
    </div>
</body>
</html>
<?php
$stmt_items->close();
?>
