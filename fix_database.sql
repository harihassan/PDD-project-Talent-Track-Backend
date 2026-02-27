USE talent_track;

-- Add missing columns to 'users' table to fix "Column not found" error
ALTER TABLE users ADD COLUMN team VARCHAR(100);
ALTER TABLE users ADD COLUMN height INT;
ALTER TABLE users ADD COLUMN weight INT;
ALTER TABLE users ADD COLUMN bio TEXT;
ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255);
