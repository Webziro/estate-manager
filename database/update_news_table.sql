-- Update news table to include 'published' status
ALTER TABLE news MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'published') DEFAULT 'pending';
 
-- Update existing admin-created news to 'published' status
UPDATE news SET status = 'published' WHERE author_id IN (SELECT id FROM users WHERE role = 'admin'); 