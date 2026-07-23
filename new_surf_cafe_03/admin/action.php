<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_GET['action']) || !isset($_GET['id'])) {
    header('Location: dashboard.php?error=' . urlencode('Invalid request'));
    exit;
}

$action = $_GET['action'];
$reservation_id = (int)$_GET['id'];

try {
    if ($action === 'approve') {
        $stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = ?");
        $stmt->execute([$reservation_id]);
        $res = $stmt->fetch();
        
        if (!$res) {
            header('Location: dashboard.php?error=' . urlencode('Reservation not found'));
            exit;
        }
        
        $start_datetime = new DateTime("{$res['date']} {$res['start_time']}");
        $end_datetime = clone $start_datetime;
        $end_datetime->modify("+{$res['hours']} hours");
        
        $stmt = $pdo->prepare("
            SELECT * FROM reservations 
            WHERE date = ? 
            AND id != ?
            AND status = 'APPROVED'
        ");
        $stmt->execute([$res['date'], $reservation_id]);
        $existing = $stmt->fetchAll();
        
        $conflict = false;
        $conflict_msg = '';
        
        foreach ($existing as $ex) {
            $ex_start = new DateTime("{$ex['date']} {$ex['start_time']}");
            $ex_end = clone $ex_start;
            $ex_end->modify("+{$ex['hours']} hours");
            
            $overlap = ($start_datetime < $ex_end && $end_datetime > $ex_start);
            
            if ($overlap) {
                // Event conflict check
                if ($ex['purpose'] === 'Event' || $ex['purpose'] === 'Gathering' || 
                    $res['purpose'] === 'Event' || $res['purpose'] === 'Gathering') {
                    $conflict = true;
                    $conflict_msg = "Cannot approve: Event conflict with reservation #{$ex['ref_number']}";
                    break;
                }
                
                // FIXED: Capacity check for overlapping time slots
                $total = $res['num_people'] + $ex['num_people'];
                if ($total > 20) {
                    $conflict = true;
                    $conflict_msg = "Cannot approve: Would exceed capacity during overlapping time (total $total persons, max 20)";
                    break;
                }
            }
        }
        
        // ADDED: Additional check for daily capacity limit
        // This prevents approving bookings that would exceed 20 people at ANY point during the day
        if (!$conflict) {
            // Calculate the maximum concurrent occupancy if this reservation is approved
            $all_reservations = $existing;
            $all_reservations[] = $res; // Add current reservation to simulate approval
            
            // Get all unique time points (start and end times)
            $time_points = [];
            foreach ($all_reservations as $r) {
                $r_start = new DateTime("{$r['date']} {$r['start_time']}");
                $r_end = clone $r_start;
                $r_end->modify("+{$r['hours']} hours");
                
                $time_points[] = ['time' => $r_start, 'type' => 'start', 'people' => $r['num_people']];
                $time_points[] = ['time' => $r_end, 'type' => 'end', 'people' => $r['num_people']];
            }
            
            // Sort time points chronologically
            usort($time_points, function($a, $b) {
                return $a['time'] <=> $b['time'];
            });
            
            // Calculate concurrent occupancy at each time point
            $current_occupancy = 0;
            $max_occupancy = 0;
            
            foreach ($time_points as $point) {
                if ($point['type'] === 'start') {
                    $current_occupancy += $point['people'];
                } else {
                    $current_occupancy -= $point['people'];
                }
                $max_occupancy = max($max_occupancy, $current_occupancy);
            }
            
            // Check if max occupancy exceeds capacity
            if ($max_occupancy > 20) {
                $conflict = true;
                $conflict_msg = "Cannot approve: Would exceed maximum capacity (peak occupancy: $max_occupancy persons, max: 20)";
            }
        }
        
        if ($conflict) {
            header('Location: dashboard.php?error=' . urlencode($conflict_msg));
            exit;
        }
        
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'APPROVED', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$reservation_id]);
        
        header('Location: dashboard.php?success=' . urlencode('Reservation approved successfully!'));
        exit;
        
    } elseif ($action === 'cancel') {
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'CANCELLED', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$reservation_id]);
        
        header('Location: dashboard.php?success=' . urlencode('Reservation cancelled'));
        exit;
        
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM reservation_equipment WHERE reservation_id = ?");
        $stmt->execute([$reservation_id]);
        
        $stmt = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
        $stmt->execute([$reservation_id]);
        
        header('Location: dashboard.php?success=' . urlencode('Reservation deleted'));
        exit;
        
    } else {
        header('Location: dashboard.php?error=' . urlencode('Invalid action'));
        exit;
    }
    
} catch (Exception $e) {
    header('Location: dashboard.php?error=' . urlencode('Error: ' . $e->getMessage()));
    exit;
}
?>