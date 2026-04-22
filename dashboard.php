<?php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'User');
$profile_picture = '';

// Fetch user profile picture
$stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
if ($user_data && $user_data['profile_picture']) {
    $profile_picture = $user_data['profile_picture'];
}
$stmt->close();

// Basic stats
$stmt = $conn->prepare("SELECT COUNT(*) as cart_count FROM cart WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_count = $stmt->get_result()->fetch_assoc()['cart_count'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as order_count FROM orders o JOIN customers c ON o.customer_id = c.id WHERE c.email = ?");
$user_email = $_SESSION['user_email'] ?? '';
$stmt->bind_param("s", $user_email);
$stmt->execute();
$order_count = $stmt->get_result()->fetch_assoc()['order_count'];
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard { max-width: 900px; margin: 40px auto; background: #fff; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); padding: 30px; }
        .dashboard h2 { margin-bottom: 10px; }
        .user-header { display: flex; align-items: center; gap: 20px; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #eee; }
        .user-profile-pic { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid #ff4d4d; }
        .user-info h2 { margin: 0; }
        .user-info p { margin: 5px 0 0 0; color: #666; }
        .cards { display: flex; flex-wrap: wrap; gap: 20px; }
        .card { flex: 1; min-width: 220px; padding: 20px; border-radius: 10px; background: #fafafa; border: 1px solid #eee; }
        .card h3 { margin-top: 0; }
        .card a { color: #ff4d4d; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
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
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="profile.php">Profile</a></li>
            </ul>
            <div class="nav-buttons">
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </nav>

    <div class="dashboard">
        <div class="user-header">
            <?php if ($profile_picture && file_exists('upload/profile_pictures/' . $profile_picture)): ?>
                <img src="upload/profile_pictures/<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile Picture" class="user-profile-pic">
            <?php else: ?>
                <div style="width: 100px; height: 100px; border-radius: 50%; background: #e9ecef; display: flex; align-items: center; justify-content: center; border: 3px solid #ff4d4d;">
                    <span style="color: #999; font-weight: bold; font-size: 40px;"><?php echo strtoupper(substr($user_name, 0, 1)); ?></span>
                </div>
            <?php endif; ?>
            <div class="user-info">
                <h2>Welcome back, <?php echo $user_name; ?>!</h2>
                <p>Use this page to access your account actions and review your activity.</p>
            </div>
        </div>

        <div class="cards">
            <div class="card">
                <h3>Cart</h3>
                <p>You have <?php echo intval($cart_count); ?> item(s) in your cart.</p>
                <a href="cart.php">View Cart</a>
            </div>
            <div class="card">
                <h3>Orders</h3>
                <p>You have <?php echo intval($order_count); ?> order(s).</p>
                <a href="orders.php">View Orders</a>
            </div>
            <div class="card">
                <h3>Profile</h3>
                <p>Update your profile information and password.</p>
                <a href="profile.php">Edit Profile</a>
            </div>
            <div class="card">
                <h3>Shop</h3>
                <p>Browse the latest products and add to cart.</p>
                <a href="shop.php">Go to Shop</a>
            </div>
        </div>
    </div>
</body>
</html>