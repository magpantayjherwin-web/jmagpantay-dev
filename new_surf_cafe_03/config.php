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
