<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Smart Clinic</title>
    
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
        /* Admin Dashboard Specific Styles */
        /* FIXED: Match homepage container margins (1200px max-width, 20px padding) */
        :root { --admin-left-pad: 20px; --admin-right-pad: 20px; }
        body {
            background: var(--gray-50);
            font-family: 'Inter', sans-serif;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #2563eb 0%, #10b981 100%);
            color: white;
            padding: 0;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            min-height: 70px;
        }
        
        .admin-header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            padding-left: 0 !important;
        }
        
        .admin-header .d-flex > div:first-child {
            margin-right: auto !important;
        }
        
        .admin-header .d-flex > div:last-child {
            margin-left: auto !important;
        }
        
        .admin-header p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
        }
        
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 96px 2rem 96px !important;
        }
        
        /* FIXED: Prevent cards from being cut off - allow wrapping if needed */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
            width: 100%;
        }
        /* Make sure cards can shrink to fit one row */
        .stat-card { min-width: 0; }
        .stat-icon { width: 42px; height: 42px; font-size: 1.15rem; }
        .stat-value { font-size: 1.15rem; }
        .stat-card .value { font-size: 1.15rem; }
        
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
            width: 80px;
            height: 80px;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.08) 0%, transparent 70%);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
        }
        
        .stat-card.stat-primary { border-left-color: #2563eb; }
        .stat-card.stat-success { border-left-color: #10b981; }
        .stat-card.stat-warning { border-left-color: #f59e0b; }
        .stat-card.stat-info { border-left-color: #3b82f6; }
        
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
        
        .stat-card.stat-primary .stat-icon {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
        }
        .stat-card.stat-success .stat-icon {
            background: linear-gradient(135deg, #10b981, #059669);
        }
        .stat-card.stat-warning .stat-icon {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }
        .stat-card.stat-info .stat-icon {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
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
        
        /* FIXED: Single row layout for Quick Actions - no wrapping */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr); /* exactly 7 columns for 7 cards */
            grid-auto-flow: column; /* force single row */
            grid-auto-columns: 1fr; /* keep consistent sizing */
            gap: 1rem;
            margin-bottom: 2rem;
            width: 100%;
            overflow-x: auto; /* scroll if too narrow */
        }
        
        .action-card {
            background: white;
            padding: 1.5rem 1rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.08);
            min-width: 0;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
            border-color: rgba(37, 99, 235, 0.2);
        }
        
        .action-card i {
            font-size: 1.5rem;
            color: #2563eb;
            margin-bottom: 0.5rem;
        }
        
        .action-card h3 {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 0.35rem;
        }
        
        .action-card p {
            font-size: 0.75rem;
            color: var(--gray-600);
            margin: 0;
            line-height: 1.3;
        }
        
        /* Section headings */
        .dashboard-container h2 {
            font-size: 1.25rem !important;
            font-weight: 700;
            background: linear-gradient(135deg, #1e293b 0%, #2563eb 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Header text size */
        .admin-header p {
            font-size: 0.9rem;
        }
        
        /* FIXED: Match homepage navigation button styles */
        /* FIXED: Push title left and buttons right for equal spacing */
        .admin-header .container {
            max-width: 1200px;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        .admin-header .d-flex { 
            margin-left: 0 !important;
            margin-right: 0 !important;
            padding-left: 20px !important;
            padding-right: 20px !important;
            width: 100% !important;
        }
        .admin-header .nav-buttons {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        /* FIXED: Override Bootstrap and match homepage button styles EXACTLY */
        .admin-header .nav-buttons .btn-primary {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%) !important;
            border: none !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25) !important;
            transition: all 0.3s ease !important;
        }
        .admin-header .nav-buttons .btn-primary:hover {
            transform: translateY(-1px) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35) !important;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%) !important;
        }
        /* FIXED: Match homepage button - dark border (1.5px) */
        .admin-header .nav-buttons .btn-outline-dark {
            border: 1.5px solid #1f2937 !important;
            color: #1f2937 !important;
            background: white !important;
            transition: all 0.3s ease !important;
        }
        .admin-header .nav-buttons .btn-outline-dark:hover {
            background: #1f2937 !important;
            color: white !important;
            transform: translateY(-1px) !important;
            border-color: #1f2937 !important;
            border-width: 1.5px !important;
        }
        .admin-header .nav-buttons .btn-outline-dark:active,
        .admin-header .nav-buttons .btn-outline-dark:focus {
            background: #1f2937 !important;
            color: white !important;
            border-color: #1f2937 !important;
            border-width: 1.5px !important;
            box-shadow: none !important;
        }
    </style>
</head>
<body>
    <!-- Modern Header - EQUAL SPACING ON BOTH SIDES -->
    <nav class="navbar admin-header" id="navbar" style="position: fixed; top: 0; left: 0; right: 0; width: 100%; background: linear-gradient(135deg, #2563eb 0%, #10b981 100%); box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); z-index: 1000; padding: 1rem 96px;">
        <div class="nav-container" style="width: 100%; margin: 0; padding: 0; display: flex; align-items: center;">
            <div class="nav-logo" style="display: flex; align-items: center; gap: 0.75rem; font-size: 1.35rem; font-weight: 700; color: white;">
                <div style="background: linear-gradient(135deg, #ffffff 0%, #e0e7ff 100%); padding: 0.65rem; border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);">
                    <i class="fas fa-user-shield" style="font-size: 1.5rem; background: linear-gradient(135deg, #2563eb 0%, #10b981 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;"></i>
                </div>
                <span>Admin Dashboard</span>
            </div>
            <div style="flex: 1; min-width: 800px;"></div>
            <div class="nav-buttons" style="display: flex; gap: 1rem; align-items: center;">
                <button class="btn btn-primary" onclick="window.location.href='../index.php'" style="font-size: 0.9rem; padding: 0.625rem 1.5rem; font-weight: 600; border-radius: 6px; background: linear-gradient(135deg, #2563eb 0%, #10b981 100%); border: none; color: white; box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);">
                    <i class="fas fa-home"></i> Home
                </button>
                <button class="btn btn-outline-light" onclick="logout()" style="font-size: 0.9rem; padding: 0.625rem 1.5rem; font-weight: 600; border-radius: 6px; border: 1.5px solid white; color: white; background: transparent;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </div>
        </div>
    </nav>

    <div class="dashboard-container" style="padding-left:96px !important; padding-right:96px !important; margin-top: 90px;">
        <!-- Statistics Overview -->
        <h2 class="mb-4" style="font-size: 1.5rem; font-weight: 700; color: var(--gray-800);">
            <i class="fas fa-chart-line"></i> System Overview
        </h2>
        <div class="stats-grid" id="statsGrid">
            <!-- Stats will be loaded here -->
        </div>

        <!-- Quick Actions -->
        <h2 class="mb-4 mt-5" style="font-size: 1.5rem; font-weight: 700; color: var(--gray-800);">
            <i class="fas fa-bolt"></i> Quick Actions
        </h2>
        <div class="actions-grid">
            <div class="action-card" onclick="window.location.href='manageUsers.php'">
                <i class="fas fa-users"></i>
                <h3>Manage Users</h3>
                <p>View and manage all users</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='manageDoctors.php'">
                <i class="fas fa-user-md"></i>
                <h3>Manage Doctors</h3>
                <p>Add, edit, or remove doctors</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='viewDoctorCredentials.php'" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <i class="fas fa-key"></i>
                <h3>Doctor Credentials</h3>
                <p>View doctor login credentials</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='viewQueues.php'">
                <i class="fas fa-clipboard-list"></i>
                <h3>View All Queues</h3>
                <p>Monitor all patient queues</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='viewSurveys.php'">
                <i class="fas fa-star"></i>
                <h3>View Surveys</h3>
                <p>Patient feedback and ratings</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='viewNewsletter.php'">
                <i class="fas fa-envelope"></i>
                <h3>Newsletter Subscribers</h3>
                <p>View all subscribers</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='export.php'">
                <i class="fas fa-file-export"></i>
                <h3>Export Data</h3>
                <p>Download all system data</p>
            </div>
        </div>
    </div>

    <!-- Bootstrap 4 JS Bundle -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function loadStats() {
            fetch('getSystemStats.php')
                .then(response => response.json())
                .then(data => {
                    const statsGrid = document.getElementById('statsGrid');
                    statsGrid.innerHTML = `
                        <div class="stat-card stat-primary animate-fade-in-up">
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Users</div>
                                <div class="stat-value">${data.total_users || 0}</div>
                            </div>
                        </div>
                        <div class="stat-card stat-success animate-fade-in-up stagger-1">
                            <div class="stat-icon">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Total Doctors</div>
                                <div class="stat-value">${data.total_doctors || 0}</div>
                            </div>
                        </div>
                        <div class="stat-card stat-warning animate-fade-in-up stagger-2">
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Active Queues</div>
                                <div class="stat-value">${data.active_queues || 0}</div>
                            </div>
                        </div>
                        <div class="stat-card stat-info animate-fade-in-up stagger-3">
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Completed Today</div>
                                <div class="stat-value">${data.completed_today || 0}</div>
                            </div>
                        </div>
                        <div class="stat-card stat-primary animate-fade-in-up stagger-4">
                            <div class="stat-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Survey Responses</div>
                                <div class="stat-value">${data.total_surveys || 0}</div>
                            </div>
                        </div>
                        <div class="stat-card stat-success animate-fade-in-up stagger-5">
                            <div class="stat-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-label">Subscribers</div>
                                <div class="stat-value">${data.newsletter_subscribers || 0}</div>
                            </div>
                        </div>
                    `;
                })
                .catch(error => console.error('Error loading stats:', error));
        }

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../php/logout.php';
            }
        }

        // Initialize
        loadStats();
        setInterval(loadStats, 30000); // Refresh every 30 seconds
    </script>
</body>
</html>
