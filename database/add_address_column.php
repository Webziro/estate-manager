<?php
require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    // Check if the phone column exists
    $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
    if ($stmt->rowCount() == 0) {
        // Add the phone column if it doesn't exist
        $conn->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) AFTER email");
        echo "phone column added successfully.\n";
    } else {
        echo "phone column already exists.\n";
    }
    
    // Check if the address column exists
    $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'address'");
    if ($stmt->rowCount() == 0) {
        // Add the address column if it doesn't exist
        $conn->exec("ALTER TABLE users ADD COLUMN address TEXT AFTER phone");
        echo "address column added successfully.\n";
    } else {
        echo "address column already exists.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
} 