<?php
/**
 * Setup Favorites Table
 * Allows community members to save favorite artists
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'cultural_platform';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Create favorites table if not exists
    $sql = "
    CREATE TABLE IF NOT EXISTS tbl_favorite_artists (
        favorite_id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        artist_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_artist (user_id, artist_id),
        FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE,
        FOREIGN KEY (artist_id) REFERENCES tbl_artists(artist_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $pdo->exec($sql);
    echo "✓ Favorites table created/verified successfully";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage();
}
?>
