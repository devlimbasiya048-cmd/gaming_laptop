<?php
require_once 'db_connection.php';

try {
    // Check if is_read column exists
    $result = $conn->query("DESCRIBE contact_messages");
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    if (!in_array('is_read', $columns)) {
        // Add is_read column if it doesn't exist
        $alter_sql = "ALTER TABLE contact_messages ADD COLUMN is_read BOOLEAN DEFAULT FALSE AFTER message";
        if ($conn->query($alter_sql)) {
            echo "✅ Successfully added 'is_read' column to contact_messages table<br>";
        } else {
            echo "❌ Error adding is_read column: " . $conn->error . "<br>";
        }
    } else {
        echo "✅ 'is_read' column already exists in contact_messages table<br>";
    }
    
    echo "<br><strong>Fix applied! The admin dashboard should now work correctly.</strong><br>";
    echo "You can now visit: <a href='admin/admin_dashboard.php'>Admin Dashboard</a>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

$conn->close();
?>
