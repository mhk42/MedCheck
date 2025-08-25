<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Notifications - MedCheck</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../styles/global.css">
</head>
<body class="bg-gradient-to-r from-blue-50 to-blue-50">
    <!-- Navbar -->
    <div id="navbar"></div>

    <div class="all-notifications-container">
        <div class="all-notifications-header">
            <h1>Notifications</h1>
            <p class="text-gray-600" id="notification-count"></p>
        </div>
        <div class="notifications-grid" id="all-notifications-list">
            <!-- Notifications will be loaded here -->
        </div>
    </div>

    <script src="navbar.js"></script>
    <script>
        function loadAllNotifications() {
            fetch('../../Backend/get_notifications.php')
                .then(response => response.json())
                .then(data => {
                    const notificationsList = document.getElementById('all-notifications-list');
                    const notificationCount = document.getElementById('notification-count');
                    notificationsList.innerHTML = '';

                    if (data.length === 0) {
                        notificationsList.innerHTML = `
                            <div class="notification-empty">
                                <p>You don't have any notifications yet</p>
                            </div>
                        `;
                        notificationCount.textContent = 'No notifications';
                        return;
                    }

                    // Count unread notifications
                    const unreadCount = data.filter(n => n.read_status === '0').length;
                    
                    // Display total and unread count
                    notificationCount.innerHTML = `
                        Showing ${Math.min(20, data.length)} of ${data.length} notifications
                        ${unreadCount > 0 ? `<span style="color: #4CAF50"> • ${unreadCount} unread</span>` : ''}
                    `;

                    // Take only the first 20 notifications
                    const limitedNotifications = data.slice(0, 20);

                    limitedNotifications.forEach(notification => {
                        const timestamp = new Date(notification.created_at);
                        const formattedTime = timestamp.toLocaleString('en-US', {
                            month: 'short',
                            day: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        });

                        const notificationItem = document.createElement('div');
                        notificationItem.className = `notification-item ${notification.read_status === '0' ? 'unread' : ''}`;
                        
                        notificationItem.innerHTML = `
                            <div class="notification-icon">
                                <i class="fas ${getNotificationIcon(notification.type)}"></i>
                            </div>
                            <div class="notification-content">
                                <p class="notification-message">${notification.message}</p>
                                <span class="notification-timestamp">${formattedTime}</span>
                            </div>
                        `;
                        notificationsList.appendChild(notificationItem);
                    });

                    // Add a message if there are more notifications
                    if (data.length > 20) {
                        const moreNotificationsMessage = document.createElement('div');
                        moreNotificationsMessage.className = 'notification-item more-notifications';
                        moreNotificationsMessage.innerHTML = `
                            <div>
                                Showing most recent 20 notifications
                            </div>
                        `;
                        notificationsList.appendChild(moreNotificationsMessage);
                    }
                })
                .catch(error => console.error('Error loading notifications:', error));
        }

        // Load notifications when page loads
        document.addEventListener('DOMContentLoaded', loadAllNotifications);
    </script>
</body>
</html>