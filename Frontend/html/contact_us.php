<?php
// No login required for this page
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

// Get all hospitals
$conn = getDbConnection();
$result = $conn->query("SELECT hospital_name, address, phone, website FROM hospital_information ORDER BY hospital_name ASC");
$hospitals = [];
while ($row = $result->fetch_assoc()) {
    $hospitals[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Medcheck</title>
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
        <div class="text-center mb-20">
            <h1 class="text-7xl font-bold text-gray-800 mb-8 tracking-tight">Contact Us</h1>
            <div class="inline-flex items-center gap-4 border-b-4 border-blue-500 pb-4">
                <i class="fas fa-address-book text-blue-500 text-3xl"></i>
                <p class="text-3xl text-black-600 font-semibold mt-2">Hospital Directory</p>
            </div>
        </div>
        <div class="max-w-4xl mx-auto space-y-8">
            <?php foreach ($hospitals as $hospital): ?>
            <div class="bg-[#aadcf8] rounded-[30px] shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-hospital text-blue-500 mr-3 text-3xl"></i>
                    <?php echo htmlspecialchars($hospital['hospital_name']); ?>
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="flex items-start">
                        <i class="fas fa-map-marker-alt text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Address</h3>
                            <p class="text-gray-600 mb-2"><?php echo htmlspecialchars($hospital['address']); ?></p>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-phone text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Phone</h3>
                            <a href="tel:<?php echo htmlspecialchars($hospital['phone']); ?>" class="text-gray-600 hover:text-blue-500 text-lg">
                                <?php echo htmlspecialchars($hospital['phone']); ?>
                            </a>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-globe text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Website</h3>
                            <a href="<?php echo htmlspecialchars($hospital['website']); ?>" target="_blank" class="text-blue-500 hover:text-blue-600">
                                Visit Website
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <!-- MedCheck Customer Service Section -->
            <div class="bg-[#aadcf8] rounded-[30px] shadow-lg p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-headset text-blue-500 mr-3 text-3xl"></i>
                    MedCheck Customer Service
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="flex items-start">
                        <i class="fas fa-envelope text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">E-mail</h3>
                            <a href="mailto:medcheck.help@medcheck.com" class="text-blue-500 hover:text-blue-600">
                                medcheck.help@medcheck.com
                            </a>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-phone text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Phone number</h3>
                            <a href="tel:1-800-med-chek" class="text-gray-600 hover:text-blue-500 text-lg">
                                1-800-med-check
                            </a>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-map-marker-alt text-gray-500 mt-1 mr-4 text-xl"></i>
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 mb-2">Address</h3>
                            <p class="text-gray-600 mb-2">154 Summit St, Newark, NJ 07102</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="navbar.js"></script>
</body>
</html>
