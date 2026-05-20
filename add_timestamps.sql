-- Add timestamp columns for approval and rejection to documents table
ALTER TABLE documents ADD COLUMN approved_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE documents ADD COLUMN rejected_at TIMESTAMP NULL DEFAULT NULL;
