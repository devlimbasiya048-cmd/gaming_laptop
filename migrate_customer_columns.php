<?php
require_once 'db_connection.php';

echo "Starting migration to add customer columns...<br>";

// Add mobile column if it doesn't exist
$check_mobile = $conn->query("SHOW COLUMNS FROM customers LIKE 'mobile'");
if ($check_mobile->num_rows === 0) {
    $conn->query("ALTER TABLE customers ADD COLUMN mobile VARCHAR(15) AFTER email");
    echo "✓ Added 'mobile' column<br>";
} else {
    echo "✓ 'mobile' column already exists<br>";
}

// Add pin column if it doesn't exist
$check_pin = $conn->query("SHOW COLUMNS FROM customers LIKE 'pin'");
if ($check_pin->num_rows === 0) {
    $conn->query("ALTER TABLE customers ADD COLUMN pin VARCHAR(10) AFTER address");
    echo "✓ Added 'pin' column<br>";
} else {
    echo "✓ 'pin' column already exists<br>";
}

// Add city column if it doesn't exist
$check_city = $conn->query("SHOW COLUMNS FROM customers LIKE 'city'");
if ($check_city->num_rows === 0) {
    $conn->query("ALTER TABLE customers ADD COLUMN city VARCHAR(100) AFTER pin");
    echo "✓ Added 'city' column<br>";
} else {
    echo "✓ 'city' column already exists<br>";
}

// Add state column if it doesn't exist
$check_state = $conn->query("SHOW COLUMNS FROM customers LIKE 'state'");
if ($check_state->num_rows === 0) {
    $conn->query("ALTER TABLE customers ADD COLUMN state VARCHAR(100) AFTER city");
    echo "✓ Added 'state' column<br>";
} else {
    echo "✓ 'state' column already exists<br>";
}

echo "<br>Migration completed successfully!<br>";
echo "You can now delete this file.";
?>
