-- Migration: Add verification_code and email_verified columns to users table
-- Date: 2025-01-27

ALTER TABLE users ADD COLUMN verification_code VARCHAR(10) DEFAULT NULL;
ALTER TABLE users ADD COLUMN email_verified TINYINT(1) DEFAULT 0;
