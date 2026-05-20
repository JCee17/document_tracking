<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

$user_id = (int)($_SESSION['user_id'] ?? 0);
$user_department = (string)($_SESSION['department_name'] ?? '');
$user_role = strtolower((string)($_SESSION['role'] ?? ''));

if ($user_department === '' && $user_role !== 'admin') {
  $_SESSION['flash_error'] = "Department not found. Please contact admin.";
  header("Location: dashboard.php");
  exit;
}

// ---- Fetch: My Submitted Documents ----
$my_submitted_stmt = $conn->prepare("
  SELECT d.id, d.title, d.reference_no, d.status, d.priority,
         d.last_updated, u.username AS uploader, df.filename
  FROM documents d
  LEFT JOIN users u ON d.submitted_by = u.id
  LEFT JOIN document_files df ON d.id = df.document_id
  WHERE d.submitted_by = ?
  ORDER BY d.last_updated DESC
");
$my_submitted_stmt->execute([$user_id]);
$my_submitted = $my_submitted_stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- Fetch: For My Department Approval ----
$approval_docs = [];
if ($user_role === 'admin') {
  $approval_stmt = $conn->prepare("
    SELECT d.id, d.title, d.reference_no, d.status, d.last_updated,
           u.username AS uploader,
           (SELECT dep.name FROM departments dep
            JOIN users submitter ON submitter.department_id = dep.id
            WHERE submitter.id = d.submitted_by LIMIT 1) AS origin_department
    FROM documents d
    JOIN users u ON d.submitted_by = u.id
    WHERE d.status IN ('Pending Department Approval', 'Pending Admin Approval', 'For Review')
      AND d.submitted_by != ?
    ORDER BY d.last_updated DESC
  ");
  $approval_stmt->execute([$user_id]);
} else {
  $approval_stmt = $conn->prepare("
    SELECT d.id, d.title, d.reference_no, d.status, d.last_updated,
           u.username AS uploader,
           (SELECT dep.name FROM departments dep
            JOIN users submitter ON submitter.department_id = dep.id
            WHERE submitter.id = d.submitted_by LIMIT 1) AS origin_department
    FROM documents d
    JOIN users u ON d.submitted_by = u.id
    JOIN document_department_sequence seq ON d.id = seq.document_id
    WHERE seq.department = ?
      AND seq.approval_status = 'Pending'
      AND d.submitted_by != ?
    ORDER BY d.last_updated DESC
  ");
  $approval_stmt->execute([$user_department, $user_id]);
}
$approval_docs = $approval_stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- Fetch: Completed (Approved) Documents ----
$completed_stmt = $conn->prepare("
  SELECT d.id, d.title, d.reference_no, d.status, d.approved_at,
         d.last_updated, u.username AS uploader, u.full_name
  FROM documents d
  JOIN users u ON d.submitted_by = u.id
  WHERE d.status = 'Approved'
  ORDER BY d.approved_at DESC
");
$completed_stmt->execute();
$completed_docs = $completed_stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- Fetch: Disapproved (Rejected) Documents ----
$disapproved_stmt = $conn->prepare("
  SELECT d.id, d.title, d.reference_no, d.status, d.rejected_at,
         d.last_updated, u.username AS uploader, u.full_name
  FROM documents d
  JOIN users u ON d.submitted_by = u.id
  WHERE d.status = 'Rejected'
  ORDER BY d.rejected_at DESC
");
$disapproved_stmt->execute();
$disapproved_docs = $disapproved_stmt->fetchAll(PDO::FETCH_ASSOC);

function status_badge_class($status) {
  return match($status) {
    'Approved' => 'bg-green-100 text-green-700 border-green-200',
    'Rejected' => 'bg-red-100 text-red-700 border-red-200',
    'Released' => 'bg-blue-100 text-blue-700 border-blue-200',
    'Pending Admin Approval' => 'bg-amber-100 text-amber-800 border-amber-200',
    'Pending Department Approval' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
    default => 'bg-gray-100 text-gray-700 border-gray-200'
  };
}

function status_icon($status) {
  return match($status) {
    'Approved' => 'fa-check',
    'Rejected' => 'fa-times',
    'Released' => 'fa-paper-plane',
    'Pending Admin Approval', 'Pending Department Approval' => 'fa-clock',
    default => 'fa-circle-info'
  };
}

// Read URL params for popup
$tab_from_url = $_GET['tab'] ?? 'mine';
$action_done = $_GET['action_done'] ?? '';
$action_status = $_GET['action_status'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Reports</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .focus-ring:focus{outline:none;box-shadow:0 0 0 3px rgba(37,99,235,.25);border-color:rgb(59 130 246);}
    .glass{background:rgba(255,255,255,.78);backdrop-filter:blur(10px);}
    @media (max-width: 768px) {
      .table-responsive table thead { display:none; }
      .table-responsive table, .table-responsive tbody, .table-responsive tr, .table-responsive td { display:block; width:100%; }
      .table-responsive tr {
        background:#fff; border:1px solid #e5e7eb; border-radius:16px;
        padding:14px; margin-bottom:12px; box-shadow:0 14px 30px -28px rgba(0,0,0,.5);
      }
      .table-responsive td { border:none !important; padding:8px 0; }
      .table-responsive td:before {
        content: attr(data-label) ": ";
        font-weight:800; color:#374151; display:inline-block; min-width:140px;
      }
    }
  </style>
</head>

<body class="bg-gray-50">
<div class="flex min-h-screen">
  <?php include 'sidebar.php'; ?>

  <main class="flex-1 ml-64 p-6">

    <!-- Header -->
    <div class="mb-6">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start gap-4">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-800 to-blue-500 text-white flex items-center justify-center shadow-lg">
            <i class="fas fa-chart-line"></i>
          </div>
          <div>
            <h1 class="text-3xl font-extrabold text-gray-900 leading-tight">
              Reports <span class="text-blue-700">& Analytics</span>
            </h1>
            <p class="text-gray-600 mt-1">
              Department: <span class="font-semibold text-gray-800"><?= htmlspecialchars($user_department ?: 'N/A') ?></span>
              • View-only list + approval queue.
            </p>
          </div>
        </div>

        <div class="glass border border-gray-200 rounded-2xl px-4 py-3 flex flex-wrap gap-2 shadow-sm">
          <span class="text-[11px] font-bold text-gray-500 mr-1">Legend:</span>
          <span class="px-2 py-1 rounded-full text-[11px] border bg-yellow-50 text-yellow-800 border-yellow-200">
            <i class="fas fa-clock mr-1"></i>Pending
          </span>
          <span class="px-2 py-1 rounded-full text-[11px] border bg-green-50 text-green-700 border-green-200">
            <i class="fas fa-check mr-1"></i>Approved
          </span>
          <span class="px-2 py-1 rounded-full text-[11px] border bg-red-50 text-red-700 border-red-200">
            <i class="fas fa-times mr-1"></i>Rejected
          </span>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden mb-6">
      <div class="px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b bg-gray-50">
        <div class="flex flex-wrap gap-2">
          <button id="tab-mine" class="tab-btn px-4 py-2 rounded-xl font-extrabold text-sm bg-gray-100 text-gray-700 hover:bg-gray-200" data-tab="mine">
            <i class="fas fa-file-lines mr-2"></i>My Submitted
          </button>
          <button id="tab-approval" class="tab-btn px-4 py-2 rounded-xl font-extrabold text-sm bg-gray-100 text-gray-700 hover:bg-gray-200" data-tab="approval">
            <i class="fas fa-clipboard-check mr-2"></i>For Approval
          </button>
          <button id="tab-completed" class="tab-btn px-4 py-2 rounded-xl font-extrabold text-sm bg-gray-100 text-gray-700 hover:bg-gray-200" data-tab="completed">
            <i class="fas fa-circle-check mr-2"></i>Completed
            <span class="ml-1 bg-green-500 text-white text-[10px] px-1.5 py-0.5 rounded-full"><?= count($completed_docs) ?></span>
          </button>
          <button id="tab-disapproved" class="tab-btn px-4 py-2 rounded-xl font-extrabold text-sm bg-gray-100 text-gray-700 hover:bg-gray-200" data-tab="disapproved">
            <i class="fas fa-circle-xmark mr-2"></i>Disapproved
            <span class="ml-1 bg-red-500 text-white text-[10px] px-1.5 py-0.5 rounded-full"><?= count($disapproved_docs) ?></span>
          </button>
        </div>

        <div class="flex items-center gap-3">
          <div class="relative">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input id="searchInput" type="text" placeholder="Search title / ref / status..."
              class="focus-ring pl-10 pr-4 py-2.5 w-64 max-w-[70vw] border border-gray-200 rounded-2xl bg-white shadow-sm text-sm">
          </div>
          <button id="clearSearch" class="px-4 py-2.5 rounded-2xl bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold text-sm transition">
            Clear
          </button>
        </div>
      </div>

      <!-- TAB: MINE -->
      <div id="mine-content" class="p-4 sm:p-6 hidden">
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="text-lg font-extrabold text-gray-900">My Submitted Documents</h2>
            <p class="text-sm text-gray-600">View-only list of the documents you submitted.</p>
          </div>
          <div class="text-sm font-bold text-gray-700 bg-gray-100 border border-gray-200 px-3 py-1 rounded-xl">
            Total: <?= count($my_submitted) ?>
          </div>
        </div>

        <?php if (count($my_submitted) === 0): ?>
          <div class="text-center py-14">
            <i class="fas fa-folder-open text-4xl text-gray-300"></i>
            <p class="text-gray-600 mt-3 font-semibold">Wala pa documents.</p>
            <p class="text-gray-500 text-sm mt-1">Kapag nag submit ka, lalabas dito.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="w-full text-sm">
              <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                <tr>
                  <th class="p-3 text-left">Ref</th>
                  <th class="p-3 text-left">Title</th>
                  <th class="p-3 text-left">Status</th>
                  <th class="p-3 text-left">Last Updated</th>
                  <th class="p-3 text-left">View</th>
                </tr>
              </thead>
              <tbody id="mineBody" class="divide-y">
                <?php foreach ($my_submitted as $row): ?>
                  <?php $status = (string)($row['status'] ?? ''); ?>
                  <tr class="hover:bg-gray-50">
                    <td class="p-3 font-extrabold text-gray-900" data-label="Ref"><?= htmlspecialchars($row['reference_no'] ?? '') ?></td>
                    <td class="p-3 text-gray-900" data-label="Title"><?= htmlspecialchars($row['title'] ?? '') ?></td>
                    <td class="p-3" data-label="Status">
                      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full border text-xs font-extrabold <?= status_badge_class($status) ?>">
                        <i class="fas <?= status_icon($status) ?>"></i>
                        <?= htmlspecialchars($status) ?>
                      </span>
                    </td>
                    <td class="p-3 text-gray-600" data-label="Last Updated">
                      <?= !empty($row['last_updated']) ? date("M d, Y h:i A", strtotime($row['last_updated'])) : '-' ?>
                    </td>
                    <td class="p-3" data-label="View">
                      <a href="view-document.php?id=<?= (int)($row['id'] ?? 0) ?>&from=reports"
                         class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs shadow-sm transition">
                        <i class="fas fa-eye"></i> View
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- TAB: APPROVAL -->
      <div id="approval-content" class="p-4 sm:p-6 hidden">
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="text-lg font-extrabold text-gray-900">Department Approval</h2>
            <p class="text-sm text-gray-600">Documents that require your action.</p>
          </div>
          <div class="text-sm font-bold text-gray-700 bg-yellow-50 border border-yellow-200 px-3 py-1 rounded-xl">
            Pending: <?= count($approval_docs) ?>
          </div>
        </div>

        <?php if (count($approval_docs) === 0): ?>
          <div class="text-center py-14">
            <i class="fas fa-clipboard-check text-4xl text-gray-300"></i>
            <p class="text-gray-600 mt-3 font-semibold">Walang pending for approval.</p>
            <p class="text-gray-500 text-sm mt-1">You're all caught up ✅</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="w-full text-sm">
              <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                <tr>
                  <th class="p-3 text-left">Ref</th>
                  <th class="p-3 text-left">Title</th>
                  <th class="p-3 text-left">From Dept</th>
                  <th class="p-3 text-left">Last Updated</th>
                  <th class="p-3 text-left">Actions</th>
                </tr>
              </thead>
              <tbody id="approvalBody" class="divide-y">
                <?php foreach ($approval_docs as $row): ?>
                  <tr id="doc-row-<?= (int)$row['id'] ?>" class="hover:bg-gray-50">
                    <td class="p-3 font-extrabold text-gray-900" data-label="Ref"><?= htmlspecialchars($row['reference_no'] ?? '') ?></td>
                    <td class="p-3 text-gray-900" data-label="Title"><?= htmlspecialchars($row['title'] ?? '') ?></td>
                    <td class="p-3 text-gray-700" data-label="From Dept">
                      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gray-100 border border-gray-200 text-xs font-bold">
                        <i class="fas fa-building text-gray-500"></i>
                        <?= htmlspecialchars($row['origin_department'] ?? 'N/A') ?>
                      </span>
                    </td>
                    <td class="p-3 text-gray-600" data-label="Last Updated">
                      <?= !empty($row['last_updated']) ? date("M d, Y h:i A", strtotime($row['last_updated'])) : '-' ?>
                    </td>
                    <td class="p-3" data-label="Actions">
                      <div class="flex flex-wrap gap-2">
                        <a href="view-document.php?id=<?= (int)($row['id'] ?? 0) ?>&from=reports"
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs shadow-sm transition">
                          <i class="fas fa-eye"></i> View
                        </a>
                        <button onclick="confirmAction(<?= (int)$row['id'] ?>, 'Approved', '<?= htmlspecialchars($row['title'] ?? '', ENT_QUOTES) ?>')"
                          class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-green-600 hover:bg-green-700 text-white font-extrabold text-xs shadow-sm transition">
                          <i class="fas fa-check"></i> Approve
                        </button>
                        <button onclick="confirmAction(<?= (int)$row['id'] ?>, 'Rejected', '<?= htmlspecialchars($row['title'] ?? '', ENT_QUOTES) ?>')"
                          class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs shadow-sm transition">
                          <i class="fas fa-times"></i> Reject
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- TAB: COMPLETED -->
      <div id="completed-content" class="p-4 sm:p-6 hidden">
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="text-lg font-extrabold text-gray-900">Completed Documents</h2>
            <p class="text-sm text-gray-600">All approved documents in the system.</p>
          </div>
          <div class="text-sm font-bold text-gray-700 bg-green-50 border border-green-200 px-3 py-1 rounded-xl">
            Total: <?= count($completed_docs) ?>
          </div>
        </div>

        <?php if (count($completed_docs) === 0): ?>
          <div class="text-center py-14">
            <i class="fas fa-circle-check text-4xl text-gray-300"></i>
            <p class="text-gray-600 mt-3 font-semibold">Walang completed documents.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="w-full text-sm">
              <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                <tr>
                  <th class="p-3 text-left">Ref</th>
                  <th class="p-3 text-left">Title</th>
                  <th class="p-3 text-left">Submitted By</th>
                  <th class="p-3 text-left">Approved Date</th>
                  <th class="p-3 text-left">View</th>
                </tr>
              </thead>
              <tbody id="completedBody" class="divide-y">
                <?php foreach ($completed_docs as $row): ?>
                  <tr class="hover:bg-gray-50">
                    <td class="p-3 font-extrabold text-gray-900" data-label="Ref"><?= htmlspecialchars($row['reference_no'] ?? '') ?></td>
                    <td class="p-3 text-gray-900" data-label="Title"><?= htmlspecialchars($row['title'] ?? '') ?></td>
                    <td class="p-3 text-gray-700" data-label="Submitted By">
                      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gray-100 border border-gray-200 text-xs font-bold">
                        <i class="fas fa-user text-gray-500"></i>
                        <?= htmlspecialchars($row['full_name'] ?? $row['uploader'] ?? '-') ?>
                      </span>
                    </td>
                    <td class="p-3 text-gray-600" data-label="Approved Date">
                      <span class="inline-flex items-center gap-1 text-green-700 font-semibold">
                        <i class="fas fa-check-circle text-green-500"></i>
                        <?= !empty($row['approved_at']) ? date("M d, Y h:i A", strtotime($row['approved_at'])) : '-' ?>
                      </span>
                    </td>
                    <td class="p-3" data-label="View">
                      <a href="view-document.php?id=<?= (int)($row['id'] ?? 0) ?>&from=reports"
                         class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-green-600 hover:bg-green-700 text-white font-extrabold text-xs shadow-sm transition">
                        <i class="fas fa-eye"></i> View
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- TAB: DISAPPROVED -->
      <div id="disapproved-content" class="p-4 sm:p-6 hidden">
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="text-lg font-extrabold text-gray-900">Disapproved Documents</h2>
            <p class="text-sm text-gray-600">All rejected documents in the system.</p>
          </div>
          <div class="text-sm font-bold text-gray-700 bg-red-50 border border-red-200 px-3 py-1 rounded-xl">
            Total: <?= count($disapproved_docs) ?>
          </div>
        </div>

        <?php if (count($disapproved_docs) === 0): ?>
          <div class="text-center py-14">
            <i class="fas fa-circle-xmark text-4xl text-gray-300"></i>
            <p class="text-gray-600 mt-3 font-semibold">Walang disapproved documents.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="w-full text-sm">
              <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                <tr>
                  <th class="p-3 text-left">Ref</th>
                  <th class="p-3 text-left">Title</th>
                  <th class="p-3 text-left">Submitted By</th>
                  <th class="p-3 text-left">Rejected Date</th>
                  <th class="p-3 text-left">View</th>
                </tr>
              </thead>
              <tbody id="disapprovedBody" class="divide-y">
                <?php foreach ($disapproved_docs as $row): ?>
                  <tr class="hover:bg-gray-50">
                    <td class="p-3 font-extrabold text-gray-900" data-label="Ref"><?= htmlspecialchars($row['reference_no'] ?? '') ?></td>
                    <td class="p-3 text-gray-900" data-label="Title"><?= htmlspecialchars($row['title'] ?? '') ?></td>
                    <td class="p-3 text-gray-700" data-label="Submitted By">
                      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gray-100 border border-gray-200 text-xs font-bold">
                        <i class="fas fa-user text-gray-500"></i>
                        <?= htmlspecialchars($row['full_name'] ?? $row['uploader'] ?? '-') ?>
                      </span>
                    </td>
                    <td class="p-3 text-gray-600" data-label="Rejected Date">
                      <span class="inline-flex items-center gap-1 text-red-700 font-semibold">
                        <i class="fas fa-times-circle text-red-500"></i>
                        <?= !empty($row['rejected_at']) ? date("M d, Y h:i A", strtotime($row['rejected_at'])) : '-' ?>
                      </span>
                    </td>
                    <td class="p-3" data-label="View">
                      <a href="view-document.php?id=<?= (int)($row['id'] ?? 0) ?>&from=reports"
                         class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs shadow-sm transition">
                        <i class="fas fa-eye"></i> View
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="px-4 sm:px-6 py-4 bg-gray-50 border-t text-xs text-gray-500">
        Tip: Use search to filter by title, reference number, or status.
      </div>
    </div>
  </main>
</div>

<script>
const tabs = {
  mine:        { btn: document.getElementById('tab-mine'),        content: document.getElementById('mine-content') },
  approval:    { btn: document.getElementById('tab-approval'),    content: document.getElementById('approval-content') },
  completed:   { btn: document.getElementById('tab-completed'),   content: document.getElementById('completed-content') },
  disapproved: { btn: document.getElementById('tab-disapproved'), content: document.getElementById('disapproved-content') },
};

const bodyIds = {
  mine: 'mineBody', approval: 'approvalBody',
  completed: 'completedBody', disapproved: 'disapprovedBody',
};

let activeTab = 'mine';

function setTab(tab) {
  activeTab = tab;
  Object.keys(tabs).forEach(key => {
    const { btn, content } = tabs[key];
    if (key === tab) {
      content.classList.remove('hidden');
      btn.classList.add('bg-blue-600', 'text-white');
      btn.classList.remove('bg-gray-100', 'text-gray-700');
    } else {
      content.classList.add('hidden');
      btn.classList.remove('bg-blue-600', 'text-white');
      btn.classList.add('bg-gray-100', 'text-gray-700');
    }
  });
  runSearch();
}

Object.keys(tabs).forEach(key => {
  tabs[key].btn.addEventListener('click', () => setTab(key));
});

const searchInput = document.getElementById('searchInput');
const clearSearch = document.getElementById('clearSearch');

function filterRows(tbodyId, q) {
  const tbody = document.getElementById(tbodyId);
  if (!tbody) return;
  tbody.querySelectorAll('tr').forEach(r => {
    r.style.display = r.innerText.toLowerCase().includes(q) ? '' : 'none';
  });
}

function runSearch() {
  const q = (searchInput.value || '').trim().toLowerCase();
  filterRows(bodyIds[activeTab], q);
}

searchInput.addEventListener('input', runSearch);
clearSearch.addEventListener('click', () => { searchInput.value = ''; runSearch(); });

// ── CONFIRM ACTION (Approve/Reject) ──
function confirmAction(docId, action, title) {
  const isApprove = action === 'Approved';
  Swal.fire({
    icon: isApprove ? 'question' : 'warning',
    title: isApprove ? 'Approve Document?' : 'Reject Document?',
    html: `<div style="font-size:14px;color:#374151;">
             <b>${title}</b><br>
             <span style="color:#6b7280;">${isApprove ? 'This document will be marked as approved.' : 'This document will be marked as rejected.'}</span>
           </div>`,
    showCancelButton: true,
    confirmButtonText: isApprove ? '<i class="fas fa-check mr-1"></i> Yes, Approve' : '<i class="fas fa-times mr-1"></i> Yes, Reject',
    cancelButtonText: 'Cancel',
    confirmButtonColor: isApprove ? '#16a34a' : '#dc2626',
    cancelButtonColor: '#6b7280',
    allowOutsideClick: false,
  }).then(result => {
    if (result.isConfirmed) {
      // Show loading
      Swal.fire({
        title: isApprove ? 'Approving...' : 'Rejecting...',
        text: 'Please wait...',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => Swal.showLoading()
      });

      // Submit via AJAX
      const formData = new FormData();
      formData.append('document_id', docId);
      formData.append('status', action);
      formData.append('redirect_tab', 'approval');

      fetch('save-document-status.php', {
        method: 'POST',
        body: formData
      }).then(res => {
        // Show success popup
        Swal.fire({
          icon: isApprove ? 'success' : 'warning',
          title: isApprove ? 'Document Approved!' : 'Document Rejected!',
          html: `<div style="text-align:center;padding:8px 0;">
                   <div style="background:${isApprove ? '#f0fdf4' : '#fef2f2'};border:1px solid ${isApprove ? '#bbf7d0' : '#fecaca'};border-radius:12px;padding:12px 16px;">
                     <div style="font-size:14px;color:#374151;font-weight:700;">${title}</div>
                     <div style="font-size:12px;color:#6b7280;margin-top:4px;">
                       ${isApprove ? 'Successfully approved. The uploader has been notified.' : 'Successfully rejected. The uploader has been notified.'}
                     </div>
                   </div>
                 </div>`,
          confirmButtonText: 'OK',
          confirmButtonColor: isApprove ? '#16a34a' : '#dc2626',
          timer: 3000,
          timerProgressBar: true,
        }).then(() => {
          // Remove row from table without page reload
          const row = document.getElementById('doc-row-' + docId);
          if (row) {
            row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            row.style.opacity = '0';
            row.style.transform = 'translateX(-10px)';
            setTimeout(() => {
              row.remove();
              // Update pending count
              const pendingBadge = document.querySelector('#tab-approval ~ * .bg-yellow-50');
              const remainingRows = document.querySelectorAll('#approvalBody tr');
              if (pendingBadge) pendingBadge.textContent = `Pending: ${remainingRows.length}`;
            }, 300);
          }
        });
      }).catch(() => {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Something went wrong. Please try again.',
          confirmButtonColor: '#dc2626'
        });
      });
    }
  });
}

// ── AUTO SWITCH TAB FROM URL ──
const urlParams = new URLSearchParams(window.location.search);
const tabFromUrl = urlParams.get('tab') || 'mine';
setTab(tabs[tabFromUrl] ? tabFromUrl : 'mine');
</script>
</body>
</html>