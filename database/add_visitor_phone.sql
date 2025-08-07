-- Add visitor_phone column to visitors table if it doesn't exist
ALTER TABLE visitors ADD COLUMN IF NOT EXISTS visitor_phone VARCHAR(20) NOT NULL AFTER visitor_name; 