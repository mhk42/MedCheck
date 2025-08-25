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
            'wait_time' => '1'
        ],
        'option-2' => [
            'name' => 'RWJ - Hamilton',
            'background' => '../images/RWJ3.jpg',
            'wait_time' => '1'
        ]
    ],
    'capital-health' => [
        'option-3' => [
            'name' => 'Capital Health Medical Center - Hopewell',
            'background' => '../images/capital_health.png',
            'wait_time' => '1'
        ],
        'option-4' => [
            'name' => 'Capital Health Regional Medical Center - Trenton',
            'background' => '../images/capitalhealth_regional.jpg',
            'wait_time' => '1'
        ]
    ]
];

// Get selected hospital and option from JavaScript sessionStorage via hidden form fields

$selectedHospital = isset($_POST['hospital']) ? $_POST['hospital'] : '';
$selectedOption = isset($_POST['option']) ? $_POST['option'] : '';

// Default values if not coming from the form submission
$hospitalName = 'Unknown Hospital';
$backgroundImage = '../images/default.png';
$waitTime = '60';

// Set hospital details if valid selection
if (!empty($selectedHospital) && !empty($selectedOption) && 
    isset($hospitals[$selectedHospital][$selectedOption])) {
    $hospitalInfo = $hospitals[$selectedHospital][$selectedOption];
    $hospitalName = $hospitalInfo['name'];
    $backgroundImage = $hospitalInfo['background'];
    $waitTime = $hospitalInfo['wait_time'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo $hospitalName; ?></title>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"
    />
    <link rel="stylesheet" href="../styles/global.css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Arsenal:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .wait-time-circle {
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
        .wait-time-section {
            margin-top: 90px;
        }

        .check-in-arrow {
            background-color: #2563eb;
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

        .check-in-arrow i {
            color: #dbeafe;
            font-size: 24px;
        }

        .check-in-arrow:hover {
            background-color: #1e40af;
            transform: scale(1.05);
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

        /* Emergency Modal Themed Styles */
        #emergencyModal .modal-content, #emergencyModal {
            font-family: 'Arsenal', Arial, sans-serif;
        }
        #emergencyModal .modal-content {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(37,99,235,0.10), 0 1.5px 6px rgba(0,0,0,0.04);
            border: 2px solid #dbeafe;
            padding: 2.5rem 2rem;
            max-width: 420px;
            width: 100%;
        }
        #emergencyModal h2 {
            color: #ef3434;
            font-family: 'Arsenal', Arial, sans-serif;
            font-size: 2.1rem;
            font-weight: 700;
            margin-bottom: 1.2rem;
        }
        #emergencyModal p, #emergencyModal ul, #emergencyModal li {
            color: #222;
            font-size: 1.15rem;
            font-family: 'Arsenal', Arial, sans-serif;
        }
        #emergencyModal ul {
            margin-bottom: 1.5rem;
        }
        #emergencyModal button {
            background: #2563eb;
            color: #fff;
            font-family: 'Arsenal', Arial, sans-serif;
            font-size: 1.15rem;
            font-weight: 700;
            border-radius: 10px;
            padding: 0.7rem 0;
            margin-top: 0.5rem;
            transition: background 0.2s;
        }
        #emergencyModal button:hover {
            background:rgb(16, 83, 230);
        }
    </style>
</head>
<body class="bg-[#d5effe]">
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

    <!-- Wait Time Section -->
    <section class="flex justify-center items-center wait-time-section">
        <div class="wait-time-container flex items-center space-x-8">
            <p class="wait-time-label">Our current average<br>wait time is:</p>
            <div class="wait-time-circle">
              <div class="wait-time-main">
                <span class="wait-time-number"><?php echo $waitTime; ?></span>
                <span class="wait-time-unit">hour</span>
              </div>
            </div>
        </div>
    </section>

    <!-- Check-in Button -->
    <div class="check-in-container">
        <div class="check-in-text">Check in Here</div>
        <div class="check-in-arrow" onclick="showEmergencyWarning()">
            <i class="fas fa-arrow-right"></i>
        </div>
    </div>

    <!-- Emergency Warning Modal -->
    <div id="emergencyModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="modal-content">
            <h2 class="text-2xl font-bold text-red-600 mb-4">Emergency Warning</h2>
            <p class="mb-4">If you have any of the following symptoms, please immediately go to the ER or call 911:</p>
            <ul class="list-disc pl-6 mb-6">
                <li>Inability to move limb</li>
                <li>Stroke</li>
                <li>Vision changes</li>
                <li>Change in speech</li>
                <li>Head injury</li>
            </ul>
            <button onclick="proceedToCheckin()" class="w-full bg-blue-600 text-white py-2 px-4 rounded hover:bg-blue-700 transition-colors">
                I Understand
            </button>
        </div>
    </div>

    <!-- Include scripts -->
    <script src="navbar.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectedHospital = sessionStorage.getItem('selectedHospital');
            const selectedOption = sessionStorage.getItem('selectedOption');
            
            if (selectedHospital && selectedOption && !document.referrer.includes('hospital-view.php')) {
                document.getElementById('hospital-input').value = selectedHospital;
                document.getElementById('option-input').value = selectedOption;
                document.getElementById('hospital-data-form').submit();
            }
        });

        function showEmergencyWarning() {
            document.getElementById('emergencyModal').classList.remove('hidden');
        }

        function proceedToCheckin() {
            document.getElementById('emergencyModal').classList.add('hidden');
            window.location.href = 'patient-checkin.php';
        }
    </script>
</body>
</html>