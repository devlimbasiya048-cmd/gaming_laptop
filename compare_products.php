<?php
session_start();
require_once 'db_connection.php';

// Initialize compare session if not exists
if (!isset($_SESSION['compare_products'])) {
    $_SESSION['compare_products'] = [];
}

// Handle add to compare
if (isset($_GET['add']) && is_numeric($_GET['add'])) {
    $product_id = intval($_GET['add']);

    // Check if product exists
    $stmt = $conn->prepare("SELECT id, name FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        if (!in_array($product_id, $_SESSION['compare_products'])) {
            if (count($_SESSION['compare_products']) < 4) {
                $_SESSION['compare_products'][] = $product_id;
                $message = '"' . $product['name'] . '" has been added to comparison!';
                $message_type = 'success';
            } else {
                $message = 'You can compare up to 4 products at once.';
                $message_type = 'warning';
            }
        } else {
            $message = 'This product is already in your comparison list.';
            $message_type = 'info';
        }
    } else {
        $message = 'Product not found.';
        $message_type = 'error';
    }
    $stmt->close();

    // Redirect back to avoid re-adding on refresh
    header("Location: compare_products.php");
    exit();
}

// Handle remove from compare
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $product_id = intval($_GET['remove']);
    $_SESSION['compare_products'] = array_diff($_SESSION['compare_products'], [$product_id]);

    // Redirect back to avoid re-removing on refresh
    header("Location: compare_products.php");
    exit();
}

// Handle clear all
if (isset($_GET['clear'])) {
    $_SESSION['compare_products'] = [];
    $message = 'All products have been removed from comparison.';
    $message_type = 'info';
    header("Location: compare_products.php");
    exit();
}

// Get products for comparison
$compare_products = [];
if (!empty($_SESSION['compare_products'])) {
    $placeholders = str_repeat('?,', count($_SESSION['compare_products']) - 1) . '?';
    $query = "SELECT p.id, p.name, p.price, p.image, p.description, p.created_at,
                     c.name as category_name,
                     COALESCE(AVG(r.rating), 0) as avg_rating,
                     COUNT(r.id) as review_count
              FROM products p
              LEFT JOIN categories c ON p.category_id = c.id
              LEFT JOIN product_reviews r ON p.id = r.product_id
              WHERE p.id IN ($placeholders)
              GROUP BY p.id";

    $stmt = $conn->prepare($query);
    $stmt->bind_param(str_repeat('i', count($_SESSION['compare_products'])), ...$_SESSION['compare_products']);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($product = $result->fetch_assoc()) {
        $compare_products[] = $product;
    }
    $stmt->close();
}

// Check if original_price column exists for discount display
$hasOriginalPrice = false;
$columnCheck = $conn->query("SHOW COLUMNS FROM products LIKE 'original_price'");
if ($columnCheck && $columnCheck->num_rows > 0) {
    $hasOriginalPrice = true;

    // If we have products to compare, get their original prices
    if (!empty($compare_products)) {
        $product_ids = array_column($compare_products, 'id');
        $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
        $price_query = "SELECT id, original_price FROM products WHERE id IN ($placeholders)";

        $price_stmt = $conn->prepare($price_query);
        $price_stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
        $price_stmt->execute();
        $price_result = $price_stmt->get_result();

        $original_prices = [];
        while ($price_row = $price_result->fetch_assoc()) {
            $original_prices[$price_row['id']] = $price_row['original_price'];
        }

        // Add original prices to products
        foreach ($compare_products as &$product) {
            $product['original_price'] = $original_prices[$product['id']] ?? null;
        }
        $price_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compare Products - GamingLaptop</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .compare-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 20px;
        }

        .compare-container h1 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 30px;
            font-size: 2.5rem;
            font-weight: 700;
        }

        .empty-compare {
            text-align: center;
            padding: 80px 20px;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .empty-compare h2 {
            color: #666;
            margin-bottom: 20px;
            font-size: 1.5rem;
        }

        .empty-compare p {
            color: #999;
            margin-bottom: 30px;
            font-size: 1.1rem;
        }

        .empty-compare a {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .empty-compare a:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102,126,234,0.4);
        }

        .compare-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }

        .compare-count {
            font-size: 1.1rem;
            color: #666;
            font-weight: 500;
        }

        .compare-actions {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102,126,234,0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: #fff;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(220,53,69,0.4);
        }

        .compare-table {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .compare-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .compare-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 20px 15px;
            text-align: center;
            font-weight: 700;
            font-size: 1rem;
            position: relative;
        }

        .compare-table td {
            padding: 20px 15px;
            text-align: center;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }

        .compare-table tr:nth-child(even) {
            background: #f8f9fa;
        }

        .product-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            margin: 0 auto 10px;
            display: block;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .product-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .product-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #e74c3c;
            margin-bottom: 5px;
        }

        .original-price {
            text-decoration: line-through;
            color: #999;
            font-size: 1rem;
            margin-bottom: 5px;
        }

        .discount-badge {
            background: #e74c3c;
            color: #fff;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 10px;
        }

        .rating-stars {
            color: #ffc107;
            font-size: 1.1rem;
            margin-bottom: 5px;
        }

        .review-count {
            color: #666;
            font-size: 0.9rem;
        }

        .category-badge {
            background: #667eea;
            color: #fff;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
            margin-bottom: 10px;
        }

        .product-description {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.4;
            max-height: 80px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .remove-btn {
            background: #dc3545;
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            cursor: pointer;
            font-size: 1.2rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            position: absolute;
            top: 10px;
            right: 10px;
            opacity: 0.8;
            transition: all 0.3s ease;
        }

        .remove-btn:hover {
            opacity: 1;
            transform: scale(1.1);
        }

        .compare-limit {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
            border: 1px solid #ffeaa7;
        }

        @media (max-width: 768px) {
            .compare-container {
                margin: 15px;
                padding: 10px;
            }

            .compare-container h1 {
                font-size: 2rem;
            }

            .compare-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .compare-table {
                overflow-x: auto;
            }

            .compare-table table {
                min-width: 600px;
            }

            .product-image {
                width: 80px;
                height: 80px;
            }

            .compare-actions {
                flex-wrap: wrap;
                justify-content: center;
            }
        }

        .message {
            border-left: 4px solid;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border-left-color: #28a745;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left-color: #dc3545;
        }

        .message.warning {
            background: #fff3cd;
            color: #856404;
            border-left-color: #ffc107;
        }

        .message.info {
            background: #d1ecf1;
            color: #0c5460;
            border-left-color: #17a2b8;
        }
    </style>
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
                <li><a href="compare_products.php">Compare<?php echo (!empty($_SESSION['compare_products'])) ? ' (' . count($_SESSION['compare_products']) . ')' : ''; ?></a></li>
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

    <div class="compare-container">
        <h1>🔍 Compare Products</h1>

        <?php if (isset($message)): ?>
            <div class="message <?php echo $message_type; ?>" style="max-width: 600px; margin: 0 auto 20px; padding: 15px; border-radius: 8px; text-align: center; font-weight: 500;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($compare_products)): ?>
            <div class="empty-compare">
                <h2>No Products to Compare</h2>
                <p>Add products to compare their features side by side</p>
                <a href="shop.php">Browse Products</a>
            </div>
        <?php else: ?>
            <div class="compare-header">
                <div class="compare-count">
                    Comparing <?php echo count($compare_products); ?> product<?php echo count($compare_products) > 1 ? 's' : ''; ?>
                </div>
                <div class="compare-actions">
                    <a href="shop.php" class="btn btn-primary">Add More Products</a>
                    <a href="compare_products.php?clear=1" class="btn btn-danger" onclick="return confirm('Are you sure you want to clear all products from comparison?')">Clear All</a>
                </div>
            </div>

            <?php if (count($_SESSION['compare_products']) >= 4): ?>
                <div class="compare-limit">
                    ⚠️ You can compare up to 4 products at once. Remove some products to add more.
                </div>
            <?php endif; ?>

            <div class="compare-table">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <?php foreach ($compare_products as $product): ?>
                                <th>
                                    <?php echo htmlspecialchars($product['name']); ?>
                                    <a href="compare_products.php?remove=<?php echo $product['id']; ?>" class="remove-btn" title="Remove from comparison">×</a>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Image</strong></td>
                            <?php foreach ($compare_products as $product): ?>
                                <td>
                                    <img src="upload/<?php echo htmlspecialchars($product['image'] ?? 'default.jpg'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <td><strong>Price</strong></td>
                            <?php foreach ($compare_products as $product): ?>
                                <td>
                                    <?php if ($hasOriginalPrice && $product['original_price'] && $product['original_price'] > $product['price']): ?>
                                        <div class="original-price">₹<?php echo number_format($product['original_price']); ?>/-</div>
                                        <div class="product-price">₹<?php echo number_format($product['price']); ?>/-</div>
                                        <?php
                                        $discount = round((($product['original_price'] - $product['price']) / $product['original_price']) * 100);
                                        ?>
                                        <div class="discount-badge"><?php echo $discount; ?>% OFF</div>
                                    <?php else: ?>
                                        <div class="product-price">₹<?php echo number_format($product['price']); ?>/-</div>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <td><strong>Category</strong></td>
                            <?php foreach ($compare_products as $product): ?>
                                <td>
                                    <span class="category-badge"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></span>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <td><strong>Rating</strong></td>
                            <?php foreach ($compare_products as $product): ?>
                                <td>
                                    <div class="rating-stars">
                                        <?php
                                        $rating = round($product['avg_rating']);
                                        echo str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
                                        ?>
                                    </div>
                                    <div class="review-count">
                                        <?php echo $product['review_count']; ?> review<?php echo $product['review_count'] != 1 ? 's' : ''; ?>
                                    </div>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <td><strong>Description</strong></td>
                            <?php foreach ($compare_products as $product): ?>
                                <td>
                                    <div class="product-description">
                                        <?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 150)); ?>
                                        <?php if (strlen($product['description'] ?? '') > 150): ?>...<?php endif; ?>
                                    </div>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <td><strong>Actions</strong></td>
                            <?php foreach ($compare_products as $product): ?>
                                <td>
                                    <a href="viewdetails.php?id=<?php echo $product['id']; ?>" class="btn btn-primary" style="margin-bottom: 8px; display: block;">View Details</a>
                                    <a href="add_to_cart.php?product_id=<?php echo $product['id']; ?>" class="btn btn-primary">Add to Cart</a>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>