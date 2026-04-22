<?php
session_start();
require_once 'db_connection.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/namesrc/PHPMailer.php';
require 'PHPMailer/namesrc/SMTP.php';
require 'PHPMailer/namesrc/Exception.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');

    // Validation
    if (empty($email)) {
        $error_message = '📧 Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = '❌ Invalid email format';
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Generate 6-digit OTP
            $otp = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
            
            // OTP expires in 10 minutes
            $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

            // Store OTP in database
            $user = $result->fetch_assoc();
            $user_id = $user['id'];
            $user_name = $user['name'];

            $update_stmt = $conn->prepare("UPDATE users SET otp = ?, otp_expires_at = ? WHERE id = ?");
            $update_stmt->bind_param("ssi", $otp, $otp_expiry, $user_id);

            if ($update_stmt->execute()) {
                // Send OTP via email using PHPMailer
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
                    $mail->addAddress($email, $user_name);
                    $mail->addReplyTo('devlimbasiya048@gmail.com', 'Gaming Laptop Store');

                    // Email Content
                    $mail->isHTML(true);
                    $mail->Subject = "🔐 Password Reset OTP - Gaming Laptop Store";

                    $email_body = "
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <style>
                            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                            .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; border-radius: 8px; }
                            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                            .content { background: white; padding: 30px; border-radius: 0 0 8px 8px; text-align: center; }
                            .otp-box { background: #f0f0f0; padding: 20px; border-radius: 8px; margin: 20px 0; }
                            .otp-code { font-size: 36px; font-weight: bold; color: #667eea; letter-spacing: 5px; font-family: monospace; }
                            .warning { color: #e74c3c; font-size: 12px; margin-top: 15px; }
                            .footer { text-align: center; padding: 20px; color: #777; font-size: 12px; }
                        </style>
                    </head>
                    <body>
                        <div class='container'>
                            <div class='header'>
                                <h1>🔐 Password Reset Request</h1>
                            </div>
                            <div class='content'>
                                <h2>Hello $user_name,</h2>
                                <p>We received a request to reset your password. Use the OTP code below to verify your identity:</p>
                                
                                <div class='otp-box'>
                                    <p style='margin: 0; color: #999; font-size: 14px;'>Your One-Time Password:</p>
                                    <div class='otp-code'>$otp</div>
                                </div>

                                <p><strong>⏱️ This OTP expires in 10 minutes</strong></p>
                                <p>If you didn't request a password reset, please ignore this email.</p>
                                
                                <div class='warning'>
                                    <strong>🔒 Security Notice:</strong> Never share this OTP with anyone. Gaming Laptop Store staff will never ask for your OTP.
                                </div>
                            </div>
                            <div class='footer'>
                                <p>&copy; 2026 Gaming Laptop Store. All rights reserved.</p>
                            </div>
                        </div>
                    </body>
                    </html>
                    ";

                    $mail->Body = $email_body;

                    if ($mail->send()) {
                        $success_message = "✅ OTP sent to your email! Check your inbox (valid for 10 minutes)";
                    } else {
                        $error_message = '❌ Failed to send OTP email. Please try again.';
                    }

                } catch (Exception $e) {
                    $error_message = '❌ Email service error: ' . $mail->ErrorInfo;
                }

            } else {
                $error_message = '❌ Database error. Please try again.';
            }

        } else {
            $error_message = '❌ Email not found in our system';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Gaming Laptop Store</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            width: 100%;
            max-width: 400px;
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .subtitle {
            text-align: center;
            color: #999;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        input[type="email"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        input[type="email"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
        }
        button:hover {
            transform: translateY(-2px);
        }
        button:active {
            transform: translateY(0);
        }
        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }
        .links {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .links a {
            color: #667eea;
            text-decoration: none;
            margin: 0 5px;
        }
        .links a:hover {
            text-decoration: underline;
        }
        .info-text {
            background: #f0f8ff;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #333;
            border-left: 4px solid #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Forgot Password?</h1>
        <p class="subtitle">Enter your email to receive an OTP</p>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if (empty($success_message)): ?>
            <div class="info-text">
                📧 Enter the email address associated with your account. We'll send you a One-Time Password (OTP) to reset your password.
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">📧 Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="Enter your email"
                        required
                    >
                </div>

                <button type="submit">Send OTP</button>
            </form>
        <?php else: ?>
            <div class="info-text">
                ✅ Check your email inbox for the OTP code. It's valid for 10 minutes.
            </div>
            
            <form action="verify_otp.php" method="POST" style="margin-top: 30px;">
                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                <button type="submit">Enter OTP →</button>
            </form>
        <?php endif; ?>

        <div class="links">
            <a href="login.php">← Back to Login</a> | 
            <a href="register.php">Create Account</a>
        </div>
    </div>
</body>
</html>
