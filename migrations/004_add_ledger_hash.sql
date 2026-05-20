-- Migration 004: add ledger_hash column to documents
ALTER TABLE documents
  ADD COLUMN ledger_hash VARCHAR(128) NULL DEFAULT NULL;
