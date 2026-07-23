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
    <title>Export Data - Smart Clinic</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../assets/css/buttons-standard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: var(--light-color); padding-top: 80px; }
        /* FIXED: Match homepage container margins (1200px max-width, 20px padding) */
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 20px; }
        .page-header { background: var(--white-color); padding: 2rem; border-radius: 12px; box-shadow: var(--shadow-md); margin-bottom: 2rem; }
        .export-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; }
        .export-card { background: var(--white-color); padding: 2rem; border-radius: 12px; box-shadow: var(--shadow-md); text-align: center; cursor: pointer; transition: var(--transition); }
        .export-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-lg); }
        .export-card i { font-size: 3rem; color: var(--primary-color); margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo"><i class="fas fa-hospital-alt"></i><span>Smart Clinic</span></div>
            <div class="nav-buttons">
                <button class="btn btn-secondary" onclick="window.location.href='dashboard.php'">Dashboard</button>
                <button class="btn btn-danger" onclick="logout()">Logout</button>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-file-export"></i> Export System Data</h1>
            <p>Download XML database files</p>
        </div>

        <div class="export-grid">
            <div class="export-card" onclick="exportFile('users')">
                <i class="fas fa-users"></i>
                <h3>Users</h3>
                <p>Export users.xml</p>
            </div>
            <div class="export-card" onclick="exportFile('doctors')">
                <i class="fas fa-user-md"></i>
                <h3>Doctors</h3>
                <p>Export doctors.xml</p>
            </div>
            <div class="export-card" onclick="exportFile('queue')">
                <i class="fas fa-clipboard-list"></i>
                <h3>Queue</h3>
                <p>Export queue.xml</p>
            </div>
            <div class="export-card" onclick="exportFile('notes')">
                <i class="fas fa-notes-medical"></i>
                <h3>Notes</h3>
                <p>Export notes.xml</p>
            </div>
            <div class="export-card" onclick="exportFile('survey')">
                <i class="fas fa-star"></i>
                <h3>Surveys</h3>
                <p>Export survey.xml</p>
            </div>
            <div class="export-card" onclick="exportFile('newsletter')">
                <i class="fas fa-envelope"></i>
                <h3>Newsletter</h3>
                <p>Export newsletter.xml</p>
            </div>
        </div>
    </div>

    <script>
        function exportFile(type) {
            window.location.href = `exportFile.php?type=${type}`;
        }

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../php/logout.php';
            }
        }
    </script>
</body>
</html>
