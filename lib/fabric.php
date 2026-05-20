<?php
// lib/fabric.php
// Lightweight adapter to send ledger entries to an external Hyperledger Fabric REST gateway.

function fabric_get_endpoint(): ?string {
    if (defined('FABRIC_REST_URL')) return FABRIC_REST_URL;
    $env = getenv('FABRIC_REST_URL');
    return $env ?: null;
}

function fabric_get_api_key(): ?string {
    if (defined('FABRIC_API_KEY')) return FABRIC_API_KEY;
    $env = getenv('FABRIC_API_KEY');
    return $env ?: null;
}

function fabric_post_json(string $path, array $data): array {
    $base = rtrim(fabric_get_endpoint() ?? '', '/');
    if (empty($base)) {
        throw new RuntimeException('FABRIC_REST_URL not configured');
    }

    $url = $base . '/' . ltrim($path, '/');
    $payload = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json',
    ]);

    $apiKey = fabric_get_api_key();
    if (!empty($apiKey)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $apiKey,
        ]);
    }

    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $resp = curl_exec($ch);
    if ($resp === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Fabric gateway request failed: ' . $err);
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = json_decode($resp, true);
    return ['code' => $code, 'body' => $decoded, 'raw' => $resp];
}

/**
 * Append a ledger entry to Fabric via REST gateway.
 * The gateway is expected to accept POST /invoke or similar; the exact path is configurable by caller.
 *
 * @param int $document_id
 * @param array $file_paths
 * @param array $meta
 * @param string $path - REST path on gateway (default: 'invoke')
 * @return array gateway response
 */
function bt_append_fabric_entry(int $document_id, array $file_paths, array $meta = [], string $path = 'invoke'): array {
    // reuse local hashing logic from lib/blockchain.php
    require_once __DIR__ . '/blockchain.php';

    // If no Fabric REST endpoint configured, skip gracefully so app continues to work
    // in environments where Fabric integration hasn't been set up.
    $endpoint = fabric_get_endpoint();
    if (empty($endpoint)) {
        return ['skipped' => true, 'message' => 'FABRIC_REST_URL not configured'];
    }

    $files = array_map('basename', $file_paths);
    $files_hash = bt_compute_files_aggregate_hash($file_paths);

    // create entry in same shape as local ledger for parity
    $entry = [
        'timestamp' => gmdate('c'),
        'document_id' => $document_id,
        'files' => $files,
        'files_hash' => $files_hash,
        'meta' => $meta,
    ];

    $entry_json_for_hash = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    $entry_hash = hash('sha256', $entry_json_for_hash);
    $entry['entry_hash'] = $entry_hash;

    // POST to gateway
    $payload = ['entry' => $entry];
    $res = fabric_post_json($path, $payload);
    return $res;
}

function fabric_queue_failed_entry(array $entry, string $error = '', int $attempts = 0): void {
    $dir = __DIR__ . '/../storage';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $file = $dir . '/fabric_failed.jsonl';

    $record = [
        'queued_at' => gmdate('c'),
        'attempts' => $attempts,
        'error' => $error,
        'entry' => $entry,
    ];

    $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
}
