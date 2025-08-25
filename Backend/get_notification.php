<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    echo json_encode(null);
    exit();
}

$host = "localhost";
$username = "root";
$password = "password";
$database = "MedCheck";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    echo json_encode(null);
    exit();
}

$notification_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Only fetch the notification if it belongs to the current user
$sql = "SELECT * FROM notifications WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $notification_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode($row);
} else {
    echo json_encode(null);
}

$conn->close();
?> 