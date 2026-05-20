<?php
include 'db.php';

$sql1 = "ALTER TABLE documents ADD COLUMN approved_at TIMESTAMP NULL DEFAULT NULL";
$sql2 = "ALTER TABLE documents ADD COLUMN rejected_at TIMESTAMP NULL DEFAULT NULL";

if ($conn->query($sql1) === TRUE) {
    echo "Column approved_at added successfully.<br>";
} else {
    echo "Error adding approved_at: " . $conn->error . "<br>";
}

if ($conn->query($sql2) === TRUE) {
    echo "Column rejected_at added successfully.<br>";
} else {
    echo "Error adding rejected_at: " . $conn->error . "<br>";
}

$conn->close();
?>
