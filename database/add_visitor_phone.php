<?php
require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    // Check if the column exists
    $stmt = $conn->query("SHOW COLUMNS FROM visitors LIKE 'visitor_phone'");
    if ($stmt->rowCount() == 0) {
        // Add the column if it doesn't exist
        $conn->exec("ALTER TABLE visitors ADD COLUMN visitor_phone VARCHAR(20) NOT NULL AFTER visitor_name");
        echo "visitor_phone column added successfully.\n";
    } else {
        echo "visitor_phone column already exists.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
} 