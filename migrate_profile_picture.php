<?php
require_once 'db_connection.php';

try {
    // Check if profile_picture column exists
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_picture'");
    
    if ($result->num_rows === 0) {
        // Add profile_picture column
        $conn->query("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) DEFAULT NULL AFTER email");
        echo "<div style='background: #e8f5e8; color: #2e7d32; padding: 15px; border-radius: 5px; margin: 10px;'>";
        echo "<strong>✅ Success!</strong> profile_picture column added to users table.";
        echo "</div>";
    } else {
        echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px;'>";
        echo "<strong>ℹ️ Info:</strong> profile_picture column already exists.";
        echo "</div>";
    }
    
    // Create upload directory if it doesn't exist
    if (!is_dir('upload/profile_pictures')) {
        mkdir('upload/profile_pictures', 0777, true);
        echo "<div style='background: #e8f5e8; color: #2e7d32; padding: 15px; border-radius: 5px; margin: 10px;'>";
        echo "<strong>✅ Success!</strong> upload/profile_pictures directory created.";
        echo "</div>";
    }
    
    echo "<div style='background: #e8f5e8; color: #2e7d32; padding: 15px; border-radius: 5px; margin: 10px;'>";
    echo "<strong>✅ Migration Complete!</strong> Profile picture system is ready.";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #ffe7e7; color: #b30000; padding: 15px; border-radius: 5px; margin: 10px;'>";
    echo "<strong>❌ Error:</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Profile Picture Migration</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 40px auto; }
    </style>
</head>
<body>
    <h2>Profile Picture System Setup</h2>
    <p><a href="index.php">← Back to Home</a></p>
</body>
</html>
