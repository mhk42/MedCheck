<?php
session_start();

if (!isset($_SESSION['user_id'])) {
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
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Get the current user's latest check-in
$stmt = $conn->prepare("SELECT c.id FROM checkins c 
                       WHERE c.user_id = ? 
                       AND c.status = 'waiting'
                       ORDER BY c.check_in_time DESC LIMIT 1");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$checkin = $result->fetch_assoc();
$stmt->close();

if ($checkin) {
    // Check for unread check-in notifications
    $notifyStmt = $conn->prepare("SELECT id, message FROM checkin_notifications 
                                 WHERE checkin_id = ? AND is_read = 0");
    $notifyStmt->bind_param("i", $checkin['id']);
    $notifyStmt->execute();
    $notifyResult = $notifyStmt->get_result();
    $notification = $notifyResult->fetch_assoc();
    $notifyStmt->close();

    if ($notification) {
        echo json_encode([
            'has_notification' => true,
            'message' => $notification['message'],
            'checkin_id' => $checkin['id']
        ]);
    } else {
        echo json_encode(['has_notification' => false]);
    }
} else {
    echo json_encode(['has_notification' => false]);
}

$conn->close();
?> 