<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$search = trim($_GET['search'] ?? '');
$documents = [];

if (!empty($search)) {
    $stmt = $conn->prepare("
        SELECT 
            d.id, d.reference_no, d.title, d.department,
            d.priority, d.status, d.updated_at AS last_updated,
            (SELECT bl.file_path FROM blockchain_ledger bl 
             WHERE bl.document_id = d.id 
             ORDER BY bl.created_at DESC LIMIT 1) AS filenames
        FROM documents d
        WHERE d.reference_no LIKE ? OR d.title LIKE ?
        ORDER BY d.updated_at DESC
    ");
    $like = "$search%"; // ✅ starts with only
    $stmt->execute([$like, $like]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Track Documents</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">

<?php include 'sidebar.php'; ?>

<main class="ml-64 p-8">
  <div class="bg-white rounded-2xl shadow p-6">

    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="text-2xl font-extrabold text-gray-800">Track Documents</h2>
        <p class="text-sm text-gray-500">Search by reference number or title</p>
      </div>
    </div>

    <!-- Search -->
    <form method="GET" class="flex gap-3 mb-6">
      <input type="text" name="search"
             placeholder="Enter Reference No. or Title"
             value="<?= htmlspecialchars($search) ?>"
             class="flex-1 border rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-blue-500">
      <button class="px-6 py-2.5 rounded-xl bg-blue-600 text-white font-semibold hover:bg-blue-700">
        <i class="fas fa-search mr-1"></i> Search
      </button>
    </form>

    <?php if (!empty($search)): ?>
      <?php if (empty($documents)): ?>
        <div class="text-center py-12 text-gray-500">
          <i class="fas fa-folder-open text-4xl mb-3 text-gray-300"></i>
          <p>No documents found for "<b><?= htmlspecialchars($search) ?></b>"</p>
        </div>
      <?php else: ?>

      <div class="overflow-x-auto">
        <table class="w-full text-sm border rounded-xl overflow-hidden min-w-[900px]">
          <thead class="bg-gray-100 text-gray-700">
            <tr>
              <th class="p-3 text-left w-44">Ref No</th>
              <th class="p-3 text-left w-36">Title</th>
              <th class="p-3 text-left w-24">Priority</th>
              <th class="p-3 text-left w-36">Status</th>
              <th class="p-3 text-left w-40">Last Updated</th>
              <th class="p-3 text-left w-48">Files</th>
              <th class="p-3 text-left">Approvals</th>
            </tr>
          </thead>
          <tbody class="divide-y">
          <?php foreach ($documents as $doc): ?>

            <?php
            $pendingDept = null;
            $seq = $conn->prepare("
                SELECT department 
                FROM document_department_sequence 
                WHERE document_id = ? AND approval_status = 'Pending'
                ORDER BY sequence_order ASC LIMIT 1
            ");
            $seq->execute([$doc['id']]);
            $pendingDept = $seq->fetchColumn();
            ?>

            <tr class="hover:bg-gray-50">

              <!-- Ref No -->
              <td class="p-3 font-medium w-44">
                <?= htmlspecialchars($doc['reference_no']) ?>
              </td>

              <!-- Title -->
              <td class="p-3 w-36">
                <a href="view-document.php?id=<?= $doc['id'] ?>"
                   class="text-blue-600 hover:underline font-semibold">
                  <?= htmlspecialchars($doc['title']) ?>
                </a>
              </td>

              <!-- Priority -->
              <td class="p-3 w-24">
                <?php
                  $priorityColor = match(strtolower($doc['priority'] ?? '')) {
                    'high'   => 'bg-red-100 text-red-700',
                    'medium' => 'bg-yellow-100 text-yellow-700',
                    'low'    => 'bg-green-100 text-green-700',
                    default  => 'bg-gray-100 text-gray-600'
                  };
                ?>
                <span class="px-2 py-1 rounded-full text-xs font-bold <?= $priorityColor ?>">
                  <?= htmlspecialchars(ucfirst($doc['priority'] ?? 'N/A')) ?>
                </span>
              </td>

              <!-- Status -->
              <td class="p-3 w-36">
                <?php
                  $statusColor = match($doc['status']) {
                    'Approved'                    => 'bg-green-100 text-green-700',
                    'Rejected'                    => 'bg-red-100 text-red-700',
                    'Pending Department Approval',
                    'Pending Admin Approval'      => 'bg-yellow-100 text-yellow-700',
                    'For Review'                  => 'bg-blue-100 text-blue-700',
                    default                       => 'bg-gray-100 text-gray-700'
                  };
                  $statusLabel = match($doc['status']) {
                    'Approved'                    => 'Approved',
                    'Rejected'                    => 'Rejected',
                    'Pending Department Approval' => 'Dept. Approval',
                    'Pending Admin Approval'      => 'Admin Approval',
                    'For Review'                  => 'For Review',
                    default                       => $doc['status']
                  };
                ?>
                <span class="px-3 py-1 rounded-full text-xs font-bold whitespace-nowrap <?= $statusColor ?>">
                  <?= htmlspecialchars($statusLabel) ?>
                </span>
              </td>

              <!-- Last Updated -->
              <td class="p-3 w-40 text-gray-600">
                <?= date("M d, Y h:i A", strtotime($doc['last_updated'])) ?>
              </td>

              <!-- Files -->
              <td class="p-3 text-xs w-48">
                <?php if (!empty($doc['filenames'])): ?>
                  <a href="view-document.php?id=<?= $doc['id'] ?>"
                     class="text-blue-600 hover:underline flex items-center gap-1 max-w-[180px]"
                     title="<?= htmlspecialchars($doc['filenames']) ?>">
                    <i class="fas fa-file-pdf text-red-500 shrink-0"></i>
                    <span class="truncate"><?= htmlspecialchars($doc['filenames']) ?></span>
                  </a>
                <?php else: ?>
                  <span class="text-gray-400 italic">No file</span>
                <?php endif; ?>
              </td>

              <!-- Approvals -->
              <td class="p-3 text-xs">
                <?php
                $seq = $conn->prepare("
                    SELECT department, approval_status 
                    FROM document_department_sequence 
                    WHERE document_id = ? 
                    ORDER BY sequence_order
                ");
                $seq->execute([$doc['id']]);
                $rows = $seq->fetchAll(PDO::FETCH_ASSOC);

                foreach ($rows as $row):
                    $isCurrent = ($row['department'] === $pendingDept);
                    $chipColor = $isCurrent
                        ? 'bg-blue-600 text-white'
                        : match($row['approval_status']) {
                            'Approved' => 'bg-green-100 text-green-700',
                            'Rejected' => 'bg-red-100 text-red-700',
                            default    => 'bg-gray-100 text-gray-600'
                          };
                ?>
                  <span class="inline-block px-2 py-1 rounded-full text-[11px] font-bold whitespace-nowrap mr-1 mb-1 <?= $chipColor ?>">
                    <?= htmlspecialchars($row['department']) ?>
                  </span>
                <?php endforeach; ?>
              </td>

            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php endif; ?>
    <?php else: ?>
      <div class="text-center py-16 text-gray-500">
        <i class="fas fa-search text-4xl mb-3 text-gray-300"></i>
        <p class="text-lg font-semibold mb-1">Search for a Document</p>
        <p class="text-sm">Enter a reference number or title to start tracking.</p>
      </div>
    <?php endif; ?>

  </div>
</main>

</body>
</html>