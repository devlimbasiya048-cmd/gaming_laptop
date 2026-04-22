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
    $page_slug = trim($_POST['page_slug'] ?? '');
    $page_title = trim($_POST['page_title'] ?? '');
    $page_content = trim($_POST['page_content'] ?? '');

    if (empty($page_slug) || empty($page_title) || empty($page_content)) {
        $message = 'All fields are required.';
    } else {
        $stmt = $conn->prepare("
            UPDATE page_content 
            SET page_title = ?, page_content = ?, updated_at = CURRENT_TIMESTAMP 
            WHERE page_slug = ?
        ");
        if ($stmt) {
            $stmt->bind_param("sss", $page_title, $page_content, $page_slug);
            if ($stmt->execute()) {
                $message = 'Page updated successfully!';
                $success = true;
            } else {
                $message = 'Error updating page. Please try again.';
            }
            $stmt->close();
        }
    }
}

// Fetch available pages
$pages_result = $conn->query("SELECT page_slug, page_title, page_content FROM page_content ORDER BY page_slug");
$pages = [];
while ($row = $pages_result->fetch_assoc()) {
    $pages[$row['page_slug']] = $row;
}

// Get current page (default to 'about')
$current_page = $_GET['page'] ?? 'about';
if (!isset($pages[$current_page])) {
    $current_page = 'about';
}
$current_data = $pages[$current_page] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pages - Admin</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f9f9f9;
            display: flex;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background-color: #2a2a2a;
            color: white;
            display: flex;
            flex-direction: column;
            padding: 20px 0;
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 20px;
            padding: 0 20px;
            font-size: 1.2em;
        }

        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            margin: 5px 10px;
            text-align: left;
            border-radius: 5px;
            transition: background 0.3s;
            display: block;
        }

        .sidebar a:hover {
            background-color: #444;
        }

        .sidebar a.active {
            background-color: #667eea;
            font-weight: bold;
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
            padding: 30px;
            flex-grow: 1;
            width: calc(100% - 250px);
        }

        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .admin-header {
            background: #333;
            color: white;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        .admin-header a {
            color: white;
            text-decoration: none;
            float: right;
            background: #667eea;
            padding: 10px 20px;
            border-radius: 5px;
            transition: 0.3s;
        }
        .admin-header a:hover {
            background: #5568d3;
        }
        .page-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .page-nav a {
            padding: 10px 20px;
            background: #f0f0f0;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
            transition: 0.3s;
        }
        .page-nav a.active {
            background: #667eea;
            color: white;
        }
        .page-nav a:hover {
            background: #667eea;
            color: white;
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
        .form-group textarea {
            min-height: 300px;
            resize: vertical;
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
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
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
        <a href="manage_pages.php" class="active">Manage Pages</a>
        <a href="view_contact_messages.php">Contact Messages</a>
        <a href="manage_settings.php">Site Settings</a>
        <hr>
        <a href="logout.php">Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="admin-container">
        <!-- Page Navigation -->
        <div class="page-nav">
            <?php foreach ($pages as $slug => $page): ?>
                <a href="?page=<?php echo urlencode($slug); ?>" class="<?php echo $current_page === $slug ? 'active' : ''; ?>">
                    Edit <?php echo htmlspecialchars($page['page_title']); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Messages -->
        <?php if (!empty($message)): ?>
            <div class="alert-<?php echo $success ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Edit Form -->
        <div class="form-container">
            <h3>Edit: <?php echo htmlspecialchars($current_data['page_title'] ?? 'Page'); ?></h3>
            <form method="post">
                <div class="form-group">
                    <label for="page_title">Page Title</label>
                    <input type="text" id="page_title" name="page_title" value="<?php echo htmlspecialchars($current_data['page_title'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="page_content">Page Content</label>
                    <textarea id="page_content" name="page_content" required><?php echo htmlspecialchars($current_data['page_content'] ?? ''); ?></textarea>
                </div>

                <input type="hidden" name="page_slug" value="<?php echo htmlspecialchars($current_page); ?>">
                <button type="submit" class="btn-submit">Save Changes</button>
            </form>
        </div>
        </div>
    </div>
</body>
</html>
