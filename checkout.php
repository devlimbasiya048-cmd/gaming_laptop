<?php
session_start();
require_once 'db_connection.php';
require_once 'offer_helper.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Process form submission BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['first_name'], $_POST['last_name'], $_POST['mobile'], $_POST['address'], $_POST['pin'], $_POST['city'], $_POST['state'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $mobile = trim($_POST['mobile']);
    $address = trim($_POST['address']);
    $pin = trim($_POST['pin']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $user_id = $_SESSION['user_id'];

    // Validate mobile number (10 digits)
    if (!preg_match('/^[0-9]{10}$/', $mobile)) {
        $_SESSION['checkout_error'] = 'Please enter a valid 10-digit mobile number.';
        header('Location: checkout.php');
        exit();
    }

    // Fetch cart items (product_id, quantity, price, category_id)
    $stmt_cart = $conn->prepare("SELECT c.product_id, c.quantity, p.price, p.category_id FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
    $stmt_cart->bind_param("i", $user_id);
    $stmt_cart->execute();
    $result_cart = $stmt_cart->get_result();
    $cart_items = [];
    $original_total = 0;
    $total_price = 0;
    $discount_amount = 0;
    while ($row = $result_cart->fetch_assoc()) {
        // Apply specific product discount
        $discount_info = getProductDiscount($row['product_id'], $row['price'], $row['category_id'], $conn);
        $discounted_price = $discount_info['final_price'];
        $item_discount = ($row['price'] - $discounted_price) * $row['quantity'];
        
        $row['original_price'] = $row['price'];
        $row['discounted_price'] = $discounted_price;
        $row['item_discount'] = $item_discount;
        
        $cart_items[] = $row;
        $original_total += $row['price'] * $row['quantity'];
        $total_price += $discounted_price * $row['quantity'];
        $discount_amount += $item_discount;
    }
    $stmt_cart->close();

    // Calculate final total after applying specific product discounts
    $final_total = $total_price;

    if (empty($cart_items)) {
        // nothing to order
        $_SESSION['order_error'] = 'Your cart is empty.';
        header('Location: cart.php');
        exit();
    }

    // Determine customer_id: try to find by session email, otherwise create a customer record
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

    if (!$customer_id) {
        // create new customer using provided name and address and email if available
        // Check if delivery columns exist
        $check_cols = $conn->query("SHOW COLUMNS FROM customers LIKE 'mobile'");
        $columns_exist = $check_cols && $check_cols->num_rows > 0;
        
        $full_name = $first_name . ' ' . $last_name;
        
        if ($columns_exist) {
            $stmt_ins_c = $conn->prepare("INSERT INTO customers (name, email, address, mobile, pin, city, state) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt_ins_c->bind_param("sssssss", $full_name, $user_email, $address, $mobile, $pin, $city, $state);
        } else {
            $stmt_ins_c = $conn->prepare("INSERT INTO customers (name, email, address) VALUES (?, ?, ?)");
            $stmt_ins_c->bind_param("sss", $full_name, $user_email, $address);
        }
        
        $stmt_ins_c->execute();
        $customer_id = $conn->insert_id;
        $stmt_ins_c->close();
        
        // If columns exist, update the customer with delivery details
        if ($columns_exist) {
            $update_stmt = $conn->prepare("UPDATE customers SET mobile = ?, pin = ?, city = ?, state = ? WHERE id = ?");
            $update_stmt->bind_param("ssssi", $mobile, $pin, $city, $state, $customer_id);
            $update_stmt->execute();
            $update_stmt->close();
        }
    }

    // Create an order record
    $order_number = 'ORD-' . time() . '-' . rand(1000,9999);
    $stmt_order = $conn->prepare("INSERT INTO orders (order_number, customer_id, total_amount, discount_amount, final_amount, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
    $stmt_order->bind_param("sdddd", $order_number, $customer_id, $original_total, $discount_amount, $final_total);
    $stmt_order->execute();
    $order_id = $conn->insert_id;
    $stmt_order->close();

    // Insert order items
    $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    foreach ($cart_items as $it) {
        $stmt_item->bind_param("iiid", $order_id, $it['product_id'], $it['quantity'], $it['discounted_price']);
        $stmt_item->execute();
    }
    $stmt_item->close();

    // Record coupon usage if a coupon was applied
    if (!empty($_SESSION['applied_coupon']['id'])) {
        $check_user_coupons = $conn->query("SHOW TABLES LIKE 'user_coupons'");
        if ($check_user_coupons && $check_user_coupons->num_rows > 0) {
            $coupon_id = intval($_SESSION['applied_coupon']['id']);
            $stmt_coupon = $conn->prepare("INSERT INTO user_coupons (user_id, coupon_id, order_id, redeemed_at) VALUES (?, ?, ?, NOW())");
            if ($stmt_coupon) {
                $stmt_coupon->bind_param("iii", $user_id, $coupon_id, $order_id);
                $stmt_coupon->execute();
                $stmt_coupon->close();
            }

            $update_coupon = $conn->prepare("UPDATE coupon_codes SET used_count = used_count + 1 WHERE id = ?");
            if ($update_coupon) {
                $update_coupon->bind_param("i", $coupon_id);
                $update_coupon->execute();
                $update_coupon->close();
            }

            unset($_SESSION['applied_coupon']);
        }
    }

    // Clear cart
    $stmt_clear = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt_clear->bind_param("i", $user_id);
    $stmt_clear->execute();
    $stmt_clear->close();

    // Redirect to thank you page
    $_SESSION['order_name'] = $first_name . ' ' . $last_name;
    $_SESSION['order_address'] = $address;
    $_SESSION['order_mobile'] = $mobile;
    $_SESSION['order_city'] = $city;
    $_SESSION['order_state'] = $state;
    $_SESSION['order_pin'] = $pin;
    header('Location: thankyou.php');
    exit();
}

// Fetch cart items for display
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("
    SELECT c.quantity, p.name, p.price, p.image
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$total_price = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .checkout-container { max-width: 800px; margin: 50px auto; background: #fff; border-radius: 10px; box-shadow: 0 5px 15px #0001; padding: 30px; }
        .checkout-item { display: flex; align-items: center; margin-bottom: 24px; border-bottom: 1px solid #eee; padding-bottom: 18px; }
        .checkout-item img { width: 120px; height: 120px; object-fit: contain; border-radius: 8px; margin-right: 24px; }
        .checkout-item-details { flex: 1; }
        .checkout-item-title { font-size: 1.2rem; font-weight: 600; margin-bottom: 8px; }
        .checkout-item-price { color: #007bff; font-weight: bold; margin-bottom: 8px; }
        .checkout-item-qty { color: #444; }
        .checkout-total { text-align:right; font-size:1.2em; font-weight:600; margin-top:30px; }
        .confirm-btn { background: #007bff; color: #fff; border: none; padding: 10px 28px; border-radius: 5px; cursor: pointer; font-weight: 600; font-size: 1.1em; margin-top: 10px; transition: background 0.2s; }
        .confirm-btn:hover { background: #0056b3; }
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
    <div class="checkout-container">
        <h2>Checkout - Your Cart Details</h2>
        <?php
        // Fetch cart items for display
        $user_id = $_SESSION['user_id'];
        $stmt_display = $conn->prepare("SELECT c.quantity, p.id as product_id, p.name, p.price, p.image, p.category_id FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
        $stmt_display->bind_param("i", $user_id);
        $stmt_display->execute();
        $result_display = $stmt_display->get_result();
        
        $display_total = 0;
        $display_discount = 0;
        ?>
        <?php if ($result_display->num_rows > 0): ?>
            <?php while ($row = $result_display->fetch_assoc()): ?>
                <?php 
                // Get discount for this product
                $discount_info = getProductDiscount($row['product_id'], $row['price'], $row['category_id'], $conn);
                $item_price = $discount_info['final_price'];
                $item_total = $item_price * $row['quantity'];
                $display_total += $item_total;
                $display_discount += ($row['price'] - $item_price) * $row['quantity'];
                ?>
                <div class="checkout-item">
                    <img src="upload/<?php echo htmlspecialchars($row['image']); ?>" alt="Product Image">
                    <div class="checkout-item-details">
                        <div class="checkout-item-title"><?php echo htmlspecialchars($row['name']); ?></div>
                        <div class="checkout-item-price">
                            <?php if ($discount_info['has_discount']): ?>
                                <span style="text-decoration: line-through; color: #888;">₹<?php echo number_format($row['price']); ?>/-</span>
                                ₹<?php echo number_format($item_price); ?>/- 
                                <span style="color: #28a745; font-size: 0.9em;">(<?php echo $discount_info['offer_title']; ?>)</span>
                            <?php else: ?>
                                ₹<?php echo number_format($item_price); ?>/-
                            <?php endif; ?>
                        </div>
                        <div class="checkout-item-qty">Quantity: <?php echo $row['quantity']; ?></div>
                    </div>
                </div>
            <?php endwhile; ?>

            <div class="checkout-total" style="border-top: 2px solid #007bff; padding-top: 20px; margin-top: 20px;">
                <div>Subtotal: ₹<?php echo number_format($display_total + $display_discount); ?>/-</div>
                <?php if ($display_discount > 0): ?>
                    <div style="color: #28a745;">Discount: -₹<?php echo number_format($display_discount); ?>/-</div>
                    <div style="color: #007bff; font-size: 1.3em; margin-top: 10px; font-weight: bold;">Final Total: ₹<?php echo number_format($display_total); ?>/-</div>
                <?php else: ?>
                    <div style="font-size: 1.3em; font-weight: bold;">Total: ₹<?php echo number_format($display_total); ?>/-</div>
                <?php endif; ?>
            </div>
            <?php $stmt_display->close(); ?>
            <form method="post" style="margin-top:40px;">
                <h3 style="margin-bottom:20px;">Delivery Information</h3>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:18px;">
                    <div>
                        <label for="first_name" style="font-weight:600;">First Name:</label><br>
                        <input type="text" id="first_name" name="first_name" required style="width:100%;padding:8px;border-radius:5px;border:1px solid #ccc;">
                    </div>
                    <div>
                        <label for="last_name" style="font-weight:600;">Last Name:</label><br>
                        <input type="text" id="last_name" name="last_name" required style="width:100%;padding:8px;border-radius:5px;border:1px solid #ccc;">
                    </div>
                </div>
                <div style="margin-bottom:18px;">
                    <label for="mobile" style="font-weight:600;">Mobile Number:</label><br>
                    <input type="tel" id="mobile" name="mobile" placeholder="10-digit mobile number" pattern="[0-9]{10}" required style="width:100%;padding:8px;border-radius:5px;border:1px solid #ccc;">
                </div>
                <div style="margin-bottom:18px;">
                    <label for="address" style="font-weight:600;">Address:</label><br>
                    <textarea id="address" name="address" rows="3" required style="width:100%;padding:8px;border-radius:5px;border:1px solid #ccc;"></textarea>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:18px;">
                    <div>
                        <label for="pin" style="font-weight:600;">PIN Code:</label><br>
                        <input type="text" id="pin" name="pin" placeholder="Postal Code" required style="width:100%;padding:8px;border-radius:5px;border:1px solid #ccc;">
                    </div>
                    <div>
                        <label for="city" style="font-weight:600;">City:</label><br>
                        <input type="text" id="city" name="city" required style="width:100%;padding:8px;border-radius:5px;border:1px solid #ccc;">
                    </div>
                </div>
                <div style="margin-bottom:18px;">
                    <label for="state" style="font-weight:600;">State:</label><br>
                    <input type="text" id="state" name="state" required style="width:100%;padding:8px;border-radius:5px;border:1px solid #ccc;">
                </div>
                <button type="submit" class="confirm-btn">Place Order</button>
            </form>
        <?php else: ?>
            <div class="empty-cart">Your cart is empty.</div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php $stmt->close(); ?>