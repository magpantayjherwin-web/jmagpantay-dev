// Global Variables
let currentLoginRole = 'patient';
let exitIntentShown = false;
let chatOpen = false;
let selectedRating = 0;

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

function initializeApp() {
    loadDoctors();
    loadQueue();
    initializeStarRating();
    initializeExitIntent();
    initializeScrollEffects();
    initializeChatWidget();
    initializeHamburgerMenu();
    showOAuthDemoMessage(); // Handle OAuth demo messages
    
    // Auto-refresh queue every 3 seconds for better real-time updates
    setInterval(loadQueue, 3000);
    
    // Also refresh queue when page gets focus (user returns to tab)
    window.addEventListener('focus', loadQueue);
}

// Navigation Functions
function scrollToSection(sectionId) {
    const element = document.getElementById(sectionId);
    if (element) {
        element.scrollIntoView({ behavior: 'smooth' });
    }
}

// Scroll Effects
function initializeScrollEffects() {
    window.addEventListener('scroll', function() {
        const navbar = document.getElementById('navbar');
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
}

// Hamburger Menu Functionality - ULTRA SIMPLIFIED
function initializeHamburgerMenu() {
    const hamburger = document.getElementById('hamburger');
    const navMenu = document.getElementById('navMenu');
    const navButtons = document.querySelector('.nav-buttons');
    
    console.log('🍔 Hamburger Init - Elements found:', {
        hamburger: hamburger ? 'YES' : 'NO',
        navMenu: navMenu ? 'YES' : 'NO',
        navButtons: navButtons ? 'YES' : 'NO'
    });
    
    if (!hamburger || !navMenu) {
        console.error('❌ CRITICAL: Hamburger or navMenu not found!');
        return;
    }
    
    // Main click handler
    hamburger.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        console.log('🔥 HAMBURGER CLICKED!');
        
        // Toggle active class
        const isActive = hamburger.classList.toggle('active');
        navMenu.classList.toggle('active');
        if (navButtons) navButtons.classList.toggle('active');
        document.body.classList.toggle('menu-open');
        
        console.log('Menu is now:', isActive ? 'OPEN' : 'CLOSED');
    });
    
    // Close menu when clicking nav links - MOBILE ONLY
    const navLinks = navMenu.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            // Only close menu on mobile devices
            if (window.innerWidth <= 768) {
                console.log('Nav link clicked - closing menu (mobile)');
                hamburger.classList.remove('active');
                navMenu.classList.remove('active');
                if (navButtons) navButtons.classList.remove('active');
                document.body.classList.remove('menu-open');
            } else {
                console.log('Nav link clicked - desktop mode, keeping menu open');
            }
        });
    });
    
    console.log('✅ Hamburger menu initialized successfully!');
}

// Modal Functions
function openLoginModal() {
    document.getElementById('loginModal').classList.add('show');
}

function closeLoginModal() {
    document.getElementById('loginModal').classList.remove('show');
}

function openRegisterModal() {
    document.getElementById('registerModal').classList.add('show');
}

function closeRegisterModal() {
    document.getElementById('registerModal').classList.remove('show');
}

function openVerificationModal(email, code) {
    document.getElementById('verifyEmail').value = email;
    document.getElementById('verificationCode').textContent = code;
    document.getElementById('verificationModal').classList.add('show');
}

function closeVerificationModal() {
    document.getElementById('verificationModal').classList.remove('show');
}

function openDoctorModal(doctorId) {
    // Check if user is logged in
    fetch('php/checkSession.php')
        .then(response => response.json())
        .then(data => {
            if (!data.loggedIn) {
                showAlert('Please login to join a queue', 'danger');
                openLoginModal();
                return;
            }
            
            if (data.role !== 'patient') {
                showAlert('Only patients can join the queue', 'danger');
                return;
            }
            
            // Load doctor details
            fetch(`php/getDoctorDetails.php?id=${doctorId}`)
                .then(response => response.json())
                .then(doctor => {
                    // Check if photo is external URL or local file
                    const photoUrl = doctor.photo.startsWith('http') 
                        ? doctor.photo 
                        : `assets/doctors/${doctor.photo}`;
                    
                    const modalContent = `
                        <div class="doctor-details">
                            <div class="doctor-photo" style="margin: 0 auto 1rem;">
                                <img src="${photoUrl}" alt="${doctor.name}" 
                                     onerror="this.src='assets/doctors/default-doctor.svg'"
                                     style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 4px solid var(--primary-color); box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                            </div>
                            <h2>${doctor.name}</h2>
                            <p class="specialization">${doctor.specialization}</p>
                            <p class="room-info"><i class="fas fa-door-open"></i> Room ${doctor.room_number}</p>
                            <p class="doctor-status status-${doctor.status}">
                                ${doctor.status.charAt(0).toUpperCase() + doctor.status.slice(1)}
                            </p>
                            <button class="btn btn-primary btn-block" onclick="joinQueue(${doctor.id})">
                                Join Queue
                            </button>
                        </div>
                    `;
                    document.getElementById('doctorDetails').innerHTML = modalContent;
                    document.getElementById('doctorModal').classList.add('show');
                })
                .catch(error => {
                    console.error('Error loading doctor:', error);
                    showAlert('Error loading doctor details', 'danger');
                });
        });
}

function closeDoctorModal() {
    document.getElementById('doctorModal').classList.remove('show');
}

function openSurveyModal() {
    document.getElementById('surveyModal').classList.add('show');
}

function closeSurveyModal() {
    document.getElementById('surveyModal').classList.remove('show');
}

function openExitModal() {
    document.getElementById('exitModal').classList.add('show');
}

function closeExitModal() {
    document.getElementById('exitModal').classList.remove('show');
    exitIntentShown = true;
}

// Login Tab Switching
function switchLoginTab(role) {
    currentLoginRole = role;
    document.getElementById('loginRole').value = role;
    
    const tabs = document.querySelectorAll('.tab-btn');
    tabs.forEach(tab => tab.classList.remove('active'));
    event.target.classList.add('active');
}

// Authentication Functions
async function handleLogin(event) {
    event.preventDefault();
    
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    const role = document.getElementById('loginRole').value;
    
    try {
        const response = await fetch('php/login.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `email=${encodeURIComponent(email)}&password=${encodeURIComponent(password)}&role=${role}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert(data.message, 'success');
            setTimeout(() => {
                if (data.role === 'patient') {
                    window.location.href = 'patient/myQueue.php';
                } else if (data.role === 'doctor') {
                    window.location.href = 'doctor/doctorDashboard.php';
                } else if (data.role === 'admin') {
                    window.location.href = 'admin/dashboard.php';
                } else {
                    window.location.reload();
                }
            }, 1000);
        } else {
            showAlert(data.message, 'danger');
        }
    } catch (error) {
        console.error('Login error:', error);
        showAlert('Login failed. Please try again.', 'danger');
    }
}

async function handleRegister(event) {
    event.preventDefault();
    
    const name = document.getElementById('registerName').value;
    const email = document.getElementById('registerEmail').value;
    const password = document.getElementById('registerPassword').value;
    const confirmPassword = document.getElementById('registerConfirmPassword').value;
    
    if (password !== confirmPassword) {
        showAlert('Passwords do not match!', 'danger');
        return;
    }
    
    try {
        const response = await fetch('php/register.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `name=${encodeURIComponent(name)}&email=${encodeURIComponent(email)}&password=${encodeURIComponent(password)}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            closeRegisterModal();
            showAlert(data.message, 'success');
            openVerificationModal(email, data.verification_code);
        } else {
            showAlert(data.message, 'danger');
        }
    } catch (error) {
        console.error('Registration error:', error);
        showAlert('Registration failed. Please try again.', 'danger');
    }
}

async function handleVerification(event) {
    event.preventDefault();
    
    const email = document.getElementById('verifyEmail').value;
    const code = document.getElementById('verifyCode').value;
    
    try {
        const response = await fetch('php/verify.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `email=${encodeURIComponent(email)}&code=${encodeURIComponent(code)}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            closeVerificationModal();
            showAlert(data.message, 'success');
            setTimeout(() => {
                openLoginModal();
            }, 1500);
        } else {
            showAlert(data.message, 'danger');
        }
    } catch (error) {
        console.error('Verification error:', error);
        showAlert('Verification failed. Please try again.', 'danger');
    }
}

function logout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = 'php/logout.php';
    }
}

// Doctor Functions
async function loadDoctors() {
    try {
        const response = await fetch('php/getDoctors.php');
        const doctors = await response.json();
        
        const grid = document.getElementById('doctorsGrid');
        grid.innerHTML = '';
        
        doctors.forEach(doctor => {
            const card = document.createElement('div');
            card.className = 'doctor-card';
            card.onclick = () => openDoctorModal(doctor.id);
            
            // Check if photo is external URL or local file
            const photoUrl = doctor.photo 
                ? (doctor.photo.startsWith('http') ? doctor.photo : `assets/doctors/${doctor.photo}`)
                : 'assets/doctors/default-doctor.svg';
            
            card.innerHTML = `
                <div class="doctor-photo">
                    <img src="${photoUrl}" alt="${doctor.name}" 
                         onerror="this.src='assets/doctors/default-doctor.svg'"
                         style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; margin: 0 auto 1rem; display: block; border: 3px solid var(--primary-color); box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                </div>
                <h3>${doctor.name}</h3>
                <p class="specialization">${doctor.specialization}</p>
                <p class="room-info"><i class="fas fa-door-open"></i> Room ${doctor.room_number}</p>
                <span class="doctor-status status-${doctor.status}">
                    ${doctor.status.charAt(0).toUpperCase() + doctor.status.slice(1)}
                </span>
            `;
            
            grid.appendChild(card);
        });
        
        // Also handle room card clicks
        document.querySelectorAll('.room-card').forEach((card, index) => {
            const doctorId = card.getAttribute('data-doctor-id');
            card.onclick = () => openDoctorModal(doctorId);
        });
    } catch (error) {
        console.error('Error loading doctors:', error);
    }
}

async function joinQueue(doctorId) {
    try {
        const response = await fetch('php/joinQueue.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `doctor_id=${doctorId}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            closeDoctorModal();
            showAlert(data.message, 'success');
            
            // IMMEDIATELY update queue display for real-time effect
            loadQueue();
            
            // Trigger immediate update for all related pages
            broadcastQueueUpdate();
            
            setTimeout(() => {
                window.location.href = 'patient/myQueue.php';
            }, 1500);
        } else {
            showAlert(data.message, 'danger');
        }
    } catch (error) {
        console.error('Error joining queue:', error);
        showAlert('Failed to join queue. Please try again.', 'danger');
    }
}

// Queue Functions
async function loadQueue() {
    try {
        const response = await fetch('php/fetchQueue.php?t=' + Date.now()); // Prevent caching
        const data = await response.json();
        
        const display = document.getElementById('queueDisplay');
        
        if (!display) {
            // Queue display element not found on this page, skip
            return;
        }
        
        if (!data.loggedIn) {
            display.innerHTML = `
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    Please login to view and join the queue.
                </div>
            `;
            return;
        }
        
        if (data.queues && data.queues.length > 0) {
            display.innerHTML = '<h3 style="text-align: center; margin-bottom: 2rem;">Active Queues</h3>';
            
            data.queues.forEach(queue => {
                const queueCard = document.createElement('div');
                queueCard.className = 'queue-card';
                
                queueCard.innerHTML = `
                    <div class="queue-header">
                        <div class="queue-number">Queue #${queue.queue_number}</div>
                        <span class="doctor-status status-${queue.status}">
                            ${queue.status.charAt(0).toUpperCase() + queue.status.slice(1)}
                        </span>
                    </div>
                    <div class="queue-info">
                        <div class="queue-info-item">
                            <label>Patient</label>
                            <span>${queue.patient_name}</span>
                        </div>
                        <div class="queue-info-item">
                            <label>Doctor</label>
                            <span>${queue.doctor_name}</span>
                        </div>
                        <div class="queue-info-item">
                            <label>Room</label>
                            <span>Room ${queue.room_number}</span>
                        </div>
                        <div class="queue-info-item">
                            <label>Joined</label>
                            <span>${formatTime(queue.timestamp)} (Current Time)</span>
                        </div>
                    </div>
                `;
                
                display.appendChild(queueCard);
            });
        } else {
            display.innerHTML = `
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    No active queues at the moment.
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading queue:', error);
    }
}

// Survey Functions
function initializeStarRating() {
    const stars = document.querySelectorAll('.star-rating i');
    
    stars.forEach(star => {
        star.addEventListener('click', function() {
            selectedRating = this.getAttribute('data-rating');
            document.getElementById('surveyRating').value = selectedRating;
            
            stars.forEach(s => {
                s.classList.remove('fas', 'active');
                s.classList.add('far');
            });
            
            for (let i = 0; i < selectedRating; i++) {
                stars[i].classList.remove('far');
                stars[i].classList.add('fas', 'active');
            }
        });
        
        star.addEventListener('mouseenter', function() {
            const rating = this.getAttribute('data-rating');
            stars.forEach((s, index) => {
                if (index < rating) {
                    s.classList.remove('far');
                    s.classList.add('fas');
                } else {
                    s.classList.remove('fas');
                    s.classList.add('far');
                }
            });
        });
    });
    
    document.querySelector('.star-rating').addEventListener('mouseleave', function() {
        stars.forEach((s, index) => {
            if (index < selectedRating) {
                s.classList.remove('far');
                s.classList.add('fas', 'active');
            } else {
                s.classList.remove('fas', 'active');
                s.classList.add('far');
            }
        });
    });
}

async function submitSurvey(event) {
    event.preventDefault();
    
    const rating = document.getElementById('surveyRating').value;
    const feedback = document.getElementById('surveyFeedback').value;
    
    if (!rating) {
        showAlert('Please select a rating', 'danger');
        return;
    }
    
    try {
        const response = await fetch('php/saveSurvey.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `rating=${rating}&feedback=${encodeURIComponent(feedback)}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            closeSurveyModal();
            showAlert(data.message, 'success');
            document.getElementById('surveyForm').reset();
            selectedRating = 0;
        } else {
            showAlert(data.message, 'danger');
        }
    } catch (error) {
        console.error('Survey submission error:', error);
        showAlert('Failed to submit survey. Please try again.', 'danger');
    }
}

// Newsletter Functions
async function subscribeNewsletter(event) {
    event.preventDefault();
    
    const email = document.getElementById('newsletterEmail').value;
    
    try {
        const response = await fetch('php/subscribeNewsletter.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `email=${encodeURIComponent(email)}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert(data.message, 'success');
            document.getElementById('newsletterEmail').value = '';
        } else {
            showAlert(data.message, 'danger');
        }
    } catch (error) {
        console.error('Newsletter subscription error:', error);
        showAlert('Subscription failed. Please try again.', 'danger');
    }
}

async function subscribeNewsletterExit(event) {
    event.preventDefault();
    
    const email = document.getElementById('exitEmail').value;
    
    try {
        const response = await fetch('php/subscribeNewsletter.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `email=${encodeURIComponent(email)}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            closeExitModal();
            showAlert(data.message, 'success');
        } else {
            showAlert(data.message, 'danger');
        }
    } catch (error) {
        console.error('Newsletter subscription error:', error);
        showAlert('Subscription failed. Please try again.', 'danger');
    }
}

// Exit Intent - ENHANCED WITH DEBUGGING
function initializeExitIntent() {
    console.log('🎯 Exit-Intent system initializing...');
    
    // Enhanced exit-intent detection with better browser compatibility
    document.addEventListener('mouseleave', function(e) {
        console.log('Mouse leave detected: clientY=' + e.clientY + ', exitIntentShown=' + exitIntentShown);
        
        // More robust detection for different browsers
        if ((e.clientY <= 0 || e.pageY <= 0) && !exitIntentShown) {
            console.log('🚀 Exit-Intent TRIGGERED!');
            openExitModal();
        }
    });
    
    // Additional detection method for better coverage
    document.addEventListener('mouseout', function(e) {
        // Check if mouse is leaving to the top of the document
        if (!e.relatedTarget && e.clientY <= 0 && !exitIntentShown) {
            console.log('🚀 Exit-Intent TRIGGERED via mouseout!');
            openExitModal();
        }
    });
    
    console.log('✅ Exit-Intent system ready!');
}

// Chat Widget Functions
function initializeChatWidget() {
    // Chat starts closed by default
    
    // Add enter key support
    document.getElementById('chatInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            sendChatMessageFromInput();
        }
    });
}

function toggleChat() {
    const chatWidget = document.getElementById('chatWidget');
    chatWidget.classList.toggle('open');
}

function sendChatMessageFromInput() {
    const input = document.getElementById('chatInput');
    const message = input.value.trim();
    
    if (message) {
        sendChatMessage(message);
        input.value = '';
    }
}

function sendChatMessage(message) {
    const chatMessages = document.getElementById('chatMessages');
    
    // Add user message
    const userMessage = document.createElement('div');
    userMessage.className = 'chat-message user-message';
    userMessage.innerHTML = `<p>${message}</p>`;
    chatMessages.appendChild(userMessage);
    
    // Scroll to bottom
    chatMessages.scrollTop = chatMessages.scrollHeight;
    
    // Get bot response
    setTimeout(() => {
        const botResponse = getBotResponse(message);
        const botMessage = document.createElement('div');
        botMessage.className = 'chat-message bot-message';
        botMessage.innerHTML = `
            <p>${botResponse.message}</p>
            ${botResponse.suggestions ? `
                <div class="chat-suggestions">
                    ${botResponse.suggestions.map(s => `<button onclick="sendChatMessage('${s}')">${s}</button>`).join('')}
                </div>
            ` : ''}
        `;
        chatMessages.appendChild(botMessage);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }, 500);
}

function getBotResponse(message) {
    const msg = message.toLowerCase();
    
    // Clinic Hours
    if (msg.includes('hours') || msg.includes('open') || msg.includes('time') || msg.includes('oras')) {
        return {
            message: '🕐 Our clinic is open Monday to Saturday, 8:00 AM - 5:00 PM. We are closed on Sundays.',
            suggestions: ['📋 Services', '📅 Book Appointment', '📍 Location']
        };
    }
    
    // Services
    if (msg.includes('service') || msg.includes('treatment') || msg.includes('serbisyo')) {
        return {
            message: '🏥 We offer General Medicine, Cardiology, Pediatrics, and Dermatology services. All our doctors are highly qualified specialists.',
            suggestions: ['👨‍⚕️ Our Doctors', '💰 Pricing', '📅 Book Appointment']
        };
    }
    
    // Doctors
    if (msg.includes('doctor') || msg.includes('specialist') || msg.includes('doktor')) {
        return {
            message: '👨‍⚕️ We have 4 specialist doctors: Dr. John Smith (General Medicine), Dr. Sarah Johnson (Cardiology), Dr. Michael Chen (Pediatrics), and Dr. Maria Garcia (Dermatology).',
            suggestions: ['📅 Book Appointment', '🕐 Clinic Hours', '📍 Location']
        };
    }
    
    // Appointments
    if (msg.includes('appointment') || msg.includes('book') || msg.includes('schedule')) {
        return {
            message: '📅 To book an appointment: 1) Register an account, 2) Login, 3) View our doctors, 4) Click "Join Queue". You can monitor your queue position in real-time!',
            suggestions: ['📝 Register', '🔐 Login', '👨‍⚕️ Our Doctors']
        };
    }
    
    // Queue System
    if (msg.includes('queue') || msg.includes('wait') || msg.includes('pila')) {
        return {
            message: '📋 Our smart queue system lets you monitor your position in real-time. You\'ll receive notifications when it\'s your turn. You can also cancel your queue anytime.',
            suggestions: ['📅 Book Appointment', '❌ Cancel Queue', '🔐 Login']
        };
    }
    
    // Registration
    if (msg.includes('register') || msg.includes('sign up') || msg.includes('account')) {
        return {
            message: '📝 To register: 1) Click "Register" button, 2) Fill in your details, 3) Get your 6-digit verification code, 4) Verify your email. Then you can login and book appointments!',
            suggestions: ['✉️ Email Verification', '🔐 Login', '📅 Book Appointment']
        };
    }
    
    // Email Verification
    if (msg.includes('verif') || msg.includes('code') || msg.includes('email')) {
        return {
            message: '✉️ After registration, you\'ll receive a 6-digit verification code. Enter this code to activate your account. If you didn\'t receive it, please check your spam folder.',
            suggestions: ['📝 Register', '🔐 Login', '📞 Contact']
        };
    }
    
    // Login
    if (msg.includes('login') || msg.includes('sign in')) {
        return {
            message: '🔐 To login: Click the "Login" button and select your role (Patient, Doctor, or Admin). Use your registered email and password.',
            suggestions: ['📝 Register', '✉️ Email Verification', '📅 Book Appointment']
        };
    }
    
    // Location
    if (msg.includes('location') || msg.includes('address') || msg.includes('where')) {
        return {
            message: '📍 We are located at 123 Healthcare Street, Medical District, City. You can find us easily on the map!',
            suggestions: ['📞 Contact', '🕐 Clinic Hours', '🚗 Directions']
        };
    }
    
    // Contact
    if (msg.includes('contact') || msg.includes('phone') || msg.includes('call')) {
        return {
            message: '📞 Contact us at: Phone: (123) 456-7890, Emergency: (123) 456-7899, Email: info@smartclinic.com',
            suggestions: ['📍 Location', '🕐 Clinic Hours', '🚨 Emergency']
        };
    }
    
    // Pricing
    if (msg.includes('price') || msg.includes('cost') || msg.includes('fee') || msg.includes('magkano')) {
        return {
            message: '💰 Consultation fees vary by specialist. General consultation starts at $50. Please call us for detailed pricing information.',
            suggestions: ['📋 Services', '💳 Payment', '📞 Contact']
        };
    }
    
    // Payment
    if (msg.includes('payment') || msg.includes('pay') || msg.includes('bayad')) {
        return {
            message: '💳 We accept cash, credit cards, debit cards, and major health insurance providers. Payment is made after consultation.',
            suggestions: ['💰 Pricing', '📋 Services', '🏥 Insurance']
        };
    }
    
    // Emergency
    if (msg.includes('emergency') || msg.includes('urgent') || msg.includes('emerhensya')) {
        return {
            message: '🚨 For medical emergencies, please call our emergency line: (123) 456-7899 or visit the nearest emergency room immediately. Do not wait for an appointment!',
            suggestions: ['📞 Contact', '📍 Location']
        };
    }
    
    // Cancel Queue
    if (msg.includes('cancel') || msg.includes('remove')) {
        return {
            message: '❌ To cancel your queue: Login to your account, go to "My Queue", and click the "Cancel Queue" button. There are no cancellation fees.',
            suggestions: ['🔐 Login', '📋 Queue System', '📞 Contact']
        };
    }
    
    // Default response
    return {
        message: '🤔 I can help you with information about our clinic hours, services, doctors, appointments, and more. What would you like to know?',
        suggestions: ['🕐 Clinic Hours', '👨‍⚕️ Our Doctors', '📅 Book Appointment', '📍 Location']
    };
}

// Utility Functions
function showAlert(message, type) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
    alertDiv.style.position = 'fixed';
    alertDiv.style.top = '100px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '3000';
    alertDiv.style.minWidth = '300px';
    alertDiv.style.animation = 'slideIn 0.3s ease';
    
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => {
            document.body.removeChild(alertDiv);
        }, 300);
    }, 3000);
}

function formatTime(timestamp) {
    // Create date object from timestamp
    const date = new Date(timestamp);
    
    // Format to Philippine time (current local time)
    return date.toLocaleString('en-PH', { 
        hour: '2-digit', 
        minute: '2-digit',
        hour12: true,
        timeZone: 'Asia/Manila'
    });
}

// Real-time queue update broadcast
function broadcastQueueUpdate() {
    // Use localStorage to notify other tabs/pages about queue changes
    localStorage.setItem('queueUpdated', Date.now());
    
    // Also trigger immediate update on current page
    setTimeout(() => {
        loadQueue();
    }, 100);
}

// Listen for queue updates from other tabs/pages
window.addEventListener('storage', function(e) {
    if (e.key === 'queueUpdated') {
        // Another tab updated the queue, refresh our view
        setTimeout(() => {
            loadQueue();
        }, 200);
    }
});

// Social Share - Copy to Clipboard
function copyToClipboard(text) {
    // Create temporary input
    const tempInput = document.createElement('input');
    tempInput.value = text;
    document.body.appendChild(tempInput);
    tempInput.select();
    
    try {
        // Copy to clipboard
        document.execCommand('copy');
        showAlert('Link copied to clipboard!', 'success');
    } catch (err) {
        showAlert('Failed to copy link', 'danger');
    }
    
    // Remove temporary input
    document.body.removeChild(tempInput);
}

// Close modals when clicking outside
window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.classList.remove('show');
        }
    });
}

// Duplicate handler removed - using the one in initializeHamburgerMenu() instead

// ============================================
// SSO/OAuth Functions
// ============================================

function loginWithGoogle() {
    // Check if OAuth is configured by attempting the login
    window.location.href = 'php/oauth-google-login.php';
}

function loginWithFacebook() {
    // Check if OAuth is configured by attempting the login
    window.location.href = 'php/oauth-facebook-login.php';
}

function registerWithGoogle() {
    // For registration, we use the same Google login flow
    // The system will create a new account if email doesn't exist
    window.location.href = 'php/oauth-google-login.php';
}

function registerWithFacebook() {
    // For registration, we use the same Facebook login flow
    // The system will create a new account if email doesn't exist
    window.location.href = 'php/oauth-facebook-login.php';
}

// ============================================
// OAuth Development Mode Handler
// ============================================
function showOAuthDemoMessage() {
    const urlParams = new URLSearchParams(window.location.search);
    const info = urlParams.get('info');
    const provider = urlParams.get('provider');
    
    if (info === 'demo_login') {
        // Demo mode - seamless redirect to login
        const providerName = provider === 'google' ? 'Google' : 'Facebook';
        console.log(`${providerName} SSO: Demo mode - redirecting to regular login.`);
        
        // Clean URL immediately
        window.history.replaceState({}, document.title, window.location.pathname);
        
        // Automatically open login modal for seamless experience
        setTimeout(() => {
            openLoginModal();
        }, 100);
    } else if (info === 'oauth_fallback' || info === 'oauth_dev_mode') {
        // Legacy handlers - also redirect to login
        console.log(`OAuth: Redirected to regular login.`);
        window.history.replaceState({}, document.title, window.location.pathname);
        setTimeout(() => {
            openLoginModal();
        }, 100);
    }
}

// Mini alert - less intrusive than the main alert
function showMiniAlert(message) {
    const alertDiv = document.createElement('div');
    alertDiv.style.cssText = `
        position: fixed;
        top: 80px;
        right: 20px;
        z-index: 10000;
        background: #f3f4f6;
        color: #374151;
        padding: 0.75rem 1rem;
        border-radius: 6px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        max-width: 300px;
        font-family: system-ui, -apple-system, sans-serif;
        font-size: 13px;
        border-left: 3px solid #6b7280;
        animation: slideIn 0.3s ease-out;
    `;
    
    alertDiv.innerHTML = `
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
            <div>${message}</div>
            <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: #6b7280; font-size: 16px; cursor: pointer; padding: 0;">&times;</button>
        </div>
    `;
    
    document.body.appendChild(alertDiv);
    
    // Auto remove after 4 seconds
    setTimeout(() => {
        if (alertDiv.parentElement) {
            alertDiv.remove();
        }
    }, 4000);
}

// Enhanced alert function for better UI
function showAlert(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 10000;
        background: ${type === 'info' ? '#3b82f6' : type === 'success' ? '#10b981' : '#ef4444'};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        max-width: 400px;
        font-family: system-ui, -apple-system, sans-serif;
        font-size: 14px;
        line-height: 1.4;
        animation: slideIn 0.3s ease-out;
    `;
    
    alertDiv.innerHTML = `
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem;">
            <div style="white-space: pre-line;">${message}</div>
            <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: white; font-size: 18px; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
        </div>
    `;
    
    document.body.appendChild(alertDiv);
    
    // Auto remove after 8 seconds
    setTimeout(() => {
        if (alertDiv.parentElement) {
            alertDiv.remove();
        }
    }, 8000);
}

// Add CSS animation
if (!document.querySelector('#oauth-animations')) {
    const style = document.createElement('style');
    style.id = 'oauth-animations';
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
}
