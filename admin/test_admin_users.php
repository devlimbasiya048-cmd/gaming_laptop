<?php
include '../db_connection.php';

// Test database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "Database connected successfully!<br><br>";

// Check admin_users table structure
$result = $conn->query("SHOW COLUMNS FROM admin_users");
if ($result) {
    echo "admin_users table columns:<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")<br>";
    }
    echo "<br>";
} else {
    echo "Error checking table structure: " . $conn->error . "<br><br>";
}

// Test SELECT query with dynamic columns
$columns_result = $conn->query("SHOW COLUMNS FROM admin_users");
$available_columns = [];
while ($col = $columns_result->fetch_assoc()) {
    $available_columns[] = $col['Field'];
}

$select_columns = [];
if (in_array('name', $available_columns)) {
    $select_columns[] = 'name';
} else {
    $select_columns[] = "'Administrator' as name";
}
$select_columns[] = 'id';
$select_columns[] = 'email';
$select_columns[] = 'created_at';

$query = "SELECT " . implode(', ', $select_columns) . " FROM admin_users ORDER BY created_at DESC LIMIT 5";
$result = $conn->query($query);

if ($result) {
    echo "Test query executed successfully!<br>";
    echo "Found " . $result->num_rows . " admin users:<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- ID: " . $row['id'] . ", Name: " . $row['name'] . ", Email: " . $row['email'] . "<br>";
    }
} else {
    echo "Error executing test query: " . $conn->error . "<br>";
}

$conn->close();
?>