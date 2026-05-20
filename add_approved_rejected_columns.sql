ALTER TABLE documents
ADD COLUMN approved_at DATETIME NULL AFTER updated_at,
ADD COLUMN rejected_at DATETIME NULL AFTER approved_at;
