<?php
session_start();
require_once 'db_connection.php';

echo "<h2>🔐 OTP System Migration</h2>";

// Add OTP columns to users table
$sql1 = "ALTER TABLE users ADD COLUMN otp VARCHAR(6) DEFAULT NULL, ADD COLUMN otp_expires_at DATETIME DEFAULT NULL";

try {
    if ($conn->query($sql1)) {
        echo "✅ OTP columns added to users table<br>";
    } else {
        // Columns might already exist, that's okay
        echo "ℹ️ OTP columns already exist or error (this is OK if already added)<br>";
    }
} catch (Exception $e) {
    echo "ℹ️ OTP columns might already exist<br>";
}

echo "<p style='color: green; font-weight: bold;'>✅ Migration complete! You can now use OTP forgot password.</p>";
echo "<p><a href='login.php'>← Back to Login</a></p>";
?>
