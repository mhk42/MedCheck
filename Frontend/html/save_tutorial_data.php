<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit();
}

$host = 'localhost';
$db = 'MedCheck';
$user = 'root';
$pass = 'password';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit();
}

try {
    // Start transaction
    $conn->begin_transaction();

    $user_id = $_SESSION['user_id'];

    // Update personal info
    $personal_sql = "UPDATE users SET 
        name = ?,
        date_of_birth = ?,
        address = ?,
        phone_number = ?,
        gender = ?,
        pronouns = ?
        WHERE id = ?";
    
    $stmt = $conn->prepare($personal_sql);
    $stmt->bind_param("ssssssi", 
        $_POST['tutorial_name'],
        $_POST['tutorial_date_of_birth'],
        $_POST['tutorial_address'],
        $_POST['tutorial_phone_number'],
        $_POST['tutorial_gender'],
        $_POST['tutorial_pronouns'],
        $user_id
    );
    $stmt->execute();

    // Update health history
    $health_issues = isset($_POST['tutorial_health_issues']) ? implode(',', $_POST['tutorial_health_issues']) : '';
    $health_sql = "UPDATE users SET 
        allergies = ?,
        medical_history = ?,
        pregnant_nursing = ?,
        wears_glasses = ?,
        health_issues = ?
        WHERE id = ?";
    
    $stmt = $conn->prepare($health_sql);
    $stmt->bind_param("sssssi",
        $_POST['tutorial_allergies'],
        $_POST['tutorial_medical_history'],
        $_POST['tutorial_pregnant_nursing'],
        $_POST['tutorial_wears_glasses'],
        $health_issues,
        $user_id
    );
    $stmt->execute();

    // Update insurance info
    $insurance_sql = "UPDATE users SET 
        primary_insurance_provider = ?,
        primary_insurance_phone = ?,
        primary_policy_number = ?,
        primary_group_number = ?,
        primary_subscriber_name = ?,
        secondary_insurance_provider = ?,
        secondary_insurance_phone = ?,
        secondary_policy_number = ?,
        secondary_group_number = ?,
        secondary_subscriber_name = ?
        WHERE id = ?";
    
    $stmt = $conn->prepare($insurance_sql);
    $stmt->bind_param("ssssssssssi",
        $_POST['tutorial_primary_provider'],
        $_POST['tutorial_primary_phone'],
        $_POST['tutorial_primary_policy'],
        $_POST['tutorial_primary_group'],
        $_POST['tutorial_primary_subscriber'],
        $_POST['tutorial_secondary_provider'],
        $_POST['tutorial_secondary_phone'],
        $_POST['tutorial_secondary_policy'],
        $_POST['tutorial_secondary_group'],
        $_POST['tutorial_secondary_subscriber'],
        $user_id
    );
    $stmt->execute();

    // Update medications
    $med_names = isset($_POST['tutorial_med_names']) ? implode(',', $_POST['tutorial_med_names']) : '';
    $med_doses = isset($_POST['tutorial_med_doses']) ? implode(',', $_POST['tutorial_med_doses']) : '';
    $med_frequencies = isset($_POST['tutorial_med_frequencies']) ? implode(',', $_POST['tutorial_med_frequencies']) : '';

    $med_sql = "UPDATE users SET 
        medication_names = ?,
        medication_doses = ?,
        medication_frequencies = ?
        WHERE id = ?";
    
    $stmt = $conn->prepare($med_sql);
    $stmt->bind_param("sssi",
        $med_names,
        $med_doses,
        $med_frequencies,
        $user_id
    );
    $stmt->execute();

    // Add notification
    $notification_sql = "INSERT INTO notifications (user_id, message, type, read_status) VALUES (?, ?, ?, ?)";
    $notify_stmt = $conn->prepare($notification_sql);
    $message = "Profile setup completed successfully!";
    $type = "profile_setup";
    $read_status = 0;
    $notify_stmt->bind_param("issi", $user_id, $message, $type, $read_status);
    $notify_stmt->execute();

    // Commit transaction
    $conn->commit();

    echo json_encode(['status' => 'success']);

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$conn->close();
?>