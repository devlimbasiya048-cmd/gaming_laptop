<?php
session_start();
require_once 'db_connection.php';
require_once 'offer_helper.php';

// Function to get product rating and review count
function getProductRating($product_id, $conn) {
    $query = "SELECT AVG(rating) AS avg_rating, COUNT(*) AS review_count FROM product_reviews WHERE product_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    return [
        'avg_rating' => $data['avg_rating'] ? round($data['avg_rating'], 1) : 0,
        'review_count' => $data['review_count'] ? $data['review_count'] : 0
    ];
}

// Get search and filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$min_price = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : '';
$max_price = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name_asc';
$special_offers = isset($_GET['special_offers']) ? true : false;

// Check if original_price column exists
$hasOriginalPrice = false;
$columnCheck = $conn->query("SHOW COLUMNS FROM products LIKE 'original_price'");
if ($columnCheck && $columnCheck->num_rows > 0) {
    $hasOriginalPrice = true;
}

// Build SQL query with filters
$selectFields = "p.*";
if ($hasOriginalPrice) {
    $selectFields .= ", p.original_price";
}
$sql = "SELECT {$selectFields} FROM products p WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

if (!empty($min_price)) {
    $sql .= " AND price >= ?";
    $params[] = $min_price;
    $types .= 'd';
}

if (!empty($max_price)) {
    $sql .= " AND price <= ?";
    $params[] = $max_price;
    $types .= 'd';
}

if ($special_offers && $hasOriginalPrice) {
    $sql .= " AND original_price > price";
}

// Add sorting
switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY price DESC";
        break;
    case 'name_desc':
        $sql .= " ORDER BY name DESC";
        break;
    default:
        $sql .= " ORDER BY name ASC";
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<style>
    .shop-btn {
        padding: 10px 22px;
        font-size: 1rem;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        transition: background 0.2s;
        font-weight: 500;
        margin: 0 2px;
        box-shadow: 0 2px 8px #0001;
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

    .product-rating {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin: 12px 0;
        font-size: 0.95rem;
    }

    .stars {
        color: #ffc107;
        font-size: 1.1rem;
        letter-spacing: 2px;
    }

    .rating-text {
        color: #666;
        font-size: 0.9rem;
    }

    .discount-badge.flash {
        background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }

    .offer-title {
        font-weight: 600;
        text-align: center;
        margin: 5px 0;
    }

    .price-row {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin: 10px 0;
    }

    .offer-price {
        font-size: 1.4rem;
        font-weight: bold;
        color: #e74c3c;
    }

    .old-price {
        text-decoration: line-through;
        color: #999;
        font-size: 1rem;
    }

    .savings-info {
        background: #f0f0f0;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 0.85rem;
        color: #27ae60;
        font-weight: 600;
    }

    .rating-value {
        font-weight: bold;
        color: #333;
    }
  
</style>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop - Planet Infoworld</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            margin: 0;
            font-family: "Segoe UI", sans-serif;
            background-color: #fff;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 60px auto;
            padding: 20px;
        }
        .product-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            justify-content: center;
        }
        .product {
            border: 1px solid #ddd;
            padding: 20px;
            flex: 1 1 calc(33.333% - 24px);
            max-width: 360px;
            box-sizing: border-box;
            border-radius: 12px;
            transition: box-shadow 0.3s, transform 0.3s;
            background-color: #fafafa;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .product:hover {
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
            transform: translateY(-3px);
        }
        .product img {
            width: 100%;
            height: 220px;
            object-fit: contain;
            margin-bottom: 15px;
        }
        .product { position: relative; }
        .product .discount-badge {
            position: absolute;
            top: 10px;
            right: 10px;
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
            justify-content: center;
            margin-bottom: 12px;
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
        .product h3 {
            font-size: 20px;
            margin: 10px 0 10px;
            color: #222;
        }
        .product-description {
            font-size: 0.95rem;
            color: #555;
            line-height: 1.5;
            min-height: 88px;
            margin-bottom: 16px;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .price {
            font-weight: bold;
            color: #222;
            margin-bottom: 12px;
        }
        .product-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            margin-top: auto;
        }
        .product-actions form,
        .product-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .product-actions .shop-btn {
            min-width: 100px;
            padding: 10px 18px;
            margin: 0;
        }
        @media (max-width: 1024px) {
            .product {
                flex: 1 1 calc(50% - 24px);
            }
        }
        @media (max-width: 768px) {
            .product {
                width: 100%;
                flex: 1 1 100%;
            }
            .product img {
                height: 180px;
            }
            .search-filter-section form {
                flex-direction: column;
                align-items: stretch;
            }
            .search-filter-section input, .search-filter-section select {
                width: 100% !important;
            }
        }
            .product img {
                height: 160px;
            }
            .search-filter-section form {
                flex-direction: column;
                align-items: stretch;
            }
            .search-filter-section input, .search-filter-section select {
                width: 100% !important;
            }
        }

        .search-filter-section button:hover {
            background: #5568d3 !important;
        }

        .search-filter-section a:hover {
            background: #5a6268 !important;
        }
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
    <!-- Navbar (copied like Mission page) -->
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

    <!-- Display Cart Messages -->
    <?php if (isset($_SESSION['cart_message'])): ?>
        <div style="position: fixed; top: 80px; right: 20px; z-index: 1000; padding: 18px 25px; border-radius: 8px; max-width: 400px; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,0.15); animation: slideDown 0.3s ease;">
            <?php 
                $msg_type = $_SESSION['cart_message_type'] ?? 'info';
                if ($msg_type === 'error') {
                    echo '<div style="background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545;">';
                } elseif ($msg_type === 'warning') {
                    echo '<div style="background: #fff3cd; color: #856404; border-left: 4px solid #ffc107;">';
                } else {
                    echo '<div style="background: #d1ecf1; color: #0c5460; border-left: 4px solid #17a2b8;">';
                }
                echo htmlspecialchars($_SESSION['cart_message']);
                echo '</div>';
                unset($_SESSION['cart_message']);
                unset($_SESSION['cart_message_type']);
            ?>
        </div>
        <style>
            @keyframes slideDown {
                from { opacity: 0; transform: translateY(-20px); }
                to { opacity: 1; transform: translateY(0); }
            }
        </style>
        <script>
            setTimeout(() => {
                const msg = document.querySelector('[style*="position: fixed"]');
                if (msg) msg.remove();
            }, 5000);
        </script>
    <?php endif; ?>

    <!-- Shop Section -->
    <div class="container">
        <!-- Search and Filter Section -->
        <div class="search-filter-section" style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
            <form method="GET" action="shop.php" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: center;">
                <!-- Search Input -->
                <div style="flex: 1; min-width: 200px;">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search products..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
                </div>

                <!-- Price Range -->
                <div style="display: flex; gap: 10px; align-items: center;">
                    <input type="number" name="min_price" value="<?php echo htmlspecialchars($min_price); ?>" 
                           placeholder="Min Price" style="width: 100px; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
                    <span>to</span>
                    <input type="number" name="max_price" value="<?php echo htmlspecialchars($max_price); ?>" 
                           placeholder="Max Price" style="width: 100px; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
                </div>

                <!-- Sort Options -->
                <div>
                    <select name="sort" style="padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
                        <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>Name A-Z</option>
                        <option value="name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>Name Z-A</option>
                        <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Price Low-High</option>
                        <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Price High-Low</option>
                    </select>
                </div>

                <!-- Special Offers -->
                <?php if ($hasOriginalPrice): ?>
                <div style="display: flex; align-items: center; gap: 5px;">
                    <input type="checkbox" name="special_offers" value="1" id="special_offers" <?php echo $special_offers ? 'checked' : ''; ?> style="margin: 0;">
                    <label for="special_offers" style="font-size: 14px; margin: 0;">Special Offers Only</label>
                </div>
                <?php endif; ?>

                <!-- Buttons -->
                <div style="display: flex; gap: 10px;">
                    <button type="submit" style="padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; transition: background 0.3s;">Search</button>
                    <a href="shop.php" style="padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; transition: background 0.3s;">Clear</a>
                </div>
            </form>
        </div>

        <!-- Results Count -->
        <div style="margin-bottom: 20px; color: #666;">
            <?php
            $total_products = $result->num_rows;
            echo "<p>Showing $total_products product" . ($total_products != 1 ? 's' : '');
            if (!empty($search)) echo " for \"$search\"";
            echo "</p>";
            ?>
        </div>

        <div class="product-grid">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php 
                    // Get discount info for this product
                    $discount_info = getProductDiscount($row['id'], $row['price'], $row['category_id'] ?? null, $conn);
                    $discountPercent = $discount_info['has_discount'] ? round($discount_info['savings_percent']) : 0;
                    ?>
                    <div class="product">
                        <?php if ($discountPercent > 0): ?>
                            <div class="discount-badge <?php echo $discount_info['is_flash_sale'] ? 'flash' : ''; ?>">
                                <?php echo $discount_info['is_flash_sale'] ? '⚡ FLASH' : '🏷️ OFFER'; ?> 
                                <?php echo $discount_info['discount_type'] === 'percentage' ? '-' . $discountPercent . '%' : '-₹' . number_format($discount_info['savings'], 0); ?>
                            </div>
                        <?php endif; ?>
                        <img src="upload/<?php echo htmlspecialchars($row['image']); ?>" alt="Product Image">
                        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                        <?php if ($discount_info['has_discount'] && $discount_info['offer_title']): ?>
                            <div class="offer-title" style="color: #e74c3c; font-size: 0.9rem; margin-bottom: 5px;">
                                <?php echo htmlspecialchars($discount_info['offer_title']); ?>
                            </div>
                        <?php endif; ?>
                        <p class="product-description"><?php echo htmlspecialchars($row['description']); ?></p>
                        
                        <!-- Product Rating -->
                        <?php 
                            $rating_data = getProductRating($row['id'], $conn);
                            $avg_rating = $rating_data['avg_rating'];
                            $review_count = $rating_data['review_count'];
                        ?>
                        <div class="product-rating">
                            <span class="stars">
                                <?php 
                                    $full_stars = floor($avg_rating);
                                    $has_half_star = ($avg_rating - $full_stars) >= 0.5;
                                    
                                    for ($i = 0; $i < $full_stars; $i++) echo '★';
                                    if ($has_half_star) echo '☆';
                                    for ($i = (floor($avg_rating) + ($has_half_star ? 1 : 0)); $i < 5; $i++) echo '☆';
                                ?>
                            </span>
                            <span class="rating-value"><?php echo $avg_rating > 0 ? $avg_rating : 'N/A'; ?></span>
                            <span class="rating-text">(<?php echo $review_count; ?> reviews)</span>
                        </div>
                        
                        <?php if ($discount_info['has_discount']): ?>
                            <div class="price-row">
                                <span class="offer-price">₹<?php echo number_format($discount_info['final_price']); ?>/-</span>
                                <span class="old-price">₹<?php echo number_format($discount_info['original_price']); ?>/-</span>
                                <span class="savings-info">Save ₹<?php echo number_format($discount_info['savings'], 0); ?></span>
                            </div>
                        <?php else: ?>
                            <p class="price">₹<?php echo number_format($row['price']); ?>/-</p>
                        <?php endif; ?>
                        <div class="product-actions">
                            <form method="post" action="add_to_cart.php">
                                <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                <button type="submit" class="shop-btn cart">AddCart</button>
                            </form>
                            <?php if (isset($_SESSION['user_id'])): ?>
                            <form method="post" action="add_to_wishlist.php">
                                <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                <input type="hidden" name="return_url" value="shop.php">
                                <button type="submit" class="shop-btn wishlist">❤️ Wishlist</button>
                            </form>
                            <?php endif; ?>
                            <a href="compare_products.php?add=<?= $row['id'] ?>" class="shop-btn compare" title="Add to Compare">🔍 Compare</a>
                            <a href="viewdetails.php?id=<?= $row['id'] ?>" class="shop-btn details">ViewDetails</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No products found matching your criteria.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

<?php 
$stmt->close();
$conn->close(); 
?>
