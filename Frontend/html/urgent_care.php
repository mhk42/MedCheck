<?php
// Start the session
session_start();


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$pageTitle = "Find Urgent Care Near You";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="../styles/global.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            background: #d5efff;
            font-family: 'Inter', sans-serif;
        }
        
        main {
            padding-top: 40px; 
            width: 100%;
        }
        
        .container {
            max-width: 1200px;
            width: 95%;
            margin: 0 auto;
            padding: 20px;
        }
        
        .page-title {
            text-align: center;
            font-size: 48px;
            color: #333;
            margin-bottom: 30px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .search-box {
            background-color: #aadcf8;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            width: 100%;
            text-align: left;
        }
        
        .search-box h2 {
            font-size: 24px;
            color: #333;
            margin-bottom: 15px;
        }
        
        .search-box p {
            font-size: 16px;
            color: #666;
            margin-bottom: 20px;
        }
        
        .search-input {
            display: flex;
            max-width: 800px;
            margin: 0 0 15px;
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
        }
        
        input[type="text"]:focus {
            border-color: #3b82f6;
        }
        
        button {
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
        }
        
        button:hover {
            background-color: #2563eb !important;
        }
        
        button:active {
            background-color: #1d4ed8 !important;
            transform: translateY(1px);
        }
        
        .map-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
            width: 100%;
            position: relative;
        }
        
        @media (min-width: 992px) {
            .map-container {
                flex-direction: row;
            }
            #map {
                flex: 1;
                min-width: 48%;
            }
            #results {
                flex: 1;
                min-width: 48%;
                overflow-y: auto;
            }
        }
        
        #map {
            height: 500px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
        }
        
        #results {
            background-color: #aadcf8;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-height: 500px;
            width: 100%;
        }
        
        #results h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 22px;
            font-weight: 600;
        }
        
        .result-item {
            padding: 18px;
            border-bottom: 1px solid #e6f2fb;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 6px;
            margin-bottom: 8px;
            background-color: #e6f2fb;
        }
        
        .result-item:hover {
            background-color: #d5efff;
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .result-name {
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 8px;
            color: #333;
        }
        
        .result-address {
            color: #555;
            margin-bottom: 8px;
            font-size: 15px;
        }
        
        .result-phone {
            color: #3b82f6;
            font-weight: bold;
            margin-bottom: 8px;
        }
        
        .result-distance {
            font-weight: bold;
            color: #2563eb;
            margin-top: 5px;
        }
        
        .error-message {
            color: #e74c3c;
            padding: 10px;
            background-color: #ffebee;
            border-radius: 4px;
            margin-top: 10px;
            display: none;
        }
        
        .fade-in {
            opacity: 0;
            animation: fadeIn 0.5s ease-in-out forwards;
        }
        
        #no-results-message {
            text-align: center;
            color: #666;
            padding: 15px;
        }

        #address-message {
            margin-left: 3px; 
        }

        /* Custom scrollbar for results panel */
        #results::-webkit-scrollbar {
            width: 10px;
            background: #aadcf8;
            border-radius: 10px;
        }
        #results::-webkit-scrollbar-thumb {
            background: #3b82f6;
            border-radius: 10px;
        }
        #results::-webkit-scrollbar-thumb:hover {
            background: #2563eb;
        }
        /* For Firefox */
        #results {
            scrollbar-width: thin;
            scrollbar-color: #3b82f6 #aadcf8;
        }
        /* Google Maps controls: make background white and text dark */
        .gm-style .gm-style-mtc,
        .gm-style .gmnoprint,
        .gm-style .gm-control-active,
        .gm-style .gm-fullscreen-control,
        .gm-style .gm-svpc,
        .gm-style .gm-style-cc,
        .gm-style .gm-style-cc span,
        .gm-style .gm-style-mtc button,
        .gm-style .gm-style-mtc label,
        .gm-style .gm-style-mtc div {
            background: #fff !important;
            color: #222 !important;
            border-radius: 6px !important;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08) !important;
            border: 1px solid #e6f2fb !important;
        }
        .gm-style .gm-style-mtc button,
        .gm-style .gm-style-mtc label {
            color: #222 !important;
            font-weight: 500 !important;
        }
        .gm-style .gm-style-mtc button:focus,
        .gm-style .gm-style-mtc button:hover {
            background: #e6f2fb !important;
            color: #2563eb !important;
        }
        /* Remove blue background from Google Maps 'X' (close) button */
        .gm-style .gm-ui-hover-effect {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            width: 32px !important;
            height: 32px !important;
            top: 0px !important;
            right: 8px !important;
        }
        .gm-style .gm-ui-hover-effect span {
            color: #444 !important;
            font-size: 28px !important;
            line-height: 32px !important;
        }
        .gm-style .gm-ui-hover-effect:hover {
            background: transparent !important;
        }
    </style>
</head>
<body>
    <!-- Include the navbar -->
    <div id="navbar"></div>

    <main>
        <div class="container">
            <h1 class="page-title fade-in"><?php echo $pageTitle; ?></h1>
            
            <div class="search-box fade-in">
                <h2>Search for Urgent Care Facilities</h2>
                <p id="address-message">Enter your ZIP code or full address to find urgent care centers near you</p>
                
                <div class="search-input">
                    <input type="text" id="location-input" placeholder="Enter ZIP code or address">
                    <button id="search-button">Search</button>
                </div>
                
                <div class="error-message" id="error-message"></div>
            </div>

            <div class="map-container fade-in">
                <div id="map"></div>
                <div id="results">
                    <h3>Nearby Urgent Care Facilities</h3>
                    <p id="no-results-message" style="margin-left: -10px;">Search for urgent care facilities to see results</p>
                    <div id="results-list"></div>
                </div>
            </div>
        </div>
    </main>

    <script>
        let map;
        let service;
        let markers = [];
        let infoWindow;
        let geocoder;
        const API_KEY = '';

        // Initialize the map
        function initMap() {
         
            const defaultCenter = { lat: 37.0902, lng: -95.7129 };
            
           
            map = new google.maps.Map(document.getElementById('map'), {
                center: defaultCenter,
                zoom: 4,
                styles: [
                    {
                        featureType: "poi.business",
                        stylers: [{ visibility: "on" }]
                    },
                    {
                        featureType: "poi.medical",
                        stylers: [{ visibility: "on" }]
                    }
                ]
            });
            
           
            infoWindow = new google.maps.InfoWindow();
            
          
            service = new google.maps.places.PlacesService(map);
            
           
            geocoder = new google.maps.Geocoder();
            
         
            document.getElementById('search-button').addEventListener('click', searchUrgentCare);
            document.getElementById('location-input').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    searchUrgentCare();
                }
            });
            
            // Check for geolocation on page load
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const currentLocation = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };
                    map.setCenter(currentLocation);
                    map.setZoom(11);
                    
                    // Reverse geocode to get address to display in search box
                    geocoder.geocode({ 'location': currentLocation }, function(results, status) {
                        if (status === 'OK') {
                            if (results[0]) {
                                document.getElementById('location-input').value = results[0].formatted_address;
                                searchUrgentCare();
                            }
                        }
                    });
                }, function() {
                    // Browser has geolocation disabled or error occurred
                    console.log('Geolocation failed or is disabled.');
                });
            }
        }

        // Search for urgent care based on user input
        function searchUrgentCare() {
            const input = document.getElementById('location-input').value;
            if (!input) {
                showError('Please enter a ZIP code or address');
                return;
            }
            
         
            clearResults();
            
        
            document.getElementById('error-message').style.display = 'none';
            
            // Geocode the input (convert address/zip to coordinates)
            geocoder.geocode({ 'address': input }, function(results, status) {
                if (status === 'OK') {
                    const location = results[0].geometry.location;
                    
                    // Center map on search location
                    map.setCenter(location);
                    map.setZoom(12);
                    
               
                    const searchMarker = new google.maps.Marker({
                        map: map,
                        position: location,
                        icon: {
                            path: google.maps.SymbolPath.CIRCLE,
                            scale: 10,
                            fillColor: '#49bde4',
                            fillOpacity: 1,
                            strokeColor: '#ffffff',
                            strokeWeight: 2
                        }
                    });
                    
                    // Search for urgent care facilities
                    const request = {
                    location: location,
                    radius: 10000,
                     keyword: 'urgent care'
                    };
                    service.nearbySearch(request, handleSearchResults);
                } else {
                    showError('Could not find that location. Please try again.');
                    console.error('Geocode error: ' + status);
                }
            });
        }

        // Handle search results
        function handleSearchResults(results, status) {
            if (status === google.maps.places.PlacesServiceStatus.OK) {
                if (results.length === 0) {
                    document.getElementById('no-results-message').innerText = 'No urgent care facilities found in this area';
                    document.getElementById('no-results-message').style.display = 'block';
                    return;
                }
                
                document.getElementById('no-results-message').style.display = 'none';
                
                // Process and display results
                results.forEach((place, i) => {
                   
                    const marker = new google.maps.Marker({
                        position: place.geometry.location,
                        map: map,
                        title: place.name,
                        animation: google.maps.Animation.DROP,
                        icon: {
                            url: 'https://maps.google.com/mapfiles/ms/icons/red-dot.png'
                        }
                    });
                    
                    markers.push(marker);
                    
                   
                    marker.addListener('click', () => {
                        highlightResult(i);
                        showInfoWindow(place, marker);
                    });
                    
                    // Create result item in list
                    createResultItem(place, i, marker);
                    
                    // Get additional details for place
                    service.getDetails({
                        placeId: place.place_id,
                        fields: ['formatted_phone_number', 'website', 'opening_hours', 'formatted_address']
                    }, (placeDetails, detailsStatus) => {
                        if (detailsStatus === google.maps.places.PlacesServiceStatus.OK) {
                            // Update result item with additional details
                            updateResultItem(i, placeDetails);
                        }
                    });
                });
            } else {
                showError('Error finding urgent care facilities. Please try again.');
                console.error('Places search error: ' + status);
            }
        }

        // Create a result item in the list
        function createResultItem(place, index, marker) {
            const resultsList = document.getElementById('results-list');
            const resultItem = document.createElement('div');
            resultItem.className = 'result-item';
            resultItem.id = 'result-' + index;
            
            // Calculate distance 
            let distance = '';
            if (map.getCenter()) {
                const searchLocation = map.getCenter();
                const placeLocation = place.geometry.location;
                const distanceInMeters = google.maps.geometry.spherical.computeDistanceBetween(searchLocation, placeLocation);
                const distanceInMiles = (distanceInMeters * 0.000621371).toFixed(1);
                distance = `<div class="result-distance">${distanceInMiles} miles away</div>`;
            }
            
            resultItem.innerHTML = `
                <div class="result-name">${place.name}</div>
                <div class="result-address" id="address-${index}">Loading address...</div>
                <div class="result-phone" id="phone-${index}"></div>
                ${distance}
            `;
            
            resultItem.addEventListener('click', () => {
                highlightResult(index);
                map.setCenter(marker.getPosition());
                showInfoWindow(place, marker);
                
                // If on mobile, scroll to map
                if (window.innerWidth < 992) {
                    document.getElementById('map').scrollIntoView({ behavior: 'smooth' });
                }
            });
            
            resultsList.appendChild(resultItem);
        }

        // Update result item with additional details
        function updateResultItem(index, placeDetails) {
            const addressElement = document.getElementById('address-' + index);
            const phoneElement = document.getElementById('phone-' + index);
            
            if (addressElement && placeDetails.formatted_address) {
                addressElement.innerText = placeDetails.formatted_address;
            }
            
            if (phoneElement && placeDetails.formatted_phone_number) {
                phoneElement.innerText = placeDetails.formatted_phone_number;
            }
        }

        // Show info window for marker
        function showInfoWindow(place, marker) {
            service.getDetails({
                placeId: place.place_id,
                fields: ['name', 'formatted_address', 'formatted_phone_number', 'opening_hours', 'website']
            }, (placeDetails, status) => {
                if (status === google.maps.places.PlacesServiceStatus.OK) {
                    // Improved info window content with icons, clickable phone, and better layout
                    let content = `
                        <div style="font-family: 'Inter', sans-serif; max-width: 320px;">
                            <div style="font-size: 20px; font-weight: bold; color: #2d8a47; margin-bottom: 6px;">
                                ${placeDetails.name}
                            </div>
                            ${placeDetails.formatted_address ? `
                                <div style="margin-bottom: 8px;">
                                    <i class=\"fas fa-map-marker-alt\" style=\"color:#49bde4;\"></i>
                                    <span style="color:#333;">${placeDetails.formatted_address}</span>
                                </div>` : ''}
                            ${placeDetails.formatted_phone_number ? `
                                <div style="margin-bottom: 8px;">
                                    <i class=\"fas fa-phone\" style=\"color:#49bde4;\"></i>
                                    <a href="tel:${placeDetails.formatted_phone_number.replace(/[^0-9]/g, '')}" style="color:#2d8a47; text-decoration:none;">
                                        ${placeDetails.formatted_phone_number}
                                    </a>
                                </div>` : ''}
                            ${placeDetails.opening_hours ? `
                                <div style="margin-bottom: 8px;">
                                    <i class=\"fas fa-clock\" style=\"color:#49bde4;\"></i>
                                    <span style="font-weight:600;">Hours:</span><br>
                                    <div style="margin-left: 18px; margin-top: 2px;">
                                        ${placeDetails.opening_hours.weekday_text.map((day, i) => {
                                            // Google weekday_text: 0=Monday, JS getDay(): 0=Sunday
                                            const today = (new Date().getDay() + 6) % 7;
                                            return `<div style="${i === today ? 'font-weight:bold;color:#34a853;' : ''}">${day}</div>`;
                                        }).join('')}
                                    </div>
                                </div>` : ''}
                            ${placeDetails.website ? `
                                <div style="margin-bottom: 8px;">
                                    <i class=\"fas fa-globe\" style=\"color:#49bde4;\"></i>
                                    <a href="${placeDetails.website}" target="_blank" style="color:#49bde4;">Visit Website</a>
                                </div>` : ''}
                            <div style="margin-top: 10px;">
                                <a href="https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(placeDetails.name)}&destination_place_id=${place.place_id}" target="_blank" style="color:#333; text-decoration:underline;">
                                    <i class=\"fas fa-directions\" style=\"color:#49bde4;\"></i> Get Directions
                                </a>
                            </div>
                        </div>
                    `;
                    infoWindow.setContent(content);
                    infoWindow.open(map, marker);
                }
            });
        }

        // Highlight the selected result in the list
        function highlightResult(index) {
            
            const allResults = document.querySelectorAll('.result-item');
            allResults.forEach(item => {
                item.style.backgroundColor = '';
                item.style.boxShadow = '';
            });
            
           
            const selectedResult = document.getElementById('result-' + index);
            if (selectedResult) {
                selectedResult.style.backgroundColor = '#f0f7ff';
                selectedResult.style.boxShadow = '0 4px 8px rgba(0,0,0,0.1)';
                selectedResult.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        // Clear previous results and markers
        function clearResults() {
           
            markers.forEach(marker => {
                marker.setMap(null);
            });
            markers = [];
            
            
            if (infoWindow) {
                infoWindow.close();
            }
            
            
            document.getElementById('results-list').innerHTML = '';
            document.getElementById('no-results-message').style.display = 'none';
        }

        // Show error message
        function showError(message) {
            const errorElement = document.getElementById('error-message');
            errorElement.innerText = message;
            errorElement.style.display = 'block';
        }

        // Load Google Maps API
        function loadGoogleMapsAPI() {
            const script = document.createElement('script');
            script.src = `https://maps.googleapis.com/maps/api/js?key=${API_KEY}&libraries=places,geometry&callback=initMap`;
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