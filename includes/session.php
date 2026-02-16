<?php
session_start();

// Redirect ke login jika belum login
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
}

// Redirect ke dashboard jika sudah login
function redirectIfLoggedIn() {
    if (isset($_SESSION['user_id'])) {
        header('Location: dashboard.php');
        exit();
    }
}
?>