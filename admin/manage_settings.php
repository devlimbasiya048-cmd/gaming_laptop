<?php
require_once '../db_connection.php';
session_start();

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$message = '';
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contact_email = trim($_POST['contact_email'] ?? '');
    $contact_phone = trim($_POST['contact_phone'] ?? '');
    $contact_address = trim($_POST['contact_address'] ?? '');

    if (empty($contact_email) || empty($contact_phone) || empty($contact_address)) {
        $message = 'All fields are required.';
    } else {
        // Update or insert settings
        $settings = [
            'contact_email' => $contact_email,
            'contact_phone' => $contact_phone,
            'contact_address' => $contact_address
        ];

        $all_success = true;
        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("
                INSERT INTO site_settings (setting_key, setting_value, setting_type) 
                VALUES (?, ?, 'text')
                ON DUPLICATE KEY UPDATE setting_value = ?
            ");
            if ($stmt) {
                $stmt->bind_param("sss", $key, $value, $value);
                if (!$stmt->execute()) {
                    $all_success = false;
                }
                $stmt->close();
            } else {
                $all_success = false;
            }
        }

        if ($all_success) {
            $message = 'Settings updated successfully!';
            $success = true;
        } else {
            $message = 'Error updating settings. Please try again.';
        }
    }
}

// Fetch current settings
$settings = ['contact_email' => '', 'contact_phone' => '', 'contact_address' => ''];
$result = $conn->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('contact_email', 'contact_phone', 'contact_address')");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Settings - Admin</title>
    <link rel="stylesheet" href="css/style.css">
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

        /* Sidebar */
        .sidebar {
            width: 250px;
            background-color: #2a2a2a;
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px 0;
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar h2 {
            margin-bottom: 20px;
        }

        .sidebar a {
            color: white;
            text-decoration: none;
            width: 90%;
            padding: 12px 20px;
            text-align: left;
            margin-bottom: 5px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .sidebar a:hover {
            background-color: #444;
        }

        .sidebar a.active {
            background-color: #667eea;
        }

        .sidebar hr {
            width: 80%;
            margin: 15px 0;
            border: none;
            border-top: 1px solid #555;
        }

        /* Main Content */
        .main-content {
            margin-left: 250px;
            flex-grow: 1;
            padding: 20px;
        }

        /* Header */
        .admin-header {
            background: #333;
            color: white;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .admin-header h2 {
            margin: 0;
        }

        .admin-header a {
            color: white;
            text-decoration: none;
            background: #667eea;
            padding: 10px 20px;
            border-radius: 5px;
            transition: 0.3s;
        }

        .admin-header a:hover {
            background: #5568d3;
        }

        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 600px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1em;
            font-family: inherit;
            box-sizing: border-box;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        .btn-submit {
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: 0.3s;
        }
        .btn-submit:hover {
            background: #5568d3;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }

            .main-content {
                margin-left: 200px;
                padding: 15px;
            }

            .form-container {
                max-width: 100%;
            }

            .admin-header {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_profile.php">Profile</a>
        <a href="manage_users.php">Manage Users</a>
        <a href="manage_admin_users.php">Manage Admins</a>
        <a href="manage_product.php">Manage Products</a>
        <a href="manage_offers.php">🎉 Offers</a>
        <a href="admin_orders.php">Orders</a>
        <a href="manage_customers.php">Manage Customers</a>
        <a href="manage_sliders.php">Manage Sliders</a>
        <hr>
        <a href="manage_pages.php">Manage Pages</a>
        <a href="view_contact_messages.php">Contact Messages</a>
        <a href="manage_settings.php" class="active">Site Settings</a>
        <hr>
        <a href="logout.php">Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="admin-header">
            <h2>Manage Site Settings</h2>
        </div>

        <div class="admin-container">
        <?php if (!empty($message)): ?>
            <div class="alert-<?php echo $success ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h3>Contact Information</h3>
            <form method="post">
                <div class="form-group">
                    <label for="contact_email">Contact Email</label>
                    <input type="email" id="contact_email" name="contact_email" value="<?php echo htmlspecialchars($settings['contact_email']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="contact_phone">Contact Phone</label>
                    <input type="tel" id="contact_phone" name="contact_phone" value="<?php echo htmlspecialchars($settings['contact_phone']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="contact_address">Contact Address</label>
                    <textarea id="contact_address" name="contact_address" required><?php echo htmlspecialchars($settings['contact_address']); ?></textarea>
                </div>

                <button type="submit" class="btn-submit">Save Settings</button>
            </form>
        </div>
        </div>
    </div>
</body>
</html>
