<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Hospital Selection</title>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"
    />
    <link rel="stylesheet" href="../styles/global.css" />
    <script src="https://cdn.tailwindcss.com"></script>
  </head>
  <body class="bg-gradient-to-r from-blue-50 to-blue-50">
    <!-- Navbar -->
    <div id="navbar">
      <header>
        <div class="logo">
          <h1 class="text-2xl font-bold text-gray-800">Hospital Selector</h1>
        </div>
        <div class="menu-icon">
          <i class="fas fa-bars text-2xl text-gray-800"></i>
        </div>
      </header>
    </div>

<!-- Hospital Selection Screen -->
<main class="flex flex-col items-center justify-start min-h-screen pt-16">
  <h1 class="select-location-title">Please Select a Location:</h1>
  <div class="hospital-container">
    <!-- RWJ Card -->
    <div class="hospital-card" id="rwj-card" onclick="showOptions('rwj')">
      <span class="hospital-name">Robert Wood Johnson University Hospital</span>
      <!-- Options for RWJ (initially hidden) -->
      <div id="rwj-options" class="options-container hidden">
        <div class="option" id="rwj-option-1" onclick="selectOption('rwj', 'option-1')">RWJ - New Brunswick</div>
        <div class="option" id="rwj-option-2" onclick="selectOption('rwj', 'option-2')">RWJ - Hamilton</div>
      </div>
    </div>

    <!-- Capital Health Card -->
    <div class="hospital-card" id="capital-health-card" onclick="showOptions('capital-health')">
      <span class="hospital-name">Capital Health</span>
      <!-- Options for Capital Health (initially hidden) with updated option IDs -->
      <div id="capital-health-options" class="options-container hidden">
        <div class="option" id="capital-health-option-3" onclick="selectOption('capital-health', 'option-3')">Capital Health Medical Center - Hopewell</div>
        <div class="option" id="capital-health-option-4" onclick="selectOption('capital-health', 'option-4')">Regional Medical Center - Trenton</div>
      </div>
    </div>

    <!-- Check-in Button (initially hidden) -->
    <div class="medcheck-checkin-btn hidden" id="checkin-button" onclick="navigateToPage()">
      Check-in
    </div>
  </div>
</main>

    <!-- Include the navbar & selection script -->
    <script src="navbar.js"></script>
    <script src="selection.js"></script>
  </body>
</html>