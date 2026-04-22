<?php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    $user_id = $_SESSION['user_id'];

    // Check if wishlist table exists, if not, create it
    $table_check = $conn->query("SHOW TABLES LIKE 'wishlist'");
    if ($table_check->num_rows == 0) {
        // Create wishlist table
        $create_wishlist = "CREATE TABLE IF NOT EXISTS wishlist (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            product_id INT NOT NULL,
            added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            UNIQUE KEY unique_wishlist (user_id, product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

        $conn->query($create_wishlist);
    }

    // Check if product already in wishlist
    $stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Product already in wishlist
        header('Location: ' . (isset($_POST['return_url']) ? $_POST['return_url'] : 'shop.php') . '?wishlist=exists');
    } else {
        // Add to wishlist
        $insert_stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $insert_stmt->bind_param("ii", $user_id, $product_id);
        if ($insert_stmt->execute()) {
            header('Location: ' . (isset($_POST['return_url']) ? $_POST['return_url'] : 'shop.php') . '?wishlist=added');
        } else {
            header('Location: ' . (isset($_POST['return_url']) ? $_POST['return_url'] : 'shop.php') . '?wishlist=error');
        }
        $insert_stmt->close();
    }
    $stmt->close();
} else {
    header('Location: shop.php');
}
exit();
?>