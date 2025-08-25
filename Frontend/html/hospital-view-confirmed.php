<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

//  hospital information with bed counts 
$hospitals = [
    'rwj' => [
        'option-1' => [
            'name' => 'RWJ - New Brunswick',
            'background' => '../images/RWJ2.webp',
            'adult_beds' => 83,
            'peds_beds' => 17,
            'avg_los_minutes' => 155, // 2 hours 35 mins
            'hospital_id' => 1
        ],
        'option-2' => [
            'name' => 'RWJ - Hamilton',
            'background' => '../images/RWJ3.jpg',
            'adult_beds' => 34,
            'peds_beds' => 0,
            'avg_los_minutes' => 174, // 2 hours 54 mins
            'hospital_id' => 2
        ]
    ],
    'capital-health' => [
        'option-3' => [
            'name' => 'Capital Health Medical Center - Hopewell',
            'background' => '../images/capital_health.png',
            'adult_beds' => 64,
            'peds_beds' => 10,
            'avg_los_minutes' => 167, // 2 hours 47 mins
            'hospital_id' => 3
        ],
        'option-4' => [
            'name' => 'Capital Health Regional Medical Center - Trenton',
            'background' => '../images/capitalhealth_regional.jpg',
            'adult_beds' => 77,
            'peds_beds' => 0,
            'avg_los_minutes' => 160, // 2 hours 40 mins
            'hospital_id' => 4
        ]
    ]
];

function getQueueCount($hospitalName) {
    try {
        $host = "localhost";
        $username = "root";
        $password = "password";
        $database = "MedCheck";
        
        $conn = new mysqli($host, $username, $password, $database);
        
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }

        // Count patients in waiting status for this hospital
        // Only count check-ins from the last 4 hours
        $query = "SELECT COUNT(*) as queue_count, AVG(priority_level) as avg_priority 
                 FROM checkins 
                 WHERE status = 'waiting' 
                 AND hospital_name = ?
                 AND check_in_time >= DATE_SUB(NOW(), INTERVAL 4 HOUR)";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $hospitalName);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        $stmt->close();
        $conn->close();
        
        return [
            'count' => (int)$row['queue_count'],
            'avg_priority' => $row['avg_priority'] ? (float)$row['avg_priority'] : 3
        ];
        
    } catch(Exception $e) {
        error_log("Database error: " . $e->getMessage());
        return ['count' => 0, 'avg_priority' => 3];
    }
}

function calculateWaitTime($hospitalInfo, $queueInfo) {
    $currentQueue = $queueInfo['count'];
    $avgPriority = $queueInfo['avg_priority'];
    $avgLOS = $hospitalInfo['avg_los_minutes'];
    $totalBeds = $hospitalInfo['adult_beds'] + ($hospitalInfo['peds_beds'] ?? 0);
    
    if ($currentQueue <= 0) {
        return 15; 
    }
    
    if ($currentQueue <= $totalBeds) {
        $priorityMultiplier = $avgPriority / 3;
        return (int)($avgLOS * 0.5 * $priorityMultiplier);
    }
    
    if ($currentQueue > $totalBeds) {
        $overflowFactor = ceil($currentQueue / $totalBeds);
        $priorityMultiplier = $avgPriority / 3;
        return (int)($avgLOS * $overflowFactor * $priorityMultiplier);
    }
    
    return $avgLOS; 
}

// Get selected hospital and option
$selectedHospital = isset($_POST['hospital']) ? $_POST['hospital'] : '';
$selectedOption = isset($_POST['option']) ? $_POST['option'] : '';

// Default values
$hospitalName = 'Unknown Hospital';
$backgroundImage = '../images/default.png';
$waitTime = 'N/A';

// Set hospital details if valid selection
   // Set hospital details if valid selection
   if (!empty($selectedHospital) && !empty($selectedOption) && 
       isset($hospitals[$selectedHospital][$selectedOption])) {
       $hospitalInfo = $hospitals[$selectedHospital][$selectedOption];
       $hospitalName = $hospitalInfo['name'];
       $backgroundImage = $hospitalInfo['background'];
       
       try {
           // Connect to database
           $host = "localhost";
           $username = "root";
           $password = "password";
           $database = "MedCheck";
           
           $conn = new mysqli($host, $username, $password, $database);
           
           if ($conn->connect_error) {
               throw new Exception("Connection failed: " . $conn->connect_error);
           }

           // Get the most recent check-in's wait time for this user and hospital
           $user_id = $_SESSION['user_id'];
           $query = "SELECT estimated_wait_time 
                    FROM checkins 
                    WHERE user_id = ? 
                    AND hospital_name = ? 
                    AND status = 'waiting'
                    ORDER BY check_in_time DESC 
                    LIMIT 1";
           
           $stmt = $conn->prepare($query);
           $stmt->bind_param("is", $user_id, $hospitalName);
           $stmt->execute();
           $result = $stmt->get_result();
           
           if ($row = $result->fetch_assoc()) {
               $waitTime = $row['estimated_wait_time'];
           } else {
               $waitTime = 'N/A';
           }
           
           $stmt->close();
           $conn->close();
           
       } catch(Exception $e) {
           error_log("Database error: " . $e->getMessage());
           $waitTime = 'N/A';
       }
   }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo $hospitalName; ?> - Check-in Confirmed</title>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"
    />
    <link rel="stylesheet" href="../styles/global.css" />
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

        /* Confirmed Page Specific Styles */
        .confirmed-page {
            background: #d5effe;
        }

        .confirmed-wait-time-circle {
            width: 250px;
            height: 250px;
            border-radius: 50%;
            background: #ef3434 !important;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            position: relative;
        }
        .wait-time-main {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .wait-time-number {
            font-size: 140px;
            font-weight: 300;
            color: #ffeaea;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            line-height: 1;
            margin-right: -7px;
        }
        .wait-time-unit {
            font-size: 23px;
            font-weight: 300;
            color: #ffeaea;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            margin-left: 10px;
            margin-bottom: -70px;
        }

        .confirmed-check-in-arrow {
            background-color: #2563eb; /* Medium blue */
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .confirmed-check-in-arrow i {
            color: #dbeafe; /* Very light blue for contrast */
            font-size: 24px;
        }

        .confirmed-check-in-arrow:hover {
            background-color: #1e40af; /* Even darker blue on hover */
            transform: scale(1.05);
        }

        /* Confirmation Card Styles */
        .confirmation-card {
            display: flex;
            align-items: center;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 8px 32px rgba(34,197,94,0.10), 0 1.5px 6px rgba(0,0,0,0.04);
            padding: 2.5rem 2rem;
            margin-bottom: 2rem;
            border-left: 10px solid;
            border-image: linear-gradient(180deg, #34d399 0%, #10b981 100%);
            border-image-slice: 1;
            animation: fadeInCard 0.7s cubic-bezier(0.4,0,0.2,1);
        }
        .confirmation-icon-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #34d399 60%, #10b981 100%);
            border-radius: 50%;
            width: 70px;
            height: 70px;
            box-shadow: 0 2px 8px rgba(34,197,94,0.10);
        }
        .confirmation-icon {
            color: #fff;
            font-size: 2.8rem;
        }
        .confirmation-message-wrapper {
            margin-left: 2rem;
        }
        .confirmation-message {
            color: #059669;
            font-size: 2rem;
            font-weight: 600;
            margin: 0;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }
        @keyframes fadeInCard {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Simple Confirmation Card Styles */
        .simple-confirmation-card {
            display: flex;
            align-items: center;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.06);
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border-left: 8px solid #22c55e;
        }
        .simple-confirmation-icon {
            color: #22c55e;
            font-size: 2.5rem;
            margin-right: 1.2rem;
            display: flex;
            align-items: center;
        }
        .simple-confirmation-message {
            color: #15803d;
            font-size: 1.5rem;
            font-weight: 700;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }

        .wait-time-label {
    font-family: 'Arsenal', Arial, sans-serif;
    font-style: normal;
    font-weight: 400;
    font-size: 48px;
    line-height: 60px;
    text-align: center;
    color:rgb(0, 0, 0);
}
    </style>
</head>
<body class="confirmed-page">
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

    <!-- Hidden form to receive data from sessionStorage -->
    <form id="hospital-data-form" method="post" style="display: none;">
        <input type="hidden" id="hospital-input" name="hospital" value="">
        <input type="hidden" id="option-input" name="option" value="">
    </form>

    <!-- Welcome Section with Confirmation Banner -->
    <section class="welcome-section" style="background-image: url('<?php echo $backgroundImage; ?>');">
        <div class="welcome-content">
            <h1 class="text-4xl font-bold mb-2">Medcheck</h1>
            <h2 class="text-3xl font-semibold">@ <?php echo $hospitalName; ?></h2>
        </div>
    </section>

    <!-- Confirmation Message -->
    <div class="max-w-4xl mx-auto mt-8 px-4">
        <div class="simple-confirmation-card">
            <span class="simple-confirmation-icon">
                <i class="fas fa-check-circle"></i>
            </span>
            <span class="simple-confirmation-message">
                Your check-in has been confirmed! Please wait to be called.
            </span>
        </div>
    </div>

    <!-- Wait Time Section -->
    <section class="flex justify-center items-center mt-12">
        <div class="wait-time-container flex items-center space-x-8">
            <p class="wait-time-label">Your current<br>wait time is:</p>
            <div class="confirmed-wait-time-circle">
              <div class="wait-time-main">
                <span class="wait-time-number"><?php echo $waitTime; ?></span>
                <span class="wait-time-unit">mins</span>
              </div>
            </div>
        </div>
    </section>

    <!-- Wait Room Button -->
    <div class="check-in-container">
        <div class="check-in-text">Wait Room</div>
        <div class="confirmed-check-in-arrow" onclick="navigateToWaitRoom()">
            <i class="fas fa-arrow-right"></i>
        </div>
    </div>

    <!-- Include scripts -->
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

        document.addEventListener('DOMContentLoaded', function() {
            const selectedHospital = sessionStorage.getItem('selectedHospital');
            const selectedOption = sessionStorage.getItem('selectedOption');
            
            if (selectedHospital && selectedOption && !document.referrer.includes('hospital-view-confirmed.php')) {
                document.getElementById('hospital-input').value = selectedHospital;
                document.getElementById('option-input').value = selectedOption;
                document.getElementById('hospital-data-form').submit();
            }

            // Show check-in success notification
            showToastNotification({
                message: "Check-in completed successfully!",
                type: "checkin",
                created_at: new Date().toISOString()
            });
        });

        function navigateToWaitRoom() {
            window.location.href = 'wait-room.php';
        }
    </script>
</body>
</html>