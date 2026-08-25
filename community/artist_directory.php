<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/ArtistDirectory.php';

$artistDir = new ArtistDirectory();

// Get current page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Get search and filters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$specialization = isset($_GET['specialization']) ? $_GET['specialization'] : '';

// Build filters
$filters = [];
if (!empty($search)) {
    $filters['search'] = $search;
}
if (!empty($specialization)) {
    $filters['specialization'] = $specialization;
}

// Get artists
if (!empty($search)) {
    $result = $artistDir->searchArtists($search, $limit, $offset);
} else {
    $result = $artistDir->getAllArtists($limit, $offset, $filters);
}

$artists = $result['data'] ?? [];
$totalArtists = $artistDir->getTotalArtistCount();
$totalPages = ceil($totalArtists / $limit);

// Get available specializations from database
$specializations = [];
try {
    $db = getDB();
    $stmt = $db->query("SELECT DISTINCT artistic_specialization FROM tbl_artists WHERE artistic_specialization IS NOT NULL ORDER BY artistic_specialization");
    $specializations = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    // Silent fail
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artist Directory - Cultural Preservation Platform</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
    <style>
        .artist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }

        .artist-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .artist-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        .artist-image {
            width: 100%;
            height: 250px;
            background: var(--color-secondary);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .artist-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .artist-info {
            padding: 1.5rem;
        }

        .artist-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-primary-dark);
            margin-bottom: 0.5rem;
            cursor: pointer;
            text-decoration: none;
            display: block;
        }

        .artist-name:hover {
            color: var(--color-accent);
        }

        .specialization {
            color: var(--color-accent);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .bio-preview {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.4;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .artist-stats {
            display: flex;
            gap: 1rem;
            justify-content: space-between;
            padding-top: 1rem;
            border-top: 1px solid var(--color-border);
            font-size: 0.85rem;
            color: #999;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-weight: 600;
            color: var(--color-primary-dark);
            display: block;
        }

        .view-profile-btn {
            width: 100%;
            padding: 0.75rem;
            background: var(--color-primary);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-top: 1rem;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .view-profile-btn:hover {
            background: var(--color-primary-dark);
        }

        .filters-section {
            background: var(--color-light);
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }

        .search-box {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .search-box input {
            flex: 1;
            padding: 0.75rem;
            border: 1px solid var(--color-border);
            border-radius: 6px;
            font-size: 1rem;
        }

        .search-box button {
            padding: 0.75rem 1.5rem;
            background: var(--color-primary);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .filter-row {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-select {
            padding: 0.5rem 1rem;
            border: 1px solid var(--color-border);
            border-radius: 6px;
            background: white;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin: 3rem 0;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--color-border);
            border-radius: 4px;
            text-decoration: none;
            color: var(--color-primary-dark);
        }

        .pagination a:hover {
            background: var(--color-light);
        }

        .pagination .active {
            background: var(--color-primary);
            color: white;
            border-color: var(--color-primary);
        }

        .no-results {
            text-align: center;
            padding: 3rem 1rem;
            color: #999;
        }

        .verification-badge {
            display: inline-block;
            background: #27ae60;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            margin-left: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="layout">
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php include __DIR__ . '/views/sidebar.php'; ?>
        <?php endif; ?>

        <div class="main-content" style="padding: 0;">
            <div class="page-header">
                <h1>🎨 Artist Directory</h1>
                <p>Discover local artists and their cultural contributions</p>
            </div>
            </div>

            <div class="content-wrapper">
                <!-- Filters Section -->
                <div class="filters-section">
                    <form method="GET" action="">
                        <div class="search-box">
                            <input type="text" name="search" placeholder="Search by name, specialization, or bio..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit">🔍 Search</button>
                        </div>

                        <div class="filter-row">
                            <select name="specialization" class="filter-select" onchange="this.form.submit()">
                                <option value="">All Specializations</option>
                                <?php foreach ($specializations as $spec): ?>
                                    <option value="<?php echo htmlspecialchars($spec); ?>" 
                                            <?php echo ($specialization === $spec) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($spec); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <?php if (!empty($search) || !empty($specialization)): ?>
                                <a href="artist_directory.php" style="padding: 0.5rem 1rem; background: #e74c3c; color: white; border-radius: 6px; text-decoration: none;">
                                    ✕ Clear Filters
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Artist Grid -->
                <?php if (!empty($artists)): ?>
                    <div class="artist-grid">
                        <?php foreach ($artists as $artist): ?>
                            <div class="artist-card">
                                <div class="artist-image">
                                    <?php if (!empty($artist['profile_picture'])): ?>
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($artist['profile_picture']); ?>" 
                                             alt="<?php echo htmlspecialchars($artist['full_name']); ?>">
                                    <?php else: ?>
                                        <span style="font-size: 3rem;">🎨</span>
                                    <?php endif; ?>
                                </div>

                                <div class="artist-info">
                                    <a href="artist_profile.php?id=<?php echo $artist['artist_id']; ?>" class="artist-name">
                                        <?php echo htmlspecialchars($artist['full_name']); ?>
                                        <?php if ($artist['verification_status'] === 'Verified'): ?>
                                            <span class="verification-badge">✓ Verified</span>
                                        <?php endif; ?>
                                    </a>

                                    <?php if (!empty($artist['artistic_specialization'])): ?>
                                        <div class="specialization">
                                            <?php echo htmlspecialchars($artist['artistic_specialization']); ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($artist['biography'])): ?>
                                        <div class="bio-preview">
                                            <?php echo htmlspecialchars(substr($artist['biography'], 0, 100)); ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="artist-stats">
                                        <div class="stat-item">
                                            <span class="stat-number"><?php echo $artist['total_artworks'] ?? 0; ?></span>
                                            <div>Artworks</div>
                                        </div>
                                        <div class="stat-item">
                                            <span class="stat-number"><?php echo $artist['total_contributions'] ?? 0; ?></span>
                                            <div>Contributions</div>
                                        </div>
                                    </div>

                                    <a href="artist_profile.php?id=<?php echo $artist['artist_id']; ?>" class="view-profile-btn">
                                        View Profile →
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">« First</a>
                                <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">‹ Previous</a>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <?php if ($i === $page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Next ›</a>
                                <a href="?page=<?php echo $totalPages; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Last »</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="no-results">
                        <p>No artists found. Try adjusting your search or filters.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Footer -->
            <footer>
                <p>&copy; 2024 Cultural Preservation Platform. All rights reserved.</p>
            </footer>
        </div>
    </div>
</body>
</html>
