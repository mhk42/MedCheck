<?php
// Start session to ensure the user is logged in
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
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

// Get current check-in information for the user
$conn = getDbConnection();
$stmt = $conn->prepare("SELECT hospital_name FROM checkins WHERE user_id = ? AND status = 'waiting' ORDER BY check_in_time DESC LIMIT 1");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$currentCheckIn = $result->fetch_assoc();
$hospitalName = $currentCheckIn['hospital_name'];
$stmt->close();
$conn->close();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDbConnection();
    $reason = $_POST['cancel_reason'];
    if ($reason === 'other') {
        $reason = $_POST['other_reason'];
    }
    
    // Update check-in status to cancelled
    $stmt = $conn->prepare("UPDATE checkins SET status = 'cancelled', cancel_reason = ? WHERE user_id = ? AND status = 'waiting' ORDER BY check_in_time DESC LIMIT 1");
    $stmt->bind_param("si", $reason, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        // Add notification for the cancellation
        $message = "Check-in at $hospitalName has been cancelled.";
        $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type, read_status) VALUES (?, ?, ?, ?)");
        $type = "cancellation";
        $read_status = 0;
        $notify_stmt->bind_param("issi", $_SESSION['user_id'], $message, $type, $read_status);
        $notify_stmt->execute();
        
        // Send SMS confirmation after cancellation
        $phoneQuery = $conn->prepare("SELECT phone_number FROM users WHERE id = ?");
        $phoneQuery->bind_param("i", $_SESSION['user_id']);
        $phoneQuery->execute();
        $phoneResult = $phoneQuery->get_result();
        $user = $phoneResult->fetch_assoc();
        $phone = $user['phone_number'];

        // Send SMS using Textbelt API
        $smsMessage = "Your check-in at $hospitalName has been cancelled. Thank you for letting us know.";
        $smsData = [
            'phone' => $phone,
            'message' => $smsMessage,
            'key' => '' 
        ];

        $ch = curl_init("https://textbelt.com/text");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($smsData));
        $response = curl_exec($ch);
        curl_close($ch);

        // Redirect to the cancellation confirmation page
        header("Location: cancel_confirm.php");
        exit();
    }
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Check-in - <?php echo htmlspecialchars($hospitalName); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"/>
    <link rel="stylesheet" href="../styles/global.css"/>
    <script src="https://cdn.tailwindcss.com"></script>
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

    <!-- Main Content -->
    <div class="flex flex-col items-center justify-center min-h-screen px-4">
        <div class="text-center w-full max-w-5xl mx-auto -mt-48">
            <!-- Cancel Header -->
            <h1 class="text-7xl font-bold text-gray-800 mb-12 text-left ml-4">Cancel Check-in</h1>
            
            <p class="text-2xl text-gray-600 mb-8 text-left ml-4">Please select a reason below why you're cancelling:</p>

            <!-- Confirmation Box -->
            <div class="relative">
                <form method="POST" id="cancel-form" class="bg-white rounded-xl shadow-md p-12 w-full">
                    <!-- Two Column Grid for Options -->
                    <div class="grid grid-cols-2 gap-24">
                        <!-- Left Column -->
                        <div class="space-y-8">
                            <div class="flex items-center">
                                <input type="checkbox" id="reason1" name="cancel_reason" value="went_in_person" 
                                       class="w-6 h-6 text-blue-600 rounded">
                                <label for="reason1" class="ml-4 text-xl text-gray-700 whitespace-nowrap">
                                    Went to wait in person
                                </label>
                            </div>

                            <div class="flex items-center">
                                <input type="checkbox" id="reason2" name="cancel_reason" value="other_hospital" 
                                       class="w-6 h-6 text-blue-600 rounded">
                                <label for="reason2" class="ml-4 text-xl text-gray-700 whitespace-nowrap">
                                    Went to another hospital
                                </label>
                            </div>

                            <div class="flex items-center">
                                <input type="checkbox" id="reason3" name="cancel_reason" value="no_treatment" 
                                       class="w-6 h-6 text-blue-600 rounded">
                                <label for="reason3" class="ml-4 text-xl text-gray-700 whitespace-nowrap">
                                    No longer need treatment
                                </label>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="space-y-8">
                            <div class="flex items-center">
                                <input type="checkbox" id="reason4" name="cancel_reason" value="feeling_better" 
                                       class="w-6 h-6 text-blue-600 rounded">
                                <label for="reason4" class="ml-4 text-xl text-gray-700 whitespace-nowrap">
                                    Feeling better now
                                </label>
                            </div>

                            <div class="flex items-center">
                                <input type="checkbox" id="reason5" name="cancel_reason" value="wait_too_long" 
                                       class="w-6 h-6 text-blue-600 rounded">
                                <label for="reason5" class="ml-4 text-xl text-gray-700 whitespace-nowrap">
                                    Wait time too long
                                </label>
                            </div>

                            <div class="flex items-center">
                                <input type="checkbox" id="reason6" name="cancel_reason" value="transportation_issues" 
                                       class="w-6 h-6 text-blue-600 rounded">
                                <label for="reason6" class="ml-4 text-xl text-gray-700 whitespace-nowrap">
                                    Transportation issues
                                </label>
                            </div>

                            <!-- Moved Other option to the right column -->
                            <div class="flex items-center">
                                <input type="checkbox" id="reason7" name="cancel_reason" value="other" 
                                       class="w-6 h-6 text-blue-600 rounded">
                                <label for="reason7" class="ml-4 text-xl text-gray-700 whitespace-nowrap">
                                    Other
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Other text input - Only shown when Other is selected -->
                    <div id="otherReasonInput" class="mt-6 hidden">
                        <div class="max-w-[1200px]">
                            <input type="text" name="other_reason" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-lg"
                                   placeholder="Please specify your reason">
                        </div>
                    </div>
                </form>

                <!-- Action Buttons - Positioned absolutely outside the card -->
                <div class="absolute -bottom-16 left-0 right-0 flex justify-between px-4">
                    <!-- Cancel Button (X) -->
                    <a href="wait-room.php" 
                       class="bg-[#ef4444] hover:bg-red-600 text-white rounded-full w-14 h-14 shadow-lg transition-all duration-300 transform hover:scale-110 focus:outline-none flex items-center justify-center">
                        <i class="fas fa-times text-2xl text-white"></i>
                    </a>

                    <!-- Confirm Button (Check) -->
                    <button type="submit" form="cancel-form"
                            class="bg-[#10b981] hover:bg-green-600 text-white rounded-full w-14 h-14 shadow-lg transition-all duration-300 transform hover:scale-110 focus:outline-none flex items-center justify-center">
                        <i class="fas fa-check text-2xl text-white"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="navbar.js"></script>
    <script>
        // Show/hide other reason input based on checkbox selection
        document.getElementById('reason7').addEventListener('change', function() {
            const otherInput = document.getElementById('otherReasonInput');
            if (this.checked) {
                otherInput.classList.remove('hidden');
                otherInput.querySelector('input').required = true;
            } else {
                otherInput.classList.add('hidden');
                otherInput.querySelector('input').required = false;
            }
        });

        // Ensure only one checkbox is selected at a time
        document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                if (this.checked) {
                    document.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                        if (cb !== this) cb.checked = false;
                    });
                }
            });
        });
    </script>
</body>
</html>
