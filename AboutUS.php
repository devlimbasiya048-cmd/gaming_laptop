<?php
require_once 'db_connection.php';
session_start();

// Fetch About Us content from database
$sql = "SELECT * FROM page_content WHERE page_slug = 'about' LIMIT 1";
$result = $conn->query($sql);
$page_data = $result->fetch_assoc() ?: ['page_title' => 'About Us', 'page_content' => 'Content loading...'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_data['page_title']); ?> - Gaming PC</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f9fa;
            color: #333;
        }
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 20px;
            text-align: center;
            margin-bottom: 40px;
        }
        .page-header h1 {
            margin: 0;
            font-size: 2.5em;
        }
        .page-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 20px 60px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .page-content {
            padding: 40px;
            line-height: 1.8;
            font-size: 1.1em;
        }
        .page-content p {
            margin: 15px 0;
        }
        .container {
            max-width: 1000px;
            margin: 40px auto;
            background-color: white;
            padding: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">Gaming<span>PC</span></a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="shop.php">Shop</a></li>
                <li><a href="view_offers.php">💰 Offers</a></li>
                <li><a href="cart.php">Cart</a></li>
                <li><a href="wishlist.php">Wishlist</a></li>
                <li><a href="orders.php">My Orders</a></li>
                <li><a href="track_order.php">Track Order</a></li>
                <li><a href="compare_products.php">Compare</a></li>
                <li><a href="AboutUS.php">About Us</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="mission.php">Mission</a></li>
                    <li><a href="VISION.php">Vision</a></li>
                <?php endif; ?>
            </ul>
            <div class="nav-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php" class="dashboard-btn">Dashboard</a>
                    <a href="logout.php" class="logout-btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="login-btn">Login</a>
                    <a href="register.php" class="register-btn">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="page-header">
        <h1><?php echo htmlspecialchars($page_data['page_title']); ?></h1>
    </div>

    <!-- Page Content -->
    <div class="page-container">
        <div class="page-content">
            <?php echo nl2br(htmlspecialchars($page_data['page_content'])); ?>
        </div>
    </div>

    <footer style="text-align: center; padding: 30px; background: #222; color: #fff; margin-top: 60px;">
        <p>&copy; 2026 Gaming PC. All rights reserved.</p>
    </footer>
</body>
</html>
