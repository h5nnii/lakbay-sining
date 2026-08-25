<!-- Sidebar Navigation -->
<div class="sidebar bg-dark" style="background-color: #6B4F3A !important; min-height: 100vh; position: fixed; left: 0; top: 60px; width: 250px; overflow-y: auto; z-index: 1000;">
    <div class="sidebar-nav">
        <!-- Dashboard -->
        <a href="dashboard.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>
        
        <!-- User Management -->
        <a href="users.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'users.php') ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>User Management</span>
        </a>
        
        <!-- Artist Management -->
        <a href="artists.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'artists.php') ? 'active' : ''; ?>">
            <i class="fas fa-palette"></i>
            <span>Artist Management</span>
        </a>
        
        <!-- Artwork Management -->
        <a href="artworks.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'artworks.php') ? 'active' : ''; ?>">
            <i class="fas fa-image"></i>
            <span>Artwork Management</span>
        </a>
        
        <!-- Digital Archive -->
        <a href="archive.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'archive.php') ? 'active' : ''; ?>">
            <i class="fas fa-archive"></i>
            <span>Digital Archive</span>
        </a>
        
        <!-- Events -->
        <a href="events.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'events.php') ? 'active' : ''; ?>">
            <i class="fas fa-calendar-alt"></i>
            <span>Events</span>
        </a>
        
        <!-- Feedback -->
        <a href="feedback.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'feedback.php') ? 'active' : ''; ?>">
            <i class="fas fa-comments"></i>
            <span>Feedback</span>
        </a>
        
        <!-- Announcements -->
        <a href="announcements.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'announcements.php') ? 'active' : ''; ?>">
            <i class="fas fa-bullhorn"></i>
            <span>Announcements</span>
        </a>
        
        <!-- Reports -->
        <a href="reports.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'reports.php') ? 'active' : ''; ?>">
            <i class="fas fa-file-alt"></i>
            <span>Reports</span>
        </a>
        
        <!-- Audit Logs -->
        <a href="audit_logs.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'audit_logs.php') ? 'active' : ''; ?>">
            <i class="fas fa-history"></i>
            <span>Audit Logs</span>
        </a>
        
        <!-- Settings -->
        <a href="settings.php" class="sidebar-item <?php echo (basename($_SERVER['PHP_SELF']) === 'settings.php') ? 'active' : ''; ?>">
            <i class="fas fa-sliders-h"></i>
            <span>Settings</span>
        </a>
    </div>
</div>

<style>
.sidebar {
    padding: 0;
}

.sidebar-nav {
    padding: 1rem 0;
}

.sidebar-item {
    display: flex;
    align-items: center;
    padding: 1rem 1.5rem;
    color: #D2B48C;
    text-decoration: none;
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}

.sidebar-item:hover {
    background-color: rgba(200, 161, 101, 0.1);
    color: #C8A165;
    border-left-color: #C8A165;
}

.sidebar-item.active {
    background-color: rgba(200, 161, 101, 0.2);
    color: #C8A165;
    border-left-color: #C8A165;
    font-weight: 600;
}

.sidebar-item i {
    width: 24px;
    margin-right: 1rem;
    text-align: center;
}

/* Scrollbar styling */
.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(200, 161, 101, 0.1);
}

.sidebar::-webkit-scrollbar-thumb {
    background: #C8A165;
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: #D2B48C;
}
</style>