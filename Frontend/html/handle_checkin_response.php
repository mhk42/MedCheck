<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_POST['checkin_id']) || !isset($_POST['response'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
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

// Get patient and nurse information
$stmt = $conn->prepare("SELECT c.user_id, c.hospital_name, u.name as patient_name, u.phone_number FROM checkins c 
                       JOIN users u ON c.user_id = u.id 
                       WHERE c.id = ?");
$stmt->bind_param("i", $_POST['checkin_id']);
$stmt->execute();
$result = $stmt->get_result();
$checkinData = $result->fetch_assoc();
$stmt->close();

// Get nurse ID for the hospital
$nurseStmt = $conn->prepare("SELECT id FROM users WHERE hospital_name = ? AND is_admin = 1 LIMIT 1");
$nurseStmt->bind_param("s", $checkinData['hospital_name']);
$nurseStmt->execute();
$nurseResult = $nurseStmt->get_result();
$nurseData = $nurseResult->fetch_assoc();
$nurseStmt->close();

// If the patient accepts, update their status to "in_progress" and send the confirmation SMS
if ($_POST['response'] === 'accept') {
    // Update status to in_progress
    $updateStmt = $conn->prepare("UPDATE checkins SET status = 'in_progress' WHERE id = ?");
    $updateStmt->bind_param("i", $_POST['checkin_id']);
    
    if (!$updateStmt->execute()) {
        error_log("Failed to update checkin status: " . $updateStmt->error);
        echo json_encode(['success' => false, 'message' => 'Failed to update check-in status']);
        exit();
    }

    // Send confirmation SMS to the patient
    if (!empty($checkinData['phone_number'])) {
        $smsMessage = "You have confirmed your readiness. Please head to the hospital now.";
        $smsData = [
            'phone' => $checkinData['phone_number'],
            'message' => $smsMessage,
            'key' => ''
        ];

        $ch = curl_init("https://textbelt.com/text");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($smsData));
        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            error_log("Textbelt API error: " . curl_error($ch));
            echo json_encode(['success' => false, 'message' => 'Error sending confirmation SMS']);
            curl_close($ch);
            exit();
        }

        curl_close($ch);
    }

    // Create notification for nurse
    if ($nurseData) {
        $nurseMessage = $checkinData['patient_name'] . " has accepted their check-in and is on their way.";
        $nurseNotifyStmt = $conn->prepare("INSERT INTO notifications (user_id, message, type, read_status) VALUES (?, ?, ?, ?)");
        $type = "patient_checkin";
        $readStatus = 0;
        $nurseNotifyStmt->bind_param("issi", $nurseData['id'], $nurseMessage, $type, $readStatus);
        $nurseNotifyStmt->execute();
        $nurseNotifyStmt->close();
    }
} else {
    // If the patient declines, extend wait time by 30 minutes
    $updateStmt = $conn->prepare("UPDATE checkins SET estimated_wait_time = estimated_wait_time + 30 WHERE id = ?");
    $updateStmt->bind_param("i", $_POST['checkin_id']);
    
    if (!$updateStmt->execute()) {
        error_log("Failed to update checkin wait time: " . $updateStmt->error);
        echo json_encode(['success' => false, 'message' => 'Failed to update check-in wait time']);
        exit();
    }

    // Create notification for patient
    $patientMessage = "Since you're not ready, your wait time has been extended by 30 minutes.";
    $patientNotifyStmt = $conn->prepare("INSERT INTO notifications (user_id, message, type, read_status) VALUES (?, ?, ?, ?)");
    $type = "wait_time_extension";
    $readStatus = 0;
    $patientNotifyStmt->bind_param("issi", $checkinData['user_id'], $patientMessage, $type, $readStatus);
    $patientNotifyStmt->execute();
    $patientNotifyStmt->close();
    
    // Create notification for nurse
    if ($nurseData) {
        $nurseMessage = $checkinData['patient_name'] . " is not ready and their wait time has been extended by 30 minutes.";
        $nurseNotifyStmt = $conn->prepare("INSERT INTO notifications (user_id, message, type, read_status) VALUES (?, ?, ?, ?)");
        $nurseNotifyStmt->bind_param("issi", $nurseData['id'], $nurseMessage, $type, $readStatus);
        $nurseNotifyStmt->execute();
        $nurseNotifyStmt->close();
    }
}

// Mark check-in notification as read
$markReadStmt = $conn->prepare("UPDATE checkin_notifications SET is_read = 1 WHERE checkin_id = ?");
$markReadStmt->bind_param("i", $_POST['checkin_id']);
$markReadStmt->execute();
$markReadStmt->close();

if ($_POST['response'] === 'decline') {
    echo json_encode([
        'success' => true,
        'message' => 'Since you\'re not ready, your wait time has been extended by 30 minutes.'
    ]);
} else {
    echo json_encode(['success' => true]);
}

$updateStmt->close();
$conn->close();
?>

