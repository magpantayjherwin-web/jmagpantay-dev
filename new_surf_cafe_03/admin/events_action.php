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