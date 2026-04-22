<?php
session_start();
require_once '../db_connection.php';

// Ensure the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$message = "";
$messageType = "";

// CREATE - Add new admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $message = "All fields are required!";
        $messageType = "error";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters!";
        $messageType = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format!";
        $messageType = "error";
    } else {
        $query = "SELECT id FROM admin_users WHERE email = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $message = "Email already exists!";
            $messageType = "error";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            // Check if name column exists
            $columnCheck = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'name'");
            if ($columnCheck->num_rows > 0) {
                $query = "INSERT INTO admin_users (name, email, password) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("sss", $name, $email, $hashedPassword);
            } else {
                $query = "INSERT INTO admin_users (email, password) VALUES (?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("ss", $email, $hashedPassword);
            }

            if ($stmt->execute()) {
                $message = "Admin user created successfully!";
                $messageType = "success";
            } else {
                $message = "Error creating admin: " . $conn->error;
                $messageType = "error";
            }
        }
    }
}

// UPDATE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update') {
    $id = intval($_POST['id']);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email)) {
        $message = "Name and email are required!";
        $messageType = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format!";
        $messageType = "error";
    } else {
        $query = "SELECT id FROM admin_users WHERE email = ? AND id != ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $message = "Email already in use!";
            $messageType = "error";
        } else {
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    $message = "Password must be at least 6 characters!";
                    $messageType = "error";
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

                    // Check if name column exists
                    $columnCheck = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'name'");
                    if ($columnCheck->num_rows > 0) {
                        $query = "UPDATE admin_users SET name = ?, email = ?, password = ? WHERE id = ?";
                        $stmt = $conn->prepare($query);
                        $stmt->bind_param("sssi", $name, $email, $hashedPassword, $id);
                    } else {
                        $query = "UPDATE admin_users SET email = ?, password = ? WHERE id = ?";
                        $stmt = $conn->prepare($query);
                        $stmt->bind_param("ssi", $email, $hashedPassword, $id);
                    }

                    if ($stmt->execute()) {
                        $message = "Admin updated successfully!";
                        $messageType = "success";
                    } else {
                        $message = "Error updating admin: " . $conn->error;
                        $messageType = "error";
                    }
                }
            } else {
                // Check if name column exists
                $columnCheck = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'name'");
                if ($columnCheck->num_rows > 0) {
                    $query = "UPDATE admin_users SET name = ?, email = ? WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("ssi", $name, $email, $id);
                } else {
                    $query = "UPDATE admin_users SET email = ? WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("si", $email, $id);
                }

                if ($stmt->execute()) {
                    $message = "Admin updated successfully!";
                    $messageType = "success";
                } else {
                    $message = "Error updating admin: " . $conn->error;
                    $messageType = "error";
                }
            }
        }
    }
}

// DELETE
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // Don't allow deleting yourself
    if ($delete_id == $_SESSION['admin_id']) {
        $message = "You cannot delete your own account!";
        $messageType = "error";
    } else {
        $query = "DELETE FROM admin_users WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $delete_id);
        
        if ($stmt->execute()) {
            header("Location: manage_admin_users.php?success=Admin deleted successfully");
            exit();
        }
    }
}

// Fetch all admin users - handle missing name column
$columns_result = $conn->query("SHOW COLUMNS FROM admin_users");
$available_columns = [];
while ($col = $columns_result->fetch_assoc()) {
    $available_columns[] = $col['Field'];
}

$select_columns = [];
if (in_array('name', $available_columns)) {
    $select_columns[] = 'name';
} else {
    $select_columns[] = "'Administrator' as name"; // Default value if column doesn't exist
}
$select_columns[] = 'id';
$select_columns[] = 'email';
$select_columns[] = 'created_at';

$query = "SELECT " . implode(', ', $select_columns) . " FROM admin_users ORDER BY created_at DESC";
$result = $conn->query($query);
$admins = $result->fetch_all(MYSQLI_ASSOC);

// Get admin for editing - handle missing columns
$editAdmin = null;
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $query = "SELECT * FROM admin_users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $editAdmin = $result->fetch_assoc();

    // Ensure name field exists, provide default if missing
    if ($editAdmin && !isset($editAdmin['name'])) {
        $editAdmin['name'] = 'Administrator';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admin Users</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f4f4f4;
        }

        .sidebar {
            width: 250px;
            background-color: #813434;
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar h2 {
            padding: 0 20px;
            margin-bottom: 20px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            margin: 5px 0;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .sidebar a:hover {
            background-color: #444;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
            flex-grow: 1;
        }

        .header {
            background-color: #2a2a2a;
            color: white;
            padding: 15px 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .form-container {
            background: white;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        button {
            background-color: #667eea;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        button:hover {
            background-color: #5568d3;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 5px;
            overflow: hidden;
        }

        thead {
            background-color: #f4f4f4;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .btn {
            padding: 6px 12px;
            margin-right: 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-edit {
            background-color: #4caf50;
            color: white;
        }

        .btn-delete {
            background-color: #f44336;
            color: white;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Admin Panel</h2>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_profile.php">Profile</a>
        <a href="manage_admin_users.php" class="active">Manage Admins</a>
        <a href="manage_users.php">Manage Users</a>
        <a href="manage_product.php">Manage Products</a>
        <a href="manage_offers.php">🎉 Offers</a>
        <a href="admin_orders.php">Orders</a>
        <hr style="width: 80%; margin: 15px 0; border: none; border-top: 1px solid #555;">
        <a href="manage_pages.php">Manage Pages</a>
        <a href="view_contact_messages.php">Contact Messages</a>
        <a href="manage_settings.php">Site Settings</a>
        <hr style="width: 80%; margin: 15px 0; border: none; border-top: 1px solid #555;">
        <a href="logout.php">Logout</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Manage Admin Users</h1>
        </div>

        <?php if ($message): ?>
            <div class="message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2><?= $editAdmin ? 'Edit Admin' : 'Add New Admin' ?></h2>
            <form method="POST">
                <input type="hidden" name="action" value="<?= $editAdmin ? 'update' : 'create' ?>">
                <?php if ($editAdmin): ?>
                    <input type="hidden" name="id" value="<?= $editAdmin['id'] ?>">
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="name" value="<?= $editAdmin ? htmlspecialchars($editAdmin['name']) : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" value="<?= $editAdmin ? htmlspecialchars($editAdmin['email']) : '' ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label><?= $editAdmin ? 'New Password (leave blank to keep current)' : 'Password *' ?></label>
                    <input type="password" name="password" <?= !$editAdmin ? 'required' : '' ?>>
                </div>

                <button type="submit"><?= $editAdmin ? 'Update Admin' : 'Create Admin' ?></button>
                <?php if ($editAdmin): ?>
                    <a href="manage_admin_users.php" class="btn" style="background: #999; color: white;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <div style="background: white; padding: 20px; border-radius: 5px; box-shadow: 0 0 10px rgba(0,0,0,0.1);">
            <h2>Admin Users (<?= count($admins) ?>)</h2>
            <table style="margin-top: 20px;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $admin): ?>
                        <tr>
                            <td><?= $admin['id'] ?></td>
                            <td><?= htmlspecialchars($admin['name']) ?></td>
                            <td><?= htmlspecialchars($admin['email']) ?></td>
                            <td><?= date('M d, Y', strtotime($admin['created_at'])) ?></td>
                            <td>
                                <a href="?edit_id=<?= $admin['id'] ?>" class="btn btn-edit">Edit</a>
                                <?php if ($admin['id'] != $_SESSION['admin_id']): ?>
                                    <a href="?delete_id=<?= $admin['id'] ?>" class="btn btn-delete" onclick="return confirm('Delete this admin?')">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>
