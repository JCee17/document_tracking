<?php
require_once 'db.php';
require_once 'lib/blockchain.php';

echo "=== TESTING HASH VERIFICATION FLOW ===\n\n";

// Check if there are any documents in the database
$stmt = $conn->prepare("SELECT id, title, status FROM documents LIMIT 1");
$stmt->execute();
$document = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$document) {
    echo "ERROR: No documents found in database.\n";
    echo "Please create a document first with files.\n";
    exit;
}

$doc_id = $document['id'];
echo "Found test document: ID={$doc_id}, Title={$document['title']}\n\n";

// Get files for this document
$files_stmt = $conn->prepare("SELECT filename FROM document_files WHERE document_id = ?");
$files_stmt->bindValue(1, $doc_id, PDO::PARAM_INT);
$files_stmt->execute();
$files_result = $files_stmt->fetchAll(PDO::FETCH_ASSOC);
$files = array_values(array_filter(array_map(fn($r) => $r['filename'] ?? '', $files_result)));

echo "Files for document: " . count($files) . "\n";
foreach ($files as $file) {
    echo "  - $file\n";
}

// Compute hash
$current_hash = bt_compute_files_aggregate_hash($files);
echo "\nCurrent files hash: " . substr($current_hash, 0, 20) . "...\n";

// Get blockchain transactions
$bc = getBlockchainInstance();
$chain = $bc->getChain();
echo "Blockchain blocks: " . count($chain) . "\n";

// Find transactions for this document
$matching_tx = null;
foreach ($chain as $block) {
    foreach ($block['transactions'] as $tx) {
        if ($tx['document_id'] == $doc_id) {
            $matching_tx = $tx;
            echo "Found matching transaction in blockchain: " . substr($tx['files_hash'], 0, 20) . "...\n";
            echo "Hash matches: " . (hash_equals($current_hash, $tx['files_hash']) ? 'YES' : 'NO') . "\n";
            break 2;
        }
    }
}

if (!$matching_tx) {
    echo "No blockchain transaction found for this document.\n";
    echo "Adding document to blockchain...\n";
    $tx = $bc->addDocumentTransaction($doc_id, $files);
    echo "Transaction added: " . substr($tx['transaction_hash'], 0, 20) . "...\n";
    echo "Files hash in transaction: " . substr($tx['files_hash'], 0, 20) . "...\n";
}

// Test the verification URL
echo "\n=== VERIFICATION URL ===\n";
echo "Click this link to verify:\n";
echo "blockchain_verify.php?verify_hash=" . urlencode($current_hash) . "&doc_id=" . $doc_id . "\n";

echo "\n=== BLOCKCHAIN TRAIL ===\n";
$stmt = $conn->prepare("
    SELECT 
        b.block_index, 
        b.block_hash, 
        b.transaction_hash, 
        b.files_hash, 
        b.timestamp,
        b.files_json
    FROM blockchain_trail b
    WHERE b.document_id = ?
    ORDER BY b.block_index DESC
");
$stmt->bindValue(1, $doc_id, PDO::PARAM_INT);
$stmt->execute();
$trails = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($trails)) {
    echo "Blockchain trails found: " . count($trails) . "\n";
    foreach ($trails as $trail) {
        echo "  Block #{$trail['block_index']}: " . substr($trail['block_hash'], 0, 16) . "...\n";
    }
} else {
    echo "No blockchain trails found for this document.\n";
}

?>
