<?php
// ═══════════════════════════════════════════════════════════════════
// BAT CAVE CAFE - RESERVATION SUBMISSION HANDLER (FIXED)
// ═══════════════════════════════════════════════════════════════════

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

require_once 'config.php';

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    showMessage('Error', 'Invalid request method. Please use the booking form.', 'error', 'booking.php');
}

// Get rate settings from database
$base_rate = (float)getSetting($pdo, 'base_hourly_rate', 50);
$min_fee = (float)getSetting($pdo, 'minimum_fee', 75);
$equipment_fee = (float)getSetting($pdo, 'equipment_hourly_fee', 150);
$event_rate = (float)getSetting($pdo, 'event_hourly_rate', 1000);

// Sanitize and validate POST data
$date = trim($_POST['date'] ?? '');
$start_time = trim($_POST['start_time'] ?? '');
$hours = isset($_POST['hours']) ? (int)$_POST['hours'] : 0;
$purpose = trim($_POST['purpose'] ?? '');
$num_people = isset($_POST['num_people']) ? (int)$_POST['num_people'] : 0;
$student_id = isset($_POST['student_id']) ? trim($_POST['student_id']) : '';
$contact_email = trim($_POST['contact_email'] ?? '');
$contact_phone = trim($_POST['contact_phone'] ?? '');
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
$equipment = isset($_POST['equipment']) ? $_POST['equipment'] : [];

// ═══════════════════════════════════════════════════════════════════
// VALIDATION
// ═══════════════════════════════════════════════════════════════════

// Validate date
if (empty($date)) {
    showMessage('Invalid Date', 'Please select a reservation date.', 'error', 'booking.php');
}

if (strtotime($date) < strtotime(date('Y-m-d'))) {
    showMessage('Invalid Date', 'Reservation date cannot be in the past.', 'error', 'booking.php');
}

// Validate time - FIXED LOGIC
// Valid hours: 13-23 (1 PM - 11 PM) OR 0-1 (midnight - 1 AM)
if (empty($start_time)) {
    showMessage('Invalid Time', 'Please select a start time.', 'error', 'booking.php');
}

$time_parts = explode(':', $start_time);
$hour = (int)$time_parts[0];
$minute = isset($time_parts[1]) ? (int)$time_parts[1] : 0;

// FIXED: Correct time validation for 1:00 PM - 1:00 AM
if (!(($hour >= 13 && $hour <= 23) || ($hour >= 0 && $hour <= 1))) {
    showMessage(
        'Invalid Time', 
        'Start time must be between 1:00 PM and 1:00 AM.<br><br>Valid hours:<br>• 1:00 PM (13:00) - 11:59 PM (23:59)<br>• 12:00 AM (00:00) - 1:00 AM (01:00)', 
        'error', 
        'booking.php'
    );
}

// Validate hours
if ($hours < 1) {
    showMessage('Invalid Duration', 'Number of hours must be at least 1.', 'error', 'booking.php');
}

if ($hours > 12) {
    showMessage('Invalid Duration', 'Maximum booking duration is 12 hours.', 'error', 'booking.php');
}

// Validate purpose
if (empty($purpose) || !in_array($purpose, ['Study', 'Event', 'Gathering'])) {
    showMessage('Invalid Purpose', 'Please select a valid reservation purpose.', 'error', 'booking.php');
}

// Validate number of people
if ($num_people < 1 || $num_people > 20) {
    showMessage('Invalid Capacity', 'Number of people must be between 1 and 20.', 'error', 'booking.php');
}

// Validate student ID for study reservations
if ($purpose === 'Study' && empty($student_id)) {
    showMessage('Missing Student ID', 'Student ID is required for study reservations.', 'error', 'booking.php');
}

// Validate email
if (empty($contact_email) || !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
    showMessage('Invalid Email', 'Please provide a valid email address.', 'error', 'booking.php');
}

// Validate phone
if (empty($contact_phone)) {
    showMessage('Invalid Phone', 'Please provide a contact phone number.', 'error', 'booking.php');
}

// Validate equipment if provided
if (!empty($equipment) && !is_array($equipment)) {
    showMessage('Invalid Equipment', 'Invalid equipment selection.', 'error', 'booking.php');
}

// ═══════════════════════════════════════════════════════════════════
// CALCULATE COST
// ═══════════════════════════════════════════════════════════════════

$estimated_cost = 0;
$equipment_count = count($equipment);

if ($purpose === 'Event' || $purpose === 'Gathering') {
    // Event rate
    $estimated_cost = $hours * $event_rate;
    $estimated_cost += ($equipment_count * $equipment_fee * $hours);
} else {
    // Study rate
    $estimated_cost = $hours * $base_rate;
    
    // Apply minimum fee for short study sessions
    if ($hours < 2 && $estimated_cost < $min_fee) {
        $estimated_cost = $min_fee;
    }
    
    // Add equipment fees
    $estimated_cost += ($equipment_count * $equipment_fee * $hours);
}

$estimated_cost = round($estimated_cost, 2);

// ═══════════════════════════════════════════════════════════════════
// CHECK FOR CONFLICTS
// ═══════════════════════════════════════════════════════════════════

try {
    $pdo->beginTransaction();
    
    // Calculate end time
    $start_datetime = new DateTime("$date $start_time");
    $end_datetime = clone $start_datetime;
    $end_datetime->modify("+$hours hours");
    
    // Get existing reservations for the same date
    $stmt = $pdo->prepare("
        SELECT * FROM reservations 
        WHERE date = ? 
        AND status IN ('PENDING', 'APPROVED')
    ");
    $stmt->execute([$date]);
    $existing = $stmt->fetchAll();
    
    // Check for conflicts
    foreach ($existing as $res) {
        $res_start = new DateTime("{$res['date']} {$res['start_time']}");
        $res_end = clone $res_start;
        $res_end->modify("+{$res['hours']} hours");
        
        // Check if there's a time overlap
        $overlap = ($start_datetime < $res_end && $end_datetime > $res_start);
        
        if ($overlap) {
            // Event conflict check
            if ($res['purpose'] === 'Event' || $res['purpose'] === 'Gathering') {
                $pdo->rollBack();
                showMessage(
                    'Booking Conflict', 
                    "An event is scheduled during this time (Ref: {$res['ref_number']}).<br><br>Please choose a different time slot.", 
                    'error', 
                    'booking.php'
                );
            }
            
            if ($purpose === 'Event' || $purpose === 'Gathering') {
                $pdo->rollBack();
                showMessage(
                    'Booking Conflict', 
                    "Cannot book event - existing reservations during this time.<br><br>Please choose a different time slot.", 
                    'error', 
                    'booking.php'
                );
            }
            
            // Capacity check for overlapping study sessions
            $total_people = $num_people + $res['num_people'];
            if ($total_people > 20) {
                $pdo->rollBack();
                showMessage(
                    'Capacity Exceeded', 
                    "Room capacity would be exceeded.<br><br>Current booking: {$res['num_people']} persons<br>Your group: $num_people persons<br>Total: $total_people persons<br>Maximum: 20 persons<br><br>Please choose a different time.", 
                    'error', 
                    'booking.php'
                );
            }
        }
    }
    
    // ═══════════════════════════════════════════════════════════════════
    // INSERT RESERVATION
    // ═══════════════════════════════════════════════════════════════════
    
    // Generate unique reference number
    $ref_number = 'RES-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
    
    // Insert reservation
    $stmt = $pdo->prepare("
        INSERT INTO reservations 
        (ref_number, date, start_time, hours, purpose, num_people, student_id, 
         contact_email, contact_phone, notes, estimated_cost, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING', NOW())
    ");
    
    $stmt->execute([
        $ref_number, 
        $date, 
        $start_time, 
        $hours, 
        $purpose, 
        $num_people,
        $student_id, 
        $contact_email, 
        $contact_phone, 
        $notes, 
        $estimated_cost
    ]);
    
    $reservation_id = $pdo->lastInsertId();
    
    // Insert equipment if selected
    if (!empty($equipment)) {
        $stmt = $pdo->prepare("
            INSERT INTO reservation_equipment 
            (reservation_id, equipment_name, hourly_fee) 
            VALUES (?, ?, ?)
        ");
        
        foreach ($equipment as $eq) {
            $stmt->execute([$reservation_id, $eq, $equipment_fee]);
        }
    }
    
    // Commit transaction
    $pdo->commit();
    
    // Success message with details
    $success_message = "
        Your reservation request has been submitted successfully!<br><br>
        <strong>Reference Number: $ref_number</strong><br><br>
        <strong>Details:</strong><br>
        • Date: " . date('F j, Y', strtotime($date)) . "<br>
        • Time: " . date('g:i A', strtotime($start_time)) . "<br>
        • Duration: $hours hour(s)<br>
        • Purpose: $purpose<br>
        • Number of People: $num_people<br>
        • Estimated Cost: ₱" . number_format($estimated_cost, 2) . "<br><br>
        <strong>Status: PENDING</strong> (awaiting admin approval)<br><br>
        We'll contact you via email or phone once your reservation is reviewed.
    ";
    
    showMessage('Reservation Submitted!', $success_message, 'success', 'index.php');
    
} catch (PDOException $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log the error
    error_log("Reservation submission error: " . $e->getMessage());
    
    // Show user-friendly error
    showMessage(
        'System Error', 
        'An error occurred while processing your reservation. Please try again or contact support if the problem persists.<br><br>Error: ' . htmlspecialchars($e->getMessage()), 
        'error', 
        'booking.php'
    );
} catch (Exception $e) {
    // Rollback on any other error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log the error
    error_log("Unexpected error: " . $e->getMessage());
    
    // Show user-friendly error
    showMessage(
        'Unexpected Error', 
        'An unexpected error occurred. Please try again.<br><br>Error: ' . htmlspecialchars($e->getMessage()), 
        'error', 
        'booking.php'
    );
}
