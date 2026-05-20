<?php
/**
 * BLOCKCHAIN PROCESS DEMONSTRATION
 * Shows how the document tracking blockchain works
 */

require_once 'db.php';
require_once __DIR__ . '/lib/blockchain.php';

echo "=== BLOCKCHAIN PROCESS DEMONSTRATION ===\n\n";

// 1. Initialize Blockchain
echo "1. INITIALIZING BLOCKCHAIN\n";
echo "   - Creating blockchain instance...\n";
$bc = getBlockchainInstance();
echo "   ✓ Blockchain initialized\n\n";

// 2. Show Current Chain Status
echo "2. CURRENT BLOCKCHAIN STATUS\n";
$stats = bc_get_stats();
echo "   - Total Blocks: {$stats['total_blocks']}\n";
echo "   - Total Transactions: {$stats['total_transactions']}\n";
echo "   - Difficulty Level: {$stats['difficulty']}\n";
echo "   - Chain Valid: " . ($stats['chain_valid'] ? '✓ YES' : '✗ NO') . "\n\n";

// 3. Show Genesis Block
echo "3. GENESIS BLOCK (Block #0)\n";
$chain = $bc->getChain();
if (!empty($chain)) {
    $genesis = $chain[0];
    echo "   - Index: {$genesis['index']}\n";
    echo "   - Timestamp: {$genesis['timestamp']}\n";
    echo "   - Previous Hash: {$genesis['previous_hash']}\n";
    echo "   - Hash: " . substr($genesis['hash'], 0, 20) . "...\n";
    echo "   - Transactions: " . count($genesis['transactions']) . "\n";
    echo "   - Merkle Root: " . substr($genesis['merkle_root'], 0, 20) . "...\n";
    echo "   - Nonce: {$genesis['nonce']}\n";
    echo "   - Difficulty: {$genesis['difficulty']}\n\n";
}

// 4. Show Recent Blocks
echo "4. RECENT BLOCKS\n";
$recent_blocks = array_slice($chain, -3); // Last 3 blocks
foreach ($recent_blocks as $block) {
    echo "   Block #{$block['index']}:\n";
    echo "     - Transactions: " . count($block['transactions']) . "\n";
    echo "     - Hash: " . substr($block['hash'], 0, 16) . "...\n";
    echo "     - Previous: " . substr($block['previous_hash'], 0, 16) . "...\n";
    echo "     - Mined: {$block['mined_at']}\n";
    echo "     - Nonce: {$block['nonce']}\n\n";
}

// 5. Show Mining Process
echo "5. MINING PROCESS EXPLANATION\n";
echo "   When a document is submitted:\n";
echo "   1. Files are hashed individually (SHA-256)\n";
echo "   2. All file hashes are combined and hashed again\n";
echo "   3. Transaction is created with document info\n";
echo "   4. Transaction gets its own hash\n";
echo "   5. When enough transactions (100), a new block is mined\n";
echo "   6. Mining finds nonce so block hash starts with " . str_repeat('0', 3) . "\n";
echo "   7. Block includes Merkle root of all transactions\n";
echo "   8. Block is added to chain, linking to previous block\n\n";

// 6. Show Validation Process
echo "6. VALIDATION PROCESS\n";
echo "   To verify a document:\n";
echo "   1. Recompute current file hashes\n";
echo "   2. Compare with blockchain transaction hash\n";
echo "   3. Verify block hash meets difficulty requirement\n";
echo "   4. Check Merkle root matches transactions\n";
echo "   5. Verify chain linkage (previous_hash)\n";
echo "   6. Check department approval sequence\n\n";

// 7. Show Sample Transaction
echo "7. SAMPLE TRANSACTION STRUCTURE\n";
$sample_tx = [
    'type' => 'document_submission',
    'document_id' => 123,
    'files' => ['document.pdf', 'attachment.docx'],
    'files_hash' => 'a1b2c3d4...',
    'metadata' => ['department' => 'HR', 'priority' => 'high'],
    'timestamp' => '2024-01-15T10:30:00Z',
    'transaction_hash' => 'h4i5j6k7...'
];
echo "   " . json_encode($sample_tx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

// 8. Show Block Structure
echo "8. SAMPLE BLOCK STRUCTURE\n";
$sample_block = [
    'index' => 5,
    'timestamp' => '2024-01-15T10:35:00Z',
    'transactions' => [$sample_tx],
    'previous_hash' => 'prev123...',
    'merkle_root' => 'merkle456...',
    'nonce' => 12345,
    'hash' => 'block789...',
    'difficulty' => 3,
    'mined_at' => '2024-01-15T10:35:05Z'
];
echo "   " . json_encode($sample_block, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

echo "=== END OF DEMONSTRATION ===\n";
?>