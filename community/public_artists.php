<?php
/**
 * PUBLIC ARTISTS - No authentication required
 * Displays all artists with contact information
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artists Directory - Cultural Preservation Platform</title>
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

        .artists-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .artist-card {
            background: var(--color-white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .artist-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.15);
        }

        .artist-header {
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
            color: var(--color-white);
            padding: 2rem 1.5rem;
            text-align: center;
        }

        .artist-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: var(--color-accent);
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            border: 4px solid var(--color-white);
        }

        .artist-name {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .artist-specialization {
            font-size: 0.95rem;
            opacity: 0.9;
        }

        .artist-info {
            padding: 1.5rem;
        }

        .artist-bio {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 1rem;
            line-height: 1.6;
            min-height: 60px;
        }

        .artist-category {
            display: inline-block;
            background: var(--color-light-bg);
            color: var(--color-primary-dark);
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .artist-links {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .social-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem;
            background: var(--color-light-bg);
            color: var(--color-text);
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.3s;
            border: 1px solid var(--color-border);
        }

        .social-link:hover {
            background: var(--color-accent);
            color: var(--color-white);
            border-color: var(--color-accent);
        }

        .artist-contact-btn {
            width: 100%;
            padding: 0.75rem;
            background: var(--color-primary-dark);
            color: var(--color-white);
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: block;
            text-align: center;
            transition: all 0.3s;
        }

        .artist-contact-btn:hover {
            background: var(--color-accent);
            color: var(--color-primary-dark);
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
                <li><a href="#artists">Artists</a></li>
                <li><a href="public_archive.php">Archive</a></li>
                <li><a href="public_events.php">Events</a></li>
            </ul>
        </nav>
    </header>

    <div class="page-header">
        <h1>👥 Meet Our Artists</h1>
        <p>Connect with the talented creators behind the art</p>
    </div>

    <div class="container">
        <a href="index.php" class="btn-back">← Back to Home</a>

        <div class="artists-grid" id="artists">
            <!-- Artist Card 1 -->
            <div class="artist-card">
                <div class="artist-header">
                    <div class="artist-avatar">👨‍🎨</div>
                    <h3 class="artist-name">Maria Santos</h3>
                    <p class="artist-specialization">Traditional Textile Artist</p>
                </div>
                <div class="artist-info">
                    <span class="artist-category">Traditional Crafts</span>
                    <div class="artist-bio">
                        Dedicated to preserving traditional weaving techniques and creating beautiful handcrafted textiles that tell stories of our heritage.
                    </div>
                    <div class="artist-links">
                        <a href="https://facebook.com/mariasantos" class="social-link" target="_blank">📘 Facebook</a>
                        <a href="https://instagram.com/mariasantos" class="social-link" target="_blank">📷 Instagram</a>
                        <a href="https://mariasantos.artportfolio.com" class="social-link" target="_blank">🌐 Website</a>
                        <a href="mailto:maria@example.com" class="social-link">✉️ Email</a>
                    </div>
                    <a href="public_artist_profile.php?id=1" class="artist-contact-btn">View Portfolio</a>
                </div>
            </div>

            <!-- Artist Card 2 -->
            <div class="artist-card">
                <div class="artist-header">
                    <div class="artist-avatar">🎭</div>
                    <h3 class="artist-name">Juan Dela Cruz</h3>
                    <p class="artist-specialization">Performance Artist</p>
                </div>
                <div class="artist-info">
                    <span class="artist-category">Performing Arts</span>
                    <div class="artist-bio">
                        Passionate about showcasing traditional and contemporary dance forms that tell our cultural stories and celebrate community heritage.
                    </div>
                    <div class="artist-links">
                        <a href="https://facebook.com/juandelacruz" class="social-link" target="_blank">📘 Facebook</a>
                        <a href="https://instagram.com/juandelacruz" class="social-link" target="_blank">📷 Instagram</a>
                        <a href="https://juandance.com" class="social-link" target="_blank">🌐 Website</a>
                        <a href="mailto:juan@example.com" class="social-link">✉️ Email</a>
                    </div>
                    <a href="public_artist_profile.php?id=2" class="artist-contact-btn">View Portfolio</a>
                </div>
            </div>

            <!-- Artist Card 3 -->
            <div class="artist-card">
                <div class="artist-header">
                    <div class="artist-avatar">🖌️</div>
                    <h3 class="artist-name">Rosa Flores</h3>
                    <p class="artist-specialization">Visual Artist</p>
                </div>
                <div class="artist-info">
                    <span class="artist-category">Contemporary Art</span>
                    <div class="artist-bio">
                        Blending traditional motifs with modern techniques to create contemporary artworks that resonate with today's audience while honoring our roots.
                    </div>
                    <div class="artist-links">
                        <a href="https://facebook.com/rosaflores" class="social-link" target="_blank">📘 Facebook</a>
                        <a href="https://instagram.com/rosafloresart" class="social-link" target="_blank">📷 Instagram</a>
                        <a href="https://rosafloresart.com" class="social-link" target="_blank">🌐 Website</a>
                        <a href="mailto:rosa@example.com" class="social-link">✉️ Email</a>
                    </div>
                    <a href="public_artist_profile.php?id=3" class="artist-contact-btn">View Portfolio</a>
                </div>
            </div>

            <!-- Artist Card 4 -->
            <div class="artist-card">
                <div class="artist-header">
                    <div class="artist-avatar">📚</div>
                    <h3 class="artist-name">Luis Reyes</h3>
                    <p class="artist-specialization">Writer & Poet</p>
                </div>
                <div class="artist-info">
                    <span class="artist-category">Literature</span>
                    <div class="artist-bio">
                        Author of compelling stories and poetry that celebrate local culture, traditions, and the voices of our community through written art.
                    </div>
                    <div class="artist-links">
                        <a href="https://facebook.com/luisreyes" class="social-link" target="_blank">📘 Facebook</a>
                        <a href="https://twitter.com/luisreyes" class="social-link" target="_blank">🐦 Twitter</a>
                        <a href="https://luisreyeswriter.com" class="social-link" target="_blank">🌐 Website</a>
                        <a href="mailto:luis@example.com" class="social-link">✉️ Email</a>
                    </div>
                    <a href="public_artist_profile.php?id=4" class="artist-contact-btn">View Portfolio</a>
                </div>
            </div>

            <!-- Artist Card 5 -->
            <div class="artist-card">
                <div class="artist-header">
                    <div class="artist-avatar">🎵</div>
                    <h3 class="artist-name">Ana Mercado</h3>
                    <p class="artist-specialization">Musician & Composer</p>
                </div>
                <div class="artist-info">
                    <span class="artist-category">Music & Sound</span>
                    <div class="artist-bio">
                        Creates beautiful music that weaves together traditional instruments and contemporary compositions to celebrate our cultural heritage through sound.
                    </div>
                    <div class="artist-links">
                        <a href="https://facebook.com/anamercado" class="social-link" target="_blank">📘 Facebook</a>
                        <a href="https://spotify.com/anamercado" class="social-link" target="_blank">🎵 Spotify</a>
                        <a href="https://anamercadomusic.com" class="social-link" target="_blank">🌐 Website</a>
                        <a href="mailto:ana@example.com" class="social-link">✉️ Email</a>
                    </div>
                    <a href="public_artist_profile.php?id=5" class="artist-contact-btn">View Portfolio</a>
                </div>
            </div>

            <!-- Artist Card 6 -->
            <div class="artist-card">
                <div class="artist-header">
                    <div class="artist-avatar">👨‍🍳</div>
                    <h3 class="artist-name">Miguel Garcia</h3>
                    <p class="artist-specialization">Culinary Artist</p>
                </div>
                <div class="artist-info">
                    <span class="artist-category">Culinary Arts</span>
                    <div class="artist-bio">
                        Master chef who artistically presents traditional recipes and creates new culinary experiences that showcase the unique flavors of San Juan.
                    </div>
                    <div class="artist-links">
                        <a href="https://facebook.com/miguelgarcia" class="social-link" target="_blank">📘 Facebook</a>
                        <a href="https://instagram.com/miguelchef" class="social-link" target="_blank">📷 Instagram</a>
                        <a href="https://miguelgarciakulinaria.com" class="social-link" target="_blank">🌐 Website</a>
                        <a href="mailto:miguel@example.com" class="social-link">✉️ Email</a>
                    </div>
                    <a href="public_artist_profile.php?id=6" class="artist-contact-btn">View Portfolio</a>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 Cultural Preservation Platform - Celebrating San Juan's Artistic Heritage</p>
    </footer>
</body>
</html>
