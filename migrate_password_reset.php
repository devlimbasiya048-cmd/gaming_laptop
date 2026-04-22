<?php
require_once 'db_connection.php';

// Add reset_token and reset_token_expires columns to users table if they don't exist
$alter_users = "ALTER TABLE users ADD COLUMN reset_token VARCHAR(64) DEFAULT NULL, ADD COLUMN reset_token_expires DATETIME DEFAULT NULL;";

try {
    if ($conn->query($alter_users) === TRUE) {
        echo "✅ Password reset columns added successfully to users table.<br>\n";
    } else {
        // Check if error is because columns already exist
        if (strpos($conn->error, 'Duplicate column name') !== false) {
            echo "✅ Password reset columns already exist in users table.<br>\n";
        } else {
            echo "Error: " . $conn->error . "<br>\n";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>\n";
}

echo "<br><strong>Migration completed!</strong> Users can now use the forgot password feature.<br>";
echo "Visit: <a href='forgot_password.php'>Forgot Password Page</a>";
?>
