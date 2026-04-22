<?php
session_start();
require_once 'db_connection.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error_message = '';
$success_message = '';
$email = $_POST['email'] ?? '';

if (empty($email)) {
    header('Location: forgot_password.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $otp = trim($_POST['otp'] ?? '');

    if (empty($otp)) {
        $error_message = '❌ OTP is required';
    } elseif (strlen($otp) !== 6 || !ctype_digit($otp)) {
        $error_message = '❌ OTP must be 6 digits';
    } else {
        // Verify OTP from database
        $stmt = $conn->prepare("SELECT id, otp, otp_expires_at FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $stored_otp = $user['otp'];
            $otp_expires_at = $user['otp_expires_at'];
            $user_id = $user['id'];

            // Check if OTP matches
            if ($stored_otp === $otp) {
                // Check if OTP is expired
                if (strtotime($otp_expires_at) < time()) {
                    $error_message = '⏱️ OTP has expired. Please request a new one.';
                } else {
                    // OTP is valid - store in session and redirect to reset password
                    $_SESSION['otp_verified'] = true;
                    $_SESSION['reset_user_id'] = $user_id;
                    $_SESSION['reset_email'] = $email;
                    
                    header('Location: reset_password_otp.php');
                    exit();
                }
            } else {
                $error_message = '❌ Invalid OTP. Please try again.';
            }
        } else {
            $error_message = '❌ Email not found';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Gaming Laptop Store</title>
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
        .email-display {
            text-align: center;
            background: #f0f8ff;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #333;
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
        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 18px;
            letter-spacing: 2px;
            text-align: center;
            font-weight: bold;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus {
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
        <h1>🔐 Enter OTP</h1>
        <p class="subtitle">Verify your One-Time Password</p>

        <div class="email-display">
            📧 Sent to: <strong><?php echo htmlspecialchars($email); ?></strong>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="info-text">
            ⏱️ Enter the 6-digit OTP sent to your email. It's valid for 10 minutes.
        </div>

        <form method="POST" action="">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            
            <div class="form-group">
                <label for="otp">🔐 OTP Code</label>
                <input 
                    type="text" 
                    id="otp" 
                    name="otp" 
                    placeholder="000000"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    required
                    autofocus
                >
            </div>

            <button type="submit">Verify OTP</button>
        </form>

        <div class="links">
            <a href="forgot_password.php">← Back</a> | 
            <a href="login.php">Login</a>
        </div>
    </div>
</body>
</html>
