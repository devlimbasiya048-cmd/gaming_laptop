<?php
require_once '../db_connection.php';
session_start();

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/namesrc/PHPMailer.php';
require '../PHPMailer/namesrc/SMTP.php';
require '../PHPMailer/namesrc/Exception.php';

$message = '';
$message_type = '';

// Handle delete
if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = 'Message deleted successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error deleting message.';
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// Handle mark as read/unread
if (isset($_GET['toggle_read'])) {
    $id = (int)$_GET['toggle_read'];
    // First get current status
    $check_stmt = $conn->prepare("SELECT is_read FROM contact_messages WHERE id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $current = $result->fetch_assoc();

    $new_status = $current['is_read'] ? 0 : 1;
    $stmt = $conn->prepare("UPDATE contact_messages SET is_read = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $new_status, $id);
        if ($stmt->execute()) {
            $message = 'Message status updated.';
            $message_type = 'success';
        } else {
            $message = 'Error updating message status.';
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// Handle reply
if (isset($_POST['send_reply'])) {
    $message_id = (int)$_POST['message_id'];
    $reply_subject = trim($_POST['reply_subject']);
    $reply_message = trim($_POST['reply_message']);

    if (empty($reply_subject) || empty($reply_message)) {
        $message = 'Subject and message are required.';
        $message_type = 'error';
    } else {
        // Get recipient email and name
        $email_stmt = $conn->prepare("SELECT email, name FROM contact_messages WHERE id = ?");
        $email_stmt->bind_param("i", $message_id);
        $email_stmt->execute();
        $email_result = $email_stmt->get_result();
        $contact = $email_result->fetch_assoc();

        if ($contact) {
            // Send email using PHPMailer
            $mail = new PHPMailer(true);

            try {
                // SMTP Configuration
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'devlimbasiya048@gmail.com';
                $mail->Password = 'knbbpzyvguyqzovg';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                // Email From
                $mail->setFrom('devlimbasiya048@gmail.com', 'Gaming Laptop Store');
                $mail->addAddress($contact['email'], $contact['name']);
                $mail->addReplyTo('devlimbasiya048@gmail.com', 'Gaming Laptop Store');

                // Email Content
                $mail->isHTML(true);
                $mail->Subject = $reply_subject;

                $email_body = "
                <!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; border-radius: 8px; }
                        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: white; padding: 30px; border-radius: 0 0 8px 8px; }
                        .message-box { background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #667eea; margin: 20px 0; }
                        .footer { text-align: center; padding: 20px; color: #777; font-size: 12px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>💬 Reply from Gaming Laptop Store</h1>
                        </div>
                        <div class='content'>
                            <h2>Hello " . htmlspecialchars($contact['name']) . ",</h2>
                            <p>Thank you for contacting us. Here's our response to your message:</p>
                            
                            <div class='message-box'>
                                <p style='margin: 0; white-space: pre-wrap;'>" . nl2br(htmlspecialchars($reply_message)) . "</p>
                            </div>
                            
                            <p>If you have any further questions, please don't hesitate to contact us again.</p>
                            <p>Best regards,<br>Gaming Laptop Store Team</p>
                        </div>
                        <div class='footer'>
                            <p>This is an automated response. Please do not reply to this email.</p>
                        </div>
                    </div>
                </body>
                </html>";

                $mail->Body = $email_body;
                $mail->AltBody = strip_tags($reply_message);

                $mail->send();

                $message = 'Reply sent successfully to ' . htmlspecialchars($contact['email']) . '!';
                $message_type = 'success';

                // Mark message as replied (you could add a replied_at column to the database)
                // For now, we'll just mark it as read
                $update_stmt = $conn->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
                $update_stmt->bind_param("i", $message_id);
                $update_stmt->execute();

            } catch (Exception $e) {
                $message = 'Failed to send email. Error: ' . $mail->ErrorInfo;
                $message_type = 'error';
            }
        } else {
            $message = 'Message not found.';
            $message_type = 'error';
        }
    }
}

// Fetch all contact messages
$result = $conn->query("
    SELECT * FROM contact_messages
    ORDER BY is_read ASC, created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - Admin Panel</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f8f9fa;
        }

        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 1.2em;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .sidebar a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: #fff;
        }

        .sidebar a.active {
            background-color: rgba(255, 255, 255, 0.2);
            border-left-color: #fff;
        }

        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .header h1 {
            color: #333;
            margin-bottom: 10px;
        }

        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .stats-container {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            flex: 1;
            min-width: 200px;
            text-align: center;
        }

        .stat-card h3 {
            color: #333;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
        }

        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-unread {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-read {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-warning {
            background: #ffc107;
            color: #212529;
        }

        .btn-warning:hover {
            background: #e0a800;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border-radius: 10px;
            width: 90%;
            max-width: 700px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #aaa;
        }

        .close:hover {
            color: #000;
        }

        .message-details {
            margin-bottom: 20px;
        }

        .message-details p {
            margin-bottom: 10px;
        }

        .message-details .label {
            font-weight: 600;
            color: #555;
        }

        .message-content {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #667eea;
            white-space: pre-wrap;
        }

        .reply-form {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .reply-form h4 {
            margin-bottom: 15px;
            color: #333;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }

        .form-group input, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
            }

            .actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                margin-bottom: 5px;
            }

            .stats-container {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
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
        <hr style="width: 80%; margin: 15px 0; border: none; border-top: 1px solid rgba(255,255,255,0.3);">
        <a href="manage_pages.php">Manage Pages</a>
        <a href="view_contact_messages.php" class="active">Contact Messages</a>
        <a href="manage_settings.php">Site Settings</a>
        <hr style="width: 80%; margin: 15px 0; border: none; border-top: 1px solid rgba(255,255,255,0.3);">
        <a href="logout.php">Logout</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Contact Messages</h1>
            <p>Manage and respond to customer inquiries</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Messages</h3>
                <div class="number">
                    <?php
                    $total_query = $conn->query("SELECT COUNT(*) as total FROM contact_messages");
                    echo $total_query->fetch_assoc()['total'];
                    ?>
                </div>
            </div>
            <div class="stat-card">
                <h3>Unread Messages</h3>
                <div class="number">
                    <?php
                    $unread_query = $conn->query("SELECT COUNT(*) as unread FROM contact_messages WHERE is_read = 0");
                    echo $unread_query->fetch_assoc()['unread'];
                    ?>
                </div>
            </div>
            <div class="stat-card">
                <h3>Read Messages</h3>
                <div class="number">
                    <?php
                    $read_query = $conn->query("SELECT COUNT(*) as read_count FROM contact_messages WHERE is_read = 1");
                    echo $read_query->fetch_assoc()['read_count'];
                    ?>
                </div>
            </div>
        </div>

        <!-- Messages Table -->
        <div class="table-container">
            <?php if ($result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Message Preview</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($msg = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="status-badge <?php echo $msg['is_read'] ? 'status-read' : 'status-unread'; ?>">
                                        <?php echo $msg['is_read'] ? 'Read' : 'Unread'; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($msg['name']); ?></td>
                                <td><?php echo htmlspecialchars($msg['email']); ?></td>
                                <td><?php echo htmlspecialchars(substr($msg['message'], 0, 50)) . (strlen($msg['message']) > 50 ? '...' : ''); ?></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($msg['created_at'])); ?></td>
                                <td class="actions">
                                    <button onclick="openMessageModal(<?php echo htmlspecialchars(json_encode($msg)); ?>)" class="btn btn-primary">View & Reply</button>
                                    <a href="?toggle_read=<?php echo $msg['id']; ?>" class="btn <?php echo $msg['is_read'] ? 'btn-warning' : 'btn-success'; ?>">
                                        Mark as <?php echo $msg['is_read'] ? 'Unread' : 'Read'; ?>
                                    </a>
                                    <a href="?delete_id=<?php echo $msg['id']; ?>" onclick="return confirm('Are you sure you want to delete this message?')" class="btn btn-danger">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No contact messages yet</h3>
                    <p>When customers send messages through the contact form, they will appear here.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Message Modal -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeMessageModal()">&times;</span>
            <h3>Message Details & Reply</h3>

            <div class="message-details">
                <p><span class="label">From:</span> <span id="msg-name"></span> (<span id="msg-email"></span>)</p>
                <p><span class="label">Received:</span> <span id="msg-date"></span></p>
                <p><span class="label">Status:</span> <span id="msg-status"></span></p>
                <p><span class="label">Message:</span></p>
                <div class="message-content" id="msg-content"></div>
            </div>

            <div class="reply-form">
                <h4>Send Reply</h4>
                <form method="POST" id="replyForm">
                    <input type="hidden" id="message_id" name="message_id">
                    <div class="form-group">
                        <label for="reply_subject">Subject</label>
                        <input type="text" id="reply_subject" name="reply_subject" required>
                    </div>
                    <div class="form-group">
                        <label for="reply_message">Reply Message</label>
                        <textarea id="reply_message" name="reply_message" placeholder="Type your reply here..." required></textarea>
                    </div>
                    <button type="submit" name="send_reply" class="btn btn-primary">Send Reply</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openMessageModal(msg) {
            document.getElementById('msg-name').textContent = msg.name;
            document.getElementById('msg-email').textContent = msg.email;
            document.getElementById('msg-date').textContent = new Date(msg.created_at).toLocaleString();
            document.getElementById('msg-status').textContent = msg.is_read ? 'Read' : 'Unread';
            document.getElementById('msg-content').textContent = msg.message;
            document.getElementById('message_id').value = msg.id;
            document.getElementById('reply_subject').value = 'Re: Your message to Gaming Laptop Store';

            document.getElementById('messageModal').style.display = 'block';

            // Mark as read if not already
            if (!msg.is_read) {
                setTimeout(() => {
                    window.location.href = '?toggle_read=' + msg.id;
                }, 1000);
            }
        }

        function closeMessageModal() {
            document.getElementById('messageModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('messageModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
