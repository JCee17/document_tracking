<?php
session_start();
require_once 'db.php';
require_once __DIR__ . '/lib/blockchain.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$department_id = $_SESSION['department_id'] ?? null;
$department_name = $_SESSION['department_name'] ?? null;
if (empty($department_id) || empty($department_name)) {
    $stmt = $conn->prepare("
        SELECT u.department_id, d.name AS department_name
        FROM users u
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE u.id = ?
        LIMIT 1
    ");
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
    if ($result && !empty($result['department_id'])) {
        $department_id = $result['department_id'];
        $department_name = $result['department_name'] ?? 'Unknown';
        $_SESSION['department_id'] = $department_id;
        $_SESSION['department_name'] = $department_name;
    } else {
        $department_id = 0;
        $department_name = 'Unassigned';
        $_SESSION['department_id'] = $department_id;
        $_SESSION['department_name'] = $department_name;
    }
}

if (isset($_GET['success']) && $_GET['success'] == '1') {
    $_SESSION['flash_success'] = "✅ Document submitted successfully!";
}

$show_popup = false;
if (isset($_SESSION['show_success_popup']) && $_SESSION['show_success_popup']) {
    $show_popup = true;
    unset($_SESSION['show_success_popup']);
}

// Mark all as read
if (isset($_GET['mark_read'])) {
    $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user_id]);
    header("Location: admin_dashboard.php");
    exit;
}

// Notifications
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$count_stmt->execute([$user_id]);
$unread_notifications = (int)$count_stmt->fetchColumn();

$notif_stmt = $conn->prepare("
    SELECT id, message, is_read, created_at, document_id
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 10
");
$notif_stmt->execute([$user_id]);
$pending_notifications = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats — ALL documents in system (admin sees all)
$stat_total = $conn->prepare("SELECT COUNT(*) FROM documents");
$stat_total->execute();
$total_docs = (int)$stat_total->fetchColumn();

$stat_approved = $conn->prepare("SELECT COUNT(*) FROM documents WHERE LOWER(status) = 'approved'");
$stat_approved->execute();
$approved_docs = (int)$stat_approved->fetchColumn();

$stat_pending = $conn->prepare("SELECT COUNT(*) FROM documents WHERE LOWER(status) LIKE '%pending%' OR LOWER(status) = 'for review'");
$stat_pending->execute();
$pending_docs = (int)$stat_pending->fetchColumn();

$stat_rejected = $conn->prepare("SELECT COUNT(*) FROM documents WHERE LOWER(status) = 'rejected'");
$stat_rejected->execute();
$rejected_docs = (int)$stat_rejected->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Document Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar-transition { transition: all .25s ease; }
        .card-hover { transition: transform .2s ease, box-shadow .2s ease; }
        .card-hover:hover { transform: translateY(-2px); box-shadow: 0 16px 30px -18px rgba(0,0,0,.25); }
        .focus-ring:focus { outline: none; box-shadow: 0 0 0 3px rgba(37,99,235,.25); border-color: rgb(59 130 246); }
        @media (max-width: 768px) {
            .table-responsive { display:block; width:100%; overflow-x:auto; }
            #documentsTable { display:block; width:100%; }
            #documentsTable thead { display:none; }
            #documentsTable tbody tr {
                display:block; border:1px solid #e2e8f0; border-radius:16px;
                margin-bottom:1rem; padding:1rem; background:white;
                box-shadow: 0 10px 25px -20px rgba(0,0,0,.25);
            }
            #documentsTable tbody td { display:block; text-align:left; padding:.55rem 0; border:none; }
            #documentsTable tbody td:before {
                content: attr(data-label) ": ";
                font-weight: 700; color: #374151;
                display: inline-block; min-width: 130px;
            }
        }
    </style>
</head>
<body class="bg-gray-50 font-sans">
<?php include 'flash-message.php'; ?>

<div class="flex min-h-screen">
    <?php include 'sidebar.php'; ?>

    <main class="flex-1 ml-64 p-6">

        <div class="mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

                <!-- Left: Title -->
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-700 to-blue-500 text-white flex items-center justify-center shadow-lg">
                        <i class="fas fa-shield-halved"></i>
                    </div>
                    <div>
                        <h1 class="text-3xl font-extrabold text-gray-900 leading-tight">
                            PNP Region 4A <span class="text-blue-700">Document Dashboard</span>
                        </h1>
                        <p class="text-gray-600 mt-1">Welcome back. Track and manage your documents efficiently.</p>
                        <div class="mt-3 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold border border-blue-100">
                            <span class="w-2 h-2 rounded-full bg-green-500"></span>
                            Secure Portal • Authorized Access Only
                        </div>
                    </div>
                </div>

                <!-- Right: Actions + Notifications -->
                <div class="flex items-center gap-3 justify-end">
                    <a href="submit.php"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-white font-semibold
                              bg-gradient-to-r from-blue-700 to-blue-600 hover:from-blue-800 hover:to-blue-700
                              shadow-lg hover:shadow-xl transition">
                        <i class="fas fa-plus"></i> Submit Document
                    </a>

                    <!-- NOTIFICATION BELL -->
                    <div class="relative" id="notifWrap">
                        <button onclick="toggleNotif()"
                                class="relative w-11 h-11 rounded-2xl bg-white border border-gray-200 shadow-sm flex items-center justify-center text-gray-600 hover:bg-gray-50 transition">
                            <i class="fas fa-bell text-lg"></i>
                            <?php if ($unread_notifications > 0): ?>
                                <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-[10px] font-extrabold rounded-full flex items-center justify-center">
                                    <?= $unread_notifications > 9 ? '9+' : $unread_notifications ?>
                                </span>
                            <?php endif; ?>
                        </button>

                        <!-- Notification Panel -->
                        <div id="notifPanel" class="hidden absolute right-0 top-14 w-96 max-w-[92vw] bg-white border border-gray-200 rounded-2xl shadow-2xl z-50 overflow-hidden">
                            <div class="flex items-center justify-between px-5 py-4 border-b bg-gray-50">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-bell text-blue-600"></i>
                                    <span class="font-extrabold text-gray-800">Notifications</span>
                                    <?php if ($unread_notifications > 0): ?>
                                        <span class="bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                                            <?= $unread_notifications ?> new
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($unread_notifications > 0): ?>
                                    <a href="admin_dashboard.php?mark_read=1" class="text-xs text-blue-600 hover:underline font-semibold">
                                        Mark all as read
                                    </a>
                                <?php endif; ?>
                            </div>

                            <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                                <?php if (count($pending_notifications) === 0): ?>
                                    <div class="text-center py-10">
                                        <i class="fas fa-bell-slash text-3xl text-gray-300"></i>
                                        <p class="text-gray-500 text-sm mt-2">No notifications yet.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($pending_notifications as $notif): ?>
                                        <?php
                                        $isUnread = !(bool)$notif['is_read'];
                                        $docId = (int)($notif['document_id'] ?? 0);
                                        $link = $docId > 0 ? "view-document.php?id=$docId&from=admin_dashboard" : "notifications.php";
                                        $isApproved = str_contains($notif['message'], 'approved');
                                        ?>
                                        <a href="<?= htmlspecialchars($link) ?>"
                                           class="flex items-start gap-3 px-5 py-4 <?= $isUnread ? 'bg-blue-50' : 'bg-white' ?> hover:bg-gray-50 transition">
                                            <div class="mt-0.5 w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0
                                                <?= $isApproved ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600' ?>">
                                                <i class="fas <?= $isApproved ? 'fa-check' : 'fa-times' ?> text-xs"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm text-gray-800 <?= $isUnread ? 'font-semibold' : '' ?>">
                                                    <?= htmlspecialchars($notif['message']) ?>
                                                </p>
                                                <p class="text-xs text-gray-400 mt-1">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    <?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?>
                                                </p>
                                            </div>
                                            <?php if ($isUnread): ?>
                                                <div class="w-2 h-2 bg-blue-500 rounded-full mt-2 flex-shrink-0"></div>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <div class="px-5 py-3 border-t bg-gray-50 text-center">
                                <a href="notifications.php" class="text-sm text-blue-600 hover:underline font-semibold">
                                    View all notifications
                                </a>
                            </div>
                        </div>
                    </div>
                    <!-- END NOTIFICATION BELL -->
                </div>
            </div>
        </div>

        <!-- Quick Stats — Admin sees ALL documents -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-2xl shadow-lg p-6 flex items-center gap-4 hover:shadow-xl transition-all duration-300 transform hover:scale-105">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white p-4 rounded-full shadow-lg">
                    <i class="fas fa-file-alt text-xl"></i>
                </div>
                <div>
                    <h3 class="text-blue-800 text-sm font-semibold">Total Documents</h3>
                    <p class="text-2xl font-bold text-blue-900"><?= $total_docs ?></p>
                </div>
            </div>

            <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-2xl shadow-lg p-6 flex items-center gap-4 hover:shadow-xl transition-all duration-300 transform hover:scale-105">
                <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-4 rounded-full shadow-lg">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <div>
                    <h3 class="text-green-800 text-sm font-semibold">Approved</h3>
                    <p class="text-2xl font-bold text-green-900"><?= $approved_docs ?></p>
                </div>
            </div>

            <div class="bg-gradient-to-br from-yellow-50 to-yellow-100 rounded-2xl shadow-lg p-6 flex items-center gap-4 hover:shadow-xl transition-all duration-300 transform hover:scale-105">
                <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 text-white p-4 rounded-full shadow-lg">
                    <i class="fas fa-hourglass-half text-xl"></i>
                </div>
                <div>
                    <h3 class="text-yellow-800 text-sm font-semibold">Pending</h3>
                    <p class="text-2xl font-bold text-yellow-900"><?= $pending_docs ?></p>
                </div>
            </div>

            <div class="bg-gradient-to-br from-red-50 to-red-100 rounded-2xl shadow-lg p-6 flex items-center gap-4 hover:shadow-xl transition-all duration-300 transform hover:scale-105">
                <div class="bg-gradient-to-br from-red-500 to-red-600 text-white p-4 rounded-full shadow-lg">
                    <i class="fas fa-times-circle text-xl"></i>
                </div>
                <div>
                    <h3 class="text-red-800 text-sm font-semibold">Rejected</h3>
                    <p class="text-2xl font-bold text-red-900"><?= $rejected_docs ?></p>
                </div>
            </div>
        </div>

        <!-- Documents Table -->
        <div class="p-6 border-b flex justify-between items-center bg-white rounded-t-2xl shadow">
            <h2 class="text-xl font-semibold text-gray-800">Your Submitted Documents</h2>
            <div class="flex items-center gap-3">
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="searchInput" placeholder="Search title, ref, status..."
                           class="focus-ring pl-10 pr-4 py-2.5 w-64 max-w-[70vw] border border-gray-200 rounded-2xl bg-white shadow-sm">
                </div>
                <button id="searchBtn" class="px-4 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-semibold shadow-sm transition">
                    Search
                </button>
            </div>
        </div>

        <div class="overflow-x-auto table-responsive bg-white rounded-b-2xl shadow">
            <table class="min-w-full text-left" id="documentsTable">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100 text-gray-700 text-sm uppercase">
                    <tr>
                        <th class="px-6 py-4">Title</th>
                        <th class="px-6 py-4">Reference No.</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Action Date</th>
                        <th class="px-6 py-4">Last Updated</th>
                        <th class="px-6 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="text-gray-700">
                    <?php
                    $uploaded = $conn->prepare("
                        SELECT d.id, d.title, d.reference_no, d.status,
                               d.updated_at, d.approved_at, d.rejected_at,
                               df.filename
                        FROM documents d
                        LEFT JOIN document_files df ON d.id = df.document_id
                        WHERE d.submitted_by = ?
                        ORDER BY d.updated_at DESC
                        LIMIT 10
                    ");
                    $uploaded->bindValue(1, $user_id, PDO::PARAM_INT);
                    $uploaded->execute();
                    $uploaded_result = $uploaded->fetchAll(PDO::FETCH_ASSOC);

                    if ($uploaded_result && count($uploaded_result) > 0):
                        foreach ($uploaded_result as $row):
                            $title   = htmlspecialchars($row['title']);
                            $ref     = htmlspecialchars($row['reference_no']);
                            $status  = htmlspecialchars($row['status']);
                            $updated = date("M d, Y", strtotime($row['updated_at']));
                            $file    = "uploads/" . htmlspecialchars($row['filename'] ?? '');

                            if (strtolower($status) === 'approved') {
                                $action_date = !empty($row['approved_at'])
                                    ? date("M d, Y", strtotime($row['approved_at']))
                                    : $updated;
                            } elseif (strtolower($status) === 'rejected') {
                                $action_date = !empty($row['rejected_at'])
                                    ? date("M d, Y", strtotime($row['rejected_at']))
                                    : $updated;
                            } else {
                                $action_date = '-';
                            }

                            $statusClass = match(strtolower($status)) {
                                'approved'                    => 'bg-green-100 text-green-600',
                                'released'                    => 'bg-blue-100 text-blue-600',
                                'rejected'                    => 'bg-red-100 text-red-600',
                                'for review'                  => 'bg-purple-100 text-purple-600',
                                'pending admin approval'      => 'bg-blue-100 text-blue-600',
                                'pending department approval' => 'bg-yellow-100 text-yellow-600',
                                default                       => 'bg-gray-100 text-gray-600'
                            };
                    ?>
                    <tr class="border-t hover:bg-gray-50 transition-colors duration-200">
                        <td class="px-6 py-4 font-medium" data-label="Title"><?= $title ?></td>
                        <td class="px-6 py-4" data-label="Reference No."><?= $ref ?></td>
                        <td class="px-6 py-4" data-label="Status">
                            <span class="px-3 py-1 <?= $statusClass ?> text-sm rounded-full font-medium"><?= $status ?></span>
                        </td>
                        <td class="px-6 py-4" data-label="Action Date"><?= $action_date ?></td>
                        <td class="px-6 py-4" data-label="Last Updated"><?= $updated ?></td>
                        <td class="px-6 py-4" data-label="Actions">
                            <div class="flex items-center gap-2">
                                <a href="view-document.php?id=<?= intval($row['id']) ?>&from=admin_dashboard"
                                   class="text-blue-600 hover:text-blue-800 p-2 rounded-lg hover:bg-blue-50 transition-colors" title="View Document">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if (!empty($row['filename'])): ?>
                                    <a href="<?= $file ?>" download
                                       class="text-gray-600 hover:text-gray-800 p-2 rounded-lg hover:bg-gray-50 transition-colors" title="Download File">
                                        <i class="fas fa-download"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-8 px-4 text-gray-500">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-folder-open text-4xl text-gray-300 mb-4"></i>
                                <p class="text-lg font-medium mb-2">No recent documents</p>
                                <p class="text-sm">Recent activity will appear here.</p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; $uploaded = null; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Success Popup -->
<?php if ($show_popup): ?>
<div id="successModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl p-8 max-w-md mx-4 text-center shadow-2xl">
        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-check text-3xl text-green-600"></i>
        </div>
        <h3 class="text-2xl font-bold text-gray-800 mb-2">Success!</h3>
        <p class="text-gray-600">Your document has been submitted successfully.</p>
        <button onclick="closeModal()" class="mt-6 bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-semibold transition-colors">
            Continue
        </button>
    </div>
</div>
<?php endif; ?>

<script>
function toggleNotif() {
    const panel = document.getElementById('notifPanel');
    panel.classList.toggle('hidden');
}

document.addEventListener('click', function(e) {
    const wrap = document.getElementById('notifWrap');
    if (wrap && !wrap.contains(e.target)) {
        document.getElementById('notifPanel').classList.add('hidden');
    }
});

function closeModal() {
    const modal = document.getElementById('successModal');
    if (modal) {
        modal.classList.add('opacity-0');
        setTimeout(() => modal.remove(), 300);
    }
}

<?php if ($show_popup): ?>
setTimeout(closeModal, 5000);
<?php endif; ?>

document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeModal(); });
document.addEventListener('click', function(e) {
    const modal = document.getElementById('successModal');
    if (modal && e.target === modal) closeModal();
});

document.getElementById('searchBtn')?.addEventListener('click', function() {
    const q = (document.getElementById('searchInput')?.value || '').toLowerCase();
    document.querySelectorAll('#documentsTable tbody tr').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') document.getElementById('searchBtn')?.click();
});
</script>
</body>
</html>