<?php
session_start();
require 'db.php';

$checkin_id = $_POST['checkin_id'];
$new_status = $_POST['status'];

$stmt = $conn->prepare("UPDATE checkins SET status = ? WHERE id = ?");
$stmt->bind_param("si", $new_status, $checkin_id);

if ($stmt->execute()) {
    $response = ['success' => true];

    // If status is changed to "in_progress", send SMS notification
    if ($new_status === "in_progress") {
        $query = $conn->prepare("SELECT Users.phone_number, checkins.hospital_name, checkins.body_location 
                                 FROM checkins 
                                 JOIN Users ON checkins.user_id = Users.id 
                                 WHERE checkins.id = ?");
        $query->bind_param("i", $checkin_id);
        $query->execute();
        $result = $query->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $phone = $row['phone_number'];
            $hospital = $row['hospital_name'];  // Use the correct field for hospital name
            $body_location = $row['body_location']; // Optional: use this if necessary in your message

            // Send SMS
            $smsData = [
                'phone' => $phone,
                'message' => "A doctor at $hospital is ready to see you. Please proceed to the check-in desk.",
                'key' => ''  // Replace with actual Textbelt API key
            ];

            $ch = curl_init("https://textbelt.com/text");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($smsData));
            $smsResponse = curl_exec($ch);
            curl_close($ch);

            // Check if SMS was sent successfully
            $response['sms_sent'] = json_decode($smsResponse, true);
        }
    }

    echo json_encode($response);
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating status']);
}

$stmt->close();
$conn->close();
?>

