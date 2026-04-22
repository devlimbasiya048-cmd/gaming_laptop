<?php
require_once 'db_connection.php';

$sql = "ALTER TABLE coupon_codes ADD COLUMN usage_limit INT DEFAULT NULL";

if ($conn->query($sql) === TRUE) {
    echo "✅ Column 'usage_limit' added to 'coupon_codes' table successfully!";
} else {
    echo "❌ Error adding column: " . $conn->error;
}

$conn->close();
?>