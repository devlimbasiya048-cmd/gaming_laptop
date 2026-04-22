<?php
require_once 'db_connection.php';

try {
    // Check if admin_users table exists
    $result = $conn->query("SHOW TABLES LIKE 'admin_users'");
    
    if ($result->num_rows == 0) {
        // Create admin_users table
        $createTableSQL = "
        CREATE TABLE admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
        ";
        
        if ($conn->query($createTableSQL)) {
            echo "<div style='background:#d4edda; padding:20px; margin:10px; border-radius:5px; color:#155724;'>";
            echo "✅ <strong>admin_users table created successfully!</strong>";
            echo "</div>";
            
            // Insert default admin user
            $name = "Administrator";
            $email = "admin@example.com";
            $password = password_hash("admin123", PASSWORD_BCRYPT);
            
            $insertSQL = "INSERT INTO admin_users (name, email, password) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($insertSQL);
            $stmt->bind_param("sss", $name, $email, $password);
            
            if ($stmt->execute()) {
                echo "<div style='background:#cfe9f3; padding:20px; margin:10px; border-radius:5px; color:#04558f;'>";
                echo "✅ <strong>Default admin user created!</strong><br>";
                echo "Email: <strong>admin@example.com</strong><br>";
                echo "Password: <strong>admin123</strong><br>";
                echo "<em>Please change this password after first login.</em>";
                echo "</div>";
            }
        } else {
            echo "<div style='background:#f8d7da; padding:20px; margin:10px; border-radius:5px; color:#721c24;'>";
            echo "❌ Error creating admin_users table: " . $conn->error;
            echo "</div>";
        }
    } else {
        echo "<div style='background:#fff3cd; padding:20px; margin:10px; border-radius:5px; color:#856404;'>";
        echo "ℹ️ <strong>admin_users table already exists.</strong>";
        echo "</div>";
    }
    
    // Display current admin users
    $result = $conn->query("SELECT id, name, email, created_at FROM admin_users");
    if ($result && $result->num_rows > 0) {
        echo "<div style='margin:20px;'>";
        echo "<h3>Current Admin Users:</h3>";
        echo "<table style='width:100%; border-collapse:collapse; margin-top:10px;'>";
        echo "<tr style='background:#f4f4f4;'>";
        echo "<th style='border:1px solid #ddd; padding:10px; text-align:left;'>ID</th>";
        echo "<th style='border:1px solid #ddd; padding:10px; text-align:left;'>Name</th>";
        echo "<th style='border:1px solid #ddd; padding:10px; text-align:left;'>Email</th>";
        echo "<th style='border:1px solid #ddd; padding:10px; text-align:left;'>Created At</th>";
        echo "</tr>";
        
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td style='border:1px solid #ddd; padding:10px;'>" . $row['id'] . "</td>";
            echo "<td style='border:1px solid #ddd; padding:10px;'>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td style='border:1px solid #ddd; padding:10px;'>" . htmlspecialchars($row['email']) . "</td>";
            echo "<td style='border:1px solid #ddd; padding:10px;'>" . $row['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='background:#f8d7da; padding:20px; margin:10px; border-radius:5px; color:#721c24;'>";
    echo "❌ Error: " . $e->getMessage();
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Migration - Admin Users</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f9f9f9;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Admin Users Migration</h1>
        <p>This page sets up the admin_users table for the admin login system.</p>
        <hr>
    </div>
</body>
</html>
