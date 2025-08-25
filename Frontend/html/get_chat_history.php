<?php
session_start();
require_once '../../Backend/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $other_user_id = $_GET['other_user_id'] ?? '';
    
    if (empty($other_user_id)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Other user ID is required']);
        exit();
    }
    
    try {
        $conn = getDbConnection();
        
        // Get messages between the current user and the other user
        $query = "SELECT m.id, m.sender_id, m.receiver_id, m.message, m.created_at, 
                         u.name as sender_name
                  FROM messages m
                  JOIN users u ON m.sender_id = u.id
                  WHERE (m.sender_id = ? AND m.receiver_id = ?)
                     OR (m.sender_id = ? AND m.receiver_id = ?)
                  ORDER BY m.created_at ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iiii", $_SESSION['user_id'], $other_user_id, $other_user_id, $_SESSION['user_id']);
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
                'sender_name' => $row['sender_name'],
                'is_sent' => $row['sender_id'] == $_SESSION['user_id']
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
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?> 