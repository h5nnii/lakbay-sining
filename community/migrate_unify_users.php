<?php
/**
 * Database Migration - Unify User/Artist System
 * Synchronizes tbl_artists across Community Portal and Artist Portal
 * Run this once to update the database schema
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'cultural_platform';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<h2>Database Migration - Unifying User System</h2>";
    echo "<p>Syncing tbl_artists table across all portals...</p>";
    echo "<hr>";
    
    // Check if columns exist before adding them
    $queries = [
        // Add artistic_specialization if missing
        "ALTER TABLE tbl_artists ADD COLUMN artistic_specialization VARCHAR(100) AFTER biography;",
        
        // Add profile_picture if missing
        "ALTER TABLE tbl_artists ADD COLUMN profile_picture VARCHAR(255) AFTER artistic_specialization;",
        
        // Add contact_number if missing
        "ALTER TABLE tbl_artists ADD COLUMN contact_number VARCHAR(20) AFTER profile_picture;",
        
        // Add address if missing
        "ALTER TABLE tbl_artists ADD COLUMN address TEXT AFTER contact_number;",
        
        // Add social media links if missing
        "ALTER TABLE tbl_artists ADD COLUMN facebook_link VARCHAR(255) AFTER address;",
        "ALTER TABLE tbl_artists ADD COLUMN instagram_link VARCHAR(255) AFTER facebook_link;",
        "ALTER TABLE tbl_artists ADD COLUMN website_link VARCHAR(255) AFTER instagram_link;",
        
        // Add interests field for community members
        "ALTER TABLE tbl_artists ADD COLUMN interests TEXT AFTER website_link;",
        
        // Add bio field (for compatibility with community portal)
        "ALTER TABLE tbl_artists ADD COLUMN bio TEXT AFTER interests;",
        
        // Create index on user_id for faster lookups
        "CREATE INDEX IF NOT EXISTS idx_user_id ON tbl_artists(user_id);"
    ];
    
    $skipped = 0;
    $executed = 0;
    
    foreach ($queries as $query) {
        try {
            $pdo->exec($query);
            echo "<p style='color: green;'>✓ Executed: " . trim(substr($query, 0, 80)) . "...</p>";
            $executed++;
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false || 
                strpos($e->getMessage(), 'already exists') !== false) {
                echo "<p style='color: orange;'>⚠ Skipped (already exists): " . trim(substr($query, 0, 60)) . "...</p>";
                $skipped++;
            } else {
                throw $e;
            }
        }
    }
    
    echo "<hr>";
    echo "<p><strong>Migration Summary:</strong></p>";
    echo "<p>Executed: $executed queries</p>";
    echo "<p>Skipped: $skipped queries (columns already exist)</p>";
    
    // Verify the table structure
    echo "<hr>";
    echo "<h3>Updated tbl_artists Structure:</h3>";
    $columns = $pdo->query("DESCRIBE tbl_artists;")->fetchAll();
    echo "<table border='1' cellpadding='10' cellspacing='0'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . $col['Field'] . "</td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . $col['Key'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    echo "<p style='color: green;'><strong>✓ Migration completed successfully!</strong></p>";
    echo "<p>The tbl_artists table is now unified and compatible with both Community Portal and Artist Portal.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
