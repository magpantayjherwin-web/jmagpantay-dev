admin/action.php
Admin/action.php

<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_GET['action']) || !isset($_GET['id'])) {
    header('Location: dashboard.php?error=' . urlencode('Invalid request'));
    exit;
}

$action = $_GET['action'];
$reservation_id = (int)$_GET['id'];

try {
    if ($action === 'approve') {
        $stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = ?");
        $stmt->execute([$reservation_id]);
        $res = $stmt->fetch();
        
        if (!$res) {
            header('Location: dashboard.php?error=' . urlencode('Reservation not found'));
            exit;
        }
        
        $start_datetime = new DateTime("{$res['date']} {$res['start_time']}");
        $end_datetime = clone $start_datetime;
        $end_datetime->modify("+{$res['hours']} hours");
        
        $stmt = $pdo->prepare("
            SELECT * FROM reservations 
            WHERE date = ? 
            AND id != ?
            AND status = 'APPROVED'
        ");
        $stmt->execute([$res['date'], $reservation_id]);
        $existing = $stmt->fetchAll();
        
        $conflict = false;
        $conflict_msg = '';
        
        foreach ($existing as $ex) {
            $ex_start = new DateTime("{$ex['date']} {$ex['start_time']}");
            $ex_end = clone $ex_start;
            $ex_end->modify("+{$ex['hours']} hours");
            
            $overlap = ($start_datetime < $ex_end && $end_datetime > $ex_start);
            
            if ($overlap) {
                if ($ex['purpose'] === 'Event' || $ex['purpose'] === 'Gathering' || 
                    $res['purpose'] === 'Event' || $res['purpose'] === 'Gathering') {
                    $conflict = true;
                    $conflict_msg = "Cannot approve: Event conflict with reservation #{$ex['ref_number']}";
                    break;
                }
                
                $total = $res['num_people'] + $ex['num_people'];
                if ($total > 20) {
                    $conflict = true;
                    $conflict_msg = "Cannot approve: Would exceed capacity (total $total persons, max 20)";
                    break;
                }
            }
        }
        
        if ($conflict) {
            header('Location: dashboard.php?error=' . urlencode($conflict_msg));
            exit;
        }
        
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'APPROVED', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$reservation_id]);
        
        header('Location: dashboard.php?success=' . urlencode('Reservation approved successfully!'));
        exit;
        
    } elseif ($action === 'cancel') {
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'CANCELLED', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$reservation_id]);
        
        header('Location: dashboard.php?success=' . urlencode('Reservation cancelled'));
        exit;
        
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM reservation_equipment WHERE reservation_id = ?");
        $stmt->execute([$reservation_id]);
        
        $stmt = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
        $stmt->execute([$reservation_id]);
        
        header('Location: dashboard.php?success=' . urlencode('Reservation deleted'));
        exit;
        
    } else {
        header('Location: dashboard.php?error=' . urlencode('Invalid action'));
        exit;
    }
    
} catch (Exception $e) {
    header('Location: dashboard.php?error=' . urlencode('Error: ' . $e->getMessage()));
    exit;
}
?>




admin/dashboard.php
<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';

$query = "SELECT * FROM reservations WHERE 1=1";
$params = [];

if ($filter_status !== 'all') {
    $query .= " AND status = ?";
    $params[] = strtoupper($filter_status);
}

if ($filter_date) {
    $query .= " AND date = ?";
    $params[] = $filter_date;
}

$query .= " ORDER BY date DESC, start_time DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

$stmt = $pdo->query("SELECT COUNT(*) as total FROM reservations WHERE status = 'PENDING'");
$pending_count = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM reservations WHERE status = 'APPROVED' AND date >= CURDATE()");
$upcoming_count = $stmt->fetch()['total'];

$success = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bat Cave Cafe</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <div class="logo-icon">
                    <i data-lucide="shield" class="icon-brand"></i>
                </div>
                <div class="logo-text">
                    <span class="logo-title">Admin Panel</span>
                    <span class="logo-subtitle">Bat Cave Cafe</span>
                </div>
            </div>
         <ul class="nav-menu">
    <li>
        <a href="dashboard.php" class="nav-btn active">
            <i data-lucide="layout-dashboard" class="nav-icon"></i>
            <span>Reservations</span>
        </a>
    </li>
    <li>
        <a href="events.php" class="nav-btn">
            <i data-lucide="calendar-days" class="nav-icon"></i>
            <span>Events</span>
        </a>
    </li>
    <li>
        <a href="menu.php" class="nav-btn">
            <i data-lucide="utensils" class="nav-icon"></i>
            <span>Menu</span>
        </a>
    </li>
    <li>
        <a href="../index.php" target="_blank" class="nav-btn">
            <i data-lucide="external-link" class="nav-icon"></i>
            <span>View Site</span>
        </a>
    </li>
    <li>
        <a href="logout.php" class="nav-btn nav-btn-danger">
            <i data-lucide="log-out" class="nav-icon"></i>
            <span>Logout</span>
        </a>
    </li>
</ul>
        </div>
    </nav>

    <section class="admin-section">
        <div class="container">
            <div class="admin-header">
                <div>
                    <h1>
                        <i data-lucide="user"></i>
                        Welcome, <?= htmlspecialchars($_SESSION['admin_name']) ?>
                    </h1>
                    <p class="admin-subtitle">Manage reservations and bookings</p>
                </div>
                <div class="stats-grid">
                    <div class="stat-card stat-pending">
                        <i data-lucide="clock" class="stat-icon"></i>
                        <div class="stat-number"><?= $pending_count ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-card stat-approved">
                        <i data-lucide="calendar-check" class="stat-icon"></i>
                        <div class="stat-number"><?= $upcoming_count ?></div>
                        <div class="stat-label">Upcoming</div>
                    </div>
                </div>
            </div>

            <?php if ($success): ?>
            <div class="alert alert-success animate-slide-down">
                <i data-lucide="check-circle"></i>
                <?= $success ?>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-error animate-slide-down">
                <i data-lucide="alert-circle"></i>
                <?= $error ?>
            </div>
            <?php endif; ?>

            <div class="filter-bar">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <i data-lucide="filter"></i>
                        <select name="status" onchange="this.form.submit()">
                            <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All Status</option>
                            <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= $filter_status === 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <i data-lucide="calendar"></i>
                        <input type="date" name="date" value="<?= htmlspecialchars($filter_date) ?>" onchange="this.form.submit()">
                    </div>
                    <?php if ($filter_status !== 'all' || $filter_date): ?>
                    <a href="dashboard.php" class="btn btn-small">
                        <i data-lucide="x"></i>
                        Clear
                    </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Ref #</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Hours</th>
                            <th>Purpose</th>
                            <th>People</th>
                            <th>Equipment</th>
                            <th>Cost</th>
                            <th>Contact</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reservations)): ?>
                        <tr>
                            <td colspan="11" class="empty-state">
                                <i data-lucide="inbox"></i>
                                <p>No reservations found</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($reservations as $res): ?>
                        <?php
                        $stmt = $pdo->prepare("SELECT equipment_name FROM reservation_equipment WHERE reservation_id = ?");
                        $stmt->execute([$res['id']]);
                        $equipment = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        $equipment_str = !empty($equipment) ? implode(', ', $equipment) : 'None';
                        ?>
                        <tr class="table-row-animated">
                            <td data-label="Ref #"><strong><?= htmlspecialchars($res['ref_number']) ?></strong></td>
                            <td data-label="Date"><?= date('M d, Y', strtotime($res['date'])) ?></td>
                            <td data-label="Time"><?= date('g:i A', strtotime($res['start_time'])) ?></td>
                            <td data-label="Hours"><?= $res['hours'] ?></td>
                            <td data-label="Purpose"><?= htmlspecialchars($res['purpose']) ?></td>
                            <td data-label="People"><?= $res['num_people'] ?></td>
                            
                            <td data-label="Equipment"><?= htmlspecialchars($equipment_str) ?></td>
                            <td data-label="Cost">₱<?= number_format($res['estimated_cost'], 2) ?></td>
                            <td data-label="Contact">
                                <?= htmlspecialchars($res['contact_email']) ?><br>
                                <small><?= htmlspecialchars($res['contact_phone']) ?></small>
                                <?php if ($res['student_id']): ?>
                                <br><small>ID: <?= htmlspecialchars($res['student_id']) ?></small>
                                <?php endif; ?>
                            </td>
                            
                            <td data-label="Status">
                                <!-- Desktop: Badge only -->
                                <span class="badge badge-<?= strtolower($res['status']) ?> desktop-badge">
                                    <?= htmlspecialchars($res['status']) ?>
                                </span>
                                
                                <!-- Mobile: Status label + badge -->
                                <div class="status-wrapper">
                                    <div class="status-label">STATUS</div>
                                    <span class="badge badge-<?= strtolower($res['status']) ?>">
                                        <?= htmlspecialchars($res['status']) ?>
                                    </span>
                                </div>
                            </td>
                            
                            <!-- Desktop Actions Column -->
                            <td class="actions desktop-actions" data-label="Actions">
                                <?php if ($res['status'] === 'PENDING'): ?>
                                <a href="action.php?action=approve&id=<?= $res['id'] ?>" 
                                   class="btn-action btn-approve" 
                                   onclick="return confirm('Approve this reservation?')">
                                    <i data-lucide="check"></i>
                                    Approve
                                </a>
                                <a href="action.php?action=cancel&id=<?= $res['id'] ?>" 
                                   class="btn-action btn-cancel" 
                                   onclick="return confirm('Cancel this reservation?')">
                                    <i data-lucide="x"></i>
                                    Cancel
                                </a>
                                <?php endif; ?>
                                <a href="action.php?action=delete&id=<?= $res['id'] ?>" 
                                   class="btn-action btn-delete" 
                                   onclick="return confirm('Delete this reservation permanently?')">
                                    <i data-lucide="trash-2"></i>
                                    Delete
                                </a>
                            </td>
                        </tr>
                        
                        <!-- Mobile Actions Row - Separate row -->
                        <tr class="mobile-actions-row">
                            <td class="actions mobile-actions" colspan="11">
                                <?php if ($res['status'] === 'PENDING'): ?>
                                <a href="action.php?action=approve&id=<?= $res['id'] ?>" 
                                   class="btn-action btn-approve" 
                                   onclick="return confirm('Approve this reservation?')">
                                    <i data-lucide="check"></i>
                                    Approve
                                </a>
                                <a href="action.php?action=cancel&id=<?= $res['id'] ?>" 
                                   class="btn-action btn-cancel" 
                                   onclick="return confirm('Cancel this reservation?')">
                                    <i data-lucide="x"></i>
                                    Cancel
                                </a>
                                <?php endif; ?>
                                <a href="action.php?action=delete&id=<?= $res['id'] ?>" 
                                   class="btn-action btn-delete" 
                                   onclick="return confirm('Delete this reservation permanently?')">
                                    <i data-lucide="trash-2"></i>
                                    Delete
                                </a>
                            </td>
                        </tr>
                        
                        <?php if ($res['notes']): ?>
                        <tr class="notes-row">
                            <td colspan="11">
                                <i data-lucide="message-square"></i>
                                <small><strong>Notes:</strong> <?= htmlspecialchars($res['notes']) ?></small>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>

admin/index.php
<?php
// ═══════════════════════════════════════════════════════════════════
// BAT CAVE CAFE - ADMIN LOGIN (WITH PASSWORD TOGGLE)
// ═══════════════════════════════════════════════════════════════════

session_start();

// FIXED: Use ../ to go up one level to root folder
require_once '../config.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

// Handle login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();
            
            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Login successful
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);
                
                // Ensure session is written before redirect
                session_write_close();
                
                // Redirect to dashboard
                header('Location: dashboard.php', true, 303);
                exit;
            } else {
                $error = 'Invalid username or password';
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error = 'System error. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Bat Cave Cafe</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Password Toggle Styling -->
    <style>
        .password-wrapper {
            position: relative;
            width: 100%;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent);
            transition: all 0.3s;
            border-radius: 6px;
        }
        
        .password-toggle:hover {
            background: rgba(217, 160, 102, 0.1);
        }
        
        .password-toggle svg {
            width: 20px;
            height: 20px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card animate-in">
            <div class="logo-center">
                <div class="login-logo-icon">
                    <i data-lucide="shield-check"></i>
                </div>
            </div>
            <h2>Admin Login</h2>
            <p class="login-subtitle">Access the administrative panel</p>
            
            <?php if ($error): ?>
            <div class="alert alert-error animate-shake">
                <i data-lucide="alert-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" autocomplete="off">
                <div class="form-group">
                    <label>
                        <i data-lucide="user"></i>
                        Username
                    </label>
                    <input type="text" name="username" required autofocus autocomplete="off" placeholder="Enter username" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>
                
                <!-- Password field with toggle -->
                <div class="form-group">
                    <label>
                        <i data-lucide="lock"></i>
                        Password
                    </label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" required autocomplete="new-password" placeholder="Enter password">
                        <button type="button" class="password-toggle" id="togglePassword" aria-label="Toggle password visibility">
                            <i data-lucide="eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i data-lucide="log-in" class="btn-icon"></i>
                    <span>Login</span>
                </button>
            </form>
            
            <div class="login-footer">
                <p class="note">
                    <i data-lucide="info"></i>
                    Default credentials: admin / admin123
                </p>
                <p>
                    <a href="../index.php">
                        <i data-lucide="arrow-left"></i>
                        Back to site
                    </a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        // Password toggle functionality
        const passwordInput = document.getElementById('password');
        const toggleButton = document.getElementById('togglePassword');
        const eyeIcon = document.getElementById('eyeIcon');
        
        toggleButton.addEventListener('click', function() {
            // Toggle password visibility
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Change icon
            if (type === 'text') {
                eyeIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                eyeIcon.setAttribute('data-lucide', 'eye');
            }
            
            // Re-initialize Lucide icons to update the icon
            lucide.createIcons();
        });
    </script>
</body>
</html>




admin/logout.php
<?php
session_start();
session_destroy();
header('Location: index.php');
exit;
?>>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bat Cave Cafe - Late Night Study Spot</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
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
                            <p><a href="tel:+639123456789">+63 912 345 6789</a></p>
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






assets/css/style.css
/* ═══════════════════════════════════════════════════════════════
   BAT CAVE CAFE - FIXED CSS (Layout & Alignment Only)
   Design is kept, only fixing centering and spacing issues
   ═══════════════════════════════════════════════════════════════ */

:root {
    --primary: #0B1020;
    --accent: #D9A066;
    --secondary: #1B2430;
    --text: #ECEFF4;
    --cta: #FF6B6B;
    --border: #2A3441;
    --success: #4ade80;
    --error: #f87171;
    --warning: #fb923c;
    --info: #60a5fa;
    --font-heading: 'Poppins', sans-serif;
    --font-body: 'Inter', sans-serif;
    --radius: 12px;
    --shadow: 0 4px 12px rgba(0,0,0,0.3);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: var(--font-body);
    background: var(--primary);
    color: var(--text);
    line-height: 1.6;
    min-height: 100vh;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* NAVBAR - Fixed alignment */
.navbar {
    background: var(--secondary);
    padding: 1rem 0;
    box-shadow: var(--shadow);
    position: sticky;
    top: 0;
    z-index: 100;
}

.navbar .container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
}

.logo-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, var(--accent), #c48a4d);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(217, 160, 102, 0.3);
}

.icon-brand {
    width: 24px;
    height: 24px;
    color: var(--primary);
}

.logo-text {
    display: flex;
    flex-direction: column;
}

.logo-title {
    font-family: var(--font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--accent);
    line-height: 1.2;
}

.logo-subtitle {
    font-size: 0.75rem;
    opacity: 0.7;
    color: var(--text);
}

.nav-menu {
    display: flex;
    list-style: none;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.nav-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.625rem 1.25rem;
    background: rgba(27, 36, 48, 0.6);
    color: var(--text);
    text-decoration: none;
    font-weight: 500;
    border-radius: 10px;
    transition: all 0.3s;
    border: 1px solid transparent;
    font-size: 0.9rem;
}

.nav-btn .nav-icon {
    width: 18px;
    height: 18px;
}

.nav-btn:hover {
    background: rgba(217, 160, 102, 0.15);
    border-color: rgba(217, 160, 102, 0.3);
    color: var(--accent);
    transform: translateY(-2px);
}

.nav-btn.active {
    background: linear-gradient(135deg, rgba(217, 160, 102, 0.2), rgba(217, 160, 102, 0.1));
    border-color: var(--accent);
    color: var(--accent);
}

.nav-btn-admin {
    background: rgba(167, 139, 250, 0.15);
}

.nav-btn-admin:hover {
    background: rgba(167, 139, 250, 0.25);
    border-color: #a78bfa;
    color: #c4b5fd;
}

.nav-btn-danger {
    background: rgba(248, 113, 113, 0.15);
}

.nav-btn-danger:hover {
    background: rgba(248, 113, 113, 0.25);
    border-color: var(--error);
    color: var(--error);
}

/* HERO - Fixed centering */
.hero-enhanced {
    position: relative;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #0B1020 0%, #1B2430 50%, #2A1B3D 100%);
}

.hero-content {
    text-align: center;
    max-width: 900px;
    margin: 0 auto;
    padding: 2rem;
}

.hero-icon-large {
    margin: 0 auto 2rem;
    text-align: center;
}

.hero-icon-main {
    width: 120px;
    height: 120px;
    color: var(--accent);
    filter: drop-shadow(0 0 30px rgba(217, 160, 102, 0.5));
    animation: float 6s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-20px); }
}

.hero-title-large {
    font-family: var(--font-heading);
    font-size: clamp(2rem, 5vw, 4rem);
    font-weight: 700;
    margin-bottom: 1.5rem;
    line-height: 1.2;
}

.hero-title-large .highlight {
    color: var(--accent);
}

.hero-subtitle-large {
    font-size: clamp(1rem, 2vw, 1.5rem);
    margin-bottom: 2rem;
    color: rgba(236, 239, 244, 0.8);
}

.hero-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    background: rgba(27, 36, 48, 0.8);
    padding: 0.875rem 1.5rem;
    border-radius: 50px;
    margin-bottom: 2.5rem;
    border: 1px solid rgba(74, 222, 128, 0.3);
}

.badge-icon {
    width: 20px;
    height: 20px;
    color: #4ade80;
}

.hero-badge span {
    color: #4ade80;
    font-weight: 600;
}

.cta-buttons-large {
    display: flex;
    gap: 1.5rem;
    justify-content: center;
    flex-wrap: wrap;
}

/* BUTTONS - Fixed sizing */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    padding: 0.875rem 2rem;
    border-radius: var(--radius);
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s;
    border: none;
    cursor: pointer;
    font-size: 1rem;
    font-family: var(--font-body);
}

.btn-icon {
    width: 20px;
    height: 20px;
}

.btn:hover .btn-icon {
    transform: translateX(5px);
}

.btn-primary {
    background: linear-gradient(135deg, var(--accent), #c48a4d);
    color: var(--primary);
    box-shadow: 0 4px 15px rgba(217, 160, 102, 0.3);
}

.btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(217, 160, 102, 0.5);
}

.btn-secondary {
    background: linear-gradient(135deg, var(--cta), #ff5252);
    color: white;
    box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
}

.btn-secondary:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(255, 107, 107, 0.5);
}

.btn-lg {
    padding: 1.125rem 2.5rem;
    font-size: 1.125rem;
}

.btn-block {
    width: 100%;
}

.btn-small {
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
}

/* FEATURES - Fixed grid */
.features-section {
    padding: 6rem 0;
}

.section-title {
    font-family: var(--font-heading);
    font-size: clamp(1.75rem, 3vw, 2.5rem);
    text-align: center;
    margin-bottom: 3rem;
    color: var(--accent);
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
}

.feature-card {
    background: var(--secondary);
    padding: 2.5rem 2rem;
    border-radius: var(--radius);
    text-align: center;
    border: 1px solid var(--border);
    transition: all 0.3s;
}

.feature-card:hover {
    transform: translateY(-10px);
    border-color: var(--accent);
    box-shadow: 0 15px 40px rgba(217, 160, 102, 0.2);
}

.feature-icon {
    margin-bottom: 1.5rem;
    text-align: center;
}

.feature-icon-main {
    width: 64px;
    height: 64px;
    color: var(--accent);
}

.feature-card h3 {
    font-family: var(--font-heading);
    font-size: 1.5rem;
    color: var(--accent);
    margin-bottom: 1rem;
}

/* EVENTS */
/* ═══════════════════════════════════════════════════════════════
   UPCOMING EVENTS SECTION - RESPONSIVE FIX
   Add this to your style.css file to fix the events display
   ═══════════════════════════════════════════════════════════════ */

/* Base Events Section Styles */
.events {
    padding: 4rem 0;
    background: var(--secondary);
}

.events .section-title {
    text-align: center;
    margin-bottom: 3rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
}

.section-icon {
    width: 32px;
    height: 32px;
    color: var(--accent);
}

/* Events Grid Layout */
.events-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.5rem;
    width: 100%;
}

/* Event Card Styling */
.event-card {
    background: var(--primary);
    padding: 2rem;
    border-radius: var(--radius);
    border-left: 4px solid var(--accent);
    display: flex;
    flex-direction: row;
    gap: 1.5rem;
    align-items: flex-start;
    transition: all 0.3s ease;
    width: 100%;
    box-sizing: border-box;
}

.event-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(217, 160, 102, 0.2);
}

/* Event Icon */
.event-icon {
    width: 56px;
    height: 56px;
    min-width: 56px;
    background: rgba(217, 160, 102, 0.1);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.event-icon i {
    width: 32px;
    height: 32px;
    color: var(--accent);
}

/* Event Content */
.event-content {
    flex: 1;
    min-width: 0;
}

.event-date {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--accent);
    font-weight: 600;
    margin-bottom: 0.75rem;
    font-size: 1rem;
}

.event-date i {
    width: 18px;
    height: 18px;
}

.event-card h3 {
    font-family: var(--font-heading);
    font-size: 1.5rem;
    color: var(--accent);
    margin-bottom: 0.75rem;
    line-height: 1.3;
}

.event-card p {
    color: rgba(236, 239, 244, 0.8);
    line-height: 1.6;
    font-size: 1rem;
}

/* ═══════════════════════════════════════════════════════════════
   TABLET RESPONSIVE (768px - 1024px)
   ═══════════════════════════════════════════════════════════════ */
@media (max-width: 1024px) {
    .events {
        padding: 3rem 0;
    }

    .events-grid {
        gap: 1.25rem;
    }

    .event-card {
        padding: 1.75rem;
    }

    .event-icon {
        width: 48px;
        height: 48px;
        min-width: 48px;
    }

    .event-icon i {
        width: 28px;
        height: 28px;
    }

    .event-card h3 {
        font-size: 1.35rem;
    }

    .event-card p {
        font-size: 0.95rem;
    }
}

/* ═══════════════════════════════════════════════════════════════
   MOBILE RESPONSIVE (481px - 768px)
   ═══════════════════════════════════════════════════════════════ */
@media (max-width: 768px) {
    .events {
        padding: 3rem 0;
    }

    .events .section-title {
        font-size: 1.75rem;
        margin-bottom: 2rem;
    }

    .section-icon {
        width: 28px;
        height: 28px;
    }

    .events-grid {
        gap: 1rem;
    }

    /* Stack event cards vertically */
    .event-card {
        flex-direction: column;
        padding: 1.5rem;
        gap: 1rem;
    }

    .event-icon {
        width: 48px;
        height: 48px;
        min-width: 48px;
        align-self: flex-start;
    }

    .event-icon i {
        width: 28px;
        height: 28px;
    }

    .event-date {
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }

    .event-date i {
        width: 16px;
        height: 16px;
    }

    .event-card h3 {
        font-size: 1.25rem;
        margin-bottom: 0.5rem;
    }

    .event-card p {
        font-size: 0.9rem;
        line-height: 1.5;
    }
}

/* ═══════════════════════════════════════════════════════════════
   SMALL MOBILE (320px - 480px)
   ═══════════════════════════════════════════════════════════════ */
@media (max-width: 480px) {
    .events {
        padding: 2.5rem 0;
    }

    .events .section-title {
        font-size: 1.5rem;
        margin-bottom: 1.5rem;
        flex-direction: column;
        gap: 0.5rem;
    }

    .events-grid {
        gap: 1rem;
    }

    .event-card {
        padding: 1.25rem;
        gap: 1rem;
    }

    .event-icon {
        width: 40px;
        height: 40px;
        min-width: 40px;
    }

    .event-icon i {
        width: 24px;
        height: 24px;
    }

    .event-date {
        font-size: 0.875rem;
    }

    .event-card h3 {
        font-size: 1.1rem;
    }

    .event-card p {
        font-size: 0.875rem;
    }
}

/* ═══════════════════════════════════════════════════════════════
   EXTRA SMALL MOBILE (< 360px)
   ═══════════════════════════════════════════════════════════════ */
@media (max-width: 360px) {
    .events {
        padding: 2rem 0;
    }

    .events .section-title {
        font-size: 1.35rem;
    }

    .event-card {
        padding: 1rem;
    }

    .event-icon {
        width: 36px;
        height: 36px;
        min-width: 36px;
    }

    .event-icon i {
        width: 20px;
        height: 20px;
    }

    .event-card h3 {
        font-size: 1rem;
    }

    .event-card p {
        font-size: 0.85rem;
    }
}

/* ═══════════════════════════════════════════════════════════════
   PREVENT TEXT OVERFLOW - CRITICAL FIX
   ═══════════════════════════════════════════════════════════════ */
.event-card h3,
.event-card p {
    word-wrap: break-word;
    overflow-wrap: break-word;
    hyphens: auto;
}

.event-content {
    overflow: hidden;
}

.events-grid {
    display: grid;
    gap: 1.5rem;
}



.event-icon {
    width: 48px;
    height: 48px;
    background: rgba(217, 160, 102, 0.1);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.event-icon i {
    width: 28px;
    height: 28px;
    color: var(--accent);
}

.event-date {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--accent);
    font-weight: 600;
    margin-bottom: 0.5rem;
}

/* CONTACT - Fixed grid */
.contact-section {
    padding: 6rem 0;
    background: var(--secondary);
}

.contact-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 4rem;
    align-items: start;
}

.contact-item {
    display: flex;
    gap: 1.5rem;
    margin-bottom: 2rem;
    padding: 1rem;
    background: rgba(11, 16, 32, 0.5);
    border-radius: 10px;
}

.contact-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, rgba(217, 160, 102, 0.2), rgba(217, 160, 102, 0.1));
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.contact-icon i {
    width: 24px;
    height: 24px;
    color: var(--accent);
}

.contact-cta {
    background: var(--primary);
    padding: 3rem;
    border-radius: var(--radius);
    text-align: center;
    border: 1px solid var(--border);
}

.cta-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, rgba(217, 160, 102, 0.2), rgba(217, 160, 102, 0.1));
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
}

.cta-icon i {
    width: 48px;
    height: 48px;
    color: var(--accent);
}

/* PAGE HEADER - Fixed centering */
.page-header {
    background: linear-gradient(135deg, var(--secondary), var(--primary));
    padding: 4rem 0;
    text-align: center;
}

.page-header-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, rgba(217, 160, 102, 0.2), rgba(217, 160, 102, 0.1));
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
}

.page-header-icon i {
    width: 48px;
    height: 48px;
    color: var(--accent);
}

.page-header h1 {
    font-family: var(--font-heading);
    font-size: clamp(2rem, 4vw, 3rem);
    color: var(--accent);
    margin-bottom: 0.5rem;
}

/* MENU PAGE - Fixed grid */
.content-section {
    padding: 4rem 0;
}

.menu-category {
    margin-bottom: 4rem;
}

.menu-category h2 {
    font-family: var(--font-heading);
    color: var(--accent);
    margin-bottom: 2rem;
    font-size: clamp(1.5rem, 3vw, 2rem);
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.menu-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
}

.menu-item-card {
    background: var(--secondary);
    padding: 1.5rem;
    border-radius: var(--radius);
    display: flex;
    align-items: center;
    gap: 1rem;
    border: 1px solid var(--border);
    transition: all 0.3s;
}

.menu-item-card:hover {
    transform: translateY(-5px);
    border-color: var(--accent);
}

.menu-item-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, rgba(217, 160, 102, 0.2), rgba(217, 160, 102, 0.1));
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.menu-item-icon i {
    width: 24px;
    height: 24px;
    color: var(--accent);
}

.menu-price {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--accent);
}

/* BOOKING FORM - Fixed layout */
.booking-layout {
    display: grid;
    grid-template-columns: 1fr;
    gap: 2rem;
}

@media (min-width: 1024px) {
    .booking-layout {
        grid-template-columns: 1fr 400px;
    }
}

.form-card,
.calculator-card {
    background: var(--secondary);
    padding: 2rem;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
}

.form-card h2,
.calculator-card h2 {
    font-family: var(--font-heading);
    color: var(--accent);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.card-title-icon {
    width: 28px;
    height: 28px;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
    font-weight: 500;
}

.form-group label i {
    width: 18px;
    height: 18px;
    color: var(--accent);
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 0.875rem;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: var(--primary);
    color: var(--text);
    font-family: var(--font-body);
    font-size: 1rem;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(217, 160, 102, 0.1);
}

.form-group small {
    display: block;
    margin-top: 0.5rem;
    color: rgba(236, 239, 244, 0.6);
    font-size: 0.875rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
}

@media (min-width: 640px) {
    .form-row {
        grid-template-columns: 1fr 1fr;
    }
}

/* Number inputs - Fixed alignment */
.number-input-wrapper {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.number-input-wrapper input {
    flex: 1;
    text-align: center;
    font-size: 1.125rem;
    font-weight: 600;
}

.num-btn {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, rgba(217, 160, 102, 0.2), rgba(217, 160, 102, 0.1));
    border: 1px solid var(--accent);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
}

.num-btn:hover {
    background: linear-gradient(135deg, rgba(217, 160, 102, 0.3), rgba(217, 160, 102, 0.2));
    transform: scale(1.05);
}

.num-btn i {
    width: 20px;
    height: 20px;
    color: var(--accent);
}

.animated-number.pulse {
    animation: numberPulse 0.4s ease;
}

@keyframes numberPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.15); color: var(--accent); }
}

/* Checkboxes */
.checkbox-group {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
    padding: 0.75rem;
    background: var(--primary);
    border-radius: 10px;
    border: 1px solid var(--border);
}

.checkbox-label:hover {
    background: rgba(217, 160, 102, 0.05);
    border-color: var(--accent);
}

.checkbox-label input[type="checkbox"] {
    width: 20px;
    height: 20px;
}

/* Cost calculator - Fixed spacing */
.cost-breakdown {
    margin-bottom: 1.5rem;
}

.cost-row {
    display: flex;
    justify-content: space-between;
    padding: 1rem 0;
    border-bottom: 1px solid var(--border);
}

.cost-value {
    font-weight: 600;
    font-size: 1.125rem;
    color: var(--accent);
}

.cost-value.updating {
    animation: costUpdate 0.5s ease;
}

@keyframes costUpdate {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); color: var(--cta); }
}

.cost-total {
    display: flex;
    justify-content: space-between;
    padding: 1.5rem 0 0.5rem;
    font-size: 1.25rem;
    font-weight: 700;
}

.cost-value-total {
    font-size: 1.75rem;
    color: var(--accent);
    font-weight: 700;
}

.note {
    font-size: 0.875rem;
    color: rgba(236, 239, 244, 0.6);
    margin-bottom: 1.5rem;
    padding: 0.75rem;
    background: rgba(217, 160, 102, 0.05);
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-box {
    background: var(--primary);
    padding: 1.5rem;
    border-radius: 10px;
    border: 1px solid var(--border);
}

.info-box h3 {
    color: var(--accent);
    margin-bottom: 1rem;
    font-family: var(--font-heading);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-box ul {
    list-style: none;
}

.info-box li {
    padding: 0.5rem 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

/* MESSAGE PAGE - Fixed centering */
.message-section {
    min-height: 70vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4rem 0;
}

.message-box {
    background: var(--secondary);
    padding: 3rem;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    text-align: center;
    max-width: 600px;
    width: 100%;
    margin: 0 auto;
    border: 1px solid var(--border);
}

.message-icon-large {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, rgba(217, 160, 102, 0.2), rgba(217, 160, 102, 0.1));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
}

.message-icon-large i {
    width: 56px;
    height: 56px;
}

.message-box h1 {
    font-family: var(--font-heading);
    color: var(--accent);
    margin-bottom: 1rem;
    font-size: clamp(1.5rem, 3vw, 2rem);
}

.message-content {
    margin-bottom: 2rem;
    line-height: 1.8;
}

.message-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

.message-success {
    border-left: 4px solid var(--success);
}

.message-success .message-icon-large {
    background: linear-gradient(135deg, rgba(74, 222, 128, 0.2), rgba(74, 222, 128, 0.1));
}

.message-success .message-icon-large i {
    color: var(--success);
}

.message-error {
    border-left: 4px solid var(--error);
}

.message-error .message-icon-large {
    background: linear-gradient(135deg, rgba(248, 113, 113, 0.2), rgba(248, 113, 113, 0.1));
}

.message-error .message-icon-large i {
    color: var(--error);
}

.message-warning {
    border-left: 4px solid var(--warning);
}

.message-warning .message-icon-large {
    background: linear-gradient(135deg, rgba(251, 146, 60, 0.2), rgba(251, 146, 60, 0.1));
}

.message-warning .message-icon-large i {
    color: var(--warning);
}

/* ALERTS */
.alert {
    padding: 1rem 1.25rem;
    border-radius: var(--radius);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    border-left: 4px solid;
}

.alert i {
    width: 20px;
    height: 20px;
}

.alert-success {
    background: rgba(74, 222, 128, 0.15);
    border-color: var(--success);
    color: var(--success);
}

.alert-error {
    background: rgba(248, 113, 113, 0.15);
    border-color: var(--error);
    color: var(--error);
}

/* ADMIN LOGIN - Fixed centering */
.login-container {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 2rem;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
}

.login-card {
    background: var(--secondary);
    padding: 3rem;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    width: 100%;
    max-width: 420px;
    border: 1px solid var(--border);
}

.logo-center {
    text-align: center;
    margin-bottom: 2rem;
}

.login-logo-icon {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, rgba(167, 139, 250, 0.2), rgba(167, 139, 250, 0.1));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

.login-logo-icon i {
    width: 56px;
    height: 56px;
    color: #a78bfa;
}

.login-card h2 {
    text-align: center;
    color: var(--accent);
    margin-bottom: 0.5rem;
    font-family: var(--font-heading);
    font-size: 2rem;
}

.login-subtitle {
    text-align: center;
    color: rgba(236, 239, 244, 0.6);
    margin-bottom: 2rem;
}

.login-footer {
    margin-top: 2rem;
    text-align: center;
}

.login-footer a {
    color: var(--accent);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

/* ADMIN DASHBOARD - Fixed layout */
.admin-section {
    padding: 4rem 0;
    min-height: calc(100vh - 80px);
}

.admin-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 2rem;
}

.admin-header h1 {
    font-family: var(--font-heading);
    color: var(--accent);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: clamp(1.5rem, 3vw, 2rem);
}

.admin-subtitle {
    color: rgba(236, 239, 244, 0.6);
    font-size: 0.95rem;
}

.stats-grid {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.stat-card {
    background: var(--secondary);
    padding: 1.5rem;
    border-radius: var(--radius);
    text-align: center;
    min-width: 140px;
    border: 1px solid var(--border);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--accent);
}

.stat-icon {
    width: 32px;
    height: 32px;
    color: var(--accent);
    margin: 0 auto 0.75rem;
}

.stat-pending::before {
    background: var(--warning);
}

.stat-pending .stat-icon {
    color: var(--warning);
}

.stat-approved::before {
    background: var(--success);
}

.stat-approved .stat-icon {
    color: var(--success);
}

.stat-number {
    display: block;
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--text);
    font-family: var(--font-heading);
}

.stat-label {
    display: block;
    font-size: 0.875rem;
    color: rgba(236, 239, 244, 0.6);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filter-bar {
    margin-bottom: 2rem;
    background: var(--secondary);
    padding: 1.5rem;
    border-radius: var(--radius);
    border: 1px solid var(--border);
}

.filter-form {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    align-items: center;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    background: var(--primary);
    padding: 0.5rem 1rem;
    border-radius: 10px;
    border: 1px solid var(--border);
}

.filter-group i {
    width: 18px;
    height: 18px;
    color: var(--accent);
}

.filter-form select,
.filter-form input {
    padding: 0.5rem 0.75rem;
    border: none;
    background: transparent;
    color: var(--text);
    font-family: var(--font-body);
    outline: none;
}

.table-responsive {
    overflow-x: auto;
    background: var(--secondary);
    border-radius: var(--radius);
    border: 1px solid var(--border);
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
}

.admin-table th,
.admin-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid var(--border);
}

.admin-table th {
    background: rgba(217, 160, 102, 0.1);
    color: var(--accent);
    font-weight: 600;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.admin-table th i {
    width: 16px;
    height: 16px;
    margin-right: 0.5rem;
    vertical-align: middle;
}

.admin-table tbody tr:hover {
    background: rgba(217, 160, 102, 0.05);
}

.admin-table td small {
    color: rgba(236, 239, 244, 0.6);
    font-size: 0.85rem;
}

.empty-state {
    text-align: center !important;
    padding: 4rem 2rem !important;
    color: rgba(236, 239, 244, 0.5);
}

.empty-state i {
    width: 64px;
    height: 64px;
    margin: 0 auto 1rem;
    display: block;
    color: rgba(236, 239, 244, 0.3);
}

.notes-row td {
    background: rgba(217, 160, 102, 0.05);
    font-style: italic;
}

.notes-row i {
    width: 16px;
    height: 16px;
    color: var(--accent);
    margin-right: 0.5rem;
}

.badge {
    padding: 0.375rem 0.875rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-block;
}

.badge-pending {
    background: rgba(251, 146, 60, 0.2);
    color: var(--warning);
    border: 1px solid var(--warning);
}

.badge-approved {
    background: rgba(74, 222, 128, 0.2);
    color: var(--success);
    border: 1px solid var(--success);
}

.badge-cancelled {
    background: rgba(248, 113, 113, 0.2);
    color: var(--error);
    border: 1px solid var(--error);
}



.btn-action {
    padding: 0.5rem 1rem;
    font-size: 0.8rem;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-action i {
    width: 14px;
    height: 14px;
}

.btn-approve {
    background: var(--success);
    color: white;
}

.btn-approve:hover {
    background: #3fcc6f;
    transform: translateY(-2px);
}

.btn-cancel {
    background: var(--warning);
    color: white;
}

.btn-cancel:hover {
    background: #ea8427;
    transform: translateY(-2px);
}

.btn-delete {
    background: var(--error);
    color: white;
}

.btn-delete:hover {
    background: #ef4444;
    transform: translateY(-2px);
}

/* FOOTER - Fixed layout */
.footer {
    background: var(--primary);
    padding: 3rem 0 1.5rem;
    border-top: 1px solid var(--border);
}

.footer-content {
    display: grid;
    grid-template-columns: 1fr;
    gap: 3rem;
    margin-bottom: 2rem;
}

@media (min-width: 768px) {
    .footer-content {
        grid-template-columns: 1fr 2fr;
    }
}

.footer-logo {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.footer-icon {
    width: 40px;
    height: 40px;
    color: var(--accent);
}

.footer-logo h3 {
    font-family: var(--font-heading);
    color: var(--accent);
    margin-bottom: 0.25rem;
}

.footer-logo p {
    color: rgba(236, 239, 244, 0.6);
    font-size: 0.875rem;
}

.footer-links {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 2rem;
}

.footer-col h4 {
    font-family: var(--font-heading);
    color: var(--accent);
    margin-bottom: 1rem;
    font-size: 1rem;
}

.footer-col ul {
    list-style: none;
}

.footer-col li {
    margin-bottom: 0.75rem;
}

.footer-col a {
    color: rgba(236, 239, 244, 0.7);
    text-decoration: none;
    transition: color 0.3s;
    font-size: 0.9rem;
}

.footer-col a:hover {
    color: var(--accent);
}

.footer-bottom {
    padding-top: 2rem;
    border-top: 1px solid var(--border);
    text-align: center;
}

.footer-bottom p {
    color: rgba(236, 239, 244, 0.5);
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
}

/* ANIMATIONS */
.animate-in {
    animation: slideUp 0.6s ease-out;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-slide-down {
    animation: slideDown 0.5s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-shake {
    animation: shake 0.5s ease-in-out;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-10px); }
    75% { transform: translateX(10px); }
}

/* RESPONSIVE DESIGN - Fixed breakpoints */
@media (max-width: 768px) {
    .nav-menu {
        gap: 0.5rem;
    }
    
    .nav-btn span {
        display: none;
    }
    
    .nav-btn {
        padding: 0.625rem;
    }
    
    .hero-title-large {
        font-size: 2rem;
    }
    
    .hero-subtitle-large {
        font-size: 1rem;
    }
    
    .hero-icon-main {
        width: 80px;
        height: 80px;
    }
    
    .cta-buttons-large {
        flex-direction: column;
        width: 100%;
    }
    
    .cta-buttons-large .btn {
        width: 100%;
    }
    
    .features-grid {
        grid-template-columns: 1fr;
    }
    
    .contact-content {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .booking-layout {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        width: 100%;
        justify-content: center;
    }
    
    .stat-card {
        flex: 1;
        min-width: 120px;
    }
    
    .admin-table {
        font-size: 0.875rem;
    }
    
    .admin-table th,
    .admin-table td {
        padding: 0.75rem 0.5rem;
    }
}

@media (max-width: 640px) {
    .logo-title {
        font-size: 1rem;
    }
    
    .logo-subtitle {
        font-size: 0.7rem;
    }
    
    .page-header h1 {
        font-size: 1.75rem;
    }
    
    .section-title {
        font-size: 1.75rem;
    }
    
    .message-box {
        padding: 2rem 1.5rem;
    }
    
    .login-card {
        padding: 2rem 1.5rem;
    }
}

/* FIX: Ensure proper spacing for all sections */
section {
    width: 100%;
    overflow-x: hidden;
}

/* FIX: Ensure buttons don't break layout */
.btn,
.nav-btn,
.btn-action {
    white-space: nowrap;
}

/* FIX: Ensure icons are properly centered */
i[data-lucide] {
    display: inline-block;
    vertical-align: middle;
}

/* FIX: Ensure proper table overflow on mobile */
@media (max-width: 768px) {
    .table-responsive {
        -webkit-overflow-scrolling: touch;
    }
}

/* FIX: Ensure form elements are properly sized */
input[type="date"],
input[type="time"],
input[type="number"],
input[type="text"],
input[type="email"],
input[type="tel"],
select,
textarea {
    max-width: 100%;
    box-sizing: border-box;
}

/* FIX: Ensure calculator stays in view on mobile */
@media (max-width: 1024px) {
    .calculator-card {
        position: sticky;
        top: 80px;
    }
}

/* FIX: Proper spacing for all cards */
.card,
.feature-card,
.event-card,
.menu-item-card,
.form-card,
.calculator-card,
.message-box,
.login-card {
    box-sizing: border-box;
    width: 100%;
}

/* FIX: Ensure no horizontal scroll */
html,
body {
    overflow-x: hidden;
    max-width: 100vw;
}

.container {
    max-width: 100%;
    box-sizing: border-box;
}

/* FIX: Proper grid gap on mobile */
@media (max-width: 640px) {
    .features-grid,
    .menu-grid,
    .events-grid {
        gap: 1rem;
    }
}

/* FIX: Ensure icons load properly */
svg {
    display: inline-block;
    vertical-align: middle;
}

.booking-layout {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 2rem;
}

.form-card,
.calculator-card {
    background: var(--secondary);
    padding: 2rem;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
}

.form-card h2,
.calculator-card h2 {
    font-family: var(--font-heading);
    color: var(--accent);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.card-title-icon {
    width: 28px;
    height: 28px;
}

/* FORM ELEMENTS */
.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
    font-weight: 500;
    color: var(--text);
}

.form-group label i {
    width: 18px;
    height: 18px;
    color: var(--accent);
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 0.875rem;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: var(--primary);
    color: var(--text);
    font-family: var(--font-body);
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(217, 160, 102, 0.1);
}

.form-group small {
    display: block;
    margin-top: 0.5rem;
    color: rgba(236, 239, 244, 0.6);
    font-size: 0.875rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

/* NUMBER INPUTS */
.number-input-wrapper {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.number-input-wrapper input {
    flex: 1;
    text-align: center;
    font-size: 1.125rem;
    font-weight: 600;
}

.num-btn {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, rgba(217, 160, 102, 0.2), rgba(217, 160, 102, 0.1));
    border: 1px solid var(--accent);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
}

.num-btn:hover {
    background: linear-gradient(135deg, rgba(217, 160, 102, 0.3), rgba(217, 160, 102, 0.2));
    transform: scale(1.05);
}

.num-btn i {
    width: 20px;
    height: 20px;
    color: var(--accent);
}

.animated-number {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.animated-number.pulse {
    animation: numberPulse 0.4s ease;
}

@keyframes numberPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.15); color: var(--accent); }
}

/* CHECKBOXES */
.checkbox-group {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
    padding: 0.75rem;
    background: var(--primary);
    border-radius: 10px;
    border: 1px solid var(--border);
    transition: all 0.3s;
}

.checkbox-label:hover {
    background: rgba(217, 160, 102, 0.05);
    border-color: var(--accent);
}

.checkbox-label input[type="checkbox"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
}

.checkbox-label i {
    width: 20px;
    height: 20px;
    color: var(--accent);
}

/* COST CALCULATOR */
.cost-breakdown {
    margin-bottom: 1.5rem;
}

.cost-row {
    display: flex;
    justify-content: space-between;
    padding: 1rem 0;
    border-bottom: 1px solid var(--border);
    align-items: center;
}

.cost-value {
    font-weight: 600;
    font-size: 1.125rem;
    color: var(--accent);
    transition: all 0.3s;
}

.cost-value.updating {
    animation: costUpdate 0.5s ease;
}

@keyframes costUpdate {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); color: var(--cta); }
}

.cost-total {
    display: flex;
    justify-content: space-between;
    padding: 1.5rem 0 0.5rem;
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--text);
}

.cost-value-total {
    font-size: 1.75rem;
    font-weight: 700;
    color: var(--accent);
    transition: all 0.3s;
}

.info-box {
    background: rgba(11, 16, 32, 0.5);
    padding: 1.5rem;
    border-radius: 10px;
    border: 1px solid var(--border);
    margin-top: 1.5rem;
}

.info-box h3 {
    font-family: var(--font-heading);
    color: var(--accent);
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-box h3 i {
    width: 20px;
    height: 20px;
}

.info-box ul {
    list-style: none;
}

.info-box li {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
    color: rgba(236, 239, 244, 0.8);
}

.info-box li i {
    width: 16px;
    height: 16px;
    color: var(--success);
}

.note {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: rgba(236, 239, 244, 0.7);
    font-size: 0.875rem;
    margin-top: 1rem;
}

.note i {
    width: 16px;
    height: 16px;
    color: var(--info);
}

/* MESSAGE PAGE */
.message-section {
    min-height: 80vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4rem 0;
}

.message-box {
    background: var(--secondary);
    padding: 3rem;
    border-radius: var(--radius);
    border: 2px solid var(--border);
    max-width: 600px;
    text-align: center;
    box-shadow: var(--shadow);
}

.message-box.message-success {
    border-color: var(--success);
}

.message-box.message-error {
    border-color: var(--error);
}

.message-box.message-warning {
    border-color: var(--warning);
}

.message-box.message-info {
    border-color: var(--info);
}

.message-icon-large {
    width: 100px;
    height: 100px;
    background: rgba(217, 160, 102, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 2rem;
}

.message-box.message-success .message-icon-large {
    background: rgba(74, 222, 128, 0.1);
}

.message-box.message-error .message-icon-large {
    background: rgba(248, 113, 113, 0.1);
}

.message-box.message-warning .message-icon-large {
    background: rgba(251, 146, 60, 0.1);
}

.message-box.message-info .message-icon-large {
    background: rgba(96, 165, 250, 0.1);
}

.message-icon-large i {
    width: 60px;
    height: 60px;
    color: var(--accent);
}

.message-box.message-success .message-icon-large i {
    color: var(--success);
}

.message-box.message-error .message-icon-large i {
    color: var(--error);
}

.message-box.message-warning .message-icon-large i {
    color: var(--warning);
}

.message-box.message-info .message-icon-large i {
    color: var(--info);
}

.message-box h1 {
    font-family: var(--font-heading);
    font-size: 2rem;
    color: var(--accent);
    margin-bottom: 1rem;
}

.message-content {
    color: rgba(236, 239, 244, 0.8);
    line-height: 1.6;
    margin-bottom: 2rem;
}

.message-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

/* LOGIN PAGE */
.login-container {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #0B1020 0%, #1B2430 50%, #2A1B3D 100%);
    padding: 2rem;
}

.login-card {
    background: var(--secondary);
    padding: 3rem;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
    max-width: 450px;
    width: 100%;
}

.logo-center {
    text-align: center;
    margin-bottom: 2rem;
}

.login-logo-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, rgba(167, 139, 250, 0.2), rgba(167, 139, 250, 0.1));
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

.login-logo-icon i {
    width: 48px;
    height: 48px;
    color: #a78bfa;
}

.login-card h2 {
    font-family: var(--font-heading);
    font-size: 2rem;
    color: var(--accent);
    margin-bottom: 0.5rem;
    text-align: center;
}

.login-subtitle {
    text-align: center;
    color: rgba(236, 239, 244, 0.7);
    margin-bottom: 2rem;
}

.login-footer {
    margin-top: 2rem;
    text-align: center;
}

.login-footer p {
    margin-top: 1rem;
}

.login-footer a {
    color: var(--accent);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: color 0.3s;
}

.login-footer a:hover {
    color: var(--cta);
}

.login-footer a i {
    width: 16px;
    height: 16px;
}

/* ALERTS */
.alert {
    padding: 1rem 1.5rem;
    border-radius: 10px;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    border: 1px solid;
}

.alert i {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

.alert-success {
    background: rgba(74, 222, 128, 0.1);
    border-color: var(--success);
    color: var(--success);
}

.alert-error {
    background: rgba(248, 113, 113, 0.1);
    border-color: var(--error);
    color: var(--error);
}

.alert-warning {
    background: rgba(251, 146, 60, 0.1);
    border-color: var(--warning);
    color: var(--warning);
}

.alert-info {
    background: rgba(96, 165, 250, 0.1);
    border-color: var(--info);
    color: var(--info);
}

/* ADMIN DASHBOARD */


/* ═══════════════════════════════════════════════════════════════
   ADMIN TABLE - ACTION BUTTONS ALIGNMENT FIX
   Add this to your style.css to fix the delete button alignment
   ═══════════════════════════════════════════════════════════════ */

/* Fix table cell vertical alignment */
.admin-table td {
    vertical-align: middle;
}

/* Status and Actions columns - center content vertically */
.admin-table td[data-label="Status"],
.admin-table td.actions,
.admin-table td[data-label="Actions"] {
    vertical-align: middle;
}

/* Actions column styling - Desktop */
.actions {
    display: flex;
    flex-direction: row;
    gap: 0.5rem;
    align-items: center;
    justify-content: flex-start;
    flex-wrap: wrap;
}

/* Ensure action buttons are properly aligned */
.btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    border: 1px solid;
    font-size: 0.875rem;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s;
    white-space: nowrap;
    vertical-align: middle;
}

.btn-action i {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

/* Status badge styling - ensure consistent height */
.badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.375rem 0.875rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    white-space: nowrap;
    vertical-align: middle;
}

/* ═══════════════════════════════════════════════════════════════
   DESKTOP TABLE LAYOUT - Row-based Actions
   ═══════════════════════════════════════════════════════════════ */
@media (min-width: 1025px) {
    .admin-table tbody tr {
        display: table-row;
    }

    .admin-table td {
        display: table-cell;
        vertical-align: middle;
    }

    /* Actions column - horizontal layout on desktop */
    .actions {
        display: flex;
        flex-direction: row;
        gap: 0.5rem;
        align-items: center;
        justify-content: flex-start;
        flex-wrap: wrap;
    }

    .actions .btn-action {
        margin: 0;
    }

    /* Ensure equal height for status and actions cells */
    .admin-table td[data-label="Status"],
    .admin-table td.actions {
        height: 100%;
        display: table-cell;
        vertical-align: middle;
    }
}

/* ═══════════════════════════════════════════════════════════════
   TABLET/MOBILE RESPONSIVE (≤1024px) - Card Layout
   ═══════════════════════════════════════════════════════════════ */
@media (max-width: 1024px) {
    /* Actions column in mobile card view - keep vertical */
    .admin-table td.actions {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.5rem;
        padding: 1rem;
        background: rgba(11, 16, 32, 0.5);
        border-bottom-left-radius: var(--radius);
        border-bottom-right-radius: var(--radius);
    }

    .admin-table td.actions::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
        text-align: center;
    }

    .admin-table td.actions .btn-action {
        width: 100%;
        justify-content: center;
        margin: 0;
    }

    /* Status badge in mobile - ensure proper display */
    .admin-table td[data-label="Status"] {
        display: grid !important;
        grid-template-columns: 120px 1fr;
        align-items: center;
    }

    .admin-table td[data-label="Status"] .badge {
        justify-self: start;
    }
}

/* ═══════════════════════════════════════════════════════════════
   IMPROVED BUTTON HOVER STATES
   ═══════════════════════════════════════════════════════════════ */
.btn-approve {
    background: rgba(74, 222, 128, 0.1);
    color: var(--success);
    border-color: var(--success);
}

.btn-approve:hover {
    background: rgba(74, 222, 128, 0.2);
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(74, 222, 128, 0.3);
}

.btn-cancel {
    background: rgba(251, 146, 60, 0.1);
    color: var(--warning);
    border-color: var(--warning);
}

.btn-cancel:hover {
    background: rgba(251, 146, 60, 0.2);
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(251, 146, 60, 0.3);
}

.btn-delete {
    background: rgba(248, 113, 113, 0.1);
    color: var(--error);
    border-color: var(--error);
}

.btn-delete:hover {
    background: rgba(248, 113, 113, 0.2);
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(248, 113, 113, 0.3);
}

/* ═══════════════════════════════════════════════════════════════
   FIX FOR SMALL MOBILE SCREENS
   ═══════════════════════════════════════════════════════════════ */
@media (max-width: 480px) {
    .admin-table td.actions .btn-action {
        padding: 0.625rem 0.875rem;
        font-size: 0.8rem;
    }

    .admin-table td.actions .btn-action i {
        width: 14px;
        height: 14px;
    }
}

/* ═══════════════════════════════════════════════════════════════
   ENSURE NO MISALIGNMENT ISSUES
   ═══════════════════════════════════════════════════════════════ */

/* Remove any conflicting float or position properties */
.actions,
.actions * {
    float: none;
    position: relative;
}

/* Ensure consistent box-sizing */
.admin-table td,
.btn-action,
.badge {
    box-sizing: border-box;
}

/* Fix any inherited line-height issues */
.actions {
    line-height: 1;
}

.btn-action {
    line-height: 1.5;
}
.admin-section {
    padding: 2rem 0;
    min-height: calc(100vh - 80px);
}

.admin-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 2rem;
}

.admin-header h1 {
    font-family: var(--font-heading);
    color: var(--accent);
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.admin-header h1 i {
    width: 32px;
    height: 32px;
}

.admin-subtitle {
    color: rgba(236, 239, 244, 0.7);
    margin-top: 0.5rem;
}

.stats-grid {
    display: flex;
    gap: 1rem;
}

.stat-card {
    background: var(--secondary);
    padding: 1.5rem;
    border-radius: 10px;
    border: 1px solid var(--border);
    min-width: 150px;
    text-align: center;
}

.stat-icon {
    width: 32px;
    height: 32px;
    margin: 0 auto 0.5rem;
    color: var(--accent);
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: var(--accent);
}

.stat-label {
    font-size: 0.875rem;
    color: rgba(236, 239, 244, 0.7);
    margin-top: 0.25rem;
}

.stat-pending .stat-icon {
    color: var(--warning);
}

.stat-pending .stat-number {
    color: var(--warning);
}

.stat-approved .stat-icon {
    color: var(--success);
}

.stat-approved .stat-number {
    color: var(--success);
}

/* FILTER BAR */
.filter-bar {
    background: var(--secondary);
    padding: 1.5rem;
    border-radius: 10px;
    margin-bottom: 2rem;
    border: 1px solid var(--border);
}

.filter-form {
    display: flex;
    gap: 1rem;
    align-items: center;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.filter-group i {
    width: 18px;
    height: 18px;
    color: var(--accent);
}

.filter-group select,
.filter-group input[type="date"] {
    padding: 0.5rem 1rem;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--primary);
    color: var(--text);
    font-family: var(--font-body);
}

/* ADMIN TABLE */
.table-responsive {
    overflow-x: auto;
    background: var(--secondary);
    border-radius: 10px;
    border: 1px solid var(--border);
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
}

.admin-table thead {
    background: rgba(11, 16, 32, 0.5);
}

.admin-table th {
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: var(--accent);
    border-bottom: 2px solid var(--border);
}

.admin-table th i {
    width: 16px;
    height: 16px;
    margin-right: 0.5rem;
    vertical-align: middle;
}



.admin-table tbody tr {
    transition: background 0.3s;
}

.admin-table tbody tr:hover {
    background: rgba(217, 160, 102, 0.05);
}

.notes-row td {
    background: rgba(11, 16, 32, 0.3);
    font-size: 0.875rem;
}

.notes-row i {
    width: 16px;
    height: 16px;
    color: var(--info);
    margin-right: 0.5rem;
    vertical-align: middle;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: rgba(236, 239, 244, 0.5);
}

.empty-state i {
    width: 64px;
    height: 64px;
    margin-bottom: 1rem;
    color: var(--border);
}

.empty-state p {
    font-size: 1.125rem;
}

/* BADGES */
.badge {
    padding: 0.375rem 0.875rem;
    border-radius: 20px;
    font-size: 0.875rem;
    font-weight: 600;
    display: inline-block;
}

.badge-pending {
    background: rgba(251, 146, 60, 0.2);
    color: var(--warning);
    border: 1px solid var(--warning);
}

.badge-approved {
    background: rgba(74, 222, 128, 0.2);
    color: var(--success);
    border: 1px solid var(--success);
}

.badge-cancelled {
    background: rgba(248, 113, 113, 0.2);
    color: var(--error);
    border: 1px solid var(--error);
}

.actions {
    display: flex;
    gap: 0.5rem;
    flex-direction: column; /* Changed from flex-wrap: wrap */
}

.btn-action {
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-size: 0.875rem;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s;
    border: 1px solid;
}

.btn-action i {
    width: 16px;
    height: 16px;
}

.btn-approve {
    background: rgba(74, 222, 128, 0.1);
    color: var(--success);
    border-color: var(--success);
}

.btn-approve:hover {
    background: rgba(74, 222, 128, 0.2);
    transform: translateY(-2px);
}

.btn-cancel {
    background: rgba(251, 146, 60, 0.1);
    color: var(--warning);
    border-color: var(--warning);
}

.btn-cancel:hover {
    background: rgba(251, 146, 60, 0.2);
    transform: translateY(-2px);
}

.btn-delete {
    background: rgba(248, 113, 113, 0.1);
    color: var(--error);
    border-color: var(--error);
}

.btn-delete:hover {
    background: rgba(248, 113, 113, 0.2);
    transform: translateY(-2px);
}

/* ANIMATIONS */
.animate-in {
    animation: slideIn 0.5s ease;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-slide-down {
    animation: slideDown 0.4s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-shake {
    animation: shake 0.5s ease;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-10px); }
    75% { transform: translateX(10px); }
}

.table-row-animated {
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* FOOTER */
.footer {
    background: var(--secondary);
    padding: 3rem 0 1.5rem;
    margin-top: 4rem;
    border-top: 1px solid var(--border);
}

.footer-content {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 3rem;
    margin-bottom: 2rem;
}

.footer-logo {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.footer-icon {
    width: 32px;
    height: 32px;
    color: var(--accent);
}

.footer-logo h3 {
    font-family: var(--font-heading);
    color: var(--accent);
    margin-bottom: 0.25rem;
}

.footer-logo p {
    font-size: 0.875rem;
    color: rgba(236, 239, 244, 0.7);
}

.footer-links {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 2rem;
}

.footer-col h4 {
    font-family: var(--font-heading);
    color: var(--accent);
    margin-bottom: 1rem;
}

.footer-col ul {
    list-style: none;
}

.footer-col li {
    margin-bottom: 0.5rem;
}

.footer-col a {
    color: rgba(236, 239, 244, 0.7);
    text-decoration: none;
    transition: color 0.3s;
}

.footer-col a:hover {
    color: var(--accent);
}

.footer-bottom {
    text-align: center;
    padding-top: 1.5rem;
    border-top: 1px solid var(--border);
    color: rgba(236, 239, 244, 0.6);
}

.footer-bottom p {
    margin: 0.25rem 0;
    font-size: 0.875rem;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .hero-title-large {
        font-size: 2.5rem;
    }
    
    .booking-layout {
        grid-template-columns: 1fr;
    }
    
    .contact-content {
        grid-template-columns: 1fr;
    }
    
    .footer-content {
        grid-template-columns: 1fr;
    }
    
    .footer-links {
        grid-template-columns: 1fr;
    }
    
    .admin-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .stats-grid {
        width: 100%;
    }
    
    .nav-menu {
        flex-direction: column;
        gap: 0.5rem;
    }
}




/*magdagdag */

/* ═══════════════════════════════════════════════════════════════
   ADMIN TABLE MOBILE RESPONSIVE FIX - IMPROVED VERSION
   Converts table to card layout on mobile devices
   ═══════════════════════════════════════════════════════════════ */

@media (max-width: 1024px) {
    /* Hide table headers on mobile */
    .admin-table thead {
        display: none;
    }
    
    /* Make table body display as block */
    .admin-table,
    .admin-table tbody {
        display: block;
        width: 100%;
    }
    
    /* Each row becomes a card */
    .admin-table tbody tr {
        display: block;
        width: 100%;
        margin-bottom: 1.5rem;
        border: 1px solid var(--border);
        border-radius: var(--radius);
        background: var(--primary);
        padding: 0;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
    
    .admin-table tbody tr:hover {
        background: var(--primary);
    }
    
    /* Each cell becomes a row in the card */
    .admin-table td {
        display: grid;
        grid-template-columns: 140px 1fr;
        gap: 1rem;
        align-items: center;
        padding: 1rem;
        border-bottom: 1px solid var(--border);
        text-align: left;
        width: 100%;
    }
    
    .admin-table td:last-child {
        border-bottom: none;
    }
    
    /* Add labels before each cell using data attributes */
    .admin-table td::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--accent);
        display: block;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        white-space: nowrap;
    }
    
    /* Cell content styling */
    .admin-table td > * {
        display: block;
    }
    
    /* Ref # cell - highlighted */
    .admin-table td:first-child {
        background: rgba(217, 160, 102, 0.1);
        border-top-left-radius: var(--radius);
        border-top-right-radius: var(--radius);
        font-weight: 700;
        font-size: 1.1rem;
    }
    
    /* Contact cell - multi-line content */
    .admin-table td[data-label="Contact"] {
        grid-template-columns: 140px 1fr;
        align-items: flex-start;
    }
    
    .admin-table td[data-label="Contact"] small {
        display: block;
        margin-top: 0.25rem;
    }
    
    /* Status cell - center badge */
    .admin-table td[data-label="Status"] {
        align-items: center;
    }
    
    .admin-table td[data-label="Status"] .badge {
        display: inline-block;
        width: auto;
    }
    
    /* Actions column styling */
    .admin-table td.actions {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        padding: 1rem;
        background: rgba(11, 16, 32, 0.5);
        border-bottom-left-radius: var(--radius);
        border-bottom-right-radius: var(--radius);
    }
    
    .admin-table td.actions::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
        text-align: center;
    }
    
    .admin-table td.actions .btn-action {
        width: 100%;
        justify-content: center;
        margin: 0;
        padding: 0.75rem 1rem;
    }
    
    /* Notes row styling */
    .notes-row {
        display: block !important;
        margin-top: -1.5rem;
        margin-bottom: 1.5rem;
        border-radius: var(--radius);
        padding: 1rem;
        background: rgba(217, 160, 102, 0.05) !important;
    }
    
    .notes-row td {
        display: block !important;
        padding: 0 !important;
        border: none !important;
        text-align: left !important;
        grid-template-columns: 1fr !important;
    }
    
    .notes-row td::before {
        display: none !important;
    }
    
    .notes-row td i {
        vertical-align: middle;
        margin-right: 0.5rem;
    }
    
    /* Empty state styling */
    .empty-state {
        display: flex !important;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 3rem 1rem !important;
        text-align: center !important;
        grid-template-columns: 1fr !important;
    }
    
    .empty-state::before {
        display: none !important;
    }
    
    .empty-state i {
        margin-bottom: 1rem;
    }
}

/* Tablet-specific adjustments */
@media (min-width: 768px) and (max-width: 1024px) {
    .admin-table td {
        grid-template-columns: 160px 1fr;
        padding: 0.875rem 1.25rem;
    }
    
    .admin-table td::before {
        font-size: 0.8rem;
    }
}

/* Small mobile devices - Stack labels on top */
@media (max-width: 480px) {
    .admin-table td {
        grid-template-columns: 1fr;
        gap: 0.5rem;
        padding: 0.875rem;
    }
    
    .admin-table td::before {
        margin-bottom: 0.25rem;
    }
    
    .admin-table td[data-label="Contact"] {
        grid-template-columns: 1fr;
    }
    
    .admin-table tbody tr {
        margin-bottom: 1.25rem;
    }
}

/* Extra small devices */
@media (max-width: 360px) {
    .admin-table td {
        padding: 0.75rem;
    }
    
    .admin-table td::before {
        font-size: 0.7rem;
    }
    
    .admin-table td.actions .btn-action {
        padding: 0.625rem 0.875rem;
        font-size: 0.8rem;
    }
}


/* ═══════════════════════════════════════════════════════════════
   MISSION & VISION SECTION RESPONSIVE FIX
   ═══════════════════════════════════════════════════════════════ */

.mission-vision-grid {
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 3rem;
}

@media (max-width: 768px) {
    .mission-vision-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
}

@media (max-width: 480px) {
    .mission-vision-grid {
        gap: 1.5rem;
    }
}



/* ═══════════════════════════════════════════════════════════════
   BAT CAVE CAFE - COMPLETE RESPONSIVE FIXES
   Add these media queries to the END of your style.css file
   OR replace existing media queries with these enhanced versions
   ═══════════════════════════════════════════════════════════════ */

/* ═══════════════════════════════════════════════════════════════
   TABLET DEVICES (768px - 1024px)
   ═══════════════════════════════════════════════════════════════ */
@media (max-width: 1024px) {
    /* Navbar adjustments */
    .navbar .container {
        flex-direction: row;
        justify-content: space-between;
    }
    
    .nav-menu {
        gap: 0.5rem;
    }
    
    .nav-btn {
        padding: 0.5rem 0.875rem;
        font-size: 0.85rem;
    }
    
    /* Hero section */
    .hero-enhanced {
        min-height: 80vh;
        padding: 3rem 0;
    }
    
    .hero-icon-main {
        width: 90px;
        height: 90px;
    }
    
    .hero-title-large {
        font-size: 2.5rem;
    }
    
    .hero-subtitle-large {
        font-size: 1.1rem;
    }
    
    /* Booking layout - single column on tablet */
    .booking-layout {
        grid-template-columns: 1fr;
    }
    
    .calculator-card {
        position: static;
    }
    
    /* Events grid */
    .events-grid {
        gap: 1.25rem;
    }
    
    .event-card {
        padding: 1.5rem;
    }
    
    /* Contact section */
    .contact-content {
        grid-template-columns: 1fr;
        gap: 3rem;
    }
    
    /* Footer */
    .footer-content {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .footer-links {
        grid-template-columns: repeat(3, 1fr);
        gap: 1.5rem;
    }
    
    /* Admin stats */
    .admin-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1.5rem;
    }
    
    .stats-grid {
        width: 100%;
        justify-content: flex-start;
    }
}

/* ═══════════════════════════════════════════════════════════════
   MOBILE DEVICES (481px - 768px)
   ═══════════════════════════════════════════════════════════════ */
@media (max-width: 768px) {
    /* Container padding */
    .container {
        padding: 0 15px;
    }
    
    /* Navbar - icon-only buttons */
    .nav-menu {
        flex-direction: row;
        gap: 0.25rem;
    }
    
    .nav-btn span {
        display: none;
    }
    
    .nav-btn {
        padding: 0.625rem;
        min-width: 40px;
        justify-content: center;
    }
    
    .nav-btn .nav-icon {
        margin: 0;
    }
    
    /* Logo adjustments */
    .logo-title {
        font-size: 1rem;
    }
    
    .logo-subtitle {
        font-size: 0.7rem;
    }
    
    /* Hero section */
    .hero-enhanced {
        min-height: 70vh;
        padding: 2rem 0;
    }
    
    .hero-content {
        padding: 1.5rem;
    }
    
    .hero-icon-main {
        width: 70px;
        height: 70px;
    }
    
    .hero-title-large {
        font-size: 2rem;
        margin-bottom: 1rem;
    }
    
    .hero-subtitle-large {
        font-size: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .hero-badge {
        padding: 0.75rem 1.25rem;
        margin-bottom: 2rem;
    }
    
    .cta-buttons-large {
        flex-direction: column;
        width: 100%;
        gap: 1rem;
    }
    
    .cta-buttons-large .btn {
        width: 100%;
    }
    
    /* Features section */
    .features-section {
        padding: 4rem 0;
    }
    
    .features-grid {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .feature-card {
        padding: 2rem 1.5rem;
    }
    
    /* Events section */
    .events {
        padding: 3rem 0;
    }
    
    .event-card {
        flex-direction: column;
        padding: 1.5rem;
        gap: 1rem;
    }
    
    .event-icon {
        width: 40px;
        height: 40px;
    }
    
    .event-date {
        font-size: 0.875rem;
    }
    
    .event-card h3 {
        font-size: 1.25rem;
    }
    
    .event-card p {
        font-size: 0.9rem;
    }
    
    /* Page headers */
    .page-header {
        padding: 3rem 0;
    }
    
    .page-header-icon {
        width: 60px;
        height: 60px;
        margin-bottom: 1rem;
    }
    
    .page-header-icon i {
        width: 36px;
        height: 36px;
    }
    
    .page-header h1 {
        font-size: 1.75rem;
    }
    
    /* Menu section */
    .menu-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .menu-item-card {
        padding: 1.25rem;
    }
    
    /* Booking form */
    .content-section {
        padding: 3rem 0;
    }
    
    .form-card,
    .calculator-card {
        padding: 1.5rem;
    }
    
    .form-row {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .number-input-wrapper {
        gap: 0.75rem;
    }
    
    .number-input-wrapper input {
        font-size: 1rem;
    }
    
    .num-btn {
        width: 36px;
        height: 36px;
    }
    
    /* Cost calculator */
    .cost-breakdown {
        margin-bottom: 1rem;
    }
    
    .cost-row {
        padding: 0.875rem 0;
        font-size: 0.95rem;
    }
    
    .cost-value {
        font-size: 1rem;
    }
    
    .cost-total {
        font-size: 1.1rem;
        padding: 1.25rem 0 0.5rem;
    }
    
    .cost-value-total {
        font-size: 1.5rem;
    }
    
    /* Contact section */
    .contact-section {
        padding: 4rem 0;
    }
    
    .contact-content {
        gap: 2rem;
    }
    
    .contact-item {
        flex-direction: column;
        align-items: flex-start;
        padding: 1rem;
        gap: 1rem;
    }
    
    .contact-icon {
        width: 40px;
        height: 40px;
    }
    
    .contact-icon i {
        width: 20px;
        height: 20px;
    }
    
    .contact-cta {
        padding: 2rem;
    }
    
    .cta-icon {
        width: 60px;
        height: 60px;
        margin-bottom: 1rem;
    }
    
    .cta-icon i {
        width: 36px;
        height: 36px;
    }
    
    /* Message page */
    .message-section {
        padding: 3rem 0;
        min-height: 60vh;
    }
    
    .message-box {
        padding: 2rem 1.5rem;
    }
    
    .message-icon-large {
        width: 80px;
        height: 80px;
        margin-bottom: 1.5rem;
    }
    
    .message-icon-large i {
        width: 48px;
        height: 48px;
    }
    
    .message-box h1 {
        font-size: 1.5rem;
    }
    
    .message-actions {
        flex-direction: column;
        width: 100%;
    }
    
    .message-actions .btn {
        width: 100%;
    }
    
    /* Login page */
    .login-container {
        padding: 1.5rem;
    }
    
    .login-card {
        padding: 2rem 1.5rem;
    }
    
    .login-logo-icon {
        width: 70px;
        height: 70px;
    }
    
    .login-logo-icon i {
        width: 40px;
        height: 40px;
    }
    
    .login-card h2 {
        font-size: 1.5rem;
    }
    
    /* Admin dashboard */
    .admin-section {
        padding: 2rem 0;
    }
    
    .admin-header h1 {
        font-size: 1.5rem;
    }
    
    .stats-grid {
        width: 100%;
        flex-wrap: wrap;
    }
    
    .stat-card {
        flex: 1 1 calc(50% - 0.5rem);
        min-width: 120px;
        padding: 1.25rem;
    }
    
    .stat-icon {
        width: 28px;
        height: 28px;
    }
    
    .stat-number {
        font-size: 2rem;
    }
    
    .stat-label {
        font-size: 0.8rem;
    }
    
    /* Filter bar */
    .filter-bar {
        padding: 1.25rem;
    }
    
    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-group {
        width: 100%;
        justify-content: space-between;
    }
    
    .filter-group select,
    .filter-group input[type="date"] {
        flex: 1;
    }
    
    /* Admin table - mobile cards */
    .table-responsive {
        border: none;
        background: transparent;
    }
    
    .admin-table thead {
        display: none;
    }
    
    .admin-table,
    .admin-table tbody {
        display: block;
    }
    
    .admin-table tbody tr {
        display: block;
        margin-bottom: 1.5rem;
        border: 1px solid var(--border);
        border-radius: var(--radius);
        background: var(--primary);
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
    
    .admin-table td {
        display: grid;
        grid-template-columns: 120px 1fr;
        gap: 1rem;
        padding: 1rem;
        border-bottom: 1px solid var(--border);
        text-align: left;
    }
    
    .admin-table td:last-child {
        border-bottom: none;
    }
    
    .admin-table td::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .admin-table td:first-child {
        background: rgba(217, 160, 102, 0.1);
        border-top-left-radius: var(--radius);
        border-top-right-radius: var(--radius);
        font-weight: 700;
    }
    
    .admin-table td[data-label="Contact"] {
        align-items: flex-start;
    }
    
    .admin-table td.actions {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        background: rgba(11, 16, 32, 0.5);
        border-bottom-left-radius: var(--radius);
        border-bottom-right-radius: var(--radius);
    }
    
    .admin-table td.actions::before {
        margin-bottom: 0.5rem;
        text-align: center;
    }
    
    .admin-table td.actions .btn-action {
        width: 100%;
        justify-content: center;
    }
    
    .notes-row {
        display: block !important;
        margin-top: -1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .notes-row td {
        display: block !important;
        padding: 1rem !important;
        border: none !important;
        grid-template-columns: 1fr !important;
    }
    
    .notes-row td::before {
        display: none !important;
    }
    
    .empty-state {
        display: flex !important;
        flex-direction: column;
        grid-template-columns: 1fr !important;
    }
    
    .empty-state::before {
        display: none !important;
    }
    
    /* Footer */
    .footer {
        padding: 2rem 0 1rem;
    }
    
    .footer-content {
        gap: 1.5rem;
    }
    
    .footer-links {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .footer-bottom p {
        font-size: 0.8rem;
    }
}

/* ═══════════════════════════════════════════════════════════════
   SMALL MOBILE DEVICES (320px - 480px)
   ═══════════════════════════════════════════════════════════════ */
@media (max-width: 480px) {
    /* Typography adjustments */
    .section-title {
        font-size: 1.5rem;
        margin-bottom: 2rem;
    }
    
    /* Hero section */
    .hero-title-large {
        font-size: 1.75rem;
    }
    
    .hero-subtitle-large {
        font-size: 0.95rem;
    }
    
    .hero-badge {
        padding: 0.625rem 1rem;
        font-size: 0.875rem;
    }
    
    .badge-icon {
        width: 18px;
        height: 18px;
    }
    
    /* Buttons */
    .btn {
        padding: 0.75rem 1.5rem;
        font-size: 0.95rem;
    }
    
    .btn-lg {
        padding: 1rem 2rem;
        font-size: 1rem;
    }
    
    /* Feature cards */
    .feature-card {
        padding: 1.5rem 1rem;
    }
    
    .feature-icon-main {
        width: 48px;
        height: 48px;
    }
    
    .feature-card h3 {
        font-size: 1.25rem;
    }
    
    /* Event cards */
    .event-card {
        padding: 1.25rem;
    }
    
    .event-card h3 {
        font-size: 1.1rem;
    }
    
    /* Menu items */
    .menu-item-card {
        padding: 1rem;
    }
    
    .menu-item-icon {
        width: 40px;
        height: 40px;
    }
    
    .menu-item-icon i {
        width: 20px;
        height: 20px;
    }
    
    .menu-price {
        font-size: 1.1rem;
    }
    
    /* Booking form */
    .form-card,
    .calculator-card {
        padding: 1.25rem;
    }
    
    .form-card h2,
    .calculator-card h2 {
        font-size: 1.25rem;
        margin-bottom: 1.25rem;
    }
    
    .card-title-icon {
        width: 24px;
        height: 24px;
    }
    
    .form-group label {
        font-size: 0.9rem;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        padding: 0.75rem;
        font-size: 0.95rem;
    }
    
    .num-btn {
        width: 32px;
        height: 32px;
    }
    
    .num-btn i {
        width: 18px;
        height: 18px;
    }
    
    /* Cost calculator */
    .cost-row {
        font-size: 0.9rem;
        padding: 0.75rem 0;
    }
    
    .cost-value {
        font-size: 0.95rem;
    }
    
    .cost-total {
        font-size: 1rem;
    }
    
    .cost-value-total {
        font-size: 1.35rem;
    }
    
    .info-box {
        padding: 1.25rem;
    }
    
    .info-box h3 {
        font-size: 1rem;
    }
    
    .info-box li {
        font-size: 0.875rem;
    }
    
    /* Contact section */
    .contact-item {
        padding: 0.875rem;
    }
    
    .contact-item h4 {
        font-size: 1rem;
    }
    
    .contact-item p {
        font-size: 0.9rem;
    }
    
    .contact-cta {
        padding: 1.75rem 1.25rem;
    }
    
    .contact-cta h2 {
        font-size: 1.5rem;
    }
    
    /* Admin table - stack labels */
    .admin-table td {
        grid-template-columns: 1fr;
        gap: 0.5rem;
        padding: 0.875rem;
    }
    
    .admin-table td::before {
        font-size: 0.7rem;
        margin-bottom: 0.25rem;
    }
    
    .admin-table td.actions .btn-action {
        padding: 0.625rem 0.875rem;
        font-size: 0.8rem;
    }
    
    .stat-card {
        flex: 1 1 100%;
        min-width: auto;
    }
    
    /* Message box */
    .message-box {
        padding: 1.75rem 1.25rem;
    }
    
    .message-icon-large {
        width: 70px;
        height: 70px;
    }
    
    .message-icon-large i {
        width: 40px;
        height: 40px;
    }
    
    .message-box h1 {
        font-size: 1.35rem;
    }
    
    /* Login card */
    .login-card {
        padding: 1.75rem 1.25rem;
    }
    
    .login-logo-icon {
        width: 60px;
        height: 60px;
    }
    
    .login-logo-icon i {
        width: 36px;
        height: 36px;
    }
    
    .login-card h2 {
        font-size: 1.35rem;
    }
}

/* ═══════════════════════════════════════════════════════════════
   EXTRA SMALL DEVICES (< 360px)
   ═══════════════════════════════════════════════════════════════ */
@media (max-width: 360px) {
    .container {
        padding: 0 10px;
    }
    
    .hero-title-large {
        font-size: 1.5rem;
    }
    
    .hero-subtitle-large {
        font-size: 0.875rem;
    }
    
    .btn {
        padding: 0.625rem 1.25rem;
        font-size: 0.875rem;
    }
    
    .form-card,
    .calculator-card {
        padding: 1rem;
    }
    
    .section-title {
        font-size: 1.35rem;
    }
    
    .stat-card {
        padding: 1rem;
    }
    
    .stat-number {
        font-size: 1.75rem;
    }
}

/* ═══════════════════════════════════════════════════════════════
   PREVENT HORIZONTAL SCROLL - CRITICAL FIX
   ═══════════════════════════════════════════════════════════════ */
html,
body {
    overflow-x: hidden;
    max-width: 100vw;
}

* {
    box-sizing: border-box;
}

img {
    max-width: 100%;
    height: auto;
}

.container {
    max-width: 100%;
    overflow-x: hidden;
}

/* Ensure tables don't cause overflow */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

/* Prevent long text from breaking layout */
.admin-table td,
.form-group,
.message-content {
    word-wrap: break-word;
    overflow-wrap: break-word;
}

/* Fix for very long URLs or emails */
a {
    word-break: break-word;
}


/* ═══════════════════════════════════════════════════════════════
   MOBILE - STATUS & ACTIONS SIDE BY SIDE FIX
   ═══════════════════════════════════════════════════════════════ */

@media (max-width: 1024px) {
    /* Combine Status and Actions into one row */
    .admin-table td[data-label="Status"] {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 1rem;
        align-items: start;
        padding: 1rem;
        background: rgba(11, 16, 32, 0.5);
        border-bottom: none !important;
        border-bottom-left-radius: var(--radius);
        border-bottom-right-radius: var(--radius);
    }
    
    .admin-table td[data-label="Status"]::before {
        display: none !important;
    }
    
    /* Status column wrapper */
    .admin-table td[data-label="Status"] .badge {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 0.5rem;
    }
    
    /* Add STATUS label before badge */
    .admin-table td[data-label="Status"] .badge::before {
        
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-align: left;
    }
    
    /* Hide the separate Actions column */
    .admin-table td.actions {
        display: none !important;
    }
    
    /* Actions wrapper inside Status cell */
    .mobile-actions-wrapper {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .mobile-actions-label {
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-align: left;
    }
    
    .mobile-actions-wrapper .btn-action {
        width: 100%;
        justify-content: center;
        padding: 0.625rem 0.875rem;
    }
}

/* Stack vertically on very small screens */
@media (max-width: 480px) {
    .admin-table td[data-label="Status"] {
        grid-template-columns: 1fr !important;
        gap: 1.5rem;
    }
}



/* ═══════════════════════════════════════════════════════════════
   MOBILE STATUS & ACTIONS FIX - NO DUPLICATE STATUS
   ═══════════════════════════════════════════════════════════════ */

@media (max-width: 1024px) {
    /* Override yung existing mobile card layout */
    .admin-table td[data-label="Status"] {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 1rem !important;
        align-items: center !important;
        padding: 1rem !important;
        background: rgba(11, 16, 32, 0.5) !important;
        border-bottom: none !important;
        border-bottom-left-radius: var(--radius) !important;
        border-bottom-right-radius: var(--radius) !important;
    }
    
    /* TANGGALIN ang auto-generated "STATUS" label */
    .admin-table td[data-label="Status"]::before {
        content: none !important;
        display: none !important;
    }
    
    /* Status wrapper - visible on mobile */
    .status-wrapper {
        display: flex !important;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .status-label {
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-wrapper .badge {
        width: 100%;
        text-align: center;
        justify-content: center;
    }
    
    /* HIDE desktop badge on mobile */
    .desktop-badge {
        display: none !important;
    }
    
    /* Mobile actions wrapper */
    .mobile-actions-wrapper {
        display: flex !important;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .mobile-actions-label {
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .mobile-actions-wrapper .btn-action {
        width: 100%;
        justify-content: center;
    }
    
    /* Hide desktop actions column */
    .admin-table td.actions {
        display: none !important;
    }
}

@media (max-width: 480px) {
    .admin-table td[data-label="Status"] {
        grid-template-columns: 1fr !important;
        gap: 1.5rem !important;
    }
}

/* Desktop - show desktop badge, hide mobile wrappers */
@media (min-width: 1025px) {
    .status-wrapper,
    .mobile-actions-wrapper {
        display: none !important;
    }
    
    .desktop-badge {
        display: inline-flex !important;
    }
    
    .admin-table td.actions {
        display: table-cell !important;
    }
}




/* ═══════════════════════════════════════════════════════════════
   ADMIN ACTION BUTTONS - VERTICAL STACK FIX
   Add this CSS at the very END of your style.css file
   ═══════════════════════════════════════════════════════════════ */

/* Desktop Actions - Always Vertical Stack */
@media (min-width: 1025px) {
    /* Desktop actions column - vertical layout */
    .admin-table .desktop-actions {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.5rem !important;
        align-items: stretch !important;
        padding: 1rem !important;
        vertical-align: middle !important;
    }
    
    .admin-table .desktop-actions .btn-action {
        width: 100% !important;
        justify-content: center !important;
        margin: 0 !important;
    }
    
    /* Hide mobile elements on desktop */
    .admin-table .mobile-actions-row {
        display: none !important;
    }
    
    .admin-table .mobile-actions {
        display: none !important;
    }
    
    .status-wrapper {
        display: none !important;
    }
    
    .desktop-badge {
        display: inline-flex !important;
    }
}

/* Tablet and Mobile Actions - Always Vertical Stack */
@media (max-width: 1024px) {
    /* Hide desktop actions column completely */
    .admin-table .desktop-actions {
        display: none !important;
    }
    
    .desktop-badge {
        display: none !important;
    }
    
    /* Show mobile actions row */
    .admin-table .mobile-actions-row {
        display: table-row !important;
    }
    
    /* Mobile actions - vertical stack with label */
    .admin-table .mobile-actions {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.5rem !important;
        padding: 1rem !important;
        background: rgba(11, 16, 32, 0.5) !important;
        border-bottom-left-radius: var(--radius) !important;
        border-bottom-right-radius: var(--radius) !important;
        align-items: stretch !important;
        border-bottom: 1px solid var(--border) !important;
    }
    
    .admin-table .mobile-actions::before {
        content: "ACTIONS";
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
        text-align: center;
        display: block;
    }
    
    .admin-table .mobile-actions .btn-action {
        width: 100% !important;
        justify-content: center !important;
        padding: 0.75rem 1rem !important;
        margin: 0 !important;
    }
    
    /* Status wrapper for mobile */
    .status-wrapper {
        display: flex !important;
        flex-direction: column;
        gap: 0.5rem;
        padding: 1rem;
        text-align: center;
    }
    
    .status-label {
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-wrapper .badge {
        width: 100%;
        justify-content: center;
    }
}

/* Small Mobile - Extra padding adjustments */
@media (max-width: 480px) {
    .admin-table .mobile-actions {
        padding: 0.875rem !important;
    }
    
    .admin-table .mobile-actions .btn-action {
        padding: 0.625rem 0.875rem !important;
        font-size: 0.875rem !important;
    }
    
    .admin-table .mobile-actions .btn-action i {
        width: 14px !important;
        height: 14px !important;
    }
}

/* Ensure no conflicting flex rules */
.admin-table .actions {
    box-sizing: border-box;
}

.admin-table td.actions {
    vertical-align: middle;
}

/* Force vertical stacking - override any inherited horizontal rules */
.actions.desktop-actions,
.actions.mobile-actions {
    flex-wrap: nowrap !important;
}







/* ═══════════════════════════════════════════════════════════════
   ADMIN ACTION BUTTONS - VERTICAL STACK FIX
   Add this CSS at the very END of your style.css file
   ═══════════════════════════════════════════════════════════════ */

/* Desktop Actions - Always Vertical Stack */
@media (min-width: 1025px) {
    /* Desktop actions column - vertical layout */
    .admin-table .desktop-actions {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.5rem !important;
        align-items: center !important;
        padding: 1rem !important;
        vertical-align: middle !important;
        width: 140px !important;
    }
    
    .admin-table .desktop-actions .btn-action {
        width: auto !important;
        min-width: 100px !important;
        max-width: 120px !important;
        justify-content: center !important;
        margin: 0 !important;
        padding: 0.5rem 0.75rem !important;
        white-space: nowrap !important;
    }
    
    /* Hide mobile elements on desktop */
    .admin-table .mobile-actions-row {
        display: none !important;
    }
    
    .admin-table .mobile-actions {
        display: none !important;
    }
    
    .status-wrapper {
        display: none !important;
    }
    
    .desktop-badge {
        display: inline-flex !important;
    }
}

/* Tablet and Mobile Actions - Always Vertical Stack */
@media (max-width: 1024px) {
    /* Hide desktop actions column completely */
    .admin-table .desktop-actions {
        display: none !important;
    }
    
    .desktop-badge {
        display: none !important;
    }
    
    /* Show mobile actions row */
    .admin-table .mobile-actions-row {
        display: table-row !important;
    }
    
    /* Mobile actions - vertical stack with label */
    .admin-table .mobile-actions {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.5rem !important;
        padding: 1rem !important;
        background: rgba(11, 16, 32, 0.5) !important;
        border-bottom-left-radius: var(--radius) !important;
        border-bottom-right-radius: var(--radius) !important;
        align-items: stretch !important;
        border-bottom: 1px solid var(--border) !important;
    }
    
    .admin-table .mobile-actions::before {
        content: "ACTIONS";
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
        text-align: center;
        display: block;
    }
    
    .admin-table .mobile-actions .btn-action {
        width: 100% !important;
        justify-content: center !important;
        padding: 0.75rem 1rem !important;
        margin: 0 !important;
    }
    
    /* Status wrapper for mobile */
    .status-wrapper {
        display: flex !important;
        flex-direction: column;
        gap: 0.5rem;
        padding: 1rem;
        text-align: center;
    }
    
    .status-label {
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-wrapper .badge {
        width: 100%;
        justify-content: center;
    }
}

/* Small Mobile - Extra padding adjustments */
@media (max-width: 480px) {
    .admin-table .mobile-actions {
        padding: 0.875rem !important;
    }
    
    .admin-table .mobile-actions .btn-action {
        padding: 0.625rem 0.875rem !important;
        font-size: 0.875rem !important;
    }
    
    .admin-table .mobile-actions .btn-action i {
        width: 14px !important;
        height: 14px !important;
    }
}

/* Ensure no conflicting flex rules */
.admin-table .actions {
    box-sizing: border-box;
}

.admin-table td.actions {
    vertical-align: middle;
}

/* Force vertical stacking - override any inherited horizontal rules */
.actions.desktop-actions,
.actions.mobile-actions {
    flex-wrap: nowrap !important;
}



/* ═══════════════════════════════════════════════════════════════
   ADMIN ACTION BUTTONS - VERTICAL STACK FIX
   Add this CSS at the very END of your style.css file
   ═══════════════════════════════════════════════════════════════ */

/* Desktop Actions - Always Vertical Stack */
@media (min-width: 1025px) {
    /* Desktop actions column - vertical layout */
    .admin-table .desktop-actions {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.5rem !important;
        align-items: center !important;
        padding: 1rem !important;
        vertical-align: middle !important;
        width: 140px !important;
    }
    
    .admin-table .desktop-actions .btn-action {
        width: 110px !important;
        justify-content: center !important;
        margin: 0 !important;
        padding: 0.5rem 0.75rem !important;
        white-space: nowrap !important;
    }
    
    /* Hide mobile elements on desktop */
    .admin-table .mobile-actions-row {
        display: none !important;
    }
    
    .admin-table .mobile-actions {
        display: none !important;
    }
    
    .status-wrapper {
        display: none !important;
    }
    
    .desktop-badge {
        display: inline-flex !important;
    }
}

/* Tablet and Mobile Actions - Always Vertical Stack */
@media (max-width: 1024px) {
    /* Hide desktop actions column completely */
    .admin-table .desktop-actions {
        display: none !important;
    }
    
    .desktop-badge {
        display: none !important;
    }
    
    /* Show mobile actions row */
    .admin-table .mobile-actions-row {
        display: table-row !important;
    }
    
    /* Mobile actions - vertical stack with label */
    .admin-table .mobile-actions {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.5rem !important;
        padding: 1rem !important;
        background: rgba(11, 16, 32, 0.5) !important;
        border-bottom-left-radius: var(--radius) !important;
        border-bottom-right-radius: var(--radius) !important;
        align-items: stretch !important;
        border-bottom: 1px solid var(--border) !important;
    }
    
    .admin-table .mobile-actions::before {
        content: "ACTIONS";
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
        text-align: center;
        display: block;
    }
    
    .admin-table .mobile-actions .btn-action {
        width: 100% !important;
        justify-content: center !important;
        padding: 0.75rem 1rem !important;
        margin: 0 !important;
    }
    
    /* Status wrapper for mobile */
    .status-wrapper {
        display: flex !important;
        flex-direction: column;
        gap: 0.5rem;
        padding: 1rem;
        text-align: center;
    }
    
    .status-label {
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-wrapper .badge {
        width: 100%;
        justify-content: center;
    }
}

/* Small Mobile - Extra padding adjustments */
@media (max-width: 480px) {
    .admin-table .mobile-actions {
        padding: 0.875rem !important;
    }
    
    .admin-table .mobile-actions .btn-action {
        padding: 0.625rem 0.875rem !important;
        font-size: 0.875rem !important;
    }
    
    .admin-table .mobile-actions .btn-action i {
        width: 14px !important;
        height: 14px !important;
    }
}

/* Ensure no conflicting flex rules */
.admin-table .actions {
    box-sizing: border-box;
}

.admin-table td.actions {
    vertical-align: middle;
}

/* Force vertical stacking - override any inherited horizontal rules */
.actions.desktop-actions,
.actions.mobile-actions {
    flex-wrap: nowrap !important;
}



/* ═══════════════════════════════════════════════════════════════
   ADMIN ACTION BUTTONS - VERTICAL STACK FIX
   Add this CSS at the very END of your style.css file
   ═══════════════════════════════════════════════════════════════ */

/* Desktop Actions - Always Vertical Stack */
@media (min-width: 1025px) {
    /* Desktop actions column - vertical layout */
    .admin-table .desktop-actions {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.5rem !important;
        align-items: center !important;
        padding: 1rem !important;
        vertical-align: middle !important;
        width: 140px !important;
    }
    
    .admin-table .desktop-actions .btn-action {
        width: 110px !important;
        justify-content: center !important;
        margin: 0 !important;
        padding: 0.5rem 0.75rem !important;
        white-space: nowrap !important;
    }
    
    /* Hide mobile elements on desktop */
    .admin-table .mobile-actions-row {
        display: none !important;
    }
    
    .admin-table .mobile-actions {
        display: none !important;
    }
    
    .status-wrapper {
        display: none !important;
    }
    
    .desktop-badge {
        display: inline-flex !important;
    }
}

/* Tablet and Mobile Actions - Always Vertical Stack */
@media (max-width: 1024px) {
    /* Hide desktop actions column completely */
    .admin-table .desktop-actions {
        display: none !important;
    }
    
    .desktop-badge {
        display: none !important;
    }
    
    /* CRITICAL: Show mobile actions row */
    .admin-table tbody .mobile-actions-row {
        display: table-row !important;
        background: rgba(11, 16, 32, 0.3);
    }
    
    /* Mobile actions - vertical stack with label */
    .admin-table .mobile-actions {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.75rem !important;
        padding: 1.25rem !important;
        background: rgba(11, 16, 32, 0.5) !important;
        border-bottom-left-radius: var(--radius) !important;
        border-bottom-right-radius: var(--radius) !important;
        align-items: stretch !important;
        border-bottom: 1px solid var(--border) !important;
        text-align: center !important;
    }
    
    .admin-table .mobile-actions::before {
        content: "ACTIONS";
        font-weight: 600;
        color: var(--accent);
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.75rem;
        text-align: center;
        display: block;
    }
    
    .admin-table .mobile-actions .btn-action {
        width: 100% !important;
        justify-content: center !important;
        padding: 0.875rem 1.25rem !important;
        margin: 0 !important;
        font-size: 0.95rem !important;
    }
    
    .admin-table .mobile-actions .btn-action i {
        width: 18px !important;
        height: 18px !important;
    }
    
    /* Status wrapper for mobile */
    .status-wrapper {
        display: flex !important;
        flex-direction: column;
        gap: 0.5rem;
        padding: 1rem;
        text-align: center;
    }
    
    .status-label {
        font-weight: 600;
        color: var(--accent);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-wrapper .badge {
        width: 100%;
        justify-content: center;
    }
    
    /* Make sure mobile card layout doesn't hide the row */
    .admin-table tbody tr.mobile-actions-row {
        display: block !important;
        width: 100%;
        margin-top: -1px;
        border: none;
    }
    
    .admin-table tbody tr.mobile-actions-row td {
        display: block !important;
        width: 100% !important;
        border: none !important;
        padding: 0 !important;
    }
}

/* Small Mobile - Extra padding adjustments */
@media (max-width: 480px) {
    .admin-table .mobile-actions {
        padding: 0.875rem !important;
    }
    
    .admin-table .mobile-actions .btn-action {
        padding: 0.625rem 0.875rem !important;
        font-size: 0.875rem !important;
    }
    
    .admin-table .mobile-actions .btn-action i {
        width: 14px !important;
        height: 14px !important;
    }
}

/* Ensure no conflicting flex rules */
.admin-table .actions {
    box-sizing: border-box;
}

.admin-table td.actions {
    vertical-align: middle;
}

/* Force vertical stacking - override any inherited horizontal rules */
.actions.desktop-actions,
.actions.mobile-actions {
    flex-wrap: nowrap !important;
}



.password-wrapper {
    position: relative;
    width: 100%;
}

.password-toggle {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    padding: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--accent);
    transition: all 0.3s;
    border-radius: 6px;
}

.password-toggle:hover {
    background: rgba(217, 160, 102, 0.1);
}

.password-toggle svg {
    width: 20px;
    height: 20px;
}







assets/js/booking.js
// ═══════════════════════════════════════════════════════════════
// BAT CAVE CAFE - BOOKING.JS - COMPLETE WITH ANIMATIONS
// Enhanced number controls and smooth cost animations
// ═══════════════════════════════════════════════════════════════

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('bookingForm');
    const dateInput = document.getElementById('date');
    const startTimeInput = document.getElementById('start_time');
    const hoursInput = document.getElementById('hours');
    const purposeInput = document.getElementById('purpose');
    const numPeopleInput = document.getElementById('num_people');
    const equipmentCheckboxes = document.querySelectorAll('input[name="equipment[]"]');
    const studentIdGroup = document.getElementById('student_id_group');
    const studentIdInput = document.getElementById('student_id');
    
    // Number input buttons
    const increaseHours = document.getElementById('increaseHours');
    const decreaseHours = document.getElementById('decreaseHours');
    const increasePeople = document.getElementById('increasePeople');
    const decreasePeople = document.getElementById('decreasePeople');
    
    // Animated number changes
    function animateNumber(input) {
        input.classList.add('pulse');
        setTimeout(() => input.classList.remove('pulse'), 400);
    }
    
    // Hours control
    if (increaseHours) {
        increaseHours.addEventListener('click', function() {
            let value = parseInt(hoursInput.value) || 1;
            hoursInput.value = value + 1;
            animateNumber(hoursInput);
            calculateCost();
            
            // Re-initialize Lucide icons after DOM change
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }
    
    if (decreaseHours) {
        decreaseHours.addEventListener('click', function() {
            let value = parseInt(hoursInput.value) || 1;
            if (value > 1) {
                hoursInput.value = value - 1;
                animateNumber(hoursInput);
                calculateCost();
            }
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }
    
    // People control
    if (increasePeople) {
        increasePeople.addEventListener('click', function() {
            let value = parseInt(numPeopleInput.value) || 1;
            if (value < 20) {
                numPeopleInput.value = value + 1;
                animateNumber(numPeopleInput);
                calculateCost();
            }
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }
    
    if (decreasePeople) {
        decreasePeople.addEventListener('click', function() {
            let value = parseInt(numPeopleInput.value) || 1;
            if (value > 1) {
                numPeopleInput.value = value - 1;
                animateNumber(numPeopleInput);
                calculateCost();
            }
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }
    
    // Show/hide Student ID based on purpose
    purposeInput.addEventListener('change', function() {
        if (this.value === 'Study') {
            studentIdGroup.style.display = 'block';
            studentIdInput.required = true;
        } else {
            studentIdGroup.style.display = 'none';
            studentIdInput.required = false;
        }
        calculateCost();
    });
    
    // Calculate cost on any input change
    const calcTriggers = [hoursInput, purposeInput, numPeopleInput, ...equipmentCheckboxes];
    calcTriggers.forEach(el => {
        el.addEventListener('change', calculateCost);
        el.addEventListener('input', calculateCost);
    });
    
    // Initial calculation
    calculateCost();
    
    // Animate cost values when they change
    function animateCostValue(element) {
        element.classList.add('updating');
        setTimeout(() => element.classList.remove('updating'), 500);
    }
    
    function calculateCost() {
        const hours = parseInt(hoursInput.value) || 0;
        const purpose = purposeInput.value;
        
        // Count selected equipment
        let equipmentCount = 0;
        equipmentCheckboxes.forEach(cb => {
            if (cb.checked) equipmentCount++;
        });
        
        let baseRate = 0;
        let equipmentFees = 0;
        let minFeeApplied = false;
        let totalCost = 0;
        
        // Calculate based on purpose
        if (purpose === 'Event' || purpose === 'Gathering') {
            baseRate = hours * RATES.event;
        } else {
            baseRate = hours * RATES.base;
            if (hours < 2 && baseRate < RATES.minimum) {
                baseRate = RATES.minimum;
                minFeeApplied = true;
            }
        }
        
        equipmentFees = equipmentCount * RATES.equipment * hours;
        totalCost = baseRate + equipmentFees;
        
        // Animate and update values
        const baseRateEl = document.getElementById('baseRate');
        const equipmentFeesEl = document.getElementById('equipmentFees');
        const totalCostEl = document.getElementById('totalCost');
        
        if (baseRateEl) {
            baseRateEl.textContent = '₱' + baseRate.toFixed(2);
            animateCostValue(baseRateEl);
        }
        
        if (equipmentFeesEl) {
            equipmentFeesEl.textContent = '₱' + equipmentFees.toFixed(2);
            animateCostValue(equipmentFeesEl);
        }
        
        if (totalCostEl) {
            totalCostEl.textContent = '₱' + totalCost.toFixed(2);
            animateCostValue(totalCostEl);
        }
        
        const minFeeRow = document.getElementById('minFeeRow');
        if (minFeeRow) {
            if (minFeeApplied) {
                minFeeRow.style.display = 'flex';
                const minFeeEl = document.getElementById('minFee');
                if (minFeeEl) {
                    minFeeEl.textContent = '₱' + RATES.minimum.toFixed(2);
                }
            } else {
                minFeeRow.style.display = 'none';
            }
        }
    }
    
    // Form validation before submit
    if (form) {
        form.addEventListener('submit', function(e) {
            // Date validation
            const date = new Date(dateInput.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (date < today) {
                e.preventDefault();
                alert('Reservation date cannot be in the past.');
                return false;
            }
            
            // Time validation
            const time = startTimeInput.value;
            if (!time) {
                e.preventDefault();
                alert('Please select a start time.');
                return false;
            }
            
            const hour = parseInt(time.split(':')[0]);
            
            // Operating hours: 13:00 (1 PM) to 01:00 (1 AM next day)
            // Allow times from 13:00 to 00:59
            if (hour < 13 && hour > 1) {
                e.preventDefault();
                alert('Start time must be between 1:00 PM and 1:00 AM.');
                return false;
            }
            
            // Hours validation
            const hours = parseInt(hoursInput.value);
            if (hours < 1) {
                e.preventDefault();
                alert('Number of hours must be at least 1.');
                return false;
            }
            
            // People validation
            const numPeople = parseInt(numPeopleInput.value);
            if (numPeople < 1 || numPeople > 20) {
                e.preventDefault();
                alert('Number of people must be between 1 and 20.');
                return false;
            }
            
            // Student ID validation for study bookings
            if (purposeInput.value === 'Study' && !studentIdInput.value.trim()) {
                e.preventDefault();
                alert('Student ID is required for study reservations.');
                return false;
            }
            
            // If all validations pass, show loading state
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i data-lucide="loader" class="btn-icon animate-spin"></i><span>Submitting...</span>';
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }
        });
    }
    
    // Add CSS for spin animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .animate-spin {
            animation: spin 1s linear infinite;
        }
    `;
    document.head.appendChild(style);
});



// Password toggle functionality
const passwordInput = document.getElementById('password');
const toggleButton = document.getElementById('togglePassword');
const eyeIcon = document.getElementById('eyeIcon');

toggleButton.addEventListener('click', function() {
    // Toggle password visibility
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
    
    // Change icon
    if (type === 'text') {
        eyeIcon.setAttribute('data-lucide', 'eye-off');
    } else {
        eyeIcon.setAttribute('data-lucide', 'eye');
    }
    
    // Re-initialize Lucide icons to update the icon
    lucide.createIcons();
});




sql/batcave_seed.sql
-- ═══════════════════════════════════════════════════════════════════
-- BAT CAVE CAFE - COMPLETE DATABASE SCHEMA
-- ═══════════════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS batcafe_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE batcafe_db;

-- ═══════════════════════════════════════════════════════════════════
-- SETTINGS TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(100) NOT NULL UNIQUE,
    value TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO settings (`key`, value) VALUES
('base_hourly_rate', '50'),
('minimum_fee', '75'),
('equipment_hourly_fee', '150'),
('event_hourly_rate', '1000');

-- ═══════════════════════════════════════════════════════════════════
-- ADMINS TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin credentials: admin / batcave2025
INSERT INTO admins (username, password_hash, name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator');

-- ═══════════════════════════════════════════════════════════════════
-- MENU ITEMS TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    price_php DECIMAL(10,2) NOT NULL,
    available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO menu_items (name, category, price_php) VALUES
('Americano', 'Coffee', 75.00),
('Cappuccino', 'Coffee', 85.00),
('Latte', 'Coffee', 90.00),
('Mocha', 'Coffee', 95.00),
('Espresso', 'Coffee', 65.00),
('Iced Coffee', 'Coffee', 80.00),
('French Fries', 'Snacks', 65.00),
('Club Sandwich', 'Snacks', 120.00),
('Pasta Carbonara', 'Snacks', 150.00),
('Caesar Salad', 'Snacks', 110.00),
('Mango Shake', 'Beverages', 70.00),
('Lemon Iced Tea', 'Beverages', 60.00),
('Bottled Water', 'Beverages', 25.00);

-- ═══════════════════════════════════════════════════════════════════
-- EVENTS TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO events (title, description, event_date) VALUES
('Study Night Marathon', 'Join us for an all-night study session with free coffee refills!', '2025-01-15'),
('Open Mic Night', 'Share your talents - poetry, music, or comedy welcome!', '2025-01-20'),
('Board Game Tournament', 'Compete in various board games and win prizes', '2025-01-25');

-- ═══════════════════════════════════════════════════════════════════
-- RESERVATIONS TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(50) NOT NULL UNIQUE,
    date DATE NOT NULL,
    start_time TIME NOT NULL,
    hours INT NOT NULL,
    purpose VARCHAR(50) NOT NULL,
    num_people INT NOT NULL,
    student_id VARCHAR(50) NULL,
    contact_email VARCHAR(100) NOT NULL,
    contact_phone VARCHAR(20) NOT NULL,
    notes TEXT NULL,
    estimated_cost DECIMAL(10,2) NOT NULL,
    status ENUM('PENDING', 'APPROVED', 'CANCELLED') DEFAULT 'PENDING',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_date (date),
    INDEX idx_status (status),
    INDEX idx_ref_number (ref_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ═══════════════════════════════════════════════════════════════════
-- RESERVATION EQUIPMENT TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS reservation_equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    equipment_name VARCHAR(100) NOT NULL,
    hourly_fee DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;





booking.php

<?php
require_once 'config.php';
$base_rate = getSetting($pdo, 'base_hourly_rate', 50);
$min_fee = getSetting($pdo, 'minimum_fee', 75);
$equipment_fee = getSetting($pdo, 'equipment_hourly_fee', 150);
$event_rate = getSetting($pdo, 'event_hourly_rate', 1000);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Room - Bat Cave Cafe</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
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
                    <a href="index.php" class="nav-btn">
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
                    <a href="booking.php" class="nav-btn active">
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

    <section class="page-header">
        <div class="container">
            <div class="page-header-icon">
                <i data-lucide="calendar-check"></i>
            </div>
            <h1>Reserve Our Space</h1>
            <p>Perfect for study sessions or group gatherings</p>
        </div>
    </section>

    <section class="content-section">
        <div class="container">
            <div class="booking-layout">
                <div class="form-card">
                    <h2>
                        <i data-lucide="edit" class="card-title-icon"></i>
                        Reservation Details
                    </h2>
                    <form id="bookingForm" method="POST" action="reservation_submit.php">
                        <div class="form-group">
                            <label>
                                <i data-lucide="calendar"></i>
                                Reservation Date *
                            </label>
                            <input type="date" name="date" id="date" required min="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i data-lucide="clock"></i>
                                    Start Time *
                                </label>
                                <input type="time" name="start_time" id="start_time" required>
                                <small>Between 1:00 PM - 1:00 AM</small>
                            </div>
                            <div class="form-group">
                                <label>
                                    <i data-lucide="timer"></i>
                                    Hours *
                                </label>
                                <div class="number-input-wrapper">
                                    <button type="button" class="num-btn" id="decreaseHours">
                                        <i data-lucide="minus"></i>
                                    </button>
                                    <input type="number" name="hours" id="hours" required min="1" value="2" class="animated-number">
                                    <button type="button" class="num-btn" id="increaseHours">
                                        <i data-lucide="plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="target"></i>
                                Purpose *
                            </label>
                            <select name="purpose" id="purpose" required>
                                <option value="Study">Study</option>
                                <option value="Event">Event/Gathering</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="users"></i>
                                Number of People *
                            </label>
                            <div class="number-input-wrapper">
                                <button type="button" class="num-btn" id="decreasePeople">
                                    <i data-lucide="minus"></i>
                                </button>
                                <input type="number" name="num_people" id="num_people" required min="1" max="20" value="1" class="animated-number">
                                <button type="button" class="num-btn" id="increasePeople">
                                    <i data-lucide="plus"></i>
                                </button>
                            </div>
                            <small>Max capacity: 20 persons</small>
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="monitor"></i>
                                Equipment (₱150/hr each)
                            </label>
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="equipment[]" value="Projector">
                                    <span class="checkbox-custom"></span>
                                    <i data-lucide="projector"></i>
                                    Projector
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="equipment[]" value="Speaker & Mic">
                                    <span class="checkbox-custom"></span>
                                    <i data-lucide="mic"></i>
                                    Speaker & Mic
                                </label>
                            </div>
                        </div>

                        <div class="form-group" id="student_id_group">
                            <label>
                                <i data-lucide="credit-card"></i>
                                Student ID *
                            </label>
                            <input type="text" name="student_id" id="student_id" placeholder="e.g., 2021-12345" pattern="[A-Za-z0-9\-]+">
                            <small>Required for study reservations</small>
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="mail"></i>
                                Contact Email *
                            </label>
                            <input type="email" name="contact_email" required placeholder="your.email@example.com">
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="phone"></i>
                                Contact Phone *
                            </label>
                            <input type="tel" name="contact_phone" required placeholder="+63 912 345 6789" pattern="[0-9\+\-\s\(\)]+">
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="file-text"></i>
                                Notes / Organization Name
                            </label>
                            <textarea name="notes" rows="3" placeholder="Any special requests..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <i data-lucide="check-circle" class="btn-icon"></i>
                            <span>Submit Reservation</span>
                        </button>
                    </form>
                </div>

                <div class="calculator-card">
                    <h2>
                        <i data-lucide="calculator" class="card-title-icon"></i>
                        Cost Estimate
                    </h2>
                    <div class="cost-breakdown">
                        <div class="cost-row">
                            <span>Base Rate:</span>
                            <span id="baseRate" class="cost-value">₱0.00</span>
                        </div>
                        <div class="cost-row">
                            <span>Equipment:</span>
                            <span id="equipmentFees" class="cost-value">₱0.00</span>
                        </div>
                        <div class="cost-row" id="minFeeRow" style="display:none">
                            <span>Min Fee Applied:</span>
                            <span id="minFee" class="cost-value">₱0.00</span>
                        </div>
                        <hr>
                        <div class="cost-total">
                            <span>Total:</span>
                            <span id="totalCost" class="cost-value-total">₱0.00</span>
                        </div>
                    </div>
                    <p class="note">
                        <i data-lucide="info"></i>
                        Final cost confirmed upon admin approval
                    </p>
                    
                    <div class="info-box">
                        <h3>
                            <i data-lucide="tag"></i>
                            Pricing
                        </h3>
                        <ul>
                            <li>
                                <i data-lucide="check"></i>
                                Study: ₱<?= $base_rate ?>/hr (min ₱<?= $min_fee ?>)
                            </li>
                            <li>
                                <i data-lucide="check"></i>
                                Event: ₱<?= $event_rate ?>/hr
                            </li>
                            <li>
                                <i data-lucide="check"></i>
                                Equipment: ₱<?= $equipment_fee ?>/hr each
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Malvar Bat Cave Cafe</p>
        </div>
    </footer>

    <script>
        const RATES = {
            base: <?= $base_rate ?>,
            minimum: <?= $min_fee ?>,
            equipment: <?= $equipment_fee ?>,
            event: <?= $event_rate ?>
        };
    </script>
    <script src="assets/js/booking.js"></script>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>








config.php
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'batcafe_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

date_default_timezone_set('Asia/Manila');

try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET,
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

function getSetting($pdo, $key, $default = null) {
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    return $result ? $result['value'] : $default;
}

function showMessage($title, $message, $type = 'success', $backUrl = 'index.php') {
    header("Location: message.php?title=" . urlencode($title) . 
           "&message=" . urlencode($message) . 
           "&type=" . urlencode($type) . 
           "&back=" . urlencode($backUrl));
    exit;
}
?>







index.php

<?php
require_once 'config.php';
$stmt = $pdo->query("SELECT * FROM menu_items ORDER BY id LIMIT 3");
$featured = $stmt->fetchAll();
$stmt = $pdo->query("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date LIMIT 3");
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
    <script src="https://unpkg.com/lucide@latest"></script>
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
                            <p><a href="tel:+639123456789">+63 912 345 6789</a></p>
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






menu.php
<?php
require_once 'config.php';
$stmt = $pdo->query("SELECT * FROM menu_items ORDER BY category, name");
$items = $stmt->fetchAll();
$grouped = [];
foreach ($items as $item) {
    $grouped[$item['category']][] = $item;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Bat Cave Cafe</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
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
                    <a href="index.php" class="nav-btn">
                        <i data-lucide="home" class="nav-icon"></i>
                        <span>Home</span>
                    </a>
                </li>
                <li>
                    <a href="menu.php" class="nav-btn active">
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

    <section class="page-header">
        <div class="container">
            <div class="page-header-icon">
                <i data-lucide="utensils"></i>
            </div>
            <h1>Our Menu</h1>
            <p>Fuel your study sessions with quality coffee and snacks</p>
        </div>
    </section>

    <section class="content-section">
        <div class="container">
            <?php foreach ($grouped as $category => $items): ?>
            <div class="menu-category">
                <h2>
                    <i data-lucide="chef-hat" class="category-icon"></i>
                    <?= htmlspecialchars($category) ?>
                </h2>
                <div class="menu-grid">
                    <?php foreach ($items as $item): ?>
                    <div class="menu-item-card">
                        <div class="menu-item-icon">
                            <i data-lucide="circle"></i>
                        </div>
                        <div class="menu-item-content">
                            <h3><?= htmlspecialchars($item['name']) ?></h3>
                            <p class="menu-price">₱<?= number_format($item['price_php'], 2) ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Malvar Bat Cave Cafe</p>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>






message.php
<?php
// ═══════════════════════════════════════════════════════════════════
// BAT CAVE CAFE - MESSAGE PAGE (COMPLETE)
// Displays success, error, warning, or info messages
// ═══════════════════════════════════════════════════════════════════

$title = isset($_GET['title']) ? htmlspecialchars($_GET['title']) : 'Message';
$message = isset($_GET['message']) ? $_GET['message'] : 'No message provided.';
$type = isset($_GET['type']) ? htmlspecialchars($_GET['type']) : 'info';
$backUrl = isset($_GET['back']) ? htmlspecialchars($_GET['back']) : 'index.php';

// Determine icon and class based on message type
$iconName = 'info';
$class = 'info';

if ($type === 'success') {
    $iconName = 'check-circle';
    $class = 'success';
} elseif ($type === 'error') {
    $iconName = 'x-circle';
    $class = 'error';
} elseif ($type === 'warning') {
    $iconName = 'alert-triangle';
    $class = 'warning';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - Bat Cave Cafe</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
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
                    <a href="index.php" class="nav-btn">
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

    <section class="message-section">
        <div class="container">
            <div class="message-box message-<?= $class ?> animate-in">
                <div class="message-icon-large">
                    <i data-lucide="<?= $iconName ?>"></i>
                </div>
                <h1><?= $title ?></h1>
                <div class="message-content"><?= $message ?></div>
                <div class="message-actions">
                    <a href="<?= $backUrl ?>" class="btn btn-primary">
                        <i data-lucide="arrow-left" class="btn-icon"></i>
                        <span>Go Back</span>
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i data-lucide="home" class="btn-icon"></i>
                        <span>Home</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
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






reservation_submit.php
<?php
// ═══════════════════════════════════════════════════════════════════
// BAT CAVE CAFE - RESERVATION SUBMISSION HANDLER (FIXED)
// ═══════════════════════════════════════════════════════════════════

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

require_once 'config.php';

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    showMessage('Error', 'Invalid request method. Please use the booking form.', 'error', 'booking.php');
}

// Get rate settings from database
$base_rate = (float)getSetting($pdo, 'base_hourly_rate', 50);
$min_fee = (float)getSetting($pdo, 'minimum_fee', 75);
$equipment_fee = (float)getSetting($pdo, 'equipment_hourly_fee', 150);
$event_rate = (float)getSetting($pdo, 'event_hourly_rate', 1000);

// Sanitize and validate POST data
$date = trim($_POST['date'] ?? '');
$start_time = trim($_POST['start_time'] ?? '');
$hours = isset($_POST['hours']) ? (int)$_POST['hours'] : 0;
$purpose = trim($_POST['purpose'] ?? '');
$num_people = isset($_POST['num_people']) ? (int)$_POST['num_people'] : 0;
$student_id = isset($_POST['student_id']) ? trim($_POST['student_id']) : '';
$contact_email = trim($_POST['contact_email'] ?? '');
$contact_phone = trim($_POST['contact_phone'] ?? '');
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
$equipment = isset($_POST['equipment']) ? $_POST['equipment'] : [];

// ═══════════════════════════════════════════════════════════════════
// VALIDATION
// ═══════════════════════════════════════════════════════════════════

// Validate date
if (empty($date)) {
    showMessage('Invalid Date', 'Please select a reservation date.', 'error', 'booking.php');
}

if (strtotime($date) < strtotime(date('Y-m-d'))) {
    showMessage('Invalid Date', 'Reservation date cannot be in the past.', 'error', 'booking.php');
}

// Validate time - FIXED LOGIC
// Valid hours: 13-23 (1 PM - 11 PM) OR 0-1 (midnight - 1 AM)
if (empty($start_time)) {
    showMessage('Invalid Time', 'Please select a start time.', 'error', 'booking.php');
}

$time_parts = explode(':', $start_time);
$hour = (int)$time_parts[0];
$minute = isset($time_parts[1]) ? (int)$time_parts[1] : 0;

// FIXED: Correct time validation for 1:00 PM - 1:00 AM
if (!(($hour >= 13 && $hour <= 23) || ($hour >= 0 && $hour <= 1))) {
    showMessage(
        'Invalid Time', 
        'Start time must be between 1:00 PM and 1:00 AM.<br><br>Valid hours:<br>• 1:00 PM (13:00) - 11:59 PM (23:59)<br>• 12:00 AM (00:00) - 1:00 AM (01:00)', 
        'error', 
        'booking.php'
    );
}

// Validate hours
if ($hours < 1) {
    showMessage('Invalid Duration', 'Number of hours must be at least 1.', 'error', 'booking.php');
}

if ($hours > 12) {
    showMessage('Invalid Duration', 'Maximum booking duration is 12 hours.', 'error', 'booking.php');
}

// Validate purpose
if (empty($purpose) || !in_array($purpose, ['Study', 'Event', 'Gathering'])) {
    showMessage('Invalid Purpose', 'Please select a valid reservation purpose.', 'error', 'booking.php');
}

// Validate number of people
if ($num_people < 1 || $num_people > 20) {
    showMessage('Invalid Capacity', 'Number of people must be between 1 and 20.', 'error', 'booking.php');
}

// Validate student ID for study reservations
if ($purpose === 'Study' && empty($student_id)) {
    showMessage('Missing Student ID', 'Student ID is required for study reservations.', 'error', 'booking.php');
}

// Validate email
if (empty($contact_email) || !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
    showMessage('Invalid Email', 'Please provide a valid email address.', 'error', 'booking.php');
}

// Validate phone
if (empty($contact_phone)) {
    showMessage('Invalid Phone', 'Please provide a contact phone number.', 'error', 'booking.php');
}

// Validate equipment if provided
if (!empty($equipment) && !is_array($equipment)) {
    showMessage('Invalid Equipment', 'Invalid equipment selection.', 'error', 'booking.php');
}

// ═══════════════════════════════════════════════════════════════════
// CALCULATE COST
// ═══════════════════════════════════════════════════════════════════

$estimated_cost = 0;
$equipment_count = count($equipment);

if ($purpose === 'Event' || $purpose === 'Gathering') {
    // Event rate
    $estimated_cost = $hours * $event_rate;
    $estimated_cost += ($equipment_count * $equipment_fee * $hours);
} else {
    // Study rate
    $estimated_cost = $hours * $base_rate;
    
    // Apply minimum fee for short study sessions
    if ($hours < 2 && $estimated_cost < $min_fee) {
        $estimated_cost = $min_fee;
    }
    
    // Add equipment fees
    $estimated_cost += ($equipment_count * $equipment_fee * $hours);
}

$estimated_cost = round($estimated_cost, 2);

// ═══════════════════════════════════════════════════════════════════
// CHECK FOR CONFLICTS
// ═══════════════════════════════════════════════════════════════════

try {
    $pdo->beginTransaction();
    
    // Calculate end time
    $start_datetime = new DateTime("$date $start_time");
    $end_datetime = clone $start_datetime;
    $end_datetime->modify("+$hours hours");
    
    // Get existing reservations for the same date
    $stmt = $pdo->prepare("
        SELECT * FROM reservations 
        WHERE date = ? 
        AND status IN ('PENDING', 'APPROVED')
    ");
    $stmt->execute([$date]);
    $existing = $stmt->fetchAll();
    
    // Check for conflicts
    foreach ($existing as $res) {
        $res_start = new DateTime("{$res['date']} {$res['start_time']}");
        $res_end = clone $res_start;
        $res_end->modify("+{$res['hours']} hours");
        
        // Check if there's a time overlap
        $overlap = ($start_datetime < $res_end && $end_datetime > $res_start);
        
        if ($overlap) {
            // Event conflict check
            if ($res['purpose'] === 'Event' || $res['purpose'] === 'Gathering') {
                $pdo->rollBack();
                showMessage(
                    'Booking Conflict', 
                    "An event is scheduled during this time (Ref: {$res['ref_number']}).<br><br>Please choose a different time slot.", 
                    'error', 
                    'booking.php'
                );
            }
            
            if ($purpose === 'Event' || $purpose === 'Gathering') {
                $pdo->rollBack();
                showMessage(
                    'Booking Conflict', 
                    "Cannot book event - existing reservations during this time.<br><br>Please choose a different time slot.", 
                    'error', 
                    'booking.php'
                );
            }
            
            // Capacity check for overlapping study sessions
            $total_people = $num_people + $res['num_people'];
            if ($total_people > 20) {
                $pdo->rollBack();
                showMessage(
                    'Capacity Exceeded', 
                    "Room capacity would be exceeded.<br><br>Current booking: {$res['num_people']} persons<br>Your group: $num_people persons<br>Total: $total_people persons<br>Maximum: 20 persons<br><br>Please choose a different time.", 
                    'error', 
                    'booking.php'
                );
            }
        }
    }
    
    // ═══════════════════════════════════════════════════════════════════
    // INSERT RESERVATION
    // ═══════════════════════════════════════════════════════════════════
    
    // Generate unique reference number
    $ref_number = 'RES-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
    
    // Insert reservation
    $stmt = $pdo->prepare("
        INSERT INTO reservations 
        (ref_number, date, start_time, hours, purpose, num_people, student_id, 
         contact_email, contact_phone, notes, estimated_cost, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING', NOW())
    ");
    
    $stmt->execute([
        $ref_number, 
        $date, 
        $start_time, 
        $hours, 
        $purpose, 
        $num_people,
        $student_id, 
        $contact_email, 
        $contact_phone, 
        $notes, 
        $estimated_cost
    ]);
    
    $reservation_id = $pdo->lastInsertId();
    
    // Insert equipment if selected
    if (!empty($equipment)) {
        $stmt = $pdo->prepare("
            INSERT INTO reservation_equipment 
            (reservation_id, equipment_name, hourly_fee) 
            VALUES (?, ?, ?)
        ");
        
        foreach ($equipment as $eq) {
            $stmt->execute([$reservation_id, $eq, $equipment_fee]);
        }
    }
    
    // Commit transaction
    $pdo->commit();
    
    // Success message with details
    $success_message = "
        Your reservation request has been submitted successfully!<br><br>
        <strong>Reference Number: $ref_number</strong><br><br>
        <strong>Details:</strong><br>
        • Date: " . date('F j, Y', strtotime($date)) . "<br>
        • Time: " . date('g:i A', strtotime($start_time)) . "<br>
        • Duration: $hours hour(s)<br>
        • Purpose: $purpose<br>
        • Number of People: $num_people<br>
        • Estimated Cost: ₱" . number_format($estimated_cost, 2) . "<br><br>
        <strong>Status: PENDING</strong> (awaiting admin approval)<br><br>
        We'll contact you via email or phone once your reservation is reviewed.
    ";
    
    showMessage('Reservation Submitted!', $success_message, 'success', 'index.php');
    
} catch (PDOException $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log the error
    error_log("Reservation submission error: " . $e->getMessage());
    
    // Show user-friendly error
    showMessage(
        'System Error', 
        'An error occurred while processing your reservation. Please try again or contact support if the problem persists.<br><br>Error: ' . htmlspecialchars($e->getMessage()), 
        'error', 
        'booking.php'
    );
} catch (Exception $e) {
    // Rollback on any other error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log the error
    error_log("Unexpected error: " . $e->getMessage());
    
    // Show user-friendly error
    showMessage(
        'Unexpected Error', 
        'An unexpected error occurred. Please try again.<br><br>Error: ' . htmlspecialchars($e->getMessage()), 
        'error', 
        'booking.php'
    );
}


admin/events.php
<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// Fetch all events ordered by date
$stmt = $pdo->query("SELECT * FROM events ORDER BY event_date DESC");
$events = $stmt->fetchAll();

$success = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <div class="logo-icon">
                    <i data-lucide="shield" class="icon-brand"></i>
                </div>
                <div class="logo-text">
                    <span class="logo-title">Admin Panel</span>
                    <span class="logo-subtitle">Bat Cave Cafe</span>
                </div>
            </div>
            <ul class="nav-menu">
                <li>
                    <a href="dashboard.php" class="nav-btn">
                        <i data-lucide="layout-dashboard" class="nav-icon"></i>
                        <span>Reservations</span>
                    </a>
                </li>
                <li>
                    <a href="events.php" class="nav-btn active">
                        <i data-lucide="calendar-days" class="nav-icon"></i>
                        <span>Events</span>
                    </a>
                </li>
                <li>
                    <a href="menu.php" class="nav-btn">
                        <i data-lucide="utensils" class="nav-icon"></i>
                        <span>Menu</span>
                    </a>
                </li>
                <li>
                    <a href="../index.php" target="_blank" class="nav-btn">
                        <i data-lucide="external-link" class="nav-icon"></i>
                        <span>View Site</span>
                    </a>
                </li>
                <li>
                    <a href="logout.php" class="nav-btn nav-btn-danger">
                        <i data-lucide="log-out" class="nav-icon"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <section class="admin-section">
        <div class="container">
            <div class="admin-header">
                <div>
                    <h1>
                        <i data-lucide="calendar-days"></i>
                        Manage Events
                    </h1>
                    <p class="admin-subtitle">Add and manage upcoming events</p>
                </div>
            </div>

            <?php if ($success): ?>
            <div class="alert alert-success animate-slide-down">
                <i data-lucide="check-circle"></i>
                <?= $success ?>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-error animate-slide-down">
                <i data-lucide="alert-circle"></i>
                <?= $error ?>
            </div>
            <?php endif; ?>

            <!-- Add New Event Form -->
            <div class="form-card" style="margin-bottom: 2rem;">
                <h2>
                    <i data-lucide="plus-circle" class="card-title-icon"></i>
                    Add New Event
                </h2>
                <form method="POST" action="events_action.php">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label>
                            <i data-lucide="type"></i>
                            Event Title *
                        </label>
                        <input type="text" name="title" required maxlength="200" placeholder="e.g., Study Night Marathon">
                    </div>

                    <div class="form-group">
                        <label>
                            <i data-lucide="align-left"></i>
                            Description *
                        </label>
                        <textarea name="description" required rows="3" placeholder="Brief description of the event..."></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            <i data-lucide="calendar"></i>
                            Event Date *
                        </label>
                        <input type="date" name="event_date" required min="<?= date('Y-m-d') ?>">
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="plus-circle" class="btn-icon"></i>
                        <span>Add Event</span>
                    </button>
                </form>
            </div>

            <!-- Events List -->
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Event Date</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($events)): ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                <i data-lucide="inbox"></i>
                                <p>No events found</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($events as $event): ?>
                        <tr class="table-row-animated">
                            <td data-label="Title"><strong><?= htmlspecialchars($event['title']) ?></strong></td>
                            <td data-label="Description"><?= htmlspecialchars($event['description']) ?></td>
                            <td data-label="Event Date"><?= date('M d, Y', strtotime($event['event_date'])) ?></td>
                            <td data-label="Created"><?= date('M d, Y', strtotime($event['created_at'])) ?></td>
                            
                            <!-- Desktop Actions -->
                            <td class="actions desktop-actions" data-label="Actions">
                                <a href="events_action.php?action=delete&id=<?= $event['id'] ?>" 
                                   class="btn-action btn-delete" 
                                   onclick="return confirm('Delete this event permanently?')">
                                    <i data-lucide="trash-2"></i>
                                    Delete
                                </a>
                            </td>
                        </tr>
                        
                        <!-- Mobile Actions Row -->
                        <tr class="mobile-actions-row">
                            <td class="actions mobile-actions" colspan="5">
                                <a href="events_action.php?action=delete&id=<?= $event['id'] ?>" 
                                   class="btn-action btn-delete" 
                                   onclick="return confirm('Delete this event permanently?')">
                                    <i data-lucide="trash-2"></i>
                                    Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>


admin/events_action.php
<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $event_date = trim($_POST['event_date'] ?? '');
        
        // Validation
        if (empty($title) || empty($description) || empty($event_date)) {
            header('Location: events.php?error=' . urlencode('All fields are required'));
            exit;
        }
        
        if (strlen($title) > 200) {
            header('Location: events.php?error=' . urlencode('Title is too long (max 200 characters)'));
            exit;
        }
        
        // Validate date
        if (strtotime($event_date) < strtotime(date('Y-m-d'))) {
            header('Location: events.php?error=' . urlencode('Event date cannot be in the past'));
            exit;
        }
        
        // Insert event
        $stmt = $pdo->prepare("INSERT INTO events (title, description, event_date, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$title, $description, $event_date]);
        
        header('Location: events.php?success=' . urlencode('Event added successfully!'));
        exit;
        
    } elseif ($action === 'delete') {
        $id = (int)($_GET['id'] ?? 0);
        
        if ($id <= 0) {
            header('Location: events.php?error=' . urlencode('Invalid event ID'));
            exit;
        }
        
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
        $stmt->execute([$id]);
        
        header('Location: events.php?success=' . urlencode('Event deleted successfully'));
        exit;
        
    } else {
        header('Location: events.php?error=' . urlencode('Invalid action'));
        exit;
    }
    
} catch (Exception $e) {
    header('Location: events.php?error=' . urlencode('Error: ' . $e->getMessage()));
    exit;
}



admin/menu.php



<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// Fetch all menu items ordered by category and name
$stmt = $pdo->query("SELECT * FROM menu_items ORDER BY category, name");
$items = $stmt->fetchAll();

$success = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Menu - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <div class="logo-icon">
                    <i data-lucide="shield" class="icon-brand"></i>
                </div>
                <div class="logo-text">
                    <span class="logo-title">Admin Panel</span>
                    <span class="logo-subtitle">Bat Cave Cafe</span>
                </div>
            </div>
            <ul class="nav-menu">
                <li>
                    <a href="dashboard.php" class="nav-btn">
                        <i data-lucide="layout-dashboard" class="nav-icon"></i>
                        <span>Reservations</span>
                    </a>
                </li>
                <li>
                    <a href="events.php" class="nav-btn">
                        <i data-lucide="calendar-days" class="nav-icon"></i>
                        <span>Events</span>
                    </a>
                </li>
                <li>
                    <a href="menu.php" class="nav-btn active">
                        <i data-lucide="utensils" class="nav-icon"></i>
                        <span>Menu</span>
                    </a>
                </li>
                <li>
                    <a href="../index.php" target="_blank" class="nav-btn">
                        <i data-lucide="external-link" class="nav-icon"></i>
                        <span>View Site</span>
                    </a>
                </li>
                <li>
                    <a href="logout.php" class="nav-btn nav-btn-danger">
                        <i data-lucide="log-out" class="nav-icon"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <section class="admin-section">
        <div class="container">
            <div class="admin-header">
                <div>
                    <h1>
                        <i data-lucide="utensils"></i>
                        Manage Menu
                    </h1>
                    <p class="admin-subtitle">Add and manage menu items</p>
                </div>
            </div>

            <?php if ($success): ?>
            <div class="alert alert-success animate-slide-down">
                <i data-lucide="check-circle"></i>
                <?= $success ?>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-error animate-slide-down">
                <i data-lucide="alert-circle"></i>
                <?= $error ?>
            </div>
            <?php endif; ?>

            <!-- Add New Menu Item Form -->
            <div class="form-card" style="margin-bottom: 2rem;">
                <h2>
                    <i data-lucide="plus-circle" class="card-title-icon"></i>
                    Add New Menu Item
                </h2>
                <form method="POST" action="menu_action.php">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>
                                <i data-lucide="type"></i>
                                Item Name *
                            </label>
                            <input type="text" name="name" required maxlength="100" placeholder="e.g., Cappuccino">
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="tag"></i>
                                Category *
                            </label>
                            <select name="category" required>
                                <option value="">Select Category</option>
                                <option value="Coffee">Coffee</option>
                                <option value="Snacks">Snacks</option>
                                <option value="Beverages">Beverages</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>
                            <i data-lucide="dollar-sign"></i>
                            Price (₱) *
                        </label>
                        <input type="number" name="price_php" required min="0" step="0.01" placeholder="0.00">
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="plus-circle" class="btn-icon"></i>
                        <span>Add Menu Item</span>
                    </button>
                </form>
            </div>

            <!-- Menu Items List -->
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Available</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="6" class="empty-state">
                                <i data-lucide="inbox"></i>
                                <p>No menu items found</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($items as $item): ?>
                        <tr class="table-row-animated">
                            <td data-label="Name"><strong><?= htmlspecialchars($item['name']) ?></strong></td>
                            <td data-label="Category"><?= htmlspecialchars($item['category']) ?></td>
                            <td data-label="Price">₱<?= number_format($item['price_php'], 2) ?></td>
                            <td data-label="Available">
                                <?php 
                                // FIXED: Added safety check for 'available' key with default value
                                $available = isset($item['available']) ? $item['available'] : 1;
                                if ($available): 
                                ?>
                                    <span class="badge badge-approved">Available</span>
                                <?php else: ?>
                                    <span class="badge badge-cancelled">Unavailable</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Created"><?= date('M d, Y', strtotime($item['created_at'])) ?></td>
                            
                            <!-- Desktop Actions -->
                            <td class="actions desktop-actions" data-label="Actions">
                                <a href="menu_action.php?action=delete&id=<?= $item['id'] ?>" 
                                   class="btn-action btn-delete" 
                                   onclick="return confirm('Delete this menu item permanently?')">
                                    <i data-lucide="trash-2"></i>
                                    Delete
                                </a>
                            </td>
                        </tr>
                        
                        <!-- Mobile Actions Row -->
                        <tr class="mobile-actions-row">
                            <td class="actions mobile-actions" colspan="6">
                                <a href="menu_action.php?action=delete&id=<?= $item['id'] ?>" 
                                   class="btn-action btn-delete" 
                                   onclick="return confirm('Delete this menu item permanently?')">
                                    <i data-lucide="trash-2"></i>
                                    Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>




admin/menu_action.php
<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price_php = $_POST['price_php'] ?? 0;
        
        // Validation
        if (empty($name) || empty($category) || $price_php <= 0) {
            header('Location: menu.php?error=' . urlencode('All fields are required and price must be greater than 0'));
            exit;
        }
        
        if (strlen($name) > 100) {
            header('Location: menu.php?error=' . urlencode('Item name is too long (max 100 characters)'));
            exit;
        }
        
        if (!in_array($category, ['Coffee', 'Snacks', 'Beverages'])) {
            header('Location: menu.php?error=' . urlencode('Invalid category selected'));
            exit;
        }
        
        // Convert price to decimal
        $price_php = (float)$price_php;
        
        // FIXED: Explicitly set available to TRUE (1) for new menu items
        // This ensures the 'available' field is always populated
        $stmt = $pdo->prepare("INSERT INTO menu_items (name, category, price_php, available, created_at) VALUES (?, ?, ?, 1, NOW())");
        $stmt->execute([$name, $category, $price_php]);
        
        header('Location: menu.php?success=' . urlencode('Menu item added successfully!'));
        exit;
        
    } elseif ($action === 'delete') {
        $id = (int)($_GET['id'] ?? 0);
        
        if ($id <= 0) {
            header('Location: menu.php?error=' . urlencode('Invalid menu item ID'));
            exit;
        }
        
        $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
        $stmt->execute([$id]);
        
        header('Location: menu.php?success=' . urlencode('Menu item deleted successfully'));
        exit;
        
    } else {
        header('Location: menu.php?error=' . urlencode('Invalid action'));
        exit;
    }
    
} catch (Exception $e) {
    header('Location: menu.php?error=' . urlencode('Error: ' . $e->getMessage()));
    exit;
}