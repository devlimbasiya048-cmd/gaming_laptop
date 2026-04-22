<?php
session_start();
require_once 'db_connection.php';
require_once 'offer_helper.php';

// Fetch all active individual product discounts
$discounts_sql = "SELECT pd.*, p.name, p.price, p.image, p.category_id
                  FROM product_discounts pd
                  JOIN products p ON pd.product_id = p.id
                  WHERE pd.is_active = 1 
                  AND (pd.end_date IS NULL OR pd.end_date > NOW())
                  ORDER BY pd.discount_value DESC";
$discounts_result = $conn->query($discounts_sql);
if (!$discounts_result) {
    die("SQL Error: " . $conn->error);
}

// Fetch all active bulk/category offers
$offers_sql = "SELECT * FROM bulk_offers 
              WHERE is_active = 1 
              AND (end_date IS NULL OR end_date > NOW())
              ORDER BY created_at DESC";
$offers_result = $conn->query($offers_sql);
if (!$offers_result) {
    die("SQL Error: " . $conn->error);
}

// Initialize compare session if not exists
if (!isset($_SESSION['compare_products'])) {
    $_SESSION['compare_products'] = [];
}

// Handle add to compare
$compare_message = '';
$compare_message_type = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_compare'])) {
    $product_id = intval($_POST['product_id'] ?? 0);

    $stmt = $conn->prepare("SELECT id, name FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        if (!in_array($product_id, $_SESSION['compare_products'])) {
            if (count($_SESSION['compare_products']) < 4) {
                $_SESSION['compare_products'][] = $product_id;
                $compare_message = '"' . $product['name'] . '" added to comparison!';
                $compare_message_type = 'success';
            } else {
                $compare_message = 'You can compare up to 4 products at once.';
                $compare_message_type = 'warning';
            }
        } else {
            $compare_message = 'This product is already in your comparison list.';
            $compare_message_type = 'info';
        }
    } else {
        $compare_message = 'Product not found.';
        $compare_message_type = 'error';
    }
    $stmt->close();
}

// Handle coupon code application
$coupon_message = '';
$coupon_message_type = '';
$applied_coupon = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['apply_coupon']) || isset($_POST['claim_coupon']))) {
    $coupon_code = strtoupper(trim($_POST['coupon_code'] ?? ''));

    if (!empty($coupon_code)) {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            $coupon_message = 'Please login to apply coupon codes.';
            $coupon_message_type = 'warning';
        } else {
            // Check if coupon exists and is valid
            $stmt = $conn->prepare("
                SELECT cc.*, bo.offer_name, bo.discount_type, bo.discount_value
                FROM coupon_codes cc
                JOIN bulk_offers bo ON cc.offer_id = bo.id
                WHERE cc.code = ? AND cc.is_active = 1
                AND (cc.expires_at IS NULL OR cc.expires_at > NOW())
                AND (cc.usage_limit IS NULL OR cc.used_count < cc.usage_limit)
            ");
            $stmt->bind_param("s", $coupon_code);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $coupon = $result->fetch_assoc();

                // Check if user already used this coupon (only if user_coupons table exists)
                $has_user_coupons = false;
                $check_table = $conn->query("SHOW TABLES LIKE 'user_coupons'");
                if ($check_table && $check_table->num_rows > 0) {
                    $has_user_coupons = true;
                }

                $already_used = false;
                if ($has_user_coupons) {
                    $check_usage = $conn->prepare("SELECT id FROM user_coupons WHERE user_id = ? AND coupon_id = ?");
                    $check_usage->bind_param("ii", $_SESSION['user_id'], $coupon['id']);
                    $check_usage->execute();
                    $usage_result = $check_usage->get_result();
                    $already_used = ($usage_result->num_rows > 0);
                    $check_usage->close();
                }

                if ($already_used) {
                    $coupon_message = 'You have already used this coupon code.';
                    $coupon_message_type = 'warning';
                } else {
                    // Apply coupon to session
                    $_SESSION['applied_coupon'] = $coupon;
                    $applied_coupon = $coupon;
                    $coupon_message = 'Coupon code applied successfully! ' .
                        ($coupon['discount_type'] === 'percentage'
                            ? $coupon['discount_value'] . '% off'
                            : '₹' . number_format($coupon['discount_value'], 0) . ' off');
                    $coupon_message_type = 'success';
                }
            } else {
                $coupon_message = 'Invalid or expired coupon code.';
                $coupon_message_type = 'error';
            }
            $stmt->close();
        }
    } else {
        $coupon_message = 'Please enter a coupon code.';
        $coupon_message_type = 'warning';
    }
}

// Check if coupon is already applied in session
if (isset($_SESSION['applied_coupon']) && !$applied_coupon) {
    $applied_coupon = $_SESSION['applied_coupon'];
}

// Handle coupon removal
if (isset($_GET['remove_coupon'])) {
    unset($_SESSION['applied_coupon']);
    $applied_coupon = null;
    header("Location: view_offers.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Special Discounts | Gaming PC Store</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .offers-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .offers-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .offers-header h1 {
            font-size: 2.5rem;
            color: #222;
            margin-bottom: 10px;
        }

        .offers-header p {
            font-size: 1.1rem;
            color: #666;
        }

        .section-title {
            font-size: 1.8rem;
            color: #d32f2f;
            margin: 40px 0 25px 0;
            padding-bottom: 15px;
            border-bottom: 3px solid #d32f2f;
        }

        .bulk-offers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 60px;
        }

        .offer-card {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
            padding: 30px;
            border-radius: 12px;
            color: white;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .offer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.2);
        }

        .offer-card.category {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .offer-card.seasonal {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: #222;
        }

        .offer-card.flash-sale {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            animation: pulse 2s infinite;
        }

        .offer-card.bundle {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }

        .offer-card h3 {
            font-size: 1.5rem;
            margin-bottom: 12px;
            font-weight: 700;
        }

        .offer-card .discount-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 15px 0;
        }

        .offer-card .offer-name {
            font-size: 1.1rem;
            margin-bottom: 10px;
            opacity: 0.95;
        }

        .offer-card .offer-desc {
            font-size: 0.95rem;
            margin: 15px 0;
            line-height: 1.4;
        }

        .offer-card .offer-period {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-top: 15px;
        }

        .offer-badge {
            display: inline-block;
            background: rgba(255,255,255,0.3);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin: 10px 0;
            backdrop-filter: blur(10px);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .product {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .product:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #f5f5f5;
        }

        .product-info {
            padding: 15px;
        }

        .product-name {
            font-size: 1rem;
            font-weight: 600;
            color: #222;
            margin-bottom: 10px;
            min-height: 2.4rem;
        }

        .price-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .final-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #d32f2f;
        }

        .original-price {
            font-size: 0.9rem;
            color: #999;
            text-decoration: line-through;
        }

        .discount-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            background: linear-gradient(135deg, #ff4d4d, #ff0000);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.85rem;
            box-shadow: 0 4px 12px rgba(255,0,0,0.3);
        }

        .product-wrapper {
            position: relative;
        }

        .product-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            margin-top: 12px;
        }

        .btn-small {
            padding: 8px 14px;
            font-size: 0.9rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-small.add-to-cart {
            background: #d32f2f;
            color: white;
            flex: 1;
        }

        .btn-small.add-to-cart:hover {
            background: #b71c1c;
        }

        .btn-small.compare {
            background: #2196F3;
            color: white;
            flex: 1;
        }

        .btn-small.compare:hover {
            background: #1976D2;
        }

        .btn-small.view-details {
            background: #4CAF50;
            color: white;
            flex: 1;
        }

        .btn-small.view-details:hover {
            background: #388E3C;
        }

        .btn-small.claim-offer {
            background: #ff9800;
            color: white;
            flex: 1;
        }

        .btn-small.claim-offer:hover {
            background: #fb8c00;
        }

        .no-offers {
            text-align: center;
            padding: 40px 20px;
            color: #999;
            font-size: 1.1rem;
        }

        .message {
            max-width: 600px;
            margin: 20px auto;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            font-weight: 500;
            border-left: 4px solid;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border-color: #28a745;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        .message.warning {
            background: #fff3cd;
            color: #856404;
            border-color: #ffeaa7;
        }

        .message.info {
            background: #d1ecf1;
            color: #0c5460;
            border-color: #bee5eb;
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
                <li><a href="view_offers.php" class="active">💰 Offers</a></li>
                <li><a href="cart.php">Cart</a></li>
                <li><a href="wishlist.php">Wishlist</a></li>
                <li><a href="orders.php">My Orders</a></li>
                <li><a href="track_order.php">Track Order</a></li>
                <li><a href="compare_products.php">Compare<?php echo (isset($_SESSION['compare_products']) && !empty($_SESSION['compare_products'])) ? ' (' . count($_SESSION['compare_products']) . ')' : ''; ?></a></li>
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

    <?php if (!empty($compare_message)): ?>
        <div class="message <?php echo $compare_message_type; ?>">
            <?php echo htmlspecialchars($compare_message); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($coupon_message)): ?>
        <div class="message <?php echo $coupon_message_type; ?>">
            <?php echo htmlspecialchars($coupon_message); ?>
        </div>
    <?php endif; ?>

    <div class="offers-container">
        <!-- Header -->
        <div class="offers-header">
            <h1>🎉 Special Offers & Discounts</h1>
            <p>Get amazing deals on premium gaming PC components</p>
        </div>

        <!-- Bulk & Category Offers Section -->
        <?php if ($offers_result && $offers_result->num_rows > 0): ?>
            <h2 class="section-title">Store-Wide Offers</h2>
            <div class="bulk-offers-grid">
                <?php while ($offer = $offers_result->fetch_assoc()): ?>
                    <div class="offer-card <?php echo $offer['offer_type']; ?>">
                        <div style="font-size: 1.5rem; margin-bottom: 10px;">
                            <?php
                            $icons = [
                                'flash_sale' => '⚡',
                                'seasonal' => '🌟',
                                'bundle' => '📦',
                                'category_wide' => '🏷️'
                            ];
                            echo $icons[$offer['offer_type']] ?? '💥';
                            ?>
                        </div>
                        <h3><?php echo htmlspecialchars($offer['offer_name']); ?></h3>
                        <div class="discount-value">
                            <?php
                            if ($offer['discount_type'] === 'percentage') {
                                echo $offer['discount_value'] . '%';
                            } else {
                                echo '₹' . number_format($offer['discount_value'], 0);
                            }
                            ?>
                        </div>
                        <div class="offer-desc">
                            <?php echo htmlspecialchars($offer['description'] ?? 'Limited time offer'); ?>
                        </div>
                        <?php if (!empty($offer['coupon_code'])): ?>
                            <div style="background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; font-size: 0.9rem; font-weight: bold; margin: 10px 0; text-align: center;">
                                🎫 Coupon: <code style="background: rgba(255,255,255,0.3); padding: 2px 6px; border-radius: 4px;"><?php echo htmlspecialchars($offer['coupon_code']); ?></code>
                            </div>
                            <form method="post" style="margin-top: 10px;">
                                <input type="hidden" name="coupon_code" value="<?php echo htmlspecialchars($offer['coupon_code']); ?>">
                                <button type="submit" name="claim_coupon" class="btn-small claim-offer">Claim Offer</button>
                            </form>
                        <?php endif; ?>
                        <div class="offer-badge">
                            <?php echo ucfirst(str_replace('_', ' ', $offer['offer_type'])); ?>
                        </div>
                        <?php if ($offer['end_date']): ?>
                            <div class="offer-period">
                                Ends: <?php echo date('M d, Y', strtotime($offer['end_date'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>

        <!-- Individual Product Discounts Section -->
        <?php if ($discounts_result && $discounts_result->num_rows > 0): ?>
            <h2 class="section-title">Featured Discounted Products</h2>
            <div class="products-grid">
                <?php while ($product = $discounts_result->fetch_assoc()): ?>
                    <?php
                    $discount_info = getProductDiscount($product['product_id'], $product['price'], $product['category_id'], $conn);
                    $savings = number_format($discount_info['savings'], 0);
                    $savings_percent = number_format($discount_info['savings_percent'], 0);
                    ?>
                    <div class="product-wrapper">
                        <div class="product">
                            <img src="upload/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                            <?php if ($discount_info['has_discount']): ?>
                                <div class="discount-badge">
                                    <?php
                                    if ($discount_info['discount_type'] === 'percentage') {
                                        echo $discount_info['discount_value'] . '% OFF';
                                    } else {
                                        echo 'Save ₹' . number_format($discount_info['discount_value'], 0);
                                    }
                                    ?>
                                </div>
                            <?php endif; ?>
                            <div class="product-info">
                                <h4 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h4>
                                <div class="price-row">
                                    <?php if ($discount_info['has_discount']): ?>
                                        <span class="original-price">₹<?php echo number_format($discount_info['original_price'], 0); ?></span>
                                        <span class="final-price">₹<?php echo number_format($discount_info['final_price'], 0); ?></span>
                                    <?php else: ?>
                                        <span class="final-price">₹<?php echo number_format($product['price'], 0); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($discount_info['offer_title']): ?>
                                    <p style="font-size: 0.85rem; color: #d32f2f; font-weight: 600; margin-bottom: 10px;">
                                        📌 <?php echo htmlspecialchars($discount_info['offer_title']); ?>
                                    </p>
                                <?php endif; ?>
                                <div class="product-actions">
                                    <form method="POST" action="add_to_cart.php" style="flex: 1;">
                                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn-small add-to-cart">🛒 Add to Cart</button>
                                    </form>
                                    <form method="POST" style="flex: 1;">
                                        <input type="hidden" name="add_to_compare" value="1">
                                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                        <button type="submit" class="btn-small compare">⚖️ Compare</button>
                                    </form>
                                    <a href="viewdetails.php?id=<?php echo $product['product_id']; ?>" class="btn-small view-details" style="flex: 1;">👁️ View</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-offers" style="margin-top: 40px;">
                <p>No discounted products available at the moment. Check back soon!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <?php include 'footer.php'; ?>

    <script>
        document.querySelectorAll('.nav-links a').forEach(link => {
            if (link.href === window.location.href) {
                link.classList.add('active');
            }
        });
    </script>
