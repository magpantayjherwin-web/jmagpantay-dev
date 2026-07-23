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
    <!-- NEW -->
<script src="../assets/js/lucide/lucide.min.js"></script>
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