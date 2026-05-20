<?php
session_start();
require_once 'db.php';
require_once __DIR__ . '/lib/blockchain.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Capture hash highlighting parameters
$highlighted_tx = $_GET['highlight_tx'] ?? null;
$highlighted_block = isset($_GET['highlight_block']) ? (int)$_GET['highlight_block'] : null;

// Handle mining action
$mine_result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mine_blocks'])) {
    try {
        $bc = getBlockchainInstance();
        $mine_result = $bc->mineNewBlock();
        $_SESSION['flash_success'] = "✓ New block mined successfully!";
    } catch (Exception $e) {
        $mine_result = ['error' => $e->getMessage()];
        $_SESSION['flash_error'] = "✗ Mining failed: " . $e->getMessage();
    }
}

// Handle hash verification
$hash_verification = null;
$highlighted_tx = null;
$highlighted_block = null;

if (isset($_GET['verify_hash']) && isset($_GET['doc_id'])) {
    $hash_to_verify = $_GET['verify_hash'];
    $document_id = (int)$_GET['doc_id'];
    $user_department = $_SESSION['department_name'] ?? '';

    try {
        // Get document files
        $files_stmt = $conn->prepare("SELECT filename FROM document_files WHERE document_id = ?");
        $files_stmt->bindValue(1, $document_id, PDO::PARAM_INT);
        $files_stmt->execute();
        $files_result = $files_stmt->fetchAll(PDO::FETCH_ASSOC);
        $files = array_values(array_filter(array_map(fn($r) => $r['filename'] ?? '', $files_result)));

        // Compute current hash
        $current_hash = bt_compute_files_aggregate_hash($files);

        // Get blockchain transactions for this document
        $doc_transactions = bc_get_document_transactions($document_id);

        // Get document info
        $doc_stmt = $conn->prepare("SELECT title, reference_no, status, department FROM documents WHERE id = ?");
        $doc_stmt->bindValue(1, $document_id, PDO::PARAM_INT);
        $doc_stmt->execute();
        $document_info = $doc_stmt->fetch(PDO::FETCH_ASSOC);

        $hash_verification = [
            'requested_hash' => $hash_to_verify,
            'current_hash' => $current_hash,
            'matches' => hash_equals($current_hash, $hash_to_verify),
            'document_id' => $document_id,
            'document_info' => $document_info,
            'files' => $files,
            'user_department' => $user_department,
            'metadata_matches' => true,
            'metadata_issues' => [],
        ];

        // Find matching transaction in the blockchain history
        $hash_verification['in_blockchain'] = false;
        foreach ($doc_transactions as $tx) {
            if (hash_equals($tx['files_hash'], $hash_to_verify)) {
                $hash_verification['in_blockchain'] = true;

                $tx_meta = $tx['metadata'] ?? [];
                if (isset($document_info['title']) && isset($tx_meta['title']) && $document_info['title'] !== $tx_meta['title']) {
                    $hash_verification['metadata_issues'][] = 'Title does not match blockchain record';
                }
                if (isset($document_info['reference_no']) && isset($tx_meta['reference_no']) && $document_info['reference_no'] !== $tx_meta['reference_no']) {
                    $hash_verification['metadata_issues'][] = 'Reference number does not match blockchain record';
                }
                if (isset($document_info['department']) && isset($tx_meta['department']) && $document_info['department'] !== $tx_meta['department']) {
                    $hash_verification['metadata_issues'][] = 'Department does not match blockchain record';
                }

                if (!empty($hash_verification['metadata_issues'])) {
                    $hash_verification['metadata_matches'] = false;
                }
                break;
            }
        }

    } catch (Exception $e) {
        $hash_verification = ['error' => $e->getMessage()];
    }
}

// Handle transaction highlighting
if (isset($_GET['highlight_tx'])) {
    $highlighted_tx = $_GET['highlight_tx'];
}

// Handle block highlighting
if (isset($_GET['highlight_block'])) {
    $highlighted_block = (int)$_GET['highlight_block'];
}

// Get blockchain verification
$verification_result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify'])) {
    try {
        $verification_result = bc_validate_chain();
    } catch (Exception $e) {
        $verification_result = ['valid' => false, 'errors' => ['Error: ' . $e->getMessage()], 'block_count' => 0];
    }
}

// Get blockchain stats
try {
    $bc_stats = bc_get_stats();
} catch (Exception $e) {
    $bc_stats = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blockchain Dashboard - PNP Document Tracking</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="bg-gray-50">
    <?php include 'sidebar.php'; ?>

    <div class="ml-64 p-6">
        <div class="max-w-7xl mx-auto">
            <!-- Header -->
            <div class="bg-gradient-to-br from-blue-700 to-blue-500 text-white rounded-2xl shadow-lg overflow-hidden mb-6">
                <div class="p-8">
                    <div class="flex items-start gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-white/15 flex items-center justify-center">
                            <i class="fas fa-cube text-3xl"></i>
                        </div>
                        <div>
                            <h1 class="text-3xl md:text-4xl font-extrabold">Blockchain Dashboard</h1>
                            <p class="text-white/80 mt-2">Legitimate blockchain with Proof of Work & Merkle trees</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Flash Messages -->
            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?>
                </div>
            <?php endif; ?>

            <!-- Hash Verification Results -->
            <?php if ($hash_verification): ?>
                <div class="bg-white rounded-xl shadow p-6 mb-6">
                    <h3 class="text-2xl font-bold mb-4 flex items-center gap-2">
                        <i class="fas fa-search"></i> Hash Verification Results
                    </h3>

                    <?php if (isset($hash_verification['error'])): ?>
                        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            Error: <?php echo htmlspecialchars($hash_verification['error']); ?>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                <h4 class="font-bold text-gray-800 mb-2">Requested Hash</h4>
                                <div class="font-mono text-xs text-gray-600 break-all p-2 bg-white rounded border border-gray-200">
                                    <a href="view-document.php?id=<?= $hash_verification['document_id'] ?>&serve=1&file=<?= urlencode($hash_verification['files'][0] ?? '') ?>"
                                       class="text-blue-600 hover:text-blue-800 underline"
                                       title="Click to open the document file">
                                        <?php echo htmlspecialchars($hash_verification['requested_hash']); ?>
                                    </a>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">From blockchain transaction - click to open file</p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                <h4 class="font-bold text-gray-800 mb-2">Current Files Hash</h4>
                                <div class="font-mono text-xs text-gray-600 break-all p-2 bg-white rounded border border-gray-200">
                                    <a href="view-document.php?id=<?= $hash_verification['document_id'] ?>&serve=1&file=<?= urlencode($hash_verification['files'][0] ?? '') ?>"
                                       class="text-blue-600 hover:text-blue-800 underline"
                                       title="Click to open the document file">
                                        <?php echo htmlspecialchars($hash_verification['current_hash']); ?>
                                    </a>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">Recomputed from current files - click to open file</p>
                            </div>
                        </div>

                        <?php
                            $status_label = 'TAMPERED';
                            $status_bg = 'bg-red-50 border border-red-200';
                            $status_text = 'text-red-700 font-bold';
                            if ($hash_verification['in_blockchain'] && $hash_verification['matches'] && $hash_verification['metadata_matches']) {
                                $status_label = 'VERIFIED';
                                $status_bg = 'bg-green-50 border border-green-200';
                                $status_text = 'text-green-700 font-bold';
                            }
                        ?>
                        <div class="mb-4 p-4 rounded-lg <?php echo $status_bg; ?>">
                            <p class="<?php echo $status_text; ?> text-lg">
                                <?php echo $status_label; ?> -
                                <?php if ($status_label === 'VERIFIED'): ?>
                                    Document integrity and metadata are authentic.
                                <?php else: ?>
                                    Document has potential tampering or mismatch.
                                <?php endif; ?>
                            </p>
                        </div>

                        <?php if (!$hash_verification['in_blockchain']): ?>
                            <div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200">
                                <p class="text-red-700 font-bold">
                                    ✗ HASH NOT FOUND IN BLOCKCHAIN
                                </p>
                                <p class="text-sm text-red-600 mt-2">
                                    The submitted hash is not recorded in this document's blockchain trail.
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="mb-4 p-4 rounded-lg <?php echo $hash_verification['matches'] ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'; ?>">
                                <p class="<?php echo $hash_verification['matches'] ? 'text-green-700 font-bold' : 'text-red-700 font-bold'; ?>">
                                    <?php echo $hash_verification['matches'] ? '✓ HASHES MATCH - Files are authentic!' : '✗ HASHES DO NOT MATCH - Files may be compromised!'; ?>
                                </p>
                            </div>

                            <?php if (!$hash_verification['metadata_matches']): ?>
                                <div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200">
                                    <p class="text-red-700 font-bold">
                                        ✗ DOCUMENT METADATA MISMATCH
                                    </p>
                                    <?php foreach ($hash_verification['metadata_issues'] as $issue): ?>
                                        <p class="text-sm text-red-600 mt-2">• <?php echo htmlspecialchars($issue); ?></p>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="mb-4 p-4 rounded-lg bg-blue-50 border border-blue-200">
                                    <p class="text-blue-700 font-bold">
                                        ✓ DOCUMENT METADATA MATCHES BLOCKCHAIN RECORD
                                    </p>
                                    <p class="text-sm text-blue-600 mt-2">
                                        Title, reference number, and department match the blockchain record for this document.
                                    </p>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <!-- Department Alignment Verification -->
                        <div class="mb-4 p-4 rounded-lg border-2">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="bg-white border border-gray-200 rounded-lg p-4">
                                <h4 class="font-bold text-gray-800 mb-3">Current Document Files</h4>
                                <div class="space-y-2">
                                    <?php foreach ($hash_verification['files'] as $file): ?>
                                        <div class="flex items-center gap-2 text-sm">
                                            <i class="fas fa-file text-gray-500"></i>
                                            <span><?php echo htmlspecialchars($file); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>



                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Blockchain Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <div class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Total Blocks</p>
                            <p class="text-3xl font-bold text-blue-600"><?php echo $bc_stats['total_blocks'] ?? 0; ?></p>
                        </div>
                        <i class="fas fa-cube text-4xl text-blue-100"></i>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Total Transactions</p>
                            <p class="text-3xl font-bold text-green-600"><?php echo $bc_stats['total_transactions'] ?? 0; ?></p>
                        </div>
                        <i class="fas fa-exchange-alt text-4xl text-green-100"></i>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Difficulty Level</p>
                            <p class="text-3xl font-bold text-purple-600"><?php echo $bc_stats['difficulty'] ?? 0; ?></p>
                        </div>
                        <i class="fas fa-hammer text-4xl text-purple-100"></i>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Chain Status</p>
                            <p class="text-xl font-bold <?php echo ($bc_stats['chain_valid'] ?? false) ? 'text-green-600' : 'text-red-600'; ?>">
                                <?php echo ($bc_stats['chain_valid'] ?? false) ? '✓ Valid' : '✗ Invalid'; ?>
                            </p>
                        </div>
                        <i class="fas fa-shield-alt text-4xl <?php echo ($bc_stats['chain_valid'] ?? false) ? 'text-green-100' : 'text-red-100'; ?>"></i>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- Mine Block -->
                <form method="POST" class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <i class="fas fa-hammer text-2xl text-orange-500"></i>
                        <h3 class="text-xl font-bold">Mine New Block</h3>
                    </div>
                    <p class="text-gray-600 text-sm mb-4">Create a new block and perform Proof of Work calculation</p>
                    <button type="submit" name="mine_blocks" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-3 px-4 rounded-lg transition">
                        <i class="fas fa-play"></i> Mine Block Now
                    </button>
                </form>

                <!-- Verify Chain -->
                <form method="POST" class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <i class="fas fa-shield-alt text-2xl text-green-500"></i>
                        <h3 class="text-xl font-bold">Verify Chain</h3>
                    </div>
                    <p class="text-gray-600 text-sm mb-4">Validate all blocks and check chain integrity</p>
                    <button type="submit" name="verify" class="w-full bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-4 rounded-lg transition">
                        <i class="fas fa-check"></i> Verify Now
                    </button>
                </form>
            </div>

            <!-- Verification Results -->
            <?php if ($verification_result): ?>
                <div class="bg-white rounded-xl shadow p-6 mb-6">
                    <h3 class="text-2xl font-bold mb-4 flex items-center gap-2">
                        <i class="fas fa-list-check"></i> Verification Results
                    </h3>
                    
                    <div class="mb-4 p-4 rounded-lg <?php echo $verification_result['valid'] ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'; ?>">
                        <p class="<?php echo $verification_result['valid'] ? 'text-green-700 font-bold' : 'text-red-700 font-bold'; ?>">
                            <?php echo $verification_result['valid'] ? '✓ Chain is VALID' : '✗ Chain is COMPROMISED'; ?>
                        </p>
                        <p class="text-sm text-gray-600 mt-1">Blocks verified: <?php echo $verification_result['block_count']; ?></p>
                    </div>

                    <?php if (!empty($verification_result['errors'])): ?>
                        <div class="mt-4">
                            <h4 class="font-bold text-red-600 mb-2">Errors Found:</h4>
                            <ul class="space-y-2">
                                <?php foreach ($verification_result['errors'] as $error): ?>
                                    <li class="text-red-600 text-sm flex gap-2">
                                        <i class="fas fa-times-circle mt-0.5"></i>
                                        <?php echo htmlspecialchars($error); ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($verification_result['details'])): ?>
                        <div class="mt-6">
                            <h4 class="font-bold mb-3">Block-by-Block Details</h4>
                            <div class="space-y-2">
                                <?php foreach ($verification_result['details'] as $detail): ?>
                                    <div class="p-3 bg-gray-50 rounded border border-gray-200 text-sm">
                                        <p class="font-mono font-bold">Block #<?php echo $detail['index']; ?></p>
                                        <div class="grid grid-cols-2 gap-2 mt-2 text-xs">
                                            <span class="<?php echo $detail['hash_valid'] ? 'text-green-600' : 'text-red-600'; ?>">
                                                <i class="fas fa-<?php echo $detail['hash_valid'] ? 'check' : 'times'; ?>"></i> Hash Valid
                                            </span>
                                            <span class="<?php echo $detail['chain_valid'] ? 'text-green-600' : 'text-red-600'; ?>">
                                                <i class="fas fa-<?php echo $detail['chain_valid'] ? 'check' : 'times'; ?>"></i> Chain Valid
                                            </span>
                                            <span class="<?php echo $detail['merkle_valid'] ?? true ? 'text-green-600' : 'text-red-600'; ?>">
                                                <i class="fas fa-<?php echo ($detail['merkle_valid'] ?? true) ? 'check' : 'times'; ?>"></i> Merkle Valid
                                            </span>
                                            <span class="<?php echo $detail['pow_valid'] ?? true ? 'text-green-600' : 'text-red-600'; ?>">
                                                <i class="fas fa-<?php echo ($detail['pow_valid'] ?? true) ? 'check' : 'times'; ?>"></i> PoW Valid
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            </div>
        </div>
    </div>
    <?php if (!empty($hash_verification) && !isset($hash_verification['error'])): ?>
        <script>
            // Refresh verification status automatically so metadata/file tampering is detected.
            setTimeout(function() {
                window.location.reload();
            }, 15000);
        </script>
    <?php endif; ?>
</body>
</html>