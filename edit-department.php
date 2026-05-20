<?php
require_once 'db.php';
session_start(); // For flash messages if needed

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage-departments.php");
    exit;
}

$id = intval($_GET['id']);

// Fetch department securely with PDO
$stmt = $conn->prepare("SELECT * FROM departments WHERE id = ?");
$stmt->bindValue(1, $id, PDO::PARAM_INT);
$stmt->execute();
$dept = $stmt->fetch(PDO::FETCH_ASSOC);
$stmt = null;

if (!$dept) {
    $_SESSION['flash_error'] = "❌ Department not found.";
    header("Location: manage-departments.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);

    if (!empty($name)) {
        $update_stmt = $conn->prepare("UPDATE departments SET name = ? WHERE id = ?");
        $update_stmt->bindValue(1, $name, PDO::PARAM_STR);
        $update_stmt->bindValue(2, $id, PDO::PARAM_INT);
        if ($update_stmt->execute()) {
            $_SESSION['flash_success'] = "✅ Department updated successfully!";
        } else {
            $_SESSION['flash_error'] = "❌ Update failed.";
        }
        $update_stmt = null;
        header("Location: edit-department.php?id=" . $id);
        exit;
    } else {
        $_SESSION['flash_error'] = "⚠️ Please enter a department name.";
        header("Location: edit-department.php?id=" . $id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Edit Department</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex">
  <?php include 'sidebar.php'; ?>
  <main class="ml-64 flex-1 p-6">
    <!-- Header + Back Button -->
    <div class="flex justify-between items-center mb-4">
      <h1 class="text-2xl font-bold text-gray-800">Edit Department</h1>
      <a href="manage-departments.php"
         class="inline-flex items-center gap-2 bg-gray-200 text-gray-800 px-4 py-2 rounded-lg shadow hover:bg-gray-300 hover:shadow-md transition">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
             stroke-width="2" stroke="currentColor" class="w-5 h-5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
        </svg>
        <span>Back</span>
      </a>
    </div>

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['flash_success'])): ?>
      <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        <?= htmlspecialchars($_SESSION['flash_success']) ?>
      </div>
      <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
      <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
        <?= htmlspecialchars($_SESSION['flash_error']) ?>
      </div>
      <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" class="bg-white p-6 rounded-lg shadow-md space-y-4 max-w-lg w-full">
      <div>
        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Department Name</label>
        <input type="text" id="name" name="name" placeholder="Enter department name" 
               value="<?= htmlspecialchars($_POST['name'] ?? $dept['name']) ?>" 
               required class="border border-gray-300 p-2 w-full rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
      </div>

      <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 w-full font-medium transition">
        Update Department
      </button>
    </form>
  </main>
</body>
</html>
