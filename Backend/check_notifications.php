<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['unreadCount' => 0]);
    exit();
}

$host = "localhost";
$username = "root";
$password = "password";
$database = "MedCheck";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    echo json_encode(['unreadCount' => 0]);
    exit();
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT COUNT(*) as unreadCount FROM notifications WHERE user_id = ? AND read_status = 0";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

echo json_encode(['unreadCount' => $row['unreadCount']]);

$stmt->close();
$conn->close();
?> 