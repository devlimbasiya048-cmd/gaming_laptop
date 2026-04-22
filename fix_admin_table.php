<?php
require_once 'db_connection.php';

echo "<h2>Fixing admin_users table structure</h2>";

// Check if admin_users table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'admin_users'");
if ($tableCheck->num_rows == 0) {
    echo "<p style='color: red;'>❌ admin_users table does not exist. Creating it...</p>";

    $create_sql = "CREATE TABLE admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    if ($conn->query($create_sql)) {
        echo "<p style='color: green;'>✅ admin_users table created successfully!</p>";

        // Insert default admin
        $name = "Administrator";
        $email = "admin@gaming_laptop.com";
        $password = password_hash("admin123", PASSWORD_BCRYPT);

        $insert_sql = "INSERT INTO admin_users (name, email, password) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("sss", $name, $email, $password);

        if ($stmt->execute()) {
            echo "<p style='color: green;'>✅ Default admin user created!</p>";
            echo "<p><strong>Email:</strong> admin@gaming_laptop.com</p>";
            echo "<p><strong>Password:</strong> admin123</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create default admin: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Failed to create table: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ️ admin_users table exists. Checking columns...</p>";

    // Check if name column exists
    $columnCheck = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'name'");
    if ($columnCheck->num_rows == 0) {
        echo "<p style='color: orange;'>⚠️ 'name' column is missing. Adding it...</p>";

        $alter_sql = "ALTER TABLE admin_users ADD COLUMN name VARCHAR(100) NOT NULL DEFAULT 'Administrator' AFTER id";
        if ($conn->query($alter_sql)) {
            echo "<p style='color: green;'>✅ 'name' column added successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to add 'name' column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ 'name' column already exists</p>";
    }

    // Check if email column exists
    $emailCheck = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'email'");
    if ($emailCheck->num_rows == 0) {
        echo "<p style='color: orange;'>⚠️ 'email' column is missing. Adding it...</p>";
        $alter_sql = "ALTER TABLE admin_users ADD COLUMN email VARCHAR(100) UNIQUE NOT NULL DEFAULT 'admin@example.com' AFTER name";
        if ($conn->query($alter_sql)) {
            echo "<p style='color: green;'>✅ 'email' column added successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to add 'email' column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ 'email' column already exists</p>";
    }

    // Check if password column exists
    $passCheck = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'password'");
    if ($passCheck->num_rows == 0) {
        echo "<p style='color: orange;'>⚠️ 'password' column is missing. Adding it...</p>";
        $alter_sql = "ALTER TABLE admin_users ADD COLUMN password VARCHAR(255) NOT NULL DEFAULT '" . password_hash("admin123", PASSWORD_BCRYPT) . "' AFTER email";
        if ($conn->query($alter_sql)) {
            echo "<p style='color: green;'>✅ 'password' column added successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to add 'password' column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ 'password' column already exists</p>";
    }

    // Check if created_at column exists
    $dateCheck = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'created_at'");
    if ($dateCheck->num_rows == 0) {
        echo "<p style='color: orange;'>⚠️ 'created_at' column is missing. Adding it...</p>";
        $alter_sql = "ALTER TABLE admin_users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP";
        if ($conn->query($alter_sql)) {
            echo "<p style='color: green;'>✅ 'created_at' column added successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to add 'created_at' column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ 'created_at' column already exists</p>";
    }
}

// Check if there are any admin users
$userCheck = $conn->query("SELECT COUNT(*) as count FROM admin_users");
$userCount = $userCheck->fetch_assoc()['count'];

if ($userCount == 0) {
    echo "<p style='color: orange;'>⚠️ No admin users found. Creating default admin...</p>";

    $name = "Administrator";
    $email = "admin@gaming_laptop.com";
    $password = password_hash("admin123", PASSWORD_BCRYPT);

    $insert_sql = "INSERT INTO admin_users (name, email, password) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("sss", $name, $email, $password);

    if ($stmt->execute()) {
        echo "<p style='color: green;'>✅ Default admin user created!</p>";
        echo "<p><strong>Email:</strong> admin@gaming_laptop.com</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create default admin: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ Found $userCount admin user(s)</p>";
}

echo "<hr>";
echo "<p><a href='admin/manage_admin_users.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>← Back to Admin Users Management</a></p>";
echo "<p><a href='admin/admin_dashboard.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Admin Dashboard</a></p>";
?>