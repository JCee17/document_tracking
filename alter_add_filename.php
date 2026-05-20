<?php
require_once 'db.php';

$sql = "ALTER TABLE documents ADD COLUMN filename VARCHAR(255) NULL";
if ($conn->query($sql) === TRUE) {
    echo "Column filename added successfully";
} else {
    echo "Error adding column: " . $conn->error;
}
$conn->close();
?>
