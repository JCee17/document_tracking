<?php
require_once 'lib/blockchain.php';

echo "=== BLOCKCHAIN VALIDATION CHECK ===\n\n";

try {
    $bc = getBlockchainInstance();
    $validation = $bc->validateChain();

    echo "Blockchain Validation Results:\n";
    echo "Valid: " . ($validation['valid'] ? 'YES ✓' : 'NO ✗') . "\n";
    echo "Block Count: " . $validation['block_count'] . "\n";

    if (!empty($validation['errors'])) {
        echo "\nErrors Found:\n";
        foreach ($validation['errors'] as $error) {
            echo "  ✗ " . $error . "\n";
        }
    } else {
        echo "\nNo errors found - blockchain is valid!\n";
    }

    if (!empty($validation['details'])) {
        echo "\nBlock Details:\n";
        foreach ($validation['details'] as $detail) {
            echo "  Block #" . $detail['index'] . ": ";
            echo "Hash " . ($detail['hash_valid'] ? '✓' : '✗') . ", ";
            echo "Chain " . ($detail['chain_valid'] ? '✓' : '✗') . ", ";
            echo "Merkle " . ($detail['merkle_valid'] ?? true ? '✓' : '✗') . ", ";
            echo "PoW " . ($detail['pow_valid'] ?? true ? '✓' : '✗') . "\n";
        }
    }

} catch (Exception $e) {
    echo "Error checking blockchain: " . $e->getMessage() . "\n";
}

echo "\n=== CHECKING BLOCKCHAIN FILE ===\n";
$chain_file = __DIR__ . '/storage/blockchain.jsonl';
if (file_exists($chain_file)) {
    $lines = file($chain_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo "Blockchain file exists with " . count($lines) . " lines\n";

    if (!empty($lines)) {
        echo "First block (Genesis):\n";
        $genesis = json_decode($lines[0], true);
        if ($genesis) {
            echo "  Index: " . ($genesis['index'] ?? 'missing') . "\n";
            echo "  Hash: " . substr($genesis['hash'] ?? '', 0, 20) . "...\n";
            echo "  Previous: " . ($genesis['previous_hash'] ?? 'missing') . "\n";
            echo "  Transactions: " . count($genesis['transactions'] ?? []) . "\n";
        } else {
            echo "  ERROR: Cannot decode genesis block JSON\n";
        }
    }
} else {
    echo "ERROR: Blockchain file does not exist!\n";
}
?>