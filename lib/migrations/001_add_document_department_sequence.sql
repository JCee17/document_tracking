-- Migration to add document_department_sequence table for sequential approval workflow

CREATE TABLE document_department_sequence (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    department VARCHAR(50) NOT NULL,
    sequence_order INT NOT NULL,
    approval_status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    approved_at DATETIME NULL,
    rejected_at DATETIME NULL,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    UNIQUE KEY unique_document_department (document_id, department)
);
