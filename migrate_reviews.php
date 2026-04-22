<?php
require_once 'db_connection.php';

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

if ($conn->query($create_reviews) === TRUE) {
    echo "<h2>Product reviews table created successfully!</h2>";
    echo "<p>Review feature is ready to use.</p>";
} else {
    echo "<h2>Error creating product reviews table:</h2>";
    echo "<pre>" . htmlspecialchars($conn->error) . "</pre>";
}

$conn->close();
?>