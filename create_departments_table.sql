-- Create departments table with sample departments

CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

INSERT INTO departments (name) VALUES
('HR Department'),
('Logistics'),
('Finance'),
('Operations'),
('Administration');
