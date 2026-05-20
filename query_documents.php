<?php
include 'db.php';

session_start();
require_once 'db.php';

$user_role = $_SESSION['role'] ?? '';
$user_department = $_SESSION['department_name'] ?? '';

if (strtolower($user_role) === 'admin') {
    $sql = "SELECT id, title, department, filename FROM documents LIMIT 5";
    $stmt = $conn->prepare($sql);
} else {
    // Join with document_department_sequence and departments to filter by user's department as current pending
    $sql = "
        SELECT DISTINCT d.id, d.title, d.department, d.filename
        FROM documents d
        JOIN document_department_sequence seq ON d.id = seq.document_id
        JOIN departments dept ON seq.department_id = dept.id
        WHERE dept.name = ? AND seq.approval_status = 'Pending' AND seq.sequence_order = (
            SELECT MIN(sequence_order) FROM document_department_sequence
            WHERE document_id = d.id AND approval_status = 'Pending'
        )
        LIMIT 5
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $user_department);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "Sample Documents:\n";
    while($row = $result->fetch_assoc()) {
        echo "ID: " . $row["id"] . ", Title: " . $row["title"] . ", Department: " . $row["department"] . ", File: " . $row["filename"] . "\n";
    }
} else {
    echo "No documents found.";
}

$conn->close();
?>
