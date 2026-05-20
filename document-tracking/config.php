<?php
$host = "localhost";
$user = "root";     // change if needed
$pass = "";         // your MySQL password
$db   = "document_tracking";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
