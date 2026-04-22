<?php
session_start();
require_once 'db_connection.php';

$message = '';
$message_type = '';
$order_details = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['track_order'])) {
    $order_number = trim($_POST['order_number'] ?? '');

    if (!empty($order_number)) {
        // Find order by order number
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

        $query = "SELECT o.id, o.order_number, o.total_amount, o.discount_amount, o.final_amount, o.status, o.order_date,
                         o.tracking_number, o.carrier, o.estimated_delivery, o.shipped_date,
                         c.name, c.email,
                         $coupon_select
                  FROM orders o
                  JOIN customers c ON o.customer_id = c.id
                  $coupon_join
                  WHERE o.order_number = ? LIMIT 1";

        if ($stmt = $conn->prepare($query)) {
            $stmt->bind_param("s", $order_number);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $order_details = $result->fetch_assoc();

                // Get order items
                $items_query = "SELECT oi.quantity, oi.price, p.name
                               FROM order_items oi
                               JOIN products p ON oi.product_id = p.id
                               WHERE oi.order_id = ?";

                if ($items_stmt = $conn->prepare($items_query)) {
                    $items_stmt->bind_param("i", $order_details['id']);
                    $items_stmt->execute();
                    $items_result = $items_stmt->get_result();
                    $order_items = [];
                    while ($item = $items_result->fetch_assoc()) {
                        $order_items[] = $item;
                    }
                    $order_details['items'] = $order_items;
                    $items_stmt->close();
                }
            } else {
                $message = 'Order not found. Please check your order number.';
                $message_type = 'error';
            }
            $stmt->close();
        } else {
            $message = 'Database error. Please try again later.';
            $message_type = 'error';
        }
    } else {
        $message = 'Please enter an order number.';
        $message_type = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Track Your Order - GamingLaptop</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .track-container {
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .track-container h1 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 30px;
            font-size: 2.5rem;
            font-weight: 700;
        }

        .track-form {
            display: flex;
            gap: 15px;
            margin-bottom: 40px;
            align-items: center;
            justify-content: center;
        }

        .track-form input[type="text"] {
            flex: 1;
            max-width: 400px;
            padding: 15px 20px;
            border: 2px solid #e1e8ed;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .track-form input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .track-form button {
            padding: 15px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .track-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102,126,234,0.4);
        }

        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            font-weight: 500;
            text-align: center;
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

        .order-tracking {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .order-number {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .order-status {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending { background: rgba(255,193,7,0.2); color: #fff; }
        .status-processing { background: rgba(33,150,243,0.2); color: #fff; }
        .status-shipped { background: rgba(156,39,176,0.2); color: #fff; }
        .status-delivered { background: rgba(76,175,80,0.2); color: #fff; }
        .status-completed { background: rgba(0,188,212,0.2); color: #fff; }
        .status-cancelled { background: rgba(244,67,54,0.2); color: #fff; }

        .tracking-info {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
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
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .tracking-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .tracking-value {
            color: #555;
            font-size: 1rem;
        }

        .order-details {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .order-details h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3rem;
            font-weight: 700;
        }

        .order-items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .order-items-table th,
        .order-items-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .order-items-table th {
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .order-total {
            text-align: right;
            font-size: 1.2rem;
            font-weight: 700;
            color: #2c3e50;
            padding-top: 15px;
            border-top: 2px solid #eee;
        }

        .progress-bar {
            background: rgba(255,255,255,0.2);
            border-radius: 10px;
            height: 8px;
            margin: 20px 0;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: #fff;
            border-radius: 10px;
            transition: width 0.3s ease;
        }

        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
        }

        .step {
            text-align: center;
            font-size: 0.8rem;
            font-weight: 500;
            opacity: 0.7;
        }

        .step.active {
            opacity: 1;
            color: #fff;
        }

        @media (max-width: 768px) {
            .track-container {
                margin: 20px;
                padding: 20px;
            }

            .track-form {
                flex-direction: column;
            }

            .track-form input[type="text"] {
                max-width: 100%;
            }

            .order-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .tracking-grid {
                grid-template-columns: 1fr;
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

    <div class="track-container">
        <h1>📦 Track Your Order</h1>

        <form method="POST" class="track-form">
            <input type="text" name="order_number" placeholder="Enter your order number (e.g., GL-12345)" required>
            <button type="submit" name="track_order">Track Order</button>
        </form>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($order_details): ?>
            <div class="order-tracking">
                <div class="order-header">
                    <div class="order-number">Order #<?php echo htmlspecialchars($order_details['order_number']); ?></div>
                    <div class="order-status <?php
                        $status = strtolower(str_replace(' ', '-', $order_details['status']));
                        echo 'status-' . $status;
                    ?>">
                        <?php echo htmlspecialchars($order_details['status']); ?>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="progress-bar">
                    <?php
                    $progress = 0;
                    $steps = ['Ordered', 'Processing', 'Shipped', 'Delivered'];
                    $current_step = 0;

                    switch ($order_details['status']) {
                        case 'Pending':
                            $progress = 25;
                            $current_step = 0;
                            break;
                        case 'Processing':
                            $progress = 50;
                            $current_step = 1;
                            break;
                        case 'Shipped':
                            $progress = 75;
                            $current_step = 2;
                            break;
                        case 'Delivered':
                        case 'Completed':
                            $progress = 100;
                            $current_step = 3;
                            break;
                        default:
                            $progress = 0;
                            $current_step = 0;
                    }
                    ?>
                    <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                </div>

                <div class="progress-steps">
                    <?php foreach ($steps as $index => $step): ?>
                        <div class="step <?php echo ($index <= $current_step) ? 'active' : ''; ?>">
                            <?php echo $step; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tracking Information -->
            <?php if ($order_details['status'] === 'Shipped' && (!empty($order_details['tracking_number']) || !empty($order_details['carrier']))): ?>
                <div class="tracking-info">
                    <h3>🚚 Shipping Information</h3>
                    <div class="tracking-grid">
                        <?php if (!empty($order_details['tracking_number'])): ?>
                            <div class="tracking-item">
                                <div class="tracking-icon">📦</div>
                                <div class="tracking-label">Tracking Number</div>
                                <div class="tracking-value"><?php echo htmlspecialchars($order_details['tracking_number']); ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($order_details['carrier'])): ?>
                            <div class="tracking-item">
                                <div class="tracking-icon">🚛</div>
                                <div class="tracking-label">Carrier</div>
                                <div class="tracking-value"><?php echo htmlspecialchars($order_details['carrier']); ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($order_details['estimated_delivery'])): ?>
                            <div class="tracking-item">
                                <div class="tracking-icon">📅</div>
                                <div class="tracking-label">Estimated Delivery</div>
                                <div class="tracking-value"><?php echo date('F d, Y', strtotime($order_details['estimated_delivery'])); ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($order_details['shipped_date'])): ?>
                            <div class="tracking-item">
                                <div class="tracking-icon">📤</div>
                                <div class="tracking-label">Shipped Date</div>
                                <div class="tracking-value"><?php echo date('F d, Y', strtotime($order_details['shipped_date'])); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Order Details -->
            <div class="order-details">
                <h3>📋 Order Details</h3>
                <table class="order-items-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th style="width:120px;">Unit Price</th>
                            <th style="width:80px;">Qty</th>
                            <th style="width:120px;text-align:right;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_details['items'] as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td>₹<?php echo number_format($item['price']); ?>/-</td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td style="text-align:right;">₹<?php echo number_format($item['price'] * $item['quantity']); ?>/-</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="order-total">
                    <?php if (!empty($order_details['discount_amount']) && $order_details['discount_amount'] > 0): ?>
                        <div style="font-size:0.95rem; color:#555;">Subtotal: ₹<?php echo number_format($order_details['total_amount']); ?>/-</div>
                        <div style="font-size:0.95rem; color:#28a745; margin-top:4px;">Discount Applied: -₹<?php echo number_format($order_details['discount_amount']); ?>/-</div>
                        <div style="margin-top:10px; font-size:1.3rem; font-weight:700;">Final Paid: ₹<?php echo number_format($order_details['final_amount'] ?? ($order_details['total_amount'] - $order_details['discount_amount'])); ?>/-</div>
                        <?php if (!empty($order_details['coupon_code'])): ?>
                            <div style="font-size:0.95rem; color:#fff; background:#28a745; display:inline-block; padding:6px 12px; border-radius:999px; margin-top:10px;">Coupon Used: <?php echo htmlspecialchars($order_details['coupon_code']); ?></div>
                        <?php endif; ?>
                    <?php else: ?>
                        Order Total: ₹<?php echo number_format($order_details['total_amount']); ?>/-
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>