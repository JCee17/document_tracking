<?php
require_once 'db.php';

try {
    $sql = file_get_contents('create_security_logs_table.sql');
    $conn->exec($sql);
    echo "✅ Security logs table created successfully!\n";
} catch (PDOException $e) {
    echo "❌ Error creating security logs table: " . $e->getMessage() . "\n";
}
?>
