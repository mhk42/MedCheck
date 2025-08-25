<?php
// Start the session to store error messages, if needed
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "password";  
$dbname = "MedCheck";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // Hash the password for security
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Check if the email already exists
    $checkEmailQuery = "SELECT * FROM users WHERE email='$email'";
    $result = $conn->query($checkEmailQuery);

    if ($result->num_rows > 0) {
        // Email exists, show error message
        $_SESSION['error'] = "Email already in use.";
        header("Location: ../Frontend/html/register.php");
        exit();
    } else {
        // Insert user into the database
        $sql = "INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$hashedPassword')";

        if ($conn->query($sql) === TRUE) {
            $user_id = $conn->insert_id; // Get the new user's ID
            
            // Store the registration notification
            $notification_sql = "INSERT INTO notifications (user_id, message, type, read_status) 
                                VALUES (?, 'Account successfully created', 'register', 0)";
            $notify_stmt = $conn->prepare($notification_sql);
            $notify_stmt->bind_param("i", $user_id);
            $notify_stmt->execute();
            
            $_SESSION['success'] = "Account created successfully! Please login.";
            header("Location: ../Frontend/html/login.php");
            exit();
        } else {
            // Set error message
            $_SESSION['error'] = "Error: " . $sql . "<br>" . $conn->error;
            header("Location: ../Frontend/html/register.php");
            exit();
        }
    }
}

$conn->close();
?>