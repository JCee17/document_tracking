<?php
session_start(); // ✅ Explicitly start session to fix CSRF token issue
require_once 'db.php'; // Now sessions are guaranteed to work
require_once __DIR__ . '/lib/passwords.php';

// ✅ Fetch all departments for dropdown
$dept_result = $conn->query("SELECT id, name FROM departments ORDER BY name ASC");
if (!$dept_result) {
    $error = "Database Error: " . implode(" ", $conn->errorInfo());
}
$departments = $dept_result ? $dept_result->fetchAll(PDO::FETCH_ASSOC) : [];

$error = ''; // Initialize error message

// Generate CSRF token if not set
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please try again.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';
        $status = 'active'; // ✅ Hardcoded to 'active' for new accounts
        $department_id = intval($_POST['department_id'] ?? 0);

        // Server-side validation
        if (empty($name) || empty($email) || empty($username) || empty($password) || empty($role) || $department_id === 0) {
            $error = "Please fill all fields correctly.";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters long.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
            $error = "Username must be 3-50 characters, alphanumeric or underscores only.";
        } elseif (strlen($name) < 2 || strlen($name) > 100 || !preg_match('/^[a-zA-Z\s]{2,100}$/', $name)) {
            $error = "Name must be 2-100 characters, letters and spaces only.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            // Check for duplicate username
            $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            if ($check_stmt) {
            $check_stmt->bindParam(1, $username);
            $check_stmt->bindParam(2, $email);
            $check_stmt->execute();
            if ($check_stmt->rowCount() > 0) {
                $error = "Username or email already exists. Please choose different ones.";
            } else {
                // Hash password and insert
                $hashed_password = password_hash_strong($password);
                $insert_stmt = $conn->prepare("INSERT INTO users (full_name, email, username, password, role, status, department_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($insert_stmt) {
                    $insert_stmt->bindParam(1, $name);
                    $insert_stmt->bindParam(2, $email);
                    $insert_stmt->bindParam(3, $username);
                    $insert_stmt->bindParam(4, $hashed_password);
                    $insert_stmt->bindParam(5, $role);
                    $insert_stmt->bindParam(6, $status);
                    $insert_stmt->bindParam(7, $department_id);
                    if ($insert_stmt->execute()) {
                        header("Location: manage-users.php?success=1");
                        exit;
                    } else {
                        $error = "Insert Failed: " . implode(" ", $conn->errorInfo());
                    }
                } else {
                    $error = "SQL Error: " . implode(" ", $conn->errorInfo());
                }
            }
            } else {
                $error = "SQL Error: " . implode(" ", $conn->errorInfo());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add User</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex min-h-screen">
  <?php include 'sidebar.php'; ?>
  <main class="ml-64 flex-1 p-6">
    <!-- Header + Back Button -->
    <div class="flex justify-between items-center mb-4">
      <h1 class="text-2xl font-bold text-gray-800">Add User</h1>
      <a href="manage-users.php"
         class="inline-flex items-center gap-2 bg-gray-200 text-gray-800 px-4 py-2 rounded-lg shadow hover:bg-gray-300 hover:shadow-md transition">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
             stroke-width="2" stroke="currentColor" class="w-5 h-5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
        </svg>
        <span>Back</span>
      </a>
    </div>

    <!-- Error/Success Message -->
    <?php if ($error): ?>
      <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <!-- Note about auto-active status -->
    <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded mb-4">
      <p class="text-sm">New accounts are automatically set to <strong>Active</strong> status. All fields are required.</p>
    </div>

    <form method="POST" class="bg-white p-6 rounded-lg shadow-md space-y-4 max-w-lg w-full">
      <!-- CSRF Token (hidden) -->
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <div>
        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
        <input type="text" id="name" name="name" placeholder="Enter full name (e.g., John Doe)" 
               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" 
               required class="border border-gray-300 p-2 w-full rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
      </div>

      <div>
        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
        <input type="email" id="email" name="email" placeholder="Enter email address" 
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
               required class="border border-gray-300 p-2 w-full rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
      </div>

      <div>
        <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
        <input type="text" id="username" name="username" placeholder="Enter username" 
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
               required class="border border-gray-300 p-2 w-full rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
      </div>

      <div>
        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter password (min 8 chars)" 
               required class="border border-gray-300 p-2 w-full rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
      </div>

      <div>
        <label for="role" class="block text-sm font-medium text-gray-700 mb-1">Role</label>
        <select id="role" name="role" required class="border border-gray-300 p-2 w-full rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
          <option value="" disabled <?= empty($_POST['role']) ? 'selected' : '' ?>>Select Role</option>
          <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
          <option value="officer" <?= ($_POST['role'] ?? '') === 'officer' ? 'selected' : '' ?>>Officer</option>
        </select>
      </div>

      <!-- Department Dropdown -->
      <div>
        <label for="department_id" class="block text-sm font-medium text-gray-700 mb-1">Department</label>
        <select id="department_id" name="department_id" required class="border border-gray-300 p-2 w-full rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
          <option value="" disabled <?= empty($_POST['department_id']) ? 'selected' : '' ?>>Select Department</option>
          <?php foreach ($departments as $dept): ?>
            <option value="<?= $dept['id'] ?>" <?= (intval($_POST['department_id'] ?? 0) === $dept['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($dept['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 w-full font-medium transition">
        Save User
      </button>
    </form>
  </main>
</body>
</html>
