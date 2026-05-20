<?php
include 'db.php';

$sql = "
CREATE TABLE document_department_sequence (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    department_id INT NOT NULL,
    sequence_order INT NOT NULL,
    approval_status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    approved_at DATETIME NULL,
    rejected_at DATETIME NULL,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    UNIQUE KEY unique_document_department (document_id, department_id)
);
";

if ($conn->query($sql) === TRUE) {
    echo "Table document_department_sequence created successfully.<br>";
} else {
    echo "Error creating table: " . $conn->error . "<br>";
}

$conn->close();
?>
