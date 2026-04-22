<?php
session_start();
require_once '../db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit();
}

// Handle order deletion (moved to top to prevent header errors)
if (isset($_GET['delete_order'])) {
    $order_id = $_GET['delete_order'];

    $delete_items_query = "DELETE FROM order_items WHERE order_id = ?";
    if ($stmt_items = $conn->prepare($delete_items_query)) {
        $stmt_items->bind_param('i', $order_id);
        $stmt_items->execute();
    }

    $delete_order_query = "DELETE FROM orders WHERE id = ?";
    if ($stmt_order = $conn->prepare($delete_order_query)) {
        $stmt_order->bind_param('i', $order_id);
        if ($stmt_order->execute()) {
            header("Location: admin_orders.php");
            exit();
        } else {
            // Store error message for display
            $delete_error = "Error deleting the order.";
        }
    }
}

// Fetch all orders
$query = "SELECT o.id AS order_id, o.order_number, o.total_amount, o.discount_amount, o.final_amount, o.status, o.order_date, u.name AS user_name 
          FROM orders o
          JOIN customers u ON o.customer_id = u.id
          ORDER BY o.id DESC";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Manage Orders</title>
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
            margin-bottom: 20px;
            color: #2c3e50;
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
            padding: 12px 15px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background-color:#2a2a2a;
            color: white;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        a.action-link {
            text-decoration: none;
            color: #2980b9;
            font-weight: bold;
        }

        a.action-link:hover {
            text-decoration: underline;
        }

        a.delete-link {
            color: red;
        }

        .message {
            background-color: #dff0d8;
            padding: 10px 15px;
            border-radius: 6px;
            color: #3c763d;
            margin-bottom: 20px;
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

<?php
if ($stmt = $conn->prepare($query)) {
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<h1>All Orders</h1>";
        echo "<table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>User Name</th>
                        <th>Subtotal</th>
                        <th>Discount</th>
                        <th>Final Total</th>
                        <th>Status</th>
                        <th>Order Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>";

        while ($order = $result->fetch_assoc()) {
            echo "<tr>
                    <td>" . htmlspecialchars($order['order_id']) . "</td>
                    <td>" . htmlspecialchars($order['user_name']) . "</td>
                    <td>₹" . number_format($order['total_amount'], 2) . "</td>
                    <td>₹" . number_format($order['discount_amount'], 2) . "</td>
                    <td>₹" . number_format($order['final_amount'], 2) . "</td>
                    <td>" . htmlspecialchars($order['status']) . "</td>
                    <td>" . date('d-m-Y', strtotime($order['order_date'])) . "</td>
                    <td>
                        <a class='action-link' href='edit_order_details.php?order_id=" . $order['order_id'] . "'>Edit</a> |
                        <a class='action-link' href='update_order_status.php?order_id=" . $order['order_id'] . "'>Status</a> |
                        <a class='action-link delete-link' href='admin_orders.php?delete_order=" . $order['order_id'] . "' onclick='return confirm(\"Are you sure you want to delete this order?\")'>Delete</a>
                    </td>
                  </tr>";
        }

        echo "</tbody></table>";
    } else {
        echo "<p class='message'>No orders found.</p>";
    }
} else {
    echo "<p class='message'>Error fetching orders.</p>";
}

// Display delete error if any
if (isset($delete_error)) {
    echo "<p class='message' style='background-color: #f8d7da; color: #721c24;'>$delete_error</p>";
}
?>

    </div>
</body>
</html>
