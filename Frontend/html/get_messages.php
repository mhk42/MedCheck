<?php
session_start();
require_once '../../Backend/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

try {
    $conn = getDbConnection();
    
    // Check if user is a nurse
    $stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $isNurse = $user['is_admin'] == 1;
    $stmt->close();
    
    if ($isNurse) {
        // For nurses, get messages from the selected patient
        $patient_id = $_POST['patient_id'] ?? '';
        if (empty($patient_id)) {
            throw new Exception("Patient ID is required");
        }
        
        $query = "SELECT m.id, m.sender_id, m.receiver_id, m.message, m.created_at, 
                         u.name as sender_name
                  FROM messages m
                  JOIN users u ON m.sender_id = u.id
                  WHERE m.sender_id = ? AND m.receiver_id = ?
                  AND m.is_read = FALSE
                  ORDER BY m.created_at ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ii", $patient_id, $_SESSION['user_id']);
    } else {
        // For patients, get messages from their hospital's nurse
        // Get current user's hospital
        $stmt = $conn->prepare("SELECT hospital_name FROM checkins WHERE user_id = ? ORDER BY check_in_time DESC LIMIT 1");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $currentCheckIn = $result->fetch_assoc();
        $hospitalName = $currentCheckIn['hospital_name'];
        $stmt->close();
        
        // Get the nurse ID for the current patient's hospital
        $stmt = $conn->prepare("SELECT id FROM users WHERE hospital_name = ? AND is_admin = 1 LIMIT 1");
        $stmt->bind_param("s", $hospitalName);
        $stmt->execute();
        $result = $stmt->get_result();
        $nurse = $result->fetch_assoc();
        $nurseId = $nurse['id'] ?? null;
        $stmt->close();
        
        if (!$nurseId) {
            throw new Exception("No nurse found for this hospital");
        }
        
        $query = "SELECT m.id, m.sender_id, m.receiver_id, m.message, m.created_at, 
                         u.name as sender_name
                  FROM messages m
                  JOIN users u ON m.sender_id = u.id
                  WHERE m.sender_id = ? AND m.receiver_id = ?
                  AND m.is_read = FALSE
                  ORDER BY m.created_at ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ii", $nurseId, $_SESSION['user_id']);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = [
            'id' => $row['id'],
            'sender_id' => $row['sender_id'],
            'receiver_id' => $row['receiver_id'],
            'message' => $row['message'],
            'created_at' => $row['created_at'],
            'sender_name' => $row['sender_name']
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'messages' => $messages]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?> 