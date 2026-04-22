<?php
session_start();
require_once '../db_connection.php'; // Include your DB connection file

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Dashboard aggregates
$usersCount = 0;
$productsCount = 0;
$ordersCount = 0;
$messagesCount = 0;
$unreadMessagesCount = 0;

$result = $conn->query("SELECT COUNT(*) AS total_users FROM users");
if ($row = $result->fetch_assoc()) {
    $usersCount = $row['total_users'];
}
$result = $conn->query("SELECT COUNT(*) AS total_products FROM products");
if ($row = $result->fetch_assoc()) {
    $productsCount = $row['total_products'];
}
$result = $conn->query("SELECT COUNT(*) AS total_orders FROM orders");
if ($row = $result->fetch_assoc()) {
    $ordersCount = $row['total_orders'];
}
$result = $conn->query("SELECT COUNT(*) AS total_messages FROM contact_messages");
if ($row = $result->fetch_assoc()) {
    $messagesCount = $row['total_messages'];
}
$result = $conn->query("SELECT COUNT(*) AS unread_messages FROM contact_messages WHERE is_read = 0");
if ($row = $result->fetch_assoc()) {
    $unreadMessagesCount = $row['unread_messages'];
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f4f4f4;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background-color: #2a2a2a;
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px 0;
        }

        .sidebar h2 {
            margin-bottom: 20px;
        }

        .sidebar a {
            color: white;
            text-decoration: none;
            width: 100%;
            padding: 10px 20px;
            text-align: left;
            margin-bottom: 10px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .sidebar a:hover {
            background-color:#2a2a2a;
        }

        /* .sidebar a.active {
            /* background-color: ; */

        /* Main Content */
        .main-content {
            flex-grow: 1;
            padding: 20px;
        }

        .main-content h1 {
            margin-bottom: 20px;
        }

        /* Header */
        .header {
            width: 100%;
            background-color: #2a2a2a;
            color: white;
            padding: 15px 20px;
            position: fixed;
            top: 0;
            left: 250px;
            z-index: 1000;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            font-size: 1.5em;
        }

        .content {
            margin-top: 60px; /* To avoid content hiding under header */
        }
    </style>
</head>
<body>

    <div class="sidebar">
    <h2>Admin Panel</h2>
    <a href="admin_dashboard.php" class="active">Dashboard</a>
    <a href="admin_profile.php">Profile</a>
    <a href="manage_users.php">Manage Users</a>
    <a href="manage_admin_users.php">Manage Admins</a>
    <a href="manage_product.php">Manage Products</a>
    <a href="manage_offers.php">🎉 Offers</a>
    <a href="admin_orders.php">Orders</a>
    <a href="manage_customers.php">Manage Customers</a>
    <a href="manage_sliders.php">Manage Sliders</a>
    <hr style="width: 80%; margin: 15px 0; border: none; border-top: 1px solid #555;">
    <a href="manage_pages.php">Manage Pages</a>
    <a href="view_contact_messages.php">Contact Messages</a>
    <a href="manage_settings.php">Site Settings</a>
    <hr style="width: 80%; margin: 15px 0; border: none; border-top: 1px solid #555;">
    <a href="logout.php">Logout</a>
</div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Welcome to the Admin Dashboard</h1>
        </div>
        <div class="content">
            <h1>Dashboard</h1>
            <p>Here you can manage all aspects of the website, such as users, products, orders, and settings.</p>
            <div style="display:flex;gap:20px;margin-top:20px;flex-wrap:wrap;">
                <div style="background:#fff;padding:18px;border-radius:8px;box-shadow:0 0 10px rgba(0,0,0,0.08);width:220px;">
                    <h3>Users</h3>
                    <p style="font-size:2rem;"><?= intval($usersCount) ?></p>
                </div>
                <div style="background:#fff;padding:18px;border-radius:8px;box-shadow:0 0 10px rgba(0,0,0,0.08);width:220px;">
                    <h3>Products</h3>
                    <p style="font-size:2rem;"><?= intval($productsCount) ?></p>
                </div>
                <div style="background:#fff;padding:18px;border-radius:8px;box-shadow:0 0 10px rgba(0,0,0,0.08);width:220px;">
                    <h3>Orders</h3>
                    <p style="font-size:2rem;"><?= intval($ordersCount) ?></p>
                </div>
                <div style="background:#fff;padding:18px;border-radius:8px;box-shadow:0 0 10px rgba(0,0,0,0.08);width:220px;">
                    <h3>Contact Messages</h3>
                    <p style="font-size:2rem;"><?= intval($messagesCount) ?></p>
                    <?php if ($unreadMessagesCount > 0): ?>
                        <p style="color: #ff9800; font-weight: bold;"><?= $unreadMessagesCount ?> Unread</p>
                    <?php endif; ?>
                </div>
            </div>
            <div style="margin-top: 30px;">
                <h3>Quick Actions</h3>
                <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-top: 15px;">
                    <a href="manage_pages.php" style="padding: 15px 25px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; transition: 0.3s;" onmouseover="this.style.background='#5568d3'" onmouseout="this.style.background='#667eea'">📝 Manage Pages</a>
                    <a href="view_contact_messages.php" style="padding: 15px 25px; background: #4caf50; color: white; text-decoration: none; border-radius: 5px; transition: 0.3s;" onmouseover="this.style.background='#45a049'" onmouseout="this.style.background='#4caf50'">✉️ View Messages</a>
                    <a href="manage_settings.php" style="padding: 15px 25px; background: #ff9800; color: white; text-decoration: none; border-radius: 5px; transition: 0.3s;" onmouseover="this.style.background='#e68900'" onmouseout="this.style.background='#ff9800'">⚙️ Site Settings</a>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
