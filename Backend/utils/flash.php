<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function displayFlashMessage() {
    if (isset($_SESSION['success'])) {
        echo '<div class="bg-[#b3e0ff] border border-[#77c3e6] text-[#0066cc] px-4 py-3 rounded-2xl relative mb-4 shadow-sm" role="alert">';
        echo '<span class="block sm:inline font-medium">' . $_SESSION['success'] . '</span>';
        echo '</div>';
        unset($_SESSION['success']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="bg-[#ffeaea] border border-[#ffb8b8] text-[#cc0000] px-4 py-3 rounded-2xl relative mb-4 shadow-sm" role="alert">';
        echo '<span class="block sm:inline font-medium">' . $_SESSION['error'] . '</span>';
        echo '</div>';
        unset($_SESSION['error']);
    }
}
?>