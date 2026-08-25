<?php
/**
 * PUBLIC ARCHIVE - No authentication required
 * Displays cultural heritage and historical records
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cultural Archive - Heritage & History</title>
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

        .archive-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .archive-card {
            background: var(--color-white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .archive-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.15);
        }

        .archive-image {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: var(--color-white);
        }

        .archive-content {
            padding: 1.5rem;
        }

        .archive-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-primary-dark);
            margin-bottom: 0.5rem;
        }

        .archive-category {
            display: inline-block;
            background: var(--color-light-bg);
            color: var(--color-primary-dark);
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .archive-description {
            font-size: 0.9rem;
            color: #666;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .archive-meta {
            font-size: 0.85rem;
            color: #999;
            margin-bottom: 1rem;
            padding: 0.5rem 0;
            border-top: 1px solid var(--color-border);
            border-bottom: 1px solid var(--color-border);
        }

        .read-more {
            display: inline-block;
            background: var(--color-accent);
            color: var(--color-primary-dark);
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .read-more:hover {
            background: #B89A5A;
            transform: translateX(4px);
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
                <li><a href="public_gallery.php">Gallery</a></li>
                <li><a href="public_artists.php">Artists</a></li>
                <li><a href="#archive">Archive</a></li>
                <li><a href="public_events.php">Events</a></li>
            </ul>
        </nav>
    </header>

    <div class="page-header">
        <h1>📚 Cultural Archive</h1>
        <p>Exploring the rich heritage and history of San Juan, Batangas</p>
    </div>

    <div class="container">
        <a href="index.php" class="btn-back">← Back to Home</a>

        <div class="archive-grid" id="archive">
            <!-- Archive Item 1 -->
            <div class="archive-card">
                <div class="archive-image">🏛️</div>
                <div class="archive-content">
                    <h3 class="archive-title">Historical Churches & Landmarks</h3>
                    <span class="archive-category">Architecture</span>
                    <div class="archive-description">
                        Discover the architectural heritage of San Juan's most significant religious and historical structures dating back to the colonial era.
                    </div>
                    <div class="archive-meta">📅 Last Updated: 2024 • 📖 12 Records</div>
                    <a href="#" class="read-more">Explore →</a>
                </div>
            </div>

            <!-- Archive Item 2 -->
            <div class="archive-card">
                <div class="archive-image">👥</div>
                <div class="archive-content">
                    <h3 class="archive-title">Local Legends & History</h3>
                    <span class="archive-category">History</span>
                    <div class="archive-description">
                        Read stories about the prominent figures and events that shaped the identity and character of our community.
                    </div>
                    <div class="archive-meta">📅 Last Updated: 2024 • 📖 18 Records</div>
                    <a href="#" class="read-more">Explore →</a>
                </div>
            </div>

            <!-- Archive Item 3 -->
            <div class="archive-card">
                <div class="archive-image">🎭</div>
                <div class="archive-content">
                    <h3 class="archive-title">Traditional Festivals & Celebrations</h3>
                    <span class="archive-category">Cultural Events</span>
                    <div class="archive-description">
                        Learn about the festivals and celebrations that have been part of San Juan's cultural fabric for generations.
                    </div>
                    <div class="archive-meta">📅 Last Updated: 2024 • 📖 15 Records</div>
                    <a href="#" class="read-more">Explore →</a>
                </div>
            </div>

            <!-- Archive Item 4 -->
            <div class="archive-card">
                <div class="archive-image">🍽️</div>
                <div class="archive-content">
                    <h3 class="archive-title">Culinary Heritage</h3>
                    <span class="archive-category">Food & Culture</span>
                    <div class="archive-description">
                        Explore traditional recipes, cooking methods, and the stories behind the dishes that define our regional cuisine.
                    </div>
                    <div class="archive-meta">📅 Last Updated: 2024 • 📖 24 Recipes</div>
                    <a href="#" class="read-more">Explore →</a>
                </div>
            </div>

            <!-- Archive Item 5 -->
            <div class="archive-card">
                <div class="archive-image">🧵</div>
                <div class="archive-content">
                    <h3 class="archive-title">Traditional Crafts & Techniques</h3>
                    <span class="archive-category">Craftsmanship</span>
                    <div class="archive-description">
                        Discover the traditional artisan skills and craftsmanship techniques passed down through generations of local artisans.
                    </div>
                    <div class="archive-meta">📅 Last Updated: 2024 • 📖 20 Records</div>
                    <a href="#" class="read-more">Explore →</a>
                </div>
            </div>

            <!-- Archive Item 6 -->
            <div class="archive-card">
                <div class="archive-image">📜</div>
                <div class="archive-content">
                    <h3 class="archive-title">Historical Documents & Records</h3>
                    <span class="archive-category">Archives</span>
                    <div class="archive-description">
                        Access historical documents, photographs, and records that document the evolution of San Juan through the decades.
                    </div>
                    <div class="archive-meta">📅 Last Updated: 2024 • 📖 56 Items</div>
                    <a href="#" class="read-more">Explore →</a>
                </div>
            </div>

            <!-- Archive Item 7 -->
            <div class="archive-card">
                <div class="archive-image">🎵</div>
                <div class="archive-content">
                    <h3 class="archive-title">Traditional Music & Songs</h3>
                    <span class="archive-category">Music</span>
                    <div class="archive-description">
                        Listen to and learn about the traditional songs and musical compositions that express the soul of our community.
                    </div>
                    <div class="archive-meta">📅 Last Updated: 2024 • 📖 31 Recordings</div>
                    <a href="#" class="read-more">Explore →</a>
                </div>
            </div>

            <!-- Archive Item 8 -->
            <div class="archive-card">
                <div class="archive-image">📚</div>
                <div class="archive-content">
                    <h3 class="archive-title">Local Literature & Oral Traditions</h3>
                    <span class="archive-category">Literature</span>
                    <div class="archive-description">
                        Read stories, poetry, and folk tales collected from the voices and memories of our community members.
                    </div>
                    <div class="archive-meta">📅 Last Updated: 2024 • 📖 43 Items</div>
                    <a href="#" class="read-more">Explore →</a>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 Cultural Preservation Platform - Celebrating San Juan's Artistic Heritage</p>
    </footer>
</body>
</html>
