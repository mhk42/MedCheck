<?php
session_start();
$host = "localhost";
$username = "root";
$password = "password"; 
$database = "MedCheck";

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']); // User can log in with name or email
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Prepare SQL statement to check for name or email and get is_admin status
    $stmt = $conn->prepare("SELECT id, password, is_admin FROM users WHERE name = ? OR email = ?");
    $stmt->bind_param("ss", $name, $email);
    $stmt->execute();
    $stmt->store_result();
    
    // Check if user exists
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($user_id, $hashed_password, $is_admin);
        $stmt->fetch();
        
        // Verify password
        if (password_verify($password, $hashed_password)) {
            $_SESSION['user_id'] = $user_id; // Store session data
            $_SESSION['is_admin'] = $is_admin; // Store admin status in session
            
            // Store the login notification
            $notification_sql = "INSERT INTO notifications (user_id, message, type, read_status, created_at) 
                                VALUES (?, 'Successfully logged in', 'login', 0, CURRENT_TIMESTAMP)";
            $notify_stmt = $conn->prepare($notification_sql);
            $notify_stmt->bind_param("i", $user_id);
            $notify_stmt->execute();
            
            // Get the ID of the newly created notification
            $notification_id = $notify_stmt->insert_id;
            
            // Store the notification ID in the session to show it immediately after redirect
            $_SESSION['show_notification'] = $notification_id;
            
            $_SESSION['success'] = "Login successful!"; // Success flash message
            
            // Redirect based on admin status
            if ($is_admin == 1) {
                header("Location: ../Frontend/html/nurse_dashboard.php");
            } else {
                header("Location: ../Frontend/html/dashboard.php");
            }
            exit();
        } else {
            // Set flash message for invalid credentials
            $_SESSION['error'] = "Invalid name/email or password.";
            header("Location: ../Frontend/html/login.php"); // Redirect back to login
            exit();
        }
    } else {
        // Set flash message for non-existent user
        $_SESSION['error'] = "No account found with that name/email.";
        header("Location: ../Frontend/html/login.php"); // Redirect back to login
        exit();
    }

    $stmt->close();
}

$conn->close();
?>