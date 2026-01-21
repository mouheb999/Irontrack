<?php
// Database update script
require_once 'db.php';

try {
    // Add missing columns to users table
    $pdo->exec("ALTER TABLE users 
                ADD COLUMN IF NOT EXISTS avatar VARCHAR(255),
                ADD COLUMN IF NOT EXISTS bio TEXT,
                ADD COLUMN IF NOT EXISTS birthdate DATE,
                ADD COLUMN IF NOT EXISTS settings TEXT");
    
    echo "Database updated successfully!";
} catch (PDOException $e) {
    echo "Error updating database: " . $e->getMessage();
}
?>
