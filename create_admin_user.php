<?php
include 'db.php';
require_once __DIR__ . '/lib/passwords.php';

$username = 'newadmin2';
$email = 'newadmin@example.com';
$password_plain = 'admin123';
$full_name = 'New Admin';
$department = 'Administration';
$role = 'admin';

try {
    // Get department id
    $stmt = $conn->prepare("SELECT id FROM departments WHERE name = :dept");
    $stmt->execute(['dept' => $department]);
    $dept_id = $stmt->fetchColumn();

    if (!$dept_id) {
        die("Department not found: $department\n");
    }

    // Hash password using centralized helper
    $password_hash = password_hash_strong($password_plain);

    // Insert admin user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, department_id, role, created_at) VALUES (:username, :email, :password, :full_name, :department_id, :role, NOW())");
    $stmt->execute([
        'username' => $username,
        'email' => $email,
        'password' => $password_hash,
        'full_name' => $full_name,
        'department_id' => $dept_id,
        'role' => $role
    ]);

    echo "Admin user created successfully.\n";

} catch (Exception $e) {
    echo "Error creating admin user: " . $e->getMessage() . "\n";
}
?>
