<?php
/**
 * Artist Dashboard — SAN JUAN Cultural Art Hub
 */
$pageTitle = 'Dashboard';
require_once 'header.php';

$stats         = $portal->getArtistStats($artistId);
$recentArtworks = $portal->getArtistArtworks($artistId, '', '', 0, 1, 6, true)['artworks'];
$upcomingEvents = $portal->getUpcomingEvents(3);
$announcements  = $portal->getAnnouncements(3);
$notifications  = $portal->getNotifications($_SESSION['user_id'], 5);
?>

<!-- Welcome Banner -->
<div class="ap-welcome">
    <div class="ap-welcome-content">
        <h2>Welcome back, <?php echo $artistName; ?>!</h2>
        <p>Preserving and celebrating the artistic heritage of San Juan, Batangas.</p>
        <span class="ap-welcome-badge">
            <i class="fas fa-circle-check"></i> Verified Artist
        </span>
    </div>
</div>

<!-- Stats Row -->
<div class="ap-stats-grid">
    <div class="ap-stat-card s-total">
        <div class="ap-stat-icon"><i class="fas fa-images"></i></div>
        <div class="ap-stat-value"><?php echo $stats['total']; ?></div>
        <div class="ap-stat-label">Total Artworks</div>
    </div>
    <div class="ap-stat-card s-pending">
        <div class="ap-stat-icon"><i class="fas fa-hourglass-half"></i></div>
        <div class="ap-stat-value"><?php echo $stats['pending']; ?></div>
        <div class="ap-stat-label">Pending Review</div>
    </div>
    <div class="ap-stat-card s-approved">
        <div class="ap-stat-icon"><i class="fas fa-circle-check"></i></div>
        <div class="ap-stat-value"><?php echo $stats['approved']; ?></div>
        <div class="ap-stat-label">Approved</div>
    </div>
    <div class="ap-stat-card s-featured">
        <div class="ap-stat-icon"><i class="fas fa-star"></i></div>
        <div class="ap-stat-value"><?php echo $stats['featured']; ?></div>
        <div class="ap-stat-label">Featured</div>
    </div>
</div>

<!-- Quick Actions -->
<div class="ap-card mb-3">
    <div class="ap-card-header">
        <div class="ap-card-title"><i class="fas fa-bolt"></i> Quick Actions</div>
    </div>
    <div class="ap-card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:1rem;">
            <a href="upload-artwork.php" class="btn btn-gold btn-block" style="flex-direction:column;padding:1.1rem;gap:0.5rem;">
                <i class="fas fa-cloud-arrow-up" style="font-size:1.5rem;"></i>
                <span>Upload Artwork</span>
            </a>
            <a href="portfolio.php" class="btn btn-primary btn-block" style="flex-direction:column;padding:1.1rem;gap:0.5rem;">
                <i class="fas fa-images" style="font-size:1.5rem;"></i>
                <span>My Portfolio</span>
            </a>
            <a href="profile.php" class="btn btn-outline btn-block" style="flex-direction:column;padding:1.1rem;gap:0.5rem;">
                <i class="fas fa-user-edit" style="font-size:1.5rem;"></i>
                <span>Edit Profile</span>
            </a>
            <a href="events.php" class="btn btn-info btn-block" style="flex-direction:column;padding:1.1rem;gap:0.5rem;">
                <i class="fas fa-calendar-days" style="font-size:1.5rem;"></i>
                <span>View Events</span>
            </a>
            <a href="notifications.php" class="btn btn-secondary btn-block" style="flex-direction:column;padding:1.1rem;gap:0.5rem;position:relative;">
                <i class="fas fa-bell" style="font-size:1.5rem;"></i>
                <span>Notifications</span>
                <?php if ($unreadCount > 0): ?>
                    <span style="position:absolute;top:0.5rem;right:0.5rem;" class="badge badge-pending"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>
</div>

<!-- Two-column layout -->
<div class="two-col">

    <!-- Recent Artworks -->
    <div class="ap-card">
        <div class="ap-card-header">
            <div class="ap-card-title"><i class="fas fa-images"></i> Recent Artworks</div>
            <a href="portfolio.php" class="btn btn-sm btn-gold">View All</a>
        </div>
        <div class="ap-card-body p-0">
            <?php if (!empty($recentArtworks)): ?>
                <div class="table-wrap">
                    <table class="ap-table">
                        <thead>
                            <tr><th>Artwork</th><th>Category</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentArtworks as $aw): ?>
                            <tr>
                                <td>
                                    <div class="flex items-center gap-1">
                                        <div style="width:36px;height:36px;border-radius:6px;overflow:hidden;background:var(--parchment);flex-shrink:0;">
                                            <?php if (!empty($aw['image_url'])): ?>
                                                <img src="<?php echo BASE_URL . ltrim(htmlspecialchars($aw['image_url']),'/'); ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
                                            <?php else: ?>
                                                <div class="flex-center" style="height:100%;color:var(--text-muted);font-size:0.9rem;"><i class="fas fa-image"></i></div>
                                            <?php endif; ?>
                                        </div>
                                        <span class="fw-600 text-brown text-sm"><?php echo htmlspecialchars(mb_strimwidth($aw['title'],0,28,'…')); ?></span>
                                    </div>
                                </td>
                                <td class="text-xs text-muted"><?php echo htmlspecialchars($aw['category_name'] ?? '—'); ?></td>
                                <td>
                                    <?php
                                    $s = $aw['status'];
                                    $cls = ($s === 'Approved' || $s === 'Featured') ? 'badge-approved' : ($s === 'Pending' ? 'badge-pending' : 'badge-featured');
                                    ?>
                                    <span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($s); ?></span>
                                </td>
                                <td class="text-xs text-muted"><?php echo date('M j, Y', strtotime($aw['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="ap-empty">
                    <div class="ap-empty-icon"><i class="fas fa-images"></i></div>
                    <div class="ap-empty-title">No artworks yet</div>
                    <div class="ap-empty-text">Start uploading your artworks to showcase your talent.</div>
                    <a href="upload-artwork.php" class="btn btn-gold"><i class="fas fa-plus"></i> Upload First Artwork</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right: Notifications + Announcements -->
    <div>
        <!-- Notifications -->
        <div class="ap-card" style="margin-bottom:1.25rem;">
            <div class="ap-card-header">
                <div class="ap-card-title"><i class="fas fa-bell"></i> Recent Notifications</div>
                <a href="notifications.php" class="btn btn-sm btn-secondary">All</a>
            </div>
            <div class="ap-card-body p-0">
                <?php if (!empty($notifications)): ?>
                    <?php foreach ($notifications as $n):
                        $tClass = match($n['type'] ?? 'system') {
                            'artwork_approved' => 't-approved',
                            'artwork_rejected' => 't-rejected',
                            'event'            => 't-event',
                            'announcement'     => 't-announce',
                            default            => 't-system',
                        };
                        $tIcon = match($n['type'] ?? 'system') {
                            'artwork_approved' => 'fa-check',
                            'artwork_rejected' => 'fa-xmark',
                            'event'            => 'fa-calendar',
                            'announcement'     => 'fa-bullhorn',
                            default            => 'fa-bell',
                        };
                    ?>
                    <div class="ap-notif-item <?php echo $n['is_read'] ? '' : 'unread'; ?>">
                        <div class="ap-notif-icon <?php echo $tClass; ?>"><i class="fas <?php echo $tIcon; ?>"></i></div>
                        <div>
                            <div class="ap-notif-title"><?php echo htmlspecialchars($n['title']); ?></div>
                            <div class="ap-notif-time"><?php echo date('M j, g:i a', strtotime($n['created_at'])); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="ap-empty" style="padding:1.5rem;">
                        <div class="ap-empty-icon" style="font-size:2rem;margin-bottom:0.5rem;"><i class="fas fa-bell-slash"></i></div>
                        <div class="ap-empty-text mb-0">No notifications yet</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Announcements -->
        <div class="ap-card">
            <div class="ap-card-header">
                <div class="ap-card-title"><i class="fas fa-bullhorn"></i> Cultural Announcements</div>
            </div>
            <div class="ap-card-body p-0">
                <?php if (!empty($announcements)): ?>
                    <?php foreach ($announcements as $ann): ?>
                    <div style="padding:0.9rem 1.25rem;border-bottom:1px solid rgba(200,161,101,0.1);">
                        <div class="fw-600 text-sm text-brown" style="margin-bottom:0.2rem;"><?php echo htmlspecialchars($ann['title']); ?></div>
                        <div class="text-xs text-muted"><?php echo htmlspecialchars(mb_strimwidth($ann['content'],0,100,'…')); ?></div>
                        <div class="text-xs text-muted" style="margin-top:0.25rem;"><i class="fas fa-clock"></i> <?php echo date('M j, Y', strtotime($ann['created_at'])); ?></div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="ap-empty" style="padding:1.5rem;">
                        <div class="ap-empty-text mb-0">No announcements at this time</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Upcoming Events -->
<?php if (!empty($upcomingEvents)): ?>
<div class="ap-card">
    <div class="ap-card-header">
        <div class="ap-card-title"><i class="fas fa-calendar-days"></i> Upcoming Events</div>
        <a href="events.php" class="btn btn-sm btn-gold">See All Events</a>
    </div>
    <div class="ap-card-body">
        <div class="ap-events-grid">
            <?php foreach ($upcomingEvents as $ev): ?>
            <div class="ap-event-card">
                <div class="ap-event-head">
                    <div class="ap-event-date-tag">
                        <span class="mo"><?php echo date('M', strtotime($ev['event_date'])); ?></span>
                        <span class="dy"><?php echo date('j', strtotime($ev['event_date'])); ?></span>
                    </div>
                    <h4><?php echo htmlspecialchars($ev['event_name']); ?></h4>
                </div>
                <div class="ap-event-body">
                    <?php if (!empty($ev['venue'])): ?>
                        <div class="ap-event-info"><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($ev['venue']); ?></div>
                    <?php endif; ?>
                    <div class="ap-event-info"><i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($ev['event_date'])); ?></div>
                    <p class="text-xs text-muted mt-1 mb-0"><?php echo htmlspecialchars(mb_strimwidth($ev['description']??'',0,80,'…')); ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
