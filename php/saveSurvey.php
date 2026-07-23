<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$rating = $_POST['rating'] ?? '';
$feedback = $_POST['feedback'] ?? '';
$userId = $_SESSION['user_id'];

if (empty($rating) || empty($feedback)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

$surveyFile = '../database/survey.xml';

$dom = new DOMDocument();
if (file_exists($surveyFile)) {
    $dom->load($surveyFile);
} else {
    $root = $dom->createElement('survey');
    $dom->appendChild($root);
}
$dom->formatOutput = true;

$root = $dom->documentElement;

// Get next response ID
$xpath = new DOMXPath($dom);
$responses = $xpath->query("//response");
$nextId = $responses->length + 1;

$response = $dom->createElement('response');
$response->setAttribute('id', $nextId);

$userIdNode = $dom->createElement('user_id', $userId);
$ratingNode = $dom->createElement('rating', $rating);
$feedbackNode = $dom->createElement('feedback', htmlspecialchars($feedback));
// Set timezone to Philippine time for accurate timestamp
date_default_timezone_set('Asia/Manila');
$timestampNode = $dom->createElement('timestamp', date('Y-m-d H:i:s'));

$response->appendChild($userIdNode);
$response->appendChild($ratingNode);
$response->appendChild($feedbackNode);
$response->appendChild($timestampNode);

$root->appendChild($response);
$dom->save($surveyFile);

echo json_encode(['success' => true, 'message' => 'Thank you for your feedback!']);
?>
