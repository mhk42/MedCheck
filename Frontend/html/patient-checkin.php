<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include questionnaire data
require_once 'questionnaire-steps.php';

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
$waitTime = 'N/A';

// Set hospital details if valid selection
if (!empty($selectedHospital) && !empty($selectedOption) && 
    isset($hospitals[$selectedHospital][$selectedOption])) {
    $hospitalInfo = $hospitals[$selectedHospital][$selectedOption];
    $hospitalName = $hospitalInfo['name'];
    $backgroundImage = $hospitalInfo['background'];
    $waitTime = $hospitalInfo['wait_time'];
}

// Define sample symptoms for selection
$symptoms = [
    'Fever',
    'Cough',
    'Shortness of breath',
    'Headache',
    'Chest pain',
    'Abdominal pain',
    'Nausea/Vomiting',
    'Dizziness',
    'Rash',
    'Joint pain',
    'Back pain',
    'Sore throat',
    'Ear pain',
    'Fatigue'
];

// Fetch user profile data
try {
    
    $host = "localhost";
    $username = "root";
    $password = "password"; 
    $database = "MedCheck";
    
    
    $conn = new mysqli($host, $username, $password, $database);
    
   
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
   
    $userId = $_SESSION['user_id'];
    
  
    $stmt = $conn->prepare("SELECT 
        name, date_of_birth, gender, pronouns, allergies,
        medical_history, health_issues, pregnant_nursing, wears_glasses,
        primary_insurance_provider, primary_insurance_phone, primary_policy_number, 
        primary_group_number, primary_subscriber_name,
        secondary_insurance_provider, secondary_insurance_phone, secondary_policy_number,
        secondary_group_number, secondary_subscriber_name,
        medication_names, medication_doses, medication_frequencies
        FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $userProfile = $result->fetch_assoc();
    } else {
      
        $userProfile = [
            'name' => '',
            'date_of_birth' => '',
            'gender' => '',
            'pronouns' => '',
            'allergies' => '',
            'medical_history' => '',
            'health_issues' => '',
            'pregnant_nursing' => '',
            'wears_glasses' => '',
            'primary_insurance_provider' => '',
            'primary_insurance_phone' => '',
            'primary_policy_number' => '',
            'primary_group_number' => '',
            'primary_subscriber_name' => '',
            'secondary_insurance_provider' => '',
            'secondary_insurance_phone' => '',
            'secondary_policy_number' => '',
            'secondary_group_number' => '',
            'secondary_subscriber_name' => '',
            'medication_names' => '',
            'medication_doses' => '',
            'medication_frequencies' => ''
        ];
    }
    
   
    $stmt->close();
    $conn->close();
    
} catch(Exception $e) {
    
    error_log("Database error: " . $e->getMessage());
    
    // temp data if error getting the user's data
    $userProfile = [
        'name' => '',
        'date_of_birth' => '',
        'gender' => '',
        'pronouns' => '',
        'allergies' => '',
        'medical_history' => '',
        'health_issues' => '',
        'pregnant_nursing' => '',
        'wears_glasses' => '',
        'primary_insurance_provider' => '',
        'primary_insurance_phone' => '',
        'primary_policy_number' => '',
        'primary_group_number' => '',
        'primary_subscriber_name' => '',
        'secondary_insurance_provider' => '',
        'secondary_insurance_phone' => '',
        'secondary_policy_number' => '',
        'secondary_group_number' => '',
        'secondary_subscriber_name' => '',
        'medication_names' => '',
        'medication_doses' => '',
        'medication_frequencies' => ''
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Patient Check-in - <?php echo $hospitalName; ?></title>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"
    />
    <link rel="stylesheet" href="../styles/global.css" />
    <link rel="stylesheet" href="../styles/patient-checkin.css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Add new styles for questionnaire */
        .body-location-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }

        .location-item, .issue-item {
            padding: 1rem;
            background-color: #f3f4f6;
            border-radius: 0.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .location-item:hover, .issue-item:hover {
            background-color: #e5e7eb;
        }

        .location-item.selected, .issue-item.selected {
            background-color: #3b82f6;
            color: white;
        }

        .duration-container {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
        }

        .duration-option {
            margin-bottom: 1rem;
        }

        .sub-duration {
            margin-left: 2rem;
            display: none;
        }

        .sub-duration.active {
            display: block;
        }


       
    /* Severity styles */
    .severity-container {
        padding: 2rem 0;
        display: flex;
        justify-content: space-around;
        gap: 1rem;
        max-width: 600px;
        margin: 0 auto;
    }

    .severity-item {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background-color: #f3f4f6;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 0.875rem;
        font-weight: 600;
        transition: all 0.3s ease;
        border: 2px solid transparent;
        text-align: center;
        padding: 0.5rem;
        flex-shrink: 0;
        line-height: 1.2;
    }

    .severity-item:hover {
        background-color: #e5e7eb;
    }

    .severity-item.selected {
        background-color: #34d399;
        color: white;
        border-color: #059669;
    }

    /* Add specific styling for bleeding options */
    #bleeding-severity .severity-item {
        width: 100px;
        height: 100px;
        font-size: 0.75rem;
    }

    /* Duration styles */
    .duration-container {
        width: 100%;
        background-color: #d5effe;
        max-width: 600px;
        margin: 0 auto;
        padding: 1rem;
    }

    .duration-options-row {
        display: flex;
        justify-content: center;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .duration-btn {
        padding: 0.7rem 1.7rem;
        border-radius: 9999px;
        background-color: #ffaca6;
        color: rgb(0, 0, 0);
        font-weight: 700;
        font-size: 1.02rem;
        cursor: pointer;
        transition: all 0.18s cubic-bezier(.4,0,.2,1);
        min-width: 110px;
        max-width: 220px;
        text-align: center;
        border: none;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    }

    .duration-btn:hover {
        background-color: #ef4444;
        color: rgb(0, 0, 0);
        transform: scale(1.06);
    }

    .duration-btn.selected {
        background-color: #ef4444;
        color: rgb(0, 0, 0) !important;
        transform: scale(1.06);
    }

    .main-duration {
        padding: 0.75rem;
        background-color: #d5effe;
        border-radius: 0.375rem;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        border: 1px solid #d5effe;
    }

    .main-duration:hover {
        background-color: #d5effe;
    }

    .main-duration input[type="radio"] {
        background-color: #d5effe;
        width: 1.25rem;
        height: 1.25rem;
        cursor: pointer;
    }

    .main-duration label {
        background-color: #d5effe;
        font-size: 1.1rem;
        font-weight: 500;
        cursor: pointer;
    }

    .sub-duration {
        margin-left: 2rem;
        margin-top: 0.75rem;
        display: none;
        background-color: #d5effe;
        border-radius: 0.375rem;
        padding: 0.75rem;
        border: 1px solid #d5effe;
    }

    .sub-duration.active {
        background-color: #d5effe;
        display: block;
    }

    .duration-sub-option {
        padding: 0.5rem;
        background-color: #d5effe;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .duration-sub-option:hover {
        background-color: #d5effe;
        border-radius: 0.25rem;
    }

    .duration-sub-option input[type="radio"] {
        width: 1.125rem;
        background-color: #d5effe;
        height: 1.125rem;
        cursor: pointer;
    }

    .duration-sub-option label {
        cursor: pointer;
    }

    
    .duration-sub-option input[type="radio"]:checked + label,
    .main-duration input[type="radio"]:checked + label {
        color: #2563eb;
        font-weight: 600;
    }

    .issue-item {
        padding: 1rem;
        background-color: #f3f4f6;
        border-radius: 0.5rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 2px solid transparent;
        position: relative;
    }

    .issue-item:hover {
        background-color: #e5e7eb;
        border-color: #3b82f6;
    }

    .issue-item.selected {
        background-color: #3b82f6;
        color: white;
        border-color: #2563eb;
    }

    /* Add a subtle indicator that items are selectable */
    .issue-item::before {
        content: '✓';
        position: absolute;
        top: 0.5rem;
        right: 0.5rem;
        opacity: 0;
        transition: opacity 0.2s;
    }

    .issue-item.selected::before {
        opacity: 1;
    }

    #other-location-input input {
        transition: all 0.3s ease;
    }

    #other-location-input input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
    }

    #other-location-input input::placeholder {
        color: #9CA3AF;
    }

    .custom-duration-input input[type="number"] {
        -moz-appearance: textfield;
    }

    .custom-duration-input input[type="number"]::-webkit-outer-spin-button,
    .custom-duration-input input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .custom-duration-input {
        margin-bottom: 1rem;
    }

    .custom-duration-input input {
        transition: all 0.3s ease;
    }

    .custom-duration-input input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
    }

    /* Severity Rating Styles */
    .severity-step-container .severity-level {
        width: 40px !important;
        height: 40px !important;
        border-radius: 50% !important;
        background-color: #ffaca6 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        font-size: 0.875rem !important;
        font-weight: 600 !important;
        transition: all 0.3s ease !important;
        color:rgb(0, 0, 0) !important;
        border: none !important;
        margin: 0 4px !important;
    }

    .severity-step-container .severity-level:hover {
        background-color: #ef4444!important;
        color:rgb(0, 0, 0) !important;
        transform: scale(1.08) !important;
    }

    .severity-step-container .severity-level.selected {
        background-color: #ef4444 !important;
        color:rgb(0, 0, 0) !important;
        transform: scale(1.08) !important;
    }

    /* Intensity Options (Mild/Moderate/Severe) */
    .severity-step-container .oval-option {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0.7rem 1.7rem !important;
        border-radius: 9999px !important;
        background-color: #ffaca6 !important;
        color:rgb(0, 0, 0) !important;
        font-weight: 700 !important;
        font-size: 1.02rem !important;
        cursor: pointer !important;
        transition: all 0.18s cubic-bezier(.4,0,.2,1) !important;
        margin: 0 0.5rem 0.5rem 0 !important;
        min-width: 110px !important;
        max-width: 220px !important;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04) !important;
        text-align: center !important;
        border: none !important;
    }

    .severity-step-container .oval-option:hover {
        background-color: #ef4444!important;
        color:rgb(0, 0, 0) !important;
        transform: scale(1.06) !important;
    }

    .severity-step-container .oval-option.selected {
        background-color: #ef4444 !important;
        color:rgb(0, 0, 0) !important;
        transform: scale(1.06) !important;
    }

    /* Additional Questions Options */
    .severity-step-container .question-option {
        padding: 0.75rem 1.5rem !important;
        background-color: #ffaca6 !important;
        border-radius: 9999px !important;
        text-align: center !important;
        cursor: pointer !important;
        transition: all 0.2s !important;
        font-size: 1rem !important;
        font-weight: 600 !important;
        color:rgb(0, 0, 0) !important;
        margin-bottom: 0.25rem !important;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04) !important;
        min-width: 120px !important;
        max-width: 220px !important;
        white-space: pre-line !important;
        border: none !important;
    }

    .severity-step-container .question-option:hover {
        background-color: #ef4444 !important;
        color:rgb(0, 0, 0) !important;
        transform: scale(1.06) !important;
    }

    .severity-step-container .question-option.selected {
        background-color: #ef4444!important;
        color:rgb(0, 0, 0) !important;
        transform: scale(1.06) !important;
    }

    /* Navigation Buttons */
    .next-btn, .submit-btn {
        padding: 0.7rem 2.2rem;
        border-radius: 9999px;
        background-color: #38b6ff;
        color: #fff;
        font-size: 1.08rem;
        font-weight: 700;
        border: none;
        transition: background 0.18s cubic-bezier(.4,0,.2,1), transform 0.18s cubic-bezier(.4,0,.2,1);
        box-shadow: 0 2px 8px rgba(56,182,255,0.08);
        margin: 0 0.5rem;
    }
    .next-btn:disabled, .submit-btn:disabled {
        background-color: #b6e0fa;
        color: #fff;
        cursor: not-allowed;
        opacity: 0.7;
    }
    .next-btn:hover:not(:disabled), .submit-btn:hover:not(:disabled) {
        background-color: #1e90e7;
        transform: scale(1.04);
    }

    @media (max-width: 640px) {
        .severity-level {
            width: 35px;
            height: 35px;
            font-size: 0.75rem;
        }
        
        .severity-level-container {
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.5rem;
        }
    }

    /* Add this to your existing styles */
    ::-webkit-scrollbar {
        width: 8px;
    }

    ::-webkit-scrollbar-track {
        background: #d5efff;
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
        background: #24abff;
        border-radius: 10px;
        border: 2px solid #d5efff;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #1a8edb;
    }

    /* For Firefox */
    * {
        scrollbar-width: thin;
        scrollbar-color: #24abff #d5efff;
    }

    #welcome-overlay {
        margin-top: 4.5rem;
        background: #d5efff;
        min-height: 350px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 100%;
    }
    #welcome-overlay .text-center {
        margin-top: 3rem;
        margin-bottom: 2rem;
    }
    #welcome-overlay h2 {
        font-size: 1.5rem;
        font-weight: bold;
        margin-bottom: 1rem;
        margin-left: 7rem;
    }
    #welcome-overlay p {
        font-size: 1.125rem;
        margin-bottom: 2rem;
        max-width: 600px;
    }
    #welcome-continue-btn {
    padding-left: 2rem;
    padding-right: 2rem;
    padding-top: 0.5rem;
    padding-bottom: 0.5rem;
    border-radius: 9999px; /* Fully rounded for oval shape */
    background-color: #0ea5e9;
    color: #fff;
    transition: background 0.2s;
    border: none;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
}

    #welcome-continue-btn:hover {
        background-color: #0369a1;
    }

    /* Add new styles for question options */
    .question-options {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 0.5rem;
        margin-top: 0.5rem;
    }

    .question-option {
        padding: 0.75rem;
        background-color: #f3f4f6;
        border-radius: 0.375rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        border: 2px solid transparent;
    }

    .question-option:hover {
        background-color: #e5e7eb;
        border-color: #3b82f6;
    }

    .question-option.selected {
        background-color: #3b82f6;
        color: white;
        border-color: #2563eb;
    }

    .question-item {
        margin-bottom: 1.5rem;
        padding: 1rem;
        background-color: white;
        border-radius: 0.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .question-item label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: #374151;
    }

    /* --- Polished Severity Step Styling --- */
    .severity-step-container {
        background: #d5effe;
        border-radius: 1.25rem;
        box-shadow: 0 4px 32px rgba(0,0,0,0.08);
        max-width: 700px;
        margin: 2.5rem auto 0 auto;
        padding: 2.5rem 2rem 2rem 2rem;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .severity-step-container h3 {
        color: #1e3a8a;
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 1.2rem;
        text-align: center;
    }
    .severity-rating-container,
    .severity-intensity-container,
    .severity-questions-container {
        width: 100%;
        margin-bottom: 2.2rem;
        background: none;
        box-shadow: none;
        padding: 0;
        border-radius: 0;
    }
    .severity-level-container {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.7rem;
        padding: 0.5rem 0 0.5rem 0;
    }
    .severity-level {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background-color: #ffaca6;
        color:rgb(0, 0, 0);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 1.05rem;
        font-weight: 700;
        border: 2px solid transparent;
        transition: all 0.18s cubic-bezier(.4,0,.2,1);
        box-shadow: 0 1px 4px rgba(0,0,0,0.04);
    }
    .severity-level:hover,
    .severity-level.selected {
        background-color: #ef4444;
        color: #fff;
        border-color: #e85d04;
        transform: scale(1.08);
    }
    .severity-intensity-container .grid {
        display: flex;
        justify-content: center;
        gap: 1.1rem;
    }
    .intensity-option {
        width: 38px;
        height: 38px;
        padding: 0 !important;
        background-color: #ffaca6;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 0 !important;
    }
    .question-item {
        margin-bottom: 2.2rem !important;
        padding: 0 !important;
        background: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
    }
    .question-item label {
        display: block;
        margin-bottom: 0.8rem;
        font-weight: 700;
        color:rgb(0, 0, 0);
        font-size: 1.08rem;
        text-align: center;
    }
    .question-options {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 0.7rem !important;
        margin-top: 0.2rem !important;
        justify-content: center !important;
        max-width: 600px;
        margin-left: auto !important;
        margin-right: auto !important;
    }
    .question-option {
        padding: 0.7rem 1.5rem !important;
        background-color: #ffaca6 !important;
        border-radius: 9999px !important;
        text-align: center !important;
        cursor: pointer !important;
        transition: all 0.18s cubic-bezier(.4,0,.2,1) !important;
        border: 2px solid transparent !important;
        font-size: 1.02rem !important;
        font-weight: 700 !important;
        color:rgb(0, 0, 0) !important;
        margin-bottom: 0.15rem !important;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04) !important;
        min-width: 110px;
        max-width: 220px;
        white-space: pre-line;
    }
    .question-option:hover,
    .question-option.selected {
        background-color: #ef4444!important;
        color: #fff !important;
        border-color: #e85d04 !important;
        transform: scale(1.06);
    }
    /* Oval option style for Mild/Moderate/Severe and Additional Questions */
    .oval-option {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.7rem 1.7rem;
        border-radius: 9999px;
        background-color: #ffaca6;
        color:rgb(0, 0, 0);
        font-weight: 700;
        font-size: 1.02rem;
        border: 2px solid transparent;
        cursor: pointer;
        transition: background 0.18s, color 0.18s, border 0.18s, transform 0.18s;
        margin: 0 0.5rem 0.5rem 0;
        min-width: 110px;
        max-width: 220px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        text-align: center;
    }
    .oval-option:hover,
    .oval-option.selected {
        background-color: #ef4444;
        color: #fff;
        border-color: #e85d04;
        transform: scale(1.06);
    }
    /* Navigation Buttons */
    .next-btn, .submit-btn {
        padding: 0.7rem 2.2rem;
        border-radius: 9999px;
        background-color: #38b6ff;
        color: #fff;
        font-size: 1.08rem;
        font-weight: 700;
        border: none;
        transition: background 0.18s cubic-bezier(.4,0,.2,1), transform 0.18s cubic-bezier(.4,0,.2,1);
        box-shadow: 0 2px 8px rgba(56,182,255,0.08);
        margin: 0 0.5rem;
    }
    .next-btn:disabled, .submit-btn:disabled {
        background-color: #b6e0fa;
        color: #fff;
        cursor: not-allowed;
        opacity: 0.7;
    }
    .next-btn:hover:not(:disabled), .submit-btn:hover:not(:disabled) {
        background-color: #1e90e7;
        transform: scale(1.04);
    }
    </style>
</head>
<body class="bg-gradient-to-r from-blue-50 to-blue-50">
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

    <!-- Welcome Overlay -->
    <div id="welcome-overlay">
        <div class="text-center mt-12 mb-8">
            <h2 class="text-2xl font-bold mb-4">Welcome to our Check-in process!</h2>
            <p class="text-lg mb-8">
                Please fill out the following survey so we can determine how long your wait may be. Please answer as accurately as possible.
            </p>
            <button id="welcome-continue-btn" class="px-6 py-2 rounded bg-sky-500 text-white hover:bg-sky-600 transition">Continue</button>
        </div>
    </div>

    <!-- Multi-step Form Container -->
    <div class="max-w-4xl mx-auto mt-8 px-4 form-container" id="form-container" style="display:none;">
        <!-- Step 1: Body Location -->
        <section id="step-location" class="checkin-step active">
            <div class="flex flex-col items-center justify-center">
                <h2 class="text-3xl font-bold text-gray-800 mb-8">Where is the issue located?</h2>
                <div class="body-location-container">
                    <?php foreach ($bodyLocations as $location): ?>
                        <div class="location-item" id="location-<?php echo $location; ?>" 
                             onclick="selectLocation('<?php echo $location; ?>')">
                            <?php echo ucfirst(str_replace('_', ' ', $location)); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <!-- Add this new div for the "Other" input field -->
                <div id="other-location-input" class="mt-4 w-full max-w-md" style="display: none;">
                    <input type="text" 
                           id="other-location-text" 
                           placeholder="Please specify the location"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           onkeyup="validateOtherLocation(this.value)">
                </div>
                <!-- Spacer to separate Next button from options -->
                <div style="height: 2.5rem;"></div>
                <button id="next-btn-1" class="next-btn" disabled onclick="nextStep(1, 2)">
                    Next
                </button>
            </div>
        </section>

        <!-- Step 2: Issue Type -->
        <section id="step-issue" class="checkin-step">
            <div class="flex flex-col items-center justify-center">
                <h2 class="text-3xl font-bold text-gray-800 mb-8">What type of issue are you experiencing?</h2>
                <div class="issue-container grid grid-cols-2 gap-4">
                    <?php foreach ($issueTypes as $issue): ?>
                        <div class="issue-item" id="issue-<?php echo $issue['name']; ?>" 
                             onclick="selectIssue('<?php echo $issue['name']; ?>', <?php echo $issue['base_priority']; ?>)">
                            <?php echo ucfirst(str_replace('_', ' ', $issue['name'])); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="flex justify-between w-full max-w-md mt-8">
                    <button class="next-btn bg-gray-500" onclick="nextStep(2, 1)">
                        Back
                    </button>
                    <button id="next-btn-2" class="next-btn" disabled onclick="nextStep(2, 3)">
                        Next
                    </button>
                </div>
            </div>
        </section>

        <!-- Step 3: Severity -->
        <section id="step-severity" class="checkin-step">
            <div class="severity-step-container">
                <h2 class="text-3xl font-bold text-gray-800 mb-8" style="color: #1f2937 !important;">How severe is your condition?</h2>
                
                <!-- Severity Rating -->
                <div class="severity-rating-container w-full max-w-2xl mb-8">
                <h4 class="text-xl font-semibold text-black-700 mb-4 mt-4" id="severity-question"></h4>
                    <div class="severity-level-container flex justify-between max-w-2xl mx-auto w-full">
                        <?php for ($i = 0; $i <= 10; $i++): ?>
                            <div class="severity-level" id="severity-<?php echo $i; ?>" 
                                 onclick="selectSeverityLevel(<?php echo $i; ?>)">
                                <?php echo $i; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Severity Intensity -->
                <div class="severity-intensity-container w-full max-w-2xl mb-8">
                    <h4 class="text-xl font-semibold text-black-700 mb-4" id="intensity-question"></h4>
                    <div class="grid grid-cols-3 gap-4">
                        <button type="button" class="oval-option" id="intensity-mild" onclick="selectIntensity('mild')">Mild</button>
                        <button type="button" class="oval-option" id="intensity-moderate" onclick="selectIntensity('moderate')">Moderate</button>
                        <button type="button" class="oval-option" id="intensity-severe" onclick="selectIntensity('severe')">Severe</button>
                    </div>
                </div>

                <!-- Additional Questions -->
                <div class="severity-questions-container w-full max-w-2xl mb-8">
                    <h4 class="text-xl font-semibold text-black-700 mb-4">Additional Questions</h4>
                    <div id="severity-questions" class="space-y-4">
                        <!-- Questions will be dynamically inserted here -->
                    </div>
                </div>

                <div class="flex justify-between w-full max-w-md mt-8">
                    <button class="next-btn bg-gray-500" onclick="nextStep(3, 2)">
                        Back
                    </button>
                    <button id="next-btn-3" class="next-btn" disabled onclick="nextStep(3, 4)">
                        Next
                    </button>
                </div>
            </div>
        </section>

        <!-- Step 4: Duration -->
        <section id="step-duration" class="checkin-step">
            <div class="flex flex-col items-center justify-center">
                <h2 class="text-3xl font-bold text-gray-800 mb-8">How long have you had this condition?</h2>
                <div class="duration-container">
                    <div class="duration-options-row" id="main-duration-row">
                        <div class="duration-btn" id="main-less" onclick="selectMainDuration('less')">Less than 1 day</div>
                        <div class="duration-btn" id="main-more" onclick="selectMainDuration('more')">More than 1 day</div>
                    </div>
                    <div class="duration-options-row" id="sub-less-row" style="display:none;">
                        <?php foreach ($durationOptions['less_than_1_day'] as $option): ?>
                            <div class="duration-btn" id="duration-less-<?php echo $option; ?>" onclick="selectSubDuration('less', '<?php echo $option; ?>')">
                                <?php echo ucfirst(str_replace('_', ' ', $option)); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="duration-options-row" id="sub-more-row" style="display:none;">
                        <?php foreach ($durationOptions['more_than_1_day'] as $option): ?>
                            <div class="duration-btn" id="duration-more-<?php echo $option; ?>" onclick="selectSubDuration('more', '<?php echo $option; ?>')">
                                <?php echo ucfirst(str_replace('_', ' ', $option)); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="flex justify-between w-full max-w-md mt-8">
                    <button class="next-btn bg-gray-500" onclick="durationBack(event)">
                        Back
                    </button>
                    <button id="next-btn-4" class="next-btn" disabled onclick="nextStep(4, 5)">
                        Next
                    </button>
                </div>
            </div>
        </section>

        <!-- Step 5: Summary -->
        <section id="step-summary" class="checkin-step">
            <div class="flex flex-col items-center justify-center">
                <h2 class="text-3xl font-bold text-gray-800 mb-8">Check-in Summary</h2>
                
                <!-- Add this new recommendation banner -->
                <div id="recommendation-banner" class="hidden w-full mb-8">
                    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-info-circle text-yellow-400"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-yellow-700">
                                    Based on your symptoms, you may want to consider visiting an urgent care facility or your primary care physician instead. These facilities can provide appropriate care for your condition, often with shorter wait times and lower costs.
                                </p>
                                <div class="mt-4">
                                    <a href="urgent_care.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-yellow-600 hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                                        <i class="fas fa-hospital mr-2"></i>
                                        Find Urgent Care
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Add emergency banner for high-priority patients -->
                <div id="emergency-banner" class="hidden w-full mb-8">
                    <div class="bg-red-50 border-l-4 border-red-500 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-triangle text-red-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-red-700 font-bold">
                                    <strong>EMERGENCY WARNING:</strong> Based on your symptoms, you should go to the nearest Emergency Room immediately or call 911. Your condition may be life-threatening and requires immediate medical attention.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Medical Concern Title and Card -->
                <div class="flex flex-col w-full mb-1">
                    <div class="summary-section-title" style="margin-left: 8px; margin-bottom: 2px;">Medical Concern</div>
                    <hr class="summary-section-divider">
                </div>
                <div class="summary-section w-full mb-8">
                    <div class="flex flex-col gap-3 p-2">
                        <div class="summary-row">
                            <span class="summary-label">Locations & Symptoms:</span>
                            <span id="summary-location" class="summary-pill ml-2"></span>
                            <span id="summary-issue" class="summary-pill ml-2"></span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Duration:</span>
                            <span id="summary-duration" class="summary-pill ml-2"></span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Severity:</span>
                            <span id="summary-severity"></span>
                        </div>
                    </div>
                </div>

                <!-- Patient Information Title and Card -->
                <div class="flex flex-col w-full mb-1">
                    <div class="summary-section-title" style="margin-left: 8px; margin-bottom: 2px;">Patient Information</div>
                    <hr class="summary-section-divider">
                </div>
                <div class="summary-section w-full mb-8">
                    <div class="summary-grid grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="summary-row">
                            <span class="summary-label">Name:</span>
                            <span id="summary-name" class="summary-value"><?php echo isset($userProfile['name']) ? $userProfile['name'] : 'Not provided'; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Date of Birth:</span>
                            <span id="summary-dob" class="summary-value"><?php echo isset($userProfile['date_of_birth']) ? $userProfile['date_of_birth'] : 'Not provided'; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Gender:</span>
                            <span id="summary-gender" class="summary-value"><?php echo isset($userProfile['gender']) ? $userProfile['gender'] : 'Not provided'; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Pronouns:</span>
                            <span id="summary-pronouns" class="summary-value"><?php echo isset($userProfile['pronouns']) ? $userProfile['pronouns'] : 'Not provided'; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Medical History Title and Card -->
                <div class="flex flex-col w-full mb-1">
                    <div class="summary-section-title" style="margin-left: 8px; margin-bottom: 2px;">Medical History</div>
                    <hr class="summary-section-divider">
                </div>
                <div class="summary-section w-full mb-8">
                    <div class="summary-grid grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="summary-row">
                            <span class="summary-label">Allergies:</span>
                            <span class="summary-value"><?php echo isset($userProfile['allergies']) ? htmlspecialchars($userProfile['allergies']) : 'None'; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Medical History:</span>
                            <span class="summary-value"><?php echo isset($userProfile['medical_history']) ? htmlspecialchars($userProfile['medical_history']) : 'None'; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Health Issues:</span>
                            <span class="summary-value"><?php echo isset($userProfile['health_issues']) ? htmlspecialchars($userProfile['health_issues']) : 'None'; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Pregnant/Nursing:</span>
                            <span class="summary-value"><?php echo isset($userProfile['pregnant_nursing']) ? htmlspecialchars($userProfile['pregnant_nursing']) : 'No'; ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Wears Glasses:</span>
                            <span class="summary-value"><?php echo isset($userProfile['wears_glasses']) ? htmlspecialchars($userProfile['wears_glasses']) : 'No'; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Current Medications Title and Card -->
                <div class="flex flex-col w-full mb-1">
                    <div class="summary-section-title" style="margin-left: 8px; margin-bottom: 2px;">Current Medications</div>
                    <hr class="summary-section-divider">
                </div>
                <div class="summary-section w-full mb-8">
                    <div class="summary-grid grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php
                        $medicationNames = explode(',', $userProfile['medication_names'] ?? '');
                        $medicationDoses = explode(',', $userProfile['medication_doses'] ?? '');
                        $medicationFrequencies = explode(',', $userProfile['medication_frequencies'] ?? '');
                        
                        if (!empty($medicationNames[0])) {
                            for ($i = 0; $i < count($medicationNames); $i++) {
                                echo '<div class="summary-row">';
                                echo '<span class="summary-label">' . htmlspecialchars($medicationNames[$i]) . ':</span>';
                                echo '<span class="summary-value">' . htmlspecialchars($medicationDoses[$i] ?? '') . ' - ' . htmlspecialchars($medicationFrequencies[$i] ?? '') . '</span>';
                                echo '</div>';
                            }
                        } else {
                            echo '<div class="summary-row w-full">';
                            echo '<span class="summary-value italic text-black-500">No medications added</span>';
                            echo '</div>';
                        }
                        ?>
                    </div>
                </div>

                <!-- Insurance Details Title and Card -->
                <div class="flex flex-col w-full mb-1">
                    <div class="summary-section-title" style="margin-left: 8px; margin-bottom: 2px;">Insurance Details</div>
                    <hr class="summary-section-divider">
                </div>
                <div class="summary-section w-full mb-8">
                    
                  
                    <!-- Primary Insurance -->
                    <div class="mb-6">
                        <h4 class="text-lg font-medium text-gray-700 mb-3">Primary Insurance</h4>
                        <div class="summary-grid grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="summary-row">
                                <span class="summary-label">Provider:</span>
                                <span class="summary-value"><?php echo isset($userProfile['primary_insurance_provider']) ? htmlspecialchars($userProfile['primary_insurance_provider']) : 'Not provided'; ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Phone:</span>
                                <span class="summary-value"><?php echo isset($userProfile['primary_insurance_phone']) ? htmlspecialchars($userProfile['primary_insurance_phone']) : 'Not provided'; ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Policy Number:</span>
                                <span class="summary-value"><?php echo isset($userProfile['primary_policy_number']) ? htmlspecialchars($userProfile['primary_policy_number']) : 'Not provided'; ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Group Number:</span>
                                <span class="summary-value"><?php echo isset($userProfile['primary_group_number']) ? htmlspecialchars($userProfile['primary_group_number']) : 'Not provided'; ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Subscriber Name:</span>
                                <span class="summary-value"><?php echo isset($userProfile['primary_subscriber_name']) ? htmlspecialchars($userProfile['primary_subscriber_name']) : 'Not provided'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Secondary Insurance -->
                    <?php if (!empty($userProfile['secondary_insurance_provider'])): ?>
                    <div>
                        <h4 class="text-lg font-medium text-gray-700 mb-3">Secondary Insurance</h4>
                        <div class="summary-grid grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="summary-row">
                                <span class="summary-label">Provider:</span>
                                <span class="summary-value"><?php echo htmlspecialchars($userProfile['secondary_insurance_provider']); ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Phone:</span>
                                <span class="summary-value"><?php echo htmlspecialchars($userProfile['secondary_insurance_phone']); ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Policy Number:</span>
                                <span class="summary-value"><?php echo htmlspecialchars($userProfile['secondary_policy_number']); ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Group Number:</span>
                                <span class="summary-value"><?php echo htmlspecialchars($userProfile['secondary_group_number']); ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Subscriber Name:</span>
                                <span class="summary-value"><?php echo htmlspecialchars($userProfile['secondary_subscriber_name']); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Navigation Buttons -->
                <div class="flex justify-between w-full max-w-md mt-8">
                    <button class="next-btn bg-gray-500" onclick="nextStep(5, 4)">
                        Back
                    </button>
                    <button id="submit-btn" class="submit-btn" onclick="submitCheckin()">
                        Complete Check-in
                    </button>
                </div>
            </div>
        </section>
    </div>

    <!-- Progress Bar -->
    <div id="progress-bar-container" class="w-full bg-transparent z-50" style="padding: 0 0 18px 0; display:none;">
        <div class="w-full max-w-3xl mx-auto px-4">
            <div class="flex justify-between mb-2">
                <span class="text-sm font-medium" id="step-label" style="color: #111;">Step 1 of 5: Location</span>
                <span class="text-sm font-medium" style="color: #111;"><span id="progress-percentage">20</span>% Complete</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2.5">
                <div class="bg-blue-600 h-2.5 rounded-full w-1/5" id="progress-bar"></div>
            </div>
        </div>
    </div>

    <!-- Include scripts -->
    <script src="navbar.js"></script>
    <script>
        let selectedLocation = null;
        let otherLocationText = '';
        let selectedIssues = new Map(); // Will store issue name -> priority pairs
        let selectedSeverity = {
            rating: null,
            intensity: null,
            questions: {}
        };
        let selectedMainDuration = null;
        let selectedSubDuration = null;

        function selectLocation(location) {
            document.querySelectorAll('.location-item').forEach(item => {
                item.classList.remove('selected');
            });
            document.getElementById(`location-${location}`).classList.add('selected');
            selectedLocation = location;
            
            // Show/hide the "Other" input field
            const otherInput = document.getElementById('other-location-input');
            if (location === 'other') {
                otherInput.style.display = 'block';
                document.getElementById('next-btn-1').disabled = true;
                // If there was previous text, restore it
                if (otherLocationText) {
                    document.getElementById('other-location-text').value = otherLocationText;
                    validateOtherLocation(otherLocationText);
                }
            } else {
                otherInput.style.display = 'none';
                document.getElementById('next-btn-1').disabled = false;
            }
        }

        function validateOtherLocation(value) {
            otherLocationText = value.trim();
            document.getElementById('next-btn-1').disabled = otherLocationText.length < 3;
        }

        function selectIssue(issue, basePriority) {
            const issueElement = document.getElementById(`issue-${issue}`);
            
            if (issueElement.classList.contains('selected')) {
                // If already selected, unselect it
                issueElement.classList.remove('selected');
                selectedIssues.delete(issue);
            } else {
                // Select the new issue
                issueElement.classList.add('selected');
                // Store the base priority and issue name
                selectedIssues.set(issue, {
                    basePriority: parseInt(basePriority),
                    adjustedPriority: parseInt(basePriority)
                });
            }
            
            document.getElementById('next-btn-2').disabled = selectedIssues.size === 0;
            updateSeverityOptions();
        }

        function updateSeverityOptions() {
            // Reset any previously selected severity
            document.querySelectorAll('.severity-level').forEach(item => {
                item.classList.remove('selected');
            });
            document.querySelectorAll('.oval-option').forEach(item => {
                item.classList.remove('selected');
            });
            
            // Get the severity questions
            const severityQuestions = <?php echo json_encode($severityQuestions); ?>;
            let questions;
            
            // If multiple issues are selected, use default questions
            if (selectedIssues.size > 1) {
                questions = severityQuestions['default'];
                // Reset questions when switching to multiple issues
                selectedSeverity = {
                    rating: null,
                    intensity: null,
                    questions: {}
                };
            } else {
                // If only one issue is selected, use its specific questions
                const firstIssue = Array.from(selectedIssues.keys())[0];
                questions = severityQuestions[firstIssue] || severityQuestions['default'];
                
                // Only preserve questions if they match the current issue's questions
                const currentQuestions = questions.questions.map(q => q.text);
                const preservedQuestions = {};
                
                Object.entries(selectedSeverity.questions || {}).forEach(([index, answer]) => {
                    const questionIndex = parseInt(index);
                    if (questionIndex < currentQuestions.length) {
                        // Check if the question text matches
                        const currentQuestion = currentQuestions[questionIndex];
                        const previousQuestion = severityQuestions[firstIssue]?.questions[questionIndex]?.text;
                        if (currentQuestion === previousQuestion) {
                            preservedQuestions[index] = answer;
                        }
                    }
                });
                
                selectedSeverity = {
                    rating: null,
                    intensity: null,
                    questions: preservedQuestions
                };
            }
            
            document.getElementById('next-btn-3').disabled = true;
            
            // Update rating question
            document.getElementById('severity-question').textContent = questions.rating;
            document.getElementById('intensity-question').textContent = questions.intensity;
            
            // Update additional questions
            const questionsContainer = document.getElementById('severity-questions');
            questionsContainer.innerHTML = '';
            
            questions.questions.forEach((question, index) => {
                const questionDiv = document.createElement('div');
                questionDiv.className = 'question-item';
                
                // Create the question label
                const label = document.createElement('label');
                label.textContent = question.text;
                questionDiv.appendChild(label);
                
                // Create options container
                const optionsDiv = document.createElement('div');
                optionsDiv.className = 'question-options';
                
                // Create options
                question.options.forEach(option => {
                    const optionButton = document.createElement('button');
                    optionButton.type = 'button';
                    optionButton.className = 'oval-option';
                    optionButton.textContent = option;
                    // Check if this option was previously selected and matches the current question
                    if (selectedSeverity.questions[index] === option) {
                        optionButton.classList.add('selected');
                    }
                    optionButton.onclick = () => selectQuestionOption(index, option);
                    optionsDiv.appendChild(optionButton);
                });
                
                questionDiv.appendChild(optionsDiv);
                questionsContainer.appendChild(questionDiv);
            });
        }

        function selectQuestionOption(questionIndex, option) {
            // Remove selected class from all options in this question
            const questionDiv = document.getElementById('severity-questions').children[questionIndex];
            questionDiv.querySelectorAll('.oval-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            const selectedOption = Array.from(questionDiv.querySelectorAll('.oval-option'))
                .find(opt => opt.textContent === option);
            selectedOption.classList.add('selected');
            
            // Update the selected answer
            selectedSeverity.questions[questionIndex] = option;
            validateSeverity();
        }

        function selectIntensity(intensity) {
            // Only reset other intensity options, not all oval options
            document.querySelectorAll('#intensity-mild, #intensity-moderate, #intensity-severe').forEach(option => {
                option.classList.remove('selected');
            });
            document.getElementById(`intensity-${intensity}`).classList.add('selected');
            selectedSeverity.intensity = intensity;
            validateSeverity();
        }

        function updateSeverityValue() {
            const slider = document.getElementById('severity-slider');
            const value = document.getElementById('severity-value');
            value.textContent = slider.value;
            selectedSeverity.rating = parseInt(slider.value);
            validateSeverity();
        }

        function validateSeverity() {
            const isValid = selectedSeverity.rating !== null && 
                           selectedSeverity.intensity !== null && 
                           Object.keys(selectedSeverity.questions).length > 0;
            document.getElementById('next-btn-3').disabled = !isValid;
        }

        function selectMainDuration(type) {
            document.getElementById('main-less').classList.remove('selected');
            document.getElementById('main-more').classList.remove('selected');
            document.getElementById('main-' + type).classList.add('selected');
            selectedMainDuration = type;
            selectedSubDuration = null;
            // Hide main options
            document.getElementById('main-duration-row').style.display = 'none';
            // Hide all sub-rows
            document.getElementById('sub-less-row').style.display = 'none';
            document.getElementById('sub-more-row').style.display = 'none';
            // Show the relevant sub-row
            if (type === 'less') {
                document.getElementById('sub-less-row').style.display = 'flex';
            } else {
                document.getElementById('sub-more-row').style.display = 'flex';
            }
            document.querySelectorAll('.duration-options-row .duration-btn').forEach(btn => btn.classList.remove('selected'));
            document.getElementById('next-btn-4').disabled = true;
        }

        function selectSubDuration(type, option) {
            // Remove previous sub selections
            document.querySelectorAll('#sub-' + type + '-row .duration-btn').forEach(btn => btn.classList.remove('selected'));
            document.getElementById('duration-' + type + '-' + option).classList.add('selected');
            selectedSubDuration = option;
            selectedDuration = option;
            document.getElementById('next-btn-4').disabled = false;
        }

        function durationBack(event) {
            event.preventDefault();
            // If sub options are showing, go back to main options
            if (selectedMainDuration !== null) {
                document.getElementById('main-duration-row').style.display = 'flex';
                document.getElementById('sub-less-row').style.display = 'none';
                document.getElementById('sub-more-row').style.display = 'none';
                document.getElementById('main-less').classList.remove('selected');
                document.getElementById('main-more').classList.remove('selected');
                selectedMainDuration = null;
                selectedSubDuration = null;
                selectedDuration = null;
                document.getElementById('next-btn-4').disabled = true;
            } else {
                // Otherwise, go to previous step
                nextStep(4, 3);
            }
        }

        function nextStep(currentStep, nextStep) {
            const steps = ['location', 'issue', 'severity', 'duration', 'summary'];
            
            // Hide all steps first
            steps.forEach(step => {
                document.getElementById(`step-${step}`).classList.remove('active');
            });
            
            // Force scroll to top before showing the new step
            document.body.scrollTop = 0; // For Safari
            document.documentElement.scrollTop = 0; // For Chrome, Firefox, IE and Opera
            
            // Show the new step
            document.getElementById(`step-${steps[nextStep-1]}`).classList.add('active');
            
            // Update progress indicators
            const progress = (nextStep * 20);
            document.getElementById('progress-bar').style.width = `${progress}%`;
            document.getElementById('progress-percentage').textContent = progress;
            document.getElementById('step-label').textContent = `Step ${nextStep} of 5: ${steps[nextStep-1].charAt(0).toUpperCase() + steps[nextStep-1].slice(1)}`;
            
            if (nextStep === 5) {
                updateSummary();
            }
            
            // Try scrolling again after everything is updated
            setTimeout(() => {
                document.body.scrollTop = 0;
                document.documentElement.scrollTop = 0;
                window.scrollTo(0, 0);
            }, 100);
        }

        function updateSummary() {
            const formatText = (text) => {
                if (!text) return 'Not specified';
                return text
                    .split('_')
                    .map(word => word.charAt(0).toUpperCase() + word.slice(1))
                    .join(' ');
            };

            // Get the minimum adjusted priority from selected issues
            const minPriority = Math.min(...Array.from(selectedIssues.values()).map(v => v.adjustedPriority));
            
            // Show/hide recommendation banners based on priority
            const recommendationBanner = document.getElementById('recommendation-banner');
            const emergencyBanner = document.getElementById('emergency-banner');
            
            if (minPriority === 5) {
                // Low priority - show urgent care recommendation
                recommendationBanner.classList.remove('hidden');
                emergencyBanner.classList.add('hidden');
            } else if (minPriority === 1) {
                // High priority - show emergency warning
                recommendationBanner.classList.add('hidden');
                emergencyBanner.classList.remove('hidden');
            } else {
                // Medium priority - hide both banners
                recommendationBanner.classList.add('hidden');
                emergencyBanner.classList.add('hidden');
            }

            // Update location display
            if (selectedLocation === 'other') {
                document.getElementById('summary-location').textContent = otherLocationText;
            } else {
                document.getElementById('summary-location').textContent = formatText(selectedLocation);
            }
            
            // Format multiple issues for display
            const issuesList = Array.from(selectedIssues.keys())
                .map(issue => formatText(issue))
                .join(', ');
            document.getElementById('summary-issue').textContent = issuesList || 'Not specified';
            
            // Update severity display
            document.getElementById('summary-severity').innerHTML =
                (selectedSeverity.rating !== null ? `<span class='summary-pill'>${selectedSeverity.rating}</span>` : '') +
                (selectedSeverity.intensity ? `<span class='summary-pill'>${selectedSeverity.intensity.charAt(0).toUpperCase() + selectedSeverity.intensity.slice(1)}</span>` : '') +
                (selectedSeverity.questions ? Object.values(selectedSeverity.questions).map(q => q ? `<span class='summary-pill'>${q}</span>` : '').join('') : '');
            
            document.getElementById('summary-duration').textContent = formatText(selectedDuration);
        }

        function submitCheckin() {
            const formData = new FormData();
            formData.append('location', selectedLocation === 'other' ? otherLocationText : selectedLocation);
            formData.append('issues', JSON.stringify(Array.from(selectedIssues.keys())));
            // Use the minimum adjusted priority
            formData.append('priority', Math.min(...Array.from(selectedIssues.values()).map(v => v.adjustedPriority)));
            formData.append('severity', JSON.stringify(selectedSeverity));
            formData.append('duration', selectedDuration);
            formData.append('hospital_name', '<?php echo $hospitalName; ?>');

            // Add console.log for debugging
            console.log('Submitting check-in:', {
                location: selectedLocation === 'other' ? otherLocationText : selectedLocation,
                issues: Array.from(selectedIssues.keys()),
                priority: Math.min(...Array.from(selectedIssues.values()).map(v => v.adjustedPriority)),
                severity: selectedSeverity,
                duration: selectedDuration
            });

            fetch('process-checkin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'hospital-view-confirmed.php';
                } else {
                    alert('Error submitting check-in. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error submitting check-in. Please try again.');
            });
        }

        function selectSeverityLevel(level) {
            document.querySelectorAll('.severity-level').forEach(item => {
                item.classList.remove('selected');
            });
            document.getElementById(`severity-${level}`).classList.add('selected');
            selectedSeverity.rating = level;
            validateSeverity();
        }

        // Initialize form on page load
        document.addEventListener('DOMContentLoaded', function() {
            const selectedHospital = sessionStorage.getItem('selectedHospital');
            const selectedOption = sessionStorage.getItem('selectedOption');
            
            if (selectedHospital && selectedOption && !document.referrer.includes('patient-checkin.php')) {
                document.getElementById('hospital-input').value = selectedHospital;
                document.getElementById('option-input').value = selectedOption;
                document.getElementById('hospital-data-form').submit();
            }
            
            window.scrollTo(0, 0);

            // Welcome overlay logic
            const welcomeOverlay = document.getElementById('welcome-overlay');
            const formContainer = document.getElementById('form-container');
            const progressBar = document.getElementById('progress-bar-container');
            const continueBtn = document.getElementById('welcome-continue-btn');

            continueBtn.addEventListener('click', function() {
                welcomeOverlay.style.display = 'none';
                formContainer.style.display = '';
                progressBar.style.display = '';
                window.scrollTo(0, 0);
            });
        });
    </script>
</body>
</html>