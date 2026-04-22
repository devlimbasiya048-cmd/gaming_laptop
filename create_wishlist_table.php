<?php
require_once 'db_connection.php';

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
    echo "<h2>Wishlist table created successfully!</h2>";
    echo "<p>You can now use the wishlist functionality.</p>";
    echo "<a href='shop.php'>Go to Shop</a>";
} else {
    echo "<h2>Error creating wishlist table: " . $conn->error . "</h2>";
}

$conn->close();
?>