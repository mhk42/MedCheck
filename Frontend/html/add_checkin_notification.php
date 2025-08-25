<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

// Database connection
function getDbConnection() {
    $host = "localhost";
    $username = "root";
    $password = "password";
    $database = "MedCheck";
    
    $conn = new mysqli($host, $username, $password, $database);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

try {
    $conn = getDbConnection();
    
    // Get the hospital name for the notification message
    $stmt = $conn->prepare("SELECT hospital_name FROM checkins WHERE user_id = ? ORDER BY check_in_time DESC LIMIT 1");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $checkIn = $result->fetch_assoc();
    $hospitalName = $checkIn['hospital_name'];
    $stmt->close();

    // Create the notification
    $message = "Your check-in at " . $hospitalName . " has been confirmed. Please make your way to the hospital.";
    $type = "checkin_confirmation";
    
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $_SESSION['user_id'], $message, $type);
    $success = $stmt->execute();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => $success]);
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?> 