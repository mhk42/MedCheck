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

// Get hospital name and address from the most recent check-in
$conn = getDbConnection();
$stmt = $conn->prepare("
    SELECT c.hospital_name, hi.address as hospital_address 
    FROM checkins c
    JOIN hospital_information hi ON c.hospital_name = hi.hospital_name
    WHERE c.user_id = ? 
    ORDER BY c.check_in_time DESC 
    LIMIT 1
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$checkIn = $result->fetch_assoc();
$hospitalName = $checkIn['hospital_name'];
$hospitalAddress = $checkIn['hospital_address'];
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Directions to <?php echo htmlspecialchars($hospitalName); ?> - Medcheck</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"/>
    <link rel="stylesheet" href="../styles/global.css"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: #d5efff;
            font-family: 'Inter', sans-serif;
        }
        
        .container {
            max-width: 1200px;
            width: 95%;
            margin: 0 auto;
            padding: 20px;
        }
        
        #map {
            height: 500px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
        }
        
        .search-box {
            background-color: #aadcf8;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            width: 100%;
        }
        
        .search-input {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        input[type="text"] {
            flex: 1;
            padding: 12px 15px;
            font-size: 16px;
            border: 1px solid #aadcf8;
            border-radius: 4px;
            outline: none;
            background-color: #e6f2fb;
            color: #374151;
            margin-bottom: 10px;
        }
        
        #get-directions {
            padding: 12px 24px;
            background-color: #3b82f6 !important;
            color: #fff !important;
            border: none !important;
            font-size: 16px;
            cursor: pointer;
            border-radius: 4px;
            transition: all 0.2s ease;
            font-weight: 500;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
            margin-bottom: 10px;
        }
        
        #get-directions:hover {
            background-color: #2563eb !important;
        }
        
        #get-directions:active {
            background-color: #1d4ed8 !important;
            transform: translateY(1px);
        }
        
        .error-message {
            color: #e74c3c;
            padding: 10px;
            background-color: #ffebee;
            border-radius: 4px;
            margin-top: 10px;
            display: none;
        }
        
        .directions-panel {
            background-color: #aadcf8;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            margin-top: 0px;  /* Adjust this value to move panel up (more negative) or down (less negative or positive) */
            max-height: 500px;
            overflow-y: auto;
        }
        
        /* Override Google Maps DirectionsRenderer address box styles */
        .directions-panel .adp-text, .directions-panel .adp-summary, .directions-panel .adp-placemark {
            background-color: #e6f2fb !important;
            border: 1px solid #aadcf8 !important;
            color: #374151 !important;
            border-radius: 4px !important;
        }
        
        /* Custom scrollbar for directions panel */
        .directions-panel::-webkit-scrollbar {
            width: 10px;
            background: #aadcf8;
            border-radius: 10px;
        }
        .directions-panel::-webkit-scrollbar-thumb {
            background: #3b82f6;
            border-radius: 10px;
        }
        .directions-panel::-webkit-scrollbar-thumb:hover {
            background: #2563eb;
        }
        /* For Firefox */
        .directions-panel {
            scrollbar-width: thin;
            scrollbar-color: #3b82f6 #aadcf8;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <div id="navbar"></div>

    <div class="container">
        <h1 class="text-4xl font-bold text-gray-800 mb-8">Directions to <?php echo htmlspecialchars($hospitalName); ?></h1>
        
        <div class="search-box">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4">Get Directions</h2>
            <p class="text-gray-600 mb-4">Enter your starting location or use your current location</p>
            
            <div class="search-input">
                <input type="text" id="start-input" placeholder="Enter your location">
                <button id="get-directions">Get Directions</button>
            </div>
            
            <div class="text-sm text-gray-500 mt-2">
                <p>Tips for entering your location:</p>
                <ul class="list-disc ml-5 mt-1">
                    <li>Enter your full address (e.g., "123 Main St, City, State")</li>
                    <li>Or use a landmark (e.g., "Times Square, New York")</li>
                    <li>Or click the location icon to use your current location</li>
                </ul>
            </div>
            
            <div class="error-message" id="error-message"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div id="map"></div>
            <div class="directions-panel" id="directions-panel"></div>
        </div>
    </div>

    <script>
        let map;
        let directionsService;
        let directionsRenderer;
        const API_KEY = '';
        const hospitalAddress = '<?php echo addslashes($hospitalAddress); ?>';
        const hospitalName = '<?php echo addslashes($hospitalName); ?>';

        function initMap() {
            directionsService = new google.maps.DirectionsService();
            directionsRenderer = new google.maps.DirectionsRenderer();
            
            // Initialize map centered on the hospital
            const geocoder = new google.maps.Geocoder();
            geocoder.geocode({ address: hospitalAddress }, function(results, status) {
                if (status === 'OK') {
                    map = new google.maps.Map(document.getElementById('map'), {
                        center: results[0].geometry.location,
                        zoom: 12
                    });
                    
                    // Add hospital marker
                    new google.maps.Marker({
                        position: results[0].geometry.location,
                        map: map,
                        title: hospitalName
                    });
                    
                    directionsRenderer.setMap(map);
                    directionsRenderer.setPanel(document.getElementById('directions-panel'));
                }
            });
            
            // Add event listener
            document.getElementById('get-directions').addEventListener('click', calculateAndDisplayRoute);
        }

        function calculateAndDisplayRoute() {
            const start = document.getElementById('start-input').value;
            if (!start) {
                showError('Please enter your starting location');
                return;
            }
            
            directionsService.route({
                origin: start,
                destination: hospitalAddress,
                travelMode: google.maps.TravelMode.DRIVING
            }, function(response, status) {
                if (status === 'OK') {
                    directionsRenderer.setDirections(response);
                    document.getElementById('error-message').style.display = 'none';
                } else {
                    showError('Directions request failed: ' + status);
                }
            });
        }

        function showError(message) {
            const errorElement = document.getElementById('error-message');
            errorElement.innerText = message;
            errorElement.style.display = 'block';
        }

        // Load Google Maps API
        function loadGoogleMapsAPI() {
            const script = document.createElement('script');
            script.src = `https://maps.googleapis.com/maps/api/js?key=${API_KEY}&callback=initMap`;
            script.defer = true;
            script.async = true;
            document.head.appendChild(script);
        }

        // Load the Google Maps API when the page loads
        window.onload = loadGoogleMapsAPI;
    </script>
    
    <!-- Include navbar script -->
    <script src="navbar.js"></script>
</body>
</html> 