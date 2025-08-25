<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Only process logout if confirmed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    session_destroy();
    header("Location: logout_confirm.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout - Medcheck</title>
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
           
            <h1 class="text-7xl font-bold text-gray-800 mb-12 text-left ml-4">Log out?</h1>

            <!-- Confirmation Box -->
            <div class="relative">
                <div class="bg-white rounded-xl shadow-md p-12 w-full min-h-[180px] flex items-center justify-center">
                    <p class="text-3xl text-gray-700">
                        Would you like to proceed to log out?
                    </p>
                </div>

                <div class="absolute -bottom-20 left-0 right-0 flex justify-between px-4">
                    <!-- Cancel Button-->
                    <button onclick="window.history.back()" 
                            class="bg-[#ef4444] hover:bg-red-600 text-white rounded-full w-16 h-16 shadow-lg transition-all duration-300 transform hover:scale-110 focus:outline-none flex items-center justify-center">
                        <i class="fas fa-times text-3xl text-white"></i>
                    </button>

                    <!-- Confirm Button -->
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="confirm_logout" value="1">
                        <button type="submit" 
                                class="bg-[#10b981] hover:bg-green-600 text-white rounded-full w-16 h-16 shadow-lg transition-all duration-300 transform hover:scale-110 focus:outline-none flex items-center justify-center">
                            <i class="fas fa-check text-3xl text-white"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="navbar.js"></script>
</body>
</html>