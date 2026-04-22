<?php
// Quick test to verify registration message display
require_once 'db_connection.php';

echo "<h2>Registration Message Test</h2>";

// Simulate different scenarios
$test_scenarios = [
    'success' => '✅ Registration successful! Welcome email has been sent to test@example.com',
    'success_no_email' => '✅ Registration successful! (Email could not be sent, but your account is active)',
    'error_duplicate' => '📧 Email already registered. <a href="login.php">Login here</a> or use another email.<br>👤 Username already taken. Please choose a different username.',
    'error_validation' => 'Name is required<br>Email is required<br>Password is required'
];

foreach ($test_scenarios as $type => $message) {
    echo "<h3>$type message:</h3>";
    echo "<div style='padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 5px; background: " .
         (strpos($message, '✅') === 0 ? '#d4edda' : '#f8d7da') . ";'>";
    echo $message;
    echo "</div>";
}

echo "<br><h3>Test Registration Flow:</h3>";
echo "<ol>";
echo "<li><a href='register.php'>Go to Registration Page</a></li>";
echo "<li>Try registering with: <code>testuser</code> / <code>test@example.com</code> / <code>Password123</code></li>";
echo "<li>You should see success message, not error messages</li>";
echo "<li>Check <a href='manage_users_db.php'>user management</a> to see the new account</li>";
echo "</ol>";

$conn->close();
?>