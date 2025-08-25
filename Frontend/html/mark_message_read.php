<?php
session_start();
require_once '../../Backend/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message_id = $_POST['message_id'] ?? '';
    
    if (empty($message_id)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Message ID is required']);
        exit();
    }
    
    try {
        $conn = getDbConnection();
        
        $stmt = $conn->prepare("UPDATE messages SET is_read = TRUE WHERE id = ? AND receiver_id = ?");
        $stmt->bind_param("ii", $message_id, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
        } else {
            throw new Exception("Error marking message as read");
        }
        
        $stmt->close();
        $conn->close();
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?> 