<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$email = $_POST['email'] ?? '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Valid email is required']);
    exit;
}

$newsletterFile = '../database/newsletter.xml';

$dom = new DOMDocument();
if (file_exists($newsletterFile)) {
    $dom->load($newsletterFile);
    
    // Check if email already subscribed
    $xpath = new DOMXPath($dom);
    $existing = $xpath->query("//email[address='$email']");
    
    if ($existing->length > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already subscribed']);
        exit;
    }
} else {
    $root = $dom->createElement('newsletter');
    $dom->appendChild($root);
}
$dom->formatOutput = true;

$root = $dom->documentElement;

// Get next email ID
$xpath = new DOMXPath($dom);
$emails = $xpath->query("//email");
$nextId = $emails->length + 1;

$emailNode = $dom->createElement('email');
$emailNode->setAttribute('id', $nextId);

$addressNode = $dom->createElement('address', htmlspecialchars($email));
// Set timezone to Philippine time for accurate timestamp
date_default_timezone_set('Asia/Manila');
$timestampNode = $dom->createElement('timestamp', date('Y-m-d H:i:s'));

$emailNode->appendChild($addressNode);
$emailNode->appendChild($timestampNode);

$root->appendChild($emailNode);
$dom->save($newsletterFile);

echo json_encode(['success' => true, 'message' => 'Successfully subscribed to newsletter!']);
?>
