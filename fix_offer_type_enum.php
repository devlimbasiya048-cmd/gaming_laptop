<?php
require_once 'db_connection.php';

$sql = "ALTER TABLE bulk_offers MODIFY COLUMN offer_type ENUM('category_wide', 'seasonal', 'flash_sale', 'bundle') NOT NULL";

if ($conn->query($sql) === TRUE) {
    echo "✅ Table schema updated successfully!";
} else {
    echo "❌ Error: " . $conn->error;
}

$conn->close();
?>
