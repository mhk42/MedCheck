<?php
session_start();

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_POST['checkin_id']) || !isset($_POST['status'])) {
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

// Get the patient's user_id and name from the checkin record
$getPatientStmt = $conn->prepare("SELECT c.user_id, u.name, u.phone_number FROM checkins c JOIN users u ON c.user_id = u.id WHERE c.id = ?");
$getPatientStmt->bind_param("i", $_POST['checkin_id']);
$getPatientStmt->execute();
$result = $getPatientStmt->get_result();
$checkinData = $result->fetch_assoc();
$patientUserId = $checkinData['user_id'];
$patientName = $checkinData['name'];
$patientPhone = $checkinData['phone_number'];
$getPatientStmt->close();

// Create check-in notification with complete instructions
$message = "Your wait is over! Are you ready to head to the hospital? By selecting the checkmark, you are agreeing to make your way over. By selecting X, you are agreeing to wait longer.";
$notifyStmt = $conn->prepare("INSERT INTO checkin_notifications (checkin_id, message) VALUES (?, ?)");
$notifyStmt->bind_param("is", $_POST['checkin_id'], $message);

if ($notifyStmt->execute()) {
    // Send SMS to patient notifying them to confirm if they are ready
    if (!empty($patientPhone)) {
        $smsMessage = "Your wait is over! Are you ready to head to the hospital? Please confirm in the waitroom.";
        $smsData = [
            'phone' => $patientPhone,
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

    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to create notification']);
}

$notifyStmt->close();
$conn->close();
?>

