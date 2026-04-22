<?php
session_start();
require_once 'db_connection.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Verify OTP was verified
if (!isset($_SESSION['otp_verified']) || !isset($_SESSION['reset_user_id'])) {
    header('Location: forgot_password.php');
    exit();
}

$error_message = '';
$success_message = '';
$user_id = $_SESSION['reset_user_id'];
$email = $_SESSION['reset_email'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($password)) {
        $error_message = '🔒 Password is required';
    } elseif (strlen($password) < 6) {
        $error_message = '🔒 Password must be at least 6 characters';
    } elseif ($password !== $confirm_password) {
        $error_message = '❌ Passwords do not match';
    } else {
        // Hash password and update database
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password = ?, otp = NULL, otp_expires_at = NULL WHERE id = ?");
        $stmt->bind_param("si", $password_hash, $user_id);

        if ($stmt->execute()) {
            $success_message = '✅ Password changed successfully!';
            
            // Clear session variables
            unset($_SESSION['otp_verified']);
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_email']);
        } else {
            $error_message = '❌ Database error. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Gaming Laptop Store</title>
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
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        .password-match {
            font-size: 12px;
            margin-top: 5px;
            height: 18px;
        }
        .match-error {
            color: #e74c3c;
        }
        .match-success {
            color: #27ae60;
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
        }
        .links a:hover {
            text-decoration: underline;
        }
    </style>
    <script>
        function validatePasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchIndicator = document.getElementById('password-match-indicator');

            if (confirmPassword === '') {
                matchIndicator.textContent = '';
                matchIndicator.className = 'password-match';
            } else if (password === confirmPassword) {
                matchIndicator.textContent = '✅ Passwords match';
                matchIndicator.className = 'password-match match-success';
            } else {
                matchIndicator.textContent = '❌ Passwords do not match';
                matchIndicator.className = 'password-match match-error';
            }
        }
    </script>
</head>
<body>
    <div class="container">
        <h1>🔐 Set New Password</h1>
        <p class="subtitle">Create a strong new password</p>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if (empty($success_message)): ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="password">🔒 New Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="At least 6 characters"
                        onkeyup="validatePasswordMatch()"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="confirm_password">🔒 Confirm Password</label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        placeholder="Re-enter password"
                        onkeyup="validatePasswordMatch()"
                        required
                    >
                    <div id="password-match-indicator" class="password-match"></div>
                </div>

                <button type="submit">Reset Password</button>
            </form>
        <?php else: ?>
            <div style="text-align: center; margin-top: 30px;">
                <p style="color: #27ae60; font-size: 16px; margin-bottom: 20px;">✅ Your password has been reset successfully!</p>
                <a href="login.php" style="display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 5px; font-weight: bold;">
                    Login Now →
                </a>
            </div>
        <?php endif; ?>

        <div class="links">
            <a href="login.php">Back to Login</a>
        </div>
    </div>
</body>
</html>
