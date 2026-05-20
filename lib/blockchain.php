<?php
// ============================================================================
// REAL BLOCKCHAIN FOR DOCUMENT TRACKING
// ============================================================================
// Uses legitimate blockchain with:
// - Blocks with multiple transactions
// - Merkle trees
// - Proof of Work
// - Full chain validation
// ============================================================================

require_once __DIR__ . '/blockchain_real.php';

// Global blockchain instance
$_blockchain = null;

function getBlockchainInstance(): Blockchain {
    global $_blockchain;
    if ($_blockchain === null) {
        $_blockchain = new Blockchain(__DIR__ . '/../storage');
    }
    return $_blockchain;
}

function bt_ensure_ledger_file(): string {
    $dir = __DIR__ . '/../storage';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $file = $dir . '/blockchain.jsonl';
    if (!file_exists($file)) {
        // Initialize blockchain
        $bc = new Blockchain($dir);
    }
    return $file;
}

function bt_compute_files_aggregate_hash(array $file_paths): string {
    $bc = getBlockchainInstance();
    // Use reflection to call the private method or compute it directly
    $parts = [];
    $upload_base = __DIR__ . '/../uploads/';

    foreach ($file_paths as $p) {
        $filename = basename($p);
        $full_path = $upload_base . $filename;

        if (file_exists($full_path)) {
            $parts[] = hash_file('sha256', $full_path);
        } else {
            $parts[] = hash('sha256', $filename);
        }
    }
    return hash('sha256', implode('', $parts));
}

function bt_get_last_entry_hash(string $ledger_file): ?string {
    $bc = getBlockchainInstance();
    $last_block = $bc->getLastBlock();
    
    if (empty($last_block)) {
        return null;
    }

    return $last_block['hash'] ?? null;
}

function bt_append_ledger_entry(int $document_id, array $file_paths, array $meta = []): array {
    $bc = getBlockchainInstance();
    
    // Add transaction to blockchain
    $tx = $bc->addDocumentTransaction($document_id, $file_paths, $meta);
    
    // Check if we need to mine a new block
    // This happens automatically when enough transactions accumulate
    $last_block = $bc->getLastBlock();
    if (count($last_block['transactions'] ?? []) >= 100) {
        $bc->mineNewBlock();
    }

    // Return in old format for compatibility
    return [
        'timestamp' => $tx['timestamp'],
        'document_id' => $tx['document_id'],
        'files' => $tx['files'],
        'files_hash' => $tx['files_hash'],
        'prev_hash' => $last_block['hash'] ?? '0',
        'entry_hash' => $tx['transaction_hash'],
        'meta' => $tx['metadata'],
    ];
}

function bt_verify_ledger(string $ledger_file = null): array {
    $bc = getBlockchainInstance();
    
    $validation = $bc->validateChain();
    
    // Convert to old format for compatibility
    return [
        'ok' => $validation['valid'],
        'errors' => $validation['errors'],
        'count' => $validation['block_count'],
        'blocks' => $validation['details'],
    ];
}

/**
 * New functions for the real blockchain
 */

function bc_get_stats(): array {
    return getBlockchainInstance()->getStats();
}

function bc_validate_chain(): array {
    return getBlockchainInstance()->validateChain();
}

function bc_get_document_transactions(int $document_id): array {
    return getBlockchainInstance()->getDocumentTransactions($document_id);
}

function bc_get_block(int $index): ?array {
    return getBlockchainInstance()->getBlock($index);
}

function bc_get_chain(): array {
    return getBlockchainInstance()->getChain();
}

function bc_mine_new_block(): array {
    return getBlockchainInstance()->mineNewBlock();
}
