-- Migration: Add media support to message_logs
-- Run this on your PostgreSQL database

-- Add media_url and media_id columns to message_logs
ALTER TABLE message_logs ADD COLUMN IF NOT EXISTS media_url TEXT;
ALTER TABLE message_logs ADD COLUMN IF NOT EXISTS media_id VARCHAR(255);

-- Note: Since message_logs is partitioned, the column will be added to all partitions automatically
