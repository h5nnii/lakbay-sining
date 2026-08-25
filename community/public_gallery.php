<?php
/**
 * PUBLIC GALLERY - No authentication required
 * Displays all artworks with artist contact links
 */
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';

// Get page and search parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';

// Database connection
$db = Database::getInstance();
$conn = $db->getConnection();

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM tbl_artworks WHERE status = 'Approved'";
if ($search) {
    $countQuery .= " AND (title LIKE ? OR description LIKE ?)";
}
if ($category) {
    $countQuery .= " AND category_id = ?";
}

$stmt = $conn->prepare($countQuery);
if ($search && $category) {
    $searchTerm = "%$search%";
    $stmt->execute([$searchTerm, $searchTerm, $category]);
} elseif ($search) {
    $searchTerm = "%$search%";
    $stmt->execute([$searchTerm, $searchTerm]);
} elseif ($category) {
    $stmt->execute([$category]);
} else {
    $stmt->execute([]);
}
$countResult = $stmt->fetch(PDO::FETCH_ASSOC);
$total = $countResult ? $countResult['total'] : 0;

// Pagination
$itemsPerPage = 12;
$totalPages = ceil($total / $itemsPerPage);
$offset = ($page - 1) * $itemsPerPage;

// Get artworks
$query = "SELECT a.*, 
                 ar.artist_id, u.full_name, ar.biography, ar.profile_picture,
                 c.category_name,
                 (SELECT COUNT(*) FROM tbl_favorite_artists fa WHERE fa.artist_id = ar.artist_id) as favorite_count
          FROM tbl_artworks a
          LEFT JOIN tbl_artists ar ON a.artist_id = ar.artist_id
          LEFT JOIN tbl_users u ON ar.user_id = u.user_id
          LEFT JOIN tbl_categories c ON a.category_id = c.category_id
          WHERE a.status = 'Approved'";

if ($search) {
    $query .= " AND (a.title LIKE ? OR a.description LIKE ?)";
}
if ($category) {
    $query .= " AND a.category_id = ?";
}

$query .= " ORDER BY a.created_at DESC LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);
if ($search && $category) {
    $searchTerm = "%$search%";
    $stmt->execute([$searchTerm, $searchTerm, $category, $itemsPerPage, $offset]);
} elseif ($search) {
    $searchTerm = "%$search%";
    $stmt->execute([$searchTerm, $searchTerm, $itemsPerPage, $offset]);
} elseif ($category) {
    $stmt->execute([$category, $itemsPerPage, $offset]);
} else {
    $stmt->execute([$itemsPerPage, $offset]);
}
$artworks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$catQuery = "SELECT category_id, category_name FROM tbl_categories ORDER BY category_name";
$catStmt = $conn->prepare($catQuery);
$catStmt->execute();
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artwork Gallery - Cultural Preservation Platform</title>
    <style>
        :root {
            --color-primary-dark: #5C4033;
            --color-primary: #6B4F3A;
            --color-accent: #C8A165;
            --color-light-bg: #F5F1E8;
            --color-border: #E8E0D5;
            --color-white: #FFFFFF;
            --color-text: #333333;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--color-text);
            background: var(--color-light-bg);
        }

        header {
            background: var(--color-white);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        nav {
            max-width: 1400px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--color-primary-dark);
        }

        .logo span {
            color: var(--color-accent);
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--color-text);
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: var(--color-accent);
        }

        .page-header {
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
            color: var(--color-white);
            padding: 3rem 2rem;
            text-align: center;
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .filters {
            background: var(--color-white);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
        }

        .search-box input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--color-border);
            border-radius: 6px;
            font-size: 1rem;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .artwork-card {
            background: var(--color-white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s;
            cursor: pointer;
        }

        .artwork-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.15);
        }

        .artwork-image {
            width: 100%;
            height: 250px;
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: var(--color-white);
            overflow: hidden;
        }

        .artwork-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .artwork-info {
            padding: 1.5rem;
        }

        .artwork-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-primary-dark);
            margin-bottom: 0.5rem;
        }

        .artwork-artist {
            color: var(--color-accent);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .artwork-category {
            display: inline-block;
            background: var(--color-light-bg);
            color: var(--color-primary-dark);
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .artwork-description {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .artist-contact {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .contact-btn {
            flex: 1;
            min-width: 80px;
            padding: 0.5rem 0.75rem;
            background: var(--color-accent);
            color: var(--color-primary-dark);
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
        }

        .contact-btn:hover {
            background: #B89A5A;
            transform: translateY(-2px);
        }

        footer {
            background: var(--color-primary-dark);
            color: var(--color-white);
            padding: 2rem;
            text-align: center;
            margin-top: 4rem;
        }

        .btn-back {
            display: inline-block;
            background: var(--color-primary-dark);
            color: var(--color-white);
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            text-decoration: none;
            margin-bottom: 2rem;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: var(--color-accent);
            color: var(--color-primary-dark);
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">🎨 Cultural <span>Preservation</span></div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="artist_directory.php">Artists</a></li>
                <li><a href="#gallery">Gallery</a></li>
                <li><a href="public_artists.php">Profiles</a></li>
                <li><a href="public_archive.php">Archive</a></li>
                <li><a href="public_events.php">Events</a></li>
            </ul>
        </nav>
    </header>

    <div class="page-header">
        <h1>🖼️ Artwork Gallery</h1>
        <p>Discover the stunning creations of our local artists</p>
    </div>

    <div class="container">
        <a href="index.php" class="btn-back">← Back to Home</a>

        <div class="filters">
            <div class="search-box">
                <form method="GET" style="display: flex; gap: 1rem; width: 100%;">
                    <input type="text" placeholder="Search artworks..." name="search" value="<?php echo htmlspecialchars($search); ?>" style="flex: 1;">
                    <select name="category" style="padding: 0.75rem; border: 1px solid var(--color-border); border-radius: 6px;">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo $category == $cat['category_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" style="padding: 0.75rem 1.5rem; background: var(--color-accent); border: none; border-radius: 6px; cursor: pointer; font-weight: 600; color: var(--color-primary-dark);">Search</button>
                    <?php if ($search || $category): ?>
                        <a href="public_gallery.php" style="padding: 0.75rem 1.5rem; background: var(--color-primary); border: none; border-radius: 6px; cursor: pointer; font-weight: 600; color: white; text-decoration: none; display: flex; align-items: center;">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="gallery-grid" id="gallery">
            <?php if (empty($artworks)): ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: #999;">
                    <p>No artworks found. Please try a different search.</p>
                </div>
            <?php else: ?>
                <?php foreach ($artworks as $artwork): ?>
                    <div class="artwork-card">
                        <div class="artwork-image">
                            <?php if (!empty($artwork['image_path'])): ?>
                                <img src="<?php echo htmlspecialchars($artwork['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($artwork['title']); ?>">
                            <?php else: ?>
                                🖼️
                            <?php endif; ?>
                        </div>
                        <div class="artwork-info">
                            <div class="artwork-title"><?php echo htmlspecialchars($artwork['title']); ?></div>
                            <div class="artwork-artist">
                                <?php if ($artwork['artist_id']): ?>
                                    <a href="artist_profile.php?id=<?php echo $artwork['artist_id']; ?>" style="color: var(--color-accent); text-decoration: none; font-weight: 600;">
                                        <?php echo htmlspecialchars($artwork['full_name'] ?? 'Unknown Artist'); ?>
                                    </a>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($artwork['full_name'] ?? 'Unknown Artist'); ?>
                                <?php endif; ?>
                            </div>
                            <span class="artwork-category"><?php echo htmlspecialchars($artwork['category_name'] ?? 'Uncategorized'); ?></span>
                            <div class="artwork-description">
                                <?php 
                                $desc = $artwork['description'] ?? '';
                                echo htmlspecialchars(substr($desc, 0, 150)) . (strlen($desc) > 150 ? '...' : '');
                                ?>
                            </div>
                            <div class="artist-contact">
                                <a href="artist_profile.php?id=<?php echo $artwork['artist_id']; ?>" class="contact-btn">📋 View Artist</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div style="display: flex; justify-content: center; gap: 0.5rem; margin: 2rem 0;">
                <?php if ($page > 1): ?>
                    <a href="public_gallery.php?page=1<?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?>" class="contact-btn">First</a>
                    <a href="public_gallery.php?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?>" class="contact-btn">← Previous</a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="public_gallery.php?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?>" 
                       class="contact-btn" style="<?php echo $i === $page ? 'background: var(--color-primary-dark); color: white;' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="public_gallery.php?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?>" class="contact-btn">Next →</a>
                    <a href="public_gallery.php?page=<?php echo $totalPages; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?>" class="contact-btn">Last</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2026 Cultural Preservation Platform - Celebrating San Juan's Artistic Heritage</p>
    </footer>

    <script>
        // Redirect to artist profile when name is clicked
        document.querySelectorAll('.artwork-card').forEach(card => {
            const artistLink = card.querySelector('.artwork-artist a');
            if (artistLink) {
                card.style.cursor = 'pointer';
            }
        });
    </script>
</body>
</html>
