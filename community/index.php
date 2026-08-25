<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cultural Preservation Platform - San Juan, Batangas</title>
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
        }

        /* Navigation */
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

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
            color: var(--color-white);
            padding: 6rem 2rem;
            text-align: center;
        }

        .hero-content {
            max-width: 900px;
            margin: 0 auto;
        }

        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            line-height: 1.2;
        }

        .hero p {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.95;
        }

        .cta-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.875rem 2rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            font-size: 1rem;
        }

        .btn-primary {
            background: var(--color-accent);
            color: var(--color-primary-dark);
        }

        .btn-primary:hover {
            background: #B89A5A;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.2);
        }

        .btn-secondary {
            background: var(--color-white);
            color: var(--color-primary-dark);
        }

        .btn-secondary:hover {
            background: var(--color-light-bg);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.2);
        }

        /* Featured Section */
        .featured {
            max-width: 1400px;
            margin: 4rem auto;
            padding: 0 2rem;
        }

        .section-title {
            font-size: 2.5rem;
            color: var(--color-primary-dark);
            margin-bottom: 0.5rem;
            text-align: center;
        }

        .section-subtitle {
            color: #999;
            text-align: center;
            margin-bottom: 3rem;
            font-size: 1.1rem;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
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
            background: var(--color-light-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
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
            font-size: 0.95rem;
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
        }

        .artist-card {
            text-align: center;
            padding: 2rem;
            border-radius: 12px;
            background: var(--color-light-bg);
            transition: all 0.3s;
        }

        .artist-card:hover {
            background: var(--color-border);
            transform: translateY(-4px);
        }

        .artist-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: var(--color-accent);
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: var(--color-white);
        }

        .artist-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--color-primary-dark);
            margin-bottom: 0.5rem;
        }

        .artist-specialization {
            color: var(--color-accent);
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }

        .artist-bio {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 1rem;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-bottom: 1rem;
        }

        .social-link {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--color-accent);
            color: var(--color-white);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 1.2rem;
            transition: all 0.3s;
        }

        .social-link:hover {
            background: var(--color-primary-dark);
            transform: scale(1.1);
        }

        /* Stats Section */
        .stats {
            background: var(--color-light-bg);
            padding: 4rem 2rem;
            margin: 4rem 0;
        }

        .stats-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .stat-item h3 {
            font-size: 2.5rem;
            color: var(--color-accent);
            margin-bottom: 0.5rem;
        }

        .stat-item p {
            color: #666;
            font-size: 0.95rem;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
            color: var(--color-white);
            padding: 4rem 2rem;
            text-align: center;
        }

        .cta-section h2 {
            font-size: 2.2rem;
            margin-bottom: 1rem;
        }

        .cta-section p {
            font-size: 1.1rem;
            margin-bottom: 2rem;
            opacity: 0.95;
        }

        /* Footer */
        footer {
            background: var(--color-primary-dark);
            color: var(--color-white);
            padding: 3rem 2rem;
        }

        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h4 {
            margin-bottom: 1rem;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-section a:hover {
            color: var(--color-accent);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.2);
            padding-top: 2rem;
            text-align: center;
            opacity: 0.8;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2.2rem;
            }

            .nav-links {
                gap: 1rem;
                font-size: 0.9rem;
            }

            .cta-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <header>
        <nav>
            <div class="logo">🎨 Cultural <span>Preservation</span></div>
            <ul class="nav-links">
                <li><a href="#featured">Featured</a></li>
                <li><a href="#artists">Artists</a></li>
                <li><a href="#archive">Archive</a></li>
                <li><a href="#events">Events</a></li>
                <li><a href="#contact">Contact</a></li>
            </ul>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>🎨 Celebrating the Artistic Heritage of San Juan, Batangas</h1>
            <p>Discover stunning artworks, meet talented artists, and explore the rich cultural legacy of our community</p>
            <div class="cta-buttons">
                <a href="#featured" class="btn btn-primary">Explore Gallery</a>
                <a href="#artists" class="btn btn-secondary">Discover Artists</a>
            </div>
        </div>
    </section>

    <!-- Featured Artworks -->
    <section id="featured" class="featured">
        <h2 class="section-title">🖼️ Featured Artworks</h2>
        <p class="section-subtitle">Celebrate the extraordinary talent of our local artists</p>
        
        <div class="gallery-grid">
            <div class="artwork-card">
                <div class="artwork-image">🖼️</div>
                <div class="artwork-info">
                    <div class="artwork-title">Traditional Weaving Masterpiece</div>
                    <div class="artwork-artist">By Local Artisan</div>
                    <span class="artwork-category">Traditional Crafts</span>
                </div>
            </div>
            
            <div class="artwork-card">
                <div class="artwork-image">🎭</div>
                <div class="artwork-info">
                    <div class="artwork-title">Dance Performance Art</div>
                    <div class="artwork-artist">By Cultural Group</div>
                    <span class="artwork-category">Performing Arts</span>
                </div>
            </div>
            
            <div class="artwork-card">
                <div class="artwork-image">🎨</div>
                <div class="artwork-info">
                    <div class="artwork-title">Contemporary Canvas</div>
                    <div class="artwork-artist">By Visual Artist</div>
                    <span class="artwork-category">Visual Arts</span>
                </div>
            </div>

            <div class="artwork-card">
                <div class="artwork-image">📚</div>
                <div class="artwork-info">
                    <div class="artwork-title">Literary Collection</div>
                    <div class="artwork-artist">By Local Writer</div>
                    <span class="artwork-category">Literature</span>
                </div>
            </div>

            <div class="artwork-card">
                <div class="artwork-image">🏛️</div>
                <div class="artwork-info">
                    <div class="artwork-title">Heritage Architecture</div>
                    <div class="artwork-artist">Historical Documentation</div>
                    <span class="artwork-category">Historical Sites</span>
                </div>
            </div>

            <div class="artwork-card">
                <div class="artwork-image">🍽️</div>
                <div class="artwork-info">
                    <div class="artwork-title">Culinary Heritage</div>
                    <div class="artwork-artist">By Local Chef</div>
                    <span class="artwork-category">Culinary Arts</span>
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 2rem;">
            <a href="public_gallery.php" class="btn btn-primary">View Complete Gallery</a>
        </div>
    </section>

    <!-- Featured Artists -->
    <section id="artists" class="featured">
        <h2 class="section-title">👥 Meet Our Artists</h2>
        <p class="section-subtitle">Connect with the talented creators behind the art</p>
        
        <div class="gallery-grid">
            <div class="artist-card">
                <div class="artist-avatar">👨‍🎨</div>
                <div class="artist-name">Artist Name</div>
                <div class="artist-specialization">Traditional Crafts</div>
                <div class="artist-bio">Passionate about preserving traditional weaving techniques and cultural heritage through art.</div>
                <div class="social-links">
                    <a href="#" class="social-link" title="Facebook">f</a>
                    <a href="#" class="social-link" title="Instagram">📷</a>
                    <a href="#" class="social-link" title="Website">🌐</a>
                </div>
                <a href="public_artist_profile.php" class="btn btn-primary" style="width: 100%;">View Portfolio</a>
            </div>

            <div class="artist-card">
                <div class="artist-avatar">🎭</div>
                <div class="artist-name">Performance Artist</div>
                <div class="artist-specialization">Performing Arts</div>
                <div class="artist-bio">Dedicated to showcasing traditional and contemporary dance forms that tell our cultural stories.</div>
                <div class="social-links">
                    <a href="#" class="social-link" title="Facebook">f</a>
                    <a href="#" class="social-link" title="Instagram">📷</a>
                    <a href="#" class="social-link" title="Website">🌐</a>
                </div>
                <a href="public_artist_profile.php" class="btn btn-primary" style="width: 100%;">View Portfolio</a>
            </div>

            <div class="artist-card">
                <div class="artist-avatar">🖌️</div>
                <div class="artist-name">Visual Artist</div>
                <div class="artist-specialization">Contemporary Art</div>
                <div class="artist-bio">Blending traditional motifs with modern techniques to create art that resonates with today's audience.</div>
                <div class="social-links">
                    <a href="#" class="social-link" title="Facebook">f</a>
                    <a href="#" class="social-link" title="Instagram">📷</a>
                    <a href="#" class="social-link" title="Website">🌐</a>
                </div>
                <a href="public_artist_profile.php" class="btn btn-primary" style="width: 100%;">View Portfolio</a>
            </div>
        </div>

        <div style="text-align: center; margin-top: 2rem;">
            <a href="public_artists.php" class="btn btn-primary">Discover All Artists</a>
        </div>
    </section>

    <!-- Statistics -->
    <section class="stats">
        <div class="stats-content">
            <div class="stat-item">
                <h3>150+</h3>
                <p>Artworks Showcased</p>
            </div>
            <div class="stat-item">
                <h3>50+</h3>
                <p>Local Artists</p>
            </div>
            <div class="stat-item">
                <h3>10K+</h3>
                <p>Visitors Monthly</p>
            </div>
            <div class="stat-item">
                <h3>100%</h3>
                <p>Community Driven</p>
            </div>
        </div>
    </section>

    <!-- Cultural Archive -->
    <section id="archive" class="featured">
        <h2 class="section-title">📚 Cultural Archive</h2>
        <p class="section-subtitle">Explore the rich heritage and history of San Juan, Batangas</p>
        
        <div style="text-align: center;">
            <a href="public_archive.php" class="btn btn-primary" style="margin-top: 1rem;">Browse Archive</a>
        </div>
    </section>

    <!-- Events -->
    <section id="events" class="featured">
        <h2 class="section-title">📅 Upcoming Events</h2>
        <p class="section-subtitle">Join us for celebrations, exhibitions, and cultural gatherings</p>
        
        <div style="text-align: center;">
            <a href="public_events.php" class="btn btn-primary" style="margin-top: 1rem;">View Events</a>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <h2>Stay Updated on Cultural Events</h2>
        <p>Subscribe to our newsletter for news about artworks, artists, and community events</p>
        <form style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; max-width: 500px; margin: 0 auto;">
            <input type="email" placeholder="Enter your email" style="flex: 1; min-width: 250px; padding: 0.875rem; border: none; border-radius: 6px;">
            <button type="submit" class="btn btn-primary">Subscribe</button>
        </form>
    </section>

    <!-- About Section -->
    <section id="contact" class="featured">
        <h2 class="section-title">About This Project</h2>
        <p class="section-subtitle">A Platform for Celebrating San Juan's Artistic Heritage</p>
        
        <div style="max-width: 800px; margin: 0 auto; background: var(--color-light-bg); padding: 2rem; border-radius: 12px; line-height: 1.8;">
            <p><strong>Purpose:</strong> This platform celebrates and preserves the artistic and cultural heritage of San Juan, Batangas, by showcasing local artworks, artists, and historical records.</p>
            
            <p style="margin-top: 1rem;"><strong>Features:</strong></p>
            <ul style="margin-left: 2rem; margin-top: 0.5rem;">
                <li>Browse hundreds of artworks from local artists</li>
                <li>Discover artist profiles and connect via social media</li>
                <li>Explore cultural heritage records and archives</li>
                <li>Learn about upcoming cultural events</li>
                <li>Support local artistic community</li>
            </ul>

            <p style="margin-top: 1rem;"><strong>Contact Information:</strong></p>
            <p>Email: info@culturalpreservation.local<br>
            Address: San Juan, Batangas<br>
            Phone: +63-123-456-7890</p>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h4>🎨 Cultural Preservation</h4>
                <p>Celebrating the artistic heritage of San Juan, Batangas</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="#featured">Featured Artworks</a></li>
                    <li><a href="#artists">Artists</a></li>
                    <li><a href="#archive">Cultural Archive</a></li>
                    <li><a href="#events">Events</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Resources</h4>
                <ul>
                    <li><a href="#">About Us</a></li>
                    <li><a href="#">Contact</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms of Service</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Follow Us</h4>
                <div class="social-links">
                    <a href="#" class="social-link">f</a>
                    <a href="#" class="social-link">📷</a>
                    <a href="#" class="social-link">🐦</a>
                    <a href="#" class="social-link">▶️</a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 Cultural Preservation Platform. All rights reserved. Celebrating the artistic heritage of San Juan, Batangas.</p>
        </div>
    </footer>
</body>
</html>
