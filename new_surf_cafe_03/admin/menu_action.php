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