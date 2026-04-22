<?php
require_once 'db_connection.php';
session_start();

$message_success = '';
$message_error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Validation
    if (empty($name) || empty($email) || empty($message)) {
        $message_error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message_error = 'Invalid email format.';
    } elseif (strlen($message) < 10) {
        $message_error = 'Message must be at least 10 characters.';
    } else {
        // Insert into database
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sss", $name, $email, $message);
            if ($stmt->execute()) {
                $message_success = 'Thank you! Your message has been sent successfully.';
                $name = $email = $message = '';
            } else {
                $message_error = 'Error sending message. Please try again.';
            }
            $stmt->close();
        } else {
            $message_error = 'Database error. Please try again.';
        }
    }
}

// Fetch contact settings from database
$contact_info = [];
$stmt = $conn->prepare("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('contact_email', 'contact_phone', 'contact_address')");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $contact_info[$row['setting_key']] = $row['setting_value'];
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Gaming PC</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f8f9fa;
        }
        .contact-container { 
            max-width: 700px; 
            margin: 60px auto; 
            padding: 40px; 
            background: #fff; 
            border-radius: 8px; 
            box-shadow: 0 2px 8px #0001; 
        }
        .contact-container h2 { 
            text-align: center; 
            margin-bottom: 10px;
            color: #333; 
        }
        .contact-subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        .contact-container form { 
            display: flex; 
            flex-direction: column; 
            gap: 15px; 
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        .contact-container input, .contact-container textarea { 
            padding: 12px; 
            border-radius: 4px; 
            border: 1px solid #ccc;
            font-size: 1em;
        }
        .contact-container input:focus, .contact-container textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        .contact-container button { 
            padding: 12px; 
            background: #667eea; 
            color: #fff; 
            border: none; 
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: 0.3s;
        }
        .contact-container button:hover {
            background: #5568d3;
        }
        .contact-info { 
            text-align: center; 
            margin-top: 40px; 
            padding-top: 30px;
            border-top: 1px solid #eee;
            color: #555; 
        }
        .contact-info p {
            margin: 10px 0;
        }
        .contact-info strong {
            color: #333;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">Gaming<span>PC</span></a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="shop.php">Shop</a></li>
                <li><a href="view_offers.php">💰 Offers</a></li>
                <li><a href="cart.php">Cart</a></li>
                <li><a href="wishlist.php">Wishlist</a></li>
                <li><a href="orders.php">My Orders</a></li>
                <li><a href="track_order.php">Track Order</a></li>
                <li><a href="compare_products.php">Compare</a></li>
                <li><a href="AboutUS.php">About Us</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
            <div class="nav-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="logout.php" class="logout-btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="login-btn">Login</a>
                    <a href="register.php" class="register-btn">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <div class="contact-container">
        <h2>Contact Us</h2>
        <p class="contact-subtitle">We'd love to hear from you. Send us a message!</p>

        <?php if (!empty($message_success)): ?>
            <div class="alert-success"><?php echo htmlspecialchars($message_success); ?></div>
        <?php endif; ?>

        <?php if (!empty($message_error)): ?>
            <div class="alert-error"><?php echo htmlspecialchars($message_error); ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="form-group">
                <label for="name">Your Name</label>
                <input type="text" id="name" name="name" placeholder="Enter your full name" value="<?php echo htmlspecialchars($name ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="message">Message</label>
                <textarea id="message" name="message" rows="5" placeholder="Enter your message (minimum 10 characters)" required><?php echo htmlspecialchars($message ?? ''); ?></textarea>
            </div>
            <button type="submit">Send Message</button>
        </form>

        <div class="contact-info">
            <h3>Get in Touch</h3>
            <?php if (!empty($contact_info['contact_address'])): ?>
                <p><strong>Address:</strong><br><?php echo htmlspecialchars($contact_info['contact_address']); ?></p>
            <?php endif; ?>
            <?php if (!empty($contact_info['contact_email'])): ?>
                <p><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($contact_info['contact_email']); ?>"><?php echo htmlspecialchars($contact_info['contact_email']); ?></a></p>
            <?php endif; ?>
            <?php if (!empty($contact_info['contact_phone'])): ?>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($contact_info['contact_phone']); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <footer style="text-align: center; padding: 30px; background: #222; color: #fff; margin-top: 60px;">
        <p>&copy; 2026 Gaming PC. All rights reserved.</p>
    </footer>
</body>
</html>
