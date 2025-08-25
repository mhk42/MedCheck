<?php
// Start the session
session_start();

// Check if the user is logged in by verifying the session
if (!isset($_SESSION['user_id'])) {
    // Redirect to the login page if there is no session
    header("Location: login.php");
    exit();
}

// Database connection to check user's profile completion
$host = "localhost";
$username = "root";
$password = "password";
$database = "MedCheck";

$conn = new mysqli($host, $username, $password, $database);

// Check if user's date of birth is set
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT date_of_birth FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$isNewUser = empty($user['date_of_birth']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="../styles/global.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            background-color: #d5efff;
        }
        /* Welcome Modal Styles */
        .welcome-modal {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            width: 90%;
            max-width: 500px;
            text-align: center;
            animation: modalSlideIn 0.5s ease-out;
        }

        .welcome-modal h2 {
            color: #333;
            font-size: 24px;
            margin-bottom: 15px;
            transform: translateX(90px)
        }

        .welcome-modal p {
            color: #666;
            font-size: 16px;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        .go-to-profile-btn {
            background: #49bde4;
            color: white;
            padding: 12px 25px;
            border-radius: 25px;
            border: none;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .go-to-profile-btn:hover {
            background: #3aa8cc;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(73, 189, 228, 0.3);
        }

        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 999;
        }

        @keyframes modalSlideIn {
            from {
                transform: translate(-50%, -60%);
                opacity: 0;
            }
            to {
                transform: translate(-50%, -50%);
                opacity: 1;
            }
        }

        .welcome-icon {
            font-size: 48px;
            color: #49bde4;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Include the navbar -->
    <div id="navbar"></div>

    <!-- Welcome Modal -->
    <div class="modal-overlay" id="modalOverlay" <?php echo $isNewUser ? 'style="display: block;"' : ''; ?>>
        <div class="welcome-modal" id="welcomeModal" <?php echo $isNewUser ? 'style="display: block;"' : ''; ?>>
            <i class="fas fa-user-plus welcome-icon"></i>
            <h2>Welcome to MedCheck!</h2>
            <p>Please fill out your profile before getting started with your first check-in. This will help us provide you with better medical care.</p>
            <button class="go-to-profile-btn" onclick="window.location.href='profile.php'">
                <i class="fas fa-user-edit"></i>
                Complete Profile
            </button>
        </div>
    </div>

    <main>
        <div class="dashboard-container">
            <h1 class="fade-in" style="font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; font-weight: 300; font-size: 64px; margin-bottom: 100px; margin-right: 500px !important;">Welcome to MedCheck!</h1>
            <div class="circle-container" style="display: flex; justify-content: center; gap: 200px;">
                <a href="hospital.php" style="text-decoration: none;">
                    <div style="display: flex; flex-direction: column; align-items: center;" class="fade-in">
                        <img src="../images/checkmark.png" alt="Check-in" style="width: 315px; height: 315px; border-radius: 50%; transition: transform 0.3s ease, box-shadow 0.3s ease; cursor: pointer;" 
                             onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 10px 20px rgba(0,0,0,0.2)';"
                             onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">
                        <h2 style="font-size: 28px; margin-top: 20px; text-align: center; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; font-weight: 400; color: #1a1a1a;">Begin Check-in</h2>
                    </div>
                </a>
                <a href="profile.php" style="text-decoration: none;">
                    <div style="display: flex; flex-direction: column; align-items: center;" class="fade-in">
                        <img src="../images/profile.png" alt="Profile" style="width: 315px; height: 315px; border-radius: 50%; transition: transform 0.3s ease, box-shadow 0.3s ease; cursor: pointer;"
                             onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 10px 20px rgba(0,0,0,0.2)';"
                             onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">
                        <h2 style="font-size: 28px; margin-top: 20px; text-align: center; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; font-weight: 400; color: #1a1a1a;">Edit Profile</h2>
                    </div>
                </a>
            </div>
        </div>
    </main>
    <script src="navbar.js"></script>
    <script>
    // Add this right after the existing navbar.js script include
    document.addEventListener('DOMContentLoaded', function() {
        // Check if there's a notification to show
        <?php if (isset($_SESSION['show_notification'])): ?>
            fetch('../../Backend/get_notification.php?id=<?php echo $_SESSION['show_notification']; ?>')
                .then(response => response.json())
                .then(notification => {
                    if (notification) {
                        showToastNotification(notification);
                    }
                });
            <?php 
            // Clear the notification flag
            unset($_SESSION['show_notification']);
            ?>
        <?php endif; ?>
    });
    </script>
</body>
</html>