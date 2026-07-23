<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    header('Location: ../index.php');
    exit;
}

// Get doctor ID
$doctorsFile = '../database/doctors.xml';
$doctorsXml = simplexml_load_file($doctorsFile);
$doctorId = null;

foreach ($doctorsXml->doctor as $doctor) {
    if ((string)$doctor->user_id === $_SESSION['user_id']) {
        $doctorId = (string)$doctor['id'];
        break;
    }
}

// Get notes
$notesFile = '../database/notes.xml';
$usersFile = '../database/users.xml';
$notes = [];

if (file_exists($notesFile)) {
    $notesXml = simplexml_load_file($notesFile);
    $usersXml = simplexml_load_file($usersFile);
    
    foreach ($notesXml->entry as $entry) {
        if ((string)$entry->doctor_id === $doctorId) {
            $userId = (string)$entry->user_id;
            $patientName = '';
            
            foreach ($usersXml->user as $user) {
                if ((string)$user['id'] === $userId) {
                    $patientName = (string)$user->name;
                    break;
                }
            }
            
            $notes[] = [
                'patient_name' => $patientName,
                'note' => (string)$entry->note,
                'timestamp' => (string)$entry->timestamp
            ];
        }
    }
}

// Sort by timestamp descending
usort($notes, function($a, $b) {
    return strtotime($b['timestamp']) - strtotime($a['timestamp']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultation Notes - Smart Clinic</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: var(--light-color);
            padding-top: 80px;
        }
        /* FIXED: Match homepage container margins (1200px max-width, 20px padding) */
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }
        .page-header {
            background: var(--white-color);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
        }
        .note-card {
            background: var(--white-color);
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            margin-bottom: 1.5rem;
        }
        .note-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--light-color);
        }
        .note-content {
            line-height: 1.8;
            color: var(--dark-color);
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <i class="fas fa-hospital-alt"></i>
                <span>Smart Clinic</span>
            </div>
            <div class="nav-buttons">
                <button class="btn btn-secondary" onclick="window.location.href='doctorDashboard.php'">Dashboard</button>
                <button class="btn btn-danger" onclick="logout()">Logout</button>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-notes-medical"></i> Consultation Notes</h1>
            <p>View all your patient consultation notes</p>
        </div>

        <?php if (count($notes) > 0): ?>
            <?php foreach ($notes as $note): ?>
                <div class="note-card">
                    <div class="note-header">
                        <h3><i class="fas fa-user"></i> <?php echo htmlspecialchars($note['patient_name']); ?></h3>
                        <span style="color: var(--gray-color); font-size: 0.9rem;">
                            <i class="fas fa-clock"></i> <?php echo date('M d, Y h:i A', strtotime($note['timestamp'])); ?>
                        </span>
                    </div>
                    <div class="note-content">
                        <?php echo nl2br(htmlspecialchars($note['note'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="note-card">
                <div style="text-align: center; padding: 2rem; color: var(--gray-color);">
                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                    <h3>No Notes Yet</h3>
                    <p>You haven't added any consultation notes yet.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../php/logout.php';
            }
        }
    </script>
</body>
</html>
