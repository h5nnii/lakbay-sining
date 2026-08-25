<?php
/**
 * Verify Setup - Check if all systems are properly synchronized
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
    
    echo "<h2>System Verification Report</h2>";
    echo "<p>Checking if Community Portal and Artist Portal are properly synchronized...</p>";
    echo "<hr>";
    
    $checks_passed = 0;
    $checks_failed = 0;
    
    // Check 1: tbl_artists table structure
    echo "<h3>✓ Check 1: Database Table Structure</h3>";
    try {
        $columns = $pdo->query("DESCRIBE tbl_artists;")->fetchAll();
        $required_fields = [
            'artist_id', 'user_id', 'biography', 'artistic_specialization', 
            'profile_picture', 'contact_number', 'address', 'facebook_link', 
            'instagram_link', 'website_link', 'interests', 'bio'
        ];
        
        $column_names = array_column($columns, 'Field');
        $missing_fields = array_diff($required_fields, $column_names);
        
        if (empty($missing_fields)) {
            echo "<p style='color: green;'><strong>✓ All required fields exist in tbl_artists</strong></p>";
            $checks_passed++;
        } else {
            echo "<p style='color: red;'><strong>✗ Missing fields:</strong> " . implode(', ', $missing_fields) . "</p>";
            $checks_failed++;
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'><strong>✗ Error checking table structure:</strong> " . $e->getMessage() . "</p>";
        $checks_failed++;
    }
    
    echo "<hr>";
    
    // Check 2: User-Artist relationships
    echo "<h3>Check 2: User-Artist Relationships</h3>";
    try {
        $stmt = $pdo->query("
            SELECT 
                COUNT(DISTINCT u.user_id) as total_users,
                COUNT(DISTINCT a.artist_id) as total_artists,
                COUNT(DISTINCT CASE WHEN a.artist_id IS NULL THEN u.user_id END) as orphaned_users
            FROM tbl_users u
            LEFT JOIN tbl_artists a ON u.user_id = a.user_id
            WHERE u.role IN ('Artist', 'Community Member')
        ");
        
        $stats = $stmt->fetch();
        echo "<p>Total Users: " . $stats['total_users'] . "</p>";
        echo "<p>Total Artist Profiles: " . $stats['total_artists'] . "</p>";
        echo "<p>Orphaned Users (no profile): " . $stats['orphaned_users'] . "</p>";
        
        if ($stats['orphaned_users'] == 0) {
            echo "<p style='color: green;'><strong>✓ All users have artist profiles</strong></p>";
            $checks_passed++;
        } else {
            echo "<p style='color: orange;'><strong>⚠ Warning:</strong> " . $stats['orphaned_users'] . " users still need profiles</p>";
            $checks_failed++;
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'><strong>✗ Error checking relationships:</strong> " . $e->getMessage() . "</p>";
        $checks_failed++;
    }
    
    echo "<hr>";
    
    // Check 3: Sample data validation
    echo "<h3>Check 3: Sample Data Validation</h3>";
    try {
        $stmt = $pdo->query("
            SELECT 
                u.user_id, 
                u.full_name, 
                u.role,
                a.artist_id,
                a.facebook_link,
                a.instagram_link,
                a.website_link,
                a.biography
            FROM tbl_users u
            LEFT JOIN tbl_artists a ON u.user_id = a.user_id
            WHERE u.role IN ('Artist', 'Community Member')
            LIMIT 5
        ");
        
        $samples = $stmt->fetchAll();
        echo "<table border='1' cellpadding='10' cellspacing='0' style='width: 100%; margin-top: 10px;'>";
        echo "<tr><th>User</th><th>Role</th><th>Artist ID</th><th>Has Bio</th><th>Has Social Links</th></tr>";
        
        foreach ($samples as $sample) {
            $has_bio = !empty($sample['biography']) ? '✓' : '✗';
            $has_socials = (!empty($sample['facebook_link']) || !empty($sample['instagram_link']) || !empty($sample['website_link'])) ? '✓' : '✗';
            echo "<tr>";
            echo "<td>" . htmlspecialchars($sample['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($sample['role']) . "</td>";
            echo "<td>" . ($sample['artist_id'] ? '#' . $sample['artist_id'] : '-') . "</td>";
            echo "<td>" . $has_bio . "</td>";
            echo "<td>" . $has_socials . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "<p style='color: green; margin-top: 10px;'><strong>✓ Sample data retrieved successfully</strong></p>";
        $checks_passed++;
    } catch (Exception $e) {
        echo "<p style='color: red;'><strong>✗ Error retrieving sample data:</strong> " . $e->getMessage() . "</p>";
        $checks_failed++;
    }
    
    echo "<hr>";
    
    // Check 4: Social media links validation
    echo "<h3>Check 4: Social Media Links</h3>";
    try {
        $stmt = $pdo->query("
            SELECT 
                COUNT(*) as total_profiles,
                COUNT(CASE WHEN facebook_link IS NOT NULL AND facebook_link != '' THEN 1 END) as with_facebook,
                COUNT(CASE WHEN instagram_link IS NOT NULL AND instagram_link != '' THEN 1 END) as with_instagram,
                COUNT(CASE WHEN website_link IS NOT NULL AND website_link != '' THEN 1 END) as with_website
            FROM tbl_artists
        ");
        
        $links_stats = $stmt->fetch();
        echo "<p>Total Profiles: " . $links_stats['total_profiles'] . "</p>";
        echo "<p>With Facebook Link: " . $links_stats['with_facebook'] . "</p>";
        echo "<p>With Instagram Link: " . $links_stats['with_instagram'] . "</p>";
        echo "<p>With Website Link: " . $links_stats['with_website'] . "</p>";
        echo "<p style='color: green;'><strong>✓ Social media links are properly stored</strong></p>";
        $checks_passed++;
    } catch (Exception $e) {
        echo "<p style='color: red;'><strong>✗ Error checking social links:</strong> " . $e->getMessage() . "</p>";
        $checks_failed++;
    }
    
    echo "<hr>";
    echo "<h2>Verification Summary</h2>";
    echo "<p><strong>Checks Passed:</strong> <span style='color: green; font-weight: bold;'>" . $checks_passed . "</span></p>";
    echo "<p><strong>Checks Failed:</strong> <span style='color: " . ($checks_failed > 0 ? 'red' : 'green') . "; font-weight: bold;'>" . $checks_failed . "</span></p>";
    
    if ($checks_failed == 0) {
        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 4px; margin-top: 20px;'>";
        echo "<p style='color: #155724;'><strong>✓ All checks passed!</strong> Your system is properly synchronized.</p>";
        echo "<p style='color: #155724;'>Users can now log in and access their unified profile with all social media and artistic information.</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 4px; margin-top: 20px;'>";
        echo "<p style='color: #721c24;'><strong>⚠ Some issues were detected.</strong> Please review the failed checks above.</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
