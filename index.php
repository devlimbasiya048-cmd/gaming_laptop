<?php
session_start();
require_once 'db_connection.php';
require_once 'offer_helper.php';

// Initialize compare session if not exists
if (!isset($_SESSION['compare_products'])) {
    $_SESSION['compare_products'] = [];
}

// Handle add to compare
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_compare'])) {
    $product_id = intval($_POST['product_id'] ?? 0);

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

$hasOriginalPrice = false;
$columnCheck = $conn->query("SHOW COLUMNS FROM products LIKE 'original_price'");
if ($columnCheck && $columnCheck->num_rows > 0) {
    $hasOriginalPrice = true;
}

$selectFields = "p.*, COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.review_count, 0) AS review_count";
if ($hasOriginalPrice) {
    $selectFields .= ", p.original_price";
}

// Fetch products from the database with average rating and review count (excluding discounted products)
$sql = "SELECT {$selectFields}
        FROM products p
        LEFT JOIN (
            SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
            FROM product_reviews
            GROUP BY product_id
        ) r ON p.id = r.product_id
        LEFT JOIN product_discounts pd ON p.id = pd.product_id AND pd.is_active = 1 AND (pd.end_date IS NULL OR pd.end_date > NOW())
        WHERE pd.id IS NULL";
$result = $conn->query($sql);

if (!$result) {
    die("SQL Error: " . $conn->error);
}

$offers_result = false;
if ($hasOriginalPrice) {
    $offers_sql = "SELECT {$selectFields}
        FROM products p
        LEFT JOIN (
            SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
            FROM product_reviews
            GROUP BY product_id
        ) r ON p.id = r.product_id
        WHERE p.original_price > p.price
        ORDER BY ((p.original_price - p.price) / p.original_price) DESC";
    $offers_result = $conn->query($offers_sql);
} else {
    // If original_price column doesn't exist, get products with active discounts
    $offers_sql = "SELECT {$selectFields}
        FROM products p
        INNER JOIN product_discounts pd ON p.id = pd.product_id
        LEFT JOIN (
            SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
            FROM product_reviews
            GROUP BY product_id
        ) r ON p.id = r.product_id
        WHERE pd.is_active = 1 AND (pd.end_date IS NULL OR pd.end_date > NOW())
        ORDER BY pd.discount_value DESC";
    $offers_result = $conn->query($offers_sql);
}

if ($offers_result === false) {
    die("SQL Error: " . $conn->error);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Build Your Gaming PC</title>
    <link rel="stylesheet" href="style.css"> <!-- Link your CSS file -->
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
                <li><a href="compare_products.php">Compare<?php echo (isset($_SESSION['compare_products']) && !empty($_SESSION['compare_products'])) ? ' (' . count($_SESSION['compare_products']) . ')' : ''; ?></a></li>
                <li><a href="AboutUS.php">About Us</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="mission.php">Mission</a></li>
                <li><a href="VISION.php">Vision</a></li>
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

    <?php if (isset($compare_message)): ?>
        <div class="message <?php echo $compare_message_type; ?>" style="max-width: 600px; margin: 20px auto; padding: 15px; border-radius: 8px; text-align: center; font-weight: 500; border-left: 4px solid;">
            <?php echo htmlspecialchars($compare_message); ?>
        </div>
    <?php endif; ?>

    <!-- Slider -->
    <div class="slider-container">
        <div class="slider">
            <img src="upload/shopping.webp" class="slide active" alt="Slide 1">
            <img src="upload/shopping (1).webp" class="slide" alt="Slide 2">
            <img src="upload/shopping (2).webp" class="slide" alt="Slide 3">
            <button class="prev" onclick="plusSlides(-1)">&#10094;</button>
            <button class="next" onclick="plusSlides(1)">&#10095;</button>
        </div>
    </div>

    <style>
        .slider-container { max-width: 900px; margin: 30px auto 0 auto; position: relative; }
        .slider { position: relative; overflow: hidden; border-radius: 10px; }
        .slider img { width: 100%; display: none; transition: opacity 0.5s; }
        .slider img.active { display: block; }
        .slider .prev, .slider .next {
            position: absolute; top: 50%; transform: translateY(-50%);
            background: rgba(0,0,0,0.5); color: #fff; border: none; padding: 10px 16px;
            cursor: pointer; border-radius: 50%; font-size: 22px; z-index: 2;
        }
        .slider .prev { left: 10px; }
        .slider .next { right: 10px; }

        .product { position: relative; }
        .product .discount-badge {
            position: absolute;
            top: 18px;
            right: 18px;
            background: #ff4d4d;
            color: #fff;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
        }
        .product .price-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }
        .product .offer-price {
            color: #d32f2f;
            font-size: 1.2rem;
            font-weight: 700;
        }
        .product .old-price {
            color: #888;
            text-decoration: line-through;
            font-size: 0.95rem;
        }
        .product .rating { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; font-size: 16px; }
        .product .rating .star { color: #ddd; font-size: 18px; }
        .product .rating .star.filled { color: #ffb400; }
        .product .rating .rating-text { font-size: 14px; color: #444; }

        .product-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            margin-top: 15px;
        }
        .product-actions form,
        .product-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .shop-btn {
            padding: 8px 16px;
            font-size: 0.9rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.2s;
            font-weight: 500;
            margin: 0 2px;
            box-shadow: 0 2px 8px #0001;
            text-decoration: none;
        }
        .shop-btn.cart {
            background:#333;
            color: #fff;
        }
        .shop-btn.details {
            background:#333;
            color: #fff;
        }
        .shop-btn.wishlist {
            background: #e74c3c;
            color: #fff;
        }
        .shop-btn.wishlist:hover {
            background: #c0392b;
        }

        .shop-btn.compare {
            background: #667eea;
            color: #fff;
        }

        .shop-btn.compare:hover {
            background: #5a67d8;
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

    <script>
        let slideIndex = 0;
        const slides = document.querySelectorAll('.slide');
        const showSlides = (n) => {
            slides.forEach((img, i) => {
                img.classList.remove('active');
                if (i === n) img.classList.add('active');
            });
        };
        function plusSlides(n) {
            slideIndex += n;
            if (slideIndex >= slides.length) slideIndex = 0;
            if (slideIndex < 0) slideIndex = slides.length - 1;
            showSlides(slideIndex);
        }
        // Auto slide
        setInterval(() => { plusSlides(1); }, 4000);
        // Init
        document.addEventListener('DOMContentLoaded', () => { showSlides(slideIndex); });

        // Wishlist message handling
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

    <!-- Main Content -->
    <div class="container">

        <!-- Bulk Offers Section -->
        <?php
        // Fetch active bulk offers
        $bulk_offers_sql = "SELECT * FROM bulk_offers
                           WHERE is_active = 1
                           AND (end_date IS NULL OR end_date > NOW())
                           ORDER BY created_at DESC
                           LIMIT 3";
        $bulk_offers_result = $conn->query($bulk_offers_sql);
        ?>

        <?php if ($bulk_offers_result && $bulk_offers_result->num_rows > 0): ?>
            <h2>🎉 Active Offers & Promotions</h2>
            <div class="offers-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 40px;">
                <?php while ($offer = $bulk_offers_result->fetch_assoc()): ?>
                    <div class="offer-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 25px; border-radius: 12px; box-shadow: 0 8px 20px rgba(0,0,0,0.15);">
                        <div style="font-size: 1.8rem; margin-bottom: 15px;">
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
                        <h3 style="margin-bottom: 10px; font-size: 1.4rem;"><?php echo htmlspecialchars($offer['offer_name']); ?></h3>
                        <div style="font-size: 1.6rem; font-weight: bold; margin: 15px 0;">
                            <?php
                            if ($offer['discount_type'] === 'percentage') {
                                echo $offer['discount_value'] . '% OFF';
                            } else {
                                echo '₹' . number_format($offer['discount_value'], 0) . ' OFF';
                            }
                            ?>
                        </div>
                        <p style="margin-bottom: 15px; opacity: 0.9;"><?php echo htmlspecialchars($offer['offer_description'] ?? 'Limited time offer!'); ?></p>

                        <?php if (!empty($offer['coupon_code'])): ?>
                            <div style="background: rgba(255,255,255,0.2); padding: 10px; border-radius: 8px; margin: 15px 0; text-align: center;">
                                <strong>🎫 Coupon Code:</strong>
                                <code style="background: rgba(255,255,255,0.3); padding: 4px 8px; border-radius: 4px; font-family: monospace; font-size: 1.1rem;">
                                    <?php echo htmlspecialchars($offer['coupon_code']); ?>
                                </code>
                            </div>
                        <?php endif; ?>

                        <div style="font-size: 0.9rem; opacity: 0.8; margin-top: 15px;">
                            <?php if ($offer['end_date']): ?>
                                ⏰ <strong>Valid until:</strong> <?php echo date('M d, Y', strtotime($offer['end_date'])); ?>
                            <?php else: ?>
                                🔄 <strong>Ongoing offer</strong>
                            <?php endif; ?>
                        </div>

                        <div style="margin-top: 20px; text-align: center;">
                            <a href="view_offers.php" style="background: rgba(255,255,255,0.2); color: white; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block; transition: background 0.3s;">
                                View All Offers →
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>

        <?php if ($offers_result && $offers_result->num_rows > 0): ?>
            <h2>🔥 Special Deals & Discounts</h2>
            <p style="text-align: center; color: #666; margin-bottom: 30px; font-style: italic;">Limited time offers on selected gaming products</p>
            <div class="products">
                <?php while ($offer = $offers_result->fetch_assoc()): ?>
                    <?php
                    $avgRating = round((float)$offer['avg_rating'], 1);
                    $ratingCount = (int)$offer['review_count'];

                    // Get discount information for this product
                    $discount_info = getProductDiscount($offer['id'], $offer['price'], 0, $conn);
                    $offerPrice = number_format($discount_info['final_price']);
                    $originalPrice = number_format($discount_info['original_price']);
                    $discountPercent = $discount_info['savings_percent'];
                    ?>
                    <div class="product">
                        <?php if ($discountPercent > 0): ?>
                            <div class="discount-badge">-<?php echo round($discountPercent); ?>%</div>
                        <?php endif; ?>
                        <img src="upload/<?php echo htmlspecialchars($offer['image']); ?>" alt="Product Image" width="300">
                        <h3><?php echo htmlspecialchars($offer['name']); ?></h3>
                        <div class="rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="star<?php echo $i <= round($avgRating) ? ' filled' : ''; ?>">&#9733;</span>
                            <?php endfor; ?>
                            <span class="rating-text">
                                <?php echo $ratingCount > 0 ? "{$avgRating} ({$ratingCount})" : 'No reviews yet'; ?>
                            </span>
                        </div>
                        <div class="price-row">
                            <span class="offer-price">₹<?php echo $offerPrice; ?></span>
                            <?php if ($discountPercent > 0): ?>
                                <span class="old-price">₹<?php echo $originalPrice; ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if ($discount_info['offer_title']): ?>
                            <div style="background: #e8f5e8; color: #2e7d32; padding: 8px; border-radius: 6px; margin: 10px 0; font-size: 0.9rem; font-weight: bold; text-align: center;">
                                🎯 <?php echo htmlspecialchars($discount_info['offer_title']); ?>
                            </div>
                        <?php endif; ?>

                        <p><?php echo htmlspecialchars(substr($offer['description'], 0, 100)) . (strlen($offer['description']) > 100 ? '...' : ''); ?></p>

                        <div class="product-actions">
                            <form method="post" action="add_to_cart.php">
                                <input type="hidden" name="product_id" value="<?= $offer['id'] ?>">
                                <button type="submit" class="shop-btn cart">AddCart</button>
                            </form>
                            <?php if (isset($_SESSION['user_id'])): ?>
                            <form method="post" action="add_to_wishlist.php">
                                <input type="hidden" name="product_id" value="<?= $offer['id'] ?>">
                                <input type="hidden" name="return_url" value="index.php">
                                <button type="submit" class="shop-btn wishlist">❤️ Wishlist</button>
                            </form>
                            <?php endif; ?>
                            <a href="viewdetails.php?id=<?= $offer['id'] ?>" class="shop-btn details">ViewDetails</a>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="product_id" value="<?= $offer['id'] ?>">
                                <button type="submit" name="add_to_compare" class="shop-btn compare" style="background: #667eea;">🔍 Compare</button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>

        <!-- Offers Summary Section -->
        <div class="offers-summary" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 30px; border-radius: 12px; margin: 40px 0; text-align: center;">
            <h3 style="margin-bottom: 15px;">🎊 Exclusive Offers Available!</h3>
            <p style="margin-bottom: 20px; opacity: 0.9;">Don't miss out on our amazing deals and discounts. Check out all our current offers!</p>
            <div style="display: flex; justify-content: center; gap: 20px; flex-wrap: wrap;">
                <?php
                // Get offer statistics
                $total_offers = $conn->query("SELECT COUNT(*) as count FROM bulk_offers WHERE is_active = 1 AND (end_date IS NULL OR end_date > NOW())")->fetch_assoc()['count'];

                // Count discounted products (products with active discounts)
                $discounted_products_query = "SELECT COUNT(DISTINCT p.id) as count
                    FROM products p
                    INNER JOIN product_discounts pd ON p.id = pd.product_id
                    WHERE pd.is_active = 1 AND (pd.end_date IS NULL OR pd.end_date > NOW())";
                $discounted_products = $conn->query($discounted_products_query)->fetch_assoc()['count'];
                ?>
                <div style="background: rgba(255,255,255,0.2); padding: 15px; border-radius: 8px; min-width: 120px;">
                    <div style="font-size: 2rem; font-weight: bold;"><?php echo $total_offers; ?></div>
                    <div style="font-size: 0.9rem; opacity: 0.9;">Active Offers</div>
                </div>
                <div style="background: rgba(255,255,255,0.2); padding: 15px; border-radius: 8px; min-width: 120px;">
                    <div style="font-size: 2rem; font-weight: bold;"><?php echo $discounted_products; ?></div>
                    <div style="font-size: 0.9rem; opacity: 0.9;">On Sale Now</div>
                </div>
            </div>
            <a href="view_offers.php" style="display: inline-block; margin-top: 20px; background: rgba(255,255,255,0.2); color: white; padding: 12px 25px; border-radius: 6px; text-decoration: none; font-weight: bold; transition: background 0.3s;">
                View All Offers →
            </a>
        </div>

        <h2>🏪 Our Regular Products</h2>
        <p style="text-align: center; color: #666; margin-bottom: 30px; font-style: italic;">Browse our complete collection of gaming products at regular prices</p>
        <div class="products">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php $avgRating = round((float)$row['avg_rating'], 1); ?>
                    <?php $ratingCount = (int)$row['review_count']; ?>
                    <?php $discountPercent = isset($row['original_price']) && $row['original_price'] > $row['price'] ? round((($row['original_price'] - $row['price']) / $row['original_price']) * 100) : 0; ?>
                    <div class="product">
                        <?php if ($discountPercent > 0): ?>
                            <div class="discount-badge">-<?php echo $discountPercent; ?>%</div>
                        <?php endif; ?>
                        <img src="upload/<?php echo htmlspecialchars($row['image']); ?>" alt="Product Image" width="300">
                        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                        <div class="rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="star<?php echo $i <= round($avgRating) ? ' filled' : ''; ?>">&#9733;</span>
                            <?php endfor; ?>
                            <span class="rating-text">
                                <?php echo $ratingCount > 0 ? "{$avgRating} ({$ratingCount})" : 'No reviews yet'; ?>
                            </span>
                        </div>
                        <?php if ($discountPercent > 0): ?>
                            <div class="price-row">
                                <span class="offer-price">₹<?php echo number_format($row['price']); ?></span>
                                <span class="old-price">₹<?php echo number_format($row['original_price']); ?></span>
                            </div>
                        <?php else: ?>
                            <div class="price-row">
                                <span class="offer-price">₹<?php echo number_format($row['price']); ?></span>
                            </div>
                        <?php endif; ?>
                        <p><?php echo htmlspecialchars($row['description']); ?></p>
                        <div class="product-actions">
                            <form method="post" action="add_to_cart.php">
                                <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                <button type="submit" class="shop-btn cart">AddCart</button>
                            </form>
                            <?php if (isset($_SESSION['user_id'])): ?>
                            <form method="post" action="add_to_wishlist.php">
                                <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                <input type="hidden" name="return_url" value="index.php">
                                <button type="submit" class="shop-btn wishlist">❤️ Wishlist</button>
                            </form>
                            <?php endif; ?>
                            <a href="viewdetails.php?id=<?= $row['id'] ?>" class="shop-btn details">ViewDetails</a>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                <button type="submit" name="add_to_compare" class="shop-btn compare" style="background: #667eea;">🔍 Compare</button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No products found.</p>
            <?php endif; ?>
        </div>
        <a href="shop.php" class="view-all">View All Products</a>
    </div>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-column">
                <h4>Exclusive</h4>
                <ul>
                    <li>Subscribe</li>
                    <li>Get 10% off your first order</li>
                    <li>
                        <div class="subscribe">
                            <input type="email" placeholder="Enter your email">
                            <button  type="submit">Send</button>    
                        </div>
                    </li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Support</h4>
                <ul>
                    <li>2nd Floor, near Indira circle, Rajkot, Gujarat</li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Account</h4>
                <ul>
                    <!-- <li><a href="#">My Account</a></li> -->
                    <li><a href="login.php">Login / Register</a></li>
                    <li><a href="#">Cart</a></li>
                    <!-- <li><a href="#">Favourite</a></li> -->
                    <li><a href="shop.php">Shop</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Quick Link</h4>
                <ul>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms Of Use</a></li>
                    <li><a href="#">FAQ</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Follow Us</h4>
                <div class="social-icons">
                    <a href="#"><i class="fab fa-facebook-f">f</i></a>
                    <a href="#"><i class="fab fa-instagram">in</i></a>
                    <a href=""><i class="fab fa-twitter">t</i></a>
                    <a href="#"><i class="fab fa-youtube">y</i></a>
                </div>
            </div>
        </div>
    </footer>

</body>

</html>

<?php
$conn->close();
?>