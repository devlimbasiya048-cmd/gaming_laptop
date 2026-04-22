<?php
require_once 'db_connection.php';

// Create optional original_price column for special offers
$sql = "ALTER TABLE products ADD COLUMN IF NOT EXISTS original_price DECIMAL(10,2) NULL AFTER price";
if ($conn->query($sql) === true) {
    echo "Migration complete: original_price column is now available.\n";
} else {
    if (stripos($conn->error, 'duplicate column name') !== false || stripos($conn->error, 'already exists') !== false) {
        echo "Migration skipped: original_price column already exists.\n";
    } else {
        echo "Migration failed: " . $conn->error . "\n";
    }
}

$conn->close();
