-- Migration: add issue_type column to contact_submissions (safe to run multiple times)

ALTER TABLE contact_submissions
  ADD COLUMN IF NOT EXISTS issue_type VARCHAR(100) NULL DEFAULT 'general' AFTER email;

-- Backfill existing rows to a sensible default
UPDATE contact_submissions SET issue_type = COALESCE(issue_type, 'general') WHERE issue_type IS NULL;

-- Optional: create an index to speed up filtering by issue_type
CREATE INDEX IF NOT EXISTS idx_contact_issue_type ON contact_submissions (issue_type);


