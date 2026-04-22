-- TravelMate Auth System — Schema Update
-- Run once to add new columns required for the auth features

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS activation_token VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS reset_otp VARCHAR(6) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS otp_expiry DATETIME DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) DEFAULT NULL;

-- Verify columns were added
SHOW COLUMNS FROM users;
