<?php
/**
 * Legitimate Blockchain Implementation for Document Tracking
 * Features:
 * - Real blocks with transactions
 * - Merkle tree for transaction integrity
 * - Proof of Work (simplified PoW)
 * - Chain validation
 * - Tamper detection
 */

class Blockchain {
    private string $chain_file;
    private const DIFFICULTY = 3; // Number of leading zeros required in hash
    private const BLOCK_SIZE_LIMIT = 100; // Max transactions per block

    public function __construct(string $storage_dir = null) {
        if ($storage_dir === null) {
            $storage_dir = __DIR__ . '/../storage';
        }
        if (!is_dir($storage_dir)) {
            mkdir($storage_dir, 0777, true);
        }
        $this->chain_file = $storage_dir . '/blockchain.jsonl';
        
        // Initialize genesis block if chain doesn't exist
        if (!file_exists($this->chain_file)) {
            $this->createGenesisBlock();
        }
    }

    /**
     * Create the genesis (first) block
     */
    private function createGenesisBlock(): void {
        $genesis_block = [
            'index' => 0,
            'timestamp' => gmdate('c'),
            'transactions' => [],
            'previous_hash' => '0',
            'merkle_root' => $this->calculateMerkleRoot([]),
            'nonce' => 0,
            'hash' => null,
            'difficulty' => self::DIFFICULTY,
            'mined_at' => null,
        ];

        // Mine the genesis block
        $start_time = microtime(true);
        $genesis_block['hash'] = $this->mineBlock($genesis_block);
        $genesis_block['mined_at'] = gmdate('c');
        
        // Add lock to ensure atomic write
        $fp = fopen($this->chain_file, 'a');
        if ($fp !== false && flock($fp, LOCK_EX)) {
            fwrite($fp, json_encode($genesis_block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /**
     * Add a document transaction to the blockchain
     */
    public function addDocumentTransaction(int $document_id, array $file_paths, array $metadata = []): array {
        $transaction = [
            'type' => 'document_submission',
            'document_id' => $document_id,
            'files' => array_map('basename', $file_paths),
            'files_hash' => $this->computeFilesHash($file_paths),
            'metadata' => $metadata,
            'timestamp' => gmdate('c'),
            'transaction_hash' => null,
        ];

        // Compute transaction hash
        $tx_data = $transaction;
        unset($tx_data['transaction_hash']);
        $transaction['transaction_hash'] = hash('sha256', json_encode($tx_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $last_block = $this->getLastBlock();
        $new_block = [
            'index' => ($last_block['index'] ?? -1) + 1,
            'timestamp' => gmdate('c'),
            'transactions' => [$transaction],
            'previous_hash' => $last_block['hash'] ?? '0',
            'merkle_root' => $this->calculateMerkleRoot([$transaction]),
            'nonce' => 0,
            'hash' => null,
            'difficulty' => self::DIFFICULTY,
            'mined_at' => null,
        ];

        $new_block['hash'] = $this->mineBlock($new_block);
        $new_block['mined_at'] = gmdate('c');

        file_put_contents($this->chain_file, json_encode($new_block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

        return $transaction;
    }

    /**
     * Mine a new block from pending transactions
     */
    public function mineNewBlock(): array {
        $last_block = $this->getLastBlock();
        $pending_transactions = $this->getPendingTransactions();

        if (empty($pending_transactions)) {
            return $last_block;
        }

        $new_block = [
            'index' => $last_block['index'] + 1,
            'timestamp' => gmdate('c'),
            'transactions' => $pending_transactions,
            'previous_hash' => $last_block['hash'],
            'merkle_root' => $this->calculateMerkleRoot($pending_transactions),
            'nonce' => 0,
            'hash' => null,
            'difficulty' => self::DIFFICULTY,
            'mined_at' => null,
        ];

        // Mine the block (Proof of Work)
        $new_block['hash'] = $this->mineBlock($new_block);
        $new_block['mined_at'] = gmdate('c');

        // Save block to chain
        file_put_contents($this->chain_file, json_encode($new_block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

        return $new_block;
    }

    /**
     * Mine a block by finding a valid nonce (Proof of Work)
     */
    private function mineBlock(array &$block): string {
        $difficulty = str_repeat('0', self::DIFFICULTY);
        
        while (true) {
            // Use same computation as validateChain for consistency
            $block_copy = $block;
            unset($block_copy['hash']);
            unset($block_copy['mined_at']);
            
            // Create block data with consistent ordering
            $block_data = [
                'index' => $block_copy['index'],
                'timestamp' => $block_copy['timestamp'],
                'transactions' => $block_copy['transactions'],
                'previous_hash' => $block_copy['previous_hash'],
                'merkle_root' => $block_copy['merkle_root'],
                'nonce' => $block_copy['nonce'],
                'difficulty' => $block_copy['difficulty'],
            ];

            $hash = hash('sha256', json_encode($block_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            // Check if hash meets difficulty requirement
            if (strpos($hash, $difficulty) === 0) {
                return $hash;
            }

            $block['nonce']++;
        }
    }

    /**
     * Calculate Merkle root of transactions
     */
    private function calculateMerkleRoot(array $transactions): string {
        if (empty($transactions)) {
            return hash('sha256', '');
        }

        $hashes = array_map(function($tx) {
            return $tx['transaction_hash'] ?? hash('sha256', json_encode($tx));
        }, $transactions);

        while (count($hashes) > 1) {
            if (count($hashes) % 2 !== 0) {
                $hashes[] = $hashes[count($hashes) - 1]; // Duplicate last if odd
            }

            $parent_hashes = [];
            for ($i = 0; $i < count($hashes); $i += 2) {
                $parent_hashes[] = hash('sha256', $hashes[$i] . $hashes[$i + 1]);
            }

            $hashes = $parent_hashes;
        }

        return $hashes[0] ?? hash('sha256', '');
    }

    /**
     * Compute aggregate hash of files
     */
    private function computeFilesHash(array $file_paths): string {
        $parts = [];
        $upload_base = __DIR__ . '/../uploads/';

        foreach ($file_paths as $path) {
            $filename = basename($path);
            $full_path = $upload_base . $filename;

            if (file_exists($full_path)) {
                $parts[] = hash_file('sha256', $full_path);
            } else {
                $parts[] = hash('sha256', $filename);
            }
        }

        return hash('sha256', implode('', $parts));
    }

    /**
     * Get the last block in the chain
     */
    public function getLastBlock(): array {
        $lines = @file($this->chain_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) {
            return [];
        }

        $last_line = trim($lines[count($lines) - 1]);
        return json_decode($last_line, true) ?? [];
    }

    /**
     * Get all blocks
     */
    public function getChain(): array {
        $blocks = [];
        $lines = @file($this->chain_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        if (!$lines) {
            return $blocks;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;
            
            $decoded = json_decode($line, true);
            if ($decoded) {
                $blocks[] = $decoded;
            }
        }

        return $blocks;
    }

    /**
     * Get pending transactions (not yet in a block)
     */
    private function getPendingTransactions(): array {
        $last_block = $this->getLastBlock();
        
        if (empty($last_block) || $last_block['mining_complete'] ?? false) {
            return [];
        }

        // In a real implementation, you'd track pending transactions separately
        // For now, we return empty as transactions are added to blocks directly
        return [];
    }

    /**
     * Count pending transactions
     */
    private function countPendingTransactions(): int {
        return count($this->getPendingTransactions());
    }

    /**
     * Validate the entire blockchain
     */
    public function validateChain(): array {
        $blocks = $this->getChain();
        $validation = [
            'valid' => true,
            'errors' => [],
            'block_count' => count($blocks),
            'details' => []
        ];

        if (empty($blocks)) {
            return $validation;
        }

        // Validate genesis block
        $genesis = $blocks[0];
        if ($genesis['index'] !== 0 || $genesis['previous_hash'] !== '0') {
            $validation['valid'] = false;
            $validation['errors'][] = 'Invalid genesis block';
        }

        // Validate each block
        for ($i = 0; $i < count($blocks); $i++) {
            $block = $blocks[$i];
            $block_detail = ['index' => $i, 'hash_valid' => false, 'chain_valid' => false];

            // Check block hash
            $computed_hash = $this->computeBlockHash($block);
            if ($computed_hash !== $block['hash']) {
                $validation['valid'] = false;
                $validation['errors'][] = "Block $i: Hash mismatch (computed: $computed_hash, stored: {$block['hash']})";
                $block_detail['hash_valid'] = false;
            } else {
                $block_detail['hash_valid'] = true;
            }

            // Check chain linkage
            if ($i > 0) {
                $previous_block = $blocks[$i - 1];
                if ($block['previous_hash'] !== $previous_block['hash']) {
                    $validation['valid'] = false;
                    $validation['errors'][] = "Block $i: Previous hash mismatch (expected: {$previous_block['hash']}, got: {$block['previous_hash']})";
                    $block_detail['chain_valid'] = false;
                } else {
                    $block_detail['chain_valid'] = true;
                }
            } else {
                $block_detail['chain_valid'] = true;
            }

            // Check Merkle root
            $computed_merkle = $this->calculateMerkleRoot($block['transactions'] ?? []);
            if ($computed_merkle !== $block['merkle_root']) {
                $validation['valid'] = false;
                $validation['errors'][] = "Block $i: Merkle root mismatch";
                $block_detail['merkle_valid'] = false;
            } else {
                $block_detail['merkle_valid'] = true;
            }

            // Validate Proof of Work
            $difficulty_check = str_repeat('0', $block['difficulty'] ?? self::DIFFICULTY);
            if (strpos($block['hash'], $difficulty_check) !== 0) {
                $validation['valid'] = false;
                $validation['errors'][] = "Block $i: Invalid Proof of Work";
                $block_detail['pow_valid'] = false;
            } else {
                $block_detail['pow_valid'] = true;
            }

            $validation['details'][] = $block_detail;
        }

        return $validation;
    }

    /**
     * Compute hash of a block (without the hash and mined_at fields)
     */
    private function computeBlockHash(array $block): string {
        $block_copy = $block;
        unset($block_copy['hash']);
        unset($block_copy['mined_at']);
        
        // Use consistent ordering for block data
        $block_data = [
            'index' => $block_copy['index'],
            'timestamp' => $block_copy['timestamp'],
            'transactions' => $block_copy['transactions'],
            'previous_hash' => $block_copy['previous_hash'],
            'merkle_root' => $block_copy['merkle_root'],
            'nonce' => $block_copy['nonce'],
            'difficulty' => $block_copy['difficulty'],
        ];
        
        return hash('sha256', json_encode($block_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Get transactions for a specific document
     */
    public function getDocumentTransactions(int $document_id): array {
        $blocks = $this->getChain();
        $transactions = [];

        foreach ($blocks as $block) {
            foreach ($block['transactions'] ?? [] as $tx) {
                if ($tx['document_id'] === $document_id) {
                    $transactions[] = $tx;
                }
            }
        }

        return $transactions;
    }

    /**
     * Get block by index
     */
    public function getBlock(int $index): ?array {
        $blocks = $this->getChain();
        return $blocks[$index] ?? null;
    }

    /**
     * Get blockchain statistics
     */
    public function getStats(): array {
        $blocks = $this->getChain();
        $total_transactions = 0;

        foreach ($blocks as $block) {
            $total_transactions += count($block['transactions'] ?? []);
        }

        return [
            'total_blocks' => count($blocks),
            'total_transactions' => $total_transactions,
            'difficulty' => self::DIFFICULTY,
            'last_block_index' => empty($blocks) ? -1 : $blocks[count($blocks) - 1]['index'],
            'chain_valid' => $this->validateChain()['valid'],
        ];
    }
}

?>
