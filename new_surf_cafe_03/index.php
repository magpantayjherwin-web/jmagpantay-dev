
<?php
require_once 'config.php';
$stmt = $pdo->query("SELECT * FROM menu_items ORDER BY id LIMIT 3");
$featured = $stmt->fetchAll();
$stmt = $pdo->query("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC");
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bat Cave Cafe - Late Night Study Spot</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/lucide/lucide.min.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <div class="logo-icon">
                    <i data-lucide="coffee" class="icon-brand"></i>
                </div>
                <div class="logo-text">
                    <span class="logo-title">Bat Cave Cafe</span>
                    <span class="logo-subtitle">Malvar, Batangas</span>
                </div>
            </div>
            <ul class="nav-menu">
                <li>
                    <a href="index.php" class="nav-btn active">
                        <i data-lucide="home" class="nav-icon"></i>
                        <span>Home</span>
                    </a>
                </li>
                <li>
                    <a href="menu.php" class="nav-btn">
                        <i data-lucide="utensils" class="nav-icon"></i>
                        <span>Menu</span>
                    </a>
                </li>
                <li>
                    <a href="booking.php" class="nav-btn">
                        <i data-lucide="calendar-check" class="nav-icon"></i>
                        <span>Book Now</span>
                    </a>
                </li>
                <li>
                    <a href="admin/" class="nav-btn nav-btn-admin">
                        <i data-lucide="shield" class="nav-icon"></i>
                        <span>Admin</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <section class="hero-enhanced">
        <div class="hero-background"></div>
        <div class="container">
            <div class="hero-content">
                <div class="hero-icon-large">
                    <i data-lucide="coffee" class="hero-icon-main"></i>
                </div>
                <h1 class="hero-title-large">Welcome to the <span class="highlight">Bat Cave</span></h1>
                <p class="hero-subtitle-large">The premier late-night study, social, and coffee spot near the BSU Malvar Campus</p>
                <div class="hero-badge">
                    <i data-lucide="clock" class="badge-icon"></i>
                    <span>Open 1:00 PM – 1:00 AM Daily</span>
                </div>
                <div class="cta-buttons-large">
                    <a href="menu.php" class="btn btn-primary btn-lg">
                        <span>View Menu</span>
                        <i data-lucide="arrow-right" class="btn-icon"></i>
                    </a>
                    <a href="booking.php" class="btn btn-secondary btn-lg">
                        <span>Book Room Now</span>
                        <i data-lucide="calendar-plus" class="btn-icon"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="features-section">
        <div class="container">
            <h2 class="section-title">Why Study at Bat Cave?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-lucide="moon" class="feature-icon-main"></i>
                    </div>
                    <h3>Late Night Hours</h3>
                    <p>Open until 1:00 AM for those midnight study sessions and late-night coffee cravings</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-lucide="coffee" class="feature-icon-main"></i>
                    </div>
                    <h3>Premium Coffee</h3>
                    <p>Expertly crafted coffee drinks to fuel your focus and keep you energized</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-lucide="book-open" class="feature-icon-main"></i>
                    </div>
                    <h3>Study-Friendly</h3>
                    <p>Quiet atmosphere, comfortable seating, and free WiFi perfect for concentration</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-lucide="users" class="feature-icon-main"></i>
                    </div>
                    <h3>Group Spaces</h3>
                    <p>Reserve our room for study groups, events, and gatherings (up to 20 people)</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============= MISSION & VISION SECTION ============= -->
    <section class="features-section" style="background: var(--secondary); padding: 5rem 0;">
        <div class="container">
            <h2 class="section-title">Our Vision & Mission</h2>

            
                <!-- AFTER -->
                <div class="features-grid mission-vision-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-lucide="eye" class="feature-icon-main"></i>
                    </div>
                    <h3>Vision Statement</h3>
                    <p>"To be the undisputed sanctuary and second home for the BSU community, recognized as the best late-night establishment that fuels academic success, fosters genuine connection, and elevates the local coffee culture in Malvar."</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i data-lucide="target" class="feature-icon-main"></i>
                    </div>
                    <h3>Mission Statement</h3>
                    <p>"The Malvar Bat Cave Cafe is dedicated to providing a consistently comfortable, secure, and inspiring environment where students can focus and socialize. We commit to serving high-quality coffee and nourishment, and offering a seamless, professional experience through functional services like our dedicated reservation system, ensuring every visit lights up the path to their next achievement."</p>
                </div>
            </div>
        </div>
    </section>
    <!-- ========== END MISSION & VISION ========== -->

    <?php if (!empty($events)): ?>
    <section class="events">
        <div class="container">
            <h2 class="section-title">
                <i data-lucide="calendar-days" class="section-icon"></i>
                Upcoming Events
            </h2>
            <div class="events-grid">
                <?php foreach ($events as $event): ?>
                <div class="event-card">
                    <div class="event-icon">
                        <i data-lucide="sparkles"></i>
                    </div>
                    <div class="event-date">
                        <i data-lucide="calendar"></i>
                        <?= date('M d, Y', strtotime($event['event_date'])) ?>
                    </div>
                    <h3><?= htmlspecialchars($event['title']) ?></h3>
                    <p><?= htmlspecialchars($event['description']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="contact-section">
        <div class="container">
            <div class="contact-content">
                <div class="contact-info">
                    <h2>Visit Us</h2>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i data-lucide="map-pin"></i>
                        </div>
                        <div>
                            <h4>Location</h4>
                            <p>Near Batangas State University<br>Malvar Campus, Batangas</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i data-lucide="clock"></i>
                        </div>
                        <div>
                            <h4>Hours</h4>
                            <p>Monday - Sunday<br>1:00 PM - 1:00 AM</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i data-lucide="mail"></i>
                        </div>
                        <div>
                            <h4>Email</h4>
                            <p><a href="mailto:info@batcavecafe.com">info@batcavecafe.com</a></p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i data-lucide="phone"></i>
                        </div>
                        <div>
                            <h4>Phone</h4>
                            <p><a href="tel:+63913168732">+63 91 316 8732</a></p>
                        </div>
                    </div>
                </div>
                <div class="contact-cta">
                    <div class="cta-icon">
                        <i data-lucide="calendar-check"></i>
                    </div>
                    <h2>Ready to Reserve?</h2>
                    <p>Book our study room for your next group session or event.</p>
                    <a href="booking.php" class="btn btn-primary btn-lg">
                        <span>Make a Reservation</span>
                        <i data-lucide="arrow-right" class="btn-icon"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-logo">
                    <i data-lucide="coffee" class="footer-icon"></i>
                    <div>
                        <h3>Bat Cave Cafe</h3>
                        <p>Malvar, Batangas</p>
                    </div>
                </div>
                <div class="footer-links">
                    <div class="footer-col">
                        <h4>Quick Links</h4>
                        <ul>
                            <li><a href="index.php">Home</a></li>
                            <li><a href="menu.php">Menu</a></li>
                            <li><a href="booking.php">Book Now</a></li>
                            <li><a href="admin/">Admin</a></li>
                        </ul>
                    </div>
                    <div class="footer-col">
                        <h4>Contact</h4>
                        <ul>
                            <li><a href="mailto:info@batcavecafe.com">info@batcavecafe.com</a></li>
                            <li><a href="tel:+639123456789">+63 912 345 6789</a></li>
                            <li>Near BSU Malvar Campus</li>
                        </ul>
                    </div>
                    <div class="footer-col">
                        <h4>Hours</h4>
                        <ul>
                            <li>Monday - Sunday</li>
                            <li>1:00 PM - 1:00 AM</li>
                            <li>Open Daily</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 Malvar Bat Cave Cafe. All rights reserved.</p>
                <p>Near Batangas State University Malvar Campus</p>
            </div>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
