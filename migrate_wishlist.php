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
    echo "Wishlist table created successfully.<br>\n";
} else {
    echo "Error creating wishlist table: " . $conn->error . "<br>\n";
}

echo "Wishlist migration completed.";
?>