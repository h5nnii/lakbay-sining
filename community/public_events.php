<?php
/**
 * PUBLIC EVENTS - No authentication required
 * Displays upcoming community and cultural events
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upcoming Events - Cultural Preservation Platform</title>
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
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }

        .events-list {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .event-card {
            background: var(--color-white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s;
            display: flex;
        }

        .event-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.15);
        }

        .event-date {
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
            color: var(--color-white);
            padding: 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 120px;
        }

        .event-day {
            font-size: 2.2rem;
            font-weight: 700;
        }

        .event-month {
            font-size: 0.9rem;
            opacity: 0.9;
            text-transform: uppercase;
        }

        .event-year {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .event-details {
            flex: 1;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .event-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--color-primary-dark);
            margin-bottom: 0.5rem;
        }

        .event-category {
            display: inline-block;
            background: var(--color-light-bg);
            color: var(--color-primary-dark);
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 1rem;
            width: fit-content;
        }

        .event-info {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin-bottom: 1rem;
            font-size: 0.95rem;
            color: #666;
        }

        .event-info-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .event-description {
            font-size: 0.95rem;
            color: #666;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .event-actions {
            display: flex;
            gap: 1rem;
        }

        .event-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: var(--color-primary-dark);
            color: var(--color-white);
        }

        .btn-primary:hover {
            background: var(--color-accent);
            color: var(--color-primary-dark);
        }

        .btn-secondary {
            background: var(--color-light-bg);
            color: var(--color-primary-dark);
            border: 1px solid var(--color-border);
        }

        .btn-secondary:hover {
            background: var(--color-border);
        }

        .no-events {
            background: var(--color-white);
            border-radius: 12px;
            padding: 3rem 2rem;
            text-align: center;
            color: #999;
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

        @media (max-width: 768px) {
            .event-card {
                flex-direction: column;
            }

            .event-date {
                flex-direction: row;
                gap: 1rem;
                min-width: auto;
                padding: 1rem;
            }

            .event-actions {
                flex-direction: column;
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
                <li><a href="#events">Events</a></li>
            </ul>
        </nav>
    </header>

    <div class="page-header">
        <h1>📅 Upcoming Events</h1>
        <p>Join us for celebrations, exhibitions, and cultural gatherings</p>
    </div>

    <div class="container">
        <a href="index.php" class="btn-back">← Back to Home</a>

        <div class="events-list" id="events">
            <!-- Event 1 -->
            <div class="event-card">
                <div class="event-date">
                    <div class="event-day">15</div>
                    <div class="event-month">March</div>
                    <div class="event-year">2024</div>
                </div>
                <div class="event-details">
                    <div>
                        <h3 class="event-title">Annual Art Exhibition</h3>
                        <span class="event-category">Exhibition</span>
                        <div class="event-info">
                            <div class="event-info-item">📍 San Juan Cultural Center</div>
                            <div class="event-info-item">⏰ 9:00 AM - 6:00 PM</div>
                            <div class="event-info-item">🎟️ Free Admission</div>
                        </div>
                        <div class="event-description">
                            Celebrate our local artists' best works from the past year. This exhibition features paintings, sculptures, textiles, and digital art from more than 30 artists.
                        </div>
                    </div>
                    <div class="event-actions">
                        <a href="#" class="event-btn btn-primary">Learn More</a>
                        <a href="#" class="event-btn btn-secondary">Register Interest</a>
                    </div>
                </div>
            </div>

            <!-- Event 2 -->
            <div class="event-card">
                <div class="event-date">
                    <div class="event-day">22</div>
                    <div class="event-month">March</div>
                    <div class="event-year">2024</div>
                </div>
                <div class="event-details">
                    <div>
                        <h3 class="event-title">Traditional Dance Performance</h3>
                        <span class="event-category">Performance</span>
                        <div class="event-info">
                            <div class="event-info-item">📍 Heritage Theater</div>
                            <div class="event-info-item">⏰ 7:00 PM</div>
                            <div class="event-info-item">🎟️ 200 - 500 Pesos</div>
                        </div>
                        <div class="event-description">
                            Experience authentic traditional dances performed by our community's dance group. A beautiful showcase of cultural heritage through movement and music.
                        </div>
                    </div>
                    <div class="event-actions">
                        <a href="#" class="event-btn btn-primary">Learn More</a>
                        <a href="#" class="event-btn btn-secondary">Buy Tickets</a>
                    </div>
                </div>
            </div>

            <!-- Event 3 -->
            <div class="event-card">
                <div class="event-date">
                    <div class="event-day">5</div>
                    <div class="event-month">April</div>
                    <div class="event-year">2024</div>
                </div>
                <div class="event-details">
                    <div>
                        <h3 class="event-title">Culinary Heritage Workshop</h3>
                        <span class="event-category">Workshop</span>
                        <div class="event-info">
                            <div class="event-info-item">📍 Community Kitchen</div>
                            <div class="event-info-item">⏰ 10:00 AM - 1:00 PM</div>
                            <div class="event-info-item">🎟️ 500 Pesos per person</div>
                        </div>
                        <div class="event-description">
                            Learn to prepare traditional dishes from our local chefs. This hands-on workshop teaches you authentic recipes and cooking techniques passed down for generations.
                        </div>
                    </div>
                    <div class="event-actions">
                        <a href="#" class="event-btn btn-primary">Learn More</a>
                        <a href="#" class="event-btn btn-secondary">Register Now</a>
                    </div>
                </div>
            </div>

            <!-- Event 4 -->
            <div class="event-card">
                <div class="event-date">
                    <div class="event-day">12</div>
                    <div class="event-month">April</div>
                    <div class="event-year">2024</div>
                </div>
                <div class="event-details">
                    <div>
                        <h3 class="event-title">Textile Weaving Workshop</h3>
                        <span class="event-category">Workshop</span>
                        <div class="event-info">
                            <div class="event-info-item">📍 Artisan Workshop</div>
                            <div class="event-info-item">⏰ 2:00 PM - 5:00 PM</div>
                            <div class="event-info-item">🎟️ 800 Pesos</div>
                        </div>
                        <div class="event-description">
                            Learn traditional weaving techniques from master weavers. Create your own textile and take it home as a keepsake of this cultural experience.
                        </div>
                    </div>
                    <div class="event-actions">
                        <a href="#" class="event-btn btn-primary">Learn More</a>
                        <a href="#" class="event-btn btn-secondary">Register Now</a>
                    </div>
                </div>
            </div>

            <!-- Event 5 -->
            <div class="event-card">
                <div class="event-date">
                    <div class="event-day">20</div>
                    <div class="event-month">April</div>
                    <div class="event-year">2024</div>
                </div>
                <div class="event-details">
                    <div>
                        <h3 class="event-title">Community Heritage Walk</h3>
                        <span class="event-category">Tour</span>
                        <div class="event-info">
                            <div class="event-info-item">📍 San Juan Town Center</div>
                            <div class="event-info-item">⏰ 8:00 AM</div>
                            <div class="event-info-item">🎟️ Free (Registration required)</div>
                        </div>
                        <div class="event-description">
                            Join us on a guided walking tour exploring the historical sites and cultural landmarks of San Juan. Learn about the stories and significance of each location.
                        </div>
                    </div>
                    <div class="event-actions">
                        <a href="#" class="event-btn btn-primary">Learn More</a>
                        <a href="#" class="event-btn btn-secondary">Register Now</a>
                    </div>
                </div>
            </div>

            <!-- Event 6 -->
            <div class="event-card">
                <div class="event-date">
                    <div class="event-day">28</div>
                    <div class="event-month">April</div>
                    <div class="event-year">2024</div>
                </div>
                <div class="event-details">
                    <div>
                        <h3 class="event-title">Live Music & Poetry Night</h3>
                        <span class="event-category">Cultural Event</span>
                        <div class="event-info">
                            <div class="event-info-item">📍 Heritage Theater</div>
                            <div class="event-info-item">⏰ 6:30 PM - 9:00 PM</div>
                            <div class="event-info-item">🎟️ 300 Pesos</div>
                        </div>
                        <div class="event-description">
                            Experience an evening of traditional music performances and poetry readings celebrating our cultural heritage. Featuring local musicians and poets.
                        </div>
                    </div>
                    <div class="event-actions">
                        <a href="#" class="event-btn btn-primary">Learn More</a>
                        <a href="#" class="event-btn btn-secondary">Buy Tickets</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 Cultural Preservation Platform - Celebrating San Juan's Artistic Heritage</p>
    </footer>
</body>
</html>
