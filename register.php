<?php
session_start();
require_once 'db_connection.php';

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/namesrc/PHPMailer.php';
require 'PHPMailer/namesrc/SMTP.php';
require 'PHPMailer/namesrc/Exception.php';

$error_message = '';
$success_message = '';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Handle success message from redirect
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'email_sent') {
        $success_message = "✅ Registration successful! Welcome email has been sent to your email address.";
    } elseif ($_GET['success'] === 'email_failed') {
        $success_message = "✅ Registration successful! (Email could not be sent, but your account is active)";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $errors = [];

    // Validation
    if (empty($name)) $errors[] = 'Name is required';
    if (empty($username)) $errors[] = 'Username is required';
    if (strlen($username) < 3) $errors[] = 'Username must be at least 3 characters';
    
    if (empty($email)) $errors[] = 'Email is required';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors[] = 'Invalid email format';

    if (empty($password)) $errors[] = 'Password is required';
    elseif (strlen($password) < 6)
        $errors[] = 'Password must be at least 6 characters';

    if ($password !== $confirm_password)
        $errors[] = 'Passwords do not match';

    // Check duplicate - Check each field separately for specific error message
    if (empty($errors)) {
        $check_email = $conn->prepare("SELECT id FROM users WHERE email=?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $email_result = $check_email->get_result();
        
        $check_username = $conn->prepare("SELECT id FROM users WHERE username=?");
        $check_username->bind_param("s", $username);
        $check_username->execute();
        $username_result = $check_username->get_result();
        
        if ($email_result->num_rows > 0) {
            $errors[] = "📧 Email already registered. <a href='login.php' style='color: #667eea;'>Login here</a> or use another email.";
        }
        
        if ($username_result->num_rows > 0) {
            $errors[] = "👤 Username already taken. Please choose a different username.";
        }
        
        // Free the results
        $email_result->free();
        $username_result->free();
    }

    // INSERT + EMAIL
    if (empty($errors)) {

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users(name, username, email, password, created_at) VALUES(?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssss", $name, $username, $email, $password_hash);

        if ($stmt->execute()) {

            // Clear any previous error messages
            $error_message = '';

            // 📧 SEND WELCOME EMAIL
            $mail = new PHPMailer(true);

            try {
                // SMTP Configuration
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                
                // ⚠️ IMPORTANT: Update these with your Gmail credentials
                // For Gmail: Use an App Password (not your regular password)
                // Enable 2FA on your Google account, then generate an App Password
                $mail->Username = 'devlimbasiya048@gmail.com';  // Your email
                $mail->Password = 'knbbpzyvguyqzovg';  // Your app password (not regular password)
                
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                // Email From
                $mail->setFrom('devlimbasiya048@gmail.com', 'Gaming Laptop Store');
                $mail->addAddress($email, $name);
                $mail->addReplyTo('devlimbasiya048@gmail.com', 'Gaming Laptop Store');

                // Email Content
                $mail->isHTML(true);
                $mail->Subject = "Welcome to Gaming Laptop Store 🎮";

                $email_body = "
                <!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; border-radius: 8px; }
                        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: white; padding: 30px; border-radius: 0 0 8px 8px; }
                        .footer { text-align: center; padding: 20px; color: #777; font-size: 12px; }
                        .button { background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0; }
                        table { width: 100%; margin: 20px 0; border-collapse: collapse; }
                        td { padding: 10px; border-bottom: 1px solid #eee; }
                        .label { font-weight: bold; color: #667eea; width: 150px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>🎮 Welcome to Gaming Laptop Store!</h1>
                        </div>
                        <div class='content'>
                            <h2>Registration Successful ✅</h2>
                            <p>Dear <strong>$name</strong>,</p>
                            <p>Thank you for registering with Gaming Laptop Store. Your account has been created successfully!</p>
                            
                            <h3>Your Account Details:</h3>
                            <table>
                                <tr>
                                    <td class='label'>Full Name:</td>
                                    <td>$name</td>
                                </tr>
                                <tr>
                                    <td class='label'>Username:</td>
                                    <td>$username</td>
                                </tr>
                                <tr>
                                    <td class='label'>Email:</td>
                                    <td>$email</td>
                                </tr>
                            </table>
                            
                            <p>You can now log in to your account and start shopping for gaming laptops.</p>
                            
                            <center>
                                <a href='http://localhost/gaming_laptop/login.php' class='button'>Login to Your Account</a>
                            </center>
                            
                            <h3>What's Next?</h3>
                            <ul>
                                <li>Browse our collection of gaming laptops</li>
                                <li>Add items to your wishlist</li>
                                <li>Make your first purchase</li>
                                <li>Track your orders</li>
                            </ul>
                            
                            <p><strong>Security Note:</strong> Never share your password with anyone. We will never ask for your password via email.</p>
                        </div>
                        <div class='footer'>
                            <p>&copy; 2026 Gaming Laptop Store. All rights reserved.</p>
                            <p>This is an automated email. Please do not reply directly to this email.</p>
                        </div>
                    </div>
                </body>
                </html>
                ";

                $mail->Body = $email_body;
                $mail->AltBody = "Welcome to Gaming Laptop Store!\n\nHello $name,\n\nYour account has been created successfully.\n\nUsername: $username\nEmail: $email\n\nYou can now log in and start shopping!\n\nBest regards,\nGaming Laptop Store Team";

                $email_sent = $mail->send();

            } catch (Exception $e) {
                $email_sent = false;
                $email_error = $mail->ErrorInfo;
            }

            // Redirect to prevent resubmission and ensure clean state
            $success_param = $email_sent ? 'success=email_sent' : 'success=email_failed';
            header("Location: register.php?$success_param");
            exit();

        } else {
            $error_message = "❌ Registration failed. Please try again.";
        }

    } else {
        $error_message = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Gaming Laptop Store</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            max-width: 450px;
            width: 100%;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }

        .header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .form-container {
            padding: 30px;
        }

        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
            line-height: 1.5;
        }

        .success-message {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        input::placeholder {
            color: #999;
        }

        .button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .button:active {
            transform: translateY(0);
        }

        .footer {
            padding: 20px;
            text-align: center;
            background: #f9f9f9;
            border-top: 1px solid #eee;
            font-size: 14px;
            color: #666;
        }

        .footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .footer a:hover {
            color: #764ba2;
        }

        .password-requirements {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            padding: 10px;
            background: #f5f5f5;
            border-left: 3px solid #667eea;
            border-radius: 3px;
        }

        .password-requirements ul {
            margin-left: 20px;
            margin-top: 5px;
        }

        .password-requirements li {
            margin: 3px 0;
        }

        .field-status {
            font-size: 12px;
            margin-top: 5px;
            padding: 8px;
            border-radius: 3px;
            display: none;
        }

        .field-status.available {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }

        .field-status.taken {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }

        @media (max-width: 500px) {
            .container {
                max-width: 100%;
            }

            .header h1 {
                font-size: 24px;
            }

            .form-container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎮 Gaming Laptop Store</h1>
            <p>Create Your Account</p>
        </div>

        <div class="form-container">
            <?php if (!empty($success_message)): ?>
                <div class="message success-message">
                    <?php echo $success_message; ?>
                    <br><br>
                    <a href="login.php" style="color: #155724; font-weight: bold;">Click here to login</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <div class="message error-message">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" placeholder="Enter your full name" 
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" placeholder="Choose a username (min 3 characters)" 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                    <div id="username-status" class="field-status"></div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email address" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                    <div id="email-status" class="field-status"></div>
                </div>

                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" placeholder="Enter a strong password" 
                           minlength="6" required>
                    <div class="password-requirements">
                        <strong>Password Requirements:</strong>
                        <ul>
                            <li>Minimum 6 characters</li>
                            <li>Use uppercase letters (A-Z)</li>
                            <li>Use numbers (0-9)</li>
                            <li>Use special characters (!@#$%)</li>
                        </ul>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           placeholder="Re-enter your password" minlength="6" required>
                </div>

                <button type="submit" class="button">Create Account</button>
            </form>
        </div>

        <div class="footer">
            Already have an account? <a href="login.php">Login here</a>
            <br><br>
            By registering, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
        </div>
    </div>

    <script>
        // Check email availability in real-time
        document.getElementById('email').addEventListener('blur', function() {
            const email = this.value.trim();
            const statusDiv = document.getElementById('email-status');
            
            if (!email) {
                statusDiv.className = 'field-status';
                statusDiv.innerHTML = '';
                return;
            }
            
            // Basic email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                statusDiv.className = 'field-status taken';
                statusDiv.innerHTML = '❌ Invalid email format';
                return;
            }
            
            // Check availability via AJAX
            fetch('check_availability.php?type=email&value=' + encodeURIComponent(email))
                .then(response => response.json())
                .then(data => {
                    statusDiv.className = 'field-status';
                    if (data.available) {
                        statusDiv.className = 'field-status taken';
                        statusDiv.innerHTML = '❌ Email already registered';
                    } else {
                         statusDiv.className = 'field-status available';
                        statusDiv.innerHTML = '✅ Email is available'
                        
                    }
                })
                .catch(error => {
                    console.error('Error checking availability:', error);
                });
        });

        // Check username availability in real-time
        document.getElementById('username').addEventListener('blur', function() {
            const username = this.value.trim();
            const statusDiv = document.getElementById('username-status');
            
            if (!username || username.length < 3) {
                statusDiv.className = 'field-status';
                statusDiv.innerHTML = '';
                return;
            }
            
            // Check availability via AJAX
            fetch('check_availability.php?type=username&value=' + encodeURIComponent(username))
                .then(response => response.json())
                .then(data => {
                    statusDiv.className = 'field-status';
                    if (data.available) {
                        statusDiv.className = 'field-status available';
                        statusDiv.innerHTML = '✅ Username is available';
                    } else {
                        statusDiv.className = 'field-status taken';
                        statusDiv.innerHTML = '❌ Username already taken';
                    }
                })
                .catch(error => {
                    console.error('Error checking availability:', error);
                });
        });
    </script>
</body>
</html>