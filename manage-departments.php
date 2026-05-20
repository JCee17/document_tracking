<?php
session_start();
require_once 'db.php';

$result = $conn->query("SELECT * FROM departments ORDER BY name ASC");
$departments = $result->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Departments</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-50 flex min-h-screen">
  <?php include 'sidebar.php'; ?>

  <main class="flex-1 p-8 ml-64">

    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
      <div class="flex items-start gap-4">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-green-600 to-green-400 text-white flex items-center justify-center shadow-lg">
          <i class="fas fa-building"></i>
        </div>
        <div>
          <h1 class="text-3xl font-extrabold text-gray-900 leading-tight">Manage <span class="text-green-600">Departments</span></h1>
          <p class="text-gray-500 text-sm mt-1">Total: <span class="font-bold text-gray-700"><?= count($departments) ?></span> departments</p>
        </div>
      </div>
      <a href="settings.php"
         class="inline-flex items-center gap-2 bg-white border border-gray-200 text-gray-700 px-4 py-2.5 rounded-2xl shadow-sm hover:bg-gray-50 transition font-semibold text-sm">
        <i class="fas fa-arrow-left"></i> Back to Settings
      </a>
    </div>

    <!-- Controls -->
    <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 mb-6">
      <div class="flex justify-between items-center">
        <a href="add-department.php"
           class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-5 py-2.5 rounded-2xl font-bold text-sm transition shadow-sm">
          <i class="fas fa-plus"></i> Add Department
        </a>
        <p class="text-sm text-gray-500">
          <i class="fas fa-info-circle mr-1 text-blue-400"></i>
          Departments are used to organize users and document routing.
        </p>
      </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden mb-6">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 uppercase text-xs border-b border-gray-100">
          <tr>
            <th class="px-6 py-4 text-left">#</th>
            <th class="px-6 py-4 text-left">Department Name</th>
            <th class="px-6 py-4 text-center">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
          <?php if (empty($departments)): ?>
            <tr>
              <td colspan="3" class="px-6 py-14 text-center text-gray-400">
                <i class="fas fa-building text-4xl mb-3 block text-gray-300"></i>
                No departments found.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($departments as $index => $dept): ?>
              <tr class="hover:bg-gray-50 transition">
                <td class="px-6 py-4 text-gray-400 font-bold text-xs">
                  <?= $index + 1 ?>
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-green-100 text-green-700 flex items-center justify-center font-extrabold text-sm flex-shrink-0">
                      <i class="fas fa-building text-xs"></i>
                    </div>
                    <span class="font-semibold text-gray-900"><?= htmlspecialchars($dept['name']) ?></span>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-center justify-center gap-2">
                    <a href="edit-department.php?id=<?= $dept['id'] ?>"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition">
                      <i class="fas fa-pen-to-square"></i> Edit
                    </a>
                    <a href="save-department.php?delete=<?= $dept['id'] ?>"
                       onclick="return confirmDelete('<?= htmlspecialchars($dept['name']) ?>')"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs transition">
                      <i class="fas fa-trash"></i> Delete
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </main>
</body>

<script>
function confirmDelete(name) {
    event.preventDefault();
    const url = event.currentTarget.href;
    Swal.fire({
        icon: 'error',
        title: 'Delete Department?',
        text: `"${name}" will be permanently deleted. Users assigned to this department may be affected.`,
        showCancelButton: true,
        confirmButtonText: 'Yes, Delete',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
    }).then(result => {
        if (result.isConfirmed) window.location.href = url;
    });
    return false;
}
</script>
</html>