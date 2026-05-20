<?php
// CLI: retry sending queued Fabric entries from storage/fabric_failed.jsonl
chdir(dirname(__DIR__)); // ensure script runs from project/tools
require_once __DIR__ . '/../lib/fabric.php';

$storage = __DIR__ . '/../storage/fabric_failed.jsonl';
if (!file_exists($storage)) {
    echo "No queued fabric entries found.\n";
    exit(0);
}

$lines = file($storage, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (!$lines) {
    echo "No queued fabric entries found.\n";
    exit(0);
}

$remaining = [];
foreach ($lines as $i => $line) {
    $rec = json_decode($line, true);
    if (!$rec || !isset($rec['entry'])) {
        // skip malformed
        continue;
    }
    $entry = $rec['entry'];
    $attempts = intval($rec['attempts'] ?? 0);

    try {
        $res = fabric_post_json('invoke', ['entry' => $entry]);
        $code = $res['code'] ?? 0;
        if ($code >= 200 && $code < 300) {
            echo "[OK] Sent queued entry (hash: " . ($entry['entry_hash'] ?? '-') . ")\n";
            continue; // do not keep
        }
        $err = 'HTTP ' . $code;
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }

    // failed -> increment attempts and keep
    $rec['attempts'] = $attempts + 1;
    $rec['last_error'] = $err;
    $remaining[] = json_encode($rec, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    echo "[FAIL] Entry (hash: " . ($entry['entry_hash'] ?? '-') . ") -> $err\n";
}

// overwrite queue with remaining failures
if (!empty($remaining)) {
    file_put_contents($storage, implode(PHP_EOL, $remaining) . PHP_EOL, LOCK_EX);
    echo "Remaining queued entries: " . count($remaining) . "\n";
} else {
    // remove file
    unlink($storage);
    echo "All queued entries sent. Queue cleared.\n";
}
