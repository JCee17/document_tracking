<?php
include 'db.php';

$sql = "
ALTER TABLE users ADD COLUMN verification_code VARCHAR(10) DEFAULT NULL;
ALTER TABLE users ADD COLUMN email_verified TINYINT(1) DEFAULT 0;
";

try {
    $conn->exec($sql);
    echo "Migration 003: Verification columns added successfully.<br>";
} catch (PDOException $e) {
    echo "Error running migration: " . $e->getMessage() . "<br>";
}

$conn = null;
?>
