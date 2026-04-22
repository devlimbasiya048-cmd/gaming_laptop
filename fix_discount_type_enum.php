<?php
require_once 'db_connection.php';

// Fix bulk_offers table
$sql1 = "ALTER TABLE bulk_offers MODIFY COLUMN discount_type ENUM('percentage', 'fixed_amount') NOT NULL";

// Fix coupon_codes table
$sql2 = "ALTER TABLE coupon_codes MODIFY COLUMN discount_type ENUM('percentage', 'fixed_amount') NOT NULL";

if ($conn->query($sql1) === TRUE) {
    echo "✅ bulk_offers discount_type updated successfully!<br>";
} else {
    echo "❌ Error updating bulk_offers: " . $conn->error . "<br>";
}

if ($conn->query($sql2) === TRUE) {
    echo "✅ coupon_codes discount_type updated successfully!";
} else {
    echo "❌ Error updating coupon_codes: " . $conn->error;
}

$conn->close();
?>
