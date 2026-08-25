<?php
/**
 * Synchronize User Profiles - Unify tbl_artists across systems
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'cultural_platform';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<h2>User Profile Synchronization</h2>";
    echo "<p>Synchronizing user profiles across Community Portal and Artist Portal...</p>";
    echo "<hr>";
    
    // Find users without artist profiles
    echo "<p><strong>Finding orphaned user accounts...</strong></p>";
    $stmt = $pdo->query("
        SELECT u.user_id, u.full_name, u.role, u.status
        FROM tbl_users u
        LEFT JOIN tbl_artists a ON u.user_id = a.user_id
        WHERE a.artist_id IS NULL
        AND u.role IN ('Artist', 'Community Member')
    ");
    
    $orphanedUsers = $stmt->fetchAll();
    echo "<p>Found " . count($orphanedUsers) . " users without artist profiles.</p>";
    
    $syncCount = 0;
    
    foreach ($orphanedUsers as $user) {
        try {
            $insert = $pdo->prepare("
                INSERT INTO tbl_artists (user_id, created_at, updated_at)
                VALUES (?, NOW(), NOW())
            ");
            $insert->execute([$user['user_id']]);
            $syncCount++;
            echo "<p style='color: green;'>✓ Created profile for: " . htmlspecialchars($user['full_name']) . " (ID: {$user['user_id']})</p>";
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Failed for: " . htmlspecialchars($user['full_name']) . " - " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<hr>";
    
    // Verify all users now have profiles
    echo "<p><strong>Verifying synchronization...</strong></p>";
    $stmt = $pdo->query("
        SELECT 
            COUNT(u.user_id) as total_users,
            COUNT(a.artist_id) as total_profiles
        FROM tbl_users u
        LEFT JOIN tbl_artists a ON u.user_id = a.user_id
        WHERE u.role IN ('Artist', 'Community Member')
    ");
    
    $counts = $stmt->fetch();
    echo "<p>Total users: " . $counts['total_users'] . "</p>";
    echo "<p>Total profiles: " . $counts['total_profiles'] . "</p>";
    
    if ($counts['total_users'] == $counts['total_profiles']) {
        echo "<p style='color: green;'><strong>✓ Synchronization complete!</strong> All users now have artist profiles.</p>";
    } else {
        echo "<p style='color: orange;'><strong>⚠ Warning:</strong> Some users may still be missing profiles.</p>";
    }
    
    echo "<hr>";
    echo "<p style='color: green;'><strong>Summary:</strong></p>";
    echo "<p>Profiles created: $syncCount</p>";
    echo "<p>Profiles already existing: " . (count($orphanedUsers) > 0 ? 'checked' : 0) . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
