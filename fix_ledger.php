<?php
require_once 'db.php';

try {
    // Kunin lahat ng documents na wala pa sa blockchain_ledger
    $query = $conn->query("
        SELECT d.id, d.title, d.reference_no, d.department, d.file_path 
        FROM documents d
        LEFT JOIN blockchain_ledger b ON d.id = b.document_id
        WHERE b.document_id IS NULL
    ");
    
    $docs = $query->fetchAll(PDO::FETCH_ASSOC);
    $count = 0;

    if (count($docs) > 0) {
        $insert = $conn->prepare("
            INSERT INTO blockchain_ledger (document_id, hash_ref, original_title, ref_no, department, file_path) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        foreach ($docs as $doc) {
            $full_path = "uploads/" . $doc['file_path'];
            
            if (file_exists($full_path)) {
                // I-calculate ang hash ng file para sa verification link
                $file_hash = hash_file('sha256', $full_path);
                
                $insert->execute([
                    $doc['id'],
                    $file_hash,
                    $doc['title'],
                    $doc['reference_no'],
                    $doc['department'],
                    $doc['file_path']
                ]);
                $count++;
            }
        }
        echo "✅ Success! $count records synchronized to the ledger.";
    } else {
        echo "ℹ️ Everything is already synced.";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>