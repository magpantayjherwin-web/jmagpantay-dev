<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    header('Location: ../index.php');
    exit;
}

// Get doctor info
$doctorsFile = '../database/doctors.xml';
$doctorsXml = simplexml_load_file($doctorsFile);
$doctorInfo = null;

foreach ($doctorsXml->doctor as $doctor) {
    if ((string)$doctor->user_id === $_SESSION['user_id']) {
        $doctorInfo = $doctor;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - Smart Clinic</title>
    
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
        /* Doctor Dashboard Specific Styles */
        body {
            background: var(--gray-50);
            font-family: 'Inter', sans-serif;
        }
        
        .doctor-header {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 1.5rem 0;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .doctor-header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .doctor-header p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
        }
        
        /* FIXED: Match homepage container margins with proper edge spacing */
        .doctor-header .container {
            max-width: 100%;
            margin: 0;
            padding: 0;
        }
        .doctor-header .d-flex {
            max-width: 100%;
            margin: 0;
        }
        
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px 2rem 20px;
        }
        
        /* Stats Cards - Force single row, no wrap, no slide */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr); /* exactly 4 columns */
            grid-auto-flow: column; /* keep items flowing horizontally */
            grid-auto-columns: 1fr; /* ensure no second row */
            gap: 1rem;
            margin-bottom: 2rem;
            width: 100%;
        }
        .stat-card { min-width: 0; }
        .stat-icon { width: 42px; height: 42px; font-size: 1.15rem; }
        .stat-value { font-size: 1.15rem; }
        
        .stat-card {
            background: white;
            padding: 1.25rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
        }
        
        .stat-card.stat-success { border-left-color: var(--success); }
        .stat-card.stat-primary { border-left-color: var(--primary-blue); }
        .stat-card.stat-warning { border-left-color: var(--warning); }
        .stat-card.stat-info { border-left-color: var(--info); }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            flex-shrink: 0;
            position: relative;
            z-index: 1;
        }
        
        .stat-card.stat-success .stat-icon {
            background: linear-gradient(135deg, var(--success), #059669);
        }
        .stat-card.stat-primary .stat-icon {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-dark));
        }
        .stat-card.stat-warning .stat-icon {
            background: linear-gradient(135deg, var(--warning), #d97706);
        }
        .stat-card.stat-info .stat-icon {
            background: linear-gradient(135deg, var(--info), #2563eb);
        }
        
        .stat-content {
            flex: 1;
            position: relative;
            z-index: 1;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: var(--gray-600);
            font-weight: 500;
            margin-bottom: 0.25rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gray-800);
            line-height: 1;
        }
        
        /* Action Cards - Single Row Only */
        .actions-grid {
            display: flex;
            flex-wrap: nowrap;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .action-card {
            background: white;
            padding: 1.5rem 1.25rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.08);
            flex: 1 1 200px;
            min-width: 180px;
            max-width: 250px;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
            border-color: rgba(16, 185, 129, 0.2);
        }
        
        .action-card i {
            font-size: 1.75rem;
            color: var(--success);
            margin-bottom: 0.75rem;
        }
        
        .action-card h3 {
            color: var(--gray-800);
            margin-bottom: 0.5rem;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .action-card p {
            color: var(--gray-600);
            font-size: 0.875rem;
            margin: 0;
        }
        
        /* Section headings */
        .dashboard-container h2 {
            font-size: 1.25rem !important;
            font-weight: 700;
            background: linear-gradient(135deg, #1e293b 0%, #10b981 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Header text size */
        .doctor-header p {
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <!-- Modern Header -->
    <div class="doctor-header">
        <div class="container">
            <div class="d-flex align-items-center" style="padding: 0;">
                <div style="flex: 0 0 auto; margin-left: 96px;">
                    <h1><i class="fas fa-user-md"></i> Doctor Dashboard</h1>
                    <p style="margin: 0;">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 
                    <?php if ($doctorInfo): ?>
                        <span style="opacity: 0.9;">| <?php echo htmlspecialchars($doctorInfo->specialization); ?> | Room <?php echo htmlspecialchars($doctorInfo->room_number); ?></span>
                    <?php endif; ?>
                    </p>
                </div>
                <div style="flex: 1; min-width: 730px;"></div>
                <div class="nav-buttons" style="display: flex; gap: 1rem; align-items: center; flex: 0 0 auto;">
                    <button class="btn btn-primary" onclick="window.location.href='../index.php'" style="font-size: 0.9rem; padding: 0.625rem 1.5rem; font-weight: 600; border-radius: 6px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; color: white; box-shadow: 0 2px 8px rgba(16, 185, 129, 0.25);">
                        <i class="fas fa-home"></i> Home
                    </button>
                    <button class="btn btn-outline-light" onclick="logout()" style="font-size: 0.9rem; padding: 0.625rem 1.5rem; font-weight: 600; border-radius: 6px; border: 1.5px solid white; color: white; background: transparent; margin-right: 96px;">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-container">
        <!-- Statistics Overview -->
        <h2 class="mb-4" style="font-size: 1.5rem; font-weight: 700; color: var(--gray-800);">
            <i class="fas fa-chart-line"></i> My Statistics
        </h2>
        <div class="stats-grid" id="statsGrid">
            <!-- Stats will be loaded here -->
        </div>

        <!-- Quick Actions -->
        <h2 class="mb-4 mt-5" style="font-size: 1.5rem; font-weight: 700; color: var(--gray-800);">
            <i class="fas fa-bolt"></i> Quick Actions
        </h2>
        <div class="actions-grid">
            <div class="action-card" onclick="window.location.href='viewPatients.php'">
                <i class="fas fa-users"></i>
                <h3>View My Patients</h3>
                <p>See all patients in your queue</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='viewNotes.php'">
                <i class="fas fa-notes-medical"></i>
                <h3>Consultation Notes</h3>
                <p>View and manage patient notes</p>
            </div>
            
            <div class="action-card" onclick="exportData('doctor')">
                <i class="fas fa-file-export"></i>
                <h3>Export My Data</h3>
                <p>Download all your data</p>
            </div>
            
            <div class="action-card" onclick="exportData('notes')">
                <i class="fas fa-file-medical"></i>
                <h3>Export Notes</h3>
                <p>Download consultation notes</p>
            </div>
            
            <div class="action-card" onclick="exportData('queue')">
                <i class="fas fa-list"></i>
                <h3>Export Queue</h3>
                <p>Download queue history</p>
            </div>
            
            <div class="action-card" onclick="changeStatus()">
                <i class="fas fa-toggle-on"></i>
                <h3>Change Status</h3>
                <p>Update your availability</p>
            </div>
        </div>
    </div>

    <!-- Bootstrap 4 JS Bundle -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function loadStats() {
            fetch('getMyStats.php')
                .then(response => response.json())
                .then(data => {
                    const statsGrid = document.getElementById('statsGrid');
                    statsGrid.innerHTML = `
                        <div class="stat-card stat-warning animate-fade-in-up">
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Patients Waiting</div>
                                <div class="stat-value">${data.waiting || 0}</div>
                            </div>
                        </div>
                        <div class="stat-card stat-info animate-fade-in-up stagger-1">
                            <div class="stat-icon">
                                <i class="fas fa-stethoscope"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">In Consultation</div>
                                <div class="stat-value">${data.in_consultation || 0}</div>
                            </div>
                        </div>
                        <div class="stat-card stat-success animate-fade-in-up stagger-2">
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Completed Today</div>
                                <div class="stat-value">${data.completed_today || 0}</div>
                            </div>
                        </div>
                        <div class="stat-card stat-primary animate-fade-in-up stagger-3">
                            <div class="stat-icon">
                                <i class="fas fa-notes-medical"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Notes</div>
                                <div class="stat-value">${data.total_notes || 0}</div>
                            </div>
                        </div>
                    `;
                })
                .catch(error => console.error('Error loading stats:', error));
        }

        function exportData(type) {
            // Export doctor's own data as XML
            let url = '';
            
            switch(type) {
                case 'doctor':
                    url = 'exportMyData.php?type=all'; // Exports my_data_YYYY-MM-DD.xml
                    break;
                case 'notes':
                    url = 'exportMyData.php?type=notes'; // Exports my_notes_YYYY-MM-DD.xml
                    break;
                case 'queue':
                    url = 'exportMyData.php?type=queue'; // Exports my_queue_history_YYYY-MM-DD.xml
                    break;
            }
            
            // Download the XML file
            window.location.href = url;
        }

        function changeStatus() {
            // Show modal to change availability status
            const currentStatus = '<?php echo (string)$doctorInfo->status; ?>';
            const newStatus = currentStatus === 'available' ? 'unavailable' : 'available';
            const confirmMsg = `Change your status to "${newStatus}"?`;
            
            if (confirm(confirmMsg)) {
                fetch('changeMyStatus.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'status=' + newStatus
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Status updated successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error updating status: ' + error.message);
                });
            }
        }

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../php/logout.php';
            }
        }

        // Initialize
        loadStats();
        setInterval(loadStats, 10000); // Refresh every 10 seconds
        // Real-time consultation timer functionality
        function updateConsultationTimers() {
            document.querySelectorAll('[data-consultation-start]').forEach(element => {
                const startTime = element.getAttribute('data-consultation-start');
                if (startTime && startTime !== 'undefined') {
                    const start = new Date(startTime);
                    const now = new Date();
                    const duration = Math.floor((now - start) / 1000); // seconds
                    
                    const hours = Math.floor(duration / 3600);
                    const minutes = Math.floor((duration % 3600) / 60);
                    const seconds = duration % 60;
                    
                    const timerDisplay = element.querySelector('.consultation-timer-display');
                    if (timerDisplay) {
                        timerDisplay.textContent = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                    }
                }
            });
        }

        // Start timer updates when page loads
        setInterval(updateConsultationTimers, 1000);
        
        // Initialize timers on page load
        setTimeout(updateConsultationTimers, 500);

    </script>
</body>
</html>
