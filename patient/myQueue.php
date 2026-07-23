<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'patient') {
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Queue - Smart Clinic</title>
    
    <!-- Bootstrap 4 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Standardized Button Styles -->
    <link rel="stylesheet" href="../assets/css/buttons-standard.css?v=<?php echo time(); ?>">
    
    <!-- Custom Enhanced CSS -->
    <link rel="stylesheet" href="../assets/css/bootstrap-enhanced.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/css/dashboard-professional.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../style.css">
    <style>
        /* Patient Panel Specific Styles */
        body {
            background: var(--gray-50);
            font-family: 'Inter', sans-serif;
        }
        
        .patient-header {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
        }
        
        .patient-header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
        }
        .patient-header h1 i {
            font-size: 1.5rem;
        }
        
        .patient-header p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
        }
        
        /* FIXED: Match homepage container margins (1200px max-width, 20px padding) */
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px 3rem 20px;
        }
        .queue-status-card {
            background: var(--white-color);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
        }
        .queue-status-large {
            text-align: center;
            padding: 3rem;
        }
        .queue-number-large {
            font-size: 3rem;
            font-weight: 800;
            color: var(--primary-color);
            margin: 1rem 0;
        }
        .status-badge {
            display: inline-block;
            padding: 1rem 2rem;
            border-radius: 30px;
            font-size: 1.2rem;
            font-weight: 600;
            margin: 1rem 0;
        }
        .status-waiting {
            background: rgba(243, 156, 18, 0.2);
            color: var(--warning-color);
        }
        .status-in-consultation {
            background: rgba(74, 144, 226, 0.2);
            color: var(--primary-color);
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        .info-item {
            text-align: center;
        }
        .info-item i {
            font-size: 1.5rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        .info-item label {
            display: block;
            color: var(--gray-color);
            margin-bottom: 0.5rem;
        }
        .info-item .value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-color);
        }
        .no-queue {
            text-align: center;
            padding: 4rem 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .no-queue i {
            font-size: 3rem;
            color: var(--gray-color);
            margin-bottom: 1rem;
        }
        .no-queue button {
            margin: 0 auto;
        }
        .refresh-indicator {
            text-align: center;
            color: var(--gray-color);
            font-size: 0.9rem;
            margin-top: 1rem;
        }
        .pulse {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        /* Enhanced Alert Animations */
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        /* Patient Alert Styles */
        .patient-alert {
            font-family: 'Inter', sans-serif !important;
        }
    </style>
</head>
<body>
    <!-- Modern Header -->
    <div class="patient-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-user-circle"></i> My Queue Status</h1>
                    <p>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! Track your consultation queue</p>
                </div>
                <div>
                    <button class="btn btn-light" onclick="window.location.href='../index.php'">
                        <i class="fas fa-home"></i> Home
                    </button>
                    <button class="btn btn-outline-light ml-2" onclick="logout()">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-container">
        <div class="dashboard-header" style="display:none;">
            <h1><i class="fas fa-user-circle"></i> Patient Dashboard</h1>
            <p>Monitor your queue status in real-time</p>
        </div>

        <div id="queueStatusDisplay">
            <!-- Queue status will be loaded here -->
        </div>

        <div class="refresh-indicator">
            <i class="fas fa-sync-alt pulse"></i> Auto-refreshing every 3 seconds
        </div>
    </div>

    <!-- Bootstrap 4 JS Bundle -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let refreshInterval;

        function loadMyQueue() {
            fetch('../php/getMyQueue.php')
                .then(response => response.json())
                .then(data => {
                    const display = document.getElementById('queueStatusDisplay');
                    
                    if (data.success && data.queue) {
                        const queue = data.queue;
                        let statusClass = 'status-waiting';
                        let statusText = 'Waiting';
                        let statusIcon = 'fa-clock';
                        
                        if (queue.status === 'in-consultation') {
                            statusClass = 'status-in-consultation';
                            statusText = 'In Consultation';
                            statusIcon = 'fa-stethoscope';
                        }
                        
                        display.innerHTML = `
                            <div class="queue-status-card">
                                <div class="queue-status-large">
                                    <h2><i class="fas ${statusIcon}"></i> Your Queue</h2>
                                    <div class="queue-number-large">#${queue.queue_number}</div>
                                    <div class="status-badge ${statusClass}">
                                        ${statusText}
                                    </div>
                                </div>
                                
                                
                                <div class="info-grid">
                                    <div class="info-item">
                                        <i class="fas fa-user-md"></i>
                                        <label>Doctor</label>
                                        <div class="value">${queue.doctor_name}</div>
                                    </div>
                                    <div class="info-item">
                                        <i class="fas fa-stethoscope"></i>
                                        <label>Specialization</label>
                                        <div class="value">${queue.specialization}</div>
                                    </div>
                                    <div class="info-item">
                                        <i class="fas fa-door-open"></i>
                                        <label>Room</label>
                                        <div class="value">Room ${queue.room_number}</div>
                                    </div>
                                    <div class="info-item">
                                        <i class="fas fa-users"></i>
                                        <label>People Ahead</label>
                                        <div class="value">${queue.people_ahead}</div>
                                        ${queue.waiting_ahead > 0 ? `<small class="text-muted">${queue.waiting_ahead} waiting</small>` : ''}
                                    </div>
                                    <div class="info-item">
                                        <i class="fas fa-clock"></i>
                                        <label>Wait Time</label>
                                        <div class="value" style="color: ${getWaitTimeFromTimestamp(queue.timestamp) >= 30 ? '#dc3545' : getWaitTimeFromTimestamp(queue.timestamp) >= 15 ? '#ffc107' : '#28a745'};">
                                            ${getWaitTimeFromTimestamp(queue.timestamp)} min
                                        </div>
                                        <small class="text-muted">Since joining queue</small>
                                    </div>
                                    <div class="info-item">
                                        <i class="fas fa-calendar-check"></i>
                                        <label>Joined At</label>
                                        <div class="value">${formatTime(queue.timestamp)}</div>
                                    </div>
                                </div>
                                
                                ${queue.status === 'waiting' ? `
                                    <div style="text-align: center; margin-top: 2rem;">
                                        <button class="btn btn-danger btn-large" onclick="cancelMyQueue()">
                                            <i class="fas fa-times"></i> Cancel Queue
                                        </button>
                                    </div>
                                ` : ''}
                                
                                <!-- Queue Status Summary -->
                                ${queue.people_ahead > 0 ? `
                                    <div class="alert alert-primary" style="margin-top: 2rem; background: rgba(74, 144, 226, 0.1); border: 1px solid rgba(74, 144, 226, 0.3);">
                                        <div class="text-center">
                                            <h5><i class="fas fa-info-circle"></i> Queue Status</h5>
                                            ${queue.current_consultation ? `
                                                <p class="mb-2">
                                                    <strong>Current:</strong> Queue #${queue.current_consultation.queue_number} in consultation 
                                                    <span class="badge badge-primary">${getConsultationDuration(queue.current_consultation.start_time)} min</span>
                                                </p>
                                                <p class="mb-1">
                                                    <strong>Your Wait Time:</strong> ${getWaitTimeFromTimestamp(queue.timestamp)} minutes 
                                                    <span class="text-muted">(since joining)</span>
                                                </p>
                                                ${queue.waiting_ahead > 0 ? `
                                                    <p class="mb-0">
                                                        <strong>Your Position:</strong> ${queue.waiting_ahead + 1}${getOrdinalSuffix(queue.waiting_ahead + 1)} in line
                                                        <span class="text-muted">(${queue.waiting_ahead} waiting ahead)</span>
                                                    </p>
                                                ` : `
                                                    <p class="mb-0 text-success">
                                                        <i class="fas fa-arrow-up"></i> <strong>You're next!</strong> Please get ready
                                                    </p>
                                                `}
                                            ` : `
                                                <p class="mb-1">
                                                    <strong>Your Wait Time:</strong> ${getWaitTimeFromTimestamp(queue.timestamp)} minutes 
                                                    <span class="text-muted">(since joining)</span>
                                                </p>
                                                <p class="mb-0">
                                                    No current consultation. You are ${queue.people_ahead}${getOrdinalSuffix(queue.people_ahead)} in line.
                                                </p>
                                            `}
                                        </div>
                                    </div>
                                ` : ''}
                                
                                ${queue.status === 'in-consultation' ? `
                                    <div class="alert alert-success" style="margin-top: 2rem; text-align: center; font-size: 1.2rem;">
                                        <i class="fas fa-bell"></i> It's your turn! Please proceed to Room ${queue.room_number}
                                    </div>
                                ` : ''}
                            </div>
                        `;
                        
                        // Notify when consultation starts
                        if (queue.status === 'in-consultation') {
                            notifyPatient();
                        }
                    } else {
                        display.innerHTML = `
                            <div class="queue-status-card">
                                <div class="no-queue">
                                    <i class="fas fa-clipboard-list"></i>
                                    <h2>No Active Queue</h2>
                                    <p>You are not currently in any queue.</p>
                                    <button class="btn btn-primary" onclick="window.location.href='../index.php#doctors'" style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem; padding: 1.5rem 3rem;">
                                        <i class="fas fa-plus" style="font-size: 3rem;"></i>
                                        <span style="font-size: 1rem; font-weight: 600;">Join Queue</span>
                                    </button>
                                </div>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error loading queue:', error);
                });
        }

        function cancelMyQueue() {
            if (confirm('Are you sure you want to cancel your queue?')) {
                fetch('../php/cancelQueue.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        loadMyQueue();
                    } else {
                        showAlert(data.message, 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error cancelling queue:', error);
                    showAlert('Failed to cancel queue', 'danger');
                });
            }
        }

        function notifyPatient() {
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Smart Clinic', {
                    body: "It's your turn! Please proceed to the consultation room.",
                    icon: '../assets/logo.png'
                });
            }
        }

        function formatTime(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        }

        function getOrdinalSuffix(num) {
            const j = num % 10;
            const k = num % 100;
            if (j === 1 && k !== 11) return "st";
            if (j === 2 && k !== 12) return "nd";
            if (j === 3 && k !== 13) return "rd";
            return "th";
        }

        function getWaitTimeFromTimestamp(timestamp) {
            const start = new Date(timestamp);
            const now = new Date();
            const diff = Math.floor((now - start) / 60000); // minutes
            return diff;
        }

        function getConsultationDuration(startTime) {
            if (!startTime) return 0;
            const start = new Date(startTime);
            const now = new Date();
            const diff = Math.floor((now - start) / 60000); // minutes
            return diff;
        }

        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `patient-alert patient-alert-${type}`;
            alertDiv.innerHTML = `
                <div class="alert-content">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-triangle' : 'info-circle'}"></i>
                    <span class="alert-message">${message}</span>
                    <button class="alert-close" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            // Enhanced styling to match system design
            alertDiv.style.cssText = `
                position: fixed;
                top: 100px;
                right: 20px;
                z-index: 9999;
                min-width: 350px;
                max-width: 500px;
                background: ${type === 'success' ? '#d4edda' : type === 'danger' ? '#f8d7da' : '#d1ecf1'};
                border: 1px solid ${type === 'success' ? '#c3e6cb' : type === 'danger' ? '#f5c6cb' : '#bee5eb'};
                border-radius: 12px;
                box-shadow: 0 8px 25px rgba(0,0,0,0.15);
                font-family: 'Inter', sans-serif;
                animation: slideIn 0.3s ease-out;
            `;
            
            // Style the alert content
            const alertContent = alertDiv.querySelector('.alert-content');
            alertContent.style.cssText = `
                display: flex;
                align-items: center;
                padding: 1rem 1.25rem;
                gap: 0.75rem;
            `;
            
            // Style the icon
            const icon = alertDiv.querySelector('i');
            icon.style.cssText = `
                color: ${type === 'success' ? '#155724' : type === 'danger' ? '#721c24' : '#0c5460'};
                font-size: 1.25rem;
                flex-shrink: 0;
            `;
            
            // Style the message
            const message_elem = alertDiv.querySelector('.alert-message');
            message_elem.style.cssText = `
                color: ${type === 'success' ? '#155724' : type === 'danger' ? '#721c24' : '#0c5460'};
                font-weight: 500;
                flex: 1;
                line-height: 1.4;
            `;
            
            // Style the close button
            const closeBtn = alertDiv.querySelector('.alert-close');
            closeBtn.style.cssText = `
                background: none;
                border: none;
                color: ${type === 'success' ? '#155724' : type === 'danger' ? '#721c24' : '#0c5460'};
                cursor: pointer;
                padding: 0;
                font-size: 0.9rem;
                opacity: 0.7;
                transition: opacity 0.2s ease;
            `;
            
            closeBtn.onmouseover = () => closeBtn.style.opacity = '1';
            closeBtn.onmouseout = () => closeBtn.style.opacity = '0.7';
            
            document.body.appendChild(alertDiv);
            
            // Auto-remove after 4 seconds
            setTimeout(() => {
                if (alertDiv && alertDiv.parentNode) {
                    alertDiv.style.animation = 'slideOut 0.3s ease-in';
                    setTimeout(() => {
                        if (alertDiv && alertDiv.parentNode) {
                            document.body.removeChild(alertDiv);
                        }
                    }, 300);
                }
            }, 4000);
        }


        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../php/logout.php';
            }
        }

        // Request notification permission
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }

        // Initialize
        loadMyQueue();
        refreshInterval = setInterval(loadMyQueue, 3000);
    </script>
</body>
</html>
