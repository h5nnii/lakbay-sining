<?php
/**
 * PUBLIC ARTIST PROFILE - No authentication required
 * Displays single artist profile with contact links and artworks
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artist Profile - Cultural Preservation Platform</title>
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

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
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

        /* Artist Header */
        .artist-header {
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
            color: var(--color-white);
            border-radius: 12px;
            padding: 3rem;
            margin-bottom: 3rem;
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
            align-items: center;
        }

        .artist-avatar {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: var(--color-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            border: 8px solid var(--color-white);
            margin: 0 auto;
        }

        .artist-info {
            color: var(--color-white);
        }

        .artist-name {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .artist-specialization {
            font-size: 1.3rem;
            opacity: 0.9;
            margin-bottom: 1.5rem;
        }

        .artist-bio-header {
            font-size: 1rem;
            line-height: 1.8;
            margin-bottom: 1.5rem;
            opacity: 0.95;
        }

        /* Contact Links */
        .contact-section {
            background: var(--color-white);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 3rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .contact-section h3 {
            color: var(--color-primary-dark);
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
        }

        .contact-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .contact-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--color-light-bg);
            border-radius: 8px;
            text-decoration: none;
            color: var(--color-text);
            transition: all 0.3s;
            border: 1px solid var(--color-border);
        }

        .contact-link:hover {
            background: var(--color-accent);
            color: var(--color-white);
            transform: translateY(-4px);
            border-color: var(--color-accent);
        }

        .contact-icon {
            font-size: 1.5rem;
        }

        .contact-text {
            display: flex;
            flex-direction: column;
            font-weight: 600;
        }

        .contact-label {
            font-size: 0.8rem;
            opacity: 0.8;
            font-weight: 500;
        }

        /* Portfolio Section */
        .portfolio-section {
            background: var(--color-white);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .portfolio-section h3 {
            color: var(--color-primary-dark);
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
        }

        .portfolio-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .portfolio-item {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s;
            background: var(--color-white);
            border: 1px solid var(--color-border);
        }

        .portfolio-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.15);
        }

        .portfolio-image {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }

        .portfolio-info {
            padding: 1rem;
        }

        .portfolio-title {
            font-weight: 600;
            color: var(--color-primary-dark);
            margin-bottom: 0.5rem;
        }

        .portfolio-category {
            display: inline-block;
            background: var(--color-light-bg);
            color: var(--color-primary-dark);
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* About Section */
        .about-section {
            background: var(--color-white);
            border-radius: 12px;
            padding: 2rem;
            margin-top: 3rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .about-section h3 {
            color: var(--color-primary-dark);
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .about-section p {
            color: #666;
            line-height: 1.8;
        }

        footer {
            background: var(--color-primary-dark);
            color: var(--color-white);
            padding: 2rem;
            text-align: center;
            margin-top: 4rem;
        }

        @media (max-width: 768px) {
            .artist-header {
                grid-template-columns: 1fr;
            }

            .artist-avatar {
                width: 150px;
                height: 150px;
                font-size: 3rem;
            }

            .artist-name {
                font-size: 2rem;
            }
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
                <li><a href="public_archive.php">Archive</a></li>
                <li><a href="public_events.php">Events</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <a href="public_artists.php" class="btn-back">← Back to Artists</a>

        <!-- Artist Header -->
        <div class="artist-header">
            <div class="artist-avatar">👨‍🎨</div>
            <div class="artist-info">
                <h1 class="artist-name">Maria Santos</h1>
                <p class="artist-specialization">Traditional Textile Artist</p>
                <p class="artist-bio-header">
                    With over 20 years of experience in traditional textile arts, Maria has dedicated her life to preserving and promoting the ancient weaving techniques of our region. Her work has been exhibited nationally and internationally, and she continues to train young artisans to keep this cultural heritage alive.
                </p>
            </div>
        </div>

        <!-- Contact Section -->
        <div class="contact-section">
            <h3>Connect with Maria</h3>
            <div class="contact-links">
                <a href="https://facebook.com/mariasantos" target="_blank" class="contact-link">
                    <div class="contact-icon">📘</div>
                    <div class="contact-text">
                        <div class="contact-label">FACEBOOK</div>
                        <div>Follow Her</div>
                    </div>
                </a>
                <a href="https://instagram.com/mariasantos" target="_blank" class="contact-link">
                    <div class="contact-icon">📷</div>
                    <div class="contact-text">
                        <div class="contact-label">INSTAGRAM</div>
                        <div>View Updates</div>
                    </div>
                </a>
                <a href="https://mariasantos.artportfolio.com" target="_blank" class="contact-link">
                    <div class="contact-icon">🌐</div>
                    <div class="contact-text">
                        <div class="contact-label">WEBSITE</div>
                        <div>Visit Portfolio</div>
                    </div>
                </a>
                <a href="mailto:maria@example.com" class="contact-link">
                    <div class="contact-icon">✉️</div>
                    <div class="contact-text">
                        <div class="contact-label">EMAIL</div>
                        <div>Send Message</div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Portfolio Section -->
        <div class="portfolio-section">
            <h3>Featured Works</h3>
            <div class="portfolio-grid">
                <div class="portfolio-item">
                    <div class="portfolio-image">🧵</div>
                    <div class="portfolio-info">
                        <div class="portfolio-title">Hand-Woven Tapestry</div>
                        <span class="portfolio-category">Textile</span>
                    </div>
                </div>
                <div class="portfolio-item">
                    <div class="portfolio-image">🧵</div>
                    <div class="portfolio-info">
                        <div class="portfolio-title">Traditional Shawl</div>
                        <span class="portfolio-category">Textile</span>
                    </div>
                </div>
                <div class="portfolio-item">
                    <div class="portfolio-image">🧵</div>
                    <div class="portfolio-info">
                        <div class="portfolio-title">Cultural Pattern Weave</div>
                        <span class="portfolio-category">Textile</span>
                    </div>
                </div>
                <div class="portfolio-item">
                    <div class="portfolio-image">🧵</div>
                    <div class="portfolio-info">
                        <div class="portfolio-title">Decorative Wall Hanging</div>
                        <span class="portfolio-category">Textile</span>
                    </div>
                </div>
                <div class="portfolio-item">
                    <div class="portfolio-image">🧵</div>
                    <div class="portfolio-info">
                        <div class="portfolio-title">Festival Costume Piece</div>
                        <span class="portfolio-category">Textile</span>
                    </div>
                </div>
                <div class="portfolio-item">
                    <div class="portfolio-image">🧵</div>
                    <div class="portfolio-info">
                        <div class="portfolio-title">Contemporary Weaving</div>
                        <span class="portfolio-category">Modern Textile</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- About Section -->
        <div class="about-section">
            <h3>About This Artist</h3>
            <p>
                Maria Santos is a renowned traditional textile artist based in San Juan, Batangas. She specializes in hand-weaving using traditional methods that have been passed down through generations. Her work combines authentic cultural patterns with contemporary designs, creating pieces that are both historically significant and visually stunning.
            </p>
            <p style="margin-top: 1rem;">
                Through workshops and community programs, Maria actively participates in preserving and promoting traditional textile arts. She believes that by teaching the younger generation these skills, we can ensure that our cultural heritage continues to thrive for generations to come. Her studio is open to visitors and students who wish to learn the art of traditional weaving.
            </p>
            <p style="margin-top: 1rem;">
                Contact Maria to:
            </p>
            <ul style="margin-left: 2rem; margin-top: 0.5rem;">
                <li>Commission custom textile pieces</li>
                <li>Learn traditional weaving techniques</li>
                <li>Book her for cultural demonstrations</li>
                <li>Organize exhibitions and cultural events</li>
                <li>Collaborate on textile design projects</li>
            </ul>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 Cultural Preservation Platform - Celebrating San Juan's Artistic Heritage</p>
    </footer>
</body>
</html>
