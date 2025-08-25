<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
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

// Get hospital information from the most recent check-in
$conn = getDbConnection();
$stmt = $conn->prepare("
    SELECT 
        c.hospital_name,
        hi.address as hospital_address,
        hi.phone as hospital_phone,
        hi.website as hospital_website,
        hi.customer_service_phone,
        hi.customer_service_email,
        hi.emergency_department_phone,
        hi.medical_records_phone,
        hi.medical_records_email,
        hi.medical_records_hours
    FROM checkins c
    JOIN hospital_information hi ON c.hospital_name = hi.hospital_name
    WHERE c.user_id = ? 
    ORDER BY c.check_in_time DESC 
    LIMIT 1
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$hospitalInfo = $result->fetch_assoc();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Information - Medcheck</title>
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
    <div class="container mx-auto px-4 py-8">
        <!-- Hospital Name Header -->
        <div class="text-center mb-20">
            <h1 class="text-7xl font-bold text-gray-800 mb-8 tracking-tight"><?php echo htmlspecialchars($hospitalInfo['hospital_name']); ?></h1>
            <div class="inline-flex items-center gap-4 border-b-4 border-blue-500 pb-4">
                <i class="fas fa-address-book text-blue-500 text-3xl"></i>
                <p class="text-3xl text-black-600 font-semibold mt-2">Contact Information</p>
            </div>
        </div>

        <!-- Contact Sections -->
        <div class="max-w-4xl mx-auto space-y-8">
            <!-- Basic Information Section -->
            <div class="bg-[#aadcf8] rounded-[30px] shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-info-circle text-blue-500 mr-3 text-3xl"></i>
                    Basic Information
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="flex items-start">
                        <i class="fas fa-map-marker-alt text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Address</h3>
                            <p class="text-gray-600 mb-2"><?php echo htmlspecialchars($hospitalInfo['hospital_address']); ?></p>
                            <a href="directions.php" class="text-blue-500 hover:text-blue-600 text-sm inline-flex items-center">
                                Get Directions <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-phone text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Phone</h3>
                            <a href="tel:<?php echo htmlspecialchars($hospitalInfo['hospital_phone']); ?>" class="text-gray-600 hover:text-blue-500 text-lg">
                                <?php echo htmlspecialchars($hospitalInfo['hospital_phone']); ?>
                            </a>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-globe text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Website</h3>
                            <a href="<?php echo htmlspecialchars($hospitalInfo['hospital_website']); ?>" target="_blank" class="text-blue-500 hover:text-blue-600">
                                Visit Website
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Service Section -->
            <div class="bg-[#aadcf8] rounded-[30px] shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-headset text-blue-500 mr-3 text-3xl"></i>
                    Customer Service
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="flex items-start">
                        <i class="fas fa-phone text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Main Customer Service</h3>
                            <p class="text-gray-600 text-lg"><?php echo htmlspecialchars($hospitalInfo['customer_service_phone']); ?></p>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-envelope text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Email Support</h3>
                            <a href="mailto:<?php echo htmlspecialchars($hospitalInfo['customer_service_email']); ?>" class="text-blue-500 hover:text-blue-600">
                                <?php echo htmlspecialchars($hospitalInfo['customer_service_email']); ?>
                            </a>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-clock text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Hours of Operation</h3>
                            <p class="text-gray-600">24/7</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Emergency Services Section -->
            <div class="bg-[#aadcf8] rounded-[30px] shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-ambulance text-red-500 mr-3 text-3xl"></i>
                    Emergency Services
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="flex items-start">
                        <i class="fas fa-phone text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Emergency Department</h3>
                            <p class="text-gray-600 text-lg"><?php echo htmlspecialchars($hospitalInfo['emergency_department_phone']); ?></p>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-clock text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Emergency Hours</h3>
                            <p class="text-gray-600">24/7</p>
                        </div>
                    </div>
                    <div class="col-span-2 flex items-start">
                        <i class="fas fa-info-circle text-gray-500 mt-1 mr-4 text-xl"></i>
                        <p class="text-gray-600">For life-threatening emergencies, please call 911</p>
                    </div>
                </div>
            </div>

            <!-- Medical Records Section -->
            <div class="bg-[#aadcf8] rounded-[30px] shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-file-medical text-blue-500 mr-3 text-3xl"></i>
                    Medical Records
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="flex items-start">
                        <i class="fas fa-phone text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Medical Records Department</h3>
                            <p class="text-gray-600 text-lg"><?php echo htmlspecialchars($hospitalInfo['medical_records_phone']); ?></p>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-envelope text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Email</h3>
                            <a href="mailto:<?php echo htmlspecialchars($hospitalInfo['medical_records_email']); ?>" class="text-blue-500 hover:text-blue-600">
                                <?php echo htmlspecialchars($hospitalInfo['medical_records_email']); ?>
                            </a>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-clock text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Hours</h3>
                            <p class="text-gray-600"><?php echo htmlspecialchars($hospitalInfo['medical_records_hours']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="navbar.js"></script>
</body>
</html> 