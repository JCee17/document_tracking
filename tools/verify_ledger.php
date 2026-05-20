<?php
require_once __DIR__ . '/../lib/blockchain.php';

try {
    $ledger = __DIR__ . '/../storage/ledger.jsonl';
    $res = bt_verify_ledger($ledger);
    echo "Ledger entries: " . ($res['count'] ?? 0) . PHP_EOL;
    if ($res['ok']) {
        echo "Status: OK — chain is intact." . PHP_EOL;
    } else {
        echo "Status: FAILED" . PHP_EOL;
        foreach ($res['errors'] as $err) echo "- " . $err . PHP_EOL;
    }
} catch (Exception $e) {
    echo "Error while verifying ledger: " . $e->getMessage() . PHP_EOL;
}
