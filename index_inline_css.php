<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Clinic Queue & Consultation System</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <style>
        /* EMBEDDED MOBILE HAMBURGER CSS - GUARANTEED TO WORK */
        @media (min-width: 769px) {
            .hamburger { display: none !important; }
        }
        
        @media (max-width: 768px) {
            .hamburger {
                display: flex !important;
                flex-direction: column;
                gap: 5px;
                cursor: pointer !important;
                padding: 8px;
                z-index: 9999 !important;
                pointer-events: auto !important;
            }
            .hamburger span {
                width: 25px;
                height: 3px;
                background: #4a90e2;
                border-radius: 2px;
                transition: all 0.3s ease;
            }
            .hamburger.active span:nth-child(1) { transform: rotate(45deg) translate(8px, 8px); }
            .hamburger.active span:nth-child(2) { opacity: 0; }
            .hamburger.active span:nth-child(3) { transform: rotate(-45deg) translate(7px, -7px); }
            .nav-menu { display: none !important; }
            .nav-buttons { display: none !important; }
            #navMenu.nav-menu.active {
                display: flex !important;
                flex-direction: column !important;
                position: fixed !important;
                top: 70px !important;
                left: 0 !important;
                right: 0 !important;
                background: white !important;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
                z-index: 10000 !important;
                padding: 1rem 0 !important;
                width: 100% !important;
            }
            #navMenu.nav-menu.active .nav-link {
                display: flex !important;
                padding: 1rem 2rem !important;
                border-bottom: 1px solid #f0f0f0 !important;
                color: #2c3e50 !important;
                width: 100% !important;
            }
            .nav-buttons.active {
                display: flex !important;
                flex-direction: column !important;
                position: fixed !important;
                top: 320px !important;
                left: 0 !important;
                right: 0 !important;
                background: white !important;
                z-index: 10000 !important;
                padding: 1rem !important;
                gap: 0.75rem !important;
            }
            body.menu-open::before {
                content: '';
                position: fixed;
                top: 70px;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.3);
                z-index: 997;
            }
            body.menu-open { overflow: hidden !important; }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <i class="fas fa-hospital-alt"></i>
                <span>Smart Clinic</span>
            </div>
            <div class="nav-menu" id="navMenu">
                <a href="#home" class="nav-link">Home</a>
                <a href="#services" class="nav-link">Services</a>
                <a href="#doctors" class="nav-link">Our Doctors</a>
                <a href="#queue" class="nav-link">Queue Status</a>
                <a href="#contact" class="nav-link">Contact</a>
            </div>
            <div class="nav-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="welcome-text"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <?php if ($_SESSION['user_role'] == 'patient'): ?>
                        <button class="btn btn-primary" onclick="window.location.href='patient/myQueue.php'">My Queue</button>
                    <?php elseif ($_SESSION['user_role'] == 'doctor'): ?>
                        <button class="btn btn-primary" onclick="window.location.href='doctor/doctorDashboard.php'">Dashboard</button>
                    <?php elseif ($_SESSION['user_role'] == 'admin'): ?>
                        <button class="btn btn-primary" onclick="window.location.href='admin/dashboard.php'">Admin Panel</button>
                    <?php endif; ?>
                    <button class="btn btn-outline-dark" onclick="logout()">Logout</button>
                <?php else: ?>
                    <button class="btn btn-outline-dark" onclick="openLoginModal()">Login</button>
                    <button class="btn btn-primary" onclick="openRegisterModal()">Get Started</button>
                <?php endif; ?>
            </div>
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="hero-overlay"></div>
        <div class="hero-background">
            <img src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?w=1920&q=80" alt="Modern Clinic" class="hero-bg-image">
        </div>
        <div class="container">
            <div class="hero-content-wrapper">
                <div class="hero-content">
                    <div class="hero-badge">
                        <i class="fas fa-hospital"></i>
                        <span>Trusted Healthcare Provider</span>
                    </div>
                    <h1 class="hero-title">
                        Modern Healthcare<br>
                        <span class="gradient-text">Queue Management</span>
                    </h1>
                    <p class="hero-subtitle">
                        Experience seamless healthcare with our intelligent queue system.<br>
                        Reduce waiting time, enhance patient care, streamline operations.
                    </p>
                    <div class="hero-stats">
                        <div class="stat-item">
                            <div class="stat-number">500+</div>
                            <div class="stat-label">Patients Served</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">4</div>
                            <div class="stat-label">Specialist Doctors</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">24/7</div>
                            <div class="stat-label">Online Support</div>
                        </div>
                    </div>
                    <div class="hero-buttons">
                        <button class="btn btn-large btn-primary btn-glow" onclick="openRegisterModal()">
                            Get Started
                        </button>
                        <button class="btn btn-large btn-outline-white" onclick="scrollToSection('doctors')">
                            Meet Our Doctors
                        </button>
                    </div>
                    <div class="hero-features">
                        <div class="feature-pill">
                            <i class="fas fa-check-circle"></i>
                            <span>No Waiting Lines</span>
                        </div>
                        <div class="feature-pill">
                            <i class="fas fa-check-circle"></i>
                            <span>Real-Time Updates</span>
                        </div>
                        <div class="feature-pill">
                            <i class="fas fa-check-circle"></i>
                            <span>Secure Records</span>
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
            <p class="section-subtitle">Comprehensive Healthcare Solutions</p>
            <div class="services-grid">
                <div class="service-card">
                    <i class="fas fa-user-md"></i>
                    <h3>General Medicine</h3>
                    <p>Complete health check-ups and general consultations</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-heartbeat"></i>
                    <h3>Cardiology</h3>
                    <p>Heart health monitoring and cardiovascular care</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-baby"></i>
                    <h3>Pediatrics</h3>
                    <p>Specialized care for infants, children, and adolescents</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-spa"></i>
                    <h3>Dermatology</h3>
                    <p>Skin care, treatment, and cosmetic procedures</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Doctors Section with Clinic Map -->
    <section id="doctors" class="doctors">
        <div class="container">
            <h2 class="section-title">Our Doctors</h2>
            <p class="section-subtitle">Expert Healthcare Professionals</p>
            
            <!-- Clinic Map Visualization -->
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
                    <i class="fas fa-map-marker-alt"></i>
                    <h3>Location</h3>
                    <p>123 Healthcare Street<br>Medical District<br>City, Country</p>
                </div>
                <div class="contact-card">
                    <i class="fas fa-phone"></i>
                    <h3>Phone</h3>
                    <p>(123) 456-7890<br>Emergency: (123) 456-7899</p>
                </div>
                <div class="contact-card">
                    <i class="fas fa-envelope"></i>
                    <h3>Email</h3>
                    <p>info@smartclinic.com<br>support@smartclinic.com</p>
                </div>
                <div class="contact-card">
                    <i class="fas fa-clock"></i>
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
                    <h3>Smart Clinic</h3>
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
                    <p>Hello! ðŸ‘‹ Welcome to Smart Clinic. How can I help you?</p>
                    <div class="chat-suggestions">
                        <button onclick="sendChatMessage('Clinic Hours')">ðŸ• Clinic Hours</button>
                        <button onclick="sendChatMessage('Our Doctors')">ðŸ‘¨â€âš•ï¸ Our Doctors</button>
                        <button onclick="sendChatMessage('Book Appointment')">ðŸ“… Book Appointment</button>
                        <button onclick="sendChatMessage('Services')">ðŸ“‹ Services</button>
                    </div>
                </div>
            </div>
            <div class="chat-input">
                <input type="text" id="chatInput" placeholder="Type a message...">
                <button onclick="sendChatMessageFromInput()"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>

