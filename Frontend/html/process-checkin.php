<?php

// Start session to ensure the user is logged in
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Ensure required data is provided
if (!isset($_POST['location'], $_POST['issues'], $_POST['severity'], $_POST['duration'], $_POST['hospital_name'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

$host = "localhost";
$username = "root";
$password = "password";
$database = "MedCheck";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    echo json_encode(['error' => 'Connection failed']);
    exit();
}

try {
    $severityData = json_decode($_POST['severity'], true);
    
    // Get current queue information for the hospital
    $queueQuery = "SELECT 
                    COUNT(*) as queue_count,
                    SUM(CASE WHEN priority_level <= 2 THEN 1 ELSE 0 END) as high_priority_count
                  FROM checkins 
                  WHERE status = 'waiting' 
                  AND hospital_name = ?
                  AND check_in_time >= DATE_SUB(NOW(), INTERVAL 4 HOUR)";
    
    $queueStmt = $conn->prepare($queueQuery);
    $queueStmt->bind_param("s", $_POST['hospital_name']);
    $queueStmt->execute();
    $queueResult = $queueStmt->get_result();
    $queueData = $queueResult->fetch_assoc();
    $queueStmt->close();
    
    $currentQueue = $queueData['queue_count'];
    $highPriorityCount = $queueData['high_priority_count'];
    
    // Get the priority level from the issues
    $priority = $_POST['priority'];
    
    // Calculate wait time based on priority and queue position
    if ($priority <= 2) {
        // High priority cases (levels 1-2) always get 30 minutes
        $estimatedWaitTime = 30;
    } else {
        // For lower priority cases, calculate based on queue position
        // Base time starts at 30 minutes
        $baseTime = 30;
        
        // Add time for each person already in queue
        // Regular priority cases add more time to the wait
        $timePerPerson = 15; // Add 15 minutes per person in queue
        
        // Calculate total additional time based on queue position
        $additionalTime = $currentQueue * $timePerPerson;
        
        // Calculate final wait time
        $estimatedWaitTime = $baseTime + $additionalTime;
        
        // Cap the maximum wait time at 180 minutes (3 hours)
        $estimatedWaitTime = min($estimatedWaitTime, 180);
    }
    
    $stmt = $conn->prepare("INSERT INTO checkins (
        user_id, hospital_name, body_location, issue_type, 
        priority_level, severity_rating, severity_intensity, 
        severity_questions, duration, estimated_wait_time
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $severityQuestionsJson = json_encode($severityData['questions']);
    
    $stmt->bind_param(
        "isssiisssi",
        $_SESSION['user_id'],
        $_POST['hospital_name'],
        $_POST['location'],
        $_POST['issues'],
        $_POST['priority'],
        $severityData['rating'],
        $severityData['intensity'],
        $severityQuestionsJson,
        $_POST['duration'],
        $estimatedWaitTime
    );
    
    if ($stmt->execute()) {
        // Get the check-in ID
        $checkin_id = $conn->insert_id;
        
        // Create notification for the check-in confirmation
        $notificationStmt = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
        $message = "Check-in confirmed at " . $_POST['hospital_name'];
        $type = "checkin";
        
        $notificationStmt->bind_param("iss", $_SESSION['user_id'], $message, $type);
        $notificationStmt->execute();
        $notificationStmt->close();

        // Send SMS confirmation using Textbelt
        $phoneQuery = $conn->prepare("SELECT phone_number FROM users WHERE id = ?");
        $phoneQuery->bind_param("i", $_SESSION['user_id']);
        $phoneQuery->execute();
        $phoneResult = $phoneQuery->get_result();
        $user = $phoneResult->fetch_assoc();
        $phone = $user['phone_number'];

        // Send SMS using Textbelt API
        $smsMessage = "You have successfully checked in at " . $_POST['hospital_name'] . ". We will notify you when a doctor is ready to see you.";
        $smsData = [
            'phone' => $phone,
            'message' => $smsMessage,
            'key' => ''
        ];

        $ch = curl_init("https://textbelt.com/text");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($smsData));
        $response = curl_exec($ch);
        curl_close($ch);

        echo json_encode(['success' => true]);
    } else {
        throw new Exception("Failed to insert check-in data");
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    error_log("Error in process-checkin.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?>

