<?php
/**
 * Sidebar Navigation Component
 */

$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>

<div class="sidebar">
    <div class="sidebar-brand">
        <h2>🎨 Cultural Preservation</h2>
        <p>Community Portal</p>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-menu-item">
            <a href="<?php echo BASE_URL; ?>dashboard.php" 
               class="sidebar-menu-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">
                <span class="sidebar-menu-icon">📊</span>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="sidebar-menu-item">
            <a href="<?php echo BASE_URL; ?>gallery.php" 
               class="sidebar-menu-link <?php echo $current_page === 'gallery' ? 'active' : ''; ?>">
                <span class="sidebar-menu-icon">🎨</span>
                <span>Artwork Gallery</span>
            </a>
        </li>

        <li class="sidebar-menu-item">
            <a href="<?php echo BASE_URL; ?>artist_directory.php" 
               class="sidebar-menu-link <?php echo $current_page === 'artist_directory' ? 'active' : ''; ?>">
                <span class="sidebar-menu-icon">👥</span>
                <span>Artists</span>
            </a>
        </li>

        <li class="sidebar-menu-item">
            <a href="<?php echo BASE_URL; ?>digital_archive.php" 
               class="sidebar-menu-link <?php echo $current_page === 'digital_archive' ? 'active' : ''; ?>">
                <span class="sidebar-menu-icon">📚</span>
                <span>Cultural Archive</span>
            </a>
        </li>

        <li class="sidebar-menu-item">
            <a href="<?php echo BASE_URL; ?>favorites.php" 
               class="sidebar-menu-link <?php echo $current_page === 'favorites' ? 'active' : ''; ?>">
                <span class="sidebar-menu-icon">❤️</span>
                <span>Favorites</span>
            </a>
        </li>

        <li class="sidebar-menu-item">
            <a href="<?php echo BASE_URL; ?>events.php" 
               class="sidebar-menu-link <?php echo $current_page === 'events' ? 'active' : ''; ?>">
                <span class="sidebar-menu-icon">📅</span>
                <span>Events</span>
            </a>
        </li>

        <li class="sidebar-menu-item">
            <a href="<?php echo BASE_URL; ?>feedback.php" 
               class="sidebar-menu-link <?php echo $current_page === 'feedback' ? 'active' : ''; ?>">
                <span class="sidebar-menu-icon">💬</span>
                <span>Feedback</span>
            </a>
        </li>

        <li class="sidebar-menu-item">
            <a href="<?php echo BASE_URL; ?>notifications.php" 
               class="sidebar-menu-link <?php echo $current_page === 'notifications' ? 'active' : ''; ?>">
                <span class="sidebar-menu-icon">🔔</span>
                <span>Notifications</span>
            </a>
        </li>

        <li class="sidebar-menu-item">
            <a href="<?php echo BASE_URL; ?>profile.php" 
               class="sidebar-menu-link <?php echo $current_page === 'profile' ? 'active' : ''; ?>">
                <span class="sidebar-menu-icon">👤</span>
                <span>Profile</span>
            </a>
        </li>

        <li class="sidebar-menu-item">
            <a href="<?php echo BASE_URL; ?>settings.php" 
               class="sidebar-menu-link <?php echo $current_page === 'settings' ? 'active' : ''; ?>">
                <span class="sidebar-menu-icon">⚙️</span>
                <span>Settings</span>
            </a>
        </li>

        <li class="sidebar-menu-item" style="border-top: 1px solid rgba(255,255,255,0.1); margin-top: 1rem; padding-top: 1rem;">
            <a href="<?php echo BASE_URL; ?>logout.php" class="sidebar-menu-link">
                <span class="sidebar-menu-icon">🚪</span>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</div>
