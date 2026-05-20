<?php
include 'db.php'; // Make sure db.php has your DB connection
require_once __DIR__ . '/lib/passwords.php';

// === Admin account details ===
$name       = "System Administrator";
$username   = "admin";
$email      = "admin@example.com";
$password   = "admin123"; // Change this to your preferred admin password
$role       = "admin";
$department_id = 4; // IT Department

// Hash the password
$hashedPassword = password_hash_strong($password);

// Check if admin already exists
$check = $conn->prepare("SELECT * FROM users WHERE username = ?");
$check->bind_param("s", $username);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo "❌ Admin user already exists. Try a different username.";
} else {
    // Insert new admin
    $stmt = $conn->prepare("INSERT INTO users (name, email, username, password, role, status, department_id, created_at) 
                            VALUES (?, ?, ?, ?, ?, 'active', ?, NOW())");
    $stmt->bind_param("sssssi", $name, $email, $username, $hashedPassword, $role, $department_id);

    if ($stmt->execute()) {
        echo "✅ Admin account created successfully!<br>";
        echo "👉 Username: <b>$username</b><br>";
        echo "👉 Password: <b>$password</b> (hashed in DB)<br>";
        echo "👉 Department ID: <b>$department_id</b> (IT Department)";
    } else {
        echo "❌ Error: " . $stmt->error;
    }

    $stmt->close();
}

$conn->close();
?>
