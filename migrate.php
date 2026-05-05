<?php
/**
 * Database Migration Runner
 * Run this file once to update the database schema
 */

require_once __DIR__ . '/config.php';

try {
    $db = getDB();
    
    echo "<h2 style='color: #ff6b00; font-family: Arial;'>Running Database Migrations...</h2>";
    
    // Migration 1: Add phone column to admins table if it doesn't exist
    echo "<p>✓ Adding phone column to admins table...</p>";
    $db->exec("ALTER TABLE admins MODIFY COLUMN email VARCHAR(100) NOT NULL");
    $db->exec("ALTER TABLE admins ADD COLUMN IF NOT EXISTS phone VARCHAR(20)");
    $db->exec("ALTER TABLE admins ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    
    echo "<p style='color: green;'><strong>✓ Database migrations completed successfully!</strong></p>";
    echo "<p>You can now use the admin registration form with phone number field.</p>";
    echo "<p><a href='index.html' style='color: #ff6b00; text-decoration: none;'>← Go back to homepage</a></p>";
    
} catch (Exception $e) {
    echo "<h2 style='color: #ff6b6b; font-family: Arial;'>Migration Error</h2>";
    echo "<p style='color: #ff6b6b;'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>If the columns already exist, this is normal and you can safely ignore this error.</p>";
    echo "<p><a href='index.html' style='color: #ff6b00; text-decoration: none;'>← Go back to homepage</a></p>";
}
?>
