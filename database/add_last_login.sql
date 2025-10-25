-- Add last_login column to Users table for tracking login activity
ALTER TABLE Users ADD COLUMN last_login DATETIME NULL AFTER password_hash;

-- Add index for better performance on last_login queries
CREATE INDEX idx_last_login ON Users(last_login);
