<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Database connection
$host = "localhost";
$username = "root";
$password = "password";
$database = "MedCheck";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Get the user's current check-in
$stmt = $conn->prepare("SELECT id FROM checkins WHERE user_id = ? AND status = 'waiting' ORDER BY check_in_time DESC LIMIT 1");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$checkin = $result->fetch_assoc();

if (!$checkin) {
    header('Content-Type: application/json');
    echo json_encode(['has_notification' => false]);
    exit();
}

// Check for unread delay notifications
$notificationStmt = $conn->prepare("
    SELECT message, additional_wait_time 
    FROM delay_notifications 
    WHERE checkin_id = ? AND is_read = 0 
    ORDER BY created_at DESC 
    LIMIT 1
");
$notificationStmt->bind_param("i", $checkin['id']);
$notificationStmt->execute();
$notificationResult = $notificationStmt->get_result();
$notification = $notificationResult->fetch_assoc();

if ($notification) {
    // Mark the notification as read
    $updateStmt = $conn->prepare("UPDATE delay_notifications SET is_read = 1 WHERE checkin_id = ? AND is_read = 0");
    $updateStmt->bind_param("i", $checkin['id']);
    $updateStmt->execute();

    // Get the updated estimated wait time
    $waitTimeStmt = $conn->prepare("SELECT estimated_wait_time FROM checkins WHERE id = ?");
    $waitTimeStmt->bind_param("i", $checkin['id']);
    $waitTimeStmt->execute();
    $waitTimeResult = $waitTimeStmt->get_result();
    $waitTimeData = $waitTimeResult->fetch_assoc();

    header('Content-Type: application/json');
    echo json_encode([
        'has_notification' => true,
        'message' => $notification['message'],
        'additional_time' => $notification['additional_wait_time'],
        'estimated_wait_time' => $waitTimeData['estimated_wait_time']
    ]);
} else {
    header('Content-Type: application/json');
    echo json_encode(['has_notification' => false]);
}

$conn->close(); 