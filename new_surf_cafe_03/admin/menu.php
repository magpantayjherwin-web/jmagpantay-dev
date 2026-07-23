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
    <!-- NEW -->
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