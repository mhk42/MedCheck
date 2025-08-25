<?php
session_start();
session_destroy(); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out - Medcheck</title>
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

    <div class="flex flex-col items-center justify-center min-h-screen px-4">
        <div class="text-center w-full max-w-4xl mx-auto -mt-64">
            <!-- Logout Header -->
            <h1 class="text-7xl font-bold text-gray-800 mb-12 text-left ml-4">Logged out.</h1>

            <!-- Message Box -->
            <div class="relative">
                <div class="bg-white rounded-lg shadow-lg p-12 w-full min-h-[180px] flex flex-col items-center justify-center">
                    <p class="text-3xl text-gray-700 mb-4">
                        Thank you for using our Service!
                    </p>
                    <p class="text-3xl text-gray-700">
                        Have a lovely day <i class="fas fa-smile text-yellow-400"></i>
                    </p>
                </div>

                <!-- Return to Login Button -->
                <div class="absolute -bottom-20 left-0 right-0 flex justify-center">
                    <a href="landing_page.php" 
                       class="bg-blue-500 hover:bg-blue-600 text-white rounded-full w-16 h-16 shadow-lg transition-all duration-300 transform hover:scale-110 focus:outline-none flex items-center justify-center">
                        <i class="fas fa-home text-3xl text-white"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="navbar.js"></script>
</body>
</html>