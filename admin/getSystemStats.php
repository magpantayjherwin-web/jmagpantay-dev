<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$usersFile = '../database/users.xml';
$doctorsFile = '../database/doctors.xml';
$queueFile = '../database/queue.xml';
$surveyFile = '../database/survey.xml';
$newsletterFile = '../database/newsletter.xml';

$stats = [
    'total_users' => 0,
    'total_doctors' => 0,
    'active_queues' => 0,
    'completed_today' => 0,
    'total_surveys' => 0,
    'newsletter_subscribers' => 0
];

// Count users
if (file_exists($usersFile)) {
    $usersXml = simplexml_load_file($usersFile);
    $stats['total_users'] = count($usersXml->user);
}

// Count doctors
if (file_exists($doctorsFile)) {
    $doctorsXml = simplexml_load_file($doctorsFile);
    $stats['total_doctors'] = count($doctorsXml->doctor);
}

// Count queues
if (file_exists($queueFile)) {
    $queueXml = simplexml_load_file($queueFile);
    $today = date('Y-m-d');
    
    foreach ($queueXml->item as $item) {
        if ((string)$item->status !== 'completed') {
            $stats['active_queues']++;
        } elseif (strpos((string)$item->timestamp, $today) === 0) {
            $stats['completed_today']++;
        }
    }
}

// Count surveys
if (file_exists($surveyFile)) {
    $surveyXml = simplexml_load_file($surveyFile);
    $stats['total_surveys'] = count($surveyXml->response);
}

// Count newsletter subscribers
if (file_exists($newsletterFile)) {
    $newsletterXml = simplexml_load_file($newsletterFile);
    $stats['newsletter_subscribers'] = count($newsletterXml->email);
}

echo json_encode($stats);
?>
