<?php
include 'db.php';

$sql = "ALTER TABLE documents ADD COLUMN user_id INT NOT NULL DEFAULT 0 AFTER department";

if ($conn->query($sql) === TRUE) {
    echo "Column user_id added successfully.";
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>
