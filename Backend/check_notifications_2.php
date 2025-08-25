<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Database connection function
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
    
    // Get the user's hospital
    $stmt = $conn->prepare("SELECT hospital_name FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $userInfo = $result->fetch_assoc();
    $hospitalName = $userInfo['hospital_name'];
    $stmt->close();

    // Get notifications for the user's hospital
    $query = "SELECT n.*, u.name as patient_name 
              FROM notifications n
              JOIN users u ON n.user_id = u.id
              WHERE n.hospital_name = ?
              AND n.created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
              AND n.is_read = 0
              ORDER BY n.created_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $hospitalName);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = [
            'id' => $row['id'],
            'type' => $row['type'],
            'message' => $row['message'],
            'created_at' => $row['created_at'],
            'patient_name' => $row['patient_name']
        ];
    }
    
    // Mark notifications as read
    if (!empty($notifications)) {
        $notificationIds = array_column($notifications, 'id');
        $placeholders = str_repeat('?,', count($notificationIds) - 1) . '?';
        $types = str_repeat('i', count($notificationIds));
        
        $updateStmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id IN ($placeholders)");
        $updateStmt->bind_param($types, ...$notificationIds);
        $updateStmt->execute();
        $updateStmt->close();
    }
    
    $stmt->close();
    $conn->close();
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'notifications' => $notifications
    ]);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Error checking notifications: ' . $e->getMessage()
    ]);
}
?> 