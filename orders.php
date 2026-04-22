<?php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
// Find corresponding customer id by logged-in user's email (if available)
$customer_id = null;
$user_email = $_SESSION['user_email'] ?? '';
if ($user_email) {
    $stmt_c = $conn->prepare("SELECT id FROM customers WHERE email = ? LIMIT 1");
    $stmt_c->bind_param("s", $user_email);
    $stmt_c->execute();
    $res_c = $stmt_c->get_result();
    if ($rc = $res_c->fetch_assoc()) {
        $customer_id = $rc['id'];
    }
    $stmt_c->close();
}

// Ensure review table exists
$table_check = $conn->query("SHOW TABLES LIKE 'product_reviews'");
if ($table_check && $table_check->num_rows == 0) {
    $create_reviews = "CREATE TABLE IF NOT EXISTS product_reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        customer_id INT NOT NULL,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        rating TINYINT NOT NULL,
        review TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_review (user_id, order_id, product_id),
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $conn->query($create_reviews);
}

$review_message = '';
$review_message_type = '';

// Handle cancel order request
$cancel_message = '';
$cancel_message_type = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $order_id_to_cancel = intval($_POST['cancel_order']);
    
    if ($customer_id) {
        // Verify order belongs to customer
        $verify_stmt = $conn->prepare("SELECT status FROM orders WHERE id = ? AND customer_id = ? LIMIT 1");
        $verify_stmt->bind_param("ii", $order_id_to_cancel, $customer_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        $order_to_cancel = $verify_result->fetch_assoc();
        $verify_stmt->close();
        
        if ($order_to_cancel) {
            $current_status = $order_to_cancel['status'];
            
            // Check if order can be cancelled (only Pending, Processing, Shipped)
            if (in_array($current_status, ['Pending', 'Processing', 'Shipped'])) {
                $cancel_stmt = $conn->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?");
                $cancel_stmt->bind_param("i", $order_id_to_cancel);
                
                if ($cancel_stmt->execute()) {
                    $cancel_message = 'Order has been cancelled successfully!';
                    $cancel_message_type = 'success';
                } else {
                    $cancel_message = 'Failed to cancel order. Please try again.';
                    $cancel_message_type = 'error';
                }
                $cancel_stmt->close();
            }
        } else {
            $cancel_message = 'Order not found.';
            $cancel_message_type = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_submit'])) {
    $review_order_id = intval($_POST['order_id']);
    $review_product_id = intval($_POST['product_id']);
    $rating = intval($_POST['rating']);
    $review_text = trim($_POST['review_text']);

    if ($customer_id && in_array($rating, [1,2,3,4,5]) && $review_text !== '') {
        // Confirm order belongs to customer and is completed/delivered
        $status_stmt = $conn->prepare("SELECT status FROM orders WHERE id = ? AND customer_id = ? LIMIT 1");
        $status_stmt->bind_param("ii", $review_order_id, $customer_id);
        $status_stmt->execute();
        $status_result = $status_stmt->get_result();
        $order_status = $status_result->fetch_assoc()['status'] ?? '';
        $status_stmt->close();

        if (in_array($order_status, ['Completed', 'Delivered'])) {
            $check_stmt = $conn->prepare("SELECT id FROM product_reviews WHERE user_id = ? AND order_id = ? AND product_id = ?");
            $check_stmt->bind_param("iii", $user_id, $review_order_id, $review_product_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            if ($check_result->num_rows === 0) {
                $insert_review = $conn->prepare("INSERT INTO product_reviews (user_id, customer_id, order_id, product_id, rating, review) VALUES (?, ?, ?, ?, ?, ?)");
                $insert_review->bind_param("iiiiis", $user_id, $customer_id, $review_order_id, $review_product_id, $rating, $review_text);
                if ($insert_review->execute()) {
                    $review_message = 'Thank you! Your review has been submitted.';
                    $review_message_type = 'success';
                } else {
                    $review_message = 'Unable to submit review, please try again.';
                    $review_message_type = 'error';
                }
                $insert_review->close();
            } else {
                $review_message = 'You have already reviewed this product for this order.';
                $review_message_type = 'info';
            }
            $check_stmt->close();
        } else {
            $review_message = 'Reviews can only be submitted for completed or delivered orders.';
            $review_message_type = 'error';
        }
    } else {
        $review_message = 'Please enter a rating and review text.';
        $review_message_type = 'error';
    }
}

// Check if delivery columns exist in customers table
$columns_exist = false;
$check_cols = $conn->query("SHOW COLUMNS FROM customers LIKE 'mobile'");
if ($check_cols && $check_cols->num_rows > 0) {
    $columns_exist = true;
}

if ($customer_id) {
    // Check whether the optional user_coupons table exists before joining it
    $has_user_coupons = false;
    $check_user_coupons = $conn->query("SHOW TABLES LIKE 'user_coupons'");
    if ($check_user_coupons && $check_user_coupons->num_rows > 0) {
        $has_user_coupons = true;
    }

    $coupon_select = "'' AS coupon_code";
    $coupon_join = "";
    if ($has_user_coupons) {
        $coupon_select = "cc.code AS coupon_code";
        $coupon_join = "LEFT JOIN user_coupons uc ON uc.order_id = o.id
                  LEFT JOIN coupon_codes cc ON uc.coupon_id = cc.id";
    }

    // Build query based on whether delivery columns exist
    if ($columns_exist) {
            $query = "SELECT o.id AS order_id, o.order_number, o.total_amount, o.discount_amount, o.final_amount, o.status, o.order_date, 
                         o.tracking_number, o.carrier, o.estimated_delivery, o.shipped_date,
                         c.name, c.email, COALESCE(c.mobile, '') AS mobile, c.address, 
                         COALESCE(c.pin, '') AS pin, COALESCE(c.city, '') AS city, 
                         COALESCE(c.state, '') AS state,
                         $coupon_select
                  FROM orders o
                  JOIN customers c ON o.customer_id = c.id
                  $coupon_join
                  WHERE o.customer_id = ?
                  ORDER BY o.order_date DESC";
        } else {
            $query = "SELECT o.id AS order_id, o.order_number, o.total_amount, o.discount_amount, o.final_amount, o.status, o.order_date, 
                         o.tracking_number, o.carrier, o.estimated_delivery, o.shipped_date,
                         c.name, c.email, '' AS mobile, c.address, '' AS pin, '' AS city, '' AS state,
                         $coupon_select
                  FROM orders o
                  JOIN customers c ON o.customer_id = c.id
                  $coupon_join
                  WHERE o.customer_id = ?
                  ORDER BY o.order_date DESC";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // No customer mapped - no orders
    $result = (object) ['num_rows' => 0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { background-color: #f8f9fa; }
        
        .orders-container { 
            max-width: 1100px; 
            margin: 40px auto; 
            padding: 20px;
            width: 100%;
            display: flex;
            flex-direction: column;
        }

        .orders-container h2 {
            font-size: 2rem;
            margin-bottom: 30px;
            color: #2c3e50;
            font-weight: 700;
        }

        .order-item { 
            border: none;
            border-radius: 12px; 
            padding: 0;
            margin-bottom: 25px; 
            background: #fff;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            transition: box-shadow 0.3s ease;
            overflow: hidden;
            width: 100%;
            display: flex;
            flex-direction: column;
        }

        .order-item:hover {
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
        }

        .order-header { 
            display: grid; 
            grid-template-columns: 2fr 1fr; 
            gap: 30px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 20px 25px;
            align-items: center;
            min-height: 80px;
        }

        .order-number { 
            font-size: 1.3rem; 
            font-weight: 700; 
        }

        .order-date-time {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-top: 5px;
        }

        .order-products-preview {
            margin-top: 12px;
        }

        .products-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        .product-preview-item {
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.1);
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.8rem;
        }

        .product-preview-img {
            width: 24px;
            height: 24px;
            object-fit: contain;
            border-radius: 3px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .product-preview-name {
            color: #fff;
            font-weight: 500;
            max-width: 120px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .product-quantity {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .more-products {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.8rem;
            font-weight: 500;
            padding: 4px 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 6px;
        }

        .order-status { 
            padding: 8px 16px; 
            border-radius: 20px; 
            font-weight: 600; 
            display: inline-block;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending { background: rgba(255,193,7,0.2); color: #fff; }
        .status-processing { background: rgba(33,150,243,0.2); color: #fff; }
        .status-completed { background: rgba(76,175,80,0.2); color: #fff; }
        .status-delivered { background: rgba(0,188,212,0.2); color: #fff; }
        .status-cancelled { background: rgba(244,67,54,0.2); color: #fff; }

        .delivery-info { 
            background: linear-gradient(135deg, #e8f5e9 0%, #f1f8e9 100%);
            padding: 20px 25px;
            border-bottom: 1px solid #ddd;
            min-height: 140px;
        }

        .tracking-info { 
            background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
            padding: 20px 25px;
            border-bottom: 1px solid #ddd;
        }

        .tracking-info h4 { 
            margin-bottom: 15px; 
            color: #1976d2;
            font-size: 1rem;
            font-weight: 700;
        }

        .tracking-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px;
        }

        .tracking-item { 
            text-align: center;
        }

        .tracking-icon {
            font-size: 1.5rem;
            margin-bottom: 8px;
        }

        .tracking-label { 
            font-weight: 700; 
            color: #1976d2;
            margin-bottom: 5px;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .tracking-value {
            color: #333;
            font-weight: 500;
        }

        .delivery-info h4 { 
            margin-bottom: 15px; 
            color: #2e7d32;
            font-size: 1rem;
            font-weight: 700;
        }

        .order-details-grid { 
            display: grid; 
            grid-template-columns: 1fr 1fr 1fr; 
            gap: 20px;
        }

        .order-detail-item { 
            font-size: 0.9rem;
        }

        .order-detail-label { 
            font-weight: 700; 
            color: #2e7d32;
            margin-bottom: 5px;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .order-detail-value {
            color: #333;
            font-weight: 500;
        }

        .order-items-section {
            padding: 25px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .order-items-section h5 {
            margin-bottom: 15px;
            color: #2c3e50;
            font-size: 1rem;
            font-weight: 700;
        }

        .order-items-table { 
            width: 100%; 
            border-collapse: collapse;
            flex: 1;
        }

        .order-items-table th { 
            background: #f5f5f5; 
            color: #2c3e50;
            padding: 12px 15px; 
            text-align: left;
            font-weight: 700;
            font-size: 0.9rem;
            border-bottom: 2px solid #ddd;
            min-height: 45px;
        }

        .order-items-table td { 
            padding: 15px; 
            border-bottom: 1px solid #eee;
            color: #555;
            min-height: 45px;
        }

        .order-items-table tr:hover { 
            background: #fafafa; 
        }

        .order-total-row { 
            background: #f0f0f0; 
            font-weight: 700;
            color: #2c3e50;
        }

        .order-total-row td {
            padding: 15px;
        }

        .review-section { 
            background: #f9f9f9; 
            padding: 15px; 
            border-radius: 8px;
            margin-top: 10px;
            border-left: 4px solid #667eea;
        }

        .review-display { 
            background: #fff; 
            padding: 15px; 
            border-radius: 6px;
            margin-bottom: 8px;
            border: 1px solid #e0e0e0;
        }

        .review-display .stars { 
            color: #ffc107; 
            font-size: 1.1rem;
            margin-right: 8px;
        }

        .review-display strong {
            color: #333;
            font-weight: 600;
        }

        .review-text {
            margin-top: 10px;
            color: #555;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .review-form { 
            display: flex; 
            flex-direction: column; 
            gap: 12px;
        }

        .review-form label {
            font-weight: 600;
            color: #333;
            font-size: 0.9rem;
        }

        .review-form select, 
        .review-form textarea { 
            padding: 10px 12px; 
            border: 1px solid #ddd; 
            border-radius: 6px;
            font-family: inherit;
            font-size: 0.9rem;
        }

        .review-form select:focus,
        .review-form textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .btn { 
            padding: 10px 20px; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .btn-review { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            width: fit-content;
            align-self: flex-start;
        }

        .btn-review:hover { 
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102,126,234,0.4);
        }

        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .empty-cart p {
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        .empty-cart a {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 12px 30px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .empty-cart a:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102,126,234,0.4);
        }

        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
            border-left: 4px solid;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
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

        .message.info {
            background: #d1ecf1;
            color: #0c5460;
            border-left-color: #17a2b8;
        }

        .order-header-right {
            display: flex;
            flex-direction: column;
            gap: 12px;
            align-items: flex-end;
        }

        .btn-cancel-order {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-cancel-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
        }

        .btn-cancel-order:active {
            transform: translateY(0);
        }

        @media (max-width: 768px) {
            .orders-container h2 {
                font-size: 1.5rem;
            }

            .order-header {
                grid-template-columns: 1fr;
                padding: 15px 20px;
            }

            .order-header-right {
                align-items: flex-start;
                width: 100%;
            }

            .order-details-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .order-items-table {
                font-size: 0.85rem;
            }

            .order-items-table th,
            .order-items-table td {
                padding: 10px;
            }

            .order-items-table td:first-child img {
                width: 40px;
                height: 40px;
            }

            .order-items-table td:first-child div {
                gap: 8px;
            }

            .products-list {
                gap: 6px;
            }

            .product-preview-item {
                padding: 3px 6px;
                font-size: 0.75rem;
            }

            .product-preview-img {
                width: 20px;
                height: 20px;
            }

            .product-preview-name {
                max-width: 80px;
            }
        }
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
                <li><a href="compare_products.php">Compare<?php echo (isset($_SESSION['compare_products']) && !empty($_SESSION['compare_products'])) ? ' (' . count($_SESSION['compare_products']) . ')' : ''; ?></a></li>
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
    <div class="orders-container">
        <h2>My Orders</h2>
        <?php if (!empty($review_message)): ?>
            <div class="message <?php echo $review_message_type; ?>">
                <?php echo htmlspecialchars($review_message); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($cancel_message)): ?>
            <div class="message <?php echo $cancel_message_type; ?>">
                <?php echo htmlspecialchars($cancel_message); ?>
            </div>
        <?php endif; ?>
        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="order-item">
                    <!-- Order Header -->
                    <div class="order-header">
                        <div>
                            <div class="order-number">#<?php echo htmlspecialchars($row['order_number']); ?></div>
                            <div class="order-date-time"><?php echo date('F d, Y • h:i A', strtotime($row['order_date'])); ?></div>
                            <!-- Products Preview -->
                            <div class="order-products-preview">
                                <?php
                                // Fetch products for this order
                                $products_stmt = $conn->prepare("SELECT p.name, p.image, oi.quantity FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ? LIMIT 3");
                                $products_stmt->bind_param("i", $row['order_id']);
                                $products_stmt->execute();
                                $products_result = $products_stmt->get_result();
                                $product_count = $products_result->num_rows;
                                $displayed_count = 0;
                                ?>
                                <div class="products-list">
                                    <?php while ($product = $products_result->fetch_assoc()): ?>
                                        <?php $displayed_count++; ?>
                                        <div class="product-preview-item">
                                            <img src="upload/<?php echo htmlspecialchars($product['image']); ?>" alt="Product" class="product-preview-img">
                                            <span class="product-preview-name"><?php echo htmlspecialchars($product['name']); ?></span>
                                            <?php if ($product['quantity'] > 1): ?>
                                                <span class="product-quantity">×<?php echo $product['quantity']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endwhile; ?>
                                    <?php
                                    // Check if there are more products
                                    $total_products_stmt = $conn->prepare("SELECT COUNT(*) as total FROM order_items WHERE order_id = ?");
                                    $total_products_stmt->bind_param("i", $row['order_id']);
                                    $total_products_stmt->execute();
                                    $total_result = $total_products_stmt->get_result();
                                    $total_products = $total_result->fetch_assoc()['total'];
                                    $total_products_stmt->close();
                                    if ($total_products > 3): ?>
                                        <div class="more-products">+<?php echo $total_products - 3; ?> more</div>
                                    <?php endif; ?>
                                </div>
                                <?php $products_stmt->close(); ?>
                            </div>
                        </div>
                        <div class="order-header-right">
                            <div class="order-status <?php 
                                $status = strtolower($row['status']);
                                if ($status === 'pending') echo 'status-pending';
                                elseif ($status === 'processing') echo 'status-processing';
                                elseif ($status === 'completed') echo 'status-completed';
                                elseif ($status === 'delivered') echo 'status-delivered';
                                else echo 'status-cancelled';
                            ?>">
                                <?php echo htmlspecialchars($row['status']); ?>
                            </div>
                            <?php if (!empty($row['coupon_code'])): ?>
                                <div class="order-detail-value" style="margin-top:8px; font-size:0.95rem; color:#fff; font-weight:600; letter-spacing:0.4px; opacity:0.92;">
                                    Coupon: <?php echo htmlspecialchars($row['coupon_code']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if (in_array($row['status'], ['Pending', 'Processing', 'Shipped'])): ?>
                                <form method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Are you sure you want to cancel this order?');">
                                    <button type="submit" name="cancel_order" value="<?php echo $row['order_id']; ?>" class="btn-cancel-order">
                                        ✕ Cancel Order
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Delivery Information -->
                    <div class="delivery-info">
                        <h4>� Delivery Details</h4>
                        <div class="order-details-grid">
                            <div class="order-detail-item">
                                <div class="order-detail-label">Name</div>
                                <div class="order-detail-value"><?php echo htmlspecialchars($row['name']); ?></div>
                            </div>
                            <div class="order-detail-item">
                                <div class="order-detail-label">Mobile</div>
                                <div class="order-detail-value"><?php echo htmlspecialchars($row['mobile'] ?: 'N/A'); ?></div>
                            </div>
                            <div class="order-detail-item">
                                <div class="order-detail-label">Email</div>
                                <div class="order-detail-value"><?php echo htmlspecialchars($row['email']); ?></div>
                            </div>
                            <div class="order-detail-item">
                                <div class="order-detail-label">PIN Code</div>
                                <div class="order-detail-value"><?php echo htmlspecialchars($row['pin'] ?: 'N/A'); ?></div>
                            </div>
                            <div class="order-detail-item">
                                <div class="order-detail-label">City</div>
                                <div class="order-detail-value"><?php echo htmlspecialchars($row['city'] ?: 'N/A'); ?></div>
                            </div>
                            <div class="order-detail-item">
                                <div class="order-detail-label">State</div>
                                <div class="order-detail-value"><?php echo htmlspecialchars($row['state'] ?: 'N/A'); ?></div>
                            </div>
                        </div>
                        <div class="order-detail-item" style="margin-top: 12px;">
                            <div class="order-detail-label">Address</div>
                            <div class="order-detail-value"><?php echo htmlspecialchars($row['address']); ?></div>
                        </div>
                    </div>

                    <!-- Tracking Information -->
                    <?php if ($row['status'] === 'Shipped' && (!empty($row['tracking_number']) || !empty($row['carrier']))): ?>
                        <div class="tracking-info">
                            <h4>🚚 Shipping Information</h4>
                            <div class="tracking-grid">
                                <?php if (!empty($row['tracking_number'])): ?>
                                    <div class="tracking-item">
                                        <div class="tracking-icon">📦</div>
                                        <div class="tracking-label">Tracking Number</div>
                                        <div class="tracking-value"><?php echo htmlspecialchars($row['tracking_number']); ?></div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($row['carrier'])): ?>
                                    <div class="tracking-item">
                                        <div class="tracking-icon">🚛</div>
                                        <div class="tracking-label">Carrier</div>
                                        <div class="tracking-value"><?php echo htmlspecialchars($row['carrier']); ?></div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($row['estimated_delivery'])): ?>
                                    <div class="tracking-item">
                                        <div class="tracking-icon">📅</div>
                                        <div class="tracking-label">Estimated Delivery</div>
                                        <div class="tracking-value"><?php echo date('F d, Y', strtotime($row['estimated_delivery'])); ?></div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($row['shipped_date'])): ?>
                                    <div class="tracking-item">
                                        <div class="tracking-icon">📤</div>
                                        <div class="tracking-label">Shipped Date</div>
                                        <div class="tracking-value"><?php echo date('F d, Y', strtotime($row['shipped_date'])); ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Order Items Table -->
                    <div class="order-items-section">
                        <h5>📋 Order Items</h5>
                        <table class="order-items-table">
                            <thead>
                                <tr>
                                    <th style="min-width: 250px;">Product</th>
                                    <th style="width:120px;">Unit Price</th>
                                <th style="width:80px;">Qty</th>
                                <th style="width:120px;text-align:right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                            // fetch order items for this order
                            $stmt_items = $conn->prepare("SELECT oi.quantity, oi.price, p.name, p.id AS product_id, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                            $stmt_items->bind_param("i", $row['order_id']);
                            $stmt_items->execute();
                            $res_items = $stmt_items->get_result();
                            while ($it = $res_items->fetch_assoc()):
                                $item_total = $it['price'] * $it['quantity'];

                                $review_exists = false;
                                if (in_array($row['status'], ['Completed', 'Delivered'])) {
                                    $stmt_review = $conn->prepare("SELECT rating, review FROM product_reviews WHERE order_id = ? AND product_id = ? AND user_id = ? LIMIT 1");
                                    $stmt_review->bind_param("iii", $row['order_id'], $it['product_id'], $user_id);
                                    $stmt_review->execute();
                                    $res_review = $stmt_review->get_result();
                                    if ($rev = $res_review->fetch_assoc()) {
                                        $review_exists = true;
                                        $review_rating = $rev['rating'];
                                        $review_text = $rev['review'];
                                    }
                                    $stmt_review->close();
                                }
                        ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <img src="upload/<?php echo htmlspecialchars($it['image']); ?>" alt="Product Image" style="width: 60px; height: 60px; object-fit: contain; border-radius: 6px; border: 1px solid #ddd;">
                                        <span><?php echo htmlspecialchars($it['name']); ?></span>
                                    </div>
                                </td>
                                <td>₹<?php echo number_format($it['price']); ?>/-</td>
                                <td><?php echo $it['quantity']; ?></td>
                                <td style="text-align:right;">₹<?php echo number_format($item_total); ?>/-</td>
                            </tr>
                            <?php if (in_array($row['status'], ['Completed', 'Delivered'])): ?>
                                <?php if ($review_exists): ?>
                                    <tr>
                                        <td colspan="4" class="review-section">
                                            <div class="review-display">
                                                <strong>Your Review:</strong> 
                                                <span class="stars">
                                                    <?php echo str_repeat('★', $review_rating) . str_repeat('☆', 5 - $review_rating); ?>
                                                </span>
                                                <div class="review-text"><?php echo nl2br(htmlspecialchars($review_text)); ?></div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="review-section">
                                            <form method="post" class="review-form">
                                                <input type="hidden" name="order_id" value="<?php echo $row['order_id']; ?>">
                                                <input type="hidden" name="product_id" value="<?php echo $it['product_id']; ?>">
                                                <label>Rate this product</label>
                                                <select name="rating" required>
                                                    <option value="">Select Rating</option>
                                                    <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
                                                    <option value="4">⭐⭐⭐⭐ Good</option>
                                                    <option value="3">⭐⭐⭐ Average</option>
                                                    <option value="2">⭐⭐ Poor</option>
                                                    <option value="1">⭐ Very Poor</option>
                                                </select>
                                                <label>Your Review</label>
                                                <textarea name="review_text" placeholder="Share your experience with this product..." required></textarea>
                                                <button type="submit" name="review_submit" class="btn btn-review">Submit Review</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php endwhile; $stmt_items->close(); ?>
                            </tbody>
                            <tfoot>
                                <?php if (!empty($row['discount_amount']) && $row['discount_amount'] > 0): ?>
                                    <tr>
                                        <td colspan="3" style="text-align:right;">Subtotal:</td>
                                        <td style="text-align:right;">₹<?php echo number_format($row['total_amount']); ?>/-</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" style="text-align:right;">Discount Applied:</td>
                                        <td style="text-align:right; color:#28a745;">-₹<?php echo number_format($row['discount_amount']); ?>/-</td>
                                    </tr>
                                    <tr class="order-total-row">
                                        <td colspan="3" style="text-align:right;">Final Total:</td>
                                        <td style="text-align:right;">₹<?php echo number_format($row['final_amount'] ?? ($row['total_amount'] - $row['discount_amount'])); ?>/-</td>
                                    </tr>
                                <?php else: ?>
                                    <tr class="order-total-row">
                                        <td colspan="3" style="text-align:right;">Order Total:</td>
                                        <td style="text-align:right;">₹<?php echo number_format($row['total_amount']); ?>/-</td>
                                    </tr>
                                <?php endif; ?>
                            </tfoot>
                        </table>
                    </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-cart">
                <p>📦 You have no orders yet.</p>
                <a href="shop.php">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php if (isset($stmt) && $stmt) { $stmt->close(); } ?>