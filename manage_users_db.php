<?php
require_once 'db_connection.php';

// Delete user if requested
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Delete order items first (if foreign key exists)
    $conn->query("DELETE FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE customer_id = $id)");
    
    // Delete orders
    $conn->query("DELETE FROM orders WHERE customer_id = $id");
    
    // Delete user
    if ($conn->query("DELETE FROM users WHERE id = $id")) {
        $delete_msg = "✅ User deleted successfully!";
    } else {
        $delete_msg = "❌ Error deleting user: " . $conn->error;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Database</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 30px 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .content {
            padding: 30px;
        }

        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        th {
            background: #f5f5f5;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #667eea;
            color: #333;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }

        tr:hover {
            background: #f9f9f9;
        }

        .btn {
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        .btn-register {
            background: #28a745;
            color: white;
        }

        .btn-register:hover {
            background: #218838;
        }

        .btn-refresh {
            background: #667eea;
            color: white;
        }

        .btn-refresh:hover {
            background: #5568d3;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .no-users {
            text-align: center;
            padding: 30px;
            color: #666;
            font-size: 16px;
        }

        .footer {
            padding: 20px;
            text-align: center;
            background: #f9f9f9;
            border-top: 1px solid #eee;
        }

        .footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .footer a:hover {
            color: #764ba2;
        }

        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            color: #0c5aa0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👥 Manage Users</h1>
            <p>View and delete test user accounts</p>
        </div>

        <div class="content">
            <?php if (isset($delete_msg)): ?>
                <div class="message <?php echo strpos($delete_msg, '✅') !== false ? 'success' : 'error'; ?>">
                    <?php echo $delete_msg; ?>
                </div>
            <?php endif; ?>

            <div class="info-box">
                <strong>ℹ️ Info:</strong> Use this page to delete test/duplicate user accounts. This will also delete associated orders.
            </div>

            <h2>📋 Registered Users</h2>

            <?php
            $result = $conn->query("SELECT id, name, username, email, created_at FROM users ORDER BY id DESC");

            if ($result && $result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Registered</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id']); ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-delete" 
                                       onclick="return confirm('⚠️ Delete this user and all their orders?')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <p style="color: #666; margin-top: 15px;">Total users: <strong><?php echo $result->num_rows; ?></strong></p>
            <?php else: ?>
                <div class="no-users">
                    <p>No users registered yet. <a href="register.php">Create the first account</a></p>
                </div>
            <?php endif; ?>

            <div class="actions">
                <a href="manage_users_db.php" class="btn btn-refresh">🔄 Refresh</a>
                <a href="register.php" class="btn btn-register">➕ New Registration</a>
            </div>
        </div>

        <div class="footer">
            <p>After deleting test accounts, go to <a href="register.php">Register</a> to create new accounts with different email/username.</p>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>

