<?php
session_start();

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['patient_ids']) || !isset($data['additional_time']) || !isset($data['message'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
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

try {
    $conn->begin_transaction();

    foreach ($data['patient_ids'] as $checkin_id) {
        // Get user_id and phone number from checkin_id
        $userStmt = $conn->prepare("SELECT user_id, phone_number FROM checkins JOIN users ON checkins.user_id = users.id WHERE checkins.id = ?");
        $userStmt->bind_param("i", $checkin_id);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $userData = $userResult->fetch_assoc();
        $user_id = $userData['user_id'];
        $phone_number = $userData['phone_number'];
        $userStmt->close();

        // Insert delay notification
        $stmt = $conn->prepare("INSERT INTO delay_notifications (checkin_id, message, additional_wait_time) VALUES (?, ?, ?)");
        $stmt->bind_param("isi", $checkin_id, $data['message'], $data['additional_time']);
        $stmt->execute();

        // Insert notification for the patient
        $patientMessage = "Your wait time has been extended by " . $data['additional_time'] . " minutes. " . $data['message'];
        $notifyStmt = $conn->prepare("INSERT INTO notifications (user_id, message, type, read_status) VALUES (?, ?, 'delay', 0)");
        $notifyStmt->bind_param("is", $user_id, $patientMessage);
        $notifyStmt->execute();

        // Update the estimated wait time in checkins table
        $updateStmt = $conn->prepare("UPDATE checkins SET estimated_wait_time = estimated_wait_time + ? WHERE id = ?");
        $updateStmt->bind_param("ii", $data['additional_time'], $checkin_id);
        $updateStmt->execute();

        // Send SMS to the patient using Textbelt API
        $smsMessage = "Your wait time has been extended by " . $data['additional_time'] . " minutes. " . $data['message'];
        if (!empty($phone_number)) {
            $smsData = [
                'phone' => $phone_number,
                'message' => $smsMessage,
                'key' => '' 
            ];

            $ch = curl_init("https://textbelt.com/text");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($smsData));
            $response = curl_exec($ch);
            curl_close($ch);
        }
    }

    // Insert notification for the nurse
    $nurseMessage = "You have sent delay notifications to " . count($data['patient_ids']) . " patient(s)";
    $nurseNotifyStmt = $conn->prepare("INSERT INTO notifications (user_id, message, type, read_status) VALUES (?, ?, 'delay_sent', 0)");
    $nurseNotifyStmt->bind_param("is", $_SESSION['user_id'], $nurseMessage);
    $nurseNotifyStmt->execute();

    $conn->commit();
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollback();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error processing notifications']);
} finally {
    $conn->close();
}
?>

