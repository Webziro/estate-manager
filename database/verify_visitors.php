<?php
require_once __DIR__ . '/../config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    if (!$conn) {
        die("Database connection failed");
    }
    
    // Read and execute the SQL file
    $sql = file_get_contents(__DIR__ . '/check_visitors_table.sql');
    $conn->exec($sql);
    
    // Verify the table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'visitors'");
    if ($stmt->rowCount() > 0) {
        echo "Visitors table exists and is properly structured.\n";
        
        // Show table structure
        $stmt = $conn->query("DESCRIBE visitors");
        echo "\nTable structure:\n";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            print_r($row);
        }
    } else {
        echo "Error: Visitors table was not created successfully.\n";
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
?> 