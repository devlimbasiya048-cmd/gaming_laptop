<?php
include '../db_connection.php';

// Test database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "Database connected successfully!<br><br>";

// Check orders table structure
$result = $conn->query("SHOW COLUMNS FROM orders");
if ($result) {
    echo "orders table columns:<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")<br>";
    }
    echo "<br>";
} else {
    echo "Error checking table structure: " . $conn->error . "<br><br>";
}

// Test SELECT query
$query = "SELECT id, order_number, status FROM orders ORDER BY id DESC LIMIT 3";
$result = $conn->query($query);

if ($result) {
    echo "Test query executed successfully!<br>";
    echo "Found " . $result->num_rows . " orders:<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- ID: " . $row['id'] . ", Order Number: " . $row['order_number'] . ", Status: " . $row['status'] . "<br>";
    }
} else {
    echo "Error executing test query: " . $conn->error . "<br>";
}

$conn->close();
?>