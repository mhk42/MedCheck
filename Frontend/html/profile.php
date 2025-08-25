<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = 'localhost';
$db = 'MedCheck';
$user = 'root';
$pass = 'password';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// Fetch user data
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Check if user's date of birth is not set (new user)
$isNewUser = empty($user['date_of_birth']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $section = $_POST['section']; 

   
    switch ($section) {
        case 'personal_info':
            $name = $_POST['name'] ?? '';
            $date_of_birth = $_POST['date_of_birth'] ?? '';
            $address = $_POST['address'] ?? '';
            $phone_number = $_POST['phone_number'] ?? '';
            $gender = $_POST['gender'] ?? '';
            $pronouns = $_POST['pronouns'] ?? '';
            $update_sql = "UPDATE users SET name = ?, date_of_birth = ?, address = ?, phone_number = ?, gender = ?, pronouns = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ssssssi", $name, $date_of_birth, $address, $phone_number, $gender, $pronouns, $user_id);
            break;

        case 'health_history':
            $allergies = $_POST['allergies'] ?? '';
            $medical_history = $_POST['medical_history'] ?? '';
            $pregnant_nursing = $_POST['pregnant_nursing'] ?? '';
            $wears_glasses = $_POST['wears_glasses'] ?? '';
            $health_issues = isset($_POST['health_issues']) ? implode(',', $_POST['health_issues']) : '';
            
            $update_sql = "UPDATE users SET 
                allergies = ?, 
                medical_history = ?,
                pregnant_nursing = ?,
                wears_glasses = ?,
                health_issues = ?
                WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sssssi", 
                $allergies,
                $medical_history,
                $pregnant_nursing,
                $wears_glasses,
                $health_issues,
                $user_id
            );
            break;

        case 'insurance_info':
            try {
                $primary_insurance_provider = $_POST['primary_insurance_provider'] ?? '';
                $primary_insurance_phone = $_POST['primary_insurance_phone'] ?? '';
                $primary_policy_number = $_POST['primary_policy_number'] ?? '';
                $primary_group_number = $_POST['primary_group_number'] ?? '';
                $primary_subscriber_name = $_POST['primary_subscriber_name'] ?? '';
                
                $secondary_insurance_provider = $_POST['secondary_insurance_provider'] ?? '';
                $secondary_insurance_phone = $_POST['secondary_insurance_phone'] ?? '';
                $secondary_policy_number = $_POST['secondary_policy_number'] ?? '';
                $secondary_group_number = $_POST['secondary_group_number'] ?? '';
                $secondary_subscriber_name = $_POST['secondary_subscriber_name'] ?? '';
                
                $update_sql = "UPDATE users SET 
                    primary_insurance_provider = ?,
                    primary_insurance_phone = ?,
                    primary_policy_number = ?,
                    primary_group_number = ?,
                    primary_subscriber_name = ?,
                    secondary_insurance_provider = ?,
                    secondary_insurance_phone = ?,
                    secondary_policy_number = ?,
                    secondary_group_number = ?,
                    secondary_subscriber_name = ?
                    WHERE id = ?";
                
                $update_stmt = $conn->prepare($update_sql);
                if (!$update_stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                
                $update_stmt->bind_param("ssssssssssi", 
                    $primary_insurance_provider,
                    $primary_insurance_phone,
                    $primary_policy_number,
                    $primary_group_number,
                    $primary_subscriber_name,
                    $secondary_insurance_provider,
                    $secondary_insurance_phone,
                    $secondary_policy_number,
                    $secondary_group_number,
                    $secondary_subscriber_name,
                    $user_id
                );
                
                if (!$update_stmt->execute()) {
                    throw new Exception("Execute failed: " . $update_stmt->error);
                }
                
            } catch (Exception $e) {
                echo json_encode([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ]);
                exit;
            }
            break;

        case 'medications':
            // Handle medications update
            $medication_names = isset($_POST['medication_names']) ? implode(',', $_POST['medication_names']) : '';
            $medication_doses = isset($_POST['medication_doses']) ? implode(',', $_POST['medication_doses']) : '';
            $medication_frequencies = isset($_POST['medication_frequencies']) ? implode(',', $_POST['medication_frequencies']) : '';
            
            $update_sql = "UPDATE users SET 
                medication_names = ?,
                medication_doses = ?,
                medication_frequencies = ?
                WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sssi", 
                $medication_names,
                $medication_doses,
                $medication_frequencies,
                $user_id
            );
            break;
    }

    // Insert notification for the profile update
    $notification_sql = "INSERT INTO notifications (user_id, message, type, read_status) VALUES (?, ?, ?, ?)";
    $notify_stmt = $conn->prepare($notification_sql);
    
    // Make sure $message and $type are set
    $message = "Profile information updated!";
    $type = "profile_update";
    
    $read_status = 0; // Unread notification
    $notify_stmt->bind_param("issi", $user_id, $message, $type, $read_status);
    $notify_stmt->execute();
    
    // Execute the update statement
    if (isset($update_stmt)) {
        $update_stmt->execute();
    }

    // Fetch updated user data
    $updated_sql = "SELECT * FROM users WHERE id = ?";
    $updated_stmt = $conn->prepare($updated_sql);
    $updated_stmt->bind_param("i", $user_id);
    $updated_stmt->execute();
    $updated_result = $updated_stmt->get_result();
    $updated_user = $updated_result->fetch_assoc();

    // Return updated data as JSON
    echo json_encode([
        'status' => 'success',
        'data' => $updated_user
    ]);

    if (isset($update_stmt)) {
        $update_stmt->close();
    }
    exit();
}

// Query to get user's check-ins
$checkins_sql = "SELECT check_in_time, hospital_name FROM checkins WHERE user_id = ? ORDER BY check_in_time DESC LIMIT 5";
$checkins_stmt = $conn->prepare($checkins_sql);
$checkins_stmt->bind_param("i", $user_id);
$checkins_stmt->execute();
$checkins_result = $checkins_stmt->get_result();

// Query to get all check-ins for the modal
$all_checkins_sql = "SELECT check_in_time, hospital_name FROM checkins WHERE user_id = ? ORDER BY check_in_time DESC";
$all_checkins_stmt = $conn->prepare($all_checkins_sql);
$all_checkins_stmt->bind_param("i", $user_id);
$all_checkins_stmt->execute();
$all_checkins_result = $all_checkins_stmt->get_result();

// Close the initial user query statement
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../styles/global.css">
    <link rel="stylesheet" href="../styles/profile.css">
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Modal and Card Styles */
        .tutorial-card {
            max-width: 800px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            padding: 40px;
            border-radius: 20px;
            background: #ffcaa8;
        }

        /* Progress Navigation at Top */
        .step-navigation {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            border-bottom: 1px solid #ff9248;
            padding-bottom: 15px;
        }

        .step-nav-item {
            color: #6b7280;
            font-size: 15px;
            padding: 8px 0;
            cursor: pointer;
            position: relative;
        }

        .step-nav-item.active {
            color: #000;
            font-weight: 500;
        }

        /* Main Content Styles */
        .tutorial-step {
            background: #ffcaa8;
            animation: fadeIn 0.3s ease;
        }

        .tutorial-step h2 {
            font-size: 28px;
            color: #111827;
            margin-bottom: 12px;
            font-weight: 600;
        }

        .tutorial-description {
            color: #6b7280;
            font-size: 16px;
            margin-bottom: 35px;
        }

        /* Form Styles */
        .tutorial-form {
            display: flex;
            flex-direction: column;
            gap: 24px;
            background: #ffcaa8;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 14px;
            font-weight: 500;
            color: #374151;
        }

        .form-group input[type="text"],
        .form-group input[type="tel"],
        .form-group input[type="date"],
        .form-group input[type="email"],
        .form-group select,
        .form-group textarea {
            padding: 12px 16px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.2s ease;
            background: #fcefe5;
            width: 100%;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #60a5fa;
            outline: none;
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.1);
        }

        /* Health Issues Checkboxes */
        .health-issues-checkboxes {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            max-height: 300px;
            overflow-y: auto;
            padding: 16px;
            border-radius: 8px;
            background: #fcefe5;
        }

        .health-issues-checkboxes label {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px;
            border-radius: 4px;
            transition: background-color 0.2s ease;
            font-size: 14px;
            color: #664433;
        }

        .health-issues-checkboxes input[type="checkbox"] {
            width: 16px;
            height: 16px;
            border: 1px solid #ff9248;
            border-radius: 4px;
            cursor: pointer;
            accent-color: #ff9248;
        }

        .health-issues-checkboxes label:hover {
            background-color: #fff1e6;
        }

        /* Insurance Toggle Buttons */
        .insurance-toggle {
            display: flex;
            gap: 12px;
            margin-bottom: 24px;
        }

        .toggle-btn {
            padding: 8px 20px;
            border: 2px solid #60a5fa;
            background: white;
            color: #60a5fa;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .toggle-btn.active {
            background: #60a5fa;
            color: white;
        }

        /* Medications Section */
        .medication-entry {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 12px;
            align-items: center;
            background: #f9fafb;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 12px;
        }

        .add-med-btn {
            background: #60a5fa;
            color: white;
            padding: 12px;
            border-radius: 8px;
            border: none;
            font-size: 15px;
            font-weight: 500;
            width: 100%;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .add-med-btn:hover {
            background: #3b82f6;
        }

        .remove-med-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #ef4444;
            color: white;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .remove-med-btn:hover {
            background: #dc2626;
        }

        /* Navigation Buttons */
        .tutorial-navigation {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #fcaf7e;
        }

        .nav-btn {
            padding: 12px 24px;
            border-radius: 25px;
            font-size: 15px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .nav-btn.back {
            background: #fff1e6;
            border: 1px solid #ff9248;
            color: #ff9248;
        }

        .nav-btn.back:hover {
            background: #fff6f0;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(255, 146, 72, 0.1);
        }

        .nav-btn.next {
            background: #ff9248;
            color: white;
            border: none;
        }

        .nav-btn.next:hover {
            background: #ff7a1f;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(255, 146, 72, 0.2);
        }

        .nav-btn.save {
            background: #ff9248;
            color: white;
            border: none;
        }

        .nav-btn.save:hover {
            background: #ff7a1f;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(255, 146, 72, 0.2);
        }

        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        /* Progress Bar */
        .progress-bar {
            height: 4px;
            background: #ffe4d3;
            border-radius: 2px;
            margin: 30px 0;
            position: relative;
        }

        .progress-fill {
            position: absolute;
            height: 100%;
            background: #ff9248;
            border-radius: 2px;
            transition: width 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .toggle-btn {
            padding: 8px 20px;
            border: 2px solid #60a5fa;
            background: white;
            color: #60a5fa;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .toggle-btn.active {
            background: #60a5fa;
            color: white;
        }

        .insurance-toggle {
            display: flex;
            gap: 12px;
            margin-bottom: 24px;
        }

        /* Add these CSS rules to your existing styles */
        .blur-background {
            filter: blur(5px);
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .tutorial-card {
            position: relative;
            z-index: 1001;
        }

        /* Add these styles to your existing CSS */
        .form-group input.error {
            border-color: #dc2626;
            background-color: #fff5f5;
        }

        .form-group input.error:focus {
            border-color: #dc2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
        }

        .error-message {
            color: #dc2626;
            font-size: 0.875rem;
            margin-top: 0.25rem;
            display: none;
        }

        /* Health Issues Checkboxes Container */
        #health-history-edit .health-issues-checkboxes {
            display: grid;
            grid-template-columns: repeat(2, 1fr); /* Ensure two columns */
            gap: 12px;
            padding: 16px; /* Match tutorial padding */
            border: 1px solid #d1d5db; /* Match tutorial border */
            border-radius: 8px;
            background-color: #f9fafb; /* Match tutorial background */
            max-height: 300px; /* Match tutorial max-height */
            overflow-y: auto;
        }

        #health-history-edit .health-issues-checkboxes label {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px; /* Match tutorial padding */
            border-radius: 4px; /* Match tutorial border-radius */
            transition: background-color 0.2s ease;
            font-size: 14px; /* Match tutorial font-size */
            color: #374151; /* Match tutorial color */
        }

        #health-history-edit .health-issues-checkboxes label:hover {
            background-color: #f3f4f6; /* Match tutorial hover background */
        }

        #health-history-edit .health-issues-checkboxes input[type="checkbox"] {
            width: 16px; /* Adjusted size slightly if needed */
            height: 16px;
            border: 1px solid #d1d5db; /* Match tutorial border style */
            border-radius: 4px;
            cursor: pointer;
            /* Removed margin-right as gap is handled by flex */
        }

        .welcome-icon {
            font-size: 48px;
            color: #49bde4;
            margin-bottom: 20px;
        }

        /* Success Modal Styles */.success-modal { 
    display: none; 
    position: fixed; 
    top: 50%; 
    left: 50%; 
    transform: translate(-50%, -50%); 
    background: #ffcaa8; 
    padding: 40px; 
    border-radius: 20px; 
    box-shadow: 0 10px 25px rgba(255, 146, 72, 0.2); 
    z-index: 1001; 
    width: 90%; 
    max-width: 500px; 
    text-align: center; 
    animation: modalSlideIn 0.5s ease-out; 
}

.success-modal h2 { 
    color: #664433; 
    font-size: 24px; 
    margin: 20px auto 15px;
    text-align: center;
    margin-left: 75px;
    font-weight: 600;
    width: 100%;
}

.success-modal p { 
    color: #8b5e3c; 
    font-size: 16px; 
    margin: 0 auto 25px;
    line-height: 1.5; 
    text-align: center;
    max-width: 80%;
}

.success-modal .button-container { 
    display: flex; 
    flex-direction: column;
    gap: 15px; 
    align-items: center;
    margin: 30px auto 0;
    width: 100%;
}

.success-modal .action-btn { 
    background: #ff9248; 
    color: white; 
    padding: 12px 25px; 
    border-radius: 25px; 
    border: none; 
    font-size: 16px; 
    font-weight: 600; 
    cursor: pointer; 
    transition: all 0.3s ease; 
    display: inline-flex; 
    align-items: center; 
    gap: 10px; 
    min-width: 160px; 
    justify-content: center;
    margin: 0 auto;
}
        .success-modal .action-btn:hover {
            background: #ff7a1f;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 146, 72, 0.3);
        }

        .success-modal .action-btn.secondary {
            background: #fff1e6;
            color: #ff9248;
            border: 1px solid #ff9248;
        }

        .success-modal .action-btn.secondary:hover {
            background: #fff6f0;
            box-shadow: 0 5px 15px rgba(255, 146, 72, 0.2);
        }

        .success-icon {
            font-size: 48px;
            color: #ff9248;
            margin: 0 auto;
            display: block;
        }

        #successModalOverlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(255, 146, 72, 0.15);
            backdrop-filter: blur(5px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translate(-50%, -40%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }

        .blur-background {
            filter: blur(8px);
            transition: filter 0.3s ease;
        }

        /* Custom Scrollbar for Tutorial Modal */
        .tutorial-card::-webkit-scrollbar {
            width: 10px;
            background: #ffe4d3;
            border-radius: 8px;
        }

        .tutorial-card::-webkit-scrollbar-thumb {
            background: #ffb47e;
            border-radius: 8px;
            border: 2px solid #ffe4d3;
        }

        .tutorial-card::-webkit-scrollbar-thumb:hover {
            background: #ff9248;
        }

        .tutorial-card {
            scrollbar-width: thin;
            scrollbar-color: #ffb47e #ffe4d3;
        }

        /* Custom Scrollbar for Health History Edit Modal */
        #health-history-modal .modal-card::-webkit-scrollbar {
            width: 10px;
            background: #ffe4d3;
            border-radius: 8px;
        }

        #health-history-modal .modal-card::-webkit-scrollbar-thumb {
            background: #ffb47e;
            border-radius: 8px;
            border: 2px solid #ffe4d3;
        }

        #health-history-modal .modal-card::-webkit-scrollbar-thumb:hover {
            background: #ff9248;
        }

        #health-history-modal .modal-card {
            scrollbar-width: thin;
            scrollbar-color: #ffb47e #ffe4d3;
        }

        /* Edit Button Custom Style */
        .edit-btn {
            background: #fed97e;
            color:rgb(0, 0, 0);
            font-weight: 700;
            border: none;
            border-radius: 999px; /* Make it oval */
            padding: 7px 24px; /* More horizontal padding for oval look */
            font-size: 15px;
            letter-spacing: 0.03em;
            box-shadow: 0 2px 8px rgba(254, 217, 126, 0.08);
            transition: background 0.2s, color 0.2s, box-shadow 0.2s;
            cursor: pointer;
            outline: none;
        }
        .edit-btn:hover, .edit-btn:focus {
            background: #fbab78;
            color: #222;
            box-shadow: 0 4px 16px rgba(254, 217, 126, 0.18);
        }
    </style>
</head>
<body class="font-inter">
    <div id="navbar"></div>

    <div class="profile-background">
        <main class="flex gap-3 items-center max-w-10xl w-full min-h-screen mx-auto justify-around relative">
            <div class="profile-container">
                <!-- Welcome Section -->
                <div class="welcome-section1">
                    <h1 class="fade-in md:text-5xl text-3xl font-bold text-gray-800">Welcome, <span class="text-blue-600"><?php echo htmlspecialchars($user['name'] ?? 'User'); ?></span></h1>
                    <p class="text-gray-600 mt-2">Manage your personal and medical information here.</p>
                </div>

                <!-- Profile Icon -->
                <div class="profile-image fade-in">
                    <img src="../images/profile.png" alt="Profile Picture">
                </div>

                <!-- Personal Info Section -->
                <div class="personal-info fade-in">
                    <h2 class="flex justify-between items-center">
                        Personal Info
                        <button onclick="openModal('personal-info')" class="edit-btn">edit</button>
                    </h2>
                    <div id="personal-info-view">
                        <div class="info-grid1">
                            <div class="info-item1">
                                <strong>Name:</strong>
                                <span data-field="name"><?php echo htmlspecialchars($user['name'] ?? ''); ?></span>
                            </div>
                            <div class="info-item1">
                                <strong>Date of Birth:</strong>
                                <span data-field="date_of_birth"><?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?></span>
                            </div>
                            <div class="info-item1">
                                <strong>Address:</strong>
                                <span data-field="address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></span>
                            </div>
                            <div class="info-item1">
                                <strong>Phone Number:</strong>
                                <span data-field="phone_number"><?php echo htmlspecialchars($user['phone_number'] ?? ''); ?></span>
                            </div>
                            <div class="info-item1">
                                <strong>Gender:</strong>
                                <span data-field="gender"><?php echo htmlspecialchars($user['gender'] ?? ''); ?></span>
                            </div>
                            <div class="info-item1">
                                <strong>Pronouns:</strong>
                                <span data-field="pronouns"><?php echo htmlspecialchars($user['pronouns'] ?? ''); ?></span>
                            </div>
                            <div class="info-item1">
                                <strong>Email:</strong>
                                <span data-field="pronouns"><?php echo htmlspecialchars($user['email'] ?? ''); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Current Medications Section -->
                <div class="current-medications fade-in">
                    <h2 class="flex justify-between items-center">
                        Current Medications
                        <button onclick="openModal('medications')" class="edit-btn">edit</button>
                    </h2>
                    <div id="medications-view">
                        <div class="medications-header">
                            <strong>Name</strong>
                            <strong>Dose</strong>
                            <strong>Frequency</strong>
                        </div>
                        <div id="medications-list">
                            <?php
                            $med_names = explode(',', $user['medication_names'] ?? '');
                            $med_doses = explode(',', $user['medication_doses'] ?? '');
                            $med_frequencies = explode(',', $user['medication_frequencies'] ?? '');
                            
                            if (empty($med_names[0])) {
                                echo "<div class='medication-item no-meds-added italic text-gray-500'><span>No medications added</span></div>";
                            } else {
                                for($i = 0; $i < count($med_names); $i++) {
                                    if(!empty($med_names[$i])) {
                                        echo "<div class='medication-item'>";
                                        echo "<span class='med-name'>" . htmlspecialchars($med_names[$i]) . "</span>";
                                        echo "<span class='med-dose'>" . htmlspecialchars($med_doses[$i] ?? '') . "</span>";
                                        echo "<span class='med-freq'>" . htmlspecialchars($med_frequencies[$i] ?? '') . "</span>";
                                        echo "</div>";
                                    }
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>

                <!-- Health History Section -->
                <div class="health-history fade-in">
                    <h2 class="flex justify-between items-center">
                        Health History
                        <button onclick="openModal('health-history')" class="edit-btn">edit</button>
                    </h2>
                    <div id="health-history-view">
                        <div class="info-grid1">
                            <div class="info-item1">
                                <strong>Allergies:</strong>
                                <span data-field="allergies"><?php echo htmlspecialchars($user['allergies'] ?? ''); ?></span>
                            </div>
                            <div class="info-item1">
                                <strong>Recent Surgeries, Major Injuries, and/or Hospitalizations:</strong>
                                <span data-field="medical_history"><?php echo htmlspecialchars($user['medical_history'] ?? ''); ?></span>
                            </div>
                            <div class="info-item1">
                                <strong>Pregnant or Nursing:</strong>
                                <span data-field="pregnant_nursing"><?php echo htmlspecialchars($user['pregnant_nursing'] ?? ''); ?></span>
                            </div>
                            <div class="info-item1">
                                <strong>Do you wear glasses?</strong>
                                <span data-field="wears_glasses"><?php echo htmlspecialchars($user['wears_glasses'] ?? ''); ?></span>
                            </div>
                            <div class="info-item1">
                                <strong>Personal Health Issues:</strong>
                                <span data-field="health_issues"><?php echo htmlspecialchars($user['health_issues'] ?? ''); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Insurance Info Section -->
                <div class="insurance-info fade-in">
                    <h2>Insurance Info
                        <button onclick="openModal('insurance-info')" class="edit-btn">edit</button>
                    </h2>
                    <div class="insurance-toggle">
                        <button id="primaryBtn" class="toggle-btn active" onclick="toggleInsurance('primary')">Primary</button>
                        <button id="secondaryBtn" class="toggle-btn" onclick="toggleInsurance('secondary')">Secondary</button>
                    </div>
                    <div id="insurance-info-view">
                        <!-- Primary Insurance -->
                        <div id="primary-insurance" class="insurance-section active">
                            <div class="info-grid1">
                                <div class="info-item1">
                                    <strong>Provider:</strong>
                                    <span data-field="primary_insurance_provider"><?php echo htmlspecialchars($user['primary_insurance_provider'] ?? ''); ?></span>
                                </div>
                                <div class="info-item1">
                                    <strong>Phone Number:</strong>
                                    <span data-field="primary_insurance_phone"><?php echo htmlspecialchars($user['primary_insurance_phone'] ?? ''); ?></span>
                                </div>
                                <div class="info-item1">
                                    <strong>Policy Number:</strong>
                                    <span data-field="primary_policy_number"><?php echo htmlspecialchars($user['primary_policy_number'] ?? ''); ?></span>
                                </div>
                                <div class="info-item1">
                                    <strong>Group Number:</strong>
                                    <span data-field="primary_group_number"><?php echo htmlspecialchars($user['primary_group_number'] ?? ''); ?></span>
                                </div>
                                <div class="info-item1">
                                    <strong>Subscriber Name:</strong>
                                    <span data-field="primary_subscriber_name"><?php echo htmlspecialchars($user['primary_subscriber_name'] ?? ''); ?></span>
                                </div>
                            </div>
                        </div>
                        <!-- Secondary Insurance -->
                        <div id="secondary-insurance" class="insurance-section hidden">
                            <div class="info-grid1">
                                <div class="info-item1">
                                    <strong>Provider:</strong>
                                    <span data-field="secondary_insurance_provider"><?php echo htmlspecialchars($user['secondary_insurance_provider'] ?? ''); ?></span>
                                </div>
                                <div class="info-item1">
                                    <strong>Phone Number:</strong>
                                    <span data-field="secondary_insurance_phone"><?php echo htmlspecialchars($user['secondary_insurance_phone'] ?? ''); ?></span>
                                </div>
                                <div class="info-item1">
                                    <strong>Policy Number:</strong>
                                    <span data-field="secondary_policy_number"><?php echo htmlspecialchars($user['secondary_policy_number'] ?? ''); ?></span>
                                </div>
                                <div class="info-item1">
                                    <strong>Group Number:</strong>
                                    <span data-field="secondary_group_number"><?php echo htmlspecialchars($user['secondary_group_number'] ?? ''); ?></span>
                                </div>
                                <div class="info-item1">
                                    <strong>Subscriber Name:</strong>
                                    <span data-field="secondary_subscriber_name"><?php echo htmlspecialchars($user['secondary_subscriber_name'] ?? ''); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Prior Check-ins Section -->
                <div class="prior-checkins">
                    <h2>Prior Check-ins <button class="edit-btn" onclick="openAllCheckinsModal()">view all</button></h2>
                    <div class="info-grid1">
                        <?php while ($checkin = $checkins_result->fetch_assoc()): ?>
                            <div class="info-item1">
                                <strong>Date & Time:</strong>
                                <span><?php echo date('F j, Y g:i A', strtotime($checkin['check_in_time'])); ?></span>
                                <strong>Hospital:</strong>
                                <span><?php echo htmlspecialchars($checkin['hospital_name']); ?></span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal for Personal Info -->
    <div id="personal-info-modal" class="modal-overlay" style="display: none;">
        <div class="modal-card">
            <button class="close-modal" onclick="closeModal('personal-info')">&times;</button>
            <h2>Edit Personal Info</h2>
            <form id="personal-info-edit" method="POST" action="profile.php">
                <input type="hidden" name="section" value="personal_info">
                <div class="modal-info-grid">
                    <div class="modal-info-item">
                        <strong>Name:</strong>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                    </div>
                    <div class="modal-info-item">
                        <strong>Date of Birth:</strong>
                        <input type="date" name="date_of_birth" value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>" required>
                    </div>
                    <div class="modal-info-item">
                        <strong>Address:</strong>
                        <input type="text" name="address" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                    </div>
                    <div class="modal-info-item">
                        <strong>Phone Number:</strong>
                        <input type="text" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>">
                    </div>
                    <div class="modal-info-item">
                        <strong>Gender:</strong>
                        <input type="text" name="gender" value="<?php echo htmlspecialchars($user['gender'] ?? ''); ?>">
                    </div>
                    <div class="modal-info-item">
                        <strong>Pronouns:</strong>
                        <input type="text" name="pronouns" value="<?php echo htmlspecialchars($user['pronouns'] ?? ''); ?>">
                    </div>
                </div>
                <div class="profile-action-buttons">
                    <button type="submit" class="profile-save-btn">Save</button>
                    <button type="button" onclick="closeModal('personal-info')" class="profile-cancel-btn">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal for Health History -->
    <div id="health-history-modal" class="modal-overlay" style="display: none;">
        <div class="modal-card">
            <button class="close-modal" onclick="closeModal('health-history')">&times;</button>
            <h2>Edit Health History</h2>
            <form id="health-history-edit" method="POST" action="profile.php">
                <input type="hidden" name="section" value="health_history">
                <div class="modal-info-grid">
                    <div class="modal-info-item">
                        <strong>Allergies:</strong>
                        <input type="text" name="allergies" value="<?php echo htmlspecialchars($user['allergies'] ?? ''); ?>">
                    </div>
                    <div class="modal-info-item">
                        <strong>Recent Surgeries, Major Injuries, and/or Hospitalizations:</strong>
                        <textarea name="medical_history" rows="4"><?php echo htmlspecialchars($user['medical_history'] ?? ''); ?></textarea>
                    </div>
                    <div class="modal-info-item">
                        <strong>Pregnant or Nursing:</strong>
                        <select name="pregnant_nursing">
                            <option value="">Select...</option>
                            <option value="No" <?php echo ($user['pregnant_nursing'] ?? '') === 'No' ? 'selected' : ''; ?>>No</option>
                            <option value="Pregnant" <?php echo ($user['pregnant_nursing'] ?? '') === 'Pregnant' ? 'selected' : ''; ?>>Pregnant</option>
                            <option value="Nursing" <?php echo ($user['pregnant_nursing'] ?? '') === 'Nursing' ? 'selected' : ''; ?>>Nursing</option>
                        </select>
                    </div>
                    <div class="modal-info-item">
                        <strong>Do you wear glasses?</strong>
                        <select name="wears_glasses">
                            <option value="">Select...</option>
                            <option value="Yes" <?php echo ($user['wears_glasses'] ?? '') === 'Yes' ? 'selected' : ''; ?>>Yes</option>
                            <option value="No" <?php echo ($user['wears_glasses'] ?? '') === 'No' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    <div class="modal-info-item">
                        <strong>Personal Health Issues:</strong>
                        <div class="health-issues-checkboxes">
                            <?php
                            $health_issues = [
                                'Acid Reflux',
                                'Alcohol Addiction',
                                'Anemia',
                                'Anxiety',
                                'Arthritis',
                                'Asthma',
                                'Depression',
                                'Diabetes',
                                'Heart Disease',
                                'High Blood Pressure',
                                'High Cholesterol',
                                'Insomnia',
                                'Migraine',
                                'Obesity',
                                'Sleep Apnea',
                                'Thyroid Problems'
                            ];
                            
                            $user_health_issues = explode(',', $user['health_issues'] ?? '');
                            foreach ($health_issues as $issue) {
                                $checked = in_array($issue, $user_health_issues) ? 'checked' : '';
                                echo "<label><input type='checkbox' name='health_issues[]' value='" . htmlspecialchars($issue) . "' $checked> " . htmlspecialchars($issue) . "</label>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <div class="profile-action-buttons">
                    <button type="submit" class="profile-save-btn">Save</button>
                    <button type="button" onclick="closeModal('health-history')" class="profile-cancel-btn">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal for Insurance Info -->
    <div id="insurance-info-modal" class="modal-overlay" style="display: none;">
        <div class="modal-card">
            <button class="close-modal" onclick="closeModal('insurance-info')">&times;</button>
            <h2>Edit Insurance Info</h2>
            <div class="insurance-toggle mb-4">
                <button id="primaryEditBtn" class="toggle-btn active" onclick="toggleInsuranceEdit('primary')">Primary</button>
                <button id="secondaryEditBtn" class="toggle-btn" onclick="toggleInsuranceEdit('secondary')">Secondary</button>
            </div>
            <form id="insurance-info-edit" method="POST" action="profile.php">
                <input type="hidden" name="section" value="insurance_info">
                
                <!-- Primary Insurance Form -->
                <div id="primary-insurance-edit" class="insurance-edit-section active">
                    <h3 class="text-lg font-semibold mb-4">Primary Insurance</h3>
                    <div class="modal-info-grid">
                        <div class="modal-info-item">
                            <strong>Provider:</strong>
                            <input type="text" name="primary_insurance_provider" value="<?php echo htmlspecialchars($user['primary_insurance_provider'] ?? ''); ?>">
                        </div>
                        <div class="modal-info-item">
                            <strong>Phone Number:</strong>
                            <input type="text" name="primary_insurance_phone" value="<?php echo htmlspecialchars($user['primary_insurance_phone'] ?? ''); ?>">
                        </div>
                        <div class="modal-info-item">
                            <strong>Policy Number:</strong>
                            <input type="text" name="primary_policy_number" value="<?php echo htmlspecialchars($user['primary_policy_number'] ?? ''); ?>">
                        </div>
                        <div class="modal-info-item">
                            <strong>Group Number:</strong>
                            <input type="text" name="primary_group_number" value="<?php echo htmlspecialchars($user['primary_group_number'] ?? ''); ?>">
                        </div>
                        <div class="modal-info-item">
                            <strong>Subscriber Name:</strong>
                            <input type="text" name="primary_subscriber_name" value="<?php echo htmlspecialchars($user['primary_subscriber_name'] ?? ''); ?>">
                        </div>
                    </div>
                </div>

                <!-- Secondary Insurance Form -->
                <div id="secondary-insurance-edit" class="insurance-edit-section hidden">
                    <h3 class="text-lg font-semibold mb-4">Secondary Insurance</h3>
                    <div class="modal-info-grid">
                        <div class="modal-info-item">
                            <strong>Provider:</strong>
                            <input type="text" name="secondary_insurance_provider" value="<?php echo htmlspecialchars($user['secondary_insurance_provider'] ?? ''); ?>">
                        </div>
                        <div class="modal-info-item">
                            <strong>Phone Number:</strong>
                            <input type="text" name="secondary_insurance_phone" value="<?php echo htmlspecialchars($user['secondary_insurance_phone'] ?? ''); ?>">
                        </div>
                        <div class="modal-info-item">
                            <strong>Policy Number:</strong>
                            <input type="text" name="secondary_policy_number" value="<?php echo htmlspecialchars($user['secondary_policy_number'] ?? ''); ?>">
                        </div>
                        <div class="modal-info-item">
                            <strong>Group Number:</strong>
                            <input type="text" name="secondary_group_number" value="<?php echo htmlspecialchars($user['secondary_group_number'] ?? ''); ?>">
                        </div>
                        <div class="modal-info-item">
                            <strong>Subscriber Name:</strong>
                            <input type="text" name="secondary_subscriber_name" value="<?php echo htmlspecialchars($user['secondary_subscriber_name'] ?? ''); ?>">
                        </div>
                    </div>
                </div>

                <div class="profile-action-buttons">
                    <button type="submit" class="profile-save-btn">Save</button>
                    <button type="button" onclick="closeModal('insurance-info')" class="profile-cancel-btn">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal for Medications -->
    <div id="medications-modal" class="modal-overlay" style="display: none;">
        <div class="modal-card">
            <button class="close-modal" onclick="closeModal('medications')">&times;</button>
            <h2>Edit Current Medications</h2>
            <form id="medications-edit" method="POST" action="profile.php">
                <input type="hidden" name="section" value="medications">
                <div id="medications-form-list">
                    <!-- Medication entries will be added here -->
                </div>
                <button type="button" onclick="addMedicationField()" class="add-med-btn">+ Add Medication</button>
                <div class="profile-action-buttons">
                    <button type="submit" class="profile-save-btn">Save</button>
                    <button type="button" onclick="closeModal('medications')" class="profile-cancel-btn">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tutorial Modal System -->
    <div id="tutorial-modal" class="modal-overlay" style="display: <?php echo $isNewUser ? 'flex' : 'none'; ?>;">
        <div class="modal-card tutorial-card">
            <!-- Progress Bar -->
            <div class="tutorial-progress">
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill"></div>
                </div>
                <div class="step-indicators">
                    <span class="step active" data-step="1"></span>
                    <span class="step" data-step="2"></span>
                    <span class="step" data-step="3"></span>
                    <span class="step" data-step="4"></span>
                </div>
            </div>

            <!-- Tutorial Content -->
            <div class="tutorial-content">
                <!-- Step 1: Personal Info -->
                <div class="tutorial-step" id="step1">
                    <h2>Let's Start with Your Personal Information</h2>
                    <p class="tutorial-description">This information helps us identify you and contact you when needed.</p>
                    
                    <div class="tutorial-form">
                        <div class="form-group">
                            <label>Name:</label>
                            <input type="text" name="tutorial_name" placeholder="Enter your full name" required>
                            <span class="error-message" id="name-error" style="display: none; color: #dc2626; font-size: 0.875rem; margin-top: 0.25rem;"></span>
                        </div>
                        
                        <div class="form-group">
                            <label>Date of Birth:</label>
                            <input type="date" name="tutorial_date_of_birth" required>
                            <span class="error-message" id="dob-error" style="display: none; color: #dc2626; font-size: 0.875rem; margin-top: 0.25rem;"></span>
                        </div>
                        
                        <div class="form-group">
                            <label>Address:</label>
                            <input type="text" name="tutorial_address" placeholder="Enter your address">
                        </div>
                        
                        <div class="form-group">
                            <label>Phone Number:</label>
                            <input type="tel" name="tutorial_phone_number" placeholder="Enter your phone number" required>
                            <span class="error-message" id="phone-error" style="display: none; color: #dc2626; font-size: 0.875rem; margin-top: 0.25rem;"></span>
                        </div>
                        
                        <div class="form-group">
                            <label>Gender:</label>
                            <input type="text" name="tutorial_gender" placeholder="Enter your gender">
                        </div>
                        
                        <div class="form-group">
                            <label>Pronouns:</label>
                            <input type="text" name="tutorial_pronouns" placeholder="Enter your pronouns">
                        </div>
                    </div>
                </div>

                <!-- Step 2: Health History -->
                <div class="tutorial-step" id="step2" style="display: none;">
                    <h2>Your Health History</h2>
                    <p class="tutorial-description">Help us understand your medical background for better care.</p>
                    <div class="tutorial-form">
                        <div class="form-group">
                            <label>Allergies:</label>
                            <input type="text" name="tutorial_allergies">
                        </div>
                        <div class="form-group">
                            <label>Recent Surgeries, Major Injuries, and/or Hospitalizations:</label>
                            <textarea name="tutorial_medical_history" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Pregnant or Nursing:</label>
                            <select name="tutorial_pregnant_nursing">
                                <option value="">Select...</option>
                                <option value="No">No</option>
                                <option value="Pregnant">Pregnant</option>
                                <option value="Nursing">Nursing</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Do you wear glasses?</label>
                            <select name="tutorial_wears_glasses">
                                <option value="">Select...</option>
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Personal Health Issues:</label>
                            <div class="health-issues-checkboxes">
                                <?php
                                $health_issues = [
                                    'Acid Reflux', 'Alcohol Addiction', 'Anemia', 'Anxiety',
                                    'Arthritis', 'Asthma', 'Depression', 'Diabetes',
                                    'Heart Disease', 'High Blood Pressure', 'High Cholesterol',
                                    'Insomnia', 'Migraine', 'Obesity', 'Sleep Apnea', 'Thyroid Problems'
                                ];
                                foreach ($health_issues as $issue) {
                                    echo "<label><input type='checkbox' name='tutorial_health_issues[]' value='" . 
                                         htmlspecialchars($issue) . "'> " . htmlspecialchars($issue) . "</label>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Insurance Info -->
                <div class="tutorial-step" id="step3" style="display: none;">
                    <h2>Insurance Information</h2>
                    <h4 id="insurance-subtitle" class="text-lg font-medium text-gray-700 mb-2">Primary</h4>
                    <p class="tutorial-description">Your insurance details help us process your visits efficiently.</p>
                    <div class="tutorial-form">
                        <div class="insurance-toggle mb-4">
                            <button type="button" id="tutorialPrimaryBtn" class="toggle-btn active" onclick="toggleTutorialInsurance('primary')">Primary</button>
                            <button type="button" id="tutorialSecondaryBtn" class="toggle-btn" onclick="toggleTutorialInsurance('secondary')">Secondary</button>
                        </div>
                        
                        <div id="tutorial-primary-insurance">
                            <div class="form-group">
                                <label>Provider:</label>
                                <input type="text" name="tutorial_primary_provider">
                            </div>
                            <div class="form-group">
                                <label>Insurance Phone:</label>
                                <input type="tel" name="tutorial_primary_phone">
                            </div>
                            <div class="form-group">
                                <label>Policy Number:</label>
                                <input type="text" name="tutorial_primary_policy">
                            </div>
                            <div class="form-group">
                                <label>Group Number:</label>
                                <input type="text" name="tutorial_primary_group">
                            </div>
                            <div class="form-group">
                                <label>Subscriber Name:</label>
                                <input type="text" name="tutorial_primary_subscriber">
                            </div>
                        </div>

                        <div id="tutorial-secondary-insurance" style="display: none;">
                            <div class="form-group">
                                <label>Provider:</label>
                                <input type="text" name="tutorial_secondary_provider">
                            </div>
                            <div class="form-group">
                                <label>Insurance Phone:</label>
                                <input type="tel" name="tutorial_secondary_phone">
                            </div>
                            <div class="form-group">
                                <label>Policy Number:</label>
                                <input type="text" name="tutorial_secondary_policy">
                            </div>
                            <div class="form-group">
                                <label>Group Number:</label>
                                <input type="text" name="tutorial_secondary_group">
                            </div>
                            <div class="form-group">
                                <label>Subscriber Name:</label>
                                <input type="text" name="tutorial_secondary_subscriber">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Medications -->
                <div class="tutorial-step" id="step4" style="display: none;">
                    <h2>Current Medications</h2>
                    <p class="tutorial-description">List any medications you're currently taking.</p>
                    <div class="tutorial-form">
                        <div id="tutorial-medications-list">
                            <!-- Medication entries will be added here -->
                        </div>
                        <button type="button" class="add-med-btn" onclick="addTutorialMedication()">
                            + Add Medication
                        </button>
                    </div>
                </div>

                <!-- Navigation Buttons -->
                <div class="tutorial-navigation">
                    <button type="button" class="nav-btn back" onclick="previousStep()" id="backBtn" style="display: none;">
                        <i class="fas fa-arrow-left"></i> Back
                    </button>
                    <button type="button" class="nav-btn next" onclick="nextStep()" id="nextBtn">
                        Next <i class="fas fa-arrow-right"></i>
                    </button>
                    <button type="button" class="nav-btn save" onclick="saveAllInformation()" id="saveBtn" style="display: none;">
                        Save All <i class="fas fa-check"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add this before the closing </body> tag -->
    <div id="allCheckinsModal" class="modal-overlay" style="display: none;">
        <div class="modal-card">
            <button class="close-modal" onclick="closeAllCheckinsModal()">&times;</button>
            <h2>All Prior Check-ins</h2>
            <div class="all-checkins-list">
                <?php while ($checkin = $all_checkins_result->fetch_assoc()): ?>
                    <div class="checkin-item">
                        <span class="checkin-date"><?php echo date('F j, Y g:i A', strtotime($checkin['check_in_time'])); ?></span>
                        <span class="checkin-location"><?php echo htmlspecialchars($checkin['hospital_name']); ?></span>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal-overlay" id="successModalOverlay" style="display: none;">
        <div class="success-modal" id="successModal">
            <i class="fas fa-check-circle success-icon"></i>
            <h2>Profile Setup Complete!</h2>
            <p>You have successfully updated your profile and are now ready to check in at any hospital.</p>
            <div class="button-container">
                <button class="action-btn" onclick="window.location.href='profile.php'">
                    <i class="fas fa-user-circle"></i>
                    View Profile
                </button>
                <button class="action-btn secondary" onclick="window.location.href='hospital.php'">
                    <i class="fas fa-hospital"></i>
                    Begin Check-in
                </button>
            </div>
        </div>
    </div>

    <!-- Personal Info Edit Section -->
    <div id="personal-info-edit" class="modal-card hidden">
        <button class="close-modal" onclick="closeModal('personal-info')">&times;</button>
        <h2>Edit Personal Info</h2>
        <form id="personal-info-form" onsubmit="return false;">
            <div class="modal-info-grid">
                <div class="modal-info-item">
                    <label for="name-edit">Name:</label>
                    <input type="text" id="name-edit" name="name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                </div>
                <div class="modal-info-item">
                    <label for="dob-edit">Date of Birth:</label>
                    <input type="date" id="dob-edit" name="date_of_birth" value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>" required>
                </div>
                <div class="modal-info-item">
                    <label for="address-edit">Address:</label>
                    <input type="text" id="address-edit" name="address" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" required>
                </div>
                <div class="modal-info-item">
                    <label for="phone-edit">Phone Number:</label>
                    <input type="text" id="phone-edit" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>" required>
                </div>
                <div class="modal-info-item">
                    <label for="gender-edit">Gender:</label>
                    <input type="text" id="gender-edit" name="gender" value="<?php echo htmlspecialchars($user['gender'] ?? ''); ?>" required>
                </div>
                <div class="modal-info-item">
                    <label for="pronouns-edit">Pronouns:</label>
                    <input type="text" id="pronouns-edit" name="pronouns" value="<?php echo htmlspecialchars($user['pronouns'] ?? ''); ?>" required>
                </div>
            </div>
            <div class="profile-action-buttons">
                <button type="button" class="profile-save-btn" onclick="savePersonalInfo()">Save Changes</button>
                <button type="button" class="profile-cancel-btn" onclick="closeModal('personal-info')">Cancel</button>
            </div>
        </form>
    </div>

    <!-- Health History Edit Section -->
    <div id="health-history-edit" class="modal-card hidden">
        <button class="close-modal" onclick="closeModal('health-history')">&times;</button>
        <h2>Edit Health History</h2>
        <form id="health-history-form" onsubmit="return false;">
            <div class="modal-info-grid">
                <div class="modal-info-item">
                    <label for="allergies-edit">Allergies:</label>
                    <input type="text" id="allergies-edit" name="allergies" value="<?php echo htmlspecialchars($user['allergies'] ?? ''); ?>">
                </div>
                <div class="modal-info-item">
                    <label for="medical-history-edit">Recent Surgeries, Major Injuries, and/or Hospitalizations:</label>
                    <input type="text" id="medical-history-edit" name="medical_history" value="<?php echo htmlspecialchars($user['medical_history'] ?? ''); ?>">
                </div>
                <div class="modal-info-item">
                    <label for="pregnant-nursing-edit">Pregnant or Nursing:</label>
                    <input type="text" id="pregnant-nursing-edit" name="pregnant_nursing" value="<?php echo htmlspecialchars($user['pregnant_nursing'] ?? ''); ?>">
                </div>
                <div class="modal-info-item">
                    <label for="wears-glasses-edit">Do you wear glasses?</label>
                    <input type="text" id="wears-glasses-edit" name="wears_glasses" value="<?php echo htmlspecialchars($user['wears_glasses'] ?? ''); ?>">
                </div>
                <div class="modal-info-item">
                    <label>Personal Health Issues:</label>
                    <div class="health-issues-checkboxes">
                        <!-- Health issues checkboxes will be populated by JavaScript -->
                    </div>
                </div>
            </div>
            <div class="profile-action-buttons">
                <button type="button" class="profile-save-btn" onclick="saveHealthHistory()">Save Changes</button>
                <button type="button" class="profile-cancel-btn" onclick="closeModal('health-history')">Cancel</button>
            </div>
        </form>
    </div>

    <script>
        // Function to open the modal
        function openModal(section) {
            const modal = document.getElementById(`${section}-modal`);
            const mainContent = document.querySelector('.profile-background');
            modal.style.display = 'flex';
            mainContent.classList.add('blur-background');
        }

        // Function to close the modal
        function closeModal(section) {
            const modal = document.getElementById(`${section}-modal`);
            const mainContent = document.querySelector('.profile-background');
            modal.style.display = 'none';
            mainContent.classList.remove('blur-background');
        }

        // Function to handle form submission via AJAX
        function handleFormSubmit(event, section) {
            event.preventDefault(); 

            const form = event.target;
            const formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Update the view with the new data
                    updateView(section, data.data);
                    closeModal(section);
                    
                    // Show toast notification
                    showToastNotification({
                        message: "Profile information updated!",
                        type: "profile_update",
                        created_at: new Date().toISOString()
                    });
                    
                    // Force refresh notifications in navbar
                    const navbarNotifications = document.querySelector('#notifications-list');
                    if (navbarNotifications) {
                        refreshNotifications();
                    }
                } else {
                    console.error('Server Error:', data.message);
                    alert('Error updating profile: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Fetch Error:', error);
                alert('An error occurred. Please check the console for details.');
            });
        }

        // Function to update the view with new data
        function updateView(section, data) {
            const view = document.getElementById(`${section}-view`);
            switch (section) {
                case 'personal-info':
                    // Update the welcome message
                    const welcomeNameSpan = document.querySelector('.welcome-section1 h1 span');
                    if (welcomeNameSpan) {
                        welcomeNameSpan.textContent = data.name || 'User';
                    }
                    
                    // Update the personal info section
                    view.querySelector('span[data-field="name"]').textContent = data.name || '';
                    view.querySelector('span[data-field="date_of_birth"]').textContent = data.date_of_birth || '';
                    view.querySelector('span[data-field="address"]').textContent = data.address || '';
                    view.querySelector('span[data-field="phone_number"]').textContent = data.phone_number || '';
                    view.querySelector('span[data-field="gender"]').textContent = data.gender || '';
                    view.querySelector('span[data-field="pronouns"]').textContent = data.pronouns || '';
                    break;

                case 'health-history':
                    view.querySelector('span[data-field="allergies"]').textContent = data.allergies || '';
                    view.querySelector('span[data-field="medical_history"]').textContent = data.medical_history || '';
                    view.querySelector('span[data-field="pregnant_nursing"]').textContent = data.pregnant_nursing || '';
                    view.querySelector('span[data-field="wears_glasses"]').textContent = data.wears_glasses || '';
                    view.querySelector('span[data-field="health_issues"]').textContent = data.health_issues || '';
                    break;

                case 'insurance-info':
                    // Update primary insurance fields
                    view.querySelector('span[data-field="primary_insurance_provider"]').textContent = data.primary_insurance_provider || '';
                    view.querySelector('span[data-field="primary_insurance_phone"]').textContent = data.primary_insurance_phone || '';
                    view.querySelector('span[data-field="primary_policy_number"]').textContent = data.primary_policy_number || '';
                    view.querySelector('span[data-field="primary_group_number"]').textContent = data.primary_group_number || '';
                    view.querySelector('span[data-field="primary_subscriber_name"]').textContent = data.primary_subscriber_name || '';

                    // Update secondary insurance fields
                    view.querySelector('span[data-field="secondary_insurance_provider"]').textContent = data.secondary_insurance_provider || '';
                    view.querySelector('span[data-field="secondary_insurance_phone"]').textContent = data.secondary_insurance_phone || '';
                    view.querySelector('span[data-field="secondary_policy_number"]').textContent = data.secondary_policy_number || '';
                    view.querySelector('span[data-field="secondary_group_number"]').textContent = data.secondary_group_number || '';
                    view.querySelector('span[data-field="secondary_subscriber_name"]').textContent = data.secondary_subscriber_name || '';
                    break;

                case 'medications':
                    const medicationsList = view.querySelector('#medications-list');
                    if (medicationsList) {
                        medicationsList.innerHTML = '';
                        
                        const names = (data.medication_names || '').split(',');
                        const doses = (data.medication_doses || '').split(',');
                        const frequencies = (data.medication_frequencies || '').split(',');
                        
                        for (let i = 0; i < names.length; i++) {
                            if (names[i]) {
                                const medDiv = document.createElement('div');
                                medDiv.className = 'medication-item';
                                medDiv.innerHTML = `
                                    <span class="med-name">${names[i]}</span>
                                    <span class="med-dose">${doses[i] || ''}</span>
                                    <span class="med-freq">${frequencies[i] || ''}</span>
                                `;
                                medicationsList.appendChild(medDiv);
                            }
                        }
                    }
                    break;
            }

            // Check for unread notifications and update badge
            fetch('../../Backend/check_notifications.php')
                .then(response => response.json())
                .then(data => {
                    const notificationBadge = document.getElementById('notification-badge');
                    if (notificationBadge) {
                        if (data.unreadCount > 0) {
                            notificationBadge.classList.add('active');
                        } else {
                            notificationBadge.classList.remove('active');
                        }
                    }
                })
                .catch(error => console.error('Error checking notifications:', error));
        }

        // Add this new function to handle notification refresh
        function refreshNotifications() {
            fetch('../../Backend/get_notifications.php')
                .then(response => response.json())
                .then(data => {
                    const notificationsList = document.getElementById('notifications-list');
                    const notificationBadge = document.getElementById('notification-badge');
                    
                    if (!notificationsList || !notificationBadge) return;

                    // Clear existing notifications
                    notificationsList.innerHTML = '';

                    // Check for unread notifications and update badge
                    const hasUnread = data.some(notification => notification.read_status === '0');
                    if (hasUnread) {
                        notificationBadge.classList.add('active');
                    }

                    // Take only first 5 notifications
                    const notificationsToShow = data.slice(0, 5);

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

                    // Add "See All" link if there are more than 5 notifications
                    if (data.length > 5) {
                        const seeAllDiv = document.createElement('div');
                        seeAllDiv.className = 'see-all-notifications';
                        seeAllDiv.innerHTML = `
                            <a href="all_notifications.php">
                                See All Notifications (${data.length})
                            </a>
                        `;
                        notificationsList.appendChild(seeAllDiv);
                    }
                })
                .catch(error => console.error('Error refreshing notifications:', error));
        }

        // Add helper function for timestamp formatting
        function formatTimestamp(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleString('en-US', {
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        // Add helper function for notification icons
        function getNotificationIcon(type) {
            switch (type) {
                case 'login':
                    return 'fa-sign-in-alt';
                case 'register':
                    return 'fa-user-plus';
                case 'profile_update':
                    return 'fa-user-edit';
                default:
                    return 'fa-bell';
            }
        }

        // Attach event listeners to forms
        document.addEventListener('DOMContentLoaded', () => {
            const forms = document.querySelectorAll('form[id$="-edit"]');
            forms.forEach(form => {
                form.addEventListener('submit', (event) => {
                    const section = form.id.replace('-edit', '');
                    handleFormSubmit(event, section);
                });
            });
        });

        // Add this to your existing script section
        function toggleInsurance(type) {
            // Get the buttons and sections
            const primaryBtn = document.getElementById('primaryBtn');
            const secondaryBtn = document.getElementById('secondaryBtn');
            const primarySection = document.getElementById('primary-insurance');
            const secondarySection = document.getElementById('secondary-insurance');
            
            if (type === 'primary') {
                // Activate primary, deactivate secondary
                primaryBtn.classList.add('active');
                secondaryBtn.classList.remove('active');
                primarySection.classList.add('active');
                primarySection.classList.remove('hidden');
                secondarySection.classList.remove('active');
                secondarySection.classList.add('hidden');
            } else {
                // Activate secondary, deactivate primary
                primaryBtn.classList.remove('active');
                secondaryBtn.classList.add('active');
                primarySection.classList.remove('active');
                primarySection.classList.add('hidden');
                secondarySection.classList.add('active');
                secondarySection.classList.remove('hidden');
            }
        }

        function toggleInsuranceEdit(type) {
            // Get the buttons and sections
            const primaryBtn = document.getElementById('primaryEditBtn');
            const secondaryBtn = document.getElementById('secondaryEditBtn');
            const primarySection = document.getElementById('primary-insurance-edit');
            const secondarySection = document.getElementById('secondary-insurance-edit');
            
            if (type === 'primary') {
                // Activate primary, deactivate secondary
                primaryBtn.classList.add('active');
                secondaryBtn.classList.remove('active');
                primarySection.classList.add('active');
                primarySection.classList.remove('hidden');
                secondarySection.classList.remove('active');
                secondarySection.classList.add('hidden');
            } else {
                // Activate secondary, deactivate primary
                primaryBtn.classList.remove('active');
                secondaryBtn.classList.add('active');
                primarySection.classList.remove('active');
                primarySection.classList.add('hidden');
                secondarySection.classList.add('active');
                secondarySection.classList.remove('hidden');
            }
        }

        // Add to your existing script section
        function addMedicationField(name = '', dose = '', frequency = '') {
            const container = document.getElementById('medications-form-list');
            const entryDiv = document.createElement('div');
            entryDiv.className = 'medication-entry';
            
            entryDiv.innerHTML = `
                <input type="text" name="medication_names[]" placeholder="Medication Name" value="${name}" required>
                <input type="text" name="medication_doses[]" placeholder="Dose" value="${dose}" required>
                <input type="text" name="medication_frequencies[]" placeholder="Frequency" value="${frequency}" required>
                <button type="button" class="remove-med-btn" onclick="this.parentElement.remove()">×</button>
            `;
            
            container.appendChild(entryDiv);
        }

        // Modify the openModal function to handle medications
        const originalOpenModal = openModal;
        openModal = function(section) {
            if (section === 'medications') {
                const modal = document.getElementById(`${section}-modal`);
                const mainContent = document.querySelector('.profile-background');
                const container = document.getElementById('medications-form-list');
                
                // Clear existing fields
                container.innerHTML = '';
                
                // Get current medications
                const names = '<?php echo $user["medication_names"] ?? ""; ?>'.split(',');
                const doses = '<?php echo $user["medication_doses"] ?? ""; ?>'.split(',');
                const frequencies = '<?php echo $user["medication_frequencies"] ?? ""; ?>'.split(',');
                
                // Add fields for existing medications
                for(let i = 0; i < names.length; i++) {
                    if(names[i]) {
                        addMedicationField(names[i], doses[i], frequencies[i]);
                    }
                }
                
                // If no medications, add one empty field
                if(names.length === 0 || !names[0]) {
                    addMedicationField();
                }
                
                modal.style.display = 'flex';
                mainContent.classList.add('blur-background');
            } else {
                originalOpenModal(section);
            }
        };

        let currentStep = 1;
        const totalSteps = 4;

        function updateProgress() {
            const progress = ((currentStep - 1) / (totalSteps - 1)) * 100;
            document.getElementById('progressFill').style.width = `${progress}%`;
            
            // Update step indicators
            document.querySelectorAll('.step').forEach((step, index) => {
                const stepNum = index + 1;
                if (stepNum < currentStep) {
                    step.classList.add('completed');
                    step.classList.remove('active');
                } else if (stepNum === currentStep) {
                    step.classList.add('active');
                    step.classList.remove('completed');
                } else {
                    step.classList.remove('active', 'completed');
                }
            });
        }

        function showStep(step) {
            document.querySelectorAll('.tutorial-step').forEach(el => el.style.display = 'none');
            document.getElementById(`step${step}`).style.display = 'block';
            
            // Update navigation buttons
            document.getElementById('backBtn').style.display = step === 1 ? 'none' : 'flex';
            if (step === totalSteps) {
                document.getElementById('nextBtn').style.display = 'none';
                document.getElementById('saveBtn').style.display = 'flex';
            } else {
                document.getElementById('nextBtn').style.display = 'flex';
                document.getElementById('saveBtn').style.display = 'none';
            }
        }

        function nextStep() {
            if (currentStep < totalSteps) {
                // Check if we're on step 1 (Personal Info)
                if (currentStep === 1) {
                    const name = document.querySelector('input[name="tutorial_name"]');
                    const dateOfBirth = document.querySelector('input[name="tutorial_date_of_birth"]');
                    const phoneNumber = document.querySelector('input[name="tutorial_phone_number"]');
                    
                    const nameError = document.getElementById('name-error');
                    const dobError = document.getElementById('dob-error');
                    const phoneError = document.getElementById('phone-error');
                    
                    let isValid = true;

                    // Validate Name
                    if (!name.value.trim()) {
                        nameError.textContent = 'Please enter your name';
                        nameError.style.display = 'block';
                        name.classList.add('error');
                        name.focus();
                        isValid = false;
                    } else {
                        nameError.style.display = 'none';
                        name.classList.remove('error');
                    }

                    // Validate Date of Birth
                    if (!dateOfBirth.value) {
                        dobError.textContent = 'Please enter your date of birth';
                        dobError.style.display = 'block';
                        dateOfBirth.classList.add('error');
                        if (isValid) {
                            dateOfBirth.focus();
                        }
                        isValid = false;
                    } else {
                        dobError.style.display = 'none';
                        dateOfBirth.classList.remove('error');
                    }

                    // Validate Phone Number
                    if (!phoneNumber.value.trim()) {
                        phoneError.textContent = 'Please enter your phone number';
                        phoneError.style.display = 'block';
                        phoneNumber.classList.add('error');
                        if (isValid) {
                            phoneNumber.focus();
                        }
                        isValid = false;
                    } else {
                        phoneError.style.display = 'none';
                        phoneNumber.classList.remove('error');
                    }

                    if (!isValid) {
                        return;
                    }
                }
                
                currentStep++;
                showStep(currentStep);
                updateProgress();
            }
        }

        function previousStep() {
            if (currentStep > 1) {
                currentStep--;
                showStep(currentStep);
                updateProgress();
            }
        }

        function toggleTutorialInsurance(type) {
            const primaryDiv = document.getElementById('tutorial-primary-insurance');
            const secondaryDiv = document.getElementById('tutorial-secondary-insurance');
            const buttons = document.querySelectorAll('.tutorial-form .insurance-toggle .toggle-btn');
            const subtitle = document.getElementById('insurance-subtitle');
            
            // First, remove active class from all buttons
            buttons.forEach(btn => btn.classList.remove('active'));
            
            // Then add active class to the clicked button, show/hide appropriate div, and update subtitle
            if (type === 'primary') {
                primaryDiv.style.display = 'block';
                secondaryDiv.style.display = 'none';
                buttons[0].classList.add('active'); // First button is Primary
                subtitle.textContent = 'Primary';
            } else {
                primaryDiv.style.display = 'none';
                secondaryDiv.style.display = 'block';
                buttons[1].classList.add('active'); // Second button is Secondary
                subtitle.textContent = 'Secondary';
            }
        }

        function addTutorialMedication() {
            const container = document.getElementById('tutorial-medications-list');
            const medDiv = document.createElement('div');
            medDiv.className = 'medication-entry';
            medDiv.innerHTML = `
                <input type="text" name="tutorial_med_names[]" placeholder="Medication Name" required>
                <input type="text" name="tutorial_med_doses[]" placeholder="Dose" required>
                <input type="text" name="tutorial_med_frequencies[]" placeholder="Frequency" required>
                <button type="button" class="remove-med-btn" onclick="this.parentElement.remove()">×</button>
            `;
            container.appendChild(medDiv);
        }

        function saveAllInformation() {
            // Collect all form data
            const formData = new FormData();
            formData.append('section', 'tutorial_complete');
            
            // Add all form fields to formData
            document.querySelectorAll('.tutorial-form input, .tutorial-form select, .tutorial-form textarea').forEach(input => {
                if (input.type === 'checkbox') {
                    if (input.checked) {
                        formData.append(input.name, input.value);
                    }
                } else {
                    formData.append(input.name, input.value);
                }
            });

            // Send the data to the server
            fetch('save_tutorial_data.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Show toast notification
                    showToastNotification({
                        message: "Profile setup completed successfully!",
                        type: "profile_setup",
                        created_at: new Date().toISOString()
                    });
                    
                    // Keep blur effect for success modal
                    document.querySelector('.profile-background').classList.add('blur-background');
                    document.getElementById('tutorial-modal').style.display = 'none';
                    
                    // Show success modal and store state
                    sessionStorage.setItem('showSuccessModal', 'true');
                    showSuccessModal();
                } else {
                    alert('Error saving your information. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while saving your information.');
            });
        }

        function showSuccessModal() {
            document.querySelector('.profile-background').classList.add('blur-background');
            document.getElementById('successModalOverlay').style.display = 'flex';
            document.getElementById('successModal').style.display = 'block';
        }

        function hideSuccessModal() {
            document.querySelector('.profile-background').classList.remove('blur-background');
            document.getElementById('successModalOverlay').style.display = 'none';
            document.getElementById('successModal').style.display = 'none';
            sessionStorage.removeItem('showSuccessModal');
        }

        // Modify the success modal buttons to use the hideSuccessModal function
        document.querySelectorAll('.success-modal .action-btn').forEach(btn => {
            const originalOnClick = btn.onclick;
            btn.onclick = function(e) {
                hideSuccessModal();
                if (originalOnClick) {
                    originalOnClick.call(this, e);
                }
            };
        });

        // Add this to your initialization code
        document.addEventListener('DOMContentLoaded', function() {
            initializeTutorial();
            
            // Check if we should show the success modal
            if (sessionStorage.getItem('showSuccessModal') === 'true') {
                showSuccessModal();
            }
            
            // Add input event listeners to required fields
            const requiredFields = {
                'tutorial_name': 'name-error',
                'tutorial_date_of_birth': 'dob-error',
                'tutorial_phone_number': 'phone-error'
            };

            Object.entries(requiredFields).forEach(([fieldName, errorId]) => {
                const input = document.querySelector(`input[name="${fieldName}"]`);
                if (input) {
                    input.addEventListener('input', function() {
                        const errorSpan = document.getElementById(errorId);
                        if (this.value.trim()) {
                            errorSpan.style.display = 'none';
                            this.classList.remove('error');
                        }
                    });
                }
            });
        });

        // Update the success modal HTML to use the new functions
        document.getElementById('successModal').innerHTML = `
            <i class="fas fa-check-circle success-icon"></i>
            <h2>Profile Setup Complete!</h2>
            <p>You have successfully updated your profile and are now ready to check in at any hospital.</p>
            <div class="button-container">
                <button class="action-btn" onclick="hideSuccessModal(); window.location.href='profile.php'">
                    <i class="fas fa-user-circle"></i>
                    View Profile
                </button>
                <button class="action-btn secondary" onclick="hideSuccessModal(); window.location.href='hospital.php'">
                    <i class="fas fa-hospital"></i>
                    Begin Check-in
                </button>
            </div>
        `;

        // Add this function to your JavaScript
        function initializeTutorial() {
            if (<?php echo $isNewUser ? 'true' : 'false'; ?>) {
                document.querySelector('.profile-background').classList.add('blur-background');
                updateProgress();
                showStep(1);
                addTutorialMedication();
            }
        }

        function openAllCheckinsModal() {
            document.getElementById('allCheckinsModal').style.display = 'flex';
            document.querySelector('.profile-container').classList.add('blur-background');
        }

        function closeAllCheckinsModal() {
            document.getElementById('allCheckinsModal').style.display = 'none';
            document.querySelector('.profile-container').classList.remove('blur-background');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('allCheckinsModal');
            if (event.target == modal) {
                closeAllCheckinsModal();
            }
        }
    </script>

    <script src="navbar.js"></script>
</body>
</html>