<?php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = '';
$username = '';
$email = '';
$profile_picture = '';
$message = '';
$error = '';

// Fetch current user details
$stmt = $conn->prepare("SELECT name, username, email, profile_picture FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $user_name = $row['name'];
    $username = $row['username'];
    $email = $row['email'];
    $profile_picture = $row['profile_picture'];
}
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $new_username = trim($_POST['username'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    $new_password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $errors = [];
    if (empty($name) || strlen($name) < 2) {
        $errors[] = 'Name is required and must be at least 2 characters.';
    }
    if (empty($new_username) || strlen($new_username) < 2) {
        $errors[] = 'Username is required and must be at least 2 characters.';
    }
    if (empty($new_email) || !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required.';
    }

    if (!empty($new_password)) {
        if (strlen($new_password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        if ($new_password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }
    }

    // Check username/email uniqueness (excluding current user)
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ? LIMIT 1");
    $checkStmt->bind_param("ssi", $new_username, $new_email, $user_id);
    $checkStmt->execute();
    $checkRow = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($checkRow) {
        $errors[] = 'Username or email is already taken by another account.';
    }

    // Handle profile picture upload
    $new_profile_picture = $profile_picture;
    if (!empty($_FILES['profile_picture']['name'])) {
        $file_name = $_FILES['profile_picture']['name'];
        $file_tmp = $_FILES['profile_picture']['tmp_name'];
        $file_size = $_FILES['profile_picture']['size'];
        $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        // Validation
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = 'Only JPG, PNG, and GIF files are allowed.';
        }
        if ($file_size > 2 * 1024 * 1024) { // 2MB
            $errors[] = 'File size must not exceed 2MB.';
        }

        if (empty($errors) || (count($errors) === 1 && strpos($errors[0], 'profile_picture'))) {
            // Generate unique filename
            $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_type;
            $upload_path = 'upload/profile_pictures/' . $new_filename;

            // Create directory if not exists
            if (!is_dir('upload/profile_pictures')) {
                mkdir('upload/profile_pictures', 0777, true);
            }

            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Delete old profile picture if exists
                if ($profile_picture && file_exists('upload/profile_pictures/' . $profile_picture)) {
                    unlink('upload/profile_pictures/' . $profile_picture);
                }
                $new_profile_picture = $new_filename;
            } else {
                $errors[] = 'Failed to upload profile picture. Please try again.';
            }
        }
    }

    if (empty($errors)) {
        if (!empty($new_password)) {
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET name = ?, username = ?, email = ?, password = ?, profile_picture = ? WHERE id = ?");
            $update->bind_param("sssssi", $name, $new_username, $new_email, $hashedPassword, $new_profile_picture, $user_id);
        } else {
            $update = $conn->prepare("UPDATE users SET name = ?, username = ?, email = ?, profile_picture = ? WHERE id = ?");
            $update->bind_param("ssssi", $name, $new_username, $new_email, $new_profile_picture, $user_id);
        }

        if ($update->execute()) {
            $message = 'Your profile has been updated successfully.';
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $new_email;
            $user_name = $name;
            $username = $new_username;
            $email = $new_email;
            $profile_picture = $new_profile_picture;
        } else {
            $errors[] = 'Update failed. Please try again later.';
        }
        $update->close();
    }

    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Gaming Laptop Store</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .profile-container { max-width: 600px; margin: 40px auto; background: #fff; border-radius: 10px; padding: 30px; box-shadow: 0 8px 20px rgba(0,0,0,.1); }
        .profile-container h2 { margin-bottom: 20px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; }
        input { width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #ccc; box-sizing: border-box; }
        input[type="file"] { padding: 8px; }
        .save-btn { background: #ff4d4d; color: #fff; border: 0; padding: 12px 20px; border-radius: 6px; cursor: pointer; width: 100%; font-size: 16px; font-weight: 600; }
        .save-btn:hover { background: #e63e3e; }
        .error-message { background: #ffe7e7; color: #b30000; padding: 10px; border-left: 4px solid #b30000; margin-bottom: 15px; }
        .success-message { background: #e8f5e8; color: #2e7d32; padding: 10px; border-left: 4px solid #2e7d32; margin-bottom: 15px; }
        #preview { max-width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 3px solid #ff4d4d; margin: 10px auto; display: block; }
        small { color: #999; margin-top: 5px; }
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
                <li><a href="dashboard.php">Dashboard</a></li>
            </ul>
            <div class="nav-buttons">
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </nav>

    <div class="profile-container">
        <h2>Update Profile</h2>

        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php endif; ?>

        <form method="post" action="" enctype="multipart/form-data">
            <!-- Profile Picture Section -->
            <div class="form-group" style="text-align: center;">
                <label>Profile Picture</label>
                <?php if ($profile_picture && file_exists('upload/profile_pictures/' . $profile_picture)): ?>
                    <div style="margin: 15px 0;">
                        <img src="upload/profile_pictures/<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile Picture" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid #ff4d4d;">
                    </div>
                <?php else: ?>
                    <div style="margin: 15px 0; width: 120px; height: 120px; border-radius: 50%; background: #e9ecef; display: flex; align-items: center; justify-content: center; margin-left: auto; margin-right: auto; border: 3px dashed #ccc;">
                        <span style="color: #999;">No Image</span>
                    </div>
                <?php endif; ?>
                <input type="file" id="profile_picture" name="profile_picture" accept="image/*" style="margin-top: 10px;">
                <small style="display: block; color: #666; margin-top: 5px;">Allowed: JPG, PNG, GIF (Max 2MB)</small>
            </div>

            <hr style="margin: 20px 0;">

            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user_name); ?>" required>
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <hr style="margin: 20px 0;">
            <div class="form-group">
                <label for="password">New Password (leave blank to keep current)</label>
                <input type="password" id="password" name="password" minlength="6">
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6">
            </div>
            <button type="submit" class="save-btn">Save Changes</button>
        </form>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const confirmInput = document.getElementById('confirm_password');
        const profilePictureInput = document.getElementById('profile_picture');

        const validateMatch = () => {
            if (passwordInput.value !== '' && passwordInput.value !== confirmInput.value) {
                confirmInput.setCustomValidity('Passwords do not match');
            } else {
                confirmInput.setCustomValidity('');
            }
        };

        // File preview for profile picture
        profilePictureInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                const maxSize = 2 * 1024 * 1024; // 2MB

                if (!allowedTypes.includes(file.type)) {
                    alert('Please select a valid image file (JPG, PNG, or GIF)');
                    this.value = '';
                    return;
                }
                if (file.size > maxSize) {
                    alert('File size must not exceed 2MB');
                    this.value = '';
                    return;
                }

                // Show preview
                const reader = new FileReader();
                reader.onload = function(event) {
                    const imgDiv = document.querySelector('.form-group:first-child');
                    let preview = document.getElementById('preview');
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.id = 'preview';
                        imgDiv.appendChild(preview);
                    }
                    preview.src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        passwordInput.addEventListener('input', validateMatch);
        confirmInput.addEventListener('input', validateMatch);
    </script>
</body>
</html>