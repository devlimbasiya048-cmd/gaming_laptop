<?php
session_start();
require_once '../db_connection.php';

if (!isset($_SESSION['admin_id'])) {
    echo "You do not have permission to view this page.";
    exit();
}

if (isset($_GET['order_id'])) {
    $order_id = intval($_GET['order_id'] ?? 0);

    $query = "SELECT * FROM orders WHERE id = ?";
    if ($stmt = $conn->prepare($query)) {
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $order = $result->fetch_assoc();

        if ($order) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
                $status = trim($_POST['status'] ?? '');
                $tracking_number = trim($_POST['tracking_number'] ?? '');
                $carrier = trim($_POST['carrier'] ?? '');
                $estimated_delivery = trim($_POST['estimated_delivery'] ?? '');

                if (!empty($status) && in_array($status, ['Pending', 'Processing', 'Shipped', 'Completed', 'Delivered', 'Cancelled'])) {
                    $update_query = "UPDATE orders SET status = ?";
                    $params = [$status];
                    $types = "s";

                    if ($status === 'Shipped') {
                        $update_query .= ", tracking_number = ?, carrier = ?, estimated_delivery = ?, shipped_date = NOW()";
                        $params[] = $tracking_number;
                        $params[] = $carrier;
                        $params[] = $estimated_delivery;
                        $types .= "sss";
                    }

                    $update_query .= " WHERE id = ?";
                    $params[] = $order_id;
                    $types .= "i";

                    if ($stmt_update = $conn->prepare($update_query)) {
                        $stmt_update->bind_param($types, ...$params);
                        if ($stmt_update->execute()) {
                            header("Location: admin_orders.php");
                            exit();
                        } else {
                            $message = "Error updating the order status.";
                        }
                    }
                } else {
                    $message = "Invalid status selected.";
                }
            }
        } else {
            $message = "Order not found.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Order Status</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #eef2f5;
            padding: 40px;
        }

        h1 {
            color: #2c3e50;
            margin-bottom: 20px;
        }

        form {
            background-color: #ffffff;
            padding: 25px;
            border-radius: 8px;
            max-width: 500px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #2c3e50;
        }

        select, input[type="text"], input[type="date"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 16px;
            box-sizing: border-box;
        }

        select:focus, input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }

        button {
            background-color: #3498db;
            color: white;
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background-color: #2980b9;
        }

        .message {
            background-color: #ffe0e0;
            color: #c0392b;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<?php if (isset($message)) echo "<div class='message'>$message</div>"; ?>

<?php if (isset($order)): ?>
    <h1>Update Order Status</h1>
    <form action="" method="POST">
        <label for="status">Order Status:</label>
        <select name="status" id="status" onchange="toggleTrackingFields()">
            <option value="Pending" <?= $order['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
            <option value="Processing" <?= $order['status'] == 'Processing' ? 'selected' : '' ?>>Processing</option>
            <option value="Shipped" <?= $order['status'] == 'Shipped' ? 'selected' : '' ?>>Shipped</option>
            <option value="Delivered" <?= $order['status'] == 'Delivered' ? 'selected' : '' ?>>Delivered</option>
            <option value="Cancelled" <?= $order['status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
        </select>

        <div id="tracking-fields" style="display: <?= $order['status'] == 'Shipped' ? 'block' : 'none' ?>;">
            <label for="tracking_number">Tracking Number:</label>
            <input type="text" name="tracking_number" id="tracking_number" value="<?= htmlspecialchars($order['tracking_number'] ?? '') ?>" placeholder="Enter tracking number">

            <label for="carrier">Carrier:</label>
            <input type="text" name="carrier" id="carrier" value="<?= htmlspecialchars($order['carrier'] ?? '') ?>" placeholder="e.g., FedEx, UPS, DHL">

            <label for="estimated_delivery">Estimated Delivery Date:</label>
            <input type="date" name="estimated_delivery" id="estimated_delivery" value="<?= $order['estimated_delivery'] ?? '' ?>">
        </div>

        <button type="submit">Update Status</button>
    </form>

    <script>
        function toggleTrackingFields() {
            const status = document.getElementById('status').value;
            const trackingFields = document.getElementById('tracking-fields');
            trackingFields.style.display = status === 'Shipped' ? 'block' : 'none';
        }
    </script>
<?php endif; ?>

</body>
</html>
