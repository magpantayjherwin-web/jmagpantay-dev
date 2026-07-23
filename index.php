<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Clinic Queue & Consultation System</title>
    
    <!-- Bootstrap 4 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom Enhanced CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap-enhanced.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/landing-modern.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/forms-enhanced.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    
    <!-- Standardized Button Styles -->
    <link rel="stylesheet" href="assets/css/buttons-standard.css?v=<?php echo time(); ?>">
    
    <!-- FINAL NAVIGATION FIX - Loads LAST, highest priority -->
    <link rel="stylesheet" href="nav-fix-final.css?v=<?php echo time(); ?>">
    
    <!-- HERO FEATURES ALIGNMENT FIX -->
    <link rel="stylesheet" href="hero-fix.css?v=<?php echo time(); ?>">
    
    <!-- CRITICAL: Professional Navigation Layout - FLEXBOX VERSION -->
    <style id="nav-override-critical">
        /* MAXIMUM PRIORITY - FLEXBOX Layout (More Compatible) */
        body .navbar,
        body nav.navbar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            width: 100% !important;
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(20px) !important;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.08) !important;
            z-index: 1000 !important;
            --nav-edge-pad: 2.25rem !important;
            padding: 0 var(--nav-edge-pad) !important; /* symmetric left/right to match logo and buttons */
        }
        
        body .navbar .nav-container,
        body nav.navbar .nav-container {
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 auto !important;
            padding: 1rem var(--nav-edge-pad) !important; /* left/right match */
            display: grid !important;
            grid-template-columns: 1fr auto 1fr !important; /* [logo] [menu centered] [buttons] */
            grid-template-areas: 'logo menu buttons' !important;
            align-items: center !important;
        }
        
        /* Logo - Left side - Takes fixed space */
        body .navbar .nav-logo,
        body nav .nav-logo {
            grid-area: logo !important;
            justify-self: start !important;
            display: flex !important;
            align-items: center !important;
            gap: 0.75rem !important;
            font-size: 1.35rem !important;
            font-weight: 700 !important;
            color: #4a90e2 !important;
            text-decoration: none !important;
            flex-shrink: 0 !important;
            margin-right: 2rem !important;
        }
        
        body .navbar .nav-logo i,
        body nav .nav-logo i {
            font-size: 1.75rem !important;
        }
        
        /* Menu - Center - GROWS to fill space */
        body .navbar .nav-menu,
        body nav .nav-menu {
            grid-area: menu !important;
            justify-self: center !important;
            display: flex !important;
            flex: 0 0 auto !important; /* do not stretch, keep intrinsic width */
            gap: 1rem !important; /* tighter spacing between menu items */
            align-items: center !important;
            justify-content: center !important;
            list-style: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        
        /* Ensure right-side buttons stay away from screen edge */
        body .navbar .nav-buttons,
        body nav .nav-buttons {
            margin-left: auto !important;
            justify-content: flex-end !important;
            gap: 0.75rem !important;
            padding-right: 0 !important; /* container handles 1in */
            flex-wrap: nowrap !important;
        }
        body .navbar .nav-buttons .btn-outline-dark[onclick="logout()"] {
            margin-right: 2rem !important; /* strongest right margin for logout */
        }
        
        .nav-link {
            color: var(--dark-color) !important;
            text-decoration: none !important;
            font-weight: 500 !important;
            font-size: 0.95rem !important;
            padding: 0.5rem 0 !important;
            transition: all 0.3s ease !important;
            position: relative !important;
            white-space: nowrap !important;
        }
        
        .nav-link::after {
            content: '' !important;
            position: absolute !important;
            bottom: 0 !important;
            left: 0 !important;
            width: 0 !important;
            height: 2px !important;
            background: var(--primary-color) !important;
            transition: width 0.3s ease !important;
        }
        
        .nav-link:hover {
            color: var(--primary-color) !important;
        }
        
        .nav-link:hover::after {
            width: 100% !important;
        }
        
        /* Buttons - Right side - Fixed width */
        body .navbar .nav-buttons,
        body nav .nav-buttons {
            display: flex !important;
            gap: 1rem !important;
            align-items: center !important;
            flex-shrink: 0 !important;
            margin-left: 4rem !important;
        }
        
        .welcome-text {
            color: var(--dark-color) !important;
            font-weight: 500 !important;
            font-size: 0.9rem !important;
            white-space: nowrap !important;
        }
        
        .nav-buttons .btn {
            font-size: 0.9rem !important;
            padding: 0.625rem 1.5rem !important;
            font-weight: 600 !important;
            white-space: nowrap !important;
            border-radius: 6px !important;
        }
        
        /* Desktop - Force visibility */
        @media (min-width: 769px) {
            .nav-menu {
                display: flex !important;
            }
            
            .nav-buttons {
                display: flex !important;
            }
            
            .hamburger {
                display: none !important;
            }
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .nav-container {
                grid-template-columns: 1fr auto !important;
                gap: 1rem !important;
                padding: 0.75rem 1.5rem !important;
            }
            
            .nav-menu:not(.active),
            .nav-buttons:not(.active) {
                display: none !important;
            }
            
            .hamburger {
                display: flex !important;
                flex-direction: column !important;
                gap: 5px !important;
                cursor: pointer !important;
                padding: 0.5rem !important;
            }
            
            .hamburger span {
                width: 24px !important;
                height: 2.5px !important;
                background: var(--primary-color) !important;
                border-radius: 2px !important;
                transition: all 0.3s ease !important;
            }
            
            /* Hamburger Active (X shape) */
            .hamburger.active span:nth-child(1) {
                transform: rotate(45deg) translate(8px, 8px) !important;
            }
            
            .hamburger.active span:nth-child(2) {
                opacity: 0 !important;
            }
            
            .hamburger.active span:nth-child(3) {
                transform: rotate(-45deg) translate(7px, -7px) !important;
            }
        
        /* Show menu when active */
        body #navMenu.nav-menu.active {
            display: flex !important;
            flex-direction: column !important;
            position: fixed !important;
            top: 70px !important;
            left: 0 !important;
            right: 0 !important;
            bottom: auto !important;
            background: #ffffff !important;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2) !important;
            z-index: 99998 !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-height: calc(100vh - 70px) !important;
            overflow-y: auto !important;
            animation: slideDownMenu 0.3s ease !important;
        }
        
        body #navMenu.nav-menu.active .nav-link {
            display: block !important;
            padding: 1.2rem 2rem !important;
            border-bottom: 1px solid #f0f0f0 !important;
            color: #2c3e50 !important;
            background: white !important;
            text-decoration: none !important;
            width: 100% !important;
            transition: all 0.2s ease !important;
        }
        
        body #navMenu.nav-menu.active .nav-link:hover {
            background: #f8f9fa !important;
            color: #4a90e2 !important;
            padding-left: 2.5rem !important;
        }
        
        /* Buttons in mobile menu */
        body .nav-buttons.active {
            display: flex !important;
            flex-direction: column !important;
            position: fixed !important;
            top: 350px !important;
            left: 0 !important;
            right: 0 !important;
            background: white !important;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2) !important;
            z-index: 99998 !important;
            padding: 1rem !important;
            gap: 0.75rem !important;
        }
        
        body .nav-buttons.active .btn {
            width: 100% !important;
            padding: 1rem !important;
        }
        
        /* Dark overlay */
        body.menu-open::before {
            content: '' !important;
            position: fixed !important;
            top: 70px !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            background: rgba(0, 0, 0, 0.4) !important;
            z-index: 99997 !important;
            animation: fadeInOverlay 0.3s ease !important;
        }
        
        body.menu-open {
            overflow: hidden !important;
        }
        
        @keyframes slideDownMenu {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes fadeInOverlay {
            from { opacity: 0; }
            to { opacity: 1; }
        }
    }
    
    /* === END MOBILE ONLY === */
</style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar" id="navbar" style="position: fixed; top: 0; left: 0; right: 0; width: 100%; background: rgba(255, 255, 255, 0.95); box-shadow: 0 2px 20px rgba(0, 0, 0, 0.08); z-index: 1000;">
        <div class="nav-container">
            <div class="nav-logo" style="display: flex; align-items: center; gap: 0.75rem; font-size: 1.35rem; font-weight: 700; color: #4a90e2; flex-shrink: 0;">
                <i class="fas fa-hospital-alt" style="font-size: 1.75rem;"></i>
                <span>Smart Clinic</span>
            </div>
            <div class="nav-menu" id="navMenu">
                <a href="#home" class="nav-link" style="color: #2d3748; text-decoration: none; font-weight: 500; font-size: 0.95rem; white-space: nowrap;">Home</a>
                <a href="#services" class="nav-link" style="color: #2d3748; text-decoration: none; font-weight: 500; font-size: 0.95rem; white-space: nowrap;">Services</a>
                <a href="#doctors" class="nav-link" style="color: #2d3748; text-decoration: none; font-weight: 500; font-size: 0.95rem; white-space: nowrap;">Our Doctors</a>
                <a href="#queue" class="nav-link" style="color: #2d3748; text-decoration: none; font-weight: 500; font-size: 0.95rem; white-space: nowrap;">Queue Status</a>
                <a href="#contact" class="nav-link" style="color: #2d3748; text-decoration: none; font-weight: 500; font-size: 0.95rem; white-space: nowrap;">Contact</a>
            </div>
            <div class="nav-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="welcome-text" style="color: #2d3748; font-weight: 500; font-size: 0.9rem; white-space: nowrap;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <?php if ($_SESSION['user_role'] == 'patient'): ?>
                        <button class="btn btn-primary" onclick="window.location.href='patient/myQueue.php'"><i class="fas fa-clipboard-list"></i> My Queue</button>
                    <?php elseif ($_SESSION['user_role'] == 'doctor'): ?>
                        <button class="btn btn-primary" onclick="window.location.href='doctor/doctorDashboard.php'"><i class="fas fa-stethoscope"></i> Dashboard</button>
                    <?php elseif ($_SESSION['user_role'] == 'admin'): ?>
                        <button class="btn btn-primary" onclick="window.location.href='admin/dashboard.php'"><i class="fas fa-user-shield"></i> Admin</button>
                    <?php endif; ?>
                    <button class="btn btn-outline-dark" onclick="logout()"><i class="fas fa-sign-out-alt"></i> Logout</button>
                <?php else: ?>
                    <button class="btn btn-primary" onclick="openRegisterModal()">Get Started</button>
                <?php endif; ?>
            </div>
            <div class="hamburger" id="hamburger" onclick="console.log('HAMBURGER CLICKED VIA ONCLICK!');" style="background: rgba(74, 144, 226, 0.2); border: 2px solid #4a90e2;">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- Hero Section - Enhanced Modern Design -->
    <section id="home" class="hero">
        <!-- Hero Background Image -->
        <div class="hero-background">
            <img src="https://images.pexels.com/photos/4021775/pexels-photo-4021775.jpeg?auto=compress&cs=tinysrgb&w=1920" alt="Medical Clinic" class="hero-bg-image">
        </div>
        <div class="hero-overlay"></div>
        
        <div class="container">
            <div class="hero-content">
                <div class="hero-badge animate-fade-in-down">
                    <i class="fas fa-check-circle"></i>
                    <span>Trusted by 10,000+ Patients</span>
                </div>
                <h1>Your Health, <span class="hero-highlight">Our Priority</span></h1>
                <p>Experience modern healthcare with our smart queue management system. Book consultations, track your queue position, and get quality care - all in one place!</p>
                <div class="hero-buttons">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($_SESSION['user_role'] == 'patient'): ?>
                            <button class="btn btn-light btn-lg" onclick="window.location.href='patient/myQueue.php'">
                                <i class="fas fa-list-ol"></i> View My Queue
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <button class="btn btn-light btn-lg" onclick="openRegisterModal()">
                            <i class="fas fa-rocket"></i>&nbsp;&nbsp;Get Started Free
                        </button>
                        <button class="btn btn-outline-light btn-lg" onclick="openLoginModal()">
                            <i class="fas fa-sign-in-alt"></i>&nbsp;&nbsp;Login
                        </button>
                    <?php endif; ?>
                </div>
                <div class="hero-features">
                    <div class="hero-feature">
                        <i class="fas fa-user-md"></i>
                        <div class="hero-feature-text">
                            <strong>50+</strong>
                            <span>Expert Doctors</span>
                        </div>
                    </div>
                    <div class="hero-feature">
                        <i class="fas fa-clock"></i>
                        <div class="hero-feature-text">
                            <strong>24/7</strong>
                            <span>Support Available</span>
                        </div>
                    </div>
                    <div class="hero-feature">
                        <i class="fas fa-star"></i>
                        <div class="hero-feature-text">
                            <strong>4.9/5</strong>
                            <span>Patient Rating</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="services">
        <div class="container">
            <h2 class="section-title">Our Services</h2>
            <p class="section-subtitle">Comprehensive healthcare services designed for your well-being</p>
            <div class="services-grid">
                <div class="service-card animate-fade-in-up">
                    <div class="service-icon">
                        <img src="https://images.unsplash.com/photo-1631217868264-e5b90bb7e133?w=400&h=300&fit=crop" alt="General Consultation">
                    </div>
                    <h3>General Consultation</h3>
                    <p>Expert medical consultation for common health concerns and preventive care.</p>
                </div>
                <div class="service-card animate-fade-in-up stagger-1">
                    <div class="service-icon">
                        <img src="https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=400&h=300&fit=crop" alt="Specialized Care">
                    </div>
                    <h3>Specialized Care</h3>
                    <p>Access to specialist doctors for focused medical treatment and care.</p>
                </div>
                <div class="service-card animate-fade-in-up stagger-2">
                    <div class="service-icon">
                        <img src="https://images.unsplash.com/photo-1581595220892-b0739db3ba8c?w=400&h=300&fit=crop" alt="Laboratory Services">
                    </div>
                    <h3>Laboratory Services</h3>
                    <p>Complete diagnostic tests with accurate and timely results.</p>
                </div>
                <div class="service-card animate-fade-in-up stagger-3">
                    <div class="service-icon">
                        <img src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?w=400&h=300&fit=crop" alt="Queue Management">
                    </div>
                    <h3>Queue Management</h3>
                    <p>Smart queue system to minimize waiting time and improve experience.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Doctors Section -->
    <section id="doctors" class="doctors">
        <div class="container">
            <h2 class="section-title">Meet Our Doctors</h2>
            <p class="section-subtitle">Experienced healthcare professionals dedicated to your well-being</p>
            
            <!-- Clinic Floor Plan -->
            <div class="clinic-map">
                <h3>Clinic Layout</h3>
                <div class="clinic-rooms">
                    <div class="room-row">
                        <div class="room-card" data-doctor-id="1">
                            <div class="room-number">Room 101</div>
                            <i class="fas fa-door-open"></i>
                        </div>
                        <div class="room-card" data-doctor-id="2">
                            <div class="room-number">Room 102</div>
                            <i class="fas fa-door-open"></i>
                        </div>
                    </div>
                    <div class="room-row">
                        <div class="room-card" data-doctor-id="3">
                            <div class="room-number">Room 103</div>
                            <i class="fas fa-door-open"></i>
                        </div>
                        <div class="room-card" data-doctor-id="4">
                            <div class="room-number">Room 104</div>
                            <i class="fas fa-door-open"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="doctors-grid" id="doctorsGrid">
                <!-- Doctors will be loaded dynamically -->
            </div>
        </div>
    </section>

    <!-- Queue Status Section -->
    <section id="queue" class="queue-status">
        <div class="container">
            <h2 class="section-title">Real-Time Queue Status</h2>
            <p class="section-subtitle">Monitor your position in real-time</p>
            <div id="queueDisplay">
                <!-- Queue will be loaded dynamically -->
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact">
        <div class="container">
            <h2 class="section-title">Contact Us</h2>
            <div class="contact-grid">
                <div class="contact-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3>Location</h3>
                    <p>123 Healthcare Street<br>Medical District<br>City, Country</p>
                </div>
                <div class="contact-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-phone"></i>
                    </div>
                    <h3>Phone</h3>
                    <p>(123) 456-7890<br>Emergency: (123) 456-7899</p>
                </div>
                <div class="contact-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3>Email</h3>
                    <p>info@smartclinic.com<br>support@smartclinic.com</p>
                </div>
                <div class="contact-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Hours</h3>
                    <p>Mon-Sat: 8:00 AM - 5:00 PM<br>Sunday: Closed</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter Section -->
    <section id="newsletter" class="newsletter-section">
        <div class="container">
            <h2 class="section-title">Stay Updated</h2>
            <p class="section-subtitle">Subscribe to our newsletter for health tips and updates</p>
            <form class="newsletter-form" onsubmit="subscribeNewsletter(event)">
                <input type="email" id="newsletterEmail" placeholder="Enter your email" required>
                <button type="submit" class="btn btn-primary">Subscribe</button>
            </form>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3 style="display: flex; align-items: center; gap: 0.75rem; font-size: 1.35rem; font-weight: 700; color: #4a90e2;">
                        <i class="fas fa-hospital-alt" style="font-size: 1.75rem;"></i>
                        <span>Smart Clinic</span>
                    </h3>
                    <p>Modern healthcare queue management system for efficient patient care.</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="#home">Home</a></li>
                        <li><a href="#services">Services</a></li>
                        <li><a href="#doctors">Our Doctors</a></li>
                        <li><a href="#contact">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Follow Us</h3>
                    <div class="social-share-buttons">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://localhost/new_detailed_website/'); ?>" target="_blank" class="social-btn facebook" title="Share on Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('http://localhost/new_detailed_website/'); ?>&text=Check out Smart Clinic System!" target="_blank" class="social-btn twitter" title="Share on Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode('http://localhost/new_detailed_website/'); ?>" target="_blank" class="social-btn linkedin" title="Share on LinkedIn">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="https://api.whatsapp.com/send?text=Check out Smart Clinic System! <?php echo urlencode('http://localhost/new_detailed_website/'); ?>" target="_blank" class="social-btn whatsapp" title="Share on WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="mailto:?subject=Smart Clinic System&body=Check out this amazing clinic system: http://localhost/new_detailed_website/" class="social-btn email" title="Share via Email">
                            <i class="fas fa-envelope"></i>
                        </a>
                        <a href="javascript:void(0);" onclick="copyToClipboard('http://localhost/new_detailed_website/')" class="social-btn copy" title="Copy Link">
                            <i class="fas fa-link"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Smart Clinic System. All rights reserved.</p>
                <p>Designed for healthcare excellence</p>
            </div>
        </div>
    </footer>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeLoginModal()">&times;</span>
            <h2>Login</h2>
            <div class="tabs">
                <button class="tab-btn active" onclick="switchLoginTab('patient')">Patient</button>
                <button class="tab-btn" onclick="switchLoginTab('doctor')">Doctor</button>
                <button class="tab-btn" onclick="switchLoginTab('admin')">Admin</button>
            </div>
            <form id="loginForm" onsubmit="handleLogin(event)">
                <input type="hidden" id="loginRole" value="patient">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="loginEmail" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="loginPassword" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>
            
            <!-- SSO/OAuth Login Options -->
            <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb;">
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; margin-bottom: 1rem;">Or continue with</p>
                <div style="display: flex; gap: 0.75rem;">
                    <button type="button" class="btn" onclick="loginWithGoogle()" style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.625rem 1rem; border: 1px solid #e5e7eb; background: white; color: #1f2937; border-radius: 6px; font-size: 0.875rem; font-weight: 500;">
                        <svg width="18" height="18" viewBox="0 0 18 18"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707 0-.593.102-1.17.282-1.709V4.958H.957C.347 6.173 0 7.548 0 9c0 1.452.348 2.827.957 4.042l3.007-2.335z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.958L3.964 7.29C4.672 5.163 6.656 3.58 9 3.58z"/></svg>
                        Google
                    </button>
                    <button type="button" class="btn" onclick="loginWithFacebook()" style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.625rem 1rem; border: 1px solid #1877f2; background: #1877f2; color: white; border-radius: 6px; font-size: 0.875rem; font-weight: 500;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        Facebook
                    </button>
                </div>
                <p style="text-align: center; color: #9ca3af; font-size: 0.75rem; margin-top: 0.75rem; font-style: italic;">SSO integration ready</p>
            </div>
        </div>
    </div>

    <!-- Register Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeRegisterModal()">&times;</span>
            <h2>Register</h2>
            <form id="registerForm" onsubmit="handleRegister(event)">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" id="registerName" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="registerEmail" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="registerPassword" required minlength="6">
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" id="registerConfirmPassword" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Register</button>
            </form>
            
            <!-- SSO/OAuth Registration Options -->
            <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb;">
                <p style="text-align: center; color: #6b7280; font-size: 0.875rem; margin-bottom: 1rem;">Or sign up with</p>
                <div style="display: flex; gap: 0.75rem;">
                    <button type="button" class="btn" onclick="registerWithGoogle()" style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.625rem 1rem; border: 1px solid #e5e7eb; background: white; color: #1f2937; border-radius: 6px; font-size: 0.875rem; font-weight: 500;">
                        <svg width="18" height="18" viewBox="0 0 18 18"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707 0-.593.102-1.17.282-1.709V4.958H.957C.347 6.173 0 7.548 0 9c0 1.452.348 2.827.957 4.042l3.007-2.335z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.958L3.964 7.29C4.672 5.163 6.656 3.58 9 3.58z"/></svg>
                        Google
                    </button>
                    <button type="button" class="btn" onclick="registerWithFacebook()" style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.625rem 1rem; border: 1px solid #1877f2; background: #1877f2; color: white; border-radius: 6px; font-size: 0.875rem; font-weight: 500;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        Facebook
                    </button>
                </div>
                <p style="text-align: center; color: #9ca3af; font-size: 0.75rem; margin-top: 0.75rem; font-style: italic;">SSO integration ready</p>
            </div>
        </div>
    </div>

    <!-- Verification Modal -->
    <div id="verificationModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeVerificationModal()">&times;</span>
            <h2>Email Verification</h2>
            <p>Please enter the 6-digit verification code sent to your email:</p>
            <p id="verificationCode" class="verification-code"></p>
            <form id="verificationForm" onsubmit="handleVerification(event)">
                <input type="hidden" id="verifyEmail">
                <div class="form-group">
                    <label>Verification Code</label>
                    <input type="text" id="verifyCode" required maxlength="6" pattern="[0-9]{6}">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Verify</button>
            </form>
        </div>
    </div>

    <!-- Doctor Details Modal -->
    <div id="doctorModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeDoctorModal()">&times;</span>
            <div id="doctorDetails">
                <!-- Doctor details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Survey Modal -->
    <div id="surveyModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeSurveyModal()">&times;</span>
            <h2>Rate Your Experience</h2>
            <form id="surveyForm" onsubmit="submitSurvey(event)">
                <div class="form-group">
                    <label>Rating</label>
                    <div class="star-rating" id="starRating">
                        <i class="far fa-star" data-rating="1"></i>
                        <i class="far fa-star" data-rating="2"></i>
                        <i class="far fa-star" data-rating="3"></i>
                        <i class="far fa-star" data-rating="4"></i>
                        <i class="far fa-star" data-rating="5"></i>
                    </div>
                    <input type="hidden" id="surveyRating" required>
                </div>
                <div class="form-group">
                    <label>Feedback</label>
                    <textarea id="surveyFeedback" rows="4" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Submit</button>
            </form>
        </div>
    </div>

    <!-- Exit Intent Modal -->
    <div id="exitModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeExitModal()">&times;</span>
            <h2>Before You Go...</h2>
            <p>Would you like to stay updated with our health tips and clinic news?</p>
            <form onsubmit="subscribeNewsletterExit(event)">
                <div class="form-group">
                    <input type="email" id="exitEmail" placeholder="Enter your email" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Subscribe</button>
            </form>
        </div>
    </div>

    <!-- Chat Widget -->
    <div class="chat-widget" id="chatWidget">
        <div class="chat-header" onclick="toggleChat()">
            <i class="fas fa-comments"></i>
            <span>Smart Assistant</span>
            <i class="fas fa-chevron-down chat-toggle-icon"></i>
        </div>
        <div class="chat-body" id="chatBody">
            <div class="chat-messages" id="chatMessages">
                <div class="chat-message bot-message">
                    <p>Hello! 👋 Welcome to Smart Clinic. How can I help you?</p>
                    <div class="chat-suggestions">
                        <button onclick="sendChatMessage('Clinic Hours')">🕐 Clinic Hours</button>
                        <button onclick="sendChatMessage('Our Doctors')">👨‍⚕️ Our Doctors</button>
                        <button onclick="sendChatMessage('Book Appointment')">📅 Book Appointment</button>
                        <button onclick="sendChatMessage('Services')">📋 Services</button>
                    </div>
                </div>
            </div>
            <div class="chat-input">
                <input type="text" id="chatInput" placeholder="Type a message...">
                <button onclick="sendChatMessageFromInput()"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </div>

    <!-- Bootstrap 4 JS Bundle (includes Popper) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Enhanced Navigation Script -->
    <script>
        // Sticky navbar with scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
        
        // Smooth scroll for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -100px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        // Observe all animated elements
        document.addEventListener('DOMContentLoaded', function() {
            const animatedElements = document.querySelectorAll('.animate-fade-in-up, .animate-slide-in-up, .service-card, .contact-card');
            animatedElements.forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'opacity 0.6s ease-out, transform 0.6s ease-out';
                observer.observe(el);
            });
        });
    </script>
    
    <script src="script.js"></script>
</body>
</html>


