<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/ArtistDirectory.php';
require_once __DIR__ . '/models/Favorites.php';

$artistId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($artistId <= 0) {
    header('Location: artist_directory.php');
    exit;
}

$artistDir = new ArtistDirectory();
$favoritesModel = new Favorites();

// Get artist profile
$profileResult = $artistDir->getArtistProfile($artistId);
if (!$profileResult['success']) {
    header('Location: artist_directory.php');
    exit;
}

$artist = $profileResult['data'];

// Get artist's featured works
$worksResult = $artistDir->getArtistFeaturedWorks($artistId, 6);
$featuredWorks = $worksResult['data'] ?? [];

// Get artist's portfolio
$portfolioResult = $artistDir->getArtistPortfolio($artistId, 6);
$portfolio = $portfolioResult['data'] ?? [];

// Get cultural contributions
$contributionsResult = $artistDir->getArtistContributions($artistId, 5);
$contributions = $contributionsResult['data'] ?? [];

// Get events
$eventsResult = $artistDir->getArtistEvents($artistId, 5);
$events = $eventsResult['data'] ?? [];

// Get statistics
$statsResult = $artistDir->getArtistStats($artistId);
$stats = $statsResult['data'] ?? [];

// Check if user has favorited this artist
$isFavorited = false;
if (isset($_SESSION['user_id'])) {
    $isFavorited = $favoritesModel->isFavorited($_SESSION['user_id'], $artistId);
}

// Handle favorite toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }

    if ($_POST['action'] === 'toggle_favorite') {
        if ($isFavorited) {
            $favoritesModel->removeFavorite($_SESSION['user_id'], $artistId);
            $isFavorited = false;
        } else {
            $favoritesModel->addFavorite($_SESSION['user_id'], $artistId);
            $isFavorited = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($artist['full_name']); ?> - Artist Profile</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
    <style>
        .artist-hero {
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
            color: white;
            padding: 3rem 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 2rem;
            align-items: start;
        }

        .artist-avatar {
            width: 200px;
            height: 200px;
            border-radius: 12px;
            overflow: hidden;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .artist-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .artist-header-info h1 {
            margin: 0 0 0.5rem 0;
            font-size: 2rem;
        }

        .artist-header-info .specialization {
            color: var(--color-accent);
            font-size: 1.1rem;
            margin-bottom: 1rem;
        }

        .artist-bio {
            line-height: 1.6;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
        }

        .artist-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn-favorite {
            background: var(--color-accent);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-favorite:hover {
            background: #f0a000;
        }

        .btn-favorite.favorited {
            background: #e74c3c;
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }

        .stat-box {
            background: rgba(255,255,255,0.1);
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
        }

        .stat-label {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .contact-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .contact-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgba(255,255,255,0.2);
            border-radius: 6px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .contact-link:hover {
            background: rgba(255,255,255,0.3);
        }

        .section {
            margin: 3rem 0;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--color-primary-dark);
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--color-accent);
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .gallery-item {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .gallery-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.15);
        }

        .gallery-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .gallery-info {
            padding: 1rem;
            background: white;
        }

        .gallery-info h4 {
            margin: 0 0 0.5rem 0;
            color: var(--color-primary-dark);
        }

        .gallery-info .category {
            color: var(--color-accent);
            font-size: 0.85rem;
        }

        .contribution-item,
        .event-item {
            background: var(--color-light);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--color-accent);
        }

        .contribution-item h4,
        .event-item h4 {
            margin: 0 0 0.5rem 0;
            color: var(--color-primary-dark);
        }

        .contribution-item p,
        .event-item p {
            margin: 0.5rem 0;
            color: #666;
        }

        .event-date {
            color: var(--color-accent);
            font-weight: 600;
            font-size: 0.9rem;
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #999;
            background: var(--color-light);
            border-radius: 8px;
        }

        @media (max-width: 768px) {
            .artist-hero {
                grid-template-columns: 1fr;
            }

            .artist-avatar {
                width: 150px;
                height: 150px;
            }
        }
    </style>
</head>
<body>
    <div class="layout">
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php include __DIR__ . '/views/sidebar.php'; ?>
        <?php endif; ?>

        <div class="main-content" style="padding: 0;">
            <!-- Artist Hero Section -->
            <div class="artist-hero">
                    <div class="artist-avatar">
                        <?php if (!empty($artist['profile_picture'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($artist['profile_picture']); ?>" 
                                 alt="<?php echo htmlspecialchars($artist['full_name']); ?>">
                        <?php else: ?>
                            <span style="font-size: 3rem;">🎨</span>
                        <?php endif; ?>
                    </div>

                    <div class="artist-header-info">
                        <h1>
                            <?php echo htmlspecialchars($artist['full_name']); ?>
                            <?php if ($artist['verification_status'] === 'Verified'): ?>
                                <span style="font-size: 0.8rem; background: rgba(255,255,255,0.3); padding: 0.25rem 0.75rem; border-radius: 12px; margin-left: 0.5rem;">✓ Verified Artist</span>
                            <?php endif; ?>
                        </h1>

                        <?php if (!empty($artist['artistic_specialization'])): ?>
                            <div class="specialization">
                                <?php echo htmlspecialchars($artist['artistic_specialization']); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($artist['biography'])): ?>
                            <div class="artist-bio">
                                <?php echo nl2br(htmlspecialchars($artist['biography'])); ?>
                            </div>
                        <?php endif; ?>

                        <div class="artist-actions">
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="toggle_favorite">
                                    <button type="submit" class="btn-favorite <?php echo $isFavorited ? 'favorited' : ''; ?>">
                                        <?php echo $isFavorited ? '❤ Remove from Favorites' : '🤍 Add to Favorites'; ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="<?php echo BASE_URL; ?>index.php" class="btn-favorite" style="text-decoration: none; display: inline-block;">
                                    🤍 Add to Favorites
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Statistics -->
                        <div class="stats-row">
                            <div class="stat-box">
                                <div class="stat-number"><?php echo $stats['total_artworks'] ?? 0; ?></div>
                                <div class="stat-label">Artworks</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-number"><?php echo $stats['total_contributions'] ?? 0; ?></div>
                                <div class="stat-label">Contributions</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-number"><?php echo $stats['total_exhibitions'] ?? 0; ?></div>
                                <div class="stat-label">Exhibitions</div>
                            </div>
                        </div>

                        <!-- Contact Links -->
                        <div class="contact-links">
                            <?php if (!empty($artist['facebook_link'])): ?>
                                <a href="<?php echo htmlspecialchars($artist['facebook_link']); ?>" target="_blank" class="contact-link">
                                    f Facebook
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($artist['instagram_link'])): ?>
                                <a href="<?php echo htmlspecialchars($artist['instagram_link']); ?>" target="_blank" class="contact-link">
                                    📷 Instagram
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($artist['website_link'])): ?>
                                <a href="<?php echo htmlspecialchars($artist['website_link']); ?>" target="_blank" class="contact-link">
                                    🌐 Website
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($artist['contact_number'])): ?>
                                <a href="tel:<?php echo htmlspecialchars($artist['contact_number']); ?>" class="contact-link">
                                    📞 <?php echo htmlspecialchars($artist['contact_number']); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div style="padding: 0 2rem;">
                    <!-- Featured Artworks Section -->
                    <?php if (!empty($featuredWorks)): ?>
                        <div class="section">
                            <h2 class="section-title">🖼 Featured Artworks</h2>
                            <div class="gallery-grid">
                                <?php foreach ($featuredWorks as $work): ?>
                                    <div class="gallery-item">
                                            <img src="<?php echo htmlspecialchars($work['image_path']); ?>" 
                                             alt="<?php echo htmlspecialchars($work['title']); ?>">
                                        <div class="gallery-info">
                                            <h4><?php echo htmlspecialchars($work['title']); ?></h4>
                                            <?php if (!empty($work['category_name'])): ?>
                                                <div class="category"><?php echo htmlspecialchars($work['category_name']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Full Portfolio -->
                    <?php if (!empty($portfolio)): ?>
                        <div class="section">
                            <h2 class="section-title">🎨 Complete Portfolio</h2>
                            <div class="gallery-grid">
                                <?php foreach ($portfolio as $work): ?>
                                    <div class="gallery-item">
                                        <img src="<?php echo htmlspecialchars($work['image_path']); ?>" 
                                             alt="<?php echo htmlspecialchars($work['title']); ?>">
                                        <div class="gallery-info">
                                            <h4><?php echo htmlspecialchars($work['title']); ?></h4>
                                            <?php if (!empty($work['category_name'])): ?>
                                                <div class="category"><?php echo htmlspecialchars($work['category_name']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Cultural Contributions -->
                    <?php if (!empty($contributions)): ?>
                        <div class="section">
                            <h2 class="section-title">📚 Cultural Contributions</h2>
                            <?php foreach ($contributions as $contribution): ?>
                                <div class="contribution-item">
                                    <h4><?php echo htmlspecialchars($contribution['title']); ?></h4>
                                    <div style="color: var(--color-accent); font-size: 0.85rem;">
                                        <?php echo htmlspecialchars($contribution['contribution_type']); ?>
                                    </div>
                                    <p><?php echo htmlspecialchars($contribution['description']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="section">
                            <h2 class="section-title">📚 Cultural Contributions</h2>
                            <div class="empty-state">
                                <p>No cultural contributions yet.</p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Event Participation -->
                    <?php if (!empty($events)): ?>
                        <div class="section">
                            <h2 class="section-title">🎭 Exhibition & Event Participation</h2>
                            <?php foreach ($events as $event): ?>
                                <div class="event-item">
                                    <h4><?php echo htmlspecialchars($event['event_name']); ?></h4>
                                    <div class="event-date">
                                        📅 <?php echo date('F d, Y', strtotime($event['event_date'])); ?>
                                    </div>
                                    <p><strong>📍 Location:</strong> <?php echo htmlspecialchars($event['location']); ?></p>
                                    <p><?php echo htmlspecialchars($event['description']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="section">
                            <h2 class="section-title">🎭 Exhibition & Event Participation</h2>
                            <div class="empty-state">
                                <p>No exhibition or event participation recorded yet.</p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Back Link -->
                    <div style="margin: 3rem 0; text-align: center;">
                        <a href="artist_directory.php" style="color: var(--color-primary); text-decoration: none; font-weight: 600;">
                            ← Back to Artist Directory
                        </a>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <footer>
                <p>&copy; 2024 Cultural Preservation Platform. All rights reserved.</p>
            </footer>
</body>
</html>
