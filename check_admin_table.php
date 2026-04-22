<?php
require_once 'db_connection.php';

echo "<h2>Checking admin_users table structure</h2>";

$result = $conn->query('DESCRIBE admin_users');
if ($result) {
    echo "<h3>admin_users table columns:</h3>";
    echo "<ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li><strong>" . $row['Field'] . "</strong> - " . $row['Type'];
        if ($row['Null'] == 'NO') echo " (NOT NULL)";
        if ($row['Key'] == 'PRI') echo " (PRIMARY KEY)";
        if ($row['Key'] == 'UNI') echo " (UNIQUE)";
        if ($row['Default'] !== null) echo " (DEFAULT: '" . $row['Default'] . "')";
        echo "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>Error: " . $conn->error . "</p>";
}

// Check if name column exists
$check_name = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'name'");
if ($check_name->num_rows > 0) {
    echo "<p style='color: green;'>✅ 'name' column exists</p>";
} else {
    echo "<p style='color: red;'>❌ 'name' column is missing</p>";

    // Try to add the name column
    echo "<h3>Attempting to add 'name' column...</h3>";
    $alter_sql = "ALTER TABLE admin_users ADD COLUMN name VARCHAR(100) NOT NULL DEFAULT 'Administrator' AFTER id";
    if ($conn->query($alter_sql)) {
        echo "<p style='color: green;'>✅ Successfully added 'name' column to admin_users table</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to add 'name' column: " . $conn->error . "</p>";
    }
}

echo "<p><a href='admin/manage_admin_users.php'>← Back to Admin Users Management</a></p>";
?>