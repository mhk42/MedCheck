// At the start of the file, declare loadNotifications in the global scope
window.loadNotifications = function() {
    fetch('../../Backend/get_notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                return;
            }

            const notificationsList = document.getElementById('notifications-list');
            const notificationBadge = document.getElementById('notification-badge');
            
            // Clear existing notifications
            notificationsList.innerHTML = '';

            // Check for unread notifications
            const hasUnread = data.some(notification => notification.read_status === '0');
            if (hasUnread) {
                notificationBadge.classList.add('active');
            }

            // Show only first 5 notifications
            const notificationsToShow = data.slice(0, 5);

            // Add notifications to panel
            notificationsToShow.forEach(notification => {
                const notificationItem = document.createElement('div');
                notificationItem.className = `notification-item ${notification.read_status === '0' ? 'unread' : ''}`;
                
                const timestamp = new Date(notification.created_at);
                const formattedTime = formatTimestamp(timestamp);

                notificationItem.innerHTML = `
                    <i class="fas ${getNotificationIcon(notification.type)}"></i>
                    <div>
                        <span>${notification.message}</span>
                        <span class="timestamp">${formattedTime}</span>
                    </div>
                `;
                notificationsList.appendChild(notificationItem);
            });
        })
        .catch(error => console.error('Error loading notifications:', error));
};

fetch('navbar.php')
    .then(response => response.text())
    .then(data => {
        document.getElementById('navbar').innerHTML = data;

        
        const menuIcon = document.getElementById('menu-icon');
        const navLinks = document.getElementById('nav-links');

        if (menuIcon && navLinks) {
            menuIcon.addEventListener('click', function () {
                navLinks.classList.toggle('active');
            });
        } else {
            console.error('Menu icon or nav links not found');
        }

        // Notification functionality
        const notificationIcon = document.getElementById('notification-icon');
        const notificationPanel = document.getElementById('notification-panel');
        const notificationBadge = document.getElementById('notification-badge');
        const notificationsList = document.getElementById('notifications-list');

        // Load notifications when page loads
        loadNotifications();

        // Set up periodic refresh for notifications
        setInterval(loadNotifications, 5000); // Refresh every 5 seconds

        if (notificationIcon && notificationPanel) {
            notificationIcon.addEventListener('click', function(e) {
                e.stopPropagation();
                notificationIcon.classList.toggle('active');
                notificationPanel.classList.toggle('active');
                notificationBadge.classList.remove('active');

                // Mark notifications as read
                fetch('../../Backend/mark_notifications_read.php', {
                    method: 'POST'
                });
            });

            // Close panel when clicking outside
            document.addEventListener('click', function(e) {
                if (!notificationPanel.contains(e.target) && !notificationIcon.contains(e.target)) {
                    notificationPanel.classList.remove('active');
                    notificationIcon.classList.remove('active');
                }
            });
        }
    })
    .catch(error => console.error('Error loading navbar:', error));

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

function formatTimestamp(timestamp) {
    const date = new Date(timestamp);
    return date.toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Add this function to handle showing toast notifications
function showToastNotification(notification) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    
    const timestamp = new Date(notification.created_at);
    const formattedTime = formatTimestamp(timestamp);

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

// Modify the existing checkUnreadNotifications function
let lastNotificationCount = 0;

function checkUnreadNotifications() {
    fetch('../../Backend/check_notifications.php', {
        method: 'GET',
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        const badge = document.querySelector('.notification-badge');
        if (data.unreadCount > 0) {
            badge.classList.add('active');
            
            // If there are new notifications
            if (data.unreadCount > lastNotificationCount) {
                // Fetch the latest notifications
                fetch('../../Backend/get_notifications.php')
                    .then(response => response.json())
                    .then(notifications => {
                        // Show toast for new notifications
                        const newNotifications = notifications.slice(0, data.unreadCount - lastNotificationCount);
                        newNotifications.forEach(notification => {
                            showToastNotification(notification);
                        });
                    });
            }
        } else {
            badge.classList.remove('active');
        }
        lastNotificationCount = data.unreadCount;
    });
}

// Update the interval to check every 5 seconds instead of 30
setInterval(checkUnreadNotifications, 5000);

// Initial check when page loads
checkUnreadNotifications();