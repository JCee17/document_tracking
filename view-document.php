<?php
session_start();
require_once 'db.php';
require_once __DIR__ . '/lib/blockchain.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    $_SESSION['flash_error'] = "Invalid document ID.";
    header("Location: dashboard.php");
    exit;
}

$doc_id = (int)$_GET['id'];

// SMART BACK BUTTON LOGIC
$from = $_GET['from'] ?? '';
$is_admin = isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin';
$back_links = [
    'reports'         => ['url' => 'reports.php',         'label' => 'Back to Reports'],
    'dashboard'       => ['url' => 'dashboard.php',       'label' => 'Back to Dashboard'],
    'admin_dashboard' => ['url' => 'admin_dashboard.php', 'label' => 'Back to Dashboard'],
    'track'           => ['url' => 'track.php',           'label' => 'Back to Track'],
];
if (isset($back_links[$from])) {
    $back = $back_links[$from];
} else {
    $back = $is_admin
        ? ['url' => 'admin_dashboard.php', 'label' => 'Back to Dashboard']
        : ['url' => 'dashboard.php',       'label' => 'Back to Dashboard'];
}

// INITIALIZE ALL VARIABLES
$is_tampered = false;
$document_metadata_mismatch = false;
$tamper_reasons = [];
$blockchain_status = 'not_found';
$hash_verification = null;
$selected_file = '';
$document_transactions = [];
$blockchain_trail = [];

$user_id         = (int)($_SESSION['user_id'] ?? 0);
$user_role       = $_SESSION['role'] ?? 'user';
$user_department = $_SESSION['department'] ?? '';

// 1. Get current document info from DB
$stmt = $conn->prepare("SELECT id, title, reference_no, status, department, submitted_by, created_at, updated_at, file_path, ledger_hash FROM documents WHERE id = ?");
$stmt->execute([$doc_id]);
$doc = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doc) {
    $_SESSION['flash_error'] = "Document not found.";
    header("Location: dashboard.php");
    exit;
}

// 2. Get files
$files = [];
if (!empty($doc['file_path'])) {
    $files[] = $doc['file_path'];
}

$files_stmt = $conn->prepare("SELECT filename FROM document_files WHERE document_id = ?");
$files_stmt->execute([$doc_id]);
$extra_files = $files_stmt->fetchAll(PDO::FETCH_COLUMN);
if (!empty($extra_files)) {
    $files = array_unique(array_merge($files, $extra_files));
}

if (!empty($files)) {
    $selected_file = (isset($_GET['file']) && in_array($_GET['file'], $files)) ? $_GET['file'] : $files[0];
}

if (empty($files)) {
    $_SESSION['flash_error'] = "No files found for this document.";
    header("Location: dashboard.php");
    exit;
}

// 3. TAMPER DETECTION LOGIC
$ledger_stmt = $conn->prepare("
    SELECT * FROM blockchain_ledger 
    WHERE document_id = ? 
    AND status = 'Approved'
    ORDER BY id DESC 
    LIMIT 1
");
$ledger_stmt->execute([$doc_id]);
$ledger_record = $ledger_stmt->fetch(PDO::FETCH_ASSOC);

if ($ledger_record) {
    $blockchain_status = 'verified';

    if (isset($ledger_record['title']) && $doc['title'] !== $ledger_record['title']) {
        $is_tampered = true;
        $document_metadata_mismatch = true;
        $tamper_reasons[] = "Title mismatch (Original: " . $ledger_record['title'] . ")";
    }

    if (isset($ledger_record['reference_no']) && $doc['reference_no'] !== $ledger_record['reference_no']) {
        $is_tampered = true;
        $document_metadata_mismatch = true;
        $tamper_reasons[] = "Reference No mismatch";
    }

    if (isset($ledger_record['department']) && $doc['department'] !== $ledger_record['department']) {
        $is_tampered = true;
        $document_metadata_mismatch = true;
        $tamper_reasons[] = "Department mismatch (Original: " . $ledger_record['department'] . ")";
    }

    $stored_prev      = $ledger_record['previous_hash'] ?? str_repeat('0', 64);
    $stored_timestamp = $ledger_record['created_at'] ?? '';

    $recomputed_current_hash = hash('sha256',
        ($ledger_record['title']       ?? '') .
        ($ledger_record['department']  ?? '') .
        ($ledger_record['description'] ?? '') .
        ($ledger_record['priority']    ?? '') .
        $stored_timestamp .
        $stored_prev
    );

    $recomputed_hash_ref = hash('sha256',
        ($ledger_record['reference_no'] ?? '') .
        $recomputed_current_hash .
        $stored_prev
    );

    if (($ledger_record['current_hash'] ?? '') !== $recomputed_current_hash) {
        $is_tampered = true;
        $tamper_reasons[] = "Blockchain hash mismatch — document data was altered after approval.";
    }

    if (($ledger_record['hash_ref'] ?? '') !== $recomputed_hash_ref) {
        $is_tampered = true;
        $tamper_reasons[] = "Hash reference broken — chain integrity violated.";
    }

    $actual_file_path = "uploads/" . $doc['file_path'];
    if (file_exists($actual_file_path) && !empty($ledger_record['ledger_hash'])) {
        $current_file_hash = hash_file('sha256', $actual_file_path);
        if ($current_file_hash !== $ledger_record['ledger_hash']) {
            $is_tampered = true;
            $tamper_reasons[] = "File content tampered (Hash mismatch).";
        }
    }

} else {
    $blockchain_status = 'not_found';
}

// File serving logic
if (isset($_GET['serve']) && $_GET['serve'] === '1') {
    $serve_file = basename($_GET['file'] ?? '');
    if (!empty($serve_file) && in_array($serve_file, $files)) {
        $path = __DIR__ . "/uploads/" . $serve_file;
        if (file_exists($path)) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $mime_map = [
                'pdf'  => 'application/pdf',
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'gif'  => 'image/gif',
                'txt'  => 'text/plain',
            ];
            $mime = $mime_map[$ext] ?? mime_content_type($path);
            header('Content-Type: ' . $mime);
            header('Content-Disposition: inline; filename="' . $serve_file . '"');
            header('Content-Length: ' . filesize($path));
            header('X-Frame-Options: SAMEORIGIN');
            ob_clean();
            flush();
            readfile($path);
            exit;
        }
    }
    http_response_code(404);
    exit('File not found.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>View Document</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .focus-ring:focus { outline: none; box-shadow: 0 0 0 3px rgba(37,99,235,.25); border-color: rgb(59 130 246); }
    </style>
</head>

<body class="bg-gray-50 p-4 md:p-6 font-sans">
<?php include 'flash-message.php'; ?>

<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-3xl shadow-lg border border-gray-100 overflow-hidden">

        <!-- Header Card -->
        <div class="p-6 md:p-7 border-b bg-gradient-to-br from-blue-700 to-blue-500 text-white">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-white/15 flex items-center justify-center">
                        <i class="fas fa-file-lines text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl md:text-3xl font-extrabold leading-tight">Document Details</h1>
                        <p class="text-white/80 text-sm mt-1">PNP Region 4A • Document Tracking System</p>
                    </div>
                </div>
                <!-- SMART BACK BUTTON -->
                <div class="flex items-center gap-2">
                    <a href="<?= htmlspecialchars($back['url']) ?>"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white/15 hover:bg-white/25 text-sm font-bold transition">
                        <i class="fas fa-arrow-left"></i>
                        <?= htmlspecialchars($back['label']) ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Info -->
        <div class="p-6 md:p-7 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-2xl border border-gray-100 bg-gray-50 p-4">
                <div class="text-xs font-bold text-gray-500 uppercase">Status</div>
                <div class="mt-1 text-lg font-extrabold text-gray-900">
                    <?= htmlspecialchars($doc['status']) ?>
                </div>
                <?php if ($doc['status'] === 'Released'): ?>
                    <div class="mt-2 text-sm text-blue-700 font-bold">
                        <i class="fas fa-paper-plane mr-1"></i> This document has been released.
                    </div>
                <?php endif; ?>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-gray-50 p-4">
                <div class="text-xs font-bold text-gray-500 uppercase">Department</div>
                <div class="mt-1 text-lg font-extrabold text-gray-900">
                    <?= htmlspecialchars($doc['department']) ?>
                </div>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-gray-50 p-4">
                <div class="text-xs font-bold text-gray-500 uppercase">Uploaded On</div>
                <div class="mt-1 text-lg font-extrabold text-gray-900">
                    <?= date("M d, Y h:i A", strtotime($doc['created_at'])) ?>
                </div>
                <div class="mt-1 text-xs text-gray-500">
                    Last update: <?= !empty($doc['updated_at']) ? date("M d, Y h:i A", strtotime($doc['updated_at'])) : '-' ?>
                </div>
            </div>
        </div>

        <!-- Blockchain Verification -->
<div class="p-6 md:p-7 border-t bg-gradient-to-r from-green-50 to-blue-50">

            <?php
            $stmt_history = $conn->prepare("SELECT * FROM document_history WHERE document_id = ? ORDER BY created_at DESC");
            $stmt_history->execute([$doc_id]);
            $histories = $stmt_history->fetchAll(PDO::FETCH_ASSOC);
            ?>

            <div class="mt-6 bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex items-center">
                    <i class="fas fa-history text-gray-400 mr-2"></i>
                    <h3 class="font-bold text-gray-700">Document Audit Trail</h3>
                </div>
                <div class="p-6">
                    <div class="relative">
                        <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-100"></div>
                        <?php if (empty($histories)): ?>
                            <p class="text-sm text-gray-500 ml-10">No history recorded yet.</p>
                        <?php else: ?>
                            <?php foreach ($histories as $log): ?>
                                <div class="relative ml-10 mb-6">
                                    <div class="absolute -left-[30px] mt-1.5 w-3 h-3 rounded-full bg-blue-500 border-2 border-white"></div>
                                    <div class="flex flex-col md:flex-row md:justify-between">
                                        <div>
                                            <p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($log['action']) ?></p>
                                            <p class="text-xs text-gray-500 italic">By: <?= htmlspecialchars($log['changed_by']) ?></p>
                                            <?php if ($log['old_value'] || $log['new_value']): ?>
                                                <div class="mt-2 text-[11px] bg-gray-50 p-2 rounded-lg border border-gray-100">
                                                    <span class="text-red-400">From: <?= htmlspecialchars($log['old_value']) ?></span><br>
                                                    <span class="text-green-500">To: <?= htmlspecialchars($log['new_value']) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded-full uppercase">
                                                <?= date("M d, Y h:i A", strtotime($log['created_at'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if (!empty($blockchain_trail)): ?>
                <div class="mb-6">
                    <div class="space-y-3">
                        <?php foreach ($blockchain_trail as $trail_entry): ?>
                            <div class="rounded-2xl border border-blue-200 bg-white p-4 shadow-sm">
                                <div class="mb-3 text-sm text-gray-600">
                                    <span class="text-xs font-bold text-gray-500 uppercase">Timestamp: </span>
                                    <?= date("M d, Y h:i A", strtotime($doc['created_at'])) ?>
                                </div>
                                <div class="border-t border-gray-100 pt-3">
                                    <div class="flex items-center justify-between">
                                        <div class="flex-1">
                                            <div class="text-xs font-bold text-gray-500 uppercase mb-1">Files Hash</div>
                                            <div class="font-mono text-sm text-gray-900 break-all">
                                                <a href="?id=<?= $doc_id ?>&serve=1&file=<?= urlencode($files[0] ?? '') ?>"
                                                   class="text-blue-600 hover:text-blue-800 underline">
                                                    <?= htmlspecialchars(substr($trail_entry['files_hash'], 0, 32)) ?>...
                                                </a>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <?php $hash_verified = hash_equals($current_files_hash, $trail_entry['files_hash']); ?>
                                            <a href="view-document.php?id=<?= $doc_id ?>&verify_hash=<?= urlencode($trail_entry['files_hash']) ?>&from=<?= htmlspecialchars($from) ?>"
                                               class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold transition <?= $hash_verified ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-yellow-100 text-yellow-800 hover:bg-yellow-200' ?>">
                                                <i class="fas <?= $hash_verified ? 'fa-check-circle' : 'fa-search' ?>"></i>
                                                <?= $hash_verified ? 'Hash Verified ✓' : 'Verify Hash' ?>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <div class="text-xs font-bold text-gray-500 uppercase mb-2">Files in Transaction</div>
                                        <div class="flex flex-wrap gap-2">
                                            <?php foreach ($trail_entry['files'] as $file): ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-gray-100 text-gray-700 text-xs">
                                                    <i class="fas fa-file text-gray-500"></i>
                                                    <?= htmlspecialchars($file) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($blockchain_status === 'verified'): ?>
                    <div class="rounded-2xl border border-green-200 bg-green-50 p-4">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-shield-check text-green-600 text-lg mt-0.5"></i>
                            <div>
                                <div class="font-extrabold text-green-800">Document Integrity Verified</div>
                                <div class="mt-1 text-sm text-green-700">
                                    This document's blockchain entries are intact and cryptographically verified.
                                    <a href="blockchain_verify.php" class="text-green-600 hover:text-green-800 underline font-bold ml-1">View full blockchain trail →</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php elseif ($blockchain_status === 'compromised'): ?>
                    <div class="rounded-2xl border border-red-200 bg-red-50 p-4">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-shield-exclamation text-red-600 text-lg mt-0.5"></i>
                            <div>
                                <div class="font-extrabold text-red-800">Security Alert: Chain Compromised</div>
                                <div class="mt-1 text-sm text-red-700">
                                    The blockchain integrity check failed. This document may have been tampered with.
                                    <a href="blockchain_verify.php" class="text-red-600 hover:text-red-800 underline font-bold ml-1">Investigate blockchain →</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>

        <!-- Files + Preview -->
        <div class="p-6 md:p-7 border-t">
            <div class="flex flex-col lg:flex-row gap-6">

                <!-- File list -->
                <div class="lg:w-[340px]">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-lg font-extrabold text-gray-900">Uploaded Files</h2>
                        <span class="text-xs font-bold text-gray-500"><?= count($files) ?> file(s)</span>
                    </div>
                    <div class="space-y-2">
                        <?php foreach ($files as $filename):
                            $ext = strtolower(pathinfo("uploads/" . $filename, PATHINFO_EXTENSION));
                            $viewable_types = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'txt'];
                            $is_viewable = in_array($ext, $viewable_types, true);
                            $is_active = ($selected_file === $filename);
                        ?>
                            <div class="rounded-2xl border <?= $is_active ? 'border-blue-300 bg-blue-50' : 'border-gray-100 bg-white' ?> p-3 hover:bg-gray-50 transition">
                                <div class="flex items-start justify-between gap-3">
                                    <a href="view-document.php?id=<?= $doc_id ?>&file=<?= urlencode($filename) ?>&from=<?= htmlspecialchars($from) ?>"
                                       class="block font-bold text-gray-900 hover:text-blue-700 break-all">
                                        <i class="fas <?= $ext === 'pdf' ? 'fa-file-pdf text-red-500' : 'fa-file text-gray-500' ?> mr-2"></i>
                                        <?= htmlspecialchars($filename) ?>
                                    </a>
                                    <a href="view-document.php?id=<?= $doc_id ?>&download=1&file=<?= urlencode($filename) ?>"
                                       class="text-xs font-bold text-gray-600 hover:text-gray-900 shrink-0">
                                        <i class="fas fa-download"></i>
                                    </a>
                                </div>
                                <?php if ($is_viewable): ?>
                                    <div class="mt-2 text-[11px] text-gray-500">Click filename to preview</div>
                                <?php else: ?>
                                    <div class="mt-2 text-[11px] text-amber-700 font-semibold">Not previewable • Download only</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Preview -->
                <div class="flex-1">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <h2 class="text-lg font-extrabold text-gray-900">Preview</h2>
                        <?php if ($selected_file): ?>
                            <?php $ext = strtolower(pathinfo("uploads/" . $selected_file, PATHINFO_EXTENSION)); $is_pdf = ($ext === 'pdf'); ?>
                            <div class="flex items-center gap-2">
                                <a href="view-document.php?id=<?= $doc_id ?>&serve=1&file=<?= urlencode($selected_file) ?>"
                                   target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-2 px-3 py-2 rounded-2xl bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-extrabold transition">
                                    <i class="fas fa-up-right-from-square"></i> Open in new tab
                                </a>
                                <?php if ($is_pdf): ?>
                                    <button type="button" onclick="toggleFullscreen()"
                                            class="inline-flex items-center gap-2 px-3 py-2 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition">
                                        <i class="fas fa-expand"></i> Fullscreen
                                    </button>
                                <?php endif; ?>
                                <a href="view-document.php?id=<?= $doc_id ?>&from=<?= htmlspecialchars($from) ?>"
                                   class="text-xs font-extrabold text-blue-700 hover:text-blue-900">Clear</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!$selected_file): ?>
                        <div class="rounded-3xl border border-gray-100 bg-gray-50 p-10 text-center">
                            <i class="fas fa-hand-pointer text-3xl text-gray-300"></i>
                            <p class="mt-3 text-gray-600 font-semibold">Select a file to preview.</p>
                            <p class="text-sm text-gray-500 mt-1">Tip: PDFs can go fullscreen.</p>
                        </div>
                    <?php else: ?>
                        <?php
                        $selected_path = __DIR__ . "/uploads/" . $selected_file;
                        $ext = strtolower(pathinfo($selected_path, PATHINFO_EXTENSION));
                        $viewable_types = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'txt'];
                        $is_viewable = in_array($ext, $viewable_types, true);
                        ?>
                        <?php if (!$is_viewable): ?>
                            <div class="rounded-3xl border border-amber-200 bg-amber-50 p-6">
                                <div class="font-extrabold text-amber-800">
                                    <i class="fas fa-triangle-exclamation mr-2"></i> This file type can't be previewed.
                                </div>
                                <div class="mt-2 text-sm text-amber-800">Please download it instead.</div>
                            </div>
                        <?php else: ?>
                            <div id="previewWrap" class="rounded-3xl overflow-hidden border border-gray-100 bg-black/5">
                                <iframe id="previewFrame"
                                    src="view-document.php?id=<?= $doc_id ?>&serve=1&file=<?= urlencode($selected_file) ?>"
                                    class="w-full h-[70vh] bg-gray-50"
                                    style="border:none" title="Document Preview"></iframe>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions -->
            <div class="mt-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="text-xs text-gray-500">
                    Viewing as: <span class="font-bold text-gray-800"><?= htmlspecialchars($user_role ?: 'user') ?></span>
                </div>

                <div class="flex items-center gap-3 justify-end flex-wrap">

                    <?php if (
                        strtolower($user_role) === 'admin' &&
                        in_array($doc['status'], ['Pending Admin Approval', 'Pending Department Approval'], true) &&
                        (int)$doc['submitted_by'] !== $user_id
                    ): ?>
                        <form method="POST" action="save-document-status.php" class="flex items-center gap-2">
                            <input type="hidden" name="document_id" value="<?= $doc_id ?>">
                            <button type="submit" name="status" value="Approved"
                                    class="px-4 py-2.5 rounded-2xl bg-green-600 hover:bg-green-700 text-white font-extrabold text-sm transition">
                                <i class="fas fa-check mr-2"></i>Approve
                            </button>
                            <button type="submit" name="status" value="Rejected"
                                    class="px-4 py-2.5 rounded-2xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-sm transition">
                                <i class="fas fa-xmark mr-2"></i>Reject
                            </button>
                        </form>
                    <?php elseif (
                        strtolower($user_role) !== 'admin' &&
                        $user_department === $doc['department'] &&
                        in_array($doc['status'], ['Pending Department Approval'], true) &&
                        (int)$doc['submitted_by'] !== $user_id
                    ): ?>
                        <form method="POST" action="save-document-status.php" class="flex items-center gap-2">
                            <input type="hidden" name="document_id" value="<?= $doc_id ?>">
                            <button type="submit" name="status" value="Approved"
                                    class="px-4 py-2.5 rounded-2xl bg-green-600 hover:bg-green-700 text-white font-extrabold text-sm transition">
                                <i class="fas fa-check mr-2"></i>Approve
                            </button>
                            <button type="submit" name="status" value="Rejected"
                                    class="px-4 py-2.5 rounded-2xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-sm transition">
                                <i class="fas fa-xmark mr-2"></i>Reject
                            </button>
                        </form>
                    <?php endif; ?>

                    <!-- ← ACCEPT PICK-UP / RELEASE BUTTON -->
                    <?php if (strtolower($user_role) === 'admin' && $doc['status'] === 'Approved'): ?>
                        <form method="POST" action="save-document-status.php" id="releaseForm">
                            <input type="hidden" name="document_id" value="<?= $doc_id ?>">
                            <button type="button"
                                    onclick="confirmRelease()"
                                    class="px-4 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm transition">
                                <i class="fas fa-paper-plane mr-2"></i>Accept Pick-up / Release
                            </button>
                            <input type="hidden" name="status" value="Released">
                        </form>
                    <?php endif; ?>

                    <?php if ((int)$doc['submitted_by'] === $user_id || strtolower($user_role) === 'admin'): ?>
                        <a href="edit-document.php?id=<?= $doc_id ?>"
                           class="px-4 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm transition">
                            <i class="fas fa-pen-to-square mr-2"></i>Edit
                        </a>
                    <?php endif; ?>

                    <!-- SMART BACK BUTTON SA BABA -->
                    <a href="<?= htmlspecialchars($back['url']) ?>"
                       class="px-4 py-2.5 rounded-2xl bg-gray-800 hover:bg-gray-900 text-white font-extrabold text-sm transition">
                        <i class="fas fa-arrow-left mr-2"></i><?= htmlspecialchars($back['label']) ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function confirmRelease() {
    Swal.fire({
        icon: 'question',
        title: 'Release Document?',
        text: 'Confirm that this document has been picked up and will be marked as Released.',
        showCancelButton: true,
        confirmButtonText: 'Yes, Release it',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#6b7280',
        allowOutsideClick: false
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('releaseForm').submit();
        }
    });
}

function toggleFullscreen() {
    const wrap = document.getElementById('previewWrap');
    if (!wrap) return;
    if (!document.fullscreenElement) {
        wrap.requestFullscreen?.();
    } else {
        document.exitFullscreen?.();
    }
}

document.addEventListener('fullscreenchange', () => {
    const isFs = !!document.fullscreenElement;
    const btns = document.querySelectorAll('button[onclick="toggleFullscreen()"]');
    btns.forEach(btn => {
        const icon = btn.querySelector('i');
        if (!icon) return;
        icon.className = isFs ? 'fas fa-compress' : 'fas fa-expand';
        btn.lastChild.nodeValue = isFs ? ' Exit Fullscreen' : ' Fullscreen';
    });
    const frame = document.getElementById('previewFrame');
    if (frame) frame.style.height = isFs ? '100vh' : '70vh';
});
</script>
</body>
</html>