<?php
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }

  if (isset($_SESSION['user_id']) && $_SESSION['is_admin'] == 1) {
    header("Location: nurse_dashboard.php");
    exit();
  }

  if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
  }
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Register Page</title>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"
    />
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Navbar -->
    <div id="navbar"></div>

    <style>
      body {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        background: #d5effe;
        color: #333;
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 0;
      }

      /* Navbar Styles */
      #navbar {
        position: relative;
        z-index: 1000; 
      }

      #navbar header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        height: 60px;
        padding: 10px 20px;
        background-color: #b9e0ed;
        border-bottom: 1px solid #b9e0ed;
      }

      #navbar .logo {
        display: flex;
        align-items: flex-start;
      }

      #navbar .logo img {
        height: 40px;
        width: auto;
        margin-right: 8px;
      }

      #navbar .header-right {
        display: flex;
        align-items: center;
        gap: 15px;
      }

      #navbar .menu-icon {
        font-size: 24px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        top: 0;
        left: 0;
        margin: 0;
        padding: 0;
        color: #1f2937;
      }

      #navbar .nav-links {
        position: absolute;
        top: 100%;
        right: 0;
        background-color: #fff;
        border: 1px solid #e5e7eb;
        list-style: none;
        width: 160px;
        text-align: left;
        margin: 0;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        max-height: 0;
        opacity: 0;
        transition: max-height 0.3s ease, opacity 0.3s ease;
      }

      #navbar .nav-links.active {
        max-height: 300px;
        opacity: 1;
        overflow-y: auto;
        padding-bottom: 10px;
      }

      #navbar .nav-links li {
        margin: 0;
      }

      #navbar .nav-links a {
        text-decoration: none;
        color: #4b5563;
        font-size: 16px;
        display: block;
        padding: 12px 20px;
        transition: background-color 0.3s ease;
      }

      #navbar .nav-links a:hover {
        background-color: #f3f4f6;
      }

      #navbar .about-us-link {
        font-size: 16px;
            text-decoration: none;
            color:rgb(0, 0, 0);
            padding: 8px 0;
            margin-right: -10px;
      }


      .register-container {
        width: 100%;
        max-width: 400px;
        margin: 2rem auto;
        padding: 2rem;
        display: flex;
        flex-direction: column;
        align-items: center;
      }

      form {
        width: 100%;
        max-width: 350px;
        margin: 0 auto;
      }

      .page-title {
        text-align: center;
        font-size: 3rem;
        font-weight: normal;
        margin-bottom: 0;
        color: #333;
      }
      
      .page-subtitle {
        text-align: center;
        font-size: 2rem;
        color: #333;
        margin-top: 0;
        margin-bottom: 1.5rem;
      }

      .form-group {
        margin-bottom: 1.5rem;
        width: 100%;
      }

      .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: #333;
        font-size: 0.9rem;
      }

      .form-control {
        width: 100%;
        padding: 0.75rem 1.25rem;
        border: none;
        border-radius: 2rem;
        background-color: #b3e0ff;
        font-size: 1.1rem;
      }

      .form-control:focus {
        outline: none;
      }

      .password-field {
        position: relative;
      }

      .show-btn {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #333;
        font-size: 0.8rem;
        cursor: pointer;
      }

      .remember-me {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin: 1rem 0 1.5rem;
      }

      .remember-me input[type="checkbox"] {
        appearance: none;
        -webkit-appearance: none;
        width: 1.2rem;
        height: 1.2rem;
        border: 2px solid #b3e0ff;
        border-radius: 0.25rem;
        background-color: #b3e0ff;
        cursor: pointer;
        position: relative;
      }

      .remember-me input[type="checkbox"]:checked {
        background-color: #0066cc;
        border-color: #0066cc;
      }

      .remember-me input[type="checkbox"]:checked::after {
        content: "✓";
        position: absolute;
        color: white;
        font-size: 0.8rem;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
      }

      .remember-me label {
        color: #4a5568;
        font-size: 0.9rem;
        cursor: pointer;
        font-weight: 600;
      }

      .create-btn {
        width: auto;
        padding: 0.5rem 2rem;
        background-color: #fbab78;
        color: #333;
        border: none;
        border-radius: 2rem;
        font-weight: 600;
        cursor: pointer;
        font-size: 1rem;
        display: block;
        margin-left: 1px;
        margin-right: auto;
      }

      .create-btn:hover {
        background-color: #fbab78;
      }

      .divider {
        margin: 2.5rem 0 1rem 0;
        text-align: center;
        font-size: 0.9rem;
        color: #333;
        font-weight: 500;
      }

      .social-icons {
        display: flex;
        justify-content: center;
        gap: 1.5rem;
        margin: 0.75rem 0 3rem 0;
      }

      .social-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 50%;
        background-color: #222;
        color: white;
        transition: transform 0.2s;
      }

      .social-icon:hover {
        transform: scale(1.1);
      }

      .login-link {
        text-align: center;
        margin-top: 1rem;
        font-size: 0.9rem;
      }

      .login-link a {
        color: #222;
        text-decoration: none;
        font-weight: 600;
      }

      #error-message {
        color: #e53e3e;
        font-size: 0.875rem;
        text-align: center;
        margin-top: 0.5rem;
      }
    </style>
  </head>
  <body>
    <!-- Register Screen -->
    <main class="flex items-center justify-center min-h-screen">
      <div class="register-container">
        <h1 class="text-5xl font-normal mb-12 text-[#1a1a1a]" style="white-space: nowrap;">Create Account:</h1>
        
        <!-- Include Flash Messages -->
        <?php include '../../Backend/utils/flash.php'; displayFlashMessage(); ?>

        <form method="POST" action="../../Backend/register.php" onsubmit="return validateForm()">
          <!-- Name Field -->
          <div class="form-group">
            <label for="name">name:</label>
            <input
              type="text"
              id="name"
              name="name"
              class="form-control"
              required
            />
          </div>

          <!-- Email Field -->
          <div class="form-group">
            <label for="email">email:</label>
            <input
              type="email"
              id="email"
              name="email"
              class="form-control"
              required
            />
          </div>

          <!-- Password Field -->
          <div class="form-group">
            <label for="password">password:</label>
            <div class="password-field">
              <input
                type="password"
                id="password"
                name="password"
                class="form-control"
                required
                minlength="8"
              />
              <button 
                type="button" 
                class="show-btn"
                onclick="togglePassword()"
              >
                show
              </button>
            </div>
          </div>

          <!-- Remember Me Checkbox -->
          <div class="remember-me">
            <input type="checkbox" id="remember" name="remember" />
            <label for="remember">remember me</label>
          </div>

          <!-- Error Message Display -->
          <p id="error-message"></p>

          <!-- Sign Up Button -->
          <button
            type="submit"
            class="create-btn"
          >
            Create
          </button>
        </form>

        <!-- Divider -->
        <div class="divider">• or •</div>
        
        <!-- Social Icons -->
        <div class="social-icons">
          <a href="#" class="social-icon">
            <i class="fab fa-facebook-f"></i>
          </a>
          <a href="#" class="social-icon">
            <i class="fab fa-apple"></i>
          </a>
          <a href="#" class="social-icon">
            <i class="fab fa-google"></i>
          </a>
        </div>

        <!-- Login Link -->
        <div class="login-link">
          already have an account? <a href="login.php">Login</a>
        </div>
      </div>
    </main>

    <!-- Include the navbar script -->
    <script src="navbar.js"></script>

    <script>
      function togglePassword() {
        const passwordInput = document.getElementById('password');
        const toggleButton = document.querySelector('.show-btn');
        
        if (passwordInput.type === 'password') {
          passwordInput.type = 'text';
          toggleButton.textContent = 'hide';
        } else {
          passwordInput.type = 'password';
          toggleButton.textContent = 'show';
        }
      }

      function validateForm() {
        const email = document.getElementById("email").value;
        const password = document.getElementById("password").value;
        const errorMessage = document.getElementById("error-message");

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailPattern.test(email)) {
          errorMessage.textContent = "Please enter a valid email address.";
          return false;
        }

        if (password.length < 8) {
          errorMessage.textContent = "Password must be at least 8 characters long.";
          return false;
        }

        errorMessage.textContent = "";
        return true;
      }
    </script>
  </body>
</html>