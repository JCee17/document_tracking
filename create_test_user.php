<?php
require_once 'db.php';
require_once __DIR__ . '/lib/passwords.php';

// Create a test user for thorough testing
$username = 'testuser';
$email = 'testuser@example.com';
$password = password_hash_strong('testpassword');
$department_id = 1; // Assuming department with ID 1 exists
$role = 'user';

// Check if user already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
$stmt->bind_param("ss", $username, $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo "Test user already exists.";
} else {
    $stmt->close();
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, department_id, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssds", $username, $email, $password, $department_id, $role);
    if ($stmt->execute()) {
        echo "Test user created successfully.";
    } else {
        echo "Error creating test user: " . $stmt->error;
    }
}
$stmt->close();
$conn->close();
?>
