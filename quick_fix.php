<?php
require_once 'db_connection.php';

echo "<h2>Quick Fix for admin_users table</h2>";

// Try to add the name column directly
$alter_sql = "ALTER TABLE admin_users ADD COLUMN name VARCHAR(100) NOT NULL DEFAULT 'Administrator' AFTER id";

if ($conn->query($alter_sql)) {
    echo "<p style='color: green; font-size: 18px;'>✅ SUCCESS: 'name' column added to admin_users table!</p>";
    echo "<p>You can now access the admin users management page.</p>";
} else {
    // Check if the error is because column already exists
    if (strpos($conn->error, 'Duplicate column name') !== false) {
        echo "<p style='color: blue;'>ℹ️ The 'name' column already exists. The error might be from a different issue.</p>";
    } else {
        echo "<p style='color: red;'>❌ Error: " . $conn->error . "</p>";
    }
}

// Check current table structure
echo "<h3>Current admin_users table structure:</h3>";
$result = $conn->query('DESCRIBE admin_users');
if ($result) {
    echo "<ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li><strong>" . $row['Field'] . "</strong> - " . $row['Type'] . "</li>";
    }
    echo "</ul>";
}

echo "<p><a href='admin/manage_admin_users.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>← Try Admin Users Management</a></p>";
?>