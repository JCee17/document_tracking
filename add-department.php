<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $stmt = $conn->prepare("INSERT INTO departments (name) VALUES (?)");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    header("Location: manage-departments.php?success=1");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Add Department</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex">
  <?php include 'sidebar.php'; ?>
  <main class="ml-64 flex-1 p-6">
    <!-- Header + Back Button -->
    <div class="flex justify-between items-center mb-4">
      <h1 class="text-2xl font-bold text-gray-800">Add Department</h1>
      <a href="manage-departments.php"
         class="inline-flex items-center gap-2 bg-gray-200 text-gray-800 px-4 py-2 rounded-lg shadow hover:bg-gray-300 hover:shadow-md transition">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
             stroke-width="2" stroke="currentColor" class="w-5 h-5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
        </svg>
        <span>Back</span>
      </a>
    </div>

    <form method="POST" class="bg-white p-6 rounded-lg shadow-md space-y-4 max-w-lg w-full">
      <div>
        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Department Name</label>
        <input type="text" id="name" name="name" placeholder="Enter department name" 
               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" 
               required class="border border-gray-300 p-2 w-full rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
      </div>

      <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 w-full font-medium transition">
        Save Department
      </button>
    </form>
  </main>
</body>
</html>
