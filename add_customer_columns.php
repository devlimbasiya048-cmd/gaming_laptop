<?php
require_once 'db_connection.php';

// Force strict mode off temporarily for this operation
mysqli_report(MYSQLI_REPORT_OFF);

echo "=== Customer Table Migration ===\n\n";

// Get current columns
$result = $conn->query("SHOW COLUMNS FROM customers");
$existing_columns = [];
while ($row = $result->fetch_assoc()) {
    $existing_columns[] = $row['Field'];
}

echo "Current columns: " . implode(", ", $existing_columns) . "\n\n";

// Define columns to add
$columns_to_add = [
    'mobile' => "VARCHAR(15) DEFAULT NULL AFTER email",
    'pin' => "VARCHAR(10) DEFAULT NULL AFTER address",
    'city' => "VARCHAR(100) DEFAULT NULL",
    'state' => "VARCHAR(100) DEFAULT NULL"
];

// Add missing columns
foreach ($columns_to_add as $col_name => $col_def) {
    if (!in_array($col_name, $existing_columns)) {
        $sql = "ALTER TABLE customers ADD COLUMN $col_name $col_def";
        if ($conn->query($sql)) {
            echo "✓ Added column: $col_name\n";
        } else {
            echo "✗ Failed to add column: $col_name - " . $conn->error . "\n";
        }
    } else {
        echo "✓ Column $col_name already exists\n";
    }
}

// Re-enable strict mode
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Verify final structure
echo "\n=== Final Table Structure ===\n";
$result = $conn->query("SHOW COLUMNS FROM customers");
while ($row = $result->fetch_assoc()) {
    echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
}

echo "\n✓ Migration completed successfully!\n";
?>
