<?php
session_start();
require_once 'db.php';
require_once __DIR__ . '/lib/blockchain.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$doc_id = (int)$_GET['id'];
$user_id = (int)$_SESSION['user_id'];
$user_role = strtolower($_SESSION['role'] ?? '');

// Get document
$stmt = $conn->prepare("SELECT * FROM documents WHERE id = ?");
$stmt->execute([$doc_id]);
$doc = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doc) {
    die("Document not found.");
}

// Permission check
if ((int)$doc['submitted_by'] !== $user_id && $user_role !== 'admin') {
    die("Access denied.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_FILES['new_file']) || $_FILES['new_file']['error'] !== 0) {
        die("File upload error.");
    }

    $upload_dir = __DIR__ . "/uploads/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $filename = time() . "_" . basename($_FILES['new_file']['name']);
    $target_path = $upload_dir . $filename;

    if (!move_uploaded_file($_FILES['new_file']['tmp_name'], $target_path)) {
        die("Failed to upload file.");
    }

    // Insert into document_files table
    $stmt = $conn->prepare("INSERT INTO document_files (document_id, filename) VALUES (?, ?)");
    $stmt->execute([$doc_id, $filename]);

    // 🔐 Recalculate files hash
    $files_stmt = $conn->prepare("SELECT filename FROM document_files WHERE document_id = ?");
    $files_stmt->execute([$doc_id]);
    $files = $files_stmt->fetchAll(PDO::FETCH_COLUMN);

    $hash_context = hash_init('sha256');

    foreach ($files as $file) {
        $path = __DIR__ . "/uploads/" . $file;
        if (file_exists($path)) {
            hash_update_file($hash_context, $path);
        }
    }

    $files_hash = hash_final($hash_context);

    // 🔗 Append new blockchain entry
    $ledger_file = __DIR__ . '/storage/ledger.jsonl';

    $previous_hash = null;
    if (file_exists($ledger_file)) {
        $lines = file($ledger_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!empty($lines)) {
            $last_entry = json_decode(end($lines), true);
            $previous_hash = $last_entry['entry_hash'] ?? null;
        }
    }

    $timestamp = date('Y-m-d H:i:s');

    $entry_data = [
        'document_id' => $doc_id,
        'timestamp'   => $timestamp,
        'files_hash'  => $files_hash,
        'previous_hash' => $previous_hash
    ];

    $entry_hash = hash('sha256', json_encode($entry_data));

    $entry_data['entry_hash'] = $entry_hash;

    file_put_contents($ledger_file, json_encode($entry_data) . PHP_EOL, FILE_APPEND);

    $_SESSION['flash_success'] = "Document updated successfully with blockchain record.";
    header("Location: view-document.php?id=" . $doc_id);
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Document</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">

<div class="max-w-lg mx-auto bg-white p-6 rounded-2xl shadow">
    <h2 class="text-xl font-bold mb-4">Upload New File Version</h2>

    <form method="POST" enctype="multipart/form-data">
        <input type="file" name="new_file" required
               class="w-full border p-2 rounded mb-4">

        <button type="submit"
                class="px-4 py-2 bg-blue-600 text-white rounded">
            Update Document
        </button>

        <a href="view-document.php?id=<?= $doc_id ?>"
           class="ml-3 text-gray-600">Cancel</a>
    </form>
</div>

</body>
</html>