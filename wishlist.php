<?php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle remove from wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_wishlist_id'])) {
    $remove_wishlist_id = intval($_POST['remove_wishlist_id']);
    $user_id = $_SESSION['user_id'];

    // Check if wishlist table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'wishlist'");
    if ($table_check->num_rows == 0) {
        header('Location: wishlist.php?error=table_not_found');
        exit();
    }

    $stmt_remove = $conn->prepare("DELETE FROM wishlist WHERE id = ? AND user_id = ?");
    $stmt_remove->bind_param("ii", $remove_wishlist_id, $user_id);
    $stmt_remove->execute();
    $stmt_remove->close();
    header('Location: wishlist.php?removed=1');
    exit();
}

// Handle move to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['move_to_cart_id'])) {
    $wishlist_id = intval($_POST['move_to_cart_id']);
    $user_id = $_SESSION['user_id'];

    // Check if wishlist table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'wishlist'");
    if ($table_check->num_rows == 0) {
        header('Location: wishlist.php?error=table_not_found');
        exit();
    }

    // Get product_id from wishlist
    $stmt_get = $conn->prepare("SELECT product_id FROM wishlist WHERE id = ? AND user_id = ?");
    $stmt_get->bind_param("ii", $wishlist_id, $user_id);
    $stmt_get->execute();
    $result_get = $stmt_get->get_result();

    if ($row = $result_get->fetch_assoc()) {
        $product_id = $row['product_id'];

        // Check if product already in cart
        $stmt_cart = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt_cart->bind_param("ii", $user_id, $product_id);
        $stmt_cart->execute();
        $result_cart = $stmt_cart->get_result();

        if ($cart_row = $result_cart->fetch_assoc()) {
            // Update quantity
            $cart_id = $cart_row['id'];
            $quantity = $cart_row['quantity'] + 1;
            $update_stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $update_stmt->bind_param("ii", $quantity, $cart_id);
            $update_stmt->execute();
            $update_stmt->close();
        } else {
            // Insert new cart item
            $insert_stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
            $insert_stmt->bind_param("ii", $user_id, $product_id);
            $insert_stmt->execute();
            $insert_stmt->close();
        }

        // Remove from wishlist
        $stmt_remove = $conn->prepare("DELETE FROM wishlist WHERE id = ? AND user_id = ?");
        $stmt_remove->bind_param("ii", $wishlist_id, $user_id);
        $stmt_remove->execute();
        $stmt_remove->close();

        header('Location: wishlist.php?moved=1');
        exit();
    }
    $stmt_get->close();
}

$user_id = $_SESSION['user_id'];

// Check if wishlist table exists, if not, create it
$table_check = $conn->query("SHOW TABLES LIKE 'wishlist'");
if ($table_check->num_rows == 0) {
    // Create wishlist table
    $create_wishlist = "CREATE TABLE IF NOT EXISTS wishlist (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        UNIQUE KEY unique_wishlist (user_id, product_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    if ($conn->query($create_wishlist) === TRUE) {
        // Table created successfully, continue
    } else {
        // Handle error
        $error_message = "Error creating wishlist table: " . $conn->error;
    }
}

if (!isset($error_message)) {
    $stmt = $conn->prepare("
        SELECT w.id, p.name, p.price, p.image, p.id as product_id
        FROM wishlist w
        JOIN products p ON w.product_id = p.id
        WHERE w.user_id = ?
        ORDER BY w.added_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - Gaming Laptop Store</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .wishlist-container {
            max-width: 1200px;
            margin: 60px auto;
            padding: 20px;
        }

        .wishlist-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .wishlist-header h1 {
            color: #333;
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .wishlist-item {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .wishlist-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .wishlist-item img {
            width: 100%;
            height: 200px;
            object-fit: contain;
            padding: 15px;
        }

        .wishlist-item-content {
            padding: 20px;
        }

        .wishlist-item h3 {
            font-size: 1.2em;
            margin-bottom: 10px;
            color: #333;
        }

        .wishlist-item .price {
            font-size: 1.3em;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 15px;
        }

        .wishlist-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .wishlist-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s ease;
        }

        .move-to-cart-btn {
            background: #28a745;
            color: white;
        }

        .move-to-cart-btn:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .remove-btn {
            background: #dc3545;
            color: white;
        }

        .remove-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .view-details-btn {
            background: #667eea;
            color: white;
            display: inline-block;
            margin-bottom: 10px;
            width: 100%;
        }

        .view-details-btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        .empty-wishlist {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-wishlist h2 {
            font-size: 2em;
            margin-bottom: 20px;
        }

        .empty-wishlist p {
            font-size: 1.1em;
            margin-bottom: 30px;
        }

        .shop-now-btn {
            display: inline-block;
            padding: 15px 30px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            transition: background 0.3s ease;
        }

        .shop-now-btn:hover {
            background: #5568d3;
        }

        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
            text-align: center;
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

        @media (max-width: 768px) {
            .wishlist-grid {
                grid-template-columns: 1fr;
            }

            .wishlist-actions {
                flex-direction: column;
            }

            .wishlist-btn {
                margin-bottom: 5px;
            }
        }
    </style>
    <script>
        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('added')) {
                showMessage('Product added to wishlist!', 'success');
            }
            if (urlParams.get('exists')) {
                showMessage('Product is already in your wishlist!', 'error');
            }
            if (urlParams.get('removed')) {
                showMessage('Product removed from wishlist!', 'success');
            }
            if (urlParams.get('moved')) {
                showMessage('Product moved to cart!', 'success');
            }
            if (urlParams.get('error')) {
                if (urlParams.get('error') === 'table_not_found') {
                    showMessage('Database table not found. Please refresh the page.', 'error');
                } else {
                    showMessage('An error occurred. Please try again.', 'error');
                }
            }
        };

        function showMessage(text, type) {
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message ' + type;
            messageDiv.textContent = text;
            messageDiv.style.position = 'fixed';
            messageDiv.style.top = '20px';
            messageDiv.style.right = '20px';
            messageDiv.style.zIndex = '1000';
            messageDiv.style.maxWidth = '300px';
            messageDiv.style.padding = '15px';
            messageDiv.style.borderRadius = '5px';
            messageDiv.style.fontWeight = '500';

            if (type === 'success') {
                messageDiv.style.backgroundColor = '#d4edda';
                messageDiv.style.color = '#155724';
                messageDiv.style.border = '1px solid #c3e6cb';
            } else if (type === 'error') {
                messageDiv.style.backgroundColor = '#f8d7da';
                messageDiv.style.color = '#721c24';
                messageDiv.style.border = '1px solid #f5c6cb';
            } else if (type === 'info') {
                messageDiv.style.backgroundColor = '#d1ecf1';
                messageDiv.style.color = '#0c5460';
                messageDiv.style.border = '1px solid #bee5eb';
            }

            document.body.appendChild(messageDiv);
            setTimeout(() => {
                messageDiv.remove();
            }, 5000);
        }
    </script>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">Gaming<span>PC</span></a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="shop.php">Shop</a></li>
                <li><a href="view_offers.php">💰 Offers</a></li>
                <li><a href="cart.php">Cart</a></li>
                <li><a href="wishlist.php" class="active">Wishlist</a></li>
                <li><a href="orders.php">My Orders</a></li>
                <li><a href="track_order.php">Track Order</a></li>
                <li><a href="compare_products.php">Compare</a></li>
                <li><a href="AboutUS.php">About Us</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="profile.php">Profile</a></li>
                <?php endif; ?>
            </ul>
            <div class="nav-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="logout.php" class="logout-btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="login-btn">Login</a>
                    <a href="register.php" class="register-btn">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="wishlist-container">
        <div class="wishlist-header">
            <h1>My Wishlist</h1>
            <p>Products you've saved for later</p>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="empty-wishlist">
                <h2>Database Error</h2>
                <p><?php echo htmlspecialchars($error_message); ?></p>
                <a href="shop.php" class="shop-now-btn">Go to Shop</a>
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'table_not_found'): ?>
            <div class="empty-wishlist">
                <h2>Database Setup Required</h2>
                <p>The wishlist feature needs to be set up. Please try refreshing the page or contact support.</p>
                <a href="javascript:location.reload()" class="shop-now-btn">Refresh Page</a>
            </div>
        <?php elseif (!isset($result) || $result->num_rows == 0): ?>
            <div class="empty-wishlist">
                <h2>Your wishlist is empty</h2>
                <p>Start adding products you love to your wishlist!</p>
                <a href="shop.php" class="shop-now-btn">Shop Now</a>
            </div>
        <?php else: ?>
            <div class="wishlist-grid">
                <?php while ($item = $result->fetch_assoc()): ?>
                    <div class="wishlist-item">
                        <img src="upload/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <div class="wishlist-item-content">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <div class="price">₹<?php echo number_format($item['price']); ?>/-</div>

                            <a href="viewdetails.php?id=<?php echo $item['product_id']; ?>" class="wishlist-btn view-details-btn">View Details</a>

                            <div class="wishlist-actions">
                                <form method="post" style="flex: 1;">
                                    <input type="hidden" name="move_to_cart_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="wishlist-btn move-to-cart-btn">Move to Cart</button>
                                </form>
                                <form method="post" style="flex: 1;">
                                    <input type="hidden" name="remove_wishlist_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="wishlist-btn remove-btn" onclick="return confirm('Remove this item from your wishlist?')">Remove</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

<?php
if (isset($stmt)) {
    $stmt->close();
}
$conn->close();
?>