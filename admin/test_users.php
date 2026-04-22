<?php
include '../db_connection.php';

// Test database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "Database connected successfully!<br><br>";

// Check users table structure
$result = $conn->query("SHOW COLUMNS FROM users");
if ($result) {
    echo "users table columns:<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")<br>";
    }
    echo "<br>";
} else {
    echo "Error checking table structure: " . $conn->error . "<br><br>";
}

// Test SELECT query
$query = "SELECT id, name, username, email, created_at FROM users ORDER BY created_at DESC LIMIT 5";
$result = $conn->query($query);

if ($result) {
    echo "Test query executed successfully!<br>";
    echo "Found " . $result->num_rows . " users:<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- ID: " . $row['id'] . ", Name: " . $row['name'] . ", Username: " . $row['username'] . ", Email: " . $row['email'] . "<br>";
    }
} else {
    echo "Error executing test query: " . $conn->error . "<br>";
}

$conn->close();
?>