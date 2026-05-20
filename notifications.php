<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)($_SESSION['user_id'] ?? 0);

// AJAX: Mark ALL as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_mark_all_read'])) {
    header('Content-Type: application/json; charset=utf-8');
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user_id]);
    echo json_encode(['success' => true]);
    exit;
}

// AJAX: Get unread count
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_unread_count'])) {
    header('Content-Type: application/json; charset=utf-8');
    $count_stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $count_stmt->execute([$user_id]);
    $unread = (int)$count_stmt->fetchColumn();
    echo json_encode(['success' => true, 'unread' => $unread]);
    exit;
}

// AJAX: Mark single as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_mark_read'])) {
    header('Content-Type: application/json; charset=utf-8');
    $notif_id = intval($_POST['notif_id'] ?? 0);
    if ($notif_id <= 0) { echo json_encode(['success' => false]); exit; }
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$notif_id, $user_id]);
    echo json_encode(['success' => $stmt->rowCount() > 0]);
    exit;
}

// Fetch notifications
$notif_stmt = $conn->prepare("
    SELECT id, user_id, document_id, message, is_read, created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$notif_stmt->execute([$user_id]);
$notifications = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);

$count_stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$count_stmt->execute([$user_id]);
$unread_count = (int)$count_stmt->fetchColumn();

$total_count = count($notifications);
$read_count = $total_count - $unread_count;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">

<div class="flex min-h-screen">
    <?php include 'sidebar.php'; ?>

    <main class="flex-1 ml-64 p-8">

        <!-- Header -->
        <div class="flex justify-between items-start mb-8">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-700 to-blue-500 text-white flex items-center justify-center shadow-lg relative">
                    <i class="fas fa-bell text-xl"></i>
                    <?php if ($unread_count > 0): ?>
                        <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-[10px] font-extrabold rounded-full flex items-center justify-center">
                            <?= $unread_count > 9 ? '9+' : $unread_count ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div>
                    <h1 class="text-3xl font-extrabold text-gray-900 leading-tight">
                        Notifications
                    </h1>
                    <p class="text-gray-500 text-sm mt-1">
                        Click a notification to view the document.
                    </p>
                </div>
            </div>

            <?php if ($unread_count > 0): ?>
                <button onclick="markAllRead()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-2xl transition shadow-sm">
                    <i class="fas fa-check-double"></i> Mark All as Read
                </button>
            <?php endif; ?>
        </div>

        <!-- Quick Stats -->
        <div class="grid grid-cols-3 gap-4 mb-8">
            <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-bell text-lg"></i>
                </div>
                <div>
                    <div class="text-2xl font-extrabold text-gray-900"><?= $total_count ?></div>
                    <div class="text-xs text-gray-500 font-semibold">Total</div>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-circle-dot text-lg"></i>
                </div>
                <div>
                    <div class="text-2xl font-extrabold text-gray-900"><?= $unread_count ?></div>
                    <div class="text-xs text-gray-500 font-semibold">Unread</div>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-green-100 text-green-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check-circle text-lg"></i>
                </div>
                <div>
                    <div class="text-2xl font-extrabold text-gray-900"><?= $read_count ?></div>
                    <div class="text-xs text-gray-500 font-semibold">Read</div>
                </div>
            </div>
        </div>

        <!-- Notifications List -->
        <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden">

            <!-- Table Header -->
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                <h2 class="font-extrabold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-list text-blue-500"></i> All Notifications
                </h2>
                <span class="text-xs font-bold text-gray-500 bg-gray-200 px-3 py-1 rounded-full">
                    <?= $total_count ?> total
                </span>
            </div>

            <?php if (count($notifications) === 0): ?>
                <div class="text-center py-16">
                    <i class="fas fa-bell-slash text-5xl text-gray-300 mb-4 block"></i>
                    <p class="text-gray-500 font-semibold text-lg">No notifications yet.</p>
                    <p class="text-gray-400 text-sm mt-1">You're all caught up! ✅</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-gray-50" id="notifList">
                    <?php foreach ($notifications as $notif): ?>
                        <?php
                        $id = (int)$notif['id'];
                        $docId = isset($notif['document_id']) ? (int)$notif['document_id'] : 0;
                        $msg = (string)($notif['message'] ?? '');
                        $is_read = (int)($notif['is_read'] ?? 0) === 1;
                        $timeText = date("M d, Y h:i A", strtotime($notif['created_at']));

                        // Detect type from message
                        $isApproved  = str_contains(strtolower($msg), 'approved');
                        $isRejected  = str_contains(strtolower($msg), 'rejected');
                        $isReleased  = str_contains(strtolower($msg), 'released');

                        $iconClass = match(true) {
                            $isApproved => 'bg-green-100 text-green-600',
                            $isRejected => 'bg-red-100 text-red-600',
                            $isReleased => 'bg-blue-100 text-blue-600',
                            default     => 'bg-gray-100 text-gray-500'
                        };
                        $icon = match(true) {
                            $isApproved => 'fa-check-circle',
                            $isRejected => 'fa-times-circle',
                            $isReleased => 'fa-paper-plane',
                            default     => 'fa-bell'
                        };
                        ?>
                        <div
                            id="notif-<?= $id ?>"
                            data-message="<?= htmlspecialchars($msg, ENT_QUOTES) ?>"
                            data-time="<?= htmlspecialchars($timeText, ENT_QUOTES) ?>"
                            class="flex items-start gap-4 px-6 py-5 hover:bg-gray-50 transition cursor-pointer
                                   <?= !$is_read ? 'bg-blue-50/60' : '' ?>"
                            onclick="openNotif(<?= $id ?>, <?= $docId ?>)">

                            <!-- Icon -->
                            <div class="w-10 h-10 rounded-full <?= $iconClass ?> flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas <?= $icon ?> text-sm"></i>
                            </div>

                            <!-- Content -->
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-gray-800 <?= !$is_read ? 'font-bold' : 'font-medium' ?> leading-snug">
                                    <?= htmlspecialchars($msg) ?>
                                </p>
                                <div class="flex items-center gap-3 mt-1.5">
                                    <span class="text-xs text-gray-400">
                                        <i class="fas fa-clock mr-1"></i><?= $timeText ?>
                                    </span>
                                    <?php if ($docId > 0): ?>
                                        <span class="text-xs text-blue-500 font-semibold">
                                            <i class="fas fa-link mr-1"></i>Document #<?= $docId ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Right side -->
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <?php if (!$is_read): ?>
                                    <span class="notif-new w-2 h-2 bg-blue-500 rounded-full"></span>
                                    <span class="text-[10px] font-extrabold px-2 py-1 rounded-full bg-blue-600 text-white">NEW</span>
                                <?php else: ?>
                                    <span class="text-xs text-gray-300 font-semibold">Read</span>
                                <?php endif; ?>
                                <button
                                    onclick="event.stopPropagation(); viewNotif(<?= $id ?>, <?= $docId ?>)"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold text-xs transition">
                                    <i class="fas fa-eye text-[10px]"></i> View
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal -->
<div id="notifModal" class="fixed inset-0 hidden items-center justify-center bg-black/50 z-50 p-4">
  <div class="w-full max-w-lg bg-white rounded-2xl shadow-2xl overflow-hidden">
    <div class="px-6 py-4 border-b bg-gray-50 flex items-center justify-between">
      <h3 class="font-extrabold text-gray-900 flex items-center gap-2">
        <i class="fas fa-bell text-blue-500"></i> Notification Details
      </h3>
      <button onclick="closeNotifModal()" class="w-9 h-9 rounded-xl hover:bg-gray-200 text-gray-600 transition">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="p-6">
      <div class="text-xs text-gray-400 mb-3 flex items-center gap-1">
        <i class="fas fa-clock"></i>
        <span id="notifTime"></span>
      </div>
      <div class="text-gray-800 leading-relaxed whitespace-pre-line bg-gray-50 rounded-xl p-4 border border-gray-100" id="notifMessage"></div>
      <div class="mt-5 flex justify-end gap-3">
        <button onclick="closeNotifModal()"
                class="px-4 py-2.5 rounded-xl bg-gray-200 hover:bg-gray-300 font-bold text-gray-800 text-sm transition">
          Close
        </button>
        <button id="markReadBtn"
                class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 font-bold text-white text-sm transition">
          <i class="fas fa-check mr-1"></i> Mark as Read
        </button>
      </div>
    </div>
  </div>
</div>

<script>
function openNotif(notifId, docId) {
  const card = document.getElementById('notif-' + notifId);
  if (!card) return;

  markAsRead(notifId, () => {
    card.style.transition = "opacity 200ms ease, transform 200ms ease";
    card.style.opacity = "0";
    card.style.transform = "translateY(-4px)";
    setTimeout(() => card.remove(), 220);

    if (docId && docId > 0) {
      window.location.href = `view-document.php?id=${docId}&from=dashboard`;
      return;
    }

    document.getElementById('notifMessage').textContent = card.dataset.message || '';
    document.getElementById('notifTime').textContent = card.dataset.time || '';
    const modal = document.getElementById('notifModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.getElementById('markReadBtn').onclick = () => markAsRead(notifId);
  });
}

function viewNotif(notifId, docId) {
  const card = document.getElementById('notif-' + notifId);
  if (!card) return;

  if (docId && docId > 0) {
    window.location.href = `view-document.php?id=${docId}&from=dashboard`;
    return;
  }

  document.getElementById('notifMessage').textContent = card.dataset.message || '';
  document.getElementById('notifTime').textContent = card.dataset.time || '';
  const modal = document.getElementById('notifModal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  document.getElementById('markReadBtn').onclick = () => markAsRead(notifId);
}

function markAsRead(notifId, cb) {
  fetch('notifications.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `ajax_mark_read=1&notif_id=${notifId}`
  })
  .then(res => res.json())
  .then(data => {
    if (!data || !data.success) return;
    const badge = document.getElementById('notifBadge');
    if (badge) {
      let count = parseInt(badge.innerText || '0', 10) - 1;
      if (count <= 0) badge.remove();
      else badge.innerText = count;
    }
    if (typeof cb === "function") cb();
  })
  .catch(() => {});
}

function markAllRead() {
  fetch('notifications.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'ajax_mark_all_read=1'
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) window.location.reload();
  })
  .catch(() => {});
}

function closeNotifModal() {
  const modal = document.getElementById('notifModal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

document.addEventListener('click', function(e) {
  const modal = document.getElementById('notifModal');
  if (!modal.classList.contains('flex')) return;
  if (e.target === modal) closeNotifModal();
});

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeNotifModal();
});
</script>
</body>
</html>