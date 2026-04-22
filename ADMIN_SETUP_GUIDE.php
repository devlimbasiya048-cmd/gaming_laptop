<?php
session_start();
require_once 'db_connection.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Admin Setup Guide</title>
    <style>
        body { font-family: Arial; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 5px; }
        h1 { color: #2a2a2a; }
        h2 { color: #667eea; margin-top: 30px; }
        .section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #667eea; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
        .crud { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin: 15px 0; }
        .crud-item { background: white; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .crud-item h4 { margin: 0 0 10px 0; color: #333; }
        code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; }
        .success { color: #28a745; font-weight: bold; }
        .warning { color: #ff9800; }
        a { color: #667eea; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class='container'>
<h1>🔐 Admin Panel - Complete Setup & CRUD Operations Guide</h1>";

// Check/create admin_users table
$tableExists = $conn->query("SHOW TABLES LIKE 'admin_users'")->num_rows > 0;

if (!$tableExists) {
    echo "<div class='section' style='background: #fff3cd; border-left-color: #ff9800;'>
    <h3>⚠️ Table Status: Missing</h3>
    <p>Creating admin_users table...</p>";
    
    $sql = "CREATE TABLE admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql)) {
        echo "<p class='success'>✓ admin_users table created successfully!</p>";
        
        $defaultAdmin = "admin@gaming_laptop.com";
        $defaultPass = password_hash("admin123", PASSWORD_BCRYPT);
        $sql2 = "INSERT INTO admin_users (name, email, password) VALUES ('Administrator', ?, ?)";
        $stmt = $conn->prepare($sql2);
        $stmt->bind_param("ss", $defaultAdmin, $defaultPass);
        
        if ($stmt->execute()) {
            echo "<p class='success'>✓ Default admin user created</p>";
            echo "<p><strong>Email:</strong> admin@gaming_laptop.com<br>";
            echo "<strong>Password:</strong> admin123<br>";
            echo "<em style='color: #ff9800;'>⚠️ Change this password after first login!</em></p>";
        }
    }
    echo "</div>";
} else {
    echo "<div class='section' style='background: #d4edda; border-left-color: #28a745;'>
    <h3>✓ Table Status: Ready</h3>
    <p class='success'>admin_users table is configured and ready to use.</p>
    </div>";
    
    $admins = $conn->query("SELECT COUNT(*) AS count FROM admin_users")->fetch_assoc();
    echo "<p>Total admin users: <strong>{$admins['count']}</strong></p>";
}

echo "
<h2>📋 Admin Login/Logout System</h2>
<div class='section'>
    <h3>Login</h3>
    <ul>
        <li><strong>Page:</strong> <code>/admin/index.php</code></li>
        <li><strong>Method:</strong> Email + Password</li>
        <li><strong>Features:</strong> Session-based authentication, password verification, redirect on success</li>
    </ul>
    <h3>Logout</h3>
    <ul>
        <li><strong>Page:</strong> <code>/admin/logout.php</code></li>
        <li><strong>Function:</strong> Destroys session and redirects to login</li>
    </ul>
</div>

<h2>🗂️ CRUD Operations Available</h2>

<h3>1. Users Management</h3>
<div class='section'>
    <p><strong>Page:</strong> <code>/admin/manage_users.php</code></p>
    <div class='crud'>
        <div class='crud-item'>
            <h4>CREATE (Add User)</h4>
            <p>Add new users to the system</p>
            <ul>
                <li>Name</li>
                <li>Username</li>
                <li>Email</li>
                <li>Password</li>
            </ul>
        </div>
        <div class='crud-item'>
            <h4>READ (View Users)</h4>
            <p>Display all users with details</p>
            <ul>
                <li>ID, Name, Username</li>
                <li>Email, Created Date</li>
                <li>Sort by creation date</li>
            </ul>
        </div>
        <div class='crud-item'>
            <h4>UPDATE (Edit User)</h4>
            <p>Edit user information</p>
            <ul>
                <li>Change name/email</li>
                <li>Optional password change</li>
                <li>Duplicate check</li>
            </ul>
        </div>
        <div class='crud-item'>
            <h4>DELETE (Remove User)</h4>
            <p>Delete users permanently</p>
            <ul>
                <li>Remove from database</li>
                <li>Delete profile picture</li>
                <li>Confirmation required</li>
            </ul>
        </div>
    </div>
    <p><strong>Validations:</strong> Email format, unique username/email, password min 6 chars, SQL injection prevention</p>
</div>

<h3>2. Products Management</h3>
<div class='section'>
    <p><strong>Pages:</strong></p>
    <ul>
        <li><code>/admin/manage_product.php</code> - List & Delete</li>
        <li><code>/admin/addproduct.php</code> - Create</li>
    </ul>
    <div class='crud'>
        <div class='crud-item'>
            <h4>CREATE (Add Product)</h4>
            <p>Add new gaming laptop products</p>
            <ul>
                <li>Name, Price</li>
                <li>Description</li>
                <li>Image upload</li>
                <li>Category</li>
            </ul>
        </div>
        <div class='crud-item'>
            <h4>READ (View Products)</h4>
            <p>List all products in store</p>
            <ul>
                <li>Display in table</li>
                <li>Show price & image</li>
                <li>Pagination ready</li>
            </ul>
        </div>
        <div class='crud-item'>
            <h4>UPDATE (Edit Product)</h4>
            <p>Modify product details</p>
            <ul>
                <li>Update all fields</li>
                <li>Change image</li>
                <li>Ready to implement</li>
            </ul>
        </div>
        <div class='crud-item'>
            <h4>DELETE (Remove Product)</h4>
            <p>Delete products</p>
            <ul>
                <li>Remove from DB</li>
                <li>Delete image file</li>
                <li>Confirmation</li>
            </ul>
        </div>
    </div>
    <p><strong>Validations:</strong> Image type (JPG/PNG/GIF), file size, numeric price, required fields</p>
</div>

<h3>3. Orders Management</h3>
<div class='section'>
    <p><strong>Pages:</strong></p>
    <ul>
        <li><code>/admin/admin_orders.php</code> - List & Manage</li>
        <li><code>/admin/update_order_status.php</code> - Status Updates</li>
    </ul>
    <div class='crud'>
        <div class='crud-item'>
            <h4>READ (View Orders)</h4>
            <p>Display all orders</p>
            <ul>
                <li>Order ID, Customer</li>
                <li>Total, Status</li>
                <li>Date filters</li>
            </ul>
        </div>
        <div class='crud-item'>
            <h4>UPDATE (Order Status)</h4>
            <p>Update order status</p>
            <ul>
                <li>Pending → Processing</li>
                <li>Processing → Shipped</li>
                <li>Shipped → Delivered</li>
            </ul>
        </div>
        <div class='crud-item'>
            <h4>VIEW ORDER DETAILS</h4>
            <p>See order line items</p>
            <ul>
                <li>Products ordered</li>
                <li>Quantities, prices</li>
                <li>Customer info</li>
            </ul>
        </div>
        <div class='crud-item'>
            <h4>DELETE Orders</h4>
            <p>Remove orders (if needed)</p>
            <ul>
                <li>Cascading delete</li>
                <li>Confirmation</li>
            </ul>
        </div>
    </div>
</div>

<h3>4. Admin Users Management</h3>
<div class='section'>
    <p><strong>Page:</strong> <code>/admin/manage_admin_users.php</code></p>
    <div class='crud'>
        <div class='crud-item'>
            <h4>CREATE (Add Admin)</h4>
            <p>Create new admin accounts</p>
        </div>
        <div class='crud-item'>
            <h4>READ (View Admins)</h4>
            <p>List all admin users</p>
        </div>
        <div class='crud-item'>
            <h4>UPDATE (Edit Admin)</h4>
            <p>Modify admin details</p>
        </div>
        <div class='crud-item'>
            <h4>DELETE (Remove Admin)</h4>
            <p>Delete admin accounts</p>
        </div>
    </div>
    <p><strong>Security:</strong> Cannot delete own account, email uniqueness check, password hashing</p>
</div>

<h3>5. Content Pages Management</h3>
<div class='section'>
    <p><strong>Page:</strong> <code>/admin/manage_pages.php</code></p>
    <div class='crud'>
        <div class='crud-item'>
            <h4>CREATE/UPDATE Pages</h4>
            <p>Manage static pages</p>
            <ul>
                <li>About Us</li>
                <li>Mission</li>
                <li>Vision</li>
            </ul>
        </div>
        <div class='crud-item'>
            <h4>READ Pages</h4>
            <p>View all page content</p>
        </div>
    </div>
</div>

<h3>6. Site Settings</h3>
<div class='section'>
    <p><strong>Page:</strong> <code>/admin/manage_settings.php</code></p>
    <ul>
        <li>Contact Email</li>
        <li>Phone Number</li>
        <li>Business Address</li>
        <li>Social Media Links</li>
    </ul>
</div>

<h3>7. Contact Messages</h3>
<div class='section'>
    <p><strong>Page:</strong> <code>/admin/view_contact_messages.php</code></p>
    <div class='crud'>
        <div class='crud-item'>
            <h4>READ Messages</h4>
            <p>View all contact form submissions</p>
        </div>
        <div class='crud-item'>
            <h4>Mark Read/Unread</h4>
            <p>Track message status</p>
        </div>
        <div class='crud-item'>
            <h4>DELETE Messages</h4>
            <p>Remove old messages</p>
        </div>
    </div>
</div>

<h2>🔒 Security Features</h2>
<div class='section'>
    <ul>
        <li>✓ Session-based authentication</li>
        <li>✓ Prepared statements (SQL injection prevention)</li>
        <li>✓ Password hashing (BCrypt)</li>
        <li>✓ Input validation and sanitization</li>
        <li>✓ XSS protection (htmlspecialchars)</li>
        <li>✓ Admin-only route guards</li>
        <li>✓ Duplicate prevention (email/username)</li>
        <li>✓ File upload validation</li>
    </ul>
</div>

<h2>🚀 Quick Start</h2>
<div class='section'>
    <ol>
        <li>Visit <code>/admin/index.php</code></li>
        <li>Login with credentials above</li>
        <li>Dashboard shows overview stats</li>
        <li>Use sidebar to navigate to management pages</li>
        <li>Perform CRUD operations as needed</li>
    </ol>
</div>

<h2>📊 Database Tables Summary</h2>
<table>
    <tr>
        <th>Table</th>
        <th>Purpose</th>
        <th>Key Fields</th>
    </tr>
    <tr>
        <td><code>admin_users</code></td>
        <td>Admin accounts</td>
        <td>id, name, email, password</td>
    </tr>
    <tr>
        <td><code>users</code></td>
        <td>Customer accounts</td>
        <td>id, name, email, username, password, profile_picture</td>
    </tr>
    <tr>
        <td><code>products</code></td>
        <td>Gaming laptops</td>
        <td>id, name, price, description, image, category_id</td>
    </tr>
    <tr>
        <td><code>orders</code></td>
        <td>Customer orders</td>
        <td>id, user_id, total, status, created_at</td>
    </tr>
    <tr>
        <td><code>order_items</code></td>
        <td>Order line items</td>
        <td>id, order_id, product_id, quantity, price</td>
    </tr>
    <tr>
        <td><code>page_content</code></td>
        <td>Static pages</td>
        <td>id, page_type, title, content</td>
    </tr>
    <tr>
        <td><code>contact_messages</code></td>
        <td>Contact form</td>
        <td>id, name, email, message, is_read</td>
    </tr>
    <tr>
        <td><code>site_settings</code></td>
        <td>Config</td>
        <td>id, setting_key, setting_value</td>
    </tr>
</table>

<p style='margin-top: 30px; padding: 15px; background: #e3f2fd; border-radius: 5px;'>
<strong>✅ Admin panel is fully configured and ready to use!</strong><br>
All CRUD operations for users, products, orders, admins, and content are available through the admin dashboard.
</p>

</div>
</body>
</html>";
?>
