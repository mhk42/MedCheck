<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    exit();
}

$host = "localhost";
$username = "root";
$password = "password";
$database = "MedCheck";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    exit();
}

$user_id = $_SESSION['user_id'];
$sql = "UPDATE notifications SET read_status = 1 WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$conn->close();
?>