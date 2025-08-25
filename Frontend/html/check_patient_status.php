<?php
session_start();
require_once '../../Backend/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit();
}

try {
    $conn = getDbConnection();
    
    // Determine if this is a nurse or patient view
    $isNurse = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
    
    // Get hospital name based on user type
    if ($isNurse) {
        // For nurses, get their assigned hospital
        $stmt = $conn->prepare("SELECT hospital_name FROM users WHERE id = ?");
    } else {
        // For patients, get their current check-in hospital
        $stmt = $conn->prepare("SELECT hospital_name FROM checkins WHERE user_id = ? ORDER BY check_in_time DESC LIMIT 1");
    }
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $hospitalInfo = $result->fetch_assoc();
    $hospitalName = $hospitalInfo['hospital_name'];
    $stmt->close();
    
    // Get waiting room patients
    $query = "SELECT c.id, c.check_in_time, c.priority_level, c.status, 
              c.estimated_wait_time, u.name, u.id as user_id
              FROM checkins c
              JOIN users u ON c.user_id = u.id
              WHERE c.hospital_name = ?
              AND c.status = 'waiting'
              AND c.check_in_time >= DATE_SUB(NOW(), INTERVAL 4 HOUR)
              ORDER BY " . ($isNurse ? "c.estimated_wait_time ASC, c.check_in_time ASC" : "c.estimated_wait_time ASC, c.check_in_time ASC");
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $hospitalName);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $patients = [];
    while ($row = $result->fetch_assoc()) {
        // Get initials from patient name
        $nameParts = explode(' ', $row['name']);
        $initials = '';
        if (count($nameParts) >= 2) {
            $initials = strtoupper(substr($nameParts[0], 0, 1) . '.' . substr($nameParts[count($nameParts)-1], 0, 1));
        }
        
        $patients[] = [
            'id' => $row['id'],
            'user_id' => $row['user_id'],
            'name' => $row['name'],
            'initials' => $initials,
            'check_in_time' => $row['check_in_time'],
            'estimated_wait_time' => $row['estimated_wait_time'],
            'priority_level' => $row['priority_level'],
            'status' => $row['status']
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'patients' => $patients,
        'is_nurse' => $isNurse
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?> 