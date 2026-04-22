<?php
require_once 'db_connection.php';

$sql = "CREATE TABLE IF NOT EXISTS bulk_offers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    offer_name VARCHAR(255) NOT NULL,
    offer_type ENUM('percentage', 'fixed') NOT NULL,
    category_id INT,
    discount_type ENUM('percentage', 'fixed') NOT NULL,
    discount_value DECIMAL(10, 2) NOT NULL,
    offer_description TEXT,
    coupon_code VARCHAR(50),
    is_active TINYINT(1) DEFAULT 1,
    end_date DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Table 'bulk_offers' created successfully!";
} else {
    echo "❌ Error creating table: " . $conn->error;
}

$conn->close();
?>
