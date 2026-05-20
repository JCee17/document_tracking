<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$priorities = $conn->query("SELECT * FROM document_settings WHERE type='priority'")->fetchAll(PDO::FETCH_ASSOC);
$statuses   = $conn->query("SELECT * FROM document_settings WHERE type='status'")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Document Settings</title>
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
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-purple-600 to-purple-400 text-white flex items-center justify-center shadow-lg">
          <i class="fas fa-file-alt"></i>
        </div>
        <div>
          <h1 class="text-3xl font-extrabold text-gray-900 leading-tight">Document <span class="text-purple-600">Settings</span></h1>
          <p class="text-gray-500 text-sm mt-1">Configure priorities and statuses for document tracking.</p>
        </div>
      </div>
      <a href="settings.php"
         class="inline-flex items-center gap-2 bg-white border border-gray-200 text-gray-700 px-4 py-2.5 rounded-2xl shadow-sm hover:bg-gray-50 transition font-semibold text-sm">
        <i class="fas fa-arrow-left"></i> Back to Settings
      </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

      <!-- PRIORITIES -->
      <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center gap-3">
          <div class="w-9 h-9 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center">
            <i class="fas fa-flag text-sm"></i>
          </div>
          <div>
            <h2 class="text-lg font-extrabold text-gray-900">Priorities</h2>
            <p class="text-xs text-gray-400"><?= count($priorities) ?> priorities configured</p>
          </div>
        </div>

        <div class="p-6">
          <?php if (empty($priorities)): ?>
            <div class="text-center py-8 text-gray-400">
              <i class="fas fa-flag text-3xl mb-2 block text-gray-300"></i>
              No priorities yet.
            </div>
          <?php else: ?>
            <div class="space-y-2 mb-5">
              <?php foreach ($priorities as $p): ?>
                <?php
                  $pClass = match(strtolower($p['value'])) {
                    'high'   => 'bg-red-100 text-red-700 border-red-200',
                    'medium' => 'bg-yellow-100 text-yellow-700 border-yellow-200',
                    'low'    => 'bg-green-100 text-green-700 border-green-200',
                    default  => 'bg-gray-100 text-gray-700 border-gray-200'
                  };
                  $pIcon = match(strtolower($p['value'])) {
                    'high'   => 'fa-arrow-up',
                    'medium' => 'fa-minus',
                    'low'    => 'fa-arrow-down',
                    default  => 'fa-circle'
                  };
                ?>
                <div class="flex items-center justify-between p-3 rounded-xl border <?= $pClass ?> bg-opacity-50">
                  <div class="flex items-center gap-2">
                    <i class="fas <?= $pIcon ?> text-xs"></i>
                    <span class="font-bold text-sm"><?= htmlspecialchars($p['value']) ?></span>
                  </div>
                  <a href="save-setting.php?delete=<?= $p['id'] ?>"
                     onclick="return confirmDelete('<?= htmlspecialchars($p['value']) ?>', 'priority')"
                     class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs transition">
                    <i class="fas fa-trash text-[10px]"></i> Delete
                  </a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- Add Priority Form -->
          <form method="POST" action="save-setting.php" class="flex gap-2">
            <input type="hidden" name="type" value="priority">
            <div class="relative flex-1">
              <i class="fas fa-flag absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
              <input type="text" name="value" placeholder="New Priority (e.g. Urgent)"
                     class="w-full pl-9 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-purple-400 bg-white"
                     required>
            </div>
            <button type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold text-sm rounded-xl transition shadow-sm">
              <i class="fas fa-plus"></i> Add
            </button>
          </form>
        </div>
      </div>

      <!-- STATUSES -->
      <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center gap-3">
          <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
            <i class="fas fa-tag text-sm"></i>
          </div>
          <div>
            <h2 class="text-lg font-extrabold text-gray-900">Statuses</h2>
            <p class="text-xs text-gray-400"><?= count($statuses) ?> statuses configured</p>
          </div>
        </div>

        <div class="p-6">
          <?php if (empty($statuses)): ?>
            <div class="text-center py-8 text-gray-400">
              <i class="fas fa-tag text-3xl mb-2 block text-gray-300"></i>
              No statuses yet.
            </div>
          <?php else: ?>
            <div class="space-y-2 mb-5">
              <?php foreach ($statuses as $s): ?>
                <?php
                  $sClass = match(strtolower($s['value'])) {
                    'approved'   => 'bg-green-100 text-green-700 border-green-200',
                    'rejected'   => 'bg-red-100 text-red-700 border-red-200',
                    'pending'    => 'bg-yellow-100 text-yellow-700 border-yellow-200',
                    'in progress'=> 'bg-blue-100 text-blue-700 border-blue-200',
                    'released'   => 'bg-indigo-100 text-indigo-700 border-indigo-200',
                    default      => 'bg-gray-100 text-gray-700 border-gray-200'
                  };
                  $sIcon = match(strtolower($s['value'])) {
                    'approved'    => 'fa-check-circle',
                    'rejected'    => 'fa-times-circle',
                    'pending'     => 'fa-clock',
                    'in progress' => 'fa-spinner',
                    'released'    => 'fa-paper-plane',
                    default       => 'fa-circle-info'
                  };
                ?>
                <div class="flex items-center justify-between p-3 rounded-xl border <?= $sClass ?> bg-opacity-50">
                  <div class="flex items-center gap-2">
                    <i class="fas <?= $sIcon ?> text-xs"></i>
                    <span class="font-bold text-sm"><?= htmlspecialchars($s['value']) ?></span>
                  </div>
                  <a href="save-setting.php?delete=<?= $s['id'] ?>"
                     onclick="return confirmDelete('<?= htmlspecialchars($s['value']) ?>', 'status')"
                     class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs transition">
                    <i class="fas fa-trash text-[10px]"></i> Delete
                  </a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- Add Status Form -->
          <form method="POST" action="save-setting.php" class="flex gap-2">
            <input type="hidden" name="type" value="status">
            <div class="relative flex-1">
              <i class="fas fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
              <input type="text" name="value" placeholder="New Status (e.g. For Review)"
                     class="w-full pl-9 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-purple-400 bg-white"
                     required>
            </div>
            <button type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold text-sm rounded-xl transition shadow-sm">
              <i class="fas fa-plus"></i> Add
            </button>
          </form>
        </div>
      </div>

    </div>
  </main>
</body>

<script>
function confirmDelete(name, type) {
    event.preventDefault();
    const url = event.currentTarget.href;
    Swal.fire({
        icon: 'warning',
        title: `Delete ${type === 'priority' ? 'Priority' : 'Status'}?`,
        text: `"${name}" will be permanently deleted. This may affect existing documents.`,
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