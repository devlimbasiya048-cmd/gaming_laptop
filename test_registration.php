<?php
// Test script to verify registration functionality
require_once 'db_connection.php';

echo "<h2>Registration System Test</h2>";

// Test 1: Check database connection
try {
    $result = $conn->query("SELECT 1");
    echo "✅ Database connection: OK<br>";
} catch (Exception $e) {
    echo "❌ Database connection: FAILED - " . $e->getMessage() . "<br>";
}

// Test 2: Check users table structure
try {
    $result = $conn->query("DESCRIBE users");
    if ($result) {
        echo "✅ Users table: OK<br>";
        echo "<small>Columns: ";
        $columns = [];
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
        echo implode(', ', $columns) . "</small><br>";
    }
} catch (Exception $e) {
    echo "❌ Users table: FAILED - " . $e->getMessage() . "<br>";
}

// Test 3: Test duplicate checking logic
try {
    $test_email = "test@example.com";
    $test_username = "testuser";

    // Test email check
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $test_email);
    $stmt->execute();
    $result = $stmt->get_result();
    $email_exists = $result->num_rows > 0;
    $result->free();

    // Test username check
    $stmt2 = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt2->bind_param("s", $test_username);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    $username_exists = $result2->num_rows > 0;
    $result2->free();

    echo "✅ Duplicate checking: OK<br>";
    echo "<small>Test email '$test_email' exists: " . ($email_exists ? 'YES' : 'NO') . "</small><br>";
    echo "<small>Test username '$test_username' exists: " . ($username_exists ? 'YES' : 'NO') . "</small><br>";

} catch (Exception $e) {
    echo "❌ Duplicate checking: FAILED - " . $e->getMessage() . "<br>";
}

// Test 4: Check PHPMailer files
$phpmailer_files = [
    'PHPMailer/namesrc/PHPMailer.php',
    'PHPMailer/namesrc/SMTP.php',
    'PHPMailer/namesrc/Exception.php'
];

$all_files_exist = true;
foreach ($phpmailer_files as $file) {
    if (file_exists($file)) {
        echo "✅ PHPMailer file '$file': OK<br>";
    } else {
        echo "❌ PHPMailer file '$file': MISSING<br>";
        $all_files_exist = false;
    }
}

if ($all_files_exist) {
    echo "✅ PHPMailer setup: OK<br>";
} else {
    echo "❌ PHPMailer setup: INCOMPLETE<br>";
}

echo "<br><h3>Next Steps:</h3>";
echo "1. <a href='register.php'>Go to Registration Page</a><br>";
echo "2. <a href='manage_users_db.php'>Manage Existing Users</a><br>";
echo "3. <a href='check_availability.php?type=email&value=test@example.com'>Test Availability API</a><br>";

$conn->close();
?>