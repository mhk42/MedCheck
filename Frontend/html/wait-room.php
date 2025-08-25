<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Define hospital information based on selection
$hospitals = [
    'rwj' => [
        'option-1' => [
            'name' => 'RWJ - New Brunswick',
            'background' => '../images/RWJ2.webp',
            'wait_time' => '0'
        ],
        'option-2' => [
            'name' => 'RWJ - Hamilton',
            'background' => '../images/RWJ3.jpg',
            'wait_time' => '0'
        ]
    ],
    'capital-health' => [
        'option-3' => [
            'name' => 'Capital Health Medical Center - Hopewell',
            'background' => '../images/capital_health.png',
            'wait_time' => '0'
        ],
        'option-4' => [
            'name' => 'Capital Health Regional Medical Center - Trenton',
            'background' => '../images/capitalhealth_regional.jpg',
            'wait_time' => '0'
        ]
    ]
];

// Get selected hospital and option from JavaScript sessionStorage via hidden form fields
$selectedHospital = isset($_POST['hospital']) ? $_POST['hospital'] : '';
$selectedOption = isset($_POST['option']) ? $_POST['option'] : '';

// Default values if not coming from the form submission
$hospitalName = 'Unknown Hospital';
$backgroundImage = '../images/default.png';

// Set hospital details if valid selection
if (!empty($selectedHospital) && !empty($selectedOption) && 
    isset($hospitals[$selectedHospital][$selectedOption])) {
    $hospitalInfo = $hospitals[$selectedHospital][$selectedOption];
    $hospitalName = $hospitalInfo['name'];
    $backgroundImage = $hospitalInfo['background'];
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

// Get current user's information
function getCurrentUserInfo($userId) {
    $conn = getDbConnection();
    $stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $user;
}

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

// Get current user's hospital
$conn = getDbConnection();
$stmt = $conn->prepare("SELECT hospital_name FROM checkins WHERE user_id = ? ORDER BY check_in_time DESC LIMIT 1");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$currentCheckIn = $result->fetch_assoc();
$hospitalName = $currentCheckIn['hospital_name'];
$stmt->close();
$conn->close();

// Get the nurse ID for the current patient's hospital
$conn = getDbConnection();
$stmt = $conn->prepare("SELECT id FROM users WHERE hospital_name = ? AND is_admin = 1 LIMIT 1");
$stmt->bind_param("s", $hospitalName);
$stmt->execute();
$result = $stmt->get_result();
$nurse = $result->fetch_assoc();
$currentNurseId = $nurse['id'] ?? null;
$stmt->close();
$conn->close();

$currentUser = getCurrentUserInfo($_SESSION['user_id']);
$waitingPatients = getWaitingRoomPatients($hospitalName);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wait Room - <?php echo htmlspecialchars($hospitalName); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"/>
    <link rel="stylesheet" href="../styles/global.css"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* Add this to your existing styles */
        /* Modern Delay Notification Styling */
        .delay-notification {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
            width: 90%;
            max-width: 450px;
            z-index: 1000;
            opacity: 0;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .delay-notification.show {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1);
        }

        .delay-notification.hidden {
            display: none;
        }

        .delay-notification .title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #333;
            padding: 16px 20px;
            background-color: #24abff;
            margin: 0;
            text-align: left;
            border-bottom: 2px solid #eee;
        }

        .delay-notification .content {
            padding: 25px 30px;
            position: relative;
            background-color: #f8f8f8;
            border: 1px solid #ddd;
            margin: 15px;
        }

        .delay-notification .message {
            color: #333;
            font-size: 1rem;
            line-height: 1.5;
            margin-bottom: 25px;
        }

        .delay-notification .wait-time-container {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }

        .delay-notification .time-circle {
            position: relative;
            width: 60px;
            height: 60px;
        }

        .delay-notification .time-circle::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: #ff8a8a;
            border-radius: 50%;
        }

        .delay-notification .wait-time {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 1.8rem;
            font-weight: 700;
            color: #333;
            z-index: 2;
        }

        .delay-notification .time-unit {
            font-size: 1.2rem;
            font-weight: 500;
            color: #333;
        }

        .delay-notification .confirm-btn {
            position: absolute;
            bottom: 15px;
            right: 15px;
            background-color: #333;
            border: none;
            color: white;
            cursor: pointer;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.2s ease;
        }

        .delay-notification .confirm-btn:hover {
            background-color: #555;
        }

        .delay-notification .confirm-btn i {
            font-size: 0.9rem;
        }

        @keyframes popOut {
            0% {
                transform: translate(-50%, -50%) scale(0.9);
                opacity: 0;
            }
            70% {
                transform: translate(-50%, -50%) scale(1.03);
            }
            100% {
                transform: translate(-50%, -50%) scale(1);
                opacity: 1;
            }
        }

        .delay-notification {
            animation: popOut 0.4s ease-out forwards;
        }

        .delay-notification .message {
            font-size: 1.1rem;
            line-height: 1.6;
            color: #333;
            text-align: center;
        }

        .delay-notification .content {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 2rem;
        }

        .delay-notification .title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            padding: 1rem;
            background-color: #7fffd4;
            text-align: center;
            border-bottom: 2px solid #eee;
        }

        .delay-notification {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
            width: 90%;
            max-width: 450px;
            z-index: 1000;
        }

        .delay-notification.hidden {
            display: none;
        }

        .delay-notification .button-container {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-top: 1.5rem;
        }

        .waiting-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-radius: 24px;
            margin-bottom: 18px;
            padding: 0 24px;
            min-height: 72px;
            font-size: 1.6rem;
            font-weight: 500;
        }
        .waiting-row.current-user {
            background: #ef3434;
        }
        .waiting-row.other-user {
            background: #24abff;
        }
        .waiting-badge {
            display: inline-block;
            min-width: 48px;
            padding: 8px 18px;
            border-radius: 24px;
            font-size: 1.3rem;
            font-weight: 600;
            text-align: center;
            margin-right: 12px;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }
        .badge-red {
            background: #ff8a8a;
            color: #222;
        }
        .badge-blue {
            background: #87d1ff;
            color: #222;
        }
        .waiting-time-badge {
            min-width: 110px;
            text-align: center;
            font-size: 1.3rem;
            font-weight: 600;
            border-radius: 24px;
            padding: 8px 18px;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }
        .time-red {
            background: #ff8a8a;
            color: #222;
        }
        .time-blue {
            background: #87d1ff;
            color: #222;
        }
        .chat-button {
            background: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            width: auto !important;
            height: auto !important;
            padding: 0 !important;
            color: inherit !important;
        }

        /* Chat Button and Interface Styles (override) */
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

        /* Webkit browsers (Chrome, Safari, etc.) */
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

        /* Check-in Notification Modal Blue Theme */
        #checkinNotification.delay-notification {
            background: #87d1ff !important;
            border-radius: 18px !important;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
            border: none;
        }
        #checkinNotification .title {
            background: #24abff !important;
            color: #111;
            font-size: 1.7rem;
            font-weight: 700;
            text-align: center;
            border-bottom: none;
            border-radius: 18px 18px 0 0;
            padding: 18px 0 12px 0;
        }
        #checkinNotification .content {
            background: transparent !important;
            border: none !important;
            margin: 0;
            padding: 2.5rem 2rem 2rem 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        #checkinNotification .message {
            background: #fff !important;
            color: #222;
            border-radius: 20px;
            padding: 1.5rem 1.5rem;
            font-size: 1.15rem;
            margin-bottom: 2.2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            text-align: center;
            font-family: 'Roboto', 'Arial', sans-serif;
        }
        #checkinNotification .flex button.decline-btn {
            background: #ef3434 !important;
            color: #fff !important;
        }
        #checkinNotification .flex button.accept-btn {
            background: #24abff !important;
            color: #fff !important;
        }
        #checkinNotification .flex button.decline-btn:hover {
            background: #c62828 !important;
        }
        #checkinNotification .flex button.accept-btn:hover {
            background: #1a8edb !important;
        }

        /* Delay Notification Modal Blue Theme */
        #delayNotification.delay-notification {
            background: #87d1ff !important;
            border-radius: 18px !important;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
            border: none;
        }
        #delayNotification .title {
            background: #24abff !important;
            color: #111;
            font-size: 1.7rem;
            font-weight: 700;
            text-align: center;
            border-bottom: none;
            border-radius: 18px 18px 0 0;
            padding: 18px 0 12px 0;
        }
        #delayNotification .content {
            background: transparent !important;
            border: none !important;
            margin: 0;
            padding: 2.5rem 2rem 2rem 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        #delayNotification .message {
            background: #fff !important;
            color: #222;
            border-radius: 20px;
            padding: 1.2rem 1.5rem;
            font-size: 1.15rem;
            margin-bottom: 2.2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            text-align: center;
            font-family: 'Roboto', 'Arial', sans-serif;
        }
        #delayNotification .wait-time-container {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            margin-bottom: 1.5rem;
        }
        #delayNotification .time-circle {
            position: relative;
            width: 70px;
            height: 70px;
            background: #24abff !important;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        #delayNotification .time-circle .wait-time {
            font-size: 2rem;
            font-weight: 700;
            color: #111 !important;
            z-index: 2;
        }
        #delayNotification .time-unit {
            font-size: 1.2rem;
            font-weight: 500;
            color: #222;
        }
        #delayNotification .confirm-btn {
            background: #24abff !important;
            color: #fff !important;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: absolute;
            bottom: 15px;
            right: 15px;
            transition: background 0.2s;
        }
        #delayNotification .confirm-btn:hover {
            background: #1a8edb !important;
        }
        /* Toast Notification Styles */
        .toast-container {
            position: fixed;
            top: 32px;
            right: 32px;
            z-index: 9999;
            width: auto;
            max-width: 92vw;
        }
        .toast {
            background: linear-gradient(135deg, #eaf6ff 0%, #ffffff 100%);
            color: #222;
            padding: 28px 36px 24px 28px;
            border-radius: 18px;
            box-shadow: 0 12px 36px rgba(36,171,255,0.18), 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            min-width: 320px;
            max-width: 420px;
            min-height: 110px;
            gap: 18px;
            transform: translateX(120%) scale(0.98);
            opacity: 0;
            transition: transform 0.45s cubic-bezier(.4,1.4,.6,1), opacity 0.35s cubic-bezier(.4,1.4,.6,1);
            cursor: pointer;
            border: 1.5px solid #87d1ff;
            position: relative;
        }
        .toast.show {
            transform: translateX(0) scale(1);
            opacity: 1;
        }
        .toast .icon {
            font-size: 2.5rem;
            color: #24abff;
            flex-shrink: 0;
            margin-top: 0;
            margin-right: 6px;
            align-self: flex-start;
        }
        .toast .content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
            justify-content: center;
        }
        .toast .title {
            font-size: 1.28rem;
            font-weight: 700;
            color: #111;
            margin-bottom: 2px;
            letter-spacing: 0.01em;
        }
        .toast .message {
            font-size: 1.08rem;
            color: #333;
            margin-bottom: 6px;
            font-weight: 400;
            line-height: 1.5;
            background: none;
            border-radius: 0;
            padding: 0;
            text-align: left;
        }
        .toast .time {
            font-size: 1.15rem;
            font-weight: 600;
            color: #24abff;
            margin-top: 2px;
            letter-spacing: 0.01em;
        }
        .toast .close-btn {
            position: absolute;
            top: 12px;
            right: 16px;
            background: none;
            border: none;
            color: #888;
            font-size: 1.25rem;
            font-weight: bold;
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 50%;
            transition: background 0.2s, color 0.2s;
            z-index: 2;
        }
        .toast .close-btn:hover {
            background: #e0f2ff;
            color: #ef3434;
        }
        .toast:hover {
            box-shadow: 0 16px 48px rgba(36,171,255,0.22), 0 2px 8px rgba(0,0,0,0.10);
            border-color: #24abff;
        }
        @media (max-width: 600px) {
            .toast-container {
                right: 2vw;
                top: 2vw;
                max-width: 96vw;
            }
            .toast {
                min-width: 0;
                max-width: 96vw;
                padding: 18px 16px 16px 16px;
            }
            .toast .icon {
                font-size: 2rem;
            }
            .toast .title {
                font-size: 1.1rem;
            }
            .toast .time {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body style="background-color: #d5efff;">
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

    <!-- Hidden form to receive data from sessionStorage -->
    <form id="hospital-data-form" method="post" style="display: none;">
        <input type="hidden" id="hospital-input" name="hospital" value="">
        <input type="hidden" id="option-input" name="option" value="">
    </form>

    <!-- Welcome Section -->
    <section class="welcome-section" style="background-image: url('<?php echo $backgroundImage; ?>');">
        <div class="welcome-content">
            <h1 class="text-4xl font-bold mb-2">Medcheck</h1>
            <h2 class="text-3xl font-semibold">@ <?php echo $hospitalName; ?></h2>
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
        <div class="rounded-lg shadow-lg overflow-hidden" style="background: #87d1ff;">
            <div class="p-6">
                <div class="space-y-4">
                    <?php 
                    $position = 1;
                    foreach ($waitingPatients as $patient): 
                        $isCurrentUser = $patient['user_id'] == $_SESSION['user_id'];
                        // Get initials from patient name
                        $nameParts = explode(' ', $patient['name']);
                        $initials = '';
                        if (count($nameParts) >= 2) {
                            $initials = strtoupper(substr($nameParts[0], 0, 1) . '.' . substr($nameParts[count($nameParts)-1], 0, 1));
                        }
                        $rowClass = $isCurrentUser ? 'current-user' : 'other-user';
                        // For other users, use red badges and time, only background is blue
                        $badgeClass = $isCurrentUser ? 'badge-red' : 'badge-red';
                        $timeClass = $isCurrentUser ? 'time-red' : 'time-red';
                    ?>
                        <div class="waiting-row <?php echo $rowClass; ?>">
                            <div class="flex items-center">
                                <span class="waiting-badge <?php echo $badgeClass; ?>"><?php echo $position; ?>.</span>
                                <span class="waiting-badge <?php echo $badgeClass; ?>">
                                    <?php echo $initials . '.'; ?>
                                </span>
                            </div>
                            <span class="waiting-time-badge <?php echo $timeClass; ?> patient-wait-time"
                                  data-checkin-time="<?php echo $patient['check_in_time']; ?>"
                                  data-estimated-time="<?php echo $patient['estimated_wait_time']; ?>">
                                <?php 
                                    $waitTime = $patient['estimated_wait_time'];
                                    $checkInTime = new DateTime($patient['check_in_time']);
                                    $now = new DateTime();
                                    $elapsedMinutes = floor(($now->getTimestamp() - $checkInTime->getTimestamp()) / 60);
                                    $remainingMinutes = max(0, $waitTime - $elapsedMinutes);
                                    if ($remainingMinutes >= 60) {
                                        $hours = floor($remainingMinutes / 60);
                                        $minutes = $remainingMinutes % 60;
                                        echo '... ' . $hours . 'h ' . ($minutes > 0 ? $minutes . 'm' : '');
                                    } else {
                                        echo '... ' . $remainingMinutes . 'm';
                                    }
                                ?>
                            </span>
                        </div>
                    <?php 
                    $position++;
                    endforeach; 
                    ?>
                </div>
            </div>
        </div>
        <!-- Cancel Check-in Button -->
        <div class="absolute -bottom-4 right-4 flex items-center gap-2">
            <span class="text-gray-600 font-medium">Cancel Check-in</span>
            <button id="cancelCheckinButton" class="bg-red-500 hover:bg-red-600 text-white rounded-full w-12 h-12 shadow-lg transition-all duration-300 transform hover:scale-110 focus:outline-none flex items-center justify-center">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <!-- Cancel Check-in Modal -->
    <div id="cancelModal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-xl shadow-2xl p-10 w-full max-w-xl relative flex flex-col items-center">
            <h3 class="text-3xl font-bold text-gray-800 mb-4 text-center w-full">Cancel Check-in?</h3>
            <p class="text-xl text-gray-700 mb-10 text-center w-full">Would you like to proceed to cancel your check-in?</p>
            <div class="flex justify-between gap-8 mt-2 w-full px-8">
                <button id="cancelOperation" class="bg-[#ef4444] hover:bg-red-600 text-white rounded-full w-16 h-16 shadow-lg transition-all duration-300 transform hover:scale-110 focus:outline-none flex items-center justify-center">
                    <i class="fas fa-times text-3xl text-white"></i>
                </button>
                <button id="confirmCancel" class="bg-[#10b981] hover:bg-green-600 text-white rounded-full w-16 h-16 shadow-lg transition-all duration-300 transform hover:scale-110 focus:outline-none flex items-center justify-center">
                    <i class="fas fa-check text-3xl text-white"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Delay Notification Modal -->
    <div id="delayNotification" class="fixed inset-0 flex items-center justify-center z-50 hidden bg-[#d5efff]/80">
        <div class="bg-white rounded-xl shadow-2xl p-10 w-full max-w-xl relative flex flex-col items-center">
            <h3 class="text-3xl font-bold text-gray-800 mb-6 text-center w-full">Delay Notification</h3>
            <div class="mb-8 w-full flex justify-center">
                <div class="bg-white rounded-lg px-6 py-3 shadow text-lg text-gray-800 text-center font-medium">
                    <span class="message" style="background:none;box-shadow:none;padding:0;margin:0;"></span>
                </div>
            </div>
            <div class="flex items-center justify-center gap-4 mb-10 w-full">
                <div class="flex flex-col items-center">
                    <div class="bg-[#ff8a8a] rounded-full w-20 h-20 flex items-center justify-center shadow">
                        <span class="wait-time text-4xl font-bold text-gray-800"></span>
                    </div>
                </div>
                <span class="text-xl font-medium text-gray-700">minutes</span>
            </div>
            <button class="confirm-btn bg-[#3b82f6] hover:bg-blue-600 text-white rounded-full w-14 h-14 shadow-lg transition-all duration-300 transform hover:scale-110 focus:outline-none flex items-center justify-center absolute bottom-8 right-8">
                <i class="fas fa-check text-2xl text-white"></i>
            </button>
        </div>
    </div>

    <!-- Check-in Notification -->
    <!-- Removed the old modal notification -->

    <!-- Chat Button -->
    <div class="chat-button" id="chatButton">
        <img src="../images/nurse_icon.png" alt="Chat with Nurse" style="width: 96px; height: 96px; object-fit: contain;" />
    </div>

    <!-- Chat Interface -->
    <div class="chat-interface" id="chatInterface">
        <div class="chat-header">
            <h3>Chat with Nurse</h3>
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

    <!-- Add toast container -->
    <div class="toast-container" id="toastContainer"></div>

    <script src="navbar.js"></script>
    <script>
        // Function to format time difference
        function formatTimeDifference(checkInTime) {
            const now = new Date();
            const checkIn = new Date(checkInTime);
            const diffInMinutes = Math.floor((now - checkIn) / (1000 * 60));
            return diffInMinutes;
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
            const selectedHospital = sessionStorage.getItem('selectedHospital');
            const selectedOption = sessionStorage.getItem('selectedOption');
            
            if (selectedHospital && selectedOption && !document.referrer.includes('wait-room.php')) {
                document.getElementById('hospital-input').value = selectedHospital;
                document.getElementById('option-input').value = selectedOption;
                document.getElementById('hospital-data-form').submit();
            }

            // Function to check for new delay notifications
            function checkDelayNotifications() {
                fetch('check_delay_notifications.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.has_notification) {
                            showDelayNotification(data.message, data.additional_time);
                            // Update the wait time display for the current user
                            updateWaitTime(data.estimated_wait_time);
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }

            // Function to show delay notification
            function showDelayNotification(message, additionalTime) {
                const toastContainer = document.getElementById('toastContainer');
                const toast = document.createElement('div');
                toast.className = 'toast';
                toast.innerHTML = `
                    <i class=\"fas fa-clock icon\"></i>
                    <div class=\"content\">
                        <div class=\"title\">Delay Notification</div>
                        <div class=\"message\">${message}</div>
                        <div class=\"time\">+${additionalTime} minutes</div>
                    </div>
                    <button class=\"close-btn\" aria-label=\"Close\">&times;</button>
                `;
                // Close button handler
                toast.querySelector('.close-btn').addEventListener('click', (e) => {
                    e.stopPropagation();
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateX(120%) scale(0.98)';
                    setTimeout(() => toast.remove(), 350);
                });
                // Dismiss on click anywhere
                toast.addEventListener('click', (e) => {
                    if (!e.target.classList.contains('close-btn')) {
                        toast.style.opacity = '0';
                        toast.style.transform = 'translateX(120%) scale(0.98)';
                        setTimeout(() => toast.remove(), 350);
                    }
                });
                toastContainer.appendChild(toast);
                setTimeout(() => toast.classList.add('show'), 10);
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.style.opacity = '0';
                        toast.style.transform = 'translateX(120%) scale(0.98)';
                        setTimeout(() => toast.remove(), 350);
                    }
                }, 30000);
            }

            // Function to update the wait time display
            function updateWaitTime(estimatedWaitTime) {
                // Find the current user's wait time element
                const userElements = document.querySelectorAll('.waiting-row.current-user');
                if (userElements.length > 0) {
                    const waitTimeElement = userElements[0].querySelector('.waiting-time-badge');
                    if (waitTimeElement) {
                        // Update the data-estimated-time attribute
                        waitTimeElement.setAttribute('data-estimated-time', estimatedWaitTime);
                        
                        const checkInTime = waitTimeElement.getAttribute('data-checkin-time');
                        const elapsedMinutes = formatTimeDifference(checkInTime);
                        const remainingMinutes = Math.max(0, estimatedWaitTime - elapsedMinutes);
                        
                        // Format the new time
                        let formattedTime = '';
                        if (remainingMinutes >= 60) {
                            const hours = Math.floor(remainingMinutes / 60);
                            const minutes = remainingMinutes % 60;
                            formattedTime = `...${hours}h ${minutes > 0 ? minutes + 'm' : ''}`;
                        } else {
                            formattedTime = `...${remainingMinutes}m`;
                        }
                        
                        waitTimeElement.textContent = formattedTime;
                    }
                }
            }

            // Close notification when check mark is clicked
            document.querySelector('.confirm-btn').addEventListener('click', () => {
                document.getElementById('delayNotification').classList.add('hidden');
            });

            // Check for notifications every 10 seconds
            setInterval(checkDelayNotifications, 10000);
            // Initial check
            checkDelayNotifications();

            // Cancel Check-in Modal Functionality
            const cancelButton = document.getElementById('cancelCheckinButton');
            const modal = document.getElementById('cancelModal');
            const confirmCancel = document.getElementById('confirmCancel');
            const cancelOperation = document.getElementById('cancelOperation');

            cancelButton.addEventListener('click', () => {
                modal.classList.remove('hidden');
            });

            cancelOperation.addEventListener('click', () => {
                modal.classList.add('hidden');
            });

            confirmCancel.addEventListener('click', () => {
                window.location.href = 'cancel_checkin.php';
            });

            // Close modal when clicking outside the modal card
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.add('hidden');
                }
            });
        });

        let lastShownCheckinId = null; // Track last shown check-in notification
        // Function to show check-in toast notification
        function showCheckinToastNotification(message, checkinId, hospitalName) {
            // Update last shown checkinId
            lastShownCheckinId = checkinId;
            const toastContainer = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.innerHTML = `
                <i class=\"fas fa-hospital icon\"></i>
                <div class=\"content\">
                    <div class=\"title\">Check-in Notification</div>
                    <div class=\"message\">${message.replace('{hospital}', hospitalName)}</div>
                </div>
                <button class=\"close-btn\" aria-label=\"Close\">&times;</button>
            `;
            
            // Close button handler
            toast.querySelector('.close-btn').addEventListener('click', (e) => {
                e.stopPropagation();
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(120%) scale(0.98)';
                setTimeout(() => toast.remove(), 350);
                console.log('15 minute penalty placeholder');
            });
            
            // Dismiss on click anywhere
            toast.addEventListener('click', (e) => {
                if (!e.target.classList.contains('close-btn')) {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateX(120%) scale(0.98)';
                    setTimeout(() => toast.remove(), 350);
                }
            });
            
            toastContainer.appendChild(toast);
            setTimeout(() => toast.classList.add('show'), 10);

            // Replace current user's timer with check-in button
            const userRow = document.querySelector('.waiting-row.current-user');
            if (userRow) {
                const waitTimeElement = userRow.querySelector('.waiting-time-badge');
                if (waitTimeElement) {
                    const checkinBtn = document.createElement('button');
                    checkinBtn.textContent = 'Check-in';
                    checkinBtn.className = 'waiting-time-badge checkin-btn';
                    checkinBtn.style.background = '#ff8a8a';
                    checkinBtn.style.color = '#222';
                    checkinBtn.style.fontWeight = '600';
                    checkinBtn.style.fontSize = '1.3rem';
                    checkinBtn.style.borderRadius = '24px';
                    checkinBtn.style.padding = '8px 18px';
                    checkinBtn.style.minWidth = '110px';
                    checkinBtn.style.textAlign = 'center';
                    checkinBtn.style.border = 'none';
                    checkinBtn.style.cursor = 'pointer';
                    checkinBtn.style.transition = 'background 0.2s, transform 0.2s';
                    checkinBtn.setAttribute('onmouseover', "this.style.background='#fb5b5b'");
                    checkinBtn.setAttribute('onmouseout', "this.style.background='#ff8a8a'");
                    checkinBtn.setAttribute('onclick', `handleCheckin(${checkinId})`);
                    waitTimeElement.replaceWith(checkinBtn);
                }
            }
        }

        // Function to check for check-in notifications (modified)
        function checkCheckinNotifications() {
            fetch('check_checkin_notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.has_notification) {
                        // Only show if new checkinId
                        if (data.checkin_id !== lastShownCheckinId) {
                            const hospitalName = "<?php echo addslashes($hospitalName); ?>";
                            showCheckinToastNotification(
                                `${hospitalName} is ready for you! If you're ready to check-in, please select the check-in button below. If not selected, within 15 minutes, your check-in will be delayed.`,
                                data.checkin_id,
                                hospitalName
                            );
                        }
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Check for notifications every 10 seconds
        setInterval(checkCheckinNotifications, 10000);
        // Initial check
        checkCheckinNotifications();

        // Chat functionality
        const chatButton = document.getElementById('chatButton');
        const chatInterface = document.getElementById('chatInterface');
        const closeChat = document.getElementById('closeChat');
        const messageInput = document.getElementById('messageInput');
        const sendMessage = document.getElementById('sendMessage');
        const chatMessages = document.getElementById('chatMessages');
        const displayedMessageIds = new Set();

        chatButton.addEventListener('click', () => {
            if (chatInterface.classList.contains('active')) {
                chatInterface.classList.remove('active');
                displayedMessageIds.clear();
            } else {
                chatInterface.classList.add('active');
                // Load chat history when opening chat
                fetch('get_chat_history.php?other_user_id=<?php echo $currentNurseId; ?>')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.messages) {
                            chatMessages.innerHTML = '';
                            displayedMessageIds.clear();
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
            if (message) {
                // Send message to server
                fetch('send_message.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `message=${encodeURIComponent(message)}&receiver_id=<?php echo $currentNurseId; ?>`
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
            fetch('get_messages.php')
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
                                // Automatically show chat interface when new message is received
                                if (!chatInterface.classList.contains('active')) {
                                    chatInterface.classList.add('active');
                                    // Load chat history when opening chat
                                    fetch('get_chat_history.php?other_user_id=<?php echo $currentNurseId; ?>')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data.success && data.messages) {
                                                chatMessages.innerHTML = '';
                                                displayedMessageIds.clear();
                                                data.messages.forEach(msg => {
                                                    displayedMessageIds.add(msg.id);
                                                    addMessage(msg.message, msg.is_sent, msg.id);
                                                });
                                            }
                                        })
                                        .catch(error => console.error('Error:', error));
                                }
                            }
                        });
                    }
                })
                .catch(error => console.error('Error:', error));
        }, 2000);

        function formatWaitTime(minutes) {
            if (minutes >= 60) {
                const hours = Math.floor(minutes / 60);
                const remainingMinutes = minutes % 60;
                return `...${hours}h ${remainingMinutes > 0 ? remainingMinutes + 'm' : ''}`;
            }
            return `...${minutes}m`;
        }

        // Function to update the waiting room list
        function updateWaitingRoomList() {
            fetch('check_patient_status.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update main waiting room list
                        const waitingRoomList = document.querySelector('.space-y-4');
                        const currentList = Array.from(waitingRoomList.children);
                        
                        // Find the current user's row and check if it has a check-in button
                        const currentUserRow = currentList.find(row => row.classList.contains('current-user'));
                        const hasCheckinButton = currentUserRow && currentUserRow.querySelector('.checkin-btn');
                        
                        // Store the current user's row if it has a check-in button
                        let checkinId = null;
                        if (hasCheckinButton) {
                            const originalButton = currentUserRow.querySelector('.checkin-btn');
                            if (originalButton) {
                                const onclickString = originalButton.getAttribute('onclick');
                                if (onclickString) {
                                    const match = onclickString.match(/handleCheckin\((\d+)\)/);
                                    if (match) {
                                        checkinId = match[1];
                                    }
                                }
                            }
                        }
                        
                        // Clear the list
                        waitingRoomList.innerHTML = '';
                        
                        // Add updated patients to main list
                        data.patients.forEach((patient, index) => {
                            const isCurrentUser = patient.user_id == <?php echo $_SESSION['user_id']; ?>;
                            const rowClass = isCurrentUser ? 'current-user' : 'other-user';
                            const badgeClass = isCurrentUser ? 'badge-red' : 'badge-red';
                            const timeClass = isCurrentUser ? 'time-red' : 'time-red';

                            const patientDiv = document.createElement('div');
                            patientDiv.className = `waiting-row ${rowClass}`;
                            
                            // If this is the current user and we have a checkinId, show the check-in button
                            if (isCurrentUser && checkinId) {
                                patientDiv.innerHTML = `
                                    <div class="flex items-center">
                                        <span class="waiting-badge ${badgeClass}">${index + 1}.</span>
                                        <span class="waiting-badge ${badgeClass}">${patient.initials}.</span>
                                    </div>
                                    <button class="waiting-time-badge checkin-btn" 
                                            style="background: #ff8a8a; color: #222; font-weight: 600; font-size: 1.3rem; 
                                                   border-radius: 24px; padding: 8px 18px; min-width: 110px; 
                                                   text-align: center; border: none; cursor: pointer; 
                                                   transition: background 0.2s, transform 0.2s;"
                                            onmouseover="this.style.background='#fb5b5b'"
                                            onmouseout="this.style.background='#ff8a8a'"
                                            onclick="handleCheckin(${checkinId})">
                                        Check-in
                                    </button>
                                `;
                            } else {
                                patientDiv.innerHTML = `
                                    <div class="flex items-center">
                                        <span class="waiting-badge ${badgeClass}">${index + 1}.</span>
                                        <span class="waiting-badge ${badgeClass}">${patient.initials}.</span>
                                    </div>
                                    <span class="waiting-time-badge ${timeClass} patient-wait-time"
                                          data-checkin-time="${patient.check_in_time}"
                                          data-estimated-time="${patient.estimated_wait_time}">
                                        ${formatWaitTime(patient.estimated_wait_time)}
                                    </span>
                                `;
                            }
                            waitingRoomList.appendChild(patientDiv);
                        });

                        // Update wait times for all patients
                        updateWaitTimes();
                    }
                })
                .catch(error => console.error('Error updating waiting room:', error));
        }

        // Function to handle check-in button click
        function handleCheckin(checkinId) {
            fetch('handle_checkin_response.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `checkin_id=${checkinId}&response=accept`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    fetch('add_checkin_notification.php')
                        .then(response => response.json())
                        .then(notifData => {
                            window.location.href = 'checkin_confirm.php';
                        })
                        .catch(error => {
                            console.error('Error adding notification:', error);
                            window.location.href = 'checkin_confirm.php';
                        });
                } else {
                    alert('Error processing your response');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error processing your response');
            });
        }

        // Function to check for delay notifications
        function checkDelayNotifications() {
            fetch('check_delay_notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.has_notification) {
                        showDelayNotification(data.message, data.additional_time);
                        // Update the wait time display for the current user
                        updateWaitTime(data.estimated_wait_time);
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Function to show delay notification
        function showDelayNotification(message, additionalTime) {
            const toastContainer = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.innerHTML = `
                <i class=\"fas fa-clock icon\"></i>
                <div class=\"content\">
                    <div class=\"title\">Delay Notification</div>
                    <div class=\"message\">${message}</div>
                    <div class=\"time\">+${additionalTime} minutes</div>
                </div>
                <button class=\"close-btn\" aria-label=\"Close\">&times;</button>
            `;
            
            // Close button handler
            toast.querySelector('.close-btn').addEventListener('click', (e) => {
                e.stopPropagation();
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(120%) scale(0.98)';
                setTimeout(() => toast.remove(), 350);
            });
            
            // Dismiss on click anywhere
            toast.addEventListener('click', (e) => {
                if (!e.target.classList.contains('close-btn')) {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateX(120%) scale(0.98)';
                    setTimeout(() => toast.remove(), 350);
                }
            });
            
            toastContainer.appendChild(toast);
            setTimeout(() => toast.classList.add('show'), 10);
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateX(120%) scale(0.98)';
                    setTimeout(() => toast.remove(), 350);
                }
            }, 30000);
        }

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            // Update the list immediately
            updateWaitingRoomList();
            
            // Set up periodic updates (every 5 seconds)
            setInterval(updateWaitingRoomList, 5000);
            
            // Update wait times every minute
            setInterval(updateWaitTimes, 60000);
            
            // Check for delay notifications every 10 seconds
            setInterval(checkDelayNotifications, 10000);
            
            // Initial check for notifications
            checkDelayNotifications();
            
            // ... existing DOMContentLoaded code ...
        });
    </script>
</body>
</html>