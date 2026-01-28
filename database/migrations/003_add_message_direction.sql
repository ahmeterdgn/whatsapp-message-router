-- Add direction column to track incoming vs outgoing messages
ALTER TABLE message_logs ADD COLUMN IF NOT EXISTS direction VARCHAR(10) DEFAULT 'incoming';

-- Add index for direction
CREATE INDEX IF NOT EXISTS idx_message_logs_direction ON message_logs(direction);

-- Add index for phone_number to quickly find user conversations
CREATE INDEX IF NOT EXISTS idx_message_logs_phone ON message_logs(phone_number);

-- Combined index for conversation view
CREATE INDEX IF NOT EXISTS idx_message_logs_conversation ON message_logs(phone_number, created_at DESC);
