<?php
session_start();
require_once 'db_connection.php';

// Get product ID from query string
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$product = null;

if ($product_id > 0) {
    $stmt = $conn->prepare("SELECT name, description, price, image FROM products WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
    }
    $stmt->close();
}

$avg_rating = 0;
$review_count = 0;
$reviews = [];
if ($product) {
    $avg_stmt = $conn->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS review_count FROM product_reviews WHERE product_id = ?");
    $avg_stmt->bind_param("i", $product_id);
    $avg_stmt->execute();
    $avg_result = $avg_stmt->get_result();
    if ($avg = $avg_result->fetch_assoc()) {
        $avg_rating = $avg['avg_rating'] ? round((float)$avg['avg_rating'], 1) : 0;
        $review_count = $avg['review_count'];
    }
    $avg_stmt->close();

    $reviews_stmt = $conn->prepare("SELECT r.rating, r.review, r.created_at, c.name FROM product_reviews r LEFT JOIN customers c ON r.customer_id = c.id WHERE r.product_id = ? ORDER BY r.created_at DESC LIMIT 5");
    $reviews_stmt->bind_param("i", $product_id);
    $reviews_stmt->execute();
    $reviews_result = $reviews_stmt->get_result();
    while ($rev = $reviews_result->fetch_assoc()) {
        $reviews[] = $rev;
    }
    $reviews_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Details</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .details-container { max-width: 600px; margin: 50px auto; background: #fff; border-radius: 10px; box-shadow: 0 5px 15px #0001; padding: 30px; }
        .details-img { width: 100%; max-height: 300px; object-fit: contain; border-radius: 8px; margin-bottom: 20px; }
        .details-title { font-size: 2rem; margin-bottom: 10px; color: #222; }
        .details-price { color: red; font-size: 1.3rem; font-weight: bold; margin-bottom: 18px; }
        .details-desc { font-size: 1.1rem; color: #444; margin-bottom: 20px; }
        .back-link { display: inline-block; margin-top: 20px; color: #ff4d4d; text-decoration: none; font-weight: 500; }
        .back-link:hover { text-decoration: underline; }
    </style>
    <script>
        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('wishlist') === 'added') {
                showMessage('Product added to wishlist!', 'success');
            }
            if (urlParams.get('wishlist') === 'exists') {
                showMessage('Product is already in your wishlist!', 'info');
            }
            if (urlParams.get('wishlist') === 'error') {
                showMessage('Error adding to wishlist. Please try again.', 'error');
            }
        };

        function showMessage(text, type) {
            const messageDiv = document.createElement('div');
            messageDiv.className = 'wishlist-message ' + type;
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
            }, 3000);
        }
    </script>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">Gaming<span>Laptop</span></a>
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
    <div class="details-container">
        <?php if ($product): ?>
            <img src="upload/<?php echo htmlspecialchars($product['image']); ?>" alt="Product Image" class="details-img">
            <div class="details-title"><?php echo htmlspecialchars($product['name']); ?></div>
            <div class="details-rating" style="margin-bottom:12px; font-size:0.95rem; color:#555;">
                <?php if ($review_count > 0): ?>
                    <strong><?php echo $avg_rating; ?>/5</strong> from <?php echo $review_count; ?> review<?php echo $review_count != 1 ? 's' : ''; ?>
                    <span style="margin-left:10px;color:#ffb400;">
                        <?php echo str_repeat('★', round($avg_rating)); ?><?php echo str_repeat('☆', 5 - round($avg_rating)); ?>
                    </span>
                <?php else: ?>
                    <strong>No reviews yet</strong>
                <?php endif; ?>
            </div>
            <div class="details-price">₹<?php echo number_format($product['price']); ?>/-</div>
            <div class="details-desc"><?php echo htmlspecialchars($product['description']); ?></div>
            <?php if (!empty($reviews)): ?>
                <div class="product-review-list" style="margin-top:20px; text-align:left;">
                    <h3 style="margin-bottom:16px;">Customer Reviews</h3>
                    <?php foreach ($reviews as $revItem): ?>
                        <div style="padding:16px; border:1px solid #eee; border-radius:8px; margin-bottom:12px; background:#fafafa;">
                            <div style="font-size:0.95rem; color:#333; font-weight:600; margin-bottom:6px;">
                                <?php echo htmlspecialchars($revItem['name'] ?: 'Customer'); ?> · <?php echo str_repeat('★', $revItem['rating']) . str_repeat('☆', 5 - $revItem['rating']); ?>
                            </div>
                            <div style="color:#555; white-space:pre-wrap; margin-bottom:6px;">
                                <?php echo htmlspecialchars($revItem['review']); ?>
                            </div>
                            <div style="font-size:0.85rem; color:#888;"><?php echo date('M d, Y', strtotime($revItem['created_at'])); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div style="margin-top:18px; text-align:center; display:flex; gap:15px; justify-content:center; flex-wrap:wrap;">
                <form method="post" action="add_to_cart.php" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                    <button type="submit" style="padding:12px 25px; background:#333; color:#fff; border:none; border-radius:5px; font-size:1rem; font-weight:500; cursor:pointer;">Add to Cart</button>
                </form>
                <?php if (isset($_SESSION['user_id'])): ?>
                <form method="post" action="add_to_wishlist.php" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                    <input type="hidden" name="return_url" value="viewdetails.php?id=<?php echo $product_id; ?>">
                    <button type="submit" style="padding:12px 25px; background:#e74c3c; color:#fff; border:none; border-radius:5px; font-size:1rem; font-weight:500; cursor:pointer;">❤️ Add to Wishlist</button>
                </form>
                <?php endif; ?>
                <a href="compare_products.php?add=<?php echo $product_id; ?>" style="padding:12px 25px; background:#667eea; color:#fff; border:none; border-radius:5px; font-size:1rem; font-weight:500; text-decoration:none; display:inline-block;">🔍 Add to Compare</a>
            </div>
        <?php else: ?>
            <p>Product not found.</p>
        <?php endif; ?>
        <!-- <a href="shop.php" class="back-link">&larr; Back to Shop</a> -->
    </div>
</body>
</html>
