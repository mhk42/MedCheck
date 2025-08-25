<?php
session_start();

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit();
}

// Add database connection
$host = "localhost";
$username = "root";
$password = "password"; 
$database = "MedCheck";

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// After database connection, add this query to get the nurse's hospital
$user_id = $_SESSION['user_id'];
$nurse_query = "SELECT hospital_name FROM users WHERE id = ?";
$stmt = $conn->prepare($nurse_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$nurse_data = $result->fetch_assoc();
$nurse_hospital = $nurse_data['hospital_name'];

// Modify the hospitals array to only include the nurse's hospital
$hospitals = [];
if ($nurse_hospital === 'RWJ - New Brunswick') {
    $hospitals['rwj-nb'] = 'RWJ - New Brunswick';
} elseif ($nurse_hospital === 'RWJ - Hamilton') {
    $hospitals['rwj-hamilton'] = 'RWJ - Hamilton';
} elseif ($nurse_hospital === 'Capital Health Medical Center - Hopewell') {
    $hospitals['ch-hopewell'] = 'Capital Health Medical Center - Hopewell';
} elseif ($nurse_hospital === 'Capital Health Regional Medical Center - Trenton') {
    $hospitals['ch-trenton'] = 'Capital Health Regional Medical Center - Trenton';
}

// Get patient counts for each hospital
$hospital_stats = [];

foreach ($hospitals as $key => $hospital_name) {
    // Count active patients (in_progress)
    $active_query = "SELECT COUNT(*) as active_count FROM checkins 
                    WHERE hospital_name = ? AND status = 'in_progress'";
    $stmt = $conn->prepare($active_query);
    $stmt->bind_param("s", $hospital_name);
    $stmt->execute();
    $active_result = $stmt->get_result();
    $active_count = $active_result->fetch_assoc()['active_count'];

    // Count waiting patients
    $waiting_query = "SELECT COUNT(*) as waiting_count FROM checkins 
                     WHERE hospital_name = ? AND status = 'waiting'";
    $stmt = $conn->prepare($waiting_query);
    $stmt->bind_param("s", $hospital_name);
    $stmt->execute();
    $waiting_result = $stmt->get_result();
    $waiting_count = $waiting_result->fetch_assoc()['waiting_count'];

    $hospital_stats[$key] = [
        'active' => $active_count,
        'waiting' => $waiting_count,
        'name' => $hospital_name
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nurse Hospital Selection</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../styles/global.css">
    <style>
        body {
            background-color: #d5efff;
        }
        
        .page-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            margin-top: -100px;
        }

        .page-title {
            text-align: center;
            margin-bottom: 6rem;
            color: #333;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            font-weight: 300;
            font-size: 64px;
            margin-left: 0px !important;
        }

        .hospital-grid {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 90%;
            max-width: 600px;
            margin: 0 auto;
            margin-top: 2rem;
        }

        .hospital-panel {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            width: 100%;
            min-height: 350px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .hospital-panel:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .hospital-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 8px;
            background: #1a75ff;
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .hospital-panel:hover::before {
            transform: scaleX(1);
        }

        .hospital-icon {
            font-size: 4rem;
            color: #1a75ff;
            margin-bottom: 1.5rem;
        }

        .hospital-name {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 1.5rem;
            color: #333;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .hospital-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 12px;
            transition: transform 0.3s ease;
        }

        .stat-item:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #1a75ff;
        }

        .stat-label {
            font-size: 1rem;
            color: #666;
            margin-top: 0.5rem;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .hospital-panel.active {
            border: 3px solid #1a75ff;
            transform: scale(1.02);
        }

        @media (max-width: 1200px) {
            .hospital-panel {
                max-width: 500px;
            }
        }

        @media (max-width: 600px) {
            .page-container {
                padding: 1rem;
                margin-top: -50px;
            }

            .page-title {
                font-size: 2rem;
                margin-bottom: 2rem;
            }

            .hospital-panel {
                padding: 1.5rem;
                min-height: 300px;
            }

            .hospital-name {
                font-size: 1.5rem;
            }

            .stat-number {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <div id="navbar"></div>

    <div class="page-container">
        <h1 class="page-title">Select Hospital Location</h1>
        
        <div class="hospital-grid">
            <?php foreach ($hospitals as $key => $hospital_name): ?>
                <div class="hospital-panel" data-hospital="<?php echo $key; ?>">
                    <i class="fas fa-hospital hospital-icon"></i>
                    <div class="hospital-name"><?php echo $hospital_stats[$key]['name']; ?></div>
                    <div class="hospital-stats">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $hospital_stats[$key]['active']; ?></div>
                            <div class="stat-label">Active Patients</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $hospital_stats[$key]['waiting']; ?></div>
                            <div class="stat-label">Waiting</div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const hospitalPanels = document.querySelectorAll('.hospital-panel');

            hospitalPanels.forEach(panel => {
                panel.addEventListener('click', function() {
                    const selectedHospital = this.dataset.hospital;
                    // Store the selection in session storage
                    sessionStorage.setItem('selectedHospital', selectedHospital);
                    // Navigate to the patients view page
                    window.location.href = 'nurse_patients_view.php';
                });
            });
        });
    </script>

    <script src="navbar.js"></script>
</body>
</html>