<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$email = $_POST['email'] ?? '';
$code = $_POST['code'] ?? '';

// Load users XML
$usersFile = '../database/users.xml';
if (!file_exists($usersFile)) {
    echo json_encode(['success' => false, 'message' => 'Database not found']);
    exit;
}

$dom = new DOMDocument();
$dom->load($usersFile);
$dom->formatOutput = true;

$xpath = new DOMXPath($dom);
$users = $xpath->query("//user[email='$email']");

if ($users->length === 0) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

$user = $users->item(0);
$storedCode = $user->getElementsByTagName('verification_code')->item(0)->nodeValue;

if ($storedCode === $code) {
    // Update verified status
    $verifiedNode = $user->getElementsByTagName('verified')->item(0);
    $verifiedNode->nodeValue = 'yes';
    
    // Clear verification code
    $codeNode = $user->getElementsByTagName('verification_code')->item(0);
    $codeNode->nodeValue = '';
    
    $dom->save($usersFile);
    
    echo json_encode(['success' => true, 'message' => 'Email verified successfully! You can now login.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid verification code']);
}
?>
