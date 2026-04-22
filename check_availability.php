<?php
require_once 'db_connection.php';

header('Content-Type: application/json');

$response = ['available' => false];

if (!isset($_GET['type']) || !isset($_GET['value'])) {
    echo json_encode($response);
    exit;
}

$type = trim($_GET['type']);
$value = trim($_GET['value']);

if ($type === 'email') {
    // Validate email format
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        $response['available'] = false;
        echo json_encode($response);
        exit;
    }
    
    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $value);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $response['available'] = ($result->num_rows === 0);
    
} elseif ($type === 'username') {
    // Validate username length
    if (strlen($value) < 3) {
        $response['available'] = false;
        echo json_encode($response);
        exit;
    }
    
    // Check if username exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $value);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $response['available'] = ($result->num_rows === 0);
}

echo json_encode($response);
$conn->close();
?>
