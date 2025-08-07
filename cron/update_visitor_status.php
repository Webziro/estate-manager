<?php
require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    // Update expired visitors
    $stmt = $conn->prepare("
        UPDATE visitors 
        SET status = 'expired' 
        WHERE status = 'active' 
        AND end_time < NOW()
    ");
    $stmt->execute();
    
    echo "Visitor status update completed successfully.\n";
} catch (PDOException $e) {
    echo "Error updating visitor status: " . $e->getMessage() . "\n";
} 