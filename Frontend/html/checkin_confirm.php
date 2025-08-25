<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
function getDbConnection() {
    $host = "localhost";
    $username = "root";
    $password = "password";
    $database = "MedCheck";
    
    $conn = new mysqli($host, $username, $password, $database);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

// Get hospital name from the most recent check-in
$conn = getDbConnection();
$stmt = $conn->prepare("SELECT hospital_name FROM checkins WHERE user_id = ? ORDER BY check_in_time DESC LIMIT 1");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$checkIn = $result->fetch_assoc();
$hospitalName = $checkIn['hospital_name'];
$stmt->close();
$conn->close();

// Check if this is the first time loading after check-in
$showNotification = false;
if (!isset($_SESSION['notification_shown'])) {
    $showNotification = true;
    $_SESSION['notification_shown'] = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check-in Confirmed - Medcheck</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"/>
    <link rel="stylesheet" href="../styles/global.css"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Toast Notification Styles */
        .toast-container {
            position: fixed;
            top: 70px;  /* Just below the navbar */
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
<body class="bg-[#d5efff]">
    <!-- Navbar -->
    <div id="navbar">
        <header>
            <div class="logo">
                <h1 class="text-2xl font-bold text-gray-800">Medcheck</h1>
            </div>
            <div class="menu-icon">
                <i class="fas fa-bars text-2xl text-gray-800"></i>
            </div>
        </header>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container">
        <!-- Toast notifications will be dynamically added here -->
    </div>

    <!-- Main Content -->
    <div class="flex flex-col items-center justify-center min-h-screen px-4">
        <div class="text-center max-w-4xl mx-auto -mt-32">
            <!-- Confirmation Header -->
            <h1 class="text-7xl font-bold text-gray-800 mb-12">Confirmed</h1>

            <!-- Confirmation Message Box -->
            <div class="bg-white rounded-xl shadow-md p-12 mb-16">
                <div class="flex items-center justify-center mb-6">
                    <div class="bg-green-500 rounded-full w-16 h-16 flex items-center justify-center">
                        <i class="fas fa-check text-white text-3xl"></i>
                    </div>
                </div>
                <p class="text-2xl text-[#374151] text-center">
                    Please make your way over to <span class="font-bold"><?php echo htmlspecialchars($hospitalName); ?></span>
                </p>
            </div>

            <!-- Navigation Icons -->
            <div class="flex justify-center gap-16">
                <!-- Directions Button -->
                <a href="directions.php" class="flex flex-col items-center group">
                    <div class="w-20 h-20 bg-[#3b82f6] rounded-full flex items-center justify-center shadow-lg transition-all duration-300 group-hover:bg-blue-600 group-hover:transform group-hover:-translate-y-1">
                        <i class="fas fa-directions text-white text-3xl"></i>
                    </div>
                    <span class="mt-3 text-gray-600 font-medium text-xl">Directions</span>
                </a>

                <!-- Contact Button -->
                <a href="contacts.php" class="flex flex-col items-center group">
                    <div class="w-20 h-20 bg-[#10b981] rounded-full flex items-center justify-center shadow-lg transition-all duration-300 group-hover:bg-green-600 group-hover:transform group-hover:-translate-y-1">
                        <i class="fas fa-address-book text-white text-3xl"></i>
                    </div>
                    <span class="mt-3 text-gray-600 font-medium text-xl">Contact</span>
                </a>

                <!-- Home Button -->
                <a href="dashboard.php" class="flex flex-col items-center group">
                    <div class="w-20 h-20 bg-[#f59e42] rounded-full flex items-center justify-center shadow-lg transition-all duration-300 group-hover:bg-orange-500 group-hover:transform group-hover:-translate-y-1">
                        <i class="fas fa-home text-white text-3xl"></i>
                    </div>
                    <span class="mt-3 text-gray-600 font-medium text-xl">Home</span>
                </a>

                <!-- Logout Button -->
                <a href="logout.php" class="flex flex-col items-center group">
                    <div class="w-20 h-20 bg-[#ef4444] rounded-full flex items-center justify-center shadow-lg transition-all duration-300 group-hover:bg-red-600 group-hover:transform group-hover:-translate-y-1">
                        <i class="fas fa-sign-out-alt text-white text-3xl"></i>
                    </div>
                    <span class="mt-3 text-gray-600 font-medium text-xl">Logout</span>
                </a>
            </div>
        </div>
    </div>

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
                case 'cancellation':
                    return 'fa-times-circle';
                default:
                    return 'fa-bell';
            }
        }

        // Show check-in confirmation notification only if it hasn't been shown before
        document.addEventListener('DOMContentLoaded', function() {
            const shouldShowNotification = <?php echo $showNotification ? 'true' : 'false' ?>;
            if (shouldShowNotification) {
                showToastNotification({
                    message: "Your check-in has been confirmed! Please make your way to the hospital.",
                    type: "checkin",
                    created_at: new Date().toISOString()
                });
            }
        });
    </script>
</body>
</html> 