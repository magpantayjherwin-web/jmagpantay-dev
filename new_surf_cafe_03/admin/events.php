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