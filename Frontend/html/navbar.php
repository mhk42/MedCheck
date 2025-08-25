<?php
session_start();
$userLoggedIn = isset($_SESSION['user_id']); // Check if session exists
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1; // Check if user is admin

// Add database connection and query for unread notifications
$unreadNotifications = 0;
if ($userLoggedIn) {
    $host = "localhost";
    $username = "root";
    $password = "password";
    $database = "MedCheck";

    $conn = new mysqli($host, $username, $password, $database);
    if (!$conn->connect_error) {
        $userId = $_SESSION['user_id'];
        $query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND read_status = 0";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $unreadNotifications = $row['count'];
        
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedCheck</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        
        #navbar {
            position: relative;
            z-index: 1000;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 20px;
            background-color: #d5efff;
            border-bottom: 1px solid #b3d9ff;
            height: 60px;
        }
        
        .logo {
            display: flex;
            align-items: center;
        }
        
        .logo img {
            height: 40px;
            width: auto;
            margin-right: 8px;
        }
        
        .logo h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a1a1a;
            margin-right: 8px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .notification-icon {
            margin-right: 7px;
            font-size: 1.25rem;
            color: #1a1a1a;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            top: 0;
            left: 0;
            margin: 0;
            padding: 0;
        }

        /* Add notification badge styles */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            width: 8px;
            height: 8px;
            background-color:rgb(0, 153, 255);
            border-radius: 50%;
            display: none;
            transition: all 0.3s ease;
        }

        .notification-badge.active {
            display: block;
            animation: pulse 2s infinite;
        }
        
        .menu-icon {
            font-size: 1.25rem;
            cursor: pointer;
            color: #1a1a1a;
        }
        
        .nav-links {
            position: absolute;
            top: 100%;
            right: 0;
            background-color: #d5efff;
            border: 1px solid #b3d9ff;
            list-style: none;
            width: 160px;
            text-align: left;
            margin: 0;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-height: 0;
            opacity: 0;
            transition: max-height 0.3s ease, opacity 0.3s ease;
            overflow: hidden;
        }
        
        .nav-links.active {
            max-height: 300px;
            opacity: 1;
            padding-bottom: 10px;
            overflow: visible;
        }
        
        .nav-links li {
            margin: 0;
        }
        
        .nav-links a {
            text-decoration: none;
            color: #1a1a1a;
            font-size: 16px;
            display: block;
            padding: 12px 20px;
            transition: background-color 0.3s ease;
        }
        
        .nav-links a:hover {
            background-color: #b3d9ff;
        }
        
        .about-us-link {
            font-size: 16px;
            text-decoration: none;
            color: #1a1a1a;
            padding: 8px 0;
            margin-right: 5px;
        }
        
        .about-us-link:hover {
            color: #49bde4;
        }

        /* Add this CSS inside the existing <style> tag */
        .toast-container {
            position: fixed;
            top: 70px;  /* Just below the navbar */
            right: 20px;
            z-index: 1000;
        }

        .toast-notification {
            background-color: #e6f4fd;
            border-radius: 8px;
            padding: 12px 20px;
            margin-bottom: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 300px;
            max-width: 400px;
            animation: slideIn 0.3s ease-out, fadeOut 0.3s ease-out 4.7s;
            opacity: 0;
            border: 1px solid #aadcf8;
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

        @keyframes pulse {
            0% {
                transform: scale(1);
                opacity: 1;
            }
            50% {
                transform: scale(1.2);
                opacity: 0.8;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .notification-panel {
            background-color: #e6f4fd;
            border: 1px solid #aadcf8;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            position: absolute;
            top: 60px;
            right: 10px;
            min-width: 350px;
            z-index: 1100;
            display: none;
        }
        .notification-panel.active {
            display: block;
        }
        #notifications-list > div {
            border-bottom: 1px solid #d5efff;
            background: transparent;
        }
        #notifications-list > div:last-child {
            border-bottom: none;
        }

        /* Hide any accidental arrow/diamond above the notification panel */
        .notification-panel::before, .notification-panel::after {
            display: none !important;
        }
    </style>
</head>
<body>
    <div id="navbar">
        <header>
            <div class="logo">
                <a href="<?php echo $userLoggedIn ? 'dashboard.php' : 'landing_page.php'; ?>" style="display: flex; align-items: center; text-decoration: none;">
                    <img src="../images/logo.png" alt="MedCheck Logo">
                </a>
            </div>
            <div class="header-right">
                <?php if (!$userLoggedIn): ?>
                    <a href="about_us.html" class="about-us-link">About Us</a>
                <?php else: ?>
                    <div class="notification-icon" id="notification-icon">
                        <i class="far fa-bell"></i>
                        <span class="notification-badge <?php echo $unreadNotifications > 0 ? 'active' : ''; ?>" id="notification-badge"></span>
                    </div>
                <?php endif; ?>
                <div class="notification-panel" id="notification-panel">
                    <div id="notifications-list">
                    
                    </div>
                </div>
                <div class="menu-icon" id="menu-icon">
                    <i class="fas fa-bars"></i>
                </div>
            </div>
            <ul class="nav-links" id="nav-links">
                <li><a href="landing_page.php">home</a></li>
                <?php if ($userLoggedIn): ?>
                    <?php if ($isAdmin): ?>
                        <!-- Admin menu options -->
                        <li><a href="nurse_dashboard.php">dashboard</a></li>
                    <?php else: ?>
                        <!-- Regular user menu options -->
                        <li><a href="dashboard.php">check-in</a></li>
                        <li><a href="profile.php">profile</a></li>
                    <?php endif; ?>
                    <li><a href="contact_us.php">contact</a></li>
                    <li><a href="about_us.html">about us</a></li>
                    <li><a href="logout.php">logout</a></li>
                <?php endif; ?>
            </ul>
        </header>
    </div>

    <div class="toast-container" id="toast-container">
        <!-- Toast notifications will be dynamically added here -->
    </div>

    <script>
        document.getElementById('menu-icon').addEventListener('click', function() {
            document.getElementById('nav-links').classList.toggle('active');
        });

        // Function to check for unread notifications
        function checkUnreadNotifications() {
            fetch('../Backend/check_notifications.php', {
                method: 'GET',
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                const badge = document.querySelector('.notification-badge');
                if (data.unreadCount > 0) {
                    badge.classList.add('active');
                } else {
                    badge.classList.remove('active');
                }
            });
        }

        // Check for notifications every 30 seconds
        setInterval(checkUnreadNotifications, 30000);
        
        // Initial check when page loads
        checkUnreadNotifications();

        // Add notification click handler
        document.getElementById('notification-icon')?.addEventListener('click', function() {
            fetch('../Backend/mark_notifications_read.php', {
                method: 'POST',
                credentials: 'same-origin'
            })
            .then(() => {
                // Remove the red indicator after successful update
                document.querySelector('.notification-badge').classList.remove('active');
            });
        });
    </script>
</body>
</html>