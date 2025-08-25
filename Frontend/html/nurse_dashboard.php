<?php
// Start the session
session_start();

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    // Redirect to the login page if there is no session or user is not an admin
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nurse Dashboard</title>
    <link rel="stylesheet" href="../styles/global.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            background-color: #d5efff;
        }
        /* Toast Notification Styles */
        .toast-container {
            position: fixed;
            top: 70px;
            right: 20px;
            z-index: 1000;
        }

        .toast-notification {
            background-color: white;
            border-radius: 8px;
            padding: 12px 20px;
            margin-bottom: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 300px;
            max-width: 400px;
            animation: slideIn 0.3s ease-out, fadeOut 0.3s ease-out 4.7s;
            opacity: 0;
        }

        .toast-notification i {
            font-size: 1.2rem;
            color: #4CAF50;
        }

        .toast-notification .toast-content {
            flex: 1;
        }

        .toast-notification .toast-message {
            margin: 0;
            color: #1f2937;
            font-size: 0.95rem;
        }

        .toast-notification .toast-timestamp {
            font-size: 0.8rem;
            color: #6b7280;
            display: block;
            margin-top: 4px;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes fadeOut {
            from {
                opacity: 1;
            }
            to {
                opacity: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Include the navbar -->
    <div id="navbar"></div>

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container">
        <!-- Toast notifications will be dynamically added here -->
    </div>

    <main>
        <div class="dashboard-container">
            <h1 class="fade-in" style="font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; font-weight: 300; font-size: 64px; margin-bottom: 100px; margin-right: 500px !important;">Welcome to MedCheck!</h1>
            <div class="circle-container" style="display: flex; justify-content: center;">
                <a href="nurse_hospitals.php" style="text-decoration: none;">
                    <div style="display: flex; flex-direction: column; align-items: center;" class="fade-in">
                        <img src="../images/checkmark.png" alt="Patient Check-in" style="width: 315px; height: 315px; border-radius: 50%; transition: transform 0.3s ease, box-shadow 0.3s ease; cursor: pointer;" 
                             onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 10px 20px rgba(0,0,0,0.2)';"
                             onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">
                        <h2 style="font-size: 28px; margin-top: 20px; text-align: center; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; font-weight: 400; color: #1a1a1a;">Patient Check-in</h2>
                    </div>
                </a>
            </div>
        </div>
    </main>
    <script src="navbar.js"></script>
    <script>
        // Function to show a toast notification
        function showToastNotification(notification) {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = 'toast-notification';
            
            const timestamp = new Date(notification.created_at);
            const formattedTime = timestamp.toLocaleString('en-US', {
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });

            toast.innerHTML = `
                <i class="fas ${getNotificationIcon(notification.type)}"></i>
                <div class="toast-content">
                    <p class="toast-message">${notification.message}</p>
                    <span class="toast-timestamp">${formattedTime}</span>
                </div>
            `;

            container.appendChild(toast);

            // Force a reflow to trigger the animation
            toast.offsetHeight;
            toast.style.opacity = '1';

            // Remove the toast after animation completes (5 seconds)
            setTimeout(() => {
                toast.remove();
            }, 5000);
        }

        // Function to get the appropriate icon for the notification type
        function getNotificationIcon(type) {
            switch (type) {
                case 'login':
                    return 'fa-sign-in-alt';
                case 'register':
                    return 'fa-user-plus';
                case 'profile_update':
                    return 'fa-user-edit';
                case 'checkin':
                    return 'fa-hospital';
                default:
                    return 'fa-bell';
            }
        }

        // Check for notifications when the page loads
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