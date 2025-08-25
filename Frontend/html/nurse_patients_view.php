<?php
session_start();

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit();
}

// Database connection function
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

// Get nurse's information including their assigned hospital
$conn = getDbConnection();
$stmt = $conn->prepare("SELECT name, hospital_name FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$nurseInfo = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Define hospital information based on selection
$hospitals = [
    'RWJ - New Brunswick' => [
        'name' => 'RWJ - New Brunswick',
        'background' => '../images/RWJ2.webp'
    ],
    'RWJ - Hamilton' => [
        'name' => 'RWJ - Hamilton',
        'background' => '../images/RWJ3.jpg'
    ],
    'Capital Health Medical Center - Hopewell' => [
        'name' => 'Capital Health Medical Center - Hopewell',
        'background' => '../images/capital_health.png'
    ],
    'Capital Health Regional Medical Center - Trenton' => [
        'name' => 'Capital Health Regional Medical Center - Trenton',
        'background' => '../images/capitalhealth_regional.jpg'
    ]
];

// Get waiting room patients for the specific hospital
function getWaitingRoomPatients($hospitalName) {
    $conn = getDbConnection();
    $query = "SELECT c.id, c.check_in_time, c.priority_level, c.status, 
              c.estimated_wait_time, u.name, u.id as user_id
              FROM checkins c
              JOIN users u ON c.user_id = u.id
              WHERE c.hospital_name = ?
              AND c.status = 'waiting'
              AND c.check_in_time >= DATE_SUB(NOW(), INTERVAL 4 HOUR)
              ORDER BY c.estimated_wait_time ASC, c.check_in_time ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $hospitalName);
    $stmt->execute();
    $result = $stmt->get_result();
    $patients = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $conn->close();
    return $patients;
}

// Set hospital details based on nurse's assigned hospital
$hospitalName = $nurseInfo['hospital_name'];
$backgroundImage = isset($hospitals[$hospitalName]) ? $hospitals[$hospitalName]['background'] : '../images/default.png';

$waitingPatients = getWaitingRoomPatients($hospitalName);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nurse View - <?php echo htmlspecialchars($hospitalName); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"/>
    <link rel="stylesheet" href="../styles/global.css"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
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

        /* Updated styles to match wait-room.php theme */
        body {
            background-color: #d5efff !important;
        }

        /* Waiting Room Board Styling */
        .waiting-room-board {
            background: #87d1ff !important;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            padding: 0;
            margin: 0;
        }

        .waiting-room-board h2 {
            text-align: center;
            color: #111111;
            margin-top: 1rem;
            margin-bottom: 2.5rem;
            font-family: 'Arsenal', sans-serif;
            font-weight: 700;
            font-size: 32px;
        }

        .patient-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-radius: 24px;
            margin-bottom: 12px;
            padding: 0 24px;
            min-height: 72px;
            font-size: 1.6rem;
            font-weight: 500;
            background: #24abff;
            color: #111;
            box-shadow: none;
            border: none;
        }

        .patient-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .patient-position {
            display: inline-block;
            min-width: 48px;
            padding: 8px 18px;
            border-radius: 24px;
            font-size: 1.3rem;
            font-weight: 600;
            text-align: center;
            background: #ff8a8a;
            color: #222;
        }

        .patient-initials {
            display: inline-block;
            min-width: 48px;
            padding: 8px 18px;
            border-radius: 24px;
            font-size: 1.3rem;
            font-weight: 600;
            text-align: center;
            background: #ff8a8a;
            color: #222;
        }

        .patient-wait-time {
            min-width: 110px;
            text-align: center;
            font-size: 1.3rem;
            font-weight: 600;
            border-radius: 24px;
            padding: 8px 18px;
            background: #ff8a8a;
            color: #222;
        }

        /* Delay Notification Modal Styling */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-overlay.hidden {
            display: none;
        }

        .modal-card {
            background: rgba(135, 209, 255, 0.85) !important;
            backdrop-filter: blur(10px);
            border-radius: 24px !important;
            box-shadow: 0 8px 32px rgba(36, 171, 255, 0.18), 0 1.5px 8px rgba(0,0,0,0.08);
            border: 1.5px solid rgba(255,255,255,0.25);
            padding: 32px 28px;
        }

        .modal-card h3 {
            background: #24abff !important;
            color: #111;
            font-size: 2rem;
            font-weight: 700;
            text-align: center;
            border-radius: 24px !important;
            padding: 18px 24px;
            margin: -10px -10px 24px -10px;
            border: none;
            box-shadow: none;
            letter-spacing: 0.5px;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }

        .modal-card .space-y-4 {
            margin-top: 0;
            padding-top: 0;
        }

        .modal-card label {
            color: #111;
            font-size: 1.15rem;
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }

        .modal-card input[type="checkbox"] {
            accent-color: #24abff;
            width: 18px;
            height: 18px;
            border-radius: 6px;
            margin-right: 8px;
        }

        .modal-card input[type="number"],
        .modal-card textarea {
            width: 100%;
            padding: 14px 16px;
            border: 1.5px solid #b3e0ff;
            border-radius: 18px;
            background: rgba(255,255,255,0.95);
            margin-bottom: 18px;
            font-size: 1.08rem;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            box-shadow: 0 1px 4px rgba(36, 171, 255, 0.08);
            transition: border 0.2s, box-shadow 0.2s;
        }

        .modal-card input[type="number"]:focus,
        .modal-card textarea:focus {
            border: 1.5px solid #24abff;
            box-shadow: 0 2px 8px rgba(36, 171, 255, 0.15);
            outline: none;
        }

        #patientSelection {
            margin-bottom: 16px;
        }

        #patientSelection .flex.items-center {
            margin-bottom: 12px;
        }

        .close-modal {
            background: rgba(255,255,255,0.7);
            border: none;
            color: #111;
            font-size: 1.4rem;
            cursor: pointer;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }

        .close-modal:hover {
            background: #ff8a8a;
            color: #fff;
        }

        /* Chat Button and Interface Styling */
        .chat-button {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 96px;
            height: 96px;
            background: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0 !important;
            color: inherit !important;
            cursor: pointer;
            z-index: 100;
        }

        .chat-interface {
            position: fixed;
            bottom: 100px;
            left: 30px;
            width: 350px;
            height: 400px;
            background-color: #ffbdbd !important;
            border-radius: 24px !important;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transform: translateX(-120%);
            transition: transform 0.3s ease;
        }

        .chat-interface.active {
            transform: translateX(0);
        }

        .chat-header {
            padding: 15px 20px 10px 20px;
            background-color: #ff8a8a !important;
            color: #111;
            border-radius: 24px 24px 0 0 !important;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 2rem;
            font-weight: bold;
            font-family: 'Roboto', 'Arial', sans-serif;
        }

        .chat-header h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: bold;
            background: #ff8a8a;
            border-radius: 20px;
            padding: 0 12px;
            color: #111;
        }

        .chat-header .close-chat {
            background: #ff8a8a;
            border: none;
            color: #111;
            cursor: pointer;
            font-size: 1.2rem;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }

        .chat-header .close-chat:hover {
            background: #fb5b5b;
            color: #fff;
        }

        .chat-messages {
            flex: 1;
            padding: 15px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
            scrollbar-width: thin;
            scrollbar-color: #ff8a8a #ffbdbd;
        }

        .chat-messages::-webkit-scrollbar {
            width: 8px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: #ffbdbd;
            border-radius: 10px;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: #ff8a8a;
            border-radius: 10px;
            border: 2px solid #ffbdbd;
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: #fb5b5b;
        }

        .message {
            max-width: 80%;
            padding: 14px 18px;
            border-radius: 20px;
            font-size: 1.1rem;
            line-height: 1.4;
            background: #ff8a8a;
            color: #111;
            margin-bottom: 8px;
            font-family: 'Roboto', 'Arial', sans-serif;
        }

        .message.sent {
            align-self: flex-end;
            background: #ff8a8a;
            color: #111;
        }

        .message.received {
            align-self: flex-start;
            background: #ff8a8a;
            color: #111;
        }

        .chat-input {
            padding: 15px;
            border-top: none;
            display: flex;
            gap: 10px;
            background: none;
        }

        .chat-input input {
            flex: 1;
            padding: 12px 18px;
            border: none;
            border-radius: 20px;
            font-size: 1rem;
            outline: none;
            background: #ff8a8a;
            color: #333;
            font-family: 'Roboto', 'Arial', sans-serif;
        }

        .chat-input input::placeholder {
            color: #a44;
            opacity: 1;
        }

        .chat-input button {
            background-color: #fb5b5b;
            color: #111;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-size: 1.3rem;
        }

        .chat-input button:hover {
            background-color: #ff8a8a;
            color: #111;
        }

        /* Patient Selection Modal Styling */
        .patient-selection-modal {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #87d1ff !important;
            border-radius: 18px !important;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
            width: 90%;
            max-width: 450px;
            z-index: 1000;
            display: none;
        }

        .patient-selection-modal.active {
            display: block;
        }

        .patient-selection-header {
            background: #24abff !important;
            color: #111;
            font-size: 1.7rem;
            font-weight: 700;
            text-align: center;
            border-radius: 18px 18px 0 0;
            padding: 18px 0 12px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-left: 20px;
            padding-right: 20px;
        }

        .patient-list {
            padding: 20px;
            max-height: 300px;
            overflow-y: auto;
        }

        .patient-item {
            padding: 15px;
            margin-bottom: 10px;
            background: #24abff;
            border-radius: 12px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .patient-item:hover {
            background: #1a8edb;
        }

        /* Button Styling */
        .btn-primary {
            background: #24abff !important;
            color: #fff !important;
            border: none;
            border-radius: 18px;
            padding: 12px 28px;
            font-weight: 600;
            font-size: 1.08rem;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            box-shadow: none;
            transition: background 0.2s;
        }

        .btn-primary:hover {
            background: #1a8edb !important;
            box-shadow: none;
        }

        .btn-success {
            background-color: #4CAF50 !important;
            color: #fff !important;
            border: none;
            border-radius: 12px;
            padding: 10px 20px;
            font-weight: 600;
            transition: background-color 0.2s;
        }

        .btn-success:hover {
            background-color: #3d8b40 !important;
        }

        .btn-warning {
            background: #fb5b5b !important;
            color: #fff !important;
            border: none;
            border-radius: 18px;
            padding: 12px 28px;
            font-weight: 600;
            font-size: 1.08rem;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            box-shadow: none;
            transition: background 0.2s;
        }

        .btn-warning:hover {
            background: #ff8a8a !important;
            box-shadow: none;
        }

        .space-y-4 > * + * {
            margin-top: 1.5rem !important;
        }

        /* Modern font for everything */
        body, .modal-card, .modal-card label, .modal-card input, .modal-card textarea {
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <div id="navbar">
        <header>
            <div class="logo">
                <h1 class="text-2xl font-bold text-gray-800">Nurse Portal</h1>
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

    <!-- Welcome Section -->
    <section class="welcome-section" style="background-image: url('<?php echo $backgroundImage; ?>');">
        <div class="welcome-content">
            <h1 class="text-4xl font-bold mb-2">Medcheck</h1>
            <h2 class="text-3xl font-semibold">@ <?php echo htmlspecialchars($hospitalName); ?></h2>
        </div>
    </section>

    <!-- Waiting Room List -->
    <div class="w-9/12 mx-auto mt-4 px-4 relative pb-16">
        <h2 style="
            text-align: center;
            color: #111111;
            margin-top: 1rem;
            margin-bottom: 2.5rem;
            margin-left: 450px;
            font-family: 'Arsenal';
            font-style: normal;
            font-weight: 700;
            font-size: 32px;
        ">
            Waiting Room Tracking Board:
        </h2>
        <div class="waiting-room-board">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <button id="delayNotificationBtn" class="btn-warning">
                        Give Delay Notification
                    </button>
                </div>
                <div class="space-y-4">
                    <?php 
                    $position = 1;
                    foreach ($waitingPatients as $patient): 
                    ?>
                        <div class="patient-item">
                            <div class="patient-info">
                                <span class="patient-position"><?php echo $position; ?>.</span>
                                <?php 
                                $nameParts = explode(' ', $patient['name']);
                                $initials = '';
                                if (count($nameParts) >= 2) {
                                    $initials = strtoupper(substr($nameParts[0], 0, 1) . '.' . substr($nameParts[count($nameParts)-1], 0, 1));
                                }
                                ?>
                                <span class="patient-initials"><?php echo $initials; ?>.</span>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="patient-wait-time"
                                      data-checkin-time="<?php echo $patient['check_in_time']; ?>"
                                      data-estimated-time="<?php echo $patient['estimated_wait_time']; ?>">
                                    <?php 
                                        $waitTime = $patient['estimated_wait_time'];
                                        if ($waitTime >= 60) {
                                            $hours = floor($waitTime / 60);
                                            $minutes = $waitTime % 60;
                                            echo '... ' . $hours . 'h ' . ($minutes > 0 ? $minutes . 'm' : '');
                                        } else {
                                            echo '... ' . $waitTime . 'm';
                                        }
                                    ?>
                                </span>
                                <button onclick="checkInPatient(<?php echo $patient['id']; ?>, '<?php echo $patient['name']; ?>')" 
                                        class="btn-success">
                                    Check In
                                </button>
                            </div>
                        </div>
                    <?php 
                    $position++;
                    endforeach; 
                    ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Delay Notification Modal -->
    <div id="delayModal" class="modal-overlay hidden">
        <div class="modal-card">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-800">Send Delay Notification</h3>
                <button id="closeDelayModal" class="close-modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-700 mb-2">Select Patients</label>
                    <div id="patientSelection" class="space-y-2 max-h-60 overflow-y-auto">
                        <?php foreach ($waitingPatients as $patient): ?>
                            <div class="flex items-center">
                                <input type="checkbox" id="patient_<?php echo $patient['id']; ?>" 
                                       class="patient-checkbox" value="<?php echo $patient['id']; ?>">
                                <label for="patient_<?php echo $patient['id']; ?>" class="ml-2">
                                    <?php 
                                    $nameParts = explode(' ', $patient['name']);
                                    $initials = '';
                                    if (count($nameParts) >= 2) {
                                        $initials = strtoupper(substr($nameParts[0], 0, 1) . '.' . substr($nameParts[count($nameParts)-1], 0, 1));
                                    }
                                    echo $initials;
                                    ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-700 mb-2">Additional Wait Time (minutes)</label>
                    <input type="number" id="additionalWaitTime" class="w-full p-2 border rounded" min="1" required>
                </div>
                <div>
                    <label class="block text-gray-700 mb-2">Custom Message</label>
                    <textarea id="delayMessage" class="w-full p-2 border rounded" rows="3" required></textarea>
                </div>
                <div class="flex justify-end gap-4">
                    <button id="cancelDelay" class="btn-primary">
                        Cancel
                    </button>
                    <button id="sendDelayNotification" class="btn-warning">
                        Send Notification
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Chat Button -->
    <div class="chat-button" id="chatButton">
        <img src="../images/nurse_icon.png" alt="Chat with Nurse" style="width: 96px; height: 96px; object-fit: contain;" />
    </div>

    <!-- Patient Selection Modal -->
    <div class="patient-selection-modal" id="patientSelectionModal">
        <div class="patient-selection-header">
            <h3>Select Patient to Chat</h3>
            <button class="close-modal" id="closePatientModal">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="patient-list" id="patientList">
            <?php foreach ($waitingPatients as $patient): ?>
                <?php 
                $nameParts = explode(' ', $patient['name']);
                $initials = '';
                if (count($nameParts) >= 2) {
                    $initials = strtoupper(substr($nameParts[0], 0, 1) . '.' . substr($nameParts[count($nameParts)-1], 0, 1));
                }
                ?>
                <div class="patient-item" data-patient-id="<?php echo $patient['user_id']; ?>">
                    <?php echo $initials; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Chat Interface -->
    <div class="chat-interface" id="chatInterface">
        <div class="chat-header">
            <h3 id="chatHeader">Chat with Patient</h3>
            <button class="close-chat" id="closeChat">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="chat-messages" id="chatMessages">
            <!-- Messages will be added here dynamically -->
        </div>
        <div class="chat-input">
            <input type="text" id="messageInput" placeholder="Type your message...">
            <button id="sendMessage">
                <i class="fas fa-paper-plane"></i>
            </button>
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
                case 'patient_checkin':
                    return 'fa-user-check';
                default:
                    return 'fa-bell';
            }
        }

        function checkInPatient(checkinId, patientName) {
            if (confirm('Are you sure you want to check in this patient?')) {
                fetch('update_patient_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `checkin_id=${checkinId}&status=in_progress`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Store notification data in sessionStorage
                        const notification = {
                            message: `Patient ${patientName} has been checked in successfully!`,
                            type: "patient_checkin",
                            created_at: new Date().toISOString()
                        };
                        sessionStorage.setItem('showNotification', JSON.stringify(notification));
                        
                        // Reload the page
                        location.reload();
                    } else {
                        alert('Error updating patient status');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error updating patient status');
                });
            }
        }

        // Check for stored notification on page load
        document.addEventListener('DOMContentLoaded', function() {
            const storedNotification = sessionStorage.getItem('showNotification');
            if (storedNotification) {
                const notification = JSON.parse(storedNotification);
                showToastNotification(notification);
                // Clear the stored notification
                sessionStorage.removeItem('showNotification');
            }
        });
        
        // Delay Notification Modal Functionality
        const delayNotificationBtn = document.getElementById('delayNotificationBtn');
        const delayModal = document.getElementById('delayModal');
        const closeDelayModal = document.getElementById('closeDelayModal');
        const cancelDelay = document.getElementById('cancelDelay');
        const sendDelayNotification = document.getElementById('sendDelayNotification');

        delayNotificationBtn.addEventListener('click', () => {
            delayModal.classList.remove('hidden');
        });

        closeDelayModal.addEventListener('click', () => {
            delayModal.classList.add('hidden');
        });

        cancelDelay.addEventListener('click', () => {
            delayModal.classList.add('hidden');
        });

        sendDelayNotification.addEventListener('click', () => {
            const selectedPatients = Array.from(document.querySelectorAll('.patient-checkbox:checked'))
                .map(checkbox => checkbox.value);
            
            if (selectedPatients.length === 0) {
                alert('Please select at least one patient');
                return;
            }

            const additionalTime = document.getElementById('additionalWaitTime').value;
            const message = document.getElementById('delayMessage').value;

            if (!additionalTime || !message) {
                alert('Please fill in all fields');
                return;
            }

            fetch('send_delay_notification.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    patient_ids: selectedPatients,
                    additional_time: additionalTime,
                    message: message
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Delay notifications sent successfully');
                    delayModal.classList.add('hidden');
                    // Store notification data in sessionStorage
                    const notification = {
                        message: 'Delay notifications have been sent successfully!',
                        type: "delay_notification",
                        created_at: new Date().toISOString()
                    };
                    sessionStorage.setItem('showNotification', JSON.stringify(notification));
                    // Reload the page
                    location.reload();
                } else {
                    alert('Error sending delay notifications');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error sending delay notifications');
            });
        });

        // Function to format time difference
        function formatTimeDifference(checkInTime) {
            const now = new Date();
            const checkIn = new Date(checkInTime);
            const diffInMinutes = Math.floor((now - checkIn) / (1000 * 60));
            return diffInMinutes;
        }

        // Function to format wait time
        function formatWaitTime(minutes) {
            if (minutes >= 60) {
                const hours = Math.floor(minutes / 60);
                const remainingMinutes = minutes % 60;
                return `...${hours}h ${remainingMinutes > 0 ? remainingMinutes + 'm' : ''}`;
            }
            return `...${minutes}m`;
        }

        // Function to update all patient wait times
        function updateWaitTimes() {
            document.querySelectorAll('.patient-wait-time').forEach(element => {
                const checkInTime = element.getAttribute('data-checkin-time');
                const estimatedWaitTime = parseInt(element.getAttribute('data-estimated-time'));
                const elapsedMinutes = formatTimeDifference(checkInTime);
                const remainingMinutes = Math.max(0, estimatedWaitTime - elapsedMinutes);
                element.textContent = formatWaitTime(remainingMinutes);
            });
        }

        // Update times every minute
        setInterval(updateWaitTimes, 60000);
        
        // Initial update
        document.addEventListener('DOMContentLoaded', function() {
            updateWaitTimes();
            // ... existing DOMContentLoaded code ...
        });

        // Function to check for notifications
        function checkNotifications() {
            fetch('../../Backend/check_notifications_2.php')
                .then(response => response.json())
                .then(data => {
                    if (data.notifications && data.notifications.length > 0) {
                        data.notifications.forEach(notification => {
                            if (notification.type === 'wait_time_extension') {
                                showToastNotification(notification);
                            }
                        });
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Check for notifications every 10 seconds
        setInterval(checkNotifications, 5000);
        // Initial check
        checkNotifications();

        // Function to update the waiting room list
        function updateWaitingRoomList() {
            fetch('check_patient_status.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update main waiting room list
                        const waitingRoomList = document.querySelector('.space-y-4');
                        waitingRoomList.innerHTML = ''; // Clear current list

                        // Add updated patients to main list
                        data.patients.forEach((patient, index) => {
                            const patientDiv = document.createElement('div');
                            patientDiv.className = 'patient-item';
                            patientDiv.innerHTML = `
                                <div class="patient-info">
                                    <span class="patient-position">${index + 1}.</span>
                                    <span class="patient-initials">${patient.initials}.</span>
                                </div>
                                <div class="flex items-center gap-4">
                                    <span class="patient-wait-time"
                                          data-checkin-time="${patient.check_in_time}"
                                          data-estimated-time="${patient.estimated_wait_time}">
                                        ${formatWaitTime(patient.estimated_wait_time)}
                                    </span>
                                    <button onclick="checkInPatient(${patient.id}, '${patient.name}')" 
                                            class="btn-success">
                                        Check In
                                    </button>
                                </div>
                            `;
                            waitingRoomList.appendChild(patientDiv);
                        });

                        // Update patient selection modal list for delay notification
                        const patientSelection = document.getElementById('patientSelection');
                        if (patientSelection) {
                            // Preserve checked state
                            const checkedIds = new Set(
                                Array.from(document.querySelectorAll('.patient-checkbox:checked')).map(cb => cb.value)
                            );
                            patientSelection.innerHTML = '';
                            data.patients.forEach(patient => {
                                const nameParts = patient.name.split(' ');
                                let initials = '';
                                if (nameParts.length >= 2) {
                                    initials = (nameParts[0][0] + '.' + nameParts[nameParts.length - 1][0]).toUpperCase();
                                }
                                const div = document.createElement('div');
                                div.className = 'flex items-center';
                                const checked = checkedIds.has(String(patient.id)) ? 'checked' : '';
                                div.innerHTML = `
                                    <input type="checkbox" id="patient_${patient.id}" class="patient-checkbox" value="${patient.id}" ${checked}>
                                    <label for="patient_${patient.id}" class="ml-2">${initials}</label>
                                `;
                                patientSelection.appendChild(div);
                            });
                        }

                        // Update patient selection modal list for chat
                        const patientList = document.getElementById('patientList');
                        patientList.innerHTML = '';
                        data.patients.forEach(patient => {
                            const patientItem = document.createElement('div');
                            patientItem.className = 'patient-item';
                            patientItem.dataset.patientId = patient.user_id;
                            patientItem.textContent = patient.initials;
                            patientList.appendChild(patientItem);
                        });

                        // Update wait times for all patients
                        updateWaitTimes();
                    }
                })
                .catch(error => console.error('Error updating waiting room:', error));
        }

        // Function to update the wait time display
        function updateWaitTime(estimatedWaitTime) {
            const userElements = document.querySelectorAll('.waiting-row.current-user');
            if (userElements.length > 0) {
                const waitTimeElement = userElements[0].querySelector('.waiting-time-badge');
                if (waitTimeElement) {
                    waitTimeElement.setAttribute('data-estimated-time', estimatedWaitTime);
                    const checkInTime = waitTimeElement.getAttribute('data-checkin-time');
                    const elapsedMinutes = formatTimeDifference(checkInTime);
                    const remainingMinutes = Math.max(0, estimatedWaitTime - elapsedMinutes);
                    waitTimeElement.textContent = formatWaitTime(remainingMinutes);
                }
            }
        }

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            // Update the list immediately
            updateWaitingRoomList();
            
            // Set up periodic updates (every 5 seconds)
            setInterval(updateWaitingRoomList, 5000);
            
            // Update wait times every minute
            setInterval(updateWaitTimes, 60000);
        });

        // Chat functionality
        const chatButton = document.getElementById('chatButton');
        const patientSelectionModal = document.getElementById('patientSelectionModal');
        const chatInterface = document.getElementById('chatInterface');
        const closeChat = document.getElementById('closeChat');
        const closePatientModal = document.getElementById('closePatientModal');
        const messageInput = document.getElementById('messageInput');
        const sendMessage = document.getElementById('sendMessage');
        const chatMessages = document.getElementById('chatMessages');
        const displayedMessageIds = new Set();
        let currentPatientId = null;

        chatButton.addEventListener('click', () => {
            if (chatInterface.classList.contains('active')) {
                chatInterface.classList.remove('active');
                currentPatientId = null;
                displayedMessageIds.clear();
            } else if (patientSelectionModal.classList.contains('active')) {
                patientSelectionModal.classList.remove('active');
            } else {
                patientSelectionModal.classList.add('active');
            }
        });

        // Close patient selection modal
        closePatientModal.addEventListener('click', () => {
            patientSelectionModal.classList.remove('active');
        });

        // Handle patient selection
        document.getElementById('patientList').addEventListener('click', (e) => {
            if (e.target.classList.contains('patient-item')) {
                currentPatientId = e.target.dataset.patientId;
                const patientInitials = e.target.textContent.trim();
                document.getElementById('chatHeader').textContent = `Chat with ${patientInitials}`;
                patientSelectionModal.classList.remove('active');
                chatInterface.classList.add('active');
                displayedMessageIds.clear();
                
                // Load chat history
                fetch('get_chat_history.php?other_user_id=' + currentPatientId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.messages) {
                            chatMessages.innerHTML = '';
                            data.messages.forEach(msg => {
                                displayedMessageIds.add(msg.id);
                                addMessage(msg.message, msg.is_sent, msg.id);
                            });
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
        });

        closeChat.addEventListener('click', () => {
            chatInterface.classList.remove('active');
            currentPatientId = null;
            displayedMessageIds.clear();
        });

        function addMessage(message, isSent, messageId) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${isSent ? 'sent' : 'received'}`;
            messageDiv.dataset.messageId = messageId;
            messageDiv.textContent = message;
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        sendMessage.addEventListener('click', () => {
            const message = messageInput.value.trim();
            if (message && currentPatientId) {
                // Send message to server
                fetch('send_message.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `message=${encodeURIComponent(message)}&receiver_id=${currentPatientId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        addMessage(message, true, data.message_id);
                        messageInput.value = '';
                    } else {
                        console.error('Error sending message:', data.error);
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        });

        messageInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                sendMessage.click();
            }
        });

        // Check for new messages every 2 seconds
        setInterval(() => {
            if (chatInterface.classList.contains('active') && currentPatientId) {
                fetch('get_messages.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `patient_id=${currentPatientId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.messages && data.messages.length > 0) {
                        data.messages.forEach(msg => {
                            if (!displayedMessageIds.has(msg.id)) {
                                displayedMessageIds.add(msg.id);
                                addMessage(msg.message, false, msg.id);
                                // Mark message as read
                                fetch('mark_message_read.php', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/x-www-form-urlencoded',
                                    },
                                    body: `message_id=${msg.id}`
                                });
                            }
                        });
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }, 2000);
    </script>
</body>
</html>