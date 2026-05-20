<?php
require_once 'db.php';

$sql = file_get_contents('create_notifications_table.sql');
if ($sql === false) {
    die("Failed to read SQL file.");
}

if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "Notifications table created successfully.";
} else {
    echo "Error creating notifications table: " . $conn->error;
}
?>
