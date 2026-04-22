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

    // Get customer_id from user email
    $user_email = $_SESSION['user_email'] ?? '';
    $customer_id = null;
    if ($user_email) {
        $stmt_c = $conn->prepare("SELECT id FROM customers WHERE email = ? LIMIT 1");
        $stmt_c->bind_param("s", $user_email);
        $stmt_c->execute();
        $res_c = $stmt_c->get_result();
        if ($rc = $res_c->fetch_assoc()) {
            $customer_id = $rc['id'];
        }
        $stmt_c->close();
    }

    // Check if user has a cancelled order for this product
    if ($customer_id) {
        $check_cancel = $conn->prepare(
            "SELECT o.id FROM orders o
             JOIN order_items oi ON o.id = oi.order_id
             WHERE o.customer_id = ? AND oi.product_id = ? AND o.status = 'Cancelled'
             LIMIT 1"
        );
        $check_cancel->bind_param("ii", $customer_id, $product_id);
        $check_cancel->execute();
        $cancel_result = $check_cancel->get_result();
        
        if ($cancel_result->num_rows > 0) {
            $_SESSION['cart_message'] = 'Cannot add this product. You have a cancelled order for this product. Please contact support.';
            $_SESSION['cart_message_type'] = 'error';
            $check_cancel->close();
            header('Location: shop.php');
            exit();
        }
        $check_cancel->close();

        // Check if user has a non-completed order for this product
        $check_pending = $conn->prepare(
            "SELECT o.id, o.status FROM orders o
             JOIN order_items oi ON o.id = oi.order_id
             WHERE o.customer_id = ? AND oi.product_id = ? AND o.status NOT IN ('Completed', 'Delivered')
             LIMIT 1"
        );
        $check_pending->bind_param("ii", $customer_id, $product_id);
        $check_pending->execute();
        $pending_result = $check_pending->get_result();
        
        if ($pending_row = $pending_result->fetch_assoc()) {
            $_SESSION['cart_message'] = 'You already have an active order for this product (Status: ' . $pending_row['status'] . '). Please wait for it to complete before ordering again.';
            $_SESSION['cart_message_type'] = 'warning';
            $check_pending->close();
            header('Location: shop.php');
            exit();
        }
        $check_pending->close();
    }

    // Check if product already in cart
    $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Update quantity
        $cart_id = $row['id'];
        $quantity = $row['quantity'] + 1;
        $update_stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $update_stmt->bind_param("ii", $quantity, $cart_id);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // Insert new cart item
        $insert_stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
        $insert_stmt->bind_param("ii", $user_id, $product_id);
        $insert_stmt->execute();
        $insert_stmt->close();
    }
    $stmt->close();
    // Redirect to cart with success message
    header('Location: cart.php?added=1');
    exit();
} else {
    header('Location: shop.php');
    exit();
}
?>