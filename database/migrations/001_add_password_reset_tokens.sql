-- ============================================================
-- Migration: Add Password Reset Token Fields
-- Add password reset token and expiration fields to users table
-- ============================================================

ALTER TABLE users ADD COLUMN password_reset_token VARCHAR(64) NULL AFTER password_hash;
ALTER TABLE users ADD COLUMN password_reset_expires DATETIME NULL AFTER password_reset_token;

-- Create index for faster token lookups
CREATE INDEX idx_users_password_reset_token ON users(password_reset_token);

-- Optional: Add index for cleanup queries
CREATE INDEX idx_users_password_reset_expires ON users(password_reset_expires);
