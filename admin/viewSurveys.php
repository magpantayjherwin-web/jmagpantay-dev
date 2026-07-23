<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// Load surveys
$surveyFile = '../database/survey.xml';
$usersFile = '../database/users.xml';
$surveys = [];

if (file_exists($surveyFile)) {
    $surveyXml = simplexml_load_file($surveyFile);
    $usersXml = simplexml_load_file($usersFile);
    
    foreach ($surveyXml->response as $response) {
        $userId = (string)$response->user_id;
        $userName = '';
        
        foreach ($usersXml->user as $user) {
            if ((string)$user['id'] === $userId) {
                $userName = (string)$user->name;
                break;
            }
        }
        
        $surveys[] = [
            'user_name' => $userName,
            'rating' => (string)$response->rating,
            'feedback' => (string)$response->feedback,
            'timestamp' => (string)$response->timestamp
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Surveys - Smart Clinic</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../assets/css/buttons-standard.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: var(--light-color); padding-top: 80px; }
        /* FIXED: Match homepage container margins (1200px max-width, 20px padding) */
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 20px; }
        .page-header { background: var(--white-color); padding: 2rem; border-radius: 12px; box-shadow: var(--shadow-md); margin-bottom: 2rem; }
        .survey-card { background: var(--white-color); padding: 1.5rem; border-radius: 12px; box-shadow: var(--shadow-md); margin-bottom: 1.5rem; }
        .stars { color: var(--warning-color); font-size: 1.2rem; }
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
            <h1><i class="fas fa-star"></i> Patient Surveys</h1>
            <p>View patient feedback and ratings</p>
        </div>

        <?php if (count($surveys) > 0): ?>
            <?php foreach ($surveys as $survey): ?>
                <div class="survey-card">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                        <strong><?php echo htmlspecialchars($survey['user_name']); ?></strong>
                        <span class="stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="<?php echo $i <= $survey['rating'] ? 'fas' : 'far'; ?> fa-star"></i>
                            <?php endfor; ?>
                        </span>
                    </div>
                    <p><?php echo nl2br(htmlspecialchars($survey['feedback'])); ?></p>
                    <small style="color: var(--gray-color);"><?php echo date('M d, Y h:i A', strtotime($survey['timestamp'])); ?></small>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="survey-card" style="text-align: center; padding: 3rem;">
                <i class="fas fa-inbox" style="font-size: 3rem; color: var(--gray-color);"></i>
                <h3>No Surveys</h3>
                <p>No survey responses yet.</p>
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
