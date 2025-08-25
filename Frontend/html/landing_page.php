<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>MedCheck</title>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"
    />
    <link rel="stylesheet" href="../styles/global.css" />
    <link rel="stylesheet" href="../styles/split.css" />
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
  </head>
  <body>
    <!-- Include the navbar -->
    <div id="navbar"></div>
    <div class="diagonal-split-background">
      <main class="flex gap-3 items-center max-w-10xl w-full min-h-screen mx-auto justify-around relative">
        <section class="left space-y-6 w-1/2 pl-12">
          <h1 class="fade-in">MedCheck</h1>
          <p class="fade-in with-circles">from the comfort of your own home</p>
          <div class="button-container">
            <a href="login.php">
              <button class="login fade-in">Login</button>
            </a>
            <a href="register.php">
              <button class="create-account fade-in">Create Account</button>
            </a>
          </div>
        </section>
      </main>
    </div>
    <script src="navbar.js"></script>
  </body>
</html>