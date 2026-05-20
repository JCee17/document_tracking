<?php
session_start();
require_once 'db.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$roleFilter = isset($_GET['role']) ? trim($_GET['role']) : '';
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : '';

$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$whereParts = [];
$params = [];

if ($search !== '') {
    $whereParts[] = "(u.username LIKE ? OR u.full_name LIKE ? OR u.role LIKE ? OR d.name LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

if ($roleFilter !== '') {
    $whereParts[] = "u.role = ?";
    $params[] = $roleFilter;
}

if ($statusFilter !== '') {
    $whereParts[] = "u.status = ?";
    $params[] = $statusFilter;
}

$whereClause = !empty($whereParts) ? 'WHERE ' . implode(' AND ', $whereParts) : '';

$countSql = "SELECT COUNT(*) AS total FROM users u LEFT JOIN departments d ON u.department_id = d.id $whereClause";
$countStmt = $conn->prepare($countSql);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key + 1, $value, PDO::PARAM_STR);
}
$countStmt->execute();
$total_users = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = max(1, ceil($total_users / $limit));

$sql = "SELECT u.*, d.name AS department_name FROM users u LEFT JOIN departments d ON u.department_id = d.id $whereClause ORDER BY u.id ASC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$finalParams = $params;
$finalParams[] = $limit;
$finalParams[] = $offset;
foreach ($finalParams as $key => $value) {
    $stmt->bindValue($key + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle quick toggle status
if (isset($_GET['toggle_status']) && isset($_GET['uid'])) {
    $uid = (int)$_GET['uid'];
    $newStatus = $_GET['toggle_status'] === 'active' ? 'inactive' : 'active';
    $conn->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $uid]);
    header("Location: manage-users.php?search=" . urlencode($search) . "&role=" . urlencode($roleFilter) . "&status=" . urlencode($statusFilter) . "&page=$page");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Users</title>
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
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-700 to-blue-500 text-white flex items-center justify-center shadow-lg">
          <i class="fas fa-users"></i>
        </div>
        <div>
          <h1 class="text-3xl font-extrabold text-gray-900 leading-tight">Manage <span class="text-blue-700">Users</span></h1>
          <p class="text-gray-500 text-sm mt-1">Total: <span class="font-bold text-gray-700"><?= $total_users ?></span> users found</p>
        </div>
      </div>
      <a href="settings.php"
         class="inline-flex items-center gap-2 bg-white border border-gray-200 text-gray-700 px-4 py-2.5 rounded-2xl shadow-sm hover:bg-gray-50 transition font-semibold text-sm">
        <i class="fas fa-arrow-left"></i> Back to Settings
      </a>
    </div>

    <!-- Controls -->
    <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 mb-6">
      <div class="flex flex-wrap justify-between items-center gap-3">
        <a href="add-user.php"
           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-2xl font-bold text-sm transition shadow-sm">
          <i class="fas fa-plus"></i> Add User
        </a>

        <form method="GET" action="" class="flex flex-wrap gap-2 items-center">
          <select name="role" class="border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 bg-white">
            <option value="">All Roles</option>
            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="officer" <?= $roleFilter === 'officer' ? 'selected' : '' ?>>Officer</option>
            <option value="staff" <?= $roleFilter === 'staff' ? 'selected' : '' ?>>Staff</option>
          </select>

          <select name="status" class="border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 bg-white">
            <option value="">All Status</option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
          </select>

          <div class="relative">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" name="search" placeholder="Search users..."
                   value="<?= htmlspecialchars($search) ?>"
                   class="border border-gray-200 rounded-xl pl-9 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 w-56">
          </div>

          <button type="submit"
                  class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl font-bold text-sm transition">
            Search
          </button>

          <?php if ($search || $roleFilter || $statusFilter): ?>
            <a href="manage-users.php"
               class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2.5 rounded-xl font-bold text-sm transition">
              Clear
            </a>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden mb-6">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 uppercase text-xs border-b border-gray-100">
          <tr>
            <th class="px-5 py-4 text-left">Name</th>
            <th class="px-5 py-4 text-left">Username</th>
            <th class="px-5 py-4 text-left">Role</th>
            <th class="px-5 py-4 text-left">Department</th>
            <th class="px-5 py-4 text-left">Status</th>
            <th class="px-5 py-4 text-center">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
          <?php if (empty($users)): ?>
            <tr>
              <td colspan="6" class="px-5 py-14 text-center text-gray-400">
                <i class="fas fa-users text-4xl mb-3 block text-gray-300"></i>
                No users found.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($users as $user): ?>
              <?php
                $status = $user['status'] ?? 'N/A';
                $statusClass = match($status) {
                    'active'   => 'bg-green-100 text-green-700 border-green-200',
                    'inactive' => 'bg-red-100 text-red-700 border-red-200',
                    'pending'  => 'bg-yellow-100 text-yellow-700 border-yellow-200',
                    default    => 'bg-gray-100 text-gray-600 border-gray-200'
                };
                $statusIcon = match($status) {
                    'active'   => 'fa-check-circle',
                    'inactive' => 'fa-ban',
                    'pending'  => 'fa-clock',
                    default    => 'fa-circle-info'
                };
                $roleClass = match(strtolower($user['role'] ?? '')) {
                    'admin'   => 'bg-purple-100 text-purple-700',
                    'officer' => 'bg-blue-100 text-blue-700',
                    'staff'   => 'bg-teal-100 text-teal-700',
                    default   => 'bg-gray-100 text-gray-600'
                };
              ?>
              <tr class="hover:bg-gray-50 transition">
                <td class="px-5 py-4">
                  <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-extrabold text-sm flex-shrink-0">
                      <?= strtoupper(substr($user['full_name'] ?? $user['username'] ?? '?', 0, 1)) ?>
                    </div>
                    <div>
                      <div class="font-bold text-gray-900"><?= htmlspecialchars($user['full_name'] ?? $user['name'] ?? '') ?></div>
                      <div class="text-xs text-gray-400"><?= htmlspecialchars($user['email'] ?? '') ?></div>
                    </div>
                  </div>
                </td>
                <td class="px-5 py-4 text-gray-700 font-medium">
                  @<?= htmlspecialchars($user['username']) ?>
                </td>
                <td class="px-5 py-4">
                  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold <?= $roleClass ?>">
                    <?= ucfirst($user['role']) ?>
                  </span>
                </td>
                <td class="px-5 py-4 text-gray-700">
                  <?php if ($user['department_name']): ?>
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-600">
                      <i class="fas fa-building text-gray-400"></i>
                      <?= htmlspecialchars($user['department_name']) ?>
                    </span>
                  <?php else: ?>
                    <span class="text-gray-400 text-xs italic">No Department</span>
                  <?php endif; ?>
                </td>
                <td class="px-5 py-4">
                  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-xs font-extrabold <?= $statusClass ?>">
                    <i class="fas <?= $statusIcon ?>"></i>
                    <?= ucfirst($status) ?>
                  </span>
                </td>
                <td class="px-5 py-4">
                  <div class="flex items-center justify-center gap-2">

                    <!-- Edit -->
                    <a href="edit-user.php?id=<?= $user['id'] ?>"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition">
                      <i class="fas fa-pen-to-square"></i> Edit
                    </a>

                    <!-- Enable/Disable Toggle -->
                    <?php if ($status === 'active'): ?>
                      <a href="manage-users.php?toggle_status=active&uid=<?= $user['id'] ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>&page=<?= $page ?>"
                         onclick="return confirmToggle('disable', '<?= htmlspecialchars($user['full_name'] ?? $user['username']) ?>')"
                         class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-yellow-50 hover:bg-yellow-100 text-yellow-700 font-bold text-xs transition">
                        <i class="fas fa-ban"></i> Disable
                      </a>
                    <?php elseif ($status === 'inactive'): ?>
                      <a href="manage-users.php?toggle_status=inactive&uid=<?= $user['id'] ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>&page=<?= $page ?>"
                         onclick="return confirmToggle('enable', '<?= htmlspecialchars($user['full_name'] ?? $user['username']) ?>')"
                         class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-green-50 hover:bg-green-100 text-green-700 font-bold text-xs transition">
                        <i class="fas fa-check-circle"></i> Enable
                      </a>
                    <?php else: ?>
                      <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-50 text-gray-400 font-bold text-xs">
                        <i class="fas fa-clock"></i> Pending
                      </span>
                    <?php endif; ?>

                    <!-- Delete -->
                    <a href="save-user.php?delete=<?= $user['id'] ?>"
                       onclick="return confirmDelete('<?= htmlspecialchars($user['full_name'] ?? $user['username']) ?>')"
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

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
      <div class="flex justify-center gap-2 flex-wrap">
        <?php if ($page > 1): ?>
          <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>"
             class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-700 hover:bg-gray-50 transition">
            &laquo; Prev
          </a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
          <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>"
             class="px-4 py-2 rounded-xl text-sm font-bold transition <?= $i === $page ? 'bg-blue-600 text-white shadow-sm' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50' ?>">
            <?= $i ?>
          </a>
        <?php endfor; ?>

        <?php if ($page < $total_pages): ?>
          <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>"
             class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-700 hover:bg-gray-50 transition">
            Next &raquo;
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

  </main>
</body>

<script>
function confirmToggle(action, name) {
    event.preventDefault();
    const url = event.currentTarget.href;
    Swal.fire({
        icon: action === 'disable' ? 'warning' : 'question',
        title: action === 'disable' ? 'Disable User?' : 'Enable User?',
        text: action === 'disable'
            ? `"${name}" will no longer be able to log in.`
            : `"${name}" will be able to log in again.`,
        showCancelButton: true,
        confirmButtonText: action === 'disable' ? 'Yes, Disable' : 'Yes, Enable',
        cancelButtonText: 'Cancel',
        confirmButtonColor: action === 'disable' ? '#d97706' : '#16a34a',
        cancelButtonColor: '#6b7280',
    }).then(result => {
        if (result.isConfirmed) window.location.href = url;
    });
    return false;
}

function confirmDelete(name) {
    event.preventDefault();
    const url = event.currentTarget.href;
    Swal.fire({
        icon: 'error',
        title: 'Delete User?',
        text: `"${name}" will be permanently deleted. This cannot be undone.`,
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