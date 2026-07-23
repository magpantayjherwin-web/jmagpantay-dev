<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

// Validate inputs
if (empty($name) || empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

// Load users XML
$usersFile = '../database/users.xml';
if (!file_exists($usersFile)) {
    echo json_encode(['success' => false, 'message' => 'Database not found']);
    exit;
}

$dom = new DOMDocument();
$dom->load($usersFile);
$dom->formatOutput = true;

// Check if email already exists
$xpath = new DOMXPath($dom);
$existingUser = $xpath->query("//user[email='$email']");

if ($existingUser->length > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    exit;
}

// Generate verification code
$verificationCode = sprintf("%06d", mt_rand(1, 999999));

// Get next user ID
$users = $xpath->query("//user");
$nextId = $users->length + 1;

// Create new user
$root = $dom->documentElement;
$user = $dom->createElement('user');
$user->setAttribute('id', $nextId);

$nameNode = $dom->createElement('name', htmlspecialchars($name));
$emailNode = $dom->createElement('email', htmlspecialchars($email));
$passwordNode = $dom->createElement('password', password_hash($password, PASSWORD_DEFAULT));
$roleNode = $dom->createElement('role', 'patient');
$verifiedNode = $dom->createElement('verified', 'no');
$verificationCodeNode = $dom->createElement('verification_code', $verificationCode);

$user->appendChild($nameNode);
$user->appendChild($emailNode);
$user->appendChild($passwordNode);
$user->appendChild($roleNode);
$user->appendChild($verifiedNode);
$user->appendChild($verificationCodeNode);

$root->appendChild($user);
$dom->save($usersFile);

echo json_encode([
    'success' => true,
    'message' => 'Registration successful! Please verify your email.',
    'verification_code' => $verificationCode
]);
?>
